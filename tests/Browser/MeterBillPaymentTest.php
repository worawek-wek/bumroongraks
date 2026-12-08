<?php

namespace Tests\Browser;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * รอบบิลรายเดือน: จดมิเตอร์ -> บิลค่าเช่า (ไม่สมบูรณ์) คิดค่าน้ำตามมิเตอร์ -> ส่งบิล -> ชำระเต็มจำนวน (เงินสด) -> ใบเสร็จ
 * ข้อมูล: หาจาก DB เทส — บิลค่าเช่าสถานะ "ไม่สมบูรณ์" (3) ของห้องรายเดือนที่มีผู้เช่า ในสาขาเทส
 *         ที่มีแถวมิเตอร์ของเดือนก่อนบิล (บิลเดือน X คิดค่าน้ำ/ไฟจากมิเตอร์เดือน X-1)
 */
class MeterBillPaymentTest extends DuskTestCase
{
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
            ->whereNotNull('rb.ref_contract_id')
            ->orderByDesc('rb.year')->orderByDesc('rb.month')->orderByDesc('rb.id')
            ->get(['rb.id as bill_id', 'rb.month', 'rb.year', 'r.id as room_id', 'r.name as room_name', 'r.water_baht_per_unit', 'r.how_to_cal_water']);

        foreach ($bills as $bill) {
            $meterDate = Carbon::createFromDate((int) $bill->year, (int) $bill->month, 1)->subMonth();
            $meter = DB::table('meters')->where('ref_room_id', $bill->room_id)
                ->where('month', (int) $meterDate->format('m'))->where('year', (int) $meterDate->format('Y'))->first();
            $hasWaterRow = DB::table('payment_lists')->where('ref_payment_id', $bill->bill_id)->where('document_type', 1)
                ->where('title', 'like', '%Water rate%')->exists();
            if ($meter && $hasWaterRow) {
                $bill->meter_id = $meter->id;
                $bill->meter_month = $meterDate->format('Y-m');
                $bill->old_water = (int) $meter->water_unit;
                return $bill;
            }
        }
        $this->markTestSkipped('DB เทสไม่มีบิลค่าเช่าไม่สมบูรณ์ที่มีมิเตอร์เดือนก่อนหน้า');
    }

    // เปิดบิลใน modal ของหน้า /bill (หน้าจริงเปิดจากปุ่มในตาราง -> view(id))
    private function openBill(Browser $browser, $billId, $waitSelector): void
    {
        $browser->visit('/bill')->waitUntil('typeof view === "function" && typeof bootstrap !== "undefined"', 15);
        $browser->script("bootstrap.Modal.getOrCreateInstance(document.getElementById('invoice')).show(); view({$billId}, 'table');");
        $browser->waitFor($waitSelector, 20)->pause(300);
    }

    private function waterRow($billId)
    {
        return DB::table('payment_lists')->where('ref_payment_id', $billId)->where('document_type', 1)
            ->where('title', 'like', '%Water rate%')->first();
    }

    public function test_จดมิเตอร์_ส่งบิล_ชำระ_ออกใบเสร็จ()
    {
        $fx = $this->fixture();
        $newWater = $fx->old_water + 12; // ใช้น้ำเพิ่ม 12 หน่วยจากค่าเดิม (ไม่ติดลบแน่นอน)

        $this->browse(function (Browser $browser) use ($fx, $newWater) {
            $this->loginToBranch($browser);

            // ===== 1) จดมิเตอร์น้ำ =====
            $browser->visit('/meter')->waitUntil('typeof loadWaterData === "function"', 15);
            $browser->script("$('.p_water_search[name=month]').val('{$fx->meter_month}'); loadWaterData(water_page);");
            $input = ".water_table #room{$fx->meter_id}";
            $browser->waitFor($input, 20)->pause(300);
            $browser->script("$('{$input}').val('{$newWater}').trigger('input');");
            // แถวที่แก้แล้วยังไม่บันทึก ต้องขึ้นตัวนับ "ยังไม่บันทึก"
            $browser->assertSeeIn('.js-meter-dirty-count[data-type="water"]', 'ยังไม่บันทึก');
            $browser->script('updateRoomWater();');
            $browser->waitForTextIn('.swal2-popup', 'แก้ไข มิเตอร์น้ำ เรียบร้อยแล้ว', 15);
            // บันทึกแล้วตารางโหลดใหม่ -> เครื่องหมาย "ยังไม่บันทึก" ต้องหาย (ไม่งั้นออกจากหน้าจะโดนถามยืนยัน)
            $browser->waitUntil("meterDirtyCount('water') === 0 && $('{$input}').val() === '{$newWater}'", 15);
            $this->assertNoServerError($browser);
            $this->assertEquals($newWater, (int) DB::table('meters')->where('id', $fx->meter_id)->value('water_unit'), 'เลขมิเตอร์ไม่ถูกบันทึก');

            // ===== 2) เปิดบิล (ไม่สมบูรณ์) -> ค่าน้ำคิดจากเลขมิเตอร์ใหม่ -> ส่งบิล =====
            $this->openBill($browser, $fx->bill_id, '#incomplete_update');
            $water = $this->waterRow($fx->bill_id);
            $this->assertMatchesRegularExpression('/\(' . $newWater . ' - (\d+) = (-?\d+) ยูนิต\)/u', $water->title, 'หัวข้อค่าน้ำไม่ได้ใช้เลขมิเตอร์ใหม่');
            preg_match('/\(' . $newWater . ' - (\d+) = (-?\d+) ยูนิต\)/u', $water->title, $m);
            $this->assertSame($newWater - (int) $m[1], (int) $m[2], 'หน่วยที่ใช้ = เลขใหม่ - เลขตั้งต้น');
            if ((int) $fx->how_to_cal_water === 3) { // คิดตามจริง
                $this->assertEquals(max(0, (int) $m[2]) * (float) $fx->water_baht_per_unit, (float) $water->price, 'ค่าน้ำ = หน่วย x ราคาต่อหน่วย');
            }
            $browser->assertSeeIn('#incomplete_update', 'Water rate');

            $browser->script("$('#incomplete_update').trigger('submit');");
            $this->confirmSwal($browser, 'ยืนยันการดำเนินการ?');
            $browser->waitForTextIn('.swal2-popup', 'บันทึกเรียบร้อยแล้ว', 15);

            $bill = DB::table('rent_bills')->where('id', $fx->bill_id)->first();
            $this->assertEquals(7, $bill->ref_status_id, 'ส่งบิลแล้วต้องเป็นสถานะค้างชำระ (7)');
            $expectedTotal = DB::table('payment_lists')->where('ref_payment_id', $fx->bill_id)->where('document_type', 1)
                ->selectRaw('SUM(CASE WHEN discount = 1 THEN -price ELSE price END) as t')->value('t');
            $this->assertEquals((float) $expectedTotal, (float) $bill->total, 'ยอดรวมบิลต้องเท่ากับผลรวมรายการ');

            // ===== 3) ชำระเต็มจำนวน เงินสด =====
            $this->openBill($browser, $fx->bill_id, '#payment_bill');
            $browser->assertRadioSelected('payment_format', '1')
                ->assertRadioSelected('payment_channel', '1');
            $browser->script("$('#payment_bill').trigger('submit');");
            $this->confirmSwal($browser, 'ยืนยันการดำเนินการ?');
            $browser->waitForTextIn('.swal2-popup', 'บันทึกเรียบร้อยแล้ว', 20);
            $this->assertNoServerError($browser);

            $this->assertEquals(5, DB::table('rent_bills')->where('id', $fx->bill_id)->value('ref_status_id'), 'ชำระแล้วบิลต้องเป็นสถานะ 5');
            $receipt = DB::table('receipts')->where('ref_rent_bill_id', $fx->bill_id)->orderByDesc('id')->first();
            $this->assertNotNull($receipt, 'ไม่มีใบเสร็จ');
            $this->assertEquals(5, $receipt->ref_status_id);
            $this->assertEquals(1, $receipt->payment_channel);
            $this->assertEquals(Carbon::today()->toDateString(), Carbon::parse($receipt->payment_date)->toDateString());
            $this->assertEquals((float) $expectedTotal, (float) $receipt->amount, 'ยอดใบเสร็จต้องเท่ากับยอดบิล');
            $this->assertMatchesRegularExpression('/^RC/', (string) $receipt->receipt_number);

            // รายการในใบเสร็จ = รายการในบิล (คัดลอกมาเป็น document_type 2)
            $billRows = DB::table('payment_lists')->where('ref_payment_id', $fx->bill_id)->where('document_type', 1)->count();
            $receiptRows = DB::table('payment_lists')->where('ref_payment_id', $receipt->id)->where('document_type', 2)->count();
            $this->assertSame($billRows, $receiptRows, 'จำนวนรายการในใบเสร็จไม่ตรงกับบิล');

            // ===== 4) เปิดบิลที่ชำระแล้ว เห็นเลขใบเสร็จ + PDF ใบเสร็จเปิดได้ =====
            // ชำระครบแล้วไม่มีฟอร์มชำระ (#payment_bill) — รอแถบใบเสร็จแทน
            $browser->visit('/bill')->waitUntil('typeof view === "function" && typeof bootstrap !== "undefined"', 15);
            $browser->script("bootstrap.Modal.getOrCreateInstance(document.getElementById('invoice')).show(); view({$fx->bill_id}, 'table');");
            $browser->waitForTextIn('#viewInvoice', $receipt->receipt_number, 20);

            $this->assertSame([], $this->jsErrorsOf($browser), 'มี JS error ระหว่าง flow');

            // หน้าพิมพ์ใบเสร็จ (HTML สำหรับสั่งพิมพ์): เลขใบเสร็จ / ห้อง / ยอดรวม / จำนวนเงินตัวอักษร
            $browser->visit('/pdf/receipt/'.$receipt->id)->pause(500);
            $this->assertNoServerError($browser);
            $browser->assertSee($receipt->receipt_number)
                ->assertSee($fx->room_name)
                ->assertSee(number_format((float) $expectedTotal))
                ->assertSee('บาท');
        });
    }
}
