@echo off
rem Starts the PRACTICE copy of the clinic for training nurses, with a temporary public address (see docs\TRAINING.md).
rem Double-click it. It never touches the real clinic data.
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0training.ps1" %*
