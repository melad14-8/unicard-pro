<?php
/** partials/navbar.php – شريط التنقل للصفحات العامة */
$current = basename($_SERVER['SCRIPT_NAME'] ?? '');
$link = function (string $file, string $label, string $icon) use ($current): string {
    $active = $current === $file ? ' is-active" aria-current="page' : '';
    return '<li><a class="' . $active . '" href="' . e(url($file)) . '"><i class="bi ' . $icon . '"></i>' . e(t($label)) . '</a></li>';
};
?>
<header class="up-nav">
    <div class="up-container up-nav__inner">
        <?php View::partial('brand') ?>
        <ul class="up-nav__links" id="main-nav">
            <?= $link('index.php', 'nav.home', 'bi-house') ?>
            <?= $link('offers.php', 'nav.offers', 'bi-ticket-perforated') ?>
            <li><a href="<?= e(url('index.php')) ?>#how"><i class="bi bi-signpost-split"></i><?= e(t('nav.how')) ?></a></li>
            <li><a href="<?= e(url('index.php')) ?>#faq"><i class="bi bi-question-circle"></i><?= e(t('nav.help')) ?></a></li>
        </ul>
        <div class="up-nav__actions">
            <?php View::partial('lang-switch') ?>
            <?php if (Auth::check()): ?>
                <a class="btn btn-primary" href="<?= e(url(Auth::home())) ?>"><i class="bi bi-grid"></i><span class="up-hide-sm"><?= e(t('nav.dashboard')) ?></span></a>
            <?php else: ?>
                <a class="btn btn-ghost up-hide-sm" href="<?= e(url('login.php')) ?>"><?= e(t('nav.login')) ?></a>
                <a class="btn btn-accent" href="<?= e(url('register.php')) ?>"><?= e(t('nav.get_card')) ?></a>
            <?php endif; ?>
            <button class="btn btn-icon btn-outline-primary up-nav__toggle" type="button" data-toggle-nav aria-controls="main-nav" aria-expanded="false" aria-label="<?= e(t('nav.menu')) ?>"><i class="bi bi-list"></i></button>
        </div>
    </div>
</header>
