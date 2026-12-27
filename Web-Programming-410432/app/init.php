<?php
/**
 * UniCard Pro – app/init.php
 * نقطة البداية: أول سطر في كل صفحة هو
 *     require __DIR__ . '/app/init.php';            (أو '/../app/init.php' داخل مجلد مثل student/)
 *
 * الترتيب:
 *  1) الإعدادات (config.php)
 *  2) إظهار/إخفاء الأخطاء + المنطقة الزمنية
 *  3) Autoloader: تحميل الكلاسات تلقائياً من app/core و app/models
 *  4) معالج الأخطاء العام (Exception handler)
 *  5) بدء الجلسة (Session) ثم اللغة (Lang)
 */
declare(strict_types=1);

define('APP_ROOT', __DIR__);                     // ...\Web-Programming-410432\app
define('PROJECT_ROOT', dirname(__DIR__));        // ...\UniCardPro\Web-Programming-410432  (جذر الموقع)

/* ---------- 1) الإعدادات ---------- */
$GLOBALS['config'] = require APP_ROOT . '/config.php';

/* ---------- 2) الأخطاء والوقت ---------- */
$debug = (bool) $GLOBALS['config']['app']['debug'];
error_reporting(E_ALL);
ini_set('display_errors', $debug ? '1' : '0');
ini_set('log_errors', '1');
date_default_timezone_set($GLOBALS['config']['app']['timezone']);
mb_internal_encoding('UTF-8');

/* ---------- 3) Autoloader ----------
   عند استخدام كلاس مثل Database أو OfferModel لأول مرة، يبحث PHP عن ملف بنفس الاسم
   في app/core ثم app/models، فلا نحتاج require لكل ملف. */
spl_autoload_register(function (string $class): void {
    foreach (['core', 'models'] as $folder) {
        $file = APP_ROOT . "/$folder/$class.php";
        if (is_file($file)) {
            require $file;
            return;
        }
    }
});

require APP_ROOT . '/core/helpers.php';          // دوال قصيرة: e(), t(), url(), redirect() ...

/* ---------- 4) معالج الأخطاء العام ----------
   أي Exception لم يُلتقط يصل هنا: نسجله في ملف، ونعرض صفحة خطأ عامة
   (تفاصيل الخطأ تظهر فقط عند debug = true). */
set_exception_handler(function (Throwable $e) use ($debug): void {
    app_log('ERROR', get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());

    if (!headers_sent()) {
        http_response_code(500);
    }
    // طلب AJAX → JSON، غير ذلك → صفحة HTML
    if (is_ajax()) {
        Json::error($debug ? $e->getMessage() : t('errors.server'), 500);
    }
    $message = $debug ? $e->getMessage() . "\n" . $e->getFile() . ':' . $e->getLine() : null;
    View::error(500, $message);
    exit;
});

/* ---------- 5) الجلسة واللغة ---------- */
Session::start();
Lang::init();
