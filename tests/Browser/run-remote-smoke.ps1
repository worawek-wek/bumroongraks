# Smoke test บนเว็บจริง (อ่านอย่างเดียว: เปิดทุกหน้าในเมนู เช็ค server error / JS error — ไม่บันทึก/แก้ข้อมูล)
#   ตั้งบัญชีไว้ใน env ก่อนรัน (ไม่เก็บลงไฟล์ในโปรเจกต์):
#     $env:E2E_REMOTE_USER = 'อีเมล/ชื่อผู้ใช้' ; $env:E2E_REMOTE_PASS = 'รหัสผ่าน'
#   .\tests\Browser\run-remote-smoke.ps1 -Url https://bumroongraks.wek.orangeworkshop.info -Branch 1
#   -List   = แสดงรายการลิงก์ที่จะเปิดก่อน (ยังไม่เปิดหน้าใด)
#   -Headed = เปิดหน้าต่าง Chrome ให้เห็น
param([Parameter(Mandatory = $true)][string]$Url, [string]$Branch = '1', [string]$Filter = 'MenuSmokeTest', [switch]$List, [switch]$Headed)

$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent (Split-Path -Parent $PSScriptRoot)
Set-Location $root

if (-not $env:E2E_REMOTE_USER -or -not $env:E2E_REMOTE_PASS) {
    Write-Host 'กรุณาตั้ง $env:E2E_REMOTE_USER และ $env:E2E_REMOTE_PASS ก่อน' -ForegroundColor Red
    exit 1
}

$env:E2E_REMOTE = '1'
$env:E2E_REMOTE_BRANCH = $Branch
$env:APP_URL = $Url.TrimEnd('/')
if ($List) { $env:E2E_REMOTE_LIST = '1' }

$driver = Start-Process "$root\vendor\laravel\dusk\bin\chromedriver-win32\chromedriver.exe" -ArgumentList '--port=9515' -PassThru -WindowStyle Hidden
$env:E2E_CHROMEDRIVER = '1'
Start-Sleep -Seconds 3

try {
    $duskArgs = @("--filter=$Filter")
    if ($Headed) { $duskArgs += '--browse' }
    php artisan dusk @duskArgs
    $code = $LASTEXITCODE
} finally {
    Stop-Process -Id $driver.Id -Force -ErrorAction SilentlyContinue
    Remove-Item Env:E2E_REMOTE, Env:E2E_REMOTE_BRANCH, Env:E2E_REMOTE_LIST, Env:APP_URL, Env:E2E_CHROMEDRIVER -ErrorAction SilentlyContinue
}
exit $code
