<?php

namespace Tests\Browser;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * หน้าวิเคราะห์ค่าน้ำ / ค่าไฟ — บันทึกการชำระ
 *  - รายการชำระด้านล่าง แสดงใน "เดือนที่เลือกตอนทำรายการ" (ไม่ใช่เดือนของวันที่จ่าย)
 *  - รายจ่ายในรายรับ-รายจ่าย ช่องรายละเอียด = ค่าน้ำ/ค่าไฟ เดือนก่อนหน้าของเดือนที่เลือก
 */
class UtilityPaymentMonthTest extends DuskTestCase
{
    public function test_บันทึกชำระค่าน้ำไฟ_แสดงในเดือนที่เลือก_รายละเอียดเดือนก่อนหน้า()
    {
        // สลิปทดสอบ (PNG 1x1)
        $slip = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'e2e-utility-slip.png';
        file_put_contents($slip, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='));

        $selected = Carbon::today()->startOfMonth()->subMonth();   // เดือนที่เลือกบนหน้า (กด ‹ 1 ครั้ง)
        $payDate = Carbon::today();                               // วันที่จ่าย = เดือนปัจจุบัน (คนละเดือนกับที่เลือก)
        $usageText = $selected->copy()->subMonth()->format('m/Y'); // รายละเอียด = เดือนก่อนหน้าของเดือนที่เลือก

        $cases = [
            ['page' => '/analysis/water', 'form' => '#insert_water_bill', 'table' => 'waters', 'prefix' => 'ค่าน้ำประปา', 'amount' => '876.54'],
            ['page' => '/analysis/elect', 'form' => '#insert_electricity_bill', 'table' => 'electricitys', 'prefix' => 'ค่าไฟฟ้า', 'amount' => '765.43'],
        ];

        $this->browse(function (Browser $browser) use ($cases, $slip, $selected, $payDate, $usageText) {
            $this->loginToBranch($browser);

            foreach ($cases as $c) {
                $maxId = (int) DB::table($c['table'])->max('id');

                $browser->visit($c['page'])->waitUntil('typeof onYearChange === "function"', 15)->pause(500);
                $this->assertNoServerError($browser);

                // เลือกเดือนก่อนหน้า ด้วยปุ่ม ‹
                $browser->click('.month-pill-btn[data-step="-1"]')->pause(800);
                $this->assertSame($selected->format('Y-m'), $browser->script("return $('input[name=month].p_search').val()")[0]);

                $browser->script("$('{$c['form']} [name=use_unit]').val('45'); $('{$c['form']} [name=amount]').val('{$c['amount']}');"
                    . " $('{$c['form']} [name=payment_date]').val('" . $payDate->format('d/m/Y') . "');");
                $browser->attach("{$c['form']} input[name=slip]", $slip);
                $browser->waitUntil("!document.getElementById('loadingOverlay') || getComputedStyle(document.getElementById('loadingOverlay')).display === 'none'", 20); // รอ overlay โหลดกราฟหายก่อนกด
                $browser->click("{$c['form']} button[type=submit]");
                $this->confirmSwal($browser, 'เพิ่มข้อมูล');
                $browser->waitForTextIn('.swal2-popup', 'เรียบร้อย', 15);

                $row = DB::table($c['table'])->where('id', '>', $maxId)->orderBy('id', 'desc')->first();
                $this->assertNotNull($row, "ต้องบันทึกแถวใน {$c['table']}");
                $this->assertSame($selected->format('Y-m-d'), $row->bill_month, 'bill_month = เดือนที่เลือก');
                $this->assertSame($payDate->format('Y-m-d'), $row->payment_date, 'วันที่จ่ายยังเป็นวันที่กรอก');

                $ie = DB::table('income_expenses')->find($row->ref_income_expense_id);
                $this->assertSame("{$c['prefix']} เดือน {$usageText} (45 หน่วย)", $ie->label, 'รายละเอียด = เดือนก่อนหน้าของเดือนที่เลือก');
                $this->assertSame($payDate->format('Y-m-d'), $ie->date, 'วันที่รายจ่าย = วันที่จ่ายจริง');

                // รายการชำระด้านล่าง: ขึ้นในเดือนที่เลือก ไม่ขึ้นในเดือนของวันที่จ่าย
                $browser->visit("{$c['page']}/payments?month=" . $selected->format('Y-m'))->assertSee($c['amount']);
                $browser->visit("{$c['page']}/payments?month=" . $payDate->format('Y-m'))->assertDontSee($c['amount']);

                // ไฟล์สลิปที่เทสอัปโหลด — ลบทิ้ง ไม่ให้ค้างในโฟลเดอร์ upload
                foreach (['upload/slip/', 'upload/expenses/'] as $dir) {
                    @unlink(public_path($dir . $row->slip));
                }
            }
        });

        @unlink($slip);
    }
}
