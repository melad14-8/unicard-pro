<?php /** components/empty.php – حالة فارغة: $icon, $title, $text, $action (HTML اختياري) */ ?>
<div class="up-empty">
    <div class="up-empty__icon"><i class="bi <?= e($icon ?? 'bi-inbox') ?>"></i></div>
    <h3><?= e($title) ?></h3>
    <?php if (!empty($text)): ?><p class="mb-3"><?= e($text) ?></p><?php endif; ?>
    <?= $action ?? '' ?>
</div>
