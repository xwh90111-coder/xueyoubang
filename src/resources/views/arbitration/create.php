<?php
$layout = 'main';
$task = $task ?? [];
$existing = $existing ?? null;
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <h5 class="fw-bold mb-3"><i class="bi bi-gavel me-2"></i>申请仲裁</h5>

            <?php if ($existing): ?>
            <div class="alert alert-info">
                <i class="bi bi-info-circle me-1"></i>
                该委托已存在仲裁案件。
                <a href="/arbitration/<?= $task['id'] ?>" class="alert-link">查看仲裁详情</a>
            </div>
            <?php else: ?>
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <span class="fw-bold"><?= e($task['title']) ?></span>
                        <span class="text-primary fw-bold"><?= number_format($task['reward']) ?> 学友币</span>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <div class="alert alert-warning small mb-3">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                        请确认已通过私信与对方协商，仍无法达成一致后再申请仲裁。
                    </div>

                    <form action="/tasks/<?= $task['id'] ?>/arbitration" method="POST">
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label class="form-label fw-bold">纠纷说明 <span class="text-danger">*</span></label>
                            <textarea class="form-control" name="reason" rows="5"
                                      placeholder="请详细描述纠纷原因、您认为应如何分配酬金及理由（至少10个字符）"
                                      required></textarea>
                        </div>
                        <button type="submit" class="btn btn-warning px-5">
                            <i class="bi bi-gavel me-1"></i>提交仲裁申请
                        </button>
                        <a href="/tasks/<?= $task['id'] ?>" class="btn btn-outline-secondary">取消</a>
                    </form>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
