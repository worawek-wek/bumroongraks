<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Controllers\LeaveController;
use App\Models\User;
use App\Models\Room;
use App\Models\Receipt;
use App\Models\Position;
use App\Models\Branch;
use App\Models\Work_shift;
use App\Models\Schedule;
use App\Models\Leave;
use App\Models\RentBill;
use App\Models\RoomForRents;
use App\Models\Contract;
use App\Models\PaymentList;
use App\Models\Bank;
use App\Models\AdditionalCosts;
use App\Models\Meter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as WriterXlsx;
DB::beginTransaction();

class DashboardController extends Controller
{
    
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
    public function index(Request $request, $id = null)
    {
        // return $lastMonth = Carbon::now()->subMonth()->year;
        // return session("branch_id");
        if(!is_null($id)){
            $this->switchBranch($id);
            return redirect('dashboard');
        }


        // แถบสถิติ + การ์ดสรุปการชำระค่าเช่า + กราฟย้อนหลัง (ใช้ร่วมกับหน้าวิเคราะห์รายรับค่าเช่ารายเดือน)
        $data = $this->rentSummaryData($request);
        $data['page_url'] = 'dashboard';

        return view('dashboard/index', $data);
    }

    public function overdue(Request $request)
    {
        $data['page_url'] = 'dashboard';
        // หน้านี้ใช้แค่ overdueRoomCount / overdueTotalAmount → คิดจาก overdue_rooms() ตัวเดียวกับใน summary()
        // (เดิมเรียก summary() ทั้งก้อน โหลดใบเสร็จ/บิลทั้งสาขาหลายรอบ + N+1 total_amount)
        $overdue_rooms = $this->overdue_rooms(session("branch_id"));
        $data['summary'] = [
            'overdueRoomCount' => $overdue_rooms->count(),
            'overdueTotalAmount' => $overdue_rooms->sum('total_overdue'),
        ];
        return view('dashboard/overdue', $data);
    }
    public function datatable(Request $request)
    {
        // 1️⃣ ห้องที่ค้างชำระ + ยอดค้าง (คิดที่เดียวใน overdue_rooms() ใช้ร่วมกับ Excel/PDF/การ์ดสรุป)
        $rooms = $this->overdue_rooms(session('branch_id'), $request->search);

        // 2️⃣ Pagination หลัง filter
        $perPage = self::NO_PAGINATE_LIMIT; // ทั้งโปรเจ็คไม่แบ่งหน้า
        $page = 1;

        $paginatedRooms = new LengthAwarePaginator(
            $rooms->forPage($page, $perPage),
            $rooms->count(),
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query()
            ]
        );

        $data['list_data'] = $paginatedRooms;
        $data['query'] = request()->query();
        $data['query']['limit'] = $perPage;

        return view('dashboard/table', $data);
    }
    public function overdue_excel(Request $request)
    {
        $branch = Branch::find(session('branch_id'));
        // ใช้คำค้นเดียวกับตารางบนหน้าจอ (ปุ่ม Excel ส่ง search มาด้วย) จะได้ export ตรงกับที่เห็น
        // สาขานี้ / ทั้งโครงการ (?scope=project): overdue_rooms() รับทีละสาขา → วนทุกสาขาแล้วต่อกัน (เรียงตามสาขา)
        $isProject = $this->exportIsProject(); // ทั้งโครงการ → เพิ่มคอลัมน์สาขา
        $results = collect();
        foreach ($this->exportBranchIds() as $export_branch_id) {
            foreach ($this->overdue_rooms($export_branch_id, $request->search) as $room) {
                $room->export_branch_id = $export_branch_id;
                $results->push($room);
            }
        }

        $data =
        [
            [
                $isProject ? $this->exportScopeName() : "สาขา $branch->name"
            ],
            [
                "ค้างชำระ วันที่ ".date('d/m/Y')
            ],
            array_merge($isProject ? ["สาขา"] : [], [
                "ชื่อ",
                "ห้อง",
                "ค้างชำระ",
                "จำนวนเงินรวม"
            ])
        ];
        // return $data;
        foreach($results as $row){

            $data[] = array_merge($isProject ? [$this->exportBranchName($row->export_branch_id)] : [], [
                        $row->room_for_rent?->renter?->fullName() ?? '-',
                        $row->name,
                        $row->total_overdue,
                        $row->total_bill,
            ]);
        }

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray($data);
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
        $writer->save("upload/export_excel/ค้างชำระ-".date('d-m-Y').".xlsx");
        return redirect("upload/export_excel/ค้างชำระ-".date('d-m-Y').".xlsx");
    }
    public function detail_invoice($id)
    {
        
        $data['page_url'] = 'bill';
        $invoice = RentBill::with(['receipt.payment_list_not_fine', 'room_for_rent.room.floor.building'])->find($id);
        if(!$invoice){
            // modal โหลดผ่าน AJAX — คืนข้อความแทนที่จะให้ 500 เป็นหน้าขาวใน modal
            return '<div class="modal-body text-center text-danger py-5">ไม่พบข้อมูลบิล</div>';
        }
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
                    // บิลอาจไม่มีรายการค่าปรับ ($invoice_fine = null) แต่ใบเสร็จมี → ต้องกัน null ไม่งั้น error
                    $data['fine_price'] = ($invoice_fine->price ?? 0) - $fine->price;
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
        
        // บิลบางใบไม่มี contract ผูกอยู่ → fallback ไปใช้ห้องของบิลเอง
        $data['meterPrevious'] = Meter::where('ref_room_id', $contract->ref_room_id ?? $invoice->ref_room_id)->where('month', $prevMonth)->where('year', $prevYear)->first();

        // if($invoice->ref_status_id == 7){
            return view('dashboard/payment', $data);
        // }
        // return view('dashboard/invoice', $data);
    }
    public function monthly_rent_income(Request $request)
    {
        $year = $request->input('year', now()->year);

        $invoiceByMonth = \App\Models\Receipt::whereHas('room.floor.building', function ($query) {
                                                    $query->where('ref_branch_id', session("branch_id"));
                                                })
                                                // ->whereHas('invoice', function ($query) {
                                                //     $query->where('ref_status_id', 5);
                                                // })
                                                ->with('payment_list')
                                                ->where('ref_type_id', 1)
                                                ->where('ref_status_id', '!=', 0) // ไม่นับใบเสร็จที่ยกเลิกแล้ว
                                                // รายรับแต่ละเดือนต้องนับตาม "วันที่ชำระเงิน"
                                                // (ของเดิมใช้ updated_at — แก้ไข/ยกเลิกใบเสร็จทีหลัง ยอดจะย้ายไปเดือนที่แก้)
                                                ->whereYear('payment_date', $year)
                                                ->get()
                                                ->groupBy(function ($item) {
                                                    return (int) date('n', strtotime($item->payment_date));
                                                })
                                                ->map(function ($group) {
                                                    return $group->sum('total_amount');
                                                });
        $monthlyTotals = collect(range(1, 12))->map(function ($month) use ($invoiceByMonth) {
            return $invoiceByMonth->get($month, 0);
        });

        return response()->json($monthlyTotals->values());
    }
    public function change_password_form()
    {
        $user = Auth::user();

        $user->work_start_date_th = $this->ChangeDateToTH($user->work_start_date);
        $user->birthday_th = $this->ChangeDateToTH($user->birthday);

        $data['user'] = $user;
        return view('dashboard/change_password', $data);

    }
    public function invoice($room_id)
    {
        $room = Room::with('room_for_rent.renter')->find($room_id);
        $branch_id = session('branch_id');

        $invoice = RentBill::with(['room', 'payment_list', 'receipt.payment_list'])
                                ->where('ref_room_id', $room_id)
                                ->whereHas('room.floor.building', function ($q) use ($branch_id) {
                                    $q->where('ref_branch_id', $branch_id);
                                })
                                ->whereIn('ref_status_id', [2, 4, 5, 7])
                                ->where('ref_type_id', 1)
                                ->get()
                                ->filter(function ($bill) {

                                    $billTotal = $bill->total_amount ?? 0;
                                    $receiptTotal = $bill->receipt?->sum('total_amount') ?? 0;

                                    return $billTotal > $receiptTotal; // ค้างจริง
                                })
                                ->values(); // filter() คง key เดิมไว้ ต้อง reindex ไม่งั้น $invoice[0] ใน view หาย → 500
        // $receipt = Receipt::where('ref_rent_bill_id', $id)->get();
        // $fine_invoice = PaymentList::where('ref_payment_id', $id)->where('document_type', 1)->where('fine', 1)->first();
        // $data['fine_invoice_price'] = 0;
        // if(@$fine_invoice){
        //     $data['fine_invoice_price'] = $fine_invoice->price;
        // }
        // $invoice_fine = PaymentList::where('ref_payment_id', $id)->where('document_type', 1)->where('fine', 1)->first();
        // $data['fine_price'] = $invoice_fine->price ?? 0;
        // if(@$receipt){
        //     foreach($receipt as $rec){
        //         $fine = PaymentList::where('ref_payment_id', $rec->id)->where('document_type', 2)->where('fine', 1)->first();
        //         if(@$fine){
        //             $data['fine_price'] = $invoice_fine->price - $fine->price;
        //         }
        //     }
        // }
        // $contract = Contract::find($invoice->ref_contract_id);
        // $data['expenses'] = AdditionalCosts::where('ref_rent_bill_id', $id)->get();
        // $data['invoice'] = $invoice;
        // $data['contract'] = $contract;
        // $data['bank'] = Bank::get();
        // $data['days'] = [
        //     'Sunday'    => 'อาทิตย์',
        //     'Monday'    => 'จันทร์',
        //     'Tuesday'   => 'อังคาร',
        //     'Wednesday' => 'พุธ',
        //     'Thursday'  => 'พฤหัสบดี',
        //     'Friday'    => 'ศุกร์',
        //     'Saturday'  => 'เสาร์',
        // ];
        
        // $prevMonth = (int)$invoice->month - 1;
        // $prevYear = (int)$invoice->year;

        // if ($prevMonth < 1) {
        //     $prevMonth = 12;
        //     $prevYear -= 1;
        // }

        // $prevMonth = str_pad($prevMonth, 2, '0', STR_PAD_LEFT);
        
        // $data['meterPrevious'] = Meter::where('ref_room_id', $contract->ref_room_id)->where('month', $prevMonth)->where('year', $prevYear)->first();

        $data['page_url'] = 'dashboard';
        // $invoice = RentBill::find($id);
        $data['room'] = $room;
        $data['invoice'] = $invoice;

        return view('dashboard/invoice', $data);
    }
    
    public function ChangeDateToTH($date)
    {
        ////////////////////// แปลงรูปแบบวันเกิดเป็น ไทย
        // สร้าง Carbon instance จากวันที่
        $m = date('m', strtotime($date));
        $date = Carbon::createFromFormat('Y-m-d', $date);

        // คำนวณปีพุทธศักราช
        $buddhistYear = $date->year + 543;

        // แปลงวันที่เป็นรูปแบบไทย
        $thaiDate = $date->formatLocalized('%e %B ' . $buddhistYear);
        
        $monthTH = [ 
                "01" => "มกราคม",
                "02" => "กุมภาพันธ์",
                "03" => "มีนาคม",
                "04" => "เมษายน",
                "05" => "พฤษภาคม",
                "06" => "มิถุนายน",
                "07" => "กรกฎาคม",
                "08" => "สิงหาคม",
                "09" => "กันยายน",
                "10" => "ตุลาคม",
                "11" => "พฤศจิกายน",
                "12" => "ธันวาคม"
        ];
        $monthEN = [    
                "01" => "January",
                "02" => "February",
                "03" => "March",
                "04" => "April",
                "05" => "May",
                "06" => "June",
                "07" => "July",
                "08" => "August",
                "09" => "September",
                "10" => "October",
                "11" => "November",
                "12" => "December"
        ];
        return str_replace($monthEN[$m], $monthTH[$m], $thaiDate);
    }
}
