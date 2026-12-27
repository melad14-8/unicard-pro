<?php
/**
 * partials/scripts.php – ملفات JavaScript في آخر الصفحة
 * $scripts: ملفات إضافية للصفحة (من مجلد الموقع أو مجلد مادة الرسم)
 */
?>
<?php View::component('confirm-modal') ?>
<script src="<?= e(asset('vendor/bootstrap/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= e(asset('js/core/app.js')) ?>"></script>
<?php foreach ($scripts ?? [] as $src): ?>
<script src="<?= e($src) ?>"></script>
<?php endforeach; ?>
