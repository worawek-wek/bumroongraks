<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Controllers\LeaveController;
use App\Models\IncomeExpenses;
use App\Models\Room;
use App\Models\Branch;
use App\Models\Work_shift;
use App\Models\Category;
use App\Models\IncomeList;
use App\Models\PaymentList;
use App\Models\Receipt;
use App\Models\Bank;
use App\Support\Perm;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as WriterXlsx;
use Carbon\Carbon;

DB::beginTransaction();

class IncomeExpensesController extends Controller
{
    public function index(Request $request)
    {
        $data['page_url'] = 'income-expenses';
        $data['room'] = Room::orderBy('rooms.name', 'ASC')
                            ->where('status', 2)
                            ->whereHas('floor.building', function ($query) {
                                $query->where('ref_branch_id', session("branch_id"));
                            })->get();
        // ห้องสำหรับ "ค้นหาตามเลขห้อง" — ต้องมีครบทุกห้องของสาขา (ไม่ใช่เฉพาะห้องที่มีผู้เช่า)
        $data['filter_rooms'] = Room::orderBy('rooms.name', 'ASC')
                            ->whereHas('floor.building', function ($query) {
                                $query->where('ref_branch_id', session("branch_id"));
                            })->get();
        $data['category'] = Category::get();
        $data['bank'] = Bank::get(); // บัญชีธนาคาร สำหรับช่องทาง โอนเงิน ในฟอร์มเพิ่มรายรับ/รายจ่าย
        // return $income = IncomeExpenses::where('ref_branch_id', session("branch_id"))->where('type', 1)->sum('amount');
        // $expenses = IncomeExpenses::where('ref_branch_id', session("branch_id"))->where('type', 2)->sum('amount');
        // $data['income'] = $income;
        // $data['expenses'] = $expenses;
        // $data['total'] = $income-$expenses;
        // $data['title'] = 'Profile';
        
        return view('income-expenses/index', $data);
    }
    // ฟิลเตอร์ร่วมของหน้ารายรับ-รายจ่าย (ตาราง / Excel / PDF)
    //   ref_room_id = ค้นหาตามห้อง ("all" = ทุกห้อง, "office" = รายการที่ไม่ผูกห้อง)
    //   month       = เดือนที่เลือก (YYYY-MM) — กำหนดช่วงวันที่ได้เฉพาะในเดือนนี้
    //   from_date / to_date = วันที่ในเดือนนั้น (ไม่ส่ง = ทั้งเดือน)
    public static function dateRangeOf(Request $request)
    {
        $month = $request->month;
        if(!$month && !$request->from_date && !$request->to_date){
            return [null, null]; // ไม่ได้กรองช่วงเวลา
        }
        if(!$month){
            $month = Carbon::parse($request->from_date ?: $request->to_date)->format('Y-m');
        }
        $start = Carbon::createFromFormat('Y-m-d', $month.'-01')->startOfMonth();
        $end   = $start->copy()->endOfMonth();

        // วันที่ที่เลือกต้องอยู่ในเดือนที่เลือกเท่านั้น
        if($request->from_date){
            $from = Carbon::parse($request->from_date);
            if($from->between($start, $end)) $start = $from;
        }
        if($request->to_date){
            $to = Carbon::parse($request->to_date);
            if($to->between($start->copy()->startOfMonth(), $end)) $end = $to;
        }
        if($end->lt($start)) $end = $start->copy();

        return [$start->format('Y-m-d'), $end->format('Y-m-d')];
    }

    public static function applyRoomAndDateFilter($results, Request $request)
    {
        if(@$request->ref_room_id && $request->ref_room_id != "all"){
            if($request->ref_room_id == "office"){
                $results = $results->where('ref_room_id', 0);
            }else{
                $results = $results->where('ref_room_id', $request->ref_room_id);
            }
        }

        list($from, $to) = self::dateRangeOf($request);
        if($from && $to){
            if (self::isBillMode($request)) {
                // "แสดงข้อมูลตามเลขที่บิล" (แบบ Horga): ใบเสร็จค่าเช่า (ref_type_id = 1) ที่ผูกบิล → นับตาม "เดือนของบิล"
                //   เช่น ใบเสร็จค่าเช่าบิล 10/2026 ที่จ่ายเดือน พ.ย. จะอยู่ในเดือน ต.ค.; รายการอื่น (ค่าประกัน/ค่าจอง/รายจ่าย ฯลฯ) ยังนับตามวันที่ได้รับเงิน
                $billMonth = Carbon::parse($from);
                $results = $results->where(function ($q) use ($from, $to, $billMonth) {
                    $q->whereExists(function ($s) use ($billMonth) {
                        $s->select(DB::raw(1))
                          ->from('receipts')
                          ->join('rent_bills', 'rent_bills.id', '=', 'receipts.ref_rent_bill_id')
                          ->whereColumn('receipts.id', 'income_expenses.ref_receipt_id')
                          ->where('receipts.ref_type_id', 1) // เฉพาะใบเสร็จค่าเช่า — ค่าประกัน/ค่าจองที่ผูกบิลไว้ยังนับตามวันที่รับเงิน (เหมือน Horga)
                          ->where('rent_bills.month', $billMonth->month)
                          ->where('rent_bills.year', $billMonth->year);
                    })->orWhere(function ($q2) use ($from, $to) {
                        $q2->whereBetween('date', [$from, $to])
                           ->whereNotExists(function ($s) {
                               $s->select(DB::raw(1))
                                 ->from('receipts')
                                 ->join('rent_bills', 'rent_bills.id', '=', 'receipts.ref_rent_bill_id')
                                 ->whereColumn('receipts.id', 'income_expenses.ref_receipt_id')
                                 ->where('receipts.ref_type_id', 1);
                           });
                    });
                });
            } else {
                $results = $results->whereBetween('date', [$from, $to]); // ค่าเริ่มต้น: ตามวันที่ได้รับเงิน
            }
        }

        return $results;
    }

    // date_mode = "bill" → แสดงข้อมูลตามเลขที่บิล / อื่น ๆ (ค่าเริ่มต้น) → ตามวันที่ได้รับเงิน
    public static function isBillMode(Request $request): bool
    {
        return $request->date_mode === 'bill';
    }

    public function datatable(Request $request)
    {
        $results = $this->filteredQuery($request)->with(['receipt.payment_list', 'room', 'user', 'category'])->orderBy('id','DESC'); // receipt.payment_list = total_amount ของใบเสร็จต่อแถว กัน N+1

        $limit = 15;
        if(@$request['limit']){
            $limit = $request['limit'];
        }

        $results = $results->paginate(self::NO_PAGINATE_LIMIT, ['*'], 'page', 1); // ทั้งโปรเจ็คไม่แบ่งหน้า
        // return $results[0]->room;
        // return $results->items();
        // dd($results);
        $data['list_data'] = $results->appends(request()->query());
        $data['query'] = request()->query();
        $data['query']['limit'] = $limit;
        $data['list_data'] = $results;

        return view('income-expenses/table', $data);
    }

    // ฟิลเตอร์หน้ารายรับ-รายจ่าย (ค้นหา/ห้อง/หมวดหมู่/ประเภท/เดือน+ช่วงวันที่) ใช้ร่วมกันระหว่าง ตาราง และ summary ให้ตัวเลขตรงกันเสมอ
    private function filteredQuery(Request $request)
    {
        $results = IncomeExpenses::where('ref_branch_id', session("branch_id"));
        // สิทธิ์ดูข้อมูล รายรับ (53) / รายจ่าย (55) — ปิดตัวไหนก็ไม่แสดงประเภทนั้น (ตาราง / summary / Excel / PDF)
        $allowed_types = array_keys(array_filter([1 => Perm::allowed(Perm::INCOME_VIEW), 2 => Perm::allowed(Perm::EXPENSE_VIEW)]));
        $results = $results->whereIn('type', $allowed_types ?: [0]);

        if(@$request->search){
            $results = $results->Where(function ($query) use ($request) {
                                    $query->where('label','LIKE','%'.$request->search.'%');
                                        // ->orWhere('email','LIKE','%'.$request->search.'%');
                                });
        }

        if(@$request->ref_category_id != "all"){
            // เดิมหมวด 2 รวมแถวไม่มีหมวด (0) ไว้ด้วย — ตอนนี้แถวของระบบได้หมวดอัตโนมัติแล้ว (IncomeExpenses::booted + category_system_key.sql)
            $results = $results->Where('ref_category_id', $request->ref_category_id);
        }

        if(@$request->type != "all"){
            $results = $results->Where('type', $request->type);
        }

        return $this->applyRoomAndDateFilter($results, $request);
    }
    public function store(Request $request)
    {
        Perm::authorize((int) $request->type === 2 ? Perm::EXPENSE_EDIT : Perm::INCOME_EDIT, (int) $request->type === 2 ? 'เพิ่มรายจ่าย' : 'เพิ่มรายรับ');
        $date = Carbon::createFromFormat('d/m/Y', $request->date)->format('Y-m-d');
        // หมวดหมู่ที่พิมพ์ใหม่ในฟอร์ม (select2 tags ส่งมาเป็น "new:<ชื่อ>") → หา/สร้างหมวดตามประเภทฟอร์ม แล้วใช้ id แทน (แบบ Horga)
        $cat = (string) $request->ref_category_id;
        if (str_starts_with($cat, 'new:')) {
            $name = trim(mb_substr($cat, 4));
            if ($name === '') {
                return response()->json(['errors' => ['ref_category_id' => ['กรุณาเลือกหมวดหมู่']]], 422);
            }
            if (mb_strlen($name) > 225) {
                return response()->json(['errors' => ['ref_category_id' => ['ชื่อหมวดหมู่ยาวเกินไป']]], 422);
            }
            $request->merge(['ref_category_id' => Category::findOrCreateByName($name, (int) $request->type === 2 ? 2 : 1)]);
        }
        // รายรับแบบ "แยกชำระ 2 ใบ" (จ่ายพร้อมกัน) → รายรับ 2 แถว + ใบเสร็จ 2 ใบ (แต่ละใบช่องทาง/บัญชี/สลิปของตัวเอง)
        if ((int) $request->type === 1 && (int) $request->split_pay === 1) {
            return $this->storeSplitIncome($request, $date);
        }
        // รายจ่ายแบบ "แยกจ่าย 2 ใบ" (จ่ายพร้อมกัน) → รายจ่าย 2 แถว + ใบเสร็จ 2 ใบ (แต่ละใบช่องทาง/บัญชี/สลิปของตัวเอง)
        if ((int) $request->type === 2 && (int) $request->split_pay === 1) {
            return $this->storeSplitExpense($request, $date);
        }
        try{
            // 1 เพิ่ม รายรับรายจ่าย
            $insert_income_expenses = new IncomeExpenses;
            $insert_income_expenses->type  =  $request->type;
            $insert_income_expenses->label  =  $request->label;
            $insert_income_expenses->amount  =  $request->amount ?? 0;
            $insert_income_expenses->payment_channel  =  $request->payment_channel ?? 0;
            $insert_income_expenses->time  =  $request->time ?? date('H:i');
            $insert_income_expenses->date  =  $date;
            $insert_income_expenses->ref_category_id  =  $request->ref_category_id ?? 1;
            $insert_income_expenses->ref_room_id  =  $request->ref_room_id;
            $insert_income_expenses->name  =  $request->name;
            $insert_income_expenses->address  =  $request->address;
            $insert_income_expenses->id_card_number  =  $request->id_card_number;
            $insert_income_expenses->branch  =  $request->branch;
            $insert_income_expenses->phone  =  $request->phone;
            $insert_income_expenses->remark  =  $request->remark;
            $insert_income_expenses->ref_branch_id  =  session("branch_id");

            //////////////////////////////////////////////////////////////////////////////////////////////////////////////
            // 1.1 อัพโหลดรูปภาพ หลักฐานการจ่ายเงิน
            if($request->file('proof_of_payment')){
                    $request->validate([
                        'proof_of_payment' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
                    ],[
                        'proof_of_payment.required' => 'กรุณาเลือกรูปภาพ',
                        'proof_of_payment.image' => 'ไฟล์ที่เลือกต้องเป็นรูปภาพเท่านั้น',
                        'proof_of_payment.mimes' => 'รูปภาพต้องเป็นไฟล์ประเภท: jpeg, png, jpg, gif หรือ webp',
                        'proof_of_payment.max' => 'ขนาดไฟล์รูปภาพต้องไม่เกิน 2MB',
                    ]);
                // return 123;
                $p_file = $request->file('proof_of_payment');
                $nameExtension = $p_file->getClientOriginalName();
                $extension = pathinfo($nameExtension, PATHINFO_EXTENSION);
                $img_name = pathinfo($nameExtension, PATHINFO_FILENAME);
                $p_path = "upload/expenses/";
                $proof_of_payment = $img_name.rand().'.'.$extension;
                $insert_income_expenses->proof_of_payment = $proof_of_payment;
            }
            // 1.2 อัพโหลดรูปภาพ ใบสำคัญจ่าย
            if($request->file('payment_voucher')){
                    $request->validate([
                        'payment_voucher' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
                    ],[
                        'payment_voucher.required' => 'กรุณาเลือกรูปภาพ',
                        'payment_voucher.image' => 'ไฟล์ที่เลือกต้องเป็นรูปภาพเท่านั้น',
                        'payment_voucher.mimes' => 'รูปภาพต้องเป็นไฟล์ประเภท: jpeg, png, jpg, gif หรือ webp',
                        'payment_voucher.max' => 'ขนาดไฟล์รูปภาพต้องไม่เกิน 2MB',
                    ]);
                $v_file = $request->file('payment_voucher');
                $nameExtension = $v_file->getClientOriginalName();
                $extension = pathinfo($nameExtension, PATHINFO_EXTENSION);
                $img_name = pathinfo($nameExtension, PATHINFO_FILENAME);
                $v_path = "upload/expenses/";
                $payment_voucher = $img_name.rand().'.'.$extension;
                $insert_income_expenses->payment_voucher = $payment_voucher;
            }
            // 1.3 สลิป โอนเงิน (2) / บัตรเครดิต (3) — เก็บไว้ที่ใบเสร็จ เหมือนฟอร์มชำระเงินอื่น
            $slip_name = '';
            if(in_array((int) $request->payment_channel, [2, 3, 4, 5, 6]) && $request->hasFile('evidence_of_money_transfer')){ // 4-6 = Agoda / Expedia / Airbnb
                    $request->validate([
                        'evidence_of_money_transfer' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
                    ],[
                        'evidence_of_money_transfer.required' => 'กรุณาเลือกรูปภาพ',
                        'evidence_of_money_transfer.image' => 'ไฟล์ที่เลือกต้องเป็นรูปภาพเท่านั้น',
                        'evidence_of_money_transfer.mimes' => 'รูปภาพต้องเป็นไฟล์ประเภท: jpeg, png, jpg, gif หรือ webp',
                        'evidence_of_money_transfer.max' => 'ขนาดไฟล์รูปภาพต้องไม่เกิน 2MB',
                    ]);
                $s_file = $request->file('evidence_of_money_transfer');
                $nameExtension = $s_file->getClientOriginalName();
                $extension = pathinfo($nameExtension, PATHINFO_EXTENSION);
                $img_name = pathinfo($nameExtension, PATHINFO_FILENAME);
                $s_path = "upload/receipt/";
                $slip_name = $img_name.rand().'.'.$extension;
            }
            //////////////////////////////////////////////////////////////////////////////////////////////////////////////
            $insert_income_expenses->ref_user_id  =  Auth::id();
            $insert_income_expenses->save();
            
            // ถ้ามีการเพิ่มรายการ รับเงิน (ที่เป็นตาราง)
            if(@$request->payment_sd_list['title']){
                // 2. เพิ่มใบเสร็จรับเงิน
                $receipt = new Receipt;
                $receipt->receipt_number =  $this->generateReceiptCode();
                $receipt->ref_room_id  =  $request->ref_room_id;
                $receipt->ref_rent_bill_id  =  0;
                $receipt->ref_contract_id  =  0;
                $receipt->ref_renter_id  =  0;
                $receipt->payment_format  =  0;
                $receipt->payment_channel  =  $request->payment_channel ?? 0; // รูปแบบชำระเงิน 1=เงินสด / 2=โอนเงิน / 3=บัตรเครดิต / 4-6=Agoda,Expedia,Airbnb
                $receipt->ref_bank_id  =  $request->payment_channel == 2 ? ($request->ref_bank_id ?? 0) : 0;
                $receipt->transfer_time  =  0;
                $receipt->payment_date  =  $date;
                $receipt->amount  =  0;
                $receipt->ref_type_id  =  0;
                $receipt->evidence_of_money_transfer  =  $slip_name;
                $receipt->ref_user_id =  Auth::id();
                $receipt->save();
                
                $insert_income_expenses->ref_receipt_id  =  $receipt->id;
                $insert_income_expenses->save(); 

                foreach($request->payment_sd_list['title'] as $key => $payment_sd_list_title){
                    // // 2.1 เพิ่ม รายการ ใบเสร็จรับเงิน
                    // $pay_list = new IncomeList;
                    // $pay_list->title  =  $payment_sd_list_title;
                    // $pay_list->price  =  $request->payment_sd_list['price'][$key];
                    // $pay_list->ref_payment_id  =  $insert_income_expenses->id;
                    // $pay_list->discount  =  $request->payment_sd_list['discount'][$key];
                    // $pay_list->save();

                    // 2.2 เพิ่ม รายการ ใบเสร็จรับเงิน
                    $pay_list = new PaymentList;
                    $pay_list->title  =  $payment_sd_list_title;
                    $pay_list->price  =  $request->payment_sd_list['price'][$key];
                    $pay_list->ref_payment_id  =  $receipt->id;
                    $pay_list->document_type  =  2; // Receipt ใบเสร็จรับเงิน
                    $pay_list->discount  =  $request->payment_sd_list['discount'][$key];
                    $pay_list->save();
                }
            }else{
                // 2. เพิ่มใบเสร็จรับเงิน
                $receipt = new Receipt;
                $receipt->receipt_number =  $this->generateReceiptCode();
                $receipt->ref_room_id  =  $request->ref_room_id;
                $receipt->ref_rent_bill_id  =  0;
                $receipt->ref_contract_id  =  0;
                $receipt->ref_renter_id  =  0;
                $receipt->payment_format  =  0;
                $receipt->payment_channel  =  $request->payment_channel ?? 0; // รูปแบบชำระเงิน 1=เงินสด / 2=โอนเงิน / 3=บัตรเครดิต / 4-6=Agoda,Expedia,Airbnb
                $receipt->ref_bank_id  =  $request->payment_channel == 2 ? ($request->ref_bank_id ?? 0) : 0;
                $receipt->transfer_time  =  0;
                $receipt->payment_date  =  $date;
                $receipt->amount  =  0;
                $receipt->ref_type_id  =  0;
                $receipt->evidence_of_money_transfer  =  $slip_name;
                $receipt->ref_user_id =  Auth::id();
                $receipt->save();
                
                $insert_income_expenses->ref_receipt_id  =  $receipt->id;
                $insert_income_expenses->save(); 
                    // 2.2 เพิ่ม รายการ ใบเสร็จรับเงิน
                    $pay_list = new PaymentList;
                    $pay_list->title  =  $request->label;
                    $pay_list->price  =  $request->amount ?? 0;
                    $pay_list->ref_payment_id  =  $receipt->id;
                    $pay_list->document_type  =  2; // Receipt ใบเสร็จรับเงิน
                    $pay_list->discount  =  1;
                    $pay_list->save();
            }
            if(@$p_file) $p_file->move($p_path, $proof_of_payment);
            if(@$v_file) $v_file->move($v_path, $payment_voucher);
            if(@$s_file) $s_file->move($s_path, $slip_name);
            
            DB::commit();
            return 1;
        } catch (QueryException $err) {
            DB::rollBack();
        }
        //
    }
    
    /**
     * เพิ่มรายรับแบบแยกชำระ 2 ใบ (จ่ายพร้อมกัน)
     *   ยอดรวม = รายการ − ส่วนลด (payment_sd_list) ; split_amount_1 = ยอดใบที่ 1 ; ใบที่ 2 = ยอดรวม − ใบที่ 1
     *   ใบที่ 1: payment_channel / ref_bank_id / evidence_of_money_transfer
     *   ใบที่ 2: payment_channel_2 / ref_bank_id_2 / evidence_of_money_transfer_2
     *   แต่ละใบ = รายรับ 1 แถว + ใบเสร็จ 1 ใบ (ยกเลิกแยกกันได้) ; รายการในใบเสร็จ = "<รายละเอียด> (แยกชำระ ใบที่ n/2)"
     */
    private function storeSplitIncome(Request $request, $date)
    {
        $list = $request->payment_sd_list ?? [];
        $total = 0;
        foreach ($list['title'] ?? [] as $k => $t) {
            $p = (float) ($list['price'][$k] ?? 0);
            $total += ((int) ($list['discount'][$k] ?? 0) === 1) ? -$p : $p;
        }
        $total = round($total, 2);
        $a1 = round((float) $request->split_amount_1, 2);

        $err = null;
        if ($total <= 0) $err = 'ยอดรวมต้องมากกว่า 0 จึงจะแยกชำระได้';
        elseif ($a1 <= 0 || $a1 >= $total) $err = 'ยอดใบเสร็จที่ 1 ต้องมากกว่า 0 และน้อยกว่ายอดรวม '.number_format($total, 2).' บาท';
        elseif (!in_array((int) $request->payment_channel_2, [1, 2, 3, 4, 5, 6])) $err = 'กรุณาเลือกช่องทางการชำระเงินของใบเสร็จที่ 2';
        if ($err) return response()->json(['errors' => ['split' => [$err]]], 422);

        $parts = [
            1 => ['amount' => $a1, 'channel' => (int) $request->payment_channel, 'bank' => $request->ref_bank_id, 'slip' => 'evidence_of_money_transfer'],
            2 => ['amount' => round($total - $a1, 2), 'channel' => (int) $request->payment_channel_2, 'bank' => $request->ref_bank_id_2, 'slip' => 'evidence_of_money_transfer_2'],
        ];
        // ตรวจสลิปทั้ง 2 ใบก่อนเขียนข้อมูล
        foreach ($parts as $no => $p) {
            if (in_array($p['channel'], [2, 3, 4, 5, 6]) && $request->hasFile($p['slip'])) {
                $request->validate([
                    $p['slip'] => 'image|mimes:jpeg,png,jpg,gif,webp|max:2048',
                ], [
                    $p['slip'].'.image' => "สลิปใบเสร็จที่ $no ต้องเป็นรูปภาพเท่านั้น",
                    $p['slip'].'.mimes' => "สลิปใบเสร็จที่ $no ต้องเป็นไฟล์ประเภท: jpeg, png, jpg, gif หรือ webp",
                    $p['slip'].'.max' => "สลิปใบเสร็จที่ $no ต้องมีขนาดไม่เกิน 2MB",
                ]);
            }
        }

        try {
            $moves = [];
            foreach ($parts as $no => $p) {
                $slip_name = '';
                if (in_array($p['channel'], [2, 3, 4, 5, 6]) && $request->hasFile($p['slip'])) {
                    $file = $request->file($p['slip']);
                    $slip_name = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME).rand().'_'.$no.'.'.$file->getClientOriginalExtension();
                    $moves[] = [$file, $slip_name];
                }
                $label = $request->label." (แยกชำระ ใบที่ $no/2)";

                $ie = new IncomeExpenses;
                $ie->type = 1;
                $ie->label = $label;
                $ie->amount = 0; // รายรับแสดงยอดจากใบเสร็จ (เหมือนการเพิ่มรายรับปกติ)
                $ie->payment_channel = $p['channel'];
                $ie->time = $request->time ?? date('H:i');
                $ie->date = $date;
                $ie->ref_category_id = $request->ref_category_id ?? 1;
                $ie->ref_room_id = $request->ref_room_id;
                $ie->name = $request->name;
                $ie->address = $request->address;
                $ie->id_card_number = $request->id_card_number;
                $ie->branch = $request->branch;
                $ie->phone = $request->phone;
                $ie->remark = $request->remark;
                $ie->ref_branch_id = session("branch_id");
                $ie->ref_user_id = Auth::id();
                $ie->save();

                $receipt = new Receipt;
                $receipt->receipt_number = $this->generateReceiptCode();
                $receipt->ref_room_id = $request->ref_room_id;
                $receipt->ref_rent_bill_id = 0;
                $receipt->ref_contract_id = 0;
                $receipt->ref_renter_id = 0;
                $receipt->payment_format = 0;
                $receipt->payment_channel = $p['channel'];
                $receipt->ref_bank_id = $p['channel'] == 2 ? ($p['bank'] ?? 0) : 0;
                $receipt->transfer_time = 0;
                $receipt->payment_date = $date;
                $receipt->amount = $p['amount'];
                $receipt->ref_type_id = 0;
                $receipt->evidence_of_money_transfer = $slip_name;
                $receipt->ref_user_id = Auth::id();
                $receipt->save();

                $ie->ref_receipt_id = $receipt->id;
                $ie->save();

                $pay_list = new PaymentList;
                $pay_list->title = $label;
                $pay_list->price = $p['amount'];
                $pay_list->ref_payment_id = $receipt->id;
                $pay_list->document_type = 2; // Receipt ใบเสร็จรับเงิน
                $pay_list->discount = 0;
                $pay_list->save();
            }
            foreach ($moves as [$file, $name]) $file->move('upload/receipt/', $name);

            DB::commit();
            return 1;
        } catch (\Throwable $err) {
            DB::rollBack();
            report($err);
            return response()->json(['message' => 'บันทึกไม่สำเร็จ'], 500);
        }
    }

    /**
     * เพิ่มรายจ่ายแบบแยกจ่าย 2 ใบ (จ่ายพร้อมกัน)
     *   ยอดรวม = amount ; split_amount_1 = ยอดใบที่ 1 ; ใบที่ 2 = ยอดรวม − ใบที่ 1
     *   ใบที่ 1: payment_channel / ref_bank_id / evidence_of_money_transfer
     *   ใบที่ 2: payment_channel_2 / ref_bank_id_2 / evidence_of_money_transfer_2
     *   แต่ละใบ = รายจ่าย 1 แถว + ใบเสร็จ 1 ใบ (ยกเลิกแยกกันได้) ; รายการ = "<รายละเอียด> (แยกจ่าย ใบที่ n/2)"
     *   หลักฐานการจ่ายเงิน / ใบสำคัญจ่าย (ถ้ามี) แนบให้ทั้ง 2 แถว (ใช้ไฟล์เดียวกัน)
     */
    private function storeSplitExpense(Request $request, $date)
    {
        $total = round((float) $request->amount, 2);
        $a1 = round((float) $request->split_amount_1, 2);

        $err = null;
        if ($total <= 0) $err = 'จำนวนเงินต้องมากกว่า 0 จึงจะแยกจ่ายได้';
        elseif ($a1 <= 0 || $a1 >= $total) $err = 'ยอดใบที่ 1 ต้องมากกว่า 0 และน้อยกว่ายอดรวม '.number_format($total, 2).' บาท';
        elseif (!in_array((int) $request->payment_channel_2, [1, 2, 3, 4, 5, 6])) $err = 'กรุณาเลือกช่องทางการชำระเงินของใบที่ 2';
        if ($err) return response()->json(['errors' => ['split' => [$err]]], 422);

        $parts = [
            1 => ['amount' => $a1, 'channel' => (int) $request->payment_channel, 'bank' => $request->ref_bank_id, 'slip' => 'evidence_of_money_transfer'],
            2 => ['amount' => round($total - $a1, 2), 'channel' => (int) $request->payment_channel_2, 'bank' => $request->ref_bank_id_2, 'slip' => 'evidence_of_money_transfer_2'],
        ];
        // ตรวจไฟล์ทั้งหมดก่อนเขียนข้อมูล
        $rules = []; $msgs = [];
        foreach (['proof_of_payment' => 'หลักฐานการจ่ายเงิน', 'payment_voucher' => 'ใบสำคัญจ่าย'] as $f => $fname) {
            if ($request->hasFile($f)) {
                $rules[$f] = 'image|mimes:jpeg,png,jpg,gif,webp|max:2048';
                $msgs[$f.'.image'] = "$fname ต้องเป็นรูปภาพเท่านั้น";
                $msgs[$f.'.mimes'] = "$fname ต้องเป็นไฟล์ประเภท: jpeg, png, jpg, gif หรือ webp";
                $msgs[$f.'.max'] = "$fname ต้องมีขนาดไม่เกิน 2MB";
            }
        }
        foreach ($parts as $no => $p) {
            if (in_array($p['channel'], [2, 3, 4, 5, 6]) && $request->hasFile($p['slip'])) {
                $rules[$p['slip']] = 'image|mimes:jpeg,png,jpg,gif,webp|max:2048';
                $msgs[$p['slip'].'.image'] = "สลิปใบที่ $no ต้องเป็นรูปภาพเท่านั้น";
                $msgs[$p['slip'].'.mimes'] = "สลิปใบที่ $no ต้องเป็นไฟล์ประเภท: jpeg, png, jpg, gif หรือ webp";
                $msgs[$p['slip'].'.max'] = "สลิปใบที่ $no ต้องมีขนาดไม่เกิน 2MB";
            }
        }
        if ($rules) $request->validate($rules, $msgs);

        try {
            $moves = [];
            // หลักฐานการจ่ายเงิน / ใบสำคัญจ่าย — ใช้ร่วมกันทั้ง 2 แถว
            $shared = [];
            foreach (['proof_of_payment', 'payment_voucher'] as $f) {
                $shared[$f] = null;
                if ($request->hasFile($f)) {
                    $file = $request->file($f);
                    $shared[$f] = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME).rand().'.'.$file->getClientOriginalExtension();
                    $moves[] = [$file, 'upload/expenses/', $shared[$f]];
                }
            }
            foreach ($parts as $no => $p) {
                $slip_name = '';
                if (in_array($p['channel'], [2, 3, 4, 5, 6]) && $request->hasFile($p['slip'])) {
                    $file = $request->file($p['slip']);
                    $slip_name = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME).rand().'_'.$no.'.'.$file->getClientOriginalExtension();
                    $moves[] = [$file, 'upload/receipt/', $slip_name];
                }
                $label = $request->label." (แยกจ่าย ใบที่ $no/2)";

                $ie = new IncomeExpenses;
                $ie->type = 2;
                $ie->label = $label;
                $ie->amount = $p['amount'];
                $ie->payment_channel = $p['channel'];
                $ie->time = $request->time ?? date('H:i');
                $ie->date = $date;
                $ie->ref_category_id = $request->ref_category_id ?? 1;
                $ie->ref_room_id = $request->ref_room_id;
                $ie->name = $request->name;
                $ie->address = $request->address;
                $ie->id_card_number = $request->id_card_number;
                $ie->branch = $request->branch;
                $ie->phone = $request->phone;
                $ie->remark = $request->remark;
                $ie->ref_branch_id = session("branch_id");
                if ($shared['proof_of_payment']) $ie->proof_of_payment = $shared['proof_of_payment'];
                if ($shared['payment_voucher']) $ie->payment_voucher = $shared['payment_voucher'];
                $ie->ref_user_id = Auth::id();
                $ie->save();

                $receipt = new Receipt;
                $receipt->receipt_number = $this->generateReceiptCode();
                $receipt->ref_room_id = $request->ref_room_id;
                $receipt->ref_rent_bill_id = 0;
                $receipt->ref_contract_id = 0;
                $receipt->ref_renter_id = 0;
                $receipt->payment_format = 0;
                $receipt->payment_channel = $p['channel'];
                $receipt->ref_bank_id = $p['channel'] == 2 ? ($p['bank'] ?? 0) : 0;
                $receipt->transfer_time = 0;
                $receipt->payment_date = $date;
                $receipt->amount = 0; // เหมือนการเพิ่มรายจ่ายปกติ (ยอดอยู่ที่ income_expenses.amount + payment_list)
                $receipt->ref_type_id = 0;
                $receipt->evidence_of_money_transfer = $slip_name;
                $receipt->ref_user_id = Auth::id();
                $receipt->save();

                $ie->ref_receipt_id = $receipt->id;
                $ie->save();

                $pay_list = new PaymentList;
                $pay_list->title = $label;
                $pay_list->price = $p['amount'];
                $pay_list->ref_payment_id = $receipt->id;
                $pay_list->document_type = 2;
                $pay_list->discount = 1; // ค่าเดียวกับการเพิ่มรายจ่ายปกติ
                $pay_list->save();
            }
            foreach ($moves as [$file, $path, $name]) $file->move($path, $name);

            DB::commit();
            return 1;
        } catch (\Throwable $err) {
            DB::rollBack();
            report($err);
            return response()->json(['message' => 'บันทึกไม่สำเร็จ'], 500);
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
    // ยกเลิกใบเสร็จของรายการรายรับ-รายจ่าย
    // เขียนแยกจาก BillController::cancel_receipt เพราะตัวนั้นวิ่งไปหา RentBill (ใบเสร็จหน้านี้ ref_rent_bill_id = 0)
    // และมันลบแถว IncomeExpenses ทิ้ง ซึ่งหน้านี้ต้องการให้แถวยังอยู่แล้วขึ้นว่ายกเลิกแล้ว
    public function cancel_receipt(Request $request, $id)
    {
        $ie_perm = IncomeExpenses::find($id);
        Perm::authorize($ie_perm && (int) $ie_perm->type === 2 ? Perm::EXPENSE_EDIT : Perm::INCOME_EDIT, 'ยกเลิกรายการ');
        try{
            $income_expenses = IncomeExpenses::where('ref_branch_id', session("branch_id"))->find($id);

            if(!$income_expenses || !$income_expenses->receipt){
                return response()->json(['message' => 'ไม่พบใบเสร็จของรายการนี้'], 404);
            }

            $receipt = $income_expenses->receipt;

            if($receipt->ref_status_id == 0){
                return response()->json(['message' => 'ใบเสร็จนี้ถูกยกเลิกไปแล้ว'], 422);
            }
            if(\App\Support\Perm::isUncancellableReceipt($receipt)){
                return response()->json(['message' => \App\Support\Perm::uncancellableMessage($receipt)], 422);
            }

            $receipt->ref_status_id = 0; // 0 = ยกเลิก (ใช้ค่าเดียวกับ BillController::cancel_receipt)
            $receipt->ref_user_cancel_id = Auth::id();
            $receipt->cancel_remark = $request->remark;
            $receipt->save();

            DB::commit();
            return true;
        } catch (\Throwable $err) {
            DB::rollBack();
            return false;
        }
        //
    }
    // ===================== แก้ไขใบเสร็จย้ายออก (ไม่ต้องยกเลิก + ชำระใหม่) =====================
    // แก้รายการในบิลย้ายออก แล้วเขียนใบเสร็จใบเดิม (เลขเดิม) + ยอดรายรับ-รายจ่ายให้ตรงกันในครั้งเดียว
    private function findMoveOutRow($id)
    {
        $row = IncomeExpenses::where('ref_branch_id', session('branch_id'))->with('receipt.payment_list', 'room')->find($id);
        abort_unless($row, 404, 'ไม่พบรายการ');
        return $row;
    }

    public function move_out_receipt_form($id)
    {
        Perm::authorize(Perm::MOVE_OUT_EDIT, 'แก้ไขบิลย้ายออก');
        $row = $this->findMoveOutRow($id);
        if ($blocker = IncomeExpenses::moveOutEditBlocker($row)) {
            return response()->json(['message' => $blocker], 422);
        }
        $invoice = \App\Models\RentBill::with('payment_list')->find($row->receipt->ref_rent_bill_id);

        return response()->json([
            'meter'          => $this->moveOutMeterDefaults($invoice),
            'receipt_number' => $row->receipt->receipt_number,
            'invoice_number' => $invoice->invoice_number,
            'room'           => optional($row->room)->name,
            'remark'         => $invoice->remark,
            'lines'          => $invoice->payment_list->map(fn ($l) => [
                'title'    => $l->title,
                'price'    => (float) $l->price,
                'discount' => (int) $l->discount,
            ])->values(),
        ]);
    }

    // ค่าตั้งต้นของปุ่ม "ค่าน้ำ-ค่าไฟฟ้าสุดท้าย" (เหมือนแท็บย้ายออก)
    //   1) บิลมีรายการ "ค่าน้ำ (ใหม่ - เก่า = x ยูนิต)" อยู่แล้ว → ใช้เลขในรายการนั้น
    //   2) ไม่มี → เก่า = เลขที่บิลค่าเช่าใบล่าสุดคิดไปถึง (ไม่มี = เลขแรกเข้าในสัญญา) / ใหม่ = เลขตอนย้ายออก (rooms.move_out_*) หรือมิเตอร์ล่าสุดของห้อง
    private function moveOutMeterDefaults($invoice): array
    {
        $room = Room::withTrashed()->find($invoice->ref_room_id);
        $contract = \App\Models\Contract::find($invoice->ref_contract_id);

        $old = ['water' => (int) optional($contract)->water_meter_start_living, 'ele' => (int) optional($contract)->electricity_meter_start_living];
        $last_rent_bill = $contract ? \App\Models\RentBill::where('ref_contract_id', $contract->id)->where('ref_type_id', 1)->orderBy('id', 'desc')->first() : null;
        if ($last_rent_bill) {
            if ((int) optional($last_rent_bill->payment_water)->unit > 0) $old['water'] = (int) $last_rent_bill->payment_water->unit;
            if ((int) optional($last_rent_bill->payment_electricity)->unit > 0) $old['ele'] = (int) $last_rent_bill->payment_electricity->unit;
        }
        $meter = \App\Models\Meter::where('ref_room_id', $invoice->ref_room_id)->orderBy('created_at', 'DESC')->first();
        $new = [
            'water' => (int) (optional($room)->move_out_water_meter ?: optional($meter)->water_unit),
            'ele'   => (int) (optional($room)->move_out_electricity_meter ?: optional($meter)->electricity_unit),
        ];
        foreach ($invoice->payment_list as $l) {
            if (preg_match('/^ค่าน้ำ\s*\((\d+)\s*-\s*(\d+)\s*=/u', $l->title, $m)) { $new['water'] = (int) $m[1]; $old['water'] = (int) $m[2]; }
            if (preg_match('/^ค่าไฟฟ้า\s*\((\d+)\s*-\s*(\d+)\s*=/u', $l->title, $m)) { $new['ele'] = (int) $m[1]; $old['ele'] = (int) $m[2]; }
        }

        return [
            'water_old' => $old['water'], 'water_new' => $new['water'],
            'ele_old'   => $old['ele'],   'ele_new'   => $new['ele'],
            'water_rate' => (float) optional($room)->water_baht_per_unit,
            'ele_rate'   => (float) optional($room)->ele_baht_per_unit,
        ];
    }

    public function move_out_receipt_update(Request $request, $id)
    {
        Perm::authorize(Perm::MOVE_OUT_EDIT, 'แก้ไขบิลย้ายออก');
        $request->validate([
            'lines'            => 'required|array|min:1',
            'lines.*.title'    => 'required|string|max:255',
            'lines.*.price'    => 'required|numeric|min:0',
            'lines.*.discount' => 'nullable|in:0,1',
            'remark'           => 'nullable|string|max:1000',
        ], [
            'lines.required'         => 'ต้องมีรายการอย่างน้อย 1 รายการ',
            'lines.*.title.required' => 'กรุณากรอกชื่อรายการให้ครบ',
            'lines.*.price.required' => 'กรุณากรอกจำนวนเงินให้ครบ',
            'lines.*.price.numeric'  => 'จำนวนเงินต้องเป็นตัวเลข',
            'lines.*.price.min'      => 'จำนวนเงินต้องไม่ติดลบ (ส่วนลดให้ติ๊ก "ส่วนลด")',
        ]);

        $row = $this->findMoveOutRow($id);
        if ($blocker = IncomeExpenses::moveOutEditBlocker($row)) {
            return response()->json(['message' => $blocker], 422);
        }
        $receipt = $row->receipt;
        $invoice = \App\Models\RentBill::find($receipt->ref_rent_bill_id);

        $lines = collect($request->lines)->map(fn ($l) => [
            'title'    => trim($l['title']),
            'price'    => round((float) $l['price'], 2),
            'discount' => (int) ($l['discount'] ?? 0) === 1 ? 1 : 0,
        ])->values();
        $old_lines = $receipt->payment_list->map(fn ($l) => [
            'title' => $l->title, 'price' => (float) $l->price, 'discount' => (int) $l->discount,
        ]);

        try {
            // 1) บิลย้ายออก + ใบเสร็จย้ายออก (เขียนรายการใหม่ทั้งชุด เลขที่เอกสารเดิม)
            PaymentList::where('ref_payment_id', $invoice->id)->where('document_type', 1)->delete();
            PaymentList::where('ref_payment_id', $receipt->id)->where('document_type', 2)->delete();
            foreach ($lines as $l) {
                foreach ([[$invoice->id, 1], [$receipt->id, 2]] as [$pid, $doc]) {
                    $pl = new PaymentList;
                    $pl->title = $l['title'];
                    $pl->price = $l['price'];
                    $pl->discount = $l['discount'];
                    $pl->ref_payment_id = $pid;
                    $pl->document_type = $doc;
                    $pl->save();
                }
            }
            $invoice->remark = $request->remark;
            $invoice->save();

            $receipt->load('payment_list');
            $total = (float) $receipt->total_amount;
            $receipt->amount = $total;
            $receipt->save();

            // 2) รายรับ-รายจ่าย: ยอดบวก = เก็บเงินผู้เช่า (รายรับ) / ติดลบ = คืนผู้เช่า (รายจ่าย) — กติกาเดียวกับตอนชำระ
            $row->type = $total < 0 ? 2 : 1;
            $row->amount = abs($total);
            $row->save();

            // 3) ชำระโดย "หักจากเงินประกัน" + ย้ายออกเสร็จแล้ว → ใบย้ายออก (สรุป) คัดลอกรายการใบนี้ไว้ (กลับเครื่องหมายส่วนลด)
            //    ลบชุดเดิมแล้วใส่ชุดใหม่ ทั้งบิลสรุปและใบเสร็จสรุป
            if ((int) $receipt->payment_channel === 7) {
                $summary = Receipt::where('ref_contract_id', $receipt->ref_contract_id)->where('ref_type_id', 7)
                                ->where('ref_status_id', '!=', 0)->latest('id')->first();
                if ($summary) {
                    foreach ([[$summary->ref_rent_bill_id, 1], [$summary->id, 2]] as [$pid, $doc]) {
                        foreach ($old_lines as $o) {
                            optional(PaymentList::where('ref_payment_id', $pid)->where('document_type', $doc)
                                ->where('title', $o['title'])->where('price', $o['price'])
                                ->where('discount', $o['discount'] ? 0 : 1)->first())->delete();
                        }
                        foreach ($lines as $l) {
                            $pl = new PaymentList;
                            $pl->title = $l['title'];
                            $pl->price = $l['price'];
                            $pl->discount = $l['discount'] ? 0 : 1;
                            $pl->ref_payment_id = $pid;
                            $pl->document_type = $doc;
                            $pl->save();
                        }
                    }
                }
            }

            // 4) ค่าปรับทรัพย์สินเสียหาย (รายงานทรัพย์สินเสียหาย) ให้ตรงกับรายการใหม่ — รูปเดิมคงไว้
            $fines = $lines->where('discount', 0)->groupBy('title')->map(fn ($g) => $g->sum('price'));
            foreach (\App\Models\DamagedAsset::where('ref_room_id', $invoice->ref_room_id)
                         ->where('ref_occupancy_id', $invoice->ref_occupancy_id)->get() as $da) {
                if (isset($fines[$da->asset_name])) {
                    $da->fine = $fines[$da->asset_name];
                    $da->save();
                } else {
                    $da->delete();
                }
            }

            DB::commit();
            return response()->json(['status' => true, 'total' => $total]);
        } catch (\Throwable $err) {
            DB::rollBack();
            report($err);
            return response()->json(['message' => 'บันทึกไม่สำเร็จ'], 500);
        }
    }

    // ===================== จัดการหมวดหมู่ (ตาราง categorys ใช้ร่วมทุกสาขา) =====================
    // หมวดของระบบ (Category::isSystem — categorys.system_key) → แก้ชื่อได้ แต่ลบไม่ได้
    public function category_list()
    {
        $used = IncomeExpenses::select('ref_category_id', DB::raw('COUNT(*) as total'))
                    ->groupBy('ref_category_id')
                    ->pluck('total', 'ref_category_id');

        $rows = Category::orderBy('id')->get()->map(function ($c) use ($used) {
            return [
                'id'        => $c->id,
                'name'      => $c->name,
                'type'      => (int) $c->type,
                'used'      => (int) ($used[$c->id] ?? 0),
                'is_system' => Category::isSystem($c),
            ];
        });

        return response()->json($rows);
    }

    public function category_save(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:225',
            'type' => 'required|in:1,2',
        ], [
            'name.required' => 'กรุณากรอกชื่อหมวดหมู่',
            'name.max'      => 'ชื่อหมวดหมู่ยาวเกินไป',
            'type.required' => 'กรุณาเลือกประเภท',
            'type.in'       => 'ประเภทไม่ถูกต้อง',
        ]);

        $name = trim($request->name);
        $duplicate = Category::where('name', $name)
                        ->when($request->id, fn ($q) => $q->where('id', '!=', $request->id))
                        ->exists();
        if ($duplicate) {
            return response()->json(['message' => 'มีหมวดหมู่ชื่อนี้อยู่แล้ว'], 422);
        }

        try {
            $category = $request->id ? Category::find($request->id) : new Category;
            if (!$category) {
                return response()->json(['message' => 'ไม่พบหมวดหมู่'], 404);
            }
            $category->name = $name;
            $category->type = (int) $request->type;
            $category->save();

            DB::commit(); // ไฟล์นี้เปิด transaction ไว้ระดับไฟล์
            return response()->json(['success' => true, 'id' => $category->id]);
        } catch (\Throwable $err) {
            DB::rollBack();
            return response()->json(['message' => 'บันทึกไม่สำเร็จ'], 500);
        }
    }

    public function category_delete($id)
    {
        $category = Category::find($id);
        if (!$category) {
            return response()->json(['message' => 'ไม่พบหมวดหมู่'], 404);
        }
        if (Category::isSystem($category)) {
            return response()->json(['message' => 'หมวดหมู่นี้เป็นหมวดของระบบ ลบไม่ได้ (แก้ไขชื่อได้)'], 422);
        }
        $used = IncomeExpenses::where('ref_category_id', $id)->count();
        if ($used > 0) {
            return response()->json(['message' => 'หมวดหมู่นี้ถูกใช้ในรายการรายรับ-รายจ่ายแล้ว '.$used.' รายการ ลบไม่ได้'], 422);
        }

        try {
            $category->delete();
            DB::commit();
            return response()->json(['success' => true]);
        } catch (\Throwable $err) {
            DB::rollBack();
            return response()->json(['message' => 'ลบไม่สำเร็จ'], 500);
        }
    }

    public function show($id)
    {
        $data['page_url'] = 'income-expenses';
        $data['income_expenses'] = IncomeExpenses::find($id);
        // return $data['income_expenses'];
        return view('income-expenses/view-expenses', $data);
    }
    public function summary_IE(Request $request)
    {
        // คิดจากรายการตามฟิลเตอร์เดียวกับตาราง (เดิมใช้ summary_calculate() = ทั้งสาขา ไม่สนฟิลเตอร์)
        $data = self::totalsOf($this->filteredQuery($request)->with('receipt.payment_list')->get() /* receipt.payment_list กัน N+1 */);

        return view('income-expenses/summary', $data);
    }

    // ยอดรวม รายรับ/รายจ่าย/คงเหลือ ของรายการที่กรองแล้ว (summary หน้าจอ + ใบสรุป PDF)
    //   ยอดต่อแถวเหมือนตาราง/Excel: รายจ่าย = amount, รายรับ = ยอดใบเสร็จ (ถอยไป total_amount); ไม่นับใบเสร็จที่ถูกยกเลิก
    public static function totalsOf($rows)
    {
        $income = 0;
        $expenses = 0;
        foreach($rows as $row){
            if ($row->receipt && (string) $row->receipt->ref_status_id === '0') {
                continue;
            }
            if ($row->type == 2){
                $expenses += abs($row->amount);
            }else{
                $income += abs($row->receipt->total_amount ?? $row->total_amount);
            }
        }

        return ['income' => $income, 'expenses' => $expenses, 'total' => $income - $expenses];
    }


    public function exportExcel(Request $request)
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        $results = IncomeExpenses::with(['receipt.payment_list', 'receipt.renter', 'room', 'user', 'category'])->where('ref_branch_id', session("branch_id"))->whereIn('type', array_keys(array_filter([1 => Perm::allowed(Perm::INCOME_VIEW), 2 => Perm::allowed(Perm::EXPENSE_VIEW)])) ?: [0])->orderBy('id','DESC');

        if(@$request->search){
            $results = $results->Where(function ($query) use ($request) {
                                    $query->where('label','LIKE','%'.$request->search.'%');
                                        // ->orWhere('email','LIKE','%'.$request->search.'%');
                                });
        }

        if(@$request->ref_category_id != "all"){
            $results = $results->Where('ref_category_id', $request->ref_category_id);
        }

        if(@$request->type != "all"){
            $results = $results->Where('type', $request->type);
        }

        $results = $this->applyRoomAndDateFilter($results, $request);

        $results = $results->get();

        // หัวรายงาน + ชื่อไฟล์ อิงตามฟิลเตอร์ที่เลือกบนหน้าจอ (เดิมใส่วันที่วันนี้ / ชื่อไฟล์เป็นเดือนก่อนหน้าเสมอ)
        //   ชื่อ: ประเภท (รายรับ/รายจ่าย) + ห้อง + หมวดหมู่ ที่กรองอยู่
        $typeName = $request->type == 1 ? 'รายรับ' : ($request->type == 2 ? 'รายจ่าย' : 'รายรับ-รายจ่าย');
        $titleParts = [$typeName];
        if(@$request->ref_room_id && $request->ref_room_id != "all"){
            $titleParts[] = $request->ref_room_id == "office"
                ? 'Office'
                : 'ห้อง '.optional(Room::find($request->ref_room_id))->name;
        }
        if(@$request->ref_category_id && $request->ref_category_id != "all"){
            $titleParts[] = 'หมวดหมู่ '.optional(Category::find($request->ref_category_id))->name;
        }
        $title = implode(' ', $titleParts);

        //   วันที่: ช่วงวันที่ที่กรองจริง (เดือนที่เลือก + ตั้งแต่/ถึง) วันเดียว = แสดงวันเดียว
        list($rangeFrom, $rangeTo) = self::dateRangeOf($request);
        if($rangeFrom && $rangeTo){
            $fromText = date('d/m/Y', strtotime($rangeFrom));
            $toText   = date('d/m/Y', strtotime($rangeTo));
            $dateText = $rangeFrom == $rangeTo ? $fromText : $fromText.' - '.$toText;
        }else{
            $dateText = 'ทั้งหมด';
        }

        // สรุปยอดด้านบน (เหมือน PDF ใบสรุปรายรับรายจ่าย) — คิดจากรายการตามฟิลเตอร์เดียวกับตาราง
        // ไม่นับใบเสร็จที่ถูกยกเลิก (ref_status_id = 0) เหมือน summary_calculate()
        $sumIncome = 0;
        $sumExpenses = 0;
        foreach($results as $row){
            if ($row->receipt && (string) $row->receipt->ref_status_id === '0') {
                continue;
            }
            if ($row->type == 2){
                $sumExpenses += abs($row->amount);
            }else{
                $sumIncome += abs($row->receipt->total_amount ?? $row->total_amount);
            }
        }

        $data =
        [
            [ Branch::find(session('branch_id'))->name ],
            [ $title ],
            [
                'รายงาน'.$typeName.'ประจำ วันที่ '.$dateText.(self::isBillMode($request) ? ' (แสดงข้อมูลตามเลขที่บิล)' : '')
            ],
            [],
            [ 'สรุป' ],
            [ 'รายรับทั้งหมด', $sumIncome ],
            [ 'รายจ่ายทั้งหมด', -$sumExpenses ],
            [ 'รวมทั้งหมด', $sumIncome - $sumExpenses ],
            [],
            // คอลัมน์เหมือนรายงาน Hoganice ทุกคอลัมน์ (9 คอลัมน์ A-I, สรุปประชุม 03/12/2569)
            [
                "วันที่",
                "เลขที่ใบเสร็จ",
                "รายละเอียด",
                "ห้อง",
                "ชื่อผู้เช่า",
                "หมวดหมู่",
                "จำนวนเงิน",
                "โดย",
                "หมายเหตุ"
            ]
        ];
        foreach($results as $key=>$row){
            // จำนวนเงินเป็นตัวเลขจริง (รายจ่ายติดลบ / ใบยกเลิก = 0) ให้ Excel รวม/กรองได้ — แสดงผลแบบ #,##0.00 เหมือน Hoganice
            $amount = IncomeExpenses::displayAmountOf($row);

            $renter = optional($row->receipt)->renter;
            $remark = in_array(trim((string) $row->remark), ['', '0', '-'], true) ? '' : trim((string) $row->remark); // "0" = ค่าเริ่มต้นในฐานข้อมูล
            if (IncomeExpenses::isCancelled($row)) {
                $remark = trim('ยกเลิกใบเสร็จแล้ว '.$remark);
            }

            $data[] = [
                        date('d/m/Y',strtotime($row->date)),
                        $row->receipt->receipt_number ?? '-',
                        @$row->label,
                        @$row->room->name,
                        $renter ? $renter->fullName() : '',
                        @$row->category->name,
                        $amount,
                        optional($row->user)->name,
                        $remark,
            ];
        }
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray($data, null, 'A1', true); // strict null: ยอด 0 ต้องแสดงเป็น 0.00 (ไม่งั้นช่องว่าง)
        $highestColumnIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($sheet->getHighestColumn());
        for ($colIndex = 1; $colIndex <= $highestColumnIndex; $colIndex++) {
            $sheet->getColumnDimension(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex))->setAutoSize(true);
        }
        $sheet->getStyle(
            'A1:' . 
            $sheet->getHighestColumn() . 
            $sheet->getHighestRow()
        )->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        // หัวรายงาน + ส่วนสรุป (แถว 1-8) ชิดซ้าย ตัวหนา / ยอดสรุปชิดขวา รูปแบบ 0,000.00
        // คอลัมน์ A-B ไม่ autosize ตามข้อความสรุป (ไม่งั้นคอลัมน์ลำดับ/วันที่กว้างเกิน) → กำหนดความกว้างเอง
        $sheet->getStyle('A1:I8')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT);
        $sheet->getStyle('A1:I8')->getFont()->setBold(true);
        $sheet->getStyle('B6:B8')->getNumberFormat()->setFormatCode('#,##0.00');
        $sheet->getStyle('B6:B8')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle('A10:I10')->getFont()->setBold(true); // หัวตาราง
        if ($sheet->getHighestRow() > 10) {
            $sheet->getStyle('G11:G'.$sheet->getHighestRow())->getNumberFormat()->setFormatCode('#,##0.00'); // จำนวนเงิน
        }
        // ห้อง / ชื่อผู้เช่า / หมายเหตุ เป็นข้อความเสมอ (กันเลขล้วนถูกแปลงเป็นตัวเลข)
        foreach (['D', 'E', 'I'] as $textCol) {
            for ($r = 11; $r <= $sheet->getHighestRow(); $r++) {
                $cell = $sheet->getCell($textCol.$r);
                $cell->setValueExplicit((string) $cell->getValue(), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            }
        }
        $sheet->getColumnDimension('A')->setAutoSize(false)->setWidth(16);
        $sheet->getColumnDimension('B')->setAutoSize(false)->setWidth(16);

        \App\Support\ExcelAlign::apply($spreadsheet); // ข้อความชิดซ้าย ตัวเลขชิดขวา
        $writer = new WriterXlsx($spreadsheet);
        // ตัดอักขระที่ใช้เป็นชื่อไฟล์ไม่ได้ (เช่น ห้อง "A/1", วันที่ 01/10/2026)
        $fileName = str_replace(['\\', '/', ':', '*', '?', '"', '<', '>', '|'], '-', $title.' '.str_replace(' - ', ' ถึง ', $dateText)).'.xlsx';
        $writer->save("upload/export_excel/".$fileName);
        return redirect("upload/export_excel/".rawurlencode($fileName));
    }
}
