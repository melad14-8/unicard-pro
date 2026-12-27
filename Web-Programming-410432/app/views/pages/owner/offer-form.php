<?php
/** pages/owner/offer-form.php – إضافة/تعديل عرض مع معاينة مباشرة للتذكرة. $offer, $businesses, $errors */
$bizOptions = [];
foreach ($businesses as $b) { $bizOptions[$b['business_id']] = $b['name']; }
$val = fn (string $k, $default = '') => old($k, (string) ($offer[$k] ?? $default));
?>
<?php View::component('page-head', ['title' => $offer ? t('offers_admin.edit') : t('offers_admin.new'), 'subtitle' => t('offers_admin.form_sub'),
    'crumbs' => [[t('nav.overview'), url('owner/index.php')], [t('nav.my_offers'), url('owner/offers.php')], [$offer ? t('common.edit') : t('offers_admin.new'), null]]]) ?>

<?php if (!$businesses): ?>
    <div class="alert alert-warning"><i class="bi bi-exclamation-triangle"></i><div><?= e(t('offers_admin.no_business')) ?></div></div>
<?php else: ?>
<div class="row g-4">
    <div class="col-lg-7">
        <form class="up-panel needs-validation" method="post" novalidate id="offer-form">
            <div class="up-panel__body">
                <?= Csrf::field() ?>
                <?php if (!$offer): ?>
                    <?php View::component('field', ['name' => 'business_id', 'label' => t('fields.business_id'), 'type' => 'select', 'required' => true, 'options' => $bizOptions, 'value' => old('business_id', (string) array_key_first($bizOptions)), 'errors' => $errors]) ?>
                <?php endif; ?>
                <div class="row g-3">
                    <div class="col-md-6"><?php View::component('field', ['name' => 'title_ar', 'label' => t('fields.title_ar'), 'required' => true, 'value' => $val('title_ar'), 'errors' => $errors, 'attrs' => 'minlength="3" maxlength="150" dir="rtl" data-preview="title"']) ?></div>
                    <div class="col-md-6"><?php View::component('field', ['name' => 'title_en', 'label' => t('fields.title_en'), 'required' => true, 'value' => $val('title_en'), 'errors' => $errors, 'attrs' => 'minlength="3" maxlength="150" dir="ltr" data-preview="title_en"']) ?></div>
                </div>
                <?php View::component('field', ['name' => 'description', 'label' => t('fields.description'), 'type' => 'textarea', 'value' => $val('description'), 'errors' => $errors, 'attrs' => 'maxlength="500"']) ?>
                <div class="row g-3">
                    <div class="col-md-4"><?php View::component('field', ['name' => 'discount_percent', 'label' => t('fields.discount_percent'), 'type' => 'number', 'required' => true, 'value' => $val('discount_percent', '20'), 'errors' => $errors, 'attrs' => 'min="1" max="100" data-preview="discount"', 'hint' => '1 – 100 %']) ?></div>
                    <div class="col-md-4"><?php View::component('field', ['name' => 'points', 'label' => t('fields.points'), 'type' => 'number', 'required' => true, 'value' => $val('points', '10'), 'errors' => $errors, 'attrs' => 'min="0" max="500" data-preview="points"', 'hint' => t('offers_admin.points_hint')]) ?></div>
                    <div class="col-md-4"><?php View::component('field', ['name' => 'max_uses_per_student', 'label' => t('fields.max_uses_per_student'), 'type' => 'number', 'required' => true, 'value' => $val('max_uses_per_student', '1'), 'errors' => $errors, 'attrs' => 'min="1" max="50"']) ?></div>
                </div>
                <div class="row g-3">
                    <div class="col-md-6"><?php View::component('field', ['name' => 'start_date', 'label' => t('fields.start_date'), 'type' => 'date', 'required' => true, 'value' => $val('start_date', date('Y-m-d')), 'errors' => $errors]) ?></div>
                    <div class="col-md-6"><?php View::component('field', ['name' => 'end_date', 'label' => t('fields.end_date'), 'type' => 'date', 'required' => true, 'value' => $val('end_date', date('Y-m-d', strtotime('+30 days'))), 'errors' => $errors, 'attrs' => 'data-error="' . e(t('validation.date_after', ['field' => t('fields.end_date'), 'other' => t('fields.start_date')])) . '"']) ?></div>
                </div>
                <?php if ($offer): ?>
                    <div class="mb-3">
                        <span class="form-label d-block"><?= e(t('common.status')) ?></span>
                        <div class="up-chips">
                            <?php foreach (['active', 'paused'] as $st): ?>
                                <input class="btn-check" type="radio" name="status" id="st-<?= $st ?>" value="<?= $st ?>"<?= $val('status', 'active') === $st ? ' checked' : '' ?>>
                                <label class="up-chip" for="st-<?= $st ?>"><?= e(t('status.' . $st)) ?></label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            <div class="up-panel__foot d-flex gap-2 justify-content-end">
                <a class="btn btn-ghost" href="<?= e(url('owner/offers.php')) ?>"><?= e(t('common.cancel')) ?></a>
                <button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i><?= e($offer ? t('common.save') : t('offers_admin.publish')) ?></button>
            </div>
        </form>
    </div>
    <div class="col-lg-5">
        <div class="up-sticky">
            <p class="form-label"><?= e(t('offers_admin.preview')) ?></p>
            <!-- معاينة مباشرة: تتحدث مع الكتابة (offer-form.js) -->
            <div class="up-ticket up-ticket--preview" aria-live="polite">
                <div class="up-ticket__stub"><span class="up-ticket__discount"><span id="pv-discount"><?= e($val('discount_percent', '20')) ?></span><small>%</small></span><span class="up-ticket__off"><?= e(t('offers.off')) ?></span></div>
                <div class="up-ticket__body">
                    <span class="up-ticket__business"><i class="bi bi-shop"></i><span id="pv-business"><?= e($offer ? '' : (string) reset($bizOptions)) ?></span></span>
                    <h3 class="up-ticket__title" id="pv-title"><?= e(Lang::current() === 'ar' ? $val('title_ar') : $val('title_en')) ?: '—' ?></h3>
                    <div class="up-ticket__meta"><span><i class="bi bi-stars"></i>+<span id="pv-points"><?= e($val('points', '10')) ?></span></span></div>
                </div>
            </div>
            <div class="up-help mt-3"><i class="bi bi-lightbulb"></i><div><?= e(t('offers_admin.tip')) ?></div></div>
        </div>
    </div>
</div>
<?php endif; ?>
