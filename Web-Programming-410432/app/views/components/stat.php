<?php
/** components/stat.php – بطاقة رقم: $icon, $value, $label, $tone (''|accent|sky|clay), $href (اختياري) */
$tone = $tone ?? '';
$inner = '<span class="up-stat__icon' . ($tone ? ' up-stat__icon--' . $tone : '') . '"><i class="bi ' . e($icon) . '"></i></span>'
       . '<div><div class="up-stat__value">' . e($value) . '</div><div class="up-stat__label">' . e($label) . '</div></div>';
?>
<?php if (!empty($href)): ?>
    <a class="up-stat text-decoration-none" href="<?= e($href) ?>"><?= $inner ?></a>
<?php else: ?>
    <div class="up-stat"><?= $inner ?></div>
<?php endif; ?>
