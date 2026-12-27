<?php
/** UniCard Pro – admin/universities.php : الجامعات (إضافة / تعديل / حذف) */
require __DIR__ . '/../app/init.php';
Auth::requireRole('admin');
$cfg = ['kind' => 'university', 'page' => 'admin/universities.php', 'title' => t('nav.universities'), 'max' => 150, 'count' => 'students'];
require __DIR__ . '/_lookup.php';
