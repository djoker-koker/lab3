@echo off
setlocal
cd /d "%~dp0"
chcp 65001 >nul

echo Nexcent Travel - UTF-8 text repair
echo.

for /f "delims=" %%i in ('docker compose ps --status running -q db 2^>nul') do set "DB_CONTAINER=%%i"
if not defined DB_CONTAINER (
  echo MySQL container is not running. Start the project with START.bat first.
  pause
  exit /b 1
)

echo Reapplying the initial catalog using UTF-8.
echo User accounts, feedback and orders will be preserved.
echo Demo catalog entries and their standard properties will be restored to the supplied values.
echo.
docker compose exec -T db mysql --default-character-set=utf8mb4 -uroot -pnexcent_root_2026 nexcent_travel < "%~dp0database\init.sql"
if errorlevel 1 (
  echo.
  echo Repair failed. If you changed MYSQL_ROOT_PASSWORD in .env, update the password in FIX_ENCODING.bat too.
  pause
  exit /b 1
)

echo.
echo UTF-8 repair completed. Refresh the browser with Ctrl+F5.
pause
