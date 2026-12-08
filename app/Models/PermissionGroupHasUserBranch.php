<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PermissionGroupHasUserBranch extends Model
{
    // use HasFactory;
    protected $fillable = [
        'name',
    ];

    public $timestamps = true;
    protected $primaryKey = 'id';
    protected $table = 'permission_group_has_user_branchs';

    /**
     * สร้างแถวสิทธิ์ที่ยังขาดให้ครบทุก permission สำหรับผู้ใช้+สาขา (ค่าเริ่มต้น = มีสิทธิ์)
     * เรียกตอนเพิ่มบุคลากรเข้าสาขา และตอนเปิดหน้าแก้ไขสิทธิ์ — แถวที่มีอยู่แล้วไม่ถูกแตะ
     */
    public static function ensureRows($userId, $branchId)
    {
        if (empty($userId) || empty($branchId)) {
            return;
        }
        $have = self::where('ref_user_id', $userId)
                    ->where('ref_branch_id', $branchId)
                    ->pluck('ref_permission_id')
                    ->all();

        foreach (Permission::whereNotIn('id', $have)->get() as $perm) {
            $insert = new self();
            $insert->ref_user_id = $userId;
            $insert->ref_branch_id = $branchId;
            $insert->ref_permission_group_id = $perm->ref_permission_group_id;
            $insert->ref_permission_id = $perm->id;
            $insert->status = 1;
            $insert->save();
        }
    }

    public function permission()
    {
        return $this->hasOne('App\Models\Permission', 'id', 'ref_permission_id');
    }
    public function permission_group()
    {
        return $this->hasOne('App\Models\PermissionGroup', 'id', 'ref_permission_group_id');
    }
}
