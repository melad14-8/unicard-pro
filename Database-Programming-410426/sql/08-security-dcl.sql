/* =====================================================================
   UniCard Pro – Database Programming (410426)
   الملف 08: الصلاحيات  (DCL: CREATE LOGIN / ROLE + GRANT / DENY / REVOKE)
   ---------------------------------------------------------------------
   الفكرة (Principle of Least Privilege = أقل صلاحية ممكنة):
     الموقع لا يتصل كـ Admin، بل بمستخدم محدود اسمه unicardpro_web:
       ✔ يقرأ (SELECT) من الجداول والـ Views
       ✔ ينفذ (EXECUTE) الإجراءات المخزنة والدوال
       ✘ ممنوع INSERT / UPDATE / DELETE المباشر على أي جدول
     إذن كل تعديل يمر إجبارياً عبر الإجراءات (التي فيها الفحوصات).
     (Ownership chaining: الإجراء ملك dbo والجدول ملك dbo، فيُسمح للإجراء
      بالتعديل حتى لو كان المستخدم ممنوعاً من التعديل المباشر.)

   ومستخدم ثانٍ للتقارير unicardpro_report: يقرأ الـ Views فقط.

   ملاحظة: تسجيل الدخول بكلمة مرور SQL يحتاج تفعيل Mixed Mode في SQL Server
   (الملف enable-mixed-mode.bat يفعّله).
   ===================================================================== */

USE master;
GO

/* ---------- 1) حسابات الدخول على مستوى السيرفر (Logins) ---------- */
IF EXISTS (SELECT 1 FROM sys.server_principals WHERE name = N'unicardpro_web')
    DROP LOGIN unicardpro_web;
GO
CREATE LOGIN unicardpro_web
    WITH PASSWORD = N'ChangeMe-Web!123',
         DEFAULT_DATABASE = unicardpro_db,
         CHECK_POLICY = OFF;               -- كلمة مرور ثابتة لمشروع محلي
GO

IF EXISTS (SELECT 1 FROM sys.server_principals WHERE name = N'unicardpro_report')
    DROP LOGIN unicardpro_report;
GO
CREATE LOGIN unicardpro_report
    WITH PASSWORD = N'ChangeMe-Report!123',
         DEFAULT_DATABASE = unicardpro_db,
         CHECK_POLICY = OFF;
GO

USE unicardpro_db;
GO

/* ---------- 2) مستخدمو قاعدة البيانات (Users) مربوطون بالـ Logins ---------- */
CREATE USER unicardpro_web    FOR LOGIN unicardpro_web;
CREATE USER unicardpro_report FOR LOGIN unicardpro_report;
GO

/* ---------- 3) الأدوار (Roles) ---------- */
CREATE ROLE app_role;          -- دور الموقع
CREATE ROLE report_role;       -- دور التقارير (قراءة فقط)
GO

/* ---------- 4) صلاحيات دور الموقع ---------- */
GRANT SELECT  ON SCHEMA::dbo TO app_role;      -- قراءة كل الجداول والـ Views
GRANT EXECUTE ON SCHEMA::dbo TO app_role;      -- تنفيذ كل الإجراءات والدوال

-- منع التعديل المباشر: كل الكتابة عبر الإجراءات فقط
DENY INSERT, UPDATE, DELETE ON SCHEMA::dbo TO app_role;

-- كلمات المرور: الموقع يحتاج قراءة password_hash للتحقق عند الدخول فقط،
-- أما دور التقارير فممنوع منه تماماً (انظر بالأسفل).
GO

/* ---------- 5) صلاحيات دور التقارير: الـ Views فقط ---------- */
GRANT SELECT ON dbo.vw_active_offers  TO report_role;
GRANT SELECT ON dbo.vw_student_cards  TO report_role;
GRANT SELECT ON dbo.vw_business_stats TO report_role;
GRANT SELECT ON dbo.vw_audit_log      TO report_role;
GRANT EXECUTE ON dbo.sp_admin_dashboard TO report_role;

-- مثال REVOKE: نعطي صلاحية ثم نسحبها (للتوضيح في العرض)
GRANT SELECT ON dbo.users TO report_role;
REVOKE SELECT ON dbo.users FROM report_role;     -- REVOKE يلغي GRANT السابق
DENY SELECT ON dbo.users (password_hash) TO report_role;   -- DENY على عمود واحد
GO

/* ---------- 6) ربط المستخدمين بالأدوار ---------- */
ALTER ROLE app_role    ADD MEMBER unicardpro_web;
ALTER ROLE report_role ADD MEMBER unicardpro_report;
GO

PRINT N'[OK] 08 - Logins, users, roles and permissions created';
GO
