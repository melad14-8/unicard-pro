@echo off
REM =====================================================================
REM  UniCard Pro - start-unicardpro.bat   (double-click it after turning the computer on)
REM  1) SQL Server (SQLEXPRESS01): starts it if it is stopped (asks for admin once)
REM  2) Apache (XAMPP): starts it hidden in the background if it is not running
REM  3) Opens http://localhost/UniCardPro/ in the browser
REM =====================================================================
chcp 65001 >nul
setlocal EnableExtensions
for %%i in ("%~dp0..\..") do set "XAMPP=%%~fi"
set "SQLSVC=MSSQL$SQLEXPRESS01"

echo UniCard Pro - starting ...
echo.

REM ---- 1) SQL Server ----
sc query "%SQLSVC%" | find "RUNNING" >nul
if errorlevel 1 (
    echo [1/3] SQL Server is stopped - starting it ^(Windows asks for admin permission^) ...
    powershell -NoProfile -Command "Start-Process cmd -ArgumentList '/c net start \"%SQLSVC%\"' -Verb RunAs -Wait"
) else (
    echo [1/3] SQL Server is running.
)

REM ---- 2) Apache ----
tasklist /fi "imagename eq httpd.exe" | find /i "httpd.exe" >nul
if errorlevel 1 (
    echo [2/3] Starting Apache ...
    powershell -NoProfile -Command "Start-Process '%XAMPP%\apache\bin\httpd.exe' -WorkingDirectory '%XAMPP%\apache\bin' -WindowStyle Hidden"
    timeout /t 3 /nobreak >nul
) else (
    echo [2/3] Apache is running.
)

REM ---- 3) Check and open the site ----
set "HTTP=000"
for /f %%c in ('curl.exe -s -o nul -w "%%{http_code}" http://localhost/UniCardPro/Web-Programming-410432/') do set "HTTP=%%c"
if "%HTTP%"=="200" (
    echo [3/3] Website OK - opening http://localhost/UniCardPro/
    start "" "http://localhost/UniCardPro/"
    timeout /t 3 /nobreak >nul
) else (
    echo [3/3] The website did not answer ^(code %HTTP%^).
    echo       Open the XAMPP Control Panel, press Start next to Apache, and look at its log.
    pause
)
