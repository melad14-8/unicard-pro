<?php
/**
 * partials/head.php – وسم <head> المشترك لكل الصفحات
 * المتغيرات: $title (عنوان الصفحة)، $styles (ملفات CSS إضافية للصفحة)
 * Bootstrap له نسختان: عادية (LTR) و rtl للعربية.
 */
$rtl = Lang::dir() === 'rtl';
?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="<?= e(Csrf::token()) ?>">
<meta name="description" content="<?= e(t('app.tagline')) ?>">
<meta name="theme-color" content="#17291f">
<title><?= e(($title ?? '') !== t('app.name') ? ($title . ' · ' . t('app.name')) : t('app.name')) ?></title>
<link rel="icon" href="<?= e(asset('img/logo.svg')) ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(asset($rtl ? 'vendor/bootstrap/bootstrap.rtl.min.css' : 'vendor/bootstrap/bootstrap.min.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('vendor/bootstrap-icons/bootstrap-icons.min.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/tokens.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/base.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/components.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/layout.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/pages.css')) ?>">
<?php foreach ($styles ?? [] as $href): ?>
<link rel="stylesheet" href="<?= e($href) ?>">
<?php endforeach; ?>
