<?php
$layout = 'main';
$blocked = $blocked ?? [];
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <h5 class="fw-bold mb-3"><i class="bi bi-slash-circle me-2"></i>黑名单</h5>
            <p class="text-muted small mb-3">被加入黑名单的用户将无法接受你的委托、向你发送私信或看到你发布的委托。</p>

            <?php if (empty($blocked)): ?>
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center py-5 text-muted">
                    <i class="bi bi-shield-check display-4 d-block mb-2"></i>
                    <p>黑名单为空</p>
                </div>
            </div>
            <?php else: ?>
            <div class="list-group shadow-sm">
                <?php foreach ($blocked as $b): ?>
                <div class="list-group-item d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center">
                        <img src="<?= e($b['avatar'] ?? '/assets/images/default-avatar.svg') ?>"
                             class="rounded-circle me-3" width="44" height="44" alt=""
                             onerror="this.onerror=null;this.src='/assets/images/default-avatar.svg'">
                        <div>
                            <span class="fw-bold"><?= e($b['nickname']) ?></span>
                            <br>
                            <small class="text-muted">拉黑时间：<?= $b['created_at'] ?></small>
                        </div>
                    </div>
                    <button class="btn btn-sm btn-outline-success" onclick="unblock(<?= $b['id'] ?>, this)">
                        <i class="bi bi-arrow-repeat me-1"></i>解除
                    </button>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function unblock(userId, btn) {
    fetch('/blacklist/' + userId, {
        method: 'DELETE',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': '<?= csrf_token() ?>'
        }
    }).then(r => r.json()).then(d => {
        if (d.success) {
            btn.closest('.list-group-item').remove();
            location.reload();
        }
    });
}
</script>
