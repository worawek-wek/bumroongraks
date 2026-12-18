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
    public function current_datatable(Request $request)
    {
        $results = Renter::join('room_for_rents', 'renters.id', '=', 'room_for_rents.ref_renter_id')
                            ->join('rooms', 'room_for_rents.ref_room_id', '=', 'rooms.id')
                            ->leftJoin('floors', 'rooms.ref_floor_id', '=', 'floors.id')
                            ->leftJoin('buildings', 'floors.ref_building_id', '=', 'buildings.id')
                            ->where('renters.ref_branch_id', session("branch_id"))
                            ->whereIn('rooms.status', [2])
                            ->whereIn('room_for_rents.status', [1])
                            ->WhereHas('room_for_rent.occupancy', function ($q) {
                                $q->where('status', 2);
                            })
                            // เรียง ตึก → ชั้น → ห้อง เพื่อจัดกลุ่มหัว "ชั้น · ตึก" แบบผังห้อง (partials.floor-group-header)
                            ->orderBy('buildings.id')
                            ->orderBy('floors.id')
                            ->orderBy('rooms.name')
                            ->select('renters.*', 'rooms.name as room_name', 'rooms.id as room_id', 'room_for_rents.id as room_for_rent_id',
                                     'buildings.id as fg_building_id', 'buildings.name as fg_building_name', 'floors.id as fg_floor_id', 'floors.name as fg_floor_name');
                            // ->whereHas('room_for_rent.room', function ($query) {
                            //     $query->whereIn('status', [1,2]);
                            // });
        if(@$request->search){

            if(@$request->search_type == 1){ // ชื่อ - นามสกุล
                $results = $results->whereRaw("CONCAT(renters.prefix ,' ' , renters.name, ' ', COALESCE(renters.surname, '')) LIKE ?", ["%{$request->search}%"]);
            }
            if(@$request->search_type == 2){ // เบอร์โทรศัพท์
                $results = $results->where('renters.phone','LIKE','%'.$request->search.'%');
            }
            if(@$request->search_type == 3){ // ตามห้อง
                $results = $results->WhereHas('room_for_rent.room', function ($q) use ($request) {
                    $q->where('name', 'LIKE', '%' . $request->search . '%');
                });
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
                        ->orWhereHas('room_for_rent.room', function ($q) use ($request) {
                            $q->where('name', 'LIKE', '%' . $request->search . '%');
                        })
                        ->orWhereHas('vehicle', function ($q) use ($request) {
                            $q->where('car_registration', 'LIKE', '%' . $request->search . '%');
                        });
                });
            }
            
        }
        $limit = 15;
        if(@$request['limit']){
            $limit = $request['limit'];
        }
        $results = $results->paginate(self::NO_PAGINATE_LIMIT, ['*'], 'page', 1); // ทั้งโปรเจ็คไม่แบ่งหน้า
        $results = $this->sortByFloorGroup($results, 'room_name'); // จัดกลุ่มชั้นแบบผังห้อง
        // eager load กัน N+1 (เดิม view เรียก room_for_rent->room->contract / ->occupancy ทีละแถว)
        $results->getCollection()->load(['room_for_rent.room.contract', 'room_for_rent.occupancy']);
        $data['list_data'] = $results->appends(request()->query());
        $data['query'] = request()->query();
        $data['query']['limit'] = $limit;
        $data['list_data'] = $results;
        return view('renter/current-table', $data);
    }
    public function old_datatable(Request $request)
    {
        $results = Renter::join('room_for_rents', 'renters.id', '=', 'room_for_rents.ref_renter_id')
                            ->join('rooms', 'room_for_rents.ref_room_id', '=', 'rooms.id')
                            ->leftJoin('floors', 'rooms.ref_floor_id', '=', 'floors.id')
                            ->leftJoin('buildings', 'floors.ref_building_id', '=', 'buildings.id')
                            ->where('renters.ref_branch_id', session("branch_id"))
                            // ->whereIn('rooms.status', [0])
                            ->whereIn('room_for_rents.status', [0])
                            // เรียง ตึก → ชั้น → ห้อง เพื่อจัดกลุ่มหัว "ชั้น · ตึก" แบบผังห้อง (partials.floor-group-header)
                            ->orderBy('buildings.id')
                            ->orderBy('floors.id')
                            ->orderBy('rooms.name')
                            ->orderByDesc('room_for_rents.id')
                            ->select('renters.*', 'rooms.name as room_name', 'rooms.id as room_id', 'room_for_rents.id as room_for_rent_id', 'room_for_rents.ref_occupancy_id as occupancy_id',
                                     'buildings.id as fg_building_id', 'buildings.name as fg_building_name', 'floors.id as fg_floor_id', 'floors.name as fg_floor_name')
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
        if(@$request->search){

            if(@$request->search_type == 1){ // ชื่อ - นามสกุล
                $results = $results->whereRaw("CONCAT(renters.prefix ,' ' , renters.name, ' ', COALESCE(renters.surname, '')) LIKE ?", ["%{$request->search}%"]);
            }
            if(@$request->search_type == 2){ // เบอร์โทรศัพท์
                $results = $results->where('renters.phone','LIKE','%'.$request->search.'%');
            }
            if(@$request->search_type == 3){ // ตามห้อง
                $results = $results->WhereHas('room_for_rent.room', function ($q) use ($request) {
                    $q->where('name', 'LIKE', '%' . $request->search . '%');
                });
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
                        ->orWhereHas('room_for_rent.room', function ($q) use ($request) {
                            $q->where('name', 'LIKE', '%' . $request->search . '%');
                        })
                        ->orWhereHas('vehicle', function ($q) use ($request) {
                            $q->where('car_registration', 'LIKE', '%' . $request->search . '%');
                        });
                });
            }
            
        }
        

        $limit = 15;
        if(@$request['limit']){
            $limit = $request['limit'];
        }

        $results = $results->paginate(self::NO_PAGINATE_LIMIT, ['*'], 'page', 1); // ทั้งโปรเจ็คไม่แบ่งหน้า
        $results = $this->sortByFloorGroup($results, 'room_name'); // จัดกลุ่มชั้นแบบผังห้อง

        $data['list_data'] = $results->appends(request()->query());
        $data['query'] = request()->query();
        $data['query']['limit'] = $limit;

        $data['list_data'] = $results;
        // สัญญาของการเข้าพักครั้งนั้น ๆ (ห้ามใช้ room->contract — ห้องที่มีผู้เช่าใหม่แล้วจะได้สัญญาของผู้เช่าปัจจุบัน)
        $data['contracts'] = $this->contractsByOccupancy($results);
        
        // if(@$request->re){
        //     return $data['list_data'];
        // }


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
    private function renterExcelRow($row, $contract, $with_move_out = false)
    {
        $contract_date_text = $contract && $contract->contract_date
            ? date('d/m/Y', strtotime($contract->contract_date))
            : '-';

        $end_date_text = '-';
        if ($contract && $contract->contract_end_date) {
            $end_date_text = date('d/m/Y', strtotime($contract->contract_end_date));
        } elseif ($contract && $contract->contract_date && $contract->period) {
            // สัญญาเก่าที่ไม่มี contract_end_date → คำนวณจากระยะเวลาสัญญา
            $end_date_text = date('d/m/Y', strtotime("+{$contract->period} months", strtotime($contract->contract_date)));
        }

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
            $contract_date_text,
            $end_date_text,
            $contract->period ?? '-',
        ];

        if ($with_move_out) { // วันที่ย้ายออก = วันที่ใบย้ายออก(สรุป) — มีเฉพาะไฟล์ผู้เช่าเก่า
            $data[] = $row->move_out_date ? date('d/m/Y', strtotime($row->move_out_date)) : '-';
        }

        $data[] = $contract->remark ?? ''; // หมายเหตุ (จากสัญญาเช่า)

        return $data;
    }

    public function exportExcel($status = null)
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        // กำหนดสถานะและข้อความตาม status
        // if ($status == '0') {
        //     // ผู้เช่าเก่า
        //     $roomStatus = [0,1,2];
        //     $roomForRentStatus = [0];
        //     $titleText = 'ผู้เช่าเก่า';
        //     // return 103;
        // } else {
        //     // ผู้เช่าปัจจุบัน
        //     $roomStatus = [2];
        //     $roomForRentStatus = [1];
        //     $titleText = 'ผู้เช่าปัจจุบัน';
        //     // return 456;
        // }

        $isProject = $this->exportIsProject(); // ทั้งโครงการ → เพิ่มคอลัมน์สาขา
        $results = Renter::join('room_for_rents', 'renters.id', '=', 'room_for_rents.ref_renter_id')
                            ->join('rooms', 'room_for_rents.ref_room_id', '=', 'rooms.id')
                            ->whereIn('renters.ref_branch_id', $this->exportBranchIds()) // สาขานี้ / ทั้งโครงการ (?scope=project)
                            ->whereIn('rooms.status', [2])
                            ->whereIn('room_for_rents.status', [1])
                            ->WhereHas('room_for_rent.occupancy', function ($q) {
                                $q->where('status', 2);
                            })
                            ->select('renters.*', 'rooms.name as room_name', 'rooms.id as room_id', 'room_for_rents.id as room_for_rent_id', 'room_for_rents.ref_occupancy_id as occupancy_id')
                            ->when($isProject, fn($q) => $q->orderBy('renters.ref_branch_id', 'asc')) // ทั้งโครงการ: เรียงตามสาขาก่อน
                            ->orderBy('rooms.name', 'asc'); // เรียงตามชื่อห้อง
                            // ->whereHas('room_for_rent.room', function ($query) {
                            //     $query->whereIn('status', [1,2]);
                            // });
        if(@$request->search){

            if(@$request->search_type == 1){ // ชื่อ - นามสกุล
                $results = $results->whereRaw("CONCAT(renters.prefix ,' ' , renters.name, ' ', COALESCE(renters.surname, '')) LIKE ?", ["%{$request->search}%"]);
            }
            if(@$request->search_type == 2){ // เบอร์โทรศัพท์
                $results = $results->where('renters.phone','LIKE','%'.$request->search.'%');
            }
            if(@$request->search_type == 3){ // ตามห้อง
                $results = $results->WhereHas('room_for_rent.room', function ($q) use ($request) {
                    $q->where('name', 'LIKE', '%' . $request->search . '%');
                });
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
                        ->orWhereHas('room_for_rent.room', function ($q) use ($request) {
                            $q->where('name', 'LIKE', '%' . $request->search . '%');
                        })
                        ->orWhereHas('vehicle', function ($q) use ($request) {
                            $q->where('car_registration', 'LIKE', '%' . $request->search . '%');
                        });
                });
            }
            
        }
        $results = $results->get()->load('vehicles'); // eager load vehicles ที่ renterExcelRow ใช้ต่อแถว กัน N+1

        // สัญญาของการเข้าพักครั้งนั้น ๆ (ห้ามใช้ room->contract — จะได้สัญญาปัจจุบันของห้องเสมอ)
        $contracts = $this->contractsByOccupancy($results);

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
                                  $this->renterExcelRow($row, $contracts[$row->occupancy_id] ?? null));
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
        // แยกชื่อไฟล์ผู้เช่าปัจจุบัน/ผู้เช่าเก่า + ใส่เวลา กันเบราว์เซอร์ส่งไฟล์เดิมที่แคชไว้
        $file_path = "upload/export_excel/ข้อมูลผู้เช่าปัจจุบัน ".date('d-m-Y His').".xlsx";
        $writer->save($file_path);
        return redirect($file_path);
    }

    public function exportExcelOld($status = null) // ผู้เช่าเก่า
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        $isProject = $this->exportIsProject(); // ทั้งโครงการ → เพิ่มคอลัมน์สาขา
        $results = Renter::join('room_for_rents', 'renters.id', '=', 'room_for_rents.ref_renter_id')
                            ->join('rooms', 'room_for_rents.ref_room_id', '=', 'rooms.id')
                            ->whereIn('renters.ref_branch_id', $this->exportBranchIds()) // สาขานี้ / ทั้งโครงการ (?scope=project)
                            // ->whereIn('rooms.status', [0])
                            ->whereIn('room_for_rents.status', [0])
                            ->select('renters.*', 'rooms.name as room_name', 'rooms.id as room_id', 'room_for_rents.id as room_for_rent_id', 'room_for_rents.ref_occupancy_id as occupancy_id')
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
                            )
                            ->when($isProject, fn($q) => $q->orderBy('renters.ref_branch_id', 'asc')) // ทั้งโครงการ: เรียงตามสาขาก่อน
                            ->orderBy('rooms.name', 'asc'); // เรียงตามชื่อห้อง
        if(@$request->search){

            if(@$request->search_type == 1){ // ชื่อ - นามสกุล
                $results = $results->whereRaw("CONCAT(renters.prefix ,' ' , renters.name, ' ', COALESCE(renters.surname, '')) LIKE ?", ["%{$request->search}%"]);
            }
            if(@$request->search_type == 2){ // เบอร์โทรศัพท์
                $results = $results->where('renters.phone','LIKE','%'.$request->search.'%');
            }
            if(@$request->search_type == 3){ // ตามห้อง
                $results = $results->WhereHas('room_for_rent.room', function ($q) use ($request) {
                    $q->where('name', 'LIKE', '%' . $request->search . '%');
                });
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
                        ->orWhereHas('room_for_rent.room', function ($q) use ($request) {
                            $q->where('name', 'LIKE', '%' . $request->search . '%');
                        })
                        ->orWhereHas('vehicle', function ($q) use ($request) {
                            $q->where('car_registration', 'LIKE', '%' . $request->search . '%');
                        });
                });
            }
            
        }

        $results = $results->get()->load('vehicles'); // eager load vehicles ที่ renterExcelRow ใช้ต่อแถว กัน N+1

        // สัญญาของการเข้าพักครั้งนั้น ๆ (ห้ามใช้ room->contract — ห้องที่มีผู้เช่าใหม่แล้วจะได้สัญญาของผู้เช่าปัจจุบัน)
        $contracts = $this->contractsByOccupancy($results);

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
                                  $this->renterExcelRow($row, $contracts[$row->occupancy_id] ?? null, true));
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
        // แยกชื่อไฟล์ผู้เช่าปัจจุบัน/ผู้เช่าเก่า + ใส่เวลา กันเบราว์เซอร์ส่งไฟล์เดิมที่แคชไว้
        $file_path = "upload/export_excel/ข้อมูลผู้เช่าเก่า ".date('d-m-Y His').".xlsx";
        $writer->save($file_path);
        return redirect($file_path);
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
