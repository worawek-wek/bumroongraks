<?php

namespace App\Http\Controllers;

use App\Models\Receipt;
use App\Models\RentBill;
use Illuminate\Http\Request;

// แก้ไขหัวบิล ของใบแจ้งหนี้ (rent_bills) / ใบเสร็จรับเงิน (receipts) — เรียกจาก partials.bill-head
//   ใบแจ้งหนี้: rent_bills.name / address / id_card_number / phone
//   ใบเสร็จ   : receipts.bill_head_name / bill_head_address / bill_head_id_card_number / bill_head_branch / bill_head_phone
//   ช่องที่ส่งมาว่าง = ล้างค่า → กลับไปใช้ค่าเริ่มต้น (ผู้เช่า / หัวบิลของใบแจ้งหนี้) — ดู RentBill::billHead / Receipt::billHead
//   ไฟล์นี้ไม่มี DB::beginTransaction() ระดับไฟล์ (บันทึกแถวเดียว) จึงเรียก save() ตรง ๆ ได้
class BillHeadController extends Controller
{
    public function update(Request $request, $type, $id)
    {
        $request->validate([
            'name' => 'nullable|string|max:225',
            'address' => 'nullable|string|max:225',
            'id_card_number' => 'nullable|string|max:225',
            'branch' => 'nullable|string|max:225',
            'phone' => 'nullable|string|max:225',
        ], [
            'max' => 'ข้อความยาวเกินไป (ไม่เกิน 225 ตัวอักษร)',
        ]);

        $clean = function ($key) use ($request) {
            $v = trim((string) $request->input($key, ''));
            return $v === '' ? null : $v;
        };

        if ($type === 'invoice') {
            $doc = RentBill::find($id);
            if (!$doc || !$this->inBranch($doc->ref_room_id)) {
                return response()->json(['message' => 'ไม่พบใบแจ้งหนี้'], 404);
            }
            $doc->name = $clean('name');
            if ($request->has('address')) { $doc->address = $clean('address'); } // ฟอร์มไม่มีช่องที่อยู่แล้ว → คงค่าเดิม
            $doc->id_card_number = $clean('id_card_number');
            $doc->phone = $clean('phone');
            $doc->save();
        } elseif ($type === 'receipt') {
            $doc = Receipt::find($id);
            if (!$doc || !$this->inBranch($doc->ref_room_id)) {
                return response()->json(['message' => 'ไม่พบใบเสร็จรับเงิน'], 404);
            }
            $doc->bill_head_name = $clean('name');
            if ($request->has('address')) { $doc->bill_head_address = $clean('address'); } // ฟอร์มไม่มีช่องที่อยู่แล้ว → คงค่าเดิม
            $doc->bill_head_id_card_number = $clean('id_card_number');
            $doc->bill_head_branch = $clean('branch');
            $doc->bill_head_phone = $clean('phone');
            $doc->save();
        } else {
            return response()->json(['message' => 'ประเภทเอกสารไม่ถูกต้อง'], 422);
        }

        return response()->json([
            'status' => true,
            'head' => $doc->billHead(),
            'default' => $doc->billHeadDefault(),
        ]);
    }

    // เอกสารต้องเป็นของห้องในสาขาปัจจุบัน (ห้องที่ลบแบบ soft delete ยังแก้ได้)
    private function inBranch($room_id)
    {
        $room = \App\Models\Room::withTrashed()->with('floor.building')->find($room_id);
        return $room && (int) optional(optional($room->floor)->building)->ref_branch_id === (int) session('branch_id');
    }
}
