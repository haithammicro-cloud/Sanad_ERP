@echo off
title Sanad 4 - Safe Database Reset Utility
color 0B

cd /d "%~dp0"

set "PHP_BIN=D:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe"
if not exist "%PHP_BIN%" set "PHP_BIN=php"

cls
"%PHP_BIN%" artisan sanad:reset-test-data
if errorlevel 1 goto :ERROR_EXIT

color 0A
echo.
echo   [*] Clearing application cache...
"%PHP_BIN%" artisan optimize:clear >nul 2>&1
echo.
echo ======================================================================
echo   [READY] Database is clean and ready for manual testing!
echo ======================================================================
echo.
pause
exit /b 0

:ERROR_EXIT
color 0C
echo.
pause
exit /b 1
