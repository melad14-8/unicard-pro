<?php
/**
 * UniCard Pro – owner/index.php : لوحة صاحب المتجر
 */
require __DIR__ . '/../app/init.php';
Auth::requireRole('owner');
$ownerId = (int) Auth::id();

$businesses = BusinessModel::forOwner($ownerId);
View::render('owner/dashboard', [
    'title'      => t('nav.overview'),
    'businesses' => $businesses,
    'recent'     => BusinessModel::recentRedemptions($ownerId, 8),
    'offers'     => OfferModel::forOwner($ownerId),
    'scripts'    => [graphics('charts/canvas-charts.js')],
], 'dashboard');
