<?php $layout = 'main'; ?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5 col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h4 class="text-center mb-4 fw-bold">
                        <i class="bi bi-key text-primary me-1"></i>忘记密码
                    </h4>

                    <p class="text-muted small mb-4">请输入注册时使用的校园邮箱，我们将发送验证码到您的邮箱。</p>

                    <form action="/forgot-password" method="POST">
                        <?= csrf_field() ?>

                        <div class="mb-3">
                            <label for="email" class="form-label">注册邮箱</label>
                            <input type="email" class="form-control" id="email" name="email"
                                   placeholder="请输入注册时使用的邮箱" required autofocus>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2">
                            <i class="bi bi-envelope me-1"></i>发送验证码
                        </button>
                    </form>

                    <div class="text-center mt-3">
                        <a href="/login" class="text-decoration-none small">← 返回登录</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
