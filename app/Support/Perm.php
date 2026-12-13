<?php

namespace App\Support;

use App\Models\PermissionGroupHasUserBranch;
use App\Models\Position;
use App\Models\Receipt;
use Illuminate\Support\Facades\Auth;

/**
 * ตัวกลางเช็คสิทธิ์ (permissions / permission_group_has_user_branchs)
 *   ปิดสิทธิ์ = มีแถว status 0 ของผู้ใช้+สาขาปัจจุบัน ; ไม่มีแถว/status 1 = มีสิทธิ์
 *   เจ้าของสาขา (ตำแหน่ง 1) ผ่านทุกสิทธิ์ — กันเจ้าของปิดสิทธิ์ตัวเองแล้วเข้าหน้าจัดการสิทธิ์ไม่ได้
 *
 * ใช้:  Perm::denied(Perm::BILL_PAY)   /   Perm::allowed(...)   /   Perm::authorize(...) (โยน 403)
 * route: ->middleware('perm:21,59')  (App\Http\Middleware\CheckPermission — ปิดตัวใดตัวหนึ่ง = เข้าไม่ได้)
 */
class Perm
{
    // ---- กลุ่ม 1 การเข้าถึง (เมนู) ----
    const DASHBOARD        = 1;
    const ROOM             = 2;   // ผังห้อง
    const METER            = 3;
    const BILL             = 4;   // บิลค่าเช่า
    const INCOME_EXPENSE   = 15;
    const ANALYSIS         = 16;
    const REPORT           = 17;
    const RENTER           = 18;
    const VEHICLE          = 19;
    const AUDIT            = 20;  // บัญชี
    const SETTING          = 21;  // ตั้งค่าหอพัก (เมนูแม่)
    const USER             = 75;  // บุคลากร (+ จัดการสิทธิ์)
    const EQUIPMENT        = 76;  // อุปกรณ์
    const DUMMY            = 77;  // ห้องดัมมี่
    const ADVANCE_RECEIPT  = 78;  // การชำระเงินล่วงหน้า
    const NOTIFICATE       = 51;  // ดูข้อมูลการแจ้ง (เมนูการแจ้ง)

    // ---- กลุ่ม 2 บิลค่าเช่า ----
    const BILL_VIEW        = 22;
    const BILL_PAY         = 23;
    const BILL_CANCEL_PAY  = 24;
    const BILL_CONFIRM     = 25;
    const BILL_EDIT        = 26;
    const BILL_SEND        = 70;

    // ---- กลุ่ม 4-7 ใบเสร็จ (ยืนยัน/ยกเลิก/แก้ไข) ----
    const MOVE_OUT_PAY     = 30;
    const MOVE_OUT_CANCEL  = 31;
    const MOVE_OUT_EDIT    = 32;
    const DEPOSIT_PAY      = 33;
    const DEPOSIT_CANCEL   = 34;
    const DEPOSIT_EDIT     = 35;
    const MONTH_BOOK_PAY   = 36;
    const MONTH_BOOK_CANCEL= 37;
    const MONTH_BOOK_EDIT  = 38;
    const DAY_BOOK_PAY     = 39;
    const DAY_BOOK_CANCEL  = 40;
    const DAY_BOOK_EDIT    = 41;

    // ---- กลุ่ม 8 จัดการห้องพัก ----
    const CHANGE_ROOM      = 42;
    const BAD_DEBT_MOVE_OUT= 43;
    // ---- กลุ่ม 9-10 การจอง ----
    const DAY_BOOKING_VIEW = 44;
    const MONTH_BOOKING_VIEW = 45;
    // ---- กลุ่ม 11 สัญญาเช่า ----
    const CONTRACT_VIEW    = 46;
    const CONTRACT_EDIT    = 47;
    const CONTRACT_TEXT    = 48;
    // ---- กลุ่ม 12 มิเตอร์ ----
    const METER_WATER      = 49;
    const METER_ELECTRIC   = 50;
    // ---- กลุ่ม 13 การแจ้ง ----
    const NOTIFICATE_EDIT  = 52;  // ปิดงาน (เสร็จสิ้น/ยกเลิก)
    // ---- กลุ่ม 14 รายรับ-รายจ่าย ----
    const INCOME_VIEW      = 53;
    const INCOME_EDIT      = 54;
    const EXPENSE_VIEW     = 55;
    const EXPENSE_EDIT     = 56;
    // ---- กลุ่ม 15 ผู้เช่า ----
    const RENTER_VIEW      = 57;
    const RENTER_EDIT      = 58;
    // ---- กลุ่ม 16 ตั้งค่าหอพัก ----
    const DORM_INFO        = 59;
    const MANAGE_BILL      = 60;
    const RENTAL_CONTRACT  = 61;
    const ROOM_LAYOUT      = 62;
    const WATER_ELECTRIC   = 63;
    const ROOM_RENT        = 64;
    const SERVICE_DISCOUNT = 65;
    const FINE             = 66;
    const BANK             = 67;
    const BLACKLIST        = 68;
    const ASSET            = 79;  // รายการทรัพย์สิน

    // หน้าแรกที่พาไปเมื่อเข้าหน้าที่ไม่มีสิทธิ์ (ตามลำดับเมนู) — [สิทธิ์ที่ต้องมีทั้งหมด, url]
    const LANDINGS = [
        [[1], '/dashboard'],
        [[2], '/room'],
        [[3], '/meter'],
        [[4], '/bill'],
        [[15], '/income-expenses'],
        [[16], '/analysis/monthly-rent'],
        [[17], '/report/view-overview'],
        [[18], '/renter'],
        [[19], '/vehicle'],
        [[75], '/user'],
        [[20], '/audit'],
        [[76], '/setting/equipments'],
        [[51], '/notificate'],
    ];

    private static $cache = [];

    // permission id ที่ถูกปิดของผู้ใช้ในสาขา (cache ต่อ request)
    public static function deniedIds($user = null, $branchId = null): array
    {
        $user = $user ?: Auth::user();
        $branchId = $branchId ?? session('branch_id');
        if (!$user || !$branchId) return [];
        $key = $user->id . ':' . $branchId;
        if (!array_key_exists($key, self::$cache)) {
            self::$cache[$key] = Position::isOwner($user)
                ? []
                : PermissionGroupHasUserBranch::where('ref_user_id', $user->id)
                    ->where('ref_branch_id', $branchId)
                    ->where('status', 0)
                    ->pluck('ref_permission_id')->map(fn ($v) => (int) $v)->all();
        }
        return self::$cache[$key];
    }

    // ถูกปิดตัวใดตัวหนึ่งใน $ids = true
    public static function denied($ids, $user = null): bool
    {
        return (bool) array_intersect(array_map('intval', (array) $ids), self::deniedIds($user));
    }

    public static function allowed($ids, $user = null): bool
    {
        return !self::denied($ids, $user);
    }

    // โยน 403 (AJAX ได้ JSON message — ดู app/Exceptions/Handler + script กลาง inc_js)
    public static function authorize($ids, string $what = ''): void
    {
        if (self::denied($ids)) {
            abort(403, self::message($what));
        }
    }

    public static function message(string $what = ''): string
    {
        return 'คุณไม่มีสิทธิ์' . ($what !== '' ? $what : 'ใช้งานส่วนนี้') . ' กรุณาติดต่อผู้ดูแล';
    }

    public static function clearCache(): void
    {
        self::$cache = [];
    }

    // หน้าแรกที่ผู้ใช้มีสิทธิ์ (null = ไม่มีเลย)
    public static function landingUrl(): ?string
    {
        foreach (self::LANDINGS as [$ids, $url]) {
            if (self::allowed($ids)) return $url;
        }
        return null;
    }

    /**
     * สิทธิ์ของใบเสร็จตามประเภท — $action: pay | cancel | edit
     *   1 ค่าเช่า: รายวัน → จองรายวัน (39-41) ; รายเดือน/แรกเข้า → บิลค่าเช่า (23/24/26)
     *   2 ค่าประกัน (33-35) ; 3 ค่าจอง: รายวัน (39-41) / รายเดือน (36-38) ; 4-7 ย้ายออก (30-32)
     *   0 รายรับ-รายจ่าย / 8 ชำระล่วงหน้า → null (เช็คที่ controller ของตัวเอง)
     */
    public static function receiptPermission(Receipt $receipt, string $action): ?int
    {
        $idx = ['pay' => 0, 'cancel' => 1, 'edit' => 2][$action] ?? 1;
        $type = (int) $receipt->ref_type_id;
        $daily = in_array($type, [1, 3], true) && self::receiptBookingType($receipt) === 1;
        if ($type === 1) {
            return $daily ? [self::DAY_BOOK_PAY, self::DAY_BOOK_CANCEL, self::DAY_BOOK_EDIT][$idx]
                          : [self::BILL_PAY, self::BILL_CANCEL_PAY, self::BILL_EDIT][$idx];
        }
        if ($type === 2) return [self::DEPOSIT_PAY, self::DEPOSIT_CANCEL, self::DEPOSIT_EDIT][$idx];
        if ($type === 3) {
            return $daily ? [self::DAY_BOOK_PAY, self::DAY_BOOK_CANCEL, self::DAY_BOOK_EDIT][$idx]
                          : [self::MONTH_BOOK_PAY, self::MONTH_BOOK_CANCEL, self::MONTH_BOOK_EDIT][$idx];
        }
        if (in_array($type, [4, 5, 6, 7], true)) return [self::MOVE_OUT_PAY, self::MOVE_OUT_CANCEL, self::MOVE_OUT_EDIT][$idx];
        return null;
    }

    // เช็คสิทธิ์ก่อนสร้าง/ยกเลิกใบเสร็จ (ยังไม่มีแถว) — โยน 403 ถ้าไม่มีสิทธิ์
    public static function authorizeReceipt($typeId, $occupancyId = null, $rentBillId = null, $contractId = null, string $action = 'pay'): void
    {
        $r = new Receipt;
        $r->ref_type_id = (int) $typeId;
        $r->ref_occupancy_id = $occupancyId ?: null;
        $r->ref_rent_bill_id = $rentBillId ?: null;
        $r->ref_contract_id = $contractId ?: null;
        if (self::deniedReceipt($r, $action)) {
            abort(403, self::message(['pay' => 'ยืนยันการชำระเงิน', 'cancel' => 'ยกเลิกการชำระเงิน', 'edit' => 'แก้ไขบิล'][$action] ?? ''));
        }
    }

    // ใบเสร็จค่าจอง (ref_type_id = 3) ยกเลิกไม่ได้ — ไม่งั้นการจองค้างอยู่โดยไม่มีใบเสร็จ (หน้าห้องพัง / ยอดค่าจองหาย)
    //   จะยกเลิกต้องไป "ยกเลิกการจอง" (RoomController::delete_reserve → ออกใบคืนเงินค่าจอง) แทน
    //   เช็คเฉพาะใบเสร็จที่มีอยู่จริง ($receipt->exists) — authorizeReceipt(3, ..., 'cancel') ของ delete_reserve ใช้ Receipt เปล่าจึงไม่โดน
    //   + ใบเสร็จย้ายออก (4) / คืนเงินประกัน (6) / สรุปย้ายออก (7) หลังย้ายออกเสร็จแล้ว ยกเลิกไม่ได้
    //     (ย้ายออกจบไปแล้ว ยกเลิกใบเสร็จจะทำให้ยอดย้ายออกเพี้ยน — ใบเสร็จย้ายออกให้ใช้ "แก้ไข" ที่หน้ารายรับ-รายจ่ายแทน)
    public static function isUncancellableReceipt(Receipt $receipt): bool
    {
        if (!$receipt->exists) {
            return false;
        }
        $type = (int) $receipt->ref_type_id;
        // ใบเสร็จค่าจอง: รายเดือน (booking_type 2) ยกเลิกได้ทุกกรณี แม้เข้าพักแล้ว → ยอดมัดจำกลับเป็นค้างชำระ ชำระใหม่ได้
        //               รายวัน ยังล็อกไว้ (ใช้ "ยกเลิกการจอง" ที่หน้าห้อง)
        if ($type === 3) {
            return self::receiptBookingType($receipt) !== 2;
        }
        return in_array($type, [4, 6, 7], true) && self::isMovedOutReceipt($receipt);
    }

    // ใบเสร็จนี้อยู่ในสัญญาที่ "ย้ายออกเสร็จแล้ว" หรือไม่ (มีใบเสร็จสรุปย้ายออก type 7 ที่ไม่ถูกยกเลิก หรือ occupancy สถานะ 4)
    public static function isMovedOutReceipt(Receipt $receipt): bool
    {
        if ((int) $receipt->ref_type_id === 7) {
            return true;
        }
        if ($receipt->ref_contract_id
            && Receipt::where('ref_contract_id', $receipt->ref_contract_id)->where('ref_type_id', 7)->where('ref_status_id', '!=', 0)->exists()) {
            return true;
        }
        $occ = $receipt->ref_occupancy_id
            ?: optional(\App\Models\Contract::find($receipt->ref_contract_id))->ref_occupancy_id;
        return $occ && (int) optional(\App\Models\Occupancy::find($occ))->status === 4;
    }

    const UNCANCELLABLE_MESSAGE = 'ใบเสร็จค่าจองรายวันยกเลิกไม่ได้ หากต้องการยกเลิก ให้ใช้ "ยกเลิกการจอง" ที่หน้าห้องแทน';
    const MOVED_OUT_UNCANCELLABLE_MESSAGE = 'ห้องนี้ย้ายออกเสร็จแล้ว ใบเสร็จย้ายออก / คืนเงินประกัน ยกเลิกไม่ได้ (ใบเสร็จย้ายออกให้ใช้ "แก้ไข" ที่หน้ารายรับ-รายจ่ายแทน)';

    public static function uncancellableMessage(Receipt $receipt): string
    {
        return (int) $receipt->ref_type_id === 3 ? self::UNCANCELLABLE_MESSAGE : self::MOVED_OUT_UNCANCELLABLE_MESSAGE;
    }

    public static function deniedReceipt(Receipt $receipt, string $action): bool
    {
        if ($action === 'cancel' && self::isUncancellableReceipt($receipt)) {
            return true; // ซ่อนปุ่ม "ยกเลิกใบเสร็จ" ทุกหน้า + กันฝั่ง server
        }
        $pid = self::receiptPermission($receipt, $action);
        return $pid !== null && self::denied($pid);
    }

    // booking_type ของใบเสร็จ (1 รายวัน / 2 รายเดือน / 0 ไม่ทราบ)
    private static function receiptBookingType(Receipt $receipt): int
    {
        $occ = $receipt->ref_occupancy_id;
        if (!$occ && $receipt->ref_rent_bill_id) {
            $occ = optional(\App\Models\RentBill::find($receipt->ref_rent_bill_id))->ref_occupancy_id;
        }
        if (!$occ && $receipt->ref_contract_id) {
            $occ = optional(\App\Models\Contract::find($receipt->ref_contract_id))->ref_occupancy_id;
        }
        return $occ ? (int) optional(\App\Models\Occupancy::find($occ))->booking_type : 0;
    }
}
