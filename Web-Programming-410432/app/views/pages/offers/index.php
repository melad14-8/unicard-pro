<?php
/**
 * pages/offers/index.php – صفحة العروض: فلاتر + بحث مباشر (AJAX) + النتائج
 * $filters, $offers, $categories, $cities
 */
$sorts = ['newest' => t('offers.sort_newest'), 'discount' => t('offers.sort_discount'), 'ending' => t('offers.sort_ending'), 'popular' => t('offers.sort_popular')];
?>
<section class="up-page-hero">
    <div class="up-container">
        <h1><?= e(t('offers.title')) ?></h1>
        <p class="up-muted mb-0"><?= e(t('offers.subtitle')) ?></p>
    </div>
</section>

<div class="up-container">
    <!-- النموذج يعمل بدون JavaScript (GET)، والـ JS يحوّله لبحث مباشر -->
    <form class="up-filters" id="offer-filters" action="<?= e(url('offers.php')) ?>" method="get" role="search">
        <div class="up-filters__row">
            <div class="up-filters__search">
                <i class="bi bi-search" aria-hidden="true"></i>
                <label class="up-visually-hidden" for="q"><?= e(t('offers.search')) ?></label>
                <input class="form-control" type="search" id="q" name="q" value="<?= e($filters['q']) ?>" placeholder="<?= e(t('offers.search_ph')) ?>" maxlength="100" autocomplete="off">
            </div>
            <label class="up-visually-hidden" for="city"><?= e(t('fields.city')) ?></label>
            <select class="form-select" id="city" name="city">
                <option value=""><?= e(t('offers.all_cities')) ?></option>
                <?php foreach ($cities as $city): ?>
                    <option value="<?= e($city) ?>"<?= $filters['city'] === $city ? ' selected' : '' ?>><?= e($city) ?></option>
                <?php endforeach; ?>
            </select>
            <label class="up-visually-hidden" for="sort"><?= e(t('offers.sort')) ?></label>
            <select class="form-select" id="sort" name="sort">
                <?php foreach ($sorts as $k => $label): ?>
                    <option value="<?= e($k) ?>"<?= $filters['sort'] === $k ? ' selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <noscript><button class="btn btn-primary" type="submit"><?= e(t('offers.search')) ?></button></noscript>
        </div>
        <div class="up-chips mt-3" role="radiogroup" aria-label="<?= e(t('fields.category_id')) ?>">
            <input class="btn-check" type="radio" name="category" id="cat-all" value=""<?= $filters['category'] === null ? ' checked' : '' ?>>
            <label class="up-chip" for="cat-all"><i class="bi bi-grid"></i><?= e(t('offers.all_categories')) ?></label>
            <?php foreach ($categories as $c): ?>
                <input class="btn-check" type="radio" name="category" id="cat-<?= (int) $c['category_id'] ?>" value="<?= (int) $c['category_id'] ?>"<?= $filters['category'] === (int) $c['category_id'] ? ' checked' : '' ?>>
                <label class="up-chip" for="cat-<?= (int) $c['category_id'] ?>"><i class="bi <?= e($c['icon']) ?>"></i><?= e(localized($c, 'name')) ?></label>
            <?php endforeach; ?>
        </div>
    </form>

    <div class="d-flex justify-content-between align-items-center mb-3">
        <p class="up-muted mb-0" id="offers-count" aria-live="polite"><?= e(t('offers.count', ['n' => count($offers)])) ?></p>
        <a class="btn btn-sm btn-ghost" href="<?= e(url('offers.php')) ?>" id="offers-clear"><i class="bi bi-x-circle"></i><?= e(t('offers.clear')) ?></a>
    </div>

    <div id="offers-results">
        <?php View::component('offer-results', ['offers' => $offers]) ?>
    </div>
</div>
