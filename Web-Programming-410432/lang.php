<?php
/**
 * UniCard Pro – lang.php : تبديل لغة الواجهة
 * تُحفظ في الجلسة + Cookie لمدة سنة + في حساب المستخدم (إن كان مسجّلاً)، ثم نرجع لنفس الصفحة.
 */
require __DIR__ . '/app/init.php';

$to = input('to');
Lang::set($to);
if (Auth::check() && in_array($to, config('app.languages'), true)) {
    UserModel::setLang((int) Auth::id(), $to);
}

// الرجوع لنفس الصفحة فقط إذا كان الرابط داخل موقعنا (ضد Open redirect)
$back = input('back');
if ($back !== '' && str_starts_with($back, (string) config('app.base_url')) && !str_contains($back, '//')) {
    header('Location: ' . $back);
    exit;
}
redirect('');
