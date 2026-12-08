@echo off
rem Runs Laravel's scheduler once. Schedule THIS file in Windows Task Scheduler to run every minute.
rem It triggers the daily database backup at the time set in Administration > School and clinic settings.
cd /d "%~dp0.."
call scripts\find-php.bat
if errorlevel 1 exit /b 1
"%PHP_EXE%" artisan schedule:run >> storage\logs\scheduler.log 2>&1
