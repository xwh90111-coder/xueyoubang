<?php $layout = 'main'; ?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h4 class="text-center mb-4 fw-bold">
                        <i class="bi bi-person-plus text-primary me-1"></i>注册学友帮账号
                    </h4>

                    <form action="/register" method="POST" id="registerForm">
                        <?= csrf_field() ?>

                        <!-- 学号 -->
                        <div class="mb-3">
                            <label for="student_id" class="form-label">学号</label>
                            <input type="text" class="form-control" id="student_id" name="student_id"
                                   value="<?= e(old('student_id')) ?>"
                                   placeholder="请输入校园学号（纯数字）" required maxlength="30" inputmode="numeric" pattern="\d+">
                            <div class="form-text">纯数字，3-30位</div>
                        </div>

                        <!-- 昵称 -->
                        <div class="mb-3">
                            <label for="nickname" class="form-label">昵称</label>
                            <input type="text" class="form-control" id="nickname" name="nickname"
                                   value="<?= e(old('nickname')) ?>"
                                   placeholder="给自己起个名字" required maxlength="20">
                            <div class="form-text">2-20个字符</div>
                        </div>

                        <!-- 邮箱 -->
                        <div class="mb-3">
                            <label for="email" class="form-label">校园邮箱</label>
                            <div class="input-group">
                                <input type="email" class="form-control" id="email" name="email"
                                       value="<?= e(old('email')) ?>"
                                       placeholder="example@xxx.edu.cn" required>
                                <button type="button" class="btn btn-outline-primary" id="sendCodeBtn"
                                        onclick="sendVerifyCode('register')">
                                    发送验证码
                                </button>
                            </div>
                            <div class="form-text">请使用学校邮箱完成验证</div>
                        </div>

                        <!-- 验证码 -->
                        <div class="mb-3">
                            <label for="verify_code" class="form-label">邮箱验证码</label>
                            <input type="text" class="form-control" id="verify_code" name="verify_code"
                                   placeholder="请输入6位验证码" required maxlength="6">
                            <div id="codeTip" class="form-text d-none">
                                开发模式验证码已显示在上方，请查收
                            </div>
                        </div>

                        <!-- 密码 -->
                        <div class="mb-3">
                            <label for="password" class="form-label">登录密码</label>
                            <input type="password" class="form-control" id="password" name="password"
                                   placeholder="8-20位，需包含字母和数字" required>
                        </div>

                        <!-- 确认密码 -->
                        <div class="mb-3">
                            <label for="password_confirmation" class="form-label">确认密码</label>
                            <input type="password" class="form-control" id="password_confirmation"
                                   name="password_confirmation" placeholder="请再次输入密码" required>
                        </div>

                        <!-- 协议 -->
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="agree" required>
                            <label class="form-check-label small" for="agree">
                                我已阅读并同意 <a href="/help/rules" target="_blank">用户协议</a> 和
                                <a href="/help/rules" target="_blank">平台规则</a>
                            </label>
                        </div>

                        <!-- 提交 -->
                        <button type="submit" class="btn btn-primary w-100 py-2">
                            <i class="bi bi-person-check me-1"></i>注册
                        </button>
                    </form>

                    <div class="text-center mt-3">
                        <small class="text-muted">
                            已有账号？<a href="/login" class="text-decoration-none">立即登录</a>
                        </small>
                    </div>

                    <!-- 模拟平台提示 -->
                    <div class="alert alert-warning small mt-3 mb-0 text-center" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                        本平台为课程演示项目，使用虚拟货币"学友币"
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// 发送验证码
function sendVerifyCode(type) {
    const email = document.getElementById('email').value;
    if (!email) {
        alert('请先输入邮箱地址');
        return;
    }
    if (!email.includes('@')) {
        alert('请输入有效的邮箱地址');
        return;
    }

    const btn = document.getElementById('sendCodeBtn');
    btn.disabled = true;
    btn.textContent = '发送中...';

    fetch('/send-verify-code', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: 'email=' + encodeURIComponent(email) + '&type=' + type
            + '&_token=<?= csrf_token() ?>'
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            alert(data.message);
            // 倒计时
            let seconds = 60;
            const timer = setInterval(() => {
                seconds--;
                btn.textContent = seconds + '秒后重发';
                if (seconds <= 0) {
                    clearInterval(timer);
                    btn.disabled = false;
                    btn.textContent = '发送验证码';
                }
            }, 1000);

            // 开发模式下显示验证码
            if (data.message.includes('开发模式验证码')) {
                const match = data.message.match(/\d{6}/);
                if (match) {
                    document.getElementById('codeTip').classList.remove('d-none');
                    document.getElementById('codeTip').textContent = '开发模式验证码: ' + match[0];
                }
            }
        } else {
            alert(data.message);
            btn.disabled = false;
            btn.textContent = '发送验证码';
        }
    })
    .catch(err => {
        alert('网络错误，请稍后再试');
        btn.disabled = false;
        btn.textContent = '发送验证码';
    });
}
</script>
