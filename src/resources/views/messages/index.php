<?php
$layout = 'main';
$contacts = $contacts ?? [];
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <h5 class="fw-bold mb-3"><i class="bi bi-chat-dots me-2"></i>我的私信</h5>

            <?php if (empty($contacts)): ?>
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center py-5 text-muted">
                    <i class="bi bi-chat-dots display-4 d-block mb-2"></i>
                    <p>暂无私信记录</p>
                    <small>接受委托后，可以与对方在这里沟通</small>
                </div>
            </div>
            <?php else: ?>
            <div class="list-group shadow-sm">
                <?php foreach ($contacts as $c): ?>
                <a href="/messages/<?= $c['contact_id'] ?>"
                   class="list-group-item list-group-item-action d-flex align-items-center <?= ($c['unread'] ?? 0) > 0 ? 'fw-bold bg-primary bg-opacity-10' : '' ?>">
                    <img src="<?= e($c['avatar'] ?? '/assets/images/default-avatar.svg') ?>"
                         class="rounded-circle me-3" width="44" height="44" alt=""
                         onerror="this.onerror=null;this.src='/assets/images/default-avatar.svg'">
                    <div class="flex-grow-1 min-w-0">
                        <div class="d-flex justify-content-between">
                            <span><?= e($c['nickname']) ?></span>
                            <small class="text-muted"><?= \App\Core\View::timeAgo($c['last_time']) ?></small>
                        </div>
                        <small class="text-muted text-truncate d-block">
                            <?= e(mb_substr($c['last_message'] ?? '', 0, 50)) ?>
                        </small>
                    </div>
                    <?php if (($c['unread'] ?? 0) > 0): ?>
                    <span class="badge bg-danger rounded-pill ms-2"><?= $c['unread'] ?></span>
                    <?php endif; ?>
                </a>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
