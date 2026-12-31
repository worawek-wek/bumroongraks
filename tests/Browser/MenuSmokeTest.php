<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * Smoke test: เปิดทุกหน้าในเมนู (อ่านลิงก์จากเมนูจริงของหน้า Dashboard — เพิ่มเมนูใหม่ก็ถูกเทสอัตโนมัติ)
 *   แต่ละหน้าต้องไม่ขึ้นหน้า error (SQL / PHP / 404 / 403) และต้องไม่มี JS error จากสคริปต์ของเว็บเราเอง
 *   รวบรวมปัญหาทุกหน้าแล้วแจ้งครั้งเดียว (หน้าหนึ่งพังไม่หยุดหน้าอื่น)
 */
class MenuSmokeTest extends DuskTestCase
{
    public function test_ทุกหน้าในเมนูเปิดได้ไม่มี_error()
    {
        $this->browse(function (Browser $browser) {
            $this->loginToBranch($browser);

            $base = rtrim(config('app.url'), '/');
            $links = collect($browser->driver->executeScript(<<<'JS'
                return [...document.querySelectorAll('.layout-menu a[href], .menu-inner a[href], .layout-navbar a[href]')]
                    .map(a => a.href)
            JS))
                ->filter(fn ($u) => str_starts_with($u, $base.'/'))
                ->map(fn ($u) => strtok($u, '#'))
                ->reject(fn ($u) => preg_match('#/(logout|branch/add|pdf/|.*excel|.*export)#', $u))
                // ลิงก์เปลี่ยนสาขา (room/set_branch/{id}) ไม่เปิด — เดิมเปิดกลางทางแล้วหน้าที่เหลือถูกตรวจในสาขาอื่น
                // (พลาดบั๊กหน้าตรวจสอบที่เกิดเฉพาะข้อมูลสาขาที่ล็อกอิน)
                ->reject(fn ($u) => preg_match('#/(room/set_branch|dashboard)/\d+#', $u))
                // เว็บจริง: กันลิงก์ที่ชื่อสื่อว่าทำงานเปลี่ยนข้อมูล (แม้เป็น GET) ไว้ก่อน
                ->when(static::isRemote(), fn ($c) => $c->reject(fn ($u) => preg_match('#(delete|destroy|cancel|import|generate|create|reset|remove|clear|send|approve|confirm)#i', $u)))
                ->unique()->values();

            if (getenv('E2E_REMOTE_LIST')) { // โหมดดูรายการลิงก์ก่อน (ยังไม่เปิดหน้าใด)
                fwrite(STDERR, "\n[MenuSmoke] ลิงก์ที่จะเปิด ({$links->count()}):\n".$links->implode("\n")."\n");
                $this->assertTrue(true);
                return;
            }

            $this->assertGreaterThan(20, $links->count(), 'อ่านลิงก์เมนูได้น้อยผิดปกติ: '.$links->implode(', '));

            $problems = [];
            foreach ($links as $url) {
                $browser->driver->manage()->getLog('browser'); // ล้าง log ของหน้าก่อน
                $browser->visit($url);
                $browser->pause(800); // รอ ajax / datatable เริ่มโหลด
                // รอจน ajax ทั้งหมดของหน้าเสร็จจริง (ตารางที่โหลดตามหลัง เช่น ใบเสร็จในหน้าตรวจสอบ) — เดิมรอแค่ 0.8 วิ
                // ถ้า ajax ตอบ error หลังจากนั้น log จะถูกล้างตอนเปิดหน้าถัดไป → พลาดบั๊กใน datatable
                try {
                    $browser->waitUntil('!window.jQuery || jQuery.active === 0', 20);
                } catch (\Throwable $e) {
                    $problems[] = "$url -> ajax ไม่จบภายใน 20 วินาที";
                }
                $browser->pause(300);
                if ($error = $this->serverErrorOf($browser)) {
                    $problems[] = "$url -> $error";
                    continue;
                }
                if ($js = $this->jsErrorsOf($browser)) {
                    $problems[] = "$url -> JS: ".mb_substr(implode(' | ', $js), 0, 300);
                }
            }

            fwrite(STDERR, "\n[MenuSmoke] ตรวจ {$links->count()} หน้า, พบปัญหา ".count($problems)." หน้า\n");
            $this->assertSame([], $problems, "หน้าที่มีปัญหา:\n".implode("\n", $problems));
        });
    }
}
