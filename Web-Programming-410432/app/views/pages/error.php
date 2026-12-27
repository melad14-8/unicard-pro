<?php /** pages/error.php – صفحة خطأ واضحة مع طريق للرجوع (Help users recover from errors) */ ?>
<div class="up-container">
    <div class="up-error">
        <div class="up-error__code"><?= (int) $code ?></div>
        <h1><?= e(t("errors.$code.title")) ?></h1>
        <p class="up-muted"><?= e(t("errors.$code.text")) ?></p>
        <?php if (!empty($details)): ?><pre class="up-error__details"><?= e($details) ?></pre><?php endif; ?>
        <div class="d-flex gap-2 justify-content-center">
            <a class="btn btn-primary" href="<?= e(url()) ?>"><i class="bi bi-house"></i><?= e(t('nav.home')) ?></a>
            <a class="btn btn-outline-primary" href="<?= e(url('offers.php')) ?>"><?= e(t('nav.offers')) ?></a>
        </div>
    </div>
</div>
