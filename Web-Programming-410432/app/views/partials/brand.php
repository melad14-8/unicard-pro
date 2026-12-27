<?php
/** partials/brand.php – الشعار. $light = true للخلفيات الداكنة */
$light = $light ?? false;
?>
<a class="up-brand<?= $light ? ' up-brand--light' : '' ?>" href="<?= e(url()) ?>" aria-label="<?= e(t('app.name')) ?>">
    <svg class="up-brand__mark" viewBox="0 0 46 46" aria-hidden="true">
        <rect width="46" height="46" rx="13" fill="#eb9a2c"/>
        <path d="M13 14v11a10 10 0 0 0 20 0V14" fill="none" stroke="#17291f" stroke-width="5" stroke-linecap="round"/>
    </svg>
    <span class="up-brand__text">UniCard Pro<small><?= e(t('app.brand_sub')) ?></small></span>
</a>
