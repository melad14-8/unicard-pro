<?php
/** pages/owner/report.php – $businesses, $businessId, $from, $to, $report, $days */
$sum = fn (string $k) => array_sum(array_column($report['offers'], $k));
?>
<?php View::component('page-head', ['title' => t('nav.reports'), 'subtitle' => t('report.subtitle'),
    'crumbs' => [[t('nav.overview'), url('owner/index.php')], [t('nav.reports'), null]],
    'actions' => '<button class="btn btn-outline-primary" type="button" onclick="window.print()"><i class="bi bi-printer"></i>' . e(t('report.print')) . '</button>']) ?>

<form class="up-panel up-panel__body mb-3 up-report-filter" method="get">
    <div class="row g-3 align-items-end">
        <div class="col-md-4">
            <label class="form-label" for="business"><?= e(t('fields.business_id')) ?></label>
            <select class="form-select" id="business" name="business">
                <?php foreach ($businesses as $b): ?>
                    <option value="<?= (int) $b['business_id'] ?>"<?= (int) $b['business_id'] === $businessId ? ' selected' : '' ?>><?= e($b['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-3"><label class="form-label" for="from"><?= e(t('report.from')) ?></label><input class="form-control" type="date" id="from" name="from" value="<?= e($from) ?>" max="<?= e(date('Y-m-d')) ?>"></div>
        <div class="col-6 col-md-3"><label class="form-label" for="to"><?= e(t('report.to')) ?></label><input class="form-control" type="date" id="to" name="to" value="<?= e($to) ?>" max="<?= e(date('Y-m-d')) ?>"></div>
        <div class="col-md-2"><button class="btn btn-primary w-100" type="submit"><i class="bi bi-funnel"></i><?= e(t('report.apply')) ?></button></div>
    </div>
</form>

<div class="row g-3 mb-3">
    <div class="col-sm-6 col-xl-3"><?php View::component('stat', ['icon' => 'bi-check2-circle', 'value' => $sum('uses'), 'label' => t('owner.stat_uses'), 'tone' => 'accent']) ?></div>
    <div class="col-sm-6 col-xl-3"><?php View::component('stat', ['icon' => 'bi-people', 'value' => $sum('students'), 'label' => t('report.students_sum')]) ?></div>
    <div class="col-sm-6 col-xl-3"><?php View::component('stat', ['icon' => 'bi-stars', 'value' => $sum('points_given'), 'label' => t('owner.stat_points'), 'tone' => 'clay']) ?></div>
    <div class="col-sm-6 col-xl-3"><?php View::component('stat', ['icon' => 'bi-person-bounding-box', 'value' => $sum('face_verified'), 'label' => t('report.by_face'), 'tone' => 'sky']) ?></div>
</div>

<section class="up-panel mb-3">
    <div class="up-panel__head"><h2><i class="bi bi-graph-up"></i><?= e(t('report.daily')) ?></h2></div>
    <div class="up-panel__body">
        <canvas data-chart="line" aria-label="<?= e(t('report.daily')) ?>"
                data-labels='<?= e(json_encode(array_keys($days))) ?>' data-values='<?= e(json_encode(array_values($days))) ?>'></canvas>
    </div>
</section>

<div class="row g-3">
    <div class="col-lg-8">
        <section class="up-panel h-100">
            <div class="up-panel__head"><h2><i class="bi bi-table"></i><?= e(t('report.by_offer')) ?></h2></div>
            <div class="table-responsive">
                <table class="table up-table">
                    <thead><tr><th><?= e(t('history.offer')) ?></th><th><?= e(t('history.discount')) ?></th><th><?= e(t('owner.stat_uses')) ?></th><th><?= e(t('report.students')) ?></th><th><?= e(t('fields.points')) ?></th><th><?= e(t('common.status')) ?></th></tr></thead>
                    <tbody>
                    <?php foreach ($report['offers'] as $o): ?>
                        <tr>
                            <td><strong><?= e(localized($o, 'title')) ?></strong></td>
                            <td><?= (int) $o['discount_percent'] ?>%</td>
                            <td><?= (int) $o['uses'] ?></td>
                            <td><?= (int) $o['students'] ?></td>
                            <td><?= (int) $o['points_given'] ?></td>
                            <td><?php View::component('status', ['status' => $o['status']]) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$report['offers']): ?><tr><td colspan="6" class="text-center up-muted py-4"><?= e(t('report.empty')) ?></td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
    <div class="col-lg-4">
        <section class="up-panel h-100">
            <div class="up-panel__head"><h2><i class="bi bi-trophy"></i><?= e(t('report.top')) ?></h2></div>
            <?php if ($report['top']): ?>
                <ul class="up-feed">
                    <?php foreach ($report['top'] as $s): ?>
                        <li><span class="up-avatar"><?= e(initials($s['full_name'])) ?></span>
                            <div class="up-feed__body"><strong><?= e($s['full_name']) ?></strong><small class="up-ltr"><?= e($s['membership_no']) ?></small></div>
                            <span class="up-feed__points"><?= (int) $s['uses'] ?>×</span></li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <div class="up-panel__body up-muted small"><?= e(t('report.top_empty')) ?></div>
            <?php endif; ?>
        </section>
    </div>
</div>
