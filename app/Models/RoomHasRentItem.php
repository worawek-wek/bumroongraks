<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// ราคาของรายการค่าเช่าห้อง (room_rent_items) ต่อห้อง 1 ห้อง
class RoomHasRentItem extends Model
{
    protected $fillable = ['ref_room_id', 'ref_room_rent_item_id', 'price'];

    public $timestamps = true;
    protected $primaryKey = 'id';
    protected $table = 'room_has_rent_items';

    public function rent_item()
    {
        return $this->belongsTo('App\Models\RoomRentItem', 'ref_room_rent_item_id');
    }

    public function room()
    {
        return $this->belongsTo('App\Models\Room', 'ref_room_id');
    }
}
