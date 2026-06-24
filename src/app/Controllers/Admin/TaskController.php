<?php

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Session;

class TaskController extends Controller
{
    public function index(): string
    {
        $status = $this->request->query('status', '');
        $page = (int) $this->request->query('page', 1);
        $query = $this->db()->table('tasks');
        if ($status) $query->where('status', $status);
        $result = $query->orderBy('created_at', 'DESC')->paginate(20, $page);

        foreach ($result['data'] as &$t) {
            $u = $this->db()->table('users')->find($t['user_id']);
            $t['client_name'] = $u['nickname'] ?? '';
            if ($t['helper_id']) {
                $h = $this->db()->table('users')->find($t['helper_id']);
                $t['helper_name'] = $h['nickname'] ?? '';
            }
        }
        return $this->adminView('admin/tasks', [
            'title' => '委托管理', 'tasks' => $result['data'], 'paginate' => $result,
            'status' => $status, 'currentAdminPage' => 'tasks',
        ]);
    }

    public function show(int $id): string
    {
        $task = $this->db()->table('tasks')->find($id);
        if (!$task) abort(404);
        $client = $this->db()->table('users')->find($task['user_id']);
        $helper = $task['helper_id'] ? $this->db()->table('users')->find($task['helper_id']) : null;
        return $this->adminView('admin/task_detail', [
            'title' => '委托详情', 'task' => $task, 'client' => $client, 'helper' => $helper, 'currentAdminPage' => 'tasks',
        ]);
    }

    public function remove(int $id): void
    {
        $reason = $this->request->input('reason', '管理员下架');
        $task = $this->db()->table('tasks')->find($id);
        if ($task && in_array($task['status'], ['pending', 'in_progress'])) {
            $this->db()->transaction(function ($db) use ($task, $reason) {
                $db->table('wallets')->where('user_id', $task['user_id'])->update([
                    'balance' => $db->queryOne('SELECT balance FROM wallets WHERE user_id=:uid', ['uid'=>$task['user_id']])['balance'] + $task['reward'],
                    'frozen_balance' => $db->queryOne('SELECT frozen_balance FROM wallets WHERE user_id=:uid', ['uid'=>$task['user_id']])['frozen_balance'] - $task['reward'],
                ]);
                $db->table('tasks')->where('id', $id)->update([
                    'status' => 'cancelled', 'cancel_reason' => $reason, 'cancel_by' => 'admin',
                    'cancelled_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
                ]);
            });
        }
        Session::flash('success', '委托已下架');
        $this->back();
    }

    public function restore(int $id): void
    {
        $task = $this->db()->table('tasks')->find($id);
        if ($task && $task['status'] === 'cancelled' && $task['cancel_by'] === 'admin') {
            // 重新冻结酬金
            $wallet = $this->db()->table('wallets')->where('user_id', $task['user_id'])->first();
            if ($wallet && $wallet['balance'] >= $task['reward']) {
                $this->db()->table('wallets')->where('user_id', $task['user_id'])->update([
                    'balance' => $wallet['balance'] - $task['reward'],
                    'frozen_balance' => $wallet['frozen_balance'] + $task['reward'],
                ]);
                $this->db()->table('tasks')->where('id', $id)->update([
                    'status' => 'pending', 'helper_id' => null, 'cancelled_at' => null,
                    'cancel_reason' => null, 'cancel_by' => null, 'updated_at' => date('Y-m-d H:i:s'),
                ]);
                Session::flash('success', '委托已恢复');
            } else {
                Session::flash('error', '委托人余额不足，无法恢复');
            }
        }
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
