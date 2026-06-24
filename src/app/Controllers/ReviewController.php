<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;

/**
 * 评价控制器
 */
class ReviewController extends Controller
{
    /**
     * 我的评价列表
     */
    public function index(): string
    {
        $this->requireLogin();
        $userId = $this->userId();

        // 收到的评价
        $received = $this->db()->query(
            "SELECT r.*, u.nickname as reviewer_name, t.title as task_title
             FROM reviews r
             JOIN users u ON u.id = r.reviewer_id
             JOIN tasks t ON t.id = r.task_id
             WHERE r.reviewee_id = :uid
             ORDER BY r.created_at DESC
             LIMIT 30",
            ['uid' => $userId]
        );

        // 给出的评价
        $given = $this->db()->query(
            "SELECT r.*, u.nickname as reviewee_name, t.title as task_title
             FROM reviews r
             JOIN users u ON u.id = r.reviewee_id
             JOIN tasks t ON t.id = r.task_id
             WHERE r.reviewer_id = :uid
             ORDER BY r.created_at DESC
             LIMIT 30",
            ['uid' => $userId]
        );

        // 评分统计
        $stats = $this->db()->queryOne(
            'SELECT AVG(overall_rating) as avg_rating, COUNT(*) as total FROM reviews WHERE reviewee_id = :uid',
            ['uid' => $userId]
        );

        return $this->view('review/index', [
            'title'    => '我的评价',
            'received' => $received,
            'given'    => $given,
            'stats'    => $stats,
        ]);
    }

    /**
     * 评价表单页
     */
    public function create(int $taskId): string
    {
        $this->requireLogin();
        $userId = $this->userId();

        $task = $this->db()->table('tasks')->find($taskId);
        if (!$task || $task['status'] !== 'completed') {
            Session::flash('error', '只能评价已完成的委托');
            $this->redirect('/tasks/' . $taskId);
            return '';
        }

        // 确定角色
        $isClient = ($task['user_id'] === $userId);
        $isHelper = ($task['helper_id'] === $userId);
        if (!$isClient && !$isHelper) {
            Session::flash('error', '无权评价');
            $this->redirect('/tasks/' . $taskId);
            return '';
        }

        // 检查是否已评价
        $exists = $this->db()->table('reviews')
            ->where('task_id', $taskId)
            ->where('reviewer_id', $userId)
            ->exists();

        if ($exists) {
            Session::flash('error', '已评价过该委托');
            $this->redirect('/tasks/' . $taskId);
            return '';
        }

        $targetUser = $isClient ? $this->db()->table('users')->find($task['helper_id'])
                                : $this->db()->table('users')->find($task['user_id']);

        return $this->view('review/create', [
            'title'      => '评价',
            'task'       => $task,
            'isClient'   => $isClient,
            'targetUser' => $targetUser,
        ]);
    }

    /**
     * 提交评价
     */
    public function store(int $taskId): void
    {
        $this->requireLogin();
        $userId = $this->userId();

        $task = $this->db()->table('tasks')->find($taskId);
        if (!$task || $task['status'] !== 'completed') {
            Session::flash('error', '只能评价已完成的委托');
            $this->back();
            return;
        }

        $isClient = ($task['user_id'] === $userId);
        $isHelper = ($task['helper_id'] === $userId);
        if (!$isClient && !$isHelper) {
            Session::flash('error', '无权评价');
            $this->back();
            return;
        }

        // 去重
        if ($this->db()->table('reviews')->where('task_id', $taskId)->where('reviewer_id', $userId)->exists()) {
            Session::flash('error', '已评价过');
            $this->back();
            return;
        }

        $revieweeId = $isClient ? $task['helper_id'] : $task['user_id'];
        $overall    = (int) $this->request->input('overall_rating', 5);
        $content    = $this->request->input('content', '');

        $data = [
            'task_id'     => $taskId,
            'reviewer_id' => $userId,
            'reviewee_id' => $revieweeId,
            'overall_rating' => $overall,
            'content'     => mb_substr($content, 0, 500),
            'created_at'  => date('Y-m-d H:i:s'),
        ];

        // 委托人评价帮手
        if ($isClient) {
            $data['quality_rating']     = (int) $this->request->input('quality_rating', 5);
            $data['attitude_rating']    = (int) $this->request->input('attitude_rating', 5);
            $data['punctuality_rating'] = (int) $this->request->input('punctuality_rating', 5);
        } else {
            $data['accuracy_rating'] = (int) $this->request->input('accuracy_rating', 5);
            $data['payment_rating']  = (int) $this->request->input('payment_rating', 5);
        }

        $this->db()->table('reviews')->insert($data);

        // 信用分奖励（交易完成时已+2，此处仅5星额外+1）
        if ($overall == 5) {
            $this->adjustCredit($revieweeId, 1, '获得5星好评', $taskId);
        }

        Session::flash('success', '评价成功！');
        $this->redirect('/tasks/' . $taskId);
    }

    /**
     * 评价申诉
     */
    public function appeal(int $reviewId): void
    {
        $this->requireLogin();

        $review = $this->db()->table('reviews')->find($reviewId);
        if (!$review || $review['reviewee_id'] !== $this->userId()) {
            $this->jsonError('无权申诉');
            return;
        }

        $reason = $this->request->input('reason', '');
        if (mb_strlen($reason) < 10) {
            $this->jsonError('申诉理由至少10个字符');
            return;
        }

        $this->db()->table('review_appeals')->insert([
            'review_id'   => $reviewId,
            'appellant_id'=> $this->userId(),
            'reason'      => $reason,
            'status'      => 'pending',
            'created_at'  => date('Y-m-d H:i:s'),
        ]);

        $this->jsonSuccess('申诉已提交，请等待管理员审核');
    }

    /**
     * 调整信用分
     */
    private function adjustCredit(int $userId, int $change, string $reason, ?int $taskId = null): void
    {
        $user = $this->db()->table('users')->find($userId);
        if (!$user) return;

        $newScore = max(0, min(100, ($user['credit_score'] ?? 60) + $change));
        $level = match(true) {
            $newScore >= 90 => 'excellent', $newScore >= 75 => 'good',
            $newScore >= 60 => 'normal', default => 'poor',
        };

        $this->db()->table('users')->where('id', $userId)->update([
            'credit_score' => $newScore, 'credit_level' => $level,
        ]);
        $this->db()->table('credit_logs')->insert([
            'user_id' => $userId, 'change_amount' => $change,
            'score_before' => $user['credit_score'] ?? 60, 'score_after' => $newScore,
            'reason' => $reason, 'related_task_id' => $taskId,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }
}
