<?php $layout = 'admin'; $user = $user ?? []; $wallet = $wallet ?? []; $tasks = $tasks ?? []; $creditLogs = $creditLogs ?? []; ?>

<div class="d-flex align-items-center mb-3">
    <a href="/admin/users" class="btn btn-sm btn-outline-secondary me-2"><i class="bi bi-arrow-left"></i></a>
    <h4 class="fw-bold mb-0"><?= e($user['nickname']) ?> 的详情</h4>
</div>

<div class="row"><div class="col-lg-8">
<div class="card border-0 shadow-sm mb-3"><div class="card-body">
    <div class="row small">
        <div class="col-6 mb-2"><strong>ID：</strong><?= $user['id'] ?></div>
        <div class="col-6 mb-2"><strong>学号：</strong><?= e($user['student_id']??'') ?></div>
        <div class="col-6 mb-2"><strong>邮箱：</strong><?= e($user['email']??'') ?></div>
        <div class="col-6 mb-2"><strong>手机：</strong><?= e($user['phone']??'') ?></div>
        <div class="col-6 mb-2"><strong>信用分：</strong><?= $user['credit_score']??60 ?></div>
        <div class="col-6 mb-2"><strong>验证等级：</strong><?= ['未验证','基础','实名'][$user['verification_level']??0] ?></div>
        <div class="col-6 mb-2"><strong>余额：</strong><?= number_format($wallet['balance']??0) ?> 学友币</div>
        <div class="col-6 mb-2"><strong>冻结：</strong><?= number_format($wallet['frozen_balance']??0) ?> 学友币</div>
        <div class="col-12"><strong>注册时间：</strong><?= $user['created_at'] ?></div>
    </div>
</div></div>

<?php if ($user['student_card_image'] ?? null): ?>
<div class="card border-0 shadow-sm mb-3 border-warning">
    <div class="card-header bg-warning bg-opacity-10 border-0"><h6 class="fw-bold mb-0"><i class="bi bi-patch-check me-2"></i>实名认证审核</h6></div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <h6>学生证照片</h6>
                <a href="<?= e($user['student_card_image']) ?>" target="_blank">
                    <img src="<?= e($user['student_card_image']) ?>" class="img-fluid rounded border" style="max-height: 250px;">
                </a>
                <p class="text-muted small mt-1">点击图片查看原图</p>
            </div>
            <div class="col-md-6">
                <h6>审核操作</h6>
                <p class="small">当前验证等级：<strong><?= ['未验证','基础验证','实名认证'][$user['verification_level']??0] ?></strong></p>
                <?php if (($user['verification_level'] ?? 0) < 2): ?>
                <form action="/admin/users/<?= $user['id'] ?>/verify" method="POST" class="d-grid gap-2">
                    <?= csrf_field() ?>
                    <input type="hidden" name="level" value="2">
                    <button type="submit" class="btn btn-success" onclick="return confirm('确认通过该用户的学生证认证？')">
                        <i class="bi bi-check-lg me-1"></i>通过认证（升为实名）
                    </button>
                    <button type="button" class="btn btn-outline-danger" onclick="document.getElementById('rejectForm').submit()">
                        <i class="bi bi-x-lg me-1"></i>驳回（图片不合规）
                    </button>
                </form>
                <form id="rejectForm" action="/admin/users/<?= $user['id'] ?>/verify" method="POST" hidden>
                    <?= csrf_field() ?><input type="hidden" name="level" value="1">
                </form>
                <?php else: ?>
                <span class="badge bg-success fs-6">✅ 已认证通过</span>
                <form action="/admin/users/<?= $user['id'] ?>/verify" method="POST" class="mt-2">
                    <?= csrf_field() ?><input type="hidden" name="level" value="1">
                    <button type="submit" class="btn btn-sm btn-outline-warning">撤销认证</button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="card border-0 shadow-sm mb-3"><div class="card-header bg-white"><h6 class="fw-bold mb-0">管理员权限</h6></div><div class="card-body">
    <form action="/admin/users/<?= $user['id'] ?>/toggle-admin" method="POST">
        <?= csrf_field() ?>
        <?php if ($user['is_admin'] ?? 0): ?>
            <p class="small">该用户<strong>已是</strong>管理员</p>
            <button type="submit" name="admin" value="0" class="btn btn-outline-warning">取消管理员权限</button>
        <?php else: ?>
            <p class="small">该用户<strong>不是</strong>管理员</p>
            <button type="submit" name="admin" value="1" class="btn btn-success" onclick="return confirm('确定将该用户设为管理员？')">设为管理员</button>
        <?php endif; ?>
    </form>
</div></div>

<div class="card border-0 shadow-sm mb-3"><div class="card-header bg-white"><h6 class="fw-bold mb-0">调整信用分</h6></div><div class="card-body">
    <form action="/admin/users/<?= $user['id'] ?>/credit" method="POST" class="row g-2">
        <?= csrf_field() ?>
        <div class="col-md-4"><input type="number" class="form-control" name="change" placeholder="变动值(正加负减)" required></div>
        <div class="col-md-5"><input type="text" class="form-control" name="reason" placeholder="原因"></div>
        <div class="col-md-3"><button type="submit" class="btn btn-primary w-100">调整</button></div>
    </form>
</div></div>

<?php if (!$user['is_banned']): ?>
<div class="card border-0 shadow-sm mb-3"><div class="card-header bg-white"><h6 class="fw-bold mb-0">封禁用户</h6></div><div class="card-body">
    <form action="/admin/users/<?= $user['id'] ?>/ban" method="POST" class="row g-2">
        <?= csrf_field() ?>
        <div class="col-md-5"><input type="text" class="form-control" name="reason" placeholder="封禁原因"></div>
        <div class="col-md-3"><input type="number" class="form-control" name="days" placeholder="天数(0=永久)"></div>
        <div class="col-md-4"><button type="submit" class="btn btn-danger w-100">封禁</button></div>
    </form>
</div></div>
<?php else: ?>
<div class="mb-3"><form action="/admin/users/<?= $user['id'] ?>/unban" method="POST"><?= csrf_field() ?><button class="btn btn-success">解封用户</button></form></div>
<?php endif; ?>

<?php if (!empty($userSkills)): ?>
<h6 class="fw-bold mt-4"><i class="bi bi-patch-check me-2"></i>技能认证审核</h6>
<div class="row g-2 mb-3">
<?php foreach ($userSkills as $sk): ?>
<div class="col-md-6">
    <div class="card border-0 shadow-sm">
        <div class="card-body p-2">
            <div class="d-flex align-items-center">
                <div class="flex-grow-1">
                    <strong><?= e($sk['skill_name']) ?></strong>
                    <?php if ($sk['is_verified']): ?>
                        <span class="badge bg-success ms-1">已认证</span>
                    <?php else: ?>
                        <span class="badge bg-secondary ms-1">待审核</span>
                    <?php endif; ?>
                </div>
                <?php if ($sk['cert_image']): ?>
                <a href="<?= $sk['cert_image'] ?>" target="_blank" class="me-2" title="点击查看原图">
                    <img src="<?= $sk['cert_image'] ?>" class="rounded border" style="width:120px;height:90px;object-fit:cover;cursor:pointer">
                </a>
                <?php endif; ?>
            </div>
            <?php if (!$sk['is_verified'] && $sk['cert_image']): ?>
            <div class="d-flex gap-1 mt-2">
                <form action="/admin/users/skills/verify" method="POST" class="d-inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="skill_id" value="<?= $sk['id'] ?>">
                    <input type="hidden" name="action" value="approve">
                    <button class="btn btn-sm btn-success">通过</button>
                </form>
                <form action="/admin/users/skills/verify" method="POST" class="d-inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="skill_id" value="<?= $sk['id'] ?>">
                    <input type="hidden" name="action" value="reject">
                    <button class="btn btn-sm btn-outline-danger" onclick="return confirm('驳回将清除证明材料')">驳回</button>
                </form>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endforeach; ?>
</div>
<?php endif; ?>

<h6 class="fw-bold mt-4">信用记录</h6>
<div class="list-group small mb-3">
<?php foreach ($creditLogs as $l): ?>
<div class="list-group-item d-flex justify-content-between"><span><?= e($l['reason']) ?> · <?= $l['created_at'] ?></span><span class="badge <?= $l['change_amount']>=0?'bg-success':'bg-danger' ?>"><?= $l['change_amount']>=0?'+':'' ?><?= $l['change_amount'] ?></span></div>
<?php endforeach; ?>
</div>
</div></div>
