<?php
/**
 * UniCard Pro – student/face.php : تسجيل بصمة الوجه (Face ID)
 * جمع العينات ← المعالجة ← التدريب ← الاختبار ← الحفظ (api/face.php)
 */
require __DIR__ . '/../app/init.php';
Auth::requireRole('student');

View::render('student/face', [
    'title'   => t('nav.face_id'),
    'card'    => StudentModel::card((int) Auth::id()),
    'styles'  => [graphics('face-recognition/face.css')],
    'scripts' => [
        graphics('libs/face-api.js'),
        graphics('face-recognition/face-engine.js'),
        graphics('face-recognition/enroll.js'),
        asset('js/pages/student-face.js'),
    ],
], 'dashboard');
