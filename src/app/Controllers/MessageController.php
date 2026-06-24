<?php

namespace App\Controllers;

use App\Core\Controller;

/**
 * 私信控制器
 */
class MessageController extends Controller
{
    /**
     * 私信列表（联系人列表）
     */
    public function index(): string
    {
        $this->requireLogin();
        $userId = $this->userId();

        // 获取所有有过私信往来的用户和最后一条消息
        $contacts = $this->db()->query(
            "SELECT
                CASE WHEN m.sender_id = :uid THEN m.receiver_id ELSE m.sender_id END as contact_id,
                u.nickname, u.avatar,
                m.content as last_message, m.created_at as last_time, m.message_type,
                SUM(CASE WHEN m.receiver_id = :uid2 AND m.is_read = 0 THEN 1 ELSE 0 END) as unread
             FROM messages m
             JOIN users u ON u.id = CASE WHEN m.sender_id = :uid3 THEN m.receiver_id ELSE m.sender_id END
             WHERE (m.sender_id = :uid4 OR m.receiver_id = :uid5)
             GROUP BY contact_id, u.nickname, u.avatar, m.content, m.created_at, m.message_type
             ORDER BY m.created_at DESC",
            ['uid' => $userId, 'uid2' => $userId, 'uid3' => $userId, 'uid4' => $userId, 'uid5' => $userId]
        );

        return $this->view('messages/index', [
            'title'    => '我的私信',
            'contacts' => $contacts,
        ]);
    }

    /**
     * 与某用户的聊天记录
     */
    public function conversation(int $userId): string
    {
        $this->requireLogin();
        $myId = $this->userId();

        $contact = $this->db()->table('users')->find($userId);
        if (!$contact) abort(404, '用户不存在');

        // 获取聊天记录
        $messages = $this->db()->query(
            "SELECT * FROM messages
             WHERE (sender_id = :a AND receiver_id = :b) OR (sender_id = :c AND receiver_id = :d)
             ORDER BY created_at ASC
             LIMIT 100",
            ['a' => $myId, 'b' => $userId, 'c' => $userId, 'd' => $myId]
        );

        // 标记对方消息为已读
        $this->db()->execute(
            "UPDATE messages SET is_read = 1, read_at = NOW() WHERE sender_id = :sid AND receiver_id = :rid AND is_read = 0",
            ['sid' => $userId, 'rid' => $myId]
        );

        return $this->view('messages/conversation', [
            'title'    => '与 ' . $contact['nickname'] . ' 的对话',
            'contact'  => $contact,
            'messages' => $messages,
        ]);
    }

    /**
     * 发送消息
     */
    public function send(int $userId): void
    {
        $this->requireLogin();
        $myId = $this->userId();

        // 检查黑名单
        if ($this->db()->table('user_blacklists')
            ->where('user_id', $userId)->where('blocked_id', $myId)->exists()) {
            $this->jsonError('对方已将你拉黑，无法发送消息');
            return;
        }

        $content = trim($this->request->input('content', ''));
        if (mb_strlen($content) < 1 || mb_strlen($content) > 500) {
            $this->jsonError('消息长度需要1-500个字符');
            return;
        }

        $this->db()->table('messages')->insert([
            'sender_id'   => $myId,
            'receiver_id' => $userId,
            'content'     => $content,
            'message_type'=> 'text',
            'created_at'  => date('Y-m-d H:i:s'),
        ]);

        $this->jsonSuccess('发送成功');
    }

    /**
     * 未读消息数 (AJAX)
     */
    public function unreadCount(): void
    {
        $this->requireLogin();
        $count = $this->db()->queryOne(
            'SELECT COUNT(*) as cnt FROM messages WHERE receiver_id = :uid AND is_read = 0',
            ['uid' => $this->userId()]
        );
        $this->jsonSuccess('', ['count' => (int)($count['cnt'] ?? 0)]);
    }
}
