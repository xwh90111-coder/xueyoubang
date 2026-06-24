<?php $layout = 'admin'; $settings = $settings ?? []; ?>
<h4 class="fw-bold mb-3"><i class="bi bi-gear me-2"></i>系统设置</h4>
<div class="card border-0 shadow-sm"><div class="card-body">
<form method="POST" action="/admin/settings">
    <?= csrf_field() ?>
    <div class="row g-3">
    <?php foreach ($settings as $s): ?>
    <div class="col-md-6"><label class="form-label small"><?= e($s['setting_key']) ?> <span class="text-muted">(<?= e($s['description']??'') ?>)</span></label><input type="text" class="form-control" name="<?= e($s['setting_key']) ?>" value="<?= e($s['setting_value']) ?>"></div>
    <?php endforeach; ?>
    </div>
    <button class="btn btn-primary mt-3">保存设置</button>
</form></div></div>
