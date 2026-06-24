<?php
$layout = 'main';
$task = $task ?? [];
$applications = $applications ?? [];
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <h5 class="fw-bold mb-1"><i class="bi bi-people me-2"></i>接单申请</h5>
            <p class="text-muted small mb-3">委托：<?= e($task['title']) ?>（<?= number_format($task['reward']) ?> 学友币）</p>

            <?php if (empty($applications)): ?>
            <div class="card border-0 shadow-sm">
                <div class="card-body text-center py-5 text-muted">
                    <i class="bi bi-inbox display-4 d-block mb-2"></i>
                    <p>暂无接单申请</p>
                    <a href="/tasks/<?= $task['id'] ?>" class="btn btn-outline-primary btn-sm">返回委托详情</a>
                </div>
            </div>
            <?php else: ?>
            <div class="list-group shadow-sm">
                <?php foreach ($applications as $app): ?>
                <div class="list-group-item">
                    <div class="d-flex align-items-start">
                        <img src="<?= e($app['avatar'] ?? '/assets/images/default-avatar.svg') ?>"
                             class="rounded-circle me-3" width="44" height="44" alt=""
                             onerror="this.onerror=null;this.src='/assets/images/default-avatar.svg'">
                        <div class="flex-grow-1">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <a href="/profile/<?= $app['helper_id'] ?>" class="fw-bold text-decoration-none">
                                        <?= e($app['nickname']) ?>
                                    </a>
                                    <span class="badge <?php
                                        $level = $app['credit_level'] ?? 'normal';
                                        echo credit_level_badge($level);
                                    ?> small"><?= $app['credit_score'] ?>分</span>
                                </div>
                                <small class="text-muted"><?= \App\Core\View::timeAgo($app['created_at']) ?></small>
                            </div>
                            <p class="mb-2 small bg-light p-2 rounded mt-1"><?= e($app['reason']) ?></p>
                            <!-- 技能标签 -->
                            <?php if (!empty($app['skills'])): ?>
                            <div class="mb-2">
                                <?php foreach ($app['skills'] as $skill): ?>
                                <span class="badge bg-light text-dark border small me-1">
                                    <?= e($skill['skill_name']) ?>
                                    <?php if ($skill['is_verified']): ?><i class="bi bi-patch-check-fill text-warning small"></i><?php endif; ?>
                                </span>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                            <?php if ($app['status'] === 'pending'): ?>
                            <button class="btn btn-sm btn-success" onclick="confirmHelper(<?= $app['id'] ?>)">
                                <i class="bi bi-check-lg me-1"></i>选择TA
                            </button>
                            <?php else: ?>
                            <span class="badge <?= $app['status'] === 'accepted' ? 'bg-success' : 'bg-secondary' ?>">
                                <?= $app['status'] === 'accepted' ? '已确认' : '已拒绝' ?>
                            </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function confirmHelper(appId) {
    if (!confirm('确定选择该帮手？确认后其他申请将自动拒绝。')) return;
    fetch('/tasks/<?= $task['id'] ?>/applications/' + appId + '/confirm', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': '<?= csrf_token() ?>'
        },
        body: '_token=<?= csrf_token() ?>'
    }).then(r => r.json()).then(d => {
        if (d.success) {
            alert('已确认帮手！');
            location.href = '/tasks/<?= $task['id'] ?>';
        } else {
            alert(d.message);
        }
    });
}
</script>
