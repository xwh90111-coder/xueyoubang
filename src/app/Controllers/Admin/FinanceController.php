<?php

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Session;

class FinanceController extends Controller
{
    public function index(): string
    {
        $page = (int) $this->request->query('page', 1);
        $result = $this->db()->table('transactions')->orderBy('created_at', 'DESC')->paginate(30, $page);

        $stats = [
            'total_commission' => $this->db()->queryOne("SELECT COALESCE(SUM(-amount),0) as c FROM transactions WHERE type='commission'")['c'] ?? 0,
            'total_frozen' => $this->db()->queryOne('SELECT COALESCE(SUM(frozen_balance),0) as c FROM wallets')['c'] ?? 0,
            'total_balance' => $this->db()->queryOne('SELECT COALESCE(SUM(balance),0) as c FROM wallets')['c'] ?? 0,
        ];

        return $this->adminView('admin/finances', [
            'title' => '资金管理', 'transactions' => $result['data'], 'paginate' => $result,
            'stats' => $stats, 'currentAdminPage' => 'finances',
        ]);
    }

    public function transactions(): string
    {
        $page = (int) $this->request->query('page', 1);
        $result = $this->db()->table('transactions')->orderBy('created_at', 'DESC')->paginate(30, $page);
        return $this->adminView('admin/finances', [
            'title' => '资金管理', 'transactions' => $result['data'], 'paginate' => $result,
            'stats' => [
                'total_commission' => $this->db()->queryOne("SELECT COALESCE(SUM(-amount),0) as c FROM transactions WHERE type='commission'")['c'] ?? 0,
                'total_balance' => $this->db()->queryOne('SELECT COALESCE(SUM(balance),0) as c FROM wallets')['c'] ?? 0,
            ],
            'currentAdminPage' => 'finances',
        ]);
    }

    public function adjust(): void
    {
        $userId = (int) $this->request->input('user_id');
        $amount = (int) $this->request->input('amount');
        $reason = $this->request->input('reason', '管理员调整');

        $wallet = $this->db()->table('wallets')->where('user_id', $userId)->first();
        if (!$wallet) { Session::flash('error', '用户钱包不存在'); $this->back(); return; }

        $newBalance = max(0, $wallet['balance'] + $amount);
        $this->db()->table('wallets')->where('user_id', $userId)->update(['balance' => $newBalance]);
        $this->db()->table('transactions')->insert([
            'user_id' => $userId, 'type' => 'adjustment', 'amount' => $amount,
            'balance_before' => $wallet['balance'], 'balance_after' => $newBalance,
            'description' => $reason, 'operator_id' => Session::get('admin_id'), 'created_at' => date('Y-m-d H:i:s'),
        ]);
        Session::flash('success', "已调整用户#{$userId}余额，变动{$amount}学友币");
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
