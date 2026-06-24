<?php

namespace App\Controllers;

use App\Core\Controller;

/**
 * 通知控制器
 */
class NotificationController extends Controller
{
    public function index(): string
    {
        $this->requireLogin();
        $page = (int) $this->request->query('page', 1);

        $result = $this->db()->table('notifications')
            ->where('user_id', $this->userId())
            ->orderBy('created_at', 'DESC')
            ->paginate(20, $page);

        return $this->view('notifications/index', [
            'title'         => '消息通知',
            'notifications' => $result['data'],
            'paginate'      => $result,
        ]);
    }

    public function markRead(int $id): void
    {
        $this->db()->table('notifications')
            ->where('id', $id)->where('user_id', $this->userId())
            ->update(['is_read' => 1, 'read_at' => date('Y-m-d H:i:s')]);
        $this->jsonSuccess('已读');
    }

    public function markAllRead(): void
    {
        $this->db()->execute(
            'UPDATE notifications SET is_read=1, read_at=NOW() WHERE user_id=:uid AND is_read=0',
            ['uid' => $this->userId()]
        );
        $this->jsonSuccess('全部已读');
    }

    public function preferences(): string
    {
        $prefs = $this->db()->table('notification_preferences')->where('user_id', $this->userId())->first();
        return $this->view('notifications/preferences', [
            'title' => '通知设置', 'prefs' => $prefs,
        ]);
    }

    public function updatePreferences(): void
    {
        $data = ['user_id' => $this->userId()];
        foreach (['task_notify','dispute_notify','review_notify','system_notify','message_notify'] as $k) {
            $data[$k] = $this->request->input($k) ? 1 : 0;
        }
        $data['quiet_start'] = $this->request->input('quiet_start') ?: null;
        $data['quiet_end']   = $this->request->input('quiet_end') ?: null;

        if ($this->db()->table('notification_preferences')->where('user_id', $this->userId())->exists()) {
            $this->db()->table('notification_preferences')->where('user_id', $this->userId())->update($data);
        } else {
            $this->db()->table('notification_preferences')->insert($data);
        }
        \App\Core\Session::flash('success', '通知设置已保存');
        $this->back();
    }
}
