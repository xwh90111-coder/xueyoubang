<?php $layout = 'main'; ?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5 col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h4 class="text-center mb-4 fw-bold">
                        <i class="bi bi-box-arrow-in-right text-primary me-1"></i>登录学友帮
                    </h4>

                    <form action="/login" method="POST">
                        <?= csrf_field() ?>

                        <!-- 账号 -->
                        <div class="mb-3">
                            <label for="account" class="form-label">账号</label>
                            <input type="text" class="form-control" id="account" name="account"
                                   value="<?= e(old('account')) ?>"
                                   placeholder="学号 / 邮箱 / 手机号" required autofocus>
                        </div>

                        <!-- 密码 -->
                        <div class="mb-3">
                            <label for="password" class="form-label">密码</label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="password" name="password"
                                       placeholder="请输入密码" required>
                                <button type="button" class="btn btn-outline-secondary" id="togglePwd"
                                        onclick="togglePassword()">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>

                        <!-- 记住我 -->
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="remember" name="remember" value="1">
                            <label class="form-check-label small" for="remember">记住我（7天内免登录）</label>
                        </div>

                        <!-- 提交 -->
                        <button type="submit" class="btn btn-primary w-100 py-2">
                            <i class="bi bi-box-arrow-in-right me-1"></i>登录
                        </button>
                    </form>

                    <div class="text-center mt-3">
                        <a href="/forgot-password" class="text-decoration-none small">忘记密码？</a>
                        <span class="text-muted mx-2">|</span>
                        <a href="/register" class="text-decoration-none small">注册新账号</a>
                    </div>
                </div>
            </div>

            <!-- 模拟平台提示 -->
            <div class="alert alert-warning small mt-3 text-center" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-1"></i>
                模拟交易平台，仅用于教学演示
            </div>
        </div>
    </div>
</div>

<script>
function togglePassword() {
    const pwd = document.getElementById('password');
    const icon = document.querySelector('#togglePwd i');
    if (pwd.type === 'password') {
        pwd.type = 'text';
        icon.className = 'bi bi-eye-slash';
    } else {
        pwd.type = 'password';
        icon.className = 'bi bi-eye';
    }
}
</script>
