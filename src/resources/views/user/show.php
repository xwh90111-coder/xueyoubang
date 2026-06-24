<?php
$layout = 'main';
$profileUser = $profileUser ?? [];
$reviews = $reviews ?? [];
$avgRating = $avgRating ?? [];
$skills = $skills ?? [];
$avgScore = round($avgRating['avg_rating'] ?? 0, 1);
$totalReviews = $avgRating['total'] ?? 0;
?>

<div class="container py-4">
    <div class="row">
        <div class="col-lg-8">
            <!-- 用户信息卡片 -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <div class="d-flex align-items-start">
                        <img src="<?= e($profileUser['avatar'] ?? '/assets/images/default-avatar.svg') ?>"
                             class="rounded-circle border me-3" width="80" height="80" alt="头像"
                             onerror="this.onerror=null;this.src='/assets/images/default-avatar.svg'"
                             style="object-fit: cover;">
                        <div class="flex-grow-1">
                            <h5 class="fw-bold mb-1">
                                <?= e($profileUser['nickname'] ?? '') ?>
                                <?php if (($profileUser['verification_level'] ?? 0) >= 2): ?>
                                    <i class="bi bi-patch-check-fill text-warning" title="已实名认证"></i>
                                <?php endif; ?>
                            </h5>
                            <p class="text-muted small mb-2">
                                <?= e($profileUser['department'] ?? '') ?>
                                <?= $profileUser['grade'] ? ' · ' . e($profileUser['grade']) : '' ?>
                            </p>
                            <div class="d-flex align-items-center gap-3">
                                <span class="badge <?php
                                    $level = $profileUser['credit_level'] ?? 'normal';
                                        echo credit_level_badge($level);
                                ?>">信用分 <?= $profileUser['credit_score'] ?? 60 ?></span>
                                <span class="text-warning">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="bi bi-star<?= $i <= round($avgScore) ? '-fill' : '' ?> small"></i>
                                    <?php endfor; ?>
                                    <small class="text-muted ms-1"><?= $avgScore ?> (<?= $totalReviews ?>条评价)</small>
                                </span>
                            </div>
                            <?php if ($profileUser['bio'] ?? ''): ?>
                                <p class="mt-2 mb-0 text-muted small"><?= e($profileUser['bio']) ?></p>
                            <?php endif; ?>
                        </div>
                        <div>
                            <?php if (is_logged_in() && auth_id() != ($profileUser['id'] ?? 0)): ?>
                                <button class="btn btn-sm btn-outline-primary follow-btn"
                                        data-user-id="<?= $profileUser['id'] ?>">
                                    <i class="bi bi-heart me-1"></i>关注
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- 技能标签与认证 -->
                    <?php if (!empty($skills)): ?>
                    <div class="mt-3 pt-3 border-top">
                        <small class="text-muted fw-bold d-block mb-2">技能认证：</small>
                        <?php foreach ($skills as $skill): ?>
                        <div class="d-flex align-items-center mb-2 p-2 bg-light rounded">
                            <div class="flex-grow-1">
                                <span class="fw-bold"><?= e($skill['skill_name']) ?></span>
                                <?php if ($skill['is_verified']): ?>
                                    <span class="badge bg-success ms-1"><i class="bi bi-patch-check-fill"></i> 已认证</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary ms-1">未认证</span>
                                <?php endif; ?>
                            </div>
                            <?php if ($skill['cert_image']): ?>
                            <a href="<?= e($skill['cert_image']) ?>" target="_blank" class="ms-2">
                                <img src="<?= e($skill['cert_image']) ?>" class="rounded border"
                                     style="width:60px;height:45px;object-fit:cover;cursor:pointer"
                                     title="点击查看证明材料">
                            </a>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- 评价列表 -->
            <h6 class="fw-bold mb-3">收到的评价</h6>
            <?php if (empty($reviews)): ?>
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center py-5 text-muted">
                        <i class="bi bi-star display-4 d-block mb-2"></i>
                        暂无评价
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($reviews as $review): ?>
                <div class="card border-0 shadow-sm mb-2">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <span class="text-warning">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="bi bi-star<?= $i <= ($review['overall_rating'] ?? 0) ? '-fill' : '' ?> small"></i>
                                    <?php endfor; ?>
                                </span>
                                <?php if ($review['is_anonymous']): ?>
                                    <small class="text-muted ms-2">匿名用户</small>
                                <?php endif; ?>
                            </div>
                            <small class="text-muted"><?= \App\Core\View::timeAgo($review['created_at']) ?></small>
                        </div>
                        <?php if ($review['content'] ?? ''): ?>
                            <p class="mb-0 mt-2 small"><?= e($review['content']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
