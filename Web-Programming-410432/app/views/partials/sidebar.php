<?php
/**
 * partials/sidebar.php – القائمة الجانبية في لوحة التحكم (تختلف حسب الدور)
 * $active: اسم الصفحة الحالية لتمييزها
 */
$role = Auth::role();
$menus = [
    'student' => [
        ['student/index.php',   'bi-grid-1x2',          'nav.overview'],
        ['student/card.php',    'bi-person-vcard',      'nav.my_card'],
        ['student/history.php', 'bi-clock-history',     'nav.history'],
        ['offers.php',          'bi-ticket-perforated', 'nav.browse_offers'],
        ['student/profile.php', 'bi-person-gear',       'nav.profile'],
        ['student/face.php',    'bi-person-bounding-box','nav.face_id'],
    ],
    'owner' => [
        ['owner/index.php',    'bi-grid-1x2',          'nav.overview'],
        ['owner/redeem.php',   'bi-upc-scan',          'nav.redeem'],
        ['owner/offers.php',   'bi-ticket-perforated', 'nav.my_offers'],
        ['owner/business.php', 'bi-shop',              'nav.my_business'],
        ['owner/report.php',   'bi-bar-chart-line',    'nav.reports'],
    ],
    'admin' => [
        ['admin/index.php',        'bi-grid-1x2',   'nav.overview'],
        ['admin/students.php',     'bi-mortarboard','nav.students'],
        ['admin/businesses.php',   'bi-shop',       'nav.businesses'],
        ['admin/users.php',        'bi-people',     'nav.users'],
        ['admin/categories.php',   'bi-tags',       'nav.categories'],
        ['admin/universities.php', 'bi-bank',       'nav.universities'],
        ['admin/audit.php',        'bi-journal-text','nav.audit'],
    ],
];
$current = trim(str_replace(config('app.base_url'), '', (string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH)), '/');
$user = Auth::user();
?>
<aside class="up-side" aria-label="<?= e(t('nav.menu')) ?>">
    <div class="up-side__brand"><?php View::partial('brand', ['light' => true]) ?></div>
    <div class="up-side__label"><?= e(t('roles.' . $role)) ?></div>
    <nav>
        <?php foreach ($menus[$role] ?? [] as [$href, $icon, $label]): ?>
            <a class="up-side__link<?= $current === $href ? ' is-active' : '' ?>" href="<?= e(url($href)) ?>"<?= $current === $href ? ' aria-current="page"' : '' ?>>
                <i class="bi <?= $icon ?>"></i><span><?= e(t($label)) ?></span>
                <?php if (!empty($badges[$href])): ?><span class="up-side__badge"><?= (int) $badges[$href] ?></span><?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>
    <div class="up-side__group">
        <a class="up-side__link" href="<?= e(url()) ?>"><i class="bi bi-house"></i><span><?= e(t('nav.public_site')) ?></span></a>
    </div>
    <div class="up-side__foot">
        <div class="up-side__user">
            <span class="up-avatar"><?= e(initials($user['name'] ?? '')) ?></span>
            <div class="flex-grow-1 min-w-0">
                <strong class="text-truncate d-block"><?= e($user['name'] ?? '') ?></strong>
                <small><?= e(t('roles.' . $role)) ?></small>
            </div>
            <form method="post" action="<?= e(url('logout.php')) ?>">
                <?= Csrf::field() ?>
                <button class="btn btn-icon btn-ghost text-white-50" type="submit" title="<?= e(t('nav.logout')) ?>" aria-label="<?= e(t('nav.logout')) ?>"><i class="bi bi-box-arrow-right"></i></button>
            </form>
        </div>
    </div>
</aside>
