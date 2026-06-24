<?php $layout = 'admin'; $task = $task ?? []; $client = $client ?? []; $helper = $helper ?? []; ?>
<a href="/admin/tasks" class="btn btn-sm btn-outline-secondary mb-2"><i class="bi bi-arrow-left"></i> 返回</a>
<h4 class="fw-bold mb-3">委托详情 #<?= $task['id'] ?></h4>
<div class="row"><div class="col-lg-8">
<div class="card border-0 shadow-sm mb-3"><div class="card-body">
    <h5><?= e($task['title']) ?></h5>
    <div class="row small mb-2"><div class="col-6">委托人：<?= e($client['nickname']??'') ?> (ID:<?= $task['user_id'] ?>)</div><div class="col-6">帮手：<?= $helper ? e($helper['nickname']).' (ID:'.$task['helper_id'].')' : '无' ?></div></div>
    <p class="small">酬金：<?= number_format($task['reward']) ?> 学友币 | 状态：<span class="badge bg-secondary"><?= $task['status'] ?></span> | 截止：<?= $task['deadline'] ?></p>
    <div class="p-3 bg-light rounded small"><?= nl2br(e($task['description'])) ?></div>
</div></div></div></div>
