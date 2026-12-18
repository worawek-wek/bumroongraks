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
