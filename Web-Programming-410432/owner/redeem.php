<?php
/**
 * UniCard Pro – owner/redeem.php : تسجيل استخدام عرض للطالب
 * طريقتان للتحقق: رقم العضوية، أو التعرّف على الوجه (ميزة الرسم بالحاسوب)
 * كل العمليات بـ AJAX: api/student-lookup.php ، api/face-identify.php ، api/redeem.php
 */
require __DIR__ . '/../app/init.php';
Auth::requireRole('owner');

View::render('owner/redeem', [
    'title'   => t('nav.redeem'),
    'offers'  => OfferModel::availableForOwner((int) Auth::id()),
    'styles'  => [graphics('face-recognition/face.css')],
    'scripts' => [
        graphics('libs/face-api.js'),
        graphics('face-recognition/face-engine.js'),
        graphics('face-recognition/identify.js'),
        graphics('libs/anime.umd.min.js'),
        asset('js/pages/owner-redeem.js'),
    ],
], 'dashboard');
