@echo off
rem ONE-STEP SETUP. Double-click this file after copying the project folder to the clinic PC.
rem   1. (optional) open .env in Notepad and set the CLINIC_* lines: school name, admin email / password, backup folder, DB password
rem   2. start WAMP (green icon)
rem   3. double-click setup.bat    (add the word  demo  at the end, e.g.  setup.bat demo, to load sample students)
rem It creates .env and the app key if missing, creates the database, tables and all master data,
rem creates the super admin from .env, and precompiles the pages. It is safe to run again.
cd /d "%~dp0.."
call scripts\find-php.bat
if errorlevel 1 exit /b 1

if not exist .env (
  copy .env.example .env >nul
  echo Created .env from .env.example.
)

if not exist vendor\autoload.php (
  where composer >nul 2>&1
  if errorlevel 1 (
    echo The "vendor" folder is missing and Composer is not installed. Install Composer from getcomposer.org, then run setup.bat again.
    pause
    exit /b 1
  )
  call composer install --no-dev --optimize-autoloader
)

findstr /b /c:"APP_KEY=base64:" .env >nul
if errorlevel 1 "%PHP_EXE%" artisan key:generate --force

set DEMO=
if /i "%~1"=="demo" set DEMO=--demo
"%PHP_EXE%" artisan clinic:install %DEMO%
if errorlevel 1 (
  echo.
  echo Setup stopped. Fix the problem above, then run setup.bat again.
  pause
  exit /b 1
)

echo.
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0create-shortcut.ps1"
echo.
echo Setup finished. Double-click the "School Clinic" icon on the desktop to start the system and open the sign-in page.
echo Your sign-in email and password are in .env (CLINIC_ADMIN_EMAIL and CLINIC_ADMIN_PASSWORD).
pause
