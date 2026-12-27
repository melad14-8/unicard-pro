/* =====================================================================
   UniCard Pro – Database Programming (410426)
   الملف 06: إجراءات الاستعلام  (Stored Procedures – DQL)
   ---------------------------------------------------------------------
   إجراءات للقراءة فقط (SELECT) يستخدمها الموقع لعرض البيانات.
   تظهر فيها مفاهيم: JOIN, LEFT JOIN, GROUP BY, HAVING, Subquery,
   ORDER BY, TOP, CASE, OFFSET/FETCH, ودوال التجميع (COUNT, SUM, AVG).
   ===================================================================== */

USE unicardpro_db;
GO

/* ---------------------------------------------------------------------
   1) sp_search_offers – البحث في العروض المتاحة (صفحة العروض + AJAX)
   كل المعاملات اختيارية: NULL = بدون فلتر
     @q            نص البحث (عنوان العرض أو اسم المتجر)
     @category_id  التصنيف
     @city         المدينة
     @sort         newest | discount | ending | popular
   --------------------------------------------------------------------- */
CREATE OR ALTER PROCEDURE dbo.sp_search_offers
    @q            NVARCHAR(100) = NULL,
    @category_id  INT           = NULL,
    @city         NVARCHAR(60)  = NULL,
    @sort         VARCHAR(10)   = 'newest'
AS
BEGIN
    SET NOCOUNT ON;

    SELECT offer_id, title_ar, title_en, description, discount_percent, points,
           end_date, days_left, business_id, business_name, city,
           category_id, category_ar, category_en, category_icon, times_used
    FROM dbo.vw_active_offers
    WHERE (@q IS NULL
           OR title_ar      LIKE N'%' + @q + N'%'
           OR title_en      LIKE N'%' + @q + N'%'
           OR business_name LIKE N'%' + @q + N'%')
      AND (@category_id IS NULL OR category_id = @category_id)
      AND (@city        IS NULL OR city        = @city)
    ORDER BY
        CASE WHEN @sort = 'discount' THEN discount_percent END DESC,
        CASE WHEN @sort = 'ending'   THEN days_left        END ASC,
        CASE WHEN @sort = 'popular'  THEN times_used       END DESC,
        offer_id DESC;
END;
GO

/* ---------------------------------------------------------------------
   2) sp_offer_details – تفاصيل عرض واحد + عروض أخرى من نفس المتجر
   يرجع نتيجتين (Two result sets)
   --------------------------------------------------------------------- */
CREATE OR ALTER PROCEDURE dbo.sp_offer_details
    @offer_id  INT
AS
BEGIN
    SET NOCOUNT ON;

    -- النتيجة 1: العرض نفسه (حتى لو انتهى، نعرضه مع حالته)
    SELECT o.offer_id, o.title_ar, o.title_en, o.description, o.discount_percent, o.points,
           o.start_date, o.end_date, o.max_uses_per_student, o.status,
           dbo.fn_offer_is_available(o.offer_id) AS is_available,
           b.business_id, b.name AS business_name, b.description AS business_description,
           b.city, b.address, b.phone,
           c.name_ar AS category_ar, c.name_en AS category_en, c.icon AS category_icon,
           (SELECT COUNT(*) FROM dbo.redemptions r WHERE r.offer_id = o.offer_id) AS times_used
    FROM dbo.offers o
    JOIN dbo.businesses b ON b.business_id = o.business_id
    JOIN dbo.categories c ON c.category_id = b.category_id
    WHERE o.offer_id = @offer_id
      AND b.status = 'approved';

    -- النتيجة 2: عروض أخرى متاحة من نفس المتجر
    SELECT TOP (3) offer_id, title_ar, title_en, discount_percent, points, days_left
    FROM dbo.vw_active_offers
    WHERE business_id = (SELECT business_id FROM dbo.offers WHERE offer_id = @offer_id)
      AND offer_id <> @offer_id
    ORDER BY discount_percent DESC;
END;
GO

/* ---------------------------------------------------------------------
   3) sp_student_dashboard – لوحة الطالب: البطاقة + آخر الاستخدامات + عروض مقترحة
   --------------------------------------------------------------------- */
CREATE OR ALTER PROCEDURE dbo.sp_student_dashboard
    @student_id  INT
AS
BEGIN
    SET NOCOUNT ON;

    -- 1) البطاقة
    SELECT * FROM dbo.vw_student_cards WHERE student_id = @student_id;

    -- 2) آخر 5 استخدامات (من الدالة الجدولية)
    SELECT TOP (5) * FROM dbo.fn_student_history(@student_id) ORDER BY redeemed_at DESC;

    -- 3) عروض مقترحة: متاحة ولم يستخدمها الطالب من قبل (NOT IN + Subquery)
    SELECT TOP (4) offer_id, title_ar, title_en, discount_percent, points, business_name,
           category_icon, days_left
    FROM dbo.vw_active_offers
    WHERE offer_id NOT IN (SELECT offer_id FROM dbo.redemptions WHERE student_id = @student_id)
    ORDER BY discount_percent DESC;

    -- 4) النقاط حسب التصنيف (GROUP BY) – للرسم البياني
    SELECT c.name_ar AS category_ar, c.name_en AS category_en,
           SUM(r.points_earned) AS points, COUNT(*) AS uses
    FROM dbo.redemptions r
    JOIN dbo.offers o     ON o.offer_id    = r.offer_id
    JOIN dbo.businesses b ON b.business_id = o.business_id
    JOIN dbo.categories c ON c.category_id = b.category_id
    WHERE r.student_id = @student_id
    GROUP BY c.name_ar, c.name_en
    ORDER BY points DESC;
END;
GO

/* ---------------------------------------------------------------------
   4) sp_business_report – تقرير المتجر بين تاريخين
   النتيجة 1: ملخص لكل عرض (LEFT JOIN + GROUP BY)
   النتيجة 2: الاستخدامات يوماً بيوم (للرسم البياني)
   النتيجة 3: أكثر 5 طلاب استخداماً (TOP + GROUP BY + HAVING)
   --------------------------------------------------------------------- */
CREATE OR ALTER PROCEDURE dbo.sp_business_report
    @owner_id     INT,
    @business_id  INT,
    @from_date    DATE,
    @to_date      DATE
AS
BEGIN
    SET NOCOUNT ON;

    IF NOT EXISTS (SELECT 1 FROM dbo.businesses WHERE business_id = @business_id AND owner_id = @owner_id)
        THROW 50011, 'Business not found', 1;

    -- 1) لكل عرض
    SELECT o.offer_id, o.title_ar, o.title_en, o.discount_percent, o.status,
           COUNT(r.redemption_id)          AS uses,
           COUNT(DISTINCT r.student_id)    AS students,
           ISNULL(SUM(r.points_earned), 0) AS points_given,
           SUM(CASE WHEN r.verify_method = 'face' THEN 1 ELSE 0 END) AS face_verified
    FROM dbo.offers o
    LEFT JOIN dbo.redemptions r
           ON r.offer_id = o.offer_id
          AND CAST(r.redeemed_at AS DATE) BETWEEN @from_date AND @to_date
    WHERE o.business_id = @business_id
    GROUP BY o.offer_id, o.title_ar, o.title_en, o.discount_percent, o.status
    ORDER BY uses DESC;

    -- 2) يومياً
    SELECT CAST(r.redeemed_at AS DATE) AS day, COUNT(*) AS uses
    FROM dbo.redemptions r
    JOIN dbo.offers o ON o.offer_id = r.offer_id
    WHERE o.business_id = @business_id
      AND CAST(r.redeemed_at AS DATE) BETWEEN @from_date AND @to_date
    GROUP BY CAST(r.redeemed_at AS DATE)
    ORDER BY day;

    -- 3) أكثر الطلاب استخداماً (مرتين فأكثر)
    SELECT TOP (5) u.full_name, s.membership_no, COUNT(*) AS uses, SUM(r.points_earned) AS points
    FROM dbo.redemptions r
    JOIN dbo.offers   o ON o.offer_id   = r.offer_id
    JOIN dbo.students s ON s.student_id = r.student_id
    JOIN dbo.users    u ON u.user_id    = s.student_id
    WHERE o.business_id = @business_id
      AND CAST(r.redeemed_at AS DATE) BETWEEN @from_date AND @to_date
    GROUP BY u.full_name, s.membership_no
    HAVING COUNT(*) >= 2
    ORDER BY uses DESC;
END;
GO

/* ---------------------------------------------------------------------
   5) sp_admin_dashboard – أرقام لوحة المدير
   --------------------------------------------------------------------- */
CREATE OR ALTER PROCEDURE dbo.sp_admin_dashboard
AS
BEGIN
    SET NOCOUNT ON;

    -- 1) أرقام سريعة (Subqueries في SELECT)
    SELECT
        (SELECT COUNT(*) FROM dbo.students)                                   AS students,
        (SELECT COUNT(*) FROM dbo.students   WHERE status = 'pending')         AS pending_students,
        (SELECT COUNT(*) FROM dbo.businesses WHERE status = 'approved')        AS businesses,
        (SELECT COUNT(*) FROM dbo.businesses WHERE status = 'pending')         AS pending_businesses,
        (SELECT COUNT(*) FROM dbo.vw_active_offers)                            AS active_offers,
        (SELECT COUNT(*) FROM dbo.redemptions)                                 AS redemptions,
        (SELECT COUNT(*) FROM dbo.students WHERE face_descriptor IS NOT NULL)  AS face_enrolled;

    -- 2) الاستخدامات حسب التصنيف (للرسم البياني)
    SELECT c.name_ar AS category_ar, c.name_en AS category_en, COUNT(r.redemption_id) AS uses
    FROM dbo.categories c
    LEFT JOIN dbo.businesses  b ON b.category_id = c.category_id
    LEFT JOIN dbo.offers      o ON o.business_id = b.business_id
    LEFT JOIN dbo.redemptions r ON r.offer_id    = o.offer_id
    GROUP BY c.name_ar, c.name_en
    ORDER BY uses DESC;

    -- 3) الطلاب حسب الجامعة
    SELECT un.name_ar AS university_ar, un.name_en AS university_en, COUNT(s.student_id) AS students
    FROM dbo.universities un
    LEFT JOIN dbo.students s ON s.university_id = un.university_id
    GROUP BY un.name_ar, un.name_en
    ORDER BY students DESC;

    -- 4) آخر 6 عمليات في السجل
    SELECT TOP (6) * FROM dbo.vw_audit_log ORDER BY log_id DESC;
END;
GO

/* ---------------------------------------------------------------------
   6) sp_find_student_card – يبحث صاحب المتجر عن طالب برقم العضوية
   يرجع فقط بيانات لازمة للتحقق (بدون الإيميل والهاتف – خصوصية)
   --------------------------------------------------------------------- */
CREATE OR ALTER PROCEDURE dbo.sp_find_student_card
    @membership_no  CHAR(12)
AS
BEGIN
    SET NOCOUNT ON;

    SELECT student_id, full_name, membership_no, university_ar, university_en,
           major, photo_path, student_status, account_status, points, level, has_face
    FROM dbo.vw_student_cards
    WHERE membership_no = @membership_no;
END;
GO

/* ---------------------------------------------------------------------
   7) sp_face_gallery – بصمات الوجوه للطلاب المفعّلين فقط
   يستخدمها السيرفر (PHP) لمقارنة وجه أمام الكاميرا بكل البصمات (1:N)
   --------------------------------------------------------------------- */
CREATE OR ALTER PROCEDURE dbo.sp_face_gallery
AS
BEGIN
    SET NOCOUNT ON;

    SELECT s.student_id, s.membership_no, u.full_name, s.face_descriptor
    FROM dbo.students s
    JOIN dbo.users u ON u.user_id = s.student_id
    WHERE s.face_descriptor IS NOT NULL
      AND s.status = 'active'
      AND u.status = 'active';
END;
GO

/* ---------------------------------------------------------------------
   8) sp_audit_search – البحث في سجل العمليات مع تقسيم صفحات (OFFSET / FETCH)
   --------------------------------------------------------------------- */
CREATE OR ALTER PROCEDURE dbo.sp_audit_search
    @table_name  VARCHAR(30) = NULL,
    @action      VARCHAR(30) = NULL,
    @page        INT = 1,
    @page_size   INT = 20
AS
BEGIN
    SET NOCOUNT ON;

    SELECT log_id, created_at, action, table_name, record_id, details, user_name, user_role,
           COUNT(*) OVER () AS total_rows          -- Window function: العدد الكلي بدون استعلام ثاني
    FROM dbo.vw_audit_log
    WHERE (@table_name IS NULL OR table_name = @table_name)
      AND (@action     IS NULL OR action     = @action)
    ORDER BY log_id DESC
    OFFSET (@page - 1) * @page_size ROWS
    FETCH NEXT @page_size ROWS ONLY;
END;
GO

PRINT N'[OK] 06 - DQL procedures created';
GO
