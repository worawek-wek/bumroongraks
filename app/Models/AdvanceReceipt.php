<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AdvanceReceipt extends Model
{
    // use HasFactory;
    protected $fillable = [
        'title',
    ];

    public $timestamps = true;
    protected $primaryKey = 'id';
    protected $table = 'advance_receipts';

    // ชื่อแถวส่วนลดในบิลค่าเช่า (payment_lists document_type 1, discount 1) ที่หักจากเงินล่วงหน้า
    const DEDUCT_TITLE = 'หักจากยอดชำระเงินล่วงหน้า';

    public function room()
    {
        return $this->hasOne('App\Models\Room', 'id', 'ref_room_id')->withTrashed(); // รวมห้องที่ถูกลบ (soft delete) เพื่อให้ประวัติยังแสดงชื่อห้อง
    }
    public function receipt()
    {
        return $this->hasOne(Receipt::class, 'id', 'ref_receipt_id');
    }

    /**
     * แถว "หักจากยอดชำระเงินล่วงหน้า" ในบิลของ occupancy นี้ (บิลที่ไม่ถูกยกเลิก)
     * $onlyLocked = true → เฉพาะบิลที่ใช้เงินไปแล้วจริง (ชำระแล้ว / หนี้สูญ / มีใบเสร็จอยู่) ห้ามถอนออก
     */
    public static function deductionQuery($occupancy_id, $onlyLocked = false)
    {
        $bills = RentBill::where('ref_occupancy_id', $occupancy_id)->where('ref_status_id', '!=', 0);
        if ($onlyLocked) {
            $bills->where(function ($q) {
                $q->whereIn('ref_status_id', [4, 5])
                  ->orWhereHas('receipt', function ($r) { $r->where('ref_status_id', '!=', 0); });
            });
        }
        return PaymentList::where('document_type', 1)
                    ->where('title', self::DEDUCT_TITLE)
                    ->whereIn('ref_payment_id', $bills->select('id'));
    }

    /**
     * จับคู่แถวหักในบิล ↔ เงินล่วงหน้าที่ยังใช้งาน
     * - แถวเก่าสุดก่อน (เวลา = updated_at ?? created_at), ใช้เงินก้อนเก่าสุดก่อน (FIFO)
     * - แถวหนึ่งใช้ได้เฉพาะเงินล่วงหน้าที่รับ "ก่อนหรือพร้อม" เวลาของแถว
     *   → ยอดที่หักเกินในบิลเก่า (บั๊กเดิม) จะไม่ไปกินเงินล่วงหน้าก้อนที่รับทีหลัง
     * คืน ['left' => [adv_id => ยอดคงเหลือ], 'used_locked' => [adv_id => ยอดที่ใช้กับบิลชำระแล้ว], 'over' => [row_id => ยอดที่ไม่มีเงินรองรับ]]
     */
    public static function allocate($occupancy_id, $exclude_bill_id = null)
    {
        $advs = self::where('ref_occupancy_id', $occupancy_id)->where('ref_status_id', 1)->orderBy('created_at')->orderBy('id')->get();
        $left = [];
        $used_locked = [];
        foreach ($advs as $a) { $left[$a->id] = (float) $a->amount; $used_locked[$a->id] = 0; }

        $locked_ids = self::deductionQuery($occupancy_id, true)->pluck('id')->flip();
        // แถวหักในบิลที่ชำระครบแล้ว (5 = ชำระเงิน, 4 = หนี้สูญ) — ใช้แสดง "ยอดคงเหลือ" ในหน้ารับชำระเงินล่วงหน้า
        $paid_ids = PaymentList::where('document_type', 1)->where('title', self::DEDUCT_TITLE)
                    ->whereIn('ref_payment_id', RentBill::where('ref_occupancy_id', $occupancy_id)->whereIn('ref_status_id', [4, 5])->select('id'))
                    ->pluck('id')->flip();
        $used_paid = [];
        foreach ($advs as $a) { $used_paid[$a->id] = 0; }
        $rows = self::deductionQuery($occupancy_id)
                    ->when($exclude_bill_id, function ($q) use ($exclude_bill_id) { $q->where('ref_payment_id', '!=', $exclude_bill_id); })
                    ->get(['id', 'price', 'created_at', 'updated_at'])
                    ->sortBy(function ($r) { return [(string) ($r->updated_at ?? $r->created_at), $r->id]; });

        $over = [];
        foreach ($rows as $r) {
            $need = (float) $r->price;
            $t = $r->updated_at ?? $r->created_at;
            foreach ($advs as $a) {
                if ($need <= 0) break;
                if ($t && $a->created_at && $a->created_at->gt($t)) continue; // รับเงินหลังแถวนี้ → ใช้ไม่ได้
                $take = min($need, $left[$a->id]);
                if ($take <= 0) continue;
                $left[$a->id] -= $take;
                $need -= $take;
                if ($locked_ids->has($r->id)) $used_locked[$a->id] += $take;
                if ($paid_ids->has($r->id)) $used_paid[$a->id] += $take;
            }
            if ($need > 0.009) $over[$r->id] = round($need, 2);
        }
        return ['left' => $left, 'used_locked' => $used_locked, 'used_paid' => $used_paid, 'over' => $over, 'locked_ids' => $locked_ids];
    }

    /**
     * ยอดคงเหลือสำหรับแสดงผล = ยอดรับ − ยอดที่ใช้กับบิลที่ชำระครบแล้วเท่านั้น
     * (บิลที่ยังไม่ชำระ/ชำระยังไม่ครบ ยังไม่ตัดยอด — ต่างจาก balance ที่กันยอดไว้ตั้งแต่ออกบิล เพื่อไม่ให้หักซ้ำ)
     * คืน [adv_id => ยอดคงเหลือ]
     */
    public static function paidBalances($occupancy_id)
    {
        $advs = self::where('ref_occupancy_id', $occupancy_id)->where('ref_status_id', 1)->pluck('amount', 'id');
        $used = self::allocate($occupancy_id)['used_paid'];
        $out = [];
        foreach ($advs as $id => $amount) {
            $out[$id] = round(max((float) $amount - ($used[$id] ?? 0), 0), 2);
        }
        return $out;
    }

    // ยอดเงินล่วงหน้าที่ยังหักได้ ถ้าไม่นับแถวหักของบิลใบนี้ (ใช้คำนวณยอดหักของบิลใบนี้ใหม่)
    public static function availableExcludingBill($occupancy_id, $bill_id)
    {
        return round(array_sum(self::allocate($occupancy_id, $bill_id)['left']), 2);
    }

    /**
     * คำนวณยอดคงเหลือใหม่จากแถวหักในบิลจริง (allocate) แล้วบันทึก balance
     * ยอดคงเหลือ = ยอดรับ − ยอดที่ถูกหักไว้ในบิล (รวมบิลที่ยังไม่ชำระ = กันยอดไว้แล้ว)
     * คืนค่า = ยอดคงเหลือรวมที่ยังนำไปหักบิลได้
     */
    public static function recalc($occupancy_id)
    {
        if (!$occupancy_id) return 0;

        self::trimExcess($occupancy_id);

        $left = self::allocate($occupancy_id)['left'];
        foreach (self::whereIn('id', array_keys($left))->get() as $adv) {
            $balance = round(max($left[$adv->id], 0), 2);
            if (round((float) $adv->balance, 2) != $balance) {
                $adv->balance = $balance;
                $adv->save();
            }
        }
        return round(array_sum($left), 2);
    }

    /**
     * แถวหักในบิลที่ยังไม่ชำระ แต่ไม่มีเงินล่วงหน้ารองรับ (ข้อมูลจากโค้ดเดิมที่หักค่าเช่าเต็มทุกบิล / เงินถูกยกเลิก)
     * → ลด/ลบเท่าส่วนที่เกิน; บิลที่ชำระแล้วแก้ย้อนหลังไม่ได้
     */
    public static function trimExcess($occupancy_id)
    {
        $alloc = self::allocate($occupancy_id);
        if (empty($alloc['over'])) return;

        foreach (PaymentList::whereIn('id', array_keys($alloc['over']))->get() as $row) {
            if ($alloc['locked_ids']->has($row->id)) continue;
            $left = round((float) $row->price - $alloc['over'][$row->id], 2);
            if ($left <= 0) {
                $row->delete();
            } else {
                $row->price = $left;
                $row->timestamps = false; // คงเวลาเดิมของแถว (ใช้จับคู่กับเงินล่วงหน้า)
                $row->save();
            }
        }
    }

    /**
     * ยอดของรายการนี้ที่ถูกใช้ไปกับบิลที่ชำระแล้ว/มีใบเสร็จ (ถอนคืนไม่ได้) — ใช้เช็คก่อนยกเลิก
     */
    public function lockedUsedAmount()
    {
        return round(self::allocate($this->ref_occupancy_id)['used_locked'][$this->id] ?? 0, 2);
    }
}
