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

            // ยกเลิกใบเสร็จ (เหตุผลในช่อง textarea ของ Swal)
            $this->openPage($browser);
            $browser->script("cancelReceipt({$ie->id});");
            $browser->waitFor('.swal2-textarea', 10)
                ->type('.swal2-textarea', 'E2E ทดสอบยกเลิก')
                ->click('.swal2-confirm')
                ->waitForTextIn('.swal2-popup', 'ยกเลิก ใบเสร็จ เรียบร้อยแล้ว', 15);

            $receipt->refresh();
            $this->assertEquals(0, $receipt->ref_status_id, 'ใบเสร็จต้องเป็นสถานะยกเลิก');
            $this->assertSame('E2E ทดสอบยกเลิก', $receipt->cancel_remark);
            $this->assertNotNull(IncomeExpenses::find($ie->id), 'รายการรายรับต้องยังอยู่ (ยกเลิกเฉพาะใบเสร็จ)');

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
