@echo off
rem Quick way to run the clinic without Apache: the site then opens at http://THIS-PC-NAME:8000 from any computer on the school network.
rem For daily use, serve the "public" folder from WAMP's Apache instead (see README, "Apache and clinic.local").
cd /d "%~dp0.."
call scripts\find-php.bat
if errorlevel 1 exit /b 1
echo Starting School Clinic on port 8000. Keep this window open. Press Ctrl+C to stop.
set PHP_CLI_SERVER_WORKERS=4
"%PHP_EXE%" artisan serve --host=0.0.0.0 --port=8000 --no-reload
