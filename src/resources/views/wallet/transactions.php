<?php
$layout = 'main';
$transactions = $transactions ?? [];
$paginate = $paginate ?? [];
$type = $type ?? 'all';
$types = ['all' => '全部', 'freeze' => '冻结', 'unfreeze' => '解冻', 'payment' => '收入',
          'refund' => '退款', 'commission' => '佣金', 'bonus' => '赠送', 'adjustment' => '调整'];
?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0"><i class="bi bi-receipt me-2"></i>交易记录</h5>
        <a href="/wallet" class="btn btn-sm btn-outline-primary"><i class="bi bi-arrow-left me-1"></i>返回钱包</a>
    </div>

    <!-- 类型筛选 -->
    <ul class="nav nav-pills mb-3 flex-nowrap overflow-auto">
        <?php foreach ($types as $key => $label): ?>
        <li class="nav-item">
            <a class="nav-link <?= $type === $key ? 'active' : '' ?> text-nowrap"
               href="/wallet/transactions?type=<?= $key ?>"><?= $label ?></a>
        </li>
        <?php endforeach; ?>
    </ul>

    <?php if (empty($transactions)): ?>
    <div class="card border-0 shadow-sm">
        <div class="card-body text-center py-5 text-muted">
            <i class="bi bi-receipt display-4 d-block mb-2"></i>
            <p>暂无交易记录</p>
        </div>
    </div>
    <?php else: ?>
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>类型</th><th>金额</th><th>关联委托</th><th>说明</th><th>时间</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($transactions as $tx): ?>
                    <tr>
                        <td>
                            <span class="badge bg-<?= tx_type_color($tx['type']) ?>">
                                <?= tx_type_label($tx['type']) ?>
                            </span>
                        </td>
                        <td class="<?= $tx['amount'] >= 0 ? 'text-success' : 'text-danger' ?> fw-bold">
                            <?= $tx['amount'] >= 0 ? '+' : '' ?><?= number_format($tx['amount']) ?>
                        </td>
                        <td class="small">
                            <?php if ($tx['task_title'] ?? ''): ?>
                                <a href="/tasks/<?= $tx['task_id'] ?>" class="text-decoration-none">
                                    <?= e(mb_substr($tx['task_title'], 0, 20)) ?><?= mb_strlen($tx['task_title']) > 20 ? '...' : '' ?>
                                </a>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                        <td class="small"><?= e($tx['description'] ?? '') ?></td>
                        <td class="small text-muted text-nowrap"><?= $tx['created_at'] ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <?php if (!empty($paginate) && $paginate['last_page'] > 1): ?>
    <div class="mt-4"><?= \App\Core\View::pagination($paginate, '/wallet/transactions?type=' . $type) ?></div>
    <?php endif; ?>
</div>
