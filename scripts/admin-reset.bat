@echo off
rem Applies the CLINIC_ADMIN_NAME / CLINIC_ADMIN_EMAIL / CLINIC_ADMIN_PASSWORD lines of .env to the super admin account.
rem Use it to change the super admin, or to recover access: edit those lines in .env, then double-click this file.
rem Leave CLINIC_ADMIN_PASSWORD empty to have a new strong password generated and saved into .env.
cd /d "%~dp0.."
call scripts\find-php.bat
if errorlevel 1 exit /b 1
"%PHP_EXE%" artisan clinic:admin
pause
