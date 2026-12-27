/* =====================================================================
   UniCard Pro – Database Programming (410426)
   الملف 01: إنشاء قاعدة البيانات  (DDL)
   ---------------------------------------------------------------------
   - يحذف قاعدة البيانات القديمة إن وجدت ثم ينشئها من جديد.
   - COLLATE Arabic_100_CI_AS: يدعم ترتيب ومقارنة النصوص العربية،
     CI = لا يفرّق بين الحروف الكبيرة والصغيرة، AS = يفرّق بين التشكيل.
   ===================================================================== */

USE master;
GO

IF DB_ID(N'unicardpro_db') IS NOT NULL
BEGIN
    -- نفصل أي اتصال مفتوح بالقاعدة (مثل الموقع أو SSMS) قبل الحذف
    ALTER DATABASE unicardpro_db SET SINGLE_USER WITH ROLLBACK IMMEDIATE;
    DROP DATABASE unicardpro_db;
END
GO

CREATE DATABASE unicardpro_db
    COLLATE Arabic_100_CI_AS;
GO

USE unicardpro_db;
GO

PRINT N'✔ 01 – Database unicardpro_db created';
GO
