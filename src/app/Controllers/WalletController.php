<?php

namespace App\Controllers;

use App\Core\Controller;

/**
 * 钱包控制器
 */
class WalletController extends Controller
{
    /**
     * 钱包首页
     */
    public function index(): string
    {
        $this->requireLogin();
        $userId = $this->userId();

        $wallet = $this->db()->table('wallets')->where('user_id', $userId)->first();

        // 近期交易
        $recentTx = $this->db()->table('transactions')
            ->where('user_id', $userId)
            ->orderBy('created_at', 'DESC')
            ->limit(10)
            ->get();

        // 月度统计
        $thisMonth = date('Y-m');
        $monthStats = $this->db()->queryOne(
            "SELECT
                COALESCE(SUM(CASE WHEN amount > 0 THEN amount ELSE 0 END), 0) as income,
                COALESCE(SUM(CASE WHEN amount < 0 THEN -amount ELSE 0 END), 0) as expense
             FROM transactions WHERE user_id = :uid AND DATE_FORMAT(created_at, '%Y-%m') = :month",
            ['uid' => $userId, 'month' => $thisMonth]
        );

        return $this->view('wallet/index', [
            'title'       => '我的钱包',
            'wallet'      => $wallet,
            'recentTx'    => $recentTx,
            'monthStats'  => $monthStats,
        ]);
    }

    /**
     * 交易记录列表
     */
    public function transactions(): string
    {
        $this->requireLogin();
        $userId = $this->userId();

        $type = $this->request->query('type', 'all');
        $page = (int) $this->request->query('page', 1);

        $query = $this->db()->table('transactions')->where('user_id', $userId);
        if ($type !== 'all') {
            $query->where('type', $type);
        }

        $result = $query->orderBy('created_at', 'DESC')->paginate(20, $page);

        // 附加委托标题
        foreach ($result['data'] as &$tx) {
            if ($tx['task_id']) {
                $task = $this->db()->queryOne('SELECT title FROM tasks WHERE id = :tid', ['tid' => $tx['task_id']]);
                $tx['task_title'] = $task['title'] ?? '';
            }
        }

        return $this->view('wallet/transactions', [
            'title'    => '交易记录',
            'transactions' => $result['data'],
            'paginate' => $result,
            'type'     => $type,
        ]);
    }
}
