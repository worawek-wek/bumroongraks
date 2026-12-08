<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Filter รายคอลัมน์ของรายงานความเคลื่อนไหวอุปกรณ์ (/report/equipment-movement)
 *   กรองแบบ "มีคำนี้อยู่" (ไม่สนตัวพิมพ์เล็กใหญ่) เทียบกับค่าที่แสดงในตาราง
 *   ใช้ร่วม: ตารางบนจอ + การ์ดสรุป + Excel (ReportController) + PDF (PDFController)
 */
class EquipmentMovementFilter
{
    // ชื่อช่อง filter (request) => ค่าที่แสดงในคอลัมน์นั้น
    public static function columns(): array
    {
        return [
            'f_code'   => fn ($r) => (string) $r->code,
            'f_name'   => fn ($r) => (string) $r->name,
            'f_user'   => fn ($r) => (string) ($r->user_name ?? '-'),
            'f_out'    => fn ($r) => $r->qty_out > 0 ? number_format($r->qty_out) : '',
            'f_in'     => fn ($r) => $r->qty_in > 0 ? number_format($r->qty_in) : '',
            'f_room'   => fn ($r) => (string) ($r->room_name ?? ''),
            'f_title'  => fn ($r) => (string) $r->notify_title,
            'f_remark' => fn ($r) => (string) $r->remark,
        ];
    }

    public static function apply(Collection $rows, Request $request): Collection
    {
        $active = [];
        foreach (self::columns() as $key => $getter) {
            $needle = trim((string) $request->input($key, ''));
            if ($needle !== '') $active[] = [self::norm($needle), $getter];
        }
        // วันที่: เลือกจากปฏิทิน (yyyy-mm-dd) → ตรงวันนั้น
        $date = trim((string) $request->input('f_date', ''));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) $date = '';
        if (!$active && $date === '') return $rows;

        return $rows->filter(function ($row) use ($active, $date) {
            if ($date !== '' && (!$row->date || date('Y-m-d', strtotime($row->date)) !== $date)) return false;
            foreach ($active as [$needle, $getter]) {
                if (mb_strpos(self::norm($getter($row)), $needle) === false) return false;
            }
            return true;
        })->values();
    }

    // ตัวเล็ก + ตัดจุลภาคหลักพัน (พิมพ์ 1000 เจอ 1,000)
    private static function norm(string $s): string
    {
        return str_replace(',', '', mb_strtolower($s));
    }
}
