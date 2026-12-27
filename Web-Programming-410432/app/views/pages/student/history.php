<?php
/** pages/student/history.php – جدول كل الاستخدامات. $history, $card */
?>
<?php View::component('page-head', ['title' => t('nav.history'), 'subtitle' => t('history.subtitle', ['n' => count($history), 'p' => (int) $card['points']]),
    'crumbs' => [[t('nav.overview'), url('student/index.php')], [t('nav.history'), null]]]) ?>

<section class="up-panel">
    <?php if ($history): ?>
        <div class="table-responsive">
            <table class="table up-table">
                <thead><tr>
                    <th><?= e(t('history.offer')) ?></th><th><?= e(t('history.business')) ?></th><th><?= e(t('history.discount')) ?></th>
                    <th><?= e(t('history.date')) ?></th><th><?= e(t('history.method')) ?></th><th class="text-end"><?= e(t('fields.points')) ?></th>
                </tr></thead>
                <tbody>
                <?php foreach ($history as $h): ?>
                    <tr>
                        <td><div class="up-person"><span class="up-avatar"><i class="bi <?= e($h['category_icon']) ?>"></i></span><div><strong><?= e(localized($h, 'title')) ?></strong><small><?= e(localized($h, 'category')) ?></small></div></div></td>
                        <td><?= e($h['business_name']) ?></td>
                        <td><strong><?= (int) $h['discount_percent'] ?>%</strong></td>
                        <td><?= e(format_date($h['redeemed_at'])) ?><br><small class="up-faint up-ltr"><?= e(date('H:i', strtotime($h['redeemed_at']))) ?></small></td>
                        <td><?php if ($h['verify_method'] === 'face'): ?><span class="up-status up-status--face"><?= e(t('history.by_face')) ?></span><?php else: ?><span class="up-status"><?= e(t('history.by_number')) ?></span><?php endif; ?></td>
                        <td class="text-end"><strong class="text-success">+<?= (int) $h['points_earned'] ?></strong></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <?php View::component('empty', ['icon' => 'bi-clock-history', 'title' => t('student.no_history'), 'text' => t('student.no_history_text'),
            'action' => '<a class="btn btn-primary" href="' . e(url('offers.php')) . '">' . e(t('nav.browse_offers')) . '</a>']) ?>
    <?php endif; ?>
</section>
