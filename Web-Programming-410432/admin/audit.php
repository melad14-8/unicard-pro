<?php
/**
 * UniCard Pro – admin/audit.php : سجل العمليات (من الـ Triggers) – بحث + صفحات (sp_audit_search)
 */
require __DIR__ . '/../app/init.php';
Auth::requireRole('admin');

$tables = ['users', 'students', 'businesses', 'offers', 'redemptions'];
$actions = ['INSERT', 'UPDATE', 'DELETE', 'STATUS', 'REDEEM', 'REGISTER', 'FACE_ENROLL', 'FACE_DEL', 'LOGIN_LOCK'];
$table = in_array(input('table'), $tables, true) ? input('table') : '';
$action = in_array(input('action'), $actions, true) ? input('action') : '';
$page = max(1, input_int('page') ?? 1);
$rows = AdminModel::audit($table, $action, $page, 20);
$total = (int) ($rows[0]['total_rows'] ?? 0);

View::render('admin/audit', [
    'title'   => t('nav.audit'),
    'rows'    => $rows,
    'tables'  => $tables,
    'actions' => $actions,
    'table'   => $table,
    'action'  => $action,
    'page'    => $page,
    'pages'   => max(1, (int) ceil($total / 20)),
    'total'   => $total,
], 'dashboard');
