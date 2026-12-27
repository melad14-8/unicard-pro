@echo off
REM =====================================================================
REM  UniCard Pro - enable-mixed-mode.bat  (run once)
REM  Lets SQL Server accept SQL logins (user + password) in addition to
REM  Windows logins, so PHP can connect as the limited user unicardpro_web.
REM  Steps: 1) set LoginMode = 2 (Mixed)   2) restart the SQL Server service
REM  Needs Administrator rights to restart the service (Windows asks once).
REM  Log: logs\mixed-mode-log.txt
REM =====================================================================
setlocal EnableExtensions

REM ---- Ask Windows for Administrator rights if we do not have them ----
net session >nul 2>&1
if errorlevel 1 (
    powershell -NoProfile -Command "Start-Process -FilePath '%~f0' -Verb RunAs"
    exit /b
)

set "SERVER=localhost\SQLEXPRESS01"
set "SERVICE=MSSQL$SQLEXPRESS01"
set "DB_DIR=%~dp0"
set "LOG=%DB_DIR%logs\mixed-mode-log.txt"
if not exist "%DB_DIR%logs" mkdir "%DB_DIR%logs"

set "SQLCMD="
for /f "delims=" %%i in ('where sqlcmd 2^>nul') do if not defined SQLCMD set "SQLCMD=%%i"
if not defined SQLCMD for /r "C:\Program Files\Microsoft SQL Server\Client SDK\ODBC" %%i in (sqlcmd.exe) do if exist "%%i" set "SQLCMD=%%i"

echo UniCard Pro enable mixed mode %date% %time% > "%LOG%"
echo sqlcmd: %SQLCMD% >> "%LOG%"
if not defined SQLCMD (echo ERROR: sqlcmd not found >> "%LOG%" & goto end)

echo --- before --- >> "%LOG%"
"%SQLCMD%" -S %SERVER% -E -C -W -Q "SELECT CASE CAST(SERVERPROPERTY('IsIntegratedSecurityOnly') AS INT) WHEN 1 THEN 'Windows only' ELSE 'Mixed' END AS auth_mode" >> "%LOG%" 2>&1

echo --- set LoginMode = 2 --- >> "%LOG%"
"%SQLCMD%" -S %SERVER% -E -C -b -Q "EXEC master.dbo.xp_instance_regwrite N'HKEY_LOCAL_MACHINE', N'Software\Microsoft\MSSQLServer\MSSQLServer', N'LoginMode', REG_DWORD, 2;" >> "%LOG%" 2>&1
if errorlevel 1 (echo FAILED: registry write >> "%LOG%" & goto end)

echo --- restart service %SERVICE% --- >> "%LOG%"
net stop "%SERVICE%" /y >> "%LOG%" 2>&1
net start "%SERVICE%" >> "%LOG%" 2>&1
timeout /t 5 >nul

echo --- after --- >> "%LOG%"
"%SQLCMD%" -S %SERVER% -E -C -W -Q "SELECT CASE CAST(SERVERPROPERTY('IsIntegratedSecurityOnly') AS INT) WHEN 1 THEN 'Windows only' ELSE 'Mixed' END AS auth_mode" >> "%LOG%" 2>&1
echo DONE >> "%LOG%"

:end
echo Finished. See logs\mixed-mode-log.txt
timeout /t 5 >nul
