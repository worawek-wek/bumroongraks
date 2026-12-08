<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

// ประวัติการเบิก/คืนอุปกรณ์ — บันทึกทุกครั้งที่สต็อกเปลี่ยนจากการแจ้งซ่อม (NotificateController store/approve/cancel)
// qty บวก = เบิก (ตัดสต็อก), ลบ = คืนสต็อก ; แสดงที่ ตั้งค่า > อุปกรณ์ > ประวัติการเบิก
// ตาราง: database/sql/equipment_withdraw_historys.sql
class EquipmentWithdrawHistory extends Model
{
    public $timestamps = true;
    protected $primaryKey = 'id';
    protected $table = 'equipment_withdraw_historys';

    public function notificate()
    {
        return $this->belongsTo(Notificate::class, 'ref_notificate_id');
    }

    public function room()
    {
        return $this->belongsTo(Room::class, 'ref_room_id')->withTrashed();
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'ref_user_id');
    }

    // บันทึก 1 แถว — $qty บวก = เบิก, ลบ = คืน (0 = ไม่บันทึก)
    public static function log(int $equipmentId, int $qty, ?Notificate $noti, string $remark): void
    {
        if ($equipmentId <= 0 || $qty === 0) return;

        $row = new self;
        $row->ref_equipment_id  = $equipmentId;
        $row->ref_notificate_id = $noti ? $noti->id : null;
        $row->ref_room_id       = $noti ? $noti->ref_room_id : null;
        $row->qty               = $qty;
        $row->remark            = $remark;
        $row->ref_user_id       = Auth::id();
        $row->save();
    }
}
