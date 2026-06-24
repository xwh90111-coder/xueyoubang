<?php
$layout = 'main';
$task = $task ?? [];
$deadline = strtotime($task['deadline'] ?? '');
$remaining = max(0, $deadline - time());
$isExpired = $remaining <= 0;
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-1">
                        <i class="bi bi-upload me-2 text-success"></i>提交完成凭证
                    </h5>
                    <p class="text-muted small mb-4">
                        委托：<?= e($task['title']) ?> · 酬金：<strong><?= number_format($task['reward']) ?> 学友币</strong>
                    </p>

                    <?php if ($isExpired): ?>
                    <div class="alert alert-danger">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                        已超过截止时间，无法提交凭证。任务将被系统自动取消。
                    </div>
                    <?php else: ?>
                    <div class="alert alert-info small mb-3">
                        <i class="bi bi-info-circle me-1"></i>
                        剩余时间：<strong><?= floor($remaining/3600) ?>小时<?= floor(($remaining%3600)/60) ?>分钟</strong>
                    </div>

                    <form action="/tasks/<?= $task['id'] ?>/submit" method="POST" enctype="multipart/form-data">
                        <?= csrf_field() ?>

                        <!-- 完成说明 -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">完成说明 <span class="text-danger">*</span></label>
                            <textarea class="form-control" name="description" rows="5"
                                      placeholder="请描述任务的完成情况，包括完成时间、地点、具体过程等（10-500字）"
                                      required maxlength="500"></textarea>
                            <div class="form-text"><span id="descCount">0</span>/500</div>
                        </div>

                        <!-- 凭证图片 -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">
                                凭证图片 <span class="text-danger">*</span> <small class="text-muted">(至少1张，最多9张)</small>
                            </label>
                            <div class="upload-container">
                                <div class="upload-zone" id="uploadZone">
                                    <i class="bi bi-camera display-5 text-muted d-block"></i>
                                    <span class="text-muted">点击或拖拽上传凭证图片（JPG/PNG/GIF，单张≤5MB）</span>
                                    <input type="file" name="evidence_images[]" multiple accept="image/*"
                                           id="imageInput" data-max-files="9" hidden onclick="event.stopPropagation()">
                                </div>
                                <div class="upload-preview mt-2" id="imagePreview"></div>
                            </div>
                        </div>

                        <div class="alert alert-warning small">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i>
                            提交后不可修改凭证，请确认内容准确无误。
                        </div>

                        <button type="submit" class="btn btn-success px-5">
                            <i class="bi bi-check-lg me-1"></i>提交凭证
                        </button>
                        <a href="/tasks/<?= $task['id'] ?>" class="btn btn-outline-secondary">取消</a>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// 字数统计
document.querySelector('[name="description"]').addEventListener('input', function() {
    document.getElementById('descCount').textContent = this.value.length;
});

// 图片上传由全局 app.js 统一处理，此处不再重复绑定事件
</script>
