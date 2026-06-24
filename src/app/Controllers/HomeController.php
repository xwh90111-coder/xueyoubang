<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;

/**
 * 首页控制器
 */
class HomeController extends Controller
{
    /**
     * 身份切换（委托人 ↔ 帮手）
     */
    public function switchRole(): void
    {
        $current = Session::get('user_role', 'client');
        $new = ($current === 'client') ? 'helper' : 'client';
        Session::put('user_role', $new);
        $label = ($new === 'client') ? '委托人模式' : '帮手模式';
        Session::flash('success', "已切换到{$label}");
        $this->back();
    }

    /**
     * 首页
     */
    public function index(): string
    {
        // 获取最新委托（前6条）
        $latestTasks = $this->db()->table('tasks')
            ->where('status', 'pending')
            ->orderBy('created_at', 'DESC')
            ->limit(6)
            ->get();

        // 获取统计数据（如果表已存在且有数据）
        $stats = [
            'total_tasks'    => $this->db()->table('tasks')->count(),
            'total_users'    => $this->db()->table('users')->count(),
            'completed_tasks'=> $this->db()->table('tasks')->where('status', 'completed')->count(),
        ];

        // 获取公告
        $announcements = $this->db()->table('announcements')
            ->orderBy('created_at', 'DESC')
            ->limit(3)
            ->get();

        return $this->view('home/index', [
            'title'         => '学友帮 - 校园委托交易平台',
            'latestTasks'   => $latestTasks,
            'stats'         => $stats,
            'announcements' => $announcements,
        ]);
    }
}
