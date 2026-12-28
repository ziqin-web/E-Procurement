# =============================================================
# start-dev.ps1 — jalankan seluruh stack E-Procurement (dev)
#   1. MySQL (bila belum jalan)
#   2. Laravel  : php artisan serve  → http://127.0.0.1:8000
#   3. Frontend : npm run dev (Vite) → hot reload
# Jalankan dari folder eprocurement:  powershell -File start-dev.ps1
# =============================================================
$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $MyInvocation.MyCommand.Path
Set-Location $root

# ---------- 1. PHP (winget) ----------
$php = (Get-ChildItem "$env:LOCALAPPDATA\Microsoft\WinGet\Packages" -Recurse -Filter php.exe -ErrorAction SilentlyContinue | Select-Object -First 1).FullName
if (-not $php) { Write-Host 'PHP tidak ditemukan. Instal dulu: winget install PHP.PHP' -ForegroundColor Red; exit 1 }
Write-Host "PHP : $php" -ForegroundColor Cyan

# ---------- 2. MySQL ----------
$mysqlBin = 'C:\Program Files\MySQL\MySQL Server 8.4\bin'
$myIni = "$env:LOCALAPPDATA\mysql-8.4-my.ini"
$mysqlUp = $false
try {
    & "$mysqlBin\mysqladmin.exe" -u root ping 2>$null | Out-Null
    if ($LASTEXITCODE -eq 0) { $mysqlUp = $true }
} catch { }

if (-not $mysqlUp) {
    Write-Host 'MySQL : memulai server…' -ForegroundColor Cyan
    Start-Process -FilePath "$mysqlBin\mysqld.exe" -ArgumentList "--defaults-file=$myIni" -WindowStyle Hidden
    Start-Sleep -Seconds 4
} else {
    Write-Host 'MySQL : sudah berjalan' -ForegroundColor Green
}

# ---------- 3. Cek dependensi Node ----------
if (-not (Test-Path 'node_modules')) {
    Write-Host 'Node  : node_modules belum ada — npm install…' -ForegroundColor Cyan
    npm install
}

# ---------- 4. Vite dev server ----------
Write-Host 'Vite  : npm run dev (port 5173)…' -ForegroundColor Cyan
Start-Process -FilePath 'cmd.exe' -ArgumentList "/c cd /d `"$root`" && npm run dev" -WindowStyle Minimized

# ---------- 5. Laravel ----------
Write-Host 'Laravel: php artisan serve (port 8000)…' -ForegroundColor Cyan
Start-Sleep -Seconds 2
$url = 'http://127.0.0.1:8000'
Start-Process $url

& $php artisan serve --host=127.0.0.1 --port=8000
