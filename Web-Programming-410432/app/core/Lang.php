<?php
/**
 * UniCard Pro – app/core/Lang.php
 * الواجهة ثنائية اللغة: عربي (RTL) و English (LTR).
 * النصوص في app/lang/ar.php و app/lang/en.php بنفس المفاتيح.
 *
 * ترتيب اختيار اللغة:
 *   1) الجلسة (اختارها المستخدم بالزر، أو لغته المحفوظة عند تسجيل الدخول)
 *   2) Cookie (من زيارة سابقة)
 *   3) الافتراضية في config.php (ar)
 */
declare(strict_types=1);

final class Lang
{
    private static ?string $current = null;
    private static array $texts = [];

    public static function init(): void
    {
        $supported = config('app.languages');
        $lang = $_SESSION['lang'] ?? $_COOKIE['lang'] ?? config('app.default_lang');
        self::$current = in_array($lang, $supported, true) ? $lang : config('app.default_lang');
        self::$texts = require APP_ROOT . '/lang/' . self::$current . '.php';
    }

    /** تغيير اللغة (زر التبديل أو عند تسجيل الدخول) */
    public static function set(string $lang): void
    {
        if (!in_array($lang, config('app.languages'), true)) {
            return;
        }
        $_SESSION['lang'] = $lang;
        setcookie('lang', $lang, [
            'expires'  => time() + 365 * 24 * 3600,
            'path'     => config('app.base_url'),
            'samesite' => 'Lax',
        ]);
        self::init();
    }

    public static function current(): string
    {
        if (self::$current === null) {
            self::init();          // في حال طُلب نص قبل init (مثلاً خطأ مبكر)
        }
        return self::$current;
    }

    /** الاتجاه لوسم <html dir="..."> */
    public static function dir(): string
    {
        return self::current() === 'ar' ? 'rtl' : 'ltr';
    }

    /** اللغة الأخرى (لزر التبديل) */
    public static function other(): string
    {
        return self::current() === 'ar' ? 'en' : 'ar';
    }

    public static function has(string $key): bool
    {
        self::current();
        return isset(self::$texts[$key]);
    }

    /**
     * النص المترجم. المتغيرات بين نقطتين: 'auth.locked' => 'مقفل لمدة :minutes دقائق'
     * إذا لم يوجد المفتاح يرجع المفتاح نفسه (حتى نلاحظ النص الناقص بسهولة).
     */
    public static function get(string $key, array $replace = []): string
    {
        self::current();
        $text = self::$texts[$key] ?? $key;
        foreach ($replace as $name => $value) {
            $text = str_replace(':' . $name, (string) $value, $text);
        }
        return $text;
    }
}
