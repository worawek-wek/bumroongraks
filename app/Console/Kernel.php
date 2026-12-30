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

        // ตั้งแต่วันที่ 1 ของเดือน M สร้างบิลค่าเช่าไม่สมบูรณ์เดือน M+1 ให้ห้องรายเดือนที่มีผู้พัก (ทุกสาขา)
        // ค่าน้ำ/ไฟคิดใหม่เองเมื่อบันทึกมิเตอร์/เปิดดูบิล ; รันทุกชั่วโมงเป็น safety net — มีบิลแล้วไม่สร้างซ้ำ
        // (บันทึกมิเตอร์เดือน X ก็ยังสร้างบิลเดือน X+1 ได้เหมือนเดิม — MeterController → createIncompleteBillsFromMeter)
        $schedule->command('bill:generate-monthly')
                 ->hourly()
                 ->withoutOverlapping();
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
