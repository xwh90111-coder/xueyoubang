<?php $layout = 'admin'; $arb = $arb ?? []; $client = $client ?? []; $helper = $helper ?? []; $evidence = $evidence ?? []; $messages = $messages ?? []; ?>

<h4 class="fw-bold mb-3"><i class="bi bi-gavel me-2"></i>仲裁详情 #<?= $arb['id'] ?></h4>

<div class="row"><div class="col-lg-8">
<div class="card border-0 shadow-sm mb-3"><div class="card-body">
    <h6><?= e($arb['task_title'] ?? '') ?> · <?= number_format($arb['reward']) ?> 学友币</h6>
    <div class="row small mb-2"><div class="col-6">委托人: <?= e($client['nickname']??'') ?> (<?= $client['credit_score']??0 ?>分)</div><div class="col-6">帮手: <?= e($helper['nickname']??'') ?> (<?= $helper['credit_score']??0 ?>分)</div></div>
    <div class="badge bg-info mb-2">发起方: <?= ($arb['initiator_type']??'')==='client'?'委托人':'帮手' ?></div>
    <div class="p-2 bg-light rounded small"><?= e($arb['reason']) ?></div>
</div></div>

<?php if ($evidence): ?>
<div class="card border-0 shadow-sm mb-3"><div class="card-body">
    <h6 class="fw-bold">完成凭证</h6>
    <p class="small"><?= nl2br(e($evidence['description'])) ?></p>
</div></div>
<?php endif; ?>

<h6 class="fw-bold mt-3">沟通记录</h6>
<div class="card border-0 shadow-sm mb-3" style="max-height:300px;overflow-y:auto"><div class="card-body">
<?php foreach ($messages as $m): ?>
<div class="small mb-2 p-2 bg-light rounded"><strong><?= e($m['sender_name']) ?></strong> <span class="text-muted"><?= $m['created_at'] ?></span><div><?= e($m['content']) ?></div></div>
<?php endforeach; ?>
</div></div>
</div>

<div class="col-lg-4">
    <?php if ($arb['status'] !== 'resolved'): ?>
    <div class="card border-0 shadow-sm border-primary"><div class="card-body">
        <h6 class="fw-bold text-primary">裁定</h6>
        <?php if ($arb['system_suggestion_ratio'] !== null): ?>
        <div class="alert alert-info small">系统建议：帮手获得 <?= $arb['system_suggestion_ratio'] ?>%<br><?= e($arb['system_suggestion_note']??'') ?></div>
        <?php endif; ?>
        <form action="/admin/arbitrations/<?= $arb['id'] ?>/rule" method="POST">
            <?= csrf_field() ?>
            <div class="mb-2"><label class="form-label small">帮手获得比例：<span id="ratioVal">50</span>%</label>
            <input type="range" class="form-range" name="ratio" min="0" max="100" value="50" step="10" oninput="document.getElementById('ratioVal').textContent=this.value"></div>
            <div class="mb-2"><label class="form-label small">裁定理由</label>
            <textarea class="form-control" name="note" rows="3" required></textarea></div>
            <button type="submit" class="btn btn-warning w-100">确认裁定</button>
        </form>
    </div></div>
    <?php else: ?>
    <div class="card border-0 shadow-sm border-success"><div class="card-body text-center">
        <i class="bi bi-check-circle-fill text-success display-4"></i>
        <h6 class="mt-2">已裁定</h6>
        <p class="mb-0">帮手获得 <strong><?= $arb['final_ratio'] ?>%</strong></p>
        <small class="text-muted"><?= e($arb['admin_note']??'') ?></small>
    </div></div>
    <?php endif; ?>
</div></div>
