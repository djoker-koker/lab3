@echo off
setlocal
cd /d "%~dp0"
docker info >nul 2>&1
if errorlevel 1 (
  echo Docker Engine is not running. Start Docker Desktop first.
  pause
  exit /b 1
)
if not exist backups mkdir backups
for /f %%i in ('powershell -NoProfile -Command "Get-Date -Format yyyyMMdd_HHmmss"') do set "STAMP=%%i"
echo Creating a database backup...
docker compose exec -T db sh -c "mysqldump -uroot -p$MYSQL_ROOT_PASSWORD --single-transaction $MYSQL_DATABASE" > "backups\nexcent_travel_%STAMP%.sql"
if errorlevel 1 (
  echo Backup failed. Check whether the database container is running.
) else (
  echo Backup saved in the backups folder.
)
pause
