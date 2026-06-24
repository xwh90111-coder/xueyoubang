<?php $layout = 'admin'; $stats = $stats ?? []; $recent = $recent ?? []; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0"><i class="bi bi-speedometer2 me-2"></i>仪表盘</h4>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3"><div class="card border-0 shadow-sm bg-primary text-white"><div class="card-body text-center py-3"><div class="fs-4 fw-bold"><?= $stats['today_tasks'] ?? 0 ?></div><small>今日新增委托</small></div></div></div>
    <div class="col-md-3"><div class="card border-0 shadow-sm bg-success text-white"><div class="card-body text-center py-3"><div class="fs-4 fw-bold"><?= $stats['today_done'] ?? 0 ?></div><small>今日完成</small></div></div></div>
    <div class="col-md-3"><div class="card border-0 shadow-sm bg-warning text-dark"><div class="card-body text-center py-3"><div class="fs-4 fw-bold"><?= $stats['pending_arbs'] ?? 0 ?></div><small>待处理仲裁</small></div></div></div>
    <div class="col-md-3"><div class="card border-0 shadow-sm bg-info text-white"><div class="card-body text-center py-3"><div class="fs-4 fw-bold"><?= $stats['active_users'] ?? 0 ?></div><small>7日活跃用户</small></div></div></div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3"><div class="card border-0 shadow-sm text-center"><div class="card-body py-2"><strong><?= number_format($stats['total_users'] ?? 0) ?></strong><br><small class="text-muted">总用户</small></div></div></div>
    <div class="col-md-3"><div class="card border-0 shadow-sm text-center"><div class="card-body py-2"><strong><?= number_format($stats['total_tasks'] ?? 0) ?></strong><br><small class="text-muted">总委托</small></div></div></div>
    <div class="col-md-3"><div class="card border-0 shadow-sm text-center"><div class="card-body py-2"><strong><?= number_format($stats['commission'] ?? 0) ?></strong><br><small class="text-muted">累计佣金</small></div></div></div>
</div>

<h6 class="fw-bold mb-2">最近委托</h6>
<div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table table-sm mb-0">
<thead class="table-light"><tr><th>ID</th><th>标题</th><th>委托人</th><th>酬金</th><th>状态</th><th>时间</th></tr></thead>
<tbody>
<?php foreach ($recent as $t): ?>
<tr><td>#<?= $t['id'] ?></td><td><a href="/admin/tasks/<?= $t['id'] ?>" class="text-decoration-none"><?= e(mb_substr($t['title'],0,20)) ?></a></td><td><?= e($t['nickname']) ?></td><td><?= $t['reward'] ?></td>
<td><span class="badge bg-secondary small"><?= $t['status'] ?></span></td><td class="small"><?= $t['created_at'] ?></td></tr>
<?php endforeach; ?>
</tbody></table></div></div>
