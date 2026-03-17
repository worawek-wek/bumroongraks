<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Equipments extends Model
{
    // use HasFactory;
    protected $fillable = [
        'name',
    ];

    public $timestamps = true;
    protected $primaryKey = 'id';
    protected $table = 'equipments';
    
    public function notificate()
    {
        return $this->hasMany('App\Models\Notificate', 'ref_equipment_id', 'id')->orderBy('id', 'DESC');
    }
}
