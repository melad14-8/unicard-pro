<?php /** pages/admin/audit.php – $rows, $tables, $actions, $table, $action, $page, $pages, $total */ ?>
<?php View::component('page-head', ['title' => t('nav.audit'), 'subtitle' => t('audit.subtitle', ['n' => $total]),
    'crumbs' => [[t('nav.overview'), url('admin/index.php')], [t('nav.audit'), null]]]) ?>

<form class="up-panel up-panel__body mb-3" method="get">
    <div class="row g-3 align-items-end">
        <div class="col-md-4"><label class="form-label" for="table"><?= e(t('audit.table')) ?></label>
            <select class="form-select" id="table" name="table"><option value=""><?= e(t('common.all')) ?></option>
                <?php foreach ($tables as $tb): ?><option value="<?= e($tb) ?>"<?= $table === $tb ? ' selected' : '' ?>><?= e($tb) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-4"><label class="form-label" for="action"><?= e(t('audit.action')) ?></label>
            <select class="form-select" id="action" name="action"><option value=""><?= e(t('common.all')) ?></option>
                <?php foreach ($actions as $a): ?><option value="<?= e($a) ?>"<?= $action === $a ? ' selected' : '' ?>><?= e($a) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-4 d-flex gap-2"><button class="btn btn-primary flex-grow-1" type="submit"><i class="bi bi-funnel"></i><?= e(t('report.apply')) ?></button><a class="btn btn-ghost" href="<?= e(url('admin/audit.php')) ?>"><?= e(t('offers.clear')) ?></a></div>
    </div>
</form>

<section class="up-panel">
    <?php View::partial('../pages/admin/_log-table', ['rows' => $rows]) ?>
    <?php if ($pages > 1): ?>
        <div class="up-panel__foot d-flex justify-content-between align-items-center">
            <span class="up-faint"><?= e(t('audit.page', ['p' => $page, 'n' => $pages])) ?></span>
            <nav class="d-flex gap-1" aria-label="pagination">
                <?php $q = array_filter(['table' => $table, 'action' => $action]); ?>
                <a class="btn btn-sm btn-outline-primary<?= $page <= 1 ? ' disabled' : '' ?>" href="<?= e(url('admin/audit.php', $q + ['page' => $page - 1])) ?>"><?= e(t('common.prev')) ?></a>
                <a class="btn btn-sm btn-outline-primary<?= $page >= $pages ? ' disabled' : '' ?>" href="<?= e(url('admin/audit.php', $q + ['page' => $page + 1])) ?>"><?= e(t('common.next')) ?></a>
            </nav>
        </div>
    <?php endif; ?>
</section>
<p class="up-faint mt-3"><i class="bi bi-shield-lock me-1"></i><?= e(t('audit.readonly_note')) ?></p>
