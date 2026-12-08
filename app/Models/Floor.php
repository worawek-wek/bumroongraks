<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Floor extends Model
{
    // use HasFactory;
    use SoftDeletes; // ลบจากตั้งค่าผังห้อง = soft delete (ประวัติยังอ้างถึงได้)
    protected $fillable = [
        'name',
    ];

    public $timestamps = true;
    protected $primaryKey = 'id';
    protected $table = 'floors';

    public function building()
    {
        return $this->belongsTo(Building::class, 'ref_building_id')->withTrashed();
    }
    public function room()
    {
        return $this->hasMany('App\Models\Room', 'ref_floor_id', 'id');
    }
}
