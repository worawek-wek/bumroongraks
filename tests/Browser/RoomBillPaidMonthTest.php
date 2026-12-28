<?php

namespace Tests\Browser;

use Illuminate\Support\Facades\DB;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * ผังห้อง แท็บชำระเงิน (RoomController::get_bill / show):
 *  - บิลชำระแล้ว (5) แสดงในเดือนของ "วันที่ชำระเงิน" — ไม่แสดงในเดือนของบิล (เมื่อคนละเดือน)
 *  - บิลค้างชำระ (7) แสดงในเดือนของบิล
 *  - ตัวเลือกเดือน (#select2month) มีเดือนที่ชำระ
 */
class RoomBillPaidMonthTest extends DuskTestCase
{
    private const PAID = 'COALESCE(receipts.payment_date, receipts.created_at)';

    // บิลค่าเช่าของผู้เช่าปัจจุบันในห้อง (เงื่อนไขเดียวกับ get_bill)
    private function currentBills()
    {
        return DB::table('rent_bills')
            ->join('room_for_rents', 'room_for_rents.id', '=', 'rent_bills.ref_room_for_rent_id')
            ->join('rooms', 'rooms.id', '=', 'room_for_rents.ref_room_id')
            ->join('floors', 'floors.id', '=', 'rooms.ref_floor_id')
            ->join('buildings', 'buildings.id', '=', 'floors.ref_building_id')
            ->where('buildings.ref_branch_id', self::BRANCH_ID)
            ->whereColumn('room_for_rents.ref_occupancy_id', 'rooms.ref_occupancy_id')
            ->where('rooms.status', 2) // ห้องมีผู้พักอาศัย (หน้าห้องแบบมีแท็บชำระเงิน)
            ->where('rent_bills.ref_type_id', 1);
    }

    public function test_แท็บชำระเงิน_บิลชำระแล้วแสดงตามเดือนที่ชำระ()
    {
        $paid = $this->currentBills()
            ->join('receipts', 'receipts.ref_rent_bill_id', '=', 'rent_bills.id')
            ->where('receipts.ref_status_id', '!=', 0)
            ->where('rent_bills.ref_status_id', 5)
            ->whereRaw("DATE_FORMAT(".self::PAID.", '%Y-%m') <> CONCAT(rent_bills.year, '-', LPAD(rent_bills.month, 2, '0'))")
            ->orderByDesc('receipts.id')
            ->selectRaw("rooms.id as room_id, rent_bills.id as bill_id, rent_bills.invoice_number, rent_bills.year, rent_bills.month,
                         YEAR(".self::PAID.") as paid_year, MONTH(".self::PAID.") as paid_month")
            ->first();
        $overdue = $this->currentBills()->where('rent_bills.ref_status_id', 7)
            ->orderByDesc('rent_bills.id')
            ->select('rooms.id as room_id', 'rent_bills.id as bill_id', 'rent_bills.invoice_number', 'rent_bills.year', 'rent_bills.month')
            ->first();
        if (!$paid && !$overdue) {
            $this->markTestSkipped('ไม่มีบิลค่าเช่าของผู้เช่าปัจจุบันที่ใช้ทดสอบได้');
        }

        $this->browse(function (Browser $browser) use ($paid, $overdue) {
            $this->loginToBranch($browser);

            if ($paid) {
                // บิลชำระแล้ว: ขึ้นในเดือนที่ชำระ ไม่ขึ้นในเดือนของบิล (ถ้าเดือนบิลมีบิลอื่นค้าง ก็ต้องไม่ใช่บิลนี้)
                $browser->visit("/room/get-bill/{$paid->room_id}/{$paid->paid_year}-{$paid->paid_month}");
                $this->assertNoServerError($browser);
                $browser->assertSee($paid->invoice_number);
                $browser->visit("/room/get-bill/{$paid->room_id}/{$paid->year}-{$paid->month}");
                $this->assertNoServerError($browser);
                $browser->assertDontSee($paid->invoice_number);

                // ตัวเลือกเดือนในหน้าห้อง มีเดือนที่ชำระ
                $browser->visit("/room/{$paid->room_id}");
                $this->assertNoServerError($browser);
                $this->assertTrue((bool) $browser->script("return !!document.querySelector('#select2month option[value=\"{$paid->paid_year}-{$paid->paid_month}\"]')")[0],
                    'ตัวเลือกเดือนต้องมีเดือนที่ชำระ');
            }

            if ($overdue) {
                // บิลค้างชำระ: ขึ้นในเดือนของบิล
                $browser->visit("/room/get-bill/{$overdue->room_id}/{$overdue->year}-{$overdue->month}");
                $this->assertNoServerError($browser);
                $browser->assertSee($overdue->invoice_number);
            }
        });
    }
}
