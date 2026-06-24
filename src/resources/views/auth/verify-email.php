<?php $layout = 'main'; ?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5 col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4 text-center">
                    <h5 class="fw-bold mb-3"><i class="bi bi-envelope-check me-2"></i>校园邮箱验证</h5>
                    <p class="text-muted small mb-4">输入6位验证码完成基础认证，之后即可发布和接受委托。</p>

                    <form action="/verify-email" method="POST">
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <input type="text" class="form-control text-center" name="verify_code"
                                   placeholder="输入6位验证码" maxlength="6" required autofocus>
                            <div class="form-text">开发模式下任意6位数字即可通过</div>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">验证</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
