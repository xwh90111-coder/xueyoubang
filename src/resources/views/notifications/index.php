<?php
$layout = 'main';
$notifications = $notifications ?? [];
$paginate = $paginate ?? [];
?>

<div class="container py-4">
    <div class="row justify-content-center"><div class="col-lg-8">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0"><i class="bi bi-bell me-2"></i>消息通知</h5>
        <button class="btn btn-sm btn-outline-primary" onclick="markAllRead()"><i class="bi bi-check-all me-1"></i>全部已读</button>
    </div>
    <?php if (empty($notifications)): ?>
    <div class="card border-0 shadow-sm"><div class="card-body text-center py-5 text-muted"><i class="bi bi-bell display-4 d-block mb-2"></i>暂无通知</div></div>
    <?php else: ?>
    <?php foreach ($notifications as $n): ?>
    <a href="javascript:void(0)" onclick="readNoti(<?= $n['id'] ?>)"
       class="list-group-item list-group-item-action d-flex align-items-start <?= !$n['is_read'] ? 'fw-bold bg-primary bg-opacity-10' : '' ?> mb-1 rounded shadow-sm">
        <?php $nColor=['task_accepted'=>'success','evidence_submitted'=>'primary','payment_received'=>'success','arbitration_started'=>'warning','arbitration_resolved'=>'info'][$n['type']]??'secondary'; $nIcon=['task_accepted'=>'check-circle','evidence_submitted'=>'upload','payment_received'=>'cash','arbitration_started'=>'gavel','arbitration_resolved'=>'gavel'][$n['type']]??'bell'; ?>
        <div class="me-3 text-<?= $nColor ?>">
            <i class="bi bi-<?= $nIcon ?> fs-5"></i>
        </div>
        <div class="flex-grow-1">
            <div class="small"><?= e($n['title']) ?></div>
            <div class="text-muted" style="font-size:0.75rem"><?= e($n['content'] ?? '') ?></div>
            <small class="text-muted"><?= \App\Core\View::timeAgo($n['created_at']) ?></small>
        </div>
    </a>
    <?php endforeach; ?>
    <?php endif; ?>
    <?php if (($paginate['last_page']??1)>1): ?><div class="mt-3"><?= \App\Core\View::pagination($paginate, '/notifications') ?></div><?php endif; ?>
    </div></div>
</div>

<script>
function readNoti(id) {
    fetch('/notifications/'+id+'/read',{
        method:'POST',
        headers:{'X-Requested-With':'XMLHttpRequest','X-CSRF-TOKEN':'<?= csrf_token() ?>'},
        body:'_token=<?= csrf_token() ?>'
    }).then(()=>location.reload());
}
function markAllRead() {
    fetch('/notifications/read-all',{
        method:'POST',
        headers:{'X-Requested-With':'XMLHttpRequest','X-CSRF-TOKEN':'<?= csrf_token() ?>'},
        body:'_token=<?= csrf_token() ?>'
    }).then(()=>location.reload());
}
</script>
