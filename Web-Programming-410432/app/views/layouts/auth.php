<?php
/**
 * layouts/auth.php – صفحات الدخول والتسجيل: نصف للتصميم (البطاقة) ونصف للنموذج
 */
$styles = array_merge([graphics('animations/membership-card.css')], $styles ?? []);
$scripts = array_merge([
    graphics('transformations/matrix2d.js'),
    graphics('animations/patterns.js'),
    graphics('libs/qrcode.js'),
    graphics('libs/anime.umd.min.js'),
    graphics('animations/membership-card.js'),
    asset('js/pages/auth.js'),
], $scripts ?? []);
?>
<!doctype html>
<html lang="<?= e(Lang::current()) ?>" dir="<?= e(Lang::dir()) ?>">
<head>
    <?php View::partial('head', get_defined_vars()) ?>
</head>
<body class="up-auth-page">
    <div class="up-auth">
        <aside class="up-auth__art">
            <svg class="up-auth__pattern" id="auth-pattern" aria-hidden="true"></svg>
            <?php View::partial('brand', ['light' => true]) ?>
            <div>
                <div class="up-auth__card" id="auth-card"
                     data-name="<?= e(t('auth.demo_name')) ?>" data-university="<?= e(t('auth.demo_university')) ?>"
                     data-title="<?= e(t('card.title')) ?>" data-member="<?= e(t('card.member_no')) ?>"></div>
                <h2><?= e(t('auth.art_title')) ?></h2>
                <p><?= e(t('auth.art_text')) ?></p>
            </div>
            <small class="text-white-50"><?= e(t('footer.university')) ?></small>
        </aside>
        <main class="up-auth__form" id="main">
            <div class="up-auth__form-inner">
                <div class="up-auth__top">
                    <a href="<?= e(url()) ?>" class="btn btn-sm btn-ghost"><i class="bi bi-arrow-<?= Lang::dir() === 'rtl' ? 'right' : 'left' ?>"></i><?= e(t('nav.back_home')) ?></a>
                    <?php View::partial('lang-switch') ?>
                </div>
                <?php View::partial('flash') ?>
                <?= $content ?>
            </div>
        </main>
    </div>
    <?php View::partial('scripts', get_defined_vars()) ?>
</body>
</html>
