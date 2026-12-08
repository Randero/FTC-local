@echo off
rem Throws the PRACTICE data away and starts the training copy again with fresh made-up students, visits and stock.
rem Only the practice database (school_clinic_training) is reset. The real clinic data is never touched.
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0training.ps1" -Reset %*
