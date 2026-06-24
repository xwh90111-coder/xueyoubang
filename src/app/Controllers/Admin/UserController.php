<?php

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Session;

class UserController extends Controller
{
    public function index(): string
    {
        $page = (int) $this->request->query('page', 1);
        $search = $this->request->query('search', '');
        $level = $this->request->query('level', '');

        $query = $this->db()->table('users');
        if ($search) {
            $query->whereLike('nickname', $search);
        }
        if ($level !== '') {
            $query->where('verification_level', (int) $level);
        }
        $result = $query->orderBy('created_at', 'DESC')->paginate(20, $page);

        return $this->adminView('admin/users', [
            'title' => '用户管理', 'users' => $result['data'], 'paginate' => $result,
            'search' => $search, 'level' => $level, 'currentAdminPage' => 'users',
        ]);
    }

    public function show(int $id): string
    {
        $user = $this->db()->table('users')->find($id);
        if (!$user) abort(404);
        $wallet = $this->db()->table('wallets')->where('user_id', $id)->first();
        $tasks = $this->db()->table('tasks')->where('user_id', $id)->orderBy('created_at', 'DESC')->limit(20)->get();
        $creditLogs = $this->db()->table('credit_logs')->where('user_id', $id)->orderBy('created_at', 'DESC')->limit(10)->get();
        $userSkills = $this->db()->table('user_skills')->where('user_id', $id)->get();

        return $this->adminView('admin/user_detail', [
            'title' => '用户详情', 'user' => $user, 'wallet' => $wallet,
            'tasks' => $tasks, 'creditLogs' => $creditLogs, 'userSkills' => $userSkills, 'currentAdminPage' => 'users',
        ]);
    }

    public function verify(int $id): void
    {
        $level = (int) $this->request->input('level', 1);
        $this->db()->table('users')->where('id', $id)->update(['verification_level' => $level]);
        Session::flash('success', '认证状态已更新');
        $this->back();
    }

    public function adjustCredit(int $id): void
    {
        $change = (int) $this->request->input('change', 0);
        $reason = $this->request->input('reason', '管理员手动调整');
        if ($change == 0) { Session::flash('error', '请输入有效的变动值'); $this->back(); return; }

        $user = $this->db()->table('users')->find($id);
        $newScore = max(0, min(100, ($user['credit_score'] ?? 60) + $change));

        $this->db()->table('users')->where('id', $id)->update([
            'credit_score' => $newScore,
            'credit_level' => match(true) { $newScore>=90=>'excellent', $newScore>=75=>'good', $newScore>=60=>'normal', default=>'poor' },
        ]);
        $this->db()->table('credit_logs')->insert([
            'user_id' => $id, 'change_amount' => $change, 'score_before' => $user['credit_score']??60,
            'score_after' => $newScore, 'reason' => $reason, 'operator_id' => Session::get('admin_id'),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        Session::flash('success', '信用分已调整');
        $this->back();
    }

    public function ban(int $id): void
    {
        $reason = $this->request->input('reason', '');
        $days = (int) $this->request->input('days', 0);
        $this->db()->table('users')->where('id', $id)->update([
            'is_banned' => 1, 'banned_reason' => $reason,
            'banned_until' => $days > 0 ? date('Y-m-d H:i:s', time() + $days * 86400) : null,
        ]);
        Session::flash('success', '用户已封禁');
        $this->back();
    }

    public function unban(int $id): void
    {
        $this->db()->table('users')->where('id', $id)->update([
            'is_banned' => 0, 'banned_reason' => null, 'banned_until' => null,
        ]);
        Session::flash('success', '用户已解封');
        $this->back();
    }

    public function verifySkill(): void
    {
        $skillId = (int) $this->request->input('skill_id');
        $action  = $this->request->input('action', 'approve');

        if ($action === 'approve') {
            $this->db()->table('user_skills')->where('id', $skillId)->update(['is_verified' => 1]);
            Session::flash('success', '技能认证已通过');
        } else {
            $this->db()->table('user_skills')->where('id', $skillId)->update([
                'is_verified' => 0, 'cert_image' => null,
            ]);
            Session::flash('success', '技能认证已驳回');
        }
        $this->back();
    }

    public function toggleAdmin(int $id): void
    {
        $isAdmin = (int) $this->request->input('admin', 0);
        $this->db()->table('users')->where('id', $id)->update(['is_admin' => $isAdmin]);
        Session::flash('success', $isAdmin ? '已设为管理员' : '已取消管理员权限');
        $this->back();
    }

    public function adminView(string $tpl, array $data): string
    {
        $data['admin_name'] = Session::get('admin_name');
        $data['flash_success'] = Session::getFlash('success');
        $data['flash_error'] = Session::getFlash('error');
        return \App\Core\View::render($tpl, $data);
    }
}
