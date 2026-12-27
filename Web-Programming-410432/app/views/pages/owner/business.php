<?php
/** pages/owner/business.php – $business, $businesses, $categories, $errors */
$cats = [];
foreach ($categories as $c) { $cats[$c['category_id']] = localized($c, 'name'); }
?>
<?php View::component('page-head', ['title' => t('nav.my_business'), 'subtitle' => t('business.subtitle'),
    'crumbs' => [[t('nav.overview'), url('owner/index.php')], [t('nav.my_business'), null]]]) ?>

<?php if (count($businesses) > 1): ?>
    <div class="up-tabs mb-3">
        <?php foreach ($businesses as $b): ?>
            <a class="<?= (int) $b['business_id'] === (int) $business['business_id'] ? 'is-active' : '' ?>" href="<?= e(url('owner/business.php', ['id' => $b['business_id']])) ?>"><?= e($b['name']) ?></a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-lg-8">
        <section class="up-panel">
            <div class="up-panel__head">
                <h2><i class="bi bi-shop"></i><?= e($business['name']) ?></h2>
                <?php View::component('status', ['status' => $business['status']]) ?>
            </div>
            <form class="up-panel__body needs-validation" method="post" novalidate>
                <?= Csrf::field() ?>
                <div class="row g-3">
                    <div class="col-md-7"><?php View::component('field', ['name' => 'name', 'label' => t('fields.business_name'), 'required' => true, 'value' => old('name', $business['name']), 'errors' => $errors, 'attrs' => 'minlength="2" maxlength="120"']) ?></div>
                    <div class="col-md-5"><?php View::component('field', ['name' => 'category_id', 'label' => t('fields.category_id'), 'type' => 'select', 'required' => true, 'options' => $cats, 'value' => old('category_id', (string) $business['category_id']), 'errors' => $errors]) ?></div>
                </div>
                <?php View::component('field', ['name' => 'description', 'label' => t('fields.description'), 'type' => 'textarea', 'value' => old('description', (string) $business['description']), 'errors' => $errors, 'attrs' => 'maxlength="500"']) ?>
                <div class="row g-3">
                    <div class="col-md-4"><?php View::component('field', ['name' => 'city', 'label' => t('fields.city'), 'required' => true, 'value' => old('city', $business['city']), 'errors' => $errors, 'attrs' => 'maxlength="60"']) ?></div>
                    <div class="col-md-5"><?php View::component('field', ['name' => 'address', 'label' => t('fields.address'), 'value' => old('address', (string) $business['address']), 'errors' => $errors, 'attrs' => 'maxlength="200"']) ?></div>
                    <div class="col-md-3"><?php View::component('field', ['name' => 'phone', 'label' => t('fields.phone'), 'type' => 'tel', 'value' => old('phone', (string) $business['phone']), 'errors' => $errors, 'attrs' => 'pattern="\+?[0-9]{7,15}"']) ?></div>
                </div>
                <button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i><?= e(t('common.save')) ?></button>
            </form>
        </section>
    </div>
    <div class="col-lg-4">
        <section class="up-panel up-panel__body">
            <h3 class="h6"><?= e(t('business.status_title')) ?></h3>
            <p class="up-muted small"><?= e(t('business.status_' . $business['status'])) ?></p>
            <ul class="up-kv mt-3">
                <li><span><?= e(t('business.since')) ?></span><strong><?= e(format_date($business['created_at'])) ?></strong></li>
            </ul>
        </section>
    </div>
</div>
