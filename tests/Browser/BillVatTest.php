<?php

namespace Tests\Browser;

use App\Models\Receipt;
use App\Models\Setting_bill;
use App\Models\VatItem;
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

    // ตั้งค่าบิล > รายการที่คิด VAT (แยกตามสาขา): ติ๊กทั้งหมด / ไม่ติ๊กเลย → VAT ในใบเสร็จและรายงานเปลี่ยนตาม
    public function test_รายการที่คิด_vat_แยกตามสาขา()
    {
        // จัดประเภทรายการ (ไม่ต้องใช้เบราว์เซอร์)
        $mk = function ($title, $extra = []) {
            $p = new \App\Models\PaymentList;
            $p->title = $title; $p->discount = 0; $p->fine = 0; $p->ref_room_rent_item_id = null;
            foreach ($extra as $k => $v) $p->$k = $v;
            return $p;
        };
        $this->assertSame('rent', VatItem::keyFor($mk('ค่าเช่าห้อง (Room rate) 101'), self::BRANCH_ID));
        $this->assertSame('rent_item:5', VatItem::keyFor($mk('ค่าเช่าเฟอร์นิเจอร์', ['ref_room_rent_item_id' => 5]), self::BRANCH_ID));
        $this->assertSame('water', VatItem::keyFor($mk('ค่าน้ำ (15 - 10 = 5 ยูนิต)'), self::BRANCH_ID));
        $this->assertSame('electricity', VatItem::keyFor($mk('ค่าไฟฟ้า (120 - 100 = 20 ยูนิต)'), self::BRANCH_ID));
        $this->assertSame('parking', VatItem::keyFor($mk('ค่าที่จอดรถยนต์'), self::BRANCH_ID));
        $this->assertSame('discount', VatItem::keyFor($mk('ส่วนลด', ['discount' => 1]), self::BRANCH_ID));
        $this->assertSame('other', VatItem::keyFor($mk('ค่าซ่อมประตู'), self::BRANCH_ID));
        $this->assertNotSame('water', VatItem::keyFor($mk('ค่าน้ำดื่ม'), self::BRANCH_ID), 'ค่าน้ำดื่มไม่ใช่ค่าน้ำประปา');

        $this->browse(function (Browser $browser) {
            $this->loginToBranch($browser);
            $this->saveBusinessType($browser, 1, 'สำนักงานใหญ่');
            $browser->assertVisible('#vat_items_table');
            $browser->select('#type', '0')->assertMissing('#vat_items_table')->select('#type', '1')->assertVisible('#vat_items_table');

            $receipt = Receipt::find($this->rentReceiptId());
            $this->assertNotNull($receipt);

            // ไม่ติ๊กเลย → VAT 0 ทั้งใบ
            $browser->script("document.querySelectorAll('.vat-item-check').forEach(c => c.checked = false);");
            $browser->press('บันทึก');
            $this->confirmSwal($browser, 'ยืนยันการดำเนินการ?');
            $browser->waitForReload(null, 15)->waitFor('#vat_items_table');
            $this->assertFalse((bool) $browser->driver->executeScript("return [...document.querySelectorAll('.vat-item-check')].some(c => c.checked);"), 'ต้องบันทึกค่าไม่ติ๊กไว้');
            $this->assertSame(0, VatItem::where('ref_branch_id', self::BRANCH_ID)->where(fn ($q) => $q->where('vat_monthly', 1)->orWhere('vat_daily', 1))->count());
            VatItem::forgetCache();
            $tax = $receipt->fresh()->taxAmounts(true);
            $this->assertEquals(0, $tax['vat'], 'ไม่มีรายการคิด VAT → VAT = 0');
            $browser->visit('/pdf/receipt/'.$receipt->id)->assertSee('ภาษีมูลค่าเพิ่ม 7%');
            $this->assertNoServerError($browser);

            // ติ๊กทั้งหมด → ทุกรายการคิด VAT: VAT = ยอดรวม - ยอดรวม/1.07
            $browser->visit('/setting/manage-bill')->waitFor('#vat_items_table');
            $browser->script("document.querySelectorAll('.vat-item-check').forEach(c => c.checked = true);");
            $browser->press('บันทึก');
            $this->confirmSwal($browser, 'ยืนยันการดำเนินการ?');
            $browser->waitForReload(null, 15)->waitFor('#vat_items_table');
            VatItem::forgetCache();
            $tax = $receipt->fresh()->taxAmounts(true);
            $this->assertEquals(0, $tax['exempt'], 'ทุกรายการคิด VAT → ไม่มียอดยกเว้น');
            $this->assertEqualsWithDelta($tax['total'] - $tax['total'] / 1.07, $tax['vat'], 0.02);
            if ($tax['vat'] != 0) {
                $browser->visit('/pdf/receipt/'.$receipt->id)->assertSee(number_format($tax['vat'], 2));
            }
            $browser->visit('/report/tax-invoice')->waitFor('.tax-table', 15);
            $this->assertNoServerError($browser);

            // คืนค่าเริ่มต้น (ไม่มีแถว = กติกาเดิม)
            VatItem::where('ref_branch_id', self::BRANCH_ID)->delete();
            VatItem::forgetCache();
        });
    }
}
