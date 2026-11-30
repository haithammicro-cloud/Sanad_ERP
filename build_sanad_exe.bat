@echo off
chcp 65001 >nul
title بناء حزمة التثبيت التنفيذية لنظام سند المالي (Sanad5_Setup.exe)
color 0B

cd /d "%~dp0"

set "PHP_BIN=D:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe"
if not exist "%PHP_BIN%" set "PHP_BIN=php"

cls
echo ======================================================================
echo    أداة بناء وتجهيز حزمة التثبيت التنفيذية لنظام سند المالي
echo ======================================================================
echo.

"%PHP_BIN%" packaging\build.php

if errorlevel 1 goto :ERROR_EXIT

color 0A
echo.
pause
exit /b 0

:ERROR_EXIT
color 0C
echo.
echo [خطأ] حدث خطأ أثناء بناء الحزمة.
pause
exit /b 1
