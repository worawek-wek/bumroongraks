<?php

namespace Tests\Browser;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * บิลค่าเช่า: ส่งบิล -> แบ่งจ่าย 2 งวด (งวดแรกโอนเงิน + เลือกบัญชี / งวดสองเงินสด) -> ยกเลิกใบเสร็จงวดสองจากหน้าบิล
 *   - งวดแรก: บิลยังค้างชำระ (7), ใบเสร็จเก็บช่องทางโอน + บัญชีธนาคาร + วันที่โอน
 *   - งวดสอง: ครบยอด -> บิลชำระแล้ว (5)
 *   - ยกเลิกใบเสร็จงวดสอง (หน้าบิลลบใบเสร็จทิ้ง) -> บิลกลับเป็นค้างชำระ (7) ใบเสร็จงวดแรกยังอยู่
 * ข้อมูล: บิลค่าเช่าไม่สมบูรณ์ (3) ของห้องรายเดือนที่มีผู้เช่า (เลือกคนละใบกับ MeterBillPaymentTest — id น้อยสุด)
 */
class BillSplitPaymentTest extends DuskTestCase
{
    private function fixtureBillId(): int
    {
        $id = DB::table('rent_bills as rb')
            ->join('rooms as r', 'r.id', '=', 'rb.ref_room_id')
            ->join('floors as f', 'f.id', '=', 'r.ref_floor_id')
            ->join('buildings as b', 'b.id', '=', 'f.ref_building_id')
            ->where('b.ref_branch_id', self::BRANCH_ID)
            ->where('rb.ref_type_id', 1)->where('rb.ref_status_id', 3)->where('rb.initial_bill', 0)
            ->where('r.status', 2)->where('r.booking_type', 2)
            ->whereColumn('r.ref_occupancy_id', 'rb.ref_occupancy_id')
            ->whereNotNull('rb.ref_contract_id')
            ->whereNotExists(fn ($q) => $q->from('receipts')->whereColumn('receipts.ref_rent_bill_id', 'rb.id'))
            ->orderBy('rb.id')
            ->value('rb.id');
        if (!$id) {
            $this->markTestSkipped('DB เทสไม่มีบิลค่าเช่าไม่สมบูรณ์ของห้องรายเดือน');
        }
        return (int) $id;
    }

    private function openBill(Browser $browser, $billId, $waitSelector): void
    {
        $browser->visit('/bill')->waitUntil('typeof view === "function" && typeof bootstrap !== "undefined"', 15);
        $browser->script("bootstrap.Modal.getOrCreateInstance(document.getElementById('invoice')).show(); view({$billId}, 'table');");
        $browser->waitFor($waitSelector, 20)->pause(300);
    }

    private function submitPayment(Browser $browser): void
    {
        $browser->script("$('#payment_bill').trigger('submit');");
        $this->confirmSwal($browser, 'ยืนยันการดำเนินการ?');
        $browser->waitForTextIn('.swal2-popup', 'บันทึกเรียบร้อยแล้ว', 20);
    }

    public function test_แบ่งจ่าย_โอนเงินพร้อมบัญชี_แล้วยกเลิกใบเสร็จ()
    {
        $billId = $this->fixtureBillId();

        $this->browse(function (Browser $browser) use ($billId) {
            $this->loginToBranch($browser);

            // ส่งบิล (ไม่สมบูรณ์ -> ค้างชำระ)
            $this->openBill($browser, $billId, '#incomplete_update');
            $browser->script("$('#incomplete_update').trigger('submit');");
            $this->confirmSwal($browser, 'ยืนยันการดำเนินการ?');
            $browser->waitForTextIn('.swal2-popup', 'บันทึกเรียบร้อยแล้ว', 15);
            $total = (float) DB::table('rent_bills')->where('id', $billId)->value('total');
            $this->assertGreaterThan(1, $total, 'ยอดบิลต้องมากกว่า 1 บาทถึงจะแบ่งจ่ายได้');
            $first = floor($total / 2);

            // ===== งวด 1: แบ่งจ่าย / โอนเงิน / เลือกบัญชี =====
            $bankId = (int) DB::table('banks')->orderBy('id')->value('id');
            $this->openBill($browser, $billId, '#payment_bill');
            $browser->script(<<<JS
                $('#checksplit').prop('checked', true).trigger('change');
                $('#billSplitTable tbody tr.bill-split-row').remove();
                billSplitAddRow('งวดที่ 1', {$first}, 0);
                $('#viewInvoice #defaultRadio2').prop('checked', true); togglePaymentFields();
                $('#ref_bank_id').val('{$bankId}').trigger('change');
            JS);
            $browser->assertVisible('#paymentDetails');
            $this->submitPayment($browser);

            $r1 = DB::table('receipts')->where('ref_rent_bill_id', $billId)->orderBy('id')->first();
            $this->assertNotNull($r1, 'ไม่มีใบเสร็จงวดแรก');
            $this->assertEquals(2, $r1->payment_format, 'ต้องบันทึกเป็นแบ่งจ่าย');
            $this->assertEquals(2, $r1->payment_channel, 'ต้องบันทึกเป็นโอนเงิน');
            $this->assertEquals($bankId, (int) $r1->ref_bank_id, 'บัญชีธนาคารที่โอนเข้าไม่ถูกบันทึก');
            $this->assertEquals(Carbon::today()->toDateString(), Carbon::parse($r1->payment_date)->toDateString());
            $this->assertEquals($first, (float) DB::table('payment_lists')->where('ref_payment_id', $r1->id)->where('document_type', 2)->sum('price'));
            $this->assertEquals(7, DB::table('rent_bills')->where('id', $billId)->value('ref_status_id'), 'จ่ายยังไม่ครบ บิลต้องยังค้างชำระ');

            // ===== งวด 2: ยอดที่เหลือ เงินสด =====
            $this->openBill($browser, $billId, '#payment_bill');
            $browser->assertSee($r1->receipt_number)
                ->assertDisabled('#payfull');
            $browser->script(<<<'JS'
                $('#checksplit').prop('checked', true).trigger('change');
                $('#billSplitTable tbody tr.bill-split-row').remove();
                billSplitFillRest();
                $('#viewInvoice #defaultRadio1').prop('checked', true); togglePaymentFields();
            JS);
            $rest = (float) $browser->driver->executeScript("return $('#billSplitTable .bill-split-price').toArray().reduce((s, x) => s + (parseFloat(x.value) || 0), 0);");
            $this->assertEquals($total - $first, $rest, 'ปุ่ม "ยอดคงเหลือ" ต้องเติมยอดที่ยังไม่ชำระ');
            $this->submitPayment($browser);

            $r2 = DB::table('receipts')->where('ref_rent_bill_id', $billId)->orderByDesc('id')->first();
            $this->assertNotEquals($r1->id, $r2->id);
            $this->assertEquals(1, $r2->payment_channel);
            $this->assertEquals(5, DB::table('rent_bills')->where('id', $billId)->value('ref_status_id'), 'จ่ายครบแล้วบิลต้องเป็นชำระแล้ว');

            // ===== ยกเลิกใบเสร็จงวด 2 จากหน้าบิล =====
            $browser->visit('/bill')->waitUntil('typeof view === "function" && typeof bootstrap !== "undefined"', 15);
            $browser->script("bootstrap.Modal.getOrCreateInstance(document.getElementById('invoice')).show(); view({$billId}, 'table');");
            $browser->waitForTextIn('#viewInvoice', $r2->receipt_number, 20);
            $this->assertTrue((bool) $browser->driver->executeScript("return $('#viewInvoice [onclick*=\"changeDeleteReceipt({$r2->id},\"]').length > 0;"), 'ไม่มีปุ่มยกเลิกใบเสร็จ');
            $browser->script("changeDeleteReceipt({$r2->id}, {$billId});");
            // ยกเลิก = ใบเสร็จเป็น "ยกเลิกแล้ว" (ไม่ลบ) + ต้องกรอกเหตุผลได้ในหน้าต่างบิล
            $browser->waitFor('.swal2-textarea', 10)
                ->type('.swal2-textarea', 'E2E ยกเลิกงวด 2')
                ->click('.swal2-confirm')
                ->waitForTextIn('.swal2-popup', 'ยกเลิก ใบเสร็จ เรียบร้อยแล้ว', 15);

            $r2After = DB::table('receipts')->where('id', $r2->id)->first();
            $this->assertNotNull($r2After, 'ใบเสร็จงวดสองต้องไม่ถูกลบ (เก็บไว้เป็นยกเลิกแล้ว)');
            $this->assertEquals(0, (int) $r2After->ref_status_id, 'ใบเสร็จงวดสองต้องเป็นยกเลิก');
            $this->assertSame('E2E ยกเลิกงวด 2', $r2After->cancel_remark);
            $this->assertNotNull(DB::table('income_expenses')->where('ref_receipt_id', $r2->id)->first(), 'รายการรายรับของงวดสองต้องยังอยู่ (แสดงยกเลิกแล้ว)');
            $this->assertNotNull(DB::table('receipts')->where('id', $r1->id)->where('ref_status_id', '!=', 0)->first(), 'ใบเสร็จงวดแรกต้องยังใช้ได้');
            $this->assertEquals(7, DB::table('rent_bills')->where('id', $billId)->value('ref_status_id'), 'ยกเลิกใบเสร็จแล้วบิลต้องกลับเป็นค้างชำระ');

            // ใบแจ้งหนี้แสดงใบเสร็จที่ยกเลิก (การ์ดแดง) + เหตุผล, ไม่มีปุ่มยกเลิกซ้ำ, และกลับมาชำระงวดที่เหลือได้
            $browser->waitFor('#viewInvoice .receipt-card-cancelled', 20)->pause(400);
            $browser->assertSeeIn('#viewInvoice .receipt-card-cancelled', $r2->receipt_number)
                ->assertSeeIn('#viewInvoice .receipt-card-cancelled', 'ยกเลิกแล้ว');
            $browser->script("$('#viewInvoice .receipt-card-cancelled .receipt-card-toggle').trigger('click');");
            $browser->pause(500)->assertSeeIn('#viewInvoice .receipt-card-cancelled', 'E2E ยกเลิกงวด 2');
            $this->assertFalse((bool) $browser->driver->executeScript("return $('#viewInvoice [onclick*=\"changeDeleteReceipt({$r2->id},\"]').length > 0;"), 'ใบที่ยกเลิกแล้วต้องไม่มีปุ่มยกเลิก');
            $browser->assertPresent('#viewInvoice #payment_bill');

            $this->assertSame([], $this->jsErrorsOf($browser), 'มี JS error ระหว่าง flow');
        });
    }
}
