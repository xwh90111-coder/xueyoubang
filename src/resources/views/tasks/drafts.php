<?php
$layout = 'main';
$drafts = $drafts ?? [];
?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0"><i class="bi bi-pencil me-2"></i>草稿箱</h5>
        <a href="/tasks/create" class="btn btn-primary btn-sm">新建委托</a>
    </div>

    <?php if (empty($drafts)): ?>
    <div class="card border-0 shadow-sm">
        <div class="card-body text-center py-5 text-muted">
            <i class="bi bi-pencil display-4 d-block mb-2"></i>
            <p>草稿箱为空</p>
        </div>
    </div>
    <?php else: ?>
    <div class="list-group shadow-sm">
        <?php foreach ($drafts as $draft): ?>
        <div class="list-group-item d-flex justify-content-between align-items-center">
            <div>
                <span class="fw-bold"><?= e($draft['title'] ?: '未命名委托') ?></span>
                <br>
                <small class="text-muted">保存于 <?= $draft['updated_at'] ?></small>
                <?php if ($draft['reward']): ?>
                <span class="badge bg-primary ms-2"><?= $draft['reward'] ?> 学友币</span>
                <?php endif; ?>
            </div>
            <div>
                <a href="/tasks/draft/<?= $draft['id'] ?>" class="btn btn-sm btn-outline-primary">继续编辑</a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <p class="text-muted small mt-2">草稿保存30天后自动清理</p>
    <?php endif; ?>
</div>
