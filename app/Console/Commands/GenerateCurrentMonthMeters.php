<?php

namespace App\Console\Commands;

use App\Models\Meter;
use App\Models\Room;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class GenerateCurrentMonthMeters extends Command
{
    /**
     * ชื่อและ signature ของ command
     * เรียกเองได้ด้วย: php artisan meter:generate-current-month
     *
     * @var string
     */
    protected $signature = 'meter:generate-current-month';

    /**
     * คำอธิบาย command
     *
     * @var string
     */
    protected $description = 'สร้าง row มิเตอร์ของเดือนปัจจุบันให้ทุกห้องทุกสาขา (ตั้งค่าเริ่มต้นเป็น 0) เพื่อให้กรอกมิเตอร์เดือนปัจจุบันได้';

    /**
     * รัน command
     *
     * @return int
     */
    public function handle()
    {
        $month = (int) date('m');
        $year  = (int) date('Y');

        // เช็คเร็ว: หาเฉพาะห้อง (ทุกสาขา) ที่ยังไม่มี row เดือนปัจจุบัน ด้วย query เดียว
        // ถ้าครบแล้วจะได้ collection ว่าง -> ออกทันที เบามาก เหมาะกับการรันทุกนาที
        $missingRooms = Room::whereNotExists(function ($q) use ($month, $year) {
            $q->select(DB::raw(1))
              ->from('meters')
              ->whereColumn('meters.ref_room_id', 'rooms.id')
              ->where('meters.month', $month)
              ->where('meters.year', $year);
        })->get();

        if ($missingRooms->isEmpty()) {
            // ทุกห้องมี row เดือนปัจจุบันครบแล้ว ไม่มีอะไรต้องทำ
            return Command::SUCCESS;
        }

        $created = 0;

        DB::beginTransaction();
        try {
            foreach ($missingRooms as $ro) {
                // สร้าง row เปล่าค่า 0 รอให้ผู้ใช้กรอกเลขมิเตอร์จริงของเดือนนี้
                $this->createMeter($ro->id, $month, $year, 0, 0);
                $created++;
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error('เกิดข้อผิดพลาด: ' . $e->getMessage());
            return Command::FAILURE;
        }

        $this->info("สร้างมิเตอร์เดือน {$month}/{$year} เพิ่ม {$created} ห้อง");
        return Command::SUCCESS;
    }

    /**
     * สร้าง row มิเตอร์ 1 แถว
     */
    private function createMeter($roomId, $month, $year, $waterUnit, $electricityUnit)
    {
        $meter = new Meter;
        $meter->ref_room_id      = $roomId;
        $meter->month            = $month;
        $meter->year             = $year;
        $meter->water_unit       = $waterUnit;
        $meter->electricity_unit = $electricityUnit;
        $meter->save();
    }
}
