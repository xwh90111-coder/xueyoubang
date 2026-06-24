<?php
$layout = 'main';
$follows = $follows ?? [];
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <h5 class="fw-bold mb-3"><i class="bi bi-heart me-2"></i>我的关注</h5>

            <?php if (empty($follows)): ?>
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center py-5 text-muted">
                    <i class="bi bi-heart display-4 d-block mb-2"></i>
                    <p>还没有关注任何人</p>
                    <a href="/hall" class="btn btn-outline-primary btn-sm">去任务大厅看看</a>
                </div>
            </div>
            <?php else: ?>
            <div class="list-group shadow-sm">
                <?php foreach ($follows as $f): ?>
                <div class="list-group-item d-flex align-items-center justify-content-between">
                    <a href="/profile/<?= $f['id'] ?>" class="d-flex align-items-center text-decoration-none flex-grow-1">
                        <img src="<?= e($f['avatar'] ?? '/assets/images/default-avatar.svg') ?>"
                             class="rounded-circle me-3" width="44" height="44" alt=""
                             onerror="this.onerror=null;this.src='/assets/images/default-avatar.svg'"
                             style="object-fit: cover;">
                        <div>
                            <span class="fw-bold text-dark"><?= e($f['nickname']) ?></span>
                            <br>
                            <span class="badge <?= credit_level_badge($f['credit_level'] ?? 'normal') ?> small"><?= $f['credit_score'] ?>分</span>
                        </div>
                    </a>
                    <button class="btn btn-sm btn-outline-danger" onclick="unfollow(<?= $f['id'] ?>, this)">
                        取消关注
                    </button>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function unfollow(userId, btn) {
    if (!confirm('确定取消关注？')) return;
    fetch('/follow/' + userId, {
        method: 'DELETE',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': '<?= csrf_token() ?>'
        }
    }).then(r => r.json()).then(d => {
        if (d.success) {
            btn.closest('.list-group-item').remove();
        }
    });
}
</script>
