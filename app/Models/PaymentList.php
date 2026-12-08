<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PaymentList extends Model
{
    // use HasFactory;
    protected $fillable = [
        'title',
    ];

    public $timestamps = true;
    protected $primaryKey = 'id';
    protected $table = 'payment_lists';
    
    public function room_for_rent()
    {
        return $this->hasOne('App\Models\RoomForRents', 'id', 'ref_room_for_rent_id');
    }
    public function invoice()
    {
        return $this->hasOne('App\Models\RentBill', 'id', 'ref_payment_id')->where('document_type', 1);
    }
    public function receipt()
    {
        return $this->hasOne('App\Models\Receipt', 'id', 'ref_payment_id')->where('document_type', 2);
    }
    // ---------- ค่าเช่าห้องแยกแถว (ref_room_rent_item_id) ----------
    //   NULL = รายการทั่วไป, 0 = ค่าเช่าห้อง (rooms.rent), > 0 = รายการค่าเช่าของสาขา (room_rent_items.id)
    //   บิลเก่าที่เก็บค่าเช่ารวมแถวเดียว = แถว "ค่าเช่าห้อง (Room rate)" ที่ ref_room_rent_item_id เป็น NULL

    // สร้างรายการค่าเช่าห้องของบิล (document_type 1) แยกแถวตามหน้าตั้งค่าค่าเช่าห้อง — ให้ตรงกับที่แสดง
    //   แถวแรก = ค่าเช่าห้อง ใช้ชื่อ $title, ถัดไป = รายการค่าเช่าของสาขาที่ห้องนี้ตั้งราคาไว้
    public static function createRentRows($room, $title, $rent_bill_id)
    {
        foreach($room->rent_breakdown as $key => $row){
            $pay_list = new self;
            $pay_list->title  =  $key == 0 ? $title : $row['name'];
            $pay_list->price  =  $row['price'];
            $pay_list->ref_payment_id  =  $rent_bill_id;
            $pay_list->document_type  =  1;
            $pay_list->ref_room_rent_item_id  =  $row['ref_room_rent_item_id'];
            $pay_list->save();
        }
    }

    // ค่า ref_room_rent_item_id ที่ส่งมาจาก hidden input ของฟอร์ม ('' = รายการทั่วไป)
    public static function rentItemIdFromInput($value)
    {
        return ($value === null || $value === '') ? null : (int) $value;
    }

    // เงื่อนไข SQL ของ "แถวค่าเช่าห้อง" (ทั้งแถวค่าเช่าห้องและรายการค่าเช่าของสาขา)
    public static function rentRowSql($table = 'payment_lists')
    {
        return "({$table}.title LIKE 'ค่าเช่าห้อง (Room rate)%' OR {$table}.ref_room_rent_item_id IS NOT NULL)";
    }

    // รายการนี้เป็นค่าเช่าห้องรายเดือนไหม (แถวค่าเช่าห้อง หรือ รายการค่าเช่าของสาขา)
    public function getIsRentRowAttribute()
    {
        return !is_null($this->ref_room_rent_item_id)
            || strpos((string) $this->title, 'ค่าเช่าห้อง (Room rate)') === 0;
    }

    public function getBeforeVatAttribute()
    {
        return $this->price / 1.07;
    }
    public function getVatAttribute()
    {
        return $this->price - $this->before_vat;
    }
}
