<?php
$layout = 'main';
$currentPage = 'profile';
$user = $user ?? [];
$wallet = $wallet ?? [];
$skills = $skills ?? [];
$creditLogs = $creditLogs ?? [];
$verificationLevel = (int)($user['verification_level'] ?? 0);
?>

<div class="container py-4">
    <!-- 顶部信息卡片 -->
    <div class="row mb-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <div class="d-flex align-items-start">
                        <!-- 头像区域 -->
                        <div class="position-relative me-3">
                            <img src="<?= e($user['avatar'] ?? '/assets/images/default-avatar.svg') ?>"
                                 class="rounded-circle border" width="80" height="80" alt="头像"
                                 onerror="this.onerror=null;this.src='/assets/images/default-avatar.svg'"
                                 style="object-fit: cover;">
                            <button class="btn btn-sm btn-light position-absolute bottom-0 end-0 rounded-circle shadow-sm"
                                    onclick="document.getElementById('avatarInput').click()"
                                    style="width: 28px; height: 28px; padding: 0;">
                                <i class="bi bi-camera small"></i>
                            </button>
                            <form action="/profile/avatar" method="POST" enctype="multipart/form-data" id="avatarForm" class="d-none">
                                <?= csrf_field() ?>
                                <input type="file" id="avatarInput" name="avatar" accept="image/*"
                                       onchange="document.getElementById('avatarForm').submit()">
                            </form>
                        </div>

                        <!-- 基本信息 -->
                        <div class="flex-grow-1">
                            <h5 class="fw-bold mb-1">
                                <?= e($user['nickname'] ?? '未设置') ?>
                                <?php if ($verificationLevel >= 2): ?>
                                    <i class="bi bi-patch-check-fill text-warning" title="已实名认证"></i>
                                <?php elseif ($verificationLevel >= 1): ?>
                                    <i class="bi bi-patch-check text-primary" title="已基础验证"></i>
                                <?php endif; ?>
                            </h5>
                            <p class="text-muted small mb-2">学号: <?= e($user['student_id'] ?? '') ?></p>

                            <!-- 信用分 -->
                            <div class="d-flex align-items-center gap-3 mb-2">
                                <div>
                                    <span class="badge <?php
                                        $level = $user['credit_level'] ?? 'normal';
                                        echo credit_level_badge($level);
                                    ?>">
                                        <?= credit_level_text($level) ?>
                                        <?= $user['credit_score'] ?? 60 ?> 分
                                    </span>
                                </div>
                                <span class="text-muted small">
                                    <i class="bi bi-wallet2"></i>
                                    余额: <?= number_format($wallet['balance'] ?? 0) ?> 学友币
                                </span>
                                <?php if (($wallet['frozen_balance'] ?? 0) > 0): ?>
                                <span class="text-muted small">
                                    冻结: <?= number_format($wallet['frozen_balance'] ?? 0) ?> 学友币
                                </span>
                                <?php endif; ?>
                            </div>

                            <!-- 身份验证状态 -->
                            <div class="mt-2">
                                <?php if ($verificationLevel == 0): ?>
                                    <div class="alert alert-warning py-2 px-3 small mb-0">
                                        ⚠ 您尚未完成校园邮箱验证，无法发布和接受委托。
                                        <a href="/verify-email" class="alert-link ms-1">去验证</a>
                                    </div>
                                <?php elseif ($verificationLevel == 1): ?>
                                    <div class="alert alert-info py-2 px-3 small mb-0">
                                        ℹ 基础用户（同时最多1个委托，冻结上限100学友币）
                                        <button class="btn btn-sm btn-outline-primary ms-2" onclick="showCertModal()">
                                            升级实名认证
                                        </button>
                                    </div>
                                <?php elseif ($verificationLevel >= 2): ?>
                                    <div class="alert alert-success py-2 px-3 small mb-0">
                                        ✅ 实名认证用户（同时最多3个委托，冻结上限300学友币）
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 统计卡片 -->
        <div class="col-lg-4 mt-3 mt-lg-0">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center">
                    <h6 class="text-muted mb-3">我的交易概览</h6>
                    <div class="row g-2">
                        <?php
                        $published = $taskStats['published'] ?? 0;
                        $completed = ($taskStats['completed_as_client'] ?? 0) + ($taskStats['completed_as_helper'] ?? 0);
                        ?>
                        <div class="col-6">
                            <div class="bg-light rounded-3 p-2">
                                <div class="fw-bold text-primary"><?= $published ?></div>
                                <small class="text-muted">发布委托</small>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="bg-light rounded-3 p-2">
                                <div class="fw-bold text-success"><?= $completed ?></div>
                                <small class="text-muted">已完成</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 编辑资料 + 实名认证 Tab 页 -->
    <div class="row">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <ul class="nav nav-tabs card-header-tabs" id="profileTabs">
                        <li class="nav-item">
                            <a class="nav-link active" data-bs-toggle="tab" href="#tab-info">编辑资料</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" data-bs-toggle="tab" href="#tab-cert">实名认证</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" data-bs-toggle="tab" href="#tab-credit">信用记录</a>
                        </li>
                    </ul>
                </div>
                <div class="card-body">
                    <div class="tab-content">
                        <!-- 编辑资料 -->
                        <div class="tab-pane fade show active" id="tab-info">
                            <form action="/profile" method="POST">
                                <?= csrf_field() ?>
                                <div class="row g-3">
                                    <div class="col-sm-6">
                                        <label class="form-label">昵称</label>
                                        <input type="text" class="form-control" name="nickname"
                                               value="<?= e($user['nickname'] ?? '') ?>" required>
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="form-label">性别</label>
                                        <select class="form-select" name="gender">
                                            <option value="0" <?= ($user['gender'] ?? 0) == 0 ? 'selected' : '' ?>>未设置</option>
                                            <option value="1" <?= ($user['gender'] ?? 0) == 1 ? 'selected' : '' ?>>男</option>
                                            <option value="2" <?= ($user['gender'] ?? 0) == 2 ? 'selected' : '' ?>>女</option>
                                        </select>
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="form-label">院系</label>
                                        <input type="text" class="form-control" name="department"
                                               value="<?= e($user['department'] ?? '') ?>" placeholder="如：计算机与软件工程学院">
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="form-label">年级</label>
                                        <input type="text" class="form-control" name="grade"
                                               value="<?= e($user['grade'] ?? '') ?>" placeholder="如：2023级">
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="form-label">手机号</label>
                                        <input type="text" class="form-control" name="phone"
                                               value="<?= e($user['phone'] ?? '') ?>" placeholder="选填">
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="form-label">邮箱</label>
                                        <input type="email" class="form-control" name="email"
                                               value="<?= e($user['email'] ?? '') ?>">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">个人简介</label>
                                        <textarea class="form-control" name="bio" rows="3" maxlength="500"
                                                  placeholder="简单介绍一下自己..."><?= e($user['bio'] ?? '') ?></textarea>
                                    </div>
                                </div>
                                <div class="mt-3 d-flex gap-2">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-check-lg me-1"></i>保存修改
                                    </button>
                                    <a href="/profile/password" class="btn btn-outline-secondary">
                                        <i class="bi bi-key me-1"></i>修改密码
                                    </a>
                                </div>
                            </form>
                        </div>

                        <!-- 实名认证 -->
                        <div class="tab-pane fade" id="tab-cert">
                            <?php if ($user['student_card_image'] ?? false): ?>
                                <?php if ($verificationLevel >= 2): ?>
                                <div class="alert alert-success">
                                    <i class="bi bi-check-circle-fill me-1"></i>实名认证已通过
                                </div>
                                <?php else: ?>
                                <div class="alert alert-info">
                                    <i class="bi bi-clock me-1"></i>学生证已上传，等待管理员审核
                                </div>
                                <?php endif; ?>
                                <img src="<?= e($user['student_card_image']) ?>" class="img-fluid rounded mb-3" style="max-height: 300px;">
                                <p class="text-muted small">如需重新上传，请提交新的照片</p>
                            <?php endif; ?>
                            <?php if (!($user['student_card_image'] ?? false)): ?>
                                <h6>上传学生证照片</h6>
                                <p class="text-muted small">请上传清晰的学生证照片（包含姓名、学号、照片），管理员审核通过后即可获得实名认证标识。</p>
                                <form action="/verify/student-card" method="POST" enctype="multipart/form-data">
                                    <?= csrf_field() ?>
                                    <div class="upload-zone mb-3" style="max-width: 400px;" onclick="this.querySelector('input').click()">
                                        <i class="bi bi-cloud-upload display-4 text-muted"></i>
                                        <p class="text-muted">点击或拖拽上传学生证照片</p>
                                        <input type="file" name="student_card" accept="image/jpeg,image/png" hidden required>
                                    </div>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-upload me-1"></i>提交审核
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>

                        <!-- 信用记录 -->
                        <div class="tab-pane fade" id="tab-credit">
                            <?php if (empty($creditLogs)): ?>
                                <div class="empty-state">
                                    <i class="bi bi-clock-history"></i>
                                    <p>暂无信用变动记录</p>
                                </div>
                            <?php else: ?>
                                <ul class="list-group list-group-flush">
                                    <?php foreach ($creditLogs as $log): ?>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <div>
                                            <span class="small"><?= e($log['reason']) ?></span>
                                            <br><small class="text-muted"><?= $log['created_at'] ?></small>
                                        </div>
                                        <span class="badge <?= $log['change_amount'] >= 0 ? 'bg-success' : 'bg-danger' ?>">
                                            <?= $log['change_amount'] >= 0 ? '+' : '' ?><?= $log['change_amount'] ?>
                                        </span>
                                    </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 侧边栏：技能标签 + 快捷入口 -->
        <div class="col-lg-4 mt-3 mt-lg-0">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="fw-bold mb-0">我的技能标签</h6>
                        <a href="/skills" class="btn btn-sm btn-outline-primary">管理</a>
                    </div>
                    <?php if (empty($skills)): ?>
                        <p class="text-muted small mb-0">暂无技能标签，<a href="/skills">去添加</a></p>
                    <?php else: ?>
                        <div class="d-flex flex-wrap gap-1">
                            <?php foreach ($skills as $skill): ?>
                                <span class="badge bg-light text-dark border">
                                    <?= e($skill['skill_name']) ?>
                                    <?php if ($skill['is_verified']): ?>
                                        <i class="bi bi-patch-check-fill text-warning small"></i>
                                    <?php endif; ?>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="list-group shadow-sm">
                <a href="/my-tasks" class="list-group-item list-group-item-action">
                    <i class="bi bi-clipboard-check me-2"></i>我的委托
                </a>
                <a href="/my-orders" class="list-group-item list-group-item-action">
                    <i class="bi bi-briefcase me-2"></i>我的任务
                </a>
                <a href="/wallet" class="list-group-item list-group-item-action">
                    <i class="bi bi-wallet2 me-2"></i>我的钱包
                </a>
                <a href="/reviews" class="list-group-item list-group-item-action">
                    <i class="bi bi-star me-2"></i>我的评价
                </a>
                <a href="/follows" class="list-group-item list-group-item-action">
                    <i class="bi bi-heart me-2"></i>我的关注
                </a>
                <a href="/blacklist" class="list-group-item list-group-item-action">
                    <i class="bi bi-slash-circle me-2"></i>黑名单
                </a>
            </div>
        </div>
    </div>
</div>

<script>
function showCertModal() {
    // 切换到实名认证 tab
    const tab = document.querySelector('[data-bs-target="#tab-cert"]');
    if (tab) {
        new bootstrap.Tab(tab).show();
        window.scrollTo({ top: tab.offsetTop - 80, behavior: 'smooth' });
    }
}
</script>
