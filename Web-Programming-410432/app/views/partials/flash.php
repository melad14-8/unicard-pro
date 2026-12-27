<?php
/** partials/flash.php – رسائل Flash (تظهر مرة واحدة بعد التحويل) */
$icons = ['success' => 'bi-check-circle', 'danger' => 'bi-x-octagon', 'warning' => 'bi-exclamation-triangle', 'info' => 'bi-info-circle'];
foreach (Session::takeFlash() as $f): ?>
    <div class="alert alert-<?= e($f['type']) ?>" role="<?= $f['type'] === 'danger' ? 'alert' : 'status' ?>"<?= $f['type'] !== 'danger' ? ' data-autodismiss' : '' ?>>
        <i class="bi <?= $icons[$f['type']] ?? 'bi-info-circle' ?>"></i>
        <div><?= e($f['message']) ?></div>
    </div>
<?php endforeach; ?>
