<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Notificate extends Model
{
    // use HasFactory;
    protected $fillable = [
        'name',
    ];

    public $timestamps = true;
    protected $primaryKey = 'id';
    protected $table = 'notificates';

    // หมวดหมู่การแจ้ง (notificates.type) — ไอคอนของแต่ละหมวดวาดใน partials/notificate-icon.blade.php
    const TYPES = [
        1 => ['label' => 'แจ้งซ่อมแซม',      'color' => '#f59e0b'], // ลูกประแจ
        2 => ['label' => 'แจ้งทำความสะอาด', 'color' => '#0ea5e9'], // ม็อบ
        3 => ['label' => 'แจ้งย้ายออก',      'color' => '#8b5cf6'], // คนเดินออกประตู + ลูกศร
        4 => ['label' => 'แจ้งฉุกเฉิน',      'color' => '#dc2626'], // ไซเรน
    ];

    const TYPE_REPAIR = 1; // แจ้งซ่อมแซม — หมวดเดียวที่เลือกอุปกรณ์/ตัดสต็อก และต้องให้ช่างซ่อมอนุมัติ

    // สิทธิ์เห็น/แจ้งแต่ละหมวด (permissions กลุ่ม 13 "การแจ้ง" — database/sql/notificate_type_permissions.sql)
    const TYPE_PERMISSIONS = [
        1 => 71, // แจ้งซ่อมแซม
        2 => 72, // แจ้งทำความสะอาด
        3 => 73, // แจ้งย้ายออก
        4 => 74, // แจ้งฉุกเฉิน
    ];

    private static $allowedTypesCache = [];

    /**
     * หมวดการแจ้งที่ผู้ใช้เห็นได้ในสาขาปัจจุบัน → [1, 2, ...]
     *   ปิดสิทธิ์ = มีแถว permission_group_has_user_branchs status 0 ; ไม่มีแถว = มีสิทธิ์ (เหมือนสิทธิ์อื่นในระบบ)
     */
    public static function allowedTypes($user = null): array
    {
        $user = $user ?: auth()->user();
        if (!$user) return [];
        $branchId = session('branch_id');
        $key = $user->id . ':' . $branchId;
        if (!isset(self::$allowedTypesCache[$key])) {
            $denied = PermissionGroupHasUserBranch::where('ref_user_id', $user->id)
                        ->where('ref_branch_id', $branchId)
                        ->whereIn('ref_permission_id', self::TYPE_PERMISSIONS)
                        ->where('status', 0)
                        ->pluck('ref_permission_id')->all();
            self::$allowedTypesCache[$key] = array_keys(array_diff(self::TYPE_PERMISSIONS, $denied));
        }
        return self::$allowedTypesCache[$key];
    }

    public static function canSeeType($type, $user = null): bool
    {
        return in_array((int) $type, self::allowedTypes($user), true);
    }

    // หมวด (TYPES) เฉพาะที่ผู้ใช้มีสิทธิ์ — ใช้วาดแท็บ/ตัวเลือกหมวดในฟอร์ม
    public static function allowedTypeList($user = null): array
    {
        return array_intersect_key(self::TYPES, array_flip(self::allowedTypes($user)));
    }

    // กรองเฉพาะหมวดที่ผู้ใช้มีสิทธิ์
    public function scopeVisibleTypes($query, $user = null)
    {
        return $query->whereIn('type', self::allowedTypes($user) ?: [0]);
    }

    // สถานะการแจ้ง (เก็บในคอลัมน์ notificates.approve)
    //   ธุระการแจ้ง (ตัดสต็อกทันที) -> 0 รอช่างอนุมัติ -> ช่างกดอนุมัติ -> 1 อนุมัติ (ธุระการเห็นแจ้งเตือนลอย)
    //   -> ธุระการกด 2 เสร็จสิ้น หรือ 3 ยกเลิก (ยกเลิก = คืนสต็อก) ; ยกเลิกได้ตั้งแต่ยังรออนุมัติ
    const STATUS_PENDING  = 0;
    const STATUS_APPROVED = 1;
    const STATUS_DONE     = 2;
    const STATUS_CANCEL   = 3;
    const OPEN_STATUSES   = [0, 1]; // ยังไม่ปิดงาน (ไอคอนบนการ์ดผังห้อง / แจ้งย้ายออกในรายงานเงินประกัน)
    const STATUSES = [
        0 => ['label' => 'รอช่างอนุมัติ', 'color' => '#f59e0b', 'icon' => 'fas fa-hourglass-half'],
        1 => ['label' => 'อนุมัติ',       'color' => '#0ea5e9', 'icon' => 'fas fa-user-check'],
        2 => ['label' => 'เสร็จสิ้น',     'color' => '#16a34a', 'icon' => 'fa fa-check'],
        3 => ['label' => 'ยกเลิก',       'color' => '#6b7280', 'icon' => 'fas fa-ban'],
    ];

    // สถานะที่แต่ละหมวดใช้ได้ — หมวดที่ไม่ใช่แจ้งซ่อม ค่า 0 = "ปกติ" (ไม่แสดงป้ายสถานะ)
    //   แจ้งซ่อมแซม: รอช่างอนุมัติ → อนุมัติ → เสร็จสิ้น / ยกเลิก
    //   แจ้งทำความสะอาด, แจ้งฉุกเฉิน: ปกติ → เสร็จสิ้น / ยกเลิก
    //   แจ้งย้ายออก: ปกติ → ยกเลิก
    const TYPE_STATUSES = [
        1 => [0, 1, 2, 3],
        2 => [0, 2, 3],
        3 => [0, 3],
        4 => [0, 2, 3],
    ];

    public function getTypeLabelAttribute()
    {
        return self::TYPES[(int) $this->type]['label'] ?? 'การแจ้ง';
    }

    public function getStatusAttribute()
    {
        return (int) $this->approve;
    }

    // หมวดอื่นที่ไม่ใช่แจ้งซ่อม + สถานะ 0 = ปกติ (ไม่มีป้าย)
    public function getIsNormalStatusAttribute(): bool
    {
        return (int) $this->approve === self::STATUS_PENDING && (int) $this->type !== self::TYPE_REPAIR;
    }

    public function getStatusLabelAttribute()
    {
        if ($this->is_normal_status) return 'ปกติ';
        return self::STATUSES[(int) $this->approve]['label'] ?? '-';
    }

    // ป้ายสถานะ (คืนค่าเป็น HTML ปลอดภัย — label/สีมาจากค่าคงที่) ; สถานะปกติ = ไม่แสดงป้าย (คืนค่าว่าง)
    public function getStatusBadgeAttribute()
    {
        if ($this->is_normal_status) return '';
        $st = self::STATUSES[(int) $this->approve] ?? ['label' => '-', 'color' => '#6b7280', 'icon' => ''];
        return '<span class="badge rounded-pill text-white" style="background:'.$st['color'].';"><i class="'.$st['icon'].' me-1"></i>'.e($st['label']).'</span>';
    }

    private function typeAllows(int $status): bool
    {
        return in_array($status, self::TYPE_STATUSES[(int) $this->type] ?? [0, 3], true);
    }

    // ช่างอนุมัติ: เฉพาะแจ้งซ่อม — ตำแหน่งช่างซ่อม (หรือเจ้าของ) ; หมวดอื่นไม่มีขั้นอนุมัติ
    public function canApprove($user): bool
    {
        if (!$user || (int) $this->approve !== self::STATUS_PENDING || !$this->typeAllows(self::STATUS_APPROVED)) return false;
        return Position::isTechnician($user) || Position::isOwner($user);
    }

    // ธุรการ (หรือเจ้าของ) กดเสร็จสิ้น: แจ้งซ่อม = หลังช่างอนุมัติ ; ทำความสะอาด/ฉุกเฉิน = จากสถานะปกติ ; ย้ายออก = ไม่มีเสร็จสิ้น
    public function canComplete($user): bool
    {
        if (!$user || !$this->typeAllows(self::STATUS_DONE) || !self::isClerk($user)) return false;
        $from = (int) $this->type === self::TYPE_REPAIR ? self::STATUS_APPROVED : self::STATUS_PENDING;
        return (int) $this->approve === $from;
    }

    public function canCancel($user): bool
    {
        return $user && in_array((int) $this->approve, self::OPEN_STATUSES, true) && self::isClerk($user);
    }

    // ธุรการ/เจ้าของ + ไม่ถูกปิดสิทธิ์ 52 "ปิดงานการแจ้ง" (App\Support\Perm::NOTIFICATE_EDIT)
    public static function isClerk($user): bool
    {
        return (Position::isClerk($user) || Position::isOwner($user))
            && \App\Support\Perm::allowed(\App\Support\Perm::NOTIFICATE_EDIT, $user);
    }

    // การแจ้งของสาขาปัจจุบัน (notificates ไม่มี ref_branch_id — กรองผ่านห้อง → ชั้น → ตึก)
    public function scopeInBranch($query, $branchId = null)
    {
        $branchId = $branchId ?: session('branch_id');
        return $query->whereHas('room.floor.building', function ($q) use ($branchId) {
            $q->where('ref_branch_id', $branchId);
        });
    }

    public function scopeOpen($query)
    {
        return $query->whereIn('approve', self::OPEN_STATUSES);
    }

    public function room()
    {
        return $this->hasOne('App\Models\Room', 'id', 'ref_room_id')->withTrashed(); // รวมห้องที่ถูกลบ (soft delete) เพื่อให้ประวัติยังแสดงชื่อห้อง
    }

    public function equipment()
    {
        return $this->hasOne('App\Models\Equipments', 'id', 'ref_equipment_id');
    }

    public function user()
    {
        return $this->hasOne('App\Models\User', 'id', 'ref_user_id');
    }

    public function approver()
    {
        return $this->hasOne('App\Models\User', 'id', 'approved_by');
    }

    public function closer()
    {
        return $this->hasOne('App\Models\User', 'id', 'closed_by');
    }
}
