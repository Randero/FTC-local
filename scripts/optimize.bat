@echo off
rem Run this after updating the system or editing .env.
rem It precompiles every page and caches settings and routes, so screens open instantly the first time.
rem (Laravel's own "view:cache" is not used: on Windows its compiled files are never reused. clinic:warm-views does it correctly.)
cd /d "%~dp0.."
call scripts\find-php.bat
if errorlevel 1 exit /b 1
"%PHP_EXE%" artisan optimize:clear
"%PHP_EXE%" artisan config:cache
"%PHP_EXE%" artisan route:cache
"%PHP_EXE%" artisan clinic:warm-views
echo Done.
pause
