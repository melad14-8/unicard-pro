<?php /** pages/admin/businesses.php – $businesses, $status */ ?>
<?php View::component('page-head', ['title' => t('nav.businesses'), 'subtitle' => t('admin.businesses_sub', ['n' => count($businesses)]),
    'crumbs' => [[t('nav.overview'), url('admin/index.php')], [t('nav.businesses'), null]]]) ?>

<div class="up-tabs mb-3">
    <?php foreach (['' => t('common.all'), 'pending' => t('status.pending'), 'approved' => t('status.approved'), 'suspended' => t('status.suspended')] as $k => $label): ?>
        <a class="<?= $status === $k ? 'is-active' : '' ?>" href="<?= e(url('admin/businesses.php', array_filter(['status' => $k]))) ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
</div>

<section class="up-panel">
    <?php if ($businesses): ?>
    <div class="table-responsive">
        <table class="table up-table">
            <thead><tr><th><?= e(t('fields.business_name')) ?></th><th><?= e(t('admin.owner')) ?></th><th><?= e(t('fields.category_id')) ?></th><th><?= e(t('owner.stat_offers')) ?></th><th><?= e(t('owner.stat_uses')) ?></th><th><?= e(t('common.status')) ?></th><th class="text-end"><?= e(t('common.actions')) ?></th></tr></thead>
            <tbody>
            <?php foreach ($businesses as $b): ?>
                <tr>
                    <td><strong><?= e($b['name']) ?></strong><br><small class="up-faint"><i class="bi bi-geo-alt"></i> <?= e($b['city']) ?></small></td>
                    <td><?= e($b['owner_name']) ?></td>
                    <td><?= e(localized($b, 'category')) ?></td>
                    <td><?= (int) $b['offers_count'] ?></td>
                    <td><?= (int) $b['redemptions_count'] ?></td>
                    <td><?php View::component('status', ['status' => $b['status']]) ?></td>
                    <td>
                        <form method="post" class="up-table-actions">
                            <?= Csrf::field() ?>
                            <input type="hidden" name="business_id" value="<?= (int) $b['business_id'] ?>"><input type="hidden" name="filter" value="<?= e($status) ?>">
                            <?php if ($b['status'] !== 'approved'): ?>
                                <button class="btn btn-sm btn-primary" name="status" value="approved"><i class="bi bi-check2"></i><?= e(t('admin.approve')) ?></button>
                            <?php endif; ?>
                            <?php if ($b['status'] !== 'suspended'): ?>
                                <button class="btn btn-sm btn-light-danger" name="status" value="suspended" data-confirm="<?= e(t('admin.suspend_business_confirm', ['name' => $b['name']])) ?>" data-confirm-ok="<?= e(t('admin.suspend')) ?>"><i class="bi bi-slash-circle"></i><?= e(t('admin.suspend')) ?></button>
                            <?php endif; ?>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
        <?php View::component('empty', ['icon' => 'bi-shop', 'title' => t('admin.no_results')]) ?>
    <?php endif; ?>
</section>
