<?php
/** UniCard Pro – admin/categories.php : التصنيفات (إضافة / تعديل / حذف) */
require __DIR__ . '/../app/init.php';
Auth::requireRole('admin');
$cfg = ['kind' => 'category', 'page' => 'admin/categories.php', 'title' => t('nav.categories'), 'max' => 60, 'count' => 'businesses'];
require __DIR__ . '/_lookup.php';
