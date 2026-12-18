<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// โครงการ = กลุ่มสาขาเดียวกัน (ตั้งที่ ตั้งค่าหอพัก > ข้อมูลหอพัก) — ใช้เลือกขอบเขตตอน export Excel
class BranchProject extends Model
{
    protected $table = 'branch_projects';
    protected $fillable = ['name', 'ref_branch_id'];

    /**
     * โครงการที่ผู้ใช้เห็น/เลือกได้: มีสาขาที่ผู้ใช้มีสิทธิ์ หรือเป็นโครงการว่างที่สร้างจากสาขาที่ผู้ใช้มีสิทธิ์
     * (โครงการว่างไม่ถูกลบอัตโนมัติ — ลบด้วยปุ่ม "ลบโครงการ")
     */
    public function scopeVisibleTo($query, $userId)
    {
        $mine = UserHasBranch::where('ref_user_id', $userId)->pluck('ref_branch_id');
        return $query->where(function ($q) use ($mine, $userId) {
            $q->whereHas('branches', fn ($b) => $b->whereIn('id', $mine))
              ->orWhere(fn ($e) => $e->doesntHave('branches')->whereIn('ref_branch_id', $mine));
        });
    }

    public function branches()
    {
        return $this->hasMany(Branch::class, 'ref_project_id');
    }

    /**
     * สาขาในโครงการเดียวกับ $branchId ที่ผู้ใช้ $userId มีสิทธิ์ (user_has_branchs) — รวมสาขาตัวเอง
     * ไม่มีโครงการ / เหลือสาขาเดียว → [] (ไม่ต้องให้เลือก)
     */
    public static function accessibleSiblings($branchId, $userId)
    {
        $projectId = Branch::where('id', $branchId)->value('ref_project_id');
        if (!$projectId) {
            return collect();
        }
        $rows = Branch::where('ref_project_id', $projectId)
                    ->whereIn('id', UserHasBranch::where('ref_user_id', $userId)->pluck('ref_branch_id'))
                    ->orderBy('id')
                    ->get(['id', 'name', 'ref_project_id']);
        return $rows->count() >= 2 ? $rows : collect();
    }
}
