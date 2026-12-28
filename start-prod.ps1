# =============================================================
# start-prod.ps1 — build aset + jalankan aplikasi (produksi lokal)
#   Aset Vue di-build ke public/build lalu dilayani Laravel.
# Jalankan:  powershell -File start-prod.ps1
# Untuk Nginx penuh, lihat deploy/nginx.conf
# =============================================================
$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $MyInvocation.MyCommand.Path
Set-Location $root

$php = (Get-ChildItem "$env:LOCALAPPDATA\Microsoft\WinGet\Packages" -Recurse -Filter php.exe -ErrorAction SilentlyContinue | Select-Object -First 1).FullName
if (-not $php) { Write-Host 'PHP tidak ditemukan.' -ForegroundColor Red; exit 1 }

# ---------- Build frontend ----------
Write-Host 'Build aset frontend (vite build)…' -ForegroundColor Cyan
npm run build
if ($LASTEXITCODE -ne 0) { Write-Host 'Build gagal.' -ForegroundColor Red; exit 1 }

# ---------- Mode produksi Laravel ----------
$env:APP_ENV = 'production'
$env:APP_DEBUG = 'false'
& $php artisan config:cache
& $php artisan route:cache
& $php artisan view:cache

# ---------- MySQL ----------
$mysqlBin = 'C:\Program Files\MySQL\MySQL Server 8.4\bin'
try {
    & "$mysqlBin\mysqladmin.exe" -u root ping 2>$null | Out-Null
    if ($LASTEXITCODE -ne 0) { throw 'down' }
} catch {
    Start-Process -FilePath "$mysqlBin\mysqld.exe" -ArgumentList "--defaults-file=$env:LOCALAPPDATA\mysql-8.4-my.ini" -WindowStyle Hidden
    Start-Sleep -Seconds 4
}

Write-Host 'Aplikasi: http://127.0.0.1:8000' -ForegroundColor Green
& $php artisan serve --host=127.0.0.1 --port=8000
