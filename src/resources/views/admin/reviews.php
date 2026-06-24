<?php $layout = 'admin'; $reviews = $reviews ?? []; ?>
<h4 class="fw-bold mb-3"><i class="bi bi-star me-2"></i>评价管理</h4>
<div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table table-hover mb-0">
<thead class="table-light"><tr><th>ID</th><th>评价者</th><th>被评者</th><th>委托</th><th>评分</th><th>时间</th><th>操作</th></tr></thead>
<tbody>
<?php foreach ($reviews as $r): ?>
<tr>
    <td><?= $r['id'] ?></td><td><?= e($r['reviewer_name']??'') ?></td><td><?= e($r['reviewee_name']??'') ?></td>
    <td><small><?= e(mb_substr($r['task_title']??'',0,20)) ?></small></td>
    <td><?= $r['overall_rating'] ?>⭐</td><td class="small text-muted"><?= $r['created_at'] ?></td>
    <td><form method="POST" action="/admin/reviews/<?= $r['id'] ?>/delete" onsubmit="return confirm('确定删除？')"><?= csrf_field() ?><button class="btn btn-sm btn-danger">删除</button></form></td>
</tr>
<?php endforeach; ?>
</tbody></table></div></div>
