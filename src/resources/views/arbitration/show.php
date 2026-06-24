<?php
$layout = 'main';
$arb = $arb ?? [];
$task = $task ?? [];
$client = $client ?? [];
$helper = $helper ?? [];
$evidence = $evidence ?? [];
$evidenceImages = $evidenceImages ?? [];
$messages = $messages ?? [];
$isClient = auth_id() === ($task['user_id'] ?? 0);
$isHelper = auth_id() === ($task['helper_id'] ?? 0);
$arbStatus = $arb['status'] ?? 'pending_negotiation';
// 状态映射
$statusLabel = $arbStatus === 'pending_negotiation' ? '协商中' :
    ($arbStatus === 'system_suggested' ? '系统建议已生成' :
    ($arbStatus === 'pending_admin' ? '等待管理员裁定' :
    ($arbStatus === 'resolved' ? '已裁定' : $arbStatus)));
$statusColor = $arbStatus === 'pending_negotiation' ? 'info' :
    ($arbStatus === 'system_suggested' ? 'primary' :
    ($arbStatus === 'pending_admin' ? 'warning' :
    ($arbStatus === 'resolved' ? 'success' : 'secondary')));
// 仲裁进度步骤
$steps = [
    ['key' => 'pending_negotiation', 'label' => '协商', 'icon' => 'chat-dots'],
    ['key' => 'system_suggested', 'label' => '系统建议', 'icon' => 'robot'],
    ['key' => 'pending_admin', 'label' => '管理员裁定', 'icon' => 'person-check'],
    ['key' => 'resolved', 'label' => '已解决', 'icon' => 'check-circle'],
];
$currentStep = array_search($arbStatus, array_column($steps, 'key'));
$currentStep = $currentStep === false ? 0 : $currentStep;
?>

<div class="container py-4">
    <div class="row">
        <div class="col-lg-8">
            <!-- 标题 + 进度条 -->
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <h5 class="fw-bold mb-1"><i class="bi bi-gavel me-2 text-warning"></i>仲裁详情</h5>
                            <span class="badge bg-<?= $statusColor ?> fs-6 px-3 py-2"><?= $statusLabel ?></span>
                            <span class="text-muted ms-2">委托：<?= e($task['title']) ?> · <?= number_format($task['reward']) ?> 学友币</span>
                        </div>
                    </div>

                    <!-- 进度步骤条 -->
                    <div class="progress-steps mt-4">
                        <?php foreach ($steps as $i => $step): ?>
                        <div class="step-item <?= $i < $currentStep ? 'completed' : '' ?> <?= $i === $currentStep ? 'active' : '' ?>"
                             style="width: <?= 100/count($steps) ?>%">
                            <div class="step-circle">
                                <?php if ($i < $currentStep): ?><i class="bi bi-check"></i>
                                <?php elseif ($i === $currentStep): ?><i class="bi bi-<?= $step['icon'] ?>"></i>
                                <?php else: ?><?= $i + 1 ?><?php endif; ?>
                            </div>
                            <small class="d-block mt-1 <?= $i <= $currentStep ? 'fw-bold' : 'text-muted' ?>"><?= $step['label'] ?></small>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- 双方信息 -->
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <h6 class="fw-bold"><i class="bi bi-person me-1 text-primary"></i>委托人</h6>
                            <div class="d-flex align-items-center">
                                <img src="<?= e($client['avatar'] ?? '/assets/images/default-avatar.svg') ?>"
                                     class="rounded-circle me-2" width="36" height="36"
                                     onerror="this.onerror=null;this.src='/assets/images/default-avatar.svg'">
                                <div>
                                    <a href="/profile/<?= $client['id'] ?>" class="fw-bold text-decoration-none"><?= e($client['nickname'] ?? '') ?></a>
                                    <br><small class="text-muted">信用分：<?= $client['credit_score'] ?? 60 ?></small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <h6 class="fw-bold"><i class="bi bi-person-workspace me-1 text-success"></i>帮手</h6>
                            <div class="d-flex align-items-center">
                                <img src="<?= e($helper['avatar'] ?? '/assets/images/default-avatar.svg') ?>"
                                     class="rounded-circle me-2" width="36" height="36"
                                     onerror="this.onerror=null;this.src='/assets/images/default-avatar.svg'">
                                <div>
                                    <a href="/profile/<?= $helper['id'] ?>" class="fw-bold text-decoration-none"><?= e($helper['nickname'] ?? '') ?></a>
                                    <br><small class="text-muted">信用分：<?= $helper['credit_score'] ?? 60 ?></small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 系统建议 -->
            <?php if (in_array($arbStatus, ['system_suggested', 'pending_admin'], true)): ?>
            <div class="card border-0 shadow-sm mb-3 border-2 border-primary">
                <div class="card-header bg-primary bg-opacity-10 border-0 py-3">
                    <h6 class="fw-bold mb-0 text-primary"><i class="bi bi-robot me-2"></i>系统智能建议</h6>
                </div>
                <div class="card-body p-4">
                    <div class="p-3 bg-light rounded-3 mb-3">
                        <p class="mb-0"><?= e($arb['system_suggestion_note'] ?? '') ?></p>
                    </div>
                    <!-- 分账比例可视化 -->
                    <div class="row align-items-center mb-3">
                        <div class="col-5 text-end">
                            <span class="fw-bold text-success">帮手 <?= $arb['system_suggestion_ratio'] ?>%</span>
                            <br><small class="text-muted"><?= (int) ceil($task['reward'] * $arb['system_suggestion_ratio'] / 100) ?> 学友币</small>
                        </div>
                        <div class="col-2">
                            <div class="progress" style="height: 20px;">
                                <div class="progress-bar bg-success" style="width: <?= $arb['system_suggestion_ratio'] ?>%"></div>
                                <div class="progress-bar bg-secondary" style="width: <?= 100 - $arb['system_suggestion_ratio'] ?>%"></div>
                            </div>
                        </div>
                        <div class="col-5">
                            <span class="fw-bold text-muted">委托人退回 <?= 100 - $arb['system_suggestion_ratio'] ?>%</span>
                            <br><small class="text-muted"><?= $task['reward'] - (int) ceil($task['reward'] * $arb['system_suggestion_ratio'] / 100) ?> 学友币</small>
                        </div>
                    </div>
                    <?php if ($arbStatus === 'system_suggested'): ?>
                    <div class="d-flex gap-2 justify-content-center">
                        <button class="btn btn-success px-4" onclick="acceptSuggestion()">
                            <i class="bi bi-check-lg me-1"></i>接受建议
                        </button>
                        <button class="btn btn-outline-danger px-4" onclick="rejectSuggestion()">
                            <i class="bi bi-arrow-right me-1"></i>拒绝，提交管理员终裁
                        </button>
                    </div>
                    <p class="text-muted small text-center mt-2 mb-0">双方均接受则自动生效，12小时未回应视为接受</p>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- 管理员裁定结果 -->
            <?php if ($arbStatus === 'resolved' && $arb['final_ratio'] !== null): ?>
            <div class="card border-0 shadow-sm mb-3 border-2 border-success">
                <div class="card-header bg-success bg-opacity-10 border-0 py-3">
                    <h6 class="fw-bold mb-0 text-success"><i class="bi bi-check-circle-fill me-2"></i>最终裁定</h6>
                </div>
                <div class="card-body p-4 text-center">
                    <i class="bi bi-gavel text-success display-3 mb-2 d-block"></i>
                    <h5>帮手获得 <strong class="text-success"><?= $arb['final_ratio'] ?>%</strong> 酬金</h5>
                    <div class="progress my-3 mx-auto" style="height: 24px; max-width: 400px;">
                        <div class="progress-bar bg-success fw-bold" style="width: <?= $arb['final_ratio'] ?>%">
                            <?= $arb['final_ratio'] ?>% 帮手
                        </div>
                        <div class="progress-bar bg-secondary" style="width: <?= 100 - $arb['final_ratio'] ?>%">
                            <?= 100 - $arb['final_ratio'] ?>% 退回
                        </div>
                    </div>
                    <div class="bg-light rounded-3 p-3 text-start">
                        <small class="text-muted">裁定理由：</small>
                        <p class="mb-0"><?= e($arb['admin_note'] ?? '无') ?></p>
                    </div>
                    <small class="text-muted d-block mt-2">裁定时间：<?= $arb['resolved_at'] ?? '' ?></small>
                </div>
            </div>
            <?php endif; ?>

            <!-- 完成凭证 -->
            <?php if ($evidence): ?>
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0"><i class="bi bi-file-text me-2"></i>帮手提交的完成凭证</h6>
                </div>
                <div class="card-body">
                    <div class="p-3 bg-light rounded-3 mb-3">
                        <?= nl2br(e($evidence['description'])) ?>
                    </div>
                    <?php if (!empty($evidenceImages)): ?>
                    <div class="d-flex flex-wrap gap-2">
                        <?php foreach ($evidenceImages as $img): ?>
                        <a href="<?= e($img['image_path']) ?>" target="_blank">
                            <img src="<?= e($img['image_path']) ?>" class="rounded border"
                                 style="width:120px;height:120px;object-fit:cover;cursor:pointer">
                        </a>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                    <small class="text-muted d-block mt-2">提交于 <?= $evidence['submitted_at'] ?></small>
                </div>
            </div>
            <?php endif; ?>

            <!-- 沟通记录 -->
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h6 class="fw-bold mb-0"><i class="bi bi-chat-dots me-2"></i>沟通记录</h6>
                </div>
                <div class="card-body" style="max-height: 300px; overflow-y: auto;">
                    <?php if (empty($messages)): ?>
                    <p class="text-muted text-center py-3 mb-0">暂无沟通记录</p>
                    <?php else: ?>
                    <?php foreach ($messages as $msg):
                        $isMine = ($msg['sender_id'] === auth_id());
                    ?>
                    <div class="d-flex mb-2 <?= $isMine ? 'justify-content-end' : '' ?>">
                        <div class="message-bubble <?= $isMine ? 'message-sent' : 'message-received' ?>" style="max-width: 80%;">
                            <?php if (!$isMine): ?><small class="fw-bold d-block text-primary"><?= e($msg['sender_name']) ?></small><?php endif; ?>
                            <?= e($msg['content']) ?>
                            <div class="small <?= $isMine ? 'text-white-50' : 'text-muted' ?>" style="font-size:0.65rem;"><?= $msg['created_at'] ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- 侧边栏 -->
        <div class="col-lg-4 mt-3 mt-lg-0">
            <!-- 仲裁信息 -->
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body">
                    <h6 class="fw-bold mb-3">案件信息</h6>
                    <ul class="list-unstyled small mb-0">
                        <li class="mb-2"><strong>案件编号：</strong>#<?= $arb['id'] ?></li>
                        <li class="mb-2"><strong>委托编号：</strong>#<?= $task['id'] ?></li>
                        <li class="mb-2"><strong>酬金：</strong><?= number_format($task['reward']) ?> 学友币</li>
                        <li class="mb-2"><strong>发起方：</strong><span class="badge <?= ($arb['initiator_type']??'')==='client'?'bg-primary':'bg-info' ?>"><?= ($arb['initiator_type']??'')==='client'?'委托人':'帮手' ?></span></li>
                        <li class="mb-2"><strong>申请时间：</strong><?= $arb['created_at'] ?></li>
                        <li><strong>申请理由：</strong></li>
                    </ul>
                    <div class="p-2 bg-light rounded small mt-1"><?= e($arb['reason']) ?></div>
                </div>
            </div>

            <!-- 操作按钮 -->
            <?php if ($arbStatus === 'system_suggested'): ?>
            <div class="d-grid gap-2">
                <button class="btn btn-success" onclick="acceptSuggestion()"><i class="bi bi-check-lg me-1"></i>接受系统建议</button>
                <button class="btn btn-outline-danger" onclick="rejectSuggestion()"><i class="bi bi-arrow-right me-1"></i>提交管理员终裁</button>
            </div>
            <?php endif; ?>

            <!-- 委托链接 -->
            <div class="mt-3">
                <a href="/tasks/<?= $task['id'] ?>" class="btn btn-outline-secondary btn-sm w-100">
                    <i class="bi bi-arrow-left me-1"></i>返回委托详情
                </a>
            </div>
        </div>
    </div>
</div>

<style>
.progress-steps { display: flex; justify-content: space-between; position: relative; }
.progress-steps::before { content: ''; position: absolute; top: 15px; left: 12%; right: 12%; height: 3px; background: #e9ecef; z-index: 0; }
.step-item { position: relative; z-index: 1; text-align: center; }
.step-circle { width: 32px; height: 32px; border-radius: 50%; background: white; border: 3px solid #e9ecef; display: flex; align-items: center; justify-content: center; margin: 0 auto; font-size: 0.85rem; font-weight: bold; }
.step-item.active .step-circle { border-color: #0d6efd; background: #0d6efd; color: white; }
.step-item.completed .step-circle { border-color: #198754; background: #198754; color: white; }
</style>

<script>
function acceptSuggestion() {
    if (!confirm('确定接受系统建议？酬金将按比例自动分配。')) return;
    fetch('/arbitration/<?= $task['id'] ?>/accept-suggestion', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': '<?= csrf_token() ?>' },
        body: '_token=<?= csrf_token() ?>'
    }).then(r => r.json()).then(d => {
        alert(d.message);
        if (d.success) location.reload();
    });
}
function rejectSuggestion() {
    if (!confirm('确定拒绝系统建议？案件将提交管理员进行终裁。')) return;
    fetch('/arbitration/<?= $task['id'] ?>/reject-suggestion', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': '<?= csrf_token() ?>' },
        body: '_token=<?= csrf_token() ?>'
    }).then(r => r.json()).then(d => {
        alert(d.message);
        if (d.success) location.reload();
    });
}
</script>
