<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e(($title ?? '后台管理') . ' | 学友帮') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="/assets/css/app.css" rel="stylesheet">
</head>
<body>
    <!-- 顶部导航 -->
    <nav class="navbar navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="/admin">
                <i class="bi bi-shield-lock-fill me-2"></i>学友帮后台管理
            </a>
            <div class="d-flex align-items-center">
                <span class="text-light me-3 small">
                    <i class="bi bi-person-circle me-1"></i><?= e($admin_name ?? '管理员') ?>
                </span>
                <a href="/" class="btn btn-outline-light btn-sm me-2" target="_blank">
                    <i class="bi bi-eye"></i> 前台
                </a>
                <form action="/admin/logout" method="POST" class="d-inline">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-outline-danger btn-sm">
                        <i class="bi bi-box-arrow-right"></i> 退出
                    </button>
                </form>
            </div>
        </div>
    </nav>

    <div class="container-fluid">
        <div class="row">
            <!-- 侧边栏 -->
            <nav class="col-md-2 d-md-block admin-sidebar p-0">
                <div class="pt-3">
                    <div class="px-3 mb-2">
                        <small class="text-muted text-uppercase" style="font-size: 0.65rem; letter-spacing: 1px;">主导航</small>
                    </div>
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link <?= ($currentAdminPage ?? '') === 'dashboard' ? 'active' : '' ?>" href="/admin/dashboard">
                                <i class="bi bi-speedometer2"></i> 仪表盘
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= ($currentAdminPage ?? '') === 'users' ? 'active' : '' ?>" href="/admin/users">
                                <i class="bi bi-people"></i> 用户管理
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= ($currentAdminPage ?? '') === 'tasks' ? 'active' : '' ?>" href="/admin/tasks">
                                <i class="bi bi-card-list"></i> 委托管理
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= ($currentAdminPage ?? '') === 'arbitrations' ? 'active' : '' ?>" href="/admin/arbitrations">
                                <i class="bi bi-gavel"></i> 仲裁管理
                                <span class="badge bg-danger ms-1" id="pendingArbitrationCount">0</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= ($currentAdminPage ?? '') === 'finances' ? 'active' : '' ?>" href="/admin/finances">
                                <i class="bi bi-cash-stack"></i> 资金管理
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= ($currentAdminPage ?? '') === 'reviews' ? 'active' : '' ?>" href="/admin/reviews">
                                <i class="bi bi-star"></i> 评价管理
                            </a>
                        </li>
                    </ul>

                    <div class="px-3 mt-4 mb-2">
                        <small class="text-muted text-uppercase" style="font-size: 0.65rem; letter-spacing: 1px;">系统设置</small>
                    </div>
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link <?= ($currentAdminPage ?? '') === 'announcements' ? 'active' : '' ?>" href="/admin/announcements">
                                <i class="bi bi-megaphone"></i> 公告管理
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= ($currentAdminPage ?? '') === 'categories' ? 'active' : '' ?>" href="/admin/categories">
                                <i class="bi bi-tags"></i> 分类管理
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= ($currentAdminPage ?? '') === 'settings' ? 'active' : '' ?>" href="/admin/settings">
                                <i class="bi bi-gear"></i> 系统设置
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- 主内容区 -->
            <main class="col-md-10 ms-sm-auto px-4 py-4">
                <!-- Flash消息 -->
                <?php if (!empty($flash_success) || !empty($flash_error)): ?>
                <div id="flashMessages">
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
                </div>
                <?php endif; ?>

                <?= $content ?? '' ?>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/assets/js/app.js"></script>
</body>
</html>
