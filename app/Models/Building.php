<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Building extends Model
{
    // use HasFactory;
    use SoftDeletes; // ลบจากตั้งค่าผังห้อง = soft delete (ประวัติยังอ้างถึงได้)
    protected $fillable = [
        'name',
    ];

    public $timestamps = true;
    protected $primaryKey = 'id';
    protected $table = 'buildings';

    public function floor()
    {
        return $this->hasMany('App\Models\Floor', 'ref_building_id', 'id');
    }
}
