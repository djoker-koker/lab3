@echo off
setlocal
cd /d "%~dp0"
echo WARNING: This deletes the database volume, including users, feedback, orders and catalog changes.
echo The database will be recreated with the initial demo data.
set /p CONFIRM=Type RESET to continue: 
if /I not "%CONFIRM%"=="RESET" (
  echo Cancelled.
  pause
  exit /b 0
)
docker compose down -v
if errorlevel 1 (
  echo Could not stop Docker containers.
  pause
  exit /b 1
)
call "%~dp0START.bat"
