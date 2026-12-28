<?php

namespace Tests\Browser;

use Illuminate\Support\Facades\DB;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * รายงาน: ตัวกรองเดือน/วันที่ ดึงทั้งยอดสรุปและรายการตาม "วันที่ชำระเงิน" (receipts.payment_date ; ไม่มี → created_at)
 *  - รายงานบิลค่าเช่า: ใบเสร็จขึ้นในเดือนที่ชำระ ไม่ขึ้นในเดือนของบิล (เมื่อคนละเดือน)
 *  - หน้ารายงาน/สรุป/Excel/PDF ที่แก้ ต้องเปิดได้ไม่มี error
 */
class ReportPaymentDateTest extends DuskTestCase
{
    private const PAID = 'COALESCE(receipts.payment_date, receipts.created_at)';

    private function branchReceipts()
    {
        return DB::table('receipts')
            ->join('rooms', 'rooms.id', '=', 'receipts.ref_room_id')
            ->join('floors', 'floors.id', '=', 'rooms.ref_floor_id')
            ->join('buildings', 'buildings.id', '=', 'floors.ref_building_id')
            ->where('buildings.ref_branch_id', self::BRANCH_ID)
            ->where('receipts.ref_status_id', '!=', 0);
    }

    public function test_รายงาน_กรองตามวันที่ชำระเงิน()
    {
        // ใบเสร็จค่าเช่าที่เดือนชำระ ≠ เดือนของบิล
        $rent = $this->branchReceipts()
            ->join('rent_bills', 'rent_bills.id', '=', 'receipts.ref_rent_bill_id')
            ->where('rent_bills.ref_type_id', 1)->whereIn('rent_bills.ref_status_id', [2, 5])
            ->whereRaw("DATE_FORMAT(".self::PAID.", '%Y-%m') <> CONCAT(rent_bills.year, '-', LPAD(rent_bills.month, 2, '0'))")
            ->orderByDesc('receipts.id')
            ->selectRaw("receipts.receipt_number, DATE_FORMAT(".self::PAID.", '%Y-%m') as paid_month, CONCAT(rent_bills.year, '-', LPAD(rent_bills.month, 2, '0')) as bill_month, DATE(".self::PAID.") as paid_date")
            ->first();
        $this->assertNotNull($rent, 'ไม่มีใบเสร็จค่าเช่าที่ชำระคนละเดือนกับบิลใน DB เทส');

        $this->browse(function (Browser $browser) use ($rent) {
            $this->loginToBranch($browser);

            // รายการบิลค่าเช่า: ขึ้นในเดือนที่ชำระ / ไม่ขึ้นในเดือนของบิล
            $browser->visit('/report/rent-bill/datatable?month=' . $rent->paid_month);
            $this->assertNoServerError($browser);
            $browser->assertSee($rent->receipt_number);
            $browser->visit('/report/rent-bill/datatable?month=' . $rent->bill_month);
            $this->assertNoServerError($browser);
            $browser->assertDontSee($rent->receipt_number);

            // หน้าที่แก้ตัวกรอง — เปิดได้ไม่มี error
            $m = $rent->paid_month;
            $d = $rent->paid_date;
            $urls = [
                "/report/view-overview/datatable?month=$m",
                "/report/view-overview/excel?month=$m",
                "/pdf/report/view-overview?month=$m",
                "/report/rent-bill/summary?month=$m",
                "/report/rent-bill/excel?month=$m",
                "/pdf/report/rent-bill?month=$m",
                "/report/income/datatable?date=$d",
                "/report/income/other-view?date=$d",
                "/pdf/report/income?date=$d",
                "/report/move-out/datatable?month=$m",
                "/report/move-out/export/excel?month=$m",
                "/report/bad-debt/datatable?month=$m",
                "/report/deposit/summary?month=$m",
                "/report/deposit/datatable?month=$m",
                "/report/deposit/excel?month=$m",
                "/pdf/report/deposit?month=$m",
            ];
            foreach ($urls as $u) {
                if (str_contains($u, 'excel')) {
                    // ไฟล์ดาวน์โหลด: เช็กผ่าน fetch ว่า status 200
                    $status = $browser->visit('/report/rent-bill')->script("var x=new XMLHttpRequest(); x.open('GET','$u',false); x.send(); return x.status;")[0];
                    $this->assertSame(200, (int) $status, "$u ต้องตอบ 200");
                    continue;
                }
                $browser->visit($u);
                $this->assertNoServerError($browser);
            }
        });
    }
}
