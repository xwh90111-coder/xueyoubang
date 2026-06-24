<?php $layout = 'admin'; $appeals = $appeals ?? []; ?>
<h4 class="fw-bold mb-3"><i class="bi bi-exclamation-diamond me-2"></i>评价申诉</h4>
<?php if (empty($appeals)): ?><div class="card border-0 shadow-sm"><div class="card-body text-center py-5 text-muted">暂无申诉</div></div>
<?php else: ?>
<?php foreach ($appeals as $a): ?>
<div class="card border-0 shadow-sm mb-2"><div class="card-body">
    <div class="d-flex justify-content-between"><div><strong><?= e($a['appellant_name']??'') ?></strong> 申诉评价#<?= $a['review_id'] ?> (评分<?= $a['overall_rating']??'' ?>)</div><span class="badge bg-<?= $a['status']==='pending'?'warning':($a['status']==='approved'?'success':'secondary') ?>"><?= $a['status'] ?></span></div>
    <p class="small bg-light p-2 mt-1"><?= e($a['reason']) ?></p>
    <?php if ($a['status']==='pending'): ?>
    <div class="d-flex gap-2">
        <form method="POST" action="/admin/reviews/appeals/<?= $a['id'] ?>/handle"><?= csrf_field() ?><input type="hidden" name="action" value="approve"><input type="text" class="form-control form-control-sm d-inline w-50" name="note" placeholder="处理备注"><button class="btn btn-sm btn-success">通过（删除评价）</button></form>
        <form method="POST" action="/admin/reviews/appeals/<?= $a['id'] ?>/handle"><?= csrf_field() ?><input type="hidden" name="action" value="reject"><button class="btn btn-sm btn-danger">驳回</button></form>
    </div>
    <?php endif; ?>
</div></div>
<?php endforeach; ?>
<?php endif; ?>
