<?php
/**
 * layouts/dashboard.php – هيكل لوحات التحكم (طالب / صاحب متجر / مدير)
 * قائمة جانبية + شريط علوي + المحتوى
 */
$badges = Auth::is('admin') ? AdminModel::badges() : [];
?>
<!doctype html>
<html lang="<?= e(Lang::current()) ?>" dir="<?= e(Lang::dir()) ?>">
<head>
    <?php View::partial('head', get_defined_vars()) ?>
</head>
<body class="up-dashboard <?= e($bodyClass ?? '') ?>">
    <a class="up-skip" href="#main"><?= e(t('nav.skip')) ?></a>
    <div class="up-shell">
        <?php View::partial('sidebar', ['badges' => $badges]) ?>
        <div class="up-backdrop"></div>
        <div class="up-main">
            <header class="up-topbar">
                <button class="btn btn-icon btn-outline-primary up-side-toggle" type="button" data-toggle-side aria-label="<?= e(t('nav.menu')) ?>"><i class="bi bi-list"></i></button>
                <span class="up-topbar__title"><i class="bi bi-calendar3 me-1"></i><?= e(format_date(date('Y-m-d'))) ?></span>
                <div class="up-topbar__actions">
                    <?php if (Auth::is('student')): ?>
                        <a class="btn btn-sm btn-accent" href="<?= e(url('student/card.php')) ?>"><i class="bi bi-person-vcard"></i><?= e(t('nav.show_card')) ?></a>
                    <?php elseif (Auth::is('owner')): ?>
                        <a class="btn btn-sm btn-accent" href="<?= e(url('owner/redeem.php')) ?>"><i class="bi bi-upc-scan"></i><?= e(t('nav.redeem')) ?></a>
                    <?php endif; ?>
                    <?php View::partial('lang-switch') ?>
                </div>
            </header>
            <main id="main" class="up-content">
                <?php View::partial('flash') ?>
                <?= $content ?>
            </main>
        </div>
    </div>
    <?php View::partial('scripts', get_defined_vars()) ?>
</body>
</html>
