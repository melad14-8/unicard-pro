<?php
/**
 * UniCard Pro – index.php : الصفحة الرئيسية (Landing page)
 * Controller بسيط: يجلب البيانات من الـ Models ثم يعرض الـ View.
 */
require __DIR__ . '/app/init.php';

View::render('home', [
    'title'      => t('app.name'),
    'stats'      => LookupModel::landingStats(),
    'featured'   => OfferModel::featured(6),
    'categories' => LookupModel::categories(),
    'noFlash'    => false,
    'styles'     => [graphics('animations/membership-card.css')],
    'scripts'    => [
        graphics('transformations/matrix2d.js'),
        graphics('animations/patterns.js'),
        graphics('libs/qrcode.js'),
        graphics('libs/anime.umd.min.js'),
        graphics('animations/membership-card.js'),
        asset('js/pages/home.js'),
    ],
]);
