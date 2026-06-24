<?php
$layout = 'main';
$received = $received ?? [];
$given = $given ?? [];
$stats = $stats ?? [];
$avgRating = round($stats['avg_rating'] ?? 0, 1);
$totalReviews = $stats['total'] ?? 0;
?>

<div class="container py-4">
    <h5 class="fw-bold mb-3"><i class="bi bi-star me-2"></i>我的评价</h5>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm text-center">
                <div class="card-body py-4">
                    <div class="display-4 fw-bold text-warning"><?= $avgRating ?></div>
                    <small class="text-muted">平均评分</small>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm text-center">
                <div class="card-body py-4">
                    <div class="display-4 fw-bold text-primary"><?= $totalReviews ?></div>
                    <small class="text-muted">评价总数</small>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm text-center">
                <div class="card-body py-4">
                    <div class="text-warning fs-3">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <i class="bi bi-star<?= $i <= round($avgRating) ? '-fill' : '' ?>"></i>
                        <?php endfor; ?>
                    </div>
                    <small class="text-muted">星级分布</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Tab -->
    <ul class="nav nav-tabs mb-3">
        <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#tab-received">收到的评价</a></li>
        <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-given">给出的评价</a></li>
    </ul>

    <div class="tab-content">
        <div class="tab-pane fade show active" id="tab-received">
            <?php if (empty($received)): ?>
            <div class="text-center text-muted py-5">暂无收到的评价</div>
            <?php else: ?>
            <?php foreach ($received as $r): ?>
            <div class="card border-0 shadow-sm mb-2">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <span class="text-warning">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="bi bi-star<?= $i <= ($r['overall_rating'] ?? 0) ? '-fill' : '' ?> small"></i>
                                <?php endfor; ?>
                            </span>
                            <span class="text-muted small ms-2"><?= $r['reviewer_name'] ?> · <?= e($r['task_title'] ?? '') ?></span>
                        </div>
                        <div>
                            <small class="text-muted"><?= \App\Core\View::timeAgo($r['created_at']) ?></small>
                            <button class="btn btn-sm btn-link text-danger small" onclick="appeal(<?= $r['id'] ?>)">申诉</button>
                        </div>
                    </div>
                    <?php if ($r['content'] ?? ''): ?>
                        <p class="mb-0 mt-1 small"><?= e($r['content']) ?></p>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="tab-pane fade" id="tab-given">
            <?php if (empty($given)): ?>
            <div class="text-center text-muted py-5">暂无给出的评价</div>
            <?php else: ?>
            <?php foreach ($given as $r): ?>
            <div class="card border-0 shadow-sm mb-2">
                <div class="card-body">
                    <span class="text-warning">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <i class="bi bi-star<?= $i <= ($r['overall_rating'] ?? 0) ? '-fill' : '' ?> small"></i>
                        <?php endfor; ?>
                    </span>
                    <span class="text-muted small ms-2">评价 <?= $r['reviewee_name'] ?> · <?= e($r['task_title'] ?? '') ?></span>
                    <?php if ($r['content'] ?? ''): ?><p class="mb-0 mt-1 small"><?= e($r['content']) ?></p><?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function appeal(reviewId) {
    const reason = prompt('请输入申诉理由（至少10个字符）：');
    if (!reason || reason.length < 10) return;
    fetch('/reviews/' + reviewId + '/appeal', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': '<?= csrf_token() ?>'
        },
        body: 'reason=' + encodeURIComponent(reason) + '&_token=<?= csrf_token() ?>'
    }).then(r => r.json()).then(d => alert(d.message));
}
</script>
