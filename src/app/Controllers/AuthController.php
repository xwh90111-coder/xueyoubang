<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;

/**
 * 认证控制器 - 注册/登录/验证/密码重置
 */
class AuthController extends Controller
{
    /**
     * 注册页面
     */
    public function registerForm(): string
    {
        return $this->view('auth/register', ['title' => '注册账号']);
    }

    /**
     * 处理注册
     */
    public function register(): void
    {
        // 验证表单
        $data = $this->validate([
            'student_id' => 'required|between:3,30|regex:/^\d+$/',
            'nickname'   => 'required|between:2,20',
            'email'      => 'required|email',
            'password'   => 'required|min:8|max:20|regex:/^(?=.*[a-zA-Z])(?=.*\d)/',
            'password_confirmation' => 'required',
        ], [
            // 自定义提示信息
            'password_confirmation.required' => '请确认密码',
        ], [
            // 字段中文别名（避免暴露数据库字段名）
            'student_id'              => '学号',
            'nickname'                => '昵称',
            'email'                   => '邮箱',
            'password'                => '登录密码',
            'password_confirmation'   => '确认密码',
        ]);

        // 确认密码一致性
        if ($data['password'] !== $this->request->input('password_confirmation')) {
            Session::flash('error', '两次输入的密码不一致');
            $this->back();
            return;
        }

        $db = $this->db();

        // 检查学号是否已注册
        if ($db->table('users')->where('student_id', $data['student_id'])->exists()) {
            Session::flash('error', '该学号已被注册');
            Session::put('_old_input', $this->request->all());
            $this->back();
            return;
        }

        // 检查邮箱是否已注册
        if ($db->table('users')->where('email', $data['email'])->exists()) {
            Session::flash('error', '该邮箱已被注册');
            Session::put('_old_input', $this->request->all());
            $this->back();
            return;
        }

        // 验证邮箱验证码（开发环境下跳过邮箱验证，任意6位数字即可）
        $code = $this->request->input('verify_code', '');
        if (app_config('debug')) {
            // 开发模式：接受任意6位数字作为验证码，或者接受空验证码
            if (strlen($code) === 0) {
                // 自动生成验证码写入数据库
                $autoCode = '000000';
                $this->db()->table('email_verifications')->insert([
                    'email'      => $data['email'],
                    'code'       => $autoCode,
                    'type'       => 'register',
                    'expires_at' => date('Y-m-d H:i:s', time() + 600),
                    'is_used'    => 0,
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
            }
        } else {
            if (!$this->checkVerifyCode($data['email'], $code, 'register')) {
                Session::flash('error', '验证码错误或已过期，请先点击发送验证码');
                Session::put('_old_input', $this->request->all());
                $this->back();
                return;
            }
        }

        // 创建用户
        $userId = $db->transaction(function ($db) use ($data) {
            // 插入用户
            $userId = $db->table('users')->insert([
                'student_id'         => $data['student_id'],
                'nickname'           => $data['nickname'],
                'email'              => $data['email'],
                'password'           => password_hash($data['password'], PASSWORD_BCRYPT),
                'credit_score'       => app_config('platform.default_credit_score', 60),
                'credit_level'       => 'normal',
                'verification_level' => 0,
                'created_at'         => date('Y-m-d H:i:s'),
                'updated_at'         => date('Y-m-d H:i:s'),
            ]);

            // 创建钱包
            $db->table('wallets')->insert([
                'user_id'    => $userId,
                'balance'    => app_config('platform.new_user_bonus', 50),
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

            // 记录新用户赠送交易
            $db->table('transactions')->insert([
                'user_id'        => $userId,
                'type'           => 'bonus',
                'amount'         => app_config('platform.new_user_bonus', 50),
                'balance_before' => 0,
                'balance_after'  => app_config('platform.new_user_bonus', 50),
                'description'    => '新用户注册赠送学友币',
                'created_at'     => date('Y-m-d H:i:s'),
            ]);

            // 创建通知偏好
            $db->table('notification_preferences')->insert([
                'user_id' => $userId,
            ]);

            return $userId;
        });

        // 标记验证码已使用
        $this->markCodeUsed($data['email'], 'register');

        // 自动登录
        $user = $this->db()->table('users')->where('id', $userId)->first();
        Session::login($user);

        Session::flash('success', '注册成功！已赠送 ' . app_config('platform.new_user_bonus', 50) . ' 学友币');
        $this->redirect('/');
    }

    /**
     * 发送邮箱验证码 (AJAX)
     */
    public function sendVerifyCode(): void
    {
        $email = $this->request->input('email');
        $type  = $this->request->input('type', 'register');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->jsonError('邮箱格式不正确');
            return;
        }

        // 检查发送频率（60秒内只能发一次）
        $recent = $this->db()->table('email_verifications')
            ->where('email', $email)
            ->where('type', $type)
            ->orderBy('created_at', 'DESC')
            ->first();

        if ($recent && (time() - strtotime($recent['created_at'])) < 60) {
            $this->jsonError('请60秒后再重新发送验证码');
            return;
        }

        // 生成6位验证码
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        // 保存验证码
        $this->db()->table('email_verifications')->insert([
            'email'      => $email,
            'code'       => $code,
            'type'       => $type,
            'expires_at' => date('Y-m-d H:i:s', time() + 600), // 10分钟有效
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        // 发送邮件
        $sent = $this->sendEmail($email, '学友帮验证码', "您的验证码是: {$code}，有效期10分钟。");

        if ($sent) {
            $this->jsonSuccess('验证码已发送到您的邮箱');
        } else {
            // 开发环境：验证码直接返回，方便测试
            if (app_config('debug')) {
                $this->jsonSuccess("验证码已发送（开发模式验证码: {$code}）");
            } else {
                $this->jsonError('邮件发送失败，请稍后再试');
            }
        }
    }

    /**
     * 登录页面
     */
    public function loginForm(): string
    {
        if (Session::isLoggedIn()) {
            $this->redirect('/');
        }
        return $this->view('auth/login', ['title' => '登录']);
    }

    /**
     * 处理登录
     */
    public function login(): void
    {
        $account  = $this->request->input('account');   // 学号/邮箱/手机号
        $password = $this->request->input('password');
        $remember = $this->request->input('remember');

        if (empty($account) || empty($password)) {
            Session::flash('error', '请输入账号和密码');
            $this->back();
            return;
        }

        // 登录速率限制（同一IP 5次失败锁定15分钟）
        $ip = $this->request->ip();
        $attemptsKey = 'login_attempts_' . $ip;
        $attempts = Session::get($attemptsKey, 0);
        $lockedUntil = Session::get('login_locked_' . $ip);

        if ($lockedUntil && time() < $lockedUntil) {
            $remaining = ceil(($lockedUntil - time()) / 60);
            Session::flash('error', "登录尝试次数过多，请{$remaining}分钟后再试");
            $this->back();
            return;
        }

        // 查找用户（支持学号/邮箱/手机号登录）
        $sql = "SELECT * FROM users WHERE student_id = :account OR email = :account2 OR phone = :account3 LIMIT 1";
        $user = $this->db()->queryOne($sql, [
            'account'  => $account,
            'account2' => $account,
            'account3' => $account,
        ]);

        // 验证密码
        if (!$user || !password_verify($password, $user['password'])) {
            $attempts++;
            Session::put($attemptsKey, $attempts);

            if ($attempts >= 5) {
                Session::put('login_locked_' . $ip, time() + 900); // 锁定15分钟
                Session::flash('error', '登录失败次数过多，账号已锁定15分钟');
            } else {
                Session::flash('error', "账号或密码错误，还剩" . (5 - $attempts) . "次尝试机会");
            }
            $this->back();
            return;
        }

        // 检查封禁
        if ($user['is_banned']) {
            if ($user['banned_until'] && strtotime($user['banned_until']) < time()) {
                // 封禁已过期，自动解封
                $this->db()->table('users')->where('id', $user['id'])->update([
                    'is_banned'    => 0,
                    'banned_until' => null,
                    'banned_reason'=> null,
                ]);
            } else {
                $reason = $user['banned_reason'] ? '原因：' . $user['banned_reason'] : '';
                $until  = $user['banned_until'] ? '，解封时间：' . $user['banned_until'] : '';
                Session::flash('error', "您的账号已被封禁{$reason}{$until}");
                $this->back();
                return;
            }
        }

        // 登录成功
        Session::login($user);
        Session::forget($attemptsKey);
        Session::forget('login_locked_' . $ip);

        // 更新登录记录
        $this->db()->table('users')->where('id', $user['id'])->update([
            'last_login_at' => date('Y-m-d H:i:s'),
            'last_login_ip' => $ip,
        ]);

        // 跳转到之前要访问的页面
        $intended = Session::pull('intended_url', '/');
        Session::flash('success', '欢迎回来，' . $user['nickname'] . '！');
        $this->redirect($intended);
    }

    /**
     * 退出登录
     */
    public function logout(): void
    {
        Session::logout();
        Session::flash('success', '已退出登录');
        $this->redirect('/');
    }

    /**
     * 忘记密码页面
     */
    public function forgotPasswordForm(): string
    {
        return $this->view('auth/forgot-password', ['title' => '忘记密码']);
    }

    /**
     * 处理忘记密码 - 发送验证码
     */
    public function forgotPassword(): void
    {
        $email = $this->request->input('email');

        $user = $this->db()->table('users')->where('email', $email)->first();
        if (!$user) {
            Session::flash('error', '该邮箱未注册');
            $this->back();
            return;
        }

        // 生成验证码
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $this->db()->table('email_verifications')->insert([
            'email'      => $email,
            'code'       => $code,
            'type'       => 'reset_password',
            'expires_at' => date('Y-m-d H:i:s', time() + 600),
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        $this->sendEmail($email, '学友帮密码重置', "您的密码重置验证码是: {$code}，有效期10分钟。");
        Session::put('reset_email', $email);

        if (app_config('debug')) {
            Session::flash('info', "开发模式验证码: {$code}");
        }
        Session::flash('success', '验证码已发送到您的邮箱');
        $this->redirect('/reset-password');
    }

    /**
     * 重置密码页面
     */
    public function resetPasswordForm(): string
    {
        return $this->view('auth/reset-password', ['title' => '重置密码']);
    }

    /**
     * 处理重置密码
     */
    public function resetPassword(): void
    {
        $email = Session::get('reset_email');
        $code  = $this->request->input('verify_code');
        $password = $this->request->input('password');
        $passwordConfirm = $this->request->input('password_confirmation');

        if (!$email) {
            Session::flash('error', '请先通过邮箱验证');
            $this->redirect('/forgot-password');
            return;
        }

        if ($password !== $passwordConfirm) {
            Session::flash('error', '两次输入的密码不一致');
            $this->back();
            return;
        }

        if (strlen($password) < 8 || strlen($password) > 20 ||
            !preg_match('/[a-zA-Z]/', $password) || !preg_match('/\d/', $password)) {
            Session::flash('error', '密码需8-20位且包含字母和数字');
            $this->back();
            return;
        }

        if (!$this->checkVerifyCode($email, $code, 'reset_password')) {
            Session::flash('error', '验证码错误或已过期');
            $this->back();
            return;
        }

        // 更新密码
        $this->db()->table('users')->where('email', $email)->update([
            'password'   => password_hash($password, PASSWORD_BCRYPT),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $this->markCodeUsed($email, 'reset_password');
        Session::forget('reset_email');
        Session::flash('success', '密码重置成功，请使用新密码登录');
        $this->redirect('/login');
    }

    // ─── 私有辅助方法 ────────────────────────────────────────

    /**
     * 邮箱验证页面
     */
    public function verifyEmailForm(): string
    {
        $this->requireLogin();
        return $this->view('auth/verify-email', ['title' => '邮箱验证']);
    }

    /**
     * 处理邮箱验证
     */
    public function verifyEmail(): void
    {
        $this->requireLogin();
        $code = $this->request->input('verify_code', '');
        $user = $this->db()->table('users')->where('id', $this->userId())->first();

        if (app_config('debug')) {
            // 开发模式：任意6位数字通过
            if (preg_match('/^\d{6}$/', $code)) {
                $this->db()->table('users')->where('id', $this->userId())->update([
                    'verification_level' => 1,
                ]);
                Session::put('user_verification_level', 1);
                Session::flash('success', '邮箱验证成功！现在可以发布和接受委托了');
                $this->redirect('/profile');
                return;
            }
        } else {
            if ($this->checkVerifyCode($user['email'] ?? '', $code, 'bind')) {
                $this->db()->table('users')->where('id', $this->userId())->update([
                    'verification_level' => 1,
                ]);
                Session::put('user_verification_level', 1);
                Session::flash('success', '邮箱验证成功！现在可以发布和接受委托了');
                $this->redirect('/profile');
                return;
            }
        }

        Session::flash('error', '验证码错误或已过期');
        $this->back();
    }

    /**
     * 检查验证码
     */
    private function checkVerifyCode(string $email, ?string $code, string $type): bool
    {
        if (!$code) return false;

        $record = $this->db()->table('email_verifications')
            ->where('email', $email)
            ->where('type', $type)
            ->where('is_used', 0)
            ->orderBy('created_at', 'DESC')
            ->first();

        if (!$record) return false;

        // 检查是否过期
        if (strtotime($record['expires_at']) < time()) return false;

        // 检查验证码
        return $record['code'] === $code;
    }

    /**
     * 标记验证码已使用
     */
    private function markCodeUsed(string $email, string $type): void
    {
        $this->db()->table('email_verifications')
            ->where('email', $email)
            ->where('type', $type)
            ->where('is_used', 0)
            ->update(['is_used' => 1]);
    }

    /**
     * 发送邮件（简易实现）
     */
    private function sendEmail(string $to, string $subject, string $body): bool
    {
        // 如果配置了邮件服务器则发送
        $mailHost = env('MAIL_HOST');
        if (!$mailHost) {
            return false; // 开发环境，未配置邮件
        }

        // 使用PHP原生mail发送
        $headers = "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
        $headers .= "From: " . env('MAIL_FROM_ADDRESS', 'noreply@xueyoubang.com') . "\r\n";

        return @mail($to, $subject, $body, $headers);
    }
}
