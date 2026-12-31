<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Controllers\LeaveController;
use App\Models\Meter;
use App\Models\IncomeExpenses;
use App\Models\AdvanceReceipt;
use App\Models\User;
use App\Models\RoomHasService;
use App\Models\Service;
use App\Models\Discount;
use App\Models\Contract;
use App\Models\Receipt;
use App\Models\PaymentList;
use App\Models\Bank;
use App\Models\AdditionalCosts;
use App\Models\RentBill;
use App\Models\Branch;
use App\Models\Building;
use App\Models\Floor;
use App\Models\Room;
use App\Models\RoomForRents;
use App\Models\StatusRentBill;
use App\Models\StatusRoom;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as WriterXlsx;
use Carbon\Carbon;

DB::beginTransaction();

class BillController extends Controller
{
    public function index(Request $request)
    {
        // $rent = RentBill::get();
        // foreach($rent as $re){
        //     $ru = RentBill::find($re->id);
        //     $ru->total = $ru->total_amount;
        //     $ru->save();
        // }
        // return Receipt::with('payment_list')->where('ref_status_id', 5)
        //                                 ->whereHas('room.floor.building', function ($query) {
        //                                     $query->where('ref_branch_id', session("branch_id"));
        //                                 })
        //                                 ->get();
        // $invoice = RentBill::where('ref_status_id', '!=', 5)->where('ref_type_id', 1)->with(['receipt.payment_list_not_fine', 'room_for_rent.room.floor.building'])->get();
        // foreach($invoice as $inv){
        //     // return 456;
        //         // return $inv->occupancy;
        //         if($inv->occupancy == 1){
        //             continue;
        //         }
        //         $createdDay = \Carbon\Carbon::parse($inv->created_at)->day;
        //         $month_year = date('Y-m', strtotime($inv->created_at));

        //         // if ($createdDay > $inv->room_for_rent->room->start_fine_day) {
        //         //     $month_year = date('Y-m', strtotime('+1 month', strtotime($inv->created_at)));
        //         // }

        //     if (date_create(date('Y-m-d')) >= date_create($month_year.'-'.str_pad($inv->room_for_rent->room->start_fine_day, 2, '0', STR_PAD_LEFT))  &  $inv->room_for_rent->room->fine_day > 0){

        //         $title = "ค่าปรับ เกินชำระ ".date_diff(date_create($month_year.'-'.str_pad($inv->room_for_rent->room->start_fine_day, 2, '0', STR_PAD_LEFT)), date_create(date('Y-m-d')))->days.' วัน';
        //         $price = date_diff(date_create($month_year.'-'.str_pad($inv->room_for_rent->room->start_fine_day, 2, '0', STR_PAD_LEFT)), date_create(date('Y-m-d')))->days*$inv->room_for_rent->room->fine_day;
                
        //         $price = min($price, $inv->room->maximum_fine);

        //         $fine = PaymentList::where('ref_payment_id', $inv->id)->where('document_type', 1)->where('fine', 1)->first();
        //         if($fine){
        //             $pay_list = PaymentList::find($fine->id); // สร้างรายการ ค่าห้อง
        //         }else{
        //             $pay_list = new PaymentList; // สร้างรายการ ค่าห้อง
        //             $pay_list->ref_payment_id  =  $inv->id;
        //             $pay_list->document_type  =  1;
        //             $pay_list->fine  =  1;
        //         }
        //             $pay_list->title  =  $title;
        //             $pay_list->price  =  $price;
        //             $pay_list->save();                    
        //     }
        //     // return 123;
        // }
        // $this->get_update_to_current_fine();
        $this->insert_payment_advance_receipt();

        // DB::commit();
        

        // if (@$advance_receipt->balance ?? 0 > 0)
        //     <td>

        //         หักจากยอดชำระเงินล่วงหน้า

        //     </td>
        // endif

        $data['page_url'] = 'bill';
        $data['status_rent_bill'] = StatusRentBill::get();
        // ตึกเฉพาะสาขานี้ — ชั้นโหลดตามตึกที่เลือก (/get-floors) เหมือนผังห้อง
        // เดิม Building::get()/Floor::get() ได้ตึก/ชั้นทุกสาขาปนกัน → dropdown ชั้นซ้ำ "ชั้น 1, ชั้น 2, ชั้น 1, ..."
        $data['buildings'] = Building::where('ref_branch_id', session("branch_id"))->get();
        $data['floors'] = collect();
        $data['default_month'] = self::defaultBillMonth();
        try {
            $this->createNextMonthIncompleteBills(session('branch_id')); // เผื่อ scheduler บนเครื่องนี้ไม่ได้รัน
        } catch (\Throwable $e) {
            if (DB::transactionLevel() > 0) DB::rollBack();
            \Log::error('สร้างบิลไม่สมบูรณ์เดือนถัดไปไม่สำเร็จ: ' . $e->getMessage());
        }

        return view('bill/index', $data);
    }

    // เดือนเริ่มต้นของตัวกรองหน้าบิลค่าเช่า ตาม "วันที่ทำบิล" ของสาขา (ตั้งค่า → หอพักของคุณทำบิลทุกวันที่เท่าไหร่)
    //   ยังไม่ถึงวันทำบิล → เดือนปัจจุบัน ; ถึงแล้ว (>=) → เดือนถัดไป
    //   วันทำบิลเกินจำนวนวันของเดือน (เช่น 31 ในเดือน 30 วัน) → ใช้วันสุดท้ายของเดือน ; ไม่ได้ตั้งค่า → เดือนปัจจุบัน
    public static function defaultBillMonth($branch_id = null, ?Carbon $today = null)
    {
        $today = $today ?: Carbon::today();
        $billing_day = (int) Branch::where('id', $branch_id ?: session('branch_id'))->value('billing_date');
        if ($billing_day <= 0) {
            return $today->format('Y-m');
        }
        $billing_day = min($billing_day, $today->daysInMonth);
        return $today->day >= $billing_day
            ? $today->copy()->startOfMonth()->addMonth()->format('Y-m')
            : $today->format('Y-m');
    }
    // $bill_ids = บิลเฉพาะที่ต้องหักใหม่ (เช่น หลังยกเลิกเงินล่วงหน้า ถอนแถวหักออกจากบิลค้าง status 3/7)
    // ไม่ส่ง = บิลค่าเช่าที่ยังไม่สมบูรณ์ (status 3) ทั้งหมด เหมือนเดิม
    public function insert_payment_advance_receipt($bill_ids = null){

        try{
            // return 123456;
            // $room = [];

            // เดิม with(receipt..., room_for_rent.room.floor.building) ของบิลทุกสาขาแต่ไม่ได้ใช้ + query ทีละบิล 3 ครั้ง
            // → ดึงเฉพาะคอลัมน์ที่ใช้ แล้ว pre-fetch รายการ/ใบชำระล่วงหน้าครั้งเดียว (ผลลัพธ์เหมือนเดิม)
            if ($bill_ids !== null) {
                $invoice = RentBill::whereIn('id', collect($bill_ids))->whereIn('ref_status_id', [3, 7])->where('ref_type_id', 1)
                                ->whereDoesntHave('receipt')->orderBy('id')->get(['id', 'ref_occupancy_id']);
            } else {
                $invoice = RentBill::where('ref_status_id', 3)->where('ref_type_id', 1)->orderBy('id')->get(['id', 'ref_occupancy_id']);
            }
            $invoice_ids = $invoice->pluck('id');
            $has_advance_ids = $invoice_ids->isEmpty() ? collect() : PaymentList::whereIn('ref_payment_id', $invoice_ids)->where('document_type', 1)->where('title', 'หักจากยอดชำระเงินล่วงหน้า')
                                    ->pluck('ref_payment_id')->flip();
            $booking_by_bill = $invoice_ids->isEmpty() ? collect() : PaymentList::whereIn('ref_payment_id', $invoice_ids)->where('document_type', 1)->where('title', 'หักจากค่าจองห้องพัก')
                                    ->orderBy('id')->get()->groupBy('ref_payment_id');
            $occupancy_ids = $invoice->pluck('ref_occupancy_id')->filter(function ($v) { return $v !== null; })->unique()->values();
            // occupancy ที่มีเงินล่วงหน้าที่ยังใช้งาน (advance_receipts.ref_occupancy_id NOT NULL → บิลที่ไม่มี occupancy ไม่เกี่ยว)
            $occ_with_advance = $occupancy_ids->isEmpty() ? collect() : AdvanceReceipt::whereIn('ref_occupancy_id', $occupancy_ids)
                                    ->where('ref_status_id', 1)->pluck('ref_occupancy_id')->unique()->flip();

            // ยอดคงเหลือที่หักได้ต่อ occupancy — คิดจากแถวหักในบิลจริง (AdvanceReceipt::recalc) และลดลงทุกครั้งที่หักบิลในรอบนี้
            // เดิม: หักค่าเช่าเต็มจำนวนไม่สนยอดคงเหลือ + เงื่อนไข `balance ?? 0 > 0` ผ่านแม้ยอดติดลบ
            //       + บิลค้างหลายใบถูกหักเต็มทุกใบเพราะ balance ยังไม่ถูกตัดจนกว่าจะชำระ
            $available = [];
            foreach($occ_with_advance->keys() as $occ){
                $available[$occ] = AdvanceReceipt::recalc($occ); // รวมตัดยอดหักเกินในบิลค้างของข้อมูลเดิม (trimExcess)
            }
            foreach($invoice as $inv){
                    if($has_advance_ids->has($inv->id)) continue;
                    $occ = $inv->ref_occupancy_id;
                    if($occ === null || !$occ_with_advance->has($occ)) continue;

                    if(!array_key_exists($occ, $available)){
                        $available[$occ] = AdvanceReceipt::recalc($occ);
                    }
                    if($available[$occ] <= 0) continue;

                    // ค่าเช่าห้องรวมทุกแถว (บิลใหม่แยกแถวค่าเช่าห้อง + รายการค่าเช่าของสาขา) − ส่วนที่หักจากค่าจองไปแล้ว
                    $price = (float) PaymentList::where('ref_payment_id', $inv->id)->where('document_type', 1)->where('discount', 0)->whereRaw(PaymentList::rentRowSql())->sum('price');
                    $booking = optional($booking_by_bill->get($inv->id))->first();
                    if(@$booking){
                        $price -= (float) $booking->price;
                    }
                    $price = round(min(max($price, 0), $available[$occ]), 2);
                    if($price <= 0) continue;

                    $pay_list = new PaymentList;
                    $pay_list->ref_payment_id  =  $inv->id;
                    $pay_list->document_type  =  1;
                    $pay_list->title  =  AdvanceReceipt::DEDUCT_TITLE;
                    $pay_list->price  =  $price;
                    $pay_list->discount  =  1;
                    $pay_list->save();

                    $available[$occ] -= $price;
            }
            foreach(array_keys($available) as $occ){
                AdvanceReceipt::recalc($occ); // บันทึกยอดคงเหลือหลังหัก
            }
            DB::commit();
            return true;
        } catch (\Throwable $err) { // เดิม QueryException ไม่ได้ import → ไม่เคยจับ error ได้
            DB::rollBack();
            report($err);
            return false;
        }
    }
    public function get_update_to_current_fine(){

        // try{
        //     $invoice = RentBill::where('ref_status_id', '!=', 5)->where('ref_type_id', 1)->with(['receipt.payment_list_not_fine', 'room_for_rent.room.floor.building'])->get();
        //     foreach($invoice as $inv){

        //             $createdDay = \Carbon\Carbon::parse($inv->created_at)->day;
        //             $month_year = date('Y-m', strtotime($inv->created_at));

        //             // if ($createdDay > $inv->room_for_rent->room->start_fine_day) {
        //             //     $month_year = date('Y-m', strtotime('+1 month', strtotime($inv->created_at)));
        //             // }

        //         if (date_create(date('Y-m-d')) >= date_create($month_year.'-'.str_pad($inv->room_for_rent->room->start_fine_day, 2, '0', STR_PAD_LEFT))  &  $inv->room_for_rent->room->fine_day > 0){

        //             $title = "ค่าปรับ เกินชำระ ".date_diff(date_create($month_year.'-'.str_pad($inv->room_for_rent->room->start_fine_day, 2, '0', STR_PAD_LEFT)), date_create(date('Y-m-d')))->days.' วัน';
        //             $price = date_diff(date_create($month_year.'-'.str_pad($inv->room_for_rent->room->start_fine_day, 2, '0', STR_PAD_LEFT)), date_create(date('Y-m-d')))->days*$inv->room_for_rent->room->fine_day;
                    
        //             $price = min($price, $inv->room->maximum_fine);

        //             $fine = PaymentList::where('ref_payment_id', $inv->id)->where('document_type', 1)->where('fine', 1)->first();
        //             if($fine){
        //                 $pay_list = PaymentList::find($fine->id); // สร้างรายการ ค่าห้อง
        //             }else{
        //                 $pay_list = new PaymentList; // สร้างรายการ ค่าห้อง
        //                 $pay_list->ref_payment_id  =  $inv->id;
        //                 $pay_list->document_type  =  1;
        //                 $pay_list->fine  =  1;
        //             }
        //                 $pay_list->title  =  $title;
        //                 $pay_list->price  =  $price;
        //                 $pay_list->save();                    
        //         }
        //     }
        //     DB::commit();
        //     return true;
        // } catch (QueryException $err) {
        //     DB::rollBack();
        //     return false;
        // }
    }
    public function waiting_for_confirmation(Request $request)
    {
        $request['limit'] = 9999999;
        $request['re'] = 1;
        $request['ref_status_id'] = 2;
        // $data['list_data'] = RentBill::with('payment_list')
        //                                 ->where('ref_status_id', '!=', 5)
        //                                 ->whereHas('room.floor.building', function ($query) {
        //                                     $query->where('ref_branch_id', session("branch_id"));
        //                                 })
        //                                 ->where('ref_type_id', 1)
        //                                 ->get()
        //                                 ->filter(function ($bill) {
        //                                     return $bill->total_not_discount_amount >= $bill->total_amount;
        //                                 });
        $data['list_data'] = Receipt::with('payment_list')
                                        ->where('ref_status_id', 2)
                                        ->whereHas('room.floor.building', function ($query) {
                                            $query->where('ref_branch_id', session("branch_id"));
                                        })
                                        ->get()
                                        ->filter(function ($bill) {
                                            return $bill->total_amount;
                                        });
        // เรียง ชั้น → ตึก → ห้อง (จัดกลุ่มชั้นแบบผังห้อง)
        // eager load renter/invoice ที่ view ใช้ต่อแถว กัน N+1
        $data['list_data']->load(['room.floor', 'renter', 'invoice'])->each(function ($row) {
            $row->fg_floor_name = optional(optional($row->room)->floor)->name;
            $row->fg_building_id = optional(optional($row->room)->floor)->ref_building_id;
            $row->fg_room_name = optional($row->room)->name;
        });
        $data['list_data'] = $this->sortByFloorGroup($data['list_data'], 'fg_room_name');

        return view('bill/waiting-for-confirmation', $data);
    }
    
    public function datatable(Request $request)
    {
        // เรียง ตึก → ชั้น → ห้อง เพื่อจัดกลุ่มหัว "ชั้น · ตึก" แบบผังห้อง (partials.floor-group-header)
        $results = RentBill::orderBy('fg_building_id')
                                ->orderBy('fg_floor_id')
                                ->orderBy('rooms.name')
                                ->join('room_for_rents', 'rent_bills.ref_room_for_rent_id', '=', 'room_for_rents.id')
                                ->join('renters', 'room_for_rents.ref_renter_id', '=', 'renters.id')
                                ->join('rooms', 'room_for_rents.ref_room_id', '=', 'rooms.id')
                                ->join('floors', 'rooms.ref_floor_id', '=', 'floors.id')
                                ->join('buildings', 'floors.ref_building_id', '=', 'buildings.id')
                                ->where('buildings.ref_branch_id', session("branch_id"))
                                ->where('rent_bills.ref_type_id', 1)
                                // ->where('rent_bills.initial_bill', 0)
                                ->where('booking_type', 2)
                                // ไม่แสดงบิลไม่สมบูรณ์ (3) ของผู้เช่าที่ย้ายออก/ยกเลิกไปแล้ว
                                //   - ห้องว่าง (rooms.status 0) หรือ
                                //   - การเข้าพักของบิลจบแล้ว (occupancys.status 3 ยกเลิก / 4 ย้ายออก) แม้ห้องมีผู้เช่าใหม่ (เช่น A103)
                                ->where(function ($q) {
                                    $q->where('rent_bills.ref_status_id', '!=', 3)
                                      ->orWhere(function ($q2) {
                                          $q2->where('rooms.status', '!=', 0)
                                             ->whereNotExists(function ($s) {
                                                 $s->select(DB::raw(1))->from('occupancys')
                                                   ->whereColumn('occupancys.id', 'rent_bills.ref_occupancy_id')
                                                   ->whereIn('occupancys.status', [3, 4]);
                                             });
                                      });
                                })
                                ->distinct('rent_bills.id')
                                ->select('rent_bills.*', 'rent_bills.id as rent_bill_id', 'renters.prefix' , DB::raw('CONCAT(renters.name, " ", COALESCE(renters.surname, "")) as renter_name'), 'rooms.name as room_name', 'rooms.rent',
                                    'buildings.id as fg_building_id', 'buildings.name as fg_building_name', 'floors.id as fg_floor_id', 'floors.name as fg_floor_name');

        if(@$request->search){
            $results = $results->Where(function ($query) use ($request) {
                                    $query->whereRaw("CONCAT(renters.prefix ,' ' , renters.name, ' ', renters.surname) LIKE ?", ["%{$request->search}%"])
                                        ->orWhere('rooms.name','LIKE','%'.$request->search.'%');
                                });
        }
        // if(@$request->booking_type != "all"){
        //     $results = $results->whereHas('occupancy', function ($query) use ($request) {
        //                             $query->where('booking_type', $request->booking_type);
        //                         });
        // }
        if(@$request->ref_status_id != "all"){
            $results = $results->Where('rent_bills.ref_status_id','LIKE','%'.$request->ref_status_id.'%');
        }
        if(@$request->room_name){
            $results = $results->Where('rooms.name','LIKE','%'.$request->room_name.'%');
        }
        if(@$request->invoice_number){
            $results = $results->Where('rent_bills.invoice_number','LIKE','%'.$request->invoice_number.'%');
        }
        if(@$request->room_rent){
            $results = $results->Where('rent_bills.total', $request->room_rent);
        }
        if(@$request->building != "all"){
            $results = $results->Where('room_for_rents.ref_building_id', $request->building);
        }
        if(@$request->floor != "all"){
            $results = $results->Where('room_for_rents.ref_floor_id', $request->floor);
        }
        if(@$request->month){
            $results = $results->Where('rent_bills.year', explode('-', $request->month)[0])->Where('rent_bills.month', explode('-', $request->month)[1]);
        }

        $limit = 15;
        if(@$request['limit']){
            $limit = $request['limit'];
        }

        $results = $results->paginate(self::NO_PAGINATE_LIMIT, ['*'], 'page', 1); // ทั้งโปรเจ็คไม่แบ่งหน้า
        $results = $this->sortByFloorGroup($results, 'room_name'); // จัดกลุ่มชั้นแบบผังห้อง

        // eager load room/contract ที่ refreshIncompleteBillUtilities ใช้ (เฉพาะบิลสถานะ 1/3) กัน N+1
        // ไม่โหลดตอน re=1 เพื่อให้ JSON ที่ส่งกลับเหมือนเดิม
        if(!@$request->re){
            $results->getCollection()->filter(function ($r) {
                return (int)$r->ref_type_id === 1 && in_array((int)$r->ref_status_id, [1, 3]) && (int)$r->initial_bill !== 1;
            })->load(['room', 'contract']);
        }
        // ใบเสร็จทั้งหมดของบิลในหน้า (รวมใบยกเลิก เหมือนเดิม) ดึงครั้งเดียว (เดิมยิง query ทีละแถว)
        $receipts_by_bill = Receipt::with('payment_list_fine')
                                ->whereIn('ref_rent_bill_id', $results->getCollection()->pluck('rent_bill_id')->unique()->values())
                                ->get()
                                ->groupBy('ref_rent_bill_id');

        // เลขมิเตอร์ของห้องในหน้า (ใช้เช็คว่าบิลไม่สมบูรณ์จดมิเตอร์แล้วหรือยัง) ดึงครั้งเดียว key = ห้อง-ปี-เดือน
        $meters_by_key = Meter::whereIn('ref_room_id', $results->getCollection()->pluck('ref_room_id')->unique()->values())
                                ->get(['ref_room_id', 'month', 'year', 'water_unit', 'electricity_unit'])
                                ->keyBy(function ($m) { return $m->ref_room_id.'-'.(int)$m->year.'-'.(int)$m->month; });

        foreach ($results as $res) {
            $this->refreshIncompleteBillUtilities($res); // อัปเดตค่าน้ำ/ไฟ + ค่าเช่าบิลไม่สมบูรณ์ให้ยอดรวมในลิสต์ตรงกับหน้ารายละเอียด
            // บิลไม่สมบูรณ์ที่จดมิเตอร์แล้ว (เลขน้ำหรือไฟของเดือนก่อนบิล > 0) → การ์ดแสดงยอดเงินแทนคำว่า "ไม่สมบูรณ์"
            $meterDate = \Carbon\Carbon::createFromDate((int)$res->year, (int)$res->month, 1)->subMonth();
            $m = $meters_by_key->get($res->ref_room_id.'-'.$meterDate->year.'-'.$meterDate->month);
            $res->has_meter = $m && ((float)$m->water_unit > 0 || (float)$m->electricity_unit > 0);
            $this->refreshAdvanceDeduction($res);        // ยอดหักเงินล่วงหน้าตามค่าเช่าล่าสุด (เหมือนตอนเปิดดูบิล)
            $total_fine = 0;
            $receipt = $receipts_by_bill->get($res->rent_bill_id, collect());
            foreach ($receipt as $rec) {
                $total_fine += $rec->payment_list_fine->sum('price');
            }
            $res->total_fine = $total_fine; // ค่าปรับทั้งหมดของ ใบแจ้งหนี้ นี้
            // $res['totalFine'] = $res->receipt->payment_list_fine()->where('fine', 1)->sum('price');
        }
        $data['list_data'] = $results->appends(request()->query());
        $data['query'] = request()->query();
        $data['query']['limit'] = $limit;

        $data['list_data'] = $results;

        $this->insert_payment_advance_receipt();
        
        if(@$request->re){
            return $data['list_data'];
        }

        // eager load ทุก relation ที่ view ใช้ต่อแถว (status, occupancy, total_amount, total_paid_including_fine) กัน N+1
        // โหลดหลัง refresh/insert_payment_advance_receipt เพื่อให้ได้รายการล่าสุดเหมือนเดิม
        $data['list_data']->getCollection()->load(['status', 'occupancy', 'payment_list', 'receipt.payment_list']);

        // หน้า Box: สีการ์ดคิดจากสถานะบิลอย่างเดียว (bill/table) ไม่ต้องโหลดสถานะห้อง/ห้องค้างชำระแล้ว

        return view('bill/table', $data);
    }
    // เพิ่ม/แก้ไข/ลบ เฉพาะ "รายการใหม่" ที่ถูกเพิ่มจากบิลไม่สมบูรณ์ (new_list_from_incomplate = 1)
    // โดยไม่ยุ่งกับรายการระบบ (ค่าห้อง/ค่าน้ำ/ค่าไฟ ฯลฯ)
    private function syncIncompleteItems($rent_bill, $request)
    {
        // จัดการรายการเดิม (แก้ไข/ลบ) เฉพาะเมื่อฟอร์มอยู่ในโหมดแก้ไขได้เท่านั้น
        // กันกรณีผู้ใช้ที่ไม่มีสิทธิ์แก้ไข (รายการ render เป็นข้อความ ไม่มี existing_list) กดส่ง/คอนเฟิร์ม
        // แล้วทำให้รายการที่บันทึกไว้ถูกลบทิ้งทั้งหมด
        if ($request->has('manage_items')) {
            // id ของรายการเดิม (ที่เพิ่มจากบิลไม่สมบูรณ์) ที่ยังคงอยู่ในฟอร์ม
            $existing_ids = array_values(array_filter((array) $request->input('existing_list.id', []), function ($v) {
                return $v !== null && $v !== '';
            }));

            // ลบรายการที่ผู้ใช้กดลบออก (รายการ new_list_from_incomplate ที่ไม่ได้ส่งกลับมา)
            PaymentList::where('ref_payment_id', $rent_bill->id)
                ->where('document_type', 1)
                ->where('new_list_from_incomplate', 1)
                ->whereNotIn('id', count($existing_ids) ? $existing_ids : [0])
                ->delete();

            // แก้ไขรายการเดิมที่ยังคงอยู่
            $existing = (array) $request->input('existing_list', []);
            if (!empty($existing['id'])) {
                foreach ($existing['id'] as $key => $id) {
                    if ($id === null || $id === '') {
                        continue;
                    }
                    $pay_list = PaymentList::where('id', $id)
                        ->where('ref_payment_id', $rent_bill->id)
                        ->where('new_list_from_incomplate', 1)
                        ->first();
                    if ($pay_list) {
                        $pay_list->title    = $existing['title'][$key] ?? $pay_list->title;
                        $pay_list->price    = $existing['price'][$key] ?? 0;
                        $pay_list->discount = $existing['discount'][$key] ?? 0;
                        $pay_list->save();
                    }
                }
            }
        }

        // เพิ่มรายการใหม่ (ส่วนลด/รายการ ที่กดเพิ่มในฟอร์ม)
        if (@$request->payment_sd_list['title']) {
            foreach ($request->payment_sd_list['title'] as $key => $payment_sd_list_title) {
                $pay_list = new PaymentList;
                $pay_list->title  =  $payment_sd_list_title;
                $pay_list->price  =  $request->payment_sd_list['price'][$key];
                $pay_list->ref_payment_id  =  $rent_bill->id;
                $pay_list->document_type  =  1; // RentBill ใบแจ้งหนี้, ใบแจ้งชำระเงิน
                $pay_list->discount  =  $request->payment_sd_list['discount'][$key];
                $pay_list->new_list_from_incomplate  =  1;
                $pay_list->save();
            }
        }
    }

    // บันทึกการแก้ไขรายการของบิลไม่สมบูรณ์ โดย "ไม่เปลี่ยนสถานะ" (ยังไม่คอนเฟิร์ม/ส่งบิล)
    public function incomplete_save(Request $request)
    {
        try{
            $rent_bill = RentBill::find($request->id);
            // บิลสถานะ 1 (รอคอนเฟิร์ม) แก้ได้เฉพาะเจ้าของ — ตรงกับหน้าจอที่ซ่อนปุ่มแก้ไขไว้
            if ($rent_bill && $rent_bill->ref_status_id == 1 && !auth()->user()->isOwner()) {
                return response()->json([ "title"=> "เกิดข้อผิดพลาด", "text"=> "บิลนี้รอเจ้าของคอนเฟิร์ม แก้ไขไม่ได้"], 403);
            }
            $rent_bill->remark = $request->remark;

            $this->syncIncompleteItems($rent_bill, $request);

            $rent_bill->load('payment_list');
            $rent_bill->total = $rent_bill->total_amount;
            $rent_bill->save();

            // commit transaction ที่ถูกเปิดไว้ที่ระดับไฟล์ (BillController.php บรรทัด 34)
            DB::commit();
            return true;
        } catch (QueryException $err) {
            DB::rollBack();
            return false;
        }
    }

    public function incomplete_update(Request $request)
    {
        \App\Support\Perm::authorize((int) optional(RentBill::find($request->id))->ref_status_id === 1 ? \App\Support\Perm::BILL_CONFIRM : \App\Support\Perm::BILL_SEND, "คอนเฟิร์ม/ส่งบิลค่าเช่า");
        try{
            $rent_bill = RentBill::find($request->id);
            // คอนเฟิร์มบิลสถานะ 1 ได้เฉพาะเจ้าของ — ตรงกับหน้าจอที่แสดงปุ่ม "คอนเฟิร์มบิล" เฉพาะเจ้าของ
            if ($rent_bill && $rent_bill->ref_status_id == 1 && !auth()->user()->isOwner()) {
                return response()->json([ "title"=> "เกิดข้อผิดพลาด", "text"=> "คอนเฟิร์มบิลได้เฉพาะเจ้าของ"], 403);
            }

            // กด "ส่งบิล" จากบิลไม่สมบูรณ์ (3) ให้เป็นค้างชำระ (7) เลย ข้ามสถานะรอออกบิล (1)
            if($request->has('remark')){
                $rent_bill->remark = $request->remark;
            }

            if($request->water_unit){
                $rent_bill->water_amount = $request->water_amount;
                $rent_bill->water_unit = $request->water_unit;

                $pay_list = PaymentList::find($request->payment_list_id);
                $pay_list->unit  =  $request->water_unit;
                $pay_list->price  =  $request->water_amount;
                $pay_list->save();
            }

            $this->syncIncompleteItems($rent_bill, $request);

            $rent_bill->ref_status_id = 7;

            $rent_bill->load('payment_list');
            $rent_bill->total = $rent_bill->total_amount;

            $rent_bill->save();

            DB::commit();
            return true;
        } catch (QueryException $err) {
            DB::rollBack();
            return false;
        }
        //
    }
     // ชำระบิล
    public function payment_bill(Request $request) // ชำระบิล
    {
        // สิทธิ์ยืนยันการชำระเงินตามประเภทบิล (endpoint นี้ใช้ทั้งบิลค่าเช่า / ย้ายออก / แรกเข้า / ยอดค้าง)
        $rb_perm = RentBill::find($request->id);
        \App\Support\Perm::authorizeReceipt($request->ref_type_id ?: optional($rb_perm)->ref_type_id, optional($rb_perm)->ref_occupancy_id, optional($rb_perm)->id, optional($rb_perm)->ref_contract_id);
        try{
            $room = Room::find($request->ref_room_id);
            // return $request;
            // return $this->generateInvoiceCode();
            $rent_bill = RentBill::find($request->id);
            if($request->fine_paid_at){
                $rent_bill->fine_paid_at = date('Y-m-d');
            }
            // $rent_bill->payment_channel = $request->payment_channel;
            // $rent_bill->water_amount = $request->water_amount;
            // $rent_bill->water_unit = $request->water_unit;
            
            $amount = PaymentList::where('ref_payment_id', $rent_bill->id)->where('document_type', 1)->where('discount', 0)->sum('price') - PaymentList::where('ref_payment_id', $rent_bill->id)->where('document_type', 1)->where('discount', 1)->sum('price');

            $image_name = "";
            if($request->file('evidence_of_money_transfer')){
                // return 3;
                    $request->validate([
                        'evidence_of_money_transfer' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
                    ],[
                        'evidence_of_money_transfer.required' => 'กรุณาเลือกรูปภาพ',
                        'evidence_of_money_transfer.image' => 'ไฟล์ที่เลือกต้องเป็นรูปภาพเท่านั้น',
                        'evidence_of_money_transfer.mimes' => 'รูปภาพต้องเป็นไฟล์ประเภท: jpeg, png, jpg, gif หรือ webp',
                        'evidence_of_money_transfer.max' => 'ขนาดไฟล์รูปภาพต้องไม่เกิน 2MB',
                    ]);
                $file = $request->file('evidence_of_money_transfer');
                $nameExtension = $file->getClientOriginalName();
                $extension = pathinfo($nameExtension, PATHINFO_EXTENSION);
                $img_name = pathinfo($nameExtension, PATHINFO_FILENAME);
                $path = "upload/receipt/";
                $image_name = $img_name.rand().'.'.$extension;
            }
            // return 2;
            $branch = Branch::find(session("branch_id"));

            $todayDay = Carbon::now()->day; // วันที่ปัจจุบัน เช่น 14
            $payment_end_date = (int) $branch->payment_end_date; // วันที่ที่เก็บไว้ เช่น 10

            if($request->payment_channel == 1){
                $payment_date = Carbon::createFromFormat('d/m/Y', $request->payment_date)->format('Y-m-d');
            }else{
                $payment_date = Carbon::createFromFormat('d/m/Y', $request->payment_date2)->format('Y-m-d');
            }
            // แบ่งจ่ายจากจุดอื่น (แท็บสัญญาเช่า / เข้าพัก walk-in / ย้ายออก ฯลฯ — partials/split-pay-box) ส่ง ref_occupancy_id มาเอง
            // และ initial_bill = 1 เมื่อเป็นบิลแรกเข้า (ใบเสร็จต้องติดธง initial_bill เหมือน RoomController::insert_initial_bill)
            $is_initial_bill = (int) $request->initial_bill === 1;
            $receipt = new Receipt;
            $receipt->receipt_number =  $this->generateReceiptCode();
            $receipt->ref_occupancy_id  =  $request->ref_occupancy_id ?: $room->ref_occupancy_id;
            if ($is_initial_bill) {
                $receipt->initial_bill = 1;
            }
            $receipt->ref_room_id  =  $request->ref_room_id;
            $receipt->ref_rent_bill_id  =  $request->ref_rent_bill_id;
            $receipt->ref_contract_id  =  $request->ref_contract_id;
            // ref_renter_id ห้ามว่าง (บางสัญญาไม่มี contracts.ref_renter_id) — สำรองจากผู้เช่าของบิล / สัญญา แบบเดียวกับ insert_receipt
            $receipt->ref_renter_id  =  $request->ref_renter_id
                ?: (optional($rent_bill->room_for_rent)->ref_renter_id
                ?? optional(\App\Models\Contract::find($request->ref_contract_id))->ref_renter_id);
            $receipt->payment_format  =  $request->payment_format;
            $receipt->payment_channel  =  $request->payment_channel; // รูปแบบชำระเงิน 1=เงินสด / 2=โอนเงิน
            $receipt->ref_bank_id  =  $request->ref_bank_id;
            $receipt->transfer_time  =  $request->transfer_time;
            $receipt->payment_date  =  $payment_date;
            $receipt->amount  =  $amount;
            $receipt->ref_type_id  =  $request->ref_type_id;
            $receipt->paid_on_checkout  =  $request->paid_on_checkout ?? 0;
            $receipt->ref_status_id  =  5;
            $receipt->evidence_of_money_transfer  =  $image_name;
            $receipt->ref_user_id =  Auth::id();
            // หมายเหตุการชำระ (กรอกได้ทั้งจ่ายเต็มจำนวน/แบ่งจ่าย — เดิมไม่บันทึกเลย)
            $receipt->remark  =  $request->payment_remark ?? $request->remark;

            // ธงจ่ายช้า: เฉพาะบิลค่าเช่ารายเดือนปกติ (ไม่ใช่บิลแรกเข้า/เงินประกัน/บิลอื่นที่แบ่งจ่ายจากจุดอื่น)
            if ($todayDay > $payment_end_date && (int) $rent_bill->ref_type_id === 1 && !$is_initial_bill) {
                if($room->fine_day > 0){
                    $receipt->payment_on_time  =  2;
                }else{
                    $receipt->payment_on_time  =  3;
                }
            }
            $receipt->save();
            
            
            $total = Room::find($request->ref_room_id)->rent;

            if($request->payment_format == 1){
                // return $request->payment_sd_list['title'];
                foreach($rent_bill->payment_list as $payment_list){
                    $title = $payment_list->title;
                    if (strpos($payment_list->title, 'Water rate') !== false){
                        $title = $payment_list->title.number_format($payment_list->unit).' - '.($rent_bill->previous_water_unit).' = '.($payment_list->unit - ($rent_bill->previous_water_unit)).' ยูนิต)';
                    }
                    $pay_list = new PaymentList;
                    $pay_list->title  =  $title;
                    $pay_list->ref_room_rent_item_id  =  $payment_list->ref_room_rent_item_id; // คงเครื่องหมายแถวค่าเช่าห้องไว้ (ใช้แยกประเภทในรายงาน)
                    $pay_list->unit  =  $payment_list->unit;
                    $pay_list->price  =  $payment_list->price;
                    $pay_list->ref_payment_id  =  $receipt->id;
                    $pay_list->document_type  =  2;
                    $pay_list->discount  =  $payment_list->discount;
                    if ($payment_list->title && str_contains($payment_list->title, 'ค่าปรับ')) {
                        $pay_list->fine  =  1; // รายการนี้เป็นค่าปรับ
                    }
                    $pay_list->save();
                    
                    $total = $this->calculate_total($total, $payment_list->discount, $payment_list->price);
                    
                    // ยอดคงเหลือเงินล่วงหน้าคิดจากแถวหักในบิลแล้ว (AdvanceReceipt::recalc) ไม่ต้องลบซ้ำตอนชำระ
                    if($payment_list->title == AdvanceReceipt::DEDUCT_TITLE){
                        AdvanceReceipt::recalc($rent_bill->ref_occupancy_id);
                    }

                }

                if(@$request->payment_sd_list['title']){
                    foreach($request->payment_sd_list['title'] as $key => $payment_sd_list_title){

                        $pay_list = new PaymentList;
                        $pay_list->title  =  $payment_sd_list_title;
                        $pay_list->price  =  $request->payment_sd_list['price'][$key];
                        $pay_list->ref_payment_id  =  $receipt->id;
                        $pay_list->document_type  =  2; // Receipt ใบเสร็จรับเงิน
                        $pay_list->discount  =  $request->payment_sd_list['discount'][$key];

                        if ($payment_sd_list_title && str_contains($payment_sd_list_title, 'ค่าปรับ')) {
                            $pay_list->fine  =  1; // รายการนี้เป็นค่าปรับ ค่าปรับนี้จะไม่เอาไปเช็คว่าจ่ายครบไหม
                        }

                        $pay_list->save();

                        // $pay_list = new PaymentList;
                        // $pay_list->title  =  $payment_sd_list_title;
                        // $pay_list->price  =  $request->payment_sd_list['price'][$key];
                        // $pay_list->ref_payment_id  =  $rent_bill->id;
                        // $pay_list->document_type  =  1; // RentBill ใบแจ้งหนี้, ใบแจ้งชำระเงิน
                        // $pay_list->discount  =  $request->payment_sd_list['discount'][$key];
                        // $pay_list->save();
                        
                        $total = $this->calculate_total($total, $request->payment_sd_list['discount'][$key], $request->payment_sd_list['price'][$key]);
                    
                    }
                }
                $rent_bill->ref_status_id = 5;

///////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
                // TODO: ปิดการสร้างบิลค่าเช่าเดือนใหม่อัตโนมัติหลังชำระเงินไว้ก่อน เดี๋ยวมาเปิดใช้งานทีหลัง
                // $this->createMonthlyRentBill($rent_bill->id);
                            //                 $month = date('m');
                            //                 $year = date('Y');
                            //                 $check_last_inv = "INV$year$month";
                            //                 // ดึงเลขล่าสุดครั้งเดียว
                            //                 $this_rent_bill = RentBill::find($request->ref_rent_bill_id);
                            //                 $latestInvoice = RentBill::where('invoice_number', 'LIKE', $check_last_inv.'%')
                            //                                             ->lockForUpdate() // 🔒 สำคัญมาก
                            //                                             ->latest('id')
                            //                                             ->first();

                            //                 $sequence = $latestInvoice
                            //                     ? (int) substr($latestInvoice->invoice_number, -6)
                            //                     : 0;

                            //                 $r_b_room = new RentBill;  // สร้างบิลค่าเช่าห้อง สำหรับ Test
                            //                 $r_b_room->ref_occupancy_id  =  $this_rent_bill->ref_occupancy_id;
                            //                 $r_b_room->ref_room_for_rent_id  =  $this_rent_bill->ref_room_for_rent_id;
                            //                 $r_b_room->month  =  date('m', strtotime('+1 month')); // date('m', strtotime($contract_date));
                            //                 $r_b_room->year  =  date('Y', strtotime('+1 month')); //date('Y', strtotime($contract_date));
                            //                 $r_b_room->electricity_unit  =  0;
                            //                 $r_b_room->electricity_amount  =  0;
                            //                 $r_b_room->water_unit  =  0;
                            //                 $r_b_room->water_amount  =  0;
                            // $sequence++;

                            // $invoiceCode = 'INV'. $year
                            //                     . str_pad($month, 2, '0', STR_PAD_LEFT)
                            //                     . str_pad($sequence, 6, '0', STR_PAD_LEFT);

                            //                 $r_b_room->invoice_number =  $invoiceCode;
                            //                 $r_b_room->ref_room_id =  $this_rent_bill->ref_room_id;
                            //                 $r_b_room->ref_contract_id =  $this_rent_bill->ref_contract_id;
                            //                 $r_b_room->ref_status_id =  3; // 3 = ไม่สมบูรณ์ / ค้างชำระ
                            //                 $r_b_room->ref_type_id =  1; // 1 = ค่าเช่าห้อง
                            //                 $r_b_room->ref_user_id =  Auth::id();
                            //                 $r_b_room->save();

                            //                 // foreach($this_rent_bill->payment_list as $last_payment){
                            //                 //     if($last_payment->title != 'ค่าเช่าห้อง (Room rate)%'){
                            //                 //         continue;
                            //                 //     }
                            //                     $pay_list = new PaymentList;
                            //                     $pay_list->title  =  "ค่าเช่าห้อง (Room rate) $room->name เดือน ".(date('m', strtotime('+1 month')))."/".date('Y', strtotime('+1 month'));
                            //                     $pay_list->price  =  $room->rent;
                            //                     $pay_list->ref_payment_id  =  $r_b_room->id;
                            //                     $pay_list->document_type  =  1;
                            //                     // $pay_list->discount  =  $last_payment->discount;
                            //                     $pay_list->save();
                            //                 // }

                            //                 $meter = Meter::where('ref_room_id', $room->id)->where('month', date('m'))->where('year', date('Y'))->first();
                                            
                            //                 $current_month_usage_water = (int)$meter->water_unit+(int)$meter->meter_before_change-(int)$meter->start_value_of_new_meter-(int)$meter->water_unit;
                            //                 $current_month_usage_electricity = (int)$meter->electricity_unit+(int)$meter->meter_before_change-(int)$meter->start_value_of_new_meter-(int)$meter->electricity_unit;

                            //                 $pay_list = new PaymentList; // สร้างรายการ ค่าน้ำ
                            //                 $pay_list->title  =  "ค่าน้ำ (Water rate) เดือน ".(date('m', strtotime('+1 month')))." (".(int)$meter->water_unit." - ".(int)$meter->water_unit." = ".(int)$meter->water_unit-(int)$meter->water_unit." ยูนิต)"; 
                            //                 $pay_list->unit  =  (int)$meter->water_unit;
                            //                 $pay_list->price  =  $room->water_baht_per_unit*(int)$current_month_usage_water;
                            //                 $pay_list->ref_payment_id  =  $r_b_room->id;
                            //                 $pay_list->document_type  =  1;
                            //                 $pay_list->save();

                            //                 $pay_list = new PaymentList; // สร้างรายการ ค่าไฟ
                            //                 $pay_list->title  =  "ค่าไฟฟ้า (Electrical rate) เดือน ".(date('m', strtotime('+1 month')))." (".(int)$meter->electricity_unit." - ".(int)$meter->electricity_unit." = ".(int)$meter->electricity_unit-(int)$meter->electricity_unit." ยูนิต)";
                            //                 $pay_list->unit  =  (int)$meter->electricity_unit;
                            //                 $pay_list->price  =  $room->ele_baht_per_unit*(int)$current_month_usage_electricity;
                            //                 $pay_list->ref_payment_id  =  $r_b_room->id;
                            //                 $pay_list->document_type  =  1;
                            //                 $pay_list->save();
///////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////

            }else{

                foreach($request->payment_list['title'] ?? [] as $key => $payment_list_title){
                    $pay_list = new PaymentList;
                    $pay_list->title  =  $payment_list_title;
                    $pay_list->price  =  $request->payment_list['price'][$key];
                    $pay_list->ref_payment_id  =  $receipt->id;
                    $pay_list->document_type  =  2;
                    $pay_list->discount  =  $request->payment_list['discount'][$key];
                    // ส่วนลดที่เลือกมาจากใบแจ้งหนี้ (ส่วนลดของบิลเอง ซึ่งหักอยู่ในยอดบิลแล้ว) → เก็บเป็นแถวรายการราคาติดลบ
                    // เพื่อให้หักออกจากยอดที่ตัดยอดค้าง (Receipt::settled_amount) ส่วนส่วนลดที่เพิ่มเองไม่หัก
                    if (($request->payment_list['from_invoice'][$key] ?? 0) == 1 && $pay_list->discount == 1) {
                        $pay_list->discount = 0;
                        $pay_list->price = 0 - abs((float) $pay_list->price);
                    }
                    // แถวที่เลือกมาจากใบแจ้งหนี้ (ย้ายออก → แบ่งจ่าย) ส่ง ref_room_rent_item_id มาด้วย เพื่อคงการแยกประเภทค่าเช่าในรายงาน
                    $rent_item_id = $request->payment_list['ref_room_rent_item_id'][$key] ?? null;
                    if ($rent_item_id !== null && $rent_item_id !== '') {
                        $pay_list->ref_room_rent_item_id = $rent_item_id;
                    }

                    if ($payment_list_title && str_contains($payment_list_title, 'ค่าปรับ')) {
                        $pay_list->fine  =  1; // รายการนี้เป็นค่าปรับ ค่าปรับนี้จะไม่เอาไปเช็คว่าจ่ายครบไหม
                    }

                    $pay_list->save();
                }

                // เช็คว่าจ่ายครบหรือยัง: ยอดที่ตัดยอดค้างแล้วของใบเสร็จทั้งหมด >= ยอดใบแจ้งหนี้
                // (แบ่งจ่าย: ส่วนลดในใบเสร็จไม่นับเป็นยอดค้าง — ดู Receipt::settled_amount)
                $receipt_price = Receipt::with('payment_list')->where('ref_rent_bill_id', $request->id)->where('ref_status_id', '!=', 0)->get()
                    ->sum(fn ($r) => $r->settled_amount);

                $invoice_price = $rent_bill->total_amount; // ยอดรวม ใบแจ้งหนี้
                if($receipt_price >= $invoice_price){ // เช็คว่ายอดรวมใบเสร็จ ทั้งหมด เท่า ใบแจ้งหนี้หรือยัง ถ้ายอดเท่ากัน แสดงว่า จ่ายครบแล้ว
                    $rent_bill->ref_status_id = 5;
                    // บิลแรกเข้าแบ่งจ่ายครบ → ทำแบบเดียวกับชำระเต็ม (insert_initial_bill): สร้างบิลค่าเช่าเดือนถัดไป
                    if ($is_initial_bill) {
                        $create_next_bill = true;
                    }
                }
            }
            $rent_bill->total = $rent_bill->total_amount;
            $rent_bill->payment_channel = $request->payment_channel;
            // $rent_bill->ref_status_id = 2;

            $rent_bill->save();
            
            if(@$file) $file->move($path, $image_name);

            $expenses = new IncomeExpenses;
            $expenses->type  =  1;
            // บิลเงินประกัน (type 2) จ่ายจากแท็บชำระเงินผังห้อง → label เดียวกับ RoomController::insert_receipt
            $expenses->label  =  [2 => "ใบเสร็จค่าประกันห้อง", 3 => "ใบเสร็จค่าจองห้อง"][(int) $request->ref_type_id] ?? "ใบเสร็จค่าเช่าห้อง";
            $expenses->amount  =  0;
            $expenses->date  =  Carbon::now();
            $expenses->ref_room_id  =  $request->ref_room_id;
            $expenses->ref_category_id  =  0;
            $expenses->name  =  optional($receipt->renter)->fullName();
            $expenses->address  =  optional($receipt->renter)->fullThaiAddress();
            $expenses->id_card_number  =  optional($receipt->renter)->id_card_number;
            $expenses->branch  =  0;
            $expenses->phone  =  optional($receipt->renter)->phone;
            $expenses->remark  =  0;
            $expenses->ref_receipt_id  =  $receipt->id;
            $expenses->ref_user_id  =  Auth::id();
            $expenses->ref_branch_id  =  session("branch_id");
            $expenses->save();

            if (!empty($create_next_bill)) {
                $this->createMonthlyRentBill($rent_bill->id); // เรียกท้ายสุด (ภายในมี DB::commit ของตัวเอง แบบเดียวกับ insert_initial_bill)
            }

            DB::commit();
            return true;
        } catch (QueryException $err) {
            DB::rollBack();
            return false;
        }
        //
    }
    public function createMonthlyRentBill($invoice_id) // สร้างบิลค่าเช่า เดือนใหม่
    {
        $this_rent_bill = RentBill::find($invoice_id);

        $next = \Carbon\Carbon::createFromDate($this_rent_bill->year, $this_rent_bill->month, 1)->addMonth();

        $check_rent_bill = RentBill::where('ref_occupancy_id', $this_rent_bill->ref_occupancy_id)
                                        ->where('month', $next->format('m'))
                                        ->where('year', $next->format('Y'))
                                        ->exists(); // ⭐ ใช้ exists เร็วกว่า;
        if($check_rent_bill){ // ถ้ามีอยู่แล้วให้ return เลย ไม่ต้องสร้าง
            DB::commit();
            return true;
        }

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

        // เลขมิเตอร์ต้องอิงตาม "เดือนของบิล" ($next) ไม่ใช่วันที่ปัจจุบัน (date('m'))
        // เพราะบิลเก็บค่าน้ำ/ไฟของเดือนก่อนหน้า (เก็บล่วงหน้าตอนต้นเดือน)
        // เช่น บิลเดือน 8 → ตัวตั้ง=มิเตอร์เดือน 7 (บิล−1), ตัวลบ=มิเตอร์เดือน 6 (บิล−2)
        $meterDate     = $next->copy()->subMonth();    // เดือนก่อนบิล = ตัวตั้ง
        $prevMeterDate = $next->copy()->subMonths(2);   // สองเดือนก่อนบิล = ตัวลบ

        // เลขมิเตอร์เดือนก่อนบิล (ตัวตั้ง)
        $meter = Meter::where('ref_room_id', $this_rent_bill->ref_room_id)
            ->where('month', (int)$meterDate->format('m'))
            ->where('year', (int)$meterDate->format('Y'))
            ->first();
        $current_water_unit = (int) optional($meter)->water_unit;
        $current_electricity_unit = (int) optional($meter)->electricity_unit;

        // เลขมิเตอร์ตั้งต้น (ตัวลบ) = มิเตอร์สองเดือนก่อนบิล ($prevMeterDate)
        // บิลค่าน้ำ/ไฟใบแรกของผู้เช่า (เดือนนั้นยังก่อนทำสัญญา) → ใช้เลขมิเตอร์เข้าอยู่จากสัญญาแทน
        list($prev_water_unit, $prev_electricity_unit) = $this->utilityBaselineUnits(
            $this_rent_bill->ref_room_id,
            $this_rent_bill->contract,
            $prevMeterDate
        );

        // หน่วยที่ใช้ = มิเตอร์ล่าสุด − เลขตั้งต้น (รวมกรณีเปลี่ยน/มิเตอร์เต็ม)
        $current_month_usage_water = $current_water_unit + (int)optional($meter)->meter_before_change - (int)optional($meter)->start_value_of_new_meter - $prev_water_unit;
        $current_month_usage_electricity = $current_electricity_unit + (int)optional($meter)->ele_meter_before_change - (int)optional($meter)->ele_start_value_of_new_meter - $prev_electricity_unit; // ไฟใช้คอลัมน์ ele_* ของตัวเอง

        $r_b_room = new RentBill;  // สร้างบิลค่าเช่าห้อง สำหรับ Test
        $r_b_room->ref_occupancy_id  =  $this_rent_bill->ref_occupancy_id;
        $r_b_room->ref_room_for_rent_id  =  $this_rent_bill->ref_room_for_rent_id;
        $r_b_room->month  =  $next->format('m'); // date('m', strtotime($contract_date));
        $r_b_room->year  =  $next->format('Y'); //date('Y', strtotime($contract_date));
        $r_b_room->electricity_unit  =  0;
        $r_b_room->electricity_amount  =  0;
        $r_b_room->water_unit  =  0;
        $r_b_room->water_amount  =  0;
        $r_b_room->previous_water_unit  =  $prev_water_unit;
        $r_b_room->previous_electricity_unit  =  $prev_electricity_unit;
$sequence++;

$invoiceCode = 'INV'. $year
            . str_pad($month, 2, '0', STR_PAD_LEFT)
            . str_pad($sequence, 6, '0', STR_PAD_LEFT);

        $r_b_room->invoice_number =  $invoiceCode;
        $r_b_room->ref_room_id =  $this_rent_bill->ref_room_id;
        $r_b_room->ref_contract_id =  $this_rent_bill->ref_contract_id;
        $r_b_room->ref_status_id =  3; // 3 = ไม่สมบูรณ์ / ค้างชำระ
        $r_b_room->ref_type_id =  1; // 1 = ค่าเช่าห้อง
        $r_b_room->ref_user_id =  Auth::id() ?? 0; // 0 = ระบบสร้างเอง (scheduler ไม่มีผู้ใช้ล็อกอิน ; คอลัมน์ NOT NULL)
        $r_b_room->save();

        // foreach($this_rent_bill->payment_list as $last_payment){
        //     if($last_payment->title != 'ค่าเช่าห้อง (Room rate)%'){
        //         continue;
        //     }
            // ค่าเช่าห้อง + รายการค่าเช่าของสาขา แยกแถวตามที่ตั้งค่า (ให้ตรงกับที่แสดง)
            PaymentList::createRentRows($this_rent_bill->room, "ค่าเช่าห้อง (Room rate) ".$this_rent_bill->room->name." เดือน ".($next->format('m'))."/".$next->format('Y'), $r_b_room->id);
        // }

        $room = $this_rent_bill->room;

        $pay_list = new PaymentList; // สร้างรายการ ค่าน้ำ
        $pay_list->title  =  "ค่าน้ำ (Water rate) เดือน ".($meterDate->format('m'))." (".$current_water_unit." - ".$prev_water_unit." = ".$current_month_usage_water." ยูนิต)";
        $pay_list->unit  =  $current_water_unit;
        $pay_list->price  =  $this->utilityCharge(optional($room)->how_to_cal_water, $current_month_usage_water, optional($room)->water_baht_per_unit, optional($room)->minimum_water_bill, optional($room)->water_monthly_rental);
        $pay_list->ref_payment_id  =  $r_b_room->id;
        $pay_list->document_type  =  1;
        $pay_list->save();

        // มิเตอร์ไฟ 3 เฟส (ตั้งค่าหอพัก > ข้อมูลหอพัก): หน่วยที่ใช้ x ตัวคูณของสาขา ; unit เก็บเลขหน้าปัดเหมือนเดิม (ใช้เป็นเลขตั้งต้นรอบถัดไป)
        $ele_mult = \App\Models\Branch::eleMultiplierForRoom($this_rent_bill->ref_room_id);
        $pay_list = new PaymentList; // สร้างรายการ ค่าไฟ
        $pay_list->title  =  "ค่าไฟฟ้า (Electrical rate) เดือน ".($meterDate->format('m'))." ".\App\Models\Branch::eleUsageText($current_electricity_unit, $prev_electricity_unit, $current_month_usage_electricity, $ele_mult);
        $pay_list->unit  =  $current_electricity_unit;
        $pay_list->price  =  $this->utilityCharge(optional($room)->how_to_cal_ele, max(0, $current_month_usage_electricity) * $ele_mult, optional($room)->ele_baht_per_unit, optional($room)->minimum_ele_bill, optional($room)->ele_monthly_rental);
        $pay_list->ref_payment_id  =  $r_b_room->id;
        $pay_list->document_type  =  1;
        $pay_list->save();

        DB::commit();
    }

    // สร้างบิลค่าเช่า "ไม่สมบูรณ์" ตอนบันทึกมิเตอร์ (แทนการสร้างตามวันที่ทำบิลของ scheduler)
    // บิลคิดค่าน้ำ/ไฟของเดือนก่อนหน้า → บันทึกมิเตอร์เดือน X = สร้างบิลเดือน X+1 ได้เลย
    //   เช่น บันทึกมิเตอร์ พ.ย. → สร้างบิล ธ.ค. (ค่าน้ำ/ไฟ = มิเตอร์ พ.ย. − ต.ค.)
    // เฉพาะห้องรายเดือนที่มีผู้พักอาศัยและมีบิลค่าเช่าใบแรกแล้ว (ทำสัญญาแล้ว)
    // บิลขาดช่วง (เช่นบิลล่าสุด ต.ค. แต่บันทึกมิเตอร์ พ.ย.) → สร้างไล่ไปทีละเดือนจนถึงเดือนเป้าหมาย
    // บิลที่มีอยู่แล้วไม่สร้างซ้ำ — ค่าน้ำ/ไฟของบิลไม่สมบูรณ์อัปเดตเองตอนเปิดดู (refreshIncompleteBillUtilities)
    // $room_months = [room_id => [month, year], ...] (เดือน/ปีของมิเตอร์ที่บันทึก)
    // ⚠ เรียกหลัง DB::commit() ของมิเตอร์แล้วเท่านั้น (createMonthlyRentBill commit เอง + ไฟล์นี้ beginTransaction ระดับไฟล์)
    // ตั้งแต่วันที่ 1 ของเดือน M → สร้างบิลค่าเช่าไม่สมบูรณ์ (status 3) เดือน M+1 ให้ห้องรายเดือนที่มีผู้พัก
    //   ยอดน้ำ/ไฟยังเป็น 0 ได้ — บิลไม่สมบูรณ์คิดใหม่เองเมื่อบันทึกมิเตอร์/เปิดดู (refreshIncompleteBillUtilities)
    //   สร้างเฉพาะห้องที่มีผู้เช่า + สัญญายังครอบคลุมเดือนบิล (วันเริ่มสัญญา ≤ สิ้นเดือน M+1 และวันสิ้นสุดสัญญา ≥ วันที่ 1 ของ M+1 ; ไม่มีวันสิ้นสุด = ไม่จำกัด)
    //   สร้างเฉพาะห้องที่บิลค่าเช่าล่าสุดเป็นของเดือน M (ต่อกัน 1 ใบ) — ห้องที่บิลล่าสุดเก่ากว่านั้น (ข้อมูลเก่า/ขาดช่วง) ข้าม ไม่ไล่สร้างย้อนหลัง
    //   $branch_id = null → ทุกสาขา ; คืนค่า [จำนวนที่สร้าง, รายการห้องที่ข้ามเพราะบิลขาดช่วง]
    public function createNextMonthIncompleteBills($branch_id = null)
    {
        $cur = Carbon::today();
        $curVal = $cur->year * 12 + $cur->month;
        $rooms = Room::query()
            ->join('floors', 'rooms.ref_floor_id', '=', 'floors.id')
            ->join('buildings', 'floors.ref_building_id', '=', 'buildings.id')
            ->when($branch_id, fn ($q) => $q->where('buildings.ref_branch_id', $branch_id))
            ->where('rooms.status', 2)
            ->where('rooms.booking_type', 2)
            ->whereNotNull('rooms.ref_occupancy_id')
            ->get(['rooms.id', 'rooms.name', 'rooms.ref_occupancy_id', 'buildings.ref_branch_id']);

        $created = 0;
        $skipped = [];
        foreach ($rooms as $room) {
            $latest = RentBill::where('ref_occupancy_id', $room->ref_occupancy_id)
                ->where('ref_type_id', 1)
                ->orderByRaw('year DESC, month DESC')
                ->orderBy('id', 'DESC')
                ->first();
            if (!$latest) continue; // ยังไม่มีบิลตั้งต้น
            $latestVal = (int) $latest->year * 12 + (int) $latest->month;
            if ($latestVal > $curVal) continue;            // มีบิลเดือนถัดไปแล้ว
            if ($latestVal < $curVal) {                     // บิลขาดช่วง → ไม่สร้างย้อนหลัง
                $skipped[] = "สาขา {$room->ref_branch_id} ห้อง {$room->name} บิลล่าสุด {$latest->month}/{$latest->year}";
                continue;
            }
            // สัญญาของบิลล่าสุด (ไม่มี → สัญญาล่าสุดของการเข้าพักนี้) ต้องยังครอบคลุมเดือนบิลถัดไป
            $contract = Contract::find($latest->ref_contract_id)
                ?: Contract::where('ref_occupancy_id', $room->ref_occupancy_id)->orderByDesc('id')->first();
            $billStart = $cur->copy()->startOfMonth()->addMonth();
            if (!$contract
                || ($contract->contract_date && Carbon::parse($contract->contract_date)->gt($billStart->copy()->endOfMonth()))
                || ($contract->contract_end_date && Carbon::parse($contract->contract_end_date)->lt($billStart))) {
                $skipped[] = "สาขา {$room->ref_branch_id} ห้อง {$room->name} สัญญาไม่ครอบคลุมเดือน " . $billStart->format('m/Y')
                    . ($contract ? " (สัญญา {$contract->contract_date} ถึง {$contract->contract_end_date})" : ' (ไม่มีสัญญา)');
                continue;
            }
            // createMonthlyRentBill commit เอง (มี lockForUpdate ตอนออกเลขบิล) → ต้องอยู่ใน transaction
            if (DB::transactionLevel() === 0) {
                DB::beginTransaction();
            }
            try {
                $this->createMonthlyRentBill($latest->id);
                $created++;
            } catch (\Throwable $e) {
                DB::rollBack();
                \Log::error("createNextMonthIncompleteBills ห้อง {$room->id}: " . $e->getMessage());
            }
        }
        if (DB::transactionLevel() > 0) {
            DB::commit();
        }
        return [$created, $skipped];
    }

    public function createIncompleteBillsFromMeter(array $room_months)
    {
        $created = 0;
        foreach ($room_months as $room_id => $my) {
            $room = Room::find($room_id);
            if (!$room || (int) $room->status !== 2 || (int) $room->booking_type !== 2 || !$room->ref_occupancy_id) {
                continue; // ห้องว่าง/จอง/รายวัน → ไม่มีบิลค่าเช่ารายเดือน
            }

            $target = Carbon::createFromDate((int) $my[1], (int) $my[0], 1)->addMonth(); // เดือนของบิล = เดือนมิเตอร์ + 1
            $targetVal = (int) $target->format('Y') * 12 + (int) $target->format('m');

            // ไล่สร้างจากบิลล่าสุด (สูงสุด 12 รอบ กันลูปผิดปกติ)
            for ($i = 0; $i < 12; $i++) {
                $latest = RentBill::where('ref_occupancy_id', $room->ref_occupancy_id)
                    ->where('ref_type_id', 1)
                    ->orderByRaw('year DESC, month DESC')
                    ->orderBy('id', 'DESC')
                    ->first();
                if (!$latest) break; // ยังไม่ทำสัญญา/ยังไม่มีบิลตั้งต้น

                $latestVal = (int) $latest->year * 12 + (int) $latest->month;
                if ($latestVal >= $targetVal) break; // มีบิลเดือนเป้าหมายแล้ว

                // createMonthlyRentBill commit เอง → เปิด transaction ใหม่เฉพาะตอนที่ไม่มีค้างอยู่ (ห้ามซ้อน)
                if (DB::transactionLevel() === 0) {
                    DB::beginTransaction();
                }
                try {
                    $this->createMonthlyRentBill($latest->id);
                    // createMonthlyRentBill ข้ามเมื่อเดือนถัดไปมีบิลอื่นของ occupancy อยู่แล้ว → บิลล่าสุดไม่ขยับ = หยุด
                    $after = RentBill::where('ref_occupancy_id', $room->ref_occupancy_id)->where('ref_type_id', 1)
                        ->orderByRaw('year DESC, month DESC')->orderBy('id', 'DESC')->value('id');
                    if ((int) $after === (int) $latest->id) break;
                    $created++;
                } catch (\Throwable $e) {
                    DB::rollBack();
                    \Log::error("createIncompleteBillsFromMeter ห้อง {$room_id}: " . $e->getMessage());
                    break;
                }
            }
        }
        if (DB::transactionLevel() > 0) {
            DB::commit();
        }
        return $created;
    }

    // คิดราคาค่าน้ำ/ไฟตามวิธีคิดของห้อง (rooms.how_to_cal_water / how_to_cal_ele)
    //   3 = คิดตามจริง                       → units × rate
    //   4 = คิดตามจริง (คิดขั้นต่ำเป็นจำนวนเงิน) → max(units × rate, ขั้นต่ำบาท)
    //   1 = เหมาจ่ายรายเดือน                  → ค่าเหมารายเดือน (ไม่ขึ้นกับ units)
    //   อื่น ๆ / null                         → units × rate (เหมือนโหมด 3)
    private function utilityCharge($mode, $units, $ratePerUnit, $minimumBaht, $monthlyRental)
    {
        $units  = max(0, (int) $units);
        $actual = $units * (float) $ratePerUnit;
        switch ((int) $mode) {
            case 1:  return (float) $monthlyRental;
            case 4:  return max($actual, (float) $minimumBaht);
            default: return $actual;
        }
    }

    // เลขมิเตอร์ "ตั้งต้น" (ตัวลบ) ของบิลค่าน้ำ/ไฟ = มิเตอร์เดือน (บิล−2)
    // ยกเว้นเดือนนั้นอยู่ "ก่อนเดือนที่ทำสัญญา" = ยังไม่ใช่ช่วงของผู้เช่ารายนี้
    //   → ใช้ "เลขมิเตอร์เข้าอยู่" ที่เก็บไว้ในสัญญา (contracts.water/electricity_meter_start_living) แทน
    // เดิมตอนทำสัญญา/แก้ไขสัญญาจะเขียนเลขเข้าอยู่ทับมิเตอร์เดือนก่อน แต่เลิกทำแล้ว
    // เพื่อให้เมนูมิเตอร์มีเฉพาะเลขที่เจ้าหน้าที่กรอกเอง
    // คืนค่า [เลขตั้งต้นน้ำ, เลขตั้งต้นไฟ]
    private function utilityBaselineUnits($room_id, $contract, $prevMeterDate)
    {
        $contract_date = optional($contract)->contract_date;
        if($contract_date){
            $contract_month = \Carbon\Carbon::parse($contract_date)->startOfMonth();
            if($prevMeterDate->copy()->startOfMonth()->lt($contract_month)){
                return [
                    (int) $contract->water_meter_start_living,
                    (int) $contract->electricity_meter_start_living,
                ];
            }
        }

        $prevMeter = Meter::where('ref_room_id', $room_id)
            ->where('month', (int)$prevMeterDate->format('m'))
            ->where('year', (int)$prevMeterDate->format('Y'))
            ->first();

        return [
            (int) optional($prevMeter)->water_unit,
            (int) optional($prevMeter)->electricity_unit,
        ];
    }

    // รีเฟรชค่าน้ำ/ค่าไฟของบิลที่ "ยังไม่สมบูรณ์" ให้อิงเลขมิเตอร์ตามเดือนของบิลเสมอ
    // ตัวตั้ง = มิเตอร์เดือน (บิล−1), ตัวลบ = มิเตอร์เดือน (บิล−2) — คำนวณสดทุกครั้ง ไม่พึ่ง previous_*_unit ที่เก็บไว้
    public function refreshIncompleteBillUtilities($invoice)
    {
        if(!$invoice) return;
        if((int)$invoice->ref_type_id !== 1) return;                 // เฉพาะบิลค่าเช่าห้อง
        if(!in_array((int)$invoice->ref_status_id, [1, 3])) return;  // เฉพาะบิลที่ยังไม่สมบูรณ์/ค้างชำระ
        if((int)$invoice->initial_bill === 1) return;                // บิลแรกเข้าไม่คิดค่าน้ำ/ไฟ

        $this->refreshIncompleteBillRent($invoice); // ค่าเช่าห้อง/รายการค่าเช่าของสาขา ให้ตรงกับหน้าตั้งค่าห้องปัจจุบัน

        // เลขมิเตอร์อิงเดือนของบิล ไม่ใช่วันที่ปัจจุบัน (บิลเก็บค่าน้ำ/ไฟของเดือนก่อน)
        // เช่น บิลเดือน 8 → ตัวตั้ง=มิเตอร์เดือน 7 (บิล−1), ตัวลบ=มิเตอร์เดือน 6 (บิล−2)
        $billDate      = \Carbon\Carbon::createFromDate((int)$invoice->year, (int)$invoice->month, 1);
        $meterDate     = $billDate->copy()->subMonth();    // เดือนก่อนบิล = ตัวตั้ง
        $prevMeterDate = $billDate->copy()->subMonths(2);   // สองเดือนก่อนบิล = ตัวลบ

        $meter = Meter::where('ref_room_id', $invoice->ref_room_id)
            ->where('month', (int)$meterDate->format('m'))
            ->where('year', (int)$meterDate->format('Y'))
            ->first();
        if(!$meter) return;

        $current_water_unit = (int) $meter->water_unit;
        $current_electricity_unit = (int) $meter->electricity_unit;

        // ตัวลบ = มิเตอร์เดือน (บิล−2) เช่น บิลเดือน 8 → เดือน 7 − เดือน 6
        // บิลค่าน้ำ/ไฟใบแรกของผู้เช่า (เดือนนั้นยังก่อนทำสัญญา) → ใช้เลขมิเตอร์เข้าอยู่จากสัญญาแทน
        // แก้เลขแรกเข้าในสัญญาแล้วยอดบิลที่ยังไม่สมบูรณ์จะอัปเดตตามทันที
        list($prev_water_unit, $prev_electricity_unit) = $this->utilityBaselineUnits(
            $invoice->ref_room_id,
            $invoice->contract,
            $prevMeterDate
        );

        $usage_water = $current_water_unit + (int)$meter->meter_before_change - (int)$meter->start_value_of_new_meter - $prev_water_unit;
        $usage_electricity = $current_electricity_unit + (int)$meter->ele_meter_before_change - (int)$meter->ele_start_value_of_new_meter - $prev_electricity_unit; // ไฟใช้คอลัมน์ ele_* ของตัวเอง

        $room = $invoice->room;

        $waterPl = PaymentList::where('ref_payment_id', $invoice->id)->where('document_type', 1)->where('title', 'like', '%Water rate%')->first();
        if($waterPl){
            $waterPl->title = "ค่าน้ำ (Water rate) เดือน ".$meterDate->format('m')." (".$current_water_unit." - ".$prev_water_unit." = ".$usage_water." ยูนิต)";
            $waterPl->unit  = $current_water_unit;
            $waterPl->price = $this->utilityCharge(optional($room)->how_to_cal_water, $usage_water, optional($room)->water_baht_per_unit, optional($room)->minimum_water_bill, optional($room)->water_monthly_rental);
            $waterPl->save();
        }

        $elePl = PaymentList::where('ref_payment_id', $invoice->id)->where('document_type', 1)->where('title', 'like', '%Electrical rate%')->first();
        if($elePl){
            $ele_mult = \App\Models\Branch::eleMultiplierForRoom($invoice->ref_room_id); // มิเตอร์ไฟ 3 เฟส
            $elePl->title = "ค่าไฟฟ้า (Electrical rate) เดือน ".$meterDate->format('m')." ".\App\Models\Branch::eleUsageText($current_electricity_unit, $prev_electricity_unit, $usage_electricity, $ele_mult);
            $elePl->unit  = $current_electricity_unit;
            $elePl->price = $this->utilityCharge(optional($room)->how_to_cal_ele, max(0, $usage_electricity) * $ele_mult, optional($room)->ele_baht_per_unit, optional($room)->minimum_ele_bill, optional($room)->ele_monthly_rental);
            $elePl->save();
        }
    }

    // ซิงก์แถวค่าเช่าของบิลที่ยังไม่สมบูรณ์ (เรียกจาก refreshIncompleteBillUtilities — ผ่านเงื่อนไข type 1 / status 1,3 / ไม่ใช่บิลแรกเข้า แล้ว)
    // ให้ตรงกับ Room::rent_breakdown (ค่าเช่าห้อง rooms.rent + room_has_rent_items) เหมือนตอนสร้างบิล (PaymentList::createRentRows)
    // แก้ราคาในหน้าตั้งค่าห้องแล้ว เปิดบิลที่ยังไม่สมบูรณ์จะได้ยอดใหม่ทันที; บิลที่มีใบเสร็จแล้วไม่แตะ
    public function refreshIncompleteBillRent($invoice)
    {
        $room = $invoice->room;
        if(!$room) return;
        if(Receipt::where('ref_rent_bill_id', $invoice->id)->where('ref_status_id', '!=', 0)->exists()) return;

        $rows = PaymentList::where('ref_payment_id', $invoice->id)->where('document_type', 1)->where('discount', 0)
                    ->whereRaw(PaymentList::rentRowSql())->orderBy('id')->get();
        if($rows->isEmpty()) return; // บิลที่ไม่มีแถวค่าเช่า ไม่สร้างเพิ่มเอง

        $breakdown = collect($room->rent_breakdown);

        // บิลเก่าเก็บค่าเช่ารวมเป็นแถวเดียว (ref_room_rent_item_id NULL) → อัปเดตยอดรวม (หน้าแสดงผลแยกแถวเองผ่าน rentRowsOfBillItem)
        if($rows->count() == 1 && is_null($rows->first()->ref_room_rent_item_id)){
            $total = round((float) $breakdown->sum('price'), 2);
            if(round((float) $rows->first()->price, 2) != $total){
                $rows->first()->price = $total;
                $rows->first()->save();
            }
            return;
        }

        // จับคู่ตาม ref_room_rent_item_id (0 หรือแถว "ค่าเช่าห้อง (Room rate)" ที่ไม่มีรหัส = ค่าเช่าห้อง)
        $byItem = $rows->keyBy(function ($r) {
            return is_null($r->ref_room_rent_item_id) ? 0 : (int) $r->ref_room_rent_item_id;
        });
        $keep = [];
        foreach($breakdown as $b){
            $item_id = (int) $b['ref_room_rent_item_id'];
            $price = round((float) $b['price'], 2);
            $row = $byItem->get($item_id);
            if($row){
                if(round((float) $row->price, 2) != $price){
                    $row->price = $price;
                    $row->save();
                }
            }else{
                $row = new PaymentList;
                $row->title = $b['name'];
                $row->price = $price;
                $row->ref_payment_id = $invoice->id;
                $row->document_type = 1;
                $row->ref_room_rent_item_id = $item_id;
                $row->save();
            }
            $keep[] = $row->id;
        }
        // รายการค่าเช่าของสาขาที่ห้องนี้ไม่มีแล้ว (ราคา 0 / ถูกลบ) → ลบออกจากบิล (ไม่ลบแถวค่าเช่าห้อง)
        foreach($rows as $r){
            if(!in_array($r->id, $keep) && (int) $r->ref_room_rent_item_id > 0){
                $r->delete();
            }
        }
        $invoice->unsetRelation('payment_list');
    }

    // คำนวณแถว "หักจากยอดชำระเงินล่วงหน้า" ของบิลใบนี้ใหม่ตอนเปิดดู
    // = ค่าเช่า (rentRowSql) − ค่าจองที่หักแล้ว แต่ไม่เกินเงินล่วงหน้าคงเหลือ (ไม่นับยอดที่บิลใบนี้หักไว้เอง)
    // เฉพาะบิลค่าเช่าที่ยังไม่ชำระและยังไม่มีใบเสร็จ (มีใบเสร็จแล้ว = ยอดถูกใช้ไปแล้ว ห้ามแก้)
    public function refreshAdvanceDeduction($invoice)
    {
        if(!$invoice || !$invoice->ref_occupancy_id) return;
        if((int)$invoice->ref_type_id !== 1) return;
        if(!in_array((int)$invoice->ref_status_id, [1, 3, 7])) return;
        if(Receipt::where('ref_rent_bill_id', $invoice->id)->where('ref_status_id', '!=', 0)->exists()) return;

        $occ = $invoice->ref_occupancy_id;
        $row = PaymentList::where('ref_payment_id', $invoice->id)->where('document_type', 1)->where('title', AdvanceReceipt::DEDUCT_TITLE)->first();
        $total_advance = (float) AdvanceReceipt::where('ref_occupancy_id', $occ)->where('ref_status_id', 1)->sum('amount');
        if(!$row && $total_advance <= 0) return; // ไม่มีเงินล่วงหน้าเกี่ยวข้อง

        // ยอดที่ยังหักได้ (ไม่นับแถวของบิลนี้) — ยอดหักเกินในบิลเก่าที่ชำระแล้วไม่กินเงินก้อนที่รับทีหลัง (AdvanceReceipt::allocate)
        $available = max(AdvanceReceipt::availableExcludingBill($occ, $invoice->id), 0);

        $price = (float) PaymentList::where('ref_payment_id', $invoice->id)->where('document_type', 1)->where('discount', 0)->whereRaw(PaymentList::rentRowSql())->sum('price');
        $booking = PaymentList::where('ref_payment_id', $invoice->id)->where('document_type', 1)->where('title', 'หักจากค่าจองห้องพัก')->orderBy('id')->first();
        if($booking){
            $price -= (float) $booking->price;
        }
        $price = round(min(max($price, 0), $available), 2);

        if($price <= 0){
            if($row) $row->delete();
        }elseif($row){
            if(round((float) $row->price, 2) != $price){
                $row->price = $price;
                $row->save();
            }
        }else{
            $row = new PaymentList;
            $row->ref_payment_id  =  $invoice->id;
            $row->document_type  =  1;
            $row->title  =  AdvanceReceipt::DEDUCT_TITLE;
            $row->price  =  $price;
            $row->discount  =  1;
            $row->save();
        }

        AdvanceReceipt::recalc($occ);
        $invoice->unsetRelation('payment_list');
    }

    public function calculate_total($total, $discount, $price)
    {
        if($discount == 0){
            $total += $price;
        }else{
            $total -= $price;
        }
        return $total;
    }
    public function invoice($id)
    {

        $data['page_url'] = 'bill';
        $invoice = RentBill::with(['receipt.payment_list_not_fine', 'receipt.payment_list', 'receipt.user', 'cancel_receipt.payment_list', 'cancel_receipt.user', 'cancel_receipt.user_cancel', 'room_for_rent.room.floor.building'])->find($id); // เพิ่ม receipt.payment_list/user ที่ view ใช้ต่อใบเสร็จ กัน N+1
        $this->refreshIncompleteBillUtilities($invoice); // อัปเดตค่าน้ำ/ไฟให้เป็นเลขมิเตอร์ปัจจุบันก่อนแสดง
        $this->refreshAdvanceDeduction($invoice);        // คำนวณยอดหักเงินล่วงหน้าของบิลนี้ใหม่
        DB::commit();
        $receipt = Receipt::where('ref_rent_bill_id', $id)->get();
        $fine_invoice = PaymentList::where('ref_payment_id', $id)->where('document_type', 1)->where('fine', 1)->first();
        $data['fine_invoice_price'] = 0;
        if(@$fine_invoice){
            $data['fine_invoice_price'] = $fine_invoice->price;
        }
        $invoice_fine = PaymentList::where('ref_payment_id', $id)->where('document_type', 1)->where('fine', 1)->first();
        $data['fine_price'] = $invoice_fine->price ?? 0;
        if(@$receipt){
            foreach($receipt as $rec){
                $fine = PaymentList::where('ref_payment_id', $rec->id)->where('document_type', 2)->where('fine', 1)->first();
                if(@$fine){
                    $data['fine_price'] = $invoice_fine->price - $fine->price;
                }
            }
        }
        $contract = Contract::find($invoice->ref_contract_id);
        $data['expenses'] = AdditionalCosts::where('ref_rent_bill_id', $id)->get();
        $data['invoice'] = $invoice;
        $data['contract'] = $contract;
        $data['bank'] = Bank::get();
        $data['days'] = [
            'Sunday'    => 'อาทิตย์',
            'Monday'    => 'จันทร์',
            'Tuesday'   => 'อังคาร',
            'Wednesday' => 'พุธ',
            'Thursday'  => 'พฤหัสบดี',
            'Friday'    => 'ศุกร์',
            'Saturday'  => 'เสาร์',
        ];
        
        $prevMonth = (int)$invoice->month - 1;
        $prevYear = (int)$invoice->year;

        if ($prevMonth < 1) {
            $prevMonth = 12;
            $prevYear -= 1;
        }

        $prevMonth = str_pad($prevMonth, 2, '0', STR_PAD_LEFT);
        
        $data['meterPrevious'] = Meter::where('ref_room_id', $contract->ref_room_id)->where('month', $prevMonth)->where('year', $prevYear)->first();

        if(in_array($invoice->ref_status_id,[1,3])){
            return view('bill/incomplete', $data);
        }
        // if($invoice->ref_status_id == 7){
            return view('bill/payment', $data);
        // }
        // return view('bill/invoice', $data);
    }
    public function bill_summary()
    {
        $summary = $this->summary(session("branch_id"));
        $summary['cash_wait_for_confirm'] = number_format($summary['cash_wait_for_confirm']);
        $summary['transfer'] = number_format($summary['transfer']);
        return $summary;
    }
    
    public function cancel(Request $request)
    {
        // ยกเลิกบิลได้เฉพาะเจ้าของสาขา (ปุ่มซ่อนไว้แล้ว แต่ยิง URL ตรงได้)
        if (!auth()->user()->isOwner()) {
            return response()->json([ "title"=> "เกิดข้อผิดพลาด", "text"=> "คุณไม่มีสิทธิ์ยกเลิกบิล"], 403);
        }
        try{

            $rent_bill = RentBill::whereIn('id', $request->id)->where('ref_status_id', 7)->whereDoesntHave('receipt')->update(['ref_status_id' => 3]);
            // foreach($rent_bill as $bill){
            //         $bill->ref_status_id = 1;
            //         $bill->save();
            // }

            DB::commit();
            return true;
        } catch (QueryException $err) {
            DB::rollBack();
            return false;
        }
        //
    }
    public function change_status_bill(Request $request, $id)
    {
        try{
            if($id == 'all'){
                Receipt::where('ref_status_id', 2)->update(['ref_status_id'=> 5]);
                $bills = RentBill::with(['receipt.payment_list', 'payment_list'])
                                    ->where('ref_status_id', 2)
                                    ->get();

                foreach ($bills as $bill) {
                    if ($bill->total_not_discount_amount >= $bill->total_amount) {
                        foreach ($bills as $bill) {
                            if ($bill->total_not_discount_amount >= $bill->total_amount) {
                                $bill->ref_status_id = $request->status;
                                $bill->save();
                            }
                        }
                    }
                }
                DB::commit();
                return true;
            }

            $update = RentBill::whereIn('id', explode(',', $id));
            $update->update(['ref_status_id' => $request->status]);

            DB::commit();
            return true;
        } catch (QueryException $err) {
            DB::rollBack();
            return false;
        }
        //
    }
    public function cancel_receipt(Request $request, $id)
    {
        if (($r_lock = Receipt::find($id)) && \App\Support\Perm::isUncancellableReceipt($r_lock)) { abort(403, \App\Support\Perm::uncancellableMessage($r_lock)); }
        if (($r_perm = Receipt::find($id)) && \App\Support\Perm::deniedReceipt($r_perm, "cancel")) { abort(403, \App\Support\Perm::message("ยกเลิกการชำระเงิน")); }
        // return $request;
        try{
                $re_del = Receipt::find($id);
                $re_del->ref_status_id = 0;
                $re_del->ref_user_cancel_id = Auth::id();
                $re_del->cancel_remark = $request->remark; // เหตุผลการยกเลิก (เก็บแยกจาก remark เดิมของใบเสร็จ)
                $re_del->save();

                // รายการรายรับของใบเสร็จนี้ "ไม่ลบ" — คงไว้เป็นแถว "ยกเลิกแล้ว" ยอด 0.00 ในหน้ารายรับ-รายจ่าย
                // (แบบเดียวกับยกเลิกจากหน้ารายรับ-รายจ่าย ; ยอดสรุป/กราฟทุกที่ไม่นับใบเสร็จที่ยกเลิกอยู่แล้ว)

                $rent_bill = RentBill::find($re_del->ref_rent_bill_id);
                // if(count($rent_bill->receipt) == 0){
                if ($rent_bill) { // ใบเสร็จบางประเภทไม่มีบิล
                   $rent_bill->ref_status_id = 7;
                   $rent_bill->save();
                }

                    // DB::commit();
                    // return [ 'rent_bill_id' => $rent_bill->id ];
                // }

            DB::commit();
            return true;
        } catch (QueryException $err) {
            DB::rollBack();
            return false;
        }
        //
    }
    public function delete_receipt(Request $request, $id)
    {
        if (($r_lock = Receipt::find($id)) && \App\Support\Perm::isUncancellableReceipt($r_lock)) { abort(403, \App\Support\Perm::uncancellableMessage($r_lock)); }
        if (($r_perm = Receipt::find($id)) && \App\Support\Perm::deniedReceipt($r_perm, "cancel")) { abort(403, \App\Support\Perm::message("ยกเลิกการชำระเงิน")); }
        // return $request;
        try{
                $re_del = Receipt::find($id);

                PaymentList::where('ref_payment_id', $re_del->id)->where('document_type', 2)->delete();
                
                IncomeExpenses::where('ref_receipt_id', $id)->delete();

                $re_del?->delete();
                
                $rent_bill = RentBill::find($re_del->ref_rent_bill_id);
                // if(count($rent_bill->receipt) == 0){
                   $rent_bill->ref_status_id = 7;
                   $rent_bill->save();
                   
                    // DB::commit();
                    // return [ 'rent_bill_id' => $rent_bill->id ];
                // }

            DB::commit();
            return true;
        } catch (QueryException $err) {
            DB::rollBack();
            return false;
        }
        //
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
    // เดือนที่เลือกในหน้าบิล (input month = "Y-m") → Carbon วันที่ 1 ของเดือน ; ไม่ส่งมา/รูปแบบผิด = เดือนเริ่มต้นของหน้าบิล
    // ใช้ '!' กัน createFromFormat เติมวันที่ปัจจุบัน (วันที่ 31 → ล้นไปเดือนถัดไป)
    private function exportBillMonth(Request $request)
    {
        $month = (string) $request->input('month', '');
        if (preg_match('/^\d{4}-\d{2}$/', $month)) {
            return Carbon::createFromFormat('!Y-m', $month);
        }
        $default = self::defaultBillMonth(session('branch_id'));
        return $default instanceof Carbon ? $default->copy()->startOfMonth() : Carbon::createFromFormat('!Y-m', (string) $default);
    }

    // query บิลค่าเช่าของ export Excel — เงื่อนไขเดียวกับรายการหน้าบิล (datatable) ทุกตัวกรอง
    // ต่างกันแค่ขอบเขตสาขา (สาขานี้ / ทั้งโครงการ ?scope=project) ; ไม่เรียก refreshIncompleteBillUtilities (export อ่านอย่างเดียว)
    private function exportBillRows(Request $request, Carbon $month)
    {
        $results = RentBill::orderBy('fg_building_id')
                                ->orderBy('fg_floor_id')
                                ->orderBy('rooms.name')
                                ->join('room_for_rents', 'rent_bills.ref_room_for_rent_id', '=', 'room_for_rents.id')
                                ->join('renters', 'room_for_rents.ref_renter_id', '=', 'renters.id')
                                ->join('rooms', 'room_for_rents.ref_room_id', '=', 'rooms.id')
                                ->join('floors', 'rooms.ref_floor_id', '=', 'floors.id')
                                ->join('buildings', 'floors.ref_building_id', '=', 'buildings.id')
                                ->whereIn('buildings.ref_branch_id', $this->exportBranchIds()) // สาขานี้ / ทั้งโครงการ (?scope=project)
                                ->where('rent_bills.ref_type_id', 1)
                                ->where('booking_type', 2)
                                // ไม่เอาบิลไม่สมบูรณ์ (3) ของผู้เช่าที่ย้ายออก/ยกเลิกไปแล้ว (เหมือน datatable)
                                ->where(function ($q) {
                                    $q->where('rent_bills.ref_status_id', '!=', 3)
                                      ->orWhere(function ($q2) {
                                          $q2->where('rooms.status', '!=', 0)
                                             ->whereNotExists(function ($s) {
                                                 $s->select(DB::raw(1))->from('occupancys')
                                                   ->whereColumn('occupancys.id', 'rent_bills.ref_occupancy_id')
                                                   ->whereIn('occupancys.status', [3, 4]);
                                             });
                                      });
                                })
                                ->where('rent_bills.year', $month->year)
                                ->where('rent_bills.month', $month->month)
                                ->distinct('rent_bills.id')
                                ->select('rent_bills.*', 'rent_bills.id as rent_bill_id', 'renters.prefix', DB::raw('CONCAT(renters.name, " ", COALESCE(renters.surname, "")) as renter_name'),
                                    'rooms.name as room_name', 'rooms.id as room_id', 'rooms.rent', 'renters.phone', 'buildings.ref_branch_id as export_branch_id',
                                    'buildings.id as fg_building_id', 'buildings.name as fg_building_name', 'floors.id as fg_floor_id', 'floors.name as fg_floor_name');

        if(@$request->search){
            $results->where(function ($query) use ($request) {
                $query->whereRaw("CONCAT(renters.prefix ,' ' , renters.name, ' ', renters.surname) LIKE ?", ["%{$request->search}%"])
                    ->orWhere('rooms.name','LIKE','%'.$request->search.'%');
            });
        }
        if(@$request->ref_status_id && $request->ref_status_id != "all"){
            $results->where('rent_bills.ref_status_id','LIKE','%'.$request->ref_status_id.'%');
        }
        if(@$request->room_name){
            $results->where('rooms.name','LIKE','%'.$request->room_name.'%');
        }
        if(@$request->invoice_number){
            $results->where('rent_bills.invoice_number','LIKE','%'.$request->invoice_number.'%');
        }
        if(@$request->room_rent){
            $results->where('rent_bills.total', $request->room_rent);
        }
        if(@$request->building && $request->building != "all"){
            $results->where('room_for_rents.ref_building_id', $request->building);
        }
        if(@$request->floor && $request->floor != "all"){
            $results->where('room_for_rents.ref_floor_id', $request->floor);
        }

        // จัดกลุ่มชั้นแบบผังห้อง ลำดับเดียวกับหน้าจอ
        return $this->sortByFloorGroup($results->get(), 'room_name');
    }

    public function export_excel(Request $request)
    {
        $month = $this->exportBillMonth($request);
        // ยอดเงินใช้ยอดที่บันทึกในรายการบิล (payment_lists) — หน้ารายการบิลรีเฟรชยอดบิลไม่สมบูรณ์ทุกครั้งที่โหลด (ทุก 1 นาที)
        // ปุ่มนี้อยู่บนหน้านั้น ยอดใน Excel จึงตรงกับที่แสดงบนจอ โดย export ไม่ต้องเขียนข้อมูล
        $results = $this->exportBillRows($request, $month);
        $branch = Branch::find(session("branch_id"));
        $isProject = $this->exportIsProject(); // ทั้งโครงการ → เพิ่มคอลัมน์สาขา + รวมคอลัมน์บริการทุกสาขา (จับคู่ตามชื่อบริการ)

        $service = $isProject
                    ? Service::whereIn('ref_branch_id', $this->exportBranchIds())->orderBy('id')->pluck('name')->unique()->values()->toArray()
                    : Service::where('ref_branch_id', session("branch_id"))
                            ->pluck('name')
                            ->toArray();
        

        $data_1 = [
            "ห้อง",
            "ค่าเช่าห้อง",
            "ค่าน้ำประปา",
            "ค่าไฟฟ้า",
        ];
        $data_2 = [
            "ค่าปรับ",
            "รวม",
            "หมายเหตุ",
            "มิเตอร์น้ำก่อน",
            "มิเตอร์น้ำหลัง",
            "มิเตอร์ไฟฟ้าก่อน",
            "มิเตอร์ไฟฟ้าหลัง",
            "ชื่อ",
            "ที่อยู่",
            "เลขประจำตัวผู้เสียภาษี",
            "สำนักงานสาขา",
            "เบอร์โทร"
        ];

        $data =  [
                    [
                        $isProject ? $this->exportScopeName() : $branch->name
                    ],
                    [
                        "บิลค่าเช่าห้องเดือน ".$month->format('m-Y')
                    ],
                    array_merge($isProject ? ["สาขา"] : [], $data_1, $service, $data_2)

                ];
        // eager load กัน N+1 (room_monthly_rent → room.room_has_rent_item, total_amount → payment_list, ที่อยู่ → room_for_rent.renter)
        $results->load(['payment_list', 'payment_rent_room_array', 'room_for_rent.renter']);
        // ค่าปรับของทุกบิลดึงครั้งเดียว (เดิม query ทีละแถว)
        $fine_by_bill = $results->isEmpty() ? collect() : PaymentList::whereIn('ref_payment_id', $results->pluck('id')->unique()->values())
                            ->where('document_type', 1)->where('fine', 1)->orderBy('id')->get()->groupBy('ref_payment_id');
        // เลขมิเตอร์ [ก่อน, หลัง] จากรายการค่าน้ำ/ไฟในบิล "(หลัง - ก่อน = หน่วย ยูนิต)" — บิลไม่สมบูรณ์อัปเดตรายการนี้ ไม่ได้อัปเดตคอลัมน์ใน rent_bills
        // ไม่มีรายการ/อ่านไม่ได้ → ใช้คอลัมน์ previous_*_unit / *_unit ของบิล
        $meterUnits = function ($pl, $prev, $cur) {
            if ($pl && preg_match('/\(\s*(-?[\d.]+)\s*-\s*(-?[\d.]+)\s*=/', (string) $pl->title, $mm)) {
                return [(float) $mm[2], (float) $mm[1]];
            }
            return [(float) $prev, (float) ($pl && $pl->unit !== null ? $pl->unit : $cur)];
        };
        foreach($results as $row){
            $fine = optional($fine_by_bill->get($row->id))->first();
            // foreach($service_id as $ser_id){
            //     RoomHasService::where('ref_room_id', $row->room_id)->where('ref_service_id', $ser_id)->first();
            // }
            // ยอดเงินจากรายการในบิล (ชุดเดียวกับยอดรวมบนจอ) ไม่ใช่คอลัมน์สรุปเก่าใน rent_bills ที่บิลไม่สมบูรณ์ไม่ได้อัปเดต
            $lists = $row->payment_list->where('discount', 0);
            $water_pl = $lists->first(fn ($pl) => str_contains((string) $pl->title, 'Water rate'));
            $ele_pl = $lists->first(fn ($pl) => str_contains((string) $pl->title, 'Electrical rate'));
            $data_list = [
                        $row->room_name,
                        (float) $row->payment_rent_room_array->sum('price'), // ค่าเช่าห้อง + รายการค่าเช่าของสาขา (ตามบิล)
                        $water_pl ? (float) $water_pl->price : (float) $row->water_amount,
                        $ele_pl ? (float) $ele_pl->price : (float) $row->electricity_amount,
            ];
            $data_list_2 = [
                        (float) ($fine->price ?? 0),
                        (float) $row->total_amount,
                        (string) ($row->remark ?? ''),
                        $meterUnits($water_pl, $row->previous_water_unit, $row->water_unit)[0],
                        $meterUnits($water_pl, $row->previous_water_unit, $row->water_unit)[1],
                        $meterUnits($ele_pl, $row->previous_electricity_unit, $row->electricity_unit)[0],
                        $meterUnits($ele_pl, $row->previous_electricity_unit, $row->electricity_unit)[1],
                        trim($row->prefix.' '.$row->renter_name),
                        (string) @$row->room_for_rent->renter->fullThaiAddress(),
                        (string) $row->id_card_number,
                        "",
                        (string) $row->phone
            ];
            
            if ($isProject) {
                // ทั้งโครงการ: ราคาบริการตามสาขาของห้องนั้น จับคู่คอลัมน์ตามชื่อบริการ (สาขาที่ไม่มีบริการนั้น = 0)
                $price_by_name = [];
                foreach (Service::where('services.ref_branch_id', $row->export_branch_id)
                            ->leftJoin('room_has_services', function ($join) use ($row) {
                                $join->on('services.id', '=', 'room_has_services.ref_service_id')
                                    ->where('room_has_services.ref_room_id', $row->room_id);
                            })
                            ->selectRaw('services.name as name, COALESCE(room_has_services.price, 0) as price')
                            ->get() as $sv) {
                    $price_by_name[$sv->name] = ($price_by_name[$sv->name] ?? 0) + $sv->price;
                }
                $service_price = array_map(fn ($name) => $price_by_name[$name] ?? 0, $service);
            } else {
                $service_price = Service::where('services.ref_branch_id', session('branch_id'))
                                            ->leftJoin('room_has_services', function ($join) use ($row) {
                                                $join->on('services.id', '=', 'room_has_services.ref_service_id')
                                                    ->where('room_has_services.ref_room_id', $row->room_id);
                                            })
                                            ->selectRaw('COALESCE(room_has_services.price, 0) as price')
                                            ->pluck('price')
                                            ->toArray();
            }

            $data[] = array_merge($isProject ? [$this->exportBranchName($row->export_branch_id)] : [], $data_list, $service_price, $data_list_2);
        }

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        // nullValue = null (ไม่ใช่ค่าเริ่มต้น) → ตัวเลข 0 ยังเขียนเป็น 0 ไม่กลายเป็นช่องว่าง
        $sheet->fromArray($data, null, 'A1', true);
        $highestColumnIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($sheet->getHighestColumn());
        for ($colIndex = 1; $colIndex <= $highestColumnIndex; $colIndex++) {
            $sheet->getColumnDimension(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex))->setAutoSize(true);
        }
        $sheet->getStyle(
            'A1:' .
            $sheet->getHighestColumn() .
            $sheet->getHighestRow()
        )->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        \App\Support\ExcelAlign::apply($spreadsheet); // ข้อความชิดซ้าย ตัวเลขชิดขวา
        $writer = new WriterXlsx($spreadsheet);
        // ชื่อไฟล์ตามเดือนที่เลือก (ไม่ชนกับไฟล์ export ผังห้อง)
        $file = "upload/export_excel/บิลค่าเช่า-".$month->format('Y-m').($isProject ? "-ทั้งโครงการ" : "").".xlsx";
        $writer->save($file);
        return redirect($file);
    }
    public function export_excel_summary(Request $request)
    {
        // แถวชุดเดียวกับรายการหน้าบิล (ตัวกรองเดียวกันทั้งหมด รวมบิลไม่สมบูรณ์/หนี้สูญที่แสดงบนจอ) — ไม่เขียนข้อมูล
        $month = $this->exportBillMonth($request);
        $results = $this->exportBillRows($request, $month)
                                ->load(['receipt', 'status', 'payment_list']); // eager load กัน N+1 (เดิมยิง query ทีละแถว)

        $branch = Branch::find(session("branch_id"));
        $isProject = $this->exportIsProject(); // ทั้งโครงการ → เพิ่มคอลัมน์สาขา
        $data =
        [
            [
                $isProject ? $this->exportScopeName() : $branch->name
            ],
            [
                "ใบสรุปบิลเดือน ".$month->format('m-Y')
            ],
            array_merge($isProject ? ["สาขา"] : [], [
                "ห้อง",
                "ผู้เช่า",
                "จำนวนเงินรวม",
                "สถานะบิล"
            ])
        ];
        // return $data;
        foreach($results as $row){
            
            // สถานะเหมือนหน้าจอ: บิลสถานะ 7 แสดง badge "ค้างชำระ" นอกนั้นใช้ชื่อสถานะ
            $status = (int) $row->ref_status_id == 7 ? "ค้างชำระ" : (string) optional($row->status)->name;

            $data[] = array_merge($isProject ? [$this->exportBranchName($row->export_branch_id)] : [], [
                        $row->room_name,
                        trim($row->prefix.' '.$row->renter_name),
                        (float) $row->total_amount,
                        $status
            ]);
        }

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray($data, null, 'A1', true); // 0 ยังแสดงเป็น 0
        $highestColumnIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($sheet->getHighestColumn());
        for ($colIndex = 1; $colIndex <= $highestColumnIndex; $colIndex++) {
            $sheet->getColumnDimension(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex))->setAutoSize(true);
        }
        $sheet->getStyle(
            'A1:' . 
            $sheet->getHighestColumn() . 
            $sheet->getHighestRow()
        )->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        
        \App\Support\ExcelAlign::apply($spreadsheet); // ข้อความชิดซ้าย ตัวเลขชิดขวา
        $writer = new WriterXlsx($spreadsheet);
        // ชื่อไฟล์ตามเดือนที่เลือก
        $file = "upload/export_excel/ใบสรุปบิล-".$month->format('Y-m').($isProject ? "-ทั้งโครงการ" : "").".xlsx";
        $writer->save($file);
        return redirect($file);
    }
}