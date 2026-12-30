<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Controllers\LeaveController;
use App\Models\User;
use App\Models\Room;
use App\Models\Branch;
use App\Models\Building;
use App\Models\Contract;
use App\Models\Floor;
use App\Models\Leave;
use App\Models\Meter;
use App\Models\News;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as WriterXlsx;
use Carbon\Carbon;

DB::beginTransaction();

class MeterController extends Controller
{
    public function index(Request $request)
    {
        
        // DB::table('rooms')
        //     ->where('name', 'like', '1%')
        //     ->whereIn('ref_floor_id', [95,96,97,98,99,100,101,102,103])
        //     ->update([
        //         'name' => DB::raw('CONCAT("A", SUBSTRING(name, 2))')
        //     ]);
        // DB::table('rooms')
        //     ->where('name', 'like', '2%')
        //     ->whereIn('ref_floor_id', [95,96,97,98,99,100,101,102,103])
        //     ->update([
        //         'name' => DB::raw('CONCAT("B", SUBSTRING(name, 2))')
        //     ]);
        //     DB::commit();
            // return 1;
        // $response = Http::get('http://100.74.37.42:7953/getRealTimeData.aspx'); // ตำหรุ
        // $response = Http::get('http://100.111.169.37:7953/getRealTimeData.aspx'); // บางปลา
        // $response = Http::get('http://100.79.137.14:7953/getRealTimeData.aspx'); // แพรกษา

        // $response = Http::post('http://kittinakornplace.com/api/update_meter', [$electricity]);
        
        // // ตรวจสอบผลลัพธ์จาก API response
        // if ($response->successful()) {
        //     return $data = $response->json(); // ถ้าผลลัพธ์เป็น JSON
        //     // หรือ $response->body() ถ้าอยากได้เป็น text
        // } else {
        //     // ถ้าการส่ง request ล้มเหลว
        //     return $response->status(); // แสดง status code
        // }
        
        // // ตัดอันที่ซ้ำออก
        // Meter::selectRaw('MIN(id) as id, ref_room_id, month, year')
        //             ->groupBy('ref_room_id', 'month', 'year')
        //             ->get()
        //             ->each(function ($ro) {
        //                 Meter::where('ref_room_id', $ro->ref_room_id)
        //                     ->where('month', $ro->month)
        //                     ->where('year', $ro->year)
        //                     ->where('id', '!=', $ro->id)
        //             ->delete();
        // });
        // DB::commit();
        // return 123;
        // // ตัดอันที่ซ้ำออก
        
        $branch = Branch::get();

        // /////////////////////////////////
        // foreach($branch as $bra){

        //     $room = Room::whereHas('floor.building', function ($query) use ($bra) {
        //                             $query->where('ref_branch_id', $bra['id']);
        //                         })->get();
        //     foreach($room as $ro){
        //         $check = Meter::where('ref_room_id', $ro->id)->where('month', date('m'))->where('year', date('Y'))->first();
        //         if (!$check) {
        //             $lastMonth = date('m', strtotime('-1 month'));
        //             $lastYear  = date('Y', strtotime('-1 month'));

        //             $check = Meter::where('ref_room_id', $ro->id)
        //                             ->where('month', $lastMonth)
        //                             ->where('year', $lastYear)
        //                             ->first();
               
        //             $meter = new Meter; 					
        //             $meter->water_unit  =  $check->water_unit;
        //             $meter->ref_room_id  =  $ro->id;
        //             $meter->month  =  date('m');
        //             $meter->year  =  date('Y');
        //             $meter->electricity_unit  =  $check->electricity_unit;
        //             $meter->save();
        //         }
        //     }
        //     // break;
        // }
        DB::commit();
        // // 100.74.37.42
        
        // $meter = [
        //     ["A101",	"1232"],["A102",	"539"],["A103",	"1005"],["ห้องแม่บ้าน/รปภ",	"1233"],["ห้องแม่บ้าน/รปภ",	"2076"],
        //     ["A106",	"0"],["A107",	"0"],["A108",	"0"],["ORANGE ทดสอบเท่านั้น",	"0"],["A201",	"560"],["A202",	"695"],
        //     ["A203",	"849"],["A204",	"786"],["A205",	"351"],["A206",	"795"],["A207",	"418"],["A208",	"1175"],["A209",	"1305"],
        //     ["A210",	"2772"],["A211",	"578"],["A212",	"1283"],["A213",	"917"],["A214",	"769"],["A215",	"622"],["A301",	"623"],
        //     ["A302",	"740"],["A303",	"684"],["A304",	"577"],["A305",	"543"],["A306",	"369"],["A307",	"716"],["A308",	"1067"],
        //     ["A309",	"509"],["A310",	"659"],["A311",	"664"],["A312",	"815"],["A313",	"877"],["A314",	"563"],["A315",	"509"],
        //     ["A401",	"478"],["A402",	"748"],["A403",	"347"],["A404",	"656"],["A405",	"1037"],["A406",	"615"],["A407",	"821"],
        //     ["A408",	"0"],["A409",	"745"],["A410",	"662"],["A411",	"1273"],["A412",	"764"],["A413",	"1214"],["A414",	"796"],
        //     ["A415",	"507"],["A501",	"631"],["A502",	"467"],["A503",	"929"],["A504",	"282"],["A505",	"379"],["A506",	"657"],["A507",	"259"],
        //     ["A508",	"739"],["A509",	"624"],["A510",	"753"],["A511",	"646"],["A512",	"687"],["A513",	"525"],["A514",	"875"],["A515",	"468"],
        //     ["A601",	"193"],["A602",	"617"],["A603",	"438"],["A604",	"400"],["A605",	"391"],["A606",	"380"],["A607",	"508"],["A608",	"533"],
        //     ["A609",	"548"],["A610",	"1343"],["A611",	"690"],["A612",	"791"],["A613",	"545"],["A614",	"484"],["A615",	"830"],["A701",	"1004"],
        //     ["A702",	"0"],["A703",	"0"],["A704",	"401"],["A705",	"0"],["A706",	"363"],["A707",	"0"],["A708",	"401"],["A709",	"391"],
        //     ["A710",	"620"],["A711",	"565"],["A712",	"631"],["A713",	"623"],["A714",	"449"],["A715",	"780"],["A801",	"265"],["A802",	"675"],
        //     ["A803",	"0"],["A804",	"121"],["A805",	"0"],["A806",	"0"],["A807",	"92"],["A808",	"293"],["A809",	"1283"],["A810",	"306"],
        //     ["A811",	"135"],["A812",	"598"],["A813",	"564"],["A814",	"427"],["A815",	"477"],["B101",	"3488"],["B102",	"193"],["B103",	"117"],
        //     ["ฟิตเนส",	"0"],["B105",	"0"],["ออฟฟิศ",	"0"],["B107",	"0"],["B108",	"860"],["B201",	"1524"],["B202",	"376"],["B203",	"631"],
        //     ["B204",	"368"],["B205",	"856"],["B206",	"899"],["B207",	"875"],["B208",	"431"],["B209",	"508"],["B210",	"776"],["B211",	"557"],
        //     ["B212",	"451"],["B213",	"742"],["B214",	"704"],["B215",	"662"],["B301",	"994"],["B302",	"464"],["B303",	"846"],["B304",	"521"],
        //     ["B305",	"451"],["B306",	"452"],["B307",	"836"],["B308",	"0"],["B309",	"545"],["B310",	"593"],["B311",	"0"],["B312",	"1052"],
        //     ["B313",	"691"],["B314",	"788"],["B315",	"0"],["B401",	"572"],["B402",	"539"],["B403",	"444"],["B404",	"389"],["B405",	"529"],
        //     ["B406",	"582"],["B407",	"527"],["B408",	"501"],["B409",	"524"],["B410",	"505"],["B411",	"625"],["B412",	"538"],["B413",	"451"],
        //     ["B414",	"589"],["B415",	"620"],["B501",	"453"],["B502",	"645"],["B503",	"320"],["B504",	"569"],["B505",	"7"],["B506",	"699"],
        //     ["B507",	"444"],["B508",	"442"],["B509",	"480"],["B510",	"772"],["B511",	"321"],["B512",	"434"],["B513",	"594"],["B514",	"290"],
        //     ["B515",	"27"],["B601",	"271"],["B602",	"731"],["B603",	"631"],["B604",	"729"],["B605",	"441"],["B606",	"309"],["B607",	"543"],
        //     ["B608",	"806"],["B609",	"288"],["B610",	"589"],["B611",	"491"],["B612",	"615"],["B613",	"386"],["B614",	"846"],["B615",	"613"],
        //     ["B701",	"530"],["B702",	"221"],["B703",	"0"],["B704",	"28"],["B705",	"0"],["B706",	"284"],["B707",	"0"],["B708",	"507"],
        //     ["B709",	"634"],["B710",	"477"],["B711",	"0"],["ห้องพี่หมิว",	"1064"],["B713",	"1047"],["B714",	"877"],["B715",	"438"],["B801",	"474"],
        //     ["B802",	"124"],["B803",	"0"],["B804",	"321"],["B805",	"0"],["B806",	"369"],["B807",	"301"],["B808",	"494"],["B809",	"0"],
        //     ["B810",	"466"],["B811",	"464"],["B812",	"314"],["B813",	"626"],["B814",	"354"],["B815",	"1428"]
        // ];
        
        // $meter_array = [];
        // foreach($meter as $me){
        //     $room = Room::whereHas('floor.building', function ($query) {
        //             $query->where('ref_branch_id', session("branch_id"));
        //         })
        //         ->leftJoin('meters', 'meters.ref_room_id', '=', 'rooms.id')
        //         ->where('rooms.name', $me[0])
        //         ->where('meters.month', "5")
        //         ->where('meters.year', "2025")
        //         ->select('meters.id as meter_id')
        //         ->first();
        //         if(!$room){
        //             continue;
        //         }
        //         $meter_array[] = [
        //                 "id" => $room->meter_id,
        //                 "value" => $me[1]
        //         ];
        // }
        // // return ;
        // $meter = new Request([
        //     "meter" => $meter_array
        // ]);
        // // return $meter;

        // $this->water_unit_update($meter);

        $data['page_url'] = 'meter';
        $data['buildings'] = Building::where('ref_branch_id', session("branch_id"))->get();
        $data['floors'] = Floor::get();
        // ตัวเลือก filter สถานะห้อง (กรองฝั่งหน้าจอ)
        $data['room_statuses'] = \App\Models\StatusRoom::orderBy('id')->get();
        $data['ele_multiplier'] = optional(\App\Models\Branch::find(session("branch_id")))->ele_multiplier ?? 1; // มิเตอร์ไฟ 3 เฟส

        return view('meter/index', $data);
    }
    public function unit_rate($room_id)
    {
        $room = Room::select('water_baht_per_unit', 'ele_baht_per_unit')->find($room_id);
        
        return response()->json([
            'status'  => true,
            'water_baht_per_unit' => $room->water_baht_per_unit,
            'ele_baht_per_unit' => $room->ele_baht_per_unit,
            'ele_multiplier' => \App\Models\Branch::eleMultiplierForRoom($room_id), // มิเตอร์ไฟ 3 เฟส (1 = ปกติ)
        ]);
    }
    // เปลี่ยนมิเตอร์ / มิเตอร์เต็ม — แยกน้ำ (meter_before_change, start_value_of_new_meter, ref_reason_id)
    //   กับไฟ (ele_meter_before_change, ele_start_value_of_new_meter, ele_ref_reason_id)
    //   เลขเดือนนี้ของมิเตอร์นั้นเปลี่ยนเป็นเลขเริ่มต้นของตัวใหม่ (มิเตอร์เต็ม = 0)
    public function change_meter(Request $request, $type, $id)
    {
        $request->validate([
            'ref_reason_id' => 'required|in:1,2',
            'meter_before_change.'.$request->ref_reason_id => 'required|numeric|min:0',
            'start_value_of_new_meter.'.$request->ref_reason_id => 'required|numeric|min:0',
        ], [
            'ref_reason_id.*' => 'กรุณาเลือกเหตุผลการเปลี่ยนมิเตอร์',
            'meter_before_change.*' => 'กรุณากรอกเลขมิเตอร์ตัวเก่าให้ถูกต้อง',
            'start_value_of_new_meter.*' => 'กรุณากรอกเลขเริ่มต้นของมิเตอร์ตัวใหม่ให้ถูกต้อง',
        ]);
        $reason = (int) $request->ref_reason_id;
        $before = $request->meter_before_change[$reason];
        $start  = $request->start_value_of_new_meter[$reason];

        $meter = Meter::findOrFail($id);
        $unitColumn = $type === 'electricity' ? 'electricity_unit' : 'water_unit';

        // เปลี่ยนมิเตอร์ (2) — ตัวอย่าง A108: เดือนก่อน 5, เดือนนี้จด 10, ช่องเลขตัวเก่ากรอก 6, ตัวใหม่เริ่ม 0
        //   1) ช่อง "เลขล่าสุดของมิเตอร์ตัวเก่า" (ค่าเริ่มต้น = เลขเดือนก่อน) → อัปเดตเลขเดือนก่อนก่อน (5 → 6)
        //   2) แล้วเข้า flow เปลี่ยนมิเตอร์ปกติ: เลขตัวเก่า = เลขเดือนนี้ก่อนเปลี่ยน (10) ; เลขเดือนนี้ = เลขเริ่มตัวใหม่ (0)
        //   → ตารางแสดง (10 - 6) 0 ; หน่วยที่ใช้ = 0 + 10 - 0 - 6 = 4
        //   เลขเดือนนี้ก่อนเปลี่ยน: ใช้เลขในช่องกรอกของตาราง (current_unit — รวมที่พิมพ์ไว้แต่ยังไม่บันทึก) ; ไม่ส่งมาใช้เลขที่บันทึกไว้
        //   มิเตอร์เต็ม (1) ไม่แตะเดือนก่อน : เลขตัวเก่า = ค่าสูงสุดของหน้าปัด (9999)
        $prevMeter = null;
        if ($reason === 2) {
            $prevDate = \Carbon\Carbon::create((int) $meter->year, (int) $meter->month, 1)->subMonth();
            $prevMeter = Meter::where('ref_room_id', $meter->ref_room_id)
                                ->where('month', $prevDate->month)
                                ->where('year', $prevDate->year)
                                ->first();
            if (!$prevMeter) { // เดือนก่อนยังไม่มีแถว → สร้างใหม่ (อีกมิเตอร์เป็น 0 = ยังไม่จด)
                $prevMeter = new Meter;
                $prevMeter->ref_room_id = $meter->ref_room_id;
                $prevMeter->month = $prevDate->month;
                $prevMeter->year = $prevDate->year;
                $prevMeter->water_unit = 0;
                $prevMeter->electricity_unit = 0;
            }
            $prevMeter->{$unitColumn} = $before;
            $prevMeter->save();

            $before = is_numeric($request->current_unit) ? (float) $request->current_unit : (float) $meter->{$unitColumn};
        }

        if ($type === 'electricity') {
            $meter->ele_meter_before_change = $before;
            $meter->ele_start_value_of_new_meter = $start;
            $meter->electricity_unit = $start;
            $meter->ele_ref_reason_id = $reason;
        } else {
            $meter->meter_before_change = $before;
            $meter->start_value_of_new_meter = $start;
            $meter->water_unit = $start;
            $meter->ref_reason_id = $reason;
        }
        $meter->save();

        DB::commit();
        if ($prevMeter) {
            $this->createIncompleteBills([$prevMeter]); // บิลที่ใช้เลขเดือนก่อนคิดยอดใหม่
        }
        $this->createIncompleteBills([$meter]);
        return true;
    }
    // บันทึกมิเตอร์เดือน X แล้ว → สร้างบิลค่าเช่าไม่สมบูรณ์เดือน X+1 ให้ห้องรายเดือนที่มีผู้พัก
    // (บิลคิดค่าน้ำ/ไฟของเดือนก่อนหน้า) — ต้องเรียกหลัง DB::commit() ของมิเตอร์แล้วเท่านั้น
    // เพราะโหลด BillController ครั้งแรกจะรัน DB::beginTransaction() ระดับไฟล์ของมัน (ถ้ายังไม่ commit มิเตอร์ = ซ้อน ข้อมูลหาย)
    // สร้างบิลพลาด → ไม่ให้กระทบการบันทึกมิเตอร์ (บันทึกไปแล้ว) แค่ log ไว้
    private function createIncompleteBills(array $meters)
    {
        $room_months = [];
        foreach ($meters as $m) {
            if ($m && $m->ref_room_id && $m->month && $m->year) {
                $room_months[$m->ref_room_id] = [(int) $m->month, (int) $m->year];
            }
        }
        if (!$room_months) return;
        try {
            (new BillController())->createIncompleteBillsFromMeter($room_months);
        } catch (\Throwable $e) {
            if (DB::transactionLevel() > 0) DB::rollBack();
            \Log::error('สร้างบิลไม่สมบูรณ์จากมิเตอร์ไม่สำเร็จ: ' . $e->getMessage());
        }
    }

    // ค่าเริ่มต้นของช่อง "หน่วยมิเตอร์ล่าสุดของมิเตอร์ตัวเก่า" = เลขของ "เดือนก่อนหน้า" ของเดือนที่เลือก (ไม่มีแถว = 0)
    //   (หน้าจออ่านจากคอลัมน์เลขเดือนก่อนในตารางก่อน — endpoint นี้ใช้สำรอง)
    private function previousMonthUnit($id, string $column): int
    {
        $meter = Meter::findOrFail($id);
        $prev = \Carbon\Carbon::create((int) $meter->year, (int) $meter->month, 1)->subMonth();
        return (int) Meter::where('ref_room_id', $meter->ref_room_id)
                            ->where('month', $prev->month)
                            ->where('year', $prev->year)
                            ->value($column);
    }
    public function get_water_meter_unit($id)
    {
        return $this->previousMonthUnit($id, 'water_unit');
    }
    public function get_electricity_meter_unit($id)
    {
        return $this->previousMonthUnit($id, 'electricity_unit');
    }
    public function get_expenses_water_ele($room_id) // ค่าน้ำค่าไฟ ต่อ ยูนิต
    {
        $room = Room::find($room_id);
        return $room;
    }
    
    public function update_meter(Request $request)
    {
        $dataArray = $request->meter;

        $room = Room::whereHas('floor.building', function ($query) {
                                $query->where('ref_branch_id', 1);
                            })->get();
        foreach($room as $ro){

            // filter ดึง ข้อมูล meter ห้องนี้
            $filtered = array_filter($dataArray, function($item) use ($ro) {
                return $item['@attributes']['GroupName'] == $ro->name;
            });
            $electricity_unit = 0;
            if (!empty($filtered)) {
                $electricity_unit = reset($filtered)['Value'][0];
            }
            // filter ดึง ข้อมูล meter ห้องนี้ จบ

            $check = Meter::where('ref_room_id', $ro->id)->where('month', date('m'))->where('year', date('Y'))->first();

            if($check){
                $meter = Meter::find($check->id); 					
            }else{
                $meter = new Meter; 					
                $meter->water_unit  =  0;
            }
            $meter->ref_room_id  =  $ro->id;
            $meter->month  =  date('m');
            $meter->year  =  date('Y');
            $meter->electricity_unit  =  $electricity_unit;
            $meter->save();
        }
        DB::commit();
    }
    public function datatable($request)
    {
        $month = date('m');
        $year = date('Y');

        // เลือกเดือนถัดไปได้ (ไม่ล็อกเดือนอนาคต) — รูปแบบผิด/ไม่ส่งมา ใช้เดือนปัจจุบันแทน
        if($request->month && preg_match('/^\d{4}-\d{2}$/', $request->month)){
            $month = explode('-', $request->month)[1];
            $year = explode('-', $request->month)[0];
        }

        //////// หา เดือนก่อนหน้า
        $year_month_previous = date('Y-m', strtotime($year.'-'.$month . ' -1 month'));
        // dd($year_month_previous);
        $month_previous = explode('-', $year_month_previous)[1];
        $year_previous = explode('-', $year_month_previous)[0];
        //////// หา เดือนก่อนหน้า จบ

        // ทุกห้องของสาขาแสดงช่องกรอกเสมอ แม้เดือนนั้นยังไม่มีแถวมิเตอร์ (เช่นเดือนก่อน ๆ ที่ไม่เคยจด)
        //   → meters_id = null ; view ใช้รหัสชั่วคราว "n{room}-{ปี}-{เดือน}" แล้วสร้างแถวตอนกดบันทึก (saveMeterUnits)
        //   เดือนอนาคตยังแสดงเฉพาะห้องที่มีแถวแล้ว (ไม่ให้จดล่วงหน้า — ขึ้น "ยังไม่ถึงเดือน")
        $results = Room::leftJoin('meters', function ($join) use ($month, $year) {
                            $join->on('meters.ref_room_id', '=', 'rooms.id')
                                 ->where('meters.month', (int) $month)
                                 ->where('meters.year', (int) $year);
                        })
                        ->leftJoin('floors', 'floors.id', '=', 'rooms.ref_floor_id')
                        ->leftJoin('buildings', 'buildings.id', '=', 'floors.ref_building_id')
                        ->when(sprintf('%04d-%02d', $year, $month) > date('Y-m'), fn($q) => $q->whereNotNull('meters.id'))
                        ->where('ref_branch_id',session("branch_id"))
                        ->orderBy('buildings.name')
                        ->orderBy('floors.name')
                        ->orderBy('rooms.name')
                        ->with([
                            'meterPrevious' => fn($q) => $q->where('month', $month_previous)->where('year', $year_previous),
                            'room_status', // badge สถานะห้องทุกแถว — eager load กัน N+1 (เดิมยิง query ทีละแถว)
                        ])
                        ->select('rooms.*',
                                'floors.id as floor_id',
                                'floors.name as floor_name',
                                'buildings.name as building_name',
                                'floors.name as fg_floor_name',   // จัดกลุ่มชั้นแบบผังห้อง (sortByFloorGroup)
                                'buildings.id as fg_building_id',
                                'meters.water_unit',
                                'meters.meter_before_change',
                                'meters.start_value_of_new_meter',
                                'meters.electricity_unit',
                                'meters.ele_meter_before_change',
                                'meters.ele_start_value_of_new_meter',
                                DB::raw("
                                    CASE meters.ele_ref_reason_id
                                        WHEN 1 THEN 'มิเตอร์เต็ม'
                                        WHEN 2 THEN 'เปลี่ยนมิเตอร์'
                                        ELSE ''
                                    END as ele_reason_name
                                "),
                                DB::raw("
                                    CASE meters.ref_reason_id
                                        WHEN 1 THEN 'มิเตอร์เต็ม'
                                        WHEN 2 THEN 'เปลี่ยนมิเตอร์'
                                        ELSE ''
                                    END as reason_name
                                "),
                                'meters.id as meters_id');

        
        if ($request->building != "all") {
            // return 456;
            $results->whereHas('floor', function ($query) use ($request) {
                $query->where('ref_building_id', $request->building);
            });
        }
        if ($request->floor != "all") {
            // return 123;
            $results->where('rooms.ref_floor_id', $request->floor);
        }

        // แสดงทั้งหมด จัดกลุ่มเป็นชั้น ๆ ไม่ใช้ pagination
        // เรียง ชั้น → ตึก → ห้อง (ชั้นชื่อเดียวกันทุกตึกรวมเป็นกลุ่มเดียว แบบผังห้อง)
        $results = $this->sortByFloorGroup($results->get(), 'name');

        // สัญญาแรกเข้าของ "เดือนที่กำลังดู" — ห้องไหนมีผู้เช่าเข้าใหม่เดือนนี้จะมีเลขมิเตอร์เข้าพักให้เลือกใช้
        // เอาเฉพาะห้องที่ "มีผู้พักอาศัย" อยู่ตอนนี้ (rooms.status=2) และผูกกับ occupancy ปัจจุบันของห้อง
        //   → ห้องว่าง/ห้องจอง หรือสัญญาของผู้เช่าที่ย้ายออกไปแล้วในเดือนเดียวกัน จะไม่ขึ้น checkbox
        // เฉพาะรายเดือน (booking_type=2) เพราะสัญญารายวันไม่ได้บันทึกเลขมิเตอร์เข้าพัก (เก็บเป็น 0)
        // เรียง id จากเก่าไปใหม่ + keyBy → ถ้าห้องเดียวมีหลายสัญญาในเดือนเดียวกัน จะได้สัญญาล่าสุด
        $occupied_occupancy_ids = $results->where('status', 2)
                                            ->pluck('ref_occupancy_id')
                                            ->filter()
                                            ->unique();

        $data['move_in_contract'] = Contract::whereIn('ref_occupancy_id', $occupied_occupancy_ids)
                                            ->whereYear('contract_date', $year)
                                            ->whereMonth('contract_date', $month)
                                            ->whereHas('occupancy', function ($query) {
                                                $query->where('booking_type', 2);
                                            })
                                            ->orderBy('id', 'asc')
                                            ->get()
                                            ->keyBy('ref_room_id');

        // วันที่ทำสัญญาของผู้พักอาศัยปัจจุบัน (ห้องสถานะมีผู้พักอาศัย) → แสดงใต้สถานะห้อง
        $data['current_contract'] = Contract::whereIn('ref_occupancy_id', $occupied_occupancy_ids)
                                            ->orderBy('id', 'asc')
                                            ->get(['id', 'ref_room_id', 'ref_occupancy_id', 'contract_date'])
                                            ->keyBy('ref_room_id');

        $data['list_data'] = $results;
        $data['query'] = request()->query();
        $data['search_month'] = $month;
        $data['search_year'] = $year;
        $data['month_previous'] = $month_previous;
        $data['year_previous'] = $year_previous;

        return $data;

    }
    public function electricity_datatable(Request $request)
    {
        $data = $this->datatable($request);
        $data['ele_multiplier'] = optional(\App\Models\Branch::find(session("branch_id")))->ele_multiplier ?? 1; // มิเตอร์ไฟ 3 เฟส: ช่องหน่วยที่ใช้แสดง "3 เฟส xxx"
        
        return view('meter/electricity-table', $data);
    }
    public function water_datatable(Request $request)
    {
        $data = $this->datatable($request);

        return view('meter/water-table', $data);
    }
    public function water_unit_update(Request $request)
    {
        return $this->saveMeterUnits($request, 'water_unit');
    }
    public function electricity_unit_update(Request $request)
    {
        return $this->saveMeterUnits($request, 'electricity_unit');
    }
    // บันทึกเลขมิเตอร์ทั้งตาราง ($field = water_unit | electricity_unit)
    //   id ตัวเลข = แถวมิเตอร์ที่มีอยู่แล้ว
    //   id "n{room}-{ปี}-{เดือน}" = ห้องที่เดือนนั้นยังไม่มีแถว → สร้างเมื่อกรอกเลข > 0 เท่านั้น
    //     (หาแถวเดิมของห้อง/เดือนก่อน เผื่อเพิ่งถูกสร้างจากการบันทึกอีกตาราง เช่น บันทึกน้ำแล้วค่อยบันทึกไฟ)
    private function saveMeterUnits(Request $request, string $field)
    {
        try{
            $saved = [];
            $branch_room_ids = null;
            foreach((array) $request->meter as $meter){
                $id = (string) ($meter['id'] ?? '');
                $value = (float) ($meter['value'] ?? 0);

                if (preg_match('/^n(\d+)-(\d{4})-(\d{1,2})$/', $id, $m)) {
                    if ($value <= 0) continue; // ไม่ได้กรอก → ไม่สร้างแถว
                    if ($branch_room_ids === null) { // ห้องต้องอยู่ในสาขาที่เลือก
                        $branch_room_ids = Room::whereHas('floor.building', fn($q) => $q->where('ref_branch_id', session('branch_id')))
                                                ->pluck('id')->flip();
                    }
                    if (!isset($branch_room_ids[(int) $m[1]])) continue;
                    $update = Meter::where('ref_room_id', (int) $m[1])->where('month', (int) $m[3])->where('year', (int) $m[2])->first();
                    if (!$update) { // Meter $fillable มีแค่ ref_reason_id → ตั้งค่าทีละฟิลด์
                        $update = new Meter;
                        $update->ref_room_id = (int) $m[1];
                        $update->month = (int) $m[3];
                        $update->year = (int) $m[2];
                        $update->water_unit = 0;
                        $update->electricity_unit = 0;
                    }
                } else {
                    $update = Meter::find($id);
                    if (!$update) continue;
                }
                $update->{$field} = $value;
                $update->save();
                $saved[] = $update;
            }

            DB::commit();
            $this->createIncompleteBills($saved);
            return true;
        } catch (QueryException $err) {
            DB::rollBack();
        }
    }

    // Excel มิเตอร์: ห้องที่ผู้ใช้ติ๊ก "เลขเข้าพัก" ไว้บนหน้าจอ (เก็บใน localStorage ของเครื่อง → ส่งมาเป็น ?move_in_ele=ids&move_in_water=ids ของ meters.id)
    //   แทนเลขมิเตอร์เดือนก่อนด้วยเลขมิเตอร์เข้าพักจากสัญญา — เงื่อนไขเดียวกับหน้าจอ (index):
    //   ห้องมีผู้พักอาศัย + สัญญาแรกเข้าของการเข้าพักปัจจุบันอยู่ในเดือนที่ export + รายเดือน ; ไม่ตรงเงื่อนไข = ไม่แทน
    private function applyMoveInToPrevious(Request $request, $results, $month, $year)
    {
        $ids = function ($key) use ($request) {
            return collect(explode(',', (string) $request->input($key)))->map(fn ($v) => (int) $v)->filter()->all();
        };
        $ele = $ids('move_in_ele');
        $water = $ids('move_in_water');
        if (!$ele && !$water) return;

        $targets = $results->filter(fn ($r) => (int) $r->status === 2 && $r->ref_occupancy_id
            && (in_array((int) $r->meters_id, $ele, true) || in_array((int) $r->meters_id, $water, true)));
        if ($targets->isEmpty()) return;

        $contracts = Contract::whereIn('ref_occupancy_id', $targets->pluck('ref_occupancy_id')->unique())
            ->whereYear('contract_date', $year)
            ->whereMonth('contract_date', $month)
            ->whereHas('occupancy', fn ($q) => $q->where('booking_type', 2))
            ->orderBy('id', 'asc')
            ->get()
            ->keyBy('ref_room_id');

        foreach ($targets as $row) {
            $ct = $contracts->get($row->id);
            if (!$ct || (int) $ct->ref_occupancy_id !== (int) $row->ref_occupancy_id) continue;
            $prev = $row->meterPrevious ? clone $row->meterPrevious : new Meter();
            if (in_array((int) $row->meters_id, $ele, true)) {
                $prev->electricity_unit = intval($ct->electricity_meter_start_living);
            }
            if (in_array((int) $row->meters_id, $water, true)) {
                $prev->water_unit = intval($ct->water_meter_start_living);
            }
            $row->setRelation('meterPrevious', $prev);
        }
    }

    public function electricityExportExcel(Request $request)
    {
        $month = date('m');
        $year = date('Y');

        // เลือกเดือนถัดไปได้ (ไม่ล็อกเดือนอนาคต) — รูปแบบผิด/ไม่ส่งมา ใช้เดือนปัจจุบันแทน
        if($request->month && preg_match('/^\d{4}-\d{2}$/', $request->month)){
            $month = explode('-', $request->month)[1];
            $year = explode('-', $request->month)[0];
        }

        //////// หา เดือนก่อนหน้า
        $year_month_previous = date('Y-m', strtotime($year.'-'.$month . ' -1 month'));
        // dd($year_month_previous);
        $month_previous = explode('-', $year_month_previous)[1];
        $year_previous = explode('-', $year_month_previous)[0];
        //////// หา เดือนก่อนหน้า จบ
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $isProject = $this->exportIsProject(); // ทั้งโครงการ → เพิ่มคอลัมน์สาขา
        // ตัวอย่างข้อมูล
        $results = Room::orderBy('rooms.name')
                        ->leftJoin('meters', 'meters.ref_room_id', '=', 'rooms.id')
                        ->leftJoin('floors', 'floors.id', '=', 'rooms.ref_floor_id')
                        ->leftJoin('buildings', 'buildings.id', '=', 'floors.ref_building_id')
                        ->Where('meters.month', $month)->Where('meters.year', $year)
                        ->whereIn('buildings.ref_branch_id', $this->exportBranchIds()) // สาขานี้ / ทั้งโครงการ (?scope=project)
                        ->with([
                            // 'meterCurrent' => fn($q) => $q->where('month', $month)->where('year', $year),
                            'meterPrevious' => fn($q) => $q->where('month', $month_previous)->where('year', $year_previous),
                            ])
                        // ->WhereHas('room_for_rent', function ($query) {
                        //     $query->where('status', 0); // กรอง User ที่มี Position status = 'active'
                        // })
                        ->select('rooms.*', 'floors.name as floor_name', 'rooms.name as room_name', 'meters.water_unit', 'meters.electricity_unit', 'meters.id as meters_id', 'buildings.ref_branch_id as export_branch_id')
                        ->when($isProject, fn($q) => $q->reorder('buildings.ref_branch_id')->orderBy('rooms.name')); // ทั้งโครงการ: เรียงตามสาขาก่อน


        if ($request->building != "all") {
            // return 456;
            $results->whereHas('floor', function ($query) use ($request) {
                $query->where('ref_building_id', $request->building);
            });
        }
        if ($request->floor != "all") {
            // return 123;
            $results->where('rooms.ref_floor_id', $request->floor);
        }

        $results = $results->get();
        $this->applyMoveInToPrevious($request, $results, $month, $year); // ติ๊ก "เลขเข้าพัก" บนหน้าจอ → Excel ใช้เลขเข้าพักเป็นเลขก่อนหน้า
        $data =
        [
            [ $isProject ? $this->exportScopeName() : Branch::find(session('branch_id'))->name ],
            ['ข้อมูล มิเตอร์ไฟ'],
            [
                'เดือน '.date('m/Y', strtotime($year.'-'.$month))
            ],
            array_merge($isProject ? ["สาขา"] : [], [
                "ชั้น",
                "ห้อง",
                "เลขมิเตอร์ไฟฟ้าก่อนหน้า",
                "เลขมิเตอร์ไฟฟ้าล่าสุด",
                "หน่วยที่ใช้"
            ])
        ];
        // return $data;
        foreach($results as $key=>$row){
            $data[] = array_merge($isProject ? [$this->exportBranchName($row->export_branch_id)] : [], [
                        $row->floor_name,
                        $row->room_name,
                        (string) intval(optional($row->meterPrevious)->electricity_unit),
                        (string) intval($row->electricity_unit),
                        // ยังไม่กรอกเลขมิเตอร์เดือนนี้ (= 0) → หน่วยที่ใช้ 0 (ให้ตรงกับที่แสดงบนหน้าจอ)
                        (string) (intval($row->electricity_unit) === 0 ? 0 : intval($row->electricity_unit) - intval(optional($row->meterPrevious)->electricity_unit ?? 0)),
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
        $writer->save("upload/export_excel/ข้อมูลมิเตอร์ไฟ".date('m-Y', strtotime($year.'-'.$month)).".xlsx");
        return redirect("upload/export_excel/ข้อมูลมิเตอร์ไฟ".date('m-Y', strtotime($year.'-'.$month)).".xlsx");
    }
    public function waterExportExcel(Request $request)
    {
        $month = date('m');
        $year = date('Y');

        // เลือกเดือนถัดไปได้ (ไม่ล็อกเดือนอนาคต) — รูปแบบผิด/ไม่ส่งมา ใช้เดือนปัจจุบันแทน
        if($request->month && preg_match('/^\d{4}-\d{2}$/', $request->month)){
            $month = explode('-', $request->month)[1];
            $year = explode('-', $request->month)[0];
        }

        //////// หา เดือนก่อนหน้า
        $year_month_previous = date('Y-m', strtotime($year.'-'.$month . ' -1 month'));
        // dd($year_month_previous);
        $month_previous = explode('-', $year_month_previous)[1];
        $year_previous = explode('-', $year_month_previous)[0];
        //////// หา เดือนก่อนหน้า จบ
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $isProject = $this->exportIsProject(); // ทั้งโครงการ → เพิ่มคอลัมน์สาขา
        // ตัวอย่างข้อมูล
        $results = Room::orderBy('rooms.name')
                        ->leftJoin('meters', 'meters.ref_room_id', '=', 'rooms.id')
                        ->leftJoin('floors', 'floors.id', '=', 'rooms.ref_floor_id')
                        ->leftJoin('buildings', 'buildings.id', '=', 'floors.ref_building_id')
                        ->Where('meters.month', $month)->Where('meters.year', $year)
                        ->whereIn('buildings.ref_branch_id', $this->exportBranchIds()) // สาขานี้ / ทั้งโครงการ (?scope=project)
                        ->with([
                            // 'meterCurrent' => fn($q) => $q->where('month', $month)->where('year', $year),
                            'meterPrevious' => fn($q) => $q->where('month', $month_previous)->where('year', $year_previous),
                            ])
                        // ->WhereHas('room_for_rent', function ($query) {
                        //     $query->where('status', 0); // กรอง User ที่มี Position status = 'active'
                        // })
                        ->select('rooms.*', 'floors.name as floor_name', 'rooms.name as room_name', 'meters.water_unit', 'meters.electricity_unit', 'meters.id as meters_id', 'buildings.ref_branch_id as export_branch_id')
                        ->when($isProject, fn($q) => $q->reorder('buildings.ref_branch_id')->orderBy('rooms.name')); // ทั้งโครงการ: เรียงตามสาขาก่อน


        if ($request->building != "all") {
            // return 456;
            $results->whereHas('floor', function ($query) use ($request) {
                $query->where('ref_building_id', $request->building);
            });
        }
        if ($request->floor != "all") {
            // return 123;
            $results->where('rooms.ref_floor_id', $request->floor);
        }

        $results = $results->get();
        $this->applyMoveInToPrevious($request, $results, $month, $year); // ติ๊ก "เลขเข้าพัก" บนหน้าจอ → Excel ใช้เลขเข้าพักเป็นเลขก่อนหน้า
        $data =
        [
            [ $isProject ? $this->exportScopeName() : Branch::find(session('branch_id'))->name ],
            ['ข้อมูล มิเตอร์น้ำ'],
            [
                'เดือน '.date('m/Y', strtotime($year.'-'.$month))
            ],
            array_merge($isProject ? ["สาขา"] : [], [
                "ชั้น",
                "ห้อง",
                "เลขมิเตอร์น้ำก่อนหน้า",
                "เลขมิเตอร์น้ำล่าสุด",
                "หน่วยที่ใช้",
            ])
        ];
        // return $data;
        foreach($results as $key=>$row){
            $data[] = array_merge($isProject ? [$this->exportBranchName($row->export_branch_id)] : [], [
                        $row->floor_name,
                        $row->room_name,
                        (string) intval(optional($row->meterPrevious)->water_unit),
                        (string) intval($row->water_unit),
                        // ยังไม่กรอกเลขมิเตอร์เดือนนี้ (= 0) → หน่วยที่ใช้ 0 (ให้ตรงกับที่แสดงบนหน้าจอ)
                        (string) (intval($row->water_unit) === 0 ? 0 : intval($row->water_unit) - intval(optional($row->meterPrevious)->water_unit ?? 0)),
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
        $writer->save("upload/export_excel/ข้อมูลมิเตอร์น้ำ".date('m-Y', strtotime($year.'-'.$month)).".xlsx");
        return redirect("upload/export_excel/ข้อมูลมิเตอร์น้ำ".date('m-Y', strtotime($year.'-'.$month)).".xlsx");
    }
    public function allExportExcel(Request $request)
    {
        $month = date('m');
        $year = date('Y');

        // เลือกเดือนถัดไปได้ (ไม่ล็อกเดือนอนาคต) — รูปแบบผิด/ไม่ส่งมา ใช้เดือนปัจจุบันแทน
        if($request->month && preg_match('/^\d{4}-\d{2}$/', $request->month)){
            $month = explode('-', $request->month)[1];
            $year = explode('-', $request->month)[0];
        }

        //////// หา เดือนก่อนหน้า
        $year_month_previous = date('Y-m', strtotime($year.'-'.$month . ' -1 month'));
        // dd($year_month_previous);
        $month_previous = explode('-', $year_month_previous)[1];
        $year_previous = explode('-', $year_month_previous)[0];
        //////// หา เดือนก่อนหน้า จบ
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $isProject = $this->exportIsProject(); // ทั้งโครงการ → เพิ่มคอลัมน์สาขา
        // ตัวอย่างข้อมูล
        $results = Room::orderBy('rooms.name')
                        ->leftJoin('meters', 'meters.ref_room_id', '=', 'rooms.id')
                        ->leftJoin('floors', 'floors.id', '=', 'rooms.ref_floor_id')
                        ->leftJoin('buildings', 'buildings.id', '=', 'floors.ref_building_id')
                        ->Where('meters.month', $month)->Where('meters.year', $year)
                        ->whereIn('buildings.ref_branch_id', $this->exportBranchIds()) // สาขานี้ / ทั้งโครงการ (?scope=project)
                        ->with([
                            'meterPrevious' => fn($q) => $q->where('month', $month_previous)->where('year', $year_previous),
                            ])
                        ->select('rooms.*', 'floors.name as floor_name', 'rooms.name as room_name', 'meters.water_unit', 'meters.electricity_unit', 'meters.id as meters_id', 'buildings.ref_branch_id as export_branch_id')
                        ->when($isProject, fn($q) => $q->reorder('buildings.ref_branch_id')->orderBy('rooms.name')) // ทั้งโครงการ: เรียงตามสาขาก่อน
                        ->get();
        $this->applyMoveInToPrevious($request, $results, $month, $year); // ติ๊ก "เลขเข้าพัก" บนหน้าจอ → Excel ใช้เลขเข้าพักเป็นเลขก่อนหน้า
        $data =
        [
            [ $isProject ? $this->exportScopeName() : Branch::find(session('branch_id'))->name ],
            ['ข้อมูล มิเตอร์น้ำ'],
            [
                'เดือน '.date('m/Y', strtotime($year.'-'.$month))
            ],
            array_merge($isProject ? ["สาขา"] : [], [
                "ชั้น",
                "ห้อง",
                "เลขมิเตอร์น้ำก่อนหน้า",
                "เลขมิเตอร์น้ำล่าสุด",
                "หน่วยที่ใช้",
                "เลขมิเตอร์ไฟฟ้าก่อนหน้า",
                "เลขมิเตอร์ไฟฟ้าล่าสุด",
                "หน่วยที่ใช้"
            ])
        ];
        // return $data;
        foreach($results as $key=>$row){

            // ยังไม่กรอกเลขมิเตอร์เดือนนี้ (= 0) → หน่วยที่ใช้ 0 (ให้ตรงกับที่แสดงบนหน้าจอ)
            $water_unit_used = "0";
            $ele_unit_used = "0";
            if(intval($row->water_unit) !== 0 && intval($row->water_unit) - intval(@$row->meterPrevious->water_unit) != 0){
                $water_unit_used = intval($row->water_unit) - intval(@$row->meterPrevious->water_unit);
            }
            if(intval($row->electricity_unit) !== 0 && intval($row->electricity_unit) - intval(@$row->meterPrevious->electricity_unit) != 0){
                $ele_unit_used = intval($row->electricity_unit) - intval(@$row->meterPrevious->electricity_unit);
            }

            $data[] = array_merge($isProject ? [$this->exportBranchName($row->export_branch_id)] : [], [
                        $row->floor_name,
                        $row->room_name,
                        (string) (@$row->meterPrevious->water_unit),
                        (string) ($row->water_unit),
                        (string) $water_unit_used,
                        (string) (@$row->meterPrevious->electricity_unit),
                        (string) ($row->electricity_unit),
                        (string) $ele_unit_used,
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
        $writer->save("upload/export_excel/ข้อมูลมิเตอร์น้ำ-ไฟฟ้า".date('m-Y', strtotime($year.'-'.$month)).".xlsx");
        return redirect("upload/export_excel/ข้อมูลมิเตอร์น้ำ-ไฟฟ้า".date('m-Y', strtotime($year.'-'.$month)).".xlsx");
    }
}
