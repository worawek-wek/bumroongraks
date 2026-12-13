<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Receipt extends Model
{
    // use HasFactory;
    protected $fillable = [
        'receipt_number',
    ];

    public $timestamps = true;
    protected $primaryKey = 'id';
    protected $table = 'receipts';

    // ===== เลขที่ใบเสร็จ: ตัวย่อนำหน้าตามประเภท + ปีเดือน (YYYYMM) + ลำดับ 6 หลัก (นับแยกตามตัวย่อ รีเซ็ตทุกเดือน) =====
    //   RC  = ใบเสร็จห้องพักรายเดือน     RCD = ใบเสร็จห้องพักรายวัน
    //   RB  = ใบเสร็จค่ามัดจำจองห้องพัก   RI  = ใบเสร็จแรกเข้า (รายเดือน)
    //   RD  = ใบเสร็จเงินประกัน          RA  = รายได้อื่น ๆ (รายรับ-รายจ่าย / ค่าน้ำไฟ / ชำระล่วงหน้า ฯลฯ)
    //   RO  = ใบเสร็จย้ายออก (ย้ายออก / สรุปย้ายออก / คืนเงินประกัน / ผู้เช่าหนี)
    //   (ใบแจ้งหนี้ = INV อยู่ที่ rent_bills.invoice_number อยู่แล้ว)
    // ทำใน creating hook ที่เดียว — controller ทุกจุดยังเรียก generateReceiptCode() เดิม แต่ค่าจะถูกแทนที่ตรงนี้
    protected static function booted()
    {
        static::creating(function (Receipt $receipt) {
            $receipt->receipt_number = self::nextReceiptNumber(self::receiptPrefix($receipt));
        });
    }

    public static function receiptPrefix(Receipt $receipt)
    {
        switch ((int) $receipt->ref_type_id) {
            case 1: // ค่าเช่าห้อง
                if (self::bookingTypeOf($receipt) === 1) return 'RCD';
                return (int) $receipt->initial_bill === 1 ? 'RI' : 'RC';
            case 2:
                return 'RD';
            case 3:
                return 'RB';
            case 4: case 5: case 6: case 7:
                return 'RO';
            default: // 0 = รายรับ-รายจ่าย/ค่าน้ำไฟ, 8 = ชำระล่วงหน้า
                return 'RA';
        }
    }

    // booking_type ของใบเสร็จ (1 = รายวัน, 2 = รายเดือน) — หาจาก occupancy ของใบเสร็จ → ของบิล → ของสัญญา
    private static function bookingTypeOf(Receipt $receipt)
    {
        $occupancyId = $receipt->ref_occupancy_id;
        if (!$occupancyId && $receipt->ref_rent_bill_id) {
            $occupancyId = optional(RentBill::find($receipt->ref_rent_bill_id))->ref_occupancy_id;
        }
        if (!$occupancyId && $receipt->ref_contract_id) {
            $occupancyId = optional(Contract::find($receipt->ref_contract_id))->ref_occupancy_id;
        }
        return $occupancyId ? (int) optional(Occupancy::find($occupancyId))->booking_type : 0;
    }

    public static function nextReceiptNumber($prefix)
    {
        $head = $prefix . now()->format('Ym');
        // LIKE 'RC202611%' ไม่ชน 'RCD202611...' เพราะตัวถัดจาก RC ต้องเป็นเลขปี
        $latest = self::where('receipt_number', 'LIKE', $head . '%')
                      ->orderByRaw('LENGTH(receipt_number) DESC, receipt_number DESC')
                      ->value('receipt_number');
        $sequence = $latest ? ((int) substr($latest, -6)) + 1 : 1;
        return $head . str_pad($sequence, 6, '0', STR_PAD_LEFT);
    }
    
    public function renter()
    {
        return $this->hasOne('App\Models\Renter', 'id', 'ref_renter_id');
    }

    // ===== หัวบิลของใบเสร็จ (แก้ได้ด้วยปุ่ม "แก้ไขหัวบิล" — BillHeadController / partials.bill-head) =====
    //   ค่าที่แก้เก็บใน receipts.bill_head_name/address/id_card_number/branch/phone
    //   ช่องที่ว่าง → ใช้หัวบิลของใบแจ้งหนี้ (ถ้ามี — รวมที่แก้ไว้ที่ใบแจ้งหนี้) → ไม่งั้นข้อมูลผู้เช่าของใบเสร็จ
    public function billHeadDefault()
    {
        $invoice = $this->ref_rent_bill_id ? $this->invoice : null;
        if ($invoice) {
            $head = $invoice->billHead();
            if ($head['name'] !== '' || !$this->renter) {
                return $head;
            }
        }
        $renter = $this->renter;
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
            'name' => $pick($this->bill_head_name, $default['name']),
            'address' => $pick($this->bill_head_address, $default['address']),
            'id_card_number' => $pick($this->bill_head_id_card_number, $default['id_card_number']),
            'phone' => $pick($this->bill_head_phone, $default['phone']),
            'branch' => $pick($this->bill_head_branch, $default['branch']),
        ];
    }
    public function status()
    {
        return $this->hasOne('App\Models\StatusRentBill', 'id', 'ref_status_id');
    }
    public function occupancy()
    {
        return $this->hasOne('App\Models\Occupancy', 'id', 'ref_occupancy_id');
    }
    public function bank()
    {
        return $this->hasOne('App\Models\Bank', 'id', 'ref_bank_id');
    }
    public function invoice()
    {
        return $this->hasOne('App\Models\RentBill', 'id', 'ref_rent_bill_id');
    }
    public function receipt_rent_bill_move_out() // บิลย้ายออก
    {
        return $this->hasOne(Receipt::class, 'ref_contract_id', 'ref_contract_id')->where('ref_type_id', 1)->where('paid_on_checkout', 1);
    }
    public function receipt_move_out() // บิลย้ายออก
    {
        return $this->hasOne(Receipt::class, 'ref_contract_id', 'ref_contract_id')->where('ref_type_id', 4);
    }
    public function receipt_bad_debt() // บิลหนี้สูญ
    {
        return $this->hasOne(Receipt::class, 'ref_contract_id', 'ref_contract_id')->where('ref_type_id', 5);
    }
    public function deposit_move_out() // บิลคืนเงินประกิน
    {
        return $this->hasOne(Receipt::class, 'ref_contract_id', 'ref_contract_id')->where('ref_type_id', 6);
    }

    // สถานะในรายงานเงินประกัน: ย้ายออก (มีใบคืนประกัน) / แจ้งย้ายออก (คอลัมน์ move_out_notice จาก Controller::depositNoticeSql) / เช่าอยู่
    const DEPOSIT_STATUS = [
        'renting' => ['label' => 'เช่าอยู่',     'class' => 'primary', 'icon' => 'ti-user'],
        'notice'  => ['label' => 'แจ้งย้ายออก', 'class' => 'warning', 'icon' => 'ti-bell'],
        'moved'   => ['label' => 'ย้ายออก',     'class' => 'danger',  'icon' => 'ti-logout'],
    ];
    public function getDepositStatusAttribute()
    {
        if ($this->deposit_move_out) {
            return 'moved';
        }
        return !empty($this->move_out_notice) ? 'notice' : 'renting';
    }
    public function room()
    {
        return $this->hasOne('App\Models\Room', 'id', 'ref_room_id')->withTrashed(); // รวมห้องที่ถูกลบ (soft delete) เพื่อให้ประวัติยังแสดงชื่อห้อง
    }
    public function user()
    {
        return $this->hasOne('App\Models\User', 'id', 'ref_user_id');
    }
    public function user_cancel()
    {
        return $this->hasOne('App\Models\User', 'id', 'ref_user_cancel_id');
    }
    public function payment_list()
    {
        return $this->hasMany('App\Models\PaymentList', 'ref_payment_id', 'id')->where('document_type', 2);
    }
    public function payment_list_fine()
    {
        return $this->hasMany('App\Models\PaymentList', 'ref_payment_id', 'id')->where('fine', 5)->where('document_type', 2); // จริง ๆ ต้อง fine = 1
    }
    public function payment_list_not_fine()
    {
        return $this->hasMany('App\Models\PaymentList', 'ref_payment_id', 'id')->where('fine', 0)->where('document_type', 2);
    }
    public function payment_rent_room()
    {
        return $this->hasOne('App\Models\PaymentList', 'ref_payment_id', 'id')
            ->where('document_type', 2)
            ->where('discount', 0)
            ->where('paid', 0)
            ->where(function ($q) {
                $q->where('title', 'like', '%ค่าเช่าห้อง (Room rate)%')
                ->orWhere('title', 'like', '%ค่าห้อง%');
            });
    }
    public function payment_rent_room_array()
    {
        return $this->hasMany('App\Models\PaymentList', 'ref_payment_id', 'id')
            ->where('document_type', 2)
            ->where('discount', 0)
            ->where('paid', 0)
            ->where(function ($q) {
                $q->where('title', 'like', '%ค่าเช่าห้อง (Room rate)%')
                ->orWhere('title', 'like', '%ค่าห้อง%')
                ->orWhereNotNull('ref_room_rent_item_id'); // รายการค่าเช่าของสาขาที่เก็บแยกแถว
            });
    }
    // ยอดค่าเช่าห้องรวมของใบเสร็จ — ใช้แทน payment_rent_room->price (บิลใหม่ค่าเช่าแยกหลายแถว)
    public function getRentRoomAmountAttribute()
    {
        return (float) $this->payment_rent_room_array->sum('price');
    }
    public function payment_motorcycle_parking_fee()
    {
        return $this->hasOne('App\Models\PaymentList', 'ref_payment_id', 'id')
                    ->where('document_type', 2)
                    ->where('discount', 0)
                    ->where('title', 'like', '%ค่าที่จอดมอเตอร์ไซค์%');
    }
    public function payment_water()
    {
        return $this->hasOne('App\Models\PaymentList', 'ref_payment_id', 'id')
                    ->where('document_type', 2)
                    ->where('discount', 0)
                    ->where('title', 'like', '%ค่าน้ำ%');
    }
    public function payment_car_parking_fee()
    {
        return $this->hasOne('App\Models\PaymentList', 'ref_payment_id', 'id')
                    ->where('document_type', 2)
                    ->where('discount', 0)
                    ->where('title', 'like', '%ค่าที่จอดรถยนต์%');
    }
    public function payment_electricity()
    {
        return $this->hasOne('App\Models\PaymentList', 'ref_payment_id', 'id')
                    ->where('document_type', 2)
                    ->where('discount', 0)
                    ->where('title', 'like', '%ค่าไฟฟ้า%');
    }
    public function payment_discount_array()
    {
        return $this->hasMany('App\Models\PaymentList', 'ref_payment_id', 'id')
                    ->where('document_type', 2)
                    ->where('discount', 1)
                    ->where('paid', 0);
    }
    // ยอดยึดเงินประกันรวม (สำหรับรายงานเงินประกัน)
    // = รายการ "ยึดเงินประกัน" ในใบเสร็จย้ายออก (type 4) + ยอดผู้เช่าหนี้ (บิลหนี้สูญ type 5)
    public function getDepositSeizedAttribute()
    {
        $fromMoveOut = $this->receipt_move_out
            ? $this->receipt_move_out->payment_list->where('title', 'ยึดเงินประกัน')->sum('price')
            : 0;
        $fromBadDebt = $this->receipt_bad_debt ? max(0, $this->receipt_bad_debt->total_amount) : 0;
        return $fromMoveOut + $fromBadDebt;
    }
    public function getPaymentDiscountTotalAmountAttribute()
    {
        $lists = $this->payment_discount_array; // relation ที่คุณมีอยู่แล้ว

        if ($lists->isEmpty()) {
            return 0;
        }

        $total = $lists->where('discount', 0)->sum('price');
        $discount = $lists->where('discount', 1)->sum('price');

        return $total - $discount;
    }
    public function payment_other_array()
    {
        return $this->hasMany('App\Models\PaymentList', 'ref_payment_id', 'id')
                    ->where('document_type', 2)
                    ->where('discount', 0)
                    ->where('paid', 0)
                    ->where(function ($query) {
                        $query->whereNull('ref_room_rent_item_id') // รายการค่าเช่าของสาขา นับเป็นค่าเช่าห้อง
                                ->where('title', 'NOT LIKE', '%ค่าเช่าห้อง (Room rate)%')
                                ->where('title', 'NOT LIKE', '%ค่าน้ำ%')
                                ->where('title', 'NOT LIKE', '%ค่าไฟฟ้า%')
                                ->where('title', 'NOT LIKE', '%ค่าที่จอดรถยนต์%');
                    });
    }
    public function getPaymentOtherTotalAmountAttribute()
    {
        $lists = $this->payment_other_array; // relation ที่คุณมีอยู่แล้ว

        if ($lists->isEmpty()) {
            return 0;
        }

        $total = $lists->where('discount', 0)->sum('price');
        $discount = $lists->where('discount', 1)->sum('price');

        return $total - $discount;
    }
    // ===== ภาษีมูลค่าเพิ่ม (ใบเสร็จรับเงิน/ใบกำกับภาษี + รายงานใบกำกับภาษี — กติกาเดียวกัน) =====
    //   ราคาในใบเสร็จรวม VAT แล้ว -> ถอด VAT 7% (ราคา / 1.07)
    //   รายการไหนคิด VAT = ตั้งค่าแยกตามสาขา (VatItem — ตั้งค่าบิล > รายการที่คิด VAT) แยก รายเดือน / รายวัน
    //   ค่าเริ่มต้น: รายเดือน ค่าเช่าห้อง + ส่วนลด = ยกเว้นภาษี / รายวัน คิดทุกรายการ
    //   $is_vat = false (สาขาไม่ได้จด VAT) -> ทุกรายการยกเว้น, VAT = 0
    // คืน ['exempt' => ยกเว้นภาษี, 'taxable' => มูลค่าก่อน VAT ของส่วนที่มีภาษี, 'value' => exempt + taxable, 'vat', 'total']
    public function taxAmounts($is_vat = true)
    {
        $booking_type = $this->bookingTypeForTax();
        $branch_id = $this->branchIdForTax();

        $exempt = 0; $taxable = 0; $total = 0;
        foreach ($this->payment_list as $pl) {
            $price = $pl->discount == 1 ? 0 - $pl->price : $pl->price;
            $total += $price;
            if (!$is_vat || !VatItem::isVat($pl, $branch_id, $booking_type)) {
                $exempt += $price;
            } else {
                $taxable += $price / 1.07;
            }
        }
        $exempt = round($exempt, 2);
        $taxable = round($taxable, 2);
        $total = round($total, 2);
        $vat = round($total - $exempt - $taxable, 2); // VAT = ส่วนต่าง -> มูลค่า + VAT เท่ากับยอดรับเงินพอดี (ไม่เพี้ยน 0.01)
        return ['exempt' => $exempt, 'taxable' => $taxable, 'value' => round($exempt + $taxable, 2), 'vat' => $vat, 'total' => $total];
    }

    // ชื่อไฟล์สลิปทุกรูปของใบเสร็จ (upload/receipt) — evidence_files (JSON, หลายรูป) ถอยไป evidence_of_money_transfer (รูปเดียวแบบเดิม)
    //   คอลัมน์ evidence_files: database/sql/receipt_evidence_files.sql
    public function getEvidenceListAttribute(): array
    {
        $files = json_decode((string) ($this->attributes['evidence_files'] ?? ''), true);
        if (is_array($files) && $files) {
            return array_values(array_filter($files, 'is_string'));
        }
        $one = (string) ($this->attributes['evidence_of_money_transfer'] ?? '');
        return $one !== '' ? [$one] : [];
    }

    // ตั้งสลิปจากรายชื่อไฟล์ (รูปแรก = evidence_of_money_transfer, หลายรูป = evidence_files)
    public function setEvidenceNames(array $names): void
    {
        $names = array_values(array_filter($names));
        $this->evidence_of_money_transfer = $names[0] ?? '';
        if (\Illuminate\Support\Facades\Schema::hasColumn('receipts', 'evidence_files')) {
            $this->evidence_files = count($names) > 1 ? json_encode($names, JSON_UNESCAPED_UNICODE) : null;
        }
    }

    // 2 = รายเดือน / 1 = รายวัน (อ้างจากการเข้าพักของใบแจ้งหนี้ ถอยไปของใบเสร็จ)
    public function bookingTypeForTax()
    {
        return optional(optional($this->invoice)->occupancy)->booking_type ?? optional($this->occupancy)->booking_type;
    }

    // สาขาของใบเสร็จ (ห้อง → ชั้น → อาคาร) ถอยไปสาขาที่เลือกอยู่
    public function branchIdForTax()
    {
        return optional(optional(optional($this->room)->floor)->building)->ref_branch_id ?: session('branch_id');
    }

    // รายการนี้ของใบเสร็จคิด VAT ไหม (ใช้แสดงต่อแถวในรายงานใบกำกับภาษี — กติกาเดียวกับ taxAmounts)
    public function lineIsVat(PaymentList $pl, $is_vat = true): bool
    {
        return $is_vat && VatItem::isVat($pl, $this->branchIdForTax(), $this->bookingTypeForTax());
    }

    // ใบเสร็จนี้ออกเป็น "ใบเสร็จรับเงิน/ใบกำกับภาษี" ไหม — สาขาจด VAT + ใบเสร็จบิลค่าเช่า (ref_type_id 1 = ชุดเดียวกับรายงานใบกำกับภาษี)
    //   ใบเสร็จเงินประกัน / ค่าจอง / ย้ายออก ฯลฯ ยังเป็นใบเสร็จรับเงินธรรมดา
    public function isTaxInvoice($setting_bill = null)
    {
        $setting_bill = $setting_bill ?: Setting_bill::forBranch();
        return $setting_bill->isVatRegistered() && (int) $this->ref_type_id === 1 && (int) $this->ref_status_id !== 0;
    }

    public function getTotalAmountAttribute()
    {

        $lists = $this->payment_list; // ใช้ attribute ที่ถูกโหลดแล้ว

        $total = $lists->where('discount', 0)->sum('price');
        $discount = $lists->where('discount', 1)->sum('price');

        return $total - $discount;
    }
    /**
     * ยอดที่ใบเสร็จนี้ "ตัดยอดค้าง" ของใบแจ้งหนี้
     * - จ่ายเต็มจำนวน (payment_format 1): คัดลอกทุกแถวของบิล (รวมส่วนลดของบิล) → ใช้ยอดสุทธิ total_amount
     * - แบ่งจ่าย (payment_format 2): ส่วนลดที่ใส่ในใบเสร็จคือส่วนลดให้ผู้เช่า ไม่ใช่ยอดค้าง
     *   → ตัดยอดค้างเท่ากับรายการที่ชำระ (แถว discount = 0) ไม่หักส่วนลด
     *   ส่วนลดที่เลือกมาจากใบแจ้งหนี้ถูกบันทึกเป็นแถว discount = 0 ราคาติดลบ (ดู BillController::payment_bill) จึงหักออกเอง
     */
    public function getSettledAmountAttribute()
    {
        if ((int) $this->payment_format === 2) {
            return $this->payment_list->where('discount', 0)->sum('price');
        }
        return $this->total_amount;
    }
    public function getTotalFineAmountAttribute()
    {
        $lists = $this->payment_list_fine; // ใช้ความสัมพันธ์ fine=1

        $total = $lists->where('discount', 0)->sum('price');
        $discount = $lists->where('discount', 1)->sum('price');

        return $total - $discount;
    }
    public function getTotalNotFineAmountAttribute()
    {
        $lists = $this->payment_list_not_fine;

        $total = $lists->where('discount', 0)->sum('price');
        $discount = $lists->where('discount', 1)->sum('price');

        return $total - $discount;
    }
    public function getTotalNotDiscountAmountAttribute()
    {
        return $this->payment_list->where('discount', 0)->sum('price');
    }
}
