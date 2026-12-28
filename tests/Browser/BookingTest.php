<?php

namespace Tests\Browser;

use App\Models\RoomForRents;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * การจองรายวัน (ห้องเดียวมีหลายช่วง = จองซ้อน)
 *   - แก้วันที่เข้าพัก/วันที่ออก -> ระยะเวลา (คืน) คำนวณใหม่เอง และกลับกัน
 *   - แก้ช่วงวันที่ให้ทับการจองอื่นในห้องเดียวกัน -> ขึ้น "ไม่สามารถแก้ไขได้" และไม่บันทึก
 *   - แก้ช่วงวันที่ที่ไม่ทับ -> บันทึกได้
 *   - ย้ายการจอง "ช่วงที่เลือก" ไปห้องว่าง (ไม่ใช่การเข้าพักปัจจุบันของห้อง)
 * ข้อมูล: หาจาก DB เทส — ห้องในสาขาเทสที่มีการจองรายวันสถานะ "จอง" อย่างน้อย 2 ช่วง (ไม่มี = ข้ามเทส)
 */
class BookingTest extends DuskTestCase
{
    // การจองรายวัน (สถานะจอง) 2 ช่วงในห้องเดียวกัน: [ช่วงแรก, ช่วงถัดไป]
    private function twoBookingsInOneRoom(bool $created = false): array
    {
        $rows = RoomForRents::query()
            ->join('occupancys as o', 'o.id', '=', 'room_for_rents.ref_occupancy_id')
            ->join('rooms as r', 'r.id', '=', 'room_for_rents.ref_room_id')
            ->join('floors as f', 'f.id', '=', 'r.ref_floor_id')
            ->join('buildings as b', 'b.id', '=', 'f.ref_building_id')
            ->where('b.ref_branch_id', self::BRANCH_ID)
            ->where('o.booking_type', 1)->where('o.status', 1)
            ->whereIn('room_for_rents.status', [1, 2])
            ->whereNotNull('room_for_rents.start_stay_date')->whereNotNull('room_for_rents.end_stay_date')
            ->orderBy('room_for_rents.ref_room_id')->orderBy('room_for_rents.start_stay_date')
            ->get(['room_for_rents.*', 'o.id as occ_id', 'r.name as room_name']);

        foreach ($rows->groupBy('ref_room_id') as $list) {
            if ($list->count() >= 2) {
                return [$list[0], $list[1]];
            }
        }
        // ยังไม่มี -> สร้างเองผ่านหน้าจองรายวันจริง (ห้องว่าง 1 ห้อง จอง 2 ช่วงในอนาคต) แล้วหาใหม่
        if (!$created) {
            $this->createTwoDailyBookings();
            return $this->twoBookingsInOneRoom(true);
        }
        $this->fail('สร้างการจองรายวัน 2 ช่วงแล้ว แต่ยังหาไม่เจอ');
    }

    // จองรายวันผ่านฟอร์มจริง /room/reserve/day/{room}: ช่วงที่ 1 = +30 วัน 2 คืน, ช่วงที่ 2 = +40 วัน 2 คืน (ชำระเงินสด)
    private function createTwoDailyBookings(): void
    {
        $room = DailyStayTest::emptyRooms(1)->first();
        if (!$room) {
            $this->fail('DB เทสไม่มีห้องว่างให้สร้างการจองรายวัน');
        }
        $this->browse(function (Browser $browser) use ($room) {
            $this->loginToBranch($browser);
            foreach ([30, 40] as $i => $offset) {
                $start = now()->addDays($offset)->format('d/m/Y');
                $guest = 'E2E จองซ้อน '.($i + 1).' '.substr(uniqid(), -5);
                $browser->visit('/room/reserve/day/'.$room->id)->waitFor("#start_stay_date{$room->id}", 20)->pause(500);
                $browser->script(<<<JS
                    $('#reserve_one_room [name=name]').val('{$guest}');
                    $('#reserve_one_room [name=phone]').val('0800000000');
                    $('#start_stay_date{$room->id}').datepicker('update', '{$start}').trigger('change');
                    $('#num_period_day{$room->id}').val('2').trigger('input');
                    $('#reservation_payByCash').prop('checked', true).trigger('change');
                JS);
                $browser->pause(1500); // ตรวจช่วงว่าง + คำนวณยอด
                $browser->script("$('#reserve_one_room').trigger('submit');");
                $this->confirmSwal($browser, 'ยืนยันการดำเนินการ?');
                $browser->waitForTextIn('.swal2-popup', 'เพิ่มการจองเรียบร้อยแล้ว', 20);
                $this->assertNoServerError($browser);
            }
        });
    }

    private function d($date): string
    {
        return Carbon::parse($date)->format('d/m/Y');
    }

    // เปิดหน้ารายละเอียดการจอง แล้วกด "แก้ไข"
    private function openEditForm(Browser $browser, $occId): Browser
    {
        return $browser->visit('/room/check-in-detail/'.$occId)
            ->waitFor('#btn_toggle_edit_ci', 15)
            ->pause(500) // หน้า check-in-detail ผูก handler หลัง window load
            // แบบเปิด Chrome (-Headed) โหลดช้ากว่า: รอ loadingOverlay ปิดก่อน ไม่งั้นมันบังปุ่ม (click intercepted)
            ->waitUntil("(function(){var o=document.getElementById('loadingOverlay');return !o||getComputedStyle(o).display==='none';})()", 20)
            ->click('#btn_toggle_edit_ci')
            ->waitFor('#cid_end_stay_date');
    }

    // ตั้งค่าวันที่แบบเดียวกับเลือกจากปฏิทิน (datepicker ยิง change)
    private function setDate(Browser $browser, $field, $value): void
    {
        $browser->script("$('#{$field}').val('{$value}').trigger('change');");
    }

    private function submitEdit(Browser $browser): void
    {
        $browser->script("$('#form_update_checkin button[type=submit]').trigger('click');");
        $this->confirmSwal($browser, 'ยืนยันการแก้ไขข้อมูล?');
    }

    public function test_แก้วันที่แล้วจำนวนคืนคำนวณใหม่()
    {
        [$first] = $this->twoBookingsInOneRoom();
        $start = Carbon::parse($first->start_stay_date);

        $this->browse(function (Browser $browser) use ($first, $start) {
            $this->loginToBranch($browser);
            $this->openEditForm($browser, $first->occ_id);

            // วันที่ออก = เข้าพัก + 5 วัน -> 5 คืน
            $this->setDate($browser, 'cid_end_stay_date', $start->copy()->addDays(5)->format('d/m/Y'));
            $browser->assertInputValue('#cid_period', '5');

            // แก้จำนวนคืนเป็น 2 -> วันที่ออก = เข้าพัก + 2
            $browser->script("$('#cid_period').val('2').trigger('input');");
            $browser->assertInputValue('#cid_end_stay_date', $start->copy()->addDays(2)->format('d/m/Y'));

            // วันที่ออกก่อนวันเข้าพัก -> ใช้จำนวนคืนเดิมคำนวณวันออกให้ใหม่ (ไม่ติดลบ)
            $this->setDate($browser, 'cid_end_stay_date', $start->copy()->subDays(3)->format('d/m/Y'));
            $browser->assertInputValue('#cid_end_stay_date', $start->copy()->addDays(2)->format('d/m/Y'));
        });
    }

    public function test_แก้วันที่ทับการจองอื่น_ไม่ให้บันทึก()
    {
        [$first, $next] = $this->twoBookingsInOneRoom();
        $before = RoomForRents::where('ref_occupancy_id', $first->occ_id)->value('end_stay_date');

        $this->browse(function (Browser $browser) use ($first, $next) {
            $this->loginToBranch($browser);
            $this->openEditForm($browser, $first->occ_id);

            // ลากวันออกไปเลยวันออกของช่วงถัดไป -> ครอบช่วงถัดไปทั้งช่วง ทับแน่นอน
            // (ไม่ใช้วันเข้าพักของช่วงถัดไป เพราะระบบนับช่วงตามสัญญาด้วย วันเริ่มจริงอาจเร็วกว่า start_stay_date)
            $this->setDate($browser, 'cid_end_stay_date', Carbon::parse($next->end_stay_date)->addDay()->format('d/m/Y'));
            $this->submitEdit($browser);

            $browser->waitForTextIn('.swal2-popup', 'ไม่สามารถแก้ไขได้', 15)
                ->assertSeeIn('.swal2-popup', 'ช่วงวันที่ทับกับการจองอื่น')
                ->assertSeeIn('.swal2-popup', $next->room_name);
        });

        $this->assertSame($before, RoomForRents::where('ref_occupancy_id', $first->occ_id)->value('end_stay_date'), 'วันที่ถูกบันทึกทั้งที่ทับการจองอื่น');
    }

    public function test_แก้วันที่ไม่ทับ_บันทึกได้()
    {
        [$first] = $this->twoBookingsInOneRoom();
        // ย่อเหลือ 1 คืน (เข้าพัก + 1) — อยู่ในช่วงเดิมของตัวเอง ไม่ทับการจองอื่นแน่นอน
        $newEnd = Carbon::parse($first->start_stay_date)->addDay();

        $this->browse(function (Browser $browser) use ($first, $newEnd) {
            $this->loginToBranch($browser);
            $this->openEditForm($browser, $first->occ_id);
            $this->setDate($browser, 'cid_end_stay_date', $newEnd->format('d/m/Y'));
            $this->submitEdit($browser);
            $browser->waitForTextIn('.swal2-popup', 'แก้ไขข้อมูลเรียบร้อยแล้ว', 15);
        });

        $this->assertSame($newEnd->toDateString(), Carbon::parse(RoomForRents::where('ref_occupancy_id', $first->occ_id)->value('end_stay_date'))->toDateString());
    }

    public function test_ย้ายการจองช่วงที่เลือกไปห้องว่าง()
    {
        [, $next] = $this->twoBookingsInOneRoom();
        $fromRoomId = $next->ref_room_id;

        $this->browse(function (Browser $browser) use ($next, $fromRoomId) {
            $this->loginToBranch($browser)->visit('/room')->waitUntil('typeof view === "function" && typeof bootstrap !== "undefined"', 15);

            // เปิด modal ห้อง
            $browser->script("bootstrap.Modal.getOrCreateInstance(document.getElementById('insurance')).show(); view({$fromRoomId});");
            $browser->waitFor('#move_occupancy', 20);

            // เลือกการจองช่วงที่ 2 -> รายการห้องปลายทางคำนวณใหม่ตามช่วงนั้น
            $browser->script("$('#move_occupancy').val('{$next->occ_id}').trigger('change');");
            $target = $browser->driver->executeScript(<<<'JS'
                var o = [...document.querySelectorAll('#change_room option')].filter(x => x.value && x.value !== 'all');
                return o.length ? [o[0].value, o[0].text.trim()] : null;
            JS);
            $this->assertNotNull($target, 'ไม่มีห้องปลายทางให้ย้าย');
            [$toRoomId] = $target;

            $browser->script("$('#change_room').val('{$toRoomId}').trigger('change');");
            $browser->script("$('#change_room_btn').trigger('click');");
            $browser->waitFor('.swal2-textarea', 10) // SweetAlert มี .swal2-input ซ่อนอยู่ใน DOM ด้วย — รอเฉพาะช่องหมายเหตุ
                ->assertSeeIn('.swal2-popup', 'การจอง:')
                ->type('.swal2-textarea', 'E2E ทดสอบย้ายการจอง')
                ->click('.swal2-confirm')
                ->waitForTextIn('.swal2-popup', 'ย้ายห้องเรียบร้อยแล้ว', 20);

            // DB: การจองช่วงนี้ไปอยู่ห้องใหม่ / การเข้าพักปัจจุบันของห้องเดิมไม่ถูกย้าย
            $this->assertEquals($toRoomId, DB::table('room_for_rents')->where('ref_occupancy_id', $next->occ_id)->value('ref_room_id'));
        });
    }
}
