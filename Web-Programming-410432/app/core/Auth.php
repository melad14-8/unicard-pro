<?php
/**
 * UniCard Pro – app/core/Auth.php
 * تسجيل الدخول والخروج والتحقق من الدور (Role-Based Access Control).
 *
 * في أول كل صفحة محمية:
 *     Auth::requireRole('student');               // طالب فقط
 *     Auth::requireRole('owner', 'admin');
 */
declare(strict_types=1);

final class Auth
{
    /** الصفحة الرئيسية لكل دور بعد تسجيل الدخول */
    private const HOME = [
        'student' => 'student/index.php',
        'owner'   => 'owner/index.php',
        'admin'   => 'admin/index.php',
    ];

    /**
     * محاولة تسجيل الدخول. ترجع مصفوفة: ['ok' => bool, 'error' => نص للمستخدم]
     * لا نفرّق في الرسالة بين "بريد غير موجود" و "كلمة مرور خاطئة" حتى لا نكشف أي البريدات مسجّلة.
     */
    public static function attempt(string $email, string $password): array
    {
        $user = UserModel::findForLogin($email);

        if ($user === null) {
            // نستدعي password_verify حتى لو البريد غير موجود: نفس زمن الاستجابة تقريباً (ضد Timing Attack)
            password_verify($password, '$2y$10$22lGezCWHLlSIHp3tVN6Y.KfeK9hbRcUeRnce6ejBNWJXPhuHyr0u');
            return ['ok' => false, 'error' => t('auth.invalid')];
        }

        if ($user['lock_seconds'] > 0) {
            return ['ok' => false, 'error' => t('auth.locked', ['minutes' => (int) ceil($user['lock_seconds'] / 60)])];
        }

        if (!password_verify($password, $user['password_hash'])) {
            $result = UserModel::recordLogin($user['user_id'], false);
            if (!empty($result['locked_until'])) {
                return ['ok' => false, 'error' => t('auth.locked', ['minutes' => config('security.lock_minutes')])];
            }
            return ['ok' => false, 'error' => t('auth.invalid')];
        }

        if ($user['status'] !== 'active') {
            return ['ok' => false, 'error' => t('auth.suspended')];
        }

        // نجح الدخول
        UserModel::recordLogin($user['user_id'], true);
        self::login($user);
        return ['ok' => true, 'error' => null];
    }

    /** حفظ المستخدم في الجلسة (تُستخدم أيضاً بعد التسجيل مباشرة) */
    public static function login(array $user): void
    {
        Session::regenerate();
        Session::set('user', [
            'id'   => (int) $user['user_id'],
            'name' => $user['full_name'],
            'role' => $user['role'],
        ]);
        Lang::set($user['preferred_lang'] ?? Lang::current());
        Database::setCurrentUser((int) $user['user_id']);
    }

    public static function logout(): void
    {
        $lang = Lang::current();
        Session::destroy();
        Session::start();
        Lang::set($lang);                       // الزائر يبقى على نفس اللغة
    }

    /* ---------- معلومات المستخدم الحالي ---------- */

    public static function check(): bool
    {
        return isset($_SESSION['user']);
    }

    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function id(): ?int
    {
        return $_SESSION['user']['id'] ?? null;
    }

    public static function role(): ?string
    {
        return $_SESSION['user']['role'] ?? null;
    }

    public static function is(string ...$roles): bool
    {
        return in_array(self::role(), $roles, true);
    }

    /** رابط الصفحة الرئيسية للمستخدم الحالي */
    public static function home(): string
    {
        return self::HOME[self::role()] ?? '';
    }

    /* ---------- حماية الصفحات ---------- */

    /** يجب أن يكون مسجّل دخول، وإلا يذهب لصفحة الدخول ثم يعود لنفس الصفحة */
    public static function requireLogin(): void
    {
        if (self::check()) {
            return;
        }
        if (is_ajax()) {
            Json::error(t('auth.login_required'), 401);
        }
        Session::set('_intended', $_SERVER['REQUEST_URI'] ?? '');
        Session::flash('info', t('auth.login_required'));
        redirect('login.php');
    }

    /** يجب أن يكون للمستخدم أحد الأدوار المذكورة، وإلا خطأ 403 */
    public static function requireRole(string ...$roles): void
    {
        self::requireLogin();
        if (self::is(...$roles)) {
            return;
        }
        if (is_ajax()) {
            Json::error(t('errors.forbidden'), 403);
        }
        View::error(403);
        exit;
    }

    /** صفحات الزائر فقط (الدخول والتسجيل): المسجّل يذهب للوحة التحكم */
    public static function requireGuest(): void
    {
        if (self::check()) {
            redirect(self::home());
        }
    }

    /** بعد الدخول: الصفحة التي كان يحاول فتحها، أو لوحة التحكم */
    public static function redirectAfterLogin(): never
    {
        $intended = (string) Session::get('_intended', '');
        Session::forget('_intended');
        if ($intended !== '' && str_starts_with($intended, (string) config('app.base_url'))) {
            header('Location: ' . $intended);
            exit;
        }
        redirect(self::home());
    }
}
