<?php
/**
 * pages/admin/lookup.php – صفحة مشتركة للتصنيفات والجامعات: جدول + نافذة (Modal) للإضافة والتعديل
 * $cfg, $rows
 */
$isCat = $cfg['kind'] === 'category';
?>
<?php View::component('page-head', ['title' => $cfg['title'], 'subtitle' => t($isCat ? 'admin.categories_sub' : 'admin.universities_sub'),
    'crumbs' => [[t('nav.overview'), url('admin/index.php')], [$cfg['title'], null]],
    'actions' => '<button class="btn btn-accent" type="button" data-bs-toggle="modal" data-bs-target="#lookupModal" data-mode="new"><i class="bi bi-plus-lg"></i>' . e(t('common.add')) . '</button>']) ?>

<section class="up-panel">
    <div class="table-responsive">
        <table class="table up-table">
            <thead><tr><th>#</th><?php if ($isCat): ?><th><?= e(t('fields.icon')) ?></th><?php endif; ?><th><?= e(t('fields.name_ar')) ?></th><th><?= e(t('fields.name_en')) ?></th><?php if (!$isCat): ?><th><?= e(t('fields.city')) ?></th><?php endif; ?><th><?= e(t($isCat ? 'nav.businesses' : 'nav.students')) ?></th><th class="text-end"><?= e(t('common.actions')) ?></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): $id = (int) ($isCat ? $r['category_id'] : $r['university_id']); ?>
                <tr>
                    <td class="up-faint"><?= $id ?></td>
                    <?php if ($isCat): ?><td><span class="up-avatar"><i class="bi <?= e($r['icon']) ?>"></i></span></td><?php endif; ?>
                    <td dir="rtl"><strong><?= e($r['name_ar']) ?></strong></td>
                    <td dir="ltr" style="text-align:start"><?= e($r['name_en']) ?></td>
                    <?php if (!$isCat): ?><td><?= e($r['city']) ?></td><?php endif; ?>
                    <td><?= (int) $r[$cfg['count']] ?></td>
                    <td>
                        <div class="up-table-actions">
                            <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="modal" data-bs-target="#lookupModal" data-mode="edit"
                                    data-row='<?= e(json_encode(['id' => $id, 'name_ar' => $r['name_ar'], 'name_en' => $r['name_en'], 'icon' => $r['icon'] ?? '', 'city' => $r['city'] ?? ''], JSON_UNESCAPED_UNICODE)) ?>'><i class="bi bi-pencil"></i><?= e(t('common.edit')) ?></button>
                            <form method="post">
                                <?= Csrf::field() ?><input type="hidden" name="id" value="<?= $id ?>">
                                <button class="btn btn-sm btn-light-danger" name="action" value="delete" aria-label="<?= e(t('common.delete')) ?>"
                                        data-confirm="<?= e(t('admin.delete_confirm', ['name' => localized($r, 'name')])) ?>" data-confirm-ok="<?= e(t('common.delete')) ?>"><i class="bi bi-trash"></i></button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<p class="up-faint mt-3"><i class="bi bi-info-circle me-1"></i><?= e(t($isCat ? 'admin.category_delete_note' : 'admin.university_delete_note')) ?></p>

<!-- نافذة الإضافة/التعديل (Dialog box) -->
<div class="modal fade" id="lookupModal" tabindex="-1" aria-labelledby="lookupTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content needs-validation" method="post" novalidate>
            <div class="modal-header">
                <h2 class="modal-title" id="lookupTitle" data-new="<?= e(t('common.add')) ?>" data-edit="<?= e(t('common.edit')) ?>"><?= e(t('common.add')) ?></h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= e(t('common.close')) ?>"></button>
            </div>
            <div class="modal-body">
                <?= Csrf::field() ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="">
                <div class="mb-3"><label class="form-label up-required" for="m-name_ar"><?= e(t('fields.name_ar')) ?></label><input class="form-control" id="m-name_ar" name="name_ar" dir="rtl" required minlength="2" maxlength="<?= (int) $cfg['max'] ?>"></div>
                <div class="mb-3"><label class="form-label up-required" for="m-name_en"><?= e(t('fields.name_en')) ?></label><input class="form-control" id="m-name_en" name="name_en" dir="ltr" required minlength="2" maxlength="<?= (int) $cfg['max'] ?>"></div>
                <?php if ($isCat): ?>
                    <div class="mb-1"><label class="form-label up-required" for="m-icon"><?= e(t('fields.icon')) ?></label>
                        <div class="input-group"><span class="input-group-text"><i class="bi bi-tag" id="icon-preview"></i></span><input class="form-control" id="m-icon" name="icon" dir="ltr" required pattern="bi-[a-z0-9\-]+" value="bi-tag" data-error="<?= e(t('validation.icon')) ?>"></div>
                        <div class="form-text"><?= e(t('admin.icon_hint')) ?></div></div>
                <?php else: ?>
                    <div class="mb-1"><label class="form-label up-required" for="m-city"><?= e(t('fields.city')) ?></label><input class="form-control" id="m-city" name="city" required maxlength="60"></div>
                <?php endif; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ghost" data-bs-dismiss="modal"><?= e(t('common.cancel')) ?></button>
                <button type="submit" class="btn btn-primary"><i class="bi bi-check2"></i><?= e(t('common.save')) ?></button>
            </div>
        </form>
    </div>
</div>
