<?php

namespace Tests\Browser;

use Illuminate\Support\Facades\DB;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * ห้องรายเดือนครบวงจร:
 *   จอง (มัดจำ) -> เช็คอิน -> ทำสัญญา (เงินประกัน + เลขมิเตอร์เข้าอยู่) -> ชำระบิลแรกเข้า -> ชำระค่าประกัน
 *   -> บิลย้ายออก (ค่าใช้จ่าย + ส่วนลด) -> ชำระบิลย้ายออก -> ย้ายออก (คืนเงินประกัน) -> ห้องว่าง
 * ข้อมูล: ห้องว่างในสาขาเทส (คนละห้องกับ DailyStayTest)
 *
 * หมายเหตุ: หลายหน้าในผังห้องโหลด jQuery ซ้ำ -> handler ผูกกับ jQuery ตัวแรก
 *           ส่งฟอร์มด้วย native requestSubmit() ให้เหมือนผู้ใช้กดปุ่ม (ไม่ใช้ $(form).trigger('submit'))
 */
class MonthlyStayTest extends DuskTestCase
{
    private function submitForm(Browser $browser, string $formId): void
    {
        $browser->script("document.getElementById('{$formId}').requestSubmit();");
    }

    private function openRoomModal(Browser $browser, int $roomId): void
    {
        $browser->visit('/room')->waitUntil('typeof view === "function" && typeof bootstrap !== "undefined"', 15);
        $browser->script("bootstrap.Modal.getOrCreateInstance(document.getElementById('insurance')).show(); view({$roomId});");
        $browser->waitUntil("document.querySelector('#view .nav-pills') !== null && getComputedStyle(document.getElementById('loadingOverlay')).display === 'none'", 20)->pause(500);
    }

    private function bill($occId, $type, $initial = null)
    {
        return DB::table('rent_bills')->where('ref_occupancy_id', $occId)->where('ref_type_id', $type)
            ->when($initial !== null, fn ($q) => $q->where('initial_bill', $initial))->orderBy('id')->first();
    }

    public function test_จอง_เช็คอิน_สัญญา_ชำระ_ย้ายออก_รายเดือน()
    {
        $rooms = DailyStayTest::emptyRooms(2);
        $room = $rooms->last();
        if (!$room) {
            $this->markTestSkipped('DB เทสไม่มีห้องว่าง');
        }
        $guest = 'E2E รายเดือน '.substr(uniqid(), -6);
        $idCard = '9'.str_pad((string) random_int(0, 999999999999), 12, '0', STR_PAD_LEFT);
        $today = now()->format('d/m/Y');

        $this->browse(function (Browser $browser) use ($room, $guest, $idCard, $today) {
            $this->loginToBranch($browser);

            // ===== 1) จองรายเดือน (มัดจำ 1,000) =====
            $browser->visit('/room/reserve/'.$room->id)->waitFor("#start_stay_date{$room->id}", 20)->pause(800);
            $browser->script(<<<JS
                $('#reserve_one_room [name=name]').val('{$guest}');
                $('#reserve_one_room [name=phone]').val('0811111111');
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
            $this->assertNotNull($occ, 'ไม่มีการจอง');
            $this->assertEquals(2, $occ->booking_type);
            $this->assertEquals(1, $occ->status);
            $this->assertEquals(1, DB::table('rooms')->where('id', $room->id)->value('status'), 'ห้องต้องเป็นสถานะจอง');
            $bookingBill = $this->bill($occ->id, 3);
            $this->assertNotNull($bookingBill, 'ต้องมีบิลค่าจอง');
            $this->assertEquals(1000, (float) $bookingBill->total);
            $this->assertTrue(DB::table('receipts')->where('ref_occupancy_id', $occ->id)->where('ref_type_id', 3)->where('ref_status_id', 5)->exists(), 'ต้องมีใบเสร็จค่าจอง');

            // ===== 2) เช็คอิน =====
            $browser->visit('/room/check-in-detail/'.$occ->id)->waitFor('#btn_check_in', 20)->pause(1000);
            $browser->script("document.getElementById('btn_check_in').click();");
            $this->confirmSwal($browser, 'ยืนยันการเช็คอิน?');
            $browser->waitUsing(20, 300, fn () => (int) DB::table('occupancys')->where('id', $occ->id)->value('status') === 2);
            $this->assertEquals(2, DB::table('rooms')->where('id', $room->id)->value('status'), 'เช็คอินแล้วห้องต้องมีผู้พัก');

            // ===== 3) ทำสัญญา 12 เดือน เงินประกัน 9,600 =====
            $browser->pause(1500)->waitFor('#form_contract', 20)->pause(1000);
            $browser->script(<<<JS
                $('#contract_date').val('{$today}').trigger('change');
                $('#period').val('12').trigger('input').trigger('change');
                $('[name="contract[1][deposit][0][security_deposit]"]').val('9600').trigger('input');
                $('[name="contract[1][water_meter_start_living]"]').val('50');
                $('[name="contract[1][electricity_meter_start_living]"]').val('100');
            JS);
            $this->assertNotEmpty($browser->driver->executeScript("return $('#contract_end_date').val();"), 'วันสิ้นสุดสัญญาต้องคำนวณให้');

            // กด "เพิ่มส่วนลดอื่น ๆ" เกิน 2 แถว แล้วกดลบทิ้ง -> ต้องลบได้ และบันทึกสัญญาได้ (เดิมปุ่มลบไม่ทำงาน ช่อง required ค้างทำให้บันทึกไม่ได้)
            $rows = "$('#form_contract .discount_other-item').length";
            $base = (int) $browser->driver->executeScript("return {$rows};");
            $browser->script("$('#add_discount_other').trigger('click'); $('#add_discount_other').trigger('click');");
            $this->assertSame($base + 2, (int) $browser->driver->executeScript("return {$rows};"), 'กดเพิ่มส่วนลดแล้วต้องมีแถวเพิ่ม');
            $browser->script("$('#form_contract .remove-discount_other').each(function(){ this.click(); });");
            $this->assertSame($base, (int) $browser->driver->executeScript("return {$rows};"), 'กดลบแถวส่วนลดที่เพิ่มเกินต้องลบได้');

            // กรอกจำนวนเงินส่วนลดอย่างเดียว ไม่กรอกชื่อรายการ -> ฟอร์มต้องไม่ผ่าน (บังคับกรอกชื่อรายการ)
            $t = "$('[name=\"contract[1][discount_other][0][title]\"]')";
            $a = "$('[name=\"contract[1][discount_other][0][security_discount_other]\"]')";
            $browser->script("{$a}.val('1').trigger('input');");
            $this->assertFalse((bool) $browser->driver->executeScript("return document.getElementById('form_contract').checkValidity();"), 'กรอกยอดส่วนลดแต่ไม่กรอกรายการ ต้องบันทึกไม่ได้');
            $this->assertSame('กรุณากรอกรายการค่าส่วนลดอื่น ๆ', $browser->driver->executeScript("return {$t}[0].validationMessage;"));
            // กรอกชื่อรายการแล้ว -> ผ่าน ; ล้างทั้งแถว -> ผ่าน (ไม่ใช้ส่วนลด)
            $browser->script("{$t}.val('ส่วนลดทดสอบ').trigger('input');");
            $this->assertSame('', $browser->driver->executeScript("return {$t}[0].validationMessage;"));
            $browser->script("{$t}.val('').trigger('input'); {$a}.val('').trigger('input');");
            $this->assertTrue((bool) $browser->driver->executeScript("return document.getElementById('form_contract').checkValidity();"), 'แถวส่วนลดว่างทั้งแถวต้องบันทึกได้');

            $this->submitForm($browser, 'form_contract');
            $this->confirmSwal($browser, 'ยืนยันการดำเนินการ?');
            $browser->waitForTextIn('.swal2-popup', 'บันทึกสัญญาเรียบร้อยแล้ว', 20);

            $contract = DB::table('contracts')->where('ref_occupancy_id', $occ->id)->orderByDesc('id')->first();
            $this->assertNotNull($contract, 'ไม่มีสัญญา');
            $this->assertEquals(9600, (float) $contract->security_deposit);
            $this->assertEquals(100, (int) $contract->electricity_meter_start_living);
            $initialBill = $this->bill($occ->id, 1, 1);
            $depositBill = $this->bill($occ->id, 2);
            $this->assertNotNull($initialBill, 'ต้องมีบิลแรกเข้า');
            $this->assertEquals(3, $initialBill->ref_status_id);
            $this->assertNotNull($depositBill, 'ต้องมีบิลค่าประกัน');
            $this->assertEquals(9600, (float) $depositBill->total);
            // ค่าจองหักออกจากบิลแรกเข้า
            $this->assertTrue(DB::table('payment_lists')->where('ref_payment_id', $initialBill->id)->where('document_type', 1)
                ->where('discount', 1)->where('price', 1000)->exists(), 'บิลแรกเข้าต้องหักค่าจอง 1,000');

            // ===== 4) ชำระบิลแรกเข้า (เงินสด) =====
            $this->openRoomModal($browser, $room->id);
            $browser->script("$('#view [data-bs-target=\"#navs-pills-top-contract\"]').trigger('click');");
            $browser->waitUntil("document.getElementById('initial_bill') !== null", 20)->pause(800);
            $browser->script("document.getElementById('payByCash_1').checked = true;");
            $this->submitForm($browser, 'initial_bill');
            $this->confirmSwal($browser, 'ยืนยันการดำเนินการ?');
            $browser->waitForTextIn('.swal2-popup', 'ชำระเงิน เรียบร้อยแล้ว', 20);
            $this->assertEquals(5, DB::table('rent_bills')->where('id', $initialBill->id)->value('ref_status_id'), 'บิลแรกเข้าต้องชำระแล้ว');
            $this->assertTrue(DB::table('receipts')->where('ref_rent_bill_id', $initialBill->id)->where('ref_status_id', 5)->exists(), 'ต้องมีใบเสร็จบิลแรกเข้า');

            // ===== 5) ชำระค่าประกัน (เงินสด) =====
            $browser->waitUntil("document.getElementById('deposit_form') !== null", 20)->pause(800);
            $browser->script("document.getElementById('payByCash_2').checked = true;");
            $this->submitForm($browser, 'deposit_form');
            $this->confirmSwal($browser, 'ยืนยันการดำเนินการ?');
            $browser->waitForTextIn('.swal2-popup', 'ชำระเงิน เรียบร้อยแล้ว', 20);
            $this->assertEquals(5, DB::table('rent_bills')->where('id', $depositBill->id)->value('ref_status_id'), 'บิลค่าประกันต้องชำระแล้ว');
            $depositReceipt = DB::table('receipts')->where('ref_rent_bill_id', $depositBill->id)->where('ref_status_id', 5)->first();
            $this->assertNotNull($depositReceipt);
            $this->assertEquals(9600, (float) $depositReceipt->amount);
            $this->assertSame([], $this->jsErrorsOf($browser), 'JS error ระหว่างจอง/สัญญา/ชำระ');

            // ===== 6) ย้ายออก: บิลย้ายออก (ค่าทำความสะอาด 500 - ส่วนลด 100) =====
            $this->openRoomModal($browser, $room->id);
            $browser->script("$('#view [data-bs-target=\"#navs-pills-top-MoveOut\"]').trigger('click');");
            $browser->waitFor('#move_out_submit', 20)
                ->waitFor('#form_moveout_receipt [name="payment_list[title][]"]', 20)->pause(800);
            $browser->script(<<<'JS'
                $('#form_moveout_receipt tbody tr').has('[name="payment_list[title][]"]').remove();
                addRow('ค่าทำความสะอาด', 500, 0);
                addRow('ส่วนลด', 100, 1);
            JS);
            $this->submitForm($browser, 'form_moveout_receipt');
            $this->confirmSwal($browser, 'บันทึกใบเสร็จย้ายออก');
            $browser->waitForTextIn('.swal2-popup', 'บันทึกใบเสร็จย้ายออกเรียบร้อยแล้ว', 20);

            $moveOutBill = DB::table('rent_bills')->where('ref_occupancy_id', $occ->id)->where('ref_type_id', 4)->orderByDesc('id')->first()
                ?? DB::table('rent_bills')->where('ref_contract_id', $contract->id)->where('ref_type_id', 4)->orderByDesc('id')->first();
            $this->assertNotNull($moveOutBill, 'ไม่มีบิลย้ายออก');
            $rows = DB::table('payment_lists')->where('ref_payment_id', $moveOutBill->id)->where('document_type', 1)->get();
            $discountRow = $rows->firstWhere('title', 'ส่วนลด');
            $this->assertNotNull($discountRow, 'ไม่มีแถวส่วนลด');
            $this->assertEquals(1, (int) $discountRow->discount, 'แถวส่วนลดต้องบันทึกเป็นส่วนลด (ไม่ใช่ค่าใช้จ่าย)');

            // ===== 7) ชำระบิลย้ายออก (เงินสด) =====
            $browser->waitUntil("document.getElementById('payment_receipt_move_out_bill') !== null", 20)->pause(800);
            $browser->script("payReceiptMoveOut(1);");
            $this->submitForm($browser, 'payment_receipt_move_out_bill');
            $this->confirmSwal($browser, 'ใบเสร็จย้ายออก');
            $browser->waitForTextIn('.swal2-popup', 'ชำระเงินใบเสร็จย้ายออกเรียบร้อยแล้ว', 20);
            $moReceipt = DB::table('receipts')->where('ref_rent_bill_id', $moveOutBill->id)->where('ref_status_id', 5)->first();
            $this->assertNotNull($moReceipt, 'ต้องมีใบเสร็จย้ายออก');
            $this->assertEquals(400, (float) $moReceipt->amount, 'ยอดใบเสร็จย้ายออก = 500 - 100');

            // ===== 8) บันทึกย้ายออก =====
            $this->openRoomModal($browser, $room->id);
            $browser->script("$('#view [data-bs-target=\"#navs-pills-top-MoveOut\"]').trigger('click');");
            $browser->waitFor('#move_out_submit', 20)->pause(1500);
            $this->assertFalse((bool) $browser->driver->executeScript("return $('#check_payment_receipt_move_out').length > 0;"), 'ชำระบิลย้ายออกแล้ว ไม่ควรถูกบังคับให้เคลียร์อีก');
            $this->submitForm($browser, 'move_out_submit');
            $this->confirmSwal($browser, 'ย้ายออก');
            $browser->waitForTextIn('.swal2-popup', 'ย้ายออกเรียบร้อยแล้ว', 20);

            $this->assertEquals(0, DB::table('rooms')->where('id', $room->id)->value('status'), 'ย้ายออกแล้วห้องต้องว่าง');
            $o = DB::table('occupancys')->where('id', $occ->id)->first();
            $this->assertEquals(4, $o->status, 'การเข้าพักต้องเป็นสถานะย้ายออก');
            $this->assertEquals(now()->toDateString(), \Carbon\Carbon::parse($o->move_out_date)->toDateString());
            $this->assertTrue(DB::table('income_expenses')->where('type', 2)->where('label', 'like', '%คืนเงินประกัน%')
                ->whereIn('ref_receipt_id', DB::table('receipts')->where('ref_contract_id', $contract->id)->pluck('id'))->exists()
                || DB::table('receipts')->where('ref_contract_id', $contract->id)->where('ref_type_id', 6)->exists(), 'ต้องมีใบเสร็จคืนเงินประกัน');

            $this->assertSame([], $this->jsErrorsOf($browser), 'JS error ระหว่างย้ายออก');

            // ===== 9) หลังย้ายออก: หน้ารายรับ-รายจ่าย =====
            //   ใบเสร็จย้ายออก / คืนเงินประกัน ไม่มีปุ่มยกเลิก (และ server ไม่ยอม) + ใบเสร็จย้ายออก "แก้ไข" ได้โดยไม่ต้องชำระใหม่
            $moIe = DB::table('income_expenses')->where('ref_receipt_id', $moReceipt->id)->first();
            $this->assertNotNull($moIe, 'ต้องมีรายรับของใบเสร็จย้ายออก');
            $refundReceipt = DB::table('receipts')->where('ref_contract_id', $contract->id)->where('ref_type_id', 6)->where('ref_status_id', 5)->first();
            $refundIe = $refundReceipt ? DB::table('income_expenses')->where('ref_receipt_id', $refundReceipt->id)->first() : null;

            // ปุ่มพิมพ์ / ยกเลิก / แก้ไข อยู่ในหน้าต่างรายละเอียด (ตารางไม่มีช่อง "จัดการ")
            $browser->visit('/income-expenses')
                ->waitUntil('typeof jQuery !== "undefined" && typeof bootstrap !== "undefined" && typeof editMoveOutReceipt === "function" && typeof reopenView === "function"', 15)
                ->pause(500);
            $this->assertFalse((bool) $browser->driver->executeScript("return document.querySelector('#DataTables_Table_0 button[onclick^=\"cancelReceipt\"], #DataTables_Table_0 button[onclick^=\"editMoveOutReceipt\"]') !== null;"), 'ตารางต้องไม่มีปุ่มจัดการแล้ว');
            $openView = function ($id) use ($browser) {
                $browser->script("$('#view').empty(); reopenView({$id});");
                $browser->waitFor('#insurance.show #ie_view_actions', 15)->pause(300);
            };
            $openView($moIe->id);
            $browser->assertPresent('#ie_btn_print')->assertPresent('#ie_btn_edit')->assertSeeIn('#insurance', 'ใบเสร็จย้ายออก');
            $this->assertFalse((bool) $browser->driver->executeScript("return document.querySelector('#ie_btn_cancel') !== null;"), 'ใบเสร็จย้ายออก (ย้ายออกแล้ว) ต้องไม่มีปุ่มยกเลิก');
            if ($refundIe) {
                $openView($refundIe->id);
                $this->assertFalse((bool) $browser->driver->executeScript("return document.querySelector('#ie_btn_cancel') !== null;"), 'ใบเสร็จคืนเงินประกัน (ย้ายออกแล้ว) ต้องไม่มีปุ่มยกเลิก');
                $this->assertFalse((bool) $browser->driver->executeScript("return document.querySelector('#ie_btn_edit') !== null;"), 'ใบเสร็จคืนเงินประกันไม่มีปุ่มแก้ไข');
            }
            $browser->script("bootstrap.Modal.getOrCreateInstance(document.getElementById('insurance')).hide();");
            $browser->waitUntilMissing('#insurance.show', 10)->pause(300);
            $this->assertSame([], $this->jsErrorsOf($browser), 'JS error หน้ารายรับ-รายจ่าย');

            // เปิดแก้ไข แล้วใช้ 3 ปุ่มเหมือนแท็บย้ายออก:
            //   ค่าทำความสะอาด 500 → 700, [เพิ่มรายการ] ค่าซ่อมประตู 300, [เพิ่มส่วนลด] 50,
            //   [ค่าน้ำ-ค่าไฟฟ้าสุดท้าย] น้ำ 10→15 (5 หน่วย) ไฟ 100→120 (20 หน่วย) ตามราคาต่อหน่วยของห้อง
            $rates = DB::table('rooms')->where('id', $room->id)->first(['water_baht_per_unit', 'ele_baht_per_unit']);
            $meterTotal = 5 * (float) $rates->water_baht_per_unit + 20 * (float) $rates->ele_baht_per_unit;
            $expected = 700 + 300 - 100 - 50 + $meterTotal;

            // เปิดจากปุ่ม "แก้ไขใบเสร็จ" ในหน้าต่างรายละเอียด
            $openView($moIe->id);
            $browser->click('#ie_btn_edit');
            $browser->waitFor('#moveOutEditModal.show #moe_table tbody tr', 15)->waitUntilMissing('#insurance.show', 10)->pause(500);
            $browser->assertSeeIn('#moveOutEditModal', 'ค่าน้ำ-ค่าไฟฟ้าสุดท้าย')->assertSeeIn('#moveOutEditModal', 'เพิ่มส่วนลด')->assertSeeIn('#moveOutEditModal', 'เพิ่มรายการ');
            $browser->script(<<<'JS'
                $('#moe_table tbody tr').each(function () {
                    var $p = $(this).find('.moe-price');
                    if (!$(this).find('.moe-discount').is(':checked') && parseFloat($p.val()) === 500) $p.val(700).trigger('input');
                });
            JS);
            $browser->click('#moe_add_line');
            $browser->script("var r = $('#moe_table tbody tr').last(); r.find('.moe-title').val('ค่าซ่อมประตู'); r.find('.moe-price').val(300).trigger('input');");
            $browser->click('#moe_add_discount');
            $this->assertTrue((bool) $browser->driver->executeScript("var r = $('#moe_table tbody tr').last(); return r.find('.moe-discount').is(':checked') && r.find('.moe-title').val() === 'ส่วนลด';"), 'ปุ่มเพิ่มส่วนลดต้องได้แถวส่วนลด');
            $browser->script("$('#moe_table tbody tr').last().find('.moe-price').val(50).trigger('input');");
            $browser->click('#moe_add_meter')->waitFor('#moe_meter_box #moe_water_new', 5)->pause(300);
            $browser->script("$('#moe_water_old').val(10); $('#moe_water_new').val(15); $('#moe_ele_old').val(100); $('#moe_ele_new').val(120).trigger('input');");
            $browser->assertValue('#moe_water_used', '5')->assertValue('#moe_ele_used', '20');
            $browser->click('#moe_meter_calc')->pause(300);
            // กดซ้ำต้องแทนที่ ไม่เพิ่มแถวค่าน้ำ/ค่าไฟซ้ำ
            $browser->click('#moe_add_meter')->pause(300)->click('#moe_meter_calc')->pause(300);
            $this->assertEquals(2, (int) $browser->driver->executeScript("return $('#moe_table .moe-title').filter(function(){ return /^ค่า(น้ำ|ไฟฟ้า) \(/.test(this.value); }).length;"), 'ค่าน้ำ + ค่าไฟฟ้า อย่างละ 1 แถว');
            $browser->assertSeeIn('#moe_total', number_format($expected, 2));
            $browser->script("document.getElementById('moveOutEditForm').requestSubmit();");
            $browser->waitForTextIn('.swal2-popup', 'แก้ไขใบเสร็จย้ายออกเรียบร้อยแล้ว', 20);

            $after = DB::table('receipts')->where('id', $moReceipt->id)->first();
            $this->assertEquals($moReceipt->receipt_number, $after->receipt_number, 'เลขใบเสร็จต้องเป็นเลขเดิม');
            $this->assertEquals(5, (int) $after->ref_status_id, 'ใบเสร็จยังเป็นชำระแล้ว');
            $this->assertEqualsWithDelta($expected, (float) $after->amount, 0.01, 'ยอดใบเสร็จหลังแก้');
            $this->assertEquals(1, DB::table('receipts')->where('ref_rent_bill_id', $moveOutBill->id)->where('ref_status_id', '!=', 0)->count(), 'ต้องไม่มีใบเสร็จใหม่ (ไม่ต้องชำระใหม่)');
            $this->assertEquals(6, DB::table('payment_lists')->where('ref_payment_id', $moveOutBill->id)->where('document_type', 1)->count(), 'บิลย้ายออกต้องมี 6 รายการ');
            $this->assertEquals(6, DB::table('payment_lists')->where('ref_payment_id', $moReceipt->id)->where('document_type', 2)->count(), 'ใบเสร็จย้ายออกต้องมี 6 รายการ');
            $this->assertTrue(DB::table('payment_lists')->where('ref_payment_id', $moReceipt->id)->where('document_type', 2)->where('title', 'ค่าน้ำ (15 - 10 = 5 ยูนิต)')->exists(), 'ชื่อรายการค่าน้ำรูปแบบเดียวกับแท็บย้ายออก');
            $ieAfter = DB::table('income_expenses')->where('id', $moIe->id)->first();
            $this->assertEquals(1, (int) $ieAfter->type, 'ยอดบวก = รายรับ');
            $this->assertEqualsWithDelta($expected, (float) $ieAfter->amount, 0.01, 'ยอดรายรับต้องตามใบเสร็จที่แก้');

            // เปิดแก้ไขอีกครั้ง: เลขมิเตอร์ตั้งต้นต้องอ่านจากรายการค่าน้ำ/ค่าไฟที่บันทึกไว้
            // บันทึกแล้วเปิดหน้าต่างรายละเอียดให้อีกครั้ง (เห็นยอดใหม่)
            $browser->waitFor('#insurance.show #ie_view_actions', 15)->pause(500);
            $browser->assertSeeIn('#insurance', number_format($expected, 2));
            $browser->script('Swal.close();');
            $browser->waitUntilMissing('.swal2-container', 10);
            $browser->click('#ie_btn_edit');
            $browser->waitFor('#moveOutEditModal.show #moe_table tbody tr', 15)->pause(500)->click('#moe_add_meter')->pause(300);
            $browser->assertValue('#moe_water_old', '10')->assertValue('#moe_water_new', '15')->assertValue('#moe_ele_new', '120');
            $browser->script("bootstrap.Modal.getOrCreateInstance(document.getElementById('moveOutEditModal')).hide();");
            $browser->pause(500);

            // server ไม่ยอมให้ยกเลิก (ถึงจะยิงตรง) — 422 ที่ตั้งใจให้เกิด จะขึ้นใน console จึงตรวจ JS error ไปแล้วข้างบน
            foreach (array_filter([$moIe, $refundIe]) as $ie) {
                $status = $browser->driver->executeAsyncScript(<<<JS
                    var done = arguments[0];
                    $.post('/income-expenses/cancel-receipt/{$ie->id}', {_token: $('input[name=_token]').first().val(), remark: 'ทดสอบ'})
                        .done(() => done(200)).fail(x => done(x.status));
                JS);
                $this->assertEquals(422, $status, "ยกเลิกใบเสร็จหลังย้ายออกต้องไม่ได้ (income_expenses {$ie->id})");
                $this->assertEquals(5, (int) DB::table('receipts')->where('id', $ie->ref_receipt_id)->value('ref_status_id'));
            }
        });
    }
}
