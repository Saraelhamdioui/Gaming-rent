<div class="space-stats">
<?php foreach ($admin->statistics() as $label => $total): ?>
    <div class="space-stat-link"><span><?= e($label) ?></span><strong><?= (int) $total ?></strong></div>
<?php endforeach; ?>
</div>
