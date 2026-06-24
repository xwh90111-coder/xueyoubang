<?php
$layout = 'main';
$currentPage = 'task';
$tasks = $tasks ?? [];
$paginate = $paginate ?? [];
$status = $status ?? 'all';
$statuses = [
    'all' => '全部', 'in_progress' => '进行中', 'submitted' => '待确认',
    'completed' => '已完成', 'dispute' => '纠纷中', 'expired' => '已超时', 'cancelled' => '已取消'
];
?>

<div class="container py-4">
    <h5 class="fw-bold mb-3"><i class="bi bi-briefcase me-2"></i>我的任务</h5>

    <!-- 状态Tab -->
    <ul class="nav nav-pills mb-3 flex-nowrap overflow-auto">
        <?php foreach ($statuses as $key => $label): ?>
        <li class="nav-item">
            <a class="nav-link <?= $status === $key ? 'active' : '' ?> text-nowrap"
               href="/my-orders?status=<?= $key ?>"><?= $label ?></a>
        </li>
        <?php endforeach; ?>
    </ul>

    <?php if (empty($tasks)): ?>
    <div class="card border-0 shadow-sm">
        <div class="card-body text-center py-5 text-muted">
            <i class="bi bi-inbox display-4 d-block mb-2"></i>
            <p><?= $status === 'all' ? '还没有接受过任务' : '此分类下没有任务' ?></p>
            <a href="/hall" class="btn btn-primary">去任务大厅看看</a>
        </div>
    </div>
    <?php else: ?>
    <div class="row g-3">
        <?php foreach ($tasks as $task): ?>
        <div class="col-md-6">
            <a href="/tasks/<?= $task['id'] ?>" class="text-decoration-none">
                <div class="card border-0 shadow-sm task-card h-100 <?= $task['status'] === 'in_progress' && strtotime($task['deadline']) - time() < 3600 ? 'border border-danger' : '' ?>">
                    <div class="card-body">
                        <div class="d-flex align-items-center mb-2">
                            <img src="<?= e($task['client_avatar'] ?? '/assets/images/default-avatar.svg') ?>"
                                 class="rounded-circle me-2" width="28" height="28" alt=""
                                 onerror="this.onerror=null;this.src='/assets/images/default-avatar.svg'">
                            <span class="small text-muted">委托人: <?= e($task['client_nickname'] ?? '') ?></span>
                        </div>
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="status-badge status-<?= $task['status'] ?>">
                                <?= task_status_label($task['status']) ?>
                            </span>
                            <span class="text-primary fw-bold"><?= number_format($task['reward']) ?> 学友币</span>
                        </div>
                        <h6 class="text-dark mb-1"><?= e($task['title']) ?></h6>
                        <div class="d-flex justify-content-between small text-muted">
                            <span>
                                <i class="bi bi-clock me-1"></i>
                                <span data-countdown="<?= $task['deadline'] ?>">
                                    <?= date('m-d H:i', strtotime($task['deadline'])) ?>
                                </span>
                            </span>
                            <?php if ($task['status'] === 'in_progress'): ?>
                                <a href="/tasks/<?= $task['id'] ?>/submit" class="btn btn-sm btn-success">提交凭证</a>
                            <?php elseif ($task['status'] === 'submitted'): ?>
                                <span class="badge bg-info">等待验收</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if (!empty($paginate) && $paginate['last_page'] > 1): ?>
    <div class="mt-4"><?= \App\Core\View::pagination($paginate, '/my-orders?status=' . $status) ?></div>
    <?php endif; ?>
</div>
