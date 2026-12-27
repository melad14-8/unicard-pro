<?php
/**
 * UniCard Pro – admin/users.php : كل الحسابات – حظر / فك حظر (sp_user_set_status)
 */
require __DIR__ . '/../app/init.php';
Auth::requireRole('admin');

if (is_post()) {
    Csrf::verify();
    $id = input_int('user_id');
    $status = input('status');
    if ($id && in_array($status, ['active', 'blocked'], true)) {
        try {
            AdminModel::setUserStatus((int) Auth::id(), $id, $status);
            Session::flash('success', t('admin.user_updated', ['status' => t('status.' . $status)]));
        } catch (PDOException $e) {
            Session::flash('danger', Database::userMessage($e));
        }
    }
    redirect('admin/users.php', array_filter(['role' => input('filter')]));
}

$role = in_array(input('role'), ['student', 'owner', 'admin'], true) ? input('role') : '';
View::render('admin/users', [
    'title' => t('nav.users'),
    'users' => AdminModel::users($role),
    'role'  => $role,
], 'dashboard');
