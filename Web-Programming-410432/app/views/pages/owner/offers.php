<?php
/** pages/owner/offers.php – جدول عروضي مع إيقاف/تفعيل/تعديل/حذف. $offers, $businesses */
?>
<?php View::component('page-head', ['title' => t('nav.my_offers'), 'subtitle' => t('offers_admin.subtitle', ['n' => count($offers)]),
    'crumbs' => [[t('nav.overview'), url('owner/index.php')], [t('nav.my_offers'), null]],
    'actions' => '<a class="btn btn-accent" href="' . e(url('owner/offer-form.php')) . '"><i class="bi bi-plus-lg"></i>' . e(t('offers_admin.new')) . '</a>']) ?>

<section class="up-panel">
    <?php if ($offers): ?>
        <div class="table-responsive">
            <table class="table up-table">
                <thead><tr>
                    <th><?= e(t('history.offer')) ?></th><th><?= e(t('history.discount')) ?></th><th><?= e(t('fields.points')) ?></th>
                    <th><?= e(t('offers_admin.period')) ?></th><th><?= e(t('offers_admin.used')) ?></th><th><?= e(t('common.status')) ?></th><th class="text-end"><?= e(t('common.actions')) ?></th>
                </tr></thead>
                <tbody>
                <?php foreach ($offers as $o):
                    $status = $o['status'] === 'paused' ? 'paused' : ((int) $o['is_available'] ? 'active' : 'expired'); ?>
                    <tr>
                        <td><strong><?= e(localized($o, 'title')) ?></strong><br><small class="up-faint"><?= e($o['business_name']) ?></small></td>
                        <td><span class="up-discount-pill"><?= (int) $o['discount_percent'] ?>%</span></td>
                        <td>+<?= (int) $o['points'] ?></td>
                        <td class="small"><?= e(format_date($o['start_date'])) ?><br><span class="up-faint"><?= e(format_date($o['end_date'])) ?></span></td>
                        <td><?= (int) $o['times_used'] ?></td>
                        <td><?php View::component('status', ['status' => $status]) ?></td>
                        <td>
                            <div class="up-table-actions">
                                <form method="post">
                                    <?= Csrf::field() ?><input type="hidden" name="offer_id" value="<?= (int) $o['offer_id'] ?>">
                                    <button class="btn btn-sm btn-ghost" name="action" value="toggle" title="<?= e(t($o['status'] === 'active' ? 'offers_admin.pause' : 'offers_admin.activate')) ?>"><i class="bi <?= $o['status'] === 'active' ? 'bi-pause-circle' : 'bi-play-circle' ?>"></i></button>
                                </form>
                                <a class="btn btn-sm btn-outline-primary" href="<?= e(url('owner/offer-form.php', ['id' => $o['offer_id']])) ?>"><i class="bi bi-pencil"></i><?= e(t('common.edit')) ?></a>
                                <form method="post">
                                    <?= Csrf::field() ?><input type="hidden" name="offer_id" value="<?= (int) $o['offer_id'] ?>">
                                    <button class="btn btn-sm btn-light-danger" name="action" value="delete" title="<?= e(t('common.delete')) ?>" aria-label="<?= e(t('common.delete')) ?>"
                                            data-confirm="<?= e(t('offers_admin.delete_confirm', ['title' => localized($o, 'title')])) ?>" data-confirm-ok="<?= e(t('common.delete')) ?>"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <?php View::component('empty', ['icon' => 'bi-ticket-perforated', 'title' => t('offers_admin.none'), 'text' => t('offers_admin.none_text'),
            'action' => '<a class="btn btn-accent" href="' . e(url('owner/offer-form.php')) . '"><i class="bi bi-plus-lg"></i>' . e(t('offers_admin.new')) . '</a>']) ?>
    <?php endif; ?>
</section>
<p class="up-faint mt-3"><i class="bi bi-info-circle me-1"></i><?= e(t('offers_admin.delete_note')) ?></p>
