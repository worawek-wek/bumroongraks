<?php

namespace Tests\Browser;

use Illuminate\Support\Facades\DB;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * การชำระเงินล่วงหน้า: รับเงินล่วงหน้าของผู้เช่ารายเดือน -> ยอดคงเหลือ = ยอดรับ -> ยกเลิก (ต้องกรอกเหตุผล)
 * ข้อมูล: ห้องรายเดือนที่มีผู้เช่าในสาขาเทส (ห้องที่ไม่มีบิลค่าเช่ารอดำเนินการ จะได้ไม่ถูกหักทันที)
 */
class AdvanceReceiptTest extends DuskTestCase
{
    private function fixtureRoom(): object
    {
        $room = $this->findRoom();
        if (!$room) {
            // ทุกห้องมีบิลค้าง -> เตรียมห้องเอง (เฉพาะ DB เทส): เลือกห้องรายเดือนที่มีผู้เช่า แล้วปิดบิลค่าเช่าที่ค้างของห้องนั้น
            //   เป็น "ชำระเงิน(โดยพนักงาน)" (2) — เงินล่วงหน้าจะได้ไม่ถูกหักเข้าบิลทันที
            $occ = $this->baseQuery()->orderBy('r.id')->value('r.ref_occupancy_id');
            if ($occ) {
                DB::table('rent_bills')->where('ref_occupancy_id', $occ)->where('ref_type_id', 1)
                    ->whereIn('ref_status_id', [1, 3, 7])->update(['ref_status_id' => 2]);
            }
            $room = $this->findRoom();
        }
        if (!$room) {
            $this->fail('DB เทสไม่มีห้องรายเดือนที่มีผู้เช่า');
        }
        return $room;
    }

    private function baseQuery()
    {
        return DB::table('rooms as r')
            ->join('floors as f', 'f.id', '=', 'r.ref_floor_id')
            ->join('buildings as b', 'b.id', '=', 'f.ref_building_id')
            ->where('b.ref_branch_id', self::BRANCH_ID)->whereNull('r.deleted_at')
            ->where('r.status', 2)->where('r.booking_type', 2)->whereNotNull('r.ref_occupancy_id')
            ->whereExists(fn ($q) => $q->from('room_for_rents')->whereColumn('room_for_rents.ref_room_id', 'r.id'));
    }

    private function findRoom(): ?object
    {
        return $this->baseQuery()
            ->whereNotExists(fn ($q) => $q->from('rent_bills')->whereColumn('rent_bills.ref_occupancy_id', 'r.ref_occupancy_id')
                ->where('rent_bills.ref_type_id', 1)->whereIn('rent_bills.ref_status_id', [1, 3, 7]))
            ->orderBy('r.id')
            ->first(['r.id', 'r.name', 'r.ref_occupancy_id']);
    }

    private function openPage(Browser $browser): void
    {
        $browser->visit('/advance-receipt')
            ->waitUntil('typeof jQuery !== "undefined" && typeof bootstrap !== "undefined" && typeof Cancel === "function"', 15)
            ->pause(500);
    }

    public function test_รับเงินล่วงหน้า_แล้วยกเลิก()
    {
        $room = $this->fixtureRoom();
        $title = 'E2E ล่วงหน้า '.uniqid();

        $this->browse(function (Browser $browser) use ($room, $title) {
            $this->loginToBranch($browser);
            $this->openPage($browser);

            $browser->script("bootstrap.Modal.getOrCreateInstance(document.getElementById('income')).show();");
            $browser->pause(400)->script(<<<JS
                $('#insert_income [name=title]').val('{$title}');
                $('#selectRoomIncome').val('{$room->id}').trigger('change');
                $('#insert_income [name=amount]').val('1500');
                $('#insert_income #defaultRadio1').prop('checked', true); togglePaymentFields();
            JS);
            $this->assertSame((string) $room->id, (string) $browser->driver->executeScript("return $('#selectRoomIncome').val();"), 'ห้องไม่อยู่ในรายการให้เลือก');

            $browser->script("$('#insert_income').trigger('submit');");
            $this->confirmSwal($browser, 'ยืนยันการดำเนินการ?');
            $browser->waitForTextIn('.swal2-popup', 'เพิ่มการชำระเงินล่วงหน้าเรียบร้อยแล้ว', 15);

            $adv = DB::table('advance_receipts')->where('title', $title)->first();
            $this->assertNotNull($adv, 'ไม่ได้บันทึกเงินล่วงหน้า');
            $this->assertEquals($room->ref_occupancy_id, $adv->ref_occupancy_id);
            $this->assertEquals(1500, (float) $adv->amount);
            $this->assertEquals(1500, (float) $adv->balance, 'ยังไม่ได้หักบิลใด ยอดคงเหลือต้องเท่ายอดรับ');
            $this->assertEquals(1, $adv->ref_status_id);
            $receipt = DB::table('receipts')->where('id', $adv->ref_receipt_id)->first();
            $this->assertNotNull($receipt, 'ต้องออกใบเสร็จรับเงินล่วงหน้า');
            $this->assertEquals(8, $receipt->ref_type_id);
            $this->assertEquals(5, $receipt->ref_status_id);

            // ตาราง: แถวใหม่ จำนวนเงิน 1,500 คงเหลือ 1,500
            $this->openPage($browser);
            $browser->waitForTextIn('#pills-profile', $title, 15);
            $rowText = $browser->driver->executeScript("return $('#pills-profile tr').filter((i, tr) => tr.innerText.includes('{$title}')).text();");
            $this->assertSame(2, substr_count($rowText, '1,500'), "แถวต้องแสดง 1,500 ทั้งยอดรับและยอดคงเหลือ: {$rowText}");

            // ยกเลิก: ไม่กรอกเหตุผล -> ไม่ให้ผ่าน
            $browser->script("Cancel({$adv->id});");
            $browser->waitFor('.swal2-textarea', 10)->click('.swal2-confirm')
                ->waitForTextIn('.swal2-validation-message', 'กรุณากรอกหมายเหตุ', 5);
            $browser->type('.swal2-textarea', 'E2E ทดสอบยกเลิก')->click('.swal2-confirm')
                ->waitForTextIn('.swal2-popup', 'ยกเลิกเรียบร้อยแล้ว', 15);

            $this->assertEquals(0, DB::table('advance_receipts')->where('id', $adv->id)->value('ref_status_id'));
            $this->assertEquals(0, DB::table('receipts')->where('id', $adv->ref_receipt_id)->value('ref_status_id'), 'ใบเสร็จเงินล่วงหน้าต้องถูกยกเลิกด้วย');

            $this->assertSame([], $this->jsErrorsOf($browser));
        });
    }
}
