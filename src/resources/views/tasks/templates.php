<?php
$layout = 'main';
$templates = $templates ?? [];
?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0"><i class="bi bi-bookmark me-2"></i>委托模板</h5>
        <a href="/tasks/create" class="btn btn-primary btn-sm">新建委托</a>
    </div>

    <?php if (empty($templates)): ?>
    <div class="card border-0 shadow-sm">
        <div class="card-body text-center py-5 text-muted">
            <i class="bi bi-bookmark display-4 d-block mb-2"></i>
            <p>还没有委托模板，发布委托后可保存为模板</p>
            <a href="/tasks/create" class="btn btn-primary">去发布委托</a>
        </div>
    </div>
    <?php else: ?>
    <div class="row g-3">
        <?php foreach ($templates as $tpl): ?>
        <div class="col-md-6">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h6 class="fw-bold"><?= e($tpl['name']) ?></h6>
                    <p class="text-muted small mb-2">
                        <?= e($tpl['title'] ?: '未设置标题') ?> ·
                        <?= $tpl['reward'] ? number_format($tpl['reward']) . ' 学友币' : '未设置酬金' ?>
                    </p>
                    <div class="d-flex gap-2">
                        <a href="/tasks/templates/<?= $tpl['id'] ?>/load" class="btn btn-sm btn-primary">
                            <i class="bi bi-lightning-charge me-1"></i>使用模板
                        </a>
                        <button class="btn btn-sm btn-outline-danger" onclick="deleteTpl(<?= $tpl['id'] ?>)">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<script>
function deleteTpl(id) {
    if (!confirm('确定删除此模板？')) return;
    fetch('/tasks/templates/' + id, {
        method: 'DELETE',
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': '<?= csrf_token() ?>' }
    }).then(r => r.json()).then(d => {
        if (d.success) location.reload();
    });
}
</script>
