/* =====================================================================
   UniCard Pro – Database Programming (410426)
   الملف 03: الدوال  (Functions)
   ---------------------------------------------------------------------
   نوعان من الدوال:
     - Scalar function       : ترجع قيمة واحدة (رقم أو نص)
     - Table-valued function : ترجع جدولاً يمكن استخدامه بعد FROM
   الدوال لا تعدّل البيانات أبداً (قراءة فقط)، لذلك نستخدمها داخل SELECT والـ Views.
   ===================================================================== */

USE unicardpro_db;
GO

/* ---------------------------------------------------------------------
   1) fn_student_points – مجموع نقاط الطالب (Derived attribute: points)
   مثال:  SELECT dbo.fn_student_points(2);
   --------------------------------------------------------------------- */
CREATE OR ALTER FUNCTION dbo.fn_student_points (@student_id INT)
RETURNS INT
AS
BEGIN
    DECLARE @total INT;

    SELECT @total = ISNULL(SUM(points_earned), 0)
    FROM dbo.redemptions
    WHERE student_id = @student_id;

    RETURN @total;
END;
GO

/* ---------------------------------------------------------------------
   2) fn_level_from_points – مستوى الطالب حسب نقاطه (Derived attribute: level)
      أقل من 100  → Bronze
      100 – 299   → Silver
      300 فأكثر   → Gold
   مثال:  SELECT dbo.fn_level_from_points(dbo.fn_student_points(2));
   --------------------------------------------------------------------- */
CREATE OR ALTER FUNCTION dbo.fn_level_from_points (@points INT)
RETURNS VARCHAR(10)
AS
BEGIN
    RETURN CASE
        WHEN @points >= 300 THEN 'Gold'
        WHEN @points >= 100 THEN 'Silver'
        ELSE 'Bronze'
    END;
END;
GO

/* ---------------------------------------------------------------------
   3) fn_student_offer_uses – كم مرة استخدم الطالب هذا العرض
   يُستخدم داخل sp_redeem_offer للتأكد من عدم تجاوز max_uses_per_student
   --------------------------------------------------------------------- */
CREATE OR ALTER FUNCTION dbo.fn_student_offer_uses (@student_id INT, @offer_id INT)
RETURNS INT
AS
BEGIN
    RETURN (
        SELECT COUNT(*)
        FROM dbo.redemptions
        WHERE student_id = @student_id
          AND offer_id   = @offer_id
    );
END;
GO

/* ---------------------------------------------------------------------
   4) fn_offer_is_available – هل العرض متاح اليوم؟ (1 = نعم، 0 = لا)
   الشروط: العرض active + اليوم بين تاريخ البداية والنهاية + المتجر approved
   --------------------------------------------------------------------- */
CREATE OR ALTER FUNCTION dbo.fn_offer_is_available (@offer_id INT)
RETURNS BIT
AS
BEGIN
    DECLARE @today DATE = CAST(SYSDATETIME() AS DATE);

    IF EXISTS (
        SELECT 1
        FROM dbo.offers o
        JOIN dbo.businesses b ON b.business_id = o.business_id
        WHERE o.offer_id = @offer_id
          AND o.status   = 'active'
          AND b.status   = 'approved'
          AND @today BETWEEN o.start_date AND o.end_date
    )
        RETURN 1;

    RETURN 0;
END;
GO

/* ---------------------------------------------------------------------
   5) fn_student_history – سجل استخدامات الطالب (Inline Table-valued function)
   مثال:  SELECT * FROM dbo.fn_student_history(2) ORDER BY redeemed_at DESC;
   --------------------------------------------------------------------- */
CREATE OR ALTER FUNCTION dbo.fn_student_history (@student_id INT)
RETURNS TABLE
AS
RETURN (
    SELECT r.redemption_id,
           r.redeemed_at,
           r.points_earned,
           r.verify_method,
           o.offer_id,
           o.title_ar,
           o.title_en,
           o.discount_percent,
           b.business_id,
           b.name AS business_name,
           c.name_ar AS category_ar,
           c.name_en AS category_en,
           c.icon    AS category_icon
    FROM dbo.redemptions r
    JOIN dbo.offers      o ON o.offer_id    = r.offer_id
    JOIN dbo.businesses  b ON b.business_id = o.business_id
    JOIN dbo.categories  c ON c.category_id = b.category_id
    WHERE r.student_id = @student_id
);
GO

PRINT N'[OK] 03 - 5 functions created';
GO
