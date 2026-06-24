<?php

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Session;

class ArbitrationController extends Controller
{
    public function index(): string
    {
        $status = $this->request->query('status', '');
        $page = (int) $this->request->query('page', 1);
        $query = $this->db()->table('arbitrations');
        if ($status) $query->where('status', $status);
        $result = $query->orderBy('created_at', 'DESC')->paginate(20, $page);

        foreach ($result['data'] as &$a) {
            $t = $this->db()->table('tasks')->find($a['task_id']);
            $a['task_title'] = $t['title'] ?? '';
        }
        return $this->adminView('admin/arbitrations', [
            'title' => '仲裁管理', 'arbs' => $result['data'], 'paginate' => $result,
            'status' => $status, 'currentAdminPage' => 'arbitrations',
        ]);
    }

    public function show(int $id): string
    {
        $arb = $this->db()->queryOne("SELECT a.*, t.title as task_title, t.reward, t.user_id as client_id, t.helper_id
            FROM arbitrations a JOIN tasks t ON t.id=a.task_id WHERE a.id=:id", ['id' => $id]);
        if (!$arb) abort(404);
        $client = $this->db()->table('users')->find($arb['client_id']);
        $helper = $this->db()->table('users')->find($arb['helper_id']);
        $evidence = $this->db()->table('task_evidences')->where('task_id', $arb['task_id'])->first();
        $messages = $this->db()->query(
            "SELECT m.*, s.nickname as sender_name FROM messages m JOIN users s ON s.id=m.sender_id
             WHERE (m.sender_id=:c AND m.receiver_id=:h) OR (m.sender_id=:h2 AND m.receiver_id=:c2) ORDER BY m.created_at LIMIT 50",
            ['c'=>$arb['client_id'],'h'=>$arb['helper_id'],'h2'=>$arb['helper_id'],'c2'=>$arb['client_id']]
        );
        return $this->adminView('admin/arbitration_detail', [
            'title' => '仲裁详情', 'arb' => $arb, 'client' => $client, 'helper' => $helper,
            'evidence' => $evidence, 'messages' => $messages, 'currentAdminPage' => 'arbitrations',
        ]);
    }

    public function rule(int $id): void
    {
        $ratio = (int) $this->request->input('ratio', 50);
        $note = $this->request->input('note', '');

        $arb = $this->db()->table('arbitrations')->find($id);
        if (!$arb || $arb['status'] === 'resolved') {
            Session::flash('error', '该案件无法裁定');
            $this->back(); return;
        }

        $task = $this->db()->table('tasks')->find($arb['task_id']);
        $helperAmount = (int) ceil($task['reward'] * $ratio / 100);
        $refundAmount = $task['reward'] - $helperAmount;

        $this->db()->transaction(function ($db) use ($task, $arb, $id, $ratio, $note, $helperAmount, $refundAmount) {
            // 解冻+退款给委托人
            $db->table('wallets')->where('user_id', $task['user_id'])->update([
                'balance' => $db->queryOne('SELECT balance FROM wallets WHERE user_id=:uid',['uid'=>$task['user_id']])['balance'] + $refundAmount,
                'frozen_balance' => $db->queryOne('SELECT frozen_balance FROM wallets WHERE user_id=:uid',['uid'=>$task['user_id']])['frozen_balance'] - $task['reward'],
            ]);
            // 帮手收款
            if ($helperAmount > 0 && $task['helper_id']) {
                $hw = $db->table('wallets')->where('user_id', $task['helper_id'])->first();
                if ($hw) $db->table('wallets')->where('user_id', $task['helper_id'])->update([
                    'balance' => $hw['balance'] + $helperAmount, 'total_income' => $hw['total_income'] + $helperAmount,
                ]);
            }
            // 更新仲裁
            $db->table('arbitrations')->where('id', $id)->update([
                'final_ratio' => $ratio, 'admin_id' => Session::get('admin_id'),
                'admin_note' => $note, 'status' => 'resolved', 'resolved_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            $db->table('tasks')->where('id', $task['id'])->update([
                'status' => 'completed', 'completed_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
            ]);
            // 通知
            foreach ([$task['user_id'], $task['helper_id']] as $uid) {
                if ($uid) $db->table('notifications')->insert([
                    'user_id' => $uid, 'type' => 'arbitration_resolved', 'title' => '仲裁已有结果',
                    'content' => "委托「{$task['title']}」仲裁完成：帮手获得{$ratio}%酬金", 'data' => json_encode(['task_id' => $task['id']]),
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
            }
        });
        Session::flash('success', '裁定完成');
        $this->redirect('/admin/arbitrations');
    }

    public function adminView(string $tpl, array $data): string
    {
        $data['admin_name'] = Session::get('admin_name');
        $data['flash_success'] = Session::getFlash('success');
        $data['flash_error'] = Session::getFlash('error');
        return \App\Core\View::render($tpl, $data);
    }
}
