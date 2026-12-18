<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * เว็บจริง (อ่านอย่างเดียว) — ใบแจ้งหนี้/ใบเสร็จแยก V/N + VAT และปุ่มตั้งค่าบิล VAT หน้าบิลค่าเช่า
 *   รันผ่าน tests/Browser/run-remote-smoke.ps1 -Filter RemoteVatSmoke
 *   ไม่กดบันทึกอะไร: แค่สลับสาขา (session), อ่านค่าประเภทธุรกิจ, เปิดหน้าพิมพ์ใบแจ้งหนี้/ใบเสร็จ
 *   ในเครื่อง (ไม่ใช่โหมดเว็บจริง) ข้าม — ใช้ BillVatTest แทน
 */
class RemoteVatSmokeTest extends DuskTestCase
{
    public function test_เว็บจริง_ใบแจ้งหนี้และใบเสร็จ_vn_และปุ่มตั้งค่าบิล_vat()
    {
        if (!static::isRemote()) {
            $this->markTestSkipped('เฉพาะโหมดเว็บจริง');
        }

        $this->browse(function (Browser $browser) {
            $this->loginToBranch($browser);
            $html = $browser->driver->getPageSource();
            preg_match_all('#/room/set_branch/(\d+)#', $html, $m);
            $branches = array_values(array_unique($m[1]));
            $this->assertNotEmpty($branches, 'ไม่พบรายการสาขา');

            $report = [];
            $problems = [];
            $checkedInvoice = 0; $checkedReceipt = 0; $checkedPlain = 0;

            foreach ($branches as $b) {
                $browser->visit('/room/set_branch/'.$b)->waitFor('.layout-page', 30);
                $browser->visit('/setting/manage-bill');
                if (!$browser->element('#type')) {
                    $report[] = "สาขา $b: เปิดหน้าตั้งค่าบิลไม่ได้ (สิทธิ์?) — ข้าม";
                    continue;
                }
                $type = (string) $browser->driver->executeScript("return document.getElementById('type').value;");
                $vat = $type === '1';

                // หน้าบิลค่าเช่า: ปุ่มฟันเฟือง + id ใบแจ้งหนี้ในตาราง
                $browser->visit('/bill')->waitFor('.layout-page', 30)->pause(1000);
                $browser->waitUntil("(function(){var o=document.getElementById('loadingOverlay');return !o||getComputedStyle(o).display==='none';})()", 60);
                if (!$browser->element('#bill_setting_btn')) {
                    $problems[] = "สาขา $b: ไม่มีปุ่มฟันเฟือง #bill_setting_btn ที่หน้าบิล (โค้ดบน server ยังไม่อัปเดต?)";
                } else {
                    $browser->click('#bill_setting_btn')->waitForLink('ตั้งค่าบิล VAT', 5)->assertSeeLink('ตั้งค่าหัวบิล');
                    $browser->driver->executeScript("document.body.click();"); // ปิดเมนู
                }
                preg_match_all('#printPdf\((\d+)\)#', $browser->driver->getPageSource(), $im);
                $invoiceIds = array_slice(array_values(array_unique($im[1])), 0, 3);

                foreach ($invoiceIds as $id) {
                    $browser->visit('/pdf/invoice/'.$id)->pause(800);
                    $src = $browser->driver->getPageSource();
                    if (!str_contains($src, 'ใบแจ้งหนี้')) continue; // ไม่ใช่ใบแจ้งหนี้ปกติ (เช่นใบย้ายออก)
                    $hasVt = (bool) $browser->element('.vt-table');
                    if ($vat) {
                        // จด VAT: เฉพาะบิลค่าเช่ามีคอลัมน์ V/N — ใบที่มีต้องมีสรุปครบ
                        if ($hasVt) {
                            $checkedInvoice++;
                            foreach (['V/N*', 'NON-VAT Items', 'VAT Items', 'VAT amount'] as $t) {
                                if (!str_contains($src, $t)) $problems[] = "สาขา $b ใบแจ้งหนี้ $id: ไม่พบ '$t'";
                            }
                            $vn = $browser->driver->executeScript("return [...document.querySelector('.vt-table').querySelectorAll('tr')].slice(1).map(r => r.children[1].textContent.trim());");
                            foreach ($vn as $v) if (!in_array($v, ['V', 'N'], true)) $problems[] = "สาขา $b ใบแจ้งหนี้ $id: ค่า V/N ผิด '$v'";
                        }
                    } elseif ($hasVt) {
                        $problems[] = "สาขา $b (ไม่จด VAT) ใบแจ้งหนี้ $id: มีคอลัมน์ V/N ทั้งที่ไม่ควรมี";
                    } else {
                        $checkedPlain++;
                    }
                    if ($err = $this->serverErrorOf($browser)) $problems[] = "สาขา $b ใบแจ้งหนี้ $id: $err";
                }

                // ใบเสร็จ/ใบกำกับภาษี (จากรายงานใบกำกับภาษี) — เฉพาะสาขาจด VAT
                if ($vat) {
                    $listHtml = $browser->driver->executeAsyncScript(
                        "var done = arguments[arguments.length-1]; fetch('/report/tax-invoice/datatable', {credentials:'same-origin'}).then(r => r.text()).then(done).catch(e => done(''));"
                    );
                    preg_match_all('#printTaxInvoice\((\d+)\)#', (string) $listHtml, $rm);
                    foreach (array_slice(array_reverse(array_values(array_unique($rm[1]))), 0, 2) as $rid) {
                        $browser->visit('/pdf/receipt/'.$rid)->pause(800);
                        $src = $browser->driver->getPageSource();
                        if (!str_contains($src, 'ใบเสร็จรับเงิน/ใบกำกับภาษี')) continue;
                        $checkedReceipt++;
                        if (!$browser->element('.vt-table') || !str_contains($src, 'V/N*')) {
                            $problems[] = "สาขา $b ใบเสร็จ $rid: ใบกำกับภาษีไม่มีคอลัมน์ V/N";
                        }
                        if ($err = $this->serverErrorOf($browser)) $problems[] = "สาขา $b ใบเสร็จ $rid: $err";
                    }
                }
                $report[] = "สาขา $b: ".($vat ? 'จด VAT' : 'ไม่จด VAT (type '.$type.')').', ใบแจ้งหนี้ที่พบ '.count($invoiceIds);
            }

            fwrite(STDERR, "\n[RemoteVat]\n".implode("\n", $report)
                ."\nตรวจใบแจ้งหนี้แบบ V/N {$checkedInvoice} ใบ, ใบกำกับภาษี {$checkedReceipt} ใบ, ใบแจ้งหนี้สาขาไม่จด VAT {$checkedPlain} ใบ"
                ."\nปัญหา ".count($problems).":\n".implode("\n", $problems)."\n");
            $this->assertSame([], $problems);
        });
    }
}
