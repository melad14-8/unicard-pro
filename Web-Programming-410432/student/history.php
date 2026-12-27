<?php
/**
 * UniCard Pro – student/history.php : سجل استخدام العروض (من الدالة الجدولية fn_student_history)
 */
require __DIR__ . '/../app/init.php';
Auth::requireRole('student');

$history = StudentModel::history((int) Auth::id());
$card = StudentModel::card((int) Auth::id());

View::render('student/history', [
    'title'   => t('nav.history'),
    'history' => $history,
    'card'    => $card,
], 'dashboard');
