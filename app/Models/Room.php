<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Room extends Model
{
    // use HasFactory;
    use SoftDeletes; // ลบจากตั้งค่าผังห้อง = soft delete (ประวัติยังอ้างถึงได้)
    protected $fillable = [
        'name',
    ];

    public $timestamps = true;
    protected $primaryKey = 'id';
    protected $table = 'rooms';

    public function floor()
    {
        return $this->belongsTo(Floor::class, 'ref_floor_id')->withTrashed();
    }
    public function occupancy() // การจองปัจจุบัน
    {
        return $this->hasOne('App\Models\Occupancy', 'id', 'ref_occupancy_id');
    }
    public function occupancy_reserve()
    {
        return $this->hasMany('App\Models\Occupancy', 'ref_room_id', 'id')->where('status', 1);
    }
    public function occupancy_day()
    {
        return $this->hasOne('App\Models\Occupancy', 'ref_room_id', 'id')->where('status', 1)->where('booking_type', 1);
    }
    public function occupancy_main() // occupancy ปัจจุบันของผู้พักอาศัย (status 2)
    {
        return $this->hasOne('App\Models\Occupancy', 'ref_room_id', 'id')->where('status', 2)->latest('id');
    }
    public function rent_bill()
    {
        return $this->hasMany('App\Models\RentBill', 'ref_room_id', 'id');
    }
    public function rent_initial_bill_overdue()
    {
        return $this->hasMany('App\Models\RentBill', 'ref_room_id', 'id')->whereIn('ref_status_id', [3, 7])->where('initial_bill', 1);
    }
    public function rent_room_bill_overdue()
    {
        return $this->hasMany('App\Models\RentBill', 'ref_room_id', 'id')->where('ref_status_id', 7)->where('ref_type_id', 1);
    }
    // บิลค้างชำระ "ของผู้เช่าปัจจุบัน" เท่านั้น — หนี้ค้างของผู้เช่าเก่าที่ย้ายออกไปแล้ว (occupancy อื่น)
    // ต้องไม่ทำให้ห้องขึ้นสีแดงในผังห้องตกทอดมาถึงผู้เช่าใหม่
    // หมายเหตุ: ใช้ $this->ref_occupancy_id จึงต้องเรียกจาก instance ตรง ๆ (เช่น $row->rent_bill_247()->exists())
    //           ห้าม eager load ด้วย with('rent_bill_247') เพราะจะยึด occupancy ของแถวแรกแถวเดียว
    public function rent_bill_247() // บิลค้างชำระ
    {
        return $this->hasMany('App\Models\RentBill', 'ref_room_id', 'id')
                    ->whereIn('ref_status_id', [2,4,7])
                    ->where('ref_type_id', '!=', 4) // ไม่นับบิลย้ายออก (type 4) — สถานะไม่ถูกอัปเดตหลังรับชำระ จึงค้าง 7 ไว้เสมอ
                    ->where('ref_occupancy_id', $this->ref_occupancy_id ?: -1); // ห้องที่ยังไม่มีผู้เช่า (0) = ไม่ match บิลใด
    }
    public function rent_bill_overdue() // บิลค้างชำระ
    {
        return $this->hasMany('App\Models\RentBill', 'ref_room_id', 'id')->whereIn('ref_status_id', [2,4,7]);
    }
    public function room_status()
    {
        return $this->hasOne('App\Models\StatusRoom', 'id', 'status');
    }
    public function contract()
    {
        return $this->hasOne('App\Models\Contract', 'ref_occupancy_id', 'ref_occupancy_id');
    }
    public function room_for_rent_main()
    {
        return $this->hasOne(RoomForRents::class, 'ref_room_id', 'id')
                    ->where('status', 1)
                    ->latest('id');
    }
    public function room_for_rent_reserve()
    {
        return $this->hasOne('App\Models\RoomForRents', 'ref_occupancy_id', 'ref_occupancy_id');
    }
    public function room_for_rent()
    {
        return $this->hasOne('App\Models\RoomForRents', 'ref_occupancy_id', 'ref_occupancy_id');
    }
    public function room_for_rent_s()
    {
        return $this->hasMany('App\Models\RoomForRents', 'ref_room_id', 'id');
    }
    public function room_for_rent_all() // สำหรับ ผู้เช่า ปัจจุบัน
    {
        return $this->hasMany('App\Models\RoomForRents', 'ref_occupancy_id', 'ref_occupancy_id');
    }
    // public function room_has_asset()
    // {
    //     return $this->hasOne('App\Models\RoomForRents', 'ref_room_id', 'id')->where('status', 0);
    // }
    public function room_has_service()
    {
        return $this->hasMany('App\Models\RoomHasService', 'ref_room_id', 'id');
    }
    public function room_has_discount()
    {
        return $this->hasMany('App\Models\RoomHasDiscount', 'ref_room_id', 'id');
    }
    // ราคารายการค่าเช่าเพิ่มเติมของห้อง (ค่าเช่าเฟอร์นิเจอร์ / ค่าเช่าแอร์ / ฯลฯ ตามที่สาขากำหนด)
    public function room_has_rent_item()
    {
        return $this->hasMany('App\Models\RoomHasRentItem', 'ref_room_id', 'id');
    }

    // ค่าเช่าห้องรายเดือน "ทั้งหมด" ตามที่ตั้งค่าไว้
    //   = ค่าเช่าห้อง (rooms.rent) + ทุกรายการค่าเช่าของสาขา (room_rent_items)
    // ใช้ตัวนี้ทุกที่ที่ต้องคิดเงินค่าเช่าห้อง ห้ามใช้ rooms.rent เดี่ยว ๆ
    // (ของเดิมคิดจาก rooms.rent อย่างเดียว ยอดในบิลจึงไม่ตรงกับที่ตั้งค่า)
    public function getMonthlyRentAttribute()
    {
        return (float) $this->rent + $this->rent_items_total;
    }

    // ค่าเช่ารายเดือนแยกรายการตามหน้าตั้งค่าค่าเช่าห้อง: [['name' => ..., 'price' => ...], ...]
    //   แถวแรก = "ค่าเช่าห้อง" (rooms.rent) ตามด้วยรายการค่าเช่าของสาขาที่ห้องนี้ตั้งราคาไว้ (> 0)
    //   ผลรวมทุกแถว = monthly_rent เสมอ
    public function getRentBreakdownAttribute()
    {
        $rows = [['name' => 'ค่าเช่าห้อง', 'price' => (float) $this->rent, 'ref_room_rent_item_id' => 0]];

        $items = \App\Models\RoomRentItem::ofRoom($this);
        if($items->isEmpty()) return $rows;

        $prices = $this->relationLoaded('room_has_rent_item')
                    ? $this->room_has_rent_item->pluck('price', 'ref_room_rent_item_id')
                    : \App\Models\RoomHasRentItem::where('ref_room_id', $this->id)->pluck('price', 'ref_room_rent_item_id');

        foreach($items as $item){
            $price = (float) ($prices[$item->id] ?? 0);
            if($price <= 0) continue;
            $rows[] = ['name' => $item->name, 'price' => $price, 'ref_room_rent_item_id' => $item->id];
        }
        return $rows;
    }

    // แถวแสดงผลของ "รายการค่าเช่าห้องในบิล" ($item = payment_list ที่ title ขึ้นต้น "ค่าเช่าห้อง (Room rate)")
    // แยกตามหน้าตั้งค่า: [0] = ค่าเช่าห้อง (ใช้ชื่อเดิมของรายการในบิล), [1..] = รายการค่าเช่าของสาขา
    // คืน [] เมื่อไม่ใช่แถวค่าเช่าห้อง / ไม่มีรายการเพิ่มเติม / ยอดตั้งค่าไม่ตรงกับยอดในบิล (เปลี่ยนราคาหลังออกบิล)
    // ใช้กับ "บิลเก่า" ที่เก็บค่าเช่ารวมเป็นแถวเดียวเท่านั้น — บิลใหม่เก็บแยกแถวใน payment_lists แล้ว
    // (PaymentList::createRentRows, ref_room_rent_item_id ไม่เป็น NULL) จึงไม่ต้องแยกซ้ำตอนแสดงผล
    public static function rentRowsOfBillItem($room, $item)
    {
        if(!$room || !$item || (int) $item->discount == 1) return [];
        if(!is_null($item->ref_room_rent_item_id)) return []; // บิลที่แยกแถวแล้ว
        if(strpos((string) $item->title, 'ค่าเช่าห้อง (Room rate)') !== 0) return [];

        $rows = $room->rent_breakdown;
        if(count($rows) < 2) return [];
        if(abs(array_sum(array_column($rows, 'price')) - (float) $item->price) > 0.01) return [];

        $rows[0]['name'] = $item->title;
        return $rows;
    }

    // ราคาที่ "แสดง" ของรายการในบิล: แถวค่าเช่าห้องที่แยกรายการได้ → เฉพาะค่าเช่าห้อง (rooms.rent)
    // ที่เหลือแสดงเป็นแถวของตัวเองผ่าน partials.rent-breakdown-rows; รายการอื่น → ราคาเดิม
    public static function billItemDisplayPrice($room, $item)
    {
        $rows = self::rentRowsOfBillItem($room, $item);
        return $rows ? $rows[0]['price'] : (float) $item->price;
    }

    // ผลรวมเฉพาะ "รายการค่าเช่าเพิ่มเติม" (ไม่รวม rooms.rent)
    public function getRentItemsTotalAttribute()
    {
        $item_ids = \App\Models\RoomRentItem::ofRoom($this)->pluck('id');
        if($item_ids->isEmpty()) return 0.0;

        // ถ้า eager load มาแล้ว (เช่น หน้าผังห้อง) ให้รวมจากที่โหลดไว้ ไม่ยิง query ซ้ำทีละห้อง
        if($this->relationLoaded('room_has_rent_item')){
            return (float) $this->room_has_rent_item
                        ->whereIn('ref_room_rent_item_id', $item_ids->all())
                        ->sum('price');
        }

        return (float) \App\Models\RoomHasRentItem::where('ref_room_id', $this->id)
                            ->whereIn('ref_room_rent_item_id', $item_ids)
                            ->sum('price');
    }
    public function meterCurrent()
    {
        return $this->hasOne(Meter::class, 'ref_room_id');
    }

    public function meterPrevious()
    {
        return $this->hasOne(Meter::class, 'ref_room_id');
    }
    public function notificate()
    {
        return $this->hasMany('App\Models\Notificate', 'ref_room_id', 'id')->whereIn('approve', \App\Models\Notificate::OPEN_STATUSES); // ยังไม่ปิดงาน (รอช่างอนุมัติ/อนุมัติ)
    }

    // ห้องที่มี "บิลค้างชำระของผู้เช่าปัจจุบัน" (เงื่อนไขเดียวกับ rent_bill_247) ดึงครั้งเดียวทั้งชุด กัน N+1
    // คืน [room_id => index] ใช้ isset($result[$room->id]) — ใช้ร่วม ผังห้อง (RoomController::datatable) + บิลค่าเช่า (BillController::datatable)
    // $rooms ต้องมี id + ref_occupancy_id
    public static function overdueRoomIds($rooms): array
    {
        $rooms = collect($rooms)->filter();
        if ($rooms->isEmpty()) return [];

        $occupancyKey = fn ($room) => $room->ref_occupancy_id ?: -1; // ห้องที่ยังไม่มีผู้เช่า = -1 เหมือนใน relation
        $found = [];
        RentBill::whereIn('ref_room_id', $rooms->pluck('id')->unique()->values()->all())
            ->whereIn('ref_status_id', [2,4,7])
            ->where('ref_type_id', '!=', 4)
            ->whereIn('ref_occupancy_id', $rooms->map($occupancyKey)->unique()->values()->all())
            ->select('ref_room_id', 'ref_occupancy_id')
            ->distinct()
            ->get()
            ->each(function ($bill) use (&$found) {
                $found[$bill->ref_room_id.'|'.$bill->ref_occupancy_id] = true;
            });

        return $rooms->filter(fn ($room) => isset($found[$room->id.'|'.$occupancyKey($room)]))
                    ->pluck('id')->unique()->flip()->all();
    }

    // class สีการ์ดห้องแบบผังห้อง (CSS อยู่ใน partials.room-card-colors)
    //   ว่าง/จอง → bg-label-{สีห้องว่าง}, บิลค้าง → แดง, พักรายวัน → ฟ้า, พักรายเดือน → เขียว
    // ต้อง eager load occupancy_main มาก่อน (กัน N+1)
    public function mapCardClass(bool $overdue, array $statusRoom, ?string $statusName = null): string
    {
        $status = (int) $this->status;
        if ($status <= 1) return 'bg-label-'.($statusRoom['ห้องว่าง'] ?? 'secondary');
        if ($overdue) return 'bg-wait-payment';
        if ($status == 2 && $this->occupancy_main && $this->occupancy_main->booking_type == 1) return 'bg-stay-day';
        if ($status == 2) return 'bg-stay-month';
        return 'bg-'.($statusRoom[$statusName ?? ''] ?? 'secondary').' bg-opacity-50';
    }

    // พื้นการ์ดเข้ม (ตัวอักษรต้องเป็นสีขาว) — ว่าง/จองเป็นพื้นอ่อน
    public function mapCardIsDark(): bool
    {
        return (int) $this->status > 1;
    }

    // ไอคอน + ชื่อสถานะห้อง (ใช้หน้าบิลค่าเช่าแบบ Box)
    public function mapStatusInfo(bool $overdue = false): array
    {
        $status = (int) $this->status;
        if ($status == 0) return ['icon' => 'ti ti-door', 'label' => 'ห้องว่าง'];
        if ($status == 1) return ['icon' => 'ti ti-calendar-check', 'label' => 'ห้องจอง'];
        $isDay = $this->occupancy_main && $this->occupancy_main->booking_type == 1;
        return [
            'icon'  => 'fa fa-user',
            'label' => ($isDay ? 'มีผู้พักอาศัยรายวัน' : 'มีผู้พักอาศัยรายเดือน').($overdue ? ' · ค้างชำระ' : ''),
        ];
    }
}
