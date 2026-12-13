<?php

namespace Tests\Browser;

use App\Models\IncomeExpenses;
use Illuminate\Support\Facades\DB;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * รายรับ-รายจ่าย: เพิ่มรายรับ (เงินสด) -> ใบเสร็จ RE... -> หน้าพิมพ์ใบเสร็จ -> ยกเลิกใบเสร็จพร้อมเหตุผล
 *                 เพิ่มรายจ่าย -> บันทึกยอด/ใบเสร็จ
 */
class IncomeExpenseTest extends DuskTestCase
{
    private function openPage(Browser $browser): void
    {
        $browser->visit('/income-expenses')
            ->waitUntil('typeof jQuery !== "undefined" && typeof bootstrap !== "undefined" && typeof cancelReceipt === "function"', 15)
            ->pause(500);
    }

    private function showModal(Browser $browser, $id): void
    {
        $browser->script("bootstrap.Modal.getOrCreateInstance(document.getElementById('{$id}')).show();");
        $browser->pause(400);
    }

    // เลือกตัวเลือกแรกที่มีค่าใน select (หมวดหมู่) — ไม่ผูกกับ id หมวดหมู่ใน DB
    private function pickFirstOption(Browser $browser, $selector): string
    {
        return (string) $browser->driver->executeScript(<<<JS
            var o = $('{$selector} option').filter(function(){ return this.value && this.value.indexOf('new:') !== 0; }).first();
            $('{$selector}').val(o.val()).trigger('change');
            return o.val();
        JS);
    }

    public function test_แก้ไขรายรับที่เพิ่มเอง()
    {
        $label = 'E2E แก้ไขรายรับ '.uniqid();

        $this->browse(function (Browser $browser) use ($label) {
            $this->loginToBranch($browser);
            $this->openPage($browser);
            $this->showModal($browser, 'income');
            $browser->script(<<<JS
                $('#insert_income [name=label]').val('{$label}');
                $('#selectRoomIncome').val('0').trigger('change');
                $('#insert_income [name="payment_sd_list[title][]"]').first().val('ค่าซักผ้า');
                $('#insert_income [name="payment_sd_list[price][]"]').first().val('250').trigger('input');
                $('#incomeRadio1').prop('checked', true).trigger('change');
            JS);
            $this->pickFirstOption($browser, '#selectCategoryIncome');
            $browser->script("$('#insert_income').trigger('submit');");
            $this->confirmSwal($browser, 'ยืนยันการดำเนินการ?');
            $browser->waitForTextIn('.swal2-popup', 'เพิ่มรายรับเรียบร้อยแล้ว', 15);
            $ie = IncomeExpenses::where('label', $label)->firstOrFail();
            $receiptNo = $ie->receipt->receipt_number;

            // เปิดรายละเอียด → ปุ่ม "แก้ไขรายการ" → ฟอร์มเดิมเติมข้อมูลให้
            $browser->script('Swal.close();');
            $browser->script("reopenView({$ie->id});");
            $browser->waitFor('#insurance.show #ie_btn_edit_income', 15)->pause(400)->click('#ie_btn_edit_income');
            $browser->waitFor('#income.show', 15)->pause(500);
            $browser->assertSeeIn('#income_modal_title', 'แก้ไขรายรับ');
            $this->assertSame($label, $browser->driver->executeScript("return $('#insert_income [name=label]').val();"));
            $this->assertSame('ค่าซักผ้า', $browser->driver->executeScript("return $('#insert_income [name=\"payment_sd_list[title][]\"]').first().val();"));
            $this->assertFalse((bool) $browser->driver->executeScript("return $('#incSplitModeCol').is(':visible');"), 'โหมดแก้ไขต้องซ่อนแยกชำระ');

            // แก้: รายละเอียด + ราคา 300 + เพิ่มรายการ 100 + ส่วนลด 50 → 350
            $browser->script(<<<JS
                $('#insert_income [name=label]').val('{$label} (แก้)');
                $('#insert_income [name="payment_sd_list[price][]"]').first().val('300').trigger('input');
                incAddRow(false, 'ค่ารีดผ้า', 100);
                incAddRow(true, 'ส่วนลดลูกค้าประจำ', 50);
                calculatePrice();
            JS);
            $browser->script("$('#insert_income').trigger('submit');");
            $this->confirmSwal($browser, 'บันทึกการแก้ไขรายรับ');
            $browser->waitForTextIn('.swal2-popup', 'บันทึกการแก้ไขรายรับเรียบร้อยแล้ว', 15);

            $ie->refresh();
            $receipt = $ie->receipt()->with('payment_list')->first();
            $this->assertSame($label.' (แก้)', $ie->label);
            $this->assertSame($receiptNo, $receipt->receipt_number, 'เลขใบเสร็จต้องเดิม');
            $this->assertEquals(350, (float) $receipt->total_amount);
            $this->assertEquals(3, $receipt->payment_list->where('document_type', 2)->count());
            $this->assertEquals(1, IncomeExpenses::where('label', 'like', $label.'%')->count(), 'ต้องไม่สร้างรายรับใหม่');

            // หน้าต่างรายละเอียดเปิดใหม่ แสดงยอดใหม่
            $browser->script('Swal.close();');
            $browser->waitFor('#insurance.show #ie_view_actions', 15)->pause(400);
            $browser->assertSeeIn('#insurance', 'ค่ารีดผ้า')->assertSeeIn('#insurance', '350');

            // ปิดแล้วเปิด "เพิ่มรายรับ" ใหม่ → กลับเป็นฟอร์มเพิ่ม
            $this->showModal($browser, 'income');
            $browser->assertSeeIn('#income_modal_title', 'เพิ่มรายรับ');
            $this->assertSame('', $browser->driver->executeScript("return $('#insert_income [name=label]').val();"));
            $this->assertSame([], $this->jsErrorsOf($browser));
        });
    }

    public function test_เพิ่มรายรับ_พิมพ์ใบเสร็จ_แล้วยกเลิกใบเสร็จ()
    {
        $label = 'E2E รายรับ '.uniqid();

        $this->browse(function (Browser $browser) use ($label) {
            $this->loginToBranch($browser);
            $this->openPage($browser);
            $this->showModal($browser, 'income');

            $browser->script(<<<JS
                $('#insert_income [name=label]').val('{$label}');
                $('#selectRoomIncome').val('0').trigger('change');
                $('#insert_income [name="payment_sd_list[title][]"]').first().val('ค่าซักผ้า');
                $('#insert_income [name="payment_sd_list[price][]"]').first().val('250').trigger('input');
                $('#incomeRadio1').prop('checked', true).trigger('change');
            JS);
            $category = $this->pickFirstOption($browser, '#selectCategoryIncome');
            $this->assertNotSame('', $category, 'ไม่มีหมวดหมู่รายรับให้เลือก');

            $browser->script("$('#insert_income').trigger('submit');");
            $this->confirmSwal($browser, 'ยืนยันการดำเนินการ?');
            $browser->waitForTextIn('.swal2-popup', 'เพิ่มรายรับเรียบร้อยแล้ว', 15);

            $ie = IncomeExpenses::where('label', $label)->first();
            $this->assertNotNull($ie, 'ไม่ได้บันทึกรายรับ');
            $this->assertEquals(1, $ie->type);
            $receipt = $ie->receipt;
            $this->assertNotNull($receipt, 'รายรับต้องมีใบเสร็จ');
            $this->assertMatchesRegularExpression('/^[A-Z]{2}\d{12}$/', $receipt->receipt_number);
            $this->assertEquals(1, $receipt->payment_channel);
            $this->assertEquals(250, (float) DB::table('payment_lists')->where('ref_payment_id', $receipt->id)->where('document_type', 2)->sum('price'));

            // หน้าพิมพ์ใบเสร็จรายรับ
            $browser->visit('/pdf/income-expenses/receipt/'.$ie->id)->pause(500);
            $this->assertNoServerError($browser);
            $browser->assertSee($receipt->receipt_number)->assertSee('ค่าซักผ้า')->assertSee('250');

            // ตารางไม่มีช่อง "จัดการ" — ปุ่มพิมพ์/ยกเลิกอยู่ในหน้าต่างรายละเอียด (คลิกแถว)
            $this->openPage($browser);
            $browser->waitForTextIn('#pills-profile', $label, 15);
            $this->assertFalse((bool) $browser->driver->executeScript("return Array.from(document.querySelectorAll('#DataTables_Table_0 thead th')).some(function (th) { return th.textContent.trim() === 'จัดการ'; });"), 'ตารางต้องไม่มีช่องจัดการ');
            $this->assertFalse((bool) $browser->driver->executeScript("return document.querySelector('#DataTables_Table_0 button[onclick^=\"cancelReceipt\"]') !== null;"), 'ปุ่มยกเลิกต้องไม่อยู่ในตาราง');
            $browser->script("$('#DataTables_Table_0 td[onclick=\"view({$ie->id})\"]').first().trigger('click');");
            $browser->waitFor('#insurance.show #ie_view_actions', 15)->pause(400);
            $browser->assertPresent('#ie_btn_print')->assertPresent('#ie_btn_cancel')->assertSeeIn('#insurance', 'ค่าซักผ้า');

            // ยกเลิกใบเสร็จจากปุ่มในหน้าต่างรายละเอียด (เหตุผลในช่อง textarea ของ Swal)
            $browser->click('#ie_btn_cancel');
            $browser->waitFor('.swal2-textarea', 10)
                ->type('.swal2-textarea', 'E2E ทดสอบยกเลิก')
                ->click('.swal2-confirm')
                ->waitForTextIn('.swal2-popup', 'ยกเลิก ใบเสร็จ เรียบร้อยแล้ว', 15);

            $receipt->refresh();
            $this->assertEquals(0, $receipt->ref_status_id, 'ใบเสร็จต้องเป็นสถานะยกเลิก');
            $this->assertSame('E2E ทดสอบยกเลิก', $receipt->cancel_remark);
            $this->assertNotNull(IncomeExpenses::find($ie->id), 'รายการรายรับต้องยังอยู่ (ยกเลิกเฉพาะใบเสร็จ)');

            // ยกเลิกแล้วเปิดหน้าต่างรายละเอียดให้อีกครั้ง: ขึ้น "ยกเลิกแล้ว" + ไม่มีปุ่มยกเลิก
            $browser->waitFor('#insurance.show #ie_view_actions', 15)->pause(400);
            $browser->assertSeeIn('#insurance', 'ยกเลิกแล้ว');
            $this->assertFalse((bool) $browser->driver->executeScript("return document.querySelector('#ie_btn_cancel') !== null;"), 'ใบที่ยกเลิกแล้วต้องไม่มีปุ่มยกเลิก');
            $browser->script('Swal.close();');

            $this->assertSame([], $this->jsErrorsOf($browser));

            // ยกเลิกซ้ำไม่ได้ (422 ที่ตั้งใจให้เกิด จะขึ้นใน console — ตรวจ JS error ก่อนหน้านี้แล้ว)
            $status = $browser->driver->executeAsyncScript(<<<JS
                var done = arguments[0];
                $.post('/income-expenses/cancel-receipt/{$ie->id}', {_token: $('input[name=_token]').first().val(), remark: 'ซ้ำ'})
                    .done(() => done(200)).fail(x => done(x.status));
            JS);
            $this->assertSame(422, $status, 'ยกเลิกใบเสร็จที่ยกเลิกแล้วซ้ำต้องไม่ได้');
        });
    }

    // รูป PNG 1x1 สำหรับแนบสลิป (สร้างไฟล์ชั่วคราว ไม่ต้องเก็บ fixture ใน repo)
    private function tinyPng(string $name): string
    {
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.$name;
        file_put_contents($path, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='));
        return $path;
    }

    public function test_รายรับโอนเงิน_แนบสลิปหลายรูป()
    {
        $label = 'E2E สลิปหลายรูป '.uniqid();
        $files = [$this->tinyPng('e2e_slip_a.png'), $this->tinyPng('e2e_slip_b.png'), $this->tinyPng('e2e_slip_c.png')];

        $this->browse(function (Browser $browser) use ($label, $files) {
            $this->loginToBranch($browser);
            $this->openPage($browser);
            $this->showModal($browser, 'income');

            $browser->script(<<<JS
                $('#insert_income [name=label]').val('{$label}');
                $('#selectRoomIncome').val('0').trigger('change');
                $('#insert_income [name="payment_sd_list[title][]"]').first().val('ค่าบริการ');
                $('#insert_income [name="payment_sd_list[price][]"]').first().val('120').trigger('input');
                $('#incomeRadio2').prop('checked', true).trigger('change');
                var b = $('#income_ref_bank_id option').filter(function(){ return this.value; }).first();
                if (b.length) $('#income_ref_bank_id').val(b.val()).trigger('change');
            JS);
            $this->pickFirstOption($browser, '#selectCategoryIncome');
            $this->assertTrue((bool) $browser->driver->executeScript("return document.getElementById('income_evidence').multiple;"), 'ช่องแนบสลิปต้องเลือกได้หลายรูป');

            $browser->driver->findElement(\Facebook\WebDriver\WebDriverBy::id('income_evidence'))->sendKeys(implode("\n", $files));
            $browser->pause(300);
            $this->assertEquals(3, (int) $browser->driver->executeScript("return document.querySelectorAll('#preview_income_evidence img').length;"), 'พรีวิวต้องแสดงครบ 3 รูป');

            $browser->script("$('#insert_income').trigger('submit');");
            $this->confirmSwal($browser, 'ยืนยันการดำเนินการ?');
            $browser->waitForTextIn('.swal2-popup', 'เพิ่มรายรับเรียบร้อยแล้ว', 15);

            $ie = IncomeExpenses::where('label', $label)->first();
            $this->assertNotNull($ie, 'ไม่ได้บันทึกรายรับ');
            $receipt = $ie->receipt;
            $this->assertEquals(2, (int) $receipt->payment_channel);
            $list = $receipt->evidence_list;
            $this->assertCount(3, $list, 'ใบเสร็จต้องเก็บสลิปครบ 3 รูป');
            $this->assertSame($list[0], $receipt->evidence_of_money_transfer, 'รูปแรกต้องอยู่ที่คอลัมน์เดิมด้วย');
            foreach ($list as $f) {
                $this->assertFileExists(public_path('upload/receipt/'.$f));
            }

            // ตาราง: รูปแรก + "+2" / หน้าต่างรายละเอียด: ครบ 3 รูป
            $this->openPage($browser);
            $browser->waitForTextIn('#pills-profile', $label, 15);
            $browser->script("$('#DataTables_Table_0 td[onclick=\"view({$ie->id})\"]').first().trigger('click');");
            $browser->waitFor('#insurance.show #ie_view_actions', 15)->pause(400);
            $this->assertEquals(3, (int) $browser->driver->executeScript("return document.querySelectorAll('#insurance .receipt-evidence-slip img').length;"), 'รายละเอียดต้องแสดงสลิปครบ 3 รูป');

            // แก้ไขรายการ (โอนเงิน มีสลิปเดิม) → ไม่ต้องแนบใหม่ ; เอาออก 1 รูป → เหลือ 2
            $browser->click('#ie_btn_edit_income')->waitFor('#income.show', 15)->pause(600);
            $this->assertEquals(3, (int) $browser->driver->executeScript("return $('#income_existing_slips .slip-preview-item').length;"), 'ฟอร์มแก้ไขต้องแสดงสลิปเดิม 3 รูป');
            $browser->script("$('#income_existing_slips .inc-slip-remove').last().trigger('click');");
            $browser->script("$('#insert_income [name=\"payment_sd_list[price][]\"]').first().val('150').trigger('input');");
            $browser->click('#income .modal-footer button[type=submit]'); // ปุ่มบันทึกจริง (ผ่านตัวตรวจบังคับแนบสลิปของระบบ)
            $this->confirmSwal($browser, 'บันทึกการแก้ไขรายรับ');
            $browser->waitForTextIn('.swal2-popup', 'บันทึกการแก้ไขรายรับเรียบร้อยแล้ว', 15);
            $receipt->refresh();
            $this->assertEquals(2, (int) $receipt->payment_channel);
            $this->assertSame(array_slice($list, 0, 2), $receipt->evidence_list, 'ต้องเหลือสลิปเดิม 2 รูป');
            $this->assertEquals(150, (float) $receipt->load('payment_list')->total_amount);
            $browser->waitFor('#insurance.show #ie_view_actions', 15)->pause(300); // รอหน้าต่างรายละเอียดโหลดใหม่เสร็จ (กันคำขอค้างข้ามไปเทสต์ถัดไป)
            $this->openPage($browser);
            $this->assertSame([], $this->jsErrorsOf($browser));

            foreach ($list as $f) {
                @unlink(public_path('upload/receipt/'.$f));
            }
        });
    }

    public function test_เพิ่มรายจ่าย()
    {
        $label = 'E2E รายจ่าย '.uniqid();

        $this->browse(function (Browser $browser) use ($label) {
            $this->loginToBranch($browser);
            $this->openPage($browser);
            $this->showModal($browser, 'expenses');

            $today = now()->format('d/m/Y');
            $browser->script(<<<JS
                $('#insert_expenses [name=label]').val('{$label}');
                $('#insert_expenses [name=amount]').val('180').trigger('input');
                $('#bs-datepicker-format').val('{$today}');
                $('#selectRoom').val('0').trigger('change');
                $('#insert_expenses #defaultRadio1').prop('checked', true).trigger('change');
            JS);
            $this->assertNotSame('', $this->pickFirstOption($browser, '#select2IE1'), 'ไม่มีหมวดหมู่รายจ่ายให้เลือก');

            $browser->script("$('#insert_expenses').trigger('submit');");
            $this->confirmSwal($browser, 'ยืนยันการดำเนินการ?');
            $browser->waitForTextIn('.swal2-popup', 'เพิ่มรายจ่ายเรียบร้อยแล้ว', 15);

            $ie = IncomeExpenses::where('label', $label)->first();
            $this->assertNotNull($ie, 'ไม่ได้บันทึกรายจ่าย');
            $this->assertEquals(2, $ie->type);
            $this->assertEquals(180, (float) $ie->amount);
            $this->assertEquals(now()->toDateString(), \Carbon\Carbon::parse($ie->date)->toDateString());
            $this->assertNotNull($ie->receipt, 'รายจ่ายต้องมีใบเสร็จ');

            // รายการใหม่ขึ้นในตารางเดือนนี้
            $this->openPage($browser);
            $browser->waitForTextIn('#pills-profile', $label, 15);
            $this->assertSame([], $this->jsErrorsOf($browser));
        });
    }
}
