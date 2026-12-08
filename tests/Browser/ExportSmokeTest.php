<?php

namespace Tests\Browser;

use Illuminate\Support\Facades\Route;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * ปุ่มส่งออก Excel / หน้าพิมพ์รายงาน (pdf/...) ทุกตัวที่ไม่มีพารามิเตอร์ใน URL
 * ยิงด้วย session ที่ login แล้ว (fetch ในเบราว์เซอร์) โดยใส่ช่วงวันที่/เดือนปัจจุบันแบบที่หน้าจอส่ง
 *   - ต้องได้ 200
 *   - Excel ต้องได้ไฟล์ spreadsheet (ไม่ใช่หน้า HTML error)
 *   - หน้าพิมพ์ต้องไม่มีข้อความ error ของ PHP/SQL
 * รายการ route อ่านจาก router จริง -> เพิ่มปุ่ม export ใหม่ก็ถูกเทสเอง
 */
class ExportSmokeTest extends DuskTestCase
{
    // export-excel-page = หน้าเว็บ ไม่ใช่ปุ่มส่งออก
    // export-excel/import-excel-user-leave = ตาราง user_leaves ไม่มีใน DB (ทั้ง DB หลักที่คัดลอกจาก production) — ระบบลางานยังไม่ได้ใช้
    private const SKIP = ['export-excel-page', 'export-excel/import-excel-user-leave'];

    private function exportUris(): array
    {
        return collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($r) => in_array('GET', $r->methods()))
            ->map(fn ($r) => $r->uri())
            ->filter(fn ($u) => !str_contains($u, '{'))
            ->filter(fn ($u) => preg_match('#(excel|export)#', $u) || str_starts_with($u, 'pdf/'))
            ->reject(fn ($u) => in_array($u, self::SKIP))
            ->unique()->sort()->values()->all();
    }

    public function test_ส่งออก_excel_และหน้าพิมพ์รายงานทุกตัว_ไม่_error()
    {
        $uris = $this->exportUris();
        $this->assertNotEmpty($uris);

        $this->browse(function (Browser $browser) use ($uris) {
            $this->loginToBranch($browser);

            // พารามิเตอร์ที่หน้าจอส่งบ่อย ๆ (controller ที่ไม่ใช้ก็ไม่สนใจ)
            $m = now()->format('Y-m');
            $query = http_build_query([
                'month' => $m, 'year' => now()->format('Y'),
                'start_date' => now()->startOfMonth()->format('d/m/Y'), 'end_date' => now()->endOfMonth()->format('d/m/Y'),
                'date_start' => now()->startOfMonth()->format('d/m/Y'), 'date_end' => now()->endOfMonth()->format('d/m/Y'),
                'building' => 'all', 'floor' => 'all', 'status' => 'all', 'search' => '',
            ]);

            $browser->driver->manage()->timeouts()->setScriptTimeout(240);
            $results = $browser->driver->executeAsyncScript(<<<'JS'
                var uris = arguments[0], query = arguments[1], done = arguments[arguments.length - 1];
                var out = [];
                (async function () {
                    for (const u of uris) {
                        try {
                            const r = await fetch('/' + u + '?' + query, {credentials: 'same-origin'});
                            const type = r.headers.get('content-type') || '';
                            let text = '';
                            if (type.includes('html') || type.includes('json') || type.includes('text')) {
                                text = (await r.text()).slice(0, 200000);
                            }
                            out.push({uri: u, status: r.status, type: type, url: r.url, text: text});
                        } catch (e) {
                            out.push({uri: u, status: 0, type: '', url: '', text: String(e)});
                        }
                    }
                    done(out);
                })();
            JS, [$uris, $query]);

            $problems = [];
            foreach ($results as $r) {
                $u = $r['uri'];
                if ($r['status'] !== 200) {
                    $problems[] = "{$u}: HTTP {$r['status']}";
                    continue;
                }
                if (str_contains($r['url'], '/login')) {
                    $problems[] = "{$u}: ถูกเด้งไปหน้า login";
                    continue;
                }
                $isExcelRoute = (bool) preg_match('#(excel|export)#', $u);
                $isFile = str_contains($r['type'], 'spreadsheet') || str_contains($r['type'], 'excel')
                       || str_contains($r['type'], 'octet-stream') || str_contains($r['type'], 'pdf') || str_contains($r['type'], 'csv');
                if ($isExcelRoute && !$isFile) {
                    $problems[] = "{$u}: ไม่ได้ไฟล์ (content-type: {$r['type']})";
                    continue;
                }
                if (!$isFile && preg_match('/SQLSTATE|Whoops|Server Error|Undefined (variable|index|array key|offset|property)|Call to (a member|undefined)|ErrorException|Attempt to read property/u', $r['text'], $mm)) {
                    $problems[] = "{$u}: พบ '{$mm[0]}' ในหน้า";
                }
            }

            fwrite(STDERR, "\n[ExportSmoke] ตรวจ ".count($results)." ลิงก์, พบปัญหา ".count($problems)." ลิงก์\n");
            $this->assertSame([], $problems, "ลิงก์ส่งออก/หน้าพิมพ์ที่มีปัญหา:\n".implode("\n", $problems));
        });
    }
}
