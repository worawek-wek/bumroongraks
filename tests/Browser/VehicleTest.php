<?php

namespace Tests\Browser;

use App\Models\Vehicle;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

/**
 * ยานพาหนะ: เพิ่มรถพร้อมรูปหลายรูป -> ตารางแสดงรูปย่อ -> จัดการรูป (เพิ่ม/ลบ) -> กดชื่อผู้เช่าเปิดข้อมูลผู้เช่า
 *           + บันทึกฟอร์มผู้เช่า (ลบรถแล้วสร้างใหม่) รูปต้องไม่หาย
 */
class VehicleTest extends DuskTestCase
{
    private function tinyPng(string $name): string
    {
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.$name;
        file_put_contents($path, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='));
        return $path;
    }

    private function openPage(Browser $browser): void
    {
        $browser->visit('/vehicle')
            ->waitUntil('typeof jQuery !== "undefined" && typeof bootstrap !== "undefined" && typeof openVehicleImages === "function"', 15)
            ->pause(500);
    }

    public function test_เพิ่มรถพร้อมรูป_จัดการรูป_และดูข้อมูลผู้เช่า()
    {
        $plate = 'E2E '.random_int(1000, 9999);
        $files = [$this->tinyPng('e2e_car_a.png'), $this->tinyPng('e2e_car_b.png')];

        $this->browse(function (Browser $browser) use ($plate, $files) {
            $this->loginToBranch($browser);
            $this->openPage($browser);

            $hasRoom = (bool) $browser->driver->executeScript("return $('#av_room option').filter(function(){ return this.value; }).length > 0;");
            if (!$hasRoom) {
                $this->markTestSkipped('สาขาทดสอบไม่มีห้องที่มีผู้เข้าพัก');
            }

            // 1) เพิ่มรถ + แนบ 2 รูป
            $browser->script("bootstrap.Modal.getOrCreateInstance(document.getElementById('addVehicleModal')).show();");
            $browser->waitFor('#addVehicleModal.show', 10)->pause(300);
            $browser->script(<<<JS
                var o = $('#av_room option').filter(function(){ return this.value; }).first();
                $('#av_room').val(o.val()).trigger('change');
                $('#addVehicleForm [name=car_registration]').val('{$plate}');
                $('#addVehicleForm [name=detail]').val('E2E รถทดสอบ');
            JS);
            $browser->driver->findElement(\Facebook\WebDriver\WebDriverBy::id('av_images'))->sendKeys(implode("\n", $files));
            $browser->pause(300);
            $this->assertEquals(2, (int) $browser->driver->executeScript("return document.querySelectorAll('#av_images_preview img').length;"));
            $browser->script("document.getElementById('addVehicleForm').requestSubmit();");
            $browser->waitForTextIn('.swal2-popup', 'เพิ่มยานพาหนะเรียบร้อย', 15);

            $vehi = Vehicle::where('car_registration', $plate)->latest('id')->first();
            $this->assertNotNull($vehi, 'ไม่ได้บันทึกรถ');
            $this->assertCount(2, $vehi->image_list, 'ต้องเก็บรูปครบ 2 รูป');

            // 2) ตาราง: ปุ่มรูป "2 รูป" + รูปย่อ
            $this->openPage($browser);
            $sel = ".vh-images-btn[data-vehicle-id=\"{$vehi->id}\"]";
            $browser->waitFor($sel, 15)->assertSeeIn($sel, '2 รูป');

            // 3) จัดการรูป: เพิ่ม 1 รูป แล้วลบ 1 รูป
            $browser->script("openVehicleImages({$vehi->id});");
            $browser->waitFor('#vehicleImagesModal.show #vi_gallery .vh-item', 15)->pause(300);
            $this->assertEquals(2, (int) $browser->driver->executeScript("return document.querySelectorAll('#vi_gallery .vh-item').length;"));
            $browser->driver->findElement(\Facebook\WebDriver\WebDriverBy::id('vi_images'))->sendKeys($this->tinyPng('e2e_car_c.png'));
            $browser->script("document.getElementById('vi_form').requestSubmit();");
            $browser->waitUntil("document.querySelectorAll('#vi_gallery .vh-item').length === 3", 15);
            $browser->script("$('#vi_gallery .vh-del').first().trigger('click');");
            $this->confirmSwal($browser, 'ลบรูปนี้?');
            $browser->waitUntil("document.querySelectorAll('#vi_gallery .vh-item').length === 2", 15);
            $vehi->refresh();
            $this->assertCount(2, $vehi->image_list, 'หลังเพิ่ม 1 ลบ 1 ต้องเหลือ 2 รูป');
            $browser->script("bootstrap.Modal.getOrCreateInstance(document.getElementById('vehicleImagesModal')).hide();");
            $browser->waitUntilMissing('#vehicleImagesModal.show', 10)->pause(800);

            // 4) กดชื่อผู้เช่า → modal ข้อมูลผู้เช่า แสดงทะเบียนรถ
            $browser->waitFor($sel, 15);
            $browser->script("$('{$sel}').closest('tr').find('.vh-renter-link').trigger('click');");
            $browser->waitFor('#renterDetailModal.show', 10)->waitForTextIn('#renterDetailBody', $plate, 15);
            $this->assertEquals(2, (int) $browser->driver->executeScript("return document.querySelectorAll('#renterDetailBody a[data-image-viewer] img').length >= 2 ? 2 : 0;"), 'ข้อมูลผู้เช่าต้องแสดงรูปรถ');
            $this->assertSame([], $this->jsErrorsOf($browser));

            // 5) ฟอร์มผู้เช่าลบรถแล้วสร้างใหม่ → รูปต้องตามทะเบียนไป
            $map = Vehicle::imagesByPlate(Vehicle::where('id', $vehi->id));
            $copy = new Vehicle();
            $copy->car_registration = ' '.$plate.' ';
            Vehicle::keepImages($copy, $map);
            $this->assertSame($vehi->images, $copy->images, 'รูปต้องย้ายตามทะเบียนรถ');

            // เก็บกวาด
            foreach ($vehi->image_list as $f) {
                @unlink(public_path(Vehicle::IMAGE_DIR.$f));
            }
            $vehi->delete();
        });
    }
}
