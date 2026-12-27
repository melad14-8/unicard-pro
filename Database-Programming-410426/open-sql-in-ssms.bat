@echo off
REM =====================================================================
REM  UniCard Pro - open-sql-in-ssms.bat
REM  Opens all the SQL scripts of the project in SQL Server Management Studio,
REM  connected to unicardpro_db (Windows Authentication).
REM =====================================================================
setlocal EnableExtensions
set "SERVER=localhost\SQLEXPRESS01"
set "SQL=%~dp0sql"

set "SSMS="
for %%p in ("C:\Program Files\Microsoft SQL Server Management Studio 22\Release\Common7\IDE\SSMS.exe" "C:\Program Files\Microsoft SQL Server Management Studio 21\Release\Common7\IDE\SSMS.exe" "C:\Program Files (x86)\Microsoft SQL Server Management Studio 20\Common7\IDE\Ssms.exe" "C:\Program Files (x86)\Microsoft SQL Server Management Studio 19\Common7\IDE\Ssms.exe") do (
    if not defined SSMS if exist %%p set "SSMS=%%~p"
)
if not defined SSMS (
    echo SSMS was not found. Open the files in the sql folder manually.
    start "" "%SQL%"
    pause
    exit /b 1
)

start "" "%SSMS%" -S "%SERVER%" -d unicardpro_db -C -nosplash ^
 "%SQL%\01-create-database.sql" "%SQL%\02-tables.sql" "%SQL%\03-functions.sql" "%SQL%\04-views.sql" ^
 "%SQL%\05-procedures-dml.sql" "%SQL%\06-procedures-dql.sql" "%SQL%\07-triggers.sql" "%SQL%\08-security-dcl.sql" ^
 "%SQL%\09-seed-data.sql" "%SQL%\10-demo-queries.sql" "%SQL%\11-tests.sql"
