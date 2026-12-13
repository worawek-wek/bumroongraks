<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Occupancy extends Model
{
    // use HasFactory;
    protected $fillable = [
        'name',
    ];

    public $timestamps = true;
    protected $primaryKey = 'id';
    protected $table = 'occupancys';

    public function check_in_day_room_rent()
    {
        return $this->hasOne('App\Models\Room', 'ref_occupancy_id', 'id')->withTrashed(); // รวมห้องที่ถูกลบ (soft delete) เพื่อให้ประวัติยังแสดงชื่อห้อง
    }
    public function receipt_rent_bill()
    {
        return $this->hasOne('App\Models\Receipt', 'ref_occupancy_id', 'id')->where('ref_type_id', 1);
    }
    public function receipt_reserve_bill()
    {
        return $this->hasOne('App\Models\Receipt', 'ref_occupancy_id', 'id')->where('ref_type_id', 3)->where('ref_status_id', '!=', 0)->latest('id'); // ใบที่ยังใช้ได้ล่าสุด (ค่าจองรายเดือนยกเลิกแล้วชำระใหม่ได้)
    }
    public function room_for_rent()
    {
        return $this->hasOne('App\Models\RoomForRents', 'ref_occupancy_id', 'id');
    }
    public function room()
    {
        return $this->hasOne('App\Models\Room', 'id', 'ref_room_id')->withTrashed(); // รวมห้องที่ถูกลบ (soft delete) เพื่อให้ประวัติยังแสดงชื่อห้อง
    }
    public function contract()
    {
        return $this->hasOne('App\Models\Contract', 'ref_occupancy_id', 'id');
    }
}
