<?php
/**
 * 定时任务：凭证提交24小时后自动确认付款
 * 建议每5分钟运行一次：*/5 * * * * php /path/to/cron/auto_confirm_tasks.php
 */

require_once dirname(__DIR__) . '/bootstrap/app.php';

use App\Core\Database;

$db = Database::getInstance();
$now = date('Y-m-d H:i:s');

// 查询凭证提交超过24小时但未确认的委托
$tasks = $db->query(
    "SELECT * FROM tasks WHERE status = 'submitted' AND submitted_at < DATE_SUB(:now, INTERVAL 24 HOUR)",
    ['now' => $now]
);

$commissionRate = 5; // 佣金比例

foreach ($tasks as $task) {
    $commission = (int) ceil($task['reward'] * $commissionRate / 100);
    $helperAmount = $task['reward'] - $commission;

    $db->transaction(function ($db) use ($task, $commission, $helperAmount) {
        // 委托人解冻
        $db->table('wallets')->where('user_id', $task['user_id'])->update([
            'frozen_balance' => $db->queryOne('SELECT frozen_balance FROM wallets WHERE user_id=:uid', ['uid' => $task['user_id']])['frozen_balance'] - $task['reward'],
        ]);

        // 帮手收款
        $helperWallet = $db->table('wallets')->where('user_id', $task['helper_id'])->first();
        if ($helperWallet) {
            $db->table('wallets')->where('user_id', $task['helper_id'])->update([
                'balance'      => $helperWallet['balance'] + $helperAmount,
                'total_income' => $helperWallet['total_income'] + $helperAmount,
            ]);

            $db->table('transactions')->insert([
                'user_id' => $task['helper_id'], 'task_id' => $task['id'], 'type' => 'payment',
                'amount' => $helperAmount, 'balance_before' => $helperWallet['balance'],
                'balance_after' => $helperWallet['balance'] + $helperAmount,
                'description' => '委托完成收入（系统自动确认）', 'created_at' => date('Y-m-d H:i:s'),
            ]);
        }

        // 更新委托
        $db->table('tasks')->where('id', $task['id'])->update([
            'status'       => 'auto_confirmed',
            'completed_at' => date('Y-m-d H:i:s'),
            'updated_at'   => date('Y-m-d H:i:s'),
        ]);

        // 信用分
        $helper = $db->table('users')->find($task['helper_id']);
        $newScore = min(100, ($helper['credit_score'] ?? 60) + 2);
        $db->table('users')->where('id', $task['helper_id'])->update([
            'credit_score' => $newScore,
            'credit_level' => match(true) {
                $newScore >= 90 => 'excellent', $newScore >= 75 => 'good',
                $newScore >= 60 => 'normal', default => 'poor',
            },
        ]);
    });

    echo "[{$now}] Task #{$task['id']} auto-confirmed.\n";
}

echo "[{$now}] auto_confirm_tasks completed. Processed: " . count($tasks) . " tasks.\n";
