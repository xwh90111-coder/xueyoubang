<?php
$layout = 'main';
$contact = $contact ?? [];
$messages = $messages ?? [];
$myId = auth_id();
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <!-- 头部 -->
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body py-3 d-flex align-items-center">
                    <a href="/messages" class="btn btn-sm btn-outline-secondary me-2">
                        <i class="bi bi-arrow-left"></i>
                    </a>
                    <img src="<?= e($contact['avatar'] ?? '/assets/images/default-avatar.svg') ?>"
                         class="rounded-circle me-2" width="36" height="36" alt=""
                         onerror="this.onerror=null;this.src='/assets/images/default-avatar.svg'">
                    <a href="/profile/<?= $contact['id'] ?>" class="text-decoration-none text-dark fw-bold">
                        <?= e($contact['nickname']) ?>
                    </a>
                </div>
            </div>

            <!-- 消息列表 -->
            <div class="card border-0 shadow-sm mb-3" style="min-height: 400px; max-height: 500px; overflow-y: auto;" id="messageBox">
                <div class="card-body" id="messageList">
                    <?php if (empty($messages)): ?>
                    <div class="text-center text-muted py-5">
                        <p>暂无消息，发送第一条消息开始沟通吧</p>
                    </div>
                    <?php else: ?>
                    <?php foreach ($messages as $msg):
                        $isMe = $msg['sender_id'] == $myId;
                    ?>
                    <div class="d-flex mb-2 <?= $isMe ? 'justify-content-end' : '' ?>">
                        <div class="message-bubble <?= $isMe ? 'message-sent' : 'message-received' ?>">
                            <?= e($msg['content']) ?>
                            <div class="small <?= $isMe ? 'text-white-50' : 'text-muted' ?>" style="font-size:0.65rem;">
                                <?= date('H:i', strtotime($msg['created_at'])) ?>
                                <?php if ($isMe && ($msg['is_read'] ?? 0)): ?>
                                    <i class="bi bi-check-all ms-1"></i>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- 发送框 -->
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <form id="sendForm" class="d-flex gap-2">
                        <?= csrf_field() ?>
                        <input type="text" class="form-control" id="msgInput"
                               placeholder="输入消息..." maxlength="500" autofocus>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-send"></i> 发送
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const contactId = <?= $contact['id'] ?>;
const msgBox = document.getElementById('messageBox');
const msgList = document.getElementById('messageList');
const sendForm = document.getElementById('sendForm');
const msgInput = document.getElementById('msgInput');

// 发送消息
sendForm.addEventListener('submit', function(e) {
    e.preventDefault();
    const content = msgInput.value.trim();
    if (!content) return;

    fetch('/messages/' + contactId, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': '<?= csrf_token() ?>'
        },
        body: 'content=' + encodeURIComponent(content) + '&_token=<?= csrf_token() ?>'
    }).then(r => r.json()).then(d => {
        if (d.success) {
            // 追加消息到列表
            const div = document.createElement('div');
            div.className = 'd-flex mb-2 justify-content-end';
            div.innerHTML = `<div class="message-bubble message-sent">
                ${content}
                <div class="small text-white-50" style="font-size:0.65rem;">刚刚</div>
            </div>`;
            msgList.appendChild(div);
            msgInput.value = '';
            msgBox.scrollTop = msgBox.scrollHeight;
        } else {
            alert(d.message);
        }
    });
});

// 滚动到底部
msgBox.scrollTop = msgBox.scrollHeight;

// 回车发送
msgInput.addEventListener('keypress', function(e) {
    if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        sendForm.dispatchEvent(new Event('submit'));
    }
});
</script>
