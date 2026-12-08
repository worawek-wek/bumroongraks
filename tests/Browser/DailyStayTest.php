<?php

namespace Tests\Browser;

use Illuminate\Support\Facades\DB;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * ห้องรายวันครบวงจร: จองใหม่ (วันนี้ 1 คืน ชำระเงินสด) -> เช็คอิน (รับเงินประกัน) -> เช็คเอาท์ (คืนเงินประกัน) -> ห้องว่าง
 * ข้อมูล: ห้องว่างในสาขาเทสที่ไม่มีการจองค้างตั้งแต่วันนี้
 */
class DailyStayTest extends DuskTestCase
{
    public static function emptyRooms(int $limit = 2)
    {
        return DB::table('rooms as r')
            ->join('floors as f', 'f.id', '=', 'r.ref_floor_id')
            ->join('buildings as b', 'b.id', '=', 'f.ref_building_id')
            ->where('b.ref_branch_id', self::BRANCH_ID)
            ->where('r.status', 0)->whereNull('r.deleted_at')
            ->where(fn ($q) => $q->whereNull('r.ref_occupancy_id')->orWhere('r.ref_occupancy_id', 0))
            ->where('r.name', 'not like', '% %') // ข้ามห้องพิเศษ (ห้องเก็บของ ฯลฯ)
            ->whereNotExists(fn ($q) => $q->from('room_for_rents as x')->whereColumn('x.ref_room_id', 'r.id')
                ->whereIn('x.status', [1, 2])->where('x.end_stay_date', '>=', now()->toDateString()))
            ->orderBy('r.id')->limit($limit)
            ->get(['r.id', 'r.name']);
    }

    public function test_จอง_เช็คอิน_เช็คเอาท์_รายวัน()
    {
        $room = self::emptyRooms(1)->first();
        if (!$room) {
            $this->markTestSkipped('DB เทสไม่มีห้องว่าง');
        }
        $guest = 'E2E รายวัน '.substr(uniqid(), -6);
        $today = now()->format('d/m/Y');

        $this->browse(function (Browser $browser) use ($room, $guest, $today) {
            $this->loginToBranch($browser);

            // ===== 1) จองรายวัน =====
            $browser->visit('/room/reserve/day/'.$room->id)
                ->waitFor("#start_stay_date{$room->id}", 20)->pause(500);
            $browser->script(<<<JS
                $('#reserve_one_room [name=name]').val('{$guest}');
                $('#reserve_one_room [name=phone]').val('0800000000');
                $('#start_stay_date{$room->id}').datepicker('update', '{$today}').trigger('change');
                $('#num_period_day{$room->id}').val('1').trigger('input');
                $('#reservation_payByCash').prop('checked', true).trigger('change');
            JS);
            $browser->pause(1500); // ตรวจช่วงว่าง (check-date-rent-room) + คำนวณยอด
            $this->assertSame(now()->addDay()->format('d/m/Y'), $browser->driver->executeScript("return $('#end_stay_date{$room->id}').val();"), 'วันออกต้องคำนวณจาก 1 คืน');

            $browser->script("$('#reserve_one_room').trigger('submit');");
            $this->confirmSwal($browser, 'ยืนยันการดำเนินการ?');
            $browser->waitForTextIn('.swal2-popup', 'เพิ่มการจองเรียบร้อยแล้ว', 20);
            $this->assertNoServerError($browser);

            $occ = DB::table('occupancys as o')->join('room_for_rents as rfr', 'rfr.ref_occupancy_id', '=', 'o.id')
                ->where('rfr.ref_room_id', $room->id)->orderByDesc('o.id')->first(['o.*']);
            $this->assertNotNull($occ, 'ไม่มีการจอง');
            $this->assertEquals(1, $occ->booking_type);
            $this->assertEquals(1, $occ->status, 'สถานะการจองต้องเป็น "จอง"');
            $this->assertEquals(1, DB::table('rooms')->where('id', $room->id)->value('status'), 'ห้องต้องเป็นสถานะจอง');
            $rfr = DB::table('room_for_rents')->where('ref_occupancy_id', $occ->id)->first();
            $this->assertEquals(now()->toDateString(), $rfr->start_stay_date);
            $this->assertEquals(now()->addDay()->toDateString(), $rfr->end_stay_date);
            $this->assertTrue(DB::table('receipts')->where('ref_occupancy_id', $occ->id)->where('ref_status_id', 5)->exists(), 'จองแล้วต้องมีใบเสร็จ');

            // ===== 2) เช็คอิน + รับเงินประกัน 500 =====
            $browser->visit('/room/check-in-detail/'.$occ->id)->waitFor('#check_in_day button[type=submit]', 20)->pause(1500);
            $this->assertFalse((bool) $browser->driver->executeScript("return document.querySelector('#check_in_day button[type=submit]').disabled;"), 'ปุ่มเช็คอินต้องกดได้ (วันเข้าพัก = วันนี้)');
            $browser->script(<<<'JS'
                document.querySelector('#check_in_day [name="deposit[0][title]"]').value = 'เงินประกันกุญแจ';
                document.querySelector('#check_in_day [name="deposit[0][security_deposit]"]').value = '500';
            JS);
            // หน้านี้โหลด jQuery ซ้ำ -> handler ผูกกับ jQuery ตัวแรก; ใช้ native requestSubmit ให้เหมือนผู้ใช้กดปุ่ม
            $browser->script("document.getElementById('check_in_day').requestSubmit();");
            $this->confirmSwal($browser, 'ยืนยันการดำเนินการ?');
            $browser->waitUsing(20, 300, fn () => (int) DB::table('occupancys')->where('id', $occ->id)->value('status') === 2);
            $browser->pause(1500); // หน้ารีโหลดเอง
            $this->assertNoServerError($browser);

            $this->assertEquals(2, DB::table('rooms')->where('id', $room->id)->value('status'), 'เช็คอินแล้วห้องต้องมีผู้พัก');
            $depositReceipt = DB::table('receipts')->where('ref_occupancy_id', $occ->id)->where('ref_type_id', 2)->where('ref_status_id', 5)->first();
            $this->assertNotNull($depositReceipt, 'ต้องมีใบเสร็จเงินประกัน');
            $this->assertEquals(500, (float) DB::table('payment_lists')->where('ref_payment_id', $depositReceipt->id)->where('document_type', 2)->sum('price'));

            // ===== 3) เช็คเอาท์ จากผังห้อง (คืนเงินประกัน) =====
            $browser->visit('/room')->waitUntil('typeof view === "function" && typeof bootstrap !== "undefined"', 15);
            $browser->script("bootstrap.Modal.getOrCreateInstance(document.getElementById('insurance')).show(); view({$room->id});");
            $browser->waitUntil('typeof checkOutDaily === "function" && $("#checkoutRefund1").length > 0', 20)->pause(300);
            $browser->script("$('#checkoutRefund1').prop('checked', true); $('#checkout_remark').val('E2E เช็คเอาท์'); checkOutDaily();");
            $this->confirmSwal($browser, 'ยืนยันการเช็คเอาท์?');
            $browser->waitForTextIn('.swal2-popup', 'เช็คเอาท์เรียบร้อยแล้ว', 20);

            $this->assertEquals(0, DB::table('rooms')->where('id', $room->id)->value('status'), 'เช็คเอาท์แล้วห้องต้องว่าง');
            $this->assertEquals(0, DB::table('occupancys')->where('id', $occ->id)->value('status'));
            $this->assertEquals(0, DB::table('room_for_rents')->where('ref_occupancy_id', $occ->id)->value('status'));
            // คืนเงินประกัน = ใบเสร็จรายการติดลบ
            $refundIds = DB::table('receipts')->where('ref_occupancy_id', $occ->id)->where('id', '>', $depositReceipt->id)->pluck('id');
            $refund = DB::table('payment_lists')->whereIn('ref_payment_id', $refundIds)->where('document_type', 2)->sum('price');
            $this->assertEquals(-500, (float) $refund, 'ต้องมีใบเสร็จคืนเงินประกัน -500');

            $this->assertSame([], $this->jsErrorsOf($browser));
        });
    }
}
