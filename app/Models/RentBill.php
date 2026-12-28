<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RentBill extends Model
{
    // use HasFactory;
    protected $fillable = [
        'invoice_number',
    ];

    public $timestamps = true;
    protected $primaryKey = 'id';
    protected $table = 'rent_bills';
    
    public function user()
    {
        return $this->hasOne('App\Models\User', 'id', 'ref_user_id');
    }

    // ===== หัวบิลของใบแจ้งหนี้ (แก้ได้ด้วยปุ่ม "แก้ไขหัวบิล" — BillHeadController / partials.bill-head) =====
    //   ค่าที่แก้เก็บใน rent_bills.name/address/phone/id_card_number (บิลย้ายออก/หนี้สูญตั้งค่าไว้ตอนเลือกผู้เช่าอยู่แล้ว)
    //   ช่องที่ว่าง → ใช้ข้อมูลผู้เช่าของบิล
    public function billHeadRenter()
    {
        return optional($this->room_for_rent)->renter
            ?? optional($this->contract)->renter
            ?? optional(optional($this->occupancy)->room_for_rent)->renter;
    }
    public function billHeadDefault()
    {
        $renter = $this->billHeadRenter();
        return [
            'name' => $renter ? $renter->fullName() : '',
            'address' => $renter ? $renter->fullThaiAddress() : '',
            'id_card_number' => (string) optional($renter)->id_card_number,
            'phone' => (string) optional($renter)->phone,
            'branch' => '',
        ];
    }
    public function billHead()
    {
        $default = $this->billHeadDefault();
        $pick = function ($own, $fallback) {
            return trim((string) $own) !== '' ? (string) $own : $fallback;
        };
        return [
            'name' => $pick($this->name, $default['name']),
            'address' => $pick($this->address, $default['address']),
            'id_card_number' => $pick($this->id_card_number, $default['id_card_number']),
            'phone' => $pick($this->phone, $default['phone']),
            'branch' => '',
        ];
    }

    public function occupancy()
    {
        return $this->hasOne('App\Models\Occupancy', 'id', 'ref_occupancy_id');
    }
    public function contract()
    {
        return $this->hasOne('App\Models\Contract', 'id', 'ref_contract_id');
    }
    public function room()
    {
        return $this->hasOne('App\Models\Room', 'id', 'ref_room_id')->withTrashed(); // รวมห้องที่ถูกลบ (soft delete) เพื่อให้ประวัติยังแสดงชื่อห้อง
    }
    public function room_for_rent()
    {
        return $this->hasOne('App\Models\RoomForRents', 'id', 'ref_room_for_rent_id');
    }
    public function additional_costs()
    {
        return $this->hasMany('App\Models\AdditionalCosts', 'ref_rent_bill_id', 'id');
    }
    public function receipt() // ไม่เอาใบเสร็จยกเลิกแล้ว
    {
        return $this->hasMany(Receipt::class, 'ref_rent_bill_id', 'id')->where('ref_status_id', '!=', 0);
    }
    public function cancel_receipt() // เอาเฉพาะใบเสร็จยกเลิกแล้ว
    {
        return $this->hasMany(Receipt::class, 'ref_rent_bill_id', 'id')->where('ref_status_id', 0);
    }
    public function receipt_move_out()
    {
        return $this->hasOne(Receipt::class, 'ref_rent_bill_id', 'id')->where('ref_status_id', '!=', 0);
    }
    public function cancel_receipt_move_out()
    {
        return $this->hasMany(Receipt::class, 'ref_rent_bill_id', 'id')->where('ref_status_id', 0);
    }
    public function receipt_pay_cash()
    {
        return $this->hasMany(Receipt::class, 'ref_rent_bill_id', 'id')->where('payment_channel',1)->where('ref_status_id', '!=', 0); // ไม่นับใบเสร็จยกเลิก
    }
    public function receipt_pay_transfer()
    {
        return $this->hasMany(Receipt::class, 'ref_rent_bill_id', 'id')->where('payment_channel',2)->where('ref_status_id', '!=', 0); // ไม่นับใบเสร็จยกเลิก
    }
    public function getTotalPaidIncludingFineAttribute()  // total_paid_including_fine
    {
        return $this->receipt->sum(function ($receipt) {
            $total = $receipt->payment_list->where('discount', 0)->sum('price');
            $discount = $receipt->payment_list->where('discount', 1)->sum('price');
            return $total - $discount;
        });
    }
    public function getTotalPaidCashAttribute()  // total_paid_cash
    {
        return $this->receipt_pay_cash->sum(function ($receipt_pay_cash) {
            $total = $receipt_pay_cash->payment_list->where('discount', 0)->sum('price');
            $discount = $receipt_pay_cash->payment_list->where('discount', 1)->sum('price');
            return $total - $discount;
        });
    }
    public function getTotalPaidTransferAttribute()  // total_paid_cash
    {
        return $this->receipt_pay_transfer->sum(function ($receipt_pay_transfer) {
            $total = $receipt_pay_transfer->payment_list->where('discount', 0)->sum('price');
            $discount = $receipt_pay_transfer->payment_list->where('discount', 1)->sum('price');
            return $total - $discount;
        });
    }
    public function getTotalPaidAmountAttribute()
    {
        return $this->receipt->sum(function ($receipt) {
            $total = $receipt->payment_list_not_fine->where('discount', 0)->sum('price');
            $discount = $receipt->payment_list_not_fine->where('discount', 1)->sum('price');
            return $total - $discount;
        });
    }
    public function getTotalNotDiscountAmountAttribute()
    {
        return $this->receipt->sum(function ($receipt) {
            return $receipt->payment_list->where('discount', 0)->sum('price');
        });
    }
    // ค่าเช่าห้องรายเดือนของห้องในบิลนี้ (rooms.rent + รายการค่าเช่าของสาขา)
    // ใช้ในตารางสรุปที่ join เอา rooms.rent มาแสดง — ของเดิมแสดงแค่ rooms.rent จึงไม่ตรงกับที่ตั้งค่า
    public function getRoomMonthlyRentAttribute()
    {
        return $this->room ? $this->room->monthly_rent : (float) $this->rent;
    }
    public function status()
    {
        return $this->hasOne('App\Models\StatusRentBill', 'id', 'ref_status_id');
    }
    // ===== ภาษีมูลค่าเพิ่มในใบแจ้งหนี้ (กติกาเดียวกับใบเสร็จ Receipt::taxAmounts — VatItem::breakdown) =====
    // แสดงคอลัมน์ V/N + VAT เมื่อสาขาจด VAT แล้ว และเป็นบิลค่าเช่า (ref_type_id 1 — ชุดเดียวกับใบเสร็จที่ออกเป็นใบกำกับภาษี)
    public function showsVat($setting_bill = null): bool
    {
        $setting_bill = $setting_bill ?: Setting_bill::forBranch();
        return $setting_bill->isVatRegistered() && (int) $this->ref_type_id === 1;
    }

    public function taxAmounts($is_vat = true): array
    {
        $branch_id = optional(optional(optional(optional($this->room_for_rent)->room)->floor)->building)->ref_branch_id ?: session('branch_id');
        return VatItem::breakdown($this->payment_list, $branch_id, optional($this->occupancy)->booking_type, $is_vat);
    }

    public function payment_list()
    {
        return $this->hasMany('App\Models\PaymentList', 'ref_payment_id', 'id')->where('document_type', 1);
    }
    
    public function payment_list_not_paid() // รายการที่ยังไม่ชำระ
    {
        return $this->hasMany('App\Models\PaymentList', 'ref_payment_id', 'id')->where('document_type', 1)->where('paid', 0);
    }
    public function payment_not_discount()
    {
        return $this->hasMany('App\Models\PaymentList', 'ref_payment_id', 'id')
                    ->where('document_type', 1)
                    ->where('discount', 0);
    }
    public function payment_advance_receipt()
    {
        return $this->hasOne('App\Models\PaymentList', 'ref_payment_id', 'id')
                    ->where('document_type', 1)
                    ->where('title', 'like', 'หักจากยอดชำระเงินล่วงหน้า');
    }
    public function payment_rent_room()
    {
        return $this->hasOne('App\Models\PaymentList', 'ref_payment_id', 'id')
                    ->where('document_type', 1)
                    ->where('title', 'like', '%ค่าเช่าห้อง (Room rate)%');
    }
    // แถวค่าเช่าห้องทั้งหมดของบิล (แถวค่าเช่าห้อง + รายการค่าเช่าของสาขาที่เก็บแยกแถว)
    public function payment_rent_room_array()
    {
        return $this->hasMany('App\Models\PaymentList', 'ref_payment_id', 'id')
                    ->where('document_type', 1)
                    ->where('discount', 0)
                    ->whereRaw(PaymentList::rentRowSql());
    }
    // ยอดค่าเช่าห้องรวมของบิล — ใช้แทน payment_rent_room->price (บิลใหม่ค่าเช่าแยกหลายแถว)
    public function getRentRoomAmountAttribute()
    {
        return (float) $this->payment_rent_room_array->sum('price');
    }
    public function payment_car_parking_fee()
    {
        return $this->hasOne('App\Models\PaymentList', 'ref_payment_id', 'id')
                    ->where('document_type', 1)
                    ->where('title', 'like', '%ค่าที่จอดรถยนต์%');
    }
    public function payment_motorcycle_parking_fee()
    {
        return $this->hasOne('App\Models\PaymentList', 'ref_payment_id', 'id')
                    ->where('document_type', 1)
                    ->where('title', 'like', '%ค่าที่จอดมอเตอร์ไซค์%');
    }
    public function payment_water()
    {
        return $this->hasOne('App\Models\PaymentList', 'ref_payment_id', 'id')
                    ->where('document_type', 1)
                    ->where('title', 'like', '%ค่าน้ำ%');
    }

    public function payment_electricity()
    {
        return $this->hasOne('App\Models\PaymentList', 'ref_payment_id', 'id')
                    ->where('document_type', 1)
                    ->where('title', 'like', '%ค่าไฟฟ้า%');
    }
    public function getTotalAmountAttribute()
    {

        $lists = $this->payment_list; // ใช้ attribute ที่ถูกโหลดแล้ว

        $total = $lists->where('discount', 0)->sum('price');
        $discount = $lists->where('discount', 1)->sum('price');


        return $total - $discount;
    }
    // ยอดค้างชำระของบิล — ใช้ทุกจุดที่คิด "ค้างชำระ" ให้ได้ตัวเลขชุดเดียวกัน
    //   นับเฉพาะบิลสถานะ 7 (ออกบิลแล้ว ยังจ่ายไม่ครบ) = ยอดคงค้าง (balance_amount: ไม่นับใบเสร็จยกเลิก, แบ่งจ่ายใช้ settled_amount) ไม่ติดลบ
    //   รอออกบิล (1) / ไม่สมบูรณ์ (3) / หนี้สูญ (4) / ชำระแล้ว (5) / ชำระ(พนักงาน) (2) = 0
    public function getOverdueAmountAttribute()
    {
        if ((int) $this->ref_status_id !== 7) {
            return 0;
        }
        return max(0, round((float) $this->balance_amount, 2));
    }
    public function getBalanceAmountAttribute()
    {
        // ดึงยอดรวมที่ต้องจ่ายจาก payment_list ของ RentBill (document_type = 1)
        $this->loadMissing('payment_list', 'receipt.payment_list');

        $billAmount = $this->payment_list->where('discount', 0)->sum('price')
                    - $this->payment_list->where('discount', 1)->sum('price');

        // รวมยอดที่ตัดยอดค้างแล้วจาก receipt (แบ่งจ่าย: ส่วนลดในใบเสร็จไม่นับเป็นยอดค้าง — ดู Receipt::settled_amount)
        $paidAmount = $this->receipt->sum(function ($receipt) {
            return $receipt->settled_amount;
        });

        return $billAmount - $paidAmount;
    }
    public function getTotalELEAmountAttribute()
    {
        return $this->payment_list
                ->where('discount', 0)
                ->filter(function($item) {
                    return str_contains($item->title, 'ค่าไฟ');
                })
                ->sum('price');
    }
    public function getTotalWaterAmountAttribute()
    {
        return $this->payment_list
                ->where('discount', 0)
                ->filter(function($item) {
                    return str_contains($item->title, 'ค่าน้ำ');
                })
                ->sum('price');
    }
    // บิลเงินประกัน (ref_type_id = 6) ของสัญญานี้ทั้งหมด — 1 สัญญามีได้หลายใบ เรียงใบเก่าไปใหม่
    public static function depositBills($contract_id)
    {
        return self::with('payment_list')
                    ->where('ref_type_id', 6)
                    ->where('ref_contract_id', $contract_id)
                    ->orderBy('id', 'ASC')
                    ->get();
    }

    // รวมบิลเงินประกันทุกใบให้เสมือนเป็นใบเดียว (ใช้กับ PDF/ใบเสร็จ ที่ออกแบบไว้รองรับบิลใบเดียว)
    // หัวบิลใช้ของใบแรก ส่วนรายการ/ยอดรวมเป็นของทุกใบรวมกัน
    public static function mergedDepositBill($contract_id)
    {
        $bills = self::depositBills($contract_id);

        if($bills->isEmpty()){
            return null;
        }

        $payment_list = $bills->flatMap(function ($bill) {
            return $bill->payment_list;
        })->values();

        $merged = $bills->first();
        $merged->setRelation('payment_list', $payment_list);
        $merged->setRelation('payment_not_discount', $payment_list->where('discount', 0)->values());

        return $merged;
    }

    public function previousMeter()
    {
        return $this->hasOne(Meter::class, 'ref_room_id', 'ref_room_id')
            ->where(function ($q) {
                $prevMonth = $this->month - 1;
                $prevYear = $this->year;

                if ($prevMonth <= 0) {
                    $prevMonth = 12;
                    $prevYear--;
                }

                $q->where('month', $prevMonth)
                ->where('year', $prevYear);
            });
    }
}
