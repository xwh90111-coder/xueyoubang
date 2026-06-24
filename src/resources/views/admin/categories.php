<?php $layout = 'admin'; $categories = $categories ?? []; ?>
<h4 class="fw-bold mb-3"><i class="bi bi-tags me-2"></i>分类管理</h4>
<form method="POST" action="/admin/categories" class="row g-2 mb-3">
    <?= csrf_field() ?>
    <div class="col-md-3"><input type="text" class="form-control" name="name" placeholder="分类名称" required></div>
    <div class="col-md-3"><select class="form-select" name="parent_id"><option value="">一级分类</option><?php foreach ($categories as $c): ?><?php if (!$c['parent_id']): ?><option value="<?= $c['id'] ?>"><?= e($c['name']) ?></option><?php endif; ?><?php endforeach; ?></select></div>
    <div class="col-md-2"><input type="number" class="form-control" name="sort_order" placeholder="排序" value="0"></div>
    <div class="col-md-2"><button class="btn btn-primary w-100">添加</button></div>
</form>
<div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table table-sm mb-0">
<thead class="table-light"><tr><th>ID</th><th>名称</th><th>父级</th><th>排序</th><th>状态</th><th>操作</th></tr></thead>
<tbody><?php foreach ($categories as $c): ?>
<tr><td><?= $c['id'] ?></td><td><?= e($c['name']) ?></td><td><?= e($c['parent_name']??'一级') ?></td><td><?= $c['sort_order'] ?></td><td><?= $c['is_active']?'✅':'❌' ?></td><td>
    <form method="POST" action="/admin/categories/<?= $c['id'] ?>" class="d-inline"><?= csrf_field() ?><input type="hidden" name="_method" value="PUT"><input type="hidden" name="name" value="<?= e($c['name']) ?>"><input type="hidden" name="sort_order" value="<?= $c['sort_order'] ?>"><input type="hidden" name="is_active" value="<?= $c['is_active']?0:1 ?>"><button class="btn btn-sm btn-outline-<?= $c['is_active']?'warning':'success' ?>"><?= $c['is_active']?'禁用':'启用' ?></button></form>
    <form method="POST" action="/admin/categories/<?= $c['id'] ?>" class="d-inline" onsubmit="return confirm('删除？')"><?= csrf_field() ?><input type="hidden" name="_method" value="DELETE"><button class="btn btn-sm btn-danger">删除</button></form>
</td></tr>
<?php endforeach; ?>
</tbody></table></div></div>
