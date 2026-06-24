<?php
$layout = 'main';
$currentPage = 'task';
$categories = $categories ?? [];
$mySkills = $mySkills ?? [];
$draftCount = $draftCount ?? 0;
$draftId = old('draft_id', '');
$config = app_config();
?>

<div class="container py-4">
    <div class="row">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-1">
                        <i class="bi bi-plus-circle me-2 text-primary"></i>发布新委托
                    </h5>
                    <p class="text-muted small mb-4">填写委托信息，酬金将暂时冻结，确认完成后自动转给帮手。</p>

                    <form action="/tasks" method="POST" enctype="multipart/form-data" id="taskForm">
                        <?= csrf_field() ?>
                        <input type="hidden" name="draft_id" value="<?= e($draftId) ?>">

                        <!-- 分类选择 -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">委托分类 <span class="text-danger">*</span></label>
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <select class="form-select" id="parentCategory" onchange="loadSubCategories()">
                                        <option value="">-- 选择一级分类 --</option>
                                        <?php foreach ($categories as $cat): ?>
                                        <option value="<?= $cat['id'] ?>"><?= e($cat['icon'] ?? '') ?> <?= e($cat['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <select class="form-select" name="category_id" id="subCategory">
                                        <option value="">-- 选择二级分类 --</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- 标题 -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">委托标题 <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="title" id="taskTitle"
                                   value="<?= e(old('title', '')) ?>"
                                   placeholder="简明扼要描述您的需求，如：代取菜鸟驿站快递" required maxlength="100" minlength="1">
                            <div class="form-text"><span id="titleCount">0</span>/100</div>
                        </div>

                        <!-- 详细描述 -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">详细描述 <span class="text-danger">*</span></label>
                            <textarea class="form-control" name="description" id="taskDesc" rows="6"
                                      placeholder="请详细说明委托要求，包括：具体内容、地点、时间要求、注意事项等（至少10个字符）"
                                      required><?= e(old('description', '')) ?></textarea>
                            <div class="form-text"><span id="descCount">0</span>/2000</div>
                        </div>

                        <!-- 酬金 + 截止时间 + 接单模式 -->
                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label fw-bold">酬金（学友币）<span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="number" class="form-control" name="reward" id="taskReward"
                                           value="<?= e(old('reward', '')) ?>"
                                           placeholder="<?= $config['reward_range']['min'] ?>-<?= $config['reward_range']['max'] ?>"
                                           min="<?= $config['reward_range']['min'] ?>"
                                           max="<?= $config['reward_range']['max'] ?>" required>
                                    <span class="input-group-text">学友币</span>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold">截止时间 <span class="text-danger">*</span></label>
                                <input type="datetime-local" class="form-control" name="deadline" id="taskDeadline"
                                       value="<?= e(old('deadline', '')) ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold">接单模式</label>
                                <select class="form-select" name="accept_mode">
                                    <option value="instant" <?= old('accept_mode') === 'instant' ? 'selected' : '' ?>>直接抢单</option>
                                    <option value="apply" <?= old('accept_mode') === 'apply' ? 'selected' : '' ?>>申请接单</option>
                                </select>
                            </div>
                        </div>

                        <!-- 要求技能标签 -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">
                                要求技能标签 <span class="text-muted small">(可选)</span>
                            </label>
                            <div class="input-group">
                                <input type="text" class="form-control" id="skillInput"
                                       placeholder="输入技能名称，回车添加">
                                <button type="button" class="btn btn-outline-secondary" onclick="addSkill()">添加</button>
                            </div>
                            <div class="d-flex flex-wrap gap-1 mt-2" id="skillTags"></div>
                            <input type="hidden" name="required_skills" id="skillsHidden"
                                   value="<?= e(old('required_skills', '')) ?>">
                            <?php if (!empty($mySkills)): ?>
                            <div class="mt-1">
                                <small class="text-muted">我的技能：</small>
                                <?php foreach ($mySkills as $ms): ?>
                                <button type="button" class="btn btn-sm btn-outline-primary py-0" onclick="quickAddSkill('<?= e($ms['skill_name']) ?>')">
                                    <?= e($ms['skill_name']) ?>
                                </button>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                        </div>

                        <!-- 图片上传 -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">辅助图片 <span class="text-muted small">(可选，最多5张)</span></label>
                            <div class="upload-container">
                                <div class="upload-zone" id="uploadZone">
                                    <i class="bi bi-cloud-upload display-5 text-muted d-block"></i>
                                    <span class="text-muted">点击或拖拽上传图片（JPG/PNG/GIF，单张≤5MB）</span>
                                    <input type="file" name="images[]" multiple accept="image/jpeg,image/png,image/gif"
                                           id="imageInput" data-max-files="5" hidden onclick="event.stopPropagation()">
                                </div>
                                <div class="upload-preview mt-2" id="imagePreview"></div>
                            </div>
                        </div>

                        <!-- 提醒信息 -->
                        <div class="alert alert-warning py-2 small mb-3">
                            <i class="bi bi-info-circle me-1"></i>
                            发布后酬金将被冻结。请确保委托描述真实准确，违规内容将被下架。
                        </div>

                        <!-- 按钮组 -->
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary px-5" id="submitBtn">
                                <i class="bi bi-send me-1"></i>发布委托
                            </button>
                            <button type="button" class="btn btn-outline-secondary" onclick="saveDraft()">
                                <i class="bi bi-pencil me-1"></i>保存草稿
                            </button>
                            <a href="/my-tasks" class="btn btn-link text-muted">取消</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- 侧边栏 -->
        <div class="col-lg-4 mt-3 mt-lg-0">
            <!-- 模板 -->
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body">
                    <h6 class="fw-bold"><i class="bi bi-lightning-charge me-1"></i>快速发布</h6>
                    <div class="d-grid gap-1">
                        <a href="/tasks/templates" class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-bookmark me-1"></i>从模板加载
                        </a>
                        <?php if ($draftCount > 0): ?>
                        <a href="/tasks/draft" class="btn btn-outline-secondary btn-sm">
                            <i class="bi bi-pencil me-1"></i>从草稿箱恢复（<?= $draftCount ?>个）
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- 提示 -->
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h6 class="fw-bold"><i class="bi bi-lightbulb me-1"></i>发布提示</h6>
                    <ul class="small text-muted mb-0 ps-3">
                        <li>标题简洁明了，让他人一眼看懂</li>
                        <li>详细描述越具体，帮手越清楚要求</li>
                        <li>合理设置酬金，提高被接单概率</li>
                        <li>技能类委托建议选择"申请接单"模式</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 保存模板 Modal -->
<div class="modal fade" id="saveTemplateModal" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title">保存为模板</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="text" class="form-control" id="templateName" placeholder="输入模板名称">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">取消</button>
                <button type="button" class="btn btn-primary btn-sm" onclick="saveAsTemplate()">保存</button>
            </div>
        </div>
    </div>
</div>

<script>
// ── 分类选择 ──
var catData = <?= json_encode($categories, JSON_UNESCAPED_UNICODE) ?>;
// 分类二级联动
function loadSubCategories() {
    var parentId = document.getElementById('parentCategory').value;
    var sel = document.getElementById('subCategory');
    sel.innerHTML = '<option value="">-- 选择二级分类 --</option>';
    if (!parentId) return;
    var parent = catData.find(function(c) { return c.id == parentId; });
    if (parent && parent.children) {
        parent.children.forEach(function(c) {
            sel.innerHTML += '<option value="' + c.id + '">' + c.name + '</option>';
        });
    }
}

// 初始化：如果有old值，还原分类
window.addEventListener('DOMContentLoaded', function() {
    var oldCatId = '<?= old("category_id", "") ?>';
    if (oldCatId) {
        // 遍历找到所属父分类
        catData.forEach(function(parent) {
            if (parent.children) {
                parent.children.forEach(function(child) {
                    if (child.id == oldCatId) {
                        document.getElementById('parentCategory').value = parent.id;
                        loadSubCategories();
                        document.getElementById('subCategory').value = oldCatId;
                    }
                });
            }
        });
    }

    // 字数统计
    ['taskTitle','taskDesc'].forEach(id => {
        const el = document.getElementById(id);
        el.addEventListener('input', updateCounts);
    });
    updateCounts();

    // 技能标签初始化
    initSkills();
});

function updateCounts() {
    const title = document.getElementById('taskTitle').value;
    const desc = document.getElementById('taskDesc').value;
    document.getElementById('titleCount').textContent = title.length;
    document.getElementById('descCount').textContent = desc.length;
    if (desc.length > 2000) document.getElementById('descCount').style.color = 'red';
}

// ── 技能标签 ──
let selectedSkills = [];
const skillsHiddenInput = document.getElementById('skillsHidden');

function initSkills() {
    const val = skillsHiddenInput.value;
    if (val) selectedSkills = val.split(',').map(s => s.trim()).filter(Boolean);
    renderSkills();
}

function addSkill() {
    const input = document.getElementById('skillInput');
    const name = input.value.trim();
    if (!name || selectedSkills.length >= 10) return;
    if (selectedSkills.includes(name)) return;
    selectedSkills.push(name);
    input.value = '';
    renderSkills();
}

function quickAddSkill(name) {
    if (selectedSkills.includes(name) || selectedSkills.length >= 10) return;
    selectedSkills.push(name);
    renderSkills();
}

function removeSkill(name) {
    selectedSkills = selectedSkills.filter(s => s !== name);
    renderSkills();
}

function renderSkills() {
    document.getElementById('skillTags').innerHTML = selectedSkills.map(s =>
        `<span class="badge bg-light border text-dark">${s}
            <button type="button" class="btn-close ms-1" style="font-size:0.4rem" onclick="removeSkill('${s}')"></button>
        </span>`
    ).join('');
    skillsHiddenInput.value = selectedSkills.join(',');
}

document.getElementById('skillInput').addEventListener('keypress', e => {
    if (e.key === 'Enter') { e.preventDefault(); addSkill(); }
});

// ── 草稿保存 ──
async function saveDraft() {
    const formData = new FormData(document.getElementById('taskForm'));
    formData.append('_method', 'POST');

    try {
        const r = await fetch('/tasks/save-draft', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': '<?= csrf_token() ?>' },
            body: new URLSearchParams({
                title: document.getElementById('taskTitle').value,
                category_id: document.getElementById('subCategory').value || 1,
                description: document.getElementById('taskDesc').value,
                reward: document.getElementById('taskReward').value || 5,
                deadline: document.getElementById('taskDeadline').value,
                accept_mode: document.querySelector('[name="accept_mode"]').value,
                draft_id: '<?= e($draftId) ?>',
                _token: '<?= csrf_token() ?>'
            })
        });
        const d = await r.json();
        if (d.success) {
            alert('草稿已保存！');
            // 更新draft_id
            const draftInput = document.querySelector('[name="draft_id"]');
            if (draftInput) draftInput.value = d.draft_id;
        } else {
            alert(d.message);
        }
    } catch(e) {
        alert('保存失败');
    }
}

// ── 保存为模板 ──
function saveAsTemplate() {
    const name = document.getElementById('templateName').value.trim();
    if (!name) { alert('请输入模板名称'); return; }

    fetch('/tasks/templates', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': '<?= csrf_token() ?>'
        },
        body: new URLSearchParams({
            name: name,
            title: document.getElementById('taskTitle').value,
            category_id: document.getElementById('subCategory').value,
            description: document.getElementById('taskDesc').value,
            reward: document.getElementById('taskReward').value,
            accept_mode: document.querySelector('[name="accept_mode"]').value,
            required_skills: skillsHiddenInput.value,
            _token: '<?= csrf_token() ?>'
        })
    }).then(r => r.json()).then(d => {
        if (d.success) {
            alert('模板保存成功！');
            bootstrap.Modal.getInstance('#saveTemplateModal').hide();
        } else {
            alert(d.message);
        }
    });
}

// 图片上传由全局 app.js 统一处理，此处不再重复绑定事件

// 表单提交监听
document.getElementById('taskForm').addEventListener('submit', function(e) {
    var btn = document.getElementById('submitBtn');
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> 发布中...';
    }
    // 5秒后恢复（防止卡住）
    setTimeout(function() {
        if (btn) { btn.disabled = false; btn.innerHTML = '<i class="bi bi-send me-1"></i>发布委托'; }
    }, 5000);
});

console.log('CampusPal 发布表单就绪 ✓');
</script>

<style>
.category-card { cursor: pointer; transition: all 0.15s; }
.category-card:hover { border-color: var(--bs-primary); }
</style>
