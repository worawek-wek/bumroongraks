<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DamagedAsset extends Model
{
    public $timestamps = true;
    protected $primaryKey = 'id';
    protected $table = 'damaged_assets';
    protected $guarded = [];

    public function room()
    {
        return $this->hasOne('App\Models\Room', 'id', 'ref_room_id')->withTrashed(); // รวมห้องที่ถูกลบ (soft delete) เพื่อให้ประวัติยังแสดงชื่อห้อง
    }
    public function renter()
    {
        return $this->hasOne('App\Models\Renter', 'id', 'ref_renter_id');
    }
    public function inspector()
    {
        return $this->hasOne('App\Models\User', 'id', 'inspected_by');
    }
}
