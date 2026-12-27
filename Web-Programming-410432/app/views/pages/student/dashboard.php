<?php
/**
 * pages/student/dashboard.php – لوحة الطالب
 * $card, $recent, $suggested, $byCategory
 */
$points = (int) $card['points'];
// التقدم نحو المستوى التالي
[$from, $to, $next] = $points >= 300 ? [300, 300, null] : ($points >= 100 ? [100, 300, 'Gold'] : [0, 100, 'Silver']);
$progress = $next ? (int) round(($points - $from) / ($to - $from) * 100) : 100;
$first = explode(' ', $card['full_name'])[0];
?>
<?php View::component('page-head', ['title' => t('student.hello', ['name' => $first]), 'subtitle' => t('student.dash_sub')]) ?>
<?php View::partial('../pages/student/_pending', ['card' => $card]) ?>

<div class="row g-3 mb-4">
    <div class="col-xl-5">
        <a class="up-member-tile" href="<?= e(url('student/card.php')) ?>">
            <div class="up-member-tile__top">
                <span class="up-brand__mark-sm"></span>
                <?php View::component('level', ['level' => $card['level']]) ?>
            </div>
            <div class="up-member-tile__no up-ltr"><?= e($card['membership_no']) ?></div>
            <div class="up-member-tile__name"><?= e($card['full_name']) ?> · <?= e(localized($card, 'university')) ?></div>
            <div class="up-member-tile__progress">
                <div class="d-flex justify-content-between small mb-1">
                    <span><?= e(t('student.points_n', ['n' => $points])) ?></span>
                    <span><?= $next ? e(t('student.to_next', ['n' => $to - $points, 'level' => t('levels.' . $next)])) : e(t('student.top_level')) ?></span>
                </div>
                <div class="up-progress"><span style="width: <?= $progress ?>%"></span></div>
            </div>
            <span class="up-member-tile__cta"><?= e(t('nav.show_card')) ?><i class="bi bi-arrow-<?= Lang::dir() === 'rtl' ? 'left' : 'right' ?>"></i></span>
        </a>
    </div>
    <div class="col-xl-7">
        <div class="row g-3 h-100">
            <div class="col-sm-6"><?php View::component('stat', ['icon' => 'bi-stars', 'value' => $points, 'label' => t('student.total_points'), 'tone' => 'accent']) ?></div>
            <div class="col-sm-6"><?php View::component('stat', ['icon' => 'bi-ticket-perforated', 'value' => (int) $card['redemptions_count'], 'label' => t('student.offers_used'), 'href' => url('student/history.php')]) ?></div>
            <div class="col-sm-6"><?php View::component('stat', ['icon' => 'bi-person-bounding-box', 'value' => $card['has_face'] ? t('common.yes') : t('common.no'), 'label' => t('nav.face_id'), 'tone' => 'sky', 'href' => url('student/face.php')]) ?></div>
            <div class="col-sm-6"><?php View::component('stat', ['icon' => 'bi-calendar-heart', 'value' => format_date($card['joined_at']), 'label' => t('student.member_since'), 'tone' => 'clay']) ?></div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <section class="up-panel h-100">
            <div class="up-panel__head">
                <h2><i class="bi bi-clock-history"></i><?= e(t('student.recent')) ?></h2>
                <a class="btn btn-sm btn-ghost" href="<?= e(url('student/history.php')) ?>"><?= e(t('common.view_all')) ?></a>
            </div>
            <?php if ($recent): ?>
                <ul class="up-feed">
                    <?php foreach ($recent as $r): ?>
                        <li>
                            <span class="up-feed__icon"><i class="bi <?= e($r['category_icon']) ?>"></i></span>
                            <div class="up-feed__body">
                                <strong><?= e(localized($r, 'title')) ?></strong>
                                <small><?= e($r['business_name']) ?> · <?= e(time_ago($r['redeemed_at'])) ?></small>
                            </div>
                            <span class="up-feed__points">+<?= (int) $r['points_earned'] ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <?php View::component('empty', ['icon' => 'bi-ticket-perforated', 'title' => t('student.no_history'), 'text' => t('student.no_history_text'),
                    'action' => '<a class="btn btn-primary" href="' . e(url('offers.php')) . '">' . e(t('nav.browse_offers')) . '</a>']) ?>
            <?php endif; ?>
        </section>
    </div>
    <div class="col-lg-5">
        <section class="up-panel h-100">
            <div class="up-panel__head"><h2><i class="bi bi-pie-chart"></i><?= e(t('student.by_category')) ?></h2></div>
            <div class="up-panel__body">
                <?php if ($byCategory): ?>
                    <!-- رسم Canvas يدوي من مادة الرسم بالحاسوب: charts/canvas-charts.js -->
                    <canvas data-chart="donut" aria-label="<?= e(t('student.by_category')) ?>"
                            data-labels='<?= e(json_encode(array_map(fn ($c) => localized($c, 'category'), $byCategory), JSON_UNESCAPED_UNICODE)) ?>'
                            data-values='<?= e(json_encode(array_map(fn ($c) => (int) $c['points'], $byCategory))) ?>'></canvas>
                <?php else: ?>
                    <p class="up-muted mb-0"><?= e(t('student.no_history_text')) ?></p>
                <?php endif; ?>
            </div>
        </section>
    </div>
</div>

<?php if ($suggested): ?>
<section class="mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h5 mb-0"><?= e(t('student.suggested')) ?></h2>
        <a class="btn btn-sm btn-ghost" href="<?= e(url('offers.php')) ?>"><?= e(t('common.view_all')) ?></a>
    </div>
    <div class="row g-3">
        <?php foreach ($suggested as $o): ?>
            <div class="col-md-6"><?php View::component('offer-ticket', ['offer' => $o + ['city' => '', 'category_icon' => $o['category_icon']]]) ?></div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>
