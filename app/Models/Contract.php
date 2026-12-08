<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Contract extends Model
{
    // use HasFactory;
    protected $fillable = [
        'name',
    ];

    public $timestamps = true;
    protected $primaryKey = 'id';
    protected $table = 'contracts';

    // ทุกจุดที่สร้างสัญญา (ทำสัญญา / ย้ายห้อง / ย้ายออกสร้างสัญญาอัตโนมัติ ฯลฯ) → ถ่ายข้อมูลผู้เช่า ณ วันนั้นเก็บไว้ในสัญญา
    // ที่ยังไม่ได้ระบุ ; หลังจากนี้แก้หน้าผู้เช่า สัญญาไม่เปลี่ยน และแก้สัญญา หน้าผู้เช่าไม่เปลี่ยน
    protected static function booted()
    {
        static::creating(function (Contract $c) {
            $r = $c->ref_renter_id ? Renter::find($c->ref_renter_id) : null;
            if (!$r) return;
            if ($c->name === null || $c->name === '') {
                $c->prefix  = $c->prefix ?: $r->prefix;
                $c->name    = $r->name;
                $c->surname = $r->surname;
            }
            if (!$c->id_card_image)  $c->id_card_image  = $r->id_card_image;
            if (!$c->phone)          $c->phone          = $r->phone;
            if (!$c->id_card_number) $c->id_card_number = $r->id_card_number ?? '';
        });
    }

    public function occupancy()
    {
        return $this->hasOne('App\Models\Occupancy', 'id', 'ref_occupancy_id');
    }
    public function room()
    {
        return $this->hasOne('App\Models\Room', 'id', 'ref_room_id')->withTrashed(); // รวมห้องที่ถูกลบ (soft delete) เพื่อให้ประวัติยังแสดงชื่อห้อง
    }
    public function renter()
    {
        return $this->hasOne('App\Models\Renter', 'id', 'ref_renter_id');
    }
    // public function room_for_rent()
    // {
    //     return $this->hasOne('App\Models\RoomForRents', 'id', 'ref_room_for_rent_id');
    // }
    public function fullThaiAddress()
    {
        return $this->address;
    }

    // ชื่อผู้เช่า "ตามสัญญา" (contracts.prefix/name/surname — แยกจากหน้าผู้เช่า) ; สัญญาเก่าที่ยังไม่มี → ถอยไปใช้ renters
    public function renterDisplayName(): string
    {
        $src = $this->getAttribute('name') !== null && $this->getAttribute('name') !== '' ? $this : $this->renter;
        if (!$src) return '';
        return trim(preg_replace('/\s+/', ' ', ($src->prefix ?? '') . ' ' . ($src->name ?? '') . ' ' . ($src->surname ?? '')));
    }

    // ช่อง "ชื่อผู้เข้าพัก" ในฟอร์มสัญญา = "คำนำหน้า ชื่อ นามสกุล" → แยกเก็บลงสัญญา
    public static function splitFormName(?string $prefix, ?string $fullName): array
    {
        $prefix   = trim((string) $prefix);
        $fullName = trim((string) $fullName);
        if ($prefix !== '' && mb_strpos($fullName, $prefix) === 0) {
            $fullName = ltrim(mb_substr($fullName, mb_strlen($prefix)));
        }
        $parts = preg_split('/\s+/', $fullName, 2);
        return [$prefix !== '' ? $prefix : null, $parts[0] ?? '', $parts[1] ?? null];
    }
}
