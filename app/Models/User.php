<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name', 'email', 'password',
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password', 'remember_token',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    /**
     * The attributes that appends to returned entities.
     *
     * @var array
     */
    // protected $appends = ['photo']; ไม่แน่ใจ

    /**
     * The getter that return accessible URL for user photo.
     *
     * @var array
     */
    
    /**
     * เป็น "เจ้าของ" (position 1) ในสาขาหรือไม่ — อิงตำแหน่งในสาขา (user_has_branchs) เท่านั้น
     * ไม่ใช้ users.ref_position_id (ตำแหน่งรวม) เพราะค่าไม่ตรงกับรายสาขา
     * $branchId = null → ใช้สาขาใน session; ถ้ายังไม่ได้เลือกสาขา (หน้าเลือกสาขา) → เป็นเจ้าของในสาขาใดสาขาหนึ่ง
     */
    public function isOwner($branchId = null)
    {
        $branchId = $branchId ?? session('branch_id');
        if (empty($branchId)) {
            return $this->isOwnerAnyBranch();
        }

        static $cache = [];
        $key = $this->id . ':' . $branchId;
        if (!array_key_exists($key, $cache)) {
            $cache[$key] = \App\Models\UserHasBranch::where('ref_user_id', $this->id)
                                ->where('ref_branch_id', $branchId)
                                ->where('ref_position_id', 1)
                                ->exists();
        }
        return $cache[$key];
    }

    // เป็นเจ้าของในสาขาใดสาขาหนึ่ง (ใช้กับสิ่งที่ไม่ผูกสาขา เช่น ปุ่มเพิ่มสาขาใหม่)
    public function isOwnerAnyBranch()
    {
        return \App\Models\UserHasBranch::where('ref_user_id', $this->id)
                    ->where('ref_position_id', 1)
                    ->exists();
    }
    // ===== รูปประจำตัว (users.profile_image → public/upload/profile/) =====
    const PROFILE_IMAGE_DIR = 'upload/profile/';

    // URL รูปประจำตัว ; ไม่มีรูป/ไฟล์หาย → null (ให้ view แสดงตัวอักษรย่อแทน)
    public function profileImageUrl()
    {
        if (empty($this->profile_image) || !file_exists(public_path(self::PROFILE_IMAGE_DIR . $this->profile_image))) {
            return null;
        }
        return url(self::PROFILE_IMAGE_DIR . $this->profile_image);
    }

    // User ชั่วคราว (ไม่บันทึก) สำหรับแสดงรูป เมื่อมีแค่ชื่อ/ไฟล์รูปจาก query join
    public static function avatarStub($name, $profileImage = null)
    {
        return (new self)->forceFill(['name' => $name, 'profile_image' => $profileImage]);
    }

    // ตัวอักษรย่อจากชื่อ (ใช้แทนรูปตอนยังไม่มีรูป)
    public function initials()
    {
        return mb_strtoupper(mb_substr(trim((string) $this->name), 0, 1)) ?: '?';
    }

    /**
     * บันทึกรูปประจำตัวจาก request (ช่อง profile_image) + ลบรูปเดิม (remove_profile_image=1 = ลบรูปออก)
     * เรียกหลัง validate แล้ว ; ไม่ save() ให้ — ผู้เรียก save เอง
     */
    public function applyProfileImage(\Illuminate\Http\Request $request)
    {
        $old = $this->profile_image;
        if ($request->hasFile('profile_image')) {
            $file = $request->file('profile_image');
            $name = 'u' . $this->id . '_' . time() . rand(100, 999) . '.' . strtolower($file->getClientOriginalExtension());
            $file->move(public_path(self::PROFILE_IMAGE_DIR), $name);
            $this->profile_image = $name;
        } elseif ($request->input('remove_profile_image') == 1) {
            $this->profile_image = null;
        }
        if ($old && $old !== $this->profile_image) {
            @unlink(public_path(self::PROFILE_IMAGE_DIR . basename($old)));
        }
    }

    // กฎตรวจไฟล์รูปประจำตัว (ใช้ร่วมกันทุกฟอร์ม)
    public static function profileImageRules()
    {
        return [
            'rules'    => ['profile_image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:2048']],
            'messages' => [
                'profile_image.image' => 'รูปประจำตัวต้องเป็นไฟล์รูปภาพเท่านั้น',
                'profile_image.mimes' => 'รูปประจำตัวต้องเป็นไฟล์ประเภท: jpeg, png, jpg, gif หรือ webp',
                'profile_image.max'   => 'รูปประจำตัวต้องมีขนาดไม่เกิน 2MB',
            ],
        ];
    }

    public function position()
    {
        return $this->hasOne('App\Models\Position', 'id', 'ref_position_id');
    }
    public function permission_group_has_user_branch($permission_id)
    {
        return $this->hasOne('App\Models\PermissionGroupHasUserBranch', 'ref_user_id', 'id')->where('ref_branch_id', session("branch_id"))->where('ref_permission_id', $permission_id);
    }
    public function user_has_branch()
    {
        return $this->hasOne('App\Models\UserHasBranch', 'ref_user_id', 'id')->where('ref_branch_id', session("branch_id"));
    }
    public function branch()
    {
        return $this->hasOne('App\Models\Branch', 'id', 'ref_branch_id');
    }
    public function user()
    {
        return $this->hasOne('App\Models\User', 'id', 'ref_user_id');
    }
    // public function getPhotoUrlAttribute()
    // {
    //     if ($this->foto !== null) {
    //         return url('media/user/' . $this->id . '/' . $this->foto);
    //     } else {
    //         return url('media-example/no-image.png');
    //     }
    // }
}
