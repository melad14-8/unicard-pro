<?php
/**
 * UniCard Pro – owner/offers.php : قائمة عروضي + الحذف (sp_offer_delete)
 * الحذف عبر POST + CSRF + نافذة تأكيد. إذا كان العرض مستخدماً يرفضه الـ Trigger (50012).
 */
require __DIR__ . '/../app/init.php';
Auth::requireRole('owner');
$ownerId = (int) Auth::id();

if (is_post()) {
    Csrf::verify();
    $offerId = input_int('offer_id');
    try {
        if (input('action') === 'delete' && $offerId) {
            OfferModel::delete($ownerId, $offerId);
            Session::flash('success', t('offers_admin.deleted'));
        } elseif (input('action') === 'toggle' && $offerId && ($o = OfferModel::findForOwner($ownerId, $offerId))) {
            // إيقاف/تفعيل سريع = تعديل الحالة فقط عبر sp_offer_update
            $o['status'] = $o['status'] === 'active' ? 'paused' : 'active';
            OfferModel::update($ownerId, $offerId, $o);
            Session::flash('success', t($o['status'] === 'active' ? 'offers_admin.activated' : 'offers_admin.paused'));
        }
    } catch (PDOException $e) {
        Session::flash('danger', Database::userMessage($e));
    }
    redirect('owner/offers.php');
}

View::render('owner/offers', [
    'title'      => t('nav.my_offers'),
    'offers'     => OfferModel::forOwner($ownerId),
    'businesses' => BusinessModel::forOwner($ownerId),
], 'dashboard');
