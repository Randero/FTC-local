@echo off
rem Stops the clinic website that the School Clinic icon started (the built-in server on port 8000).
rem This does not touch the database or any saved data.
powershell -NoProfile -ExecutionPolicy Bypass -Command "$c = Get-NetTCPConnection -LocalPort 8000 -State Listen -ErrorAction SilentlyContinue; if ($c) { Stop-Process -Id $c.OwningProcess -Force; 'The clinic website has been stopped.' } else { 'The clinic website was not running.' }"
pause
