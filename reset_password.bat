@echo off
chcp 65001 > nul
setlocal enabledelayedexpansion
title نظام سند المالي - أداة إدارة المستخدمين واستعادة كلمة المرور
color 1F

:: ─── 1. التحقق الذكي من مسار PHP في النظام ومجلدات Laragon ───
where php >nul 2>nul
if %errorlevel% neq 0 (
    if exist "D:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe" (
        set "PATH=D:\laragon\bin\php\php-8.3.30-Win32-vs16-x64;%PATH%"
    ) else if exist "D:\laragon\bin\php\php-8.3*\php.exe" (
        for /d %%D in (D:\laragon\bin\php\php-8.3*) do set "PATH=%%D;%PATH%"
    ) else if exist "C:\laragon\bin\php\php-8.3*\php.exe" (
        for /d %%D in (C:\laragon\bin\php\php-8.3*) do set "PATH=%%D;%PATH%"
    ) else if exist "D:\laragon\bin\php\php-8.2*\php.exe" (
        for /d %%D in (D:\laragon\bin\php\php-8.2*) do set "PATH=%%D;%PATH%"
    ) else if exist "C:\laragon\bin\php\php-8.2*\php.exe" (
        for /d %%D in (C:\laragon\bin\php\php-8.2*) do set "PATH=%%D;%PATH%"
    )
)

:MENU
cls
:: جلب اسم قاعدة البيانات المتصلة حالياً
for /f "delims=" %%B in ('php artisan tinker --execute="echo config('database.connections.' . config('database.default') . '.database');"') do set "CURRENT_DB=%%B"
if "%CURRENT_DB%"=="" set "CURRENT_DB=Default (.env)"

echo ===============================================================================
echo                نظام سند المالي - صندوق الطرق والكباري
echo             أداة إدارة المستخدمين واستعادة كلمة المرور الفورية
echo ===============================================================================
echo   قاعدة البيانات النشطة حالياً: [ %CURRENT_DB% ]
echo ===============================================================================
echo.
echo   [1] استعراض قائمة المستخدمين المسجلين في القاعدة النشطة
echo   [2] إعادة تعيين كلمة المرور لمستخدم موجود (أو مدير النظام)
echo   [3] إنشاء حساب مدير عام جديد (Super Admin)
echo   [4] فتح المتصفح على شاشة تسجيل الدخول (127.0.0.1:8000)
echo   [5] تنظيف وإعادة بناء كاش النظام (Cache Clear)
echo   [6] تغيير / تبديل قاعدة البيانات المستهدفة مؤقتاً (Switch Database)
echo   [7] خروج
echo.
echo ===============================================================================
set /p choice="يرجى اختيار رقم العملية (1 - 7): "

if "%choice%"=="1" goto LIST_USERS
if "%choice%"=="2" goto RESET_PASSWORD
if "%choice%"=="3" goto CREATE_USER
if "%choice%"=="4" goto OPEN_BROWSER
if "%choice%"=="5" goto CLEAR_CACHE
if "%choice%"=="6" goto SWITCH_DATABASE
if "%choice%"=="7" goto EXIT

echo خيار غير صحيح، يرجى المحاولة مرة أخرى.
timeout /t 2 > nul
goto MENU

:LIST_USERS
cls
echo ===============================================================================
echo      استعراض المستخدمين في قاعدة البيانات: [ %CURRENT_DB% ]
echo ===============================================================================
echo.
php artisan tinker --execute="foreach (App\Models\User::with('roles')->get() as $u) { echo 'ID: ' . $u->id . ' | Name: ' . $u->name . ' | Email: ' . $u->email . ' | Roles: ' . ($u->roles->pluck('display_name')->implode(', ') ?: 'لا يوجد') . PHP_EOL; }"
echo.
pause
goto MENU

:RESET_PASSWORD
cls
echo ===============================================================================
echo      إعادة تعيين كلمة مرور مستخدم في قاعدة: [ %CURRENT_DB% ]
echo ===============================================================================
echo.
set /p user_email="أدخل البريد الإلكتروني أو رقم المعرف (ID) أو اسم المستخدم: "
if "%user_email%"=="" (
    echo لم يتم إدخال معرف المستخدم!
    pause
    goto MENU
)
set /p new_pass="أدخل كلمة المرور الجديدة (6 خانات على الأقل): "
if "%new_pass%"=="" (
    echo لم يتم إدخال كلمة المرور!
    pause
    goto MENU
)

echo.
echo جارٍ التحديث في قاعدة البيانات [%CURRENT_DB%]...
php artisan sanad:reset-password "%user_email%" "%new_pass%" --pin=SanadLocalEmergencyPin2026! --make-admin
echo.
pause
goto MENU

:CREATE_USER
cls
echo ===============================================================================
echo      إنشاء حساب مدير عام جديد في قاعدة: [ %CURRENT_DB% ]
echo ===============================================================================
echo.
set /p new_name="أدخل الاسم الكامل للمستخدم: "
set /p new_email="أدخل البريد الإلكتروني: "
set /p new_pass="أدخل كلمة المرور: "

if "%new_email%"=="" (
    echo لا يمكن ترك البريد الإلكتروني فارغاً!
    pause
    goto MENU
)

echo.
echo جارٍ إنشاء الحساب ومنح كامل الصلاحيات في قاعدة [%CURRENT_DB%]...
php artisan sanad:reset-password "%new_email%" "%new_pass%" --name="%new_name%" --create --make-admin --pin=SanadLocalEmergencyPin2026!
echo.
pause
goto MENU

:SWITCH_DATABASE
cls
echo ===============================================================================
echo                 تبديل قاعدة البيانات المستهدفة
echo ===============================================================================
echo.
echo القاعدة المتصلة حالياً: [ %CURRENT_DB% ]
echo.
echo يمكنك توجيه هذا الباتش للعمل على أي قاعدة بيانات أخرى في خادم MySQL
echo مثل: (sanad4, sanad5, sanad_archive, sandoq_live, test_db)
echo.
set /p new_target_db="اكتب اسم قاعدة البيانات الجديدة (أو اضغط Enter للعودة للافتراضي): "

if "%new_target_db%"=="" (
    set "DB_DATABASE="
    echo تم إعادة تعيين قاعدة البيانات للافتراضية المحددة في ملف .env
) else (
    set "DB_DATABASE=%new_target_db%"
    echo تم تحويل الاتصال مؤقتاً إلى قاعدة: [ %new_target_db% ]
)
echo.
pause
goto MENU

:OPEN_BROWSER
start http://127.0.0.1:8000/login
goto MENU

:CLEAR_CACHE
cls
echo ===============================================================================
echo                تنظيف وتحديث ذاكرة النظام المؤقتة (Cache)
echo ===============================================================================
echo.
php artisan optimize:clear
echo.
echo تم تنظيف الكاش بنجاح!
pause
goto MENU

:EXIT
exit
