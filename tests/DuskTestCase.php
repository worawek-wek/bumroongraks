<?php

namespace Tests;

use Facebook\WebDriver\Chrome\ChromeOptions;
use Facebook\WebDriver\Remote\DesiredCapabilities;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Laravel\Dusk\Browser;
use Laravel\Dusk\TestCase as BaseTestCase;

/**
 * E2E (Laravel Dusk) — รันผ่าน tests/Browser/run-e2e.ps1 เท่านั้น
 *   สคริปต์จะ: สร้าง DB เทสใหม่ (php artisan e2e:reset-db) -> เปิดเว็บเซิร์ฟเวอร์เทสที่ port 8001 ชี้ DB เทส -> รัน dusk
 *   เทสทุกตัวตรวจก่อนว่าใช้ DB เทส (ชื่อมี e2e) — กันเผลอไปแก้ข้อมูลจริง
 */
abstract class DuskTestCase extends BaseTestCase
{
    use CreatesApplication;

    // ผู้ใช้/สาขาที่ใช้เทส (ตั้งรหัสผ่านโดย App\Console\Commands\E2eResetDb)
    const USER_ID = 1;
    const USER_EMAIL = 'e2e@example.test';
    const USER_PASSWORD = 'e2e-secret';
    const BRANCH_ID = 1;

    /**
     * @beforeClass
     */
    public static function prepare(): void
    {
        // run-e2e.ps1 เปิด ChromeDriver ไว้ให้แล้ว (E2E_CHROMEDRIVER=1) — Dusk เปิดเองบน Windows แล้วต่อไม่ติดบ่อย
        if (! static::runningInSail() && empty($_SERVER['E2E_CHROMEDRIVER']) && !getenv('E2E_CHROMEDRIVER')) {
            // dusk:chrome-driver รุ่นใหม่แตกไฟล์ไว้ในโฟลเดอร์ chromedriver-win32/ (Dusk 7 หาที่ bin/chromedriver-win.exe)
            $driver = realpath(__DIR__.'/../vendor/laravel/dusk/bin/chromedriver-win32/chromedriver.exe');
            if ($driver) {
                static::useChromedriver($driver);
            }
            static::startChromeDriver();
        }
    }

    // โหมดเว็บจริง (tests/Browser/run-remote-smoke.ps1): อนุญาตเฉพาะเทสที่ "อ่านอย่างเดียว" — ไม่มีการบันทึก/แก้ข้อมูล
    const REMOTE_SAFE_TESTS = [\Tests\Browser\MenuSmokeTest::class, \Tests\Browser\RemoteVatSmokeTest::class];

    protected static function isRemote(): bool
    {
        return (bool) getenv('E2E_REMOTE');
    }

    protected function setUp(): void
    {
        if (static::isRemote()) {
            parent::setUp();
            if (!in_array(static::class, self::REMOTE_SAFE_TESTS, true)) {
                $this->markTestSkipped('โหมดเว็บจริง: รันเฉพาะ smoke test แบบอ่านอย่างเดียว');
            }
            Browser::$storeScreenshotsAt = base_path('tests/Browser/screenshots');
            return;
        }
        parent::setUp();
        $db = DB::getDatabaseName();
        if (!str_contains($db, 'e2e') || !str_contains((string) config('app.url'), ':8001')) {
            $this->fail("E2E ต้องรันผ่าน tests/Browser/run-e2e.ps1 (DB ตอนนี้ = $db, APP_URL = ".config('app.url').')');
        }
        Browser::$storeScreenshotsAt = base_path('tests/Browser/screenshots');
    }

    protected function driver(): RemoteWebDriver
    {
        $options = (new ChromeOptions)->addArguments(collect([
            '--window-size=1400,1000',
            '--lang=th-TH',
        ])->unless($this->hasHeadlessDisabled(), function (Collection $items) {
            return $items->merge(['--disable-gpu', '--headless=new']);
        })->all());

        $capabilities = DesiredCapabilities::chrome()->setCapability(ChromeOptions::CAPABILITY, $options);
        $capabilities->setCapability('goog:loggingPrefs', ['browser' => 'SEVERE']); // เก็บ JS error ไว้ตรวจ

        return RemoteWebDriver::create($_ENV['DUSK_DRIVER_URL'] ?? 'http://localhost:9515', $capabilities);
    }

    protected function hasHeadlessDisabled(): bool
    {
        return isset($_SERVER['DUSK_HEADLESS_DISABLED']) || isset($_ENV['DUSK_HEADLESS_DISABLED']);
    }

    // ===== helper ที่เทสใช้ร่วมกัน =====

    // login (ข้ามหน้าฟอร์ม) แล้วเลือกสาขา — ไปที่ Dashboard ของสาขา
    protected function loginToBranch(Browser $browser, $branchId = self::BRANCH_ID): Browser
    {
        if (static::isRemote()) {
            // เว็บจริง: ล็อกอินผ่านฟอร์มจริง (ไม่มีทางลัด /_dusk/login) ; บัญชี/สาขามาจาก env ที่ runner ตั้งให้ (ไม่เก็บลงไฟล์)
            $browser->visit('/login')->waitFor('#login-form #email', 20);
            $browser->type('#email', (string) getenv('E2E_REMOTE_USER'))->type('#password', (string) getenv('E2E_REMOTE_PASS'));
            $browser->click('#btn-login');
            $browser->waitUsing(30, 300, fn () => !str_contains($browser->driver->getCurrentURL(), '/login'), 'ล็อกอินเว็บจริงไม่สำเร็จ (เช็คบัญชี/รหัสผ่าน)');
            return $browser->visit('/dashboard/'.(getenv('E2E_REMOTE_BRANCH') ?: $branchId))->waitFor('.layout-page', 30);
        }
        return $browser->loginAs(self::USER_ID)
            ->visit('/dashboard/'.$branchId)
            ->waitFor('.layout-page', 15);
    }

    // หน้าที่เปิดอยู่ต้องไม่ใช่หน้า error ของ Laravel / PHP — คืนข้อความปัญหา (ว่าง = ปกติ)
    protected function serverErrorOf(Browser $browser): string
    {
        $title = (string) $browser->driver->getTitle();
        $body = (string) $browser->driver->executeScript('return document.body ? document.body.innerText.slice(0, 3000) : ""');
        foreach (['SQLSTATE', 'Whoops', 'Server Error', 'Undefined variable', 'Undefined array key', 'Call to a member function',
                  'Attempt to read property', 'ErrorException', 'QueryException', 'Page Expired', '404 | Not Found', '403 |'] as $needle) {
            if (stripos($title.' '.$body, $needle) !== false) {
                return $needle.': '.trim(preg_replace('/\s+/', ' ', mb_substr($body, 0, 200)));
            }
        }
        return '';
    }

    protected function assertNoServerError(Browser $browser): void
    {
        $error = $this->serverErrorOf($browser);
        $this->assertSame('', $error, 'หน้า '.$browser->driver->getCurrentURL().' error: '.$error);
    }

    // JS error ระดับ SEVERE ที่มาจากเว็บเราเอง (ไม่นับสคริปต์ภายนอก เช่น CDN / analytics)
    protected function jsErrorsOf(Browser $browser): array
    {
        $base = rtrim(config('app.url'), '/');
        return collect($browser->driver->manage()->getLog('browser'))
            ->filter(fn ($e) => ($e['level'] ?? '') === 'SEVERE')
            ->map(fn ($e) => (string) $e['message'])
            ->filter(fn ($m) => str_contains($m, $base) && !str_contains($m, 'favicon'))
            ->values()->all();
    }

    // กดปุ่ม "ตกลง" ของ SweetAlert2 (popup ยืนยัน)
    protected function confirmSwal(Browser $browser, $waitText = null): Browser
    {
        $browser->waitFor('.swal2-popup', 10);
        if ($waitText) {
            $browser->waitForTextIn('.swal2-popup', $waitText, 10);
        }
        return $browser->click('.swal2-confirm');
    }
}
