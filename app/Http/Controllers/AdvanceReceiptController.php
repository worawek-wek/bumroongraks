<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Controllers\LeaveController;
use App\Models\AdvanceReceipt;
use App\Models\Bank;
use App\Models\Room;
use App\Models\RentBill;
use App\Models\Branch;
use App\Models\IncomeExpenses;
use App\Models\Category;
use App\Models\IncomeList;
use App\Models\PaymentList;
use App\Models\Receipt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as WriterXlsx;
use Carbon\Carbon;

DB::beginTransaction();

class AdvanceReceiptController extends Controller
{
    public function index(Request $request)
    {
        // return now()->format('H:i:s');
        $data['page_url'] = 'advance-receipt';
        // เฉพาะห้องที่มีผู้เช่าปัจจุบัน (เดิมแสดงห้องว่างด้วย → เลือกแล้วบันทึก error 500 เพราะไม่มี room_for_rent)
        $data['room'] = Room::orderBy('rooms.name', 'ASC')
                            ->where('status', '>', 0)
                            ->whereNotNull('ref_occupancy_id')
                            ->whereHas('room_for_rent')
                            ->whereHas('floor.building', function ($query) {
                                $query->where('ref_branch_id', session("branch_id"));
                            })->get();
        $data['category'] = Category::get();
        $data['bank'] = Bank::get();
        
        return view('advance-receipt/index', $data);
    }
    public function datatable(Request $request)
    {
        $results = AdvanceReceipt::orderBy('id','DESC')
                                    ->whereHas('room.floor.building', function ($query) {
                                        $query->where('ref_branch_id', session("branch_id"));
                                    });
        
        if(@$request->search){
            $results = $results->Where(function ($query) use ($request) {
                                    $query->where('title','LIKE','%'.$request->search.'%');
                                        // ->orWhere('email','LIKE','%'.$request->search.'%');
                                });
        }

        $limit = 15;
        if(@$request['limit']){
            $limit = $request['limit'];
        }

        // ปรับยอดคงเหลือให้ตรงกับแถวหักในบิลจริงก่อนแสดง (ข้อมูลเก่าตัด balance ตอนชำระเท่านั้น)
        (clone $results)->where('ref_status_id', 1)->pluck('ref_occupancy_id')->unique()
            ->each(function ($occ) { AdvanceReceipt::recalc($occ); });
        DB::commit();

        $results = $results->paginate(self::NO_PAGINATE_LIMIT, ['*'], 'page', 1); // ทั้งโปรเจ็คไม่แบ่งหน้า
        // เรียง ชั้น → ตึก → ห้อง (จัดกลุ่มชั้นแบบผังห้อง) ; ในห้องเดียวกันคงลำดับเดิม (ล่าสุดก่อน)
        $results->getCollection()->load('room.floor')->each(function ($row) {
            $row->fg_floor_name = optional(optional($row->room)->floor)->name;
            $row->fg_building_id = optional(optional($row->room)->floor)->ref_building_id;
            $row->fg_room_name = optional($row->room)->name;
        });
        // ยอดคงเหลือที่แสดง: ตัดเฉพาะบิลที่ชำระครบแล้ว (บิลที่ยังไม่ชำระยังไม่ตัด) ; รายการที่ยกเลิกแสดงยอด balance เดิม
        $paid_bal = [];
        $results->getCollection()->each(function ($row) use (&$paid_bal) {
            if ($row->ref_status_id != 1) { $row->display_balance = $row->balance; return; }
            if (!isset($paid_bal[$row->ref_occupancy_id])) $paid_bal[$row->ref_occupancy_id] = AdvanceReceipt::paidBalances($row->ref_occupancy_id);
            $row->display_balance = $paid_bal[$row->ref_occupancy_id][$row->id] ?? $row->balance;
        });
        $results = $this->sortByFloorGroup($results, 'fg_room_name');
        // foreach($results as $res){
        //     AdvanceReceipt::destroy($res->id);
        //     PaymentList::where('ref_payment_id', $res->id)->where('document_type', 1)->delete();
        // }
        // DB::commit();
        $data['list_data'] = $results->appends(request()->query());
        $data['query'] = request()->query();
        $data['query']['limit'] = $limit;
        $data['list_data'] = $results;

        return view('advance-receipt/table', $data);
    }
    public function store(Request $request)
    {
        $request->validate([
            'ref_room_id' => 'required|integer',
            'amount'      => 'required|numeric|min:1',
        ], [
            'ref_room_id.required' => 'กรุณาเลือกห้อง',
            'amount.required'      => 'กรุณากรอกจำนวนเงิน',
            'amount.numeric'       => 'จำนวนเงินต้องเป็นตัวเลข',
            'amount.min'           => 'จำนวนเงินต้องมากกว่า 0',
        ]);

        // ห้องต้องอยู่ในสาขานี้ และมีผู้เช่าปัจจุบัน (เดิมห้องว่าง → $room->room_for_rent เป็น null → 500)
        $room = Room::whereHas('floor.building', function ($q) { $q->where('ref_branch_id', session("branch_id")); })
                    ->find($request->ref_room_id);
        if (!$room || !$room->ref_occupancy_id || !$room->room_for_rent) {
            return response()->json(['errors' => ['ref_room_id' => ['ห้องนี้ไม่มีผู้เช่าปัจจุบัน ไม่สามารถรับชำระเงินล่วงหน้าได้']]], 422);
        }
        $amount = round((float) $request->amount, 2);

        try{

            $insert_income_expenses = new AdvanceReceipt;
            $insert_income_expenses->title  =  $request->title;
            $insert_income_expenses->ref_occupancy_id  =  $room->ref_occupancy_id;
            $insert_income_expenses->ref_room_id  =  $room->id;
            $insert_income_expenses->amount  =  $amount;
            $insert_income_expenses->balance  =  $amount;
            $insert_income_expenses->save();

$month = date('m');
$year = date('Y');
$check_last_inv = "INV$year$month";
// ดึงเลขล่าสุดครั้งเดียว
$latestInvoice = RentBill::where('invoice_number', 'LIKE', $check_last_inv.'%')
                                    ->whereRaw('LENGTH(invoice_number) = ?', [strlen($check_last_inv) + 6]) // เฉพาะเลขรูปแบบระบบ INVปปปปดด+6 หลัก (เลขนำเข้าที่สั้นกว่า เช่น INV202612001 ไม่ให้ปนตัวนับ)
                            ->lockForUpdate() // 🔒 สำคัญมาก
                            ->latest('id')
                            ->first();

$sequence = $latestInvoice
? (int) substr($latestInvoice->invoice_number, -6)
: 0;
            $invoice = new RentBill;
            $invoice->ref_occupancy_id  =  $room->ref_occupancy_id;
            $invoice->ref_room_for_rent_id  =  $room->room_for_rent->id;
            $invoice->month  =  date('m');
            $invoice->year  =  date('Y');
            $invoice->electricity_unit  =  0;
            // $invoice->electricity_amount  =  0;
            // $invoice->water_unit  =  0;
            // $invoice->water_amount  =  0;
            $invoice->total  =  $amount; // เดิม preg_replace('/\D/') ทำให้ 1500.50 กลายเป็น 150050
            
$sequence++;

$invoiceCode = 'INV'. $year
    . str_pad($month, 2, '0', STR_PAD_LEFT)
    . str_pad($sequence, 6, '0', STR_PAD_LEFT);

            $invoice->invoice_number  =  $invoiceCode;
            $invoice->ref_room_id =  $room->id;
            $invoice->ref_status_id =  5; //  5 = ชำระแล้ว
            $invoice->ref_type_id =  8;  //  8 = ชำระเงินล่วงหน้า
            $invoice->ref_user_id =  Auth::id();
            $invoice->save();

            $image_name = $request->image_name ?? '';

            if($request->payment_channel != 2){
                $payment_date = Carbon::createFromFormat('d/m/Y', trim($request->payment_date))->format('Y-m-d');
            }else{
                $payment_date = Carbon::createFromFormat('d/m/Y', trim($request->payment_date2))->format('Y-m-d');
            }

            // แนบสลิปได้ทั้ง โอนเงิน (2) บัตรเครดิต (3) Agoda (4) Expedia (5) และ Airbnb (6)
            if(in_array((int) $request->payment_channel, [2, 3, 4, 5, 6])){

                if ($request->hasFile('evidence_of_money_transfer')) {
                    $request->validate([
                        'evidence_of_money_transfer' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
                    ], [
                        'evidence_of_money_transfer.required' => 'กรุณาเลือกรูปภาพ',
                        'evidence_of_money_transfer.image' => 'ไฟล์ที่เลือกต้องเป็นรูปภาพเท่านั้น',
                        'evidence_of_money_transfer.mimes' => 'รูปภาพต้องเป็นไฟล์ประเภท: jpeg, png, jpg, gif หรือ webp',
                        'evidence_of_money_transfer.max' => 'ขนาดไฟล์รูปภาพต้องไม่เกิน 2MB',
                    ]);

                    $file = $request->file('evidence_of_money_transfer');
                    $extension = $file->getClientOriginalExtension();
                    $image_name = time() . '.' . $extension;

                    $path = public_path('upload/receipt/');
                    if (!file_exists($path)) {
                        mkdir($path, 0777, true);
                    }

                }
            }
            
            $receipt = new Receipt;
            $receipt->ref_occupancy_id  =  $room->ref_occupancy_id;
            $receipt->receipt_number =  $this->generateReceiptCode();
            $receipt->ref_room_id  =  $room->id;
            $receipt->ref_rent_bill_id  =  $invoice->id;
            // $receipt->ref_contract_id  =  $request->ref_contract_id;
            $receipt->ref_renter_id  =  $room->room_for_rent->ref_renter_id;
            // $receipt->payment_format  =  $request->payment_format;
            $receipt->payment_channel  =  $request->payment_channel; // รูปแบบชำระเงิน 1=เงินสด / 2=โอนเงิน
            $receipt->ref_bank_id  =  $request->ref_bank_id ?? $request->bank; // ฟอร์มเดิมส่งชื่อ bank
            $receipt->transfer_time  =  $request->transfer_time;
            $receipt->payment_date  =  $payment_date;
            $receipt->amount  =  $amount;
            $receipt->ref_type_id  =  8;
            $receipt->ref_status_id  =  5;
            $receipt->evidence_of_money_transfer  =  $image_name;
            $receipt->ref_user_id =  Auth::id();
            $receipt->remark  =  $request->remark ?? '';
            $receipt->save();
            
            $pay_list = new PaymentList;
            $pay_list->title  =  $request->title;
            $pay_list->price  =  $amount;
            $pay_list->ref_payment_id  =  $invoice->id;
            $pay_list->document_type  =  1;
            $pay_list->save();

            $pay_list = new PaymentList;
            $pay_list->title  =  $request->title;
            $pay_list->price  =  $amount;
            $pay_list->ref_payment_id  =  $receipt->id;
            $pay_list->document_type  =  2;
            $pay_list->save();

            $expenses = new IncomeExpenses;
            $expenses->type  =  1;
            $expenses->label  =  $request->title;
            $expenses->amount  =  0;
            $expenses->date  =  Carbon::now();
            $expenses->ref_room_id  =  $room->id;
            $expenses->ref_category_id  =  0;
            $expenses->name  =  optional($receipt->renter)->fullName();
            $expenses->address  =  optional($receipt->renter)->fullThaiAddress();
            $expenses->id_card_number  =  optional($receipt->renter)->id_card_number;
            $expenses->branch  =  0;
            $expenses->phone  =  optional($receipt->renter)->phone;
            $expenses->remark  =  $request->remark ?? '';
            $expenses->ref_user_id  =  Auth::id();
            $expenses->ref_receipt_id  =  $receipt->id;
            $expenses->ref_branch_id  =  session("branch_id");
            $expenses->save();

            $insert_income_expenses->ref_receipt_id  =  $receipt->id;

            $insert_income_expenses->save();

            if(@$file){
                $file->move($path, $image_name);
            }

            DB::commit();

            // มีบิลค่าเช่าที่ยังไม่สมบูรณ์รออยู่ → หักจากเงินล่วงหน้าก้อนนี้ทันที
            (new BillController)->insert_payment_advance_receipt();
            return 1;
        } catch (\Illuminate\Validation\ValidationException $err) {
            DB::rollBack();
            throw $err;
        } catch (\Throwable $err) { // เดิม QueryException ไม่ได้ import → ไม่เคยจับ error ได้
            DB::rollBack();
            report($err);
            return response()->json(['message' => 'บันทึกไม่สำเร็จ'], 500);
        }
    }

    public function cancel(Request $request)
    {
        // ยกเลิกใบรับเงินล่วงหน้าได้เฉพาะเจ้าของสาขา (ปุ่มซ่อนไว้แล้ว แต่ยิง URL ตรงได้)
        if (!auth()->user()->isOwner()) {
            return response()->json([ "title"=> "เกิดข้อผิดพลาด", "text"=> "คุณไม่มีสิทธิ์ยกเลิกรายการนี้"], 403);
        }

        $advance = AdvanceReceipt::whereHas('room.floor.building', function ($q) { $q->where('ref_branch_id', session("branch_id")); })
                        ->find($request->id);
        if (!$advance) {
            return response()->json(['message' => 'ไม่พบรายการ'], 404);
        }
        if ((int) $advance->ref_status_id !== 1) {
            return response()->json(['message' => 'รายการนี้ถูกยกเลิกไปแล้ว'], 422);
        }
        // ยอดที่ถูกหักไปกับบิลที่ชำระแล้ว/มีใบเสร็จแล้ว ถอนคืนไม่ได้ → ห้ามยกเลิก
        $locked = $advance->lockedUsedAmount();
        if ($locked > 0) {
            return response()->json(['message' => 'เงินล่วงหน้ารายการนี้ถูกนำไปหักบิลที่ชำระแล้ว '.number_format($locked, 2).' บาท ไม่สามารถยกเลิกได้'], 422);
        }

        try{
            $occ = $advance->ref_occupancy_id;

            // ถอนแถว "หักจากยอดชำระเงินล่วงหน้า" ออกจากบิลที่ยังไม่ชำระ (ยังไม่มีใบเสร็จ) แล้วหักใหม่จากเงินล่วงหน้าก้อนอื่นที่เหลือ
            $locked_ids = AdvanceReceipt::deductionQuery($occ, true)->pluck('id');
            $unpaid_rows = AdvanceReceipt::deductionQuery($occ)->whereNotIn('id', $locked_ids)->get(['id', 'ref_payment_id']);
            $affected_bill_ids = $unpaid_rows->pluck('ref_payment_id')->unique()->values();
            PaymentList::whereIn('id', $unpaid_rows->pluck('id'))->delete();

            $advance->cancel_remark  =  $request->remark;
            $advance->ref_status_id  =  0;
            $advance->save();

            // ยกเลิกใบเสร็จ + บิล type 8 ของเงินล่วงหน้า (เดิมยังค้างอยู่ → รายงานรายรับยังนับยอดนี้)
            $receipt = $advance->receipt;
            if ($receipt && (int) $receipt->ref_status_id !== 0) {
                $receipt->ref_status_id = 0;
                $receipt->ref_user_cancel_id = Auth::id();
                $receipt->cancel_remark = $request->remark;
                $receipt->save();

                $advance_bill = RentBill::where('id', $receipt->ref_rent_bill_id)->where('ref_type_id', 8)->first();
                if ($advance_bill) {
                    $advance_bill->ref_status_id = 0; // 0 = ยกเลิก (ไม่อยู่ในสถานะที่รายงานนับ)
                    $advance_bill->save();
                }
            }

            AdvanceReceipt::recalc($occ);
            DB::commit();

            if ($affected_bill_ids->isNotEmpty()) {
                (new BillController)->insert_payment_advance_receipt($affected_bill_ids);
            }
            return 1;
        } catch (\Throwable $err) { // เดิม QueryException ไม่ได้ import → ไม่เคยจับ error ได้
            DB::rollBack();
            report($err);
            return response()->json(['message' => 'ยกเลิกไม่สำเร็จ'], 500);
        }
    }
    
    public function generateReceiptCode()
    {
        $year = Carbon::now()->year;
        $month = Carbon::now()->month;
        
        $yearMonth = $year . str_pad($month, 2, '0', STR_PAD_LEFT);
        
        $latestReceipt = Receipt::whereYear('created_at', $year)
                                ->whereMonth('created_at', $month)
                                ->latest('id')
                                ->first();
        
        $sequence = $latestReceipt ? ((int) substr($latestReceipt->receipt_number, -6)) + 1 : 1;
        $sequenceCode = str_pad($sequence, 6, '0', STR_PAD_LEFT);
        
        $receiptCode = 'RE' . $yearMonth . $sequenceCode;
        
        return $receiptCode;
        
    }
    public function show($id)
    {
        $data['page_url'] = 'advance-receipt';
        $data['income_expenses'] = AdvanceReceipt::find($id);
        // return $data['income_expenses'];
        return view('advance-receipt/view-expenses', $data);
    }
    public function summary_IE()
    {
        $data = $this->summary_calculate();

        return view('advance-receipt/summary', $data);
    }

}
