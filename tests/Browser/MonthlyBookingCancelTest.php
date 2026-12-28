<?php

namespace Tests\Browser;

use Illuminate\Support\Facades\DB;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * ใบเสร็จค่าจองห้อง "รายเดือน" ยกเลิกได้ทุกกรณี แล้วชำระใหม่ตามปกติ:
 *   A) ก่อนเช็คอิน: ยกเลิกที่หน้าเช็คอิน (ใบเสร็จค่าจอง) → บิลค่าจองค้างชำระ → "ชำระค่าจองใหม่"
 *   B) หลังเช็คอิน + ทำสัญญา: ยกเลิกจากหน้าต่างรายละเอียดรายรับ → ชำระใหม่ที่แท็บสัญญาเช่า
 * ใบเสร็จที่ยกเลิก: สถานะ 0 + เหตุผล, รายการรายรับยังอยู่, ใบที่ยกเลิกแสดงเป็นการ์ดแดง
 */
class MonthlyBookingCancelTest extends DuskTestCase
{
    private function submitForm(Browser $browser, string $formId): void
    {
        $browser->script("document.getElementById('{$formId}').requestSubmit();");
    }

    private function activeRb($occId)
    {
        return DB::table('receipts')->where('ref_occupancy_id', $occId)->where('ref_type_id', 3)->where('ref_status_id', '!=', 0)->orderByDesc('id')->first();
    }

    private function payAgain(Browser $browser, int $billId, string $prefix = ''): void
    {
        $browser->waitFor("#obp_form_{$prefix}{$billId}", 20)->pause(800);
        $browser->assertSeeIn("#obp_form_{$prefix}{$billId}", 'ชำระค่าจองใหม่');
        $this->submitForm($browser, "obp_form_{$prefix}{$billId}");
        $this->confirmSwal($browser, 'ยืนยันการชำระ');
        $browser->waitForTextIn('.swal2-popup', 'ชำระเงิน เรียบร้อยแล้ว', 20);
    }

    public function test_ยกเลิกใบเสร็จค่าจองรายเดือน_แล้วชำระใหม่()
    {
        $room = DailyStayTest::emptyRooms(3)->last();
        if (!$room) {
            $this->markTestSkipped('DB เทสไม่มีห้องว่าง');
        }
        $guest = 'E2E ยกเลิกค่าจอง '.substr(uniqid(), -6);
        $idCard = '8'.str_pad((string) random_int(0, 999999999999), 12, '0', STR_PAD_LEFT);
        $today = now()->format('d/m/Y');

        $this->browse(function (Browser $browser) use ($room, $guest, $idCard, $today) {
            $this->loginToBranch($browser);

            // ===== จองรายเดือน (มัดจำ 1,000) =====
            $browser->visit('/room/reserve/'.$room->id)->waitFor("#start_stay_date{$room->id}", 20)->pause(800);
            $browser->script(<<<JS
                $('#reserve_one_room [name=name]').val('{$guest}');
                $('#reserve_one_room [name=phone]').val('+86 13812345678'); // เบอร์จีน 13 หลัก (ไม่จำกัด 10 หลักแล้ว)
                $('#reserve_one_room [name=id_card_number]').val('{$idCard}');
                $('#deposit').val('1000').trigger('input');
                $('#start_stay_date{$room->id}').datepicker('update', '{$today}').trigger('change');
                $('#period{$room->id}').val('12').trigger('input');
            JS);
            $browser->pause(1500);
            $this->submitForm($browser, 'reserve_one_room');
            $this->confirmSwal($browser, 'ยืนยันการดำเนินการ?');
            $browser->waitForTextIn('.swal2-popup', 'เพิ่มการจองเรียบร้อยแล้ว', 20);

            $occ = DB::table('occupancys as o')->join('room_for_rents as rfr', 'rfr.ref_occupancy_id', '=', 'o.id')
                ->where('rfr.ref_room_id', $room->id)->orderByDesc('o.id')->first(['o.*']);
            $this->assertEquals(2, $occ->booking_type);
            $this->assertSame('+86 13812345678', DB::table('renters')->join('room_for_rents', 'room_for_rents.ref_renter_id', '=', 'renters.id')->where('room_for_rents.ref_occupancy_id', $occ->id)->value('renters.phone'), 'เบอร์ต่างประเทศต้องบันทึกครบ');
            $bill = DB::table('rent_bills')->where('ref_occupancy_id', $occ->id)->where('ref_type_id', 3)->first();
            $rb1 = $this->activeRb($occ->id);
            $this->assertNotNull($rb1);
            $this->assertEquals(5, DB::table('rent_bills')->where('id', $bill->id)->value('ref_status_id'));

            // ===== A) ก่อนเช็คอิน: ยกเลิกที่หน้าเช็คอิน =====
            $browser->visit('/room/check-in-detail/'.$occ->id)->waitFor('#btn_check_in', 20)->pause(1000);
            $browser->script("changeDeleteReceipt({$rb1->id}, {$bill->id});");
            $browser->waitFor('.swal2-textarea', 10)->type('.swal2-textarea', 'E2E ยกเลิกค่าจอง ก่อนเช็คอิน')
                ->click('.swal2-confirm')->waitForTextIn('.swal2-popup', 'ยกเลิก ใบเสร็จ เรียบร้อยแล้ว', 15);
            $this->assertEquals(0, DB::table('receipts')->where('id', $rb1->id)->value('ref_status_id'), 'ใบเสร็จค่าจองต้องถูกยกเลิก');
            $this->assertSame('E2E ยกเลิกค่าจอง ก่อนเช็คอิน', DB::table('receipts')->where('id', $rb1->id)->value('cancel_remark'));
            $this->assertEquals(7, DB::table('rent_bills')->where('id', $bill->id)->value('ref_status_id'), 'บิลค่าจองต้องกลับเป็นค้างชำระ');
            $this->assertTrue(DB::table('income_expenses')->where('ref_receipt_id', $rb1->id)->exists(), 'รายการรายรับต้องยังอยู่');

            // หน้าโหลดใหม่ → การ์ดแดง + กล่องชำระค่าจองใหม่ → ชำระ
            $browser->visit('/room/check-in-detail/'.$occ->id)->waitFor('#btn_check_in', 20)->pause(800);
            $browser->assertPresent('.receipt-card-cancelled')->assertSee($rb1->receipt_number);
            $this->payAgain($browser, $bill->id);
            $rb2 = $this->activeRb($occ->id);
            $this->assertNotNull($rb2, 'ต้องมีใบเสร็จค่าจองใบใหม่ (ผูกกับการเข้าพัก)');
            $this->assertNotEquals($rb1->id, $rb2->id);
            $this->assertEquals(1000, (float) DB::table('payment_lists')->where('ref_payment_id', $rb2->id)->where('document_type', 2)->sum('price'));
            $this->assertEquals(5, DB::table('rent_bills')->where('id', $bill->id)->value('ref_status_id'), 'ชำระใหม่แล้วบิลค่าจองต้องชำระแล้ว');
            $this->assertTrue(DB::table('income_expenses')->where('ref_receipt_id', $rb2->id)->exists(), 'ใบใหม่ต้องมีรายการรายรับ');

            // ===== เช็คอิน + ทำสัญญา =====
            $browser->visit('/room/check-in-detail/'.$occ->id)->waitFor('#btn_check_in', 20)->pause(1000);
            $browser->script("document.getElementById('btn_check_in').click();");
            $this->confirmSwal($browser, 'ยืนยันการเช็คอิน?');
            $browser->waitUsing(20, 300, fn () => (int) DB::table('occupancys')->where('id', $occ->id)->value('status') === 2);
            $browser->pause(1500)->waitFor('#form_contract', 20)->pause(1000);
            $browser->script(<<<JS
                $('#contract_date').val('{$today}').trigger('change');
                $('#period').val('12').trigger('input').trigger('change');
                $('[name="contract[1][deposit][0][security_deposit]"]').val('9600').trigger('input');
                $('[name="contract[1][water_meter_start_living]"]').val('50');
                $('[name="contract[1][electricity_meter_start_living]"]').val('100');
            JS);
            $this->submitForm($browser, 'form_contract');
            $this->confirmSwal($browser, 'ยืนยันการดำเนินการ?');
            $browser->waitForTextIn('.swal2-popup', 'บันทึกสัญญาเรียบร้อยแล้ว', 20);
            $this->assertSame($rb2->receipt_number, DB::table('contracts')->where('ref_occupancy_id', $occ->id)->orderByDesc('id')->value('receipt_no'), 'สัญญาต้องอ้างอิงใบเสร็จค่าจองที่ใช้ได้ (ไม่ใช่ใบที่ยกเลิก)');

            // ===== B) หลังเช็คอิน: ยกเลิกจากหน้าต่างรายละเอียดรายรับ =====
            $ie2 = DB::table('income_expenses')->where('ref_receipt_id', $rb2->id)->first();
            $browser->visit('/income-expenses')->waitUntil('typeof reopenView === "function"', 15)->pause(500);
            $browser->script("reopenView({$ie2->id});");
            $browser->waitFor('#insurance.show #ie_btn_cancel', 15)->pause(400);
            $browser->click('#ie_btn_cancel');
            $browser->waitFor('.swal2-textarea', 10)->type('.swal2-textarea', 'E2E ยกเลิกค่าจอง หลังเช็คอิน')
                ->click('.swal2-confirm')->waitForTextIn('.swal2-popup', 'ยกเลิก ใบเสร็จ เรียบร้อยแล้ว', 15);
            $this->assertEquals(0, DB::table('receipts')->where('id', $rb2->id)->value('ref_status_id'));
            $this->assertEquals(7, DB::table('rent_bills')->where('id', $bill->id)->value('ref_status_id'), 'บิลค่าจองต้องกลับเป็นค้างชำระ');
            $this->assertNull($this->activeRb($occ->id));

            // ชำระใหม่ที่แท็บสัญญาเช่า (ผังห้อง)
            $browser->visit('/room')->waitUntil('typeof view === "function" && typeof bootstrap !== "undefined"', 15);
            $browser->script("bootstrap.Modal.getOrCreateInstance(document.getElementById('insurance')).show(); view({$room->id});");
            $browser->waitUntil("document.querySelector('#view .nav-pills') !== null && getComputedStyle(document.getElementById('loadingOverlay')).display === 'none'", 20)->pause(500);
            // ค่าจองค้าง → แท็บย้ายออกแจ้งเตือน + มีกล่องชำระ ; ส่งย้ายออกตรง ๆ ถูกปฏิเสธ (422) ห้องยังมีผู้พัก
            $browser->script("$('#view [data-bs-target=\"#navs-pills-top-MoveOut\"]').trigger('click');");
            $browser->waitFor('#move_out_booking_unpaid', 20)->assertPresent("#obp_form_mo{$bill->id}");
            $browser->script("window.__mo = null; $.post('/room/move-out-submit', {_token: $('#obp_form_mo{$bill->id}').closest('body').find('input[name=_token]').first().val(), room_id: {$room->id}}).always(function (a, b, c) { window.__mo = (c && c.status) || a.status; });");
            $browser->waitUntil('window.__mo !== null', 15);
            $this->assertEquals(422, $browser->driver->executeScript('return window.__mo;'), 'ค่าจองค้าง ต้องย้ายออกไม่ได้');
            $this->assertEquals(2, DB::table('occupancys')->where('id', $occ->id)->value('status'), 'ยังต้องเข้าพักอยู่');

            $browser->script("$('#view [data-bs-target=\"#navs-pills-top-contract\"]').trigger('click');");
            $browser->waitFor('#view .receipt-card-cancelled', 20);
            $this->payAgain($browser, $bill->id);
            $rb3 = $this->activeRb($occ->id);
            $this->assertNotNull($rb3);
            $this->assertEquals(5, DB::table('rent_bills')->where('id', $bill->id)->value('ref_status_id'));

            // ===== C) ยกเลิกอีกครั้งในหน้ารายรับ แล้วชำระใหม่ในหน้าต่างรายละเอียดนั้นเลย =====
            $ie3 = DB::table('income_expenses')->where('ref_receipt_id', $rb3->id)->first();
            $browser->visit('/income-expenses')->waitUntil('typeof reopenView === "function"', 15)->pause(500);
            $browser->script("reopenView({$ie3->id});");
            $browser->waitFor('#insurance.show #ie_btn_cancel', 15)->pause(400);
            $browser->click('#ie_btn_cancel');
            $browser->waitFor('.swal2-textarea', 10)->type('.swal2-textarea', 'E2E ยกเลิกครั้งที่ 3')
                ->click('.swal2-confirm')->waitForTextIn('.swal2-popup', 'ยกเลิก ใบเสร็จ เรียบร้อยแล้ว', 15);
            $browser->pause(300)->script("if (window.Swal && Swal.isVisible()) Swal.clickConfirm();");
            $browser->waitFor("#insurance.show #obp_form_ie{$bill->id}", 20);
            $this->payAgain($browser, $bill->id, 'ie');
            $rb4 = $this->activeRb($occ->id);
            $this->assertNotNull($rb4);
            $this->assertNotEquals($rb3->id, $rb4->id);
            $this->assertEquals(5, DB::table('rent_bills')->where('id', $bill->id)->value('ref_status_id'));
            $browser->pause(300)->script("if (window.Swal && Swal.isVisible()) Swal.clickConfirm();");
            $browser->waitForTextIn('#insurance.show', 'ชำระค่าจองใหม่แล้ว', 20)->assertSeeIn('#insurance', $rb4->receipt_number);

            $this->assertSame([], array_values(array_filter($this->jsErrorsOf($browser), fn ($e) => !str_contains($e, 'move-out-submit')))); // 422 ที่ตั้งใจให้เกิด
        });
    }

    public function test_ใบเสร็จค่าจองรายวัน_ยังยกเลิกไม่ได้()
    {
        // ระบบตอนนี้ออกใบเสร็จการจองรายวันเป็นค่าเช่า (type 1) — ใบเสร็จค่าจอง (type 3) ของรายวันจึงไม่มีใน DB
        //   ตรวจกฎโดยตรง: สร้างใบเสร็จค่าจองชั่วคราว (ใน transaction แล้วย้อนกลับ) ให้การจองรายวัน และรายเดือนเทียบกัน
        $daily = DB::table('occupancys')->where('booking_type', 1)->value('id');
        $monthly = DB::table('occupancys')->where('booking_type', 2)->value('id');
        $this->assertNotNull($daily, 'DB เทสไม่มีการจองรายวัน');
        $this->assertNotNull($monthly, 'DB เทสไม่มีการจองรายเดือน');

        $make = function ($occId) {
            $r = new \App\Models\Receipt();
            $r->ref_type_id = 3;
            $r->ref_status_id = 5;
            $r->ref_occupancy_id = $occId;
            $r->exists = true; // ทำเหมือนเป็นใบเสร็จที่บันทึกแล้ว (ไม่เขียนลง DB)
            return $r;
        };
        $this->assertTrue(\App\Support\Perm::isUncancellableReceipt($make($daily)), 'ค่าจองรายวันต้องยังล็อก (ยกเลิกไม่ได้)');
        $this->assertFalse(\App\Support\Perm::isUncancellableReceipt($make($monthly)), 'ค่าจองรายเดือนต้องยกเลิกได้');
    }
}
