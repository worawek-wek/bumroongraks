<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Branch extends Model
{
    // use HasFactory;
    protected $fillable = [
        'branch_name',
    ];

    public $timestamps = true;
    protected $primaryKey = 'id';
    protected $table = 'branchs';

    // เบอร์โทรสาขาหลายเบอร์ — เก็บในคอลัมน์ branchs.phone เดิม คั่นด้วย ", " (หัวบิล Setting_bill::forBranch แสดงทุกเบอร์ได้เลย)
    const PHONE_SEPARATOR = ', ';

    // รับ phones[] จากฟอร์ม (partials.phone-multi-input) หรือสตริงเดิม → "081..., 02..." (ตัดช่องว่าง/ซ้ำ)
    public static function joinPhones($phones): ?string
    {
        $list = is_array($phones) ? $phones : preg_split('/\s*[,\/]\s*/', (string) $phones);
        $list = array_values(array_unique(array_filter(array_map(function ($p) {
            return preg_replace('/[^\d+]/', '', (string) $p);
        }, $list), 'strlen')));
        return $list ? implode(self::PHONE_SEPARATOR, $list) : null;
    }

    // มิเตอร์ไฟ 3 เฟส: 1 หน่วยบนหน้าปัด = 40 ยูนิต (ค่าตายตัว)
    const ELE_3PHASE_MULTIPLIER = 40;

    // มิเตอร์ไฟ 3 เฟส: ตัวคูณหน่วยที่ใช้ตอนคิดบิล (ไม่ใช้ 3 เฟส = 1)
    //   หน้ามิเตอร์แสดงเลขตามหน้าปัด ; บิลค่าเช่า/ย้ายออก คิด (เลขใหม่ - เลขเก่า) x ตัวคูณ
    public function getEleMultiplierAttribute(): int
    {
        return (int) $this->ele_3phase === 1 ? self::ELE_3PHASE_MULTIPLIER : 1;
    }

    // ตัวคูณของห้อง (ห้อง -> ชั้น -> ตึก -> สาขา) — แคชต่อ request
    public static function eleMultiplierForRoom($roomId): int
    {
        static $cache = [];
        $roomId = (int) $roomId;
        if (!$roomId) return 1;
        if (!array_key_exists($roomId, $cache)) {
            $branch = self::query()
                ->join('buildings', 'buildings.ref_branch_id', '=', 'branchs.id')
                ->join('floors', 'floors.ref_building_id', '=', 'buildings.id')
                ->join('rooms', 'rooms.ref_floor_id', '=', 'floors.id')
                ->where('rooms.id', $roomId)
                ->first(['branchs.ele_3phase']);
            $cache[$roomId] = $branch ? $branch->ele_multiplier : 1;
        }
        return $cache[$roomId];
    }

    // ชื่อรายการค่าไฟในบิล — เลขมิเตอร์ = เลขหน้าปัด ; 3 เฟสคูณ 40 เฉพาะหน่วยที่ใช้ (ตัวเลขหลัง "=" = หน่วยที่คิดเงิน หน้าวิเคราะห์อ่านค่านี้)
    //   ปกติ : เลขหน้าปัด 12 - 10 → (12 - 10 = 2 ยูนิต)
    //   3 เฟส: เลขหน้าปัด 40 - 22 → (40 - 22 = 720 ยูนิต)
    public static function eleUsageText($current, $previous, $usage, int $multiplier): string
    {
        $m = max(1, $multiplier);
        return "(".((int) $current)." - ".((int) $previous)." = ".((int) $usage * $m)." ยูนิต)";
    }

    // เบอร์ทั้งหมดเป็น array (ใช้เติมช่องในฟอร์ม)
    public function getPhoneListAttribute(): array
    {
        $joined = self::joinPhones($this->phone);
        return $joined ? explode(self::PHONE_SEPARATOR, $joined) : [];
    }

    // โครงการ (กลุ่มสาขา) — ใช้ตอน export Excel ทั้งโครงการ
    public function project()
    {
        return $this->belongsTo(BranchProject::class, 'ref_project_id');
    }

    public function province()
    {
        return $this->belongsTo(\App\Models\Province::class, 'ref_province_id');
    }
    
    public function district()
    {
        return $this->belongsTo(\App\Models\District::class, 'ref_district_id');
    }
    
    public function subdistrict()
    {
        return $this->belongsTo(\App\Models\Subdistrict::class, 'ref_subdistrict_id');
    }
    public function user_has_branch()
    {
        return $this->hasOne('App\Models\UserHasBranch', 'ref_branch_id', 'id');
    }

    public function fullThaiAddress()
    {
        $subdistrict = $this->subdistrict?->name_in_thai ?? '';
        $district = $this->district?->name_in_thai ?? '';
        $province = $this->province?->name_in_thai ?? '';

        return trim("ต.{$subdistrict} อ.{$district} จ.{$province}");
    }
}
