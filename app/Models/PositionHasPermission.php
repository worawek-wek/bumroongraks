<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * สิทธิ์เริ่มต้นตามตำแหน่ง (แยกสาขา) — database/sql/position_permissions.sql
 * ไม่มีแถว = มีสิทธิ์ (status 1) เหมือนค่าเริ่มต้นของ PermissionGroupHasUserBranch::ensureRows
 */
class PositionHasPermission extends Model
{
    public $timestamps = true;
    protected $primaryKey = 'id';
    protected $table = 'position_has_permissions';
    protected $fillable = [
        'ref_branch_id',
        'ref_position_id',
        'ref_permission_group_id',
        'ref_permission_id',
        'status',
    ];

    // กลุ่ม 3 (ใบเสร็จรับเงินแรกเข้า) ถูกซ่อนในหน้าจัดการสิทธิ์ทุกจุด จึงไม่แตะ
    const HIDDEN_GROUPS = [3];

    /**
     * สิทธิ์เริ่มต้นของตำแหน่งในสาขา → [permission_id => status] ครบทุก permission
     */
    public static function defaultsFor($branchId, $positionId)
    {
        $saved = self::where('ref_branch_id', $branchId)
                    ->where('ref_position_id', $positionId)
                    ->pluck('status', 'ref_permission_id')
                    ->all();

        $result = [];
        foreach (Permission::pluck('id') as $pid) {
            $result[$pid] = array_key_exists($pid, $saved) ? (int) $saved[$pid] : 1;
        }
        return $result;
    }

    /**
     * สิทธิ์เริ่มต้นของหลายตำแหน่งในครั้งเดียว → [position_id => [permission_id => status]]
     * (ไม่รวมกลุ่มที่ซ่อน) ใช้ในฟอร์มแก้ไขบุคลากร
     */
    public static function defaultsForPositions($branchId, $positionIds)
    {
        $permIds = Permission::whereNotIn('ref_permission_group_id', self::HIDDEN_GROUPS)->pluck('id')->all();
        $saved = self::where('ref_branch_id', $branchId)
                    ->whereIn('ref_position_id', $positionIds)
                    ->get(['ref_position_id', 'ref_permission_id', 'status'])
                    ->groupBy('ref_position_id');

        $result = [];
        foreach ($positionIds as $posId) {
            $rows = isset($saved[$posId]) ? $saved[$posId]->pluck('status', 'ref_permission_id')->all() : [];
            foreach ($permIds as $pid) {
                $result[$posId][$pid] = array_key_exists($pid, $rows) ? (int) $rows[$pid] : 1;
            }
        }
        return $result;
    }

    /**
     * บันทึกสิทธิ์เริ่มต้นของตำแหน่ง ($checkedPermissionIds = permission.id ที่ติ๊ก)
     */
    public static function saveFor($branchId, $positionId, array $checkedPermissionIds)
    {
        $checked = array_map('intval', $checkedPermissionIds);
        $perms = Permission::whereNotIn('ref_permission_group_id', self::HIDDEN_GROUPS)->get();

        foreach ($perms as $perm) {
            $row = self::firstOrNew([
                'ref_branch_id'     => $branchId,
                'ref_position_id'   => $positionId,
                'ref_permission_id' => $perm->id,
            ]);
            $row->ref_permission_group_id = $perm->ref_permission_group_id;
            $row->status = in_array((int) $perm->id, $checked, true) ? 1 : 0;
            $row->save();
        }
    }

    /**
     * ตั้งสิทธิ์ของผู้ใช้ในสาขาให้เป็นค่าเริ่มต้นของตำแหน่ง (ไม่แตะกลุ่มที่ซ่อน)
     * เรียกตอนเปลี่ยนตำแหน่ง / เพิ่มบุคลากรเข้าสาขา
     */
    public static function applyToUser($userId, $branchId, $positionId)
    {
        if (empty($userId) || empty($branchId) || empty($positionId)) {
            return;
        }
        PermissionGroupHasUserBranch::ensureRows($userId, $branchId);

        $defaults = self::defaultsFor($branchId, $positionId);
        $rows = PermissionGroupHasUserBranch::where('ref_user_id', $userId)
                    ->where('ref_branch_id', $branchId)
                    ->whereNotIn('ref_permission_group_id', self::HIDDEN_GROUPS);

        $on  = array_keys(array_filter($defaults, fn ($s) => $s == 1));
        $off = array_keys(array_filter($defaults, fn ($s) => $s != 1));

        if (!empty($on)) {
            (clone $rows)->whereIn('ref_permission_id', $on)->update(['status' => 1]);
        }
        if (!empty($off)) {
            (clone $rows)->whereIn('ref_permission_id', $off)->update(['status' => 0]);
        }
    }
}
