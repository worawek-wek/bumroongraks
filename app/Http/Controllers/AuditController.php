<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Controllers\LeaveController;
use App\Models\User;
use App\Models\Position;
use App\Models\Branch;
use App\Models\RentBill;
use App\Models\Receipt;
use App\Models\Leave;
use App\Models\UserLeave;
use App\Models\News;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as WriterXlsx;
use Carbon\Carbon;

DB::beginTransaction();

class AuditController extends Controller
{
    public function index(Request $request)
    {
        $data['page_url'] = 'audit';

        return view('audit/index', $data);
    }
    public function invoice_datatable(Request $request)
    {
        $results = RentBill::orderBy('rent_bills.id','DESC')
                                ->join('room_for_rents', 'rent_bills.ref_room_for_rent_id', '=', 'room_for_rents.id')
                                ->join('renters', 'room_for_rents.ref_renter_id', '=', 'renters.id')
                                ->join('rooms', 'room_for_rents.ref_room_id', '=', 'rooms.id')
                                ->join('floors', 'rooms.ref_floor_id', '=', 'floors.id')
                                ->join('buildings', 'floors.ref_building_id', '=', 'buildings.id')
                                ->join('occupancys', 'rent_bills.ref_occupancy_id', '=', 'occupancys.id')
                                ->join('payment_lists', function ($join) {
                                    $join->on('rent_bills.id', '=', 'payment_lists.ref_payment_id')
                                        ->where('payment_lists.document_type', 1);
                                })
                                ->where('buildings.ref_branch_id', session("branch_id"))
                                // ->where('rent_bills.ref_status_id', '!=', 3)
                                ->distinct('rent_bills.id')
                                ->select('rent_bills.*', 'renters.prefix' , DB::raw('CONCAT(renters.name, " ", COALESCE(renters.surname, "")) as renter_name'), 'rooms.name as room_name', 'rooms.rent', 'occupancys.booking_type');
        
        if(@$request->search){
            $results = $results->Where(function ($query) use ($request) {
                                    $query->whereRaw("CONCAT(renters.prefix ,' ' , renters.name, ' ', renters.surname) LIKE ?", ["%{$request->search}%"])
                                        ->orWhere('rooms.name','LIKE','%'.$request->search.'%')
                                        ->orWhere('rent_bills.invoice_number','LIKE','%'.$request->search.'%');
                                });
        }
        if(@$request->ref_status_id != "all"){
            $results = $results->Where('rent_bills.ref_status_id', $request->ref_status_id);
        }
        if(@$request->ref_type_id != "all"){
            $results = $results->Where('rent_bills.ref_type_id', $request->ref_type_id);
        }
        if(@$request->month_from){

            $monthFrom = Carbon::parse($request->month_from)->startOfDay();
            $monthTo   = Carbon::parse($request->month_to)->endOfDay();

            // สร้างช่วงวันที่เต็ม (เริ่มต้นเดือน ถึง สิ้นเดือน)
            // $startDate = Carbon::parse($monthFrom)->startOfMonth()->toDateString(); // 2025-06-01
            // $endDate = Carbon::parse($monthTo)->endOfMonth()->toDateString();       // 2025-06-30

            $results = $results->whereBetween('rent_bills.created_at', [$monthFrom, $monthTo]);
        }
        
        $limit = 15;
        if(@$request['limit']){
            $limit = $request['limit'];
        }

        $results = $results->paginate(self::NO_PAGINATE_LIMIT, ['*'], 'page', 1); // ทั้งโปรเจ็คไม่แบ่งหน้า

        $data['list_data'] = $results->appends(request()->query());
        $data['query'] = request()->query();
        $data['query']['limit'] = $limit;

        $data['list_data'] = $results;
        
        if(@$request->re){
            return $data['list_data'];
        }

        // eager load ที่ view ใช้ต่อแถว (status, receipt, total_amount) กัน N+1 — โหลดหลัง re=1 เพื่อให้ JSON เหมือนเดิม
        $results->getCollection()->load(['status', 'receipt', 'payment_list']);

        return view('audit/invoice-table', $data);
    }
    public function receipt_datatable(Request $request)
    {
        $results = Receipt::orderBy('receipts.id','DESC')
                                // ->join('room_for_rents', 'receipts.ref_room_for_rent_id', '=', 'room_for_rents.id')
                                ->join('renters', 'receipts.ref_renter_id', '=', 'renters.id')
                                ->join('rooms', 'receipts.ref_room_id', '=', 'rooms.id')
                                ->join('floors', 'rooms.ref_floor_id', '=', 'floors.id')
                                ->join('buildings', 'floors.ref_building_id', '=', 'buildings.id')
                                ->join('occupancys', 'receipts.ref_occupancy_id', '=', 'occupancys.id')
                                ->where('buildings.ref_branch_id', session("branch_id"))
                                // ->where('receipts.ref_status_id', '!=', 3)
                                ->distinct('receipts.id')
                                ->select('receipts.*', 'renters.prefix' , DB::raw('CONCAT(renters.name, " ", COALESCE(renters.surname, "")) as renter_name'), 'rooms.name as room_name', 'rooms.rent', 'occupancys.booking_type');
        
        if(@$request->search){
            $results = $results->Where(function ($query) use ($request) {
                                    $query->whereRaw("CONCAT(renters.prefix ,' ' , renters.name, ' ', renters.surname) LIKE ?", ["%{$request->search}%"])
                                        ->orWhere('rooms.name','LIKE','%'.$request->search.'%')
                                        ->orWhere('receipts.receipt_number','LIKE','%'.$request->search.'%');
                                });
        }
        // if(@$request->ref_status_id != "all"){
        //     $results = $results->Where('receipts.ref_status_id', $request->ref_status_id);
        // }
        if(@$request->ref_type_id != "all"){
            $results = $results->Where('receipts.ref_type_id', $request->ref_type_id);
        }
        if(@$request->month_from){
            
            $monthFrom = Carbon::parse($request->month_from)->startOfDay();
            $monthTo   = Carbon::parse($request->month_to)->endOfDay();

            // สร้างช่วงวันที่เต็ม (เริ่มต้นเดือน ถึง สิ้นเดือน)
            // $startDate = Carbon::parse($monthFrom)->startOfMonth()->toDateString(); // 2025-06-01
            // $endDate = Carbon::parse($monthTo)->endOfMonth()->toDateString();       // 2025-06-30

            $results = $results->whereBetween('receipts.created_at', [$monthFrom, $monthTo]);
            // $results = $results->whereBetween('receipts.created_at', [$startDate, $endDate]);
        }
        

        $limit = 15;
        if(@$request['limit']){
            $limit = $request['limit'];
        }

        $results = $results->paginate(self::NO_PAGINATE_LIMIT, ['*'], 'page', 1); // ทั้งโปรเจ็คไม่แบ่งหน้า

        $data['list_data'] = $results->appends(request()->query());
        $data['query'] = request()->query();
        $data['query']['limit'] = $limit;

        $data['list_data'] = $results;
        
        if(@$request->re){
            return $data['list_data'];
        }

        // eager load payment_list ที่ total_amount ใช้ต่อแถว กัน N+1 — โหลดหลัง re=1 เพื่อให้ JSON เหมือนเดิม
        $results->getCollection()->load('payment_list');

        return view('audit/receipt-table', $data);
    }
    public function invoice_export_excel(Request $request)
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        // ตัวอย่างข้อมูล
        $results = RentBill::orderBy('rent_bills.id','DESC')
                                ->join('room_for_rents', 'rent_bills.ref_room_for_rent_id', '=', 'room_for_rents.id')
                                ->join('renters', 'room_for_rents.ref_renter_id', '=', 'renters.id')
                                ->join('rooms', 'room_for_rents.ref_room_id', '=', 'rooms.id')
                                ->join('floors', 'rooms.ref_floor_id', '=', 'floors.id')
                                ->join('buildings', 'floors.ref_building_id', '=', 'buildings.id')
                                ->whereIn('buildings.ref_branch_id', $this->exportBranchIds()) // สาขานี้ / ทั้งโครงการ (?scope=project)
                                ->distinct('rent_bills.id')
                                ->select('rent_bills.*', 'renters.prefix' , DB::raw('CONCAT(renters.name, " ", COALESCE(renters.surname, "")) as renter_name'), 'rooms.name as room_name', 'rooms.rent', 'buildings.ref_branch_id as export_branch_id');

        $monthFrom = Carbon::parse($request->month_from)->startOfDay();
        $monthTo   = Carbon::parse($request->month_to)->endOfDay();

        // สร้างช่วงวันที่เต็ม (เริ่มต้นเดือน ถึง สิ้นเดือน)
        $startDate = $monthFrom->toDateString();
        $endDate   = $monthTo->toDateString();

        $results = $results->whereBetween('rent_bills.created_at', [$monthFrom, $monthTo])
                            ->get()
                            ->load(['receipt', 'status', 'payment_list']); // eager load กัน N+1 (เดิมยิง query ทีละแถว)

        $branch = Branch::find(session("branch_id"));
        $isProject = $this->exportIsProject(); // ทั้งโครงการ → เพิ่มคอลัมน์สาขา
        $type = [ 8 => "ใบแจ้งหนี้ล่วงหน้า", 7 => "ใบย้ายออก(สรุป)", 6 => "คืนเงินประกัน(ย้ายออก)", 5 => "หนี้สูญ", 4 => "ย้ายออก(ใบเสร็จย้ายออก)", 3 => "ค่าจองห้อง", 2 => "ค่าเงินประกันห้อง", 1 => "ค่าเช่ารายเดือน"];

        $data =
        [
            [
                'ข้อมูลยานพาหนะ '.($isProject ? $this->exportScopeName() : $branch->name)
            ],
            [
                'รายงานใบแจ้งหนี้ วันที่ '.date('d/m/Y',strtotime($startDate)).' - '.date('d/m/Y',strtotime($endDate))
            ],
            [

            ],
            array_merge($isProject ? ["สาขา"] : [], [
                "วันที่",
                "เลขที่เอกสาร",
                "ประเภท",
                "ห้อง",
                "ชื่อลูกค้า",
                "รวม",
                "ภาษีมูลค่าเพิ่ม",
                "รวมสุทธิ",
                "สถานะ"
            ])
        ];
        // return $data;
        foreach($results as $row){
            
            if (count(@$row->receipt) > 0 & $row->ref_status_id == 3){
                $status = "ค้างชำระ";
            }else{

                    // status_rent_bills ไม่มีสถานะ 0 (ยกเลิก เช่น ยกเลิกเงินล่วงหน้า) — เดิม error ทั้งไฟล์
                    $status = optional($row->status)->name ?? ((int) $row->ref_status_id === 0 ? 'ยกเลิก' : '-');
            }

            $data[] = array_merge($isProject ? [$this->exportBranchName($row->export_branch_id)] : [], [
                        date('d/m/Y', strtotime($row->created_at)),
                        $row->invoice_number,
                        $type[$row->ref_type_id] ?? '-',
                        $row->room_name,
                        $row->prefix.' '.$row->renter_name,
                        number_format($row->total_amount),
                        0,
                        number_format($row->total_amount),
                        $status

            ]);
        }

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray($data);
        foreach (range('A', $sheet->getHighestColumn()) as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        $sheet->getStyle(
            'A1:' .
            $sheet->getHighestColumn() .
            $sheet->getHighestRow()
        )->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
        
        \App\Support\ExcelAlign::apply($spreadsheet); // ข้อความชิดซ้าย ตัวเลขชิดขวา
        $writer = new WriterXlsx($spreadsheet);
        $writer->save("upload/export_excel/รายงานใบแจ้งหนี้-เดือน-".date('d-m-Y',strtotime($startDate)).'-'.date('d-m-Y',strtotime($endDate)).".xlsx");
        return redirect("upload/export_excel/รายงานใบแจ้งหนี้-เดือน-".date('d-m-Y',strtotime($startDate)).'-'.date('d-m-Y',strtotime($endDate)).".xlsx");
    }
    public function receipt_export_excel(Request $request)
    {
        $results = Receipt::orderBy('receipts.created_at','ASC')
                                ->orderBy('receipts.id','ASC')
                                ->join('renters', 'receipts.ref_renter_id', '=', 'renters.id')
                                ->join('rooms', 'receipts.ref_room_id', '=', 'rooms.id')
                                ->join('floors', 'rooms.ref_floor_id', '=', 'floors.id')
                                ->join('buildings', 'floors.ref_building_id', '=', 'buildings.id')
                                ->whereIn('buildings.ref_branch_id', $this->exportBranchIds()) // สาขานี้ / ทั้งโครงการ (?scope=project)
                                ->distinct('receipts.id')
                                ->select('receipts.*', 'renters.prefix' , DB::raw('CONCAT(renters.name, " ", COALESCE(renters.surname, "")) as renter_name'), 'rooms.name as room_name', 'rooms.rent', 'buildings.ref_branch_id as export_branch_id')
                                ->with(['payment_list', 'invoice.payment_electricity']);

        if(@$request->search){
            $results = $results->where(function ($query) use ($request) {
                                    $query->whereRaw("CONCAT(renters.prefix ,' ' , renters.name, ' ', renters.surname) LIKE ?", ["%{$request->search}%"])
                                        ->orWhere('rooms.name','LIKE','%'.$request->search.'%')
                                        ->orWhere('receipts.receipt_number','LIKE','%'.$request->search.'%');
                                });
        }
        if(@$request->ref_type_id && $request->ref_type_id != "all"){
            $results = $results->where('receipts.ref_type_id', $request->ref_type_id);
        }

        $monthFrom = Carbon::parse($request->month_from)->startOfDay();
        $monthTo   = Carbon::parse($request->month_to)->endOfDay();

        $startDate = $monthFrom->toDateString();
        $endDate   = $monthTo->toDateString();

        $results = $results->whereBetween('receipts.created_at', [$monthFrom, $monthTo])
                                ->get();

        $branch = Branch::find(session("branch_id"));

        $headers = [
            "วันที่",
            "เลขที่เอกสาร",
            "ห้อง",
            "ชื่อลูกค้า",
            "เลขมิเตอร์ไฟฟ้าก่อนหน้า",
            "เลขมิเตอร์ไฟฟ้าล่าสุด",
            "ค่าเช่าห้อง\n(non-vat)",
            "ค่าน้ำ\n(non-vat)",
            "ค่าไฟฟ้า\n(non-vat)",
            "ค่าอินเตอร์เน็ต\n(non-vat)",
            "รวม",
            "ภาษีมูลค่าเพิ่ม",
            "รวมสุทธิ",
            "สถานะ",
            "หมายเหตุ",
        ];

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $isProject = $this->exportIsProject(); // ทั้งโครงการ → เพิ่มคอลัมน์สาขา (แทรกคอลัมน์ A ตอนท้าย)
        $branchCells = []; // แถว => ชื่อสาขา

        $headerRow = 4;
        $sheet->fromArray($headers, null, 'A'.$headerRow);

        $row = $headerRow + 1;
        $firstDataRow = $row;
        $sum = ['rent' => 0, 'water' => 0, 'ele' => 0, 'internet' => 0, 'total' => 0];
        $paidCount = 0;

        foreach($results as $item){
            // แยกยอดตามชื่อรายการในใบเสร็จ
            $lists = $item->payment_list->where('discount', 0);
            $rent     = $lists->filter(fn($l) => str_contains($l->title, 'ค่าเช่าห้อง') || str_contains($l->title, 'ค่าห้อง'))->sum('price');
            $water    = $lists->filter(fn($l) => str_contains($l->title, 'ค่าน้ำ'))->sum('price');
            $ele      = $lists->filter(fn($l) => str_contains($l->title, 'ค่าไฟฟ้า'))->sum('price');
            $internet = $lists->filter(fn($l) => preg_match('/อินเตอร์เน็ต|อินเทอร์เน็ต|เน็ต|internet|wifi|wi-fi/iu', $l->title))->sum('price');
            $total    = $item->total_amount;

            // เลขมิเตอร์ไฟฟ้า: title รายการค่าไฟ = "... (ล่าสุด - ก่อนหน้า = หน่วย ยูนิต)"
            $eleMeterPrev = '';
            $eleMeterLast = '';
            $eleTitle = optional($lists->first(fn($l) => str_contains($l->title, 'ค่าไฟฟ้า')))->title
                        ?? optional(optional($item->invoice)->payment_electricity)->title;
            if ($eleTitle && preg_match('/\(\s*(-?\d+(?:\.\d+)?)\s*-\s*(-?\d+(?:\.\d+)?)\s*=/u', $eleTitle, $m)) {
                $eleMeterLast = (float) $m[1];
                $eleMeterPrev = (float) $m[2];
            }

            $cancelled = $item->ref_status_id == 0;

            $sheet->fromArray([
                date('d/m/Y', strtotime($item->created_at)),
                $item->receipt_number,
                $item->room_name,
                trim($item->prefix.' '.$item->renter_name),
                $eleMeterPrev,
                $eleMeterLast,
                (float) $rent,
                (float) $water,
                (float) $ele,
                (float) $internet,
                (float) $total,
                0,
                (float) $total,
                $cancelled ? 'ยกเลิกแล้ว' : 'ชำระเงินแล้ว',
                $cancelled ? $item->cancel_remark : $item->remark,
            ], null, 'A'.$row, true);
            $branchCells[$row] = $this->exportBranchName($item->export_branch_id);

            $sheet->getStyle('N'.$row)->getFill()
                  ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                  ->getStartColor()->setRGB($cancelled ? 'FF7C80' : '33FF33');

            // ใบเสร็จที่ยกเลิกไม่นับรวมยอด
            if (!$cancelled) {
                $sum['rent'] += $rent;
                $sum['water'] += $water;
                $sum['ele'] += $ele;
                $sum['internet'] += $internet;
                $sum['total'] += $total;
                $paidCount++;
            }
            $row++;
        }

        // แถวรวม
        $totalRow = $row;
        $sheet->setCellValue('F'.$totalRow, 'รวม');
        $sheet->fromArray([
            (float) $sum['rent'], (float) $sum['water'], (float) $sum['ele'], (float) $sum['internet'],
            (float) $sum['total'], 0, (float) $sum['total'],
        ], null, 'G'.$totalRow, true);

        // แถวจำนวนที่ชำระแล้ว
        $countRow = $totalRow + 1;
        $sheet->setCellValue('N'.$countRow, 'รวมชำระเงินแล้ว');
        $sheet->setCellValue('O'.$countRow, $paidCount);
        $sheet->getStyle('N'.$countRow)->getFill()
              ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
              ->getStartColor()->setRGB('33FF33');
        $sheet->getStyle('N'.$countRow.':O'.$countRow)->getFont()->setBold(true);

        // รูปแบบ
        $sheet->getStyle('A'.$headerRow.':O'.$countRow)->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN]],
        ]);
        $sheet->getStyle('A'.$headerRow.':O'.$headerRow)->applyFromArray([
            'font' => ['bold' => true],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical'   => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                'wrapText'   => true,
            ],
        ]);
        $sheet->getRowDimension($headerRow)->setRowHeight(90);

        $sheet->getStyle('E'.$firstDataRow.':M'.$totalRow)->getNumberFormat()->setFormatCode('#,##0.00');
        $sheet->getStyle('E'.$firstDataRow.':M'.$totalRow)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle('M'.$firstDataRow.':M'.$totalRow)->getFont()->setBold(true);
        $sheet->getStyle('F'.$totalRow)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT);

        $widths = ['A' => 12, 'B' => 20, 'C' => 7, 'D' => 30, 'E' => 10, 'F' => 10, 'G' => 11, 'H' => 11, 'I' => 11, 'J' => 13, 'K' => 12, 'L' => 11, 'M' => 13, 'N' => 17, 'O' => 12];
        foreach ($widths as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }

        // ทั้งโครงการ: แทรกคอลัมน์ "สาขา" หน้าสุด (คอลัมน์/สไตล์/แถวรวมเดิมเลื่อนไปทางขวาให้อัตโนมัติ)
        if ($isProject) {
            $sheet->insertNewColumnBefore('A', 1);
            $sheet->setCellValue('A'.$headerRow, 'สาขา');
            foreach ($branchCells as $r => $name) {
                $sheet->setCellValue('A'.$r, $name);
            }
            $sheet->getColumnDimension('A')->setWidth(16);
            $sheet->getStyle('A'.$headerRow.':A'.$countRow)->applyFromArray([
                'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN]],
            ]);
            $sheet->getStyle('A'.$headerRow)->applyFromArray([
                'font' => ['bold' => true],
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                    'vertical'   => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                    'wrapText'   => true,
                ],
            ]);
        }

        // หัวรายงาน (เขียนหลังแทรกคอลัมน์ เพื่อให้อยู่ A1:A2 เสมอ)
        $sheet->setCellValue('A1', $isProject ? $this->exportScopeName() : @$branch->name);
        $sheet->setCellValue('A2', 'รายงานใบเสร็จรับเงิน วันที่ '.date('d/m/Y',strtotime($startDate)).' - '.date('d/m/Y',strtotime($endDate)));
        $sheet->getStyle('A1:A2')->getFont()->setBold(true);

        $fileName = "upload/export_excel/รายงานใบเสร็จรับเงิน-เดือน-".date('d-m-Y',strtotime($startDate)).'-'.date('d-m-Y',strtotime($endDate)).".xlsx";
        \App\Support\ExcelAlign::apply($spreadsheet); // ข้อความชิดซ้าย ตัวเลขชิดขวา
        $writer = new WriterXlsx($spreadsheet);
        $writer->save($fileName);
        return redirect($fileName);
    }
}
