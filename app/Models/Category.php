<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class Category extends Model
{
    // use HasFactory;
    protected $fillable = [
        'name',
    ];

    public $timestamps = true;
    protected $primaryKey = 'id';
    protected $table = 'categorys';

    // ===== หมวดของระบบ (แบบ Horga) — รายการที่ระบบสร้างเองจากใบเสร็จ ได้หมวดอัตโนมัติตามประเภทใบเสร็จ =====
    //   ระบุด้วย categorys.system_key (database/sql/category_system_key.sql) → ผู้ใช้แก้ชื่อหมวดได้ ระบบยังหาเจอ
    const SYS_BILL          = 'bill';           // จ่ายบิล          — ใบเสร็จค่าเช่ารายเดือน (เดือนถัด ๆ ไป)
    const SYS_MOVE_IN       = 'move_in';        // ย้ายเข้า          — ใบเสร็จบิลแรกเข้า รายเดือน (บิลค่าเช่าใบแรกของการเข้าพัก)
    const SYS_DEPOSIT       = 'deposit';        // เงินประกัน       — ใบเสร็จค่าประกัน
    const SYS_MOVE_OUT      = 'move_out';       // ย้ายออก          — ใบเสร็จย้ายออก/หนี้สูญ/คืนเงินประกัน/ใบย้ายออกสรุป
    const SYS_RESERVE_MONTH = 'reserve_month';  // จองห้องรายเดือน   — ค่าจอง (และคืนค่าจอง) รายเดือน
    const SYS_RESERVE_DAY   = 'reserve_day';    // จองห้องรายวัน     — ค่าจอง/ค่าห้อง รายวัน
    const SYS_ADVANCE       = 'advance';        // ค่าห้องพัก        — ใบเสร็จรับเงินล่วงหน้า (ประเภท 8)

    // ก่อนรัน SQL (ยังไม่มีคอลัมน์ system_key) → ใช้ id เดิมของหมวดระบบ 1-3 ไปก่อน (หมวดจองยังไม่มี = ไม่ใส่หมวด)
    const LEGACY_SYSTEM_IDS = [self::SYS_BILL => 1, self::SYS_DEPOSIT => 2, self::SYS_MOVE_OUT => 3];

    public static function hasSystemKeyColumn(): bool
    {
        static $has = null;
        if ($has === null) {
            $has = Schema::hasColumn('categorys', 'system_key');
        }
        return $has;
    }

    // id ของหมวดระบบตามคีย์ (null = ไม่มี)
    public static function systemId(string $key): ?int
    {
        if (!self::hasSystemKeyColumn()) {
            return self::LEGACY_SYSTEM_IDS[$key] ?? null;
        }
        static $map = null;
        if ($map === null) {
            $map = self::whereNotNull('system_key')->pluck('id', 'system_key')->all();
        }
        return isset($map[$key]) ? (int) $map[$key] : null;
    }

    // เป็นหมวดของระบบหรือไม่ (แก้ชื่อได้ ลบไม่ได้)
    public static function isSystem($category): bool
    {
        if (!$category) {
            return false;
        }
        if (self::hasSystemKeyColumn()) {
            return !empty($category->system_key);
        }
        return in_array((int) $category->id, self::LEGACY_SYSTEM_IDS, true);
    }

    // หาหมวดจากชื่อ ถ้าไม่มีให้สร้างใหม่ (พิมพ์หมวดใหม่ในฟอร์มเพิ่มรายรับ/รายจ่าย) — คืน id
    public static function findOrCreateByName(string $name, int $type): int
    {
        $name = trim($name);
        $found = self::where('name', $name)->first();
        if ($found) {
            return (int) $found->id;
        }
        $category = new self;
        $category->name = $name;
        $category->type = $type === 2 ? 2 : 1;
        $category->save();
        return (int) $category->id;
    }
}
