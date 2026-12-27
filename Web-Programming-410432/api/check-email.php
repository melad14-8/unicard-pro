<?php
/**
 * UniCard Pro – api/check-email.php : هل الإيميل مستخدم؟ (تحقق مباشر أثناء الكتابة في صفحة التسجيل)
 * GET ?email=... → { ok: true, data: { valid: bool, available: bool, message } }
 */
require __DIR__ . '/../app/init.php';

$email = mb_substr(input('email'), 0, 150);
$valid = filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
$available = $valid && !UserModel::emailExists($email);

Json::ok([
    'valid'     => $valid,
    'available' => $available,
    'message'   => !$valid ? t('validation.email', ['field' => t('fields.email')]) : ($available ? t('register.email_ok') : t('db.50001')),
]);
