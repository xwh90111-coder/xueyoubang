<?php
$layout = 'main';
$task = $task ?? [];
$client = $client ?? [];
$helper = $helper ?? [];
$images = $images ?? [];
$evidence = $evidence ?? [];
$evidenceImages = $evidenceImages ?? [];
$timeline = $timeline ?? [];
$arbitration = $arbitration ?? [];
$isOwner = is_logged_in() && auth_id() === ($task['user_id'] ?? 0);
$isHelper = is_logged_in() && auth_id() === ($task['helper_id'] ?? 0);
$status = $task['status'] ?? '';
?>

<div class="container py-4">
    <div class="row">
        <div class="col-lg-8">
            <!-- 委托标题和状态 -->
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <span class="status-badge status-<?= $status ?> mb-2 d-inline-block">
                                <?= task_status_label($status) ?>
                            </span>
                            <h4 class="fw-bold mt-1"><?= e($task['title']) ?></h4>
                        </div>
                        <div class="text-end">
                            <div class="fw-bold text-primary fs-5"><?= number_format($task['reward']) ?> 学友币</div>
                            <small class="text-muted">截止: <?= date('Y-m-d H:i', strtotime($task['deadline'])) ?></small>
                        </div>
                    </div>

                    <!-- 委托人信息 -->
                    <div class="d-flex align-items-center mb-3 pb-3 border-bottom">
                        <img src="<?= e($client['avatar'] ?? '/assets/images/default-avatar.svg') ?>"
                             class="rounded-circle me-2" width="36" height="36" alt=""
                             onerror="this.onerror=null;this.src='/assets/images/default-avatar.svg'">
                        <div>
                            <a href="/profile/<?= $client['id'] ?>" class="fw-bold text-decoration-none">
                                <?= e($client['nickname'] ?? '') ?>
                            </a>
                            <span class="badge <?= credit_level_badge($client['credit_level'] ?? 'normal') ?> small"><?= $client['credit_score'] ?? 60 ?>分</span>
                            <br><small class="text-muted">发布于 <?= $task['created_at'] ?></small>
                        </div>
                    </div>

                    <!-- 描述 -->
                    <div class="mb-3">
                        <h6 class="fw-bold">委托详情</h6>
                        <div class="p-3 bg-light rounded-3">
                            <?= nl2br(e($task['description'])) ?>
                        </div>
                    </div>

                    <!-- 图片 -->
                    <?php if (!empty($images)): ?>
                    <div class="mb-3">
                        <h6 class="fw-bold">辅助图片</h6>
                        <div class="d-flex flex-wrap gap-2">
                            <?php foreach ($images as $img): ?>
                            <a href="<?= e($img['image_path']) ?>" target="_blank">
                                <img src="<?= e($img['image_path']) ?>" class="rounded" style="width:100px;height:100px;object-fit:cover">
                            </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- 帮手信息 -->
                    <?php if ($helper): ?>
                    <div class="alert alert-info mb-0">
                        <div class="d-flex align-items-center">
                            <img src="<?= e($helper['avatar'] ?? '/assets/images/default-avatar.svg') ?>"
                                 class="rounded-circle me-2" width="32" height="32" alt=""
                                 onerror="this.onerror=null;this.src='/assets/images/default-avatar.svg'">
                            <span>帮手：<a href="/profile/<?= $helper['id'] ?>" class="fw-bold"><?= e($helper['nickname']) ?></a></span>
                            <?php if ($status === 'in_progress' && $isOwner): ?>
                                <a href="/messages/<?= $helper['id'] ?>" class="btn btn-outline-primary btn-sm ms-auto">
                                    <i class="bi bi-chat-dots me-1"></i>联系帮手
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- 完成凭证（待确认/已完成/纠纷中） -->
            <?php if ($evidence && in_array($status, ['submitted','completed','dispute','auto_confirmed'])): ?>
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body p-4">
                    <h6 class="fw-bold"><i class="bi bi-upload me-2"></i>完成凭证</h6>
                    <p><?= nl2br(e($evidence['description'])) ?></p>
                    <div class="d-flex flex-wrap gap-2">
                        <?php foreach ($evidenceImages as $img): ?>
                        <a href="<?= e($img['image_path']) ?>" target="_blank">
                            <img src="<?= e($img['image_path']) ?>" class="rounded" style="width:120px;height:120px;object-fit:cover">
                        </a>
                        <?php endforeach; ?>
                    </div>
                    <small class="text-muted mt-2 d-block">提交于 <?= $evidence['submitted_at'] ?></small>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- 侧边栏 -->
        <div class="col-lg-4 mt-3 mt-lg-0">
            <!-- 操作按钮 -->
            <?php if ($isOwner): ?>
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body">
                    <h6 class="fw-bold mb-3">操作</h6>
                    <?php if ($status === 'pending'): ?>
                        <?php if (($task['accept_mode'] ?? 'instant') === 'apply'): ?>
                            <a href="/tasks/<?= $task['id'] ?>/applications" class="btn btn-warning btn-sm w-100 mb-2">
                                <i class="bi bi-people-fill me-1"></i>查看接单申请
                                <?php if ($appCount > 0): ?>
                                    <span class="badge bg-danger ms-1"><?= $appCount ?></span>
                                <?php endif; ?>
                            </a>
                        <?php endif; ?>
                        <a href="/tasks/<?= $task['id'] ?>/edit" class="btn btn-outline-primary btn-sm w-100 mb-2">编辑委托</a>
                        <form method="POST" action="/tasks/<?= $task['id'] ?>/cancel" onsubmit="return confirm('确定取消该委托？')">
                            <?= csrf_field() ?>
                            <button class="btn btn-outline-danger btn-sm w-100">取消委托</button>
                        </form>
                    <?php elseif ($status === 'submitted'): ?>
                        <a href="/tasks/<?= $task['id'] ?>/verify" class="btn btn-success btn-sm w-100 mb-2">查看并验收</a>
                        <a href="/tasks/<?= $task['id'] ?>/arbitration" class="btn btn-outline-warning btn-sm w-100">申请仲裁</a>
                    <?php elseif ($status === 'completed'): ?>
                        <a href="/tasks/<?= $task['id'] ?>/review" class="btn btn-outline-primary btn-sm w-100 mb-2">评价帮手</a>
                    <?php elseif ($status === 'dispute'): ?>
                        <span class="text-muted small">仲裁进行中，请等待管理员裁定</span>
                    <?php endif; ?>
                </div>
            </div>
            <?php elseif ($isHelper): ?>
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body">
                    <h6 class="fw-bold mb-3">操作</h6>
                    <?php if ($status === 'in_progress'): ?>
                        <a href="/tasks/<?= $task['id'] ?>/submit" class="btn btn-success btn-sm w-100 mb-2">提交完成凭证</a>
                        <form method="POST" action="/tasks/<?= $task['id'] ?>/abandon" onsubmit="return confirm('确定放弃该任务？将扣除5分信用分。')">
                            <?= csrf_field() ?>
                            <button class="btn btn-outline-danger btn-sm w-100">放弃任务</button>
                        </form>
                    <?php elseif ($status === 'submitted'): ?>
                        <a href="/messages/<?= $task['user_id'] ?>" class="btn btn-outline-primary btn-sm w-100 mb-2">联系委托人</a>
                    <?php elseif ($status === 'completed'): ?>
                        <a href="/tasks/<?= $task['id'] ?>/review" class="btn btn-outline-primary btn-sm w-100">评价委托人</a>
                    <?php endif; ?>
                </div>
            </div>
            <?php elseif (is_logged_in() && $status === 'pending'): ?>
            <!-- 非委托人、非帮手的登录用户，对pending委托显示接单按钮 -->
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body">
                    <h6 class="fw-bold mb-3">操作</h6>
                    <?php if (($task['accept_mode'] ?? 'instant') === 'apply'): ?>
                        <button class="btn btn-primary btn-sm w-100 mb-2" onclick="applyTask()">
                            <i class="bi bi-send me-1"></i>申请接单
                        </button>
                    <?php else: ?>
                        <form id="acceptForm" onsubmit="return acceptTask(event)">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-success btn-sm w-100">
                                <i class="bi bi-hand-index me-1"></i>接受任务
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

<script>
async function acceptTask(e) {
    e.preventDefault();
    if (!confirm('确定接受此委托？接受后请在截止时间前完成。')) return;
    try {
        const r = await fetch('/tasks/<?= $task['id'] ?>/accept', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': '<?= csrf_token() ?>' },
            body: '_token=<?= csrf_token() ?>'
        });
        const d = await r.json();
        alert(d.message);
        if (d.success) location.reload();
    } catch(err) { alert('网络错误'); }
}
async function applyTask() {
    const reason = prompt('请输入申请理由（5-200字）：');
    if (!reason || reason.length < 5) return;
    try {
        const r = await fetch('/tasks/<?= $task['id'] ?>/apply', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': '<?= csrf_token() ?>' },
            body: 'reason=' + encodeURIComponent(reason) + '&_token=<?= csrf_token() ?>'
        });
        const d = await r.json();
        alert(d.message);
        if (d.success) location.reload();
    } catch(err) { alert('网络错误'); }
}
</script>

            <!-- 委托信息 -->
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body">
                    <h6 class="fw-bold mb-3">委托信息</h6>
                    <ul class="list-unstyled small mb-0">
                        <li class="mb-1"><strong>分类：</strong><?= e($task['category_id'] ?? '') ?></li>
                        <li class="mb-1"><strong>接单模式：</strong><?= ($task['accept_mode'] ?? '') === 'apply' ? '申请接单' : '直接抢单' ?></li>
                        <li class="mb-1"><strong>要求技能：</strong>
                            <?php
                            $skills = $task['required_skills'] ? json_decode($task['required_skills'], true) : [];
                            echo !empty($skills) ? implode(', ', $skills) : '无';
                            ?>
                        </li>
                        <li class="mb-1"><strong>委托编号：</strong>#<?= $task['id'] ?></li>
                    </ul>
                </div>
            </div>

            <!-- 状态时间线 -->
            <?php if (!empty($timeline)): ?>
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h6 class="fw-bold mb-3">状态时间线</h6>
                    <ul class="list-unstyled">
                        <?php foreach ($timeline as $item): ?>
                        <li class="d-flex mb-3">
                            <div class="text-primary me-2"><i class="bi <?= $item['icon'] ?>"></i></div>
                            <div>
                                <div class="small fw-bold"><?= $item['event'] ?></div>
                                <div class="text-muted" style="font-size:0.75rem"><?= $item['time'] ?></div>
                            </div>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
