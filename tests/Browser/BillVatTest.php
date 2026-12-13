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

    // บิลค่าเช่ารายเดือนของสาขาเทส ที่มีหลายรายการ (มีทั้งค่าเช่า = N และค่าน้ำ/ไฟ ฯลฯ = V ตามค่าเริ่มต้น)
    private function monthlyRentBill(): ?\App\Models\RentBill
    {
        return \App\Models\RentBill::where('ref_type_id', 1)
            ->whereHas('room_for_rent.room.floor.building', fn ($q) => $q->where('ref_branch_id', self::BRANCH_ID))
            ->whereHas('occupancy', fn ($q) => $q->where('booking_type', 2))
            ->has('payment_list', '>=', 2)
            ->orderByDesc('id')->first();
    }

    // V/N ของแต่ละแถวในตาราง VAT แรกของหน้า (ต้นฉบับ)
    private function vnColumn(Browser $browser): array
    {
        return $browser->driver->executeScript(
            "var t = document.querySelector('.vt-table'); if (!t) return null;"
            ." return [...t.querySelectorAll('tr')].slice(1).map(r => r.children[1].textContent.trim());"
        );
    }

    // ลูกค้าขอ (แบบ Horga): ใบแจ้งหนี้/ใบเสร็จของสาขาจด VAT มีคอลัมน์ V/N + VAT ต่อรายการ และสรุป NON-VAT / VAT Items / VAT
    public function test_จด_vat_แล้ว_ใบแจ้งหนี้และใบเสร็จมีคอลัมน์_vn()
    {
        $bill = $this->monthlyRentBill();
        if (!$bill) {
            $this->markTestSkipped('ไม่มีบิลค่าเช่ารายเดือนหลายรายการในสาขาเทส');
        }

        $this->browse(function (Browser $browser) use ($bill) {
            $this->loginToBranch($browser);
            $this->saveBusinessType($browser, 1, 'สำนักงานใหญ่');
            VatItem::where('ref_branch_id', self::BRANCH_ID)->delete(); // ใช้ค่าเริ่มต้น: รายเดือน ค่าเช่า = N, ที่เหลือ = V
            VatItem::forgetCache();

            $tax = $bill->taxAmounts(true);
            $expected = $bill->payment_list->map(fn ($pl) => $tax['lines'][$pl->id]['is_vat'] ? 'V' : 'N')->values()->all();

            // ใบแจ้งหนี้
            $browser->visit('/pdf/invoice/'.$bill->id)->waitFor('.vt-table', 15)
                ->assertSee('V/N*')
                ->assertSee('ภาษี(VAT)')
                ->assertSee('มูลค่าสินค้าที่ยกเว้นภาษีมูลค่าเพิ่ม (NON-VAT Items)')
                ->assertSee('มูลค่าสินค้าที่เสียภาษีมูลค่าเพิ่ม (VAT Items)')
                ->assertSee('ภาษีมูลค่าเพิ่ม 7% (VAT amount)')
                ->assertSee(number_format($tax['vat'], 2))
                ->assertSee(number_format($tax['total'], 2));
            $this->assertSame($expected, $this->vnColumn($browser), 'V/N ในใบแจ้งหนี้ต้องตรงกับรายการที่ตั้งค่าคิด VAT');
            $this->assertContains('N', $expected, 'ค่าเช่าห้องรายเดือน (ค่าเริ่มต้น) ต้องเป็น N');
            // ยอดต่อแถวรวมกันได้ยอดสรุป
            $this->assertEqualsWithDelta($tax['total'], $tax['exempt'] + $tax['taxable'] + $tax['vat'], 0.001);
            $this->assertEqualsWithDelta($tax['vat'], collect($tax['lines'])->sum('vat'), 0.03);
            $this->assertNoServerError($browser);

            // ใบเสร็จ/ใบกำกับภาษีของบิลนี้ (ถ้ามี)
            $receipt = Receipt::where('ref_rent_bill_id', $bill->id)->where('ref_type_id', 1)->where('ref_status_id', '!=', 0)->first();
            if ($receipt) {
                $rtax = $receipt->taxAmounts(true);
                $browser->visit('/pdf/receipt/'.$receipt->id)->waitFor('.vt-table', 15)
                    ->assertSee('ใบเสร็จรับเงิน/ใบกำกับภาษี')
                    ->assertSee('V/N*');
                $this->assertSame(
                    $receipt->payment_list->map(fn ($pl) => $rtax['lines'][$pl->id]['is_vat'] ? 'V' : 'N')->values()->all(),
                    $this->vnColumn($browser)
                );
            }

            // บุคคลธรรมดา -> ใบแจ้งหนี้แบบเดิม ไม่มีคอลัมน์ V/N
            $this->saveBusinessType($browser, 0);
            $browser->visit('/pdf/invoice/'.$bill->id)->waitForText('ใบแจ้งหนี้', 15)
                ->assertDontSee('V/N*')
                ->assertDontSee('NON-VAT Items')
                ->assertMissing('.vt-table');
        });
    }

    // หน้าบิลค่าเช่า: ปุ่มฟันเฟือง -> ตั้งค่าหัวบิล / ตั้งค่าบิล VAT (เลื่อนไปที่รายการที่คิด VAT)
    public function test_ปุ่มฟันเฟืองหน้าบิล_ไปตั้งค่าบิล_vat()
    {
        $this->browse(function (Browser $browser) {
            $this->loginToBranch($browser);
            $this->saveBusinessType($browser, 1, 'สำนักงานใหญ่');

            $browser->visit('/bill')->waitFor('#bill_setting_btn', 15)
                ->click('#bill_setting_btn')
                ->waitForLink('ตั้งค่าหัวบิล')
                ->assertSeeLink('ตั้งค่าบิล VAT')
                ->clickLink('ตั้งค่าบิล VAT')
                ->waitFor('#vat_items_table', 15)
                ->assertVisible('#vat_items_table');
            $this->assertStringEndsWith('/setting/manage-bill#vat', $browser->driver->getCurrentURL());
            // เลื่อนลงมาที่ตารางรายการ VAT แล้ว
            $browser->waitUsing(5, 200, fn () => (bool) $browser->driver->executeScript(
                "var r = document.getElementById('vat_items_wrap').getBoundingClientRect(); return r.top < window.innerHeight && r.bottom > 0;"
            ), 'ไม่เลื่อนไปที่รายการที่คิด VAT');

            $browser->visit('/bill')->waitFor('#bill_setting_btn', 15)
                ->click('#bill_setting_btn')->waitForLink('ตั้งค่าหัวบิล')
                ->clickLink('ตั้งค่าหัวบิล')
                ->waitFor('#type', 15);
            $this->assertStringEndsWith('/setting/manage-bill', $browser->driver->getCurrentURL());
            $this->assertSame([], $this->jsErrorsOf($browser));
        });
    }
}
