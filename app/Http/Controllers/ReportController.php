<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Controllers\LeaveController;
use App\Models\User;
use App\Models\IncomeExpenses;
use App\Models\Room;
use App\Models\Contract;
use App\Models\Position;
use App\Models\Branch;
use App\Models\Receipt;
use App\Models\RentBill;
use App\Models\PaymentList;
use App\Models\Occupancy;
use App\Models\RoomHasAsset;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as WriterXlsx;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use Carbon\Carbon;

DB::beginTransaction();

class ReportController extends Controller
{
    // วันที่ชำระเงินของใบเสร็จ (ไม่มี payment_date → created_at) — ทุกรายงานกรองเดือน/วันที่ด้วยค่านี้
    const PAID_AT = 'COALESCE(receipts.payment_date, receipts.created_at)';

    // กรองใบเสร็จตาม "เดือนของวันที่ชำระเงิน" (?month=YYYY-MM) — ไม่ส่งเดือน/รูปแบบผิด = ไม่กรอง
    public static function wherePaidMonth($query, $monthText)
    {
        if (!empty($monthText) && preg_match('/^\d{4}-\d{2}$/', $monthText)) {
            $query->whereRaw("DATE_FORMAT(".self::PAID_AT.", '%Y-%m') = ?", [$monthText]);
        }
        return $query;
    }
    // กรองใบเสร็จตาม "วันที่ชำระเงิน" วันเดียว (Y-m-d)
    public static function wherePaidDate($query, $date)
    {
        if (!empty($date)) {
            $query->whereRaw("DATE(".self::PAID_AT.") = ?", [$date]);
        }
        return $query;
    }

    
    protected $LeaveController;

    public function __construct(LeaveController $LeaveController)
    {
        $this->LeaveController = $LeaveController;
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function view_overview(Request $request)
    {
        $data['page_url'] = 'report/view-overview';
        
        return view('report/report-viewOverview', $data);
    }
    public function view_overview_datatable(Request $request)
    {
        $rows = self::overviewRows($request);
        // เรียง ชั้น → ตึก → ห้อง (จัดกลุ่มชั้นแบบผังห้อง) — เรียงเฉพาะหน้าจอ PDF/Excel คงลำดับเดิม
        $rows = $this->sortByFloorGroup($rows, 'room_name');

        $limit = self::NO_PAGINATE_LIMIT; // รายงานไม่แบ่งหน้า แสดงทุกแถว
        $page = 1;

        $results = new LengthAwarePaginator($rows->forPage($page, $limit)->values(), $rows->count(), $limit, $page, ['path' => $request->url()]);

        $data['list_data'] = $results->appends(request()->query());
        $data['query'] = request()->query();
        $data['query']['limit'] = $limit;

        $data['list_data'] = $results;

        return view('report/report-viewOverview-table', $data);
    }
    // ข้อมูลรายงานภาพรวม 1 แถว = 1 ห้อง ต่อ 1 เดือน (ใช้ร่วมกันทั้งหน้าจอ / PDF / Excel)
    //   รวมตามห้อง+เดือน ไม่ใช้ occupancy เพราะใบคืนเงินประกัน (type 6) เก็บ ref_occupancy_id = 0 และใบจองไม่มีสัญญา
    //   ทุกประเภทใช้ "วันที่ชำระเงิน" (receipts.payment_date ; ไม่มี → created_at) ทั้งตัวกรองเดือนและเดือนของแถว
    //   บิลค่าเช่านับเฉพาะบิลที่ชำระครบ
    //   $branchIds: null = สาขาปัจจุบัน (หน้าจอ/PDF) ; Excel ส่ง exportBranchIds() (สาขานี้ / ทั้งโครงการ)
    public static function overviewRows(Request $request, ?array $branchIds = null)
    {
        $branchIds = $branchIds ?? [(int) session("branch_id")];
        $has_month = !empty($request->month) && preg_match('/^\d{4}-\d{2}$/', $request->month);
        [$year, $month] = $has_month ? explode('-', $request->month) : [null, null];

        // eager load กัน N+1 (เดิมยิง query ทีละแถว): ค่าเช่า/ที่จอดรถของบิล (invoice.*) + ยอดยึดเงินประกัน (deposit_seized → receipt_move_out / receipt_bad_debt)
        $receipts = Receipt::with([
                                    'invoice.payment_list', 'payment_list',
                                    'invoice.payment_rent_room_array', 'invoice.payment_car_parking_fee', 'invoice.payment_motorcycle_parking_fee',
                                    'receipt_move_out.payment_list', 'receipt_bad_debt.payment_list',
                                ])
                                ->leftJoin('rent_bills', 'receipts.ref_rent_bill_id', '=', 'rent_bills.id')
                                ->join('rooms', 'receipts.ref_room_id', '=', 'rooms.id')
                                ->join('floors', 'rooms.ref_floor_id', '=', 'floors.id')
                                ->join('buildings', 'floors.ref_building_id', '=', 'buildings.id')
                                ->whereIn('buildings.ref_branch_id', $branchIds)
                                ->where('receipts.ref_status_id', '!=', 0) // ไม่นับใบเสร็จยกเลิก
                                ->where(function ($q) use ($has_month, $year, $month) {
                                    $q->where(function ($rent) use ($has_month, $year, $month) {
                                        $rent->where('receipts.ref_type_id', 1)
                                                ->where('rent_bills.ref_type_id', 1)
                                                ->where('rent_bills.ref_status_id', 5);
                                    })->orWhere(function ($other) {
                                        $other->whereIn('receipts.ref_type_id', [2, 3, 4, 6]);
                                    });
                                })
                                ->when($has_month, function ($q) use ($year, $month) { // เดือนของวันที่ชำระเงิน
                                    $q->whereRaw("DATE_FORMAT(".self::PAID_AT.", '%Y-%m') = ?", [sprintf('%04d-%02d', $year, $month)]);
                                })
                                ->orderBy('rooms.id', 'ASC')
                                ->orderBy('receipts.id', 'ASC')
                                ->select('receipts.*', 'rent_bills.year as bill_year', 'rent_bills.month as bill_month', 'rent_bills.water_amount', 'rent_bills.electricity_amount', 'rooms.name as room_name',
                                    'buildings.id as fg_building_id', 'floors.name as fg_floor_name', 'buildings.ref_branch_id as export_branch_id')
                                ->get();

        $rows = [];
        $counted_bills = []; // บิลที่แบ่งจ่ายมีหลายใบเสร็จ นับยอดของบิลครั้งเดียว

        foreach ($receipts as $receipt) {
            $is_rent = $receipt->ref_type_id == 1;
            $period = substr((string) $receipt->paid_at, 0, 7); // เดือนของวันที่ชำระเงิน (ทุกประเภท)
            $key = $receipt->ref_room_id.'|'.$period;

            if (!isset($rows[$key])) {
                $rows[$key] = (object) [
                    'room_name' => $receipt->room_name, 'period' => $period,
                    'fg_floor_name' => $receipt->fg_floor_name, 'fg_building_id' => $receipt->fg_building_id, // จัดกลุ่มชั้น (ใช้เฉพาะหน้าจอ)
                    'export_branch_id' => $receipt->export_branch_id, // คอลัมน์สาขา (Excel ทั้งโครงการ)
                    'rent' => 0, 'water' => 0, 'electricity' => 0, 'car_parking' => 0, 'motorcycle_parking' => 0,
                    'common_fee' => 0, 'electricity_over' => 0,
                    'booking' => 0, 'booking_refund' => 0,
                    'deposit' => 0, 'booking_deducted' => 0,
                    'move_out_water' => 0, 'move_out_electricity' => 0,
                    'deposit_refund' => 0, 'remark' => '',
                ];
            }
            $row = $rows[$key];

            // ส่วนหักค่าจอง อยู่ในใบเสร็จค่าประกัน หรือใบเสร็จค่าเช่าบิลแรกเข้า แล้วแต่รูปแบบการชำระ
            $booking_deducted = (float) $receipt->payment_list->where('title', 'หักจากค่าจองห้องพัก')->sum('price');

            switch ((int) $receipt->ref_type_id) {
                case 1:
                    $row->booking_deducted += $booking_deducted;

                    if (isset($counted_bills[$receipt->ref_rent_bill_id])) {
                        break;
                    }
                    $counted_bills[$receipt->ref_rent_bill_id] = true;

                    $invoice = $receipt->invoice;
                    $row->rent += $invoice->rent_room_amount;
                    // ค่าน้ำ/ค่าไฟ อยู่ในรายการบิล (payment_lists) — คอลัมน์ rent_bills.water_amount/electricity_amount ไม่ได้ถูกบันทึก (เป็น 0)
                    //   ถอยไปใช้คอลัมน์เฉพาะบิลเก่าที่ไม่มีแถวรายการ
                    $water_line = self::sumPaymentListByTitle($invoice->payment_list, 'ค่าน้ำ');
                    $ele_line = self::sumPaymentListByTitle($invoice->payment_list, 'ค่าไฟฟ้า');
                    $row->water += $water_line > 0 ? $water_line : (float) $receipt->water_amount;
                    $row->electricity += $ele_line > 0 ? $ele_line : (float) $receipt->electricity_amount;
                    $row->car_parking += $invoice->payment_car_parking_fee->price ?? 0;
                    $row->motorcycle_parking += $invoice->payment_motorcycle_parking_fee->price ?? 0;
                    $row->common_fee += self::sumPaymentListByTitle($invoice->payment_list, 'ส่วนกลาง');
                    $row->electricity_over += self::sumPaymentListByTitle($invoice->payment_list, 'ไฟเกิน');
                    $row->remark = trim($row->remark.' '.$invoice->remark);
                    break;
                case 2:
                    $row->deposit += $receipt->total_amount + $booking_deducted; // ยอดประกันก่อนหักค่าจอง
                    $row->booking_deducted += $booking_deducted;
                    break;
                case 3:
                    // คืนค่าจองเก็บเป็นใบเสร็จ type 3 ยอดติดลบ (RoomController::delete_reserve)
                    if ($receipt->total_amount < 0) {
                        $row->booking_refund += abs($receipt->total_amount);
                    } else {
                        $row->booking += $receipt->total_amount;
                    }
                    break;
                case 4:
                    $row->move_out_water += self::sumPaymentListByTitle($receipt->payment_list, 'ค่าน้ำ');
                    $row->move_out_electricity += self::sumPaymentListByTitle($receipt->payment_list, 'ค่าไฟฟ้า');
                    break;
                case 6:
                    $row->deposit_refund += max(0, $receipt->total_amount - $receipt->deposit_seized);
                    break;
            }
        }

        return collect(array_values($rows));
    }
    private static function sumPaymentListByTitle($payment_list, $title)
    {
        return (float) $payment_list->filter(function ($item) use ($title) {
            return $item->discount == 0 && str_contains((string) $item->title, $title);
        })->sum('price');
    }
    // ใส่ fg_floor_name / fg_building_id / fg_room_name ให้แถวที่ไม่ได้ join floors (อิงห้องจาก relation)
    //   แล้วเรียง ชั้น → ตึก → ห้อง ด้วย sortByFloorGroup (รับได้ทั้ง paginator / collection)
    //   ห้อง/ชั้นหาย → ค่า null ไปอยู่กลุ่ม "ไม่ระบุชั้น" (ไม่ error)
    private function floorGroupByRoom($rows, callable $roomOf)
    {
        foreach ($rows as $row) {
            $room = $roomOf($row);
            $floor = optional($room)->floor;
            $row->fg_floor_name = optional($floor)->name;
            $row->fg_building_id = optional($floor)->ref_building_id;
            $row->fg_room_name = optional($room)->name;
        }
        return $this->sortByFloorGroup($rows, 'fg_room_name');
    }
    // รายงานบิลค่าเช่า
    public function rent_bill(Request $request)
    {
        $data['page_url'] = 'report/rent-bill';


        return view('report/report-rentBill', $data);
    }
    // ใบเสร็จค่าเช่าของรายงานบิลค่าเช่า — ใช้ร่วมกันทั้งหน้าจอ + Excel ให้ตรงกับการ์ดสรุป (rent_bill_summary)
    //   ไม่นับใบเสร็จที่ยกเลิก (receipts.ref_status_id = 0) ทั้งรายการและยอดรวม — ดูใบที่ยกเลิกได้ที่รายงานการยกเลิกบิล
    //   เดือน = เดือนของวันที่ชำระเงิน ; เรียง ชั้น → ตึก → ห้อง (จัดกลุ่มชั้นแบบผังห้อง)
    public function rentBillReceipts(Request $request, array $branchIds) // public: PDFController::report_rent_bill ใช้ร่วม
    {
        // eager load ทุก relation ที่ view ใช้ — เดิมยิง query แยกทีละแถว ~14 query/แถว (N+1) หน้าโหลด ~3 วิ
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
                                ->whereIn('buildings.ref_branch_id', $branchIds)
                                ->where('rent_bills.ref_type_id', 1)
                                ->whereIn('rent_bills.ref_status_id', [2, 5, 7]) // 7 = แบ่งจ่ายแล้วบางส่วน (ใบเสร็จที่ชำระในเดือนนั้น)
                                ->where('receipts.ref_status_id', '!=', 0) // ไม่นับใบเสร็จที่ยกเลิก (เหมือนการ์ดสรุป)
                                ->distinct('receipts.id')
                                ->select('receipts.*', 'renters.prefix' , DB::raw('CONCAT(renters.name, " ", COALESCE(renters.surname, "")) as renter_name'), 'rooms.name as room_name', 'rooms.id as room_id', 'rooms.rent', 'renters.phone',
                                    'buildings.id as fg_building_id', 'floors.name as fg_floor_name', 'buildings.ref_branch_id as export_branch_id');

        self::wherePaidMonth($results, $request->month); // เดือน = เดือนของวันที่ชำระเงิน

        $results = $results->get();
        foreach ($results as $row) {
            // "อื่น ๆ" = payment_other_array ที่ไม่ใช่แถวที่แสดงในคอลัมน์อื่นแล้ว
            //   (เช่น "ชำระส่วนที่เหลือ ค่าห้อง …" ถูกนับทั้งค่าห้องเช่าและอื่น ๆ / ค่าที่จอดรถมอเตอร์ไซค์ถูกนับซ้ำ)
            $shown = $row->payment_rent_room_array->pluck('id')
                        ->merge(collect([$row->payment_water, $row->payment_electricity, $row->payment_car_parking_fee, $row->payment_motorcycle_parking_fee])->filter()->pluck('id'));
            $row->rb_other_amount = (float) $row->payment_other_array->whereNotIn('id', $shown->all())->sum('price');
        }
        return $this->sortByFloorGroup($results, 'room_name');
    }
    public function rent_bill_datatable(Request $request)
    {
        // แสดงทั้งหมด ไม่แบ่งหน้า
        $data['list_data'] = $this->rentBillReceipts($request, [(int) session("branch_id")]);
        $data['query'] = request()->query();

        return view('report/report-rentBill-table', $data);
    }
    public function rent_bill_summary(Request $request)
    {
        $has_month = !empty($request->month) && preg_match('/^\d{4}-\d{2}$/', $request->month);

        // ชำระแล้ว = ใบเสร็จค่าเช่า (ไม่ยกเลิก) ที่ "วันที่ชำระเงิน" อยู่ในเดือนที่เลือก — รวมการแบ่งจ่ายของบิลที่ยังค้าง (ตรงกับรายการด้านล่าง)
        $paid = Receipt::with('payment_list') // เพื่อ preload
                            ->join('rent_bills', 'receipts.ref_rent_bill_id', '=', 'rent_bills.id')
                            ->join('rooms', 'receipts.ref_room_id', '=', 'rooms.id')
                            ->join('floors', 'rooms.ref_floor_id', '=', 'floors.id')
                            ->join('buildings', 'floors.ref_building_id', '=', 'buildings.id')
                            ->where('buildings.ref_branch_id', session("branch_id"))
                            ->whereIn('rent_bills.ref_status_id', [2, 5, 7])
                            ->where('receipts.ref_status_id', '!=', 0) // ไม่นับใบเสร็จที่ยกเลิกแล้ว
                            ->where('rent_bills.ref_type_id', 1)
                            ->select('receipts.*');
        $paid = self::wherePaidMonth($paid, $request->month)->get()->sum(function($receipt) {
                                return $receipt->total_amount;
                            });

        ////////////////////////////////////////////////////////////////
        // ค้างชำระ = ยอดคงค้างของบิลค่าเช่าสถานะค้างชำระ (7) ของเดือนบิล (ยอดค้างไม่มีวันที่ชำระ จึงนับตามเดือนของบิล)
        //   RentBill::overdue_amount — หักที่แบ่งจ่ายแล้ว ไม่นับใบเสร็จยกเลิก ; หนี้สูญ/รอออกบิล/ไม่สมบูรณ์ไม่นับ
        $overdue = RentBill::with(['payment_list', 'receipt.payment_list'])
                            ->whereHas('room.floor.building', function ($q) { $q->where('ref_branch_id', session("branch_id")); })
                            ->where('ref_status_id', 7)
                            ->where('ref_type_id', 1);
        if ($has_month) {
            [$year, $month] = explode('-', $request->month);
            $overdue = $overdue->where('rent_bills.year', (int) $year)
                            ->where('rent_bills.month', (int) $month);
        }
        $overdue = $overdue->get()->sum('overdue_amount');

        $data['paid'] = number_format($paid).' บาท';
        $data['overdue'] = number_format($overdue).' บาท';


        return view('report/report-header', $data);
    }
    public function move_in(Request $request)
    {
        $data['page_url'] = 'report/move-in';
        $data['sum'] = $this->summary_calculate();
        $data['sum_room'] = Room::whereHas('floor.building', function ($query) {
                                        $query->where('ref_branch_id', session("branch_id"));
                                    })->where('status', 2)->count();

        return view('report/report-moveIn', $data);
    }
    public function move_in_datatable(Request $request)
    {
        $results = Occupancy::orderBy('id','DESC')
                            ->with(['room.floor', 'contract.renter'])
                            ->whereHas('room.floor.building', function ($query) {
                                $query->where('ref_branch_id', session("branch_id"));
                            });

        $results = $this->applyMoveInFilter($results, $request); // ห้อง + เดือน

        $limit = self::NO_PAGINATE_LIMIT; // รายงานไม่แบ่งหน้า แสดงทุกแถว

        $results = $results->paginate($limit, ['*'], 'page', 1);
        // เรียง ชั้น → ตึก → ห้อง (จัดกลุ่มชั้นแบบผังห้อง) — ลำดับเดิม (id DESC) เป็นตัวรองในห้องเดียวกัน
        $results = $this->floorGroupByRoom($results, fn ($row) => $row->room);

        $data['list_data'] = $results->appends(request()->query());
        $data['query'] = request()->query();
        $data['query']['limit'] = $limit;

        $data['list_data'] = $results;

        return view('report/report-moveIn-table', $data);
    }
    public function income(Request $request)
    {
        // return Receipt::whereNot('ref_status_id', 0)->get();
        
        $data['page_url'] = 'report/income';
        $data['sum'] = $this->summary_calculate();
        $data['sum_room'] = Room::whereHas('floor.building', function ($query) {
                                        $query->where('ref_branch_id', session("branch_id"));
                                    })->where('status', 2)->count();

        return view('report/report-income', $data);
    }
    public function income_datatable(Request $request)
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

        return view('report/report-income-table', $data);
    }
    public function income_other_view(Request $request)
    {
        $date = $request->date;
        $data['query'] = request()->query();
        $data['summary'] = PaymentList::selectRaw("
                                                    MIN(payment_lists.id) as id,
                                                    MIN(payment_lists.title) as title,
                                                    MIN(receipts.ref_type_id) as ref_type_id,
                                                    MIN(rooms.name) as room_name,

                                                    CASE
                                                        WHEN MIN(receipts.ref_type_id) = 1 THEN 'รายการบิลค่าเช่าห้อง'
                                                        WHEN MIN(receipts.ref_type_id) = 2 THEN 'ค่าประกันห้อง'
                                                        WHEN MIN(receipts.ref_type_id) = 3 THEN 'ค่าจองห้อง'
                                                        WHEN MIN(receipts.ref_type_id) = 4 THEN 'ย้ายออก(ใบเสร็จย้ายออก)'
                                                        WHEN MIN(receipts.ref_type_id) = 5 THEN 'หนี้สูญ'
                                                        WHEN MIN(receipts.ref_type_id) = 6 THEN 'คืนเงินประกัน(ย้ายออก)'
                                                        WHEN MIN(receipts.ref_type_id) = 7 THEN 'ใบย้ายออก(สรุป)'
                                                        WHEN MIN(receipts.ref_type_id) = 8 THEN 'การชำระเงินล่วงหน้า'
                                                    END as type_name,

                                                    GROUP_CONCAT(DISTINCT NULLIF(receipts.remark, '') SEPARATOR ' | ') as remark,
                                                    SUM(payment_lists.price) as total_price
                                                ")

                                                ->join('receipts', 'receipts.id', '=', 'payment_lists.ref_payment_id')
                                                ->join('rooms', 'rooms.id', '=', 'receipts.ref_room_id')

                                                ->where('payment_lists.document_type', 2)
                                                ->where('payment_lists.discount', 0)
                                                ->where('receipts.ref_status_id', '!=', 0)
                                                ->where('receipts.ref_type_id', '!=', 6)

                                                ->where(function ($query) {

                                                    $query->whereNull('payment_lists.ref_room_rent_item_id') // รายการค่าเช่าของสาขา นับเป็นค่าเช่าห้อง
                                                        ->where('payment_lists.title', 'NOT LIKE', '%ค่าเช่าห้อง (Room rate)%')
                                                        ->where('payment_lists.title', 'NOT LIKE', '%ค่าเช่าห้อง%')
                                                        ->where('payment_lists.title', 'NOT LIKE', '%ค่าห้อง%')
                                                        ->where('payment_lists.title', 'NOT LIKE', '%ค่าน้ำ%')
                                                        ->where('payment_lists.title', 'NOT LIKE', '%ค่าไฟฟ้า%')
                                                        ->where('payment_lists.title', 'NOT LIKE', '%ค่าทำความสะอาด%');

                                                })

                                                ->whereRaw("DATE(COALESCE(receipts.payment_date, receipts.created_at)) = ?", [$date]) // วันที่ชำระเงิน

                                                ->groupByRaw("
                                                    CASE
                                                        WHEN receipts.ref_type_id IN (2,3,6)
                                                        THEN payment_lists.id
                                                        ELSE payment_lists.title
                                                    END
                                                ")

                                                ->get();

        return view('report/report-income-other-view', $data);
    }
    public function tax_invoice(Request $request)
    {
        $data['page_url'] = 'report/tax-invoice';
        $data['setting_bill'] = \App\Models\Setting_bill::forBranch(); // ประเภทธุรกิจ — ไม่ได้จด VAT -> แสดงคำเตือน
        $data['sum'] = $this->summary_calculate();
        $data['room'] = Room::orderBy('ref_floor_id','ASC')
                                    ->orderBy('name', 'ASC')
                                    ->whereHas('floor.building', function ($query) {
                                        $query->where('ref_branch_id', session("branch_id"));
                                    })
                                    ->get();
        
        return view('report/report-tax-invoice', $data);
    }
    public function get_invoice_by_room($room_id) // ดึงแค่บิลค่าเช่าเท่านั้น
    {
        $invoice = RentBill::selectRaw("
                                                    *,
                                                    CASE 
                                                        WHEN ref_type_id = 1 THEN 'ค่าห้อง'
                                                        ELSE ''
                                                    END as type_name
                                                ")
                                                ->where('ref_room_id', $room_id)
                                                ->where('ref_type_id', 1)
                                                ->get();
        return $invoice;
    }
    // ใบเสร็จรับเงินของใบแจ้งหนี้ (ใบกำกับภาษีออกจากใบเสร็จ) — ไม่รวมใบเสร็จที่ยกเลิก
    public function get_receipt_by_invoice($invoice_id)
    {
        return Receipt::select('id', 'receipt_number', 'payment_date', 'created_at')
                        ->where('ref_rent_bill_id', $invoice_id)
                        ->where('ref_status_id', '!=', 0)
                        ->orderBy('id', 'ASC')
                        ->get()
                        ->map(function ($r) {
                            $date = $r->payment_date ?: $r->created_at;
                            return [
                                'id' => $r->id,
                                'receipt_number' => $r->receipt_number,
                                'date' => $date ? date('d/m/Y', strtotime($date)) : '',
                                'total_amount' => number_format($r->total_amount, 2),
                            ];
                        });
    }
    // ตารางใบกำกับภาษี (1 แถว = ใบเสร็จ 1 ใบของบิลค่าเช่า) — ตัวกรองชุดเดียวกับ Excel, หมายเหตุ = หมายเหตุของใบแจ้งหนี้
    public function tax_invoice_datatable(Request $request)
    {
        [$query] = $this->taxInvoiceQuery($request);
        $receipts = $query->get();

        $is_vat = \App\Models\Setting_bill::forBranch()->isVatRegistered();
        $sum = ['value' => 0, 'vat' => 0, 'total' => 0];
        foreach ($receipts as $receipt) {
            $amt = $this->taxInvoiceAmounts($receipt, $is_vat);
            $receipt->tax_exempt = $amt['exempt'];
            $receipt->tax_value  = $amt['value'];
            $receipt->tax_vat    = $amt['vat'];
            $receipt->tax_total  = $amt['total'];
            $sum['value'] += $amt['value']; $sum['vat'] += $amt['vat']; $sum['total'] += $amt['total'];
        }

        $data['list_data'] = $receipts; // ไม่แบ่งหน้า แสดงทุกแถว
        $data['sum'] = $sum;
        $data['query'] = request()->query();

        return view('report/report-tax-invoice-list', $data);
    }
    // ตัวกรองใบกำกับภาษี (หน้าจอ + Excel) — ทุกตัวไม่บังคับ และใช้แยกกัน:
    //   search = ห้อง / เลขที่ใบเสร็จ / เลขที่ใบแจ้งหนี้ / ref_room_id = ห้อง
    //   month = เดือนของใบกำกับ / ช่วงวันที่ = วันที่ใบกำกับ (ทั้งคู่ใช้ receipts.payment_date ถอยไป created_at)
    private function taxInvoiceQuery(Request $request)
    {
        $receiptDate = 'DATE(COALESCE(receipts.payment_date, receipts.created_at))';
        // room.floor.building = สาขาของใบเสร็จ (branchIdForTax: VAT รายรายการ + คอลัมน์สาขาใน Excel ทั้งโครงการ)
        $query = Receipt::with(['payment_list', 'room.floor.building', 'renter', 'occupancy', 'invoice.room_for_rent.renter', 'invoice.occupancy'])
            ->join('rent_bills', 'receipts.ref_rent_bill_id', '=', 'rent_bills.id')
            ->whereHas('room.floor.building', function ($q) {
                $q->whereIn('ref_branch_id', $this->exportBranchIds()); // สาขานี้ / ทั้งโครงการ (เฉพาะ Excel ส่ง ?scope=project)
            })
            ->where('rent_bills.ref_type_id', 1)          // ใบกำกับออกจากใบเสร็จของบิลค่าเช่า
            ->where('receipts.ref_status_id', '!=', 0)    // ไม่รวมใบเสร็จที่ยกเลิก
            ->select('receipts.*');

        if ($request->filled('ref_room_id')) {
            $query->where('receipts.ref_room_id', (int) $request->ref_room_id);
        }
        $kw = trim((string) $request->search);
        if ($kw !== '') {
            $query->where(function ($q) use ($kw) {
                $q->where('receipts.receipt_number', 'like', '%'.$kw.'%')
                  ->orWhere('rent_bills.invoice_number', 'like', '%'.$kw.'%')
                  ->orWhereHas('room', function ($r) use ($kw) {
                      $r->where('name', 'like', '%'.$kw.'%');
                  });
            });
        }
        // เดือน = เดือนที่ออกใบกำกับ (วันที่ใบเสร็จ) ไม่ใช่เดือนของบิล — บิลที่จ่ายล่วงหน้าต้องไปอยู่เดือนที่จ่ายจริง
        if (!empty($request->month) && preg_match('/^(\d{4})-(\d{2})$/', $request->month, $m)) {
            $query->whereRaw("YEAR($receiptDate) = ?", [(int) $m[1]])->whereRaw("MONTH($receiptDate) = ?", [(int) $m[2]]);
        }
        $dateFrom = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->date_from) ? $request->date_from : null;
        $dateTo   = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->date_to) ? $request->date_to : null;
        if ($dateFrom) $query->whereRaw("$receiptDate >= ?", [$dateFrom]);
        if ($dateTo)   $query->whereRaw("$receiptDate <= ?", [$dateTo]);

        $query->orderByRaw("$receiptDate ASC")->orderBy('receipts.id', 'ASC');
        return [$query, $dateFrom, $dateTo];
    }
    // ยอดใบกำกับภาษีของใบเสร็จ 1 ใบ — รายเดือน: ค่าเช่าห้อง + ส่วนลด = ยกเว้นภาษี / รายการอื่นถอด VAT 7% จากราคา
    // $is_vat = false (สาขาไม่ได้จด VAT — ตั้งค่าบิล > ประเภทธุรกิจ) -> ไม่มี VAT ทุกรายการ: มูลค่า = ยอดเต็ม
    private function taxInvoiceAmounts($receipt, $is_vat = true)
    {
        return $receipt->taxAmounts($is_vat); // กติกาอยู่ที่ Receipt::taxAmounts (ใช้ร่วมกับใบเสร็จ pdf/receipt)
    }
    // Excel ใบกำกับภาษี — ตัวกรองชุดเดียวกับหน้าจอ (taxInvoiceQuery)
    public function tax_invoice_excel(Request $request)
    {
        [$query, $dateFrom, $dateTo] = $this->taxInvoiceQuery($request);
        $receipts = $query->get();

        // ทั้งโครงการ → เพิ่มคอลัมน์ "สาขา" หลังลำดับ แล้วเลื่อนคอลัมน์เดิม (B เป็นต้นไป) ไปขวา 1 คอลัมน์
        $isProject = $this->exportIsProject();
        $c = fn ($col) => $isProject && $col !== 'A'
            ? \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($col) + 1)
            : $col; // ตัวอักษรคอลัมน์เดิม → ตำแหน่งจริง

        // คอลัมน์ตามแบบรายงานภาษีขาย
        $data = [array_merge(['ลำดับ'], $isProject ? ['สาขา'] : [], [
            'วันที่', 'เลขที่ใบเสร็จ/ใบกำกับภาษี', 'ชื่อผู้รับบริการ', 'เลขประจำตัวผู้เสียภาษี',
            'ชื่อสถานประกอบการ(สำนักงานใหญ่/สาขาที่)', 'มูลค่าสินค้าหรือบริการ', 'จำนวนเงินภาษีมูลค่าเพิ่ม', 'รวมเงินทั้งสิ้น', 'หมายเหตุ',
        ])];
        // จด VAT ไหม = ตั้งค่าบิลของ "สาขาของใบเสร็จ" (ทั้งโครงการแต่ละสาขาตั้งค่าต่างกันได้) — สาขาเดียวได้ค่าเดิม (forBranch(session))
        $vatByBranch = [];
        $isVatOf = function ($branchId) use (&$vatByBranch) {
            if (!array_key_exists($branchId, $vatByBranch)) {
                $vatByBranch[$branchId] = \App\Models\Setting_bill::forBranch($branchId)->isVatRegistered();
            }
            return $vatByBranch[$branchId];
        };
        $sum = [0, 0, 0];
        foreach ($receipts as $i => $receipt) {
            $branchId = $isProject ? $receipt->branchIdForTax() : session('branch_id'); // สาขาของห้องในใบเสร็จ
            // ชื่อ/เลขผู้เสียภาษี/สาขา = หัวบิลของใบเสร็จ (แก้รายใบได้ ถอยไปผู้เช่าของบิล)
            $head = $receipt->billHead();
            $amt = $this->taxInvoiceAmounts($receipt, $isVatOf($branchId));
            $value = $amt['value']; $vat = $amt['vat']; $total = $amt['total'];
            $sum[0] += $value; $sum[1] += $vat; $sum[2] += $total;

            $date = $receipt->payment_date ?: $receipt->created_at;
            $data[] = array_merge([$i + 1], $isProject ? [$this->exportBranchName($branchId)] : [], [
                $date ? date('d/m/Y', strtotime($date)) : '',
                $receipt->receipt_number,
                $head['name'],
                $head['id_card_number'],
                trim($head['branch']) !== '' ? $head['branch'] : '-',
                $value, $vat, $total,
                (string) optional($receipt->invoice)->remark,   // หมายเหตุ = หมายเหตุของใบแจ้งหนี้ (เหมือนตารางหน้าจอ)
            ]);
        }
        $data[] = array_merge([''], $isProject ? [''] : [], ['', '', '', '', 'รวม', round($sum[0], 2), round($sum[1], 2), round($sum[2], 2), '']); // รวมทั้งโครงการ

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray($data, null, 'A1', true); // strict null compare → เก็บ 0 เป็นตัวเลข 0
        $lastRow = count($data);
        foreach (range('A', $c('J')) as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        // เลขผู้เสียภาษีเป็นข้อความ (กันเลข 0 นำหน้าหาย/กลายเป็น 1.2E+12)
        for ($r = 2; $r < $lastRow; $r++) {
            $sheet->setCellValueExplicit($c('E').$r, (string) $sheet->getCell($c('E').$r)->getValue(), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
        }
        $sheet->getStyle($c('G').'2:'.$c('I').$lastRow)->getNumberFormat()->setFormatCode('#,##0.00');
        $sheet->getStyle('A1:'.$c('J').'1')->getFont()->setBold(true);
        $sheet->getStyle('A1:'.$c('J').'1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A'.$lastRow.':'.$c('J').$lastRow)->getFont()->setBold(true);
        $sheet->getStyle('A2:'.$c('C').$lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle($c('E').'2:'.$c('F').$lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A1:'.$c('J').$lastRow)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        // ชื่อรายงาน: ภาพรวมใบกำกับภาษี + ห้อง / เดือน / ช่วงวันที่ ที่เลือก
        $parts = [];
        if ($request->filled('ref_room_id')) {
            $parts[] = 'ห้อง '.optional(Room::find((int) $request->ref_room_id))->name;
        }
        if (trim((string) $request->search) !== '') {
            $parts[] = 'ค้นหา '.trim((string) $request->search);
        }
        if (!empty($request->month)) {
            $parts[] = $this->reportMonthText($request);
        }
        if ($dateFrom || $dateTo) {
            $parts[] = 'วันที่ '.($dateFrom ? date('d/m/Y', strtotime($dateFrom)) : '...').' - '.($dateTo ? date('d/m/Y', strtotime($dateTo)) : '...');
        }
        $title = trim('ภาพรวมใบกำกับภาษี '.($parts ? implode(' ', $parts) : 'ทั้งหมด'));
        $this->applyReportHeader($sheet, $title);
        return $this->downloadReportExcel($spreadsheet, $title);
    }
    public function move_out_datatable(Request $request)
    {
        $results = Receipt::orderBy('id','DESC')
                            ->where('ref_status_id', 5)
                            ->where('ref_type_id', 7)
                            ->where('move_out_type', 1)
                            ->whereHas('room.floor.building', function ($query) {
                                $query->where('ref_branch_id', session("branch_id"));
                            });

        if (!empty($request->month) && preg_match('/^\d{4}-\d{2}$/', $request->month)) {
            [$year, $month] = explode('-', $request->month);
            $results = $results->whereRaw("DATE_FORMAT(COALESCE(payment_date, created_at), '%Y-%m') = ?", [sprintf('%04d-%02d', $year, $month)]); // เดือนของวันที่ชำระเงิน
        }
        $results = $this->move_out_filter_room($results, $request);

        // รายงานไม่แบ่งหน้า แสดงทุกแถว + กรอง "เลือกดู" คืนเงินประกัน / เก็บเงินเพิ่ม
        // ใช้สูตรเดียวกับยอดที่แสดงท้ายการ์ดแต่ละห้องใน report-moveOut-table ($calculate)
        // eager load กัน N+1 (เดิมยิง query ทีละแถว): payment_list (total_amount / รายการ) + user ของใบเสร็จย่อย + invoice (ปุ่มพิมพ์)
        //   ใบเสร็จย่อยที่แสดงในการ์ด ไม่เอาใบที่ยกเลิก (ref_status_id = 0)
        $notCancelled = fn ($q) => $q->where('ref_status_id', '!=', 0);
        $results = $results->with([
                                'room.floor', 'invoice',
                                'deposit_move_out' => $notCancelled, 'deposit_move_out.payment_list',
                                'receipt_move_out' => $notCancelled, 'receipt_move_out.payment_list', 'receipt_move_out.user',
                                'receipt_rent_bill_move_out' => $notCancelled, 'receipt_rent_bill_move_out.payment_list', 'receipt_rent_bill_move_out.user',
                            ])->get();
        // ยอดคืน/เก็บเพิ่ม ใช้สูตรเดียวกับ Excel / ใบย้ายออก PDF (moveOutSettlement) — หักเฉพาะใบเสร็จช่องทาง 7 ไม่นับใบที่ยกเลิก
        $settles = $this->moveOutSettlement($results);
        $results = $results->filter(function ($row) use ($request, $settles) {
            $row->settle_net = $settles[$row->id]['net'];
            return $this->move_out_match_settle($request, $row->settle_net >= 0 ? 'refund' : 'collect');
        })->values();
        // เรียง ชั้น → ตึก → ห้อง (จัดกลุ่มชั้นแบบผังห้อง)
        $results = $this->floorGroupByRoom($results, fn ($row) => $row->room);

        $data['query'] = request()->query();
        $data['list_data'] = $results;

        return view('report/report-moveOut-table', $data);
    }

    // ฟิลเตอร์ห้องของรายงานย้ายออก (หน้าจอ + Excel) — พิมพ์ค้นหาตามชื่อห้อง เหมือนรายงานอื่น (name="search")
    private function move_out_filter_room($query, Request $request)
    {
        $kw = trim((string) $request->search);
        if ($kw !== '') {
            $query = $query->whereHas('room', function ($q) use ($kw) {
                $q->where('name', 'like', '%'.$kw.'%');
            });
        }
        return $query;
    }

    // ฟิลเตอร์ "เลือกดู": settle = refund (คืนเงินประกันผู้เช่า) | collect (เก็บเงินผู้เช่าเพิ่ม) | ว่าง = ทั้งหมด
    private function move_out_match_settle(Request $request, string $type): bool
    {
        return !in_array($request->settle, ['refund', 'collect'], true) || $request->settle === $type;
    }

    // ยอดสรุปการย้ายออกต่อใบย้ายออก (type 7) — ใช้ร่วมกันทั้งหน้าจอ + Excel (สูตรเดียวกับใบย้ายออก PDFController::invoice)
    //   ยอดชำระ         = ใบเสร็จที่ชำระปกติ (ไม่ได้หักจากเงินประกัน)
    //   ยอดหักเงินประกัน = ใบเสร็จที่ชำระโดยหักจากเงินประกัน (payment_channel = 7)
    //   net             = เงินประกันรวม (บิลเงินประกันทุกใบ) - ยอดหักเงินประกัน ; >= 0 คืนผู้เช่า, < 0 เก็บเพิ่ม
    //   ไม่นับใบเสร็จที่ยกเลิก (ref_status_id = 0) ; ดึงข้อมูลครั้งเดียวทุกสัญญา กัน N+1
    //   คืนค่า [receipt id => [contract, room_for_rent, rent_receipts, move_out_receipts, paid_rent, paid_move_out, deducted, deposit, net]]
    private function moveOutSettlement($results): array
    {
        $contract_ids = $results->pluck('ref_contract_id')->filter(fn ($v) => !is_null($v))->unique()->values();
        $occupancy_ids = $results->pluck('ref_occupancy_id')->filter(fn ($v) => !is_null($v))->unique()->values();

        $pre_contracts = Contract::whereIn('id', $contract_ids)->get()->keyBy('id');
        $pre_room_for_rents = \App\Models\RoomForRents::whereIn('ref_occupancy_id', $occupancy_ids)->orderBy('id', 'ASC')->get()
                                ->groupBy('ref_occupancy_id')->map(fn ($g) => $g->first());
        $pre_rent_receipts = Receipt::with(['invoice', 'user', 'payment_list'])->whereIn('ref_contract_id', $contract_ids)
                                ->where('ref_type_id', 1)->where('paid_on_checkout', 1)
                                ->where('ref_status_id', '!=', 0)->orderBy('id', 'ASC')->get()->groupBy('ref_contract_id');
        $pre_move_out_receipts = Receipt::with(['user', 'payment_list'])->whereIn('ref_contract_id', $contract_ids)
                                ->where('ref_type_id', 4)
                                ->where('ref_status_id', '!=', 0)->orderBy('id', 'ASC')->get()->groupBy('ref_contract_id');
        // บิลเงินประกัน (type 6) เหมือน RentBill::depositBills() แต่ดึงทีเดียวทุกสัญญา
        $pre_deposit_bills = RentBill::with('payment_list')->where('ref_type_id', 6)->whereIn('ref_contract_id', $contract_ids)
                                ->orderBy('id', 'ASC')->get()->groupBy('ref_contract_id');

        $out = [];
        foreach ($results as $row) {
            $cid = $row->ref_contract_id;
            $rent_receipts = is_null($cid) ? collect() : $pre_rent_receipts->get($cid, collect());
            $move_out_receipts = is_null($cid) ? collect() : $pre_move_out_receipts->get($cid, collect());

            // เงินประกันรวมทุกใบ — รวมแบบเดียวกับ RentBill::mergedDepositBill() (รายการทุกใบรวมไว้ที่ใบแรก)
            $deposit_lists = (is_null($cid) ? collect() : $pre_deposit_bills->get($cid, collect()))
                                ->flatMap(fn ($bill) => $bill->payment_list)->values();
            $deposit = $deposit_lists->where('discount', 0)->sum('price') - $deposit_lists->where('discount', 1)->sum('price');

            $deducted = $rent_receipts->where('payment_channel', 7)->sum('total_amount')
                      + $move_out_receipts->where('payment_channel', 7)->sum('total_amount');

            $out[$row->id] = [
                'contract'          => is_null($cid) ? null : $pre_contracts->get($cid),
                'room_for_rent'     => is_null($row->ref_occupancy_id) ? null : $pre_room_for_rents->get($row->ref_occupancy_id),
                'rent_receipts'     => $rent_receipts,
                'move_out_receipts' => $move_out_receipts,
                'paid_rent'         => $rent_receipts->where('payment_channel', '!=', 7)->sum('total_amount'),
                'paid_move_out'     => $move_out_receipts->where('payment_channel', '!=', 7)->sum('total_amount'),
                'deducted'          => $deducted,
                'deposit'           => $deposit,
                'net'               => $deposit - $deducted,
            ];
        }
        return $out;
    }
    // Excel รายงานย้ายออก — รูปแบบตามไฟล์ตัวอย่าง public/report-10-2026.xlsx
    // ข้อมูล/ฟิลเตอร์ชุดเดียวกับ move_out_datatable (ทุกรายการของเดือนที่เลือก ไม่แบ่งหน้า)
    //   1 ห้อง = แถวหลัก (ข้อมูลผู้เช่า + ยอดสรุป) ตามด้วยแถวย่อย 1 แถวต่อใบเสร็จ (ค่าเช่าห้องที่ชำระตอนย้ายออก / ใบเสร็จย้ายออก)
    //   ยอดชำระ         = ใบเสร็จที่ชำระปกติ (ไม่ได้หักจากเงินประกัน)
    //   ยอดหักเงินประกัน = ใบเสร็จที่ชำระโดยหักจากเงินประกัน (payment_channel = 7)
    //   คืน/เก็บเพิ่ม     = เงินประกันรวม - ยอดหักเงินประกัน (สูตรเดียวกับใบย้ายออก PDFController::invoice)
    public function move_out_export_excel(Request $request)
    {
        $results = Receipt::with(['room.floor.building', 'renter']) // building → สาขาของแถว (Excel ทั้งโครงการ)
                            ->orderBy('id','DESC')
                            ->where('ref_status_id', 5)
                            ->where('ref_type_id', 7)
                            ->where('move_out_type', 1)
                            ->whereHas('room.floor.building', function ($query) {
                                $query->whereIn('ref_branch_id', $this->exportBranchIds()); // สาขานี้ / ทั้งโครงการ (?scope=project)
                            });

        $thaiMonths = [1 => 'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
        $month_text = 'ทั้งหมด';
        $file_month = 'ทั้งหมด';
        if (!empty($request->month) && preg_match('/^\d{4}-\d{2}$/', $request->month)) {
            [$year, $month] = explode('-', $request->month);
            $results = $results->whereRaw("DATE_FORMAT(COALESCE(payment_date, created_at), '%Y-%m') = ?", [sprintf('%04d-%02d', $year, $month)]); // เดือนของวันที่ชำระเงิน
            $month_text = ($thaiMonths[(int) $month] ?? $month).'/'.$year;
            $file_month = $month.'-'.$year;
        }

        $results = $this->move_out_filter_room($results, $request)->get();
        $room_count = 0; // จำนวนห้องหลังกรอง "เลือกดู"

        $channels = [1 => 'เงินสด', 2 => 'โอนเงิน', 3 => 'บัตรเครดิต', 4 => 'Agoda', 5 => 'Expedia', 6 => 'Airbnb', 7 => 'หักจากเงินประกัน'];
        $dmy = function ($date) {
            return $date ? date('d/m/Y', strtotime($date)) : '';
        };

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // หัวตาราง 2 ชั้น (แถว 10-11)
        $head_row = 10;
        $sheet->fromArray([
            ['ห้อง', 'วันที่ย้ายเข้า', 'ข้อมูลผู้เช่า', null, null, null, null, null, null, 'เลขที่ใบเสร็จ', 'ประเภทใบเสร็จ', 'รูปแบบการชำระ', 'ใบเสร็จค่าเช่าห้อง', null, 'ยอดรวมใบเสร็จ', 'วันที่ชำระ', 'รับชำระโดย', 'ช่องทางการชำระ', 'ยอดชำระเกิน', null, 'รวมยอดชำระ', 'รวมยอดหักเงินประกัน', 'เงินประกันรวม', 'คืนเงินประกัน', null, 'เก็บผู้เช่าเพิ่ม', null],
            [null, null, 'ชื่อ-นามสกุล', 'เบอร์โทร', 'เลขบัตรประชาชน', 'ที่อยู่', 'ระยะเวลาสัญญา', 'วันที่ทำสัญญา', 'วันที่สิ้นสุดสัญญา', null, null, null, 'รอบบิล', 'ยอดชำระ', null, null, null, null, 'ใบเสร็จค่าเช่าห้อง', 'ใบเสร็จย้ายออก', null, null, null, 'ยอดรวม', 'ช่องทาง', 'ยอดรวม', 'ช่องทาง'],
        ], null, 'A'.$head_row);
        foreach (['A', 'B', 'J', 'K', 'L', 'O', 'P', 'Q', 'R', 'U', 'V', 'W'] as $col) {
            $sheet->mergeCells($col.$head_row.':'.$col.($head_row + 1));
        }
        foreach (['C:I', 'M:N', 'S:T', 'X:Y', 'Z:AA'] as $range) {
            [$from, $to] = explode(':', $range);
            $sheet->mergeCells($from.$head_row.':'.$to.$head_row);
        }

        // ===== ยอดสรุป/ใบเสร็จย่อยของทุกห้อง ดึงครั้งเดียว (moveOutSettlement — ชุดเดียวกับหน้าจอ) =====
        $results->loadMissing(['renter.subdistrict', 'renter.district', 'renter.province', 'room.floor']); // fullThaiAddress() + จัดกลุ่มชั้น
        // เรียง ชั้น → ตึก → ห้อง เหมือนหน้าจอ
        $results = $this->floorGroupByRoom($results, fn ($row) => $row->room);
        $settles = $this->moveOutSettlement($results);

        $r = $head_row + 2;
        $sum_refund = 0;
        $sum_collect = 0;
        $branch_rows = []; // แถวหลัก => id สาขา
        foreach($results as $row){
            $s = $settles[$row->id];
            $contract = $s['contract'];
            $room_for_rent = $s['room_for_rent'];
            $renter = $row->renter;
            $rent_receipts = $s['rent_receipts'];
            $move_out_receipts = $s['move_out_receipts'];
            $paid_rent = $s['paid_rent'];
            $paid_move_out = $s['paid_move_out'];
            $deducted = $s['deducted'];
            $deposit = $s['deposit'];
            $net = $s['net'];
            // ฟิลเตอร์ "เลือกดู" (คืนเงินประกัน / เก็บเงินเพิ่ม) — ยอด 0 นับเป็นฝั่งคืน เหมือนหน้าจอ
            if (!$this->move_out_match_settle($request, $net >= 0 ? 'refund' : 'collect')) {
                continue;
            }
            $room_count++;
            $refund = $net > 0 ? $net : 0;
            $collect = $net < 0 ? abs($net) : 0;
            $sum_refund += $refund;
            $sum_collect += $collect;
            $settle_channel = $channels[$row->payment_channel] ?? '-';

            // แถวหลักของห้อง
            $branch_rows[$r] = optional(optional(optional($row->room)->floor)->building)->ref_branch_id; // คอลัมน์สาขา (ทั้งโครงการ)
            $sheet->setCellValue('A'.$r, optional($row->room)->name);
            $sheet->setCellValue('B'.$r, $dmy(optional($room_for_rent)->date_stay));
            $sheet->setCellValue('C'.$r, $renter ? $renter->fullName() : '');
            // เบอร์โทร/เลขบัตร เก็บเป็นข้อความ ไม่ให้ Excel ตัดเลข 0 นำหน้า
            $sheet->setCellValueExplicit('D'.$r, (string) (optional($contract)->phone ?: optional($renter)->phone), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('E'.$r, (string) (optional($contract)->id_card_number ?: optional($renter)->id_card_number), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue('F'.$r, $renter ? $renter->fullThaiAddress() : '');
            $sheet->setCellValue('G'.$r, optional($contract)->period ? $contract->period.' เดือน' : '-');
            $sheet->setCellValue('H'.$r, $dmy(optional($contract)->contract_date));
            $sheet->setCellValue('I'.$r, $dmy(optional($contract)->contract_end_date));
            $sheet->setCellValue('S'.$r, $paid_rent);
            $sheet->setCellValue('T'.$r, $paid_move_out);
            $sheet->setCellValue('U'.$r, $paid_rent + $paid_move_out);
            $sheet->setCellValue('V'.$r, $deducted);
            $sheet->setCellValue('W'.$r, $deposit);
            $sheet->setCellValue('X'.$r, $refund);
            $sheet->setCellValue('Y'.$r, $refund > 0 ? $settle_channel : '-');
            $sheet->setCellValue('Z'.$r, $collect);
            $sheet->setCellValue('AA'.$r, $collect > 0 ? $settle_channel : '-');
            $r++;

            // แถวย่อย: 1 แถวต่อใบเสร็จ
            $sub_groups = ['ใบเสร็จค่าเช่าห้อง' => $rent_receipts, 'ใบเสร็จย้ายออก' => $move_out_receipts];
            foreach($sub_groups as $type_name => $receipts){
                foreach($receipts as $rc){
                    $sheet->setCellValue('J'.$r, $rc->receipt_number);
                    $sheet->setCellValue('K'.$r, $type_name);
                    $sheet->setCellValue('L'.$r, $rc->payment_channel == 7 ? 'หักจากเงินประกัน' : 'จ่ายเต็ม');
                    if($type_name == 'ใบเสร็จค่าเช่าห้อง'){
                        $sheet->setCellValue('M'.$r, $rc->invoice ? ((int) $rc->invoice->month).'/'.$rc->invoice->year : '-');
                        $sheet->setCellValue('N'.$r, $rc->total_amount);
                    }
                    $sheet->setCellValue('O'.$r, $rc->total_amount);
                    $sheet->setCellValue('P'.$r, $dmy($rc->payment_date));
                    $sheet->setCellValue('Q'.$r, optional($rc->user)->name);
                    $sheet->setCellValue('R'.$r, $channels[$rc->payment_channel] ?? '-');
                    $r++;
                }
            }
        }

        // ทั้งโครงการ → แทรกคอลัมน์ "สาขา" หน้าสุดของตาราง (ไม่มีคอลัมน์ลำดับ) — ทำก่อนเขียนส่วนสรุปด้านบน ส่วนสรุปจึงอยู่ตำแหน่งเดิม
        $isProject = $this->exportIsProject();
        if ($isProject) {
            $sheet->insertNewColumnBefore('A', 1); // เลื่อนตาราง + merge ไปขวา 1 คอลัมน์
            $sheet->setCellValue('A'.$head_row, 'สาขา');
            $sheet->mergeCells('A'.$head_row.':A'.($head_row + 1));
            foreach ($branch_rows as $row_no => $branch_id) {
                $sheet->setCellValue('A'.$row_no, $this->exportBranchName($branch_id));
            }
        }
        $last_col = $isProject ? 'AB' : 'AA';

        // ส่วนสรุปด้านบน (แถว 1-5)
        $setting_bill = \App\Models\Setting_bill::forBranch();
        $sheet->setCellValue('A1', $isProject
            ? $this->exportScopeName() // ทั้งโครงการ: "โครงการ X (สาขา A, B)" แทนชื่อบริษัทของสาขาเดียว
            : (optional($setting_bill)->company_name ?: optional(Branch::find(session('branch_id')))->name));
        // ต่อท้ายหัว/ชื่อไฟล์ด้วยฟิลเตอร์ที่เลือก (ห้อง / เลือกดู)
        $filter_text = '';
        if (trim((string) $request->search) !== '') {
            $filter_text .= ' ห้อง '.trim((string) $request->search);
        }
        $filter_text .= ['refund' => ' (คืนเงินประกันผู้เช่า)', 'collect' => ' (เก็บเงินผู้เช่าเพิ่ม)'][$request->settle] ?? '';
        $sheet->setCellValue('A2', 'ภาพรวมย้ายออกเดือน '.$month_text.$filter_text);
        $sheet->setCellValue('A3', 'รวมจำนวนห้องย้ายออกทั้งหมด');
        $sheet->setCellValue('C3', $room_count);
        $sheet->setCellValue('A4', 'รวมจำนวนเงินที่ต้องเก็บเพิ่มจากผู้เช่า');
        $sheet->setCellValue('C4', $sum_collect);
        $sheet->setCellValue('A5', 'รวมจำนวนเงินที่ต้องคืนให้ผู้เช่า');
        $sheet->setCellValue('C5', $sum_refund);
        $sheet->mergeCells('A2:D2');
        $sheet->mergeCells('A3:B3');
        $sheet->mergeCells('A4:B4');
        $sheet->mergeCells('A5:B5');
        $sheet->getStyle('A1:A2')->getFont()->setBold(true);

        // ตาราง: จัดกลาง + หัวตารางตัวหนา + ความกว้างคอลัมน์อัตโนมัติ (ยกเว้น A-B ที่มีข้อความสรุปยาวด้านบน)
        $last_row = max($r - 1, $head_row + 1);
        $sheet->getStyle('A'.$head_row.':'.$last_col.$last_row)->getAlignment()
              ->setHorizontal(Alignment::HORIZONTAL_CENTER)
              ->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle('A'.$head_row.':'.$last_col.($head_row + 1))->getFont()->setBold(true);
        $sheet->getColumnDimension('A')->setWidth(22);
        $sheet->getColumnDimension('B')->setWidth(18);
        for ($colIndex = 3; $colIndex <= ($isProject ? 28 : 27); $colIndex++) {
            $sheet->getColumnDimension(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex))->setAutoSize(true);
        }

        // ไฟล์นี้มีชื่อสาขา (A1) + ชื่อรายงาน/เดือน (A2) อยู่แล้ว → แก้แค่ชื่อไฟล์
        return $this->downloadReportExcel($spreadsheet, 'ภาพรวมย้ายออก '.$this->reportMonthText($request).$filter_text);
    }
    public function move_out(Request $request)
    {
        $data['page_url'] = 'report/move-out';

        $data['all_room'] = Receipt::orderBy('id','ASC')
                                    ->where('ref_status_id', 5)
                                    ->where('ref_type_id', 7)
                                    ->whereHas('room.floor.building', function ($query) {
                                        $query->where('ref_branch_id', session("branch_id"));
                                    })
                                    ->count();

        // ดึงครั้งเดียว + eager load payment_list กัน N+1 (เดิมดึงชุดเดียวกัน 2 รอบ และ total_amount ยิง query ทีละใบ)
        $move_out_receipts = Receipt::with('payment_list')
                                    ->orderBy('id','ASC')
                                    ->where('ref_status_id', 5)
                                    ->where('ref_type_id', 7)
                                    ->whereHas('room.floor.building', function ($query) {
                                        $query->where('ref_branch_id', session('branch_id'));
                                    })
                                    ->get();

        $yod_kun = $move_out_receipts->filter(function ($r) {
                                        return $r->total_amount > 0;
                                    });

        $data['yod_kun'] = $yod_kun->sum('total_amount');

        $keb = $move_out_receipts->filter(function ($r) {
                                        return $r->total_amount < 0;
                                    });

        $data['keb'] = $keb->sum('total_amount');

        return view('report/report-moveOut', $data);
    }
    public function badDebt(Request $request)
    {
        $data['count_room'] = RentBill::orderBy('rooms.name', 'ASC')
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
                                        ->distinct('rent_bills.id')
                                        ->count('rent_bills.id');
                                        
        $data['totalAmount'] = RentBill::orderBy('rooms.name', 'ASC')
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
                                        ->with('payment_list') // โหลดความสัมพันธ์เพื่อใช้ accessor
                                        ->get()
                                        ->sum(function ($bill) {
                                            return $bill->total_amount; // ใช้ accessor ที่คุณเขียนไว้
                                        });
                                        
        $data['all_room'] = Receipt::orderBy('id','ASC')
                                    ->where('ref_status_id', 5)
                                    ->where('ref_type_id', 7)
                                    ->where('move_out_type', 2)
                                    ->whereHas('room.floor.building', function ($query) {
                                        $query->where('ref_branch_id', session("branch_id"));
                                    })
                                    ->count();

        // ดึงครั้งเดียว + eager load payment_list กัน N+1 (เดิมดึงชุดเดียวกัน 2 รอบ และ total_amount ยิง query ทีละใบ)
        $bad_debt_receipts = Receipt::with('payment_list')
                                    ->orderBy('id','ASC')
                                    ->where('ref_status_id', 5)
                                    ->where('ref_type_id', 7)
                                    ->where('move_out_type', 2)
                                    ->whereHas('room.floor.building', function ($query) {
                                        $query->where('ref_branch_id', session('branch_id'));
                                    })
                                    ->get();

        $yod_kun = $bad_debt_receipts->filter(function ($r) {
                                        return $r->total_amount > 0;
                                    });

        $data['yod_kun'] = $yod_kun->sum('total_amount');

        $keb = $bad_debt_receipts->filter(function ($r) {
                                        return $r->total_amount < 0;
                                    });

        $data['keb'] = $keb->sum('total_amount');


        $data['page_url'] = 'report/bad-debt';
        return view('report/report-badDebt', $data);
    }
    // ยกเลิกรายงานหนี้สูญ: ใบย้ายออก(ผู้เช่าหนี) type 7 + ใบเสร็จผู้เช่าหนี type 5 ของสัญญาเดียวกัน → ref_status_id = 0
    //   ไม่นับในยอดสรุป/PDF/Excel อีก แต่ยังแสดงในรายงานพร้อมเหตุผล (เก็บร่องรอย)
    //   unblacklist = 1 → ปลดผู้เช่าออกจากบัญชีดำที่ตั้งไว้ตอนย้ายออกแบบผู้เช่าหนี
    public function badDebt_cancel(Request $request, $id)
    {
        try {
            $receipt = Receipt::where('ref_type_id', 7)
                            ->where('move_out_type', 2)
                            ->where('ref_status_id', 5)
                            ->whereHas('room.floor.building', function ($query) {
                                $query->where('ref_branch_id', session('branch_id'));
                            })
                            ->find($id);
            if (!$receipt) {
                return response()->json(['message' => 'ไม่พบรายการหนี้สูญ หรือถูกยกเลิกไปแล้ว'], 404);
            }
            $remark = trim((string) $request->remark);
            if ($remark === '') {
                return response()->json(['message' => 'กรุณาระบุเหตุผลการยกเลิก'], 422);
            }

            $cancel = [
                'ref_status_id'      => 0,
                'ref_user_cancel_id' => Auth::id(),
                'cancel_remark'      => $remark,
            ];
            Receipt::where('id', $receipt->id)->update($cancel);
            if ($receipt->ref_contract_id) {
                Receipt::where('ref_contract_id', $receipt->ref_contract_id) // ใบเสร็จผู้เช่าหนี
                       ->where('ref_type_id', 5)
                       ->where('move_out_type', 2)
                       ->where('ref_status_id', 5)
                       ->update($cancel);
            }
            // บิลค่าเช่าที่ถูกตั้งเป็นหนี้สูญ (4) ตอนย้ายออกแบบผู้เช่าหนี → กลับเป็นค้างชำระ (7)
            RentBill::where('ref_room_id', $receipt->ref_room_id)
                ->where('ref_type_id', 1)
                ->where('ref_status_id', 4)
                ->where(function ($q) use ($receipt) {
                    $q->where('ref_occupancy_id', $receipt->ref_occupancy_id ?: -1)
                      ->orWhere('ref_contract_id', $receipt->ref_contract_id ?: -1);
                })
                ->update(['ref_status_id' => 7]);

            if ((int) $request->unblacklist === 1 && $receipt->ref_renter_id) {
                \App\Models\Renter::where('id', $receipt->ref_renter_id)->update([
                    'blacklist_status' => 0,
                    'blacklist_detail' => null,
                    'blacklist_date'   => null,
                ]);
            }

            // ReportController + LeaveController (ฉีดผ่าน constructor) ต่างเปิด DB::beginTransaction() ระดับไฟล์
            // → transaction ซ้อน 2 ชั้น commit ครั้งเดียวไม่พอ (จบ request แล้ว rollback เงียบ) — commit ให้ครบทุกชั้น
            while (DB::transactionLevel() > 0) {
                DB::commit();
            }
            return response()->json(['success' => true]);
        } catch (\Throwable $err) {
            while (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            report($err);
            return response()->json(['message' => 'ยกเลิกไม่สำเร็จ'], 500);
        }
    }
    public function badDebt_datatable(Request $request)
    {
        $results = Receipt::orderBy('id','DESC')
                            ->whereIn('ref_status_id', [5, 0]) // 0 = ยกเลิกรายงานหนี้สูญแล้ว (แสดงพร้อมเหตุผล ไม่นับยอด)
                            ->where('ref_type_id', 7)
                            ->where('move_out_type', 2)
                            ->with(['payment_list', 'room.floor', 'user'])
                            ->whereHas('room.floor.building', function ($query) {
                                $query->where('ref_branch_id', session("branch_id"));
                            });

        if (!empty($request->month) && preg_match('/^\d{4}-\d{2}$/', $request->month)) {
            [$year, $month] = explode('-', $request->month);
            $results = $results->whereRaw("DATE_FORMAT(COALESCE(payment_date, created_at), '%Y-%m') = ?", [sprintf('%04d-%02d', $year, $month)]); // เดือนของวันที่ชำระเงิน
        }

        $limit = self::NO_PAGINATE_LIMIT; // รายงานไม่แบ่งหน้า แสดงทุกแถว

        $results = $results->paginate($limit, ['*'], 'page', 1);
        // เรียง ชั้น → ตึก → ห้อง (จัดกลุ่มชั้นแบบผังห้อง)
        $results = $this->floorGroupByRoom($results, fn ($row) => $row->room);

        $data['list_data'] = $results->appends(request()->query());
        $data['query'] = request()->query();
        $data['query']['limit'] = $limit;

        $data['list_data'] = $results;

        return view('report/report-badDebt-table', $data);
    }
        public function view_overview_excel(Request $request)
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // ทั้งโครงการ → เพิ่มคอลัมน์ "สาขา" หน้าสุด (ไม่มีคอลัมน์ลำดับ) แล้วเลื่อนคอลัมน์เดิมไปขวา 1 คอลัมน์
        $isProject = $this->exportIsProject();
        $off = $isProject ? 1 : 0;
        $c = fn ($col) => \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(
            \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($col) + $off
        ); // ตัวอักษรคอลัมน์เดิม → ตำแหน่งจริง

        // สร้างหัวตาราง 2 แถว
        if ($isProject) {
            $sheet->mergeCells('A1:A2')->setCellValue('A1', 'สาขา');
        }
        $sheet->mergeCells($c('A').'1:'.$c('A').'2')->setCellValue($c('A').'1', 'ห้อง');
        $sheet->mergeCells($c('B').'1:'.$c('H').'1')->setCellValue($c('B').'1', 'บิลค่าเช่าห้อง');
        $sheet->mergeCells($c('I').'1:'.$c('J').'1')->setCellValue($c('I').'1', 'บิลจองห้อง');
        $sheet->mergeCells($c('K').'1:'.$c('L').'1')->setCellValue($c('K').'1', 'บิลเงินประกัน');
        $sheet->mergeCells($c('M').'1:'.$c('N').'1')->setCellValue($c('M').'1', 'บิลย้ายออก');
        $sheet->mergeCells($c('O').'1:'.$c('O').'2')->setCellValue($c('O').'1', 'คืนเงินประกัน');

        $sheet->setCellValue($c('B').'2', 'ค่าเช่าห้อง');
        $sheet->setCellValue($c('C').'2', 'ค่าน้ำ');
        $sheet->setCellValue($c('D').'2', 'ค่าไฟ');
        $sheet->setCellValue($c('E').'2', 'ค่าที่จอดรถยนต์');
        $sheet->setCellValue($c('F').'2', 'ค่าที่จอดรถมอเตอร์ไซค์');
        $sheet->setCellValue($c('G').'2', 'ส่วนกลาง');
        $sheet->setCellValue($c('H').'2', 'ค่าไฟเกิน');
        $sheet->setCellValue($c('I').'2', 'ค่ามัดจำการจอง');
        $sheet->setCellValue($c('J').'2', 'คืนมัดจำการจอง');
        $sheet->setCellValue($c('K').'2', 'ค่าประกันห้อง');
        $sheet->setCellValue($c('L').'2', 'หักค่ามัดจำจอง');
        $sheet->setCellValue($c('M').'2', 'ค่าน้ำ');
        $sheet->setCellValue($c('N').'2', 'ค่าไฟ');

        // สไตล์หัวตาราง
        $sheet->getStyle('A1:'.$c('O').'2')->applyFromArray([
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN],
            ],
            'font' => ['bold' => true],
        ]);

        $sheet->getRowDimension(1)->setRowHeight(30);
        $sheet->getRowDimension(2)->setRowHeight(25);
        foreach (range('A', $c('O')) as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // ดึงข้อมูลจากฐานข้อมูล (สาขานี้ / ทั้งโครงการ)
        $results = self::overviewRows($request, $this->exportBranchIds());

        // ใส่ข้อมูลเริ่มที่แถว 3
        $rowIndex = 3;
        foreach ($results as $row) {
            $sheet->fromArray(array_merge($isProject ? [$this->exportBranchName($row->export_branch_id)] : [], [
                // เก็บเป็นตัวเลขจริง (ไม่ใช้ number_format ที่กลายเป็นข้อความ) — แสดงคั่นหลักพันด้วย number format ด้านล่าง
                $row->room_name,
                (float) $row->rent,
                (float) $row->water,
                (float) $row->electricity,
                (float) $row->car_parking, // ค่าที่จอดรถยนต์
                (float) $row->motorcycle_parking, // ค่าที่จอดรถมอเตอร์ไซค์
                (float) $row->common_fee, // ส่วนกลาง
                (float) $row->electricity_over, // ค่าไฟเกิน
                (float) $row->booking, // ค่ามัดจำการจอง
                (float) $row->booking_refund, // คืนมัดจำ
                (float) $row->deposit, // ค่าประกันห้อง
                (float) $row->booking_deducted, // หักค่ามัดจำจอง
                (float) $row->move_out_water, // ค่าน้ำย้ายออก
                (float) $row->move_out_electricity, // ค่าไฟย้ายออก
                (float) $row->deposit_refund  // คืนเงินประกัน
            ]), null, 'A' . $rowIndex++, true); // strictNullComparison: เลข 0 ยังเป็น 0
        }
        if ($rowIndex > 3) {
            $sheet->getStyle($c('B').'3:'.$c('O').($rowIndex - 1))->getNumberFormat()->setFormatCode('#,##0.00');
        }

        // สร้างไฟล์ (เดิมตั้งชื่อผิดเป็น "รายงานจองรายเดือน_")
        $title = 'ภาพรวม '.$this->reportMonthText($request);
        $this->applyReportHeader($sheet, $title);
        return $this->downloadReportExcel($spreadsheet, $title);
    }
    // Excel รายงานหนี้สูญ — ข้อมูลชุดเดียวกับหน้าจอ badDebt_datatable (ใบย้ายออกผู้เช่าหนี type 7 move_out_type 2 กรองเดือนของวันที่ชำระเงิน)
    //   คอลัมน์ตามการ์ดหน้าจอ: ค่าน้ำ / ค่าไฟ / รายการหนี้ / รวม / เงินประกัน / หอพักได้รับเงินประกัน-หนี้สูญ
    //   ใบที่ยกเลิกหนี้สูญแล้ว (status 0) แสดงพร้อมสถานะ "ยกเลิกแล้ว" แต่ไม่นับในแถวรวม
    public function badDebt_export_excel(Request $request)
    {
        $results = Receipt::orderBy('id','DESC')
                            ->whereIn('ref_status_id', [5, 0])
                            ->where('ref_type_id', 7)
                            ->where('move_out_type', 2)
                            ->with(['payment_list', 'room.floor.building'])
                            ->whereHas('room.floor.building', function ($query) {
                                $query->whereIn('ref_branch_id', $this->exportBranchIds()); // สาขานี้ / ทั้งโครงการ (?scope=project)
                            });
        self::wherePaidMonth($results, $request->month); // เดือนของวันที่ชำระเงิน (เหมือนหน้าจอ)

        // เรียง ชั้น → ตึก → ห้อง เหมือนหน้าจอ
        $results = $this->floorGroupByRoom($results->get(), fn ($row) => $row->room);

        $isProject = $this->exportIsProject(); // ทั้งโครงการ → เพิ่มคอลัมน์สาขา
        $data = [
            array_merge(["ลำดับ"], $isProject ? ["สาขา"] : [], [
                "ห้อง", "เลขที่ใบเสร็จ", "วันที่", "ค่าน้ำ", "ค่าไฟ", "รายการหนี้", "รวม", "เงินประกัน", "หอพักได้รับเงินประกัน", "หนี้สูญ", "สถานะ", "หมายเหตุ",
            ])
        ];
        $sum = ['water' => 0, 'electric' => 0, 'debt' => 0, 'total' => 0, 'deposit' => 0, 'received' => 0, 'bad' => 0];
        foreach ($results as $key => $row) {
            // สูตรเดียวกับ report-badDebt-table
            $items = $row->payment_list ?? collect();
            $water = $items->filter(fn ($i) => str_contains($i->title, 'ค่าน้ำ'))->sum('price');
            $electric = $items->filter(fn ($i) => str_contains($i->title, 'ค่าไฟ'))->sum('price');
            $depositSum = $items->filter(fn ($i) => str_contains($i->title, 'ประกัน'))->sum('price');
            $debtSum = $items->reject(fn ($i) => str_contains($i->title, 'ค่าน้ำ') || str_contains($i->title, 'ค่าไฟ') || str_contains($i->title, 'ประกัน'))->sum('price');
            $moveOutTotal = $water + $electric + $debtSum;
            $received = $depositSum - $moveOutTotal;
            $isCancelled = (int) $row->ref_status_id === 0;

            if (!$isCancelled) { // ยกเลิกหนี้สูญแล้ว ไม่นับในแถวรวม (เหมือนยอดสรุปหน้าจอ)
                $sum['water'] += $water;
                $sum['electric'] += $electric;
                $sum['debt'] += $debtSum;
                $sum['total'] += $moveOutTotal;
                $sum['deposit'] += $depositSum;
                $sum['received'] += max(0, $received);
                $sum['bad'] += max(0, -$received);
            }

            $data[] = array_merge([$key + 1], $isProject ? [$this->exportBranchName(optional(optional(optional($row->room)->floor)->building)->ref_branch_id)] : [], [
                optional($row->room)->name,
                $row->receipt_number,
                $row->paid_at ? date('d/m/Y', strtotime($row->paid_at)) : '-',
                (float) $water,
                (float) $electric,
                (float) $debtSum,
                (float) $moveOutTotal,
                (float) $depositSum,
                $received >= 0 ? (float) $received : 0,
                $received < 0 ? (float) abs($received) : 0,
                $isCancelled ? 'ยกเลิกแล้ว' : 'หนี้สูญ',
                trim((string) $row->remark.($isCancelled ? ' (เหตุผลยกเลิก: '.($row->cancel_remark ?: '-').')' : '')),
            ]);
        }
        $data[] = array_merge(['รวม'], $isProject ? [''] : [], [
            '', '', '', $sum['water'], $sum['electric'], $sum['debt'], $sum['total'], $sum['deposit'], $sum['received'], $sum['bad'], '', '',
        ]);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray($data, null, 'A1', true); // strictNullComparison: เลข 0 ยังเป็น 0
        $highestColumn = $sheet->getHighestColumn();
        $highestRow = $sheet->getHighestRow();
        $highestColumnIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($highestColumn);
        for ($colIndex = 1; $colIndex <= $highestColumnIndex; $colIndex++) {
            $sheet->getColumnDimension(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex))->setAutoSize(true);
        }
        $sheet->getStyle('A1:'.$highestColumn.$highestRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        // คอลัมน์เงิน (ค่าน้ำ … หนี้สูญ) เป็นตัวเลขจริง แสดงคั่นหลักพัน
        $off = $isProject ? 1 : 0;
        $moneyFrom = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(5 + $off);
        $moneyTo = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(11 + $off);
        $sheet->getStyle($moneyFrom.'2:'.$moneyTo.$highestRow)->getNumberFormat()->setFormatCode('#,##0.00');
        $sheet->getStyle('A'.$highestRow.':'.$highestColumn.$highestRow)->getFont()->setBold(true);

        $title = 'ภาพรวมหนี้สูญ '.$this->reportMonthText($request);
        $this->applyReportHeader($sheet, $title);
        return $this->downloadReportExcel($spreadsheet, $title);
    }
    public function monthly_booking(Request $request)
    {
        // $receipt = Receipt:;
        $data['page_url'] = 'report/monthly-booking';
        return view('report/report-monthlyBooking', $data);
    }
    // ===================== ภาพรวมจองรายวัน =====================
    public function daily_booking(Request $request)
    {
        $data['page_url'] = 'report/daily-booking';
        return view('report/report-dailyBooking', $data);
    }

    // map สถานะจาก occupancy + room status (ตามที่ตกลง)
    private function daily_booking_status($occ, $rfr, $room)
    {
        if (optional($occ)->status == 3) {
            return ['key' => 'cancel',   'label' => 'ยกเลิก',     'class' => 'danger'];
        }
        if (optional($rfr)->status == 0) {
            return ['key' => 'checkout', 'label' => 'เช็คเอ้าท์', 'class' => 'warning'];
        }
        if ($room && $occ && $room->ref_occupancy_id == $occ->id && $room->status == 2) {
            return ['key' => 'checkin',  'label' => 'เช็คอิน',    'class' => 'success'];
        }
        return ['key' => 'wait', 'label' => 'รอเช็คอิน', 'class' => 'secondary'];
    }

    // ดึงรายการจองรายวันทั้งหมด (1 แถว = 1 บิลค่าเช่ารายวัน) พร้อมคำนวณสถานะ/ยอด
    private function daily_booking_rows()
    {
        $bills = RentBill::query()
                    ->where('rent_bills.ref_type_id', 1)
                    ->where('rent_bills.initial_bill', 1)
                    ->join('occupancys', 'rent_bills.ref_occupancy_id', '=', 'occupancys.id')
                    ->where('occupancys.booking_type', 1)
                    ->join('rooms', 'rent_bills.ref_room_id', '=', 'rooms.id')
                    ->join('floors', 'rooms.ref_floor_id', '=', 'floors.id')
                    ->join('buildings', 'floors.ref_building_id', '=', 'buildings.id')
                    ->whereIn('buildings.ref_branch_id', $this->exportBranchIds()) // สาขานี้ / ทั้งโครงการ (เฉพาะ Excel ส่ง ?scope=project)
                    // receipt.payment_list_not_fine = ใช้ใน total_paid_amount (เดิมยิง query ทีละใบเสร็จ)
                    ->with(['occupancy', 'room', 'room_for_rent.renter', 'room_for_rent.user', 'contract', 'payment_list', 'receipt.payment_list', 'receipt.payment_list_not_fine'])
                    ->select('rent_bills.*', 'buildings.id as fg_building_id', 'floors.name as fg_floor_name', 'buildings.ref_branch_id as export_branch_id')
                    ->orderByDesc('rent_bills.id')
                    ->get();

        return $bills->map(function ($bill) {
            $occ    = $bill->occupancy;
            $rfr    = $bill->room_for_rent;
            $room   = $bill->room;
            $renter = optional($rfr)->renter;
            $status = $this->daily_booking_status($occ, $rfr, $room);

            return (object) [
                'invoice_number'  => $bill->invoice_number,
                'booking_date'    => optional($renter)->booking_date,
                'cancel_date'     => $status['key'] == 'cancel' ? optional($occ)->updated_at : null,
                'booking_channel' => optional($renter)->booking_channel,
                'renter_name'     => $renter ? $renter->fullName() : '-',
                'check_in'        => optional($rfr)->start_stay_date,
                'check_out'       => optional($rfr)->end_stay_date,
                'nights'          => optional($rfr)->period_day,
                'room_name'       => optional($room)->name,
                'status_key'      => $status['key'],
                'status_label'    => $status['label'],
                'status_class'    => $status['class'],
                'room_rate'       => $bill->payment_list->where('discount', 0)->sum('price'),
                'net_total'       => $bill->total_amount,
                'paid'            => $bill->total_paid_amount,
                'balance'         => $bill->balance_amount,
                'remark'          => $bill->remark,
                'bill_id'         => $bill->id,
                'fg_floor_name'   => $bill->fg_floor_name,  // จัดกลุ่มชั้น (ใช้เฉพาะหน้าจอ)
                'fg_building_id'  => $bill->fg_building_id,
                'export_branch_id' => $bill->export_branch_id, // คอลัมน์สาขา (Excel ทั้งโครงการ)
            ];
        });
    }

    // ใช้ filter วันที่/สถานะ/การชำระ/ค้นหา ร่วมกัน
    private function daily_booking_filtered(Request $request)
    {
        $rows = $this->daily_booking_rows();

        // ฟิลเตอร์ช่วงวันที่ (ภายในเดือนที่เลือก) ตามประเภทวันที่ที่เลือก
        [$from, $to] = $this->daily_booking_range($request);
        if ($from && $to) {
            $fields = [
                'booking'  => ['booking_date'],
                'checkin'  => ['check_in'],
                'checkout' => ['check_out'],
            ][$request->date_type] ?? ['booking_date', 'check_in', 'check_out']; // ทั้งหมด = วันใดวันหนึ่งอยู่ในช่วง
            $rows = $rows->filter(function ($r) use ($fields, $from, $to) {
                foreach ($fields as $f) {
                    if (!empty($r->$f)) {
                        $d = date('Y-m-d', strtotime($r->$f));
                        if ($d >= $from && $d <= $to) {
                            return true;
                        }
                    }
                }
                return false;
            });
        }
        return $rows->values();
    }

    // ช่วงวันที่ของรายงานจองรายวัน: date_from/date_to (Y-m-d) ถูกบีบให้อยู่ในเดือนที่เลือก; ไม่ส่ง = ทั้งเดือน
    private function daily_booking_range(Request $request): array
    {
        $valid = fn ($d) => is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d);
        $from = $valid($request->date_from) ? $request->date_from : null;
        $to   = $valid($request->date_to) ? $request->date_to : null;

        if (!empty($request->month) && preg_match('/^\d{4}-\d{2}$/', $request->month)) {
            $mStart = $request->month.'-01';
            $mEnd   = date('Y-m-t', strtotime($mStart));
            $from = ($from && $from >= $mStart && $from <= $mEnd) ? $from : $mStart;
            $to   = ($to && $to >= $mStart && $to <= $mEnd) ? $to : $mEnd;
        } elseif (!$from && !$to) {
            return [null, null];
        }
        $from = $from ?: $to;
        $to   = $to ?: $from;
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }
        return [$from, $to];
    }

    // ข้อความต่อท้ายหัวรายงาน (PDF/Excel) เช่น "วันที่เข้าพัก 05/11/2026 - 20/11/2026" — ทั้งเดือน+ทั้งหมด = ว่าง
    private function daily_booking_range_text(Request $request): string
    {
        [$from, $to] = $this->daily_booking_range($request);
        $label = ['booking' => 'วันที่จอง', 'checkin' => 'วันที่เข้าพัก', 'checkout' => 'วันที่ออก'][$request->date_type] ?? '';
        $fullMonth = !empty($request->month) && $from === $request->month.'-01' && $to === date('Y-m-t', strtotime($from));
        if (!$from || ($fullMonth && $label === '')) {
            return '';
        }
        $range = $fullMonth ? '' : date('d/m/Y', strtotime($from)).' - '.date('d/m/Y', strtotime($to));
        return trim(($label ?: 'วันที่').' '.$range);
    }

    // ฟิลเตอร์ย่อย: สถานะ / การชำระ / ค้นหา + เรียงลำดับ — ใช้ร่วมกันทั้งหน้าจอ / PDF / Excel
    private function daily_booking_list($base, Request $request)
    {
        $list = $base;
        if (!empty($request->status)) {
            $list = $list->where('status_key', $request->status);
        }
        if ($request->payment_status === 'paid') {
            $list = $list->filter(fn ($r) => $r->balance <= 0);
        } elseif ($request->payment_status === 'unpaid') {
            $list = $list->filter(fn ($r) => $r->balance > 0);
        }
        if (!empty($request->search)) {
            $kw = mb_strtolower(trim($request->search));
            $list = $list->filter(function ($r) use ($kw) {
                return mb_strpos(mb_strtolower(($r->room_name ?? '') . ' ' . ($r->renter_name ?? '') . ' ' . ($r->invoice_number ?? '')), $kw) !== false;
            });
        }
        // เรียง ชั้น → ตึก → ห้อง (จัดกลุ่มชั้นแบบผังห้อง) — บิลล่าสุดก่อนเป็นตัวรองในห้องเดียวกัน
        return $this->sortByFloorGroup($list->values(), 'room_name');
    }

    public function daily_booking_datatable(Request $request)
    {
        $base = $this->daily_booking_filtered($request);

        // สรุปการ์ดด้านบน (อิงช่วงวันที่ที่เลือก)
        $data['count_total']    = $base->count();
        $data['count_checkin']  = $base->where('status_key', 'checkin')->count();
        $data['count_checkout'] = $base->where('status_key', 'checkout')->count();
        $data['count_cancel']   = $base->where('status_key', 'cancel')->count();

        $active = $base->where('status_key', '!=', 'cancel');
        $data['sum_net']     = $active->sum('net_total');
        $data['sum_paid']    = $active->sum('paid');
        $data['sum_balance'] = $active->sum('balance');

        $list = $this->daily_booking_list($base, $request);

        // manual paginate
        $limit = self::NO_PAGINATE_LIMIT; // รายงานไม่แบ่งหน้า แสดงทุกแถว
        $page  = 1;
        $paginator = new \Illuminate\Pagination\LengthAwarePaginator(
            $list->forPage($page, $limit)->values(),
            $list->count(),
            $limit,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );

        $data['list_data'] = $paginator;
        return view('report/report-dailyBooking-table', $data);
    }

    public function daily_booking_excel(Request $request)
    {
        // ฟิลเตอร์ชุดเดียวกับหน้าจอ: ช่วงวันที่ + สถานะ / การชำระ / ค้นหา
        $list = $this->daily_booking_list($this->daily_booking_filtered($request), $request);

        $spreadsheet = new Spreadsheet();
        $isProject = $this->exportIsProject(); // ทั้งโครงการ → เพิ่มคอลัมน์สาขา (ไม่มีคอลัมน์ลำดับ → ไว้หน้าสุด)
        $data = [
            array_merge($isProject ? ["สาขา"] : [], [
                "หมายเลขการจอง", "วันที่จอง", "วันที่ยกเลิก", "ช่องทางการจอง", "ชื่อผู้จอง",
                "วันที่เช็คอิน", "วันที่เช็คเอ้าท์", "จำนวนคืน", "ห้อง", "สถานะ",
                "ค่าห้องพัก", "รวมสุทธิ", "ชำระเงินแล้ว", "ค้างชำระ", "หมายเหตุ"
            ])
        ];
        foreach ($list as $r) {
            $data[] = array_merge($isProject ? [$this->exportBranchName($r->export_branch_id)] : [], [
                $r->invoice_number,
                $r->booking_date ? date('d/m/Y', strtotime($r->booking_date)) : '',
                $r->cancel_date ? date('d/m/Y', strtotime($r->cancel_date)) : '',
                $r->booking_channel,
                $r->renter_name,
                $r->check_in ? date('d/m/Y', strtotime($r->check_in)) : '',
                $r->check_out ? date('d/m/Y', strtotime($r->check_out)) : '',
                $r->nights,
                $r->room_name,
                $r->status_label,
                $r->room_rate,
                $r->net_total,
                $r->paid,
                $r->balance,
                $r->remark,
            ]);
        }
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray($data);
        $highestColumnIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($sheet->getHighestColumn());
        for ($colIndex = 1; $colIndex <= $highestColumnIndex; $colIndex++) {
            $sheet->getColumnDimension(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex))->setAutoSize(true);
        }
        $sheet->getStyle('A1:' . $sheet->getHighestColumn() . $sheet->getHighestRow())
              ->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        $title = trim('ภาพรวมจองรายวัน '.$this->reportMonthText($request).' '.$this->daily_booking_range_text($request));
        $this->applyReportHeader($sheet, $title);
        return $this->downloadReportExcel($spreadsheet, $title);
    }
    // ===================== รายงานการยกเลิกบิล (ใบเสร็จที่ถูกยกเลิก) =====================
    public function bill_cancellation(Request $request)
    {
        $data['page_url'] = 'report/bill-cancellation';
        return view('report/report-billCancellation', $data);
    }

    private function bill_cancellation_query(Request $request)
    {
        $q = Receipt::where('receipts.ref_status_id', 0) // 0 = ใบเสร็จที่ยกเลิก
                    ->join('rooms', 'receipts.ref_room_id', '=', 'rooms.id')
                    ->join('floors', 'rooms.ref_floor_id', '=', 'floors.id')
                    ->join('buildings', 'floors.ref_building_id', '=', 'buildings.id')
                    ->whereIn('buildings.ref_branch_id', $this->exportBranchIds()) // สาขานี้ / ทั้งโครงการ (เฉพาะ Excel ส่ง ?scope=project)
                    ->leftJoin('rent_bills', 'receipts.ref_rent_bill_id', '=', 'rent_bills.id')
                    ->leftJoin('renters', 'receipts.ref_renter_id', '=', 'renters.id')
                    ->leftJoin('users as uc', 'receipts.ref_user_cancel_id', '=', 'uc.id')
                    ->with('payment_list')
                    ->select(
                        'receipts.*',
                        'rooms.name as room_name',
                        'rent_bills.invoice_number',
                        DB::raw('CONCAT(renters.name, " ", COALESCE(renters.surname, "")) as renter_name'),
                        'uc.name as cancel_by',
                        'buildings.id as fg_building_id',
                        'floors.name as fg_floor_name',
                        'buildings.ref_branch_id as export_branch_id'
                    )
                    ->orderByDesc('receipts.id');

        if (!empty($request->month) && preg_match('/^\d{4}-\d{2}$/', $request->month)) {
            [$year, $month] = explode('-', $request->month);
            $q->whereYear('receipts.updated_at', $year)->whereMonth('receipts.updated_at', $month);
        }
        if (!empty($request->search)) {
            $kw = trim($request->search);
            $q->where(function ($w) use ($kw) {
                $w->where('rooms.name', 'like', "%$kw%")
                  ->orWhere('receipts.receipt_number', 'like', "%$kw%")
                  ->orWhere('rent_bills.invoice_number', 'like', "%$kw%")
                  ->orWhere('renters.name', 'like', "%$kw%")
                  ->orWhere('renters.surname', 'like', "%$kw%");
            });
        }
        return $q;
    }

    public function bill_cancellation_datatable(Request $request)
    {
        $summary = $this->bill_cancellation_query($request)->get();
        $data['count_cancel']  = $summary->count();
        $data['sum_amount']    = $summary->sum(function ($r) { return $r->total_amount; });

        $limit = self::NO_PAGINATE_LIMIT; // รายงานไม่แบ่งหน้า แสดงทุกแถว

        $data['list_data'] = $this->bill_cancellation_query($request)->paginate($limit, ['*'], 'page', 1)->appends(request()->query());
        // เรียง ชั้น → ตึก → ห้อง (จัดกลุ่มชั้นแบบผังห้อง) — ใบเสร็จล่าสุดก่อนเป็นตัวรองในห้องเดียวกัน
        $data['list_data'] = $this->sortByFloorGroup($data['list_data'], 'room_name');
        return view('report/report-billCancellation-table', $data);
    }

    public function bill_cancellation_excel(Request $request)
    {
        $list = $this->bill_cancellation_query($request)->get();

        $spreadsheet = new Spreadsheet();
        $isProject = $this->exportIsProject(); // ทั้งโครงการ → เพิ่มคอลัมน์สาขา
        $data = [
            array_merge(["ลำดับ"], $isProject ? ["สาขา"] : [], [
                "เลขที่ใบเสร็จ", "เลขที่บิล", "ห้อง", "ผู้เช่า",
                "จำนวนเงิน (บาท)", "วันที่ใบเสร็จ", "วันที่ยกเลิก", "ยกเลิกโดย", "เหตุผลการยกเลิก"
            ])
        ];
        foreach ($list as $i => $r) {
            $data[] = array_merge([$i + 1], $isProject ? [$this->exportBranchName($r->export_branch_id)] : [], [
                $r->receipt_number,
                $r->invoice_number,
                $r->room_name,
                $r->renter_name,
                $r->total_amount,
                $r->payment_date ? date('d/m/Y', strtotime($r->payment_date)) : '',
                $r->updated_at ? date('d/m/Y', strtotime($r->updated_at)) : '',
                $r->cancel_by,
                $r->cancel_remark,
            ]);
        }
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray($data);
        $highestColumnIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($sheet->getHighestColumn());
        for ($colIndex = 1; $colIndex <= $highestColumnIndex; $colIndex++) {
            $sheet->getColumnDimension(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex))->setAutoSize(true);
        }
        $sheet->getStyle('A1:' . $sheet->getHighestColumn() . $sheet->getHighestRow())
              ->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        $title = 'ภาพรวมการยกเลิกบิล '.$this->reportMonthText($request);
        $this->applyReportHeader($sheet, $title);
        return $this->downloadReportExcel($spreadsheet, $title);
    }

    // PDF สำหรับพิมพ์
    public function daily_booking_pdf(Request $request)
    {
        $data['list_data'] = $this->daily_booking_list($this->daily_booking_filtered($request), $request); // ฟิลเตอร์เดียวกับหน้าจอ
        $data['month'] = $request->month;
        $data['range_text'] = $this->daily_booking_range_text($request);
        return view('report/pdf-dailyBooking', $data);
    }
    public function bill_cancellation_pdf(Request $request)
    {
        $data['list_data'] = $this->bill_cancellation_query($request)->get();
        $data['month'] = $request->month;
        return view('report/pdf-billCancellation', $data);
    }
    // ===== รายงานจองรายเดือน: ใช้ query/row เดียวกันทั้งหน้าจอ, PDF และ Excel =====

    // query หลัก: การจองรายเดือน (booking_type = 2) ของสาขาที่เลือก เรียงตามวันที่จอง
    private function monthly_booking_query(Request $request)
    {
        $results = Occupancy::where('occupancys.booking_type', 2)
                        ->whereHas('room.floor.building', function ($query) {
                            $query->whereIn('ref_branch_id', $this->exportBranchIds()); // สาขานี้ / ทั้งโครงการ (เฉพาะ Excel ส่ง ?scope=project)
                        })
                        ->with([
                            'room.floor.building', // building → สาขาของแถว (คอลัมน์ "สาขา" ใน Excel ทั้งโครงการ)
                            'room_for_rent.renter',
                            'room_for_rent.user',
                            'room_for_rent.rent_bill_reserve.receipt',
                        ])
                        ->orderBy( // เรียงตามวันที่เข้าพัก
                            DB::table('room_for_rents')
                                ->selectRaw('COALESCE(room_for_rents.start_stay_date, room_for_rents.date_stay)')
                                ->whereColumn('room_for_rents.ref_occupancy_id', 'occupancys.id')
                                ->limit(1),
                            'asc'
                        );

        // กรองเดือนตาม "วันที่เข้าพัก" (room_for_rents.start_stay_date, ไม่มี → date_stay) — เดิมกรองตามวันที่จอง
        if (!empty($request->month) && preg_match('/^\d{4}-\d{2}$/', $request->month)) {
            [$year, $month] = explode('-', $request->month);
            $results = $results->whereHas('room_for_rent', function ($query) use ($year, $month) {
                                    $query->whereRaw('YEAR(COALESCE(start_stay_date, date_stay)) = ?', [(int) $year])
                                          ->whereRaw('MONTH(COALESCE(start_stay_date, date_stay)) = ?', [(int) $month]);
                                });
        }

        return $results;
    }

    // แปลง occupancy 1 แถว เป็นข้อมูลที่ใช้แสดงผล (หน้าจอ/PDF/Excel ใช้ตัวนี้ร่วมกัน)
    private function monthly_booking_row($occ)
    {
        $rfr          = $occ->room_for_rent;
        $renter       = optional($rfr)->renter;
        $reserve_bill = optional($rfr)->rent_bill_reserve;          // บิลค่าจอง
        $receipt      = $reserve_bill ? $reserve_bill->receipt->first() : null;

        $channel = [
            1 => 'เงินสด', 2 => 'โอนเงิน', 3 => 'บัตรเครดิต',
            4 => 'Agoda', 5 => 'Expedia', 6 => 'Airbnb', 7 => 'หักจากเงินประกัน',
        ];

        return (object) [
            'room_name'     => optional($occ->room)->name,
            'renter_name'   => $renter ? $renter->fullName() : '-',
            'booking_date'  => optional($renter)->booking_date,
            'stay_date'     => optional($rfr)->start_stay_date ?: optional($rfr)->date_stay, // วันที่เข้าพัก (ใช้กรองเดือน)
            'channel'     => $receipt ? ($channel[$receipt->payment_channel] ?? '-') : '-',
            'user_name'     => optional(optional($rfr)->user)->name,
            'deposit'       => optional($rfr)->deposit ?? 0,
            'is_cancel'     => $occ->status == 3,
            'status_label'  => $occ->status == 3 ? 'ยกเลิก' : 'จองแล้ว',
            'cancel_remark' => $occ->cancel_remark,
            // จัดกลุ่มชั้น (ใช้เฉพาะหน้าจอ)
            'fg_floor_name'  => optional(optional($occ->room)->floor)->name,
            'fg_building_id' => optional(optional($occ->room)->floor)->ref_building_id,
            'export_branch_id' => optional(optional(optional($occ->room)->floor)->building)->ref_branch_id, // คอลัมน์สาขา (Excel ทั้งโครงการ)
        ];
    }

    // ค่ามัดจำการจอง = ใบเสร็จ type 3: ยอดบวก = รับ, ยอดติดลบ = คืน (RoomController::delete_reserve) — ไม่นับใบเสร็จยกเลิก
    //   รับโดย = receipts.ref_user_id; คืนโดย = ผู้บันทึกรายจ่ายคืนมัดจำ (income_expenses.ref_receipt_id) เพราะใบคืนคัดลอก ref_user_id จากใบรับ
    //   คืน [รับ, คืน] แต่ละตัว = ['total' => ยอดรวม, 'users' => [['name','amount'], ...] เรียงยอดมากก่อน]
    private function monthly_booking_deposit_summary($occupancyQuery): array
    {
        $occIds = $occupancyQuery->reorder()->pluck('occupancys.id');

        $receipts = Receipt::where('ref_type_id', 3)
                        ->where('ref_status_id', '!=', 0)
                        ->whereIn('ref_occupancy_id', $occIds)
                        ->with('user')
                        ->get();

        // ผู้บันทึกการคืน (รายจ่าย) ของใบคืนแต่ละใบ
        $refundIds = $receipts->where('total_amount', '<', 0)->pluck('id');
        $refundUsers = $refundIds->isEmpty() ? collect() : IncomeExpenses::whereIn('ref_receipt_id', $refundIds)
                        ->whereNotNull('ref_user_id')
                        ->pluck('ref_user_id', 'ref_receipt_id');
        $userNames = User::whereIn('id', $refundUsers->values()->unique())->pluck('name', 'id');

        $group = function ($rows, $nameOf) {
            $users = $rows->groupBy($nameOf)->map(fn ($g, $name) => [
                'name'   => $name,
                'amount' => abs($g->sum('total_amount')),
            ])->sortByDesc('amount')->values()->all();
            return ['total' => abs($rows->sum('total_amount')), 'users' => $users];
        };

        $in  = $group($receipts->where('total_amount', '>', 0), fn ($r) => optional($r->user)->name ?: '-');
        $out = $group($receipts->where('total_amount', '<', 0), function ($r) use ($refundUsers, $userNames) {
            $uid = $refundUsers[$r->id] ?? null;
            return ($uid ? ($userNames[$uid] ?? null) : null) ?: (optional($r->user)->name ?: '-');
        });

        return [$in, $out];
    }

    // ดึงรายการทั้งหมด (ไม่แบ่งหน้า) สำหรับ PDF / Excel
    private function monthly_booking_rows(Request $request)
    {
        return $this->monthly_booking_query($request)
                    ->get()
                    ->map(fn ($occ) => $this->monthly_booking_row($occ));
    }

    public function monthly_booking_datatable(Request $request)
    {
        $results = $this->monthly_booking_query($request);

        $reserveQuery = clone $results;
        $cancelQuery  = clone $results;

        $data['reserve'] = $reserveQuery->count();
        $data['cancel']  = $cancelQuery->where('status', 3)->count();

        // การ์ด รับ/คืน ค่ามัดจำการจอง (ของการจองในรายการ) + แยกตามพนักงาน
        [$data['booking_in'], $data['booking_out']] = $this->monthly_booking_deposit_summary(clone $results);

        // จัดการเรื่อง limit
        $limit = self::NO_PAGINATE_LIMIT; // รายงานไม่แบ่งหน้า แสดงทุกแถว

        $results = $results->paginate($limit, ['*'], 'page', 1)->appends(request()->query());
        $results->setCollection($results->getCollection()->map(fn ($occ) => $this->monthly_booking_row($occ)));
        // เรียง ชั้น → ตึก → ห้อง (จัดกลุ่มชั้นแบบผังห้อง) — วันที่เข้าพักเป็นตัวรองในห้องเดียวกัน
        $results = $this->sortByFloorGroup($results, 'room_name');

        $data['query'] = request()->query();
        $data['query']['limit'] = $limit;
        $data['list_data'] = $results;

        return view('report/report-monthlyBooking-table', $data);
    }

    public function monthly_booking_pdf(Request $request)
    {
        $data['list_data'] = $this->monthly_booking_rows($request);
        $data['month']     = $request->month;

        return view('report/pdf-monthlyBooking', $data);
    }
    
    // Excel รายงานบิลค่าเช่า — ข้อมูล/คอลัมน์/ลำดับเดียวกับหน้าจอ (rentBillReceipts) ; แถวรวมท้ายตาราง = ยอด "ชำระแล้ว" ของการ์ดสรุป
    public function rent_bill_excel(Request $request)
    {
        $results = $this->rentBillReceipts($request, $this->exportBranchIds()); // สาขานี้ / ทั้งโครงการ (?scope=project)

        $isProject = $this->exportIsProject(); // ทั้งโครงการ → เพิ่มคอลัมน์สาขา (ไม่มีคอลัมน์ลำดับ → ไว้หน้าสุด)
        $data =
        [
            array_merge($isProject ? ["สาขา"] : [], [
                "ห้อง",
                "ชื่อผู้เช่า",
                "เลขที่ใบเสร็จ",
                "วันที่รับชำระ",
                "ช่องทาง",
                "รับชำระโดย",
                "ค่าห้องเช่า",
                "ค่าน้ำ",
                "ค่าไฟ",
                "ค่าที่จอด รถยนต์",
                "ค่าที่จอด รถมอเตอร์ไซค์",
                "อื่น ๆ",
                "ส่วนลด",
                "รวม",
                "สถานะ",
                "หมายเหตุ",
            ])
        ];
        $sum = array_fill(0, 8, 0);
        foreach($results as $row){
            // แหล่งข้อมูลเดียวกับ report-rentBill-table (รายการในใบเสร็จ payment_lists — rent_bills.water_amount/electricity_amount ไม่ได้ถูกบันทึก)
            $amounts = [
                (float) $row->rent_room_amount,
                (float) (optional($row->payment_water)->price ?? 0),
                (float) (optional($row->payment_electricity)->price ?? 0),
                (float) (optional($row->payment_car_parking_fee)->price ?? 0),
                (float) (optional($row->payment_motorcycle_parking_fee)->price ?? 0),
                (float) $row->rb_other_amount, // อื่น ๆ (ไม่นับซ้ำกับคอลัมน์อื่น)
                (float) ($row->payment_discount_total_amount ?? 0),
                (float) $row->total_amount,
            ];
            foreach ($amounts as $i => $v) {
                $sum[$i] += $v;
            }
            $paid_status = in_array($row->ref_status_id, [2, 5]); // ช่องทาง/รับชำระโดย แสดงเฉพาะใบที่ชำระแล้ว เหมือนหน้าจอ
            $data[] = array_merge($isProject ? [$this->exportBranchName($row->export_branch_id)] : [], [
                        optional($row->room)->name ?? $row->room_name,
                        optional($row->renter)->fullName(),
                        $row->receipt_number ?? '-',
                        $row->payment_date ? date("d/m/Y", strtotime($row->payment_date)) : '', // ไม่มีวันที่ → ว่าง (กัน 01/01/1970)
                        $paid_status ? (\App\Models\IncomeExpenses::PAYMENT_CHANNELS[$row->payment_channel] ?? '-') : '',
                        $paid_status ? optional($row->user)->name : '',
                    ], $amounts, [
                        optional($row->status)->name ?? '-',
                        $row->remark,
            ]);
        }
        $data[] = array_merge($isProject ? [''] : [], ['รวม', '', '', '', '', ''], $sum, ['', '']);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray($data, null, 'A1', true); // strictNullComparison: เลข 0 ยังเป็น 0
        $highestColumn = $sheet->getHighestColumn();
        $highestRow = $sheet->getHighestRow();
        $highestColumnIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($highestColumn);
        for ($colIndex = 1; $colIndex <= $highestColumnIndex; $colIndex++) {
            $sheet->getColumnDimension(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex))->setAutoSize(true);
        }
        $sheet->getStyle('A1:'.$highestColumn.$highestRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        // คอลัมน์เงิน (ค่าห้องเช่า … รวม) แสดงคั่นหลักพัน
        $off = $isProject ? 1 : 0;
        $moneyFrom = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(7 + $off);
        $moneyTo = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(14 + $off);
        $sheet->getStyle($moneyFrom.'2:'.$moneyTo.$highestRow)->getNumberFormat()->setFormatCode('#,##0.00');
        $sheet->getStyle('A'.$highestRow.':'.$highestColumn.$highestRow)->getFont()->setBold(true);

        $title = 'ภาพรวมบิลค่าเช่า '.$this->reportMonthText($request);
        $this->applyReportHeader($sheet, $title);
        return $this->downloadReportExcel($spreadsheet, $title);
    }
    public function move_in_excel(Request $request)
    {
        $results = Occupancy::orderBy('id','DESC')
                            ->with(['room.floor.building', 'contract.renter'])
                            ->whereHas('room.floor.building', function ($query) {
                                $query->whereIn('ref_branch_id', $this->exportBranchIds()); // สาขานี้ / ทั้งโครงการ (?scope=project)
                            });

        $results = $this->applyMoveInFilter($results, $request); // ห้อง + เดือน
        // เรียง ชั้น → ตึก → ห้อง เหมือนหน้าจอ (ลำดับเดิม id DESC เป็นตัวรอง)
        $results = $this->floorGroupByRoom($results->get(), fn ($row) => $row->room);

        $isProject = $this->exportIsProject(); // ทั้งโครงการ → เพิ่มคอลัมน์สาขา (ไม่มีคอลัมน์ลำดับ → ไว้หน้าสุด)
        // คอลัมน์ตามหน้าจอ report-moveIn-table ("วันที่เข้าพัก" = วันที่ในสัญญา contract_date เหมือนหน้าจอ)
        $data =
        [
            array_merge($isProject ? ["สาขา"] : [], [
                "ห้อง",
                "ผู้เช่า",
                "รูปแบบ",
                "วันที่เข้าพัก",
                "วันที่สิ้นสุดสัญญา",
                "หมายเหตุ",
            ])
        ];
        foreach($results as $key => $row){
            // บาง occupancy ยังไม่มีสัญญา/ผู้เช่า → กัน null
            $contract = $row->contract;
            $renter = $contract ? $contract->renter : null;
            $data[] = array_merge($isProject ? [$this->exportBranchName(optional(optional(optional($row->room)->floor)->building)->ref_branch_id)] : [], [
                        optional($row->room)->name ?? '-',
                        $renter ? $renter->fullName() : '-',
                        $row->booking_type == 1 ? "รายวัน" : "รายเดือน",
                        $contract && $contract->contract_date ? date('d/m/Y', strtotime($contract->contract_date)) : '-',
                        $contract && $contract->contract_end_date ? date('d/m/Y', strtotime($contract->contract_end_date)) : '-',
                        optional($contract)->remark,
            ]);
        }
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray($data);
        $lastRow = $sheet->getHighestRow();
        $lastCol = $isProject ? 'G' : 'F'; // ทั้งโครงการ มีคอลัมน์สาขาเพิ่ม 1 คอลัมน์

        // จัดกลาง + หัวตารางตัวหนา + เส้นตาราง + ความกว้างอัตโนมัติ
        $sheet->getStyle('A1:'.$lastCol.$lastRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A1:'.$lastCol.'1')->getFont()->setBold(true);
        $sheet->getStyle('A1:'.$lastCol.$lastRow)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        foreach (range('A', $lastCol) as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        // ฟิลเตอร์ ห้อง + เดือน
        $search = trim((string) $request->search);
        $title = 'ภาพรวมย้ายเข้า '.$this->reportMonthText($request).($search !== '' ? ' ห้อง '.$search : '');
        $this->applyReportHeader($sheet, $title);
        return $this->downloadReportExcel($spreadsheet, $title);
    }
    public function monthly_booking_excel(Request $request)
    {
        // เรียง ชั้น → ตึก → ห้อง เหมือนหน้าจอ (วันที่เข้าพักเป็นตัวรอง)
        $results = $this->sortByFloorGroup($this->monthly_booking_rows($request), 'room_name');

        $isProject = $this->exportIsProject(); // ทั้งโครงการ → เพิ่มคอลัมน์สาขา
        $data =
        [
            array_merge(["ลำดับ"], $isProject ? ["สาขา"] : [], [
                "ห้อง",
                "ชื่อผู้จอง",
                "วันที่จอง",
                "วันที่เข้าพัก",
                "ช่องทาง",
                "รับจองโดย",
                "ค่ามัดจำ",
                "สถานะ",
            ])
        ];
        foreach($results as $key => $row){
            $data[] = array_merge([$key + 1], $isProject ? [$this->exportBranchName($row->export_branch_id)] : [], [
                        $row->room_name,
                        $row->renter_name,
                        $row->booking_date ? date("d/m/Y", strtotime($row->booking_date)) : '-',
                        $row->stay_date ? date("d/m/Y", strtotime($row->stay_date)) : '-',
                        $row->channel,
                        $row->user_name,
                        (float) $row->deposit, // ตัวเลขจริง (ไม่ใช้ number_format)
                        $row->is_cancel
                            ? $row->status_label . ' (เหตุผล: ' . ($row->cancel_remark ?: '-') . ')'
                            : $row->status_label,
            ]);
        }
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray($data, null, 'A1', true); // strictNullComparison: เลข 0 ยังเป็น 0
        $depCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($isProject ? 9 : 8); // ค่ามัดจำ
        if (count($data) > 1) $sheet->getStyle($depCol.'2:'.$depCol.count($data))->getNumberFormat()->setFormatCode('#,##0.00');
        $highestColumnIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($sheet->getHighestColumn());
        for ($colIndex = 1; $colIndex <= $highestColumnIndex; $colIndex++) {
            $sheet->getColumnDimension(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex))->setAutoSize(true);
        }
        $sheet->getStyle(
            'A1:' .
            $sheet->getHighestColumn() .
            $sheet->getHighestRow()
        )->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        $title = 'ภาพรวมจองรายเดือน '.$this->reportMonthText($request);
        $this->applyReportHeader($sheet, $title);
        return $this->downloadReportExcel($spreadsheet, $title);
    }
    // รายงานเงินประกัน
    public function deposit(Request $request)
    {
        $data['page_url'] = 'report/deposit';

        return view('report/report-deposit', $data);
    }
    public function deposit_summary(Request $request)
    {
        // ดึงใบเสร็จค่าประกันห้อง (ref_type_id = 2) ตามเดือนที่เลือก เพื่อคำนวณยอดสรุป
        $receipts = Receipt::query()
                            ->join('rooms', 'receipts.ref_room_id', '=', 'rooms.id')
                            ->join('floors', 'rooms.ref_floor_id', '=', 'floors.id')
                            ->join('buildings', 'floors.ref_building_id', '=', 'buildings.id')
                            ->where('buildings.ref_branch_id', session('branch_id'))
                            ->where('receipts.ref_type_id', 2)
                            ->where('receipts.ref_status_id', '!=', 0)
                            ->with(['payment_list', 'deposit_move_out.payment_list', 'receipt_bad_debt.payment_list', 'receipt_move_out.payment_list'])
                            ->select('receipts.*');

        $receipts = $this->deposit_filter_month($receipts, $request)->get();

        $in_building  = 0; // เงินประกันในตึก (เช่าอยู่)
        $refund_total = 0; // จำนวนเงินที่คืน
        $seized_total = 0; // จำนวนเงินที่ยึด

        foreach ($receipts as $r) {
            if ($r->deposit_move_out) { // มีใบคืนเงินประกัน = ย้ายออกแล้ว
                $seized = $r->deposit_seized; // ยึด = รายการ "ยึดเงินประกัน" (บิลย้ายออก) + ผู้เช่าหนี้
                $refund = max(0, $r->deposit_move_out->total_amount - $seized); // เงินประกันคืนสุทธิ
                $refund_total += $refund;
                $seized_total += $seized;
            } else { // ยังเช่าอยู่
                $in_building += $r->total_amount;
            }
        }

        $data['in_building']  = $in_building;
        $data['refund_total'] = $refund_total;
        $data['seized_total'] = $seized_total;
        $data['month']        = $request->month;

        return view('report/report-deposit-header', $data);
    }
    // กรองตามวันที่ชำระเงินประกัน (payment_date ; ไม่มี → created_at) เมื่อเลือกเดือนเท่านั้น
    private function deposit_filter_month($query, Request $request)
    {
        if (!empty($request->month) && preg_match('/^\d{4}-\d{2}$/', $request->month)) {
            [$year, $month] = explode('-', $request->month);
            $query = $query->whereRaw("DATE_FORMAT(COALESCE(receipts.payment_date, receipts.created_at), '%Y-%m') = ?", [sprintf('%04d-%02d', $year, $month)]); // เดือนของวันที่ชำระเงิน
        }
        return $query;
    }
    public function deposit_datatable(Request $request)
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
                                DB::raw("TRIM(CONCAT(COALESCE(renters.prefix,''),' ',COALESCE(renters.name,''),' ',COALESCE(renters.surname,''))) as renter_name"),
                                'buildings.id as fg_building_id',
                                'floors.name as fg_floor_name'
                            );

        $results = $this->deposit_filter_month($results, $request);

        // กรองสถานะ เช่าอยู่ / แจ้งย้ายออก / ย้ายออก (+ คอลัมน์ move_out_notice)
        $results = $this->applyDepositStatusFilter($results, $request->status);

        $limit = self::NO_PAGINATE_LIMIT; // รายงานไม่แบ่งหน้า แสดงทุกแถว

        $results = $results->paginate($limit, ['*'], 'page', 1);
        // เรียง ชั้น → ตึก → ห้อง (จัดกลุ่มชั้นแบบผังห้อง)
        $results = $this->sortByFloorGroup($results, 'room_name');

        $data['list_data'] = $results->appends(request()->query());
        $data['query'] = request()->query();
        $data['query']['limit'] = $limit;

        $data['list_data'] = $results;

        return view('report/report-deposit-table', $data);
    }
    public function deposit_excel(Request $request)
    {
        $results = Receipt::query()
                            ->join('rooms', 'receipts.ref_room_id', '=', 'rooms.id')
                            ->join('floors', 'rooms.ref_floor_id', '=', 'floors.id')
                            ->join('buildings', 'floors.ref_building_id', '=', 'buildings.id')
                            ->leftJoin('contracts', 'receipts.ref_contract_id', '=', 'contracts.id')
                            ->leftJoin('renters', 'contracts.ref_renter_id', '=', 'renters.id')
                            ->whereIn('buildings.ref_branch_id', $this->exportBranchIds()) // สาขานี้ / ทั้งโครงการ (?scope=project)
                            ->where('receipts.ref_type_id', 2)
                            ->where('receipts.ref_status_id', '!=', 0)
                            ->orderBy('rooms.name', 'ASC')
                            ->with(['payment_list', 'deposit_move_out.payment_list', 'receipt_bad_debt.payment_list', 'receipt_move_out.payment_list'])
                            ->select(
                                'receipts.*',
                                'rooms.name as room_name',
                                'buildings.ref_branch_id as export_branch_id',
                                'contracts.contract_date as contract_date',
                                'contracts.contract_end_date as contract_end_date',
                                'contracts.security_deposit as security_deposit',
                                DB::raw("TRIM(CONCAT(COALESCE(renters.prefix,''),' ',COALESCE(renters.name,''),' ',COALESCE(renters.surname,''))) as renter_name"),
                                'buildings.id as fg_building_id',
                                'floors.name as fg_floor_name'
                            );

        $results = $this->deposit_filter_month($results, $request);

        // กรองสถานะ เช่าอยู่ / แจ้งย้ายออก / ย้ายออก (+ คอลัมน์ move_out_notice)
        $results = $this->applyDepositStatusFilter($results, $request->status);

        // เรียง ชั้น → ตึก → ห้อง เหมือนหน้าจอ
        $results = $this->sortByFloorGroup($results->get(), 'room_name');

        $isProject = $this->exportIsProject(); // ทั้งโครงการ → เพิ่มคอลัมน์สาขา
        $data = [
            array_merge(["ลำดับ"], $isProject ? ["สาขา"] : [], [
                "ห้อง",
                "ผู้เช่า",
                "วันเริ่มสัญญา",
                "วันสิ้นสุดสัญญา",
                "สถานะ",
                "เงินประกัน (บาท)",
                "วันที่รับเงินประกัน",
                "เลขที่ใบเสร็จ",
                "ยอดชำระเงินประกัน (บาท)",
                "คืนเงินประกัน (บาท)",
                "ยึดเงินประกัน (บาท)",
                "วันที่ย้ายออก",
                "หมายเหตุ",
            ]),
        ];

        foreach ($results as $key => $row) {
            $moved  = $row->deposit_move_out ? true : false;
            $seized = $moved ? $row->deposit_seized : 0; // ยึด = รายการ "ยึดเงินประกัน" (บิลย้ายออก) + ผู้เช่าหนี้
            $refund = $moved ? max(0, $row->deposit_move_out->total_amount - $seized) : null;

            $data[] = array_merge([$key + 1], $isProject ? [$this->exportBranchName($row->export_branch_id)] : [], [
                $row->room_name,
                $row->renter_name,
                $row->contract_date ? date('d/m/Y', strtotime($row->contract_date)) : '-',
                $row->contract_end_date ? date('d/m/Y', strtotime($row->contract_end_date)) : '-',
                \App\Models\Receipt::DEPOSIT_STATUS[$row->deposit_status]['label'],
                // ตัวเลขจริง (ไม่ใช้ number_format) + วันที่ = วันที่ชำระเงิน (paid_at) เหมือนหน้าจอ
                (float) ($row->security_deposit ?? $row->total_amount),
                $row->paid_at ? date('d/m/Y', strtotime($row->paid_at)) : '-',
                $row->receipt_number ?? '-',
                (float) $row->total_amount,
                $moved ? (float) $refund : '',
                $moved ? (float) $seized : '',
                $moved && $row->deposit_move_out->paid_at ? date('d/m/Y', strtotime($row->deposit_move_out->paid_at)) : '',
                $row->remark,
            ]);
        }

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray($data, null, 'A1', true); // strictNullComparison: เลข 0 ยังเป็น 0
        // คอลัมน์เงิน แสดงคั่นหลักพัน (ค่ายังเป็นตัวเลข)
        $dOff = $isProject ? 1 : 0;
        foreach ([7, 10, 11, 12] as $colNo) {
            $colL = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colNo + $dOff);
            if (count($data) > 1) $sheet->getStyle($colL.'2:'.$colL.count($data))->getNumberFormat()->setFormatCode('#,##0.00');
        }
        $highestColumnIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($sheet->getHighestColumn());
        for ($colIndex = 1; $colIndex <= $highestColumnIndex; $colIndex++) {
            $sheet->getColumnDimension(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex))->setAutoSize(true);
        }
        $sheet->getStyle(
            'A1:' .
            $sheet->getHighestColumn() .
            $sheet->getHighestRow()
        )->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        $statusLabel = \App\Models\Receipt::DEPOSIT_STATUS[$request->status]['label'] ?? null;
        $statusText = $statusLabel ? ' ('.$statusLabel.')' : '';
        $title = 'ภาพรวมเงินประกัน '.$this->reportMonthText($request).$statusText;
        $this->applyReportHeader($sheet, $title);
        return $this->downloadReportExcel($spreadsheet, $title);
    }
    // รายงานทรัพย์สินเสียหาย
    public function damaged_asset(Request $request)
    {
        $data['page_url'] = 'report/damaged-asset';
        return view('report/report-damaged-asset', $data);
    }
    // query ฐานของทรัพย์สินเสียหาย (snapshot ตอนย้ายออก)
    private function damaged_asset_query()
    {
        return \App\Models\DamagedAsset::query()
                    ->join('rooms', 'damaged_assets.ref_room_id', '=', 'rooms.id')
                    ->leftJoin('floors', 'rooms.ref_floor_id', '=', 'floors.id') // จัดกลุ่มชั้น (หน้าจอ)
                    ->leftJoin('renters', 'damaged_assets.ref_renter_id', '=', 'renters.id')
                    ->leftJoin('users', 'damaged_assets.inspected_by', '=', 'users.id')
                    ->whereIn('damaged_assets.ref_branch_id', $this->exportBranchIds()) // สาขานี้ / ทั้งโครงการ (เฉพาะ Excel ส่ง ?scope=project)
                    ->select(
                        'damaged_assets.*',
                        'damaged_assets.ref_branch_id as export_branch_id',
                        'rooms.name as room_name',
                        'damaged_assets.asset_name as asset_name',
                        'damaged_assets.fine as damage_price',
                        DB::raw("TRIM(CONCAT(COALESCE(renters.prefix,''),' ',COALESCE(renters.name,''),' ',COALESCE(renters.surname,''))) as renter_name"),
                        'users.name as inspector_name',
                        'floors.ref_building_id as fg_building_id',
                        'floors.name as fg_floor_name'
                    )
                    ->orderBy('rooms.name', 'ASC')
                    ->orderBy('damaged_assets.id', 'ASC');
    }
    // กรองตามเดือนที่ตรวจสอบ (inspected_at) เมื่อเลือกเดือนเท่านั้น
    private function damaged_asset_filter_month($query, Request $request)
    {
        if (!empty($request->month) && preg_match('/^\d{4}-\d{2}$/', $request->month)) {
            [$year, $month] = explode('-', $request->month);
            $query = $query->whereYear('damaged_assets.inspected_at', $year)
                            ->whereMonth('damaged_assets.inspected_at', $month);
        }
        return $query;
    }
    public function damaged_asset_summary(Request $request)
    {
        $rows = $this->damaged_asset_filter_month($this->damaged_asset_query(), $request)->get();

        $data['total_count']  = $rows->count();
        $data['total_amount'] = $rows->sum('damage_price');
        $data['month']        = $request->month;

        return view('report/report-damaged-asset-header', $data);
    }
    public function damaged_asset_datatable(Request $request)
    {
        $rows = $this->damaged_asset_filter_month($this->damaged_asset_query(), $request)->get();
        // เรียง ชั้น → ตึก → ห้อง (จัดกลุ่มชั้นแบบผังห้อง) ก่อน groupBy — groupBy คงลำดับที่เจอครั้งแรก
        $rows = $this->sortByFloorGroup($rows, 'room_name');

        // จัดกลุ่มตามห้อง + ผู้เช่า (การเข้าพักครั้งนั้น ๆ)
        $data['groups'] = $rows->groupBy(function ($r) {
            return $r->ref_room_id.'-'.$r->ref_occupancy_id.'-'.$r->ref_renter_id;
        });
        $data['grand_total'] = $rows->sum('damage_price');

        return view('report/report-damaged-asset-table', $data);
    }
    public function damaged_asset_excel(Request $request)
    {
        $results = $this->damaged_asset_filter_month($this->damaged_asset_query(), $request)->get();
        // ลำดับเดียวกับหน้าจอ: เรียง ชั้น → ตึก → ห้อง แล้วจัดกลุ่มตามห้อง + ผู้เช่า
        $results = $this->sortByFloorGroup($results, 'room_name')
                        ->groupBy(fn ($r) => $r->ref_room_id.'-'.$r->ref_occupancy_id.'-'.$r->ref_renter_id)
                        ->flatten(1)->values();

        $isProject = $this->exportIsProject(); // ทั้งโครงการ → เพิ่มคอลัมน์สาขา
        $data = [
            array_merge(["ลำดับ"], $isProject ? ["สาขา"] : [], [
                "ห้อง",
                "ผู้เช่า",
                "ทรัพย์สินที่เสียหาย",
                "ราคาทรัพย์สินที่เสียหาย (บาท)",
                "วันที่ตรวจสอบ",
                "ตรวจสอบโดย",
                "หมายเหตุ",
            ]),
        ];

        foreach ($results as $key => $row) {
            $data[] = array_merge([$key + 1], $isProject ? [$this->exportBranchName($row->export_branch_id)] : [], [
                $row->room_name,
                $row->renter_name,
                $row->asset_name,
                (float) $row->damage_price, // ตัวเลขจริง (ไม่ใช้ number_format)
                $row->inspected_at ? date('d/m/Y', strtotime($row->inspected_at)) : '-',
                $row->inspector_name,
                $row->remark,
            ]);
        }

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray($data, null, 'A1', true); // strictNullComparison: เลข 0 ยังเป็น 0
        $priceCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($isProject ? 6 : 5);
        if (count($data) > 1) $sheet->getStyle($priceCol.'2:'.$priceCol.count($data))->getNumberFormat()->setFormatCode('#,##0.00');
        $highestColumnIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($sheet->getHighestColumn());
        for ($colIndex = 1; $colIndex <= $highestColumnIndex; $colIndex++) {
            $sheet->getColumnDimension(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex))->setAutoSize(true);
        }
        $sheet->getStyle(
            'A1:' .
            $sheet->getHighestColumn() .
            $sheet->getHighestRow()
        )->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        $title = 'ภาพรวมทรัพย์สินเสียหาย '.$this->reportMonthText($request);
        $this->applyReportHeader($sheet, $title);
        return $this->downloadReportExcel($spreadsheet, $title);
    }
    // รายงานความเคลื่อนไหวอุปกรณ์ (เบิก/รับเข้า)
    public function equipment_movement(Request $request)
    {
        $data['page_url'] = 'report/equipment-movement';
        return view('report/report-equipment-movement', $data);
    }
    // รวมรายการเคลื่อนไหว: รับเข้า (equipment_stock_historys) + เบิก (notificates)
    private function equipment_movement_rows(Request $request)
    {
        $branch = $this->exportBranchIds(); // สาขานี้ / ทั้งโครงการ (เฉพาะ Excel ส่ง ?scope=project)
        $hasMonth = !empty($request->month) && preg_match('/^\d{4}-\d{2}$/', $request->month);
        if ($hasMonth) { [$year, $month] = explode('-', $request->month); }

        // รับเข้า (เติมสต็อก)
        $in = \App\Models\EquipmentStockHistorys::query()
                ->join('equipments', 'equipment_stock_historys.ref_equipment_id', '=', 'equipments.id')
                ->leftJoin('users', 'equipment_stock_historys.ref_user_id', '=', 'users.id')
                ->whereIn('equipments.ref_branch_id', $branch)
                ->select(
                    'equipment_stock_historys.created_at as date',
                    'equipments.ref_branch_id as export_branch_id',
                    'equipments.code as code',
                    'equipments.name as name',
                    'users.name as user_name',
                    'users.profile_image as user_profile_image', // รูปประจำตัว ช่อง "โดย"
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

        // เบิก (แจ้งเบิกอุปกรณ์เข้าห้อง)
        $out = \App\Models\Notificate::query()
                ->join('equipments', 'notificates.ref_equipment_id', '=', 'equipments.id')
                ->leftJoin('rooms', 'notificates.ref_room_id', '=', 'rooms.id')
                ->leftJoin('users', 'notificates.ref_user_id', '=', 'users.id')
                ->whereIn('equipments.ref_branch_id', $branch)
                ->where('notificates.qty', '>', 0)->where('notificates.approve', '!=', 3) // ยกเลิกการแจ้ง = คืนสต็อกแล้ว ไม่นับเป็นเบิก
                ->select(
                    'notificates.created_at as date',
                    'equipments.ref_branch_id as export_branch_id',
                    'equipments.code as code',
                    'equipments.name as name',
                    'users.name as user_name',
                    'users.profile_image as user_profile_image', // รูปประจำตัว ช่อง "โดย"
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

        $rows = $in->get()->concat($out->get())->sortByDesc('date')->values();
        return \App\Support\EquipmentMovementFilter::apply($rows, $request); // filter รายคอลัมน์ (หัวตาราง)
    }
    public function equipment_movement_summary(Request $request)
    {
        $rows = $this->equipment_movement_rows($request);

        $data['total_out'] = $rows->sum('qty_out'); // เบิกรวม
        $data['total_in']  = $rows->sum('qty_in');  // รับเข้ารวม
        $data['month']     = $request->month;

        return view('report/report-equipment-movement-header', $data);
    }
    public function equipment_movement_datatable(Request $request)
    {
        $rows = $this->equipment_movement_rows($request);

        $limit = self::NO_PAGINATE_LIMIT; // รายงานไม่แบ่งหน้า แสดงทุกแถว
        $page  = 1;
        $data['list_data'] = new \Illuminate\Pagination\LengthAwarePaginator(
            $rows->forPage($page, $limit)->values(),
            $rows->count(),
            $limit,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );
        return view('report/report-equipment-movement-table', $data);
    }
    public function equipment_movement_excel(Request $request)
    {
        $rows = $this->equipment_movement_rows($request);

        $isProject = $this->exportIsProject(); // ทั้งโครงการ → เพิ่มคอลัมน์สาขา (ไม่มีคอลัมน์ลำดับ → ไว้หน้าสุด)
        $data = [
            array_merge($isProject ? ["สาขา"] : [], [
                "วันที่",
                "รหัสอุปกรณ์",
                "ชื่ออุปกรณ์",
                "โดย",
                "เบิก",
                "รับเข้า",
                "ห้อง",
                "การแจ้ง",
                "หมายเหตุ",
            ]),
        ];

        foreach ($rows as $row) {
            $data[] = array_merge($isProject ? [$this->exportBranchName($row->export_branch_id)] : [], [
                $row->date ? date('d/m/Y', strtotime($row->date)) : '-',
                $row->code,
                $row->name,
                $row->user_name,
                $row->qty_out > 0 ? $row->qty_out : '',
                $row->qty_in > 0 ? $row->qty_in : '',
                $row->room_name,
                $row->notify_title,
                $row->remark,
            ]);
        }

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray($data);
        $highestColumnIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($sheet->getHighestColumn());
        for ($colIndex = 1; $colIndex <= $highestColumnIndex; $colIndex++) {
            $sheet->getColumnDimension(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex))->setAutoSize(true);
        }
        $sheet->getStyle('A1:' . $sheet->getHighestColumn() . $sheet->getHighestRow())
              ->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        $title = 'ภาพรวมความเคลื่อนไหวอุปกรณ์ '.$this->reportMonthText($request);
        $this->applyReportHeader($sheet, $title);
        return $this->downloadReportExcel($spreadsheet, $title);
    }

    // ===================== helper Excel รายงาน =====================
    // ข้อความช่วงเดือนของรายงาน เช่น "เดือน พฤศจิกายน/2026" (ไม่เลือกเดือน = "ทุกเดือน")
    private function reportMonthText(Request $request): string
    {
        $thaiMonths = [1 => 'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
        if (!empty($request->month) && preg_match('/^(\d{4})-(\d{2})$/', $request->month, $m) && isset($thaiMonths[(int) $m[2]])) {
            return 'เดือน '.$thaiMonths[(int) $m[2]].'/'.$m[1];
        }
        return 'ทุกเดือน';
    }

    // แทรกหัวรายงาน 2 แถวบนสุดของชีต: แถว 1 = ชื่อสาขา, แถว 2 = ชื่อรายงาน + เดือน (merge เต็มความกว้างตาราง)
    // เรียก "หลัง" ใส่ข้อมูล/จัดสไตล์ตารางเสร็จแล้ว — แถวเดิมทั้งหมด (รวม merge/style) ถูกเลื่อนลง 2 แถว
    private function applyReportHeader($sheet, string $title): void
    {
        $lastCol = $sheet->getHighestColumn();
        $sheet->insertNewRowBefore(1, 2);
        $sheet->setCellValue('A1', $this->exportScopeName()); // ชื่อสาขา หรือ โครงการ (ทุกสาขา)
        $sheet->setCellValue('A2', $title);
        foreach ([1, 2] as $row) {
            if ($lastCol !== 'A') {
                $sheet->mergeCells('A'.$row.':'.$lastCol.$row);
            }
            // ชิดซ้าย ตัวหนาขนาดปกติ (ไม่ใหญ่เกินตาราง) — ไม่ใส่เส้นขอบ
            $sheet->getStyle('A'.$row)->applyFromArray([
                'font'      => ['bold' => true, 'size' => 12],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_NONE]],
            ]);
        }
    }

    // ตั้งชื่อไฟล์ตามชื่อรายงาน ไม่มีคำว่า "รายงาน" (เช่น "ภาพรวม เดือน พฤศจิกายน-2026.xlsx") แล้วส่งดาวน์โหลด
    // ใช้ไฟล์ชั่วคราวแยกต่อ request (เดิมเขียนทับไฟล์ชื่อเดียวกันใน public ทุกสาขา) ลบทิ้งหลังส่ง
    private function downloadReportExcel(Spreadsheet $spreadsheet, string $title)
    {
        $fileName = trim(preg_replace('/\s+/', ' ', str_replace(['\\', '/', ':', '*', '?', '"', '<', '>', '|'], '-', $title))).'.xlsx';
        $tmp = tempnam(sys_get_temp_dir(), 'rpt');
        \App\Support\ExcelAlign::apply($spreadsheet); // ข้อความชิดซ้าย ตัวเลขชิดขวา
        (new WriterXlsx($spreadsheet))->save($tmp);
        return response()->download($tmp, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }
}
