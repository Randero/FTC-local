@echo off
rem Puts a "School Clinic" icon on the desktop. Nurses double-click it: it starts the system and opens the sign-in page.
rem Run once on each computer that will use the clinic.
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0create-shortcut.ps1"
pause
