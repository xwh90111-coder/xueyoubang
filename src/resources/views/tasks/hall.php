<?php
$layout = 'main';
$currentPage = 'hall';
$tasks = $tasks ?? [];
$paginate = $paginate ?? [];
$categories = $categories ?? [];
$filters = $filters ?? [];
?>

<div class="container py-4">
    <!-- 搜索栏 -->
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body p-3">
            <form class="row g-2 align-items-end" id="searchForm">
                <!-- 关键词 -->
                <div class="col-md-3">
                    <input type="text" class="form-control" name="keyword" placeholder="搜索委托..."
                           value="<?= e($filters['keyword'] ?? '') ?>">
                </div>
                <!-- 分类 -->
                <div class="col-md-2">
                    <select class="form-select" name="category_id">
                        <option value="">全部分类</option>
                        <?php foreach ($categories as $cat): ?>
                        <optgroup label="<?= e($cat['name']) ?>">
                            <?php foreach ($cat['children'] as $child): ?>
                            <option value="<?= $child['id'] ?>" <?= ($filters['categoryId'] ?? '') == $child['id'] ? 'selected' : '' ?>>
                                <?= e($child['name']) ?>
                            </option>
                            <?php endforeach; ?>
                        </optgroup>
                        <?php endforeach; ?>
                    </select>
                </div>
                <!-- 酬金 -->
                <div class="col-md-2">
                    <div class="input-group input-group-sm">
                        <input type="number" class="form-control" name="reward_min" placeholder="最低"
                               value="<?= e($filters['rewardMin'] ?? 0) ?>">
                        <span class="input-group-text">-</span>
                        <input type="number" class="form-control" name="reward_max" placeholder="最高"
                               value="<?= e($filters['rewardMax'] ?? 500) ?>">
                    </div>
                </div>
                <!-- 排序 -->
                <div class="col-md-2">
                    <select class="form-select" name="sort">
                        <option value="latest" <?= ($filters['sort'] ?? '') === 'latest' ? 'selected' : '' ?>>最新发布</option>
                        <option value="highest_reward" <?= ($filters['sort'] ?? '') === 'highest_reward' ? 'selected' : '' ?>>酬金最高</option>
                        <option value="lowest_reward" <?= ($filters['sort'] ?? '') === 'lowest_reward' ? 'selected' : '' ?>>酬金最低</option>
                        <option value="urgent" <?= ($filters['sort'] ?? '') === 'urgent' ? 'selected' : '' ?>>即将截止</option>
                    </select>
                </div>
                <div class="col-md-1">
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-search"></i></button>
                </div>
            </form>
        </div>
    </div>

    <!-- 结果计数 -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <span class="text-muted small">共找到 <strong><?= $paginate['total'] ?? 0 ?></strong> 个委托</span>
    </div>

    <!-- 委托列表 -->
    <?php if (empty($tasks)): ?>
    <div class="card border-0 shadow-sm">
        <div class="card-body text-center py-5 text-muted">
            <i class="bi bi-search display-4 d-block mb-2"></i>
            <p>没有找到符合条件的委托</p>
            <button class="btn btn-outline-primary btn-sm" onclick="document.getElementById('searchForm').reset();document.getElementById('searchForm').submit();">
                清除筛选
            </button>
        </div>
    </div>
    <?php else: ?>
    <div class="row g-3">
        <?php foreach ($tasks as $task): ?>
        <div class="col-lg-6">
            <a href="/tasks/<?= $task['id'] ?>" class="text-decoration-none">
                <div class="card border-0 shadow-sm task-card h-100">
                    <div class="card-body">
                        <div class="d-flex align-items-start mb-2">
                            <img src="<?= e($task['client_avatar'] ?? '/assets/images/default-avatar.svg') ?>"
                                 class="rounded-circle me-2" width="32" height="32" alt=""
                                 onerror="this.onerror=null;this.src='/assets/images/default-avatar.svg'">
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between">
                                    <span class="fw-bold small text-dark"><?= e($task['client_nickname']) ?></span>
                                    <span class="badge <?php
                                        $level = $task['client_level'] ?? 'normal';
                                        echo credit_level_badge($level);
                                    ?> small"><?= $task['client_credit'] ?>分</span>
                                </div>
                            </div>
                        </div>
                        <h6 class="text-dark mb-2"><?= e($task['title']) ?></h6>
                        <p class="text-muted small mb-2">
                            <?= mb_strlen(strip_tags($task['description'])) > 80 ? mb_substr(strip_tags($task['description']), 0, 80) . '...' : strip_tags($task['description']) ?>
                        </p>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-primary fw-bold"><?= number_format($task['reward']) ?> 学友币</span>
                            <small class="text-muted" data-countdown="<?= $task['deadline'] ?>">
                                截止: <?= date('m-d H:i', strtotime($task['deadline'])) ?>
                            </small>
                        </div>
                        <?php if ($task['accept_mode'] === 'apply'): ?>
                            <small class="badge bg-info">需申请接单</small>
                        <?php endif; ?>
                        <?php
                        $skills = $task['required_skills'] ? json_decode($task['required_skills'], true) : [];
                        ?>
                        <?php if (!empty($skills)): ?>
                        <div class="mt-1">
                            <?php foreach ($skills as $sk): ?>
                                <small class="badge bg-light text-dark border me-1"><?= e($sk) ?></small>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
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
        <?= \App\Core\View::pagination($paginate, '/hall?' . http_build_query(array_filter($filters))) ?>
    </div>
    <?php endif; ?>
</div>
