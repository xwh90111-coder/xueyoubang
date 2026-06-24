<?php
$layout = 'main';
$task = $task ?? [];
$evidence = $evidence ?? [];
$evidenceImages = $evidenceImages ?? [];
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <h5 class="fw-bold mb-3"><i class="bi bi-clipboard-check me-2"></i>验收委托</h5>

            <!-- 委托信息 -->
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <span class="fw-bold"><?= e($task['title']) ?></span>
                        <span class="text-primary fw-bold"><?= number_format($task['reward']) ?> 学友币</span>
                    </div>
                    <small class="text-muted">截止时间：<?= date('Y-m-d H:i', strtotime($task['deadline'])) ?></small>
                </div>
            </div>

            <!-- 完成凭证 -->
            <?php if ($evidence): ?>
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body p-4">
                    <h6 class="fw-bold mb-3"><i class="bi bi-file-text me-2"></i>帮手提交的完成凭证</h6>
                    <div class="p-3 bg-light rounded-3 mb-3">
                        <?= nl2br(e($evidence['description'])) ?>
                    </div>
                    <?php if (!empty($evidenceImages)): ?>
                    <h6 class="fw-bold mb-2">凭证图片</h6>
                    <div class="d-flex flex-wrap gap-2">
                        <?php foreach ($evidenceImages as $img): ?>
                        <a href="<?= e($img['image_path']) ?>" target="_blank">
                            <img src="<?= e($img['image_path']) ?>" class="rounded"
                                 style="width:120px;height:120px;object-fit:cover;cursor:pointer">
                        </a>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                    <small class="text-muted mt-2 d-block">提交于 <?= $evidence['submitted_at'] ?></small>
                </div>
            </div>
            <?php endif; ?>

            <!-- 操作按钮 -->
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="row g-2">
                        <div class="col-md-6">
                            <form action="/tasks/<?= $task['id'] ?>/confirm" method="POST" onsubmit="return confirm('确定验收通过并支付酬金？')">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-success w-100 py-3">
                                    <i class="bi bi-check-circle-fill me-2"></i>
                                    <strong>验收通过，确认付款</strong>
                                    <br><small>酬金将转入帮手账户</small>
                                </button>
                            </form>
                        </div>
                        <div class="col-md-6">
                            <a href="/tasks/<?= $task['id'] ?>/arbitration" class="btn btn-outline-warning w-100 py-3">
                                <i class="bi bi-gavel me-2"></i>
                                <strong>不满意，申请仲裁</strong>
                                <br><small>由管理员介入裁定</small>
                            </a>
                        </div>
                    </div>
                    <p class="text-muted small text-center mt-3 mb-0">
                        <i class="bi bi-clock me-1"></i>超过24小时未操作将自动确认付款
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
