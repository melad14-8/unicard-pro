<?php
/**
 * UniCard Pro – owner/offer-form.php : إضافة عرض (sp_offer_insert) أو تعديله (sp_offer_update)
 * ?id=5 → تعديل، بدون id → إضافة
 */
require __DIR__ . '/../app/init.php';
Auth::requireRole('owner');
$ownerId = (int) Auth::id();
$offerId = input_int('id');
$offer = $offerId ? OfferModel::findForOwner($ownerId, $offerId) : null;
if ($offerId && !$offer) {
    View::error(404);
    exit;
}
$businesses = array_values(array_filter(BusinessModel::forOwner($ownerId), fn ($b) => $b['status'] !== 'suspended'));

if (is_post()) {
    Csrf::verify();
    $v = new Validator($_POST);
    if (!$offer) {
        $v->required('business_id')->in('business_id', array_column($businesses, 'business_id'));
    }
    $v->required('title_ar')->min('title_ar', 3)->max('title_ar', 150)
      ->required('title_en')->min('title_en', 3)->max('title_en', 150)
      ->max('description', 500)
      ->required('discount_percent')->integer('discount_percent', 1, 100)
      ->required('points')->integer('points', 0, 500)
      ->required('start_date')->date('start_date')
      ->required('end_date')->date('end_date')->dateNotBefore('end_date', 'start_date')
      ->required('max_uses_per_student')->integer('max_uses_per_student', 1, 50);
    if ($offer) {
        $v->required('status')->in('status', ['active', 'paused']);
    }
    if ($v->fails()) {
        Session::keepForm($_POST, $v->errors());
        redirect('owner/offer-form.php', $offerId ? ['id' => $offerId] : []);
    }
    $data = [
        'business_id' => $v->get('business_id'), 'title_ar' => $v->get('title_ar'), 'title_en' => $v->get('title_en'),
        'description' => $v->get('description'), 'discount_percent' => $v->get('discount_percent'), 'points' => $v->get('points'),
        'start_date' => $v->get('start_date'), 'end_date' => $v->get('end_date'),
        'max_uses_per_student' => $v->get('max_uses_per_student'), 'status' => $v->get('status') ?? 'active',
    ];
    try {
        if ($offer) {
            OfferModel::update($ownerId, $offerId, $data);
            Session::flash('success', t('offers_admin.updated'));
        } else {
            OfferModel::insert($ownerId, $data);
            Session::flash('success', t('offers_admin.created'));
        }
    } catch (PDOException $e) {
        Session::keepForm($_POST);
        Session::flash('danger', Database::userMessage($e));
        redirect('owner/offer-form.php', $offerId ? ['id' => $offerId] : []);
    }
    redirect('owner/offers.php');
}

View::render('owner/offer-form', [
    'title'      => $offer ? t('offers_admin.edit') : t('offers_admin.new'),
    'offer'      => $offer,
    'businesses' => $businesses,
    'errors'     => Session::errors(),
    'scripts'    => [asset('js/pages/offer-form.js')],
], 'dashboard');
