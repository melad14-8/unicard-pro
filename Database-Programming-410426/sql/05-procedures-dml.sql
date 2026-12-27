/* =====================================================================
   UniCard Pro – Database Programming (410426)
   الملف 05: إجراءات تعديل البيانات  (Stored Procedures – DML + TCL)
   ---------------------------------------------------------------------
   كل عمليات الإضافة والتعديل والحذف في الموقع تمر من هنا فقط
   (المستخدم الخاص بالموقع ممنوع من INSERT/UPDATE/DELETE المباشر – الملف 08).

   الأقسام:
     A) التسجيل (Transactions على جدولين)     sp_register_student / sp_register_owner
     B) العروض   insert / update / delete      sp_offer_insert / sp_offer_update / sp_offer_delete
     C) التصنيفات insert / update / delete     sp_category_*
     D) الجامعات  insert / update / delete     sp_university_*
     E) إدارة الحالات (المدير)                 sp_student_set_status / sp_business_set_status / sp_user_set_status
     F) الطالب: الملف الشخصي والصورة والوجه   sp_student_update_profile / sp_student_set_photo / sp_student_save_face
     G) المتجر: تعديل البيانات                  sp_business_update
     H) العملية الأساسية: استخدام عرض          sp_redeem_offer  (Transaction + فحوصات)
     I) تسجيل الدخول                            sp_login_failed / sp_login_success

   أخطاء المشروع: THROW برقم 500xx، والموقع يترجم كل رقم إلى رسالة عربي/إنجليزي.
   TCL المستخدم: BEGIN TRAN / COMMIT / ROLLBACK + TRY...CATCH + XACT_ABORT
   ===================================================================== */

USE unicardpro_db;
GO

/* =====================================================================
   A) التسجيل
   ===================================================================== */

/* ---------------------------------------------------------------------
   sp_register_student – إنشاء حساب طالب
   جدولان (users + students) داخل Transaction واحدة:
   إما ينجح الاثنان معاً أو يُلغى كل شيء (Atomicity).
   رقم العضوية يُولَّد تلقائياً: UC-سنة-تسلسل  (مثل UC-2026-0007)
   --------------------------------------------------------------------- */
CREATE OR ALTER PROCEDURE dbo.sp_register_student
    @full_name       NVARCHAR(100),
    @email           NVARCHAR(150),
    @phone           VARCHAR(20),
    @password_hash   VARCHAR(255),
    @university_id   INT,
    @student_number  VARCHAR(20),
    @major           NVARCHAR(100),
    @preferred_lang  CHAR(2) = 'ar'
AS
BEGIN
    SET NOCOUNT ON;
    SET XACT_ABORT ON;          -- أي خطأ يلغي الـ Transaction تلقائياً

    -- فحوصات قبل البدء (رسائل واضحة بدل خطأ UNIQUE العام)
    IF EXISTS (SELECT 1 FROM dbo.users WHERE email = @email)
        THROW 50001, 'Email already registered', 1;

    IF NOT EXISTS (SELECT 1 FROM dbo.universities WHERE university_id = @university_id)
        THROW 50003, 'University not found', 1;

    IF EXISTS (SELECT 1 FROM dbo.students WHERE university_id = @university_id AND student_number = @student_number)
        THROW 50002, 'Student number already registered', 1;

    BEGIN TRY
        BEGIN TRANSACTION;

            -- 1) الحساب
            INSERT INTO dbo.users (full_name, email, phone, password_hash, role, preferred_lang)
            VALUES (@full_name, @email, NULLIF(@phone, ''), @password_hash, 'student', @preferred_lang);

            DECLARE @user_id INT = SCOPE_IDENTITY();

            -- 2) رقم العضوية التالي لهذه السنة
            --    UPDLOCK + HOLDLOCK: يمنع طالبين يسجلان بنفس اللحظة من أخذ نفس الرقم
            DECLARE @year CHAR(4) = CAST(YEAR(SYSDATETIME()) AS CHAR(4));
            DECLARE @next INT;

            SELECT @next = ISNULL(MAX(CAST(RIGHT(membership_no, 4) AS INT)), 0) + 1
            FROM dbo.students WITH (UPDLOCK, HOLDLOCK)
            WHERE membership_no LIKE 'UC-' + @year + '-%';

            DECLARE @membership_no CHAR(12) = 'UC-' + @year + '-' + RIGHT('0000' + CAST(@next AS VARCHAR(4)), 4);

            -- 3) بيانات الطالب (الحالة pending حتى يفعّلها المدير)
            INSERT INTO dbo.students (student_id, university_id, student_number, major, membership_no)
            VALUES (@user_id, @university_id, @student_number, @major, @membership_no);

        COMMIT TRANSACTION;

        SELECT @user_id AS user_id, @membership_no AS membership_no;
    END TRY
    BEGIN CATCH
        IF @@TRANCOUNT > 0 ROLLBACK TRANSACTION;
        THROW;                  -- نعيد نفس الخطأ للموقع
    END CATCH
END;
GO

/* ---------------------------------------------------------------------
   sp_register_owner – إنشاء حساب صاحب متجر + المتجر نفسه (Transaction)
   المتجر يبدأ pending حتى يعتمده المدير.
   --------------------------------------------------------------------- */
CREATE OR ALTER PROCEDURE dbo.sp_register_owner
    @full_name       NVARCHAR(100),
    @email           NVARCHAR(150),
    @phone           VARCHAR(20),
    @password_hash   VARCHAR(255),
    @business_name   NVARCHAR(120),
    @category_id     INT,
    @city            NVARCHAR(60),
    @address         NVARCHAR(200),
    @preferred_lang  CHAR(2) = 'ar'
AS
BEGIN
    SET NOCOUNT ON;
    SET XACT_ABORT ON;

    IF EXISTS (SELECT 1 FROM dbo.users WHERE email = @email)
        THROW 50001, 'Email already registered', 1;

    IF NOT EXISTS (SELECT 1 FROM dbo.categories WHERE category_id = @category_id)
        THROW 50004, 'Category not found', 1;

    BEGIN TRY
        BEGIN TRANSACTION;

            INSERT INTO dbo.users (full_name, email, phone, password_hash, role, preferred_lang)
            VALUES (@full_name, @email, NULLIF(@phone, ''), @password_hash, 'owner', @preferred_lang);

            DECLARE @user_id INT = SCOPE_IDENTITY();

            INSERT INTO dbo.businesses (owner_id, category_id, name, city, address, phone)
            VALUES (@user_id, @category_id, @business_name, @city, NULLIF(@address, ''), NULLIF(@phone, ''));

            DECLARE @business_id INT = SCOPE_IDENTITY();

        COMMIT TRANSACTION;

        SELECT @user_id AS user_id, @business_id AS business_id;
    END TRY
    BEGIN CATCH
        IF @@TRANCOUNT > 0 ROLLBACK TRANSACTION;
        THROW;
    END CATCH
END;
GO

/* =====================================================================
   B) العروض – Insert / Update / Delete
   @owner_id: صاحب المتجر الحالي (من الجلسة) → لا يستطيع تعديل عروض متجر غيره
   ===================================================================== */

CREATE OR ALTER PROCEDURE dbo.sp_offer_insert
    @owner_id              INT,
    @business_id           INT,
    @title_ar              NVARCHAR(150),
    @title_en              NVARCHAR(150),
    @description           NVARCHAR(500),
    @discount_percent      TINYINT,
    @points                SMALLINT,
    @start_date            DATE,
    @end_date              DATE,
    @max_uses_per_student  TINYINT
AS
BEGIN
    SET NOCOUNT ON;

    -- المتجر يجب أن يكون لنفس المالك
    IF NOT EXISTS (SELECT 1 FROM dbo.businesses WHERE business_id = @business_id AND owner_id = @owner_id)
        THROW 50011, 'Business not found', 1;

    IF @end_date < @start_date
        THROW 50013, 'End date before start date', 1;

    INSERT INTO dbo.offers (business_id, title_ar, title_en, description, discount_percent,
                            points, start_date, end_date, max_uses_per_student)
    VALUES (@business_id, @title_ar, @title_en, NULLIF(@description, N''), @discount_percent,
            @points, @start_date, @end_date, @max_uses_per_student);

    SELECT CAST(SCOPE_IDENTITY() AS INT) AS offer_id;
END;
GO

CREATE OR ALTER PROCEDURE dbo.sp_offer_update
    @owner_id              INT,
    @offer_id              INT,
    @title_ar              NVARCHAR(150),
    @title_en              NVARCHAR(150),
    @description           NVARCHAR(500),
    @discount_percent      TINYINT,
    @points                SMALLINT,
    @start_date            DATE,
    @end_date              DATE,
    @max_uses_per_student  TINYINT,
    @status                VARCHAR(10)
AS
BEGIN
    SET NOCOUNT ON;

    IF NOT EXISTS (
        SELECT 1 FROM dbo.offers o
        JOIN dbo.businesses b ON b.business_id = o.business_id
        WHERE o.offer_id = @offer_id AND b.owner_id = @owner_id
    )
        THROW 50010, 'Offer not found', 1;

    IF @end_date < @start_date
        THROW 50013, 'End date before start date', 1;

    UPDATE dbo.offers
    SET title_ar             = @title_ar,
        title_en             = @title_en,
        description          = NULLIF(@description, N''),
        discount_percent     = @discount_percent,
        points               = @points,
        start_date           = @start_date,
        end_date             = @end_date,
        max_uses_per_student = @max_uses_per_student,
        status               = @status
    WHERE offer_id = @offer_id;

    SELECT @@ROWCOUNT AS affected;
END;
GO

/* الحذف: الـ Trigger trg_offers_protect_delete يمنع حذف عرض له استخدامات (الملف 07) */
CREATE OR ALTER PROCEDURE dbo.sp_offer_delete
    @owner_id  INT,
    @offer_id  INT
AS
BEGIN
    SET NOCOUNT ON;

    IF NOT EXISTS (
        SELECT 1 FROM dbo.offers o
        JOIN dbo.businesses b ON b.business_id = o.business_id
        WHERE o.offer_id = @offer_id AND b.owner_id = @owner_id
    )
        THROW 50010, 'Offer not found', 1;

    DELETE FROM dbo.offers WHERE offer_id = @offer_id;

    SELECT 1 AS deleted;
END;
GO

/* =====================================================================
   C) التصنيفات – Insert / Update / Delete  (للمدير)
   ===================================================================== */

CREATE OR ALTER PROCEDURE dbo.sp_category_insert
    @name_ar  NVARCHAR(60),
    @name_en  NVARCHAR(60),
    @icon     VARCHAR(40)
AS
BEGIN
    SET NOCOUNT ON;

    IF EXISTS (SELECT 1 FROM dbo.categories WHERE name_en = @name_en)
        THROW 50005, 'Category already exists', 1;

    INSERT INTO dbo.categories (name_ar, name_en, icon)
    VALUES (@name_ar, @name_en, ISNULL(NULLIF(@icon, ''), 'bi-tag'));

    SELECT CAST(SCOPE_IDENTITY() AS INT) AS category_id;
END;
GO

CREATE OR ALTER PROCEDURE dbo.sp_category_update
    @category_id  INT,
    @name_ar      NVARCHAR(60),
    @name_en      NVARCHAR(60),
    @icon         VARCHAR(40)
AS
BEGIN
    SET NOCOUNT ON;

    IF NOT EXISTS (SELECT 1 FROM dbo.categories WHERE category_id = @category_id)
        THROW 50004, 'Category not found', 1;

    IF EXISTS (SELECT 1 FROM dbo.categories WHERE name_en = @name_en AND category_id <> @category_id)
        THROW 50005, 'Category already exists', 1;

    UPDATE dbo.categories
    SET name_ar = @name_ar, name_en = @name_en, icon = ISNULL(NULLIF(@icon, ''), 'bi-tag')
    WHERE category_id = @category_id;

    SELECT @@ROWCOUNT AS affected;
END;
GO

CREATE OR ALTER PROCEDURE dbo.sp_category_delete
    @category_id  INT
AS
BEGIN
    SET NOCOUNT ON;

    -- لا نحذف تصنيفاً مستخدماً في متاجر (حماية التكامل المرجعي برسالة واضحة)
    IF EXISTS (SELECT 1 FROM dbo.businesses WHERE category_id = @category_id)
        THROW 50030, 'Category is used by businesses', 1;

    DELETE FROM dbo.categories WHERE category_id = @category_id;

    IF @@ROWCOUNT = 0
        THROW 50004, 'Category not found', 1;

    SELECT 1 AS deleted;
END;
GO

/* =====================================================================
   D) الجامعات – Insert / Update / Delete  (للمدير)
   ===================================================================== */

CREATE OR ALTER PROCEDURE dbo.sp_university_insert
    @name_ar  NVARCHAR(150),
    @name_en  NVARCHAR(150),
    @city     NVARCHAR(60)
AS
BEGIN
    SET NOCOUNT ON;

    IF EXISTS (SELECT 1 FROM dbo.universities WHERE name_en = @name_en)
        THROW 50006, 'University already exists', 1;

    INSERT INTO dbo.universities (name_ar, name_en, city)
    VALUES (@name_ar, @name_en, @city);

    SELECT CAST(SCOPE_IDENTITY() AS INT) AS university_id;
END;
GO

CREATE OR ALTER PROCEDURE dbo.sp_university_update
    @university_id  INT,
    @name_ar        NVARCHAR(150),
    @name_en        NVARCHAR(150),
    @city           NVARCHAR(60)
AS
BEGIN
    SET NOCOUNT ON;

    IF NOT EXISTS (SELECT 1 FROM dbo.universities WHERE university_id = @university_id)
        THROW 50003, 'University not found', 1;

    IF EXISTS (SELECT 1 FROM dbo.universities WHERE name_en = @name_en AND university_id <> @university_id)
        THROW 50006, 'University already exists', 1;

    UPDATE dbo.universities
    SET name_ar = @name_ar, name_en = @name_en, city = @city
    WHERE university_id = @university_id;

    SELECT @@ROWCOUNT AS affected;
END;
GO

CREATE OR ALTER PROCEDURE dbo.sp_university_delete
    @university_id  INT
AS
BEGIN
    SET NOCOUNT ON;

    IF EXISTS (SELECT 1 FROM dbo.students WHERE university_id = @university_id)
        THROW 50031, 'University has students', 1;

    DELETE FROM dbo.universities WHERE university_id = @university_id;

    IF @@ROWCOUNT = 0
        THROW 50003, 'University not found', 1;

    SELECT 1 AS deleted;
END;
GO

/* =====================================================================
   E) إدارة الحالات (المدير)
   ===================================================================== */

/* تفعيل / إيقاف طالب */
CREATE OR ALTER PROCEDURE dbo.sp_student_set_status
    @student_id  INT,
    @status      VARCHAR(10)
AS
BEGIN
    SET NOCOUNT ON;

    UPDATE dbo.students SET status = @status WHERE student_id = @student_id;

    IF @@ROWCOUNT = 0
        THROW 50020, 'Student not found', 1;

    SELECT 1 AS affected;
END;
GO

/* اعتماد / إيقاف متجر */
CREATE OR ALTER PROCEDURE dbo.sp_business_set_status
    @business_id  INT,
    @status       VARCHAR(10)
AS
BEGIN
    SET NOCOUNT ON;

    UPDATE dbo.businesses SET status = @status WHERE business_id = @business_id;

    IF @@ROWCOUNT = 0
        THROW 50011, 'Business not found', 1;

    SELECT 1 AS affected;
END;
GO

/* حظر / فك حظر حساب – المدير لا يستطيع حظر نفسه */
CREATE OR ALTER PROCEDURE dbo.sp_user_set_status
    @admin_id  INT,
    @user_id   INT,
    @status    VARCHAR(10)
AS
BEGIN
    SET NOCOUNT ON;

    IF @admin_id = @user_id
        THROW 50041, 'You cannot change your own account', 1;

    UPDATE dbo.users
    SET status = @status,
        failed_logins = 0,
        locked_until = NULL
    WHERE user_id = @user_id;

    IF @@ROWCOUNT = 0
        THROW 50040, 'User not found', 1;

    SELECT 1 AS affected;
END;
GO

/* =====================================================================
   F) الطالب: الملف الشخصي / الصورة / بصمة الوجه
   ===================================================================== */

/* تعديل الملف الشخصي: جدولان (users + students) داخل Transaction */
CREATE OR ALTER PROCEDURE dbo.sp_student_update_profile
    @student_id      INT,
    @full_name       NVARCHAR(100),
    @phone           VARCHAR(20),
    @major           NVARCHAR(100),
    @preferred_lang  CHAR(2)
AS
BEGIN
    SET NOCOUNT ON;
    SET XACT_ABORT ON;

    BEGIN TRY
        BEGIN TRANSACTION;

            UPDATE dbo.users
            SET full_name = @full_name, phone = NULLIF(@phone, ''), preferred_lang = @preferred_lang
            WHERE user_id = @student_id AND role = 'student';

            IF @@ROWCOUNT = 0
                THROW 50020, 'Student not found', 1;

            UPDATE dbo.students SET major = @major WHERE student_id = @student_id;

        COMMIT TRANSACTION;
        SELECT 1 AS affected;
    END TRY
    BEGIN CATCH
        IF @@TRANCOUNT > 0 ROLLBACK TRANSACTION;
        THROW;
    END CATCH
END;
GO

/* حفظ مسار صورة البطاقة (بعد تعديلها في محرر الصور) */
CREATE OR ALTER PROCEDURE dbo.sp_student_set_photo
    @student_id  INT,
    @photo_path  NVARCHAR(255)
AS
BEGIN
    SET NOCOUNT ON;

    UPDATE dbo.students SET photo_path = @photo_path WHERE student_id = @student_id;

    IF @@ROWCOUNT = 0
        THROW 50020, 'Student not found', 1;

    SELECT 1 AS affected;
END;
GO

/* حفظ بصمة الوجه بعد التدريب (128 رقماً JSON) – NULL = حذف البصمة */
CREATE OR ALTER PROCEDURE dbo.sp_student_save_face
    @student_id   INT,
    @descriptor   NVARCHAR(MAX),
    @samples      TINYINT
AS
BEGIN
    SET NOCOUNT ON;

    IF @descriptor IS NOT NULL AND ISJSON(@descriptor) = 0
        THROW 50025, 'Invalid face descriptor', 1;

    UPDATE dbo.students
    SET face_descriptor = @descriptor,
        face_samples    = CASE WHEN @descriptor IS NULL THEN 0 ELSE @samples END
    WHERE student_id = @student_id;

    IF @@ROWCOUNT = 0
        THROW 50020, 'Student not found', 1;

    SELECT 1 AS affected;
END;
GO

/* =====================================================================
   G) المتجر: تعديل البيانات (صاحب المتجر)
   ===================================================================== */
CREATE OR ALTER PROCEDURE dbo.sp_business_update
    @owner_id     INT,
    @business_id  INT,
    @name         NVARCHAR(120),
    @category_id  INT,
    @description  NVARCHAR(500),
    @city         NVARCHAR(60),
    @address      NVARCHAR(200),
    @phone        VARCHAR(20)
AS
BEGIN
    SET NOCOUNT ON;

    IF NOT EXISTS (SELECT 1 FROM dbo.businesses WHERE business_id = @business_id AND owner_id = @owner_id)
        THROW 50011, 'Business not found', 1;

    UPDATE dbo.businesses
    SET name        = @name,
        category_id = @category_id,
        description = NULLIF(@description, N''),
        city        = @city,
        address     = NULLIF(@address, N''),
        phone       = NULLIF(@phone, '')
    WHERE business_id = @business_id;

    SELECT @@ROWCOUNT AS affected;
END;
GO

/* =====================================================================
   H) sp_redeem_offer – الطالب يستخدم عرضاً في المتجر
   ---------------------------------------------------------------------
   صاحب المتجر يدخل رقم عضوية الطالب (أو يتعرف عليه بالوجه) ويختار العرض.
   الفحوصات بالترتيب:
     1) الطالب موجود؟            → 50020
     2) حساب الطالب مفعّل؟        → 50021
     3) العرض يخص متجر هذا المالك؟ → 50024
     4) العرض متاح اليوم؟         → 50022   (fn_offer_is_available)
     5) لم يتجاوز حد الاستخدام؟   → 50023   (fn_student_offer_uses)
   ثم INSERT داخل Transaction مع قفل (UPDLOCK) حتى لا يتجاوز الطالب الحد
   لو ضُغط الزر مرتين بنفس اللحظة.
   --------------------------------------------------------------------- */
CREATE OR ALTER PROCEDURE dbo.sp_redeem_offer
    @owner_id       INT,
    @membership_no  CHAR(12),
    @offer_id       INT,
    @verify_method  VARCHAR(10) = 'number',
    @face_distance  DECIMAL(4,3) = NULL
AS
BEGIN
    SET NOCOUNT ON;
    SET XACT_ABORT ON;

    DECLARE @student_id INT, @student_status VARCHAR(10), @account_status VARCHAR(10);

    SELECT @student_id     = s.student_id,
           @student_status = s.status,
           @account_status = u.status
    FROM dbo.students s
    JOIN dbo.users u ON u.user_id = s.student_id
    WHERE s.membership_no = @membership_no;

    IF @student_id IS NULL
        THROW 50020, 'Student not found', 1;

    IF @student_status <> 'active' OR @account_status <> 'active'
        THROW 50021, 'Student card is not active', 1;

    IF NOT EXISTS (
        SELECT 1 FROM dbo.offers o
        JOIN dbo.businesses b ON b.business_id = o.business_id
        WHERE o.offer_id = @offer_id AND b.owner_id = @owner_id
    )
        THROW 50024, 'Offer does not belong to your business', 1;

    IF dbo.fn_offer_is_available(@offer_id) = 0
        THROW 50022, 'Offer is not available today', 1;

    BEGIN TRY
        BEGIN TRANSACTION;

            DECLARE @max_uses TINYINT, @points SMALLINT, @used INT;

            SELECT @max_uses = max_uses_per_student, @points = points
            FROM dbo.offers WITH (UPDLOCK)
            WHERE offer_id = @offer_id;

            SET @used = dbo.fn_student_offer_uses(@student_id, @offer_id);

            IF @used >= @max_uses
                THROW 50023, 'Maximum uses reached for this offer', 1;

            INSERT INTO dbo.redemptions (student_id, offer_id, points_earned, verify_method, face_distance)
            VALUES (@student_id, @offer_id, @points, @verify_method,
                    CASE WHEN @verify_method = 'face' THEN @face_distance END);

            DECLARE @redemption_id INT = SCOPE_IDENTITY();

        COMMIT TRANSACTION;

        -- النتيجة للموقع: العملية + نقاط الطالب الجديدة ومستواه
        DECLARE @total INT = dbo.fn_student_points(@student_id);

        SELECT @redemption_id                    AS redemption_id,
               @student_id                       AS student_id,
               u.full_name,
               @points                           AS points_earned,
               @total                            AS total_points,
               dbo.fn_level_from_points(@total)  AS level,
               @used + 1                         AS uses_now,
               @max_uses                         AS max_uses
        FROM dbo.users u
        WHERE u.user_id = @student_id;
    END TRY
    BEGIN CATCH
        IF @@TRANCOUNT > 0 ROLLBACK TRANSACTION;
        THROW;
    END CATCH
END;
GO

/* =====================================================================
   I) تسجيل الدخول
   ===================================================================== */

/* محاولة خاطئة: نزيد العداد، وبعد 5 محاولات نقفل الحساب 5 دقائق */
CREATE OR ALTER PROCEDURE dbo.sp_login_failed
    @user_id       INT,
    @max_attempts  TINYINT = 5,
    @lock_minutes  INT = 5
AS
BEGIN
    SET NOCOUNT ON;

    UPDATE dbo.users
    SET failed_logins = CASE WHEN failed_logins + 1 >= @max_attempts THEN 0 ELSE failed_logins + 1 END,
        locked_until  = CASE WHEN failed_logins + 1 >= @max_attempts
                             THEN DATEADD(MINUTE, @lock_minutes, SYSDATETIME())
                             ELSE locked_until END
    WHERE user_id = @user_id;

    SELECT locked_until FROM dbo.users WHERE user_id = @user_id;
END;
GO

/* دخول صحيح: نصفّر العداد ونحفظ وقت آخر دخول */
CREATE OR ALTER PROCEDURE dbo.sp_login_success
    @user_id  INT
AS
BEGIN
    SET NOCOUNT ON;

    UPDATE dbo.users
    SET failed_logins = 0, locked_until = NULL, last_login_at = SYSDATETIME()
    WHERE user_id = @user_id;

    SELECT 1 AS ok;
END;
GO

/* تغيير لغة الواجهة المفضلة (يُحفظ مع الحساب) */
CREATE OR ALTER PROCEDURE dbo.sp_user_set_lang
    @user_id  INT,
    @lang     CHAR(2)
AS
BEGIN
    SET NOCOUNT ON;
    UPDATE dbo.users SET preferred_lang = @lang WHERE user_id = @user_id;
    SELECT @@ROWCOUNT AS affected;
END;
GO

PRINT N'[OK] 05 - DML procedures created';
GO
