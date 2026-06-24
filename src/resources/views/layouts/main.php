<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="学友帮——辽宁科技大学校园委托交易平台">
    <title><?= e($title ?? '学友帮') ?></title>

    <!-- Bootstrap 5 CSS (CDN) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <!-- 自定义CSS -->
    <link href="/assets/css/app.css" rel="stylesheet">
</head>
<body>
    <!-- 顶部导航栏 -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary sticky-top">
        <div class="container">
            <a class="navbar-brand fw-bold" href="/">
                <i class="bi bi-people-fill me-1"></i>学友帮
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link <?= ($currentPage ?? '') === 'home' ? 'active' : '' ?>" href="/">
                            <i class="bi bi-house-door"></i> 首页
                        </a>
                    </li>
                    <?php if (is_logged_in()):
                        $role = \App\Core\Session::get('user_role', 'client');
                    ?>
                    <!-- 委托人菜单 -->
                    <?php if ($role === 'client'): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle <?= ($currentPage ?? '') === 'task' ? 'active' : '' ?>" href="#" data-bs-toggle="dropdown">
                            <i class="bi bi-card-list"></i> 委托
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="/tasks/create"><i class="bi bi-plus-circle"></i> 发布委托</a></li>
                            <li><a class="dropdown-item" href="/my-tasks"><i class="bi bi-clipboard-check"></i> 我的委托</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="/tasks/draft"><i class="bi bi-pencil"></i> 草稿箱（<?= $draftCount ?? 0 ?>）</a></li>
                            <li><a class="dropdown-item" href="/tasks/templates"><i class="bi bi-bookmark"></i> 委托模板</a></li>
                        </ul>
                    </li>
                    <?php endif; ?>

                    <!-- 帮手菜单 -->
                    <?php if ($role === 'helper'): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= ($currentPage ?? '') === 'hall' ? 'active' : '' ?>" href="/hall">
                            <i class="bi bi-grid"></i> 任务大厅
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= ($currentPage ?? '') === 'orders' ? 'active' : '' ?>" href="/my-orders">
                            <i class="bi bi-briefcase"></i> 我的任务
                        </a>
                    </li>
                    <?php endif; ?>
                    <?php endif; ?>
                    <li class="nav-item">
                        <a class="nav-link" href="/help">
                            <i class="bi bi-question-circle"></i> 帮助
                        </a>
                    </li>
                </ul>

                <ul class="navbar-nav ms-auto">
                    <?php if (is_logged_in()): ?>
                    <!-- 消息通知 -->
                    <li class="nav-item dropdown">
                        <a class="nav-link position-relative" href="#" data-bs-toggle="dropdown" id="notificationDropdown">
                            <i class="bi bi-bell"></i>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger d-none" id="notificationBadge">
                                0
                            </span>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end shadow" style="width: 320px; max-height: 400px; overflow-y: auto;">
                            <div class="px-3 py-2 border-bottom">
                                <strong>消息通知</strong>
                                <a href="/notifications" class="float-end text-decoration-none small">查看全部</a>
                            </div>
                            <div id="notificationList" class="p-2 text-center text-muted small py-4">
                                暂无新通知
                            </div>
                        </div>
                    </li>

                    <!-- 私信 -->
                    <li class="nav-item">
                        <a class="nav-link position-relative" href="/messages">
                            <i class="bi bi-chat-dots"></i>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger d-none" id="messageBadge">
                                0
                            </span>
                        </a>
                    </li>

                    <!-- 身份切换 -->
                    <?php if (is_logged_in()): ?>
                    <li class="nav-item me-2">
                        <form action="/switch-role" method="POST" class="d-inline">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-sm <?= $role === 'client' ? 'btn-outline-warning' : 'btn-outline-info' ?>">
                                <?php if ($role === 'client'): ?>
                                    <i class="bi bi-person-badge me-1"></i>委托人模式
                                <?php else: ?>
                                    <i class="bi bi-person-workspace me-1"></i>帮手模式
                                <?php endif; ?>
                            </button>
                        </form>
                    </li>
                    <?php endif; ?>

                    <!-- 用户菜单 -->
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" data-bs-toggle="dropdown">
                            <img src="<?= e($auth['avatar'] ?? '/assets/images/default-avatar.png') ?>"
                                 class="rounded-circle me-1" width="28" height="28" alt="头像"
                                 onerror="this.onerror=null;this.src='/assets/images/default-avatar.svg'">
                            <span><?= e($auth['nickname'] ?? '用户') ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow">
                            <li class="px-3 py-2">
                                <small class="text-muted">
                                    信用分: <span class="fw-bold <?= ($auth['credit_score'] ?? 0) >= 90 ? 'text-warning' : 'text-success' ?>">
                                        <?= $auth['credit_score'] ?? 60 ?>
                                    </span>
                                </small>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="/profile"><i class="bi bi-person"></i> 个人中心</a></li>
                            <li><a class="dropdown-item" href="/dashboard"><i class="bi bi-speedometer2"></i> 数据面板</a></li>
                            <li><a class="dropdown-item" href="/wallet"><i class="bi bi-wallet2"></i> 我的钱包</a></li>
                            <li><a class="dropdown-item" href="/messages"><i class="bi bi-chat-dots"></i> 我的私信</a></li>
                            <li><a class="dropdown-item" href="/reviews"><i class="bi bi-star"></i> 我的评价</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="/notifications/preferences"><i class="bi bi-gear"></i> 通知设置</a></li>
                            <li>
                                <form action="/logout" method="POST" class="d-inline">
                                    <input type="hidden" name="_method" value="POST">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="dropdown-item text-danger">
                                        <i class="bi bi-box-arrow-right"></i> 退出登录
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </li>
                    <?php else: ?>
                    <li class="nav-item">
                        <a class="btn btn-outline-light me-2" href="/login">登录</a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-light" href="/register">注册</a>
                    </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Flash消息 -->
    <?php if (!empty($flash_success) || !empty($flash_error) || !empty($flash_warning) || !empty($flash_info)): ?>
    <div class="container mt-3" id="flashMessages">
        <?php if (!empty($flash_success)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill me-1"></i><?= e($flash_success) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>
        <?php if (!empty($flash_error)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-x-circle-fill me-1"></i><?= e($flash_error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>
        <?php if (!empty($flash_warning)): ?>
        <div class="alert alert-warning alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-1"></i><?= e($flash_warning) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>
        <?php if (!empty($flash_info)): ?>
        <div class="alert alert-info alert-dismissible fade show" role="alert">
            <i class="bi bi-info-circle-fill me-1"></i><?= e($flash_info) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- 主内容区 -->
    <main>
        <?= $content ?? '' ?>
    </main>

    <!-- 页脚 -->
    <footer class="bg-light mt-5 py-4 border-top">
        <div class="container">
            <div class="row">
                <div class="col-md-4 mb-3">
                    <h5 class="fw-bold text-primary"><i class="bi bi-people-fill me-1"></i>学友帮</h5>
                    <p class="text-muted small">辽宁科技大学校园委托交易平台<br>连接需求与能力，让校园生活更便捷</p>
                </div>
                <div class="col-md-4 mb-3">
                    <h6>快速链接</h6>
                    <ul class="list-unstyled small">
                        <li><a href="/help" class="text-decoration-none text-muted">帮助中心</a></li>
                        <li><a href="/help/rules" class="text-decoration-none text-muted">平台规则</a></li>
                        <li><a href="/help/faq" class="text-decoration-none text-muted">常见问题</a></li>
                        <li><a href="/help/safety" class="text-decoration-none text-muted">安全提示</a></li>
                    </ul>
                </div>
                <div class="col-md-4 mb-3">
                    <h6>关于</h6>
                    <p class="text-muted small">
                        ⚠ 模拟交易平台，仅用于教学演示<br>
                        本平台不涉及真实资金流转
                    </p>
                    <p class="text-muted small mb-0">© <?= date('Y') ?> 学友帮 v1.0</p>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- 自定义JS -->
    <script src="/assets/js/app.js"></script>
</body>
</html>
