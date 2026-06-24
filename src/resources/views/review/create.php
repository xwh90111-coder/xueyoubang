<?php
$layout = 'main';
$task = $task ?? [];
$isClient = $isClient ?? false;
$targetUser = $targetUser ?? [];
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-1">
                        <i class="bi bi-star me-2 text-warning"></i>
                        <?= $isClient ? '评价帮手' : '评价委托人' ?>
                    </h5>
                    <p class="text-muted small mb-4">
                        委托：<?= e($task['title']) ?> · 评价对象：<?= e($targetUser['nickname'] ?? '') ?>
                    </p>

                    <form action="/tasks/<?= $task['id'] ?>/review" method="POST">
                        <?= csrf_field() ?>

                        <?php if ($isClient): ?>
                        <!-- 委托人评价帮手 -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">完成质量</label>
                            <div class="star-rating" data-display="quality">
                                <?php for ($i = 5; $i >= 1; $i--): ?>
                                <input type="radio" name="quality_rating" value="<?= $i ?>" id="q<?= $i ?>" <?= $i==5?'checked':'' ?>>
                                <label for="q<?= $i ?>"><i class="bi bi-star-fill"></i></label>
                                <?php endfor; ?>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">沟通态度</label>
                            <div class="star-rating">
                                <?php for ($i = 5; $i >= 1; $i--): ?>
                                <input type="radio" name="attitude_rating" value="<?= $i ?>" id="a<?= $i ?>" <?= $i==5?'checked':'' ?>>
                                <label for="a<?= $i ?>"><i class="bi bi-star-fill"></i></label>
                                <?php endfor; ?>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">守时程度</label>
                            <div class="star-rating">
                                <?php for ($i = 5; $i >= 1; $i--): ?>
                                <input type="radio" name="punctuality_rating" value="<?= $i ?>" id="p<?= $i ?>" <?= $i==5?'checked':'' ?>>
                                <label for="p<?= $i ?>"><i class="bi bi-star-fill"></i></label>
                                <?php endfor; ?>
                            </div>
                        </div>
                        <?php endif; ?>

                        <?php if (!$isClient): ?>
                        <!-- 帮手评价委托人 -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">描述准确度</label>
                            <div class="star-rating">
                                <?php for ($i = 5; $i >= 1; $i--): ?>
                                <input type="radio" name="accuracy_rating" value="<?= $i ?>" id="ac<?= $i ?>" <?= $i==5?'checked':'' ?>>
                                <label for="ac<?= $i ?>"><i class="bi bi-star-fill"></i></label>
                                <?php endfor; ?>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">沟通态度</label>
                            <div class="star-rating">
                                <?php for ($i = 5; $i >= 1; $i--): ?>
                                <input type="radio" name="payment_rating" value="<?= $i ?>" id="py<?= $i ?>" <?= $i==5?'checked':'' ?>>
                                <label for="py<?= $i ?>"><i class="bi bi-star-fill"></i></label>
                                <?php endfor; ?>
                            </div>
                            <div class="form-text small text-muted">委托人的响应速度和沟通配合程度</div>
                        </div>
                        <?php endif; ?>

                        <div class="mb-3">
                            <label class="form-label fw-bold">总体评分</label>
                            <div class="star-rating">
                                <?php for ($i = 5; $i >= 1; $i--): ?>
                                <input type="radio" name="overall_rating" value="<?= $i ?>" id="o<?= $i ?>" <?= $i==5?'checked':'' ?>>
                                <label for="o<?= $i ?>"><i class="bi bi-star-fill"></i></label>
                                <?php endfor; ?>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">文字评价 <small class="text-muted">(可选)</small></label>
                            <textarea class="form-control" name="content" rows="3" maxlength="500"
                                      placeholder="说说你的感受..."></textarea>
                        </div>

                        <button type="submit" class="btn btn-warning px-5">
                            <i class="bi bi-star-fill me-1"></i>提交评价
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
