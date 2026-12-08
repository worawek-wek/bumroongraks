<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// รายการค่าเช่าห้อง (เช่น ค่าเช่าเฟอร์นิเจอร์ / ค่าเช่าแอร์) — กำหนดแยกตามสาขา
// ราคาของแต่ละห้องเก็บที่ room_has_rent_items (ดู RoomHasRentItem)
class RoomRentItem extends Model
{
    protected $fillable = ['name', 'ref_branch_id', 'sort', 'status'];

    public $timestamps = true;
    protected $primaryKey = 'id';
    protected $table = 'room_rent_items';

    // cache ต่อ request — หน้าผังห้อง/ตารางบิล เรียกซ้ำทีละหลายร้อยห้อง
    protected static $branch_cache = [];

    // รายการที่ใช้งานอยู่ของสาขา (เรียงตามลำดับที่ตั้งไว้)
    public static function ofBranch($branch_id)
    {
        if(!isset(self::$branch_cache[$branch_id])){
            self::$branch_cache[$branch_id] = self::where('ref_branch_id', $branch_id)
                        ->where('status', 1)
                        ->orderBy('sort')
                        ->orderBy('id')
                        ->get();
        }
        return self::$branch_cache[$branch_id];
    }

    // เคลียร์ cache หลังเพิ่ม/แก้/ลบรายการ
    public static function forgetCache()
    {
        self::$branch_cache = [];
    }

    // ชั้น → สาขา (cache ต่อ request กันยิง query ซ้ำทีละห้องในหน้าผังห้อง)
    protected static $floor_branch_cache = null;

    // รายการของสาขาที่ "ห้องนี้" สังกัด (ห้อง → ชั้น → ตึก → สาขา)
    public static function ofRoom($room)
    {
        if(!$room || !$room->ref_floor_id) return collect();

        if(is_null(self::$floor_branch_cache)){
            self::$floor_branch_cache = \Illuminate\Support\Facades\DB::table('floors')
                        ->join('buildings', 'floors.ref_building_id', '=', 'buildings.id')
                        ->pluck('buildings.ref_branch_id', 'floors.id')
                        ->all();
        }

        $branch_id = self::$floor_branch_cache[$room->ref_floor_id] ?? null;
        if(!$branch_id) return collect();
        return self::ofBranch($branch_id);
    }

    public function room_has_rent_item()
    {
        return $this->hasMany('App\Models\RoomHasRentItem', 'ref_room_rent_item_id', 'id');
    }
}
