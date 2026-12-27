<?php
/**
 * UniCard Pro – app/core/Session.php
 * الجلسات (Sessions): بدء آمن، انتهاء بعد خمول، رسائل Flash، وقيم النماذج القديمة.
 */
declare(strict_types=1);

final class Session
{
    /** بدء الجلسة بإعدادات Cookie آمنة */
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        session_name(config('session.name'));
        session_set_cookie_params([
            'lifetime' => 0,                               // تنتهي عند إغلاق المتصفح
            'path'     => config('app.base_url'),
            'httponly' => true,                            // JavaScript لا يستطيع قراءتها (ضد سرقتها بـ XSS)
            'samesite' => 'Lax',                           // لا تُرسل مع طلبات POST من مواقع أخرى (طبقة إضافية ضد CSRF)
            'secure'   => !empty($_SERVER['HTTPS']),       // HTTPS فقط إذا كان الموقع على HTTPS
        ]);
        ini_set('session.use_strict_mode', '1');           // رفض رقم جلسة لم ينشئه السيرفر (ضد Session Fixation)
        session_start();

        self::expireIfIdle();
    }

    /** إنهاء الجلسة إذا لم يُستخدم الموقع مدة أطول من idle_timeout_sec */
    private static function expireIfIdle(): void
    {
        $now  = time();
        $last = $_SESSION['_last_activity'] ?? $now;
        if (isset($_SESSION['user']) && $now - $last > (int) config('session.idle_timeout_sec')) {
            $lang = $_SESSION['lang'] ?? null;
            self::destroy();
            session_start();
            if ($lang) {
                $_SESSION['lang'] = $lang;                 // نحافظ على اللغة فقط
            }
            self::flash('warning', t('auth.session_expired'));
        }
        $_SESSION['_last_activity'] = $now;
    }

    /** رقم جلسة جديد بعد تسجيل الدخول (ضد Session Fixation) */
    public static function regenerate(): void
    {
        session_regenerate_id(true);
    }

    /** مسح الجلسة بالكامل (تسجيل الخروج) */
    public static function destroy(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    /* ---------- Flash: رسالة تظهر مرة واحدة في الصفحة التالية ---------- */

    /** $type: success | danger | warning | info  (نفس أسماء ألوان Bootstrap) */
    public static function flash(string $type, string $message): void
    {
        $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
    }

    /** قراءة الرسائل ثم حذفها */
    public static function takeFlash(): array
    {
        $messages = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return $messages;
    }

    /* ---------- القيم القديمة + أخطاء الحقول بعد فشل التحقق ---------- */

    /** حفظ ما كتبه المستخدم (بدون كلمات المرور) والأخطاء، قبل redirect */
    public static function keepForm(array $input, array $errors = []): void
    {
        unset($input['password'], $input['password_confirm'], $input['current_password'], $input['_csrf']);
        $_SESSION['_old']    = $input;
        $_SESSION['_errors'] = $errors;
    }

    /** القيم القديمة (تُقرأ مرة واحدة في الصفحة التالية) */
    public static function oldInput(): array
    {
        static $old = null;
        if ($old === null) {
            $old = $_SESSION['_old'] ?? [];
            unset($_SESSION['_old']);
        }
        return $old;
    }

    /** أخطاء الحقول: ['email' => 'البريد غير صحيح', ...] */
    public static function errors(): array
    {
        static $errors = null;
        if ($errors === null) {
            $errors = $_SESSION['_errors'] ?? [];
            unset($_SESSION['_errors']);
        }
        return $errors;
    }
}
