<?php
/**
 * UniCard Pro – owner/business.php : بيانات متاجري وتعديلها (sp_business_update)
 */
require __DIR__ . '/../app/init.php';
Auth::requireRole('owner');
$ownerId = (int) Auth::id();
$businesses = BusinessModel::forOwner($ownerId);
$selectedId = input_int('id') ?? (int) ($businesses[0]['business_id'] ?? 0);
$business = $selectedId ? BusinessModel::findForOwner($ownerId, $selectedId) : null;
if (!$business) {
    View::error(404);
    exit;
}

if (is_post()) {
    Csrf::verify();
    $v = new Validator($_POST);
    $v->required('name')->min('name', 2)->max('name', 120)
      ->required('category_id')->integer('category_id', 1)
      ->max('description', 500)
      ->required('city')->max('city', 60)
      ->max('address', 200)
      ->phone('phone');
    if ($v->fails()) {
        Session::keepForm($_POST, $v->errors());
        redirect('owner/business.php', ['id' => $selectedId]);
    }
    try {
        BusinessModel::update($ownerId, $selectedId, [
            'name' => $v->get('name'), 'category_id' => $v->get('category_id'), 'description' => $v->get('description'),
            'city' => $v->get('city'), 'address' => $v->get('address'), 'phone' => $v->get('phone'),
        ]);
        Session::flash('success', t('business.saved'));
    } catch (PDOException $e) {
        Session::keepForm($_POST);
        Session::flash('danger', Database::userMessage($e));
    }
    redirect('owner/business.php', ['id' => $selectedId]);
}

View::render('owner/business', [
    'title'      => t('nav.my_business'),
    'business'   => $business,
    'businesses' => $businesses,
    'categories' => LookupModel::categories(),
    'errors'     => Session::errors(),
], 'dashboard');
