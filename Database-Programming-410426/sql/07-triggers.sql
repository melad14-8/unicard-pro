/* =====================================================================
   UniCard Pro – Database Programming (410426)
   الملف 07: المشغّلات  (Triggers)
   ---------------------------------------------------------------------
   Trigger = كود يعمل تلقائياً عند INSERT أو UPDATE أو DELETE على جدول.
   داخل الـ Trigger يوجد جدولان مؤقتان:
     inserted → الصفوف الجديدة (بعد الإضافة أو التعديل)
     deleted  → الصفوف القديمة (قبل التعديل أو الحذف)

   من قام بالعملية؟ الموقع يكتب رقم المستخدم في SESSION_CONTEXT عند الاتصال،
   والـ Trigger يقرأه:  CAST(SESSION_CONTEXT(N'user_id') AS INT)

   المشغّلات:
     1) trg_offers_audit           AFTER INSERT, UPDATE, DELETE على offers  → سجل
     2) trg_offers_protect_delete  INSTEAD OF DELETE على offers             → يمنع حذف عرض مستخدم
     3) trg_redemptions_audit      AFTER INSERT على redemptions             → سجل
     4) trg_businesses_audit       AFTER INSERT, UPDATE على businesses       → سجل تغيير الحالة
     5) trg_students_audit         AFTER UPDATE على students                 → سجل تفعيل/بصمة وجه
     6) trg_users_audit            AFTER INSERT, UPDATE على users            → تسجيل جديد / حظر / قفل
     7) trg_audit_log_readonly     INSTEAD OF UPDATE, DELETE على audit_log  → السجل لا يُعدّل ولا يُحذف
   ===================================================================== */

USE unicardpro_db;
GO

/* ---------------------------------------------------------------------
   1) سجل العروض: إضافة / تعديل / حذف
   --------------------------------------------------------------------- */
CREATE OR ALTER TRIGGER dbo.trg_offers_audit
ON dbo.offers
AFTER INSERT, UPDATE, DELETE
AS
BEGIN
    SET NOCOUNT ON;
    DECLARE @actor INT = CAST(SESSION_CONTEXT(N'user_id') AS INT);

    -- INSERT: صفوف في inserted فقط
    INSERT INTO dbo.audit_log (user_id, action, table_name, record_id, details)
    SELECT @actor, 'INSERT', 'offers', i.offer_id,
           N'New offer: ' + i.title_en + N' (' + CAST(i.discount_percent AS NVARCHAR(3)) + N'%)'
    FROM inserted i
    WHERE NOT EXISTS (SELECT 1 FROM deleted);

    -- UPDATE: صفوف في الجدولين
    INSERT INTO dbo.audit_log (user_id, action, table_name, record_id, details)
    SELECT @actor, 'UPDATE', 'offers', i.offer_id,
           N'Offer updated: ' + i.title_en
           + CASE WHEN d.discount_percent <> i.discount_percent
                  THEN N' | discount ' + CAST(d.discount_percent AS NVARCHAR(3)) + N'% -> ' + CAST(i.discount_percent AS NVARCHAR(3)) + N'%'
                  ELSE N'' END
           + CASE WHEN d.status <> i.status
                  THEN N' | status ' + d.status + N' -> ' + i.status
                  ELSE N'' END
    FROM inserted i
    JOIN deleted d ON d.offer_id = i.offer_id;

    -- DELETE: صفوف في deleted فقط
    INSERT INTO dbo.audit_log (user_id, action, table_name, record_id, details)
    SELECT @actor, 'DELETE', 'offers', d.offer_id, N'Offer deleted: ' + d.title_en
    FROM deleted d
    WHERE NOT EXISTS (SELECT 1 FROM inserted);
END;
GO

/* ---------------------------------------------------------------------
   2) حماية: لا يُحذف عرض استخدمه طلاب (حفاظاً على تاريخ النقاط)
   INSTEAD OF: الـ Trigger يعمل بدل أمر DELETE نفسه، فيقرر هل يحذف أم يرفض.
   الحل البديل لصاحب المتجر: إيقاف العرض (status = paused).
   --------------------------------------------------------------------- */
CREATE OR ALTER TRIGGER dbo.trg_offers_protect_delete
ON dbo.offers
INSTEAD OF DELETE
AS
BEGIN
    SET NOCOUNT ON;

    IF EXISTS (SELECT 1 FROM deleted d JOIN dbo.redemptions r ON r.offer_id = d.offer_id)
    BEGIN
        THROW 50012, 'Offer has redemptions and cannot be deleted. Pause it instead.', 1;
    END

    DELETE o
    FROM dbo.offers o
    JOIN deleted d ON d.offer_id = o.offer_id;      -- الحذف الفعلي (يشغّل trg_offers_audit)
END;
GO

/* ---------------------------------------------------------------------
   3) سجل استخدام العروض
   --------------------------------------------------------------------- */
CREATE OR ALTER TRIGGER dbo.trg_redemptions_audit
ON dbo.redemptions
AFTER INSERT
AS
BEGIN
    SET NOCOUNT ON;

    INSERT INTO dbo.audit_log (user_id, action, table_name, record_id, details)
    SELECT CAST(SESSION_CONTEXT(N'user_id') AS INT), 'REDEEM', 'redemptions', i.redemption_id,
           N'Student ' + s.membership_no + N' used offer #' + CAST(i.offer_id AS NVARCHAR(10))
           + N' (+' + CAST(i.points_earned AS NVARCHAR(5)) + N' pts, ' + i.verify_method + N')'
    FROM inserted i
    JOIN dbo.students s ON s.student_id = i.student_id;
END;
GO

/* ---------------------------------------------------------------------
   4) سجل المتاجر: متجر جديد أو تغيير حالته (اعتماد / إيقاف)
   UPDATE(status): هل تغيّر هذا العمود بالذات؟
   --------------------------------------------------------------------- */
CREATE OR ALTER TRIGGER dbo.trg_businesses_audit
ON dbo.businesses
AFTER INSERT, UPDATE
AS
BEGIN
    SET NOCOUNT ON;
    DECLARE @actor INT = CAST(SESSION_CONTEXT(N'user_id') AS INT);

    IF NOT EXISTS (SELECT 1 FROM deleted)
    BEGIN
        INSERT INTO dbo.audit_log (user_id, action, table_name, record_id, details)
        SELECT @actor, 'INSERT', 'businesses', business_id, N'New business: ' + name
        FROM inserted;
        RETURN;
    END

    IF UPDATE(status)
        INSERT INTO dbo.audit_log (user_id, action, table_name, record_id, details)
        SELECT @actor, 'STATUS', 'businesses', i.business_id,
               i.name + N': ' + d.status + N' -> ' + i.status
        FROM inserted i
        JOIN deleted d ON d.business_id = i.business_id
        WHERE d.status <> i.status;
    ELSE
        INSERT INTO dbo.audit_log (user_id, action, table_name, record_id, details)
        SELECT @actor, 'UPDATE', 'businesses', business_id, N'Business info updated: ' + name
        FROM inserted;
END;
GO

/* ---------------------------------------------------------------------
   5) سجل الطلاب: تغيير الحالة أو تسجيل/حذف بصمة الوجه
   --------------------------------------------------------------------- */
CREATE OR ALTER TRIGGER dbo.trg_students_audit
ON dbo.students
AFTER UPDATE
AS
BEGIN
    SET NOCOUNT ON;
    DECLARE @actor INT = CAST(SESSION_CONTEXT(N'user_id') AS INT);

    INSERT INTO dbo.audit_log (user_id, action, table_name, record_id, details)
    SELECT @actor, 'STATUS', 'students', i.student_id,
           i.membership_no + N': ' + d.status + N' -> ' + i.status
    FROM inserted i
    JOIN deleted d ON d.student_id = i.student_id
    WHERE d.status <> i.status;

    INSERT INTO dbo.audit_log (user_id, action, table_name, record_id, details)
    SELECT @actor, CASE WHEN i.face_descriptor IS NULL THEN 'FACE_DEL' ELSE 'FACE_ENROLL' END,
           'students', i.student_id,
           i.membership_no + CASE WHEN i.face_descriptor IS NULL
                                  THEN N': face data removed'
                                  ELSE N': face enrolled with ' + CAST(i.face_samples AS NVARCHAR(3)) + N' samples' END
    FROM inserted i
    JOIN deleted d ON d.student_id = i.student_id
    WHERE ISNULL(d.face_descriptor, N'') <> ISNULL(i.face_descriptor, N'');
END;
GO

/* ---------------------------------------------------------------------
   6) سجل الحسابات: تسجيل جديد / حظر / قفل بسبب محاولات خاطئة
   --------------------------------------------------------------------- */
CREATE OR ALTER TRIGGER dbo.trg_users_audit
ON dbo.users
AFTER INSERT, UPDATE
AS
BEGIN
    SET NOCOUNT ON;
    DECLARE @actor INT = CAST(SESSION_CONTEXT(N'user_id') AS INT);

    -- حساب جديد (المستخدم نفسه هو من سجّل)
    INSERT INTO dbo.audit_log (user_id, action, table_name, record_id, details)
    SELECT ISNULL(@actor, i.user_id), 'REGISTER', 'users', i.user_id,
           N'New ' + i.role + N' account: ' + i.email
    FROM inserted i
    WHERE NOT EXISTS (SELECT 1 FROM deleted);

    -- حظر أو فك حظر
    INSERT INTO dbo.audit_log (user_id, action, table_name, record_id, details)
    SELECT @actor, 'STATUS', 'users', i.user_id, i.email + N': ' + d.status + N' -> ' + i.status
    FROM inserted i
    JOIN deleted d ON d.user_id = i.user_id
    WHERE d.status <> i.status;

    -- قفل مؤقت بعد محاولات دخول خاطئة
    INSERT INTO dbo.audit_log (user_id, action, table_name, record_id, details)
    SELECT i.user_id, 'LOGIN_LOCK', 'users', i.user_id,
           i.email + N': locked until ' + CONVERT(NVARCHAR(19), i.locked_until, 120)
    FROM inserted i
    JOIN deleted d ON d.user_id = i.user_id
    WHERE i.locked_until IS NOT NULL
      AND (d.locked_until IS NULL OR d.locked_until <> i.locked_until);
END;
GO

/* ---------------------------------------------------------------------
   7) السجل للقراءة فقط: لا أحد يعدّل أو يحذف من audit_log (حتى المدير)
   --------------------------------------------------------------------- */
CREATE OR ALTER TRIGGER dbo.trg_audit_log_readonly
ON dbo.audit_log
INSTEAD OF UPDATE, DELETE
AS
BEGIN
    SET NOCOUNT ON;
    THROW 50050, 'Audit log is read-only', 1;
END;
GO

PRINT N'[OK] 07 - 7 triggers created';
GO
