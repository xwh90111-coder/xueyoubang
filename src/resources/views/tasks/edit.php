<?php
$layout = 'main';
$task = $task ?? [];
$categories = $categories ?? [];
$images = $images ?? [];
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3"><i class="bi bi-pencil-square me-2"></i>编辑委托</h5>

                    <form action="/tasks/<?= $task['id'] ?>" method="POST" enctype="multipart/form-data">
                        <?= csrf_field() ?>
                        <input type="hidden" name="_method" value="PUT">

                        <div class="mb-3">
                            <label class="form-label fw-bold">标题</label>
                            <input type="text" class="form-control" name="title" value="<?= e($task['title']) ?>" required maxlength="100">
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">分类</label>
                            <select class="form-select" name="category_id">
                                <?php foreach ($categories as $cat): ?>
                                <optgroup label="<?= e($cat['name']) ?>">
                                    <?php foreach ($cat['children'] as $child): ?>
                                    <option value="<?= $child['id'] ?>" <?= $child['id'] == ($task['category_id'] ?? 0) ? 'selected' : '' ?>>
                                        <?= e($child['name']) ?>
                                    </option>
                                    <?php endforeach; ?>
                                </optgroup>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">详细描述</label>
                            <textarea class="form-control" name="description" rows="6" required><?= e($task['description']) ?></textarea>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">酬金（学友币）</label>
                                <input type="number" class="form-control" name="reward" value="<?= $task['reward'] ?>" min="5" max="500" required>
                                <div class="form-text">修改酬金会调整冻结金额</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">截止时间</label>
                                <input type="datetime-local" class="form-control" name="deadline"
                                       value="<?= date('Y-m-d\TH:i', strtotime($task['deadline'])) ?>" required>
                            </div>
                        </div>

                        <!-- 现有图片 -->
                        <?php if (!empty($images)): ?>
                        <div class="mb-3">
                            <label class="form-label fw-bold">现有图片（重新上传将替换）</label>
                            <div class="d-flex flex-wrap gap-2">
                                <?php foreach ($images as $img): ?>
                                <img src="<?= e($img['image_path']) ?>" class="rounded" style="width:80px;height:80px;object-fit:cover">
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>

                        <div class="mb-3">
                            <label class="form-label fw-bold">重新上传图片（可选）</label>
                            <input type="file" class="form-control" name="images[]" multiple accept="image/*">
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>保存修改</button>
                            <a href="/tasks/<?= $task['id'] ?>" class="btn btn-outline-secondary">取消</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
