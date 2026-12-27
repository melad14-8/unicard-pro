/* =====================================================================
   UniCard Pro – Database Programming (410426)
   الملف 02: الجداول وقيود السلامة  (DDL + Integrity Constraints)
   ---------------------------------------------------------------------
   8 جداول فقط:
     1) universities   الجامعات
     2) categories     تصنيفات المتاجر
     3) users          كل الحسابات (طالب / صاحب متجر / مدير)
     4) students       بيانات الطالب الإضافية  (تخصيص من users: is-a)
     5) businesses     المتاجر الشريكة
     6) offers         العروض والخصومات
     7) redemptions    استخدام الطالب لعرض (من استخدم ماذا ومتى)
     8) audit_log      سجل العمليات المهمة (تكتبه الـ Triggers)

   أنواع القيود المستخدمة (Integrity Constraints):
     - Entity integrity      : PRIMARY KEY على كل جدول
     - Referential integrity : FOREIGN KEY بين الجداول (+ ON DELETE)
     - Domain integrity      : CHECK + DEFAULT + NOT NULL + أنواع بيانات مناسبة
     - Key constraints       : UNIQUE (لا تكرار للإيميل ورقم العضوية ...)
   كل قيد له اسم واضح (PK_ / FK_ / UQ_ / CK_ / DF_) حتى تظهر رسالة مفهومة عند الخطأ.
   ===================================================================== */

USE unicardpro_db;
GO

/* ---------------------------------------------------------------------
   1) universities – الجامعات
   --------------------------------------------------------------------- */
CREATE TABLE dbo.universities (
    university_id  INT IDENTITY(1,1)  NOT NULL,
    name_ar        NVARCHAR(150)      NOT NULL,
    name_en        NVARCHAR(150)      NOT NULL,
    city           NVARCHAR(60)       NOT NULL,
    created_at     DATETIME2(0)       NOT NULL CONSTRAINT DF_universities_created DEFAULT SYSDATETIME(),

    CONSTRAINT PK_universities        PRIMARY KEY (university_id),
    CONSTRAINT UQ_universities_name   UNIQUE (name_en),
    CONSTRAINT CK_universities_names  CHECK (LEN(name_ar) >= 3 AND LEN(name_en) >= 3)
);
GO

/* ---------------------------------------------------------------------
   2) categories – تصنيفات المتاجر (مطاعم، مكتبات، ...)
   --------------------------------------------------------------------- */
CREATE TABLE dbo.categories (
    category_id  INT IDENTITY(1,1)  NOT NULL,
    name_ar      NVARCHAR(60)       NOT NULL,
    name_en      NVARCHAR(60)       NOT NULL,
    icon         VARCHAR(40)        NOT NULL CONSTRAINT DF_categories_icon DEFAULT 'bi-tag',   -- اسم أيقونة Bootstrap Icons

    CONSTRAINT PK_categories        PRIMARY KEY (category_id),
    CONSTRAINT UQ_categories_name   UNIQUE (name_en),
    CONSTRAINT CK_categories_icon   CHECK (icon LIKE 'bi-%')
);
GO

/* ---------------------------------------------------------------------
   3) users – كل الحسابات وتسجيل الدخول
   role يحدد نوع المستخدم (Specialization):
     student → له صف إضافي في students
     owner   → يملك متجراً أو أكثر في businesses
     admin   → مدير النظام
   --------------------------------------------------------------------- */
CREATE TABLE dbo.users (
    user_id         INT IDENTITY(1,1)  NOT NULL,
    full_name       NVARCHAR(100)      NOT NULL,
    email           NVARCHAR(150)      NOT NULL,
    phone           VARCHAR(20)        NULL,
    password_hash   VARCHAR(255)       NOT NULL,                       -- bcrypt من PHP password_hash()
    role            VARCHAR(10)        NOT NULL,
    status          VARCHAR(10)        NOT NULL CONSTRAINT DF_users_status DEFAULT 'active',
    preferred_lang  CHAR(2)            NOT NULL CONSTRAINT DF_users_lang   DEFAULT 'ar',
    failed_logins   TINYINT            NOT NULL CONSTRAINT DF_users_failed DEFAULT 0,
    locked_until    DATETIME2(0)       NULL,                           -- قفل مؤقت بعد محاولات دخول خاطئة
    last_login_at   DATETIME2(0)       NULL,
    created_at      DATETIME2(0)       NOT NULL CONSTRAINT DF_users_created DEFAULT SYSDATETIME(),

    CONSTRAINT PK_users          PRIMARY KEY (user_id),
    CONSTRAINT UQ_users_email    UNIQUE (email),
    CONSTRAINT CK_users_role     CHECK (role IN ('student', 'owner', 'admin')),
    CONSTRAINT CK_users_status   CHECK (status IN ('active', 'blocked')),
    CONSTRAINT CK_users_lang     CHECK (preferred_lang IN ('ar', 'en')),
    CONSTRAINT CK_users_email    CHECK (email LIKE '%_@_%._%'),
    CONSTRAINT CK_users_phone    CHECK (phone IS NULL OR phone NOT LIKE '%[^0-9+]%'),   -- أرقام و + فقط
    CONSTRAINT CK_users_name     CHECK (LEN(full_name) >= 3),
    CONSTRAINT CK_users_failed   CHECK (failed_logins <= 20)
);
GO

/* ---------------------------------------------------------------------
   4) students – بيانات الطالب (علاقة is-a مع users)
   المفتاح الأساسي هو نفسه مفتاح أجنبي إلى users → كل طالب هو مستخدم.
   points و level غير مخزنة: تُحسب بالدوال (Derived attributes).
   face_descriptor: بصمة الوجه (128 رقماً بصيغة JSON) من ميزة الرسم بالحاسوب.
   --------------------------------------------------------------------- */
CREATE TABLE dbo.students (
    student_id       INT            NOT NULL,
    university_id    INT            NOT NULL,
    student_number   VARCHAR(20)    NOT NULL,
    major            NVARCHAR(100)  NOT NULL,
    membership_no    CHAR(12)       NOT NULL,                          -- مثال: UC-2026-0001
    photo_path       NVARCHAR(255)  NULL,
    face_descriptor  NVARCHAR(MAX)  NULL,
    face_samples     TINYINT        NOT NULL CONSTRAINT DF_students_samples DEFAULT 0,
    status           VARCHAR(10)    NOT NULL CONSTRAINT DF_students_status  DEFAULT 'pending',
    joined_at        DATE           NOT NULL CONSTRAINT DF_students_joined  DEFAULT CAST(SYSDATETIME() AS DATE),

    CONSTRAINT PK_students              PRIMARY KEY (student_id),
    CONSTRAINT FK_students_users        FOREIGN KEY (student_id)    REFERENCES dbo.users(user_id) ON DELETE CASCADE,
    CONSTRAINT FK_students_universities FOREIGN KEY (university_id) REFERENCES dbo.universities(university_id),
    CONSTRAINT UQ_students_membership   UNIQUE (membership_no),
    CONSTRAINT UQ_students_number       UNIQUE (university_id, student_number),   -- الرقم الجامعي لا يتكرر داخل نفس الجامعة
    CONSTRAINT CK_students_status       CHECK (status IN ('pending', 'active', 'suspended')),
    CONSTRAINT CK_students_number       CHECK (student_number NOT LIKE '%[^0-9]%' AND LEN(student_number) BETWEEN 5 AND 20),
    CONSTRAINT CK_students_membership   CHECK (membership_no LIKE 'UC-[0-9][0-9][0-9][0-9]-[0-9][0-9][0-9][0-9]'),
    CONSTRAINT CK_students_face         CHECK (face_descriptor IS NULL OR ISJSON(face_descriptor) = 1),
    CONSTRAINT CK_students_samples      CHECK (face_samples BETWEEN 0 AND 20)
);
GO

/* ---------------------------------------------------------------------
   5) businesses – المتاجر الشريكة
   كل متجر له صاحب (owner) وتصنيف واحد.
   --------------------------------------------------------------------- */
CREATE TABLE dbo.businesses (
    business_id   INT IDENTITY(1,1)  NOT NULL,
    owner_id      INT                NOT NULL,
    category_id   INT                NOT NULL,
    name          NVARCHAR(120)      NOT NULL,
    description   NVARCHAR(500)      NULL,
    city          NVARCHAR(60)       NOT NULL,
    address       NVARCHAR(200)      NULL,
    phone         VARCHAR(20)        NULL,
    status        VARCHAR(10)        NOT NULL CONSTRAINT DF_businesses_status  DEFAULT 'pending',
    created_at    DATETIME2(0)       NOT NULL CONSTRAINT DF_businesses_created DEFAULT SYSDATETIME(),

    CONSTRAINT PK_businesses             PRIMARY KEY (business_id),
    CONSTRAINT FK_businesses_owner       FOREIGN KEY (owner_id)    REFERENCES dbo.users(user_id),
    CONSTRAINT FK_businesses_categories  FOREIGN KEY (category_id) REFERENCES dbo.categories(category_id),
    CONSTRAINT UQ_businesses_owner_name  UNIQUE (owner_id, name),
    CONSTRAINT CK_businesses_status      CHECK (status IN ('pending', 'approved', 'suspended')),
    CONSTRAINT CK_businesses_phone       CHECK (phone IS NULL OR phone NOT LIKE '%[^0-9+]%'),
    CONSTRAINT CK_businesses_name        CHECK (LEN(name) >= 2)
);
GO

/* ---------------------------------------------------------------------
   6) offers – العروض
   --------------------------------------------------------------------- */
CREATE TABLE dbo.offers (
    offer_id              INT IDENTITY(1,1)  NOT NULL,
    business_id           INT                NOT NULL,
    title_ar              NVARCHAR(150)      NOT NULL,
    title_en              NVARCHAR(150)      NOT NULL,
    description           NVARCHAR(500)      NULL,
    discount_percent      TINYINT            NOT NULL,
    points                SMALLINT           NOT NULL CONSTRAINT DF_offers_points DEFAULT 10,   -- نقاط يكسبها الطالب
    start_date            DATE               NOT NULL CONSTRAINT DF_offers_start  DEFAULT CAST(SYSDATETIME() AS DATE),
    end_date              DATE               NOT NULL,
    max_uses_per_student  TINYINT            NOT NULL CONSTRAINT DF_offers_maxuse DEFAULT 1,
    status                VARCHAR(10)        NOT NULL CONSTRAINT DF_offers_status DEFAULT 'active',
    created_at            DATETIME2(0)       NOT NULL CONSTRAINT DF_offers_created DEFAULT SYSDATETIME(),

    CONSTRAINT PK_offers             PRIMARY KEY (offer_id),
    CONSTRAINT FK_offers_businesses  FOREIGN KEY (business_id) REFERENCES dbo.businesses(business_id),
    CONSTRAINT CK_offers_discount    CHECK (discount_percent BETWEEN 1 AND 100),
    CONSTRAINT CK_offers_points      CHECK (points BETWEEN 0 AND 500),
    CONSTRAINT CK_offers_dates       CHECK (end_date >= start_date),                   -- قيد على مستوى الجدول (عمودين)
    CONSTRAINT CK_offers_maxuse      CHECK (max_uses_per_student BETWEEN 1 AND 50),
    CONSTRAINT CK_offers_status      CHECK (status IN ('active', 'paused'))
);
GO

/* ---------------------------------------------------------------------
   7) redemptions – استخدام الطالب لعرض
   الطالب نفسه قد يستخدم نفس العرض أكثر من مرة (حسب max_uses_per_student)،
   لذلك لكل عملية رقم خاص redemption_id (كيان مستقل وليس مجرد علاقة M:N).
   --------------------------------------------------------------------- */
CREATE TABLE dbo.redemptions (
    redemption_id  INT IDENTITY(1,1)  NOT NULL,
    student_id     INT                NOT NULL,
    offer_id       INT                NOT NULL,
    redeemed_at    DATETIME2(0)       NOT NULL CONSTRAINT DF_redemptions_at     DEFAULT SYSDATETIME(),
    points_earned  SMALLINT           NOT NULL,
    verify_method  VARCHAR(10)        NOT NULL CONSTRAINT DF_redemptions_method DEFAULT 'number',
    face_distance  DECIMAL(4,3)       NULL,       -- مسافة التطابق عند التحقق بالوجه (أقل = تطابق أقوى)

    CONSTRAINT PK_redemptions           PRIMARY KEY (redemption_id),
    CONSTRAINT FK_redemptions_students  FOREIGN KEY (student_id) REFERENCES dbo.students(student_id),
    CONSTRAINT FK_redemptions_offers    FOREIGN KEY (offer_id)   REFERENCES dbo.offers(offer_id),
    CONSTRAINT CK_redemptions_points    CHECK (points_earned >= 0),
    CONSTRAINT CK_redemptions_method    CHECK (verify_method IN ('number', 'face')),
    CONSTRAINT CK_redemptions_face      CHECK (
        (verify_method = 'face'   AND face_distance BETWEEN 0 AND 1) OR
        (verify_method = 'number' AND face_distance IS NULL)
    )
);
GO

/* ---------------------------------------------------------------------
   8) audit_log – سجل العمليات المهمة (مطلوب في ملف مشروع الويب)
   user_id = من قام بالعملية (يُقرأ من SESSION_CONTEXT داخل الـ Trigger).
   NULL مسموح: بعض العمليات يقوم بها النظام نفسه (مثل بيانات التعبئة الأولى).
   لا نستخدم ON DELETE هنا لأن الجدول عليه INSTEAD OF Trigger (السجل للقراءة فقط)،
   و SQL Server لا يسمح بالاثنين معاً. والحسابات لا تُحذف أصلاً، بل تُحظر.
   --------------------------------------------------------------------- */
CREATE TABLE dbo.audit_log (
    log_id      INT IDENTITY(1,1)  NOT NULL,
    user_id     INT                NULL,
    action      VARCHAR(30)        NOT NULL,          -- INSERT / UPDATE / DELETE / LOGIN_LOCK ...
    table_name  VARCHAR(30)        NOT NULL,
    record_id   INT                NULL,
    details     NVARCHAR(500)      NULL,
    created_at  DATETIME2(0)       NOT NULL CONSTRAINT DF_audit_created DEFAULT SYSDATETIME(),

    CONSTRAINT PK_audit_log        PRIMARY KEY (log_id),
    CONSTRAINT FK_audit_log_users  FOREIGN KEY (user_id) REFERENCES dbo.users(user_id)
);
GO

/* ---------------------------------------------------------------------
   فهارس (Indexes) لتسريع البحث والربط على الأعمدة الأكثر استخداماً
   --------------------------------------------------------------------- */
CREATE INDEX IX_students_university    ON dbo.students(university_id);
CREATE INDEX IX_businesses_owner       ON dbo.businesses(owner_id);
CREATE INDEX IX_businesses_category    ON dbo.businesses(category_id);
CREATE INDEX IX_offers_business        ON dbo.offers(business_id);
CREATE INDEX IX_offers_dates           ON dbo.offers(status, start_date, end_date);
CREATE INDEX IX_redemptions_student    ON dbo.redemptions(student_id, offer_id);
CREATE INDEX IX_redemptions_offer_date ON dbo.redemptions(offer_id, redeemed_at);
CREATE INDEX IX_audit_log_created      ON dbo.audit_log(created_at DESC);
GO

PRINT N'[OK] 02 - 8 tables + constraints + indexes created';
GO
