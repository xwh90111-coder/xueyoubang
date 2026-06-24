<?php $layout = 'admin'; $announcements = $announcements ?? []; ?>
<h4 class="fw-bold mb-3"><i class="bi bi-megaphone me-2"></i>公告管理</h4>
<div class="card border-0 shadow-sm mb-3"><div class="card-body">
<form method="POST" action="/admin/announcements">
    <?= csrf_field() ?>
    <div class="row g-2"><div class="col-md-5"><input type="text" class="form-control" name="title" placeholder="公告标题" required></div><div class="col-md-3"><select class="form-select" name="category"><option value="system">系统通知</option><option value="security">安全提示</option><option value="feature">功能更新</option><option value="other">其他</option></select></div><div class="col-md-2"><div class="form-check"><input type="checkbox" class="form-check-input" name="is_pinned" value="1"><label class="form-check-label small">置顶</label></div></div><div class="col-md-2"><button class="btn btn-primary w-100">发布</button></div></div>
    <textarea class="form-control mt-2" name="content" rows="3" placeholder="公告内容" required></textarea>
</form></div></div>
<div class="list-group shadow-sm">
<?php foreach ($announcements as $a): ?>
<div class="list-group-item d-flex justify-content-between align-items-center">
    <div><span class="fw-bold"><?= e($a['title']) ?></span> <span class="badge bg-<?= $a['is_pinned']?'warning':'secondary' ?> small"><?= $a['is_pinned']?'置顶':$a['category'] ?></span><br><small class="text-muted"><?= $a['created_at'] ?></small></div>
    <div><a href="/admin/announcements/<?= $a['id'] ?>/edit" class="btn btn-sm btn-outline-primary">编辑</a>
    <form method="POST" action="/admin/announcements/<?= $a['id'] ?>" class="d-inline" onsubmit="return confirm('删除？')"><?= csrf_field() ?><input type="hidden" name="_method" value="DELETE"><button class="btn btn-sm btn-danger">删除</button></form></div>
</div>
<?php endforeach; ?>
</div>
