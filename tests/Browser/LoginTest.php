<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

// เข้าสู่ระบบผ่านฟอร์มจริง (ไม่ใช้ loginAs)
class LoginTest extends DuskTestCase
{
    public function test_รหัสผ่านผิด_ขึ้นข้อความผิดพลาด_และไม่เข้าระบบ()
    {
        $this->browse(function (Browser $browser) {
            $browser->logout()
                ->visit('/login')
                ->type('#email', self::USER_EMAIL)
                ->type('#password', 'wrong-password')
                ->click('#btn-login')
                ->waitForTextIn('#error-password', 'Wrong email or password.', 10)
                ->assertPathIs('/login');
        });
    }

    public function test_รหัสผ่านถูก_เข้าหน้าเลือกสาขา_แล้วเข้า_dashboard_ของสาขา()
    {
        $this->browse(function (Browser $browser) {
            $browser->logout()
                ->visit('/login')
                ->type('#email', self::USER_EMAIL)
                ->type('#password', self::USER_PASSWORD)
                ->click('#btn-login')
                ->waitForLocation('/branch/manage', 15)
                ->assertPathIs('/branch/manage');
            $this->assertNoServerError($browser);

            // เลือกสาขา: /dashboard/{id} ตั้งสาขาใน session แล้ว redirect ไป /dashboard
            $browser->visit('/dashboard/'.self::BRANCH_ID)
                ->waitFor('.layout-page', 15)
                ->assertPathIs('/dashboard');
            $this->assertNoServerError($browser);

            // ออกจากระบบ -> กลับหน้า login
            $browser->visit('/logout')->assertPathIs('/login');
        });
    }
}
