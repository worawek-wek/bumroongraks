<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Controllers\LeaveController;
use App\Models\User;
use App\Models\Room;
use App\Models\Vehicle;
use App\Models\VehicleType;
use App\Models\Branch;
use App\Models\Work_shift;
use App\Models\Schedule;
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

class VehicleController extends Controller
{
    public function index(Request $request)
    {
        $data['type'] = VehicleType::get();
        $data['page_url'] = 'vehicle';

        // ห้องที่มีผู้เข้าพักอยู่ (สำหรับ modal เพิ่มยานพาหนะ) + ผู้เช่าปัจจุบันของแต่ละห้อง
        $rooms = Room::where('rooms.status', 2)
                    ->whereNotNull('rooms.ref_occupancy_id')
                    ->whereHas('floor.building', function ($query) {
                        $query->where('ref_branch_id', session("branch_id"));
                    })
                    ->orderBy('rooms.name')
                    ->get();

        // ดึงผู้เช่าของทุกห้องครั้งเดียว + eager load renter (เดิม query ทีละห้อง + ทีละผู้เช่า)
        $rfrs_by_room = $rooms->isEmpty() ? collect() : \App\Models\RoomForRents::with('renter')
                        ->whereIn('ref_occupancy_id', $rooms->pluck('ref_occupancy_id')->unique()->values())
                        ->whereIn('ref_room_id', $rooms->pluck('id'))
                        ->where('status', 1)
                        ->orderBy('id')
                        ->get()
                        ->groupBy(function ($r) { return $r->ref_room_id.'-'.$r->ref_occupancy_id; });

        $room_options = [];
        foreach ($rooms as $room) {
            $rfrs = $rfrs_by_room->get($room->id.'-'.$room->ref_occupancy_id, collect());
            $renters = [];
            foreach ($rfrs as $rfr) {
                $renter = $rfr->renter;
                if (!$renter) {
                    continue;
                }
                $renters[] = [
                    'rfr_id' => $rfr->id,
                    'name'   => trim(($renter->prefix ?? '') . ' ' . ($renter->name ?? '') . ' ' . ($renter->surname ?? '')),
                ];
            }
            if (count($renters)) {
                $room_options[] = [
                    'id'      => $room->id,
                    'name'    => $room->name,
                    'renters' => $renters,
                ];
            }
        }
        $data['room_options'] = $room_options;

        return view('vehicle/index', $data);
    }

    // เพิ่มยานพาหนะจากหน้าเมนูยานพาหนะ
    public function store(Request $request)
    {
        $request->validate([
            'ref_room_for_rent_id' => 'required|integer',
            'ref_type_id'          => 'required|integer',
            'car_registration'     => 'required|string|max:255',
        ] + self::IMAGE_RULES, self::IMAGE_MESSAGES);

        $rfr = \App\Models\RoomForRents::where('id', $request->ref_room_for_rent_id)
                    ->where('status', 1)
                    ->first();
        $room = $rfr ? Room::find($rfr->ref_room_id) : null;

        if (!$rfr || !$room || $room->ref_occupancy_id != $rfr->ref_occupancy_id
            || optional(optional($room->floor)->building)->ref_branch_id != session("branch_id")) {
            return response()->json(['status' => false, 'message' => 'ไม่พบผู้เช่าปัจจุบันของห้องนี้'], 422);
        }

        try {
            $vehi = new Vehicle();
            $vehi->ref_renter_id = $rfr->ref_renter_id;
            $vehi->ref_room_for_rent_id = $rfr->id;
            $vehi->ref_room_id = $room->id;
            $vehi->ref_type_id = $request->ref_type_id;
            $vehi->car_registration = trim($request->car_registration);
            $vehi->detail = $request->detail ?? '';
            $vehi->remark = ($request->remark ?? '') !== '' ? $request->remark : '-';
            $moves = [];
            if (Vehicle::hasImagesColumn() && $request->hasFile('images')) {
                $moves = $this->imageNames($request->file('images'));
                $vehi->setImageNames(array_column($moves, 1));
            }
            $vehi->save();
            foreach ($moves as [$file, $name]) $file->move(Vehicle::IMAGE_DIR, $name);

            DB::commit();
            return response()->json(['status' => true]);
        } catch (\Illuminate\Database\QueryException $err) {
            DB::rollBack();
            return response()->json(['status' => false, 'message' => 'บันทึกไม่สำเร็จ'], 500);
        }
    }
    // ===== รูปภาพรถ =====
    const IMAGE_RULES = [
        'images'   => 'nullable|array|max:'.Vehicle::MAX_IMAGES,
        'images.*' => 'image|mimes:jpeg,png,jpg,gif,webp|max:4096',
    ];
    const IMAGE_MESSAGES = [
        'images.max'       => 'แนบรูปได้ไม่เกิน '.Vehicle::MAX_IMAGES.' รูป',
        'images.*.image'   => 'ไฟล์ที่เลือกต้องเป็นรูปภาพเท่านั้น',
        'images.*.mimes'   => 'รูปภาพต้องเป็นไฟล์ประเภท: jpeg, png, jpg, gif หรือ webp',
        'images.*.max'     => 'รูปภาพต้องมีขนาดไม่เกิน 4MB ต่อรูป',
    ];

    private function imageNames($files): array
    {
        $out = [];
        foreach (array_values(array_filter(is_array($files) ? $files : [$files])) as $i => $file) {
            $out[] = [$file, 'vehicle_'.date('YmdHis').'_'.rand(1000, 9999).'_'.($i + 1).'.'.strtolower($file->getClientOriginalExtension())];
        }
        return $out;
    }

    // รถของสาขาปัจจุบันเท่านั้น
    private function findVehicle($id): Vehicle
    {
        $vehi = Vehicle::with('room.floor.building')->find($id);
        abort_unless($vehi && optional(optional(optional($vehi->room)->floor)->building)->ref_branch_id == session('branch_id'), 404, 'ไม่พบข้อมูลยานพาหนะ');
        abort_unless(Vehicle::hasImagesColumn(), 422, 'ยังไม่ได้เพิ่มคอลัมน์รูปภาพ (database/sql/vehicle_images.sql)');
        return $vehi;
    }

    public function images($id)
    {
        $vehi = $this->findVehicle($id);
        return response()->json([
            'id' => $vehi->id,
            'car_registration' => $vehi->car_registration,
            'images' => array_map(fn ($f) => ['name' => $f, 'url' => url(Vehicle::IMAGE_DIR.$f)], $vehi->image_list),
            'max' => Vehicle::MAX_IMAGES,
        ]);
    }

    // เพิ่มรูป (ต่อท้ายรูปเดิม)
    public function images_upload(Request $request, $id)
    {
        $vehi = $this->findVehicle($id);
        $request->validate(['images' => 'required|'.self::IMAGE_RULES['images'], 'images.*' => self::IMAGE_RULES['images.*']], self::IMAGE_MESSAGES + ['images.required' => 'กรุณาเลือกรูปภาพ']);
        $current = $vehi->image_list;
        $moves = $this->imageNames($request->file('images'));
        if (count($current) + count($moves) > Vehicle::MAX_IMAGES) {
            return response()->json(['message' => 'รถ 1 คันมีรูปได้ไม่เกิน '.Vehicle::MAX_IMAGES.' รูป (มีอยู่แล้ว '.count($current).' รูป)'], 422);
        }
        try {
            $vehi->setImageNames(array_merge($current, array_column($moves, 1)));
            $vehi->save();
            foreach ($moves as [$file, $name]) $file->move(Vehicle::IMAGE_DIR, $name);
            DB::commit();
            return $this->images($id);
        } catch (\Throwable $err) {
            DB::rollBack();
            report($err);
            return response()->json(['message' => 'บันทึกไม่สำเร็จ'], 500);
        }
    }

    // ลบรูป 1 รูป
    public function images_delete(Request $request, $id)
    {
        $vehi = $this->findVehicle($id);
        $name = (string) $request->name;
        $current = $vehi->image_list;
        if (!in_array($name, $current, true)) {
            return response()->json(['message' => 'ไม่พบรูปนี้'], 404);
        }
        try {
            $vehi->setImageNames(array_values(array_diff($current, [$name])));
            $vehi->save();
            DB::commit();
            @unlink(public_path(Vehicle::IMAGE_DIR.$name));
            return $this->images($id);
        } catch (\Throwable $err) {
            DB::rollBack();
            report($err);
            return response()->json(['message' => 'ลบไม่สำเร็จ'], 500);
        }
    }

    public function current_datatable(Request $request)
    {
        $results = Vehicle::orderBy('vehicles.id','DESC')
                            ->join('vehicle_types', 'vehicles.ref_type_id', '=', 'vehicle_types.id')
                            ->whereHas('renter.room_for_rent.room.floor.building', function ($query) {
                                $query->where('ref_branch_id', session("branch_id"));
                            })
                            ->whereHas('room_for_rent.room', function ($query) {
                                $query->whereIn('rooms.status', [2]);
                            })
                            ->whereHas('room_for_rent', function ($query) {
                                $query->whereIn('status', [1]);
                            })
                            ->select('vehicles.*','vehicle_types.name');

        if (@$request->car_registration) {
            $results = $results->where('vehicles.car_registration', 'LIKE', '%' . $request->car_registration . '%');
        }
        if (@$request->room) {
            $results = $results->whereHas('renter.room_for_rent.room', function ($query) use ($request) {
                                $query->where('name', 'LIKE', '%' . $request->room . '%');
                                // $query->whereIn('status', [2]);
                            });
        }
        if (@$request->ref_type_id != "all") {
            $results = $results->where('vehicles.ref_type_id', $request->ref_type_id);
        }

        $limit = $request['limit'] ?? 15;
        $results = $results->paginate(self::NO_PAGINATE_LIMIT, ['*'], 'page', 1); // ทั้งโปรเจ็คไม่แบ่งหน้า
        // เรียง ชั้น → ตึก → ห้อง (จัดกลุ่มชั้นแบบผังห้อง) ; ห้องเดียวกันคงลำดับเดิม (ล่าสุดก่อน)
        $results->getCollection()->load('room_for_rent.room.floor')->each(function ($row) {
            $fgRoom = optional($row->room_for_rent)->room;
            $row->fg_floor_name = optional(optional($fgRoom)->floor)->name;
            $row->fg_building_id = optional(optional($fgRoom)->floor)->ref_building_id;
            $row->fg_room_name = optional($fgRoom)->name;
        });
        $results = $this->sortByFloorGroup($results, 'fg_room_name');


        $data['list_data'] = $results->appends(request()->query());
        $data['query'] = request()->query();
        $data['query']['limit'] = $limit;

        $data['list_data'] = $results;
        
        if(@$request->re){
            return $data['list_data'];
        }


        $results->getCollection()->load(['renter', 'type']); // eager load ที่ view ใช้ต่อแถว กัน N+1 (หลัง re=1 เพื่อให้ JSON เหมือนเดิม)
        return view('vehicle/current-table', $data);
    }
    public function old_datatable(Request $request)
    {
        $results = Vehicle::orderBy('vehicles.id','DESC')
                            ->join('vehicle_types', 'vehicles.ref_type_id', '=', 'vehicle_types.id')
                            ->whereHas('renter.room_for_rent.room.floor.building', function ($query) {
                                $query->where('ref_branch_id', session("branch_id"));
                            })
                            ->whereHas('room_for_rent', function ($query) {
                                $query->whereIn('status', [0]);
                                // $query->whereIn('status', [2]);
                            });
                            // ->whereHas('renter.room_for_rent.room', function ($query) {
                            //     $query->whereIn('rooms.status', [0]);
                            // });
        // join vehicle_types แล้วไม่ select → id ของแถวกลายเป็น id ประเภทรถ (ปุ่มรูปภาพจะชี้ผิดคัน)
        $results = $results->select('vehicles.*', 'vehicle_types.name');

        if (@$request->car_registration) {
            $results = $results->where('vehicles.car_registration', 'LIKE', '%' . $request->car_registration . '%');
        }
        if (@$request->room) {
            $results = $results->where('rooms.name', 'LIKE', '%' . $request->room . '%');
        }
        if (@$request->ref_type_id != "all") {
            $results = $results->where('vehicles.ref_type_id', $request->ref_type_id);
        }

        $limit = $request['limit'] ?? 15;
        $results = $results->paginate(self::NO_PAGINATE_LIMIT, ['*'], 'page', 1); // ทั้งโปรเจ็คไม่แบ่งหน้า
        // เรียง ชั้น → ตึก → ห้อง (จัดกลุ่มชั้นแบบผังห้อง) ; ห้องเดียวกันคงลำดับเดิม (ล่าสุดก่อน)
        $results->getCollection()->load('room_for_rent.room.floor')->each(function ($row) {
            $fgRoom = optional($row->room_for_rent)->room;
            $row->fg_floor_name = optional(optional($fgRoom)->floor)->name;
            $row->fg_building_id = optional(optional($fgRoom)->floor)->ref_building_id;
            $row->fg_room_name = optional($fgRoom)->name;
        });
        $results = $this->sortByFloorGroup($results, 'fg_room_name');

        $data['list_data'] = $results->appends(request()->query());
        $data['query'] = request()->query();
        $data['query']['limit'] = $limit;

        $data['list_data'] = $results;
        
        if(@$request->re){
            return $data['list_data'];
        }

        $results->getCollection()->load(['renter', 'type']); // eager load ที่ view ใช้ต่อแถว กัน N+1 (หลัง re=1 เพื่อให้ JSON เหมือนเดิม)
        return view('vehicle/old-table', $data);
    }
    public function current_export_excel(Request $request)
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $branch = Branch::find(session("branch_id"));
        $isProject = $this->exportIsProject(); // ทั้งโครงการ → เพิ่มคอลัมน์สาขา
        $branchIds = $this->exportBranchIds(); // สาขานี้ / ทั้งโครงการ (?scope=project)
        $scopeName = $isProject ? $this->exportScopeName() : $branch->name; // ชื่อไฟล์

        $results = Vehicle::orderBy('vehicles.id','DESC')
                            ->join('vehicle_types', 'vehicles.ref_type_id', '=', 'vehicle_types.id')
                            ->whereHas('renter.room_for_rent.room.floor.building', function ($query) use ($branchIds) {
                                $query->whereIn('ref_branch_id', $branchIds);
                            })
                            ->whereHas('room_for_rent.room', function ($query) {
                                $query->whereIn('rooms.status', [2]);
                            })
                            ->whereHas('room_for_rent', function ($query) {
                                $query->whereIn('status', [1]);
                            })
                            ->select('vehicles.*','vehicle_types.name');

        if (@$request->car_registration) {
            $results = $results->where('vehicles.car_registration', 'LIKE', '%' . $request->car_registration . '%');
        }
        if (@$request->room) {
            $results = $results->whereHas('renter.room_for_rent.room', function ($query) use ($request) {
                                $query->where('name', 'LIKE', '%' . $request->room . '%');
                                // $query->whereIn('status', [2]);
                            });
        }
        if (@$request->ref_type_id != "all") {
            $results = $results->where('vehicles.ref_type_id', $request->ref_type_id);
        }
        $results = $results->get()->load(['room.room_for_rent_s.renter.vehicles.room_for_rent.room', 'type']); // eager load กัน N+1 (เดิมยิง query ซ้อนหลายชั้นทีละแถว)
        // สาขาของห้อง (ทั้งโครงการเท่านั้น) — ใช้เติมคอลัมน์สาขา + เรียงตามสาขา (sortBy คงลำดับเดิมภายในสาขา)
        $vehicleBranchId = fn($v) => optional(optional(optional($v->room)->floor)->building)->ref_branch_id;
        if ($isProject) {
            $results->load('room.floor.building');
            $results = $results->sortBy($vehicleBranchId)->values();
        }
        // หัวตาราง
        $sheet->fromArray([
            [ 'ข้อมูลยานพาหนะ ' . ($isProject ? $this->exportScopeName() : session('branch_name')) ], // แถวแรก เป็นชื่อสาขา
            [], // แถวว่าง
            array_merge($isProject ? ["สาขา"] : [], [ "วันที่เพิ่มข้อมูล", "เลขห้อง", "ผู้เช่า", "ประเภทรถ", "ทะเบียนรถ", "รายละเอียดรถ", "หมายเหตุ" ]) // แถวหัวคอลัมน์
        ], null, 'A1');

        $rowNum = 4; // เริ่มเขียนข้อมูลแถวที่ 4

        $room_id = null;
        foreach ($results as $room) {
            // return $room;
            // return $room;
            if($room->ref_renter_id == $room_id){
                continue;
            }
            foreach ($room->room->room_for_rent_s as $rentData) {
                if($rentData->status == 0){
                    continue;
                }
                $renter = $rentData->renter;
                $renterName = $renter->prefix . ' ' . $renter->name . ' ' . $renter->surname;
                $vehicles = $renter->vehicles ?? [];

                $branchCol = $isProject ? [$this->exportBranchName($vehicleBranchId($room))] : []; // คอลัมน์สาขา (ทั้งโครงการ)
                if (!empty($vehicles)) {
                    foreach ($vehicles as $vehicle) {
                        $sheet->fromArray(array_merge($branchCol, [
                            $rentData->created_at->format('d/m/Y'), // วันที่เพิ่มข้อมูล
                            $vehicle->room_for_rent->room->name,                             // เลขห้อง
                            $renterName,                             // ผู้เช่า
                            $room->type->name,                   // ประเภทรถ
                            (string) " $vehicle->car_registration",             // ทะเบียนรถ
                            (string) $vehicle->detail,                        // รายละเอียดรถ
                            $vehicle->remark                         // หมายเหตุ
                        ]), null, 'A' . $rowNum);
                        $rowNum++;
                    }
                } else {
                    // ถ้าไม่มีรถ
                    $sheet->fromArray(array_merge($branchCol, [
                        $rentData->created_at->format('Y-m-d'),
                        $room->name,
                        $renterName,
                        '',
                        '',
                        '',
                        ''
                    ]), null, 'A' . $rowNum);
                    $rowNum++;
                }
            }
            $room_id = $room->ref_renter_id;
        }

        // บันทึกไฟล์
        \App\Support\ExcelAlign::apply($spreadsheet); // ข้อความชิดซ้าย ตัวเลขชิดขวา
        $writer = new WriterXlsx($spreadsheet);
        $writer->save("upload/export_excel/ข้อมูลยานพาหนะ-$scopeName".date('m-Y', strtotime('-1 month')).".xlsx");
        return redirect("upload/export_excel/ข้อมูลยานพาหนะ-$scopeName".date('m-Y', strtotime('-1 month')).".xlsx");
        // ตัวอย่างข้อมูล
        
        return $results = Room::whereIn('status', [2])
                        ->whereHas('room_for_rent_s.renter.vehicles')->with('room_for_rent_s.renter.vehicles')->orderBy('id', 'DESC')
                        ->whereHas('floor.building', function ($query) {
                            $query->where('ref_branch_id', session("branch_id"));
                        })
                        ->get();

        $branch = Branch::find(session("branch_id"));

        $data = 
        [
            [
                'ข้อมูลยานพาหนะ '.$branch->name
            ],
            [

            ],
            [
                "วันที่เพิ่มข้อมูล",
                "เลขห้อง",
                "ผู้เช่า",
                "ประเภทรถ",
                "ทะเบียนรถ",
                "รายละเอียดรถ",
                "หมายเหตุ"
            ]
        ];
        // return $data;
        foreach($results as $row){
            $data[] = [
                        date('d/m/Y',strtotime($row->created_at)),
                        $row->room_for_rent->room->name,
                        $row->renter->prefix.' '.$row->renter->name.' '.$row->renter->surname,
                        $row->type->name,
                        $row->car_registration,
                        $row->detail,
                        $row->remark
                        
            ];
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
        $writer->save("upload/export_excel/ข้อมูลยานพาหนะ-$branch->name".date('m-Y', strtotime('-1 month')).".xlsx");
        return redirect("upload/export_excel/ข้อมูลยานพาหนะ-$branch->name".date('m-Y', strtotime('-1 month')).".xlsx");
    }
    public function old_export_excel(Request $request)
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        // ตัวอย่างข้อมูล
        $isProject = $this->exportIsProject(); // ทั้งโครงการ → เพิ่มคอลัมน์สาขา
        $branchIds = $this->exportBranchIds(); // สาขานี้ / ทั้งโครงการ (?scope=project)

        $results = Vehicle::orderBy('vehicles.id','DESC')
                            ->join('vehicle_types', 'vehicles.ref_type_id', '=', 'vehicle_types.id')
                            ->whereHas('renter.room_for_rent.room.floor.building', function ($query) use ($branchIds) {
                                $query->whereIn('ref_branch_id', $branchIds);
                            })
                            ->whereHas('room_for_rent', function ($query) {
                                $query->whereIn('status', [0]);
                                // $query->whereIn('status', [2]);
                            });
                            // ->whereHas('renter.room_for_rent.room', function ($query) {
                            //     $query->whereIn('rooms.status', [0]);
                            // });

        if (@$request->car_registration) {
            $results = $results->where('vehicles.car_registration', 'LIKE', '%' . $request->car_registration . '%');
        }
        if (@$request->room) {
            $results = $results->where('rooms.name', 'LIKE', '%' . $request->room . '%');
        }
        if (@$request->ref_type_id != "all") {
            $results = $results->where('vehicles.ref_type_id', $request->ref_type_id);
        }

        $results = $results->get()->load(['room_for_rent.room', 'renter', 'type']); // eager load กัน N+1

        // สาขาของห้อง (ทั้งโครงการเท่านั้น) — ใช้เติมคอลัมน์สาขา + เรียงตามสาขา (sortBy คงลำดับเดิมภายในสาขา)
        $vehicleBranchId = fn($v) => optional(optional(optional(optional($v->room_for_rent)->room)->floor)->building)->ref_branch_id;
        if ($isProject) {
            $results->load('room_for_rent.room.floor.building');
            $results = $results->sortBy($vehicleBranchId)->values();
        }

        $branch = Branch::find(session("branch_id"));
        $scopeName = $isProject ? $this->exportScopeName() : $branch->name; // หัวรายงาน/ชื่อไฟล์

        $data =
        [
            [
                'ข้อมูลยานพาหนะ '.$scopeName
            ],
            [

            ],
            array_merge($isProject ? ["สาขา"] : [], [
                "วันที่เพิ่มข้อมูล",
                "เลขห้อง",
                "ผู้เช่า",
                "ประเภทรถ",
                "ทะเบียนรถ",
                "รายละเอียดรถ",
                "หมายเหตุ"
            ])
        ];
        // return $data;
        foreach($results as $row){
            $data[] = array_merge($isProject ? [$this->exportBranchName($vehicleBranchId($row))] : [], [
                        date('d/m/Y',strtotime($row->created_at)),
                        $row->room_for_rent->room->name,
                        $row->renter->prefix.' '.$row->renter->name.' '.$row->renter->surname,
                        $row->type->name,
                        $row->car_registration,
                        $row->detail,
                        $row->remark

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
        $writer->save("upload/export_excel/ข้อมูลยานพาหนะ-$scopeName".date('m-Y', strtotime('-1 month')).".xlsx");
        return redirect("upload/export_excel/ข้อมูลยานพาหนะ-$scopeName".date('m-Y', strtotime('-1 month')).".xlsx");
    }
}
