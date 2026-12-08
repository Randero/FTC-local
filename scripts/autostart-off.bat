@echo off
rem Stops the clinic from starting by itself when Windows starts.
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0create-shortcut.ps1" -RemoveStartup
pause
