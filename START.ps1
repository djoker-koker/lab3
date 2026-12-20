$ErrorActionPreference = 'Stop'
Set-Location -LiteralPath $PSScriptRoot

function Fail([string]$Message) {
    Write-Host ''
    Write-Host ('ERROR: ' + $Message) -ForegroundColor Red
    exit 1
}

Write-Host 'NEXCENT TRAVEL - STARTUP' -ForegroundColor Cyan
Write-Host 'Checking Docker...'

if (-not (Get-Command docker -ErrorAction SilentlyContinue)) {
    Fail 'Docker CLI was not found. Open Docker Desktop and make sure Docker is installed.'
}

& docker info *> $null
if ($LASTEXITCODE -ne 0) {
    Fail 'Docker Engine is not running. Start Docker Desktop, wait until it says Engine running, then run START.bat again.'
}

& docker compose version *> $null
if ($LASTEXITCODE -ne 0) {
    Fail 'Docker Compose is unavailable. Update Docker Desktop to a current version.'
}

Write-Host ''
Write-Host 'Building the PHP app and starting MySQL. The first run can take several minutes...' -ForegroundColor Yellow
& docker compose up -d --build
if ($LASTEXITCODE -ne 0) {
    Fail 'Docker Compose could not start the project. Check the error shown above.'
}

Write-Host ''
Write-Host 'Waiting for MySQL to become healthy...'
$deadline = (Get-Date).AddMinutes(3)
$dbHealthy = $false
while ((Get-Date) -lt $deadline) {
    $dbStatus = (& docker inspect --format '{{.State.Health.Status}}' nexcent_lab3_db 2>$null | Out-String).Trim()
    if ($LASTEXITCODE -eq 0 -and $dbStatus -eq 'healthy') {
        $dbHealthy = $true
        break
    }
    if ($dbStatus -eq 'unhealthy') {
        break
    }
    Start-Sleep -Seconds 2
}

if (-not $dbHealthy) {
    Write-Host ''
    Write-Host 'Recent database logs:' -ForegroundColor Yellow
    & docker compose logs --tail=80 db
    Fail 'MySQL did not become ready. Send a screenshot of this window to ChatGPT.'
}

Write-Host 'Waiting for PHP and database migration...'
$deadline = (Get-Date).AddMinutes(2)
$webReady = $false
while ((Get-Date) -lt $deadline) {
    try {
        $response = Invoke-WebRequest -Uri 'http://localhost:8080/' -UseBasicParsing -TimeoutSec 5
        if ($response.StatusCode -eq 200) { $webReady = $true; break }
    } catch { Start-Sleep -Seconds 2 }
}
if (-not $webReady) {
    & docker compose logs --tail=80 web
    Fail 'PHP did not become ready. See the web container logs above.'
}
Write-Host ''
& docker compose ps
Write-Host ''
Write-Host 'The application is running:' -ForegroundColor Green
Write-Host 'Website:    http://localhost:8080'
Write-Host 'Admin:     http://localhost:8080/admin.php'
Write-Host ''
Start-Process 'http://localhost:8080'
exit 0
