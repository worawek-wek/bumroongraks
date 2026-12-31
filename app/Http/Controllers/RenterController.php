<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Controllers\LeaveController;
use App\Models\User;
use App\Models\Room;
use App\Models\Position;
use App\Models\Branch;
use App\Models\Renter;
use App\Models\RoomForRents;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as WriterXlsx;
use Carbon\Carbon;

DB::beginTransaction();

class RenterController extends Controller
{
    public function index(Request $request)
    {
        $data['page_url'] = 'renter';
        $data['page_url2'] = 'renter/current';
        $data['page_url3'] = 'renter/old';
        return view('renter/index', $data);
    }
    // query ผู้เช่า ใช้ร่วมกันระหว่างหน้าจอ (datatable) และ Excel → ได้แถว/เงื่อนไขค้นหาเดียวกันเสมอ
    //   $old = false ผู้เช่าปัจจุบัน / true ผู้เช่าเก่า ; $branchIds = สาขาที่ต้องการ (หน้าจอ = สาขาปัจจุบัน, Excel = exportBranchIds)
    private function renterQuery(Request $request, bool $old, array $branchIds)
    {
        $results = Renter::join('room_for_rents', 'renters.id', '=', 'room_for_rents.ref_renter_id')
                            ->join('rooms', 'room_for_rents.ref_room_id', '=', 'rooms.id')
                            ->leftJoin('floors', 'rooms.ref_floor_id', '=', 'floors.id')
                            ->leftJoin('buildings', 'floors.ref_building_id', '=', 'buildings.id')
                            ->leftJoin('occupancys', 'occupancys.id', '=', 'room_for_rents.ref_occupancy_id')
                            ->whereIn('renters.ref_branch_id', $branchIds)
                            // เรียง ตึก → ชั้น → ห้อง เพื่อจัดกลุ่มหัว "ชั้น · ตึก" แบบผังห้อง (partials.floor-group-header)
                            ->orderBy('buildings.id')
                            ->orderBy('floors.id')
                            ->orderBy('rooms.name')
                            ->select('renters.*', 'rooms.name as room_name', 'rooms.id as room_id', 'room_for_rents.id as room_for_rent_id', 'room_for_rents.ref_occupancy_id as occupancy_id',
                                     'occupancys.booking_type as occupancy_booking_type',
                                     'buildings.id as fg_building_id', 'buildings.name as fg_building_name', 'floors.id as fg_floor_id', 'floors.name as fg_floor_name');

        if ($old) {
            $results->whereIn('room_for_rents.status', [0])
                    ->orderByDesc('room_for_rents.id')
                    // วันที่ย้ายออก = วันที่ของ "ใบย้ายออก(สรุป)" (receipts type 7) ที่ออกตอนจบย้ายออกของการเข้าพักครั้งนั้น
                    // (ใบคืนเงินประกัน type 6 ไม่ผูก ref_occupancy_id จึงใช้อ้างอิงไม่ได้)
                    ->selectSub(
                        \App\Models\Receipt::select('payment_date')
                            ->whereColumn('receipts.ref_occupancy_id', 'room_for_rents.ref_occupancy_id')
                            ->where('receipts.ref_occupancy_id', '>', 0)
                            ->where('receipts.ref_type_id', 7)
                            ->where('receipts.ref_status_id', '!=', 0) // ข้ามใบที่ถูกยกเลิก
                            ->orderByDesc('receipts.id')
                            ->limit(1),
                        'move_out_date'
                    );
        } else {
            $results->whereIn('rooms.status', [2])
                    ->whereIn('room_for_rents.status', [1])
                    ->WhereHas('room_for_rent.occupancy', function ($q) {
                        $q->where('status', 2);
                    });
        }

        if(@$request->search){
            // ค้นหาตามห้อง = ห้องของแถวนั้น (rooms.name) — เดิม whereHas('room_for_rent.room') ทำให้ผู้เช่าที่มีหลายห้อง ขึ้นทุกห้อง
            if(@$request->search_type == 1){ // ชื่อ - นามสกุล
                $results = $results->whereRaw("CONCAT(renters.prefix ,' ' , renters.name, ' ', COALESCE(renters.surname, '')) LIKE ?", ["%{$request->search}%"]);
            }
            if(@$request->search_type == 2){ // เบอร์โทรศัพท์
                $results = $results->where('renters.phone','LIKE','%'.$request->search.'%');
            }
            if(@$request->search_type == 3){ // ตามห้อง
                $results = $results->where('rooms.name', 'LIKE', '%' . $request->search . '%');
            }
            if(@$request->search_type == 4){ // ค้นหาตามทะเบียนรถ
                $results = $results->WhereHas('vehicle', function ($q) use ($request) {
                    $q->where('car_registration', 'LIKE', '%' . $request->search . '%');
                });
            }
            if(@$request->search_type == ''){
                $results = $results->where(function ($query) use ($request) {
                    $query->whereRaw("CONCAT(renters.prefix ,' ' , renters.name, ' ', COALESCE(renters.surname, '')) LIKE ?", ["%{$request->search}%"])
                        ->orWhere('renters.phone','LIKE','%'.$request->search.'%')
                        ->orWhere('rooms.name', 'LIKE', '%' . $request->search . '%')
                        ->orWhereHas('vehicle', function ($q) use ($request) {
                            $q->where('car_registration', 'LIKE', '%' . $request->search . '%');
                        });
                });
            }
        }
        return $results;
    }

    // สัญญาของการเข้าพักครั้งนั้น ๆ ของแต่ละแถว (ไม่ใช้ room->contract / renter->room_for_rent — ผู้เช่าหลายห้องจะได้สัญญาของห้องอื่น)
    //   แนบผลไว้ที่แถว: ct_date / ct_end / ct_period (ข้อความ) → หน้าจอและ Excel แสดงค่าเดียวกัน
    private function attachContractInfo($items, $contracts)
    {
        foreach ($items as $row) {
            $contract = $contracts[$row->occupancy_id] ?? null;
            $daily = (int) $row->occupancy_booking_type === 1;
            $row->ct_contract = $contract;
            $row->ct_date = $contract && $contract->contract_date ? date('d/m/Y', strtotime($contract->contract_date)) : '-';

            $end = '-';
            if ($contract && $contract->contract_end_date) {
                $end = date('d/m/Y', strtotime($contract->contract_end_date));
            } elseif ($contract && $contract->contract_date && $contract->period) {
                // สัญญาเก่าที่ไม่มี contract_end_date → คำนวณจากระยะเวลาสัญญา (รายวัน: นับวันแรกด้วย)
                $end = $daily
                    ? date('d/m/Y', strtotime('+'.max(0, (int) $contract->period - 1).' days', strtotime($contract->contract_date)))
                    : date('d/m/Y', strtotime("+{$contract->period} months", strtotime($contract->contract_date)));
            }
            $row->ct_end = $end;
            // อายุสัญญา 0 ต้องแสดง 0 (ไม่ใช่ช่องว่าง)
            $row->ct_period_number = $contract && $contract->period !== null ? (string) (int) $contract->period : '-';
            $row->ct_period = $row->ct_period_number === '-' ? '-' : $row->ct_period_number.' '.($daily ? 'วัน' : 'เดือน');
        }
    }

    public function current_datatable(Request $request)
    {
        $results = $this->renterQuery($request, false, [(int) session("branch_id")]);
        $limit = 15;
        if(@$request['limit']){
            $limit = $request['limit'];
        }
        $results = $results->paginate(self::NO_PAGINATE_LIMIT, ['*'], 'page', 1); // ทั้งโปรเจ็คไม่แบ่งหน้า
        $results = $this->sortByFloorGroup($results, 'room_name'); // จัดกลุ่มชั้นแบบผังห้อง
        $this->attachContractInfo($results->getCollection(), $this->contractsByOccupancy($results));
        $data['list_data'] = $results->appends(request()->query());
        $data['query'] = request()->query();
        $data['query']['limit'] = $limit;
        $data['list_data'] = $results;
        return view('renter/current-table', $data);
    }
    public function old_datatable(Request $request)
    {
        $results = $this->renterQuery($request, true, [(int) session("branch_id")]);

        $limit = 15;
        if(@$request['limit']){
            $limit = $request['limit'];
        }

        $results = $results->paginate(self::NO_PAGINATE_LIMIT, ['*'], 'page', 1); // ทั้งโปรเจ็คไม่แบ่งหน้า
        $results = $this->sortByFloorGroup($results, 'room_name'); // จัดกลุ่มชั้นแบบผังห้อง
        // สัญญาของการเข้าพักครั้งนั้น ๆ (ห้ามใช้ room->contract — ห้องที่มีผู้เช่าใหม่แล้วจะได้สัญญาของผู้เช่าปัจจุบัน)
        $this->attachContractInfo($results->getCollection(), $this->contractsByOccupancy($results));

        $data['list_data'] = $results->appends(request()->query());
        $data['query'] = request()->query();
        $data['query']['limit'] = $limit;

        $data['list_data'] = $results;

        return view('renter/old-table', $data);
    }


    // รายละเอียดผู้เช่า (โหลดเข้า modal ในหน้าข้อมูลผู้เช่า แทนการ redirect ไปผังห้อง)
    public function detail($room_for_rent_id)
    {
        $rfr = RoomForRents::with(['renter', 'room', 'occupancy', 'user'])->findOrFail($room_for_rent_id);
        abort_if(!$rfr->renter || $rfr->renter->ref_branch_id != session('branch_id'), 404);

        // สัญญาของการเข้าพักครั้งนี้ (ไม่ใช้ room->contract เพราะผู้เช่าเก่าจะได้สัญญาของคนปัจจุบัน)
        $data['contract'] = $rfr->ref_occupancy_id
            ? \App\Models\Contract::where('ref_occupancy_id', $rfr->ref_occupancy_id)->orderBy('id', 'DESC')->first()
            : null;
        $data['rfr'] = $rfr;
        $data['renter'] = $rfr->renter;
        $data['vehicles'] = $rfr->renter->vehicles->where('ref_room_id', $rfr->ref_room_id);

        return view('renter/detail', $data);
    }

    // สัญญาของแต่ละการเข้าพัก map ตาม occupancy_id (ดึงครั้งเดียว ไม่ query ในลูป)
    private function contractsByOccupancy($results)
    {
        // รับได้ทั้ง Collection และ paginator (collect(paginator) จะได้ meta ไม่ใช่ตัวข้อมูล)
        $items = $results instanceof \Illuminate\Pagination\AbstractPaginator
            ? collect($results->items())
            : collect($results);
        $occupancy_ids = $items->pluck('occupancy_id')->filter()->unique();

        return $occupancy_ids->isEmpty()
            ? collect()
            : \App\Models\Contract::whereIn('ref_occupancy_id', $occupancy_ids)
                ->orderBy('id') // เรียงเก่า→ใหม่ แล้ว keyBy จะเหลือใบล่าสุดของ occupancy นั้น
                ->get()
                ->keyBy('ref_occupancy_id');
    }

    // 1 แถวของไฟล์ Excel ผู้เช่า — ใช้ร่วมกันทั้งผู้เช่าปัจจุบันและผู้เช่าเก่า เพื่อให้ไฟล์หน้าตาเหมือนกัน
    //   วันที่เข้าพัก / วันสิ้นสุด / อายุสัญญา มาจาก attachContractInfo (ค่าเดียวกับหน้าจอ)
    private function renterExcelRow($row, $with_move_out = false)
    {
        $vehicles_text = '';
        foreach ($row->vehicles as $vehicle) {
            if ($vehicle->ref_room_id != $row->room_id) {
                continue;
            }
            $vehicles_text .= "$vehicle->car_registration $vehicle->detail |";
        }

        $data = [
            $row->prefix.' '.$row->name.' '.$row->surname,
            $row->room_name,
            $row->phone,
            $vehicles_text,
            $row->ct_date,
            $row->ct_end,
            $row->ct_period, // string → อายุสัญญา 0 ไม่หายเป็นช่องว่าง
        ];

        if ($with_move_out) { // วันที่ย้ายออก = วันที่ใบย้ายออก(สรุป) — มีเฉพาะไฟล์ผู้เช่าเก่า
            $data[] = $row->move_out_date ? date('d/m/Y', strtotime($row->move_out_date)) : '-';
        }

        $data[] = optional($row->ct_contract)->remark ?? ''; // หมายเหตุ (จากสัญญาเช่า)

        return $data;
    }

    // แถวของ Excel: query + ค้นหาเดียวกับหน้าจอ, เรียงแบบผังห้อง (ทั้งโครงการ: เรียงตามสาขาก่อน)
    private function renterExportRows(Request $request, bool $old)
    {
        $branchIds = $this->exportBranchIds(); // สาขานี้ / ทั้งโครงการ (?scope=project)
        $rows = $this->renterQuery($request, $old, $branchIds)->get()->load('vehicles'); // eager load vehicles ที่ renterExcelRow ใช้ต่อแถว กัน N+1
        $sorted = collect();
        foreach ($branchIds as $bid) {
            $sorted = $sorted->concat($this->sortByFloorGroup($rows->where('ref_branch_id', $bid)->values(), 'room_name'));
        }
        $this->attachContractInfo($sorted, $this->contractsByOccupancy($sorted));
        return $sorted;
    }

    private function renterExportSave(array $data, string $file_path)
    {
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
        $writer->save($file_path);
        return redirect($file_path);
    }

    public function exportExcel(Request $request) // ผู้เช่าปัจจุบัน
    {
        $isProject = $this->exportIsProject(); // ทั้งโครงการ → เพิ่มคอลัมน์สาขา
        $results = $this->renterExportRows($request, false);

        $data =
        [
            [ $isProject ? $this->exportScopeName() : Branch::find(session('branch_id'))->name ],
            ['ข้อมูลผู้เช่าปัจจุบัน'],
            [
                'ข้อมูลผู้เช่าปัจจุบัน วันที่ '.date('d/m/Y')
            ],
            array_merge($isProject ? ["สาขา"] : [], [
                "ชื่อผู้เช่า",
                "ห้อง",
                "เบอร์ติดต่อ",
                "ยานพาหนะ",
                "วันที่เข้าพัก",
                "วันสิ้นสุดสัญญาเช่า",
                "อายุสัญญา",
                "หมายเหตุ"
            ])
        ];
        foreach($results as $row){
            $data[] = array_merge($isProject ? [$this->exportBranchName($row->ref_branch_id)] : [],
                                  $this->renterExcelRow($row));
        }
        // แยกชื่อไฟล์ผู้เช่าปัจจุบัน/ผู้เช่าเก่า + ใส่เวลา กันเบราว์เซอร์ส่งไฟล์เดิมที่แคชไว้
        return $this->renterExportSave($data, "upload/export_excel/ข้อมูลผู้เช่าปัจจุบัน ".date('d-m-Y His').".xlsx");
    }

    public function exportExcelOld(Request $request) // ผู้เช่าเก่า
    {
        $isProject = $this->exportIsProject(); // ทั้งโครงการ → เพิ่มคอลัมน์สาขา
        $results = $this->renterExportRows($request, true);

        $data =
        [
            [ $isProject ? $this->exportScopeName() : Branch::find(session('branch_id'))->name ],
            ['ข้อมูลผู้เช่าเก่า'],
            [
                'ข้อมูลผู้เช่าเก่า วันที่ '.date('d/m/Y')
            ],
            array_merge($isProject ? ["สาขา"] : [], [
                "ชื่อผู้เช่า",
                "ห้อง",
                "เบอร์ติดต่อ",
                "ยานพาหนะ",
                "วันที่เข้าพัก",
                "วันสิ้นสุดสัญญาเช่า",
                "อายุสัญญา",
                "วันที่ย้ายออก",
                "หมายเหตุ"
            ])
        ];
        foreach($results as $row){
            $data[] = array_merge($isProject ? [$this->exportBranchName($row->ref_branch_id)] : [],
                                  $this->renterExcelRow($row, true));
        }
        // แยกชื่อไฟล์ผู้เช่าปัจจุบัน/ผู้เช่าเก่า + ใส่เวลา กันเบราว์เซอร์ส่งไฟล์เดิมที่แคชไว้
        return $this->renterExportSave($data, "upload/export_excel/ข้อมูลผู้เช่าเก่า ".date('d-m-Y His').".xlsx");
    }
    
    public function destroy($renter_id, $room_id)
    {
        try{
            Renter::destroy($renter_id);
            RoomForRents::where('ref_renter_id',$renter_id)->where('ref_room_id', $room_id)->delete();
            Vehicle::where('ref_renter_id', $renter_id)->delete();
            
            DB::commit();
            return 1;
        } catch (QueryException $err) {
            DB::rollBack();
        }
        //
    }
}
