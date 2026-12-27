<?php
/**
 * UniCard Pro – admin/businesses.php : المتاجر – اعتماد / إيقاف (sp_business_set_status)
 */
require __DIR__ . '/../app/init.php';
Auth::requireRole('admin');

if (is_post()) {
    Csrf::verify();
    $id = input_int('business_id');
    $status = input('status');
    if ($id && in_array($status, ['approved', 'suspended', 'pending'], true)) {
        try {
            AdminModel::setBusinessStatus($id, $status);
            Session::flash('success', t('admin.business_updated', ['status' => t('status.' . $status)]));
        } catch (PDOException $e) {
            Session::flash('danger', Database::userMessage($e));
        }
    }
    redirect('admin/businesses.php', array_filter(['status' => input('filter')]));
}

$status = in_array(input('status'), ['pending', 'approved', 'suspended'], true) ? input('status') : '';
View::render('admin/businesses', [
    'title'      => t('nav.businesses'),
    'businesses' => AdminModel::businesses($status),
    'status'     => $status,
], 'dashboard');
