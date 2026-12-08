<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * E2E (Laravel Dusk) — สร้าง DB สำหรับเทสใหม่ทุกครั้งก่อนรัน
 *   คัดลอกทุกตารางจาก DB หลัก (DB_DATABASE ใน .env) ไปที่ DB เทส (E2E_DB_DATABASE, ค่าเริ่มต้น bumroongraks_e2e)
 *   แล้วตั้งรหัสผ่านผู้ใช้เทสใน DB เทสเท่านั้น — DB หลักไม่ถูกแก้
 *   ใช้ผ่าน tests/Browser/run-e2e.ps1 (ไม่ต้องเรียกเอง)
 */
class E2eResetDb extends Command
{
    protected $signature = 'e2e:reset-db';
    protected $description = 'E2E: คัดลอก DB หลักไปเป็น DB เทส (bumroongraks_e2e) สำหรับ Laravel Dusk';

    // ผู้ใช้ที่เทสใช้ login (ใน DB เทสเท่านั้น)
    const USER_ID = 1;
    const PASSWORD = 'e2e-secret';

    public function handle()
    {
        if (app()->environment('production')) {
            $this->error('ห้ามรันบน production');
            return 1;
        }
        $source = config('database.connections.mysql.database');
        $target = env('E2E_DB_DATABASE', 'bumroongraks_e2e');
        if (!$target || $target === $source || !str_contains($target, 'e2e')) {
            $this->error("DB เทสต้องเป็นคนละตัวกับ DB หลัก และชื่อต้องมีคำว่า e2e (source=$source, target=$target)");
            return 1;
        }

        DB::statement("CREATE DATABASE IF NOT EXISTS `$target` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        // แถวที่ id = 0 (เช่น status_rooms) ต้องคงเป็น 0 ไม่ให้ auto increment เปลี่ยนเป็นเลขใหม่
        DB::statement("SET SESSION sql_mode = CONCAT_WS(',', @@SESSION.sql_mode, 'NO_AUTO_VALUE_ON_ZERO')");
        $tables = collect(DB::select("SELECT table_name AS t FROM information_schema.tables WHERE table_schema = ? AND table_type = 'BASE TABLE'", [$source]))->pluck('t');
        foreach ($tables as $t) {
            DB::statement("DROP TABLE IF EXISTS `$target`.`$t`");
            DB::statement("CREATE TABLE `$target`.`$t` LIKE `$source`.`$t`");
            DB::statement("INSERT INTO `$target`.`$t` SELECT * FROM `$source`.`$t`");
        }
        DB::statement('SET FOREIGN_KEY_CHECKS=1');

        // ผู้ใช้เทส: รหัสผ่านรู้ค่า + อีเมลปลอม (กันระบบส่งอีเมลจริง)
        DB::table("$target.users")->where('id', self::USER_ID)->update([
            'email' => 'e2e@example.test',
            'password' => Hash::make(self::PASSWORD),
        ]);
        // อีเมลผู้ใช้อื่น -> ปลอม (เมนูลางานส่งอีเมลหาหัวหน้า)
        DB::table("$target.users")->where('id', '!=', self::USER_ID)->whereNotNull('email')
            ->update(['email' => DB::raw("CONCAT('user', id, '@example.test')")]);

        $this->info("คัดลอก {$tables->count()} ตาราง: $source -> $target เรียบร้อย");
        return 0;
    }
}
