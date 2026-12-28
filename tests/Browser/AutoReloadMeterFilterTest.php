<?php

namespace Tests\Browser;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * ฟีเจอร์ชุดใหม่:
 *  1) มิเตอร์: เดือนที่ยังไม่มีข้อมูล แสดงช่องกรอกให้ทุกห้อง (placeholder) -> กดบันทึกแล้วค่อยสร้างแถว (ไม่ซ้ำ)
 *  2) บิลค่าเช่า: โหลดใหม่อัตโนมัติ (billAutoReload) ต้องคงบิลที่ติ๊กไว้ และไม่แสดง overlay "กำลังโหลด"
 *  3) ผังห้อง: filter สถานะห้อง (ห้องว่าง) + จำค่าไว้หลังรีโหลดหน้า + ปุ่ม "แสดงทุกห้อง"
 */
class AutoReloadMeterFilterTest extends DuskTestCase
{
    private function branchRooms()
    {
        return DB::table('rooms as r')
            ->join('floors as f', 'f.id', '=', 'r.ref_floor_id')
            ->join('buildings as b', 'b.id', '=', 'f.ref_building_id')
            ->where('b.ref_branch_id', self::BRANCH_ID)
            ->whereNull('r.deleted_at'); // ห้องที่ลบจากตั้งค่าผังห้อง (soft delete) ไม่แสดง
    }

    public function test_มิเตอร์_เดือนที่ไม่มีข้อมูล_กรอกแล้วสร้างแถวเดียว()
    {
        // หาเดือนในอดีตที่มีห้องในสาขายังไม่มีแถวมิเตอร์
        $roomIds = $this->branchRooms()->pluck('r.id');
        $target = null;
        for ($i = 2; $i <= 24 && !$target; $i++) {
            $d = Carbon::today()->startOfMonth()->subMonths($i);
            $has = DB::table('meters')->whereIn('ref_room_id', $roomIds)
                ->where('month', (int) $d->month)->where('year', (int) $d->year)->pluck('ref_room_id');
            $missing = $roomIds->diff($has)->first();
            if ($missing) {
                $target = (object) ['room' => $missing, 'date' => $d];
            }
        }
        if (!$target) {
            $this->markTestSkipped('ทุกห้องมีแถวมิเตอร์ครบทุกเดือน');
        }
        $y = (int) $target->date->year;
        $m = (int) $target->date->month;
        $mid = "n{$target->room}-{$y}-{$m}";

        $this->browse(function (Browser $browser) use ($target, $y, $m, $mid) {
            $this->loginToBranch($browser);
            $browser->visit('/meter')->waitUntil('typeof loadWaterData === "function"', 15);
            $browser->script("$('.p_water_search[name=month]').val('" . $target->date->format('Y-m') . "'); loadWaterData(water_page);");
            $input = ".water_table #room{$mid}";
            $browser->waitFor($input, 20)->pause(300);
            $this->assertNoServerError($browser);

            // ห้องที่ยังไม่มีแถว: ปุ่มเปลี่ยนมิเตอร์ต้องกดไม่ได้
            $this->assertTrue((bool) $browser->script("return $('.water_table [onclick*=\"changeMeter_form(\\'{$mid}\\'\"]').is(':disabled')")[0],
                'ปุ่มเปลี่ยนมิเตอร์ของแถวที่ยังไม่บันทึกต้อง disabled');

            $browser->script("$('{$input}').val('321').trigger('input');");
            $browser->script('updateRoomWater();');
            $browser->waitForTextIn('.swal2-popup', 'เรียบร้อย', 15);
            $browser->pause(800);

            $rows = DB::table('meters')->where('ref_room_id', $target->room)->where('month', $m)->where('year', $y)->get();
            $this->assertCount(1, $rows, 'ต้องสร้างแถวมิเตอร์ 1 แถว');
            $this->assertEquals(321, (int) $rows[0]->water_unit);
            $this->assertEquals(0, (int) $rows[0]->electricity_unit, 'ไฟยังไม่กรอก ต้องเป็น 0');

            // หลังบันทึกตารางโหลดใหม่ ต้องใช้ id จริงแล้ว
            $browser->waitFor(".water_table #room{$rows[0]->id}", 15);
            $this->assertEquals('321', $browser->value(".water_table #room{$rows[0]->id}"));

            // บันทึกซ้ำด้วยค่าเดิมผ่าน id จริง -> ต้องไม่เพิ่มแถว
            $browser->waitUntilMissing('.swal2-popup', 10);
            $browser->script("$('.water_table #room{$rows[0]->id}').val('330').trigger('input'); updateRoomWater();");
            $browser->waitForTextIn('.swal2-popup', 'เรียบร้อย', 15)->pause(800);
            $this->assertSame(1, DB::table('meters')->where('ref_room_id', $target->room)->where('month', $m)->where('year', $y)->count());
            $this->assertEquals(330, (int) DB::table('meters')->where('id', $rows[0]->id)->value('water_unit'));

            $this->assertSame([], $this->jsErrorsOf($browser), 'มี JS error หน้ามิเตอร์');
        });
    }

    public function test_บิลค่าเช่า_โหลดอัตโนมัติ_คงติ๊ก_ไม่มีspinner()
    {
        $this->browse(function (Browser $browser) {
            $this->loginToBranch($browser);
            $browser->visit('/bill')->waitUntil('typeof billAutoReload === "function"', 15);
            $browser->waitUntil('$("#pills-tabContent").children().length > 0 && !isNaN(billLoadSeq) && billLoadSeq > 0', 20)->pause(800);
            $this->assertNoServerError($browser);

            $hasBill = $browser->script('return $(".ids_invoice").length')[0];
            if (!$hasBill) {
                $this->markTestSkipped('เดือนนี้ไม่มีบิลให้ติ๊ก');
            }
            $id = $browser->script('var c = $(".ids_invoice").first(); c.prop("checked", true).trigger("change"); return String(c.val());')[0];

            // ดักว่า overlay "กำลังโหลด" ขึ้นไหม + ติดป้ายเนื้อหาเก่า (ไว้รู้ว่าโหลดใหม่แล้ว)
            $browser->script(<<<'JS'
                window.__ovShown = false;
                var ov = document.getElementById('loadingOverlay');
                if (ov) new MutationObserver(function(){ if (ov.style.display === 'flex') window.__ovShown = true; })
                    .observe(ov, {attributes: true, attributeFilter: ['style']});
                $('#pills-tabContent').children().attr('data-e2e-old', '1');
                window.__seqBefore = billLoadSeq;
            JS);
            $browser->script('billAutoReload();');
            $browser->waitUntil('billLoadSeq > window.__seqBefore && $("#pills-tabContent [data-e2e-old]").length === 0', 20)->pause(600);

            $this->assertTrue((bool) $browser->script("return $('.ids_invoice[value=\"{$id}\"]').first().is(':checked')")[0],
                'บิลที่ติ๊กไว้ต้องยังติ๊กอยู่หลังโหลดอัตโนมัติ');
            $this->assertFalse((bool) $browser->script('return window.__ovShown')[0], 'โหลดอัตโนมัติต้องไม่แสดง spinner');
            $this->assertFalse((bool) $browser->script('return !!window.ajaxLoadingSilent')[0], 'ต้องคืนค่า ajaxLoadingSilent เป็น false');

            // เปิด modal อยู่ -> ไม่โหลดทับ
            $browser->script("bootstrap.Modal.getOrCreateInstance(document.getElementById('invoice')).show(); window.__seqBefore = billLoadSeq;");
            $browser->waitFor('#invoice.show', 10);
            $browser->script('billAutoReload();');
            $browser->pause(500);
            $this->assertTrue((bool) $browser->script('return billLoadSeq === window.__seqBefore')[0], 'เปิด modal อยู่ต้องไม่โหลดใหม่');

            $this->assertSame([], $this->jsErrorsOf($browser), 'มี JS error หน้าบิล');
        });
    }

    public function test_ผังห้อง_filter_ห้องว่าง()
    {
        $vacant = $this->branchRooms()->where('r.status', 0)->pluck('r.name')->map(fn ($n) => trim($n))->all();
        $all = $this->branchRooms()->count();
        if (!$vacant || count($vacant) === $all) {
            $this->markTestSkipped('ต้องมีทั้งห้องว่างและห้องไม่ว่าง');
        }

        $this->browse(function (Browser $browser) use ($vacant, $all) {
            $this->loginToBranch($browser);
            $browser->visit('/room')->waitUntil('typeof roomStatusFilterChanged === "function"', 15);
            $browser->script("localStorage.removeItem('roomStatusFilter');");
            $browser->visit('/room')->waitFor('#pills-tabContent .room-box', 20)->pause(500);
            $this->assertNoServerError($browser);
            $before = (int) $browser->script('return $("#pills-home .room-box").length')[0];
            $this->assertSame($all, $before, 'ไม่ติ๊กอะไร = แสดงทุกห้อง');

            $browser->script("$('#rsf_vacant').prop('checked', true).trigger('change');");
            $browser->waitUntil('$("#pills-home .room-box").length === ' . count($vacant), 20)->pause(300);
            $names = $browser->script('return $("#pills-home .room-box .card-title b").map(function(){ return $.trim($(this).text()); }).get()')[0];
            sort($names);
            $exp = $vacant;
            sort($exp);
            $this->assertSame($exp, $names, 'filter ห้องว่างต้องแสดงเฉพาะห้องว่าง');
            $browser->assertSeeIn('#roomStatusFilterLabel', 'ห้องว่าง');

            // รีโหลดหน้า -> ยังจำ filter ไว้
            $browser->refresh()->waitFor('#pills-tabContent .room-box', 20)->pause(500);
            $this->assertTrue((bool) $browser->script("return $('#rsf_vacant').is(':checked')")[0], 'ต้องจำ filter หลังรีโหลด');
            $this->assertSame(count($vacant), (int) $browser->script('return $("#pills-home .room-box").length')[0]);

            // แสดงทุกห้อง
            $browser->script("$('#roomStatusFilterAll').trigger('click');");
            $browser->waitUntil('$("#pills-home .room-box").length === ' . $all, 20);
            $browser->assertSeeIn('#roomStatusFilterLabel', 'ทั้งหมด');

            $this->assertSame([], $this->jsErrorsOf($browser), 'มี JS error หน้าผังห้อง');
        });
    }
}
