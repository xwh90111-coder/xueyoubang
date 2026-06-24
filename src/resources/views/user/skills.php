<?php
$layout = 'main';
$skills = $skills ?? [];
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <h5 class="fw-bold mb-1"><i class="bi bi-tags me-2"></i>技能标签管理</h5>
            <p class="text-muted small mb-3">添加技能标签并上传证明材料（如四级证书、竞赛证书等），认证后会在个人主页展示。</p>

            <!-- 已有技能卡片 -->
            <?php if (empty($skills)): ?>
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body text-center py-4 text-muted">
                    <i class="bi bi-tags display-4 d-block mb-2"></i>还没有添加技能标签
                </div>
            </div>
            <?php else: ?>
            <div class="row g-3 mb-3">
                <?php foreach ($skills as $skill): ?>
                <div class="col-md-6">
                    <div class="card border-0 shadow-sm h-100 <?= $skill['is_verified'] ? 'border-success' : '' ?>">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <span class="fw-bold fs-5"><?= e($skill['skill_name']) ?></span>
                                    <?php if ($skill['is_verified']): ?>
                                        <span class="badge bg-success ms-1"><i class="bi bi-patch-check-fill"></i> 已认证</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary ms-1">未认证</span>
                                    <?php endif; ?>
                                </div>
                                <form action="/skills/certify" method="POST" enctype="multipart/form-data" id="certForm_<?= $skill['id'] ?>" class="m-0">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="skill_id" value="<?= $skill['id'] ?>">
                                </form>
                            </div>

                            <!-- 已上传的证明图片 -->
                            <?php if ($skill['cert_image']): ?>
                            <div class="mb-2">
                                <small class="text-muted d-block mb-1">证明材料：</small>
                                <a href="<?= e($skill['cert_image']) ?>" target="_blank">
                                    <img src="<?= e($skill['cert_image']) ?>" class="rounded border"
                                         style="width:80px;height:60px;object-fit:cover;cursor:pointer">
                                </a>
                                <small class="text-warning d-block mt-1">审核中，请等待管理员确认</small>
                            </div>
                            <?php endif; ?>

                            <!-- 上传证明按钮 -->
                            <?php if (!$skill['is_verified']): ?>
                            <div class="upload-container">
                                <label class="btn btn-sm btn-outline-warning w-100 mb-1" style="cursor:pointer;">
                                    <i class="bi bi-camera me-1"></i>
                                    <?= $skill['cert_image'] ? '重新上传证明' : '上传证明（如证书照片）' ?>
                                    <input type="file" name="cert_image" accept="image/*" hidden
                                           onchange="submitCert(<?= $skill['id'] ?>, this)">
                                </label>
                            </div>
                            <div class="form-text" style="font-size:0.7rem;">支持 JPG/PNG，如英语四级证书、竞赛奖状等</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <!-- 添加新技能 -->
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h6 class="fw-bold"><i class="bi bi-plus-circle me-1"></i>添加新技能</h6>
                    <form action="/skills" method="POST" id="skillsForm">
                        <?= csrf_field() ?>
                        <input type="hidden" name="skills" id="skillsHidden">
                        <div class="input-group mb-2">
                            <input type="text" class="form-control" id="skillInput"
                                   placeholder="输入技能名称，如：英语四级、Python、吉他…" maxlength="50">
                            <button type="button" class="btn btn-primary" onclick="addSkill()">
                                <i class="bi bi-plus-lg"></i> 添加
                            </button>
                        </div>
                        <div class="form-text">最多10个技能标签。添加后回到上方卡片为每个技能上传证明材料。</div>
                    </form>

                    <div class="mt-3">
                        <button class="btn btn-primary" onclick="saveSkills()">
                            <i class="bi bi-check-lg me-1"></i>保存技能标签
                        </button>
                        <small class="text-muted ms-2">（仅保存标签名称，证明材料需单独上传）</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const skills = <?= json_encode(array_column($skills, 'skill_name'), JSON_UNESCAPED_UNICODE) ?>;
const MAX_SKILLS = 10;

function addSkill() {
    const input = document.getElementById('skillInput');
    const name = input.value.trim();
    if (!name) return;
    if (skills.length >= MAX_SKILLS) { alert('最多添加' + MAX_SKILLS + '个技能标签'); return; }
    if (skills.includes(name)) { alert('该技能标签已存在'); return; }
    skills.push(name);
    input.value = '';
    alert('技能「' + name + '」已添加到列表，点击下方"保存技能标签"生效');
}

function saveSkills() {
    document.getElementById('skillsHidden').value = skills.join(',');
    document.getElementById('skillsForm').submit();
}

function submitCert(skillId, input) {
    if (input.files[0] && input.files[0].size > 5 * 1024 * 1024) {
        alert('图片不能超过5MB'); return;
    }
    if (!confirm('确定上传该证明？提交后请等待管理员审核。')) return;
    const form = document.getElementById('certForm_' + skillId);
    // 把原始 input 移到 form 中再提交（不能 clone，文件会丢失）
    form.appendChild(input);
    input.hidden = false;
    form.submit();
}

document.getElementById('skillInput').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') { e.preventDefault(); addSkill(); }
});
</script>
