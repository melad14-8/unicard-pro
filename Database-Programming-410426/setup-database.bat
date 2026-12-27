@echo off
REM =====================================================================
REM  UniCard Pro - setup-database.bat   (Database Programming 410426)
REM  Builds the whole database: runs sql\01 .. sql\11 in order with sqlcmd
REM  (Windows Authentication). Double-click it any time to rebuild from zero.
REM  Log: logs\setup-log.txt   (the test results are at the end)
REM =====================================================================
chcp 65001 >nul
setlocal EnableExtensions
set "RESULT=1"

REM ---- Change SERVER if your SQL Server instance has another name ----
set "SERVER=localhost\SQLEXPRESS01"

set "DB_DIR=%~dp0"
set "LOG=%DB_DIR%logs\setup-log.txt"
cd /d "%DB_DIR%"
if not exist logs mkdir logs

REM ---- Find sqlcmd ----
set "SQLCMD="
for /f "delims=" %%i in ('where sqlcmd 2^>nul') do if not defined SQLCMD set "SQLCMD=%%i"
if not defined SQLCMD for /r "C:\Program Files\Microsoft SQL Server\Client SDK\ODBC" %%i in (sqlcmd.exe) do if exist "%%i" set "SQLCMD=%%i"

echo UniCard Pro database setup %date% %time% > "%LOG%"
echo server: %SERVER% >> "%LOG%"
echo sqlcmd: %SQLCMD% >> "%LOG%"
if not defined SQLCMD (
    echo ERROR: sqlcmd not found >> "%LOG%"
    echo ERROR: sqlcmd not found. Install the SQL Server command line tools.
    goto end
)

echo.
echo  UniCard Pro - building database unicardpro_db on %SERVER%
echo  ------------------------------------------------------------
REM ---- SQL scripts in order. -b stops at the first error, -f 65001 = UTF-8 (Arabic text) ----
for %%f in (01-create-database.sql 02-tables.sql 03-functions.sql 04-views.sql 05-procedures-dml.sql 06-procedures-dql.sql 07-triggers.sql 08-security-dcl.sql 09-seed-data.sql 10-demo-queries.sql 11-tests.sql) do (
    echo.>> "%LOG%"
    echo ===== %%f =====>> "%LOG%"
    echo  Running %%f ...
    "%SQLCMD%" -S %SERVER% -E -C -b -I -f 65001 -W -s " | " -i "sql\%%f" >> "%LOG%" 2>&1
    if errorlevel 1 (
        echo FAILED: %%f>> "%LOG%"
        echo.
        echo  FAILED: %%f  - open logs\setup-log.txt to see the error
        goto end
    )
)

REM ---- Check that the website's limited login works (needs Mixed Mode) ----
echo.>> "%LOG%"
echo ===== login check: unicardpro_web =====>> "%LOG%"
"%SQLCMD%" -S %SERVER% -U unicardpro_web -P "ChangeMe-Web!123" -d unicardpro_db -C -W -Q "SELECT SUSER_SNAME() AS login_name, IS_ROLEMEMBER('app_role') AS in_app_role" >> "%LOG%" 2>&1
if errorlevel 1 (echo LOGIN CHECK FAILED - run enable-mixed-mode.bat once>> "%LOG%") else (echo LOGIN CHECK OK>> "%LOG%")

echo.>> "%LOG%"
echo ALL SCRIPTS FINISHED>> "%LOG%"
set "RESULT=0"
echo.
echo  DONE. Database is ready. Test results: end of logs\setup-log.txt
findstr /c:"TESTS PASSED" "%LOG%"

:end
if /i "%~1"=="nopause" exit /b %RESULT%
echo.
pause
