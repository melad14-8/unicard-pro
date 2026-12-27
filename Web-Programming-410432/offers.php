<?php
/**
 * UniCard Pro – offers.php : تصفح العروض والبحث فيها
 * البحث يعمل بطريقتين:
 *   - بدون JavaScript: النموذج يرسل GET ويعيد تحميل الصفحة
 *   - مع JavaScript: بحث مباشر بـ AJAX من api/offers.php (assets/js/pages/offers.js)
 */
require __DIR__ . '/app/init.php';

$filters = [
    'q'        => mb_substr(input('q'), 0, 100),
    'category' => input_int('category'),
    'city'     => mb_substr(input('city'), 0, 60),
    'sort'     => input('sort', 'newest'),
];

View::render('offers/index', [
    'title'      => t('offers.title'),
    'filters'    => $filters,
    'offers'     => OfferModel::search($filters['q'], $filters['category'], $filters['city'], $filters['sort']),
    'categories' => LookupModel::categories(),
    'cities'     => LookupModel::offerCities(),
    'scripts'    => [asset('js/pages/offers.js')],
]);
