<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;

/**
 * 委托控制器 - 发布/管理/草稿/模板
 */
class TaskController extends Controller
{
    /**
     * 发布委托页面
     */
    public function create(): string
    {
        $this->requireLogin();

        // 获取分类树
        $categories = $this->getCategoryTree();

        // 获取用户技能标签（用于快捷填入）
        $mySkills = $this->db()->table('user_skills')->where('user_id', $this->userId())->get();

        // 获取草稿（如果有）
        $draftCount = $this->db()->table('tasks')->where('user_id', $this->userId())->where('status', 'draft')->count();

        return $this->view('tasks/create', [
            'title'      => '发布委托',
            'categories' => $categories,
            'mySkills'   => $mySkills,
            'draftCount' => $draftCount,
        ]);
    }

    /**
     * 处理发布委托
     */
    public function store(): void
    {
        $this->requireLogin();

        $userId = $this->userId();
        $config = app_config();

        // 获取表单数据（注意：不经过 validate 的 HTML 转义，因为 description 是富文本）
        $title       = trim(strip_tags($this->request->input('title', '')));
        $categoryId  = (int) $this->request->input('category_id', 0);
        $description = $this->request->input('description', '');
        $reward      = (int) $this->request->input('reward', 0);
        $deadline    = $this->request->input('deadline', '');
        $acceptMode  = $this->request->input('accept_mode', 'instant');
        $requiredSkills = $this->request->input('required_skills', '');
        $draftId     = $this->request->input('draft_id');

        // ─── 校验 ───
        $errors = [];

        if (mb_strlen($title) < 1 || mb_strlen($title) > 100) {
            $errors[] = '标题需要1-100个字符';
        }
        if ($categoryId <= 0) {
            $errors[] = '请选择委托分类';
        }
        if (mb_strlen(strip_tags($description)) < 10) {
            $errors[] = '详细描述至少10个字符';
        }
        if ($reward < $config['reward_range']['min'] || $reward > $config['reward_range']['max']) {
            $errors[] = "酬金需在{$config['reward_range']['min']}-{$config['reward_range']['max']}学友币之间";
        }
        if (empty($deadline) || strtotime($deadline) <= time()) {
            $errors[] = '截止时间必须晚于当前时间';
        }
        if (!in_array($acceptMode, ['instant', 'apply'])) {
            $acceptMode = 'instant';
        }

        // 检查用户资格
        $user = $this->db()->table('users')->find($userId);
        $verificationLevel = (int) ($user['verification_level'] ?? 0);
        $limits = $config['task_limits'][$verificationLevel] ?? $config['task_limits'][0];

        if ($limits['max_active'] <= 0) {
            $errors[] = '请先完成校园邮箱验证后再发布委托';
        }

        // 检查进行中委托数
        $activeCount = $this->db()->table('tasks')
            ->where('user_id', $userId)
            ->whereIn('status', ['pending', 'in_progress', 'submitted'])
            ->count();

        if ($activeCount >= $limits['max_active']) {
            $errors[] = "您同时最多只能有{$limits['max_active']}个进行中的委托";
        }

        // 检查冻结总额
        $frozenTotal = $this->db()->queryOne(
            'SELECT SUM(reward) as total FROM tasks WHERE user_id = :uid AND status IN ("pending","in_progress","submitted")',
            ['uid' => $userId]
        );
        $currentFrozen = (int) ($frozenTotal['total'] ?? 0);

        if (($currentFrozen + $reward) > $limits['max_frozen']) {
            $errors[] = "冻结酬金总额不能超过{$limits['max_frozen']}学友币（当前已冻结{$currentFrozen}）";
        }

        // 检查余额
        $wallet = $this->db()->table('wallets')->where('user_id', $userId)->first();
        if (!$wallet || $wallet['balance'] < $reward) {
            $errors[] = '余额不足，请先充值学友币';
        }

        // 违禁词检测
        $bannedWords = ['代考', '替考', '作弊', '代写论文', '代课签到'];
        foreach ($bannedWords as $word) {
            if (str_contains($title . $description, $word)) {
                $errors[] = "委托内容包含违规词汇「{$word}」，请修改后重试";
                break;
            }
        }

        if (!empty($errors)) {
            Session::flash('error', implode('<br>', $errors));
            Session::put('_old_input', $this->request->all());
            $this->back();
            return;
        }

        // ─── 发布 ───
        $taskId = $this->db()->transaction(function ($db) use ($userId, $title, $categoryId, $description, $reward, $deadline, $acceptMode, $requiredSkills, $draftId) {

            // 冻结酬金
            $db->table('wallets')->where('user_id', $userId)->update([
                'balance'        => $db->queryOne('SELECT balance FROM wallets WHERE user_id = :uid', ['uid' => $userId])['balance'] - $reward,
                'frozen_balance' => $db->queryOne('SELECT frozen_balance FROM wallets WHERE user_id = :uid', ['uid' => $userId])['frozen_balance'] + $reward,
            ]);

            // 记录冻结交易
            $walletAfter = $db->queryOne('SELECT * FROM wallets WHERE user_id = :uid', ['uid' => $userId]);
            $db->table('transactions')->insert([
                'user_id'        => $userId,
                'type'           => 'freeze',
                'amount'         => -$reward,
                'balance_before' => $walletAfter['balance'] + $reward,
                'balance_after'  => $walletAfter['balance'],
                'description'    => '发布委托冻结酬金',
                'created_at'     => date('Y-m-d H:i:s'),
            ]);

            // 解析技能标签
            $skills = $requiredSkills ? array_map('trim', explode(',', $requiredSkills)) : [];
            $skills = array_filter($skills);

            // 创建委托
            $taskData = [
                'user_id'         => $userId,
                'title'           => $title,
                'category_id'     => $categoryId,
                'description'     => $description,
                'reward'          => $reward,
                'deadline'        => $deadline,
                'accept_mode'     => $acceptMode,
                'required_skills' => !empty($skills) ? json_encode($skills) : null,
                'status'          => 'pending',
                'created_at'      => date('Y-m-d H:i:s'),
                'updated_at'      => date('Y-m-d H:i:s'),
            ];

            // 如果是草稿转发布，更新草稿
            if ($draftId) {
                $draft = $db->table('tasks')->where('id', $draftId)->where('user_id', $userId)->where('status', 'draft')->first();
                if ($draft) {
                    $db->table('tasks')->where('id', $draftId)->update($taskData);
                    return (int) $draftId;
                }
            }

            return $db->table('tasks')->insert($taskData);
        });

        // 处理图片上传
        $this->handleTaskImages($taskId);

        Session::flash('success', '委托发布成功！酬金已冻结');
        $this->redirect('/tasks/' . $taskId);
    }

    /**
     * 保存草稿 (AJAX)
     */
    public function saveDraft(): void
    {
        $this->requireLogin();

        $title       = $this->request->input('title', '');
        $categoryId  = $this->request->input('category_id', 0);
        $description = $this->request->input('description', '');
        $reward      = $this->request->input('reward', 0);
        $deadline    = $this->request->input('deadline', '');
        $acceptMode  = $this->request->input('accept_mode', 'instant');
        $draftId     = $this->request->input('draft_id', 0);

        $data = [
            'user_id'     => $this->userId(),
            'title'       => $title ?: '未命名委托',
            'category_id' => $categoryId ?: 1,
            'description' => $description,
            'reward'      => $reward ?: 5,
            'deadline'    => $deadline ?: date('Y-m-d H:i:s', time() + 86400),
            'accept_mode' => $acceptMode,
            'status'      => 'draft',
            'updated_at'  => date('Y-m-d H:i:s'),
        ];

        if ($draftId && $this->db()->table('tasks')->where('id', $draftId)->where('user_id', $this->userId())->where('status', 'draft')->exists()) {
            $this->db()->table('tasks')->where('id', $draftId)->update($data);
            $savedId = (int) $draftId;
        } else {
            $data['created_at'] = date('Y-m-d H:i:s');
            $savedId = $this->db()->table('tasks')->insert($data);
        }

        $this->jsonSuccess('草稿已保存', ['draft_id' => $savedId]);
    }

    /**
     * 草稿列表
     */
    public function drafts(): string
    {
        $this->requireLogin();

        $drafts = $this->db()->table('tasks')
            ->where('user_id', $this->userId())
            ->where('status', 'draft')
            ->orderBy('updated_at', 'DESC')
            ->get();

        return $this->view('tasks/drafts', [
            'title'  => '草稿箱',
            'drafts' => $drafts,
        ]);
    }

    /**
     * 编辑草稿（跳转到发布页并填充）
     */
    public function editDraft(int $id): void
    {
        $this->requireLogin();

        $draft = $this->db()->table('tasks')
            ->where('id', $id)
            ->where('user_id', $this->userId())
            ->where('status', 'draft')
            ->first();

        if (!$draft) {
            Session::flash('error', '草稿不存在');
            $this->redirect('/tasks/draft');
            return;
        }

        Session::put('_old_input', [
            'title'        => $draft['title'],
            'category_id'  => $draft['category_id'],
            'description'  => $draft['description'],
            'reward'       => $draft['reward'],
            'deadline'     => $draft['deadline'],
            'accept_mode'  => $draft['accept_mode'],
            'required_skills' => $draft['required_skills'] ? implode(',', json_decode($draft['required_skills'], true)) : '',
            'draft_id'     => $draft['id'],
        ]);

        $this->redirect('/tasks/create');
    }

    /**
     * 我的委托模板列表
     */
    public function templates(): string
    {
        $this->requireLogin();

        $templates = $this->db()->table('task_templates')
            ->where('user_id', $this->userId())
            ->orderBy('created_at', 'DESC')
            ->get();

        return $this->view('tasks/templates', [
            'title'     => '委托模板',
            'templates' => $templates,
        ]);
    }

    /**
     * 保存模板
     */
    public function saveTemplate(): void
    {
        $this->requireLogin();

        $name       = $this->request->input('name', '未命名模板');
        $title      = $this->request->input('title', '');
        $categoryId = $this->request->input('category_id', 0);
        $description= $this->request->input('description', '');
        $reward     = $this->request->input('reward', 0);
        $acceptMode = $this->request->input('accept_mode', 'instant');
        $skills     = $this->request->input('required_skills', '');

        $count = $this->db()->table('task_templates')->where('user_id', $this->userId())->count();
        if ($count >= 20) {
            $this->jsonError('模板数量已达上限（20个）');
            return;
        }

        $this->db()->table('task_templates')->insert([
            'user_id'         => $this->userId(),
            'name'            => $name,
            'title'           => $title,
            'category_id'     => $categoryId,
            'description'     => $description,
            'reward'          => $reward,
            'accept_mode'     => $acceptMode,
            'required_skills' => $skills ? json_encode(array_map('trim', explode(',', $skills))) : null,
            'created_at'      => date('Y-m-d H:i:s'),
        ]);

        $this->jsonSuccess('模板保存成功');
    }

    /**
     * 删除模板
     */
    public function deleteTemplate(int $id): void
    {
        $this->requireLogin();

        $this->db()->table('task_templates')
            ->where('id', $id)
            ->where('user_id', $this->userId())
            ->delete();

        $this->jsonSuccess('模板已删除');
    }

    /**
     * 我的委托列表
     */
    public function myTasks(): string
    {
        $this->requireLogin();

        $status = $this->request->query('status', 'all');
        $page   = (int) $this->request->query('page', 1);

        $query = $this->db()->table('tasks')->where('user_id', $this->userId());

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $result = $query->orderBy('created_at', 'DESC')->paginate(15, $page);

        // 获取每个委托的帮手信息
        foreach ($result['data'] as &$task) {
            if ($task['helper_id']) {
                $helper = $this->db()->table('users')->find($task['helper_id']);
                $task['helper_nickname'] = $helper['nickname'] ?? '未知';
                $task['helper_avatar']   = $helper['avatar'] ?? null;
            }
        }

        return $this->view('tasks/my-tasks', [
            'title'  => '我的委托',
            'tasks'  => $result['data'],
            'paginate'=> $result,
            'status' => $status,
        ]);
    }

    /**
     * 委托详情页
     */
    public function show(int $id): string
    {
        $task = $this->db()->table('tasks')->find($id);
        if (!$task) abort(404, '委托不存在');

        // 获取委托人信息
        $client = $this->db()->table('users')->find($task['user_id']);

        // 获取帮手信息
        $helper = null;
        if ($task['helper_id']) {
            $helper = $this->db()->table('users')->find($task['helper_id']);
        }

        // 获取图片
        $images = $this->db()->table('task_images')->where('task_id', $id)->orderBy('sort_order')->get();

        // 获取凭证
        $evidence = null;
        $evidenceImages = [];
        if (in_array($task['status'], ['submitted', 'completed', 'dispute', 'auto_confirmed'])) {
            $evidence = $this->db()->table('task_evidences')->where('task_id', $id)->first();
            if ($evidence) {
                $evidenceImages = $this->db()->table('evidence_images')->where('evidence_id', $evidence['id'])->get();
            }
        }

        // 获取状态变更时间线
        $timeline = $this->buildTimeline($task);

        // 获取仲裁信息
        $arbitration = $this->db()->table('arbitrations')->where('task_id', $id)->first();

        // 获取申请数量（申请接单模式）
        $appCount = $this->db()->table('task_applications')
            ->where('task_id', $id)->where('status', 'pending')->count();

        return $this->view('tasks/show', [
            'title'           => $task['title'],
            'task'            => $task,
            'client'          => $client,
            'helper'          => $helper,
            'images'          => $images,
            'evidence'        => $evidence,
            'evidenceImages'  => $evidenceImages,
            'timeline'        => $timeline,
            'arbitration'     => $arbitration,
            'appCount'        => $appCount,
        ]);
    }

    /**
     * 编辑委托页面
     */
    public function edit(int $id): string
    {
        $this->requireLogin();

        $task = $this->db()->table('tasks')->where('id', $id)->where('user_id', $this->userId())->first();
        if (!$task) abort(404, '委托不存在');
        if ($task['status'] !== 'pending') {
            Session::flash('error', '只能编辑"待接受"状态的委托');
            $this->redirect('/tasks/' . $id);
            return '';
        }

        $categories = $this->getCategoryTree();
        $images = $this->db()->table('task_images')->where('task_id', $id)->get();

        return $this->view('tasks/edit', [
            'title'      => '编辑委托',
            'task'       => $task,
            'categories' => $categories,
            'images'     => $images,
        ]);
    }

    /**
     * 更新委托
     */
    public function update(int $id): void
    {
        $this->requireLogin();

        $task = $this->db()->table('tasks')->where('id', $id)->where('user_id', $this->userId())->first();
        if (!$task || $task['status'] !== 'pending') {
            Session::flash('error', '只能编辑"待接受"状态的委托');
            $this->back();
            return;
        }

        $title       = trim(strip_tags($this->request->input('title', '')));
        $categoryId  = (int) $this->request->input('category_id', 0);
        $description = $this->request->input('description', '');
        $reward      = (int) $this->request->input('reward', 0);
        $deadline    = $this->request->input('deadline', '');

        // 简单校验
        if (mb_strlen($title) < 1 || mb_strlen($title) > 100) {
            Session::flash('error', '标题需要5-100个字符');
            $this->back();
            return;
        }

        // 如果修改了酬金，调整冻结金额
        if ($reward != $task['reward']) {
            $diff = $reward - $task['reward'];
            $wallet = $this->db()->table('wallets')->where('user_id', $this->userId())->first();

            if ($diff > 0 && $wallet['balance'] < $diff) {
                Session::flash('error', '余额不足，无法增加酬金');
                $this->back();
                return;
            }

            $this->db()->transaction(function ($db) use ($id, $reward, $diff, $task) {
                $db->table('wallets')->where('user_id', $task['user_id'])->update([
                    'balance'        => $db->queryOne('SELECT balance FROM wallets WHERE user_id = :uid', ['uid' => $task['user_id']])['balance'] - $diff,
                    'frozen_balance' => $db->queryOne('SELECT frozen_balance FROM wallets WHERE user_id = :uid', ['uid' => $task['user_id']])['frozen_balance'] + $diff,
                ]);
                $db->table('tasks')->where('id', $id)->update([
                    'title'       => $title,
                    'category_id' => $categoryId,
                    'description' => $description,
                    'reward'      => $reward,
                    'deadline'    => $deadline,
                    'updated_at'  => date('Y-m-d H:i:s'),
                ]);
            });
        } else {
            $this->db()->table('tasks')->where('id', $id)->update([
                'title'       => $title,
                'category_id' => $categoryId,
                'description' => $description,
                'deadline'    => $deadline,
                'updated_at'  => date('Y-m-d H:i:s'),
            ]);
        }

        // 处理图片
        $this->handleTaskImages($id);

        Session::flash('success', '委托修改成功');
        $this->redirect('/tasks/' . $id);
    }

    /**
     * 取消委托
     */
    public function cancel(int $id): void
    {
        $this->requireLogin();

        $task = $this->db()->table('tasks')->where('id', $id)->where('user_id', $this->userId())->first();
        if (!$task) abort(404, '委托不存在');

        if (!in_array($task['status'], ['pending', 'in_progress'])) {
            Session::flash('error', '当前状态不允许取消');
            $this->back();
            return;
        }

        $reason = $this->request->input('cancel_reason', '');

        $this->db()->transaction(function ($db) use ($task, $reason) {
            // 解冻酬金
            $db->table('wallets')->where('user_id', $task['user_id'])->update([
                'balance'        => $db->queryOne('SELECT balance FROM wallets WHERE user_id = :uid', ['uid' => $task['user_id']])['balance'] + $task['reward'],
                'frozen_balance' => $db->queryOne('SELECT frozen_balance FROM wallets WHERE user_id = :uid', ['uid' => $task['user_id']])['frozen_balance'] - $task['reward'],
            ]);

            // 更新委托
            $db->table('tasks')->where('id', $task['id'])->update([
                'status'        => 'cancelled',
                'cancel_reason' => $reason,
                'cancel_by'     => 'client',
                'cancelled_at'  => date('Y-m-d H:i:s'),
                'updated_at'    => date('Y-m-d H:i:s'),
            ]);

            // 记录退款交易
            $wallet = $db->table('wallets')->where('user_id', $task['user_id'])->first();
            $db->table('transactions')->insert([
                'user_id'        => $task['user_id'],
                'task_id'        => $task['id'],
                'type'           => 'refund',
                'amount'         => $task['reward'],
                'balance_before' => $wallet['balance'] - $task['reward'],
                'balance_after'  => $wallet['balance'],
                'description'    => '取消委托，退回冻结酬金',
                'created_at'     => date('Y-m-d H:i:s'),
            ]);

            // 如果是进行中状态，扣委托人信用分
            if ($task['status'] === 'in_progress') {
                $this->adjustCredit($task['user_id'], -3, '无故取消已接受的委托', $task['id']);
            }
        });

        // 通知帮手（如果有）
        if ($task['helper_id']) {
            $this->createNotification($task['helper_id'], 'task_cancelled',
                '委托已被取消', "委托「{$task['title']}」已被委托人取消", $task['id']);
        }

        Session::flash('success', '委托已取消，酬金已退回');
        $this->redirect('/my-tasks');
    }

    /**
     * 保存旧输入并跳转（用于模板加载）
     */
    public function loadTemplate(int $id): void
    {
        $this->requireLogin();

        $tpl = $this->db()->table('task_templates')->where('id', $id)->where('user_id', $this->userId())->first();
        if (!$tpl) {
            Session::flash('error', '模板不存在');
            $this->redirect('/tasks/create');
            return;
        }

        Session::put('_old_input', [
            'title'           => $tpl['title'],
            'category_id'     => $tpl['category_id'],
            'description'     => $tpl['description'],
            'reward'          => $tpl['reward'],
            'accept_mode'     => $tpl['accept_mode'],
            'required_skills' => $tpl['required_skills'] ? implode(',', json_decode($tpl['required_skills'], true)) : '',
        ]);

        $this->redirect('/tasks/create');
    }

    /**
     * 任务大厅
     */
    public function hall(): string
    {
        $this->requireLogin();

        $categoryId = $this->request->query('category_id');
        $rewardMin  = $this->request->query('reward_min', 0);
        $rewardMax  = $this->request->query('reward_max', 500);
        $keyword    = $this->request->query('keyword', '');
        $sort       = $this->request->query('sort', 'latest');
        $page       = (int) $this->request->query('page', 1);

        $query = $this->db()->table('tasks')->where('status', 'pending');

        // 分类筛选
        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }

        // 酬金筛选
        $query->where('reward', '>=', (int) $rewardMin)
              ->where('reward', '<=', (int) $rewardMax);

        // 关键词搜索
        if ($keyword) {
            // 使用LIKE搜索
            $sql = "SELECT id FROM tasks WHERE status='pending' AND (title LIKE :kw OR description LIKE :kw2)";
            $ids = $this->db()->query($sql, ['kw' => "%{$keyword}%", 'kw2' => "%{$keyword}%"]);
            $taskIds = array_column($ids, 'id');
            if (empty($taskIds)) {
                $taskIds = [0]; // no results
            }
            $query->whereIn('id', $taskIds);
        }

        // 排序
        match($sort) {
            'highest_reward' => $query->orderBy('reward', 'DESC'),
            'lowest_reward'  => $query->orderBy('reward', 'ASC'),
            'urgent'         => $query->orderBy('deadline', 'ASC'),
            default          => $query->orderBy('created_at', 'DESC'),
        };

        // 排除黑名单用户的委托
        $userId = $this->userId();
        $blockedIds = $this->db()->table('user_blacklists')
            ->where('user_id', $userId)->pluck('blocked_id');
        if (!empty($blockedIds)) {
            foreach ($blockedIds as $bid) {
                $query->where('user_id', '!=', $bid);
            }
        }

        $result = $query->paginate(20, $page);

        // 附加发布者信息和分类信息
        foreach ($result['data'] as &$task) {
            $client = $this->db()->table('users')->find($task['user_id']);
            $task['client_nickname'] = $client['nickname'] ?? '未知';
            $task['client_credit']   = $client['credit_score'] ?? 60;
            $task['client_level']    = $client['credit_level'] ?? 'normal';
            $task['client_avatar']   = $client['avatar'] ?? null;
        }

        // 获取所有分类用于筛选
        $categories = $this->getCategoryTree();

        return $this->view('tasks/hall', [
            'title'      => '任务大厅',
            'tasks'      => $result['data'],
            'paginate'   => $result,
            'categories' => $categories,
            'filters'    => compact('categoryId', 'rewardMin', 'rewardMax', 'keyword', 'sort'),
            'currentPage'=> 'hall',
        ]);
    }

    /**
     * 直接抢单
     */
    public function accept(int $id): void
    {
        $this->requireLogin();
        $userId = $this->userId();

        $task = $this->db()->table('tasks')->find($id);
        if (!$task || $task['status'] !== 'pending') {
            $this->jsonError('委托不存在或已被接受');
            return;
        }

        // 不能接自己的委托
        if ($task['user_id'] === $userId) {
            $this->jsonError('不能接受自己发布的委托');
            return;
        }

        // 检查接单模式
        if ($task['accept_mode'] !== 'instant') {
            $this->jsonError('该委托需要申请接单');
            return;
        }

        // 检查用户资格
        $user = $this->db()->table('users')->find($userId);
        if (($user['verification_level'] ?? 0) < 1) {
            $this->jsonError('请先完成校园邮箱验证');
            return;
        }
        if (($user['credit_score'] ?? 0) < 60) {
            $this->jsonError('信用分不足60，无法接单');
            return;
        }
        if ($user['is_banned']) {
            $this->jsonError('账号已被限制');
            return;
        }

        // 检查进行中任务数
        $activeCount = $this->db()->table('tasks')
            ->where('helper_id', $userId)
            ->whereIn('status', ['in_progress', 'submitted'])
            ->count();
        if ($activeCount >= 5) {
            $this->jsonError('同时进行的任务已达上限（5个）');
            return;
        }

        // 并发锁：使用数据库更新确保原子性
        $affected = $this->db()->execute(
            'UPDATE tasks SET status = :new_status, helper_id = :hid, accepted_at = :now, updated_at = :now2
             WHERE id = :tid AND status = :old_status AND helper_id IS NULL',
            [
                'new_status' => 'in_progress',
                'hid'        => $userId,
                'now'        => date('Y-m-d H:i:s'),
                'now2'       => date('Y-m-d H:i:s'),
                'tid'        => $id,
                'old_status' => 'pending',
            ]
        );

        if ($affected === 0) {
            $this->jsonError('手慢了一步，委托已被其他人抢走');
            return;
        }

        // 通知委托人
        $this->createNotification($task['user_id'], 'task_accepted',
            '委托已被接受', "您的委托「{$task['title']}」已被接受", $id);

        $this->jsonSuccess('接单成功！请按时完成任务');
    }

    /**
     * 申请接单
     */
    public function apply(int $id): void
    {
        $this->requireLogin();
        $userId = $this->userId();

        $task = $this->db()->table('tasks')->find($id);
        if (!$task || $task['status'] !== 'pending') {
            $this->jsonError('委托不存在或已被接受');
            return;
        }
        if ($task['user_id'] === $userId) {
            $this->jsonError('不能申请自己的委托');
            return;
        }

        // 检查是否已申请
        if ($this->db()->table('task_applications')->where('task_id', $id)->where('helper_id', $userId)->exists()) {
            $this->jsonError('您已申请过该委托，请等待委托人确认');
            return;
        }

        $reason = $this->request->input('reason', '');
        if (mb_strlen($reason) < 5 || mb_strlen($reason) > 200) {
            $this->jsonError('申请理由需要5-200个字符');
            return;
        }

        $this->db()->table('task_applications')->insert([
            'task_id'    => $id,
            'helper_id'  => $userId,
            'reason'     => $reason,
            'status'     => 'pending',
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        // 通知委托人
        $this->createNotification($task['user_id'], 'new_application',
            '收到新的接单申请', "您的委托「{$task['title']}」收到新的接单申请", $id);

        $this->jsonSuccess('申请已提交，请等待委托人确认');
    }

    /**
     * 查看接单申请列表（委托人视角）
     */
    public function applications(int $id): string
    {
        $this->requireLogin();

        $task = $this->db()->table('tasks')->where('id', $id)->where('user_id', $this->userId())->first();
        if (!$task) abort(404, '委托不存在');

        $apps = $this->db()->query(
            'SELECT ta.*, u.nickname, u.avatar, u.credit_score, u.credit_level
             FROM task_applications ta JOIN users u ON u.id = ta.helper_id
             WHERE ta.task_id = :tid ORDER BY ta.created_at DESC',
            ['tid' => $id]
        );

        // 获取申请者的技能标签
        foreach ($apps as &$app) {
            $app['skills'] = $this->db()->table('user_skills')->where('user_id', $app['helper_id'])->get();
        }

        return $this->view('tasks/applications', [
            'title'         => '接单申请',
            'task'          => $task,
            'applications'  => $apps,
        ]);
    }

    /**
     * 确认帮手（委托人选择）
     */
    public function confirmHelper(int $id, int $applicationId): void
    {
        $this->requireLogin();

        $task = $this->db()->table('tasks')->where('id', $id)->where('user_id', $this->userId())->first();
        if (!$task || $task['status'] !== 'pending') {
            $this->jsonError('委托状态不允许此操作');
            return;
        }

        $app = $this->db()->table('task_applications')->find($applicationId);
        if (!$app || $app['task_id'] != $id) {
            $this->jsonError('申请不存在');
            return;
        }

        $this->db()->transaction(function ($db) use ($task, $app, $id, $applicationId) {
            // 更新委托
            $db->table('tasks')->where('id', $id)->update([
                'status'      => 'in_progress',
                'helper_id'   => $app['helper_id'],
                'accepted_at' => date('Y-m-d H:i:s'),
                'updated_at'  => date('Y-m-d H:i:s'),
            ]);

            // 确认该申请
            $db->table('task_applications')->where('id', $applicationId)->update(['status' => 'accepted']);

            // 拒绝其他申请
            $db->table('task_applications')
                ->where('task_id', $id)
                ->where('id', '!=', $applicationId)
                ->update(['status' => 'rejected']);
        });

        $this->createNotification($app['helper_id'], 'application_accepted',
            '接单申请已通过', "您对「{$task['title']}」的接单申请已被委托人确认", $id);

        $this->jsonSuccess('已确认帮手');
    }

    /**
     * 我的任务（帮手侧）
     */
    public function myOrders(): string
    {
        $this->requireLogin();

        $status = $this->request->query('status', 'all');
        $page   = (int) $this->request->query('page', 1);

        $query = $this->db()->table('tasks')->where('helper_id', $this->userId());

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $result = $query->orderBy('accepted_at', 'DESC')->paginate(15, $page);

        // 附加委托人信息
        foreach ($result['data'] as &$task) {
            $client = $this->db()->table('users')->find($task['user_id']);
            $task['client_nickname'] = $client['nickname'] ?? '未知';
            $task['client_avatar']   = $client['avatar'] ?? null;
        }

        return $this->view('tasks/my-orders', [
            'title'    => '我的任务',
            'tasks'    => $result['data'],
            'paginate' => $result,
            'status'   => $status,
            'currentPage' => 'task',
        ]);
    }

    /**
     * 提交凭证页面
     */
    public function submitForm(int $id): string
    {
        $this->requireLogin();
        $userId = $this->userId();

        $task = $this->db()->table('tasks')->where('id', $id)->where('helper_id', $userId)->first();
        if (!$task) abort(404, '任务不存在');
        if ($task['status'] !== 'in_progress') {
            Session::flash('error', '任务当前状态不允许提交凭证');
            $this->redirect('/tasks/' . $id);
            return '';
        }

        return $this->view('tasks/submit', [
            'title' => '提交完成凭证',
            'task'  => $task,
        ]);
    }

    /**
     * 处理凭证提交
     */
    public function submitEvidence(int $id): void
    {
        $this->requireLogin();
        $userId = $this->userId();

        $task = $this->db()->table('tasks')->where('id', $id)->where('helper_id', $userId)->first();
        if (!$task || $task['status'] !== 'in_progress') {
            Session::flash('error', '任务状态不允许提交凭证');
            $this->back();
            return;
        }

        // 检查是否超时
        if (strtotime($task['deadline']) < time()) {
            Session::flash('error', '已超过截止时间，无法提交凭证');
            $this->back();
            return;
        }

        $description = $this->request->input('description', '');
        if (mb_strlen($description) < 10 || mb_strlen($description) > 500) {
            Session::flash('error', '完成说明需要10-500个字符');
            $this->back();
            return;
        }

        $this->db()->transaction(function ($db) use ($task, $id, $userId, $description) {
            // 创建凭证
            $evidenceId = $db->table('task_evidences')->insert([
                'task_id'      => $id,
                'helper_id'    => $userId,
                'description'  => $description,
                'submitted_at' => date('Y-m-d H:i:s'),
            ]);

            // 处理凭证图片
            $this->handleEvidenceImages($evidenceId);

            // 更新委托状态
            $db->table('tasks')->where('id', $id)->update([
                'status'       => 'submitted',
                'submitted_at' => date('Y-m-d H:i:s'),
                'updated_at'   => date('Y-m-d H:i:s'),
            ]);
        });

        // 通知委托人
        $this->createNotification($task['user_id'], 'evidence_submitted',
            '帮手已提交完成凭证', "委托「{$task['title']}」的帮手已提交完成凭证，请及时验收", $id);

        Session::flash('success', '完成凭证已提交，请等待委托人验收');
        $this->redirect('/tasks/' . $id);
    }

    /**
     * 放弃任务
     */
    public function abandon(int $id): void
    {
        $this->requireLogin();
        $userId = $this->userId();

        $task = $this->db()->table('tasks')->where('id', $id)->where('helper_id', $userId)->first();
        if (!$task || $task['status'] !== 'in_progress') {
            Session::flash('error', '任务状态不允许放弃');
            $this->back();
            return;
        }

        $this->db()->transaction(function ($db) use ($task, $id, $userId) {
            // 委托回到待接受状态
            $db->table('tasks')->where('id', $id)->update([
                'status'      => 'pending',
                'helper_id'   => null,
                'accepted_at' => null,
                'updated_at'  => date('Y-m-d H:i:s'),
            ]);

            // 扣信用分
            $this->adjustCredit($userId, -5, '放弃已接受的任务', $id);

            // 记录放弃次数（累计3次暂停7天接单）
            $recent = $db->queryOne(
                "SELECT COUNT(*) as cnt FROM credit_logs WHERE user_id=:uid AND reason='放弃已接受的任务' AND created_at > DATE_SUB(NOW(), INTERVAL 30 DAY)",
                ['uid' => $userId]
            );
            if (($recent['cnt'] ?? 0) >= 3) {
                $db->table('users')->where('id', $userId)->update([
                    'is_banned'    => 1,
                    'banned_reason'=> '累计放弃任务3次，暂停接单7天',
                    'banned_until' => date('Y-m-d H:i:s', time() + 604800),
                ]);
            }
        });

        $this->createNotification($task['user_id'], 'helper_abandoned',
            '帮手已放弃任务', "委托「{$task['title']}」的帮手已放弃任务，委托已回到待接受状态", $id);

        Session::flash('warning', '已放弃任务，信用分-5');
        $this->redirect('/my-orders');
    }

    /**
     * 验收页面
     */
    public function verifyForm(int $id): string
    {
        $this->requireLogin();

        $task = $this->db()->table('tasks')->where('id', $id)->where('user_id', $this->userId())->first();
        if (!$task || !in_array($task['status'], ['submitted', 'dispute'])) {
            Session::flash('error', '任务状态不允许验收');
            $this->redirect('/tasks/' . $id);
            return '';
        }

        $evidence = $this->db()->table('task_evidences')->where('task_id', $id)->first();
        $evidenceImages = [];
        if ($evidence) {
            $evidenceImages = $this->db()->table('evidence_images')->where('evidence_id', $evidence['id'])->get();
        }

        return $this->view('tasks/verify', [
            'title'          => '验收委托',
            'task'           => $task,
            'evidence'       => $evidence,
            'evidenceImages' => $evidenceImages,
        ]);
    }

    /**
     * 确认付款
     */
    public function confirmPayment(int $id): void
    {
        $this->requireLogin();
        $userId = $this->userId();

        $task = $this->db()->table('tasks')->where('id', $id)->where('user_id', $userId)->first();
        if (!$task || !in_array($task['status'], ['submitted', 'dispute'])) {
            Session::flash('error', '任务状态不允许此操作');
            $this->back();
            return;
        }

        $commissionRate = app_config('platform.commission_rate', 5);
        $commission = (int) ceil($task['reward'] * $commissionRate / 100);
        $helperAmount = $task['reward'] - $commission;

        $this->db()->transaction(function ($db) use ($task, $id, $userId, $commission, $helperAmount) {
            // 委托人解冻+扣款
            $clientWallet = $db->table('wallets')->where('user_id', $userId)->first();
            $db->table('wallets')->where('user_id', $userId)->update([
                'frozen_balance' => $clientWallet['frozen_balance'] - $task['reward'],
            ]);

            // 帮手收款
            $helperWallet = $db->table('wallets')->where('user_id', $task['helper_id'])->first();
            if ($helperWallet) {
                $db->table('wallets')->where('user_id', $task['helper_id'])->update([
                    'balance'       => $helperWallet['balance'] + $helperAmount,
                    'total_income'  => $helperWallet['total_income'] + $helperAmount,
                ]);
            }

            // 更新委托状态
            $db->table('tasks')->where('id', $id)->update([
                'status'       => 'completed',
                'completed_at' => date('Y-m-d H:i:s'),
                'updated_at'   => date('Y-m-d H:i:s'),
            ]);

            // 交易流水
            $newHelperBalance = ($helperWallet['balance'] ?? 0) + $helperAmount;
            $db->table('transactions')->insert([
                'user_id' => $task['helper_id'], 'task_id' => $id, 'type' => 'payment',
                'amount' => $helperAmount, 'balance_before' => $helperWallet['balance'] ?? 0,
                'balance_after' => $newHelperBalance,
                'description' => '委托完成收入', 'created_at' => date('Y-m-d H:i:s'),
            ]);
            $db->table('transactions')->insert([
                'user_id' => $task['helper_id'], 'task_id' => $id, 'type' => 'commission',
                'amount' => -$commission, 'balance_before' => $newHelperBalance,
                'balance_after' => $newHelperBalance - $commission,
                'description' => '平台佣金', 'created_at' => date('Y-m-d H:i:s'),
            ]);
        });

        // 加分
        $this->adjustCredit($task['helper_id'], 2, '完成委托', $id);

        // 通知
        $this->createNotification($task['helper_id'], 'payment_received',
            '委托已完成，酬金已到账', "委托「{$task['title']}」已完成，酬金{$helperAmount}学友币已到账", $id);

        Session::flash('success', '验收完成！酬金已转入帮手账户（佣金' . $commissionRate . '%）');
        $this->redirect('/tasks/' . $id);
    }

    /**
     * 处理凭证图片上传
     */
    private function handleEvidenceImages(int $evidenceId): void
    {
        $files = $this->request->file('evidence_images');
        if (!$files || empty($files['name'][0])) return;

        $uploadDir = PUBLIC_PATH . '/assets/uploads/evidences';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);

        for ($i = 0; $i < min(count($files['name']), 9); $i++) {
            if ($files['error'][$i] !== UPLOAD_ERR_OK) continue;
            if ($files['size'][$i] > 5 * 1024 * 1024) continue;

            $mimeType = finfo_file($finfo, $files['tmp_name'][$i]);
            if (!in_array($mimeType, $allowedTypes)) continue;

            $ext = match($mimeType) {
                'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif',
            };
            $filename = 'evidence_' . $evidenceId . '_' . time() . '_' . $i . '.' . $ext;
            move_uploaded_file($files['tmp_name'][$i], $uploadDir . '/' . $filename);

            $this->db()->table('evidence_images')->insert([
                'evidence_id' => $evidenceId,
                'image_path'  => '/assets/uploads/evidences/' . $filename,
                'sort_order'  => $i,
                'created_at'  => date('Y-m-d H:i:s'),
            ]);
        }
        finfo_close($finfo);
    }

    // ────────────────────────────────────────────────
    // 私有辅助方法
    // ────────────────────────────────────────────────

    /**
     * 获取分类树
     */
    private function getCategoryTree(): array
    {
        $parents = $this->db()->table('task_categories')->whereNull('parent_id')->where('is_active', 1)->orderBy('sort_order')->get();
        foreach ($parents as &$parent) {
            $parent['children'] = $this->db()->table('task_categories')
                ->where('parent_id', $parent['id'])
                ->where('is_active', 1)
                ->orderBy('sort_order')
                ->get();
        }
        return $parents;
    }

    /**
     * 处理任务图片上传
     */
    private function handleTaskImages(int $taskId): void
    {
        $files = $this->request->file('images');
        if (!$files || empty($files['name'][0])) return;

        $uploadDir = PUBLIC_PATH . '/assets/uploads/tasks';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);

        // 删除旧图片
        $this->db()->table('task_images')->where('task_id', $taskId)->delete();

        for ($i = 0; $i < min(count($files['name']), 5); $i++) {
            if ($files['error'][$i] !== UPLOAD_ERR_OK) continue;
            if ($files['size'][$i] > 5 * 1024 * 1024) continue;

            $mimeType = finfo_file($finfo, $files['tmp_name'][$i]);
            if (!in_array($mimeType, $allowedTypes)) continue;

            $ext = match($mimeType) {
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/gif'  => 'gif',
            };
            $filename = 'task_' . $taskId . '_' . time() . '_' . $i . '.' . $ext;
            move_uploaded_file($files['tmp_name'][$i], $uploadDir . '/' . $filename);

            $this->db()->table('task_images')->insert([
                'task_id'    => $taskId,
                'image_path' => '/assets/uploads/tasks/' . $filename,
                'sort_order' => $i,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }
        finfo_close($finfo);
    }

    /**
     * 构建状态时间线
     */
    private function buildTimeline(array $task): array
    {
        $timeline = [];
        $timeline[] = ['time' => $task['created_at'], 'event' => '发布委托', 'icon' => 'bi-plus-circle'];

        if ($task['accepted_at']) {
            $timeline[] = ['time' => $task['accepted_at'], 'event' => '被接受', 'icon' => 'bi-person-check'];
        }
        if ($task['submitted_at']) {
            $timeline[] = ['time' => $task['submitted_at'], 'event' => '提交完成凭证', 'icon' => 'bi-upload'];
        }
        if ($task['completed_at']) {
            $timeline[] = ['time' => $task['completed_at'], 'event' => '确认完成', 'icon' => 'bi-check-circle'];
        }
        if ($task['cancelled_at']) {
            $timeline[] = ['time' => $task['cancelled_at'], 'event' => '委托取消', 'icon' => 'bi-x-circle'];
        }

        return $timeline;
    }

    /**
     * 调整用户信用分
     */
    private function adjustCredit(int $userId, int $change, string $reason, ?int $taskId = null): void
    {
        $user = $this->db()->table('users')->find($userId);
        $newScore = max(0, min(100, ($user['credit_score'] ?? 60) + $change));

        $level = match(true) {
            $newScore >= 90 => 'excellent',
            $newScore >= 75 => 'good',
            $newScore >= 60 => 'normal',
            default         => 'poor',
        };

        $this->db()->table('users')->where('id', $userId)->update([
            'credit_score' => $newScore,
            'credit_level' => $level,
        ]);

        $this->db()->table('credit_logs')->insert([
            'user_id'        => $userId,
            'change_amount'  => $change,
            'score_before'   => $user['credit_score'] ?? 60,
            'score_after'    => $newScore,
            'reason'         => $reason,
            'related_task_id'=> $taskId,
            'created_at'     => date('Y-m-d H:i:s'),
        ]);

        // 更新Session（如果扣的是自己）
        if (Session::userId() === $userId) {
            Session::put('user_credit_score', $newScore);
        }
    }

    /**
     * 创建通知
     */
    private function createNotification(int $userId, string $type, string $title, string $content, ?int $taskId = null): void
    {
        $this->db()->table('notifications')->insert([
            'user_id'    => $userId,
            'type'       => $type,
            'title'      => $title,
            'content'    => $content,
            'data'       => $taskId ? json_encode(['task_id' => $taskId]) : null,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }
}
