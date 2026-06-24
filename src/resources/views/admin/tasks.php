<?php $layout = 'admin'; $tasks = $tasks ?? []; $paginate = $paginate ?? []; $status = $status ?? ''; ?>
<h4 class="fw-bold mb-3"><i class="bi bi-card-list me-2"></i>委托管理</h4>
<ul class="nav nav-pills mb-3"><li class="nav-item"><a class="nav-link <?= !$status?'active':'' ?>" href="/admin/tasks">全部</a></li><li class="nav-item"><a class="nav-link <?= $status=='pending'?'active':'' ?>" href="/admin/tasks?status=pending">待接受</a></li><li class="nav-item"><a class="nav-link <?= $status=='in_progress'?'active':'' ?>" href="/admin/tasks?status=in_progress">进行中</a></li><li class="nav-item"><a class="nav-link <?= $status=='dispute'?'active':'' ?>" href="/admin/tasks?status=dispute">纠纷中</a></li></ul>
<div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table table-hover mb-0">
<thead class="table-light"><tr><th>ID</th><th>标题</th><th>委托人</th><th>帮手</th><th>酬金</th><th>状态</th><th>时间</th><th>操作</th></tr></thead>
<tbody>
<?php foreach ($tasks as $t): ?>
<tr><td>#<?= $t['id'] ?></td><td><a href="/admin/tasks/<?= $t['id'] ?>"><?= e(mb_substr($t['title'],0,20)) ?></a></td><td><?= e($t['client_name']??'') ?></td><td><?= e($t['helper_name']??'-') ?></td><td><?= $t['reward'] ?></td><td><span class="badge bg-secondary small"><?= $t['status'] ?></span></td><td class="small"><?= $t['created_at'] ?></td><td>
    <?php if (in_array($t['status'],['pending','in_progress'])): ?><form method="POST" action="/admin/tasks/<?= $t['id'] ?>/remove" class="d-inline" onsubmit="return confirm('下架该委托？')"><?= csrf_field() ?><input type="text" name="reason" class="form-control form-control-sm d-inline w-50" placeholder="下架原因"><button class="btn btn-sm btn-warning">下架</button></form><?php endif; ?>
    <?php if ($t['status']==='cancelled' && ($t['cancel_by']??'')==='admin'): ?><form method="POST" action="/admin/tasks/<?= $t['id'] ?>/restore" class="d-inline"><?= csrf_field() ?><button class="btn btn-sm btn-success">恢复</button></form><?php endif; ?>
</td></tr>
<?php endforeach; ?>
</tbody></table></div></div>
<?php if (($paginate['last_page']??1)>1): ?><div class="mt-3"><?= \App\Core\View::pagination($paginate,'/admin/tasks'.($status?'?status='.$status:'')) ?></div><?php endif; ?>
