<?php $layout = 'admin'; $ann = $ann ?? []; ?>
<h4 class="fw-bold mb-3"><i class="bi bi-pencil-square me-2"></i>编辑公告</h4>
<div class="card border-0 shadow-sm"><div class="card-body">
<form method="POST" action="/admin/announcements/<?= $ann['id'] ?>">
    <?= csrf_field() ?><input type="hidden" name="_method" value="PUT">
    <div class="mb-2"><input type="text" class="form-control" name="title" value="<?= e($ann['title']) ?>" required></div>
    <div class="mb-2"><select class="form-select" name="category"><option value="system" <?= ($ann['category']??'')==='system'?'selected':'' ?>>系统通知</option><option value="security" <?= ($ann['category']??'')==='security'?'selected':'' ?>>安全提示</option><option value="feature" <?= ($ann['category']??'')==='feature'?'selected':'' ?>>功能更新</option><option value="other" <?= ($ann['category']??'')==='other'?'selected':'' ?>>其他</option></select></div>
    <div class="mb-2"><textarea class="form-control" name="content" rows="5" required><?= e($ann['content']) ?></textarea></div>
    <button class="btn btn-primary">保存修改</button><a href="/admin/announcements" class="btn btn-outline-secondary ms-2">取消</a>
</form></div></div>
