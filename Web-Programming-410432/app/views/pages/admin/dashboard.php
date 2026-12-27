<?php
/** pages/admin/dashboard.php – $stats, $byCategory, $byUniversity, $recentLog */
?>
<?php View::component('page-head', ['title' => t('admin.title'), 'subtitle' => t('admin.subtitle')]) ?>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3"><?php View::component('stat', ['icon' => 'bi-mortarboard', 'value' => (int) $stats['students'], 'label' => t('admin.stat_students'), 'href' => url('admin/students.php')]) ?></div>
    <div class="col-sm-6 col-xl-3"><?php View::component('stat', ['icon' => 'bi-shop', 'value' => (int) $stats['businesses'], 'label' => t('admin.stat_businesses'), 'tone' => 'sky', 'href' => url('admin/businesses.php')]) ?></div>
    <div class="col-sm-6 col-xl-3"><?php View::component('stat', ['icon' => 'bi-ticket-perforated', 'value' => (int) $stats['active_offers'], 'label' => t('admin.stat_offers'), 'tone' => 'accent']) ?></div>
    <div class="col-sm-6 col-xl-3"><?php View::component('stat', ['icon' => 'bi-check2-circle', 'value' => (int) $stats['redemptions'], 'label' => t('admin.stat_redemptions'), 'tone' => 'clay']) ?></div>
</div>

<?php if ($stats['pending_students'] || $stats['pending_businesses']): ?>
<div class="row g-3 mb-4">
    <?php if ($stats['pending_students']): ?>
        <div class="col-md-6"><a class="up-todo" href="<?= e(url('admin/students.php', ['status' => 'pending'])) ?>"><i class="bi bi-person-exclamation"></i><div><strong><?= e(t('admin.todo_students', ['n' => (int) $stats['pending_students']])) ?></strong><small><?= e(t('admin.todo_review')) ?></small></div><i class="bi bi-chevron-<?= Lang::dir() === 'rtl' ? 'left' : 'right' ?> ms-auto"></i></a></div>
    <?php endif; ?>
    <?php if ($stats['pending_businesses']): ?>
        <div class="col-md-6"><a class="up-todo" href="<?= e(url('admin/businesses.php', ['status' => 'pending'])) ?>"><i class="bi bi-shop-window"></i><div><strong><?= e(t('admin.todo_businesses', ['n' => (int) $stats['pending_businesses']])) ?></strong><small><?= e(t('admin.todo_review')) ?></small></div><i class="bi bi-chevron-<?= Lang::dir() === 'rtl' ? 'left' : 'right' ?> ms-auto"></i></a></div>
    <?php endif; ?>
</div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-lg-6">
        <section class="up-panel h-100">
            <div class="up-panel__head"><h2><i class="bi bi-bar-chart"></i><?= e(t('admin.by_category')) ?></h2></div>
            <div class="up-panel__body">
                <canvas data-chart="bar" data-labels='<?= e(json_encode(array_map(fn ($r) => localized($r, 'category'), $byCategory), JSON_UNESCAPED_UNICODE)) ?>'
                        data-values='<?= e(json_encode(array_map(fn ($r) => (int) $r['uses'], $byCategory))) ?>'></canvas>
            </div>
        </section>
    </div>
    <div class="col-lg-6">
        <section class="up-panel h-100">
            <div class="up-panel__head"><h2><i class="bi bi-pie-chart"></i><?= e(t('admin.by_university')) ?></h2></div>
            <div class="up-panel__body">
                <?php $uni = array_values(array_filter($byUniversity, fn ($r) => $r['students'] > 0)); ?>
                <canvas data-chart="donut" data-labels='<?= e(json_encode(array_map(fn ($r) => localized($r, 'university'), $uni), JSON_UNESCAPED_UNICODE)) ?>'
                        data-values='<?= e(json_encode(array_map(fn ($r) => (int) $r['students'], $uni))) ?>'></canvas>
                <p class="up-faint mt-2 mb-0"><i class="bi bi-person-bounding-box me-1"></i><?= e(t('admin.face_enrolled', ['n' => (int) $stats['face_enrolled']])) ?></p>
            </div>
        </section>
    </div>
</div>

<section class="up-panel mt-3">
    <div class="up-panel__head">
        <h2><i class="bi bi-journal-text"></i><?= e(t('admin.recent_log')) ?></h2>
        <a class="btn btn-sm btn-ghost" href="<?= e(url('admin/audit.php')) ?>"><?= e(t('common.view_all')) ?></a>
    </div>
    <?php View::partial('../pages/admin/_log-table', ['rows' => $recentLog]) ?>
</section>
