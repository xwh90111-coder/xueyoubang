<?php $layout = 'admin'; $transactions = $transactions ?? []; $paginate = $paginate ?? []; $stats = $stats ?? []; ?>
<h4 class="fw-bold mb-3"><i class="bi bi-cash-stack me-2"></i>资金管理</h4>
<div class="row g-3 mb-3">
    <div class="col-md-4"><div class="card border-0 shadow-sm text-center"><div class="card-body py-3"><div class="fs-4 text-success"><?= number_format($stats['total_commission']??0) ?></div><small>累计佣金</small></div></div></div>
    <div class="col-md-4"><div class="card border-0 shadow-sm text-center"><div class="card-body py-3"><div class="fs-4 text-info"><?= number_format($stats['total_balance']??0) ?></div><small>用户总余额</small></div></div></div>
</div>
<h6>手动调整用户余额</h6>
<form method="POST" action="/admin/finances/adjust" class="row g-2 mb-3">
    <?= csrf_field() ?>
    <div class="col-md-2"><input type="number" class="form-control" name="user_id" placeholder="用户ID" required></div>
    <div class="col-md-2"><input type="number" class="form-control" name="amount" placeholder="变动金额" required></div>
    <div class="col-md-5"><input type="text" class="form-control" name="reason" placeholder="原因"></div>
    <div class="col-md-3"><button class="btn btn-primary w-100">调整</button></div>
</form>
<h6>交易流水</h6>
<div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table table-sm mb-0">
<thead class="table-light"><tr><th>ID</th><th>用户</th><th>类型</th><th>金额</th><th>说明</th><th>时间</th></tr></thead>
<tbody><?php foreach ($transactions as $t): ?>
<tr><td><?= $t['id'] ?></td><td>#<?= $t['user_id'] ?></td><td><span class="badge bg-secondary"><?= $t['type'] ?></span></td><td class="<?= $t['amount']>=0?'text-success':'text-danger' ?>"><?= $t['amount']>=0?'+':'' ?><?= number_format($t['amount']) ?></td><td class="small"><?= e($t['description']??'') ?></td><td class="small"><?= $t['created_at'] ?></td></tr>
<?php endforeach; ?>
</tbody></table></div></div>
