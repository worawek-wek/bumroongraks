<?php

namespace Tests\Browser;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * มิเตอร์ไฟ 3 เฟส (ตั้งค่าหอพัก > ข้อมูลหอพัก ต่อสาขา)
 *   - เปิด 3 เฟส x40 ที่หน้าข้อมูลหอพัก -> หน้ามิเตอร์ขึ้นป้าย "3 เฟส x40" (จดเลขหน้าปัดเหมือนเดิม)
 *   - บิลค่าเช่าที่ยังไม่สมบูรณ์: ค่าไฟ = (เลขใหม่ - เลขเก่า) x 40 x ราคาต่อหน่วย ; ชื่อรายการ "(เลขหน้าปัด 40 - 22 = 720 ยูนิต)" คูณ 40 เฉพาะหน่วยที่ใช้
 *   - หน้ามิเตอร์ ช่องหน่วยที่ใช้: บรรทัดที่ 2 "3 เฟส (หน่วยที่ใช้ x 40)"
 *   - ย้ายออก: /meter/unit-rate ส่งตัวคูณ 40
 *   - ปิด 3 เฟส -> บิลกลับมาคิดตามจริง (x1)
 */
class ElectricThreePhaseTest extends DuskTestCase
{
    // บิลค่าเช่าไม่สมบูรณ์ (3) ของห้องรายเดือนในสาขาเทส ที่มีมิเตอร์เดือนก่อนบิล และมีรายการค่าไฟ
    private function fixture(): object
    {
        $bills = DB::table('rent_bills as rb')
            ->join('rooms as r', 'r.id', '=', 'rb.ref_room_id')
            ->join('floors as f', 'f.id', '=', 'r.ref_floor_id')
            ->join('buildings as b', 'b.id', '=', 'f.ref_building_id')
            ->where('b.ref_branch_id', self::BRANCH_ID)
            ->where('rb.ref_type_id', 1)->where('rb.ref_status_id', 3)->where('rb.initial_bill', 0)
            ->where('r.status', 2)->where('r.booking_type', 2)
            ->whereColumn('r.ref_occupancy_id', 'rb.ref_occupancy_id')
            ->orderByDesc('rb.year')->orderByDesc('rb.month')->orderByDesc('rb.id')
            ->get(['rb.id as bill_id', 'rb.month', 'rb.year', 'r.id as room_id', 'r.how_to_cal_ele', 'r.ele_baht_per_unit', 'r.minimum_ele_bill', 'r.ele_monthly_rental']);
        foreach ($bills as $bill) {
            $d = Carbon::createFromDate((int) $bill->year, (int) $bill->month, 1)->subMonth();
            $meter = DB::table('meters')->where('ref_room_id', $bill->room_id)->where('month', (int) $d->month)->where('year', (int) $d->year)->first();
            if ($meter && $this->eleRow($bill->bill_id)) {
                $bill->meter_id = $meter->id;
                return $bill;
            }
        }
        $this->fail('DB เทสไม่มีบิลค่าเช่าไม่สมบูรณ์ที่มีมิเตอร์และรายการค่าไฟ');
    }

    private function eleRow($billId)
    {
        return DB::table('payment_lists')->where('ref_payment_id', $billId)->where('document_type', 1)
            ->where('title', 'like', '%Electrical rate%')->first();
    }

    // ยอดที่ควรได้ ตามวิธีคิดของห้อง (เหมือน BillController::utilityCharge)
    private function expectedPrice($fx, int $billedUnits): float
    {
        $actual = max(0, $billedUnits) * (float) $fx->ele_baht_per_unit;
        switch ((int) $fx->how_to_cal_ele) {
            case 1: return (float) $fx->ele_monthly_rental;
            case 4: return max($actual, (float) $fx->minimum_ele_bill);
            default: return $actual;
        }
    }

    private function openBill(Browser $browser, $billId): void
    {
        $browser->visit('/bill')->waitUntil('typeof view === "function" && typeof bootstrap !== "undefined"', 15);
        $browser->script("bootstrap.Modal.getOrCreateInstance(document.getElementById('invoice')).show(); view({$billId}, 'table');");
        $browser->waitFor('#incomplete_update', 20)->pause(300);
    }

    private function save3Phase(Browser $browser, bool $on): void
    {
        $browser->visit('/setting/dorm-info')->waitFor('#form_ele_3phase', 15)->pause(300);
        $browser->script("$('#ele_3phase').prop('checked', " . ($on ? 'true' : 'false') . ").trigger('change');");
        $browser->script("$('#form_ele_3phase').trigger('submit');");
        $this->confirmSwal($browser, 'ยืนยันการดำเนินการ?');
        $browser->waitForTextIn('.swal2-popup', 'บันทึกเรียบร้อยแล้ว', 15);
        $this->assertNoServerError($browser);
    }

    public function test_มิเตอร์ไฟ_3_เฟส_คูณ_40()
    {
        $fx = $this->fixture();

        $this->browse(function (Browser $browser) use ($fx) {
            $this->loginToBranch($browser);

            // ===== 1) เปิด 3 เฟส x40 =====
            $this->save3Phase($browser, true);
            $branch = DB::table('branchs')->where('id', self::BRANCH_ID)->first();
            $this->assertEquals(1, (int) $branch->ele_3phase);

            // หน้าข้อมูลหอพักโหลดใหม่ ต้องจำค่าเดิม
            $browser->refresh()->waitFor('#form_ele_3phase', 15);
            $this->assertTrue((bool) $browser->driver->executeScript("return $('#ele_3phase').is(':checked');"));
            $browser->assertMissing('#ele_3phase_multiplier')->assertSeeIn('#form_ele_3phase', '1 หน่วย = 40 ยูนิต'); // ตัวคูณตายตัว ไม่มีช่องกรอก

            // ===== 2) หน้ามิเตอร์: ป้าย 3 เฟส =====
            $browser->visit('/meter')->waitFor('#meter_electricity', 15);
            $browser->assertSeeIn('#meter_electricity', '3 เฟส x40');
            $browser->waitUntil("$('.electricity_table [id^=usage3p_ele_]').length > 0", 20);
            $pairs = $browser->script("return $('.electricity_table [id^=usage3p_ele_]').map(function(){ var k=this.id.replace('usage3p_ele_',''); return [[parseInt($('#usage_ele_'+k).text(),10)||0, parseInt(this.textContent,10)||0]]; }).get()")[0];
            foreach ($pairs as [$u, $u3]) { $this->assertSame($u * 40, $u3, 'ช่องหน่วยที่ใช้: 3 เฟส = หน่วยที่ใช้ x 40'); }

            // ===== 3) บิลไม่สมบูรณ์: ค่าไฟ x40 =====
            $this->openBill($browser, $fx->bill_id);
            $ele = $this->eleRow($fx->bill_id);
            // รูปแบบ: เลขหน้าปัด 40 - 22 → (40 - 22 = 720 ยูนิต) — คูณ 40 เฉพาะหน่วยที่ใช้ ไม่มีคำว่า "หน่วย x"
            $this->assertMatchesRegularExpression('/\((\d+) - (\d+) = (-?\d+) ยูนิต\)/u', $ele->title, 'ชื่อรายการค่าไฟ: '.$ele->title);
            $this->assertDoesNotMatchRegularExpression('/หน่วย x/u', $ele->title);
            preg_match('/\((\d+) - (\d+) = (-?\d+) ยูนิต\)/u', $ele->title, $m);
            $this->assertSame((int) $ele->unit, (int) $m[1], 'เลขใหม่ในชื่อรายการ = เลขหน้าปัด (ไม่คูณ)');
            $this->assertSame(((int) $m[1] - (int) $m[2]) * 40, (int) $m[3], 'ยูนิตที่ใช้ = (เลขใหม่ - เลขเก่า) x 40');
            $this->assertEquals($this->expectedPrice($fx, (int) $m[3]), (float) $ele->price, 'ค่าไฟต้องคิดจากยูนิตที่คูณ 40 แล้ว');
            $browser->assertSeeIn('#incomplete_update', '('.$m[1].' - '.$m[2].' = '.$m[3].' ยูนิต)');

            // ===== 4) ย้ายออก: ราคาต่อหน่วยส่งตัวคูณมาด้วย =====
            $browser->visit('/meter/unit-rate/'.$fx->room_id);
            $json = json_decode($browser->driver->executeScript('return document.body.innerText;'), true);
            $this->assertSame(40, (int) ($json['ele_multiplier'] ?? 0), 'unit-rate ต้องส่ง ele_multiplier = 40');

            // ===== 5) ปิด 3 เฟส -> คิดตามจริง =====
            $this->save3Phase($browser, false);
            $this->assertEquals(0, (int) DB::table('branchs')->where('id', self::BRANCH_ID)->value('ele_3phase'));
            $this->openBill($browser, $fx->bill_id);
            $ele = $this->eleRow($fx->bill_id);
            $this->assertDoesNotMatchRegularExpression('/หน่วย x/u', $ele->title, 'ปิด 3 เฟสแล้วต้องไม่มีตัวคูณ');
            $this->assertMatchesRegularExpression('/\((\d+) - (\d+) = (-?\d+) ยูนิต\)/u', $ele->title);
            preg_match('/\((\d+) - (\d+) = (-?\d+) ยูนิต\)/u', $ele->title, $m);
            $this->assertEquals($this->expectedPrice($fx, (int) $m[3]), (float) $ele->price, 'ปิด 3 เฟสแล้วค่าไฟคิดตามจริง');
            $browser->visit('/meter')->waitFor('#meter_electricity', 15);
            $browser->assertDontSeeIn('#meter_electricity', '3 เฟส');

            $this->assertSame([], $this->jsErrorsOf($browser), 'มี JS error');
        });
    }
}
