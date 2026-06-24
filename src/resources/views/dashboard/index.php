<?php $layout = 'main'; $stats = $stats ?? []; ?>

<div class="container py-4">
    <h4 class="fw-bold mb-4"><i class="bi bi-speedometer2 me-2"></i>数据面板</h4>
    <div class="row g-3">
        <div class="col-6 col-md-3"><div class="card border-0 shadow-sm text-center"><div class="card-body py-4"><div class="display-6 text-primary"><?= $stats['published']??0 ?></div><small>发布委托</small></div></div></div>
        <div class="col-6 col-md-3"><div class="card border-0 shadow-sm text-center"><div class="card-body py-4"><div class="display-6 text-success"><?= $stats['completed']??0 ?></div><small>已完成</small></div></div></div>
        <div class="col-6 col-md-3"><div class="card border-0 shadow-sm text-center"><div class="card-body py-4"><div class="display-6 text-warning"><?= $stats['in_progress']??0 ?></div><small>进行中</small></div></div></div>
        <div class="col-6 col-md-3"><div class="card border-0 shadow-sm text-center"><div class="card-body py-4"><div class="display-6 text-info"><?= $stats['accepted']??0 ?></div><small>已接任务</small></div></div></div>
    </div>
    <div class="card border-0 shadow-sm mt-4"><div class="card-body text-center py-4"><div class="text-success fw-bold fs-4">累计收入：<?= number_format($stats['earned']??0) ?> 学友币</div></div></div>
</div>
