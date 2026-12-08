<?php

namespace App\Console\Commands;

use App\Http\Controllers\BillController;
use App\Models\Branch;
use App\Models\RentBill;
use App\Models\Room;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class GenerateMonthlyRentBills extends Command
{
    /**
     * ชื่อและ signature ของ command
     * เรียกเองได้ด้วย: php artisan bill:generate-monthly
     *
     * @var string
     */
    protected $signature = 'bill:generate-monthly';

    /**
     * คำอธิบาย command
     *
     * @var string
     */
    protected $description = 'สร้างบิลค่าเช่าเดือนปัจจุบันให้ห้องพักรายเดือนที่มีผู้อยู่อาศัย เมื่อถึง "วันที่ทำบิล" (billing_date) ของแต่ละสาขา';

    /**
     * รัน command
     *
     * @return int
     */
    public function handle()
    {
        $today       = (int) date('d');
        $curMonth    = (int) date('m');
        $curYear     = (int) date('Y');
        $daysInMonth = (int) date('t');

        // ค่าเปรียบเทียบเดือน (year*12 + เดือน) ของ "เดือนปัจจุบัน" = เดือนของบิลที่ต้องมี
        // ตัวอย่าง: วันนี้ 1/8/2569 -> ต้องมีบิลเดือน 8 (ใช้มิเตอร์เดือน 7 − 6 ตามตรรกะ createMonthlyRentBill)
        $targetVal = $curYear * 12 + ($curMonth - 1);

        // สาขาที่ตั้ง "วันที่ทำบิล" ไว้ (0 = ไม่ตั้ง ข้าม)
        $branches = Branch::where('billing_date', '>', 0)->get();
        if ($branches->isEmpty()) {
            return Command::SUCCESS;
        }

        $bill = new BillController();
        $processed = 0;

        foreach ($branches as $branch) {
            // เผื่อ billing_date > จำนวนวันในเดือน (เช่น 31 ในเดือนที่มี 30 วัน) ให้ถือวันสุดท้ายของเดือนแทน
            $effectiveDay = min((int) $branch->billing_date, $daysInMonth);

            // ยังไม่ถึงวันทำบิลของสาขานี้ -> ข้าม
            // ใช้ >= (ไม่ใช่ ==) เพื่อเป็น safety net: ถ้าวันทำบิลเซิร์ฟเวอร์ล่ม
            // วันถัด ๆ มาก็ยังสร้างบิลเดือนนี้ให้ (idempotent อยู่แล้ว ไม่สร้างซ้ำ)
            if ($today < $effectiveDay) {
                continue;
            }

            // ห้องรายเดือน (booking_type = 2) ที่มีผู้พักอาศัย (status = 2) ของสาขานี้
            $rooms = Room::query()
                ->join('floors', 'rooms.ref_floor_id', '=', 'floors.id')
                ->join('buildings', 'floors.ref_building_id', '=', 'buildings.id')
                ->where('buildings.ref_branch_id', $branch->id)
                ->where('rooms.status', 2)
                ->where('rooms.booking_type', 2)
                ->whereNotNull('rooms.ref_occupancy_id')
                ->select('rooms.id', 'rooms.ref_occupancy_id')
                ->get();

            foreach ($rooms as $room) {
                // บิลค่าเช่าห้อง (type 1) ใบล่าสุดของ occupancy นี้ ใช้เป็น "ใบก่อนหน้า" ให้ createMonthlyRentBill
                $latest = RentBill::where('ref_occupancy_id', $room->ref_occupancy_id)
                    ->where('ref_type_id', 1)
                    ->orderByRaw('year DESC, month DESC')
                    ->orderBy('id', 'DESC')
                    ->first();

                // ยังไม่มีบิลตั้งต้น (ผิดปกติสำหรับผู้พักอาศัย) -> ข้าม
                if (!$latest) {
                    continue;
                }

                // เดือนของบิลใบถัดไปที่ createMonthlyRentBill จะสร้าง = เดือนของใบล่าสุด + 1
                $nextMonth = (int) $latest->month + 1;
                $nextYear  = (int) $latest->year;
                if ($nextMonth > 12) {
                    $nextMonth = 1;
                    $nextYear++;
                }
                $nextVal = $nextYear * 12 + ($nextMonth - 1);

                // สร้างเฉพาะเมื่อบิลใบถัดไป "ไม่ล้ำอนาคต" (<= เดือนปัจจุบัน)
                // กันเคสผู้เช่าจ่ายบิลเดือนนี้แล้ว (ระบบสร้างบิลเดือนหน้าให้ตอนจ่าย)
                // จะได้ไม่สร้างบิลล่วงหน้าเกินเดือนปัจจุบัน
                if ($nextVal > $targetVal) {
                    continue;
                }

                // createMonthlyRentBill เช็คกันซ้ำในตัว + เรียก DB::commit() เอง
                // จึงต้อง beginTransaction ก่อนทุกครั้ง (มี lockForUpdate ตอนออกเลขบิล)
                DB::beginTransaction();
                try {
                    $bill->createMonthlyRentBill($latest->id);
                    $processed++;
                } catch (\Throwable $e) {
                    DB::rollBack();
                    $this->error("ห้อง {$room->id}: " . $e->getMessage());
                }
            }
        }

        $this->info("ตรวจสอบ/สร้างบิลค่าเช่าเดือน {$curMonth}/{$curYear} เสร็จ (ประมวลผล {$processed} ห้อง)");
        return Command::SUCCESS;
    }
}
