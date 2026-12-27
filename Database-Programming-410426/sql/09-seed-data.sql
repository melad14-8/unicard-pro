/* =====================================================================
   UniCard Pro – Database Programming (410426)
   الملف 09: تعبئة البيانات  (DML: INSERT)
   ---------------------------------------------------------------------
   بيانات تجريبية (5 صفوف على الأقل في كل جدول كما يطلب ملف المشروع).
   كلمة المرور لكل الحسابات التجريبية:  Pass@1234
   (المخزن في قاعدة البيانات هو الـ hash فقط، من PHP password_hash)

   الحسابات للتجربة:
     admin@unicard.ps        مدير
     sara@unicard.ps         طالبة (مفعّلة – مستوى Silver)
     ahmad@unicard.ps        طالب  (مفعّل)
     yousef@unicard.ps       طالب  (بانتظار التفعيل)
     khaled@unicard.ps       صاحب متجر (Olive Café)
     basel@unicard.ps        صاحب متجرين (أحدهما بانتظار الاعتماد)

   جدول audit_log يتعبأ تلقائياً من الـ Triggers أثناء هذه الإضافات.
   ===================================================================== */

USE unicardpro_db;
GO
SET NOCOUNT ON;

DECLARE @hash  VARCHAR(255) = '$2y$10$3BiPnO1JvS6WEkVnAxIqB.fWSiYFIgGCYdy8rBwikbRATBwV6v60O';
DECLARE @today DATE = CAST(SYSDATETIME() AS DATE);
DECLARE @year  CHAR(4) = CAST(YEAR(SYSDATETIME()) AS CHAR(4));

BEGIN TRANSACTION;      -- TCL: كل البيانات تدخل معاً أو لا شيء

/* ---------- 1) الجامعات (6) ---------- */
INSERT INTO dbo.universities (name_ar, name_en, city) VALUES
 (N'جامعة فلسطين الأهلية',  N'Palestine Ahliya University',  N'Bethlehem'),
 (N'جامعة بيت لحم',          N'Bethlehem University',         N'Bethlehem'),
 (N'جامعة بيرزيت',           N'Birzeit University',           N'Birzeit'),
 (N'جامعة النجاح الوطنية',   N'An-Najah National University', N'Nablus'),
 (N'جامعة الخليل',           N'Hebron University',            N'Hebron'),
 (N'جامعة القدس',            N'Al-Quds University',           N'Jerusalem');

/* ---------- 2) التصنيفات (6) ---------- */
INSERT INTO dbo.categories (name_ar, name_en, icon) VALUES
 (N'مطاعم ومقاهي',       N'Food & Cafes',          'bi-cup-hot'),
 (N'مكتبات',             N'Bookstores',            'bi-book'),
 (N'رياضة ولياقة',       N'Fitness',               'bi-heart-pulse'),
 (N'طباعة وقرطاسية',     N'Printing & Stationery', 'bi-printer'),
 (N'إلكترونيات',         N'Electronics',           'bi-laptop'),
 (N'ملابس وأزياء',       N'Fashion',               'bi-bag');

/* ---------- 3) المستخدمون (12) ---------- */
INSERT INTO dbo.users (full_name, email, phone, password_hash, role, status, preferred_lang) VALUES
 (N'مدير النظام',     N'admin@unicard.ps',  '0599000001', @hash, 'admin',   'active', 'ar'),  -- 1
 (N'سارة خليل',       N'sara@unicard.ps',   '0599100002', @hash, 'student', 'active', 'ar'),  -- 2
 (N'أحمد ناصر',       N'ahmad@unicard.ps',  '0599100003', @hash, 'student', 'active', 'ar'),  -- 3
 (N'لينا حداد',       N'lina@unicard.ps',   '0599100004', @hash, 'student', 'active', 'en'),  -- 4
 (N'عمر سعادة',       N'omar@unicard.ps',   '0599100005', @hash, 'student', 'active', 'ar'),  -- 5
 (N'مايا عيسى',       N'maya@unicard.ps',   '0599100006', @hash, 'student', 'active', 'en'),  -- 6
 (N'يوسف قطامش',      N'yousef@unicard.ps', '0599100007', @hash, 'student', 'active', 'ar'),  -- 7
 (N'خالد عوض',        N'khaled@unicard.ps', '0598200008', @hash, 'owner',   'active', 'ar'),  -- 8
 (N'رنا سلامة',       N'rana@unicard.ps',   '0598200009', @hash, 'owner',   'active', 'ar'),  -- 9
 (N'سامي حنا',        N'sami@unicard.ps',   '0598200010', @hash, 'owner',   'active', 'en'),  -- 10
 (N'نادين جبران',     N'nadine@unicard.ps', '0598200011', @hash, 'owner',   'active', 'ar'),  -- 11
 (N'باسل زغير',       N'basel@unicard.ps',  '0598200012', @hash, 'owner',   'active', 'ar');  -- 12

/* ---------- 4) الطلاب (6) – نفس أرقام المستخدمين 2..7 ---------- */
INSERT INTO dbo.students (student_id, university_id, student_number, major, membership_no, status, joined_at) VALUES
 (2, 1, '20230145', N'هندسة أنظمة الحاسوب',  'UC-' + @year + '-0001', 'active',  DATEADD(DAY, -60, @today)),
 (3, 1, '20220311', N'علم الحاسوب',           'UC-' + @year + '-0002', 'active',  DATEADD(DAY, -55, @today)),
 (4, 2, '21900478', N'إدارة أعمال',           'UC-' + @year + '-0003', 'active',  DATEADD(DAY, -50, @today)),
 (5, 3, '1210933',  N'هندسة مدنية',           'UC-' + @year + '-0004', 'active',  DATEADD(DAY, -40, @today)),
 (6, 4, '12011876', N'تصميم جرافيكي',         'UC-' + @year + '-0005', 'active',  DATEADD(DAY, -35, @today)),
 (7, 5, '22145067', N'محاسبة',                'UC-' + @year + '-0006', 'pending', DATEADD(DAY, -2,  @today));

/* ---------- 5) المتاجر (6) ---------- */
INSERT INTO dbo.businesses (owner_id, category_id, name, description, city, address, phone, status) VALUES
 (8,  1, N'Olive Café',        N'مقهى هادئ قريب من الجامعة، مشروبات ساخنة وفطور طلابي.',      N'Bethlehem', N'شارع المهد، قرب جامعة فلسطين الأهلية', '022740001', 'approved'),
 (9,  2, N'Dar Al-Kutub',      N'كتب جامعية وروايات وأدوات مكتبية بأسعار للطلاب.',             N'Bethlehem', N'شارع النجمة',                          '022740002', 'approved'),
 (10, 3, N'FitZone Gym',       N'نادي رياضي مجهز مع مدربين واشتراكات شهرية.',                 N'Ramallah',  N'الماصيون، عمارة الريحان',              '022950003', 'approved'),
 (11, 4, N'PixelPrint Studio', N'طباعة مشاريع تخرج، بوسترات، وتجليد حراري.',                  N'Bethlehem', N'باب الدير',                            '022740004', 'approved'),
 (12, 1, N'Burger Lab',        N'برغر طازج ووجبات سريعة مع عروض أيام الامتحانات.',           N'Hebron',    N'شارع عين سارة',                        '022220005', 'approved'),
 (12, 5, N'Tech Corner',       N'إكسسوارات لابتوب وجوال وصيانة.',                             N'Hebron',    N'دوار ابن رشد',                         '022220006', 'pending');

/* ---------- 6) العروض (10) – التواريخ نسبة لليوم حتى تبقى البيانات صالحة ---------- */
INSERT INTO dbo.offers (business_id, title_ar, title_en, description, discount_percent, points, start_date, end_date, max_uses_per_student, status) VALUES
 (1, N'خصم 20% على المشروبات الساخنة', N'20% off hot drinks',          N'قهوة، شاي، شوكولاتة ساخنة – كل الأحجام.',           20, 15, DATEADD(DAY,-40,@today), DATEADD(DAY, 60,@today), 5,  'active'),
 (1, N'فطور الطالب',                    N'Student breakfast deal',      N'منقوشة + مشروب ساخن بسعر خاص قبل الساعة 11.',         30, 25, DATEADD(DAY,-30,@today), DATEADD(DAY, 20,@today), 2,  'active'),
 (2, N'خصم على الكتب الجامعية',         N'Textbooks discount',          N'على كل الكتب الجامعية المطبوعة.',                     15, 30, DATEADD(DAY,-45,@today), DATEADD(DAY, 90,@today), 3,  'active'),
 (2, N'دفتر مجاني مع أي شراء',          N'Free notebook with purchase', N'دفتر A4 مجاني عند الشراء بقيمة 30 شيكل فأكثر.',       100, 10, DATEADD(DAY,-20,@today), DATEADD(DAY, 10,@today), 1,  'active'),
 (3, N'اشتراك شهري للطلاب',             N'Student monthly membership',  N'اشتراك شهر كامل مع برنامج تدريبي.',                   25, 50, DATEADD(DAY,-35,@today), DATEADD(DAY, 45,@today), 1,  'active'),
 (4, N'طباعة مشاريع التخرج',            N'Graduation project printing', N'طباعة وتجليد مشروع التخرج بجودة عالية.',              35, 40, DATEADD(DAY,-30,@today), DATEADD(DAY,120,@today), 2,  'active'),
 (4, N'طباعة ملونة',                    N'Color printing',              N'كل ورقة ملونة A4.',                                   20, 10, DATEADD(DAY,-30,@today), DATEADD(DAY, 30,@today), 10, 'active'),
 (5, N'برغر + مشروب',                   N'Burger + drink combo',        N'أي برغر مع مشروب غازي.',                              25, 20, DATEADD(DAY,-25,@today), DATEADD(DAY, 15,@today), 4,  'active'),
 (5, N'بيتزا ليلة الامتحان',            N'Exam night pizza',            N'بيتزا وسط بنصف السعر أيام الامتحانات النهائية.',       40, 30, DATEADD(DAY,-10,@today), DATEADD(DAY, 25,@today), 1,  'paused'),
 (3, N'جلسة تدريب شخصي',               N'Personal training session',   N'جلسة مع مدرب شخصي لمدة ساعة.',                         50, 60, DATEADD(DAY,-40,@today), DATEADD(DAY, -5,@today), 1,  'active');

/* ---------- 7) الاستخدامات (19) ---------- */
-- القيمة points_earned تؤخذ من العرض نفسه (INSERT ... SELECT)
INSERT INTO dbo.redemptions (student_id, offer_id, redeemed_at, points_earned, verify_method)
SELECT v.student_id, v.offer_id,
       DATEADD(HOUR, v.hour_of_day, CAST(DATEADD(DAY, -v.days_ago, @today) AS DATETIME2(0))),
       o.points, 'number'
FROM (VALUES
        (2, 1, 28, 9),  (2, 1, 20, 10), (2, 1, 6, 8),  (2, 2, 15, 9),  (2, 3, 12, 13), (2, 5, 9, 17),
        (3, 6, 25, 12), (3, 6, 4, 14),  (3, 8, 18, 19), (3, 8, 2, 20), (3, 10, 10, 18),
        (4, 3, 22, 11), (4, 4, 14, 12), (4, 7, 7, 15),  (4, 8, 1, 21),
        (5, 1, 11, 9),  (5, 5, 3, 16),
        (6, 2, 5, 10),  (6, 7, 2, 13)
     ) AS v(student_id, offer_id, days_ago, hour_of_day)
JOIN dbo.offers o ON o.offer_id = v.offer_id;

COMMIT TRANSACTION;
GO

/* ---------- ملخص: عدد الصفوف في كل جدول ---------- */
SELECT 'universities' AS table_name, COUNT(*) AS rows_count FROM dbo.universities UNION ALL
SELECT 'categories',  COUNT(*) FROM dbo.categories  UNION ALL
SELECT 'users',       COUNT(*) FROM dbo.users       UNION ALL
SELECT 'students',    COUNT(*) FROM dbo.students    UNION ALL
SELECT 'businesses',  COUNT(*) FROM dbo.businesses  UNION ALL
SELECT 'offers',      COUNT(*) FROM dbo.offers      UNION ALL
SELECT 'redemptions', COUNT(*) FROM dbo.redemptions UNION ALL
SELECT 'audit_log',   COUNT(*) FROM dbo.audit_log;
GO

PRINT N'[OK] 09 - Seed data inserted';
GO
