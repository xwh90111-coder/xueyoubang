<?php $layout = 'admin'; $users = $users ?? []; $paginate = $paginate ?? []; $search = $search ?? ''; $level = $level ?? ''; ?>

<h4 class="fw-bold mb-3"><i class="bi bi-people me-2"></i>用户管理</h4>

<form class="row g-2 mb-3">
    <div class="col-md-6"><input type="text" class="form-control" name="search" placeholder="搜索昵称/学号" value="<?= e($search) ?>"></div>
    <div class="col-md-3"><select class="form-select" name="level"><option value="">全部等级</option><option value="0" <?= $level==='0'?'selected':'' ?>>未验证</option><option value="1" <?= $level==='1'?'selected':'' ?>>基础验证</option><option value="2" <?= $level==='2'?'selected':'' ?>>实名认证</option></select></div>
    <div class="col-md-2"><button type="submit" class="btn btn-primary w-100">搜索</button></div>
</form>

<div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table table-hover mb-0">
<thead class="table-light"><tr><th>ID</th><th>昵称</th><th>学号</th><th>信用分</th><th>验证</th><th>封禁</th><th>注册时间</th><th>操作</th></tr></thead>
<tbody>
<?php foreach ($users as $u): ?>
<tr>
    <td><?= $u['id'] ?></td>
    <td><a href="/admin/users/<?= $u['id'] ?>"><?= e($u['nickname']) ?></a></td>
    <td class="small"><?= e($u['student_id']) ?></td>
    <td><span class="badge <?= ($u['credit_score']??60)>=90?'bg-warning':(($u['credit_score']??60)>=60?'bg-success':'bg-danger') ?>"><?= $u['credit_score']??60 ?></span></td>
    <td><span class="badge bg-<?= ($u['verification_level']??0)>=2?'success':(($u['verification_level']??0)>=1?'primary':'secondary') ?>"><?= ['未验证','基础','实名'][$u['verification_level']??0] ?></span></td>
    <td><?= $u['is_banned'] ? '<span class="badge bg-danger">是</span>' : '<span class="text-success">否</span>' ?></td>
    <td class="small text-muted"><?= $u['created_at'] ?></td>
    <td><a href="/admin/users/<?= $u['id'] ?>" class="btn btn-sm btn-outline-primary">详情</a></td>
</tr>
<?php endforeach; ?>
</tbody></table></div></div>
<?php if ($paginate['last_page']>1): ?><div class="mt-3"><?= \App\Core\View::pagination($paginate, '/admin/users') ?></div><?php endif; ?>
