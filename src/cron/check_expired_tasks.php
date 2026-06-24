<?php
/**
 * 定时任务：检查超时委托并自动取消
 * 建议每分钟运行一次：* * * * * php /path/to/cron/check_expired_tasks.php
 */

require_once dirname(__DIR__) . '/bootstrap/app.php';

use App\Core\Database;

$db = Database::getInstance();
$now = date('Y-m-d H:i:s');

// 1. 进行中超时：帮手接单后超时未提交凭证
$expiredTasks = $db->query(
    "SELECT * FROM tasks WHERE status = 'in_progress' AND deadline < :now",
    ['now' => $now]
);

foreach ($expiredTasks as $task) {
    $db->transaction(function ($db) use ($task) {
        // 退回酬金给委托人
        $db->table('wallets')->where('user_id', $task['user_id'])->update([
            'balance'        => $db->queryOne('SELECT balance FROM wallets WHERE user_id=:uid', ['uid' => $task['user_id']])['balance'] + $task['reward'],
            'frozen_balance' => $db->queryOne('SELECT frozen_balance FROM wallets WHERE user_id=:uid', ['uid' => $task['user_id']])['frozen_balance'] - $task['reward'],
        ]);

        // 更新委托状态
        $db->table('tasks')->where('id', $task['id'])->update([
            'status'        => 'expired',
            'cancel_reason' => '超过截止时间，系统自动取消',
            'cancel_by'     => 'system',
            'cancelled_at'  => date('Y-m-d H:i:s'),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);

        // 帮手扣信用分
        $user = $db->table('users')->find($task['helper_id']);
        $newScore = max(0, ($user['credit_score'] ?? 60) - 5);
        $db->table('users')->where('id', $task['helper_id'])->update([
            'credit_score' => $newScore,
            'credit_level' => match(true) {
                $newScore >= 90 => 'excellent', $newScore >= 75 => 'good',
                $newScore >= 60 => 'normal', default => 'poor',
            },
        ]);
        $db->table('credit_logs')->insert([
            'user_id' => $task['helper_id'], 'change_amount' => -5,
            'score_before' => $user['credit_score'] ?? 60, 'score_after' => $newScore,
            'reason' => '委托超时未完成', 'related_task_id' => $task['id'],
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        // 通知双方
        $db->table('notifications')->insert([
            ['user_id' => $task['user_id'], 'type' => 'task_expired', 'title' => '委托已超时自动取消',
             'content' => "委托「{$task['title']}」已超过截止时间，系统自动取消，酬金已退回", 'data' => json_encode(['task_id' => $task['id']]), 'created_at' => $now],
            ['user_id' => $task['helper_id'], 'type' => 'task_expired', 'title' => '委托已超时自动取消',
             'content' => "您接的委托「{$task['title']}」已超时，系统自动取消，信用分-5", 'data' => json_encode(['task_id' => $task['id']]), 'created_at' => $now],
        ]);
    });

    echo "[{$now}] Task #{$task['id']} expired, auto-cancelled.\n";
}

// 2. 待接受委托超过截止时间：无人接单自动取消
$pendingExpired = $db->query(
    "SELECT * FROM tasks WHERE status = 'pending' AND deadline < :now",
    ['now' => $now]
);

foreach ($pendingExpired as $task) {
    $db->transaction(function ($db) use ($task) {
        $db->table('wallets')->where('user_id', $task['user_id'])->update([
            'balance'        => $db->queryOne('SELECT balance FROM wallets WHERE user_id=:uid', ['uid' => $task['user_id']])['balance'] + $task['reward'],
            'frozen_balance' => $db->queryOne('SELECT frozen_balance FROM wallets WHERE user_id=:uid', ['uid' => $task['user_id']])['frozen_balance'] - $task['reward'],
        ]);

        $db->table('tasks')->where('id', $task['id'])->update([
            'status' => 'expired', 'cancel_reason' => '无人接单，委托过期', 'cancel_by' => 'system',
            'cancelled_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $db->table('notifications')->insert([
            'user_id' => $task['user_id'], 'type' => 'task_expired', 'title' => '委托已过期',
            'content' => "委托「{$task['title']}」无人接单已过期，酬金已退回",
            'data' => json_encode(['task_id' => $task['id']]), 'created_at' => $now,
        ]);
    });

    echo "[{$now}] Pending task #{$task['id']} expired, refunded.\n";
}

echo "[{$now}] check_expired_tasks completed.\n";
