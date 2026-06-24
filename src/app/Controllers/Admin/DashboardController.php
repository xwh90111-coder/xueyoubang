<?php

namespace App\Controllers\Admin;

use App\Core\Controller;

class DashboardController extends Controller
{
    public function index(): string
    {
        $db = $this->db();
        $today = date('Y-m-d');

        $stats = [
            'today_tasks'  => $db->queryOne("SELECT COUNT(*) as c FROM tasks WHERE DATE(created_at)=:d", ['d' => $today])['c'] ?? 0,
            'today_done'   => $db->queryOne("SELECT COUNT(*) as c FROM tasks WHERE DATE(completed_at)=:d", ['d' => $today])['c'] ?? 0,
            'pending_arbs' => $db->table('arbitrations')->where('status', 'pending_admin')->count(),
            'active_users' => $db->queryOne("SELECT COUNT(*) as c FROM users WHERE last_login_at > DATE_SUB(NOW(), INTERVAL 7 DAY)")['c'] ?? 0,
            'total_tasks'  => $db->table('tasks')->count(),
            'total_users'  => $db->table('users')->count(),
            'commission'   => $db->queryOne("SELECT COALESCE(SUM(-amount),0) as c FROM transactions WHERE type='commission'")['c'] ?? 0,
        ];

        $recent = $db->query('SELECT t.*, u.nickname FROM tasks t JOIN users u ON u.id=t.user_id ORDER BY t.created_at DESC LIMIT 10');

        return $this->adminView('admin/dashboard', [
            'title' => '仪表盘', 'stats' => $stats, 'recent' => $recent, 'currentAdminPage' => 'dashboard',
        ]);
    }

    private function adminView(string $tpl, array $data = []): string
    {
        $data['admin_name'] = \App\Core\Session::get('admin_name');
        $data['flash_success'] = \App\Core\Session::getFlash('success');
        $data['flash_error'] = \App\Core\Session::getFlash('error');
        return \App\Core\View::render($tpl, $data, true);
    }
}
