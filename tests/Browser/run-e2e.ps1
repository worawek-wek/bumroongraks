# รัน E2E (Laravel Dusk) ทั้งชุด
#   .\tests\Browser\run-e2e.ps1                    รันทุกเทส (เบื้องหลัง ไม่เปิดหน้าต่าง)
#   .\tests\Browser\run-e2e.ps1 -Headed            เปิดหน้าต่าง Chrome ให้เห็นทุกขั้น
#   .\tests\Browser\run-e2e.ps1 -Filter BillVat    รันเฉพาะเทสที่ชื่อตรง
#   .\tests\Browser\run-e2e.ps1 -KeepDb            ไม่สร้าง DB เทสใหม่ (เร็วขึ้น)
#
# ขั้นตอน: 1) คัดลอก DB หลัก -> bumroongraks_e2e  2) เปิดเว็บเทสที่ http://127.0.0.1:8001 (ชี้ DB เทส)  3) php artisan dusk
# DB หลักไม่ถูกแก้ — ทุกอย่างที่เทสบันทึกอยู่ใน bumroongraks_e2e
param([string]$Filter = '', [switch]$Headed, [switch]$KeepDb)

$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent (Split-Path -Parent $PSScriptRoot)
Set-Location $root

if (-not $KeepDb) {
    php artisan e2e:reset-db
    if ($LASTEXITCODE -ne 0) { exit 1 }
}

# env ของเว็บเทส + ตัวเทส (ค่า env จริงของ process มาก่อนค่าใน .env)
$env:DB_DATABASE = 'bumroongraks_e2e'
$env:APP_URL = 'http://127.0.0.1:8001'
$env:MAIL_MAILER = 'log'

php artisan view:clear | Out-Null
$router = "$root\vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php"   # ต้องรันจากโฟลเดอร์ public (เหมือน artisan serve)
$server = Start-Process php -ArgumentList '-S', '127.0.0.1:8001', $router -WorkingDirectory "$root\public" -PassThru -WindowStyle Hidden
$driver = Start-Process "$root\vendor\laravel\dusk\bin\chromedriver-win32\chromedriver.exe" -ArgumentList '--port=9515' -PassThru -WindowStyle Hidden
$env:E2E_CHROMEDRIVER = '1'
Start-Sleep -Seconds 3

try {
    $duskArgs = @()
    if ($Headed) { $duskArgs += '--browse' }
    if ($Filter) { $duskArgs += "--filter=$Filter" }
    php artisan dusk @duskArgs
    $code = $LASTEXITCODE
} finally {
    Stop-Process -Id $server.Id -Force -ErrorAction SilentlyContinue
    Stop-Process -Id $driver.Id -Force -ErrorAction SilentlyContinue
    Remove-Item Env:DB_DATABASE, Env:APP_URL, Env:MAIL_MAILER, Env:E2E_CHROMEDRIVER -ErrorAction SilentlyContinue
}
exit $code
