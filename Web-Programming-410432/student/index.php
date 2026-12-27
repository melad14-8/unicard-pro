<?php
/**
 * UniCard Pro – student/index.php : لوحة الطالب
 * sp_student_dashboard يرجع 4 نتائج: البطاقة، آخر الاستخدامات، عروض مقترحة، النقاط حسب التصنيف
 */
require __DIR__ . '/../app/init.php';
Auth::requireRole('student');

$data = StudentModel::dashboard((int) Auth::id());

View::render('student/dashboard', $data + [
    'title'   => t('nav.overview'),
    'scripts' => [graphics('charts/canvas-charts.js')],
], 'dashboard');
