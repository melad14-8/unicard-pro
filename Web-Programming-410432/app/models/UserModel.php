<?php
/**
 * UniCard Pro – app/models/UserModel.php
 * الحسابات وتسجيل الدخول (جدول users).
 * الـ Model = الطبقة الوحيدة التي تكتب SQL أو تستدعي الإجراءات (الجزء M من MVC).
 */
declare(strict_types=1);

final class UserModel
{
    /**
     * بيانات الدخول بالإيميل. lock_seconds = كم ثانية باقية على فك القفل (0 = غير مقفل)
     */
    public static function findForLogin(string $email): ?array
    {
        return Database::one(
            'SELECT user_id, full_name, email, password_hash, role, status, preferred_lang,
                    CASE WHEN locked_until > SYSDATETIME()
                         THEN DATEDIFF(SECOND, SYSDATETIME(), locked_until) ELSE 0 END AS lock_seconds
             FROM dbo.users
             WHERE email = ?',
            [$email]
        );
    }

    /** نتيجة محاولة الدخول: نجاح يصفّر العداد، فشل يزيده (وقد يقفل الحساب) */
    public static function recordLogin(int $userId, bool $success): array
    {
        if ($success) {
            return Database::procedure('sp_login_success', ['user_id' => $userId])[0] ?? [];
        }
        return Database::procedure('sp_login_failed', [
            'user_id'      => $userId,
            'max_attempts' => config('security.max_login_attempts'),
            'lock_minutes' => config('security.lock_minutes'),
        ])[0] ?? [];
    }

    /** حفظ لغة الواجهة المفضلة مع الحساب */
    public static function setLang(int $userId, string $lang): void
    {
        Database::procedure('sp_user_set_lang', ['user_id' => $userId, 'lang' => $lang]);
    }

    /** هل الإيميل مستخدم؟ (للتحقق المباشر بـ AJAX في صفحة التسجيل) */
    public static function emailExists(string $email): bool
    {
        return (bool) Database::value('SELECT COUNT(*) FROM dbo.users WHERE email = ?', [$email]);
    }
}
