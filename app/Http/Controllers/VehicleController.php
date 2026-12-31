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

    // query ยานพาหนะ ใช้ร่วมกันระหว่างหน้าจอ (datatable) และ Excel → แถว/ตัวกรองเดียวกันเสมอ
    //   $old = false ผู้เช่าปัจจุบัน / true ผู้เช่าเก่า ; $branchIds = สาขา (หน้าจอ = สาขาปัจจุบัน, Excel = exportBranchIds)
    //   ตัวกรองห้อง = ห้องของรถคันนั้น (room_for_rent ของรถ) — เดิมหน้าผู้เช่าเก่าใช้ rooms.name ที่ไม่ได้ join → SQL error
    private function vehicleQuery(Request $request, bool $old, array $branchIds)
    {
        $results = Vehicle::orderBy('vehicles.id','DESC')
                            ->join('vehicle_types', 'vehicles.ref_type_id', '=', 'vehicle_types.id')
                            ->whereHas('renter.room_for_rent.room.floor.building', function ($query) use ($branchIds) {
                                $query->whereIn('ref_branch_id', $branchIds);
                            })
                            // join vehicle_types แล้วต้อง select vehicles.* → id / created_at เป็นของรถ (ไม่ใช่ของประเภทรถ)
                            ->select('vehicles.*', 'vehicle_types.name');
        if ($old) {
            $results->whereHas('room_for_rent', function ($query) {
                $query->whereIn('status', [0]);
            });
        } else {
            $results->whereHas('room_for_rent.room', function ($query) {
                        $query->whereIn('rooms.status', [2]);
                    })
                    ->whereHas('room_for_rent', function ($query) {
                        $query->whereIn('status', [1]);
                    });
        }

        if (@$request->car_registration) {
            $results = $results->where('vehicles.car_registration', 'LIKE', '%' . $request->car_registration . '%');
        }
        if (@$request->room) {
            $results = $results->whereHas('room_for_rent.room', function ($query) use ($request) {
                                $query->where('rooms.name', 'LIKE', '%' . $request->room . '%');
                            });
        }
        if ($request->filled('ref_type_id') && $request->ref_type_id != "all") {
            $results = $results->where('vehicles.ref_type_id', $request->ref_type_id);
        }
        return $results;
    }

    // เรียง ชั้น → ตึก → ห้อง (จัดกลุ่มชั้นแบบผังห้อง) ; ห้องเดียวกันคงลำดับเดิม (ล่าสุดก่อน)
    private function vehicleFloorGroupFields($items)
    {
        $items->load('room_for_rent.room.floor.building')->each(function ($row) {
            $fgRoom = optional($row->room_for_rent)->room;
            $row->fg_floor_name = optional(optional($fgRoom)->floor)->name;
            $row->fg_building_id = optional(optional($fgRoom)->floor)->ref_building_id;
            $row->fg_room_name = optional($fgRoom)->name;
            $row->fg_branch_id = optional(optional(optional($fgRoom)->floor)->building)->ref_branch_id;
        });
    }

    public function current_datatable(Request $request)
    {
        return $this->vehicleDatatable($request, false);
    }
    public function old_datatable(Request $request)
    {
        return $this->vehicleDatatable($request, true);
    }
    private function vehicleDatatable(Request $request, bool $old)
    {
        $results = $this->vehicleQuery($request, $old, [(int) session("branch_id")]);

        $limit = $request['limit'] ?? 15;
        $results = $results->paginate(self::NO_PAGINATE_LIMIT, ['*'], 'page', 1); // ทั้งโปรเจ็คไม่แบ่งหน้า
        $this->vehicleFloorGroupFields($results->getCollection());
        $results = $this->sortByFloorGroup($results, 'fg_room_name');

        $data['list_data'] = $results->appends(request()->query());
        $data['query'] = request()->query();
        $data['query']['limit'] = $limit;

        $data['list_data'] = $results;

        if(@$request->re){
            return $data['list_data'];
        }

        $results->getCollection()->load(['renter', 'type']); // eager load ที่ view ใช้ต่อแถว กัน N+1 (หลัง re=1 เพื่อให้ JSON เหมือนเดิม)
        return view($old ? 'vehicle/old-table' : 'vehicle/current-table', $data);
    }

    // Excel ยานพาหนะ — 1 แถวต่อรถ 1 คัน เหมือนตารางบนหน้าจอ (วันที่เพิ่มข้อมูล = วันที่เพิ่มรถคันนั้น, ประเภทรถของคันนั้น)
    private function vehicleExportExcel(Request $request, bool $old)
    {
        $isProject = $this->exportIsProject(); // ทั้งโครงการ → เพิ่มคอลัมน์สาขา
        $branchIds = $this->exportBranchIds(); // สาขานี้ / ทั้งโครงการ (?scope=project)
        $scopeName = $isProject ? $this->exportScopeName() : trim((string) optional(Branch::find(session("branch_id")))->name); // หัวรายงาน/ชื่อไฟล์

        $rows = $this->vehicleQuery($request, $old, $branchIds)->get();
        $this->vehicleFloorGroupFields($rows);
        $rows->load(['renter', 'type']);
        $results = $this->sortByFloorGroup($rows, 'fg_room_name'); // ลำดับเดียวกับหน้าจอ
        if ($isProject) { // ทั้งโครงการ: เรียงตามสาขาก่อน (sortBy คงลำดับเดิมภายในสาขา ; ไม่รู้สาขาไว้ท้ายสุด)
            $order = array_flip($branchIds);
            $results = $results->sortBy(fn ($r) => $order[(int) $r->fg_branch_id] ?? PHP_INT_MAX)->values();
        }

        $data =
        [
            [ 'ข้อมูลยานพาหนะ'.($old ? 'ผู้เช่าเก่า ' : ' ').$scopeName ],
            [ ],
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
        foreach($results as $row){
            $data[] = array_merge($isProject ? [$this->exportBranchName($row->fg_branch_id)] : [], [
                        date('d/m/Y',strtotime($row->created_at)),
                        $row->room_for_rent->room->name ?? '-',
                        trim(($row->renter->prefix ?? '').' '.($row->renter->name ?? '').' '.($row->renter->surname ?? '')),
                        (string) optional($row->type)->name,
                        (string) $row->car_registration,
                        (string) $row->detail,
                        (string) $row->remark,
            ]);
        }

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray($data);
        // ทะเบียนรถเป็นข้อความเสมอ (ทะเบียนที่เป็นตัวเลขล้วน เช่น 111 ไม่ให้กลายเป็นตัวเลข)
        $plateCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($isProject ? 6 : 5);
        foreach (array_values($results->all()) as $i => $row) {
            $sheet->setCellValueExplicit($plateCol.($i + 4), (string) $row->car_registration, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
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

        \App\Support\ExcelAlign::apply($spreadsheet); // ข้อความชิดซ้าย ตัวเลขชิดขวา
        $writer = new WriterXlsx($spreadsheet);
        // ใส่วันเวลาในชื่อไฟล์ กันเบราว์เซอร์ส่งไฟล์เดิมที่แคชไว้
        $file = "upload/export_excel/ข้อมูลยานพาหนะ".($old ? 'ผู้เช่าเก่า' : '')."-$scopeName ".date('d-m-Y His').".xlsx";
        $writer->save($file);
        return redirect($file);
    }
    public function current_export_excel(Request $request)
    {
        return $this->vehicleExportExcel($request, false);
    }
    public function old_export_excel(Request $request)
    {
        return $this->vehicleExportExcel($request, true);
    }
}
