<?php

namespace App\Controllers;

use App\Core\Controller;

class DashboardController extends Controller
{
    public function index(): string
    {
        $this->requireLogin();
        $userId = $this->userId();

        $stats = [
            'published' => $this->db()->table('tasks')->where('user_id', $userId)->count(),
            'completed' => $this->db()->table('tasks')->where('user_id', $userId)->where('status', 'completed')->count(),
            'in_progress' => $this->db()->table('tasks')->where('user_id', $userId)->whereIn('status', ['pending','in_progress','submitted'])->count(),
            'accepted' => $this->db()->table('tasks')->where('helper_id', $userId)->count(),
            'earned' => $this->db()->queryOne('SELECT COALESCE(SUM(amount),0) as c FROM transactions WHERE user_id=:uid AND type="payment"', ['uid'=>$userId])['c'] ?? 0,
        ];

        return $this->view('dashboard/index', [
            'title' => '数据面板', 'stats' => $stats,
        ]);
    }
}
