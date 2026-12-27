/* =====================================================================
   UniCard Pro – Database Programming (410426)
   الملف 04: العروض  (Views)
   ---------------------------------------------------------------------
   الـ View = استعلام محفوظ باسم، نستخدمه كأنه جدول للقراءة.
   الفائدة: نخفي تعقيد الـ JOIN، ونعطي صلاحية قراءة على الـ View فقط
   بدل الجداول الأصلية (انظر الملف 08 – DCL).
   ===================================================================== */

USE unicardpro_db;
GO

/* ---------------------------------------------------------------------
   1) vw_active_offers – العروض المتاحة اليوم للزوار والطلاب
   JOIN ثلاثي: offers + businesses + categories
   Subquery: عدد مرات استخدام كل عرض
   --------------------------------------------------------------------- */
CREATE OR ALTER VIEW dbo.vw_active_offers
AS
SELECT o.offer_id,
       o.title_ar,
       o.title_en,
       o.description,
       o.discount_percent,
       o.points,
       o.start_date,
       o.end_date,
       o.max_uses_per_student,
       DATEDIFF(DAY, CAST(SYSDATETIME() AS DATE), o.end_date) AS days_left,
       b.business_id,
       b.name     AS business_name,
       b.city,
       b.address,
       c.category_id,
       c.name_ar  AS category_ar,
       c.name_en  AS category_en,
       c.icon     AS category_icon,
       (SELECT COUNT(*) FROM dbo.redemptions r WHERE r.offer_id = o.offer_id) AS times_used
FROM dbo.offers     o
JOIN dbo.businesses b ON b.business_id = o.business_id
JOIN dbo.categories c ON c.category_id = b.category_id
WHERE o.status = 'active'
  AND b.status = 'approved'
  AND CAST(SYSDATETIME() AS DATE) BETWEEN o.start_date AND o.end_date;
GO

/* ---------------------------------------------------------------------
   2) vw_student_cards – بيانات بطاقة كل طالب مع النقاط والمستوى
   يستخدم الدوال fn_student_points و fn_level_from_points
   --------------------------------------------------------------------- */
CREATE OR ALTER VIEW dbo.vw_student_cards
AS
SELECT s.student_id,
       u.full_name,
       u.email,
       u.phone,
       u.status          AS account_status,
       s.status          AS student_status,
       s.membership_no,
       s.student_number,
       s.major,
       s.photo_path,
       s.joined_at,
       s.face_samples,
       CASE WHEN s.face_descriptor IS NULL THEN 0 ELSE 1 END AS has_face,
       un.university_id,
       un.name_ar        AS university_ar,
       un.name_en        AS university_en,
       dbo.fn_student_points(s.student_id)                              AS points,
       dbo.fn_level_from_points(dbo.fn_student_points(s.student_id))    AS level,
       (SELECT COUNT(*) FROM dbo.redemptions r WHERE r.student_id = s.student_id) AS redemptions_count
FROM dbo.students     s
JOIN dbo.users        u  ON u.user_id        = s.student_id
JOIN dbo.universities un ON un.university_id = s.university_id;
GO

/* ---------------------------------------------------------------------
   3) vw_business_stats – إحصائيات كل متجر (GROUP BY + LEFT JOIN)
   LEFT JOIN حتى يظهر المتجر حتى لو ما عنده عروض أو استخدامات.
   --------------------------------------------------------------------- */
CREATE OR ALTER VIEW dbo.vw_business_stats
AS
SELECT b.business_id,
       b.name,
       b.city,
       b.status,
       b.owner_id,
       u.full_name                         AS owner_name,
       c.name_ar                           AS category_ar,
       c.name_en                           AS category_en,
       COUNT(DISTINCT o.offer_id)          AS offers_count,
       COUNT(r.redemption_id)              AS redemptions_count,
       COUNT(DISTINCT r.student_id)        AS unique_students,
       ISNULL(SUM(r.points_earned), 0)     AS points_given
FROM dbo.businesses  b
JOIN dbo.users       u ON u.user_id     = b.owner_id
JOIN dbo.categories  c ON c.category_id = b.category_id
LEFT JOIN dbo.offers      o ON o.business_id = b.business_id
LEFT JOIN dbo.redemptions r ON r.offer_id    = o.offer_id
GROUP BY b.business_id, b.name, b.city, b.status, b.owner_id, u.full_name, c.name_ar, c.name_en;
GO

/* ---------------------------------------------------------------------
   4) vw_audit_log – سجل العمليات مع اسم المستخدم بدل رقمه
   --------------------------------------------------------------------- */
CREATE OR ALTER VIEW dbo.vw_audit_log
AS
SELECT a.log_id,
       a.created_at,
       a.action,
       a.table_name,
       a.record_id,
       a.details,
       a.user_id,
       ISNULL(u.full_name, N'System') AS user_name,
       u.role                          AS user_role
FROM dbo.audit_log a
LEFT JOIN dbo.users u ON u.user_id = a.user_id;
GO

PRINT N'[OK] 04 - 4 views created';
GO
