@echo off
chcp 65001 >nul
title نظام سند المالي - استعادة كلمة مرور مدير النظام
color 0E

cd /d "%~dp0"

set "PHP_BIN=D:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe"
if not exist "%PHP_BIN%" set "PHP_BIN=php"

cls
echo ======================================================================
echo    أداة استعادة كلمة المرور والحسابات لنظام سند المالي
echo ======================================================================
echo.

"%PHP_BIN%" artisan sanad:reset-password --make-admin

if errorlevel 1 goto :ERROR_EXIT

color 0A
echo.
echo ======================================================================
echo   [نجاح] تم تحديث الحساب بنجاح، يمكنك الآن تسجيل الدخول.
echo ======================================================================
echo.
pause
exit /b 0

:ERROR_EXIT
color 0C
echo.
echo [خطأ] حدث خطأ أثناء تنفيذ العملية.
pause
exit /b 1
