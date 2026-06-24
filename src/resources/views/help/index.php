<?php $layout = 'main'; ?>

<div class="container py-4">
    <h4 class="fw-bold mb-4"><i class="bi bi-question-circle me-2"></i>帮助中心</h4>
    <div class="row g-3">
        <?php foreach ([['guide','新手指南','book','如何使用平台的基础教程'],['faq','常见问题','chat-square-text','常见问题的解答汇总'],['rules','平台规则','shield-check','用户协议与交易规则'],['safety','安全提示','exclamation-triangle','校园交易安全须知']] as [$p,$t,$i,$d]): ?>
        <div class="col-md-6">
            <a href="/help/<?= $p ?>" class="text-decoration-none">
                <div class="card border-0 shadow-sm"><div class="card-body"><h6><i class="bi bi-<?= $i ?> me-2"></i><?= $t ?></h6><p class="text-muted small mb-0"><?= $d ?></p></div></div>
            </a>
        </div>
        <?php endforeach; ?>
    </div>
</div>
