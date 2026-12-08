@echo off
rem Makes the clinic start by itself, quietly, whenever Windows starts on THIS computer (the clinic PC).
rem Nurses then only need to double-click the desktop icon to open the sign-in page.
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0create-shortcut.ps1" -Startup
pause
