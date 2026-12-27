/* =====================================================================
   UniCard Pro – Database Programming (410426)
   الملف 11: اختبارات تلقائية  (T-SQL tests)
   ---------------------------------------------------------------------
   كل اختبار يعمل داخل Transaction ثم ROLLBACK → قاعدة البيانات لا تتغير.
   النتائج تُحفظ في Table variable (لا يتأثر بالـ ROLLBACK)
   وفي النهاية يطبع:  TESTS PASSED x / y
   ===================================================================== */

USE unicardpro_db;
GO
SET NOCOUNT ON;

DECLARE @results TABLE (test_no INT IDENTITY(1,1), test_name NVARCHAR(200), passed BIT, note NVARCHAR(300));
DECLARE @year CHAR(4) = CAST(YEAR(SYSDATETIME()) AS CHAR(4));
DECLARE @n INT, @s NVARCHAR(100), @hash VARCHAR(255) = '$2y$10$abcdefghijklmnopqrstuuABCDEFGHIJKLMNOPQRSTUVWXYZ012345';

/* ---------- 1) البنية ---------- */
SELECT @n = COUNT(*) FROM sys.tables WHERE name IN
 ('universities','categories','users','students','businesses','offers','redemptions','audit_log');
INSERT @results VALUES (N'8 tables exist', CASE WHEN @n = 8 THEN 1 ELSE 0 END, CONCAT(@n, ' tables'));

SELECT @n = MIN(c) FROM (
    SELECT COUNT(*) c FROM dbo.universities UNION ALL SELECT COUNT(*) FROM dbo.categories  UNION ALL
    SELECT COUNT(*)   FROM dbo.users        UNION ALL SELECT COUNT(*) FROM dbo.students    UNION ALL
    SELECT COUNT(*)   FROM dbo.businesses   UNION ALL SELECT COUNT(*) FROM dbo.offers      UNION ALL
    SELECT COUNT(*)   FROM dbo.redemptions  UNION ALL SELECT COUNT(*) FROM dbo.audit_log) t;
INSERT @results VALUES (N'Every table has at least 5 rows', CASE WHEN @n >= 5 THEN 1 ELSE 0 END, CONCAT('min rows = ', @n));

/* ---------- 2) قيود السلامة ---------- */
BEGIN TRY
    BEGIN TRAN; UPDATE dbo.offers SET discount_percent = 150 WHERE offer_id = 1; ROLLBACK;
    INSERT @results VALUES (N'CHECK rejects discount 150%', 0, N'no error');
END TRY BEGIN CATCH IF @@TRANCOUNT > 0 ROLLBACK;
    INSERT @results VALUES (N'CHECK rejects discount 150%', CASE WHEN ERROR_NUMBER() = 547 THEN 1 ELSE 0 END, ERROR_MESSAGE());
END CATCH;

BEGIN TRY
    BEGIN TRAN; INSERT INTO dbo.users (full_name, email, password_hash, role) VALUES (N'Test User', N'sara@unicard.ps', @hash, 'student'); ROLLBACK;
    INSERT @results VALUES (N'UNIQUE rejects duplicate email', 0, N'no error');
END TRY BEGIN CATCH IF @@TRANCOUNT > 0 ROLLBACK;
    INSERT @results VALUES (N'UNIQUE rejects duplicate email', CASE WHEN ERROR_NUMBER() IN (2627, 2601) THEN 1 ELSE 0 END, ERROR_MESSAGE());
END CATCH;

BEGIN TRY
    BEGIN TRAN; UPDATE dbo.students SET university_id = 999 WHERE student_id = 2; ROLLBACK;
    INSERT @results VALUES (N'FOREIGN KEY rejects unknown university', 0, N'no error');
END TRY BEGIN CATCH IF @@TRANCOUNT > 0 ROLLBACK;
    INSERT @results VALUES (N'FOREIGN KEY rejects unknown university', CASE WHEN ERROR_NUMBER() = 547 THEN 1 ELSE 0 END, ERROR_MESSAGE());
END CATCH;

BEGIN TRY
    BEGIN TRAN; UPDATE dbo.offers SET end_date = DATEADD(DAY, -1, start_date) WHERE offer_id = 1; ROLLBACK;
    INSERT @results VALUES (N'CHECK rejects end_date < start_date', 0, N'no error');
END TRY BEGIN CATCH IF @@TRANCOUNT > 0 ROLLBACK;
    INSERT @results VALUES (N'CHECK rejects end_date < start_date', CASE WHEN ERROR_NUMBER() = 547 THEN 1 ELSE 0 END, ERROR_MESSAGE());
END CATCH;

BEGIN TRY
    BEGIN TRAN; UPDATE dbo.users SET role = 'teacher' WHERE user_id = 2; ROLLBACK;
    INSERT @results VALUES (N'CHECK rejects unknown role', 0, N'no error');
END TRY BEGIN CATCH IF @@TRANCOUNT > 0 ROLLBACK;
    INSERT @results VALUES (N'CHECK rejects unknown role', CASE WHEN ERROR_NUMBER() = 547 THEN 1 ELSE 0 END, ERROR_MESSAGE());
END CATCH;

/* ---------- 3) الدوال والـ Views ---------- */
SET @n = dbo.fn_student_points(2);
INSERT @results VALUES (N'fn_student_points(Sara) = 150', CASE WHEN @n = 150 THEN 1 ELSE 0 END, CONCAT('got ', @n));

INSERT @results VALUES (N'fn_level_from_points: Bronze / Silver / Gold',
    CASE WHEN dbo.fn_level_from_points(10) = 'Bronze' AND dbo.fn_level_from_points(150) = 'Silver'
          AND dbo.fn_level_from_points(300) = 'Gold' THEN 1 ELSE 0 END, NULL);

INSERT @results VALUES (N'vw_active_offers hides paused, expired and pending-business offers',
    CASE WHEN NOT EXISTS (SELECT 1 FROM dbo.vw_active_offers WHERE offer_id IN (9, 10))
          AND (SELECT COUNT(*) FROM dbo.vw_active_offers) = 8 THEN 1 ELSE 0 END,
    CONCAT((SELECT COUNT(*) FROM dbo.vw_active_offers), ' active offers'));

SELECT @n = COUNT(*) FROM dbo.fn_student_history(2);
INSERT @results VALUES (N'fn_student_history(Sara) returns 6 rows', CASE WHEN @n = 6 THEN 1 ELSE 0 END, CONCAT('got ', @n));

/* ---------- 4) الإجراءات + Transactions ---------- */
BEGIN TRY
    BEGIN TRAN;
        DECLARE @reg TABLE (user_id INT, membership_no CHAR(12));
        INSERT @reg EXEC dbo.sp_register_student N'Test Student', N'test.student@unicard.ps', '0599999999', @hash, 1, '20990001', N'Testing', 'en';
        SELECT @s = membership_no FROM @reg;
        SELECT @n = COUNT(*) FROM dbo.students s JOIN @reg r ON r.user_id = s.student_id WHERE s.status = 'pending';
    ROLLBACK;
    INSERT @results VALUES (N'sp_register_student: users + students, next membership number',
        CASE WHEN @n = 1 AND @s = 'UC-' + @year + '-0007' THEN 1 ELSE 0 END, @s);
END TRY BEGIN CATCH IF @@TRANCOUNT > 0 ROLLBACK;
    INSERT @results VALUES (N'sp_register_student: users + students, next membership number', 0, ERROR_MESSAGE());
END CATCH;

BEGIN TRY
    BEGIN TRAN; EXEC dbo.sp_register_student N'Dup', N'sara@unicard.ps', NULL, @hash, 1, '20990002', N'X', 'ar'; ROLLBACK;
    INSERT @results VALUES (N'sp_register_student rejects used email (50001)', 0, N'no error');
END TRY BEGIN CATCH IF @@TRANCOUNT > 0 ROLLBACK;
    INSERT @results VALUES (N'sp_register_student rejects used email (50001)', CASE WHEN ERROR_NUMBER() = 50001 THEN 1 ELSE 0 END, ERROR_MESSAGE());
END CATCH;

-- استخدام عرض: نجاح ثم تجاوز الحد
DECLARE @membership CHAR(12) = 'UC-' + @year + '-0001';
BEGIN TRY
    BEGIN TRAN;
        DECLARE @red TABLE (redemption_id INT, student_id INT, full_name NVARCHAR(100), points_earned INT,
                            total_points INT, level VARCHAR(10), uses_now INT, max_uses INT);
        INSERT @red EXEC dbo.sp_redeem_offer @owner_id = 9, @membership_no = @membership, @offer_id = 4;
        SELECT @n = total_points FROM @red;
    ROLLBACK;
    INSERT @results VALUES (N'sp_redeem_offer success adds points (150 + 10)', CASE WHEN @n = 160 THEN 1 ELSE 0 END, CONCAT('total = ', @n));
END TRY BEGIN CATCH IF @@TRANCOUNT > 0 ROLLBACK;
    INSERT @results VALUES (N'sp_redeem_offer success adds points (150 + 10)', 0, ERROR_MESSAGE());
END CATCH;

BEGIN TRY
    BEGIN TRAN; EXEC dbo.sp_redeem_offer @owner_id = 8, @membership_no = @membership, @offer_id = 2;  -- Sara used it once, max 2 → ok
                EXEC dbo.sp_redeem_offer @owner_id = 8, @membership_no = @membership, @offer_id = 2;  -- third time → error
    ROLLBACK;
    INSERT @results VALUES (N'sp_redeem_offer blocks max uses (50023)', 0, N'no error');
END TRY BEGIN CATCH IF @@TRANCOUNT > 0 ROLLBACK;
    INSERT @results VALUES (N'sp_redeem_offer blocks max uses (50023)', CASE WHEN ERROR_NUMBER() = 50023 THEN 1 ELSE 0 END, ERROR_MESSAGE());
END CATCH;

BEGIN TRY
    BEGIN TRAN; EXEC dbo.sp_redeem_offer @owner_id = 8, @membership_no = 'UC-0000-0000', @offer_id = 1; ROLLBACK;
    INSERT @results VALUES (N'sp_redeem_offer: unknown card (50020)', 0, N'no error');
END TRY BEGIN CATCH IF @@TRANCOUNT > 0 ROLLBACK;
    INSERT @results VALUES (N'sp_redeem_offer: unknown card (50020)', CASE WHEN ERROR_NUMBER() = 50020 THEN 1 ELSE 0 END, ERROR_MESSAGE());
END CATCH;

SET @membership = 'UC-' + @year + '-0006';      -- يوسف: pending
BEGIN TRY
    BEGIN TRAN; EXEC dbo.sp_redeem_offer @owner_id = 8, @membership_no = @membership, @offer_id = 1; ROLLBACK;
    INSERT @results VALUES (N'sp_redeem_offer: pending student rejected (50021)', 0, N'no error');
END TRY BEGIN CATCH IF @@TRANCOUNT > 0 ROLLBACK;
    INSERT @results VALUES (N'sp_redeem_offer: pending student rejected (50021)', CASE WHEN ERROR_NUMBER() = 50021 THEN 1 ELSE 0 END, ERROR_MESSAGE());
END CATCH;

SET @membership = 'UC-' + @year + '-0004';      -- عمر
BEGIN TRY
    BEGIN TRAN; EXEC dbo.sp_redeem_offer @owner_id = 10, @membership_no = @membership, @offer_id = 10; ROLLBACK;
    INSERT @results VALUES (N'sp_redeem_offer: expired offer rejected (50022)', 0, N'no error');
END TRY BEGIN CATCH IF @@TRANCOUNT > 0 ROLLBACK;
    INSERT @results VALUES (N'sp_redeem_offer: expired offer rejected (50022)', CASE WHEN ERROR_NUMBER() = 50022 THEN 1 ELSE 0 END, ERROR_MESSAGE());
END CATCH;

BEGIN TRY
    BEGIN TRAN; EXEC dbo.sp_redeem_offer @owner_id = 9, @membership_no = @membership, @offer_id = 1; ROLLBACK;
    INSERT @results VALUES (N'sp_redeem_offer: offer of another business rejected (50024)', 0, N'no error');
END TRY BEGIN CATCH IF @@TRANCOUNT > 0 ROLLBACK;
    INSERT @results VALUES (N'sp_redeem_offer: offer of another business rejected (50024)', CASE WHEN ERROR_NUMBER() = 50024 THEN 1 ELSE 0 END, ERROR_MESSAGE());
END CATCH;

-- Insert / Update / Delete للعروض
BEGIN TRY
    BEGIN TRAN;
        DECLARE @new TABLE (offer_id INT);
        DECLARE @d1 DATE = CAST(SYSDATETIME() AS DATE), @d2 DATE = DATEADD(DAY, 30, CAST(SYSDATETIME() AS DATE));
        INSERT @new EXEC dbo.sp_offer_insert 8, 1, N'عرض تجريبي', N'Test offer', NULL, 10, 5, @d1, @d2, 1;
        DECLARE @oid INT = (SELECT offer_id FROM @new);
        EXEC dbo.sp_offer_update 8, @oid, N'عرض تجريبي', N'Test offer 2', NULL, 15, 5, @d1, @d2, 1, 'active';
        SELECT @n = discount_percent FROM dbo.offers WHERE offer_id = @oid;
        EXEC dbo.sp_offer_delete 8, @oid;
        DECLARE @logs INT = (SELECT COUNT(*) FROM dbo.audit_log WHERE table_name = 'offers' AND record_id = @oid);
        DECLARE @gone BIT = CASE WHEN NOT EXISTS (SELECT 1 FROM dbo.offers WHERE offer_id = @oid) THEN 1 ELSE 0 END;
    ROLLBACK;
    INSERT @results VALUES (N'sp_offer_insert / update / delete + 3 audit rows',
        CASE WHEN @n = 15 AND @gone = 1 AND @logs = 3 THEN 1 ELSE 0 END, CONCAT('discount=', @n, ' logs=', @logs));
END TRY BEGIN CATCH IF @@TRANCOUNT > 0 ROLLBACK;
    INSERT @results VALUES (N'sp_offer_insert / update / delete + 3 audit rows', 0, ERROR_MESSAGE());
END CATCH;

BEGIN TRY
    BEGIN TRAN; EXEC dbo.sp_offer_update 9, 1, N'x', N'x', NULL, 10, 5, '2026-01-01', '2026-12-31', 1, 'active'; ROLLBACK;
    INSERT @results VALUES (N'Owner cannot edit another owner''s offer (50010)', 0, N'no error');
END TRY BEGIN CATCH IF @@TRANCOUNT > 0 ROLLBACK;
    INSERT @results VALUES (N'Owner cannot edit another owner''s offer (50010)', CASE WHEN ERROR_NUMBER() = 50010 THEN 1 ELSE 0 END, ERROR_MESSAGE());
END CATCH;

BEGIN TRY
    BEGIN TRAN; EXEC dbo.sp_category_delete 1; ROLLBACK;
    INSERT @results VALUES (N'sp_category_delete: used category blocked (50030)', 0, N'no error');
END TRY BEGIN CATCH IF @@TRANCOUNT > 0 ROLLBACK;
    INSERT @results VALUES (N'sp_category_delete: used category blocked (50030)', CASE WHEN ERROR_NUMBER() = 50030 THEN 1 ELSE 0 END, ERROR_MESSAGE());
END CATCH;

/* ---------- 5) الـ Triggers ---------- */
BEGIN TRY
    BEGIN TRAN; DELETE FROM dbo.offers WHERE offer_id = 1; ROLLBACK;
    INSERT @results VALUES (N'Trigger blocks deleting a used offer (50012)', 0, N'no error');
END TRY BEGIN CATCH IF @@TRANCOUNT > 0 ROLLBACK;
    INSERT @results VALUES (N'Trigger blocks deleting a used offer (50012)', CASE WHEN ERROR_NUMBER() = 50012 THEN 1 ELSE 0 END, ERROR_MESSAGE());
END CATCH;

BEGIN TRY
    BEGIN TRAN; DELETE FROM dbo.audit_log WHERE log_id = 1; ROLLBACK;
    INSERT @results VALUES (N'Trigger makes audit_log read-only (50050)', 0, N'no error');
END TRY BEGIN CATCH IF @@TRANCOUNT > 0 ROLLBACK;
    INSERT @results VALUES (N'Trigger makes audit_log read-only (50050)', CASE WHEN ERROR_NUMBER() = 50050 THEN 1 ELSE 0 END, ERROR_MESSAGE());
END CATCH;

BEGIN TRY
    BEGIN TRAN;
        EXEC sys.sp_set_session_context @key = N'user_id', @value = 1;
        EXEC dbo.sp_student_set_status 7, 'active';
        SELECT @n = COUNT(*) FROM dbo.audit_log WHERE table_name = 'students' AND record_id = 7 AND action = 'STATUS' AND user_id = 1;
        EXEC sys.sp_set_session_context @key = N'user_id', @value = NULL;
    ROLLBACK;
    INSERT @results VALUES (N'Trigger logs status change with the admin id (SESSION_CONTEXT)', CASE WHEN @n = 1 THEN 1 ELSE 0 END, CONCAT('rows=', @n));
END TRY BEGIN CATCH IF @@TRANCOUNT > 0 ROLLBACK;
    INSERT @results VALUES (N'Trigger logs status change with the admin id (SESSION_CONTEXT)', 0, ERROR_MESSAGE());
END CATCH;

BEGIN TRY
    BEGIN TRAN;
        DECLARE @lock TABLE (locked_until DATETIME2(0));
        DECLARE @i INT = 1;
        WHILE @i <= 5 BEGIN DELETE @lock; INSERT @lock EXEC dbo.sp_login_failed 3; SET @i += 1; END
        SELECT @n = COUNT(*) FROM @lock WHERE locked_until > SYSDATETIME();
        DECLARE @lockLog INT = (SELECT COUNT(*) FROM dbo.audit_log WHERE action = 'LOGIN_LOCK' AND record_id = 3);
    ROLLBACK;
    INSERT @results VALUES (N'5 wrong logins lock the account + LOGIN_LOCK audit row', CASE WHEN @n = 1 AND @lockLog = 1 THEN 1 ELSE 0 END, CONCAT('locked=', @n, ' log=', @lockLog));
END TRY BEGIN CATCH IF @@TRANCOUNT > 0 ROLLBACK;
    INSERT @results VALUES (N'5 wrong logins lock the account + LOGIN_LOCK audit row', 0, ERROR_MESSAGE());
END CATCH;

/* ---------- 6) الصلاحيات (DCL) ---------- */
BEGIN TRY
    EXECUTE AS USER = 'unicardpro_web';
        INSERT INTO dbo.categories (name_ar, name_en, icon) VALUES (N'اختبار', N'Direct insert test', 'bi-x');
    REVERT;
    INSERT @results VALUES (N'Web user cannot INSERT directly (DENY)', 0, N'insert worked');
END TRY BEGIN CATCH
    REVERT;
    INSERT @results VALUES (N'Web user cannot INSERT directly (DENY)', CASE WHEN ERROR_NUMBER() = 229 THEN 1 ELSE 0 END, ERROR_MESSAGE());
END CATCH;

BEGIN TRY
    EXECUTE AS USER = 'unicardpro_web';
        DECLARE @found TABLE (offer_id INT, title_ar NVARCHAR(150), title_en NVARCHAR(150), description NVARCHAR(500),
            discount_percent INT, points INT, end_date DATE, days_left INT, business_id INT, business_name NVARCHAR(120),
            city NVARCHAR(60), category_id INT, category_ar NVARCHAR(60), category_en NVARCHAR(60), category_icon VARCHAR(40), times_used INT);
        INSERT @found EXEC dbo.sp_search_offers @q = N'print';
    REVERT;
    SELECT @n = COUNT(*) FROM @found;
    INSERT @results VALUES (N'Web user can EXECUTE procedures (GRANT)', CASE WHEN @n >= 1 THEN 1 ELSE 0 END, CONCAT(@n, ' rows'));
END TRY BEGIN CATCH
    REVERT;
    INSERT @results VALUES (N'Web user can EXECUTE procedures (GRANT)', 0, ERROR_MESSAGE());
END CATCH;

BEGIN TRY
    EXECUTE AS USER = 'unicardpro_report';
        SELECT @n = COUNT(password_hash) FROM dbo.users;
    REVERT;
    INSERT @results VALUES (N'Report user cannot read password_hash', 0, N'select worked');
END TRY BEGIN CATCH
    REVERT;
    INSERT @results VALUES (N'Report user cannot read password_hash', CASE WHEN ERROR_NUMBER() IN (229, 230) THEN 1 ELSE 0 END, ERROR_MESSAGE());
END CATCH;

/* ---------- النتيجة ---------- */
SELECT test_no, CASE passed WHEN 1 THEN 'PASS' ELSE 'FAIL' END AS result, test_name, note
FROM @results ORDER BY test_no;

DECLARE @passed INT = (SELECT COUNT(*) FROM @results WHERE passed = 1);
DECLARE @total  INT = (SELECT COUNT(*) FROM @results);
PRINT CONCAT('TESTS PASSED ', @passed, ' / ', @total);
GO
