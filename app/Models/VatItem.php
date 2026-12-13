<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/**
 * รายการที่คิด VAT แยกตามสาขา (ตาราง vat_items — database/sql/vat_items.sql)
 *
 * แต่ละสาขาเลือกเองว่ารายการไหนคิด VAT 7% (ราคารวม VAT แล้ว → ถอด VAT) แยก รายเดือน / รายวัน
 * ใช้เฉพาะสาขาที่ "จด VAT แล้ว" (ตั้งค่าบิล > ประเภทธุรกิจ) — สาขาอื่นไม่มี VAT ทุกรายการเหมือนเดิม
 *
 * item_key:
 *   rent            ค่าเช่าห้อง (แถว "ค่าเช่าห้อง (Room rate)" / ref_room_rent_item_id = 0)
 *   rent_item:{id}  รายการค่าเช่าของสาขา (room_rent_items)
 *   service:{id}    ค่าบริการของสาขา (services — แถวในบิลใช้ชื่อบริการเป็น title)
 *   water / electricity / parking / fine / discount / other
 *
 * ไม่มีแถวในตาราง = ค่าเริ่มต้น (กติกาเดิมของระบบ):
 *   รายเดือน: ค่าเช่าห้อง + รายการค่าเช่า + ส่วนลด = ไม่คิด VAT, ที่เหลือคิด VAT
 *   รายวัน: คิด VAT ทุกรายการ
 */
class VatItem extends Model
{
    protected $table = 'vat_items';
    protected $fillable = ['ref_branch_id', 'item_key', 'vat_monthly', 'vat_daily'];

    const FIXED = [
        'rent'        => 'ค่าเช่าห้อง (Rental)',
        'parking'     => 'ค่าที่จอดรถ (Parking Fee)',
        'water'       => 'ค่าน้ำ (Water Usage)',
        'electricity' => 'ค่าไฟฟ้า (Electricity Usage)',
        'fine'        => 'ค่าปรับ',
        'other'       => 'รายการอื่น ๆ (Other Revenue)',
        'discount'    => 'ส่วนลด',
    ];

    private static $cache = [];

    public static function tableExists(): bool
    {
        static $exists = null;
        return $exists ??= Schema::hasTable('vat_items');
    }

    // ค่าเริ่มต้นเมื่อสาขายังไม่ได้ตั้ง [รายเดือน, รายวัน]
    public static function defaultFor(string $key): array
    {
        $monthly_exempt = $key === 'rent' || $key === 'discount' || str_starts_with($key, 'rent_item:');
        return [$monthly_exempt ? 0 : 1, 1];
    }

    // รายการทั้งหมดของสาขาสำหรับหน้าตั้งค่า: [key, label, group, vat_monthly, vat_daily]
    public static function itemsFor($branch_id): array
    {
        $keys = ['rent' => [self::FIXED['rent'], 'ค่าเช่า']];
        foreach (RoomRentItem::where('ref_branch_id', $branch_id)->orderBy('sort')->get() as $ri) {
            $keys['rent_item:'.$ri->id] = [$ri->name, 'ค่าเช่า'];
        }
        $keys['parking'] = [self::FIXED['parking'], 'ค่าเช่า'];
        $keys['water'] = [self::FIXED['water'], 'ค่าน้ำ ค่าไฟ'];
        $keys['electricity'] = [self::FIXED['electricity'], 'ค่าน้ำ ค่าไฟ'];
        foreach (Service::where('ref_branch_id', $branch_id)->orderBy('id')->get() as $sv) {
            $keys['service:'.$sv->id] = [$sv->name, 'ค่าบริการ'];
        }
        foreach (['fine', 'other', 'discount'] as $k) {
            $keys[$k] = [self::FIXED[$k], 'อื่น ๆ'];
        }

        $rules = self::rulesFor($branch_id);
        $out = [];
        foreach ($keys as $key => [$label, $group]) {
            [$m, $d] = $rules[$key] ?? self::defaultFor($key);
            $out[] = ['key' => $key, 'label' => $label, 'group' => $group, 'vat_monthly' => (int) $m, 'vat_daily' => (int) $d];
        }
        return $out;
    }

    // key => [vat_monthly, vat_daily] ที่สาขาตั้งไว้ (cache ต่อ request)
    public static function rulesFor($branch_id): array
    {
        if (!self::tableExists() || !$branch_id) {
            return [];
        }
        if (!isset(self::$cache[$branch_id])) {
            self::$cache[$branch_id] = static::where('ref_branch_id', $branch_id)->get()
                ->mapWithKeys(fn ($r) => [$r->item_key => [(int) $r->vat_monthly, (int) $r->vat_daily]])->all();
        }
        return self::$cache[$branch_id];
    }

    public static function forgetCache($branch_id = null): void
    {
        if ($branch_id) unset(self::$cache[$branch_id]); else self::$cache = [];
    }

    // รายการในบิล/ใบเสร็จนี้เป็น item_key ไหน
    public static function keyFor(PaymentList $pl, $branch_id): string
    {
        if ((int) $pl->discount === 1) return 'discount';
        if ((int) $pl->fine === 1) return 'fine';
        $rent_item_id = $pl->ref_room_rent_item_id;
        if (!is_null($rent_item_id) && (int) $rent_item_id > 0) return 'rent_item:'.(int) $rent_item_id;
        if ($pl->is_rent_row) return 'rent';

        $title = trim((string) $pl->title);
        // ค่าบริการของสาขาก่อน (กัน "ค่าน้ำดื่ม" ถูกจับเป็นค่าน้ำ)
        static $services = [];
        $services[$branch_id] ??= Service::where('ref_branch_id', $branch_id)->get(['id', 'name']);
        foreach ($services[$branch_id] as $sv) {
            if ($sv->name !== '' && ($title === $sv->name || str_starts_with($title, $sv->name))) return 'service:'.$sv->id;
        }
        if (str_starts_with($title, 'ค่าเช่าห้อง')) return 'rent';
        if (str_starts_with($title, 'ค่าน้ำ') && !str_starts_with($title, 'ค่าน้ำดื่ม')) return 'water';
        if (str_starts_with($title, 'ค่าไฟ')) return 'electricity';
        if (mb_strpos($title, 'ที่จอด') !== false || mb_strpos($title, 'จอดรถ') !== false || stripos($title, 'parking') !== false) return 'parking';
        return 'other';
    }

    // รายการนี้คิด VAT ไหม — $booking_type 2 = รายเดือน, อื่น ๆ = รายวัน
    public static function isVat(PaymentList $pl, $branch_id, $booking_type): bool
    {
        $key = self::keyFor($pl, $branch_id);
        [$m, $d] = self::rulesFor($branch_id)[$key] ?? self::defaultFor($key);
        return (bool) ((int) $booking_type === 2 ? $m : $d);
    }
}
