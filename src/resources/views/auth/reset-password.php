<?php $layout = 'main'; ?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5 col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h4 class="text-center mb-4 fw-bold">
                        <i class="bi bi-shield-lock text-primary me-1"></i>重置密码
                    </h4>

                    <form action="/reset-password" method="POST">
                        <?= csrf_field() ?>

                        <!-- 验证码 -->
                        <div class="mb-3">
                            <label for="verify_code" class="form-label">邮箱验证码</label>
                            <input type="text" class="form-control" id="verify_code" name="verify_code"
                                   placeholder="请输入6位验证码" required maxlength="6">
                        </div>

                        <!-- 新密码 -->
                        <div class="mb-3">
                            <label for="password" class="form-label">新密码</label>
                            <input type="password" class="form-control" id="password" name="password"
                                   placeholder="8-20位，需包含字母和数字" required>
                            <div class="form-text">8-20位，必须包含字母和数字</div>
                        </div>

                        <!-- 确认密码 -->
                        <div class="mb-3">
                            <label for="password_confirmation" class="form-label">确认新密码</label>
                            <input type="password" class="form-control" id="password_confirmation"
                                   name="password_confirmation" placeholder="请再次输入新密码" required>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2">
                            <i class="bi bi-check-circle me-1"></i>重置密码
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
