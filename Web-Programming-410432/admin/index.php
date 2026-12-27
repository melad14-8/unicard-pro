<?php
/**
 * UniCard Pro – admin/index.php : لوحة المدير (sp_admin_dashboard – 4 نتائج)
 */
require __DIR__ . '/../app/init.php';
Auth::requireRole('admin');

View::render('admin/dashboard', AdminModel::dashboard() + [
    'title'   => t('nav.overview'),
    'scripts' => [graphics('charts/canvas-charts.js')],
], 'dashboard');
