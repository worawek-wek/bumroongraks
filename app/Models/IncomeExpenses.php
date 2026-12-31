<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IncomeExpenses extends Model
{
    // use HasFactory;
    protected $fillable = [
        'name',
    ];

    public $timestamps = true;
    protected $primaryKey = 'id';
    protected $table = 'income_expenses';

    // หมวดหมู่อัตโนมัติ (แบบ Horga): แถวที่ผูกใบเสร็จของระบบ (ประเภท 1-7) → ใส่หมวดระบบตามประเภทใบเสร็จทุกครั้งที่บันทึก
    //   โค้ดบันทึกรายรับ-รายจ่ายมี ~25 จุด (ใส่ 0 บ้าง 1 บ้าง) → ตัดสินที่นี่จุดเดียว ไม่ต้องไล่แก้ทุก controller
    //   แถวจากฟอร์มเพิ่มรายรับ/รายจ่าย (ใบเสร็จประเภท 0) / ใบเสร็จล่วงหน้า (8) → ใช้หมวดที่ผู้ใช้เลือก ไม่แตะ
    protected static function booted()
    {
        static::saving(function (IncomeExpenses $row) {
            if (!$row->ref_receipt_id) {
                return;
            }
            $key = self::systemCategoryKeyFor(Receipt::find($row->ref_receipt_id));
            $id = $key ? Category::systemId($key) : null;
            if (!$id && $key === Category::SYS_MOVE_IN) {
                $id = Category::systemId(Category::SYS_BILL); // ยังไม่ได้รัน SQL หมวดย้ายเข้า → ใช้หมวดจ่ายบิลไปก่อน
            }
            if ($id) {
                $row->ref_category_id = $id;
            }
        });
    }

    // คีย์หมวดระบบของใบเสร็จ (null = ไม่ใช่ใบเสร็จของระบบ)
    //   ref_type_id: 1 ค่าเช่า, 2 ประกัน, 3 จอง (รวมใบคืนค่าจอง), 4-7 ย้ายออก/หนี้สูญ/คืนประกัน/ย้ายออกสรุป
    //   รายวัน = occupancy.booking_type 1 หรือเลขใบเสร็จ RCD (ใบเสร็จรายวัน)
    public static function systemCategoryKeyFor($receipt): ?string
    {
        if (!$receipt) {
            return null;
        }
        $type = (int) $receipt->ref_type_id;
        $daily = str_starts_with((string) $receipt->receipt_number, 'RCD')
            || (int) optional(Occupancy::find($receipt->ref_occupancy_id))->booking_type === 1;

        if ($type === 1) {
            if ($daily) return Category::SYS_RESERVE_DAY;
            return self::isMoveInBill($receipt) ? Category::SYS_MOVE_IN : Category::SYS_BILL;
        }
        if ($type === 2) return Category::SYS_DEPOSIT;
        if ($type === 3) return $daily ? Category::SYS_RESERVE_DAY : Category::SYS_RESERVE_MONTH;
        if ($type >= 4 && $type <= 7) return Category::SYS_MOVE_OUT;
        if ($type === 8) return Category::SYS_ADVANCE;   // ใบเสร็จรับเงินล่วงหน้า → ค่าห้องพัก
        return null;
    }

    // ใบเสร็จนี้ชำระบิลแรกเข้าหรือไม่ = บิลค่าเช่า (ประเภท 1) ใบแรกของการเข้าพักนั้น
    public static function isMoveInBill($receipt): bool
    {
        $bill = $receipt->ref_rent_bill_id ? RentBill::find($receipt->ref_rent_bill_id) : null;
        if (!$bill || !$bill->ref_occupancy_id) {
            return false;
        }
        $firstId = RentBill::where('ref_occupancy_id', $bill->ref_occupancy_id)->where('ref_type_id', 1)->min('id');
        return (int) $firstId === (int) $bill->id;
    }

    // ช่องทางการชำระเงินมาตรฐาน (ตรงกับ receipts.payment_channel)
    const PAYMENT_CHANNELS = [
        1 => 'เงินสด', 2 => 'โอนเงิน', 3 => 'บัตรเครดิต',
        4 => 'Agoda', 5 => 'Expedia', 6 => 'Airbnb', 7 => 'หักจากเงินประกัน',
    ];

    // มีคอลัมน์ ref_occupancy_id แล้วหรือยัง (database/sql/income_expense_occupancy.sql — server ต้องรันเอง)
    //   กันหน้าพังก่อนรัน ALTER ; cache ต่อ request
    public static function hasOccupancyColumn()
    {
        static $has = null;
        if ($has === null) {
            $has = \Illuminate\Support\Facades\Schema::hasColumn('income_expenses', 'ref_occupancy_id');
        }
        return $has;
    }

    // ค่าเอ็นเตอร์เทน (รายจ่ายของห้อง) ของการจอง/เข้าพักนี้ — บันทึกจากฟอร์มจองรายวัน/เข้าพักรายวัน
    public static function entertainOf($occupancy_id)
    {
        if (!$occupancy_id || !self::hasOccupancyColumn()) {
            return collect();
        }
        return self::with(['receipt.user', 'receipt.bank', 'receipt_payment_list', 'user'])
                    ->where('ref_occupancy_id', $occupancy_id)
                    ->where('type', 2)
                    ->orderBy('id', 'ASC')
                    ->get();
    }

    // ใบเสร็จของแถวนี้ถูกยกเลิกแล้วหรือไม่ (ref_status_id = 0) — เช็ค receipt ก่อน เพราะ null == 0 เป็น true ใน PHP
    public static function isCancelled($row): bool
    {
        return $row->receipt && (string) $row->receipt->ref_status_id === '0';
    }

    // แก้ไข "ใบเสร็จย้ายออก" (receipt ref_type 4) จากหน้ารายรับ-รายจ่ายได้ไหม — null = ได้ / ข้อความ = เหตุผลที่แก้ไม่ได้
    //   แก้ได้เฉพาะบิลที่ชำระครั้งเดียวเต็มจำนวน (แบ่งจ่ายหลายใบ = ยอดแต่ละใบผูกกับเงินที่รับจริง แก้ทั้งบิลไม่ได้)
    public static function moveOutEditBlocker($row): ?string
    {
        $receipt = $row->receipt;
        if (!$receipt || (int) $receipt->ref_type_id !== 4) {
            return 'รายการนี้ไม่ใช่ใบเสร็จย้ายออก';
        }
        if ((string) $receipt->ref_status_id === '0') {
            return 'ใบเสร็จนี้ถูกยกเลิกแล้ว';
        }
        $invoice = RentBill::find($receipt->ref_rent_bill_id);
        if (!$invoice || (int) $invoice->ref_type_id !== 4) {
            return 'ไม่พบบิลย้ายออกของใบเสร็จนี้';
        }
        if ((int) $receipt->payment_format === 2
            || Receipt::where('ref_rent_bill_id', $invoice->id)->where('ref_status_id', '!=', 0)->count() > 1) {
            return 'บิลนี้แบ่งจ่ายหลายครั้ง แก้ไขใบเสร็จไม่ได้';
        }
        return null;
    }

    // ยอดเงินที่แสดงต่อแถว (ตาราง / Excel / ใบสรุป PDF ใช้ตัวเดียวกัน) — รายรับเป็นบวก รายจ่ายติดลบ
    //   ใบที่ยกเลิก = 0 แบบ Horga → ผลรวมในตารางเท่ากับยอดสรุปด้านบนเสมอ (totalsOf ไม่นับใบยกเลิก)
    //   ยอดในใบเสร็จติดลบได้ (ใบย้ายออกที่เก็บเงินผู้เช่าเพิ่ม) จึงยึดเครื่องหมายตาม type อย่างเดียว
    public static function displayAmountOf($row): float
    {
        if (self::isCancelled($row)) {
            return 0.0;
        }
        if ((int) $row->type === 2) {
            return -abs((float) $row->amount);
        }
        return abs((float) ($row->receipt->total_amount ?? $row->total_amount));
    }

    // ช่องทางการชำระเงินของแถวรายรับ-รายจ่าย
    //   ใช้ของใบเสร็จก่อน — แถวที่สร้างจากการรับชำระบิล (BillController/RoomController) ไม่ได้เก็บ payment_channel ที่ตัวเอง (= 0)
    //   ใบเสร็จเก่าจากฟอร์มเพิ่มรายรับ/รายจ่ายเคยฮาร์ดโค้ด 0 → ถอยไปใช้ค่าของแถวนี้
    public static function paymentChannelOf($row)
    {
        $receipt_channel = (int) optional($row->receipt)->payment_channel;
        return $receipt_channel > 0 ? $receipt_channel : (int) $row->payment_channel;
    }

    // หัวบิลของแถวรายรับ-รายจ่าย
    //   แถวเก่าที่บันทึกจาก rooms.renter_* (ไม่มีคอลัมน์นี้ → NULL) ถอยไปใช้ผู้เช่าของใบเสร็จ
    //   branch เคยฮาร์ดโค้ด 0 → ไม่แสดง
    public static function billHeadOf($row)
    {
        $renter = optional($row->receipt)->renter;
        return [
            'name' => $row->name ?: optional($renter)->fullName(),
            'address' => $row->address ?: optional($renter)->fullThaiAddress(),
            'branch' => $row->branch ? $row->branch : '',
            'id_card_number' => $row->id_card_number ?: optional($renter)->id_card_number,
            'phone' => $row->phone ?: optional($renter)->phone,
        ];
    }

    // URL รูปสลิป/หลักฐานการชำระของแถวนี้ (null = ไม่มี หรือไฟล์หายไปแล้ว)
    //   สลิปโอนเงิน/บัตรเครดิต เก็บที่ใบเสร็จ (upload/receipt) — รายจ่ายเก่าเก็บหลักฐานไว้ที่ proof_of_payment (upload/expenses)
    public static function slipUrlOf($row)
    {
        $slip = optional($row->receipt)->evidence_of_money_transfer;
        if ($slip && file_exists(public_path('upload/receipt/'.$slip))) {
            return url('upload/receipt/'.$slip);
        }
        if ($row->proof_of_payment && file_exists(public_path('upload/expenses/'.$row->proof_of_payment))) {
            return url('upload/expenses/'.$row->proof_of_payment);
        }
        return null;
    }

    public function category()
    {
        return $this->hasOne('App\Models\Category', 'id', 'ref_category_id');
    }
    public function user()
    {
        return $this->hasOne('App\Models\User', 'id', 'ref_user_id');
    }
    public function room()
    {
        return $this->hasOne('App\Models\Room', 'id', 'ref_room_id')->withTrashed(); // รวมห้องที่ถูกลบ (soft delete) เพื่อให้ประวัติยังแสดงชื่อห้อง
    }
    public function branch()
    {
        return $this->hasOne('App\Models\Branch', 'id', 'ref_branch_id');
    }
    public function receipt()
    {
        return $this->hasOne('App\Models\Receipt', 'id', 'ref_receipt_id');
    }
    public function payment_list()
    {
        return $this->hasMany('App\Models\IncomeList', 'ref_payment_id', 'id');
    }
    // ความสัมพันธ์ใหม่ (จาก ref_payment_id => ref_receipt_id)
    public function receipt_payment_list()
    {
        return $this->hasMany('App\Models\PaymentList', 'ref_payment_id', 'ref_receipt_id')->where('document_type', 2);
    }
    // ✅ ใช้ตัวนี้เป็นค่า default
    public function getTotalAmountAttribute()
    {
        $lists = $this->payment_list;

        $total = $lists->where('discount', 0)->sum('price');
        $discount = $lists->where('discount', 1)->sum('price');

        return $total - $discount;
    }

    // ✅ หากคุณยังอยากดึงยอดรวมจาก payment_list แบบเก่า
    public function getTotalFromPaymentList()
    {
        $lists = $this->receipt_payment_list;

        $total = $lists->where('discount', 0)->sum('price');
        $discount = $lists->where('discount', 1)->sum('price');

        return $total - $discount;
    }
    public function getTotalFromPaymentListAttribute()
{
    $lists = $this->receipt_payment_list;

    $total = $lists->where('discount', 0)->sum('price');
    $discount = $lists->where('discount', 1)->sum('price');

    return $total - $discount;
}
}
