<?php
$currentPage = 'home';
$layout = 'main';
?>

<!-- 英雄横幅 -->
<section class="bg-primary text-white py-5">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-7">
                <h1 class="display-4 fw-bold">校园委托，一呼百应</h1>
                <p class="lead mb-4">
                    需要帮忙？发布委托找到靠谱帮手。<br>
                    想赚零花？利用课余时间接单赚钱。
                </p>
                <div class="d-flex gap-2">
                    <?php if (is_logged_in()): ?>
                    <a href="/tasks/create" class="btn btn-light btn-lg px-4">
                        <i class="bi bi-plus-circle me-1"></i>发布委托
                    </a>
                    <a href="/hall" class="btn btn-outline-light btn-lg px-4">
                        <i class="bi bi-grid me-1"></i>任务大厅
                    </a>
                    <?php else: ?>
                    <a href="/register" class="btn btn-light btn-lg px-4">
                        <i class="bi bi-person-plus me-1"></i>立即注册
                    </a>
                    <a href="/login" class="btn btn-outline-light btn-lg px-4">
                        <i class="bi bi-box-arrow-in-right me-1"></i>登录
                    </a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-lg-5 d-none d-lg-block text-center">
                <i class="bi bi-people-fill" style="font-size: 12rem; opacity: 0.3;"></i>
            </div>
        </div>
    </div>
</section>

<!-- 统计数字 -->
<section class="py-4 bg-light">
    <div class="container">
        <div class="row text-center">
            <div class="col-4">
                <h3 class="fw-bold text-primary mb-0"><?= number_format($stats['total_tasks'] ?? 0) ?></h3>
                <small class="text-muted">累计委托</small>
            </div>
            <div class="col-4">
                <h3 class="fw-bold text-success mb-0"><?= number_format($stats['completed_tasks'] ?? 0) ?></h3>
                <small class="text-muted">已完成</small>
            </div>
            <div class="col-4">
                <h3 class="fw-bold text-info mb-0"><?= number_format($stats['total_users'] ?? 0) ?></h3>
                <small class="text-muted">注册用户</small>
            </div>
        </div>
    </div>
</section>

<!-- 怎么用 -->
<section class="py-5">
    <div class="container">
        <h2 class="text-center mb-5 fw-bold">三步完成交易</h2>
        <div class="row g-4">
            <div class="col-md-4 text-center">
                <div class="p-4 rounded-3 bg-light h-100">
                    <div class="display-3 text-primary mb-3">1</div>
                    <h5>📝 发布委托</h5>
                    <p class="text-muted small">填写委托内容、设置酬金和截止时间，酬金由平台暂时保管</p>
                </div>
            </div>
            <div class="col-md-4 text-center">
                <div class="p-4 rounded-3 bg-light h-100">
                    <div class="display-3 text-success mb-3">2</div>
                    <h5>🤝 帮手接单</h5>
                    <p class="text-muted small">帮手在任务大厅浏览委托，接受合适的任务并按时完成</p>
                </div>
            </div>
            <div class="col-md-4 text-center">
                <div class="p-4 rounded-3 bg-light h-100">
                    <div class="display-3 text-info mb-3">3</div>
                    <h5>💰 确认付款</h5>
                    <p class="text-muted small">委托人验收完成凭证，确认满意后酬金自动转入帮手账户</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 分类入口 -->
<section class="py-5 bg-light">
    <div class="container">
        <h2 class="text-center mb-4 fw-bold">探索委托分类</h2>
        <div class="row g-3">
            <?php
            $categories = [
                ['icon' => '🏃', 'name' => '跑腿代办', 'desc' => '代取快递、代买物品、代办事务', 'color' => 'primary'],
                ['icon' => '📚', 'name' => '学习辅导', 'desc' => '课程辅导、考试冲刺、技能教学', 'color' => 'success'],
                ['icon' => '💻', 'name' => '技术服务', 'desc' => '编程、设计、视频剪辑、修电脑', 'color' => 'info'],
                ['icon' => '🔄', 'name' => '二手交易', 'desc' => '教材、电子产品、生活用品', 'color' => 'warning'],
                ['icon' => '🚗', 'name' => '出行拼车', 'desc' => '市内拼车、跨校出行、接送', 'color' => 'danger'],
                ['icon' => '🎯', 'name' => '其他服务', 'desc' => '活动协助、问卷、校园咨询', 'color' => 'secondary'],
            ];
            foreach ($categories as $cat):
            ?>
            <div class="col-6 col-md-4 col-lg-2">
                <a href="/hall?category=<?= urlencode($cat['name']) ?>" class="text-decoration-none">
                    <div class="card border-0 shadow-sm text-center h-100 hover-shadow">
                        <div class="card-body">
                            <div class="display-6 mb-2"><?= $cat['icon'] ?></div>
                            <h6 class="text-<?= $cat['color'] ?> mb-1"><?= $cat['name'] ?></h6>
                            <small class="text-muted d-none d-md-block"><?= $cat['desc'] ?></small>
                        </div>
                    </div>
                </a>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 最新委托 -->
<?php if (!empty($latestTasks)): ?>
<section class="py-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="fw-bold mb-0">最新委托</h2>
            <a href="/hall" class="btn btn-outline-primary btn-sm">查看全部 →</a>
        </div>
        <div class="row g-3">
            <?php foreach ($latestTasks as $task): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="badge bg-primary"><?= e($task['category_id'] ?? '委托') ?></span>
                            <span class="text-primary fw-bold"><?= \App\Core\View::money($task['reward']) ?></span>
                        </div>
                        <h6 class="card-title">
                            <a href="/tasks/<?= $task['id'] ?>" class="text-decoration-none text-dark stretched-link">
                                <?= e($task['title']) ?>
                            </a>
                        </h6>
                        <p class="card-text small text-muted">
                            <?= mb_strlen($task['description'] ?? '') > 60 ? mb_substr(e($task['description']), 0, 60) . '...' : e($task['description'] ?? '') ?>
                        </p>
                    </div>
                    <div class="card-footer bg-white border-0 text-muted small">
                        <i class="bi bi-clock me-1"></i>截止: <?= \App\Core\View::timeAgo($task['deadline']) ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- 安全保障 -->
<section class="py-5 bg-light">
    <div class="container">
        <h2 class="text-center mb-4 fw-bold">平台保障</h2>
        <div class="row g-4">
            <div class="col-md-4 text-center">
                <div class="display-5 text-success mb-2"><i class="bi bi-shield-check"></i></div>
                <h6>酬金冻结保障</h6>
                <p class="text-muted small">发布委托时酬金由平台冻结，完成确认后才划转，保障双方资金安全</p>
            </div>
            <div class="col-md-4 text-center">
                <div class="display-5 text-primary mb-2"><i class="bi bi-chat-square-text"></i></div>
                <h6>内置私信沟通</h6>
                <p class="text-muted small">委托和帮手可通过平台内置的即时通讯功能实时沟通，避免误解</p>
            </div>
            <div class="col-md-4 text-center">
                <div class="display-5 text-warning mb-2"><i class="bi bi-gavel"></i></div>
                <h6>公正仲裁机制</h6>
                <p class="text-muted small">出现纠纷时由管理员介入审查证据，公平裁定酬金分配，保障权益</p>
            </div>
        </div>
    </div>
</section>

<!-- 模拟平台提示 -->
<div class="container">
    <div class="alert alert-warning text-center mt-4" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>
        <strong>温馨提示：</strong>本平台为课程教学演示项目，所有交易使用虚拟货币"学友币"，不涉及真实资金流转。
    </div>
</div>
