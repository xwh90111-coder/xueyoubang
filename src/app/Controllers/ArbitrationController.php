<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;

/**
 * 仲裁控制器
 */
class ArbitrationController extends Controller
{
    /**
     * 仲裁申请页面
     */
    public function create(int $taskId): string
    {
        $this->requireLogin();
        $userId = $this->userId();

        $task = $this->db()->table('tasks')->find($taskId);
        if (!$task) abort(404, '委托不存在');
        if (!in_array($task['status'], ['submitted', 'dispute'])) {
            Session::flash('error', '当前状态无法申请仲裁');
            $this->redirect('/tasks/' . $taskId);
            return '';
        }

        // 只有委托人和帮手可以申请
        if ($task['user_id'] !== $userId && $task['helper_id'] !== $userId) {
            Session::flash('error', '无权操作');
            $this->redirect('/tasks/' . $taskId);
            return '';
        }

        // 检查是否已有仲裁
        $existing = $this->db()->table('arbitrations')->where('task_id', $taskId)->first();

        return $this->view('arbitration/create', [
            'title'    => '申请仲裁',
            'task'     => $task,
            'existing' => $existing,
        ]);
    }

    /**
     * 提交仲裁申请
     */
    public function store(int $taskId): void
    {
        $this->requireLogin();
        $userId = $this->userId();

        $task = $this->db()->table('tasks')->find($taskId);
        if (!$task || !in_array($task['status'], ['submitted', 'dispute'])) {
            Session::flash('error', '当前状态无法申请仲裁');
            $this->back();
            return;
        }

        // 检查重复
        if ($this->db()->table('arbitrations')->where('task_id', $taskId)->exists()) {
            Session::flash('error', '该委托已存在仲裁案件');
            $this->back();
            return;
        }

        $reason = $this->request->input('reason', '');
        if (mb_strlen($reason) < 10) {
            Session::flash('error', '请详细描述纠纷原因（至少10字）');
            $this->back();
            return;
        }

        $initiatorType = ($task['user_id'] === $userId) ? 'client' : 'helper';

        $this->db()->transaction(function ($db) use ($task, $taskId, $userId, $reason, $initiatorType) {
            // 创建仲裁
            $db->table('arbitrations')->insert([
                'task_id'         => $taskId,
                'initiator_id'    => $userId,
                'initiator_type'  => $initiatorType,
                'reason'          => $reason,
                'status'          => 'pending_negotiation',
                'created_at'      => date('Y-m-d H:i:s'),
                'updated_at'      => date('Y-m-d H:i:s'),
            ]);

            // 更新委托状态
            $db->table('tasks')->where('id', $taskId)->update([
                'status'     => 'dispute',
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

            // 生成系统建议
            $this->generateSystemSuggestion($taskId, $task);

            // 通知对方和管理员
            $otherParty = ($initiatorType === 'client') ? $task['helper_id'] : $task['user_id'];
            $db->table('notifications')->insert([
                'user_id' => $otherParty, 'type' => 'arbitration_started',
                'title' => '对方已申请仲裁', 'content' => "委托「{$task['title']}」对方已申请仲裁",
                'data' => json_encode(['task_id' => $taskId]), 'created_at' => date('Y-m-d H:i:s'),
            ]);
        });

        Session::flash('success', '仲裁申请已提交，请等待处理');
        $this->redirect('/arbitration/' . $taskId);
    }

    /**
     * 仲裁详情页（使用 task_id 查找）
     */
    public function show(int $taskId): string
    {
        $this->requireLogin();

        $arb = $this->db()->table('arbitrations')->where('task_id', $taskId)->first();
        if (!$arb) abort(404, '仲裁案件不存在');

        $task = $this->db()->table('tasks')->find($taskId);
        $client = $this->db()->table('users')->find($task['user_id']);
        $helper = $this->db()->table('users')->find($task['helper_id']);

        // 获取证据
        $evidence = $this->db()->table('task_evidences')->where('task_id', $taskId)->first();
        $evidenceImages = [];
        if ($evidence) {
            $evidenceImages = $this->db()->table('evidence_images')->where('evidence_id', $evidence['id'])->get();
        }

        // 获取私信记录
        $messages = $this->db()->query(
            "SELECT m.*, s.nickname as sender_name FROM messages m
             JOIN users s ON s.id = m.sender_id
             WHERE m.task_id = :tid OR (m.sender_id = :c AND m.receiver_id = :h) OR (m.sender_id = :h2 AND m.receiver_id = :c2)
             ORDER BY m.created_at ASC LIMIT 50",
            ['tid' => $taskId, 'c' => $task['user_id'], 'h' => $task['helper_id'],
             'h2' => $task['helper_id'], 'c2' => $task['user_id']]
        );

        return $this->view('arbitration/show', [
            'title'          => '仲裁详情',
            'arb'            => $arb,
            'task'           => $task,
            'client'         => $client,
            'helper'         => $helper,
            'evidence'       => $evidence,
            'evidenceImages' => $evidenceImages,
            'messages'       => $messages,
        ]);
    }

    /**
     * 接受系统建议
     */
    public function acceptSuggestion(int $taskId): void
    {
        $this->requireLogin();

        $arb = $this->db()->table('arbitrations')->where('task_id', $taskId)->first();
        if (!$arb || $arb['status'] !== 'system_suggested') {
            $this->jsonError('当前状态不允许此操作');
            return;
        }

        $ratio = $arb['system_suggestion_ratio'];
        $task  = $this->db()->table('tasks')->find($taskId);

        // 执行分账
        $this->executeRuling($task, $ratio, '双方接受系统建议');

        $this->db()->table('arbitrations')->where('task_id', $taskId)->update([
            'final_ratio' => $ratio, 'status' => 'resolved',
            'admin_note'  => '双方接受系统建议', 'resolved_at' => date('Y-m-d H:i:s'),
        ]);

        $this->jsonSuccess('已接受系统建议，酬金已按比例分配');
    }

    /**
     * 拒绝系统建议（进入管理员终裁）
     */
    public function rejectSuggestion(int $taskId): void
    {
        $this->requireLogin();

        $arb = $this->db()->table('arbitrations')->where('task_id', $taskId)->first();
        if (!$arb || $arb['status'] !== 'system_suggested') {
            $this->jsonError('当前状态不允许此操作');
            return;
        }

        $this->db()->table('arbitrations')->where('task_id', $taskId)->update([
            'status' => 'pending_admin', 'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $task = $this->db()->table('tasks')->find($taskId);
        $this->createNotification($task['user_id'], 'arbitration_escalated',
            '仲裁已升级', "委托「{$task['title']}」的仲裁已提交管理员终裁", $taskId);
        $this->createNotification($task['helper_id'], 'arbitration_escalated',
            '仲裁已升级', "委托「{$task['title']}」的仲裁已提交管理员终裁", $taskId);

        $this->jsonSuccess('已提交管理员终裁，请等待裁定结果');
    }

    // ─── 私有方法 ──────────────────────────────────────────

    /**
     * 生成系统分账建议
     */
    private function generateSystemSuggestion(int $taskId, array $task): void
    {
        // 简单算法：根据凭证完整度计算建议比例
        $evidence = $this->db()->table('task_evidences')->where('task_id', $taskId)->first();
        $evidenceScore = 0;

        if ($evidence) {
            if (mb_strlen($evidence['description'] ?? '') >= 30) $evidenceScore += 30;
            elseif (mb_strlen($evidence['description'] ?? '') >= 10) $evidenceScore += 15;

            $imgCount = $this->db()->table('evidence_images')->where('evidence_id', $evidence['id'])->count();
            $evidenceScore += min($imgCount * 15, 45);

            // 是否在截止前提交
            if (strtotime($task['submitted_at'] ?? '') <= strtotime($task['deadline'])) {
                $evidenceScore += 25;
            }
        }

        $ratio = max(0, min(100, $evidenceScore));

        $note = match(true) {
            $ratio >= 80 => '凭证较完整且在截止前提交，建议全额支付',
            $ratio >= 50 => '凭证部分完整，建议支付' . $ratio . '%酬金',
            $ratio > 0  => '凭证不够完整，建议支付' . $ratio . '%酬金',
            default     => '未提交有效凭证，建议全额退款',
        };

        $this->db()->table('arbitrations')->where('task_id', $taskId)->update([
            'system_suggestion_ratio' => $ratio,
            'system_suggestion_note'  => $note,
            'status'                 => 'system_suggested',
            'suggested_at'           => date('Y-m-d H:i:s'),
            'updated_at'             => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * 执行分账裁定
     */
    private function executeRuling(array $task, int $helperRatio, string $note): void
    {
        $helperAmount = (int) ceil($task['reward'] * $helperRatio / 100);
        $refundAmount = $task['reward'] - $helperAmount;

        $this->db()->transaction(function ($db) use ($task, $helperAmount, $refundAmount) {
            // 解冻委托人
            $db->table('wallets')->where('user_id', $task['user_id'])->update([
                'balance'        => $db->queryOne('SELECT balance FROM wallets WHERE user_id=:uid', ['uid' => $task['user_id']])['balance'] + $refundAmount,
                'frozen_balance' => $db->queryOne('SELECT frozen_balance FROM wallets WHERE user_id=:uid', ['uid' => $task['user_id']])['frozen_balance'] - $task['reward'],
            ]);

            // 帮手收款
            if ($helperAmount > 0 && $task['helper_id']) {
                $helperWallet = $db->table('wallets')->where('user_id', $task['helper_id'])->first();
                if ($helperWallet) {
                    $db->table('wallets')->where('user_id', $task['helper_id'])->update([
                        'balance'      => $helperWallet['balance'] + $helperAmount,
                        'total_income' => $helperWallet['total_income'] + $helperAmount,
                    ]);
                }
            }

            // 更新委托
            $db->table('tasks')->where('id', $task['id'])->update([
                'status'       => 'completed',
                'completed_at' => date('Y-m-d H:i:s'),
                'updated_at'   => date('Y-m-d H:i:s'),
            ]);
        });
    }

    private function createNotification(int $userId, string $type, string $title, string $content, ?int $taskId = null): void
    {
        $this->db()->table('notifications')->insert([
            'user_id' => $userId, 'type' => $type, 'title' => $title, 'content' => $content,
            'data' => $taskId ? json_encode(['task_id' => $taskId]) : null,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }
}
