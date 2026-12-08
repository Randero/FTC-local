@echo off
rem Sets PHP_EXE to the newest WAMP PHP 8.3 / 8.4 / 8.5 (the system needs PHP 8.3 or newer), falling back to "php" on the PATH.
rem Used by the other scripts. To force a specific PHP, set PHP_EXE yourself before running them.
if defined PHP_EXE if exist "%PHP_EXE%" exit /b 0
set "PHP_EXE="
for %%V in (8.3 8.4 8.5) do for /f "delims=" %%D in ('dir /b /ad /o-n "C:\wamp64\bin\php\php%%V*" 2^>nul') do if not defined PHP_EXE if exist "C:\wamp64\bin\php\%%D\php.exe" set "PHP_EXE=C:\wamp64\bin\php\%%D\php.exe"
if not defined PHP_EXE for /f "delims=" %%P in ('where php 2^>nul') do if not defined PHP_EXE set "PHP_EXE=%%P"
if not defined PHP_EXE (
  echo PHP 8.3 or newer was not found. Install it in WAMP, or set PHP_EXE to the full path of php.exe.
  pause
  exit /b 1
)
exit /b 0
