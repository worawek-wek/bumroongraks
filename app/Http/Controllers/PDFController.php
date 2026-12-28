<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Controllers\LeaveController;
use App\Models\User;
use App\Models\Contract;
use App\Models\Occupancy;
use App\Models\Receipt;
use App\Models\Building;
use App\Models\RentBill;
use App\Models\Setting_bill;
use App\Models\RoomHasService;
use App\Models\PaymentList;
use App\Models\Floor;
use App\Models\Room;
use App\Models\Branch;
use App\Models\Renter;
use App\Models\Province;
use App\Models\District;
use App\Models\IncomeExpenses;
use App\Models\Subdistrict;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Mpdf\Mpdf;
use Carbon\Carbon;

DB::beginTransaction();

class PDFController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index($receipt_id)
    {
        $data['receipt'] = Receipt::find($receipt_id);

        return view('pdf/index', $data);
    }
    
    public function receipt_all($receipt_all_id)
    {
        // File::cleanDirectory(public_path('pdf')); // ลบไฟล์ทั้งหมด แต่คงโฟลเดอร์ไว้

        $receipt_all_id = explode(',', $receipt_all_id);
        $html = '';
        // return $receipt_all_id;
        foreach($receipt_all_id as $key => $id){
            $last = 0;
            if($key === array_key_last($receipt_all_id)){
                $last = 1;
            }
            $html .= $this->receipt($id, $last)->render();
        }
        return $html;
            // return $pdf;
    }
    
    public function receipt_all_download($receipt_all_id)
    {
        $html = $this->receipt_all($receipt_all_id);

        // ไฟล์ PDF สร้างฝั่งเบราว์เซอร์จาก $html ชุดเดียวกับที่พิมพ์ (public/assets/js/receipt-pdf-download.js)
        // เดิมสร้างด้วย mPDF ที่นี่ แต่ mPDF เรนเดอร์ต่างจากเบราว์เซอร์ ไฟล์ที่ดาวน์โหลดจึงหน้าตาไม่ตรงกับหน้าพิมพ์
        // ชื่อไฟล์: ใบเสร็จค่าจองห้อง-{ชื่อห้อง}-{วัน-เดือน-ปี ของใบเสร็จ}.pdf
        //   หลายห้องในครั้งเดียว (จองหลายห้อง) → ต่อชื่อห้องด้วย "_" / วันที่ใช้ของใบเสร็จใบแรก (ตรงกับ "วันที่(Date)" บนใบเสร็จ)
        $receipts = Receipt::with('room')->whereIn('id', explode(',', $receipt_all_id))->orderBy('id')->get();
        $room_names = $receipts->map(function ($r) { return optional($r->room)->name; })->filter()->unique()->implode('_');
        // ตัดอักขระที่ใช้เป็นชื่อไฟล์ไม่ได้ (เช่น ห้อง "A/1")
        $room_names = str_replace(['\\', '/', ':', '*', '?', '"', '<', '>', '|'], '-', $room_names);
        $date = optional($receipts->first())->paid_at ?: now();
        $fileName = 'ใบเสร็จค่าจองห้อง-' .($room_names !== '' ? $room_names . '-' : '') . date('d-m-Y', strtotime($date)) . '.pdf';

        return response()->json([
            'html' => $html,
            'file_name' => $fileName
        ]);
    }

    
    public function invoice_all($invoice_all_id)
    {
        // File::cleanDirectory(public_path('pdf')); // ลบไฟล์ทั้งหมด แต่คงโฟลเดอร์ไว้

        $invoice_all_id = explode(',', $invoice_all_id);
        $html = '';
        // return $invoice_all_id;
        foreach($invoice_all_id as $key => $id){
            $last = 0;
            if($key === array_key_last($invoice_all_id)){
                $last = 1;
            }
            $html .= $this->invoice($id, $last)->render();
        }
        return $html;
        
        return response()->json([
            'message' => 'PDF ถูกสร้างเรียบร้อย',
            'file_url' => asset('pdf/' . $fileName),
            'html' => $html,
            'file_name' => $fileName
        ]);
        // return $pdf;
    }

    public function receipt($receipt_id, $last = 0)
    {
        $data['setting_bill'] = Setting_bill::forBranch();
        $receipt = Receipt::find($receipt_id);
        $data['receipt'] = $receipt;
        $data['branch'] = Branch::find(session("branch_id"));
        $data['renter'] = Renter::find($receipt->ref_renter_id);
        $data['amount_thai'] = $this->convertToThaiBaht($receipt->total_amount);
        $data['last'] = $last;

        return view('pdf/receipt', $data);
    }
    // ใบเสร็จของหน้ารายรับ-รายจ่าย ใช้ template แยกจาก receipt() ปกติ
    // เพราะใบเสร็จพวกนี้ ref_renter_id / ref_contract_id = 0 (ดู IncomeExpensesController::store)
    // ถ้ายิงเข้า receipt() จะพังตรง $receipt->renter->fullName() ที่เป็น null
    public function receipt_income_expenses($id)
    {
        $income_expenses = IncomeExpenses::where('ref_branch_id', session("branch_id"))->find($id);
        if (!$income_expenses || !$income_expenses->receipt) {
            abort(404, 'ไม่พบใบเสร็จของรายการนี้');
        }
        // สิทธิ์ดูข้อมูลรายรับ (53) / รายจ่าย (55)
        \App\Support\Perm::authorize((int) $income_expenses->type === 2 ? \App\Support\Perm::EXPENSE_VIEW : \App\Support\Perm::INCOME_VIEW, 'พิมพ์ใบเสร็จของรายการนี้');

        $receipt = $income_expenses->receipt;

        // รายจ่ายเก็บยอดไว้ที่ตัวรายการ ส่วนรายรับคิดจากรายการในใบเสร็จ (ให้ตรงกับตารางและ view-expenses)
        $total = $income_expenses->type == 2
            ? $income_expenses->amount
            : ($receipt->total_amount ?? $income_expenses->total_amount);

        $data['setting_bill'] = Setting_bill::forBranch();
        $data['income_expenses'] = $income_expenses;
        $data['receipt'] = $receipt;
        $data['branch'] = Branch::find(session("branch_id"));
        $data['total'] = $total;
        $data['amount_thai'] = $this->convertToThaiBaht(abs($total));

        return view('pdf/receipt-income-expenses', $data);
    }
    public function invoice($invoice_id, $last = 1)
    {
        $data['setting_bill'] = Setting_bill::forBranch();
        
        $invoice = RentBill::find($invoice_id);

        $data['invoice'] = $invoice;
        $data['branch'] = Branch::find(session("branch_id"));
        $data['renter'] = Renter::find($invoice->room_for_rent->ref_renter_id);
        $data['amount_thai'] = $this->convertToThaiBaht($invoice->total_amount);
        $data['last'] = $last;

        if(in_array($invoice->ref_type_id, [7])){
            // ใบเสร็จ/บิลเงินประกันด้านล่างใช้เฉพาะใบย้ายออก (type 7: pdf/move-out, pdf/bad-debt)
            //   เดิมดึงทุกใบแจ้งหนี้ (~7 query/ใบ) ทั้งที่ pdf/invoice ไม่ได้ใช้ — พิมพ์หลายห้อง (invoice_all) ช้าตามจำนวนใบ
            $receipt_rent_room_deducted = Receipt::where('ref_contract_id', $invoice->ref_contract_id)->where('payment_channel', 7)->where('ref_type_id', 1)->where('paid_on_checkout', 1)->where('ref_status_id', '!=', 0)->latest()->first(); // ใบเสร็จค่าเช่าห้อง ที่ชำระโดย หักจากเงินประกัน
            $receipt_rent_room_not_deducted = Receipt::where('ref_contract_id', $invoice->ref_contract_id)->where('payment_channel', '!=', 7)->where('ref_type_id', 1)->where('paid_on_checkout', 1)->where('ref_status_id', '!=', 0)->latest()->first(); // ใบเสร็จค่าเช่าห้อง ที่ชำระปกติ ไม่ หักจากเงินประกัน

            $receipt_move_out_deducted = Receipt::where('ref_contract_id', $invoice->ref_contract_id)->where('payment_channel', 7)->where('ref_type_id', 4)->where('ref_status_id', '!=', 0)->latest()->first(); // ใบเสร็จย้ายออก ที่ชำระโดย หักจากเงินประกัน
            $receipt_bad_debt_deducted = Receipt::where('ref_contract_id', $invoice->ref_contract_id)->where('ref_type_id', 5)->where('ref_status_id', '!=', 0)->latest()->first(); // ใบเสร็จ หนี้สูญ ผู้เช่าหนี
            $receipt_move_out_not_deducted = Receipt::where('ref_contract_id', $invoice->ref_contract_id)->where('payment_channel', '!=', 7)->where('ref_type_id', 4)->where('ref_status_id', '!=', 0)->latest()->first(); // ใบเสร็จย้ายออก ที่ชำระปกติ ไม่ หักจากเงินประกัน

            $invoice_contract = RentBill::mergedDepositBill($invoice->ref_contract_id); // บิลเงินประกันคืนผู้เช่า (รวมรายการจากบิลเงินประกันทุกใบ)

            $data['receipt_rent_room_deducted'] = $receipt_rent_room_deducted;
            $data['receipt_rent_room_not_deducted'] = $receipt_rent_room_not_deducted;
            $data['receipt_move_out_deducted'] = $receipt_move_out_deducted;
            $data['receipt_bad_debt_deducted'] = $receipt_bad_debt_deducted;
            $data['receipt_move_out_not_deducted'] = $receipt_move_out_not_deducted;
            $data['invoice_contract'] = $invoice_contract;

        // คำนวนยอดสรุปการย้ายออก เริ่ม
            $receipt_rent_room_deducted_total = $receipt_rent_room_deducted->total_amount ?? 0; // ยอดใบเสร็จค่าเช่าห้อง ที่ชำระโดย หักจากเงินประกัน
            $data['receipt_rent_room_deducted_total'] = $receipt_rent_room_deducted_total;

            if($invoice->receipt[0]->move_out_type == 1){
                $receipt_move_out_deducted_total = $receipt_move_out_deducted->total_amount ?? 0; // ยอดใบเสร็จค่าเช่าห้อง ที่ชำระโดย หักจากเงินประกัน
                $data['receipt_move_out_deducted_total'] = $receipt_move_out_deducted_total;
                $cal = $invoice_contract->total_amount-$receipt_move_out_deducted_total-$receipt_rent_room_deducted_total; // บิลเงินประกันคืนผู้เช่า ลบ ยอดใบเสร็จ ที่ชำระโดย หักจากเงินประกัน
                
                $data['cal'] = $cal;
                $data['amount_thai'] = $this->convertToThaiBaht(abs($cal));
        // คำนวนยอดสรุปการย้ายออก จบ
                $data['show_summary'] = request('summary', '1') !== '0'; // ?summary=0 = แบบไม่มีสรุปยอดเงิน
                return view('pdf/move-out', $data);
            }else{
                // ยกเลิกหนี้สูญแล้ว (ReportController::badDebt_cancel → ใบย้ายออก type 7 status 0) → ห้ามพิมพ์
                if ((int) optional($invoice->receipt[0] ?? null)->ref_status_id === 0) {
                    return response()->json(['errors' => ['ใบย้ายออก(ผู้เช่าหนี) นี้ถูกยกเลิกหนี้สูญแล้ว พิมพ์ไม่ได้']], 422);
                }
                $receipt_bad_debt_deducted_total =$receipt_bad_debt_deducted->total_amount ?? 0; // ยอดใบเสร็จค่าเช่าห้อง ที่ชำระโดย หักจากเงินประกัน
                $data['receipt_bad_debt_deducted_total'] = $receipt_bad_debt_deducted_total;
                $cal = $invoice_contract->total_amount-$receipt_bad_debt_deducted_total-$receipt_rent_room_deducted_total; // บิลเงินประกันคืนผู้เช่า ลบ ยอดใบเสร็จ ที่ชำระโดย หักจากเงินประกัน
                
                $data['cal'] = $cal;
                $data['amount_thai'] = $this->convertToThaiBaht(abs($cal));
                $data['show_summary'] = request('summary', '1') !== '0'; // ?summary=0 = แบบไม่มีสรุปยอดเงิน
                return view('pdf/bad-debt', $data);
            }
        }
            return view('pdf/invoice', $data);
    }
    public function move_out_not_yet_recorded($invoice_id)
    {
        $data['setting_bill'] = Setting_bill::forBranch();
        
        $invoice = RentBill::find($invoice_id);
        
        $receipt_rent_room_deducted = Receipt::where('ref_contract_id', $invoice->ref_contract_id)->where('payment_channel', 7)->where('ref_type_id', 1)->where('paid_on_checkout', 1)->where('ref_status_id', '!=', 0)->latest()->first(); // ใบเสร็จค่าเช่าห้อง ที่ชำระโดย หักจากเงินประกัน
        $receipt_rent_room_not_deducted = Receipt::where('ref_contract_id', $invoice->ref_contract_id)->where('payment_channel', '!=', 7)->where('ref_type_id', 1)->where('paid_on_checkout', 1)->where('ref_status_id', '!=', 0)->latest()->first(); // ใบเสร็จค่าเช่าห้อง ที่ชำระปกติ ไม่ หักจากเงินประกัน

        $receipt_bad_debt_deducted = Receipt::where('ref_contract_id', $invoice->ref_contract_id)->where('payment_channel', 7)->where('ref_type_id', 4)->where('ref_status_id', '!=', 0)->latest()->first(); // ใบเสร็จย้ายออก ที่ชำระโดย หักจากเงินประกัน
        $receipt_bad_debt_not_deducted = Receipt::where('ref_contract_id', $invoice->ref_contract_id)->where('payment_channel', '!=', 7)->where('ref_type_id', 4)->where('ref_status_id', '!=', 0)->latest()->first(); // ใบเสร็จย้ายออก ที่ชำระปกติ ไม่ หักจากเงินประกัน

        $invoice_contract = RentBill::mergedDepositBill($invoice->ref_contract_id); // บิลเงินประกันคืนผู้เช่า (รวมรายการจากบิลเงินประกันทุกใบ)

        $data['invoice'] = $invoice;
        $data['receipt_rent_room_deducted'] = $receipt_rent_room_deducted;
        $data['receipt_rent_room_not_deducted'] = $receipt_rent_room_not_deducted;
        $data['receipt_bad_debt_deducted'] = $receipt_bad_debt_deducted;
        $data['receipt_bad_debt_not_deducted'] = $receipt_bad_debt_not_deducted;
        $data['invoice_contract'] = $invoice_contract;

        $data['branch'] = Branch::find(session("branch_id"));
        $data['renter'] = Renter::find($invoice->room_for_rent->ref_renter_id);
        $data['amount_thai'] = $this->convertToThaiBaht($invoice->total_amount);

        // คำนวนยอดสรุปการย้ายออก เริ่ม
            $receipt_rent_room_deducted_total = $receipt_rent_room_deducted->total_amount ?? 0; // ยอดใบเสร็จค่าเช่าห้อง ที่ชำระโดย หักจากเงินประกัน
            $receipt_bad_debt_deducted_total = $receipt_bad_debt_deducted->total_amount ?? 0; // ยอดใบเสร็จย้ายออก ที่ชำระโดย หักจากเงินประกัน
            $data['receipt_rent_room_deducted_total'] = $receipt_rent_room_deducted_total;
            // $data['receipt_bad_debt_deducted_total'] = $receipt_bad_debt_deducted_total;
            $cal = $invoice_contract->total_amount-$receipt_rent_room_deducted_total-$receipt_bad_debt_deducted_total; // บิลเงินประกันคืนผู้เช่า ลบ ยอดใบเสร็จ ที่ชำระโดย หักจากเงินประกัน
            
            $data['cal'] = $cal;
            $data['amount_thai'] = $this->convertToThaiBaht(abs($cal));
        // คำนวนยอดสรุปการย้ายออก จบ
            $data['show_summary'] = request('summary', '1') !== '0'; // ?summary=0 = แบบไม่มีสรุปยอดเงิน
            return view('pdf/move-out-not-yet-recorded', $data);
    }
    // ใบย้ายออก(ผู้เช่าหนี) ก่อนกดบันทึกย้ายออก — แท็บ "ผู้เช่าหนี" หน้าย้ายออก
    //   คิดยอดแบบเดียวกับ invoice() ตอนบันทึกแล้ว (pdf/bad-debt): เงินประกัน − ค่าเช่าที่หักจากเงินประกัน − บิลหนี้สูญ
    //   ต่างกันแค่รายการหนี้สูญมาจากบิลหนี้สูญ (RentBill type 5) แทนใบเสร็จผู้เช่าหนี (Receipt type 5) ที่ยังไม่ถูกสร้าง
    public function bad_debt_not_yet_recorded($invoice_id)
    {
        $data['setting_bill'] = Setting_bill::forBranch();

        $invoice = RentBill::findOrFail($invoice_id);

        $receipt_rent_room_deducted = Receipt::where('ref_contract_id', $invoice->ref_contract_id)->where('payment_channel', 7)->where('ref_type_id', 1)->where('paid_on_checkout', 1)->where('ref_status_id', '!=', 0)->latest()->first(); // ใบเสร็จค่าเช่าห้อง ที่ชำระโดย หักจากเงินประกัน
        $receipt_rent_room_not_deducted = Receipt::where('ref_contract_id', $invoice->ref_contract_id)->where('payment_channel', '!=', 7)->where('ref_type_id', 1)->where('paid_on_checkout', 1)->where('ref_status_id', '!=', 0)->latest()->first(); // ใบเสร็จค่าเช่าห้อง ที่ชำระปกติ
        $invoice_bad_debt = RentBill::where('ref_contract_id', $invoice->ref_contract_id)->where('ref_type_id', 5)->first(); // บิลหนี้สูญ (ตัวเดียวกับที่ move_out_submit ใช้)

        $invoice_contract = RentBill::mergedDepositBill($invoice->ref_contract_id); // บิลเงินประกัน (รวมทุกใบ)

        $data['invoice'] = $invoice;
        $data['receipt_rent_room_deducted'] = $receipt_rent_room_deducted;
        $data['receipt_rent_room_not_deducted'] = $receipt_rent_room_not_deducted;
        $data['invoice_bad_debt'] = $invoice_bad_debt;
        $data['invoice_contract'] = $invoice_contract;
        $data['branch'] = Branch::find(session("branch_id"));

        $cal = $invoice_contract->total_amount - ($invoice_bad_debt->total_amount ?? 0) - ($receipt_rent_room_deducted->total_amount ?? 0);
        $data['cal'] = $cal;
        $data['amount_thai'] = $this->convertToThaiBaht(abs($cal));
        $data['show_summary'] = request('summary', '1') !== '0'; // ?summary=0 = แบบไม่มีสรุปยอดเงิน

        return view('pdf/bad-debt-not-yet-recorded', $data);
    }
    public function overdue_invoice($room_id)
    {
        $data['setting_bill'] = Setting_bill::forBranch();
        // eager load กัน N+1 (เดิม payment_list / user / room_for_rent.room.floor.building ยิง query ทีละบิล)
        // เฉพาะบิลค่าเช่า (type 1) สถานะค้างชำระ (7) ของห้องในสาขานี้ ที่ยังมียอดคงค้าง — หนี้สูญไม่นับ (เหมือน overdue_rooms)
        $invoice = RentBill::with(['payment_list', 'user', 'room_for_rent.room.floor.building', 'receipt.payment_list'])
                            ->where('ref_room_id', $room_id)
                            ->whereHas('room.floor.building', function ($q) { $q->where('ref_branch_id', session("branch_id")); })
                            ->where('ref_type_id', 1)
                            ->where('ref_status_id', 7)
                            ->get()
                            ->filter(fn ($b) => $b->overdue_amount > 0)
                            ->values();
        if ($invoice->isEmpty()) {
            abort(404, 'ห้องนี้ไม่มีบิลค่าเช่าค้างชำระ');
        }
        $data['invoice'] = $invoice;
        $data['branch'] = Branch::find(session("branch_id"));
        $data['renter'] = Renter::find(optional($invoice[0]->room_for_rent)->ref_renter_id);
        foreach($invoice as $inv){
            $amount_thai[$inv->id] = $this->convertToThaiBaht($inv->total_amount);
            $overdue_thai[$inv->id] = $this->convertToThaiBaht($inv->overdue_amount); // ยอดคงค้าง (หักที่แบ่งจ่ายแล้ว)
        }
        $data['amount_thai'] = $amount_thai;
        $data['overdue_thai'] = $overdue_thai;

        return view('pdf/invoice-overdue', $data);
    }
    public function overdue_all(Request $request)
    {
        // คิดที่เดียวใน overdue_rooms() ใช้ร่วมกับ ตาราง/Excel/การ์ดสรุป หน้า ค้างชำระ
        // รับ search มาด้วย ให้พิมพ์ได้ตรงกับที่กรองอยู่บนหน้าจอ (เหมือนปุ่ม Excel)
        $data['list_data'] = $this->overdue_rooms(session('branch_id'), $request->search);
        
        return view('pdf/invoice-overdue-all', $data);
    }
    // พิมพ์หลายห้อง
    public function invoice_many($invoice_id)
    {
        // เลือกบิลค่าเช่า (type 1) สถานะ 7 ของสาขาปัจจุบันเหมือนเดิม
        // แต่เรนเดอร์ผ่าน invoice_all() → pdf/invoice ทีละใบ ให้หน้าตาเหมือน "พิมพ์หลายห้อง" หน้าบัญชี
        // (เดิมใช้ template แยก pdf/invoice-many ซึ่งหน้าตาไม่ตรงกับใบแจ้งหนี้ปกติ)
        $ids = RentBill::whereHas('room.floor.building', function ($query) {
                                    $query->where('ref_branch_id', session("branch_id"));
                                })
                                ->where('ref_type_id', 1)
                                ->where('ref_status_id', 7)
                                ->pluck('id');

        if ($ids->isEmpty()) {
            return response()->json(['errors' => ['ไม่มีใบแจ้งหนี้ที่ต้องพิมพ์']], 422);
        }

        return $this->invoice_all($ids->implode(','));

        $invoice_id = RentBill::with('room_for_rent')->with('payment_list')->get();
        $html_pdf = '';
        $data = [];
        foreach($invoice_id as $key => $id){
            if(!@$id->room_for_rent){
                continue;
            }
            if(!@$id->payment_list || count($id->payment_list) == 0){
                continue;
            }
            
            $data[]['invoice'] = $id;
            $data[]['branch'] = Branch::find(session("branch_id"));
            $data[]['renter'] = Renter::find($id->room_for_rent->ref_renter_id);
            $data[]['amount_thai'] = $this->convertToThaiBaht($id->total_amount);


            // $html_pdf .= $this->invoice($id->id).'<div style="page-break-before: always;"></div>';
            // if($key == 1){
            //     break;
            // }
        }
        // return $data;
        return view('pdf/invoice-many', ['data' => $data])->render();

        return $html_pdf;
    }
    public function invoice_bill($invoice_id)
    {
        // eager load กัน N+1 (เดิม total_amount / receipt.payment_list / status ยิง query ทีละแถว)
        $results = RentBill::with(['payment_list', 'receipt.payment_list', 'status'])
                                ->orderBy('rent_bills.id','DESC')
                                ->join('room_for_rents', 'rent_bills.ref_room_for_rent_id', '=', 'room_for_rents.id')
                                ->join('renters', 'room_for_rents.ref_renter_id', '=', 'renters.id')
                                ->join('rooms', 'room_for_rents.ref_room_id', '=', 'rooms.id')
                                ->join('floors', 'rooms.ref_floor_id', '=', 'floors.id')
                                ->join('buildings', 'floors.ref_building_id', '=', 'buildings.id')
                                ->where('buildings.ref_branch_id', session("branch_id"))
                                ->where('rent_bills.ref_type_id', 1)
                                ->distinct('rent_bills.id')
                                ->select('rent_bills.*', 'renters.prefix' , DB::raw('CONCAT(renters.name, " ", COALESCE(renters.surname, "")) as renter_name'), 'rooms.name as room_name', 'rooms.rent')
                                ->get();
                                
        $data['list_data'] = $results;

        return view('pdf/invoice-all', $data);
    }
    // พิมพ์ ใบสรุปรายรับรายจ่าย
    public function income_expenses_all(Request $request, $invoice_id)
    {
        // eager load กัน N+1 (เดิม receipt / receipt.payment_list / room / category / user / payment_list ยิง query ทีละแถว)
        $results = IncomeExpenses::with(['receipt.payment_list', 'room', 'category', 'user', 'payment_list'])
                                    ->where('ref_branch_id', session("branch_id"))->orderBy('id','DESC')
                                    // สิทธิ์ดูข้อมูล รายรับ (53) / รายจ่าย (55)
                                    ->whereIn('type', array_keys(array_filter([1 => \App\Support\Perm::allowed(\App\Support\Perm::INCOME_VIEW), 2 => \App\Support\Perm::allowed(\App\Support\Perm::EXPENSE_VIEW)])) ?: [0]);

        // ใช้ฟิลเตอร์ชุดเดียวกับหน้ารายรับ-รายจ่าย (ห้อง + เดือน/ช่วงวันที่ในเดือนนั้น)
        $results = IncomeExpensesController::applyRoomAndDateFilter($results, $request);

        $results = $results->get();

        // ยอดสรุปคิดจากรายการที่กรองแล้ว (เดิม summary_calculate() = ทั้งสาขา ไม่ตรงกับรายการในใบ)
        $data = IncomeExpensesController::totalsOf($results);
        
        $thaiMonths = [
            'January' => 'มกราคม',
            'February' => 'กุมภาพันธ์',
            'March' => 'มีนาคม',
            'April' => 'เมษายน',
            'May' => 'พฤษภาคม',
            'June' => 'มิถุนายน',
            'July' => 'กรกฎาคม',
            'August' => 'สิงหาคม',
            'September' => 'กันยายน',
            'October' => 'ตุลาคม',
            'November' => 'พฤศจิกายน',
            'December' => 'ธันวาคม',
        ];

        // หัวรายงาน: ช่วงวันที่ที่กรองจริง (เดือนที่เลือก + ช่วงวันที่ในเดือนนั้น)
        list($rangeFrom, $rangeTo) = IncomeExpensesController::dateRangeOf($request);
        if($rangeFrom && $rangeTo){
            $from = Carbon::parse($rangeFrom);
            $to   = Carbon::parse($rangeTo);
            $monthText = $thaiMonths[$from->format('F')] . ' ' . $from->format('Y');
            $data['month_to'] = $from->format('d') . ' - ' . $to->format('d') . ' ' . $monthText;
        }else{
            $data['month_to'] = 'ทั้งหมด';
        }
        $data['name_branch'] = Branch::find(session("branch_id"))->name;
        $data['list_data'] = $results;
        return view('pdf/income-expenses-all', $data);
    }

    public function checkCarPDF($status)
    {
        $data['name_branch'] = Branch::find(session("branch_id"))->name;
        
        $results = Room::whereHas('floor.building', function ($query) {
                            $query->where('ref_branch_id', session("branch_id"));
                        });
        // กำหนดสถานะตาม status
        if ($status == '0') {
            // ผู้เช่าเก่า
            $roomStatus = [0];
            $roomForRentStatus = [0];
        } else {
            // ผู้เช่าปัจจุบัน
            $roomStatus = [2];
            $roomForRentStatus = [1];
            $results = $results->whereIn('status', $roomStatus);
        }
        
        $results = $results->whereHas('room_for_rent_s', function($query) use ($roomForRentStatus) {
                            $query->whereIn('status', $roomForRentStatus);
                        })
                        ->whereHas('room_for_rent_s.renter.vehicles')
                        ->with(['room_for_rent_s' => function($query) use ($roomForRentStatus) {
                            $query->whereIn('status', $roomForRentStatus);
                        }, 'room_for_rent_s.renter.vehicles', 'room_for_rent_s.vehicles']) // room_for_rent_s.vehicles = ที่ view ใช้จริง (เดิมยิง query ทีละผู้เช่า)
                        // ->orderBy('id', 'DESC')
                        ->get();
        $data['list_data'] = $results;
        return view('pdf/checkcar', $data);
    }

    public function report_view_overview(Request $request)
    {
        $data['list_data'] = ReportController::overviewRows($request);
        $data['month'] = $request->month; // หัวรายงาน/ชื่อไฟล์ PDF (partials.report-pdf-heading)

        return view('pdf/report-viewOverview', $data);
    }
    public function report_deposit(Request $request)
    {
        $results = Receipt::query()
                            ->join('rooms', 'receipts.ref_room_id', '=', 'rooms.id')
                            ->join('floors', 'rooms.ref_floor_id', '=', 'floors.id')
                            ->join('buildings', 'floors.ref_building_id', '=', 'buildings.id')
                            ->leftJoin('contracts', 'receipts.ref_contract_id', '=', 'contracts.id')
                            ->leftJoin('renters', 'contracts.ref_renter_id', '=', 'renters.id')
                            ->where('buildings.ref_branch_id', session('branch_id'))
                            ->where('receipts.ref_type_id', 2)
                            ->where('receipts.ref_status_id', '!=', 0)
                            ->orderBy('rooms.name', 'ASC')
                            ->with(['payment_list', 'deposit_move_out.payment_list', 'receipt_bad_debt.payment_list', 'receipt_move_out.payment_list'])
                            ->select(
                                'receipts.*',
                                'rooms.name as room_name',
                                'contracts.contract_date as contract_date',
                                'contracts.contract_end_date as contract_end_date',
                                'contracts.security_deposit as security_deposit',
                                DB::raw("TRIM(CONCAT(COALESCE(renters.prefix,''),' ',COALESCE(renters.name,''),' ',COALESCE(renters.surname,''))) as renter_name")
                            );

        if (!empty($request->month) && preg_match('/^\d{4}-\d{2}$/', $request->month)) {
            [$year, $month] = explode('-', $request->month);
            $results = $results->whereRaw("DATE_FORMAT(COALESCE(receipts.payment_date, receipts.created_at), '%Y-%m') = ?", [sprintf('%04d-%02d', $year, $month)]); // เดือนของวันที่ชำระเงิน
        }

        // กรองสถานะ เช่าอยู่ / แจ้งย้ายออก / ย้ายออก (+ คอลัมน์ move_out_notice)
        $results = $this->applyDepositStatusFilter($results, $request->status);

        $data['list_data'] = $results->get();
        $data['month'] = $request->month;
        $data['status'] = $request->status;

        return view('pdf/report-deposit', $data);
    }
    public function report_damaged_asset(Request $request)
    {
        $results = \App\Models\DamagedAsset::query()
                    ->join('rooms', 'damaged_assets.ref_room_id', '=', 'rooms.id')
                    ->leftJoin('renters', 'damaged_assets.ref_renter_id', '=', 'renters.id')
                    ->leftJoin('users', 'damaged_assets.inspected_by', '=', 'users.id')
                    ->where('damaged_assets.ref_branch_id', session('branch_id'))
                    ->select(
                        'damaged_assets.*',
                        'rooms.name as room_name',
                        'damaged_assets.asset_name as asset_name',
                        'damaged_assets.fine as damage_price',
                        DB::raw("TRIM(CONCAT(COALESCE(renters.prefix,''),' ',COALESCE(renters.name,''),' ',COALESCE(renters.surname,''))) as renter_name"),
                        'users.name as inspector_name'
                    )
                    ->orderBy('damaged_assets.id', 'DESC');

        if (!empty($request->month) && preg_match('/^\d{4}-\d{2}$/', $request->month)) {
            [$year, $month] = explode('-', $request->month);
            $results = $results->whereYear('damaged_assets.inspected_at', $year)
                            ->whereMonth('damaged_assets.inspected_at', $month);
        }

        $data['list_data'] = $results->get();
        $data['month'] = $request->month;

        return view('pdf/report-damaged-asset', $data);
    }
    public function report_equipment_movement(Request $request)
    {
        $branch = session('branch_id');
        $hasMonth = !empty($request->month) && preg_match('/^\d{4}-\d{2}$/', $request->month);
        if ($hasMonth) { [$year, $month] = explode('-', $request->month); }

        $in = \App\Models\EquipmentStockHistorys::query()
                ->join('equipments', 'equipment_stock_historys.ref_equipment_id', '=', 'equipments.id')
                ->leftJoin('users', 'equipment_stock_historys.ref_user_id', '=', 'users.id')
                ->where('equipments.ref_branch_id', $branch)
                ->select(
                    'equipment_stock_historys.created_at as date',
                    'equipments.code as code',
                    'equipments.name as name',
                    'users.name as user_name',
                    DB::raw('0 as qty_out'),
                    'equipment_stock_historys.qty as qty_in',
                    DB::raw("NULL as room_name"),
                    DB::raw("NULL as notify_title"),
                    DB::raw("NULL as remark")
                );
        if ($hasMonth) {
            $in->whereYear('equipment_stock_historys.created_at', $year)
               ->whereMonth('equipment_stock_historys.created_at', $month);
        }

        $out = \App\Models\Notificate::query()
                ->join('equipments', 'notificates.ref_equipment_id', '=', 'equipments.id')
                ->leftJoin('rooms', 'notificates.ref_room_id', '=', 'rooms.id')
                ->leftJoin('users', 'notificates.ref_user_id', '=', 'users.id')
                ->where('equipments.ref_branch_id', $branch)
                ->where('notificates.qty', '>', 0)->where('notificates.approve', '!=', 3) // ยกเลิกการแจ้ง = คืนสต็อกแล้ว ไม่นับเป็นเบิก
                ->select(
                    'notificates.created_at as date',
                    'equipments.code as code',
                    'equipments.name as name',
                    'users.name as user_name',
                    'notificates.qty as qty_out',
                    DB::raw('0 as qty_in'),
                    'rooms.name as room_name',
                    'notificates.title as notify_title',
                    'notificates.detail as remark'
                );
        if ($hasMonth) {
            $out->whereYear('notificates.created_at', $year)
                ->whereMonth('notificates.created_at', $month);
        }

        $data['list_data'] = \App\Support\EquipmentMovementFilter::apply( // filter รายคอลัมน์ เหมือนตารางบนจอ
            $in->get()->concat($out->get())->sortByDesc('date')->values(), $request);
        $data['month'] = $request->month;

        return view('pdf/report-equipment-movement', $data);
    }
    public function report_rent_bill(Request $request)
    {
        // $results = Receipt::orderBy('rooms.id','ASC')
        //                         ->join('rent_bills', 'receipts.ref_rent_bill_id', '=', 'rent_bills.id')
        //                         ->join('renters', 'receipts.ref_renter_id', '=', 'renters.id')
        //                         ->join('rooms', 'receipts.ref_room_id', '=', 'rooms.id')
        //                         ->join('floors', 'rooms.ref_floor_id', '=', 'floors.id')
        //                         ->join('buildings', 'floors.ref_building_id', '=', 'buildings.id')
        //                         ->where('buildings.ref_branch_id', session("branch_id"))
        //                         ->where('rent_bills.ref_type_id', 1)
        //                         ->where('rent_bills.ref_status_id', 5)
        //                         ->distinct('receipts.id')
        //                         ->select('receipts.*','rent_bills.water_amount','rent_bills.electricity_amount', 'renters.prefix' , DB::raw('CONCAT(renters.name, " ", COALESCE(renters.surname, "")) as renter_name'), 'rooms.name as room_name', 'rooms.id as room_id', 'rooms.rent', 'renters.phone');
        
        // if (!empty($request->month) && preg_match('/^\d{4}-\d{2}$/', $request->month)) {
        //     [$year, $month] = explode('-', $request->month);
        //     $results = $results->where('rent_bills.year', $year)
        //                     ->where('rent_bills.month', $month);
        // }
        // eager load ทุก relation ที่ view ใช้ (เดิม N+1 ~14 query/แถว) — เหมือน ReportController::rent_bill_datatable
        $results = Receipt::with([
                                    'renter', 'user', 'status', 'room',
                                    'payment_list', 'payment_rent_room_array', 'payment_water', 'payment_electricity',
                                    'payment_car_parking_fee', 'payment_motorcycle_parking_fee',
                                    'payment_other_array', 'payment_discount_array',
                                ])
                                ->orderBy('rooms.id','ASC')
                                ->join('rent_bills', 'receipts.ref_rent_bill_id', '=', 'rent_bills.id')
                                ->join('renters', 'receipts.ref_renter_id', '=', 'renters.id')
                                ->join('rooms', 'receipts.ref_room_id', '=', 'rooms.id')
                                ->join('floors', 'rooms.ref_floor_id', '=', 'floors.id')
                                ->join('buildings', 'floors.ref_building_id', '=', 'buildings.id')
                                ->where('buildings.ref_branch_id', session("branch_id"))
                                ->where('rent_bills.ref_type_id', 1)
                                ->whereIn('rent_bills.ref_status_id', [2, 5, 7]) // 7 = แบ่งจ่ายแล้วบางส่วน (ใบเสร็จที่ชำระในเดือนนั้น)
                                ->distinct('receipts.id')
                                ->select('receipts.*','rent_bills.water_amount','rent_bills.electricity_amount', 'renters.prefix' , DB::raw('CONCAT(renters.name, " ", COALESCE(renters.surname, "")) as renter_name'), 'rooms.name as room_name', 'rooms.id as room_id', 'rooms.rent', 'renters.phone');

        if (!empty($request->month) && preg_match('/^\d{4}-\d{2}$/', $request->month)) {
            [$year, $month] = explode('-', $request->month);
            $results = $results->whereRaw("DATE_FORMAT(COALESCE(receipts.payment_date, receipts.created_at), '%Y-%m') = ?", [sprintf('%04d-%02d', $year, $month)]); // เดือนของวันที่ชำระเงิน
        }
        // dd($results);
        $data['list_data'] = $results->get();
        $data['month'] = $request->month;

        return view('pdf/report-rentBill', $data);
    }
    public function report_move_in(Request $request)
    {
        $results = Occupancy::orderBy('id','DESC')
                            ->with(['room', 'contract.renter'])
                            ->whereHas('room.floor.building', function ($query) {
                                $query->where('ref_branch_id', session("branch_id"));
                            });

        $results = $this->applyMoveInFilter($results, $request); // ห้อง + เดือน

        $results = $results->get();

        $data['query'] = request()->query();
        $data['list_data'] = $results;

        return view('pdf/report-moveIn', $data);
    }
    public function report_bad_debt(Request $request)
    {
        $results = RentBill::orderBy('rooms.name', 'ASC')
                            ->join('room_for_rents', function ($join) {
                                $join->on('rent_bills.ref_room_for_rent_id', '=', 'room_for_rents.id')
                                    ->where('room_for_rents.status', 0); // ใส่เงื่อนไขเพิ่มตรงนี้
                            })
                            ->join('rooms', 'rent_bills.ref_room_id', '=', 'rooms.id')
                            ->join('floors', 'rooms.ref_floor_id', '=', 'floors.id')
                            ->join('buildings', 'floors.ref_building_id', '=', 'buildings.id')
                            ->where('buildings.ref_branch_id', session("branch_id"))
                            ->where('rent_bills.ref_type_id', 1)
                            ->where('rent_bills.ref_status_id', '!=', 5)
                            ->whereIn('rent_bills.ref_occupancy_id', function ($q) {
                                $q->select('ref_occupancy_id')->from('receipts')
                                  ->where('ref_type_id', 7)->where('move_out_type', 2)->where('ref_status_id', 5); // ไม่นับหนี้สูญที่ยกเลิกแล้ว (status 0)
                            })
                            ->select(
                                'rent_bills.*',
                                'room_for_rents.payment_method as payment_method',
                                'room_for_rents.date_stay as date_stay',
                                'rooms.name as room_name',
                                'rooms.rent'
                            )
                            // eager load กัน N+1 (เดิม user / total_amount(payment_list) ยิง query ทีละแถว)
                            ->with(['payment_water', 'payment_list', 'user'])
                            ->distinct('rent_bills.id');

                        // ตรวจสอบว่า $request->month มีค่าและอยู่ในรูปแบบที่ถูกต้อง
        if (!empty($request->month) && preg_match('/^\d{4}-\d{2}$/', $request->month)) {
            [$year, $month] = explode('-', $request->month);
            $results = $results->where('rent_bills.year', $year)
                            ->where('rent_bills.month', $month);
        }

        $results = $results->get();

        $data['list_data'] = $results;
        $data['month'] = $request->month;

        return view('pdf/report-badDebt', $data);
    }
    public function report_income(Request $request)
    {
        
        $date = $request->date;
        $data['query'] = request()->query();
        $summary = PaymentList::selectRaw("
                                            -- TOTAL
                                            SUM(price) as total_all,

                                            -- Revenue
                                            SUM(CASE 
                                                WHEN title LIKE '%ค่าเช่าห้อง (Room rate)%' OR title LIKE '%ค่าเช่าห้อง%' OR title LIKE '%ค่าห้อง%' OR ref_room_rent_item_id IS NOT NULL 
                                                THEN price ELSE 0 END) as total_rent_room,

                                            SUM(CASE 
                                                WHEN title LIKE '%ค่าน้ำ%' 
                                                THEN price ELSE 0 END) as water,

                                            SUM(CASE 
                                                WHEN title LIKE '%ค่าไฟฟ้า%' 
                                                THEN price ELSE 0 END) as electricity,

                                            SUM(CASE 
                                                WHEN title LIKE '%ค่าทำความสะอาด%' 
                                                THEN price ELSE 0 END) as cleaning,

                                            SUM(CASE 
                                                WHEN ref_room_rent_item_id IS NULL AND title NOT LIKE '%ค่าเช่าห้อง (Room rate)%'
                                                AND title NOT LIKE '%ค่าเช่าห้อง%'
                                                AND title NOT LIKE '%ค่าห้อง%'
                                                AND title NOT LIKE '%ค่าน้ำ%'
                                                AND title NOT LIKE '%ค่าไฟฟ้า%'
                                                AND title NOT LIKE '%ค่าทำความสะอาด%'
                                                THEN price ELSE 0 END) as other,

                                            -- Payment Method 🔥
                                            SUM(CASE 
                                                WHEN receipts.payment_channel = 1 THEN price ELSE 0 END) as cash,

                                            SUM(CASE 
                                                WHEN receipts.payment_channel = 2 THEN price ELSE 0 END) as transfer,

                                            SUM(CASE 
                                                WHEN receipts.payment_channel = 3 THEN price ELSE 0 END) as credit,

                                            SUM(CASE 
                                                WHEN receipts.payment_channel > 3 THEN price ELSE 0 END) as pay_other
                                        ")
                                        ->join('receipts', 'receipts.id', '=', 'payment_lists.ref_payment_id')
                                        ->where('payment_lists.document_type', 2)
                                        ->where('payment_lists.discount', 0)
                                        ->where('receipts.ref_status_id', '!=', 0)
                                        ->whereRaw("DATE(COALESCE(receipts.payment_date, receipts.created_at)) = ?", [$date]) // วันที่ชำระเงิน
                                        ->first();

        $data += [
                    'total_all'       => $summary->total_all ?? 0,
                    'total_rent_room' => $summary->total_rent_room ?? 0,
                    'water'           => $summary->water ?? 0,
                    'electricity'     => $summary->electricity ?? 0,
                    'cleaning'        => $summary->cleaning ?? 0,
                    'other'           => $summary->other ?? 0,

                    'cash'     => $summary->cash ?? 0,
                    'transfer' => $summary->transfer ?? 0,
                    'credit'   => $summary->credit ?? 0,
                    'pay_other'=> $summary->pay_other ?? 0,
                ];
        $data['is_pdf'] = true; // ตั้งชื่อไฟล์ PDF (partials.report-pdf-filename)

        return view('report/report-income-table', $data);
    }
    public function report_tax_invoice(Request $request)
    {
        $data['query'] = request()->query();
        // ใบกำกับภาษีออกจากใบเสร็จรับเงิน (ไม่ใช่ใบแจ้งหนี้)
        $data['receipt'] = \App\Models\Receipt::where('id', $request->ref_receipt_id)
                                    ->where('ref_status_id', '!=', 0)
                                    ->first();
        $data['invoice'] = $data['receipt'] ? $data['receipt']->invoice : null;
        $data['branch'] = Branch::find(session("branch_id"));
        $data['setting_bill'] = Setting_bill::forBranch(); // ประเภทธุรกิจ: จด VAT หรือไม่ + สำนักงาน/สาขาเลขที่
        $data['is_pdf'] = true; // ตั้งชื่อไฟล์ PDF (partials.report-pdf-filename)

        return view('report/report-tax-invoice-table', $data);
    }
    
    // public function receipt()
    // {

    //     $html = view('pdf/receipt')->render();

    //     // $pdf = new \Mpdf\Mpdf();
    //     $pdf = new \Mpdf\Mpdf([
    //         'default_font_size' => 10,
    //         'default_font' => 'sarabun',
    //         'margin_top' => 3,
    //         'margin_left' => 3
    //     ]);
    //     $pdf->autoScriptToLang = true;
    //     $pdf->autoLangToFont = true;
    //     $pdf->WriteHTML($html);
    //     $pdf->Output();
    // }
    private function convertToThaiBaht($number)
    {
        $number = number_format($number, 2, '.', '');
        [$int, $dec] = explode('.', $number);

        $result = $this->readThaiNumber($int) . 'บาท';

        if ($dec == '00') {
            $result .= 'ถ้วน';
        } else {
            $result .= $this->readThaiNumber($dec) . 'สตางค์';
        }

        return $result;
    }
    public function readThaiNumber($number)
    {
        $is_negative = $number < 0;
        $number = abs((int)$number);

        $position_call = ["", "สิบ", "ร้อย", "พัน", "หมื่น", "แสน", "ล้าน"];
        $number_call = ["", "หนึ่ง", "สอง", "สาม", "สี่", "ห้า", "หก", "เจ็ด", "แปด", "เก้า"];
        $number = (string)$number;

        $result = '';
        $len = strlen($number);

        for ($i = 0; $i < $len; $i++) {
            $num = $number[$i];
            $pos = $len - $i - 1;

            if ($num == 0) continue;

            if ($pos == 0 && $num == 1 && $len > 1) {
                $result .= 'เอ็ด';
            } elseif ($pos == 1 && $num == 2) {
                $result .= 'ยี่' . $position_call[$pos];
            } elseif ($pos == 1 && $num == 1) {
                $result .= $position_call[$pos];
            } else {
                $result .= $number_call[$num] . $position_call[$pos];
            }
        }

        return $is_negative ? 'ลบ' . $result : $result;
    }


}
