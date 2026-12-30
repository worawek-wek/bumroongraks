<?php

namespace App\Console\Commands;

use App\Http\Controllers\BillController;
use Illuminate\Console\Command;

class GenerateMonthlyRentBills extends Command
{
    /**
     * สร้างบิลค่าเช่าไม่สมบูรณ์ของ "เดือนถัดไป" ตั้งแต่วันที่ 1 ของเดือนปัจจุบัน (ทุกสาขา)
     * เรียกเองได้ด้วย: php artisan bill:generate-monthly
     *
     * @var string
     */
    protected $signature = 'bill:generate-monthly {--branch= : เฉพาะสาขา id นี้}';

    protected $description = 'สร้างบิลค่าเช่าไม่สมบูรณ์เดือนถัดไปให้ห้องรายเดือนที่มีผู้พัก (ค่าน้ำ/ไฟคิดใหม่เมื่อบันทึกมิเตอร์)';

    public function handle()
    {
        // ห้องที่บิลล่าสุดเป็นเดือนปัจจุบัน → สร้างบิลเดือนถัดไป ; มีแล้ว → ข้าม (รันซ้ำได้ไม่สร้างซ้ำ)
        // ห้องที่บิลล่าสุดเก่ากว่าเดือนปัจจุบัน (ข้อมูลขาดช่วง) หรือสัญญาหมด/ยังไม่เริ่มในเดือนบิล → ข้าม
        [$created, $skipped] = (new BillController())->createNextMonthIncompleteBills($this->option('branch') ?: null);

        $this->info("สร้างบิลไม่สมบูรณ์เดือนถัดไป {$created} ใบ");
        if ($skipped && $this->getOutput()->isVerbose()) {
            $this->warn('ข้าม ' . count($skipped) . ' ห้อง (บิลล่าสุดเก่ากว่าเดือนปัจจุบัน หรือสัญญาไม่ครอบคลุมเดือนบิล):');
            foreach ($skipped as $s) $this->line("  - $s");
        }
        return Command::SUCCESS;
    }
}
