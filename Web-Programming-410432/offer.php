<?php
/**
 * UniCard Pro – offer.php : تفاصيل عرض واحد
 */
require __DIR__ . '/app/init.php';

$id = input_int('id');
$data = $id ? OfferModel::details($id) : ['offer' => null];
if (!$data['offer']) {
    View::error(404);
    exit;
}

View::render('offers/show', [
    'title'   => localized($data['offer'], 'title'),
    'offer'   => $data['offer'],
    'related' => $data['related'],
]);
