/* =====================================================================
   UniCard Pro – Database Programming (410426)
   الملف 10: استعلامات للعرض والمناقشة  (DQL + TCL demo)
   ---------------------------------------------------------------------
   ملف للشرح أمام الدكتور: كل استعلام مرقم ومعه تعليق يوضح المفهوم.
   شغّل أي جزء منه لوحده في SSMS (حدد السطور ثم F5).
   لا يغيّر أي بيانات (التجارب على التعديل تنتهي بـ ROLLBACK).
   ===================================================================== */

USE unicardpro_db;
GO

/* ===================== 1) استعلامات بسيطة ===================== */

-- 1.1 SELECT + WHERE + ORDER BY: العروض التي خصمها 25% فأكثر
SELECT offer_id, title_en, discount_percent, end_date
FROM dbo.offers
WHERE discount_percent >= 25
ORDER BY discount_percent DESC;

-- 1.2 LIKE + BETWEEN: الطلاب الذين انضموا في آخر 45 يوماً واسمهم يبدأ بحرف "س"
SELECT u.full_name, s.membership_no, s.joined_at
FROM dbo.students s
JOIN dbo.users u ON u.user_id = s.student_id
WHERE u.full_name LIKE N'س%'
   OR s.joined_at BETWEEN DATEADD(DAY, -45, CAST(SYSDATETIME() AS DATE)) AND CAST(SYSDATETIME() AS DATE);

/* ===================== 2) أنواع الـ JOIN ===================== */

-- 2.1 INNER JOIN (4 جداول): من استخدم ماذا وأين
SELECT u.full_name, o.title_en, b.name AS business, r.redeemed_at
FROM dbo.redemptions r
INNER JOIN dbo.students   s ON s.student_id  = r.student_id
INNER JOIN dbo.users      u ON u.user_id     = s.student_id
INNER JOIN dbo.offers     o ON o.offer_id    = r.offer_id
INNER JOIN dbo.businesses b ON b.business_id = o.business_id
ORDER BY r.redeemed_at DESC;

-- 2.2 LEFT JOIN: كل العروض حتى التي لم يستخدمها أحد (uses = 0)
SELECT o.offer_id, o.title_en, COUNT(r.redemption_id) AS uses
FROM dbo.offers o
LEFT JOIN dbo.redemptions r ON r.offer_id = o.offer_id
GROUP BY o.offer_id, o.title_en
ORDER BY uses;

-- 2.3 RIGHT JOIN: كل الجامعات حتى لو ما فيها طلاب
SELECT un.name_en, COUNT(s.student_id) AS students
FROM dbo.students s
RIGHT JOIN dbo.universities un ON un.university_id = s.university_id
GROUP BY un.name_en;

-- 2.4 SELF JOIN: طلاب من نفس الجامعة (أزواج)
SELECT u1.full_name AS student_1, u2.full_name AS student_2, s1.university_id
FROM dbo.students s1
JOIN dbo.students s2 ON s2.university_id = s1.university_id AND s2.student_id > s1.student_id
JOIN dbo.users u1 ON u1.user_id = s1.student_id
JOIN dbo.users u2 ON u2.user_id = s2.student_id;

/* ===================== 3) التجميع GROUP BY / HAVING ===================== */

-- 3.1 مجموع ومتوسط النقاط لكل طالب، فقط من له أكثر من 50 نقطة
SELECT s.membership_no,
       COUNT(*)              AS uses,
       SUM(r.points_earned)  AS total_points,
       AVG(r.points_earned)  AS avg_points
FROM dbo.redemptions r
JOIN dbo.students s ON s.student_id = r.student_id
GROUP BY s.membership_no
HAVING SUM(r.points_earned) > 50
ORDER BY total_points DESC;

/* ===================== 4) الاستعلامات الفرعية (Subqueries) ===================== */

-- 4.1 Subquery في WHERE: العروض التي خصمها أعلى من متوسط كل العروض
SELECT title_en, discount_percent
FROM dbo.offers
WHERE discount_percent > (SELECT AVG(discount_percent) FROM dbo.offers);

-- 4.2 IN: الطلاب الذين استخدموا عروض المقاهي
SELECT full_name FROM dbo.users
WHERE user_id IN (
    SELECT r.student_id FROM dbo.redemptions r
    JOIN dbo.offers o ON o.offer_id = r.offer_id
    JOIN dbo.businesses b ON b.business_id = o.business_id
    WHERE b.category_id = 1
);

-- 4.3 NOT EXISTS (Correlated subquery): الطلاب المفعّلون الذين لم يستخدموا أي عرض
SELECT u.full_name, s.membership_no
FROM dbo.students s
JOIN dbo.users u ON u.user_id = s.student_id
WHERE NOT EXISTS (SELECT 1 FROM dbo.redemptions r WHERE r.student_id = s.student_id);

-- 4.4 Subquery في FROM (Derived table): أفضل متجر من حيث عدد الاستخدامات
SELECT TOP (1) t.name, t.uses
FROM (
    SELECT b.name, COUNT(r.redemption_id) AS uses
    FROM dbo.businesses b
    LEFT JOIN dbo.offers o ON o.business_id = b.business_id
    LEFT JOIN dbo.redemptions r ON r.offer_id = o.offer_id
    GROUP BY b.name
) AS t
ORDER BY t.uses DESC;

/* ===================== 5) عمليات المجموعات (Set operations) ===================== */

-- 5.1 UNION: كل المدن (من المتاجر والجامعات) بدون تكرار
SELECT city FROM dbo.businesses
UNION
SELECT city FROM dbo.universities;

-- 5.2 INTERSECT: مدن فيها جامعة ومتجر معاً
SELECT city FROM dbo.businesses
INTERSECT
SELECT city FROM dbo.universities;

-- 5.3 EXCEPT: مدن فيها متاجر وليس فيها جامعة
SELECT city FROM dbo.businesses
EXCEPT
SELECT city FROM dbo.universities;

/* ===================== 6) CTE و Window functions ===================== */

-- 6.1 CTE + RANK(): ترتيب الطلاب حسب النقاط
WITH points AS (
    SELECT student_id, SUM(points_earned) AS total
    FROM dbo.redemptions
    GROUP BY student_id
)
SELECT u.full_name, p.total,
       RANK() OVER (ORDER BY p.total DESC) AS rank_no,
       dbo.fn_level_from_points(p.total)   AS level
FROM points p
JOIN dbo.users u ON u.user_id = p.student_id;

-- 6.2 مجموع تراكمي للنقاط لكل طالب عبر الزمن
SELECT student_id, redeemed_at, points_earned,
       SUM(points_earned) OVER (PARTITION BY student_id ORDER BY redeemed_at) AS running_total
FROM dbo.redemptions
ORDER BY student_id, redeemed_at;

/* ===================== 7) الدوال والـ Views والإجراءات ===================== */

SELECT dbo.fn_student_points(2)                              AS sara_points,
       dbo.fn_level_from_points(dbo.fn_student_points(2))    AS sara_level,
       dbo.fn_student_offer_uses(2, 1)                       AS sara_used_offer_1,
       dbo.fn_offer_is_available(9)                          AS paused_offer_available;

SELECT * FROM dbo.fn_student_history(2) ORDER BY redeemed_at DESC;
SELECT * FROM dbo.vw_active_offers;
SELECT * FROM dbo.vw_student_cards;
SELECT * FROM dbo.vw_business_stats;

EXEC dbo.sp_search_offers @q = N'print', @sort = 'discount';
EXEC dbo.sp_student_dashboard @student_id = 2;
DECLARE @from DATE = DATEADD(DAY, -30, CAST(SYSDATETIME() AS DATE)), @to DATE = CAST(SYSDATETIME() AS DATE);
EXEC dbo.sp_business_report @owner_id = 8, @business_id = 1, @from_date = @from, @to_date = @to;
GO

/* ===================== 8) TCL: Transactions ===================== */

-- 8.1 BEGIN / SAVE / ROLLBACK TO SAVEPOINT / ROLLBACK
BEGIN TRANSACTION;
    UPDATE dbo.offers SET discount_percent = 99 WHERE offer_id = 1;    -- تعديل 1
    SAVE TRANSACTION before_second_change;                              -- نقطة حفظ
    UPDATE dbo.offers SET discount_percent = 1 WHERE offer_id = 2;     -- تعديل 2
    ROLLBACK TRANSACTION before_second_change;                          -- نلغي التعديل 2 فقط
    SELECT offer_id, discount_percent FROM dbo.offers WHERE offer_id IN (1, 2);   -- 99 و القيمة الأصلية
ROLLBACK TRANSACTION;                                                   -- نلغي كل شيء
SELECT offer_id, discount_percent FROM dbo.offers WHERE offer_id IN (1, 2);       -- رجعت كما كانت
GO

-- 8.2 خطأ متوقع داخل TRY/CATCH: الـ Trigger يمنع حذف عرض مستخدم
BEGIN TRY
    BEGIN TRANSACTION;
        DELETE FROM dbo.offers WHERE offer_id = 1;
    COMMIT;
END TRY
BEGIN CATCH
    IF @@TRANCOUNT > 0 ROLLBACK;
    SELECT ERROR_NUMBER() AS error_number, ERROR_MESSAGE() AS error_message;   -- 50012
END CATCH;
GO

/* ===================== 9) سجل العمليات (من الـ Triggers) ===================== */
SELECT TOP (15) * FROM dbo.vw_audit_log ORDER BY log_id DESC;
GO
