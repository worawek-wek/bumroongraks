<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Vehicle extends Model
{
    // use HasFactory;
    protected $fillable = [
        'receipt_number',
    ];

    public $timestamps = true;
    protected $primaryKey = 'id';
    protected $table = 'vehicles';
    
    public function room()
    {
        return $this->hasOne('App\Models\Room', 'id', 'ref_room_id')->withTrashed(); // รวมห้องที่ถูกลบ (soft delete) เพื่อให้ประวัติยังแสดงชื่อห้อง
    }
    public function renter()
    {
        return $this->hasOne('App\Models\Renter', 'id', 'ref_renter_id');
    }
    public function room_for_rent()
    {
        return $this->hasOne('App\Models\RoomForRents', 'id', 'ref_room_for_rent_id');
    }
    public function type()
    {
        return $this->hasOne('App\Models\VehicleType', 'id', 'ref_type_id');
    }

    // ===== รูปภาพรถ (คอลัมน์ images — database/sql/vehicle_images.sql) =====
    const IMAGE_DIR = 'upload/vehicle/';
    const MAX_IMAGES = 10;

    // ชื่อไฟล์รูปทั้งหมด (เฉพาะที่มีไฟล์จริง)
    public function getImageListAttribute(): array
    {
        $files = json_decode((string) ($this->attributes['images'] ?? ''), true);
        if (!is_array($files)) return [];
        return array_values(array_filter($files, fn ($f) => is_string($f) && $f !== '' && file_exists(public_path(self::IMAGE_DIR.$f))));
    }

    public function setImageNames(array $names): void
    {
        $names = array_values(array_unique(array_filter($names)));
        $this->images = $names ? json_encode($names, JSON_UNESCAPED_UNICODE) : null;
    }

    public static function hasImagesColumn(): bool
    {
        static $has = null;
        return $has ??= \Illuminate\Support\Facades\Schema::hasColumn('vehicles', 'images');
    }

    private static function plateKey($plate): string
    {
        return mb_strtolower(preg_replace('/\s+/u', '', (string) $plate));
    }

    // ฟอร์มผู้เช่า "ลบรถทั้งหมดแล้วสร้างใหม่" → เก็บรูปเดิมไว้ก่อนลบ (key = ทะเบียนรถ) แล้วคืนให้แถวใหม่ที่ทะเบียนตรงกัน
    //   $map = Vehicle::imagesByPlate(Vehicle::where(...));  ...delete... ;  Vehicle::keepImages($vehi, $map);
    public static function imagesByPlate($query): array
    {
        if (!self::hasImagesColumn()) return [];
        $map = [];
        foreach ((clone $query)->whereNotNull('images')->get(['car_registration', 'images']) as $v) {
            $map[self::plateKey($v->car_registration)] = $v->images;
        }
        return $map;
    }

    public static function keepImages(Vehicle $vehi, array $map): void
    {
        $key = self::plateKey($vehi->car_registration);
        if ($key !== '' && isset($map[$key])) {
            $vehi->images = $map[$key];
        }
    }
}
