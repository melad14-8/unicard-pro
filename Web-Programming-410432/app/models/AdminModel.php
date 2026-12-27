<?php
/**
 * UniCard Pro – app/models/AdminModel.php
 * لوحة المدير: الإحصائيات، تفعيل الطلاب، اعتماد المتاجر، الحسابات،
 * التصنيفات والجامعات (إضافة/تعديل/حذف)، وسجل العمليات.
 */
declare(strict_types=1);

final class AdminModel
{
    /** 4 نتائج من sp_admin_dashboard */
    public static function dashboard(): array
    {
        $sets = Database::procedureSets('sp_admin_dashboard');
        return [
            'stats'        => $sets[0][0] ?? [],
            'byCategory'   => $sets[1] ?? [],
            'byUniversity' => $sets[2] ?? [],
            'recentLog'    => $sets[3] ?? [],
        ];
    }

    /** أرقام صغيرة بجانب القائمة الجانبية: طلبات بانتظار الموافقة */
    public static function badges(): array
    {
        $row = Database::one(
            "SELECT (SELECT COUNT(*) FROM dbo.students   WHERE status = 'pending') AS students,
                    (SELECT COUNT(*) FROM dbo.businesses WHERE status = 'pending') AS businesses"
        ) ?? [];
        return ['admin/students.php' => $row['students'] ?? 0, 'admin/businesses.php' => $row['businesses'] ?? 0];
    }

    /* ---------- الطلاب ---------- */
    public static function students(string $status = '', string $q = ''): array
    {
        $sql = 'SELECT * FROM dbo.vw_student_cards WHERE 1 = 1';
        $params = [];
        if ($status !== '') {
            $sql .= ' AND student_status = ?';
            $params[] = $status;
        }
        if ($q !== '') {
            $sql .= ' AND (full_name LIKE ? OR membership_no LIKE ? OR email LIKE ?)';
            array_push($params, "%$q%", "%$q%", "%$q%");
        }
        return Database::all($sql . " ORDER BY CASE student_status WHEN 'pending' THEN 0 ELSE 1 END, student_id DESC", $params);
    }

    public static function setStudentStatus(int $studentId, string $status): void
    {
        Database::procedure('sp_student_set_status', ['student_id' => $studentId, 'status' => $status]);
    }

    /* ---------- المتاجر ---------- */
    public static function businesses(string $status = ''): array
    {
        $sql = 'SELECT s.*, b.address, b.phone, b.created_at FROM dbo.vw_business_stats s
                JOIN dbo.businesses b ON b.business_id = s.business_id';
        $params = [];
        if ($status !== '') {
            $sql .= ' WHERE s.status = ?';
            $params[] = $status;
        }
        return Database::all($sql . " ORDER BY CASE s.status WHEN 'pending' THEN 0 ELSE 1 END, s.business_id DESC", $params);
    }

    public static function setBusinessStatus(int $businessId, string $status): void
    {
        Database::procedure('sp_business_set_status', ['business_id' => $businessId, 'status' => $status]);
    }

    /* ---------- الحسابات ---------- */
    public static function users(string $role = ''): array
    {
        $sql = 'SELECT user_id, full_name, email, phone, role, status, preferred_lang, last_login_at, created_at,
                       CASE WHEN locked_until > SYSDATETIME() THEN 1 ELSE 0 END AS is_locked
                FROM dbo.users';
        $params = [];
        if ($role !== '') {
            $sql .= ' WHERE role = ?';
            $params[] = $role;
        }
        return Database::all($sql . ' ORDER BY user_id', $params);
    }

    public static function setUserStatus(int $adminId, int $userId, string $status): void
    {
        Database::procedure('sp_user_set_status', ['admin_id' => $adminId, 'user_id' => $userId, 'status' => $status]);
    }

    /* ---------- التصنيفات (CRUD عبر الإجراءات) ---------- */
    public static function categories(): array
    {
        return Database::all(
            'SELECT c.*, (SELECT COUNT(*) FROM dbo.businesses b WHERE b.category_id = c.category_id) AS businesses
             FROM dbo.categories c ORDER BY c.category_id'
        );
    }

    public static function saveCategory(?int $id, array $d): void
    {
        if ($id === null) {
            Database::procedure('sp_category_insert', ['name_ar' => $d['name_ar'], 'name_en' => $d['name_en'], 'icon' => $d['icon']]);
        } else {
            Database::procedure('sp_category_update', ['category_id' => $id, 'name_ar' => $d['name_ar'], 'name_en' => $d['name_en'], 'icon' => $d['icon']]);
        }
    }

    public static function deleteCategory(int $id): void
    {
        Database::procedure('sp_category_delete', ['category_id' => $id]);
    }

    /* ---------- الجامعات (CRUD عبر الإجراءات) ---------- */
    public static function universities(): array
    {
        return Database::all(
            'SELECT u.*, (SELECT COUNT(*) FROM dbo.students s WHERE s.university_id = u.university_id) AS students
             FROM dbo.universities u ORDER BY u.university_id'
        );
    }

    public static function saveUniversity(?int $id, array $d): void
    {
        if ($id === null) {
            Database::procedure('sp_university_insert', ['name_ar' => $d['name_ar'], 'name_en' => $d['name_en'], 'city' => $d['city']]);
        } else {
            Database::procedure('sp_university_update', ['university_id' => $id, 'name_ar' => $d['name_ar'], 'name_en' => $d['name_en'], 'city' => $d['city']]);
        }
    }

    public static function deleteUniversity(int $id): void
    {
        Database::procedure('sp_university_delete', ['university_id' => $id]);
    }

    /* ---------- سجل العمليات – sp_audit_search (تقسيم صفحات OFFSET/FETCH) ---------- */
    public static function audit(string $table, string $action, int $page, int $size = 20): array
    {
        return Database::procedure('sp_audit_search', [
            'table_name' => $table !== '' ? $table : null,
            'action'     => $action !== '' ? $action : null,
            'page'       => max(1, $page),
            'page_size'  => $size,
        ]);
    }
}
