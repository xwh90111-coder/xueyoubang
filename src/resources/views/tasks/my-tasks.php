<?php
$layout = 'main';
$currentPage = 'task';
$tasks = $tasks ?? [];
$paginate = $paginate ?? [];
$status = $status ?? 'all';
$statuses = [
    'all' => '全部', 'draft' => '草稿', 'pending' => '待接受',
    'in_progress' => '进行中', 'submitted' => '待确认', 'completed' => '已完成',
    'cancelled' => '已取消', 'dispute' => '纠纷中', 'expired' => '已超时'
];
?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0"><i class="bi bi-clipboard-check me-2"></i>我的委托</h5>
        <a href="/tasks/create" class="btn btn-primary">
            <i class="bi bi-plus-circle me-1"></i>发布新委托
        </a>
    </div>

    <!-- 状态Tab -->
    <ul class="nav nav-pills mb-3 flex-nowrap overflow-auto" style="flex-wrap: nowrap;">
        <?php foreach ($statuses as $key => $label): ?>
        <li class="nav-item">
            <a class="nav-link <?= $status === $key ? 'active' : '' ?> text-nowrap"
               href="/my-tasks?status=<?= $key ?>"><?= $label ?></a>
        </li>
        <?php endforeach; ?>
    </ul>

    <!-- 委托列表 -->
    <?php if (empty($tasks)): ?>
    <div class="card border-0 shadow-sm">
        <div class="card-body text-center py-5 text-muted">
            <i class="bi bi-inbox display-4 d-block mb-2"></i>
            <p><?= $status === 'all' ? '还没有发布过委托' : '此分类下没有委托' ?></p>
            <a href="/tasks/create" class="btn btn-primary">发布第一个委托</a>
        </div>
    </div>
    <?php else: ?>
    <div class="row g-3">
        <?php foreach ($tasks as $task): ?>
        <div class="col-md-6">
            <a href="/tasks/<?= $task['id'] ?>" class="text-decoration-none">
                <div class="card border-0 shadow-sm h-100 task-card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="status-badge status-<?= $task['status'] ?>">
                                <?= task_status_label($task['status']) ?>
                            </span>
                            <span class="text-primary fw-bold"><?= number_format($task['reward']) ?> 学友币</span>
                        </div>
                        <h6 class="text-dark mb-1"><?= e($task['title']) ?></h6>
                        <p class="text-muted small mb-2">
                            <?= mb_strlen($task['description']) > 80 ? mb_substr(strip_tags($task['description']), 0, 80) . '...' : strip_tags($task['description']) ?>
                        </p>
                        <div class="d-flex justify-content-between small text-muted">
                            <span><i class="bi bi-clock me-1"></i>截止: <?= date('m-d H:i', strtotime($task['deadline'])) ?></span>
                            <?php if ($task['helper_nickname'] ?? ''): ?>
                                <span>帮手: <?= e($task['helper_nickname']) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- 分页 -->
    <?php if (!empty($paginate) && $paginate['last_page'] > 1): ?>
    <div class="mt-4">
        <?= \App\Core\View::pagination($paginate, '/my-tasks?status=' . $status) ?>
    </div>
    <?php endif; ?>
</div>
