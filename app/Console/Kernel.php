<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        // สร้าง row มิเตอร์เดือนปัจจุบันให้ทุกห้องทุกสาขา
        // รันทุกนาทีเป็น safety net เผื่อวันที่ 1 ระบบมีปัญหา (เซิร์ฟเวอร์ล่ม/scheduler ไม่ยิง)
        // command เช็คเร็ว-ออกเร็ว (query เดียว) ถ้า row ครบแล้วจะไม่ทำอะไร จึงเบาแม้รันทุกนาที
        $schedule->command('meter:generate-current-month')
                 ->everyMinute()
                 ->withoutOverlapping();

        // สร้างบิลค่าเช่าเดือนปัจจุบันให้ห้องรายเดือนที่มีผู้พักอาศัย เมื่อถึง "วันที่ทำบิล" ของแต่ละสาขา
        // รันทุกชั่วโมงเป็น safety net: เช็คทุกสาขาว่าถึง billing_date หรือยัง (>=) ถ้าถึงแล้วและยังไม่มีบิลเดือนนี้จึงสร้าง
        // command เช็คก่อนสร้างทุกใบ + มี guard กันสร้างบิลล้ำอนาคต จึง idempotent รันซ้ำได้ไม่สร้างซ้ำ
        // ปิดแล้ว: เปลี่ยนเป็นสร้างบิลไม่สมบูรณ์ตอนบันทึกมิเตอร์ (MeterController → BillController::createIncompleteBillsFromMeter)
        // บันทึกมิเตอร์เดือน X → สร้างบิลเดือน X+1 ทันที; command ยังเรียกเองได้ด้วย php artisan bill:generate-monthly
        // $schedule->command('bill:generate-monthly')
        //          ->hourly()
        //          ->withoutOverlapping();
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
