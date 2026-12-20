@echo off
setlocal
cd /d "%~dp0"
docker info >nul 2>&1
if errorlevel 1 (
  echo Docker Engine is not running. Start Docker Desktop first.
  pause
  exit /b 1
)
docker compose down
if errorlevel 1 echo Could not stop the containers. Check the Docker output.
if not errorlevel 1 echo Containers stopped. Database data has been preserved.
pause
