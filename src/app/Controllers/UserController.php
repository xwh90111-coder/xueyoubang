<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;

/**
 * 用户中心控制器
 */
class UserController extends Controller
{
    /**
     * 个人资料页（查看和编辑自己的资料）
     */
    public function profile(): string
    {
        $this->requireLogin();

        $user = $this->db()->table('users')->find($this->userId());
        $wallet = $this->db()->table('wallets')->where('user_id', $this->userId())->first();
        $skills = $this->db()->table('user_skills')->where('user_id', $this->userId())->get();

        // 信用分变动记录
        $creditLogs = $this->db()->table('credit_logs')
            ->where('user_id', $this->userId())
            ->orderBy('created_at', 'DESC')
            ->limit(10)
            ->get();

        // 交易统计
        $userId = $this->userId();
        $stats = [
            'published' => $this->db()->table('tasks')->where('user_id', $userId)->count(),
            'completed_as_client' => $this->db()->table('tasks')
                ->where('user_id', $userId)->where('status', 'completed')->count(),
            'completed_as_helper' => $this->db()->table('tasks')
                ->where('helper_id', $userId)->where('status', 'completed')->count(),
        ];

        return $this->view('user/profile', [
            'title'      => '个人中心',
            'user'       => $user,
            'wallet'     => $wallet,
            'skills'     => $skills,
            'creditLogs' => $creditLogs,
            'taskStats'  => $stats,
        ]);
    }

    /**
     * 更新个人资料
     */
    public function updateProfile(): void
    {
        $this->requireLogin();

        $data = $this->request->only(['nickname', 'gender', 'department', 'grade', 'bio', 'phone', 'email']);

        // 昵称校验
        if (isset($data['nickname']) && (mb_strlen($data['nickname']) < 2 || mb_strlen($data['nickname']) > 20)) {
            Session::flash('error', '昵称需要2-20个字符');
            $this->back();
            return;
        }

        // 过滤空值
        $data = array_filter($data, function ($v) { return $v !== '' && $v !== null; });

        if (!empty($data)) {
            $this->db()->table('users')->where('id', $this->userId())->update($data);

            // 更新Session中的昵称
            if (isset($data['nickname'])) {
                Session::put('user_nickname', $data['nickname']);
            }
        }

        Session::flash('success', '资料更新成功');
        $this->back();
    }

    /**
     * 上传头像
     */
    public function uploadAvatar(): void
    {
        $this->requireLogin();

        $file = $this->request->file('avatar');
        if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
            Session::flash('error', '请选择图片文件');
            $this->back();
            return;
        }

        // 验证文件类型
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mimeType, $allowedTypes)) {
            Session::flash('error', '仅支持JPG、PNG、GIF格式的图片');
            $this->back();
            return;
        }

        // 限制大小 2MB
        if ($file['size'] > 2 * 1024 * 1024) {
            Session::flash('error', '头像大小不能超过2MB');
            $this->back();
            return;
        }

        // 生成文件名并移动
        $ext = match($mimeType) {
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/gif'  => 'gif',
        };
        $filename = 'avatar_' . $this->userId() . '_' . time() . '.' . $ext;
        $uploadDir = PUBLIC_PATH . '/assets/uploads/avatars';

        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $destPath = $uploadDir . '/' . $filename;
        move_uploaded_file($file['tmp_name'], $destPath);

        // 更新数据库
        $avatarPath = '/assets/uploads/avatars/' . $filename;
        $this->db()->table('users')->where('id', $this->userId())->update(['avatar' => $avatarPath]);

        // 更新Session
        Session::put('user_avatar', $avatarPath);

        Session::flash('success', '头像更新成功');
        $this->back();
    }

    /**
     * 修改密码页面
     */
    public function passwordForm(): string
    {
        $this->requireLogin();
        return $this->view('user/password', ['title' => '修改密码']);
    }

    /**
     * 修改密码
     */
    public function updatePassword(): void
    {
        $this->requireLogin();

        $oldPassword = $this->request->input('old_password');
        $newPassword = $this->request->input('new_password');
        $confirmPassword = $this->request->input('password_confirmation');

        if ($newPassword !== $confirmPassword) {
            Session::flash('error', '两次输入的新密码不一致');
            $this->back();
            return;
        }

        if (strlen($newPassword) < 8 || strlen($newPassword) > 20 ||
            !preg_match('/[a-zA-Z]/', $newPassword) || !preg_match('/\d/', $newPassword)) {
            Session::flash('error', '密码需8-20位且包含字母和数字');
            $this->back();
            return;
        }

        // 验证原密码
        $user = $this->db()->table('users')->find($this->userId());
        if (!password_verify($oldPassword, $user['password'])) {
            Session::flash('error', '原密码不正确');
            $this->back();
            return;
        }

        $this->db()->table('users')->where('id', $this->userId())->update([
            'password' => password_hash($newPassword, PASSWORD_BCRYPT),
        ]);

        Session::flash('success', '密码修改成功');
        $this->redirect('/profile');
    }

    /**
     * 上传学生证照片（实名认证）
     */
    public function uploadStudentCard(): void
    {
        $this->requireLogin();

        $file = $this->request->file('student_card');
        if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
            Session::flash('error', '请选择学生证照片');
            $this->back();
            return;
        }

        // 验证文件
        $allowedTypes = ['image/jpeg', 'image/png'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mimeType, $allowedTypes)) {
            Session::flash('error', '仅支持JPG、PNG格式');
            $this->back();
            return;
        }

        // 保存
        $ext = $mimeType === 'image/jpeg' ? 'jpg' : 'png';
        $filename = 'student_card_' . $this->userId() . '_' . time() . '.' . $ext;
        $uploadDir = PUBLIC_PATH . '/assets/uploads/certifications';

        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        move_uploaded_file($file['tmp_name'], $uploadDir . '/' . $filename);

        $this->db()->table('users')->where('id', $this->userId())->update([
            'student_card_image' => '/assets/uploads/certifications/' . $filename,
        ]);

        Session::flash('success', '学生证照片已上传，请等待管理员审核');
        $this->back();
    }

    /**
     * 查看其他用户主页
     */
    public function show(int $id): string
    {
        $user = $this->db()->table('users')->find($id);
        if (!$user) {
            abort(404, '用户不存在');
        }

        // 获取评价统计
        $reviews = $this->db()->table('reviews')
            ->where('reviewee_id', $id)
            ->orderBy('created_at', 'DESC')
            ->limit(20)
            ->get();

        // 计算平均评分
        $avgRating = $this->db()->queryOne(
            'SELECT AVG(overall_rating) as avg_rating, COUNT(*) as total FROM reviews WHERE reviewee_id = :uid',
            ['uid' => $id]
        );

        // 技能标签
        $skills = $this->db()->table('user_skills')->where('user_id', $id)->get();

        return $this->view('user/show', [
            'title'     => $user['nickname'] . ' 的主页',
            'profileUser' => $user,
            'reviews'   => $reviews,
            'avgRating' => $avgRating,
            'skills'    => $skills,
        ]);
    }

    /**
     * 技能标签管理页面
     */
    public function skillsForm(): string
    {
        $this->requireLogin();
        $skills = $this->db()->table('user_skills')->where('user_id', $this->userId())->get();

        return $this->view('user/skills', [
            'title'  => '技能标签管理',
            'skills' => $skills,
        ]);
    }

    /**
     * 更新技能标签
     */
    public function updateSkills(): void
    {
        $this->requireLogin();

        $skillNames = $this->request->input('skills', '');
        $skillNames = array_filter(explode(',', $skillNames), fn($s) => trim($s) !== '');

        if (count($skillNames) > 10) {
            Session::flash('error', '最多添加10个技能标签');
            $this->back();
            return;
        }

        $userId = $this->userId();
        $db = $this->db();

        // 删除旧标签
        $db->table('user_skills')->where('user_id', $userId)->delete();

        // 插入新标签
        foreach ($skillNames as $name) {
            $name = trim($name);
            if (mb_strlen($name) > 0 && mb_strlen($name) <= 50) {
                $db->table('user_skills')->insert([
                    'user_id'    => $userId,
                    'skill_name' => $name,
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }

        Session::flash('success', '技能标签更新成功');
        $this->back();
    }

    /**
     * 认证技能（上传证明材料）
     */
    public function certifySkill(): void
    {
        $this->requireLogin();

        $skillId = $this->request->input('skill_id');
        $file    = $this->request->file('cert_image');

        $skill = $this->db()->table('user_skills')
            ->where('id', $skillId)
            ->where('user_id', $this->userId())
            ->first();

        if (!$skill) {
            Session::flash('error', '技能标签不存在');
            $this->back();
            return;
        }

        if ($file && $file['error'] === UPLOAD_ERR_OK) {
            $allowedTypes = ['image/jpeg', 'image/png'];
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);

            if (in_array($mimeType, $allowedTypes)) {
                $ext = $mimeType === 'image/jpeg' ? 'jpg' : 'png';
                $filename = 'skill_cert_' . $this->userId() . '_' . time() . '.' . $ext;
                $uploadDir = PUBLIC_PATH . '/assets/uploads/certifications';

                if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

                move_uploaded_file($file['tmp_name'], $uploadDir . '/' . $filename);

                $this->db()->table('user_skills')->where('id', $skillId)->update([
                    'cert_image' => '/assets/uploads/certifications/' . $filename,
                ]);
            }
        }

        Session::flash('success', '认证材料已提交，请等待管理员审核');
        $this->back();
    }

    /**
     * 我的关注
     */
    public function follows(): string
    {
        $this->requireLogin();

        $follows = $this->db()->query(
            'SELECT u.id, u.nickname, u.avatar, u.credit_score, u.credit_level, uf.created_at
             FROM user_follows uf
             JOIN users u ON u.id = uf.followed_id
             WHERE uf.follower_id = :uid
             ORDER BY uf.created_at DESC',
            ['uid' => $this->userId()]
        );

        return $this->view('user/follows', [
            'title'   => '我的关注',
            'follows' => $follows,
        ]);
    }

    /**
     * 关注用户
     */
    public function follow(int $id): void
    {
        $this->requireLogin();

        if ($id == $this->userId()) {
            $this->jsonError('不能关注自己');
            return;
        }

        try {
            $this->db()->table('user_follows')->insert([
                'follower_id' => $this->userId(),
                'followed_id' => $id,
                'created_at'  => date('Y-m-d H:i:s'),
            ]);
            $this->jsonSuccess('关注成功');
        } catch (\Throwable $e) {
            $this->jsonError('已关注该用户');
        }
    }

    /**
     * 取消关注
     */
    public function unfollow(int $id): void
    {
        $this->requireLogin();

        $this->db()->table('user_follows')
            ->where('follower_id', $this->userId())
            ->where('followed_id', $id)
            ->delete();

        $this->jsonSuccess('已取消关注');
    }

    /**
     * 黑名单
     */
    public function blacklist(): string
    {
        $this->requireLogin();

        $blocked = $this->db()->query(
            'SELECT u.id, u.nickname, u.avatar, ub.created_at, ub.reason
             FROM user_blacklists ub
             JOIN users u ON u.id = ub.blocked_id
             WHERE ub.user_id = :uid
             ORDER BY ub.created_at DESC',
            ['uid' => $this->userId()]
        );

        return $this->view('user/blacklist', [
            'title'   => '黑名单',
            'blocked' => $blocked,
        ]);
    }

    /**
     * 加入黑名单
     */
    public function addToBlacklist(int $id): void
    {
        $this->requireLogin();

        if ($id == $this->userId()) {
            $this->jsonError('不能拉黑自己');
            return;
        }

        try {
            $this->db()->table('user_blacklists')->insert([
                'user_id'    => $this->userId(),
                'blocked_id' => $id,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            $this->jsonSuccess('已加入黑名单');
        } catch (\Throwable $e) {
            $this->jsonError('该用户已在黑名单中');
        }
    }

    /**
     * 移除黑名单
     */
    public function removeFromBlacklist(int $id): void
    {
        $this->requireLogin();

        $this->db()->table('user_blacklists')
            ->where('user_id', $this->userId())
            ->where('blocked_id', $id)
            ->delete();

        $this->jsonSuccess('已移出黑名单');
    }
}
