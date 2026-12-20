@echo off
setlocal
cd /d "%~dp0"
powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0START.ps1"
set "RC=%ERRORLEVEL%"
echo.
if not "%RC%"=="0" echo Startup failed. Read the error message above.
pause
exit /b %RC%
