<?php
/**
 * UniCard Pro – student/card.php : البطاقة الرقمية (SVG متحركة من مادة الرسم بالحاسوب)
 */
require __DIR__ . '/../app/init.php';
Auth::requireRole('student');

$card = StudentModel::card((int) Auth::id());

View::render('student/card', [
    'title'   => t('nav.my_card'),
    'card'    => $card,
    'styles'  => [graphics('animations/membership-card.css')],
    'scripts' => [
        graphics('transformations/matrix2d.js'),
        graphics('animations/patterns.js'),
        graphics('libs/qrcode.js'),
        graphics('libs/anime.umd.min.js'),
        graphics('animations/membership-card.js'),
        asset('js/pages/student-card.js'),
    ],
], 'dashboard');
