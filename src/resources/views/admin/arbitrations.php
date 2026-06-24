<?php $layout = 'admin'; $arbs = $arbs ?? []; $paginate = $paginate ?? []; $status = $status ?? ''; ?>

<h4 class="fw-bold mb-3"><i class="bi bi-gavel me-2"></i>仲裁管理</h4>

<ul class="nav nav-pills mb-3">
    <li class="nav-item"><a class="nav-link <?= !$status?'active':'' ?>" href="/admin/arbitrations">全部</a></li>
    <li class="nav-item"><a class="nav-link <?= $status=='pending_admin'?'active':'' ?>" href="/admin/arbitrations?status=pending_admin">待裁定</a></li>
    <li class="nav-item"><a class="nav-link <?= $status=='resolved'?'active':'' ?>" href="/admin/arbitrations?status=resolved">已裁定</a></li>
</ul>

<div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table table-hover mb-0">
<thead class="table-light"><tr><th>ID</th><th>委托</th><th>发起人</th><th>状态</th><th>建议比例</th><th>最终裁定</th><th>时间</th><th>操作</th></tr></thead>
<tbody>
<?php foreach ($arbs as $a): ?>
<tr>
    <td>#<?= $a['id'] ?></td>
    <td><?= e(mb_substr($a['task_title']??'',0,20)) ?></td>
    <td><span class="badge <?= ($a['initiator_type']??'')==='client'?'bg-primary':'bg-info' ?>"><?= ($a['initiator_type']??'')==='client'?'委托人':'帮手' ?></span></td>
    <td><span class="badge bg-<?= (($a['status']??'')==='pending_admin'?'warning':(($a['status']??'')==='resolved'?'success':'secondary')) ?>"><?= $a['status'] ?></span></td>
    <td><?= $a['system_suggestion_ratio'] ?? '-' ?>%</td>
    <td class="fw-bold"><?= $a['final_ratio'] !== null ? $a['final_ratio'].'%' : '-' ?></td>
    <td class="small text-muted"><?= $a['created_at'] ?></td>
    <td><a href="/admin/arbitrations/<?= $a['id'] ?>" class="btn btn-sm btn-outline-primary">处理</a></td>
</tr>
<?php endforeach; ?>
</tbody></table></div></div>
