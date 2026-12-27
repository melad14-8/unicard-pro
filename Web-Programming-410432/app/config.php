<?php
/**
 * UniCard Pro – app/config.php
 * كل إعدادات الموقع في مكان واحد.
 * المجلد app/ محمي من المتصفح (ملف .htaccess في جذر الموقع).
 */
declare(strict_types=1);

return [
    'app' => [
        'name'         => 'UniCard Pro',
        'base_url'     => '/UniCardPro/Web-Programming-410432/',   // مسار الموقع تحت htdocs (مع / في النهاية)
        'graphics_url' => '/UniCardPro/Computer-Graphics-410448/', // مجلد مادة الرسم بالحاسوب (ملفات JS)
        'debug'        => true,                                    // true على localhost فقط: يعرض تفاصيل الأخطاء
        'timezone'     => 'Asia/Jerusalem',
        'languages'    => ['ar', 'en'],
        'default_lang' => 'ar',
    ],

    'db' => [
        'server'   => 'localhost\\SQLEXPRESS01',
        'database' => 'unicardpro_db',
        // 'sql'     → المستخدم المحدود unicardpro_web (من ملف 08-security-dcl.sql)
        //             يقرأ وينفذ الإجراءات فقط – ممنوع من INSERT/UPDATE/DELETE المباشر
        // 'windows' → Windows Authentication (بديل إذا لم يكن Mixed Mode مفعّلاً)
        'auth'     => 'sql',
        'user'     => 'unicardpro_web',
        'password' => 'ChangeMe-Web!123',
    ],

    'uploads' => [
        'photos_dir'   => 'uploads/photos',          // داخل مجلد الموقع
        'max_bytes'    => 3 * 1024 * 1024,           // 3MB
        'allowed_mime' => ['image/jpeg', 'image/png', 'image/webp'],
    ],

    'session' => [
        'name'             => 'UNICARDPROSESSID',
        'idle_timeout_sec' => 30 * 60,                // خروج تلقائي بعد 30 دقيقة بدون نشاط
    ],

    'security' => [
        'max_login_attempts' => 5,                    // بعدها يُقفل الحساب مؤقتاً (sp_login_failed)
        'lock_minutes'       => 5,
    ],

    'face' => [
        // أقصى مسافة (Euclidean distance) بين بصمتين ليُعتبر الوجه نفس الشخص.
        // 0.5 قيمة شائعة لنموذج face-api (أقل = أكثر صرامة)
        'match_threshold' => 0.5,
        'min_samples'     => 3,
    ],
];
