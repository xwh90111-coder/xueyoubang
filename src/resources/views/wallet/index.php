<?php
$layout = 'main';
$wallet = $wallet ?? [];
$recentTx = $recentTx ?? [];
$monthStats = $monthStats ?? [];
?>

<div class="container py-4">
    <h5 class="fw-bold mb-4"><i class="bi bi-wallet2 me-2"></i>我的钱包</h5>

    <!-- 余额卡片 -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm bg-primary text-white">
                <div class="card-body text-center py-4">
                    <div class="small opacity-75 mb-1">可用余额</div>
                    <div class="display-6 fw-bold"><?= number_format($wallet['balance'] ?? 0) ?></div>
                    <div class="small opacity-75">学友币</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm bg-warning text-dark">
                <div class="card-body text-center py-4">
                    <div class="small opacity-75 mb-1">冻结金额</div>
                    <div class="display-6 fw-bold"><?= number_format($wallet['frozen_balance'] ?? 0) ?></div>
                    <div class="small opacity-75">学友币</div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm bg-success text-white">
                <div class="card-body text-center py-4">
                    <div class="small opacity-75 mb-1">累计收入</div>
                    <div class="display-6 fw-bold"><?= number_format($wallet['total_income'] ?? 0) ?></div>
                    <div class="small opacity-75">学友币</div>
                </div>
            </div>
        </div>
    </div>

    <!-- 本月统计 + 模拟提示 -->
    <div class="row g-3 mb-4">
        <div class="col-md-8">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h6 class="fw-bold mb-3">本月概览（<?= date('Y年m月') ?>）</h6>
                    <div class="row text-center">
                        <div class="col-6">
                            <div class="text-success fw-bold fs-4">+<?= number_format($monthStats['income'] ?? 0) ?></div>
                            <small class="text-muted">收入</small>
                        </div>
                        <div class="col-6">
                            <div class="text-danger fw-bold fs-4">-<?= number_format($monthStats['expense'] ?? 0) ?></div>
                            <small class="text-muted">支出</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="alert alert-warning h-100 d-flex align-items-center mb-0">
                <div class="text-center w-100">
                    <i class="bi bi-exclamation-triangle-fill fs-3 mb-2 d-block"></i>
                    <small>模拟交易平台<br>仅用于教学演示<br>不涉及真实资金流转</small>
                </div>
            </div>
        </div>
    </div>

    <!-- 最近交易 -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
            <h6 class="fw-bold mb-0">最近交易</h6>
            <a href="/wallet/transactions" class="btn btn-sm btn-outline-primary">查看全部</a>
        </div>
        <?php if (empty($recentTx)): ?>
        <div class="card-body text-center py-4 text-muted">
            <i class="bi bi-receipt display-4 d-block mb-2"></i>暂无交易记录
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr><th>类型</th><th>金额</th><th>说明</th><th>时间</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($recentTx as $tx): ?>
                    <tr>
                        <td>
                            <span class="badge bg-<?= tx_type_color($tx['type']) ?>">
                                <?= tx_type_label($tx['type']) ?>
                            </span>
                        </td>
                        <td class="<?= $tx['amount'] >= 0 ? 'text-success' : 'text-danger' ?> fw-bold">
                            <?= $tx['amount'] >= 0 ? '+' : '' ?><?= number_format($tx['amount']) ?>
                        </td>
                        <td class="small"><?= e($tx['description'] ?? '') ?></td>
                        <td class="small text-muted"><?= $tx['created_at'] ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>
