<?php

namespace Tests\Browser;

use Illuminate\Support\Facades\DB;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * เปลี่ยนมิเตอร์ / มิเตอร์เต็ม — แยกน้ำกับไฟ
 *  - กดปุ่มที่ตารางไฟ: modal ต้องขึ้นคำว่า "ไฟ" (เดิมขึ้น "น้ำ") และบันทึกลงคอลัมน์ ele_* + electricity_unit
 *  - กดปุ่มที่ตารางน้ำ: บันทึกลงคอลัมน์ของน้ำ + water_unit โดยไม่แตะของไฟ
 *  - ฟอร์มมี submit handler ตัวเดียว (เดิมผูกซ้ำทุกครั้งที่โหลดตาราง)
 *  - ตารางไฟแสดง (เลขตัวเก่า - เลขเดือนก่อน) เลขตัวใหม่ + หน่วยที่ใช้รวมการเปลี่ยนมิเตอร์
 */
class MeterChangeTest extends DuskTestCase
{
    private function pickMeter()
    {
        return DB::table('meters as m')
            ->join('rooms as r', 'r.id', '=', 'm.ref_room_id')
            ->join('floors as f', 'f.id', '=', 'r.ref_floor_id')
            ->join('buildings as b', 'b.id', '=', 'f.ref_building_id')
            ->where('b.ref_branch_id', self::BRANCH_ID)
            ->whereNull('r.deleted_at')
            ->where('m.month', (int) date('m'))->where('m.year', (int) date('Y'))
            ->where('m.electricity_unit', '>', 0)->where('m.water_unit', '>', 0)
            ->orderBy('m.id')
            ->first(['m.*', 'r.name as room_name']);
    }

    private function prevMeterRow($meter)
    {
        $p = \Carbon\Carbon::create((int) $meter->year, (int) $meter->month, 1)->subMonth();
        return DB::table('meters')->where('ref_room_id', $meter->ref_room_id)->where('month', $p->month)->where('year', $p->year)->first();
    }

    private function openModal(Browser $browser, string $table, string $fn, $meterId): void
    {
        // ปุ่มอาจอยู่ในแท็บ/แถวที่ไม่ได้แสดง → เช็กว่ามีใน DOM แล้วกดผ่าน jQuery
        $sel = json_encode("{$table} [onclick*=\"{$fn}('{$meterId}'\"]");
        $browser->waitUntil("$({$sel}).length > 0", 20)->pause(300);
        $this->assertFalse((bool) $browser->script("return $({$sel}).first().is(':disabled');")[0], 'ปุ่มเปลี่ยนมิเตอร์ต้องกดได้');
        $browser->script("$({$sel}).first().click();");
        $browser->waitFor('#change_meter.show', 10)->pause(500);
    }

    public function test_เปลี่ยนมิเตอร์ไฟ_แยกจากมิเตอร์น้ำ()
    {
        $meter = $this->pickMeter();
        if (!$meter) {
            $this->markTestSkipped('ไม่มีแถวมิเตอร์เดือนนี้ที่มีทั้งเลขน้ำและไฟ');
        }

        $this->browse(function (Browser $browser) use ($meter) {
            $this->loginToBranch($browser);
            $browser->visit('/meter')->waitUntil('typeof openChangeMeter === "function"', 15);
            $browser->waitUntil("$('.electricity_table [onclick*=changeMeterElectricity_form]').length > 0", 20);
            // โหลดตารางซ้ำ 2 รอบ → handler ต้องยังมีตัวเดียว
            $browser->script('loadWaterData(water_page);');
            $browser->pause(1500);
            $handlers = $browser->script("var e = $._data($('#change_meter_form')[0], 'events'); return e && e.submit ? e.submit.length : 0;")[0];
            $this->assertSame(1, (int) $handlers, 'ฟอร์มเปลี่ยนมิเตอร์ต้องมี submit handler ตัวเดียว');

            // ===== 1) ตารางไฟ =====
            $browser->script("$('#meter_electricity').click();");
            $this->openModal($browser, '.electricity_table', 'changeMeterElectricity_form', $meter->id);
            $browser->waitUntil('$("#meter_before_change").val() !== ""', 10);
            $modalText = $browser->script("return $('#change_meter').text();")[0];
            $this->assertStringContainsString('มิเตอร์ไฟเต็ม', $modalText);
            $this->assertStringContainsString('เปลี่ยนมิเตอร์ไฟ', $modalText);
            $this->assertStringNotContainsString('น้ำ', $modalText, 'modal ของมิเตอร์ไฟต้องไม่มีคำว่า น้ำ');
            // แบบในรูป: เดือนก่อน P, เดือนนี้จด C (ใช้ไป C-P) → เปลี่ยนมิเตอร์ ตัวใหม่เริ่ม 3
            //   ช่องเลขตัวเก่าต้องขึ้น C เอง ; หลังบันทึก แสดง (C - P) 3 และหน่วยที่ใช้ยังเป็น C-P เท่าเดิม ; เดือนก่อนไม่ถูกแตะ
            $prevBefore = $this->prevMeterRow($meter);
            $P = (int) optional($prevBefore)->electricity_unit;
            $C = (int) $meter->electricity_unit;
            $this->assertEquals($P, (int) $browser->value('#meter_before_change'), 'ช่องเลขมิเตอร์ตัวเก่า ต้องขึ้นเลขไฟของเดือนก่อนหน้า');

            // แบบ A108: แก้ช่องเลขตัวเก่า (= เลขเดือนก่อน) เป็น P+1 แล้วตัวใหม่เริ่ม 3
            //   → เดือนก่อนต้องเป็น P+1 ; เลขตัวเก่า = เลขเดือนนี้ก่อนเปลี่ยน (C) ; แสดง (C - (P+1)) 3 ; ใช้ไป C-P-1
            $P1 = $P + 1;
            $browser->script("$('#defaultRadio2').prop('checked', true); toggleReasonFields();");
            $browser->script("$('#meter_before_change').val('{$P1}'); $('#start_value_of_new_meter').val('3');");
            $browser->script("$('#change_meter_form').trigger('submit');");
            $browser->waitForTextIn('.swal2-popup', 'เปลี่ยนมิเตอร์ไฟ', 10);
            $this->confirmSwal($browser);
            $browser->waitForTextIn('.swal2-popup', 'เปลี่ยน มิเตอร์ไฟ เรียบร้อยแล้ว', 15)->pause(1500);

            $after = DB::table('meters')->where('id', $meter->id)->first();
            $this->assertEquals(3, (int) $after->electricity_unit, 'เลขไฟเดือนนี้ = เลขเริ่มต้นของมิเตอร์ตัวใหม่');
            $this->assertEquals($C, (int) $after->ele_meter_before_change, 'เลขตัวเก่า = เลขที่จดก่อนเปลี่ยน');
            $this->assertEquals(3, (int) $after->ele_start_value_of_new_meter);
            $this->assertEquals(2, (int) $after->ele_ref_reason_id);
            $this->assertEquals((float) $meter->water_unit, (float) $after->water_unit, 'เลขน้ำต้องไม่เปลี่ยน');
            $this->assertEquals((float) $meter->meter_before_change, (float) $after->meter_before_change, 'คอลัมน์ของน้ำต้องไม่เปลี่ยน');
            $this->assertEquals((int) $meter->ref_reason_id, (int) $after->ref_reason_id);
            $prevAfter = $this->prevMeterRow($meter);
            $this->assertNotNull($prevAfter, 'ต้องมีแถวมิเตอร์เดือนก่อน');
            $this->assertEquals($P1, (int) $prevAfter->electricity_unit, 'เลขไฟเดือนก่อนต้องถูกอัปเดตเป็นเลขที่กรอกในช่องเลขตัวเก่า');
            if ($prevBefore) {
                $this->assertEquals((float) $prevBefore->water_unit, (float) $prevAfter->water_unit, 'เลขน้ำเดือนก่อนต้องไม่เปลี่ยน');
            }
            $P = $P1; // ตารางใช้เลขเดือนก่อนที่อัปเดตแล้ว

            // ตารางไฟ: (C - P) 3 ; หน่วยที่ใช้ = 3 + C - 3 - P = C - P (เท่าก่อนเปลี่ยน)
            $input = ".electricity_table #room{$meter->id}";
            $browser->waitUntil("$('{$input}').length > 0 && $('{$input}').attr('data-saved') === '3'", 15)->pause(300);
            $key = $browser->script("return $('{$input}').attr('data-key');")[0];
            $this->assertEquals((string) ($C - $P), trim($browser->script("return $('#usage_ele_{$key}').text();")[0]), 'หน่วยที่ใช้ต้องเท่าก่อนเปลี่ยนมิเตอร์');
            // จดเลขมิเตอร์ตัวใหม่ 10 → ใช้ไป (C - P) + (10 - 3)
            $browser->script("$('{$input}').val('10').trigger('input');");
            $this->assertEquals((string) ($C - $P + 7), trim($browser->script("return $('#usage_ele_{$key}').text();")[0]), 'คำนวณสด = หน่วยตัวเก่า + หน่วยตัวใหม่');
            $browser->script("$('{$input}').val('3').trigger('input');");
            $prevCell = preg_replace('/\s+/', ' ', $browser->script("return $('#prev_ele_{$key}').parent().text();")[0]);
            $this->assertStringContainsString('(' . $C . ' - ' . $P . ') 3', $prevCell, 'ช่องเลขเดือนก่อนต้องแสดง (เลขตัวเก่า - เลขเดือนก่อน) เลขตัวใหม่');

            // ===== 2) ตารางน้ำ: มิเตอร์เต็ม =====
            $browser->script("$('#meter_water').click();");
            $this->openModal($browser, '.water_table', 'changeMeter_form', $meter->id);
            $browser->waitUntil('$("#meter_before_change").val() !== ""', 10);
            $this->assertEquals((int) optional($this->prevMeterRow($meter))->water_unit, (int) $browser->value('#meter_before_change'), 'ช่องเลขมิเตอร์น้ำตัวเก่า ต้องขึ้นเลขน้ำของเดือนก่อนหน้า');
            $modalText = $browser->script("return $('#change_meter').text();")[0];
            $this->assertStringContainsString('มิเตอร์น้ำเต็ม', $modalText);
            $this->assertStringNotContainsString('ไฟ', $modalText, 'modal ของมิเตอร์น้ำต้องไม่มีคำว่า ไฟ');
            $browser->script("$('#change_meter_form').trigger('submit');");
            $browser->waitForTextIn('.swal2-popup', 'เปลี่ยนมิเตอร์น้ำ', 10);
            $this->confirmSwal($browser);
            $browser->waitForTextIn('.swal2-popup', 'เปลี่ยน มิเตอร์น้ำ เรียบร้อยแล้ว', 15)->pause(1000);

            $after2 = DB::table('meters')->where('id', $meter->id)->first();
            $this->assertEquals(0, (int) $after2->water_unit, 'มิเตอร์น้ำเต็ม → เลขน้ำเดือนนี้เริ่มที่ 0');
            $this->assertEquals(9999, (int) $after2->meter_before_change);
            $this->assertEquals(1, (int) $after2->ref_reason_id);
            $this->assertEquals(3, (int) $after2->electricity_unit, 'เปลี่ยนน้ำต้องไม่แตะเลขไฟ');
            $this->assertEquals(2, (int) $after2->ele_ref_reason_id);
            // เลขน้ำเดือนนี้ = 0 (ตัวใหม่เริ่มจาก 0) → ต้องคำนวณ ไม่ใช่ถือว่ายังไม่จด : ใช้ไป = 0 + 9999 - 0 - เลขเดือนก่อน
            $Pw = (int) optional($this->prevMeterRow($meter))->water_unit;
            $wInput = ".water_table #room{$meter->id}";
            $browser->waitUntil("$('{$wInput}').length > 0 && $('{$wInput}').attr('data-changed') === '1'", 15)->pause(300);
            $wKey = $browser->script("return $('{$wInput}').attr('data-key');")[0];
            $this->assertEquals((string) (9999 - $Pw), trim($browser->script("return $('#usage_water_{$wKey}').text();")[0]), 'เลขเดือนนี้ 0 หลังเปลี่ยนมิเตอร์ ต้องคำนวณหน่วยที่ใช้');
            $browser->script("$('{$wInput}').val('0').trigger('input');");
            $this->assertEquals((string) (9999 - $Pw), trim($browser->script("return $('#usage_water_{$wKey}').text();")[0]), 'คำนวณสดตอนกรอก 0 หลังเปลี่ยนมิเตอร์ ต้องไม่เป็น 0');
            $this->assertNoServerError($browser);
        });
    }
}
