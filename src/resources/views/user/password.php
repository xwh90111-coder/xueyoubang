<?php $layout = 'main'; ?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-4"><i class="bi bi-key me-2"></i>修改密码</h5>

                    <form action="/profile/password" method="POST">
                        <?= csrf_field() ?>

                        <div class="mb-3">
                            <label for="old_password" class="form-label">原密码</label>
                            <input type="password" class="form-control" id="old_password"
                                   name="old_password" required>
                        </div>

                        <div class="mb-3">
                            <label for="new_password" class="form-label">新密码</label>
                            <input type="password" class="form-control" id="new_password"
                                   name="new_password" placeholder="8-20位，含字母和数字" required>
                        </div>

                        <div class="mb-3">
                            <label for="password_confirmation" class="form-label">确认新密码</label>
                            <input type="password" class="form-control" id="password_confirmation"
                                   name="password_confirmation" required>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-check-lg me-1"></i>修改密码
                        </button>
                    </form>

                    <div class="text-center mt-3">
                        <a href="/profile" class="text-decoration-none small">← 返回个人中心</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
