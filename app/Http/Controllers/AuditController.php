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
    // ช่วงวันที่ตัวกรอง (month_from / month_to เป็น type=date "Y-m-d") → [from|null, to|null]
    // ไม่กรอก/รูปแบบผิด = ไม่กรองฝั่งนั้น (เดิม Carbon::parse(null) = วันนี้ → เหลือแค่ข้อมูลวันนี้)
    private function dateRange(Request $request): array
    {
        $parse = function ($v) {
            $v = trim((string) $v);
            if ($v === '') return null;
            try { return Carbon::parse($v); } catch (\Throwable $e) { return null; }
        };
        $from = $parse($request->month_from);
        $to   = $parse($request->month_to);
        return [$from ? $from->startOfDay() : null, $to ? $to->endOfDay() : null];
    }

    private function applyDateRange($query, $column, Request $request)
    {
        [$from, $to] = $this->dateRange($request);
        if ($from) $query->where($column, '>=', $from);
        if ($to)   $query->where($column, '<=', $to);
        return $query;
    }

    // query ใบแจ้งหนี้ — ใช้ร่วมกันระหว่างหน้าจอ (invoice_datatable) และ Excel ให้ได้แถวชุดเดียวกัน
    private function invoiceQuery(Request $request, array $branchIds)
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
                                ->whereIn('buildings.ref_branch_id', $branchIds)
                                // ->where('rent_bills.ref_status_id', '!=', 3)
                                ->distinct('rent_bills.id')
                                ->select('rent_bills.*', 'renters.prefix' , DB::raw('CONCAT(renters.name, " ", COALESCE(renters.surname, "")) as renter_name'), 'rooms.name as room_name', 'rooms.rent', 'occupancys.booking_type', 'buildings.ref_branch_id as export_branch_id');

        if(@$request->search){
            $results->where(function ($query) use ($request) {
                $query->whereRaw("CONCAT(renters.prefix ,' ' , renters.name, ' ', renters.surname) LIKE ?", ["%{$request->search}%"])
                    ->orWhere('rooms.name','LIKE','%'.$request->search.'%')
                    ->orWhere('rent_bills.invoice_number','LIKE','%'.$request->search.'%');
            });
        }
        if(@$request->ref_status_id !== null && $request->ref_status_id !== '' && $request->ref_status_id != "all"){
            $results->where('rent_bills.ref_status_id', $request->ref_status_id);
        }
        $this->applyTypeFilter($results, 'rent_bills.ref_type_id', 'rent_bills.id', $request->ref_type_id);
        return $this->applyDateRange($results, 'rent_bills.created_at', $request);
    }

    // ตัวกรอง "ประเภท" (หน้าตรวจสอบ ใบแจ้งหนี้/ใบเสร็จ + Excel)
    //   ตัวเลข = ref_type_id ตรง ๆ (1 ค่าเช่า, 2 ประกัน, 3 จอง)
    //   reserve_day = จองห้องรายวัน / move_in = ย้ายเข้า (บิลค่าเช่าใบแรกของการเข้าพักรายเดือน) / move_out = ย้ายออก (ประเภท 4-7)
    private function applyTypeFilter($q, string $typeCol, string $billIdCol, $value)
    {
        if ($value === null || $value === '' || $value === 'all') {
            return;
        }
        if ($value === 'reserve_day') {
            // ห้องรายวัน: ค่าห้อง/ค่าจอง บันทึกเป็นประเภท 1 หรือ 3 (ใบเสร็จรายวันขึ้นต้น RCD) — เหมือนหมวด "จองห้องรายวัน" ในรายรับ-รายจ่าย
            $isReceipt = str_starts_with($typeCol, 'receipts.');
            $q->whereIn($typeCol, [1, 3])->where(function ($w) use ($isReceipt) {
                $w->where('occupancys.booking_type', 1);
                if ($isReceipt) {
                    $w->orWhere('receipts.receipt_number', 'LIKE', 'RCD%');
                }
            });
        } elseif ($value === 'move_in') {
            $q->where($typeCol, 1)->whereRaw('COALESCE(occupancys.booking_type, 2) != 1')
              ->when(str_starts_with($typeCol, 'receipts.'), fn ($w) => $w->where('receipts.receipt_number', 'NOT LIKE', 'RCD%'))
              ->whereRaw("$billIdCol = (SELECT MIN(rb2.id) FROM rent_bills rb2 WHERE rb2.ref_type_id = 1 AND rb2.ref_occupancy_id = (SELECT rb3.ref_occupancy_id FROM rent_bills rb3 WHERE rb3.id = $billIdCol))");
        } elseif ($value === 'move_out') {
            $q->whereBetween($typeCol, [4, 7]);
        } else {
            $q->where($typeCol, (int) $value);
        }
    }

    // query ใบเสร็จ — ใช้ร่วมกันระหว่างหน้าจอ (receipt_datatable) และ Excel
    // occupancys = left join: ใบเสร็จย้ายออกบางใบไม่มี ref_occupancy_id (0) ต้องแสดงด้วย (booking_type เป็น null → ประเภทใช้ $type_by_ref)
    private function receiptQuery(Request $request, array $branchIds)
    {
        $results = Receipt::join('renters', 'receipts.ref_renter_id', '=', 'renters.id')
                                ->join('rooms', 'receipts.ref_room_id', '=', 'rooms.id')
                                ->join('floors', 'rooms.ref_floor_id', '=', 'floors.id')
                                ->join('buildings', 'floors.ref_building_id', '=', 'buildings.id')
                                ->leftJoin('occupancys', 'receipts.ref_occupancy_id', '=', 'occupancys.id')
                                ->whereIn('buildings.ref_branch_id', $branchIds)
                                ->distinct('receipts.id')
                                ->select('receipts.*', 'renters.prefix' , DB::raw('CONCAT(renters.name, " ", COALESCE(renters.surname, "")) as renter_name'), 'rooms.name as room_name', 'rooms.rent', 'occupancys.booking_type', 'buildings.ref_branch_id as export_branch_id');

        if(@$request->search){
            $results->where(function ($query) use ($request) {
                $query->whereRaw("CONCAT(renters.prefix ,' ' , renters.name, ' ', renters.surname) LIKE ?", ["%{$request->search}%"])
                    ->orWhere('rooms.name','LIKE','%'.$request->search.'%')
                    ->orWhere('receipts.receipt_number','LIKE','%'.$request->search.'%');
            });
        }
        $this->applyTypeFilter($results, 'receipts.ref_type_id', 'receipts.ref_rent_bill_id', $request->ref_type_id);
        return $this->applyDateRange($results, 'receipts.created_at', $request);
    }

    public function invoice_datatable(Request $request)
    {
        $results = $this->invoiceQuery($request, [(int) session("branch_id")]);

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
        $results = $this->receiptQuery($request, [(int) session("branch_id")])->orderBy('receipts.id','DESC');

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
        // แถวชุดเดียวกับหน้าจอ (ตัวกรอง/join เดียวกัน) ขอบเขตสาขานี้ / ทั้งโครงการ (?scope=project)
        $results = $this->invoiceQuery($request, $this->exportBranchIds())
                            ->get()
                            ->load(['receipt', 'status', 'payment_list']); // eager load กัน N+1 (เดิมยิง query ทีละแถว)
        [$monthFrom, $monthTo] = $this->dateRange($request);
        $periodText = ($monthFrom || $monthTo)
            ? ' วันที่ '.($monthFrom ? $monthFrom->format('d/m/Y') : '...').' - '.($monthTo ? $monthTo->format('d/m/Y') : '...')
            : ' ทั้งหมด';
        $periodFile = ($monthFrom ? $monthFrom->format('d-m-Y') : 'เริ่มต้น').'-'.($monthTo ? $monthTo->format('d-m-Y') : 'ล่าสุด');

        $branch = Branch::find(session("branch_id"));
        $isProject = $this->exportIsProject(); // ทั้งโครงการ → เพิ่มคอลัมน์สาขา
        // ประเภทเหมือนหน้าจอ (audit/invoice-table): key = booking_type (1 รายวัน / 2 รายเดือน) + ref_type_id, ไม่มีคู่นั้น → ตามประเภทอย่างเดียว
        $type = [ "23" => "ค่าจองห้อง", "22" => "ค่าเงินประกันห้อง", "11" => "ค่าเช่ารายวัน", "12" => "ค่าประกันรายวัน", "21" => "ค่าเช่ารายเดือน", "24" => "ย้ายออก(ใบเสร็จย้ายออก)", "25" => "หนี้สูญ", "26" => "คืนเงินประกัน(ย้ายออก)", "27" => "ใบย้ายออก(สรุป)", "18" => "ชำระเงินล่วงหน้า", "28" => "ชำระเงินล่วงหน้า"];
        $type_by_ref = [1 => "ค่าเช่า", 2 => "ค่าเงินประกันห้อง", 3 => "ค่าจองห้อง", 4 => "ย้ายออก(ใบเสร็จย้ายออก)", 5 => "หนี้สูญ", 6 => "คืนเงินประกัน(ย้ายออก)", 7 => "ใบย้ายออก(สรุป)", 8 => "ชำระเงินล่วงหน้า"];

        $data =
        [
            [
                $isProject ? $this->exportScopeName() : $branch->name
            ],
            [
                'รายงานใบแจ้งหนี้'.$periodText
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
                        $type[$row->booking_type.$row->ref_type_id] ?? ($type_by_ref[$row->ref_type_id] ?? '-'),
                        $row->room_name,
                        trim($row->prefix.' '.$row->renter_name),
                        (float) $row->total_amount,
                        0,
                        (float) $row->total_amount,
                        $status

            ]);
        }

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray($data, null, 'A1', true); // nullValue = null → 0 ยังแสดงเป็น 0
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
        $fileName = "upload/export_excel/รายงานใบแจ้งหนี้-เดือน-".$periodFile.".xlsx";
        $writer->save($fileName);
        return redirect($fileName);
    }
    public function receipt_export_excel(Request $request)
    {
        // แถวชุดเดียวกับหน้าจอ (ตัวกรอง/join เดียวกัน) — รายงานเรียงตามวันที่ออกใบเสร็จ เก่า → ใหม่
        $results = $this->receiptQuery($request, $this->exportBranchIds())
                                ->orderBy('receipts.created_at','ASC')
                                ->orderBy('receipts.id','ASC')
                                ->with(['payment_list', 'invoice.payment_electricity'])
                                ->get();
        [$monthFrom, $monthTo] = $this->dateRange($request);
        $periodText = ($monthFrom || $monthTo)
            ? ' วันที่ '.($monthFrom ? $monthFrom->format('d/m/Y') : '...').' - '.($monthTo ? $monthTo->format('d/m/Y') : '...')
            : ' ทั้งหมด';
        $periodFile = ($monthFrom ? $monthFrom->format('d-m-Y') : 'เริ่มต้น').'-'.($monthTo ? $monthTo->format('d-m-Y') : 'ล่าสุด');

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
                date('d/m/Y', strtotime($item->paid_at)), // วันที่ชำระจริง เหมือนหน้าจอ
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
        $sheet->setCellValue('A2', 'รายงานใบเสร็จรับเงิน'.$periodText);
        $sheet->getStyle('A1:A2')->getFont()->setBold(true);

        $fileName = "upload/export_excel/รายงานใบเสร็จรับเงิน-เดือน-".$periodFile.".xlsx";
        \App\Support\ExcelAlign::apply($spreadsheet); // ข้อความชิดซ้าย ตัวเลขชิดขวา
        $writer = new WriterXlsx($spreadsheet);
        $writer->save($fileName);
        return redirect($fileName);
    }
}
