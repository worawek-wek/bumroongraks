<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Position extends Model
{
    // use HasFactory;
    protected $fillable = [
        'position_name',
    ];

    public $timestamps = true;
    protected $primaryKey = 'id';
    protected $table = 'positions';

    // ทุกที่ที่ดึงรายการตำแหน่ง (Position::get() ใน dropdown/ตาราง) เรียงตาม sort_order:
    // เจ้าของ ผู้จัดการ บัญชี ธุรการ พนักงาน ช่างซ่อม (database/sql/position_sort_order.sql) — id ไม่เปลี่ยน
    protected static function booted()
    {
        static::addGlobalScope('sort_order', function ($query) {
            $query->orderBy('positions.sort_order')->orderBy('positions.id');
        });
    }

    const OWNER = 1; // เจ้าของ
    const TECHNICIAN_NAME = 'ช่างซ่อม'; // ตำแหน่งช่างซ่อม (เพิ่มด้วย database/sql/notificate_status_flow.sql — id อาจต่างกันแต่ละเครื่อง จึงหาจากชื่อ)

    const CLERK_NAMES = ['ธุรการ', 'ธุระการ']; // ตำแหน่งธุรการ (database/sql/position_clerk.sql) — รับทั้งสองการสะกดเผื่อแก้ชื่อ

    public static function technicianId(): ?int
    {
        static $id = false;
        if ($id === false) {
            $id = static::where('position_name', self::TECHNICIAN_NAME)->value('id');
            $id = $id ? (int) $id : null;
        }
        return $id;
    }

    public static function clerkId(): ?int
    {
        static $id = false;
        if ($id === false) {
            $id = static::whereIn('position_name', self::CLERK_NAMES)->orderBy('id')->value('id');
            $id = $id ? (int) $id : null;
        }
        return $id;
    }

    public static function isClerk($user): bool
    {
        $clerk = self::clerkId();
        return $clerk !== null && self::currentOf($user) === $clerk;
    }

    // ตำแหน่งของผู้ใช้ในสาขาปัจจุบัน (user_has_branchs.ref_position_id) — ถอยไป users.ref_position_id
    public static function currentOf($user): ?int
    {
        if (!$user) return null;
        static $cache = [];
        $key = $user->id.'|'.session('branch_id');
        if (!array_key_exists($key, $cache)) {
            $pos = UserHasBranch::where('ref_user_id', $user->id)->where('ref_branch_id', session('branch_id'))->value('ref_position_id');
            $pos = $pos ?: $user->ref_position_id;
            $cache[$key] = $pos ? (int) $pos : null;
        }
        return $cache[$key];
    }

    public static function isTechnician($user): bool
    {
        $tech = self::technicianId();
        return $tech !== null && self::currentOf($user) === $tech;
    }

    public static function isOwner($user): bool
    {
        return self::currentOf($user) === self::OWNER;
    }
}
