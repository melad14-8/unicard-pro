<?php
/**
 * UniCard Pro – app/core/Database.php
 * الاتصال بـ SQL Server عبر PDO (تعريف PDO_SQLSRV) + دوال مختصرة للاستعلامات.
 *
 * كل الاستعلامات Prepared Statements: القيم تُرسل منفصلة عن نص SQL (علامات ?)
 * فلا يمكن أن تتحول قيمة يكتبها المستخدم إلى أمر SQL → حماية من SQL Injection.
 *
 * الاستخدام (داخل ملفات app/models فقط):
 *     Database::all('SELECT ... WHERE city_id = ?', [$cityId]);
 *     Database::one('SELECT ... WHERE user_id = ?', [$id]);
 *     Database::procedure('sp_redeem_offer', ['owner_id' => 8, 'membership_no' => 'UC-2026-0001', 'offer_id' => 1]);
 *
 * ملاحظة: مستخدم الموقع ممنوع من INSERT/UPDATE/DELETE المباشر (DENY في SQL Server)،
 * لذلك كل التعديلات تتم عبر procedure() فقط، والقراءة عبر all()/one().
 */
declare(strict_types=1);

final class Database
{
    private static ?PDO $pdo = null;

    /** الاتصال (يُنشأ مرة واحدة فقط لكل طلب: Lazy Singleton) */
    public static function connection(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $db  = config('db');
        // TrustServerCertificate: الشهادة على localhost موقّعة ذاتياً (Self-signed)
        $dsn = sprintf('sqlsrv:Server=%s;Database=%s;TrustServerCertificate=1', $db['server'], $db['database']);

        // auth = 'sql'  → المستخدم المحدود unicardpro_web (صلاحيات app_role)
        // auth = 'windows' → null/null = Windows Authentication
        $user = $db['auth'] === 'sql' ? $db['user'] : null;
        $pass = $db['auth'] === 'sql' ? $db['password'] : null;

        self::$pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE                     => PDO::ERRMODE_EXCEPTION,   // أي خطأ = Exception
            PDO::ATTR_DEFAULT_FETCH_MODE          => PDO::FETCH_ASSOC,         // الصفوف كمصفوفات بأسماء الأعمدة
            PDO::SQLSRV_ATTR_FETCHES_NUMERIC_TYPE => true,                     // INT يرجع int وليس نص
        ]);

        // نخبر SQL Server من المستخدم الحالي، فتسجل الـ Triggers رقمه في audit_log
        self::setCurrentUser(Auth::id());

        return self::$pdo;
    }

    /** SESSION_CONTEXT: رقم المستخدم الحالي داخل اتصال SQL Server */
    public static function setCurrentUser(?int $userId): void
    {
        if (self::$pdo === null) {
            return;            // لا اتصال بعد؛ سيُضبط تلقائياً عند الاتصال
        }
        // @value من نوع sql_variant لا يقبل المعاملات النصية الطويلة التي يرسلها PDO،
        // لذلك نكتب الرقم مباشرة. آمن تماماً: القيمة int أو NULL فقط (ليست نصاً من المستخدم).
        $value = $userId === null ? 'NULL' : (string) (int) $userId;
        self::$pdo->exec("EXEC sys.sp_set_session_context @key = N'user_id', @value = $value");
    }

    /** تنفيذ استعلام مع قيمه وإرجاع الـ Statement */
    public static function run(string $sql, array $params = []): PDOStatement
    {
        $stmt = self::connection()->prepare($sql);
        $stmt->execute(array_values($params));
        return $stmt;
    }

    /** كل الصفوف */
    public static function all(string $sql, array $params = []): array
    {
        return self::run($sql, $params)->fetchAll();
    }

    /** صف واحد أو null */
    public static function one(string $sql, array $params = []): ?array
    {
        $row = self::run($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    /** قيمة واحدة (أول عمود من أول صف) */
    public static function value(string $sql, array $params = []): mixed
    {
        $value = self::run($sql, $params)->fetchColumn();
        return $value === false ? null : $value;
    }

    /**
     * تنفيذ Stored Procedure بمعاملات بالاسم، وإرجاع أول نتيجة (صفوف).
     * Database::procedure('sp_student_dashboard', ['student_id' => 2])
     *   → EXEC dbo.sp_student_dashboard @student_id = ?
     */
    public static function procedure(string $name, array $params = []): array
    {
        return self::procedureSets($name, $params)[0] ?? [];
    }

    /** مثل procedure() لكن يرجع كل النتائج (للإجراءات التي ترجع أكثر من جدول مثل sp_business_report) */
    public static function procedureSets(string $name, array $params = []): array
    {
        if (!preg_match('/^sp_[a-z_]+$/', $name)) {             // اسم الإجراء لا يأتي من المستخدم، لكن نتأكد
            throw new InvalidArgumentException("Invalid procedure name: $name");
        }
        $args = implode(', ', array_map(fn ($key) => "@$key = ?", array_keys($params)));
        $stmt = self::run("EXEC dbo.$name $args", $params);

        $sets = [];
        do {
            if ($stmt->columnCount() > 0) {                      // نتيجة فيها أعمدة (وليست رسالة)
                $sets[] = $stmt->fetchAll();
            }
        } while ($stmt->nextRowset());
        return $sets;
    }

    /** رقم خطأ SQL Server من الـ Exception (مثل 50023 من THROW أو 2627 لتكرار UNIQUE) */
    public static function errorNumber(PDOException $e): int
    {
        return (int) ($e->errorInfo[1] ?? 0);
    }

    /**
     * رسالة مفهومة للمستخدم لخطأ قاعدة بيانات:
     * أخطاء المشروع 500xx لها ترجمة في app/lang (db.50023 ...)، وغيرها رسالة عامة.
     */
    public static function userMessage(PDOException $e): string
    {
        $number = self::errorNumber($e);
        if (Lang::has("db.$number")) {
            return t("db.$number");
        }
        app_log('DB', $number . ' ' . $e->getMessage());
        return t('errors.server');
    }
}
