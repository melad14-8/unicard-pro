<?php
/**
 * UniCard Pro – admin/students.php : الطلاب – تفعيل / إيقاف (sp_student_set_status)
 */
require __DIR__ . '/../app/init.php';
Auth::requireRole('admin');

if (is_post()) {
    Csrf::verify();
    $id = input_int('student_id');
    $status = input('status');
    if ($id && in_array($status, ['active', 'suspended', 'pending'], true)) {
        try {
            AdminModel::setStudentStatus($id, $status);
            Session::flash('success', t('admin.student_updated', ['status' => t('status.' . $status)]));
        } catch (PDOException $e) {
            Session::flash('danger', Database::userMessage($e));
        }
    }
    redirect('admin/students.php', array_filter(['status' => input('filter'), 'q' => input('q')]));
}

$status = in_array(input('status'), ['pending', 'active', 'suspended'], true) ? input('status') : '';
$q = mb_substr(input('q'), 0, 60);
View::render('admin/students', [
    'title'    => t('nav.students'),
    'students' => AdminModel::students($status, $q),
    'status'   => $status,
    'q'        => $q,
], 'dashboard');
