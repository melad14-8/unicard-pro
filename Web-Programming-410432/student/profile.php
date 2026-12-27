<?php
/**
 * UniCard Pro – student/profile.php : الملف الشخصي + محرر صورة البطاقة
 * التعديل عبر sp_student_update_profile (Transaction على users + students)
 */
require __DIR__ . '/../app/init.php';
Auth::requireRole('student');
$id = (int) Auth::id();

if (is_post()) {
    Csrf::verify();
    $v = new Validator($_POST);
    $v->required('full_name')->min('full_name', 3)->max('full_name', 100)
      ->phone('phone')
      ->required('major')->max('major', 100)
      ->required('preferred_lang')->in('preferred_lang', ['ar', 'en']);
    if ($v->fails()) {
        Session::keepForm($_POST, $v->errors());
        redirect('student/profile.php');
    }
    StudentModel::updateProfile($id, [
        'full_name' => $v->get('full_name'), 'phone' => $v->get('phone'),
        'major' => $v->get('major'), 'preferred_lang' => $v->get('preferred_lang'),
    ]);
    $_SESSION['user']['name'] = $v->get('full_name');
    Lang::set($v->get('preferred_lang'));
    Session::flash('success', t('profile.saved'));
    redirect('student/profile.php');
}

View::render('student/profile', [
    'title'   => t('nav.profile'),
    'card'    => StudentModel::card($id),
    'errors'  => Session::errors(),
    'styles'  => [graphics('image-processing/photo-editor.css')],
    'scripts' => [
        graphics('image-processing/filters.js'),
        graphics('libs/face-api.js'),
        graphics('face-recognition/face-engine.js'),
        graphics('image-processing/photo-editor.js'),
        asset('js/pages/student-profile.js'),
    ],
], 'dashboard');
