<?php
/**
 * UniCard Pro – api/offers.php : واجهة برمجية عامة (REST JSON API) للعروض
 * ---------------------------------------------------------------------
 * GET api/offers.php?q=print&category=4&city=Bethlehem&sort=discount
 *   → { "ok": true, "data": { "count": 2, "items": [ {...}, ... ] } }
 * &html=1 → يضيف "html": نتائج جاهزة يستخدمها البحث المباشر في صفحة العروض (AJAX)
 * أي برنامج خارجي (تطبيق جوال مثلاً) يستطيع استخدام نفس الرابط.
 */
require __DIR__ . '/../app/init.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    Json::error('Method not allowed', 405);
}

$offers = OfferModel::search(
    mb_substr(input('q'), 0, 100),
    input_int('category'),
    mb_substr(input('city'), 0, 60),
    input('sort', 'newest')
);

// نرجع حقولاً محددة فقط (لا نكشف أعمدة داخلية)
$items = array_map(fn ($o) => [
    'id'          => (int) $o['offer_id'],
    'title'       => ['ar' => $o['title_ar'], 'en' => $o['title_en']],
    'discount'    => (int) $o['discount_percent'],
    'points'      => (int) $o['points'],
    'ends'        => (string) $o['end_date'],
    'days_left'   => (int) $o['days_left'],
    'business'    => $o['business_name'],
    'city'        => $o['city'],
    'category'    => ['id' => (int) $o['category_id'], 'ar' => $o['category_ar'], 'en' => $o['category_en']],
    'times_used'  => (int) $o['times_used'],
    'url'         => url('offer.php', ['id' => $o['offer_id']]),
], $offers);

$data = ['count' => count($items), 'items' => $items];
if (input('html') === '1') {
    $data['html']  = View::fetchComponent('offer-results', ['offers' => $offers]);
    $data['label'] = t('offers.count', ['n' => count($items)]);
}
Json::ok($data);
