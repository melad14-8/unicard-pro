<?php
/**
 * layouts/public.php – هيكل الصفحات العامة (الرئيسية، العروض، تفاصيل العرض)
 * $content: ناتج الصفحة نفسها
 */
?>
<!doctype html>
<html lang="<?= e(Lang::current()) ?>" dir="<?= e(Lang::dir()) ?>">
<head>
    <?php View::partial('head', get_defined_vars()) ?>
</head>
<body class="up-public <?= e($bodyClass ?? '') ?>">
    <a class="up-skip" href="#main"><?= e(t('nav.skip')) ?></a>
    <?php View::partial('navbar') ?>
    <main id="main">
        <?php if (empty($noFlash)): ?>
            <div class="up-container up-flash-area"><?php View::partial('flash') ?></div>
        <?php endif; ?>
        <?= $content ?>
    </main>
    <?php View::partial('footer') ?>
    <?php View::partial('scripts', get_defined_vars()) ?>
</body>
</html>
