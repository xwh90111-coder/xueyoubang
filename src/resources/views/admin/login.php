<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>后台登录 | 学友帮</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center justify-content-center" style="min-height:100vh;">
<div class="col-md-4 col-lg-3">
    <h4 class="text-center mb-4 fw-bold"><i class="bi bi-shield-lock-fill me-2"></i>学友帮后台</h4>
    <?php if ($flash_error ?? ''): ?><div class="alert alert-danger small"><?= e($flash_error) ?></div><?php endif; ?>
    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <form action="/admin/login" method="POST">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label">管理员账号</label>
                    <input type="text" class="form-control" name="account" required autofocus>
                </div>
                <div class="mb-3">
                    <label class="form-label">密码</label>
                    <input type="password" class="form-control" name="password" required>
                </div>
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-box-arrow-in-right me-1"></i>登录后台</button>
            </form>
        </div>
    </div>
    <p class="text-center text-muted small mt-3"><a href="/">← 返回前台</a></p>
</div>
</body>
</html>
