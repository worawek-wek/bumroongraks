<?php

namespace Tests\Browser;

use App\Models\Receipt;
use App\Models\Setting_bill;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * ตั้งค่าบิล > ประเภทธุรกิจ (แบบ Horga) -> รายงานใบกำกับภาษี + ใบเสร็จค่าเช่า
 *   จด VAT แล้ว  : ใบเสร็จ = ใบเสร็จรับเงิน/ใบกำกับภาษี แยก VAT, รายงานคิด VAT
 *   บุคคลธรรมดา : ใบเสร็จธรรมดา, รายงานขึ้นคำเตือน VAT = 0
 */
class BillVatTest extends DuskTestCase
{
    // ใบเสร็จบิลค่าเช่า (ref_type_id 1) ล่าสุดของสาขาเทส
    private function rentReceiptId()
    {
        return Receipt::where('ref_type_id', 1)->where('ref_status_id', '!=', 0)
            ->whereHas('room.floor.building', fn ($q) => $q->where('ref_branch_id', self::BRANCH_ID))
            ->orderByDesc('id')->value('id');
    }

    // ตั้งประเภทธุรกิจผ่านหน้าจอ แล้วกดบันทึก + ยืนยัน
    private function saveBusinessType(Browser $browser, $type, $branchNo = null)
    {
        $browser->visit('/setting/manage-bill')->waitFor('#type')
            ->select('#type', (string) $type);
        if ($branchNo !== null) {
            $browser->waitFor('#branch_no')->clear('#branch_no')->type('#branch_no', $branchNo);
        }
        $browser->press('บันทึก');
        $this->confirmSwal($browser, 'ยืนยันการดำเนินการ?');
        $browser->waitForReload(null, 15)->waitFor('#type');
    }

    public function test_ช่องสาขาแสดงเฉพาะบริษัท_และบันทึกได้()
    {
        $this->browse(function (Browser $browser) {
            $this->loginToBranch($browser)->visit('/setting/manage-bill')->waitFor('#type');

            $browser->select('#type', '0')->assertMissing('#branch_no')
                ->select('#type', '2')->assertVisible('#branch_no')
                ->select('#type', '1')->assertVisible('#branch_no');

            $this->saveBusinessType($browser, 1, 'สำนักงานใหญ่');
            $browser->assertSelected('#type', '1')->assertInputValue('#branch_no', 'สำนักงานใหญ่');

            $row = Setting_bill::where('ref_branch_id', self::BRANCH_ID)->first();
            $this->assertSame(1, (int) $row->type);
            $this->assertSame('สำนักงานใหญ่', $row->branch_no);
        });
    }

    public function test_จด_vat_แล้ว_ใบเสร็จเป็นใบกำกับภาษี_และรายงานคิด_vat()
    {
        $this->browse(function (Browser $browser) {
            $this->loginToBranch($browser);
            $this->saveBusinessType($browser, 1, 'สำนักงานใหญ่');

            $browser->visit('/report/tax-invoice')->waitFor('.tax-table', 15)
                ->assertDontSee('สาขานี้ยังไม่ได้จดภาษีมูลค่าเพิ่ม');
            $this->assertNotSame('0.00', $browser->text('#stat-vat'), 'สาขาจด VAT แต่ VAT รวม = 0');

            $receipt = Receipt::find($this->rentReceiptId());
            $tax = $receipt->taxAmounts(true);
            $browser->visit('/pdf/receipt/'.$receipt->id)
                ->assertSee('ใบเสร็จรับเงิน/ใบกำกับภาษี')
                ->assertSee('ภาษีมูลค่าเพิ่ม 7%')
                ->assertSee(number_format($tax['vat'], 2))
                ->assertSee('(สำนักงานใหญ่)');
            $this->assertNoServerError($browser);
        });
    }

    public function test_บุคคลธรรมดา_ใบเสร็จธรรมดา_และรายงานขึ้นคำเตือน_vat_0()
    {
        $this->browse(function (Browser $browser) {
            $this->loginToBranch($browser);
            $this->saveBusinessType($browser, 0);

            $browser->visit('/report/tax-invoice')
                ->assertSee('สาขานี้ยังไม่ได้จดภาษีมูลค่าเพิ่ม')
                ->waitFor('.tax-table', 15)
                ->assertSeeIn('#stat-vat', '0.00');

            $browser->visit('/pdf/receipt/'.$this->rentReceiptId())
                ->assertSee('ใบเสร็จรับเงิน (Receipt)')
                ->assertDontSee('ใบกำกับภาษี')
                ->assertDontSee('ภาษีมูลค่าเพิ่ม 7%');

            // บุคคลธรรมดา -> ค่าสาขาถูกล้าง
            $this->assertNull(Setting_bill::where('ref_branch_id', self::BRANCH_ID)->value('branch_no'));
        });
    }
}
