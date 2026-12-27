<?php
/** pages/owner/dashboard.php – $businesses, $recent, $offers */
$totals = ['offers' => 0, 'uses' => 0, 'students' => 0, 'points' => 0];
foreach ($businesses as $b) {
    $totals['offers'] += $b['offers_count']; $totals['uses'] += $b['redemptions_count'];
    $totals['students'] += $b['unique_students']; $totals['points'] += $b['points_given'];
}
$pending = array_filter($businesses, fn ($b) => $b['status'] === 'pending');
$top = array_slice(array_filter($offers, fn ($o) => $o['times_used'] > 0), 0, 6);
usort($top, fn ($a, $b) => $b['times_used'] <=> $a['times_used']);
?>
<?php View::component('page-head', ['title' => t('owner.hello', ['name' => explode(' ', Auth::user()['name'])[0]]), 'subtitle' => t('owner.dash_sub'),
    'actions' => '<a class="btn btn-outline-primary" href="' . e(url('owner/offer-form.php')) . '"><i class="bi bi-plus-lg"></i>' . e(t('offers_admin.new')) . '</a>'
               . '<a class="btn btn-accent" href="' . e(url('owner/redeem.php')) . '"><i class="bi bi-upc-scan"></i>' . e(t('nav.redeem')) . '</a>']) ?>

<?php foreach ($pending as $b): ?>
    <div class="alert alert-warning"><i class="bi bi-hourglass-split"></i><div><strong><?= e($b['name']) ?></strong> – <?= e(t('owner.pending')) ?></div></div>
<?php endforeach; ?>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3"><?php View::component('stat', ['icon' => 'bi-ticket-perforated', 'value' => $totals['offers'], 'label' => t('owner.stat_offers'), 'href' => url('owner/offers.php')]) ?></div>
    <div class="col-sm-6 col-xl-3"><?php View::component('stat', ['icon' => 'bi-check2-circle', 'value' => $totals['uses'], 'label' => t('owner.stat_uses'), 'tone' => 'accent']) ?></div>
    <div class="col-sm-6 col-xl-3"><?php View::component('stat', ['icon' => 'bi-people', 'value' => $totals['students'], 'label' => t('owner.stat_students'), 'tone' => 'sky']) ?></div>
    <div class="col-sm-6 col-xl-3"><?php View::component('stat', ['icon' => 'bi-stars', 'value' => $totals['points'], 'label' => t('owner.stat_points'), 'tone' => 'clay']) ?></div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <section class="up-panel h-100">
            <div class="up-panel__head">
                <h2><i class="bi bi-activity"></i><?= e(t('owner.recent')) ?></h2>
                <a class="btn btn-sm btn-ghost" href="<?= e(url('owner/report.php')) ?>"><?= e(t('nav.reports')) ?></a>
            </div>
            <?php if ($recent): ?>
                <ul class="up-feed">
                    <?php foreach ($recent as $r): ?>
                        <li>
                            <span class="up-avatar"><?= e(initials($r['full_name'])) ?></span>
                            <div class="up-feed__body">
                                <strong><?= e($r['full_name']) ?> <small class="up-ltr up-faint"><?= e($r['membership_no']) ?></small></strong>
                                <small><?= e(localized($r, 'title')) ?> · <?= e(time_ago($r['redeemed_at'])) ?></small>
                            </div>
                            <?php if ($r['verify_method'] === 'face'): ?><span class="up-status up-status--face" title="<?= e(t('face.distance')) ?> <?= e($r['face_distance']) ?>"><i class="bi bi-person-bounding-box"></i></span><?php endif; ?>
                            <span class="up-feed__points">+<?= (int) $r['points_earned'] ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <?php View::component('empty', ['icon' => 'bi-activity', 'title' => t('owner.no_recent'), 'text' => t('owner.no_recent_text')]) ?>
            <?php endif; ?>
        </section>
    </div>
    <div class="col-lg-5">
        <section class="up-panel h-100">
            <div class="up-panel__head"><h2><i class="bi bi-bar-chart"></i><?= e(t('owner.top_offers')) ?></h2></div>
            <div class="up-panel__body">
                <?php if ($top): ?>
                    <canvas data-chart="bar" aria-label="<?= e(t('owner.top_offers')) ?>"
                            data-labels='<?= e(json_encode(array_map(fn ($o) => localized($o, 'title'), $top), JSON_UNESCAPED_UNICODE)) ?>'
                            data-values='<?= e(json_encode(array_map(fn ($o) => (int) $o['times_used'], $top))) ?>'></canvas>
                <?php else: ?>
                    <p class="up-muted mb-0"><?= e(t('owner.no_recent_text')) ?></p>
                <?php endif; ?>
            </div>
        </section>
    </div>
</div>

<section class="up-panel mt-3">
    <div class="up-panel__head"><h2><i class="bi bi-shop"></i><?= e(t('nav.my_business')) ?></h2></div>
    <div class="table-responsive">
        <table class="table up-table">
            <thead><tr><th><?= e(t('fields.business_name')) ?></th><th><?= e(t('fields.category_id')) ?></th><th><?= e(t('fields.city')) ?></th><th><?= e(t('common.status')) ?></th><th><?= e(t('owner.stat_offers')) ?></th><th><?= e(t('owner.stat_uses')) ?></th><th></th></tr></thead>
            <tbody>
            <?php foreach ($businesses as $b): ?>
                <tr>
                    <td><strong><?= e($b['name']) ?></strong></td>
                    <td><?= e(localized($b, 'category')) ?></td>
                    <td><?= e($b['city']) ?></td>
                    <td><?php View::component('status', ['status' => $b['status']]) ?></td>
                    <td><?= (int) $b['offers_count'] ?></td>
                    <td><?= (int) $b['redemptions_count'] ?></td>
                    <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="<?= e(url('owner/business.php', ['id' => $b['business_id']])) ?>"><i class="bi bi-pencil"></i><?= e(t('common.edit')) ?></a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
