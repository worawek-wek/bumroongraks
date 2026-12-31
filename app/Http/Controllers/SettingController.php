<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Controllers\LeaveController;
use App\Models\User;
use App\Models\Asset;
use App\Models\Equipments;
use App\Models\EquipmentStockHistorys;
use App\Models\Electricity;
use App\Models\Water;
use App\Models\IncomeExpenses;
use App\Models\Receipt;
use App\Models\PaymentList;
use App\Models\QRCode;
use App\Models\Bank;
use App\Models\Renter;
use App\Models\Building;
use App\Models\Service;
use App\Models\RoomHasService;
use App\Models\Discount;
use App\Models\RoomHasDiscount;
use App\Models\Floor;
use App\Models\Room;
use App\Models\RoomRentItem;
use App\Models\RoomHasRentItem;
use App\Models\Branch;
use App\Models\Apartment;
use App\Models\Province;
use App\Models\District;
use App\Models\Subdistrict;
use App\Models\Company;
use App\Models\RentalcontractModel;
use App\Models\Setting_bill;
use App\Models\Meter;
use App\Models\PermissionGroupHasUserBranch;
use App\Models\PermissionGroup;
use App\Models\Permission;
use App\Models\Position;
use App\Models\PositionHasPermission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use App\Models\UserHasBranch;
use Carbon\Carbon;

DB::beginTransaction();

class SettingController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function fine(Request $request)
    {
        $data['buildings'] = Building::where('ref_branch_id', session("branch_id"))->get();
        $data['floors'] = Floor::whereHas('building', function ($query) {
                                            $query->where('ref_branch_id', session("branch_id"));
                                        })->get();
        $data['page_url'] = 'setting/fine';

        return view('setting/setting-fine', $data);
    }
    public function fine_datatable(Request $request)
    {
        $results = Room::leftJoin('floors', 'rooms.ref_floor_id', '=', 'floors.id')
                        ->leftJoin('buildings', 'floors.ref_building_id', '=', 'buildings.id')
                        ->whereHas('floor.building', function ($query) {
                            $query->where('ref_branch_id', session("branch_id"));
                        })
                        ->orderBy('buildings.id')->orderBy('floors.id')->orderBy('rooms.name') // เรียง ตึก → ชั้น → ห้อง (หัวกลุ่ม partials.floor-group-header)
                        ->select('rooms.*', 'buildings.id as fg_building_id', 'buildings.name as fg_building_name', 'floors.id as fg_floor_id', 'floors.name as fg_floor_name');
        
        if($request->building != "all"){
            $results = $results->Where('buildings.id', $request->building);
        }
        if($request->floor != "all"){
            $results = $results->Where('floors.id', $request->floor);
        }

        $limit = 15;
        if(@$request['limit']){
            $limit = $request['limit'];
        }
        // $data['prefix'] = [ 1 => 'บริษัท', 2 => 'นาย', 3 => 'นางสาว', 4 => 'นาง'];
        $results = $results->paginate(self::NO_PAGINATE_LIMIT, ['*'], 'page', 1); // ทั้งโปรเจ็คไม่แบ่งหน้า
        $results = $this->sortByFloorGroup($results, 'name'); // จัดกลุ่มชั้นแบบผังห้อง

        $data['list_data'] = $results;

        return view('setting/setting-fine-table', $data);
    }

    public function fine_edit($id)
    {
        $data['page_url'] = 'fine';
        $data['fine'] = Room::find($id);
        return view('setting/setting-fine-form', $data);
    }

    public function fine_update(Request $request, $id)
    {
        
        try{

            $update = Room::whereIn('id', explode(',', $id))
                            ->update([
                                'fine_type' => $request->fine_type == null?0:$request->fine_type,
                                'fine_day' => $request->fine_day == null?0:$request->fine_day,
                                // 'after_fine_day' => $request->after_fine_day == null?0:$request->after_fine_day,
                                'maximum_fine' => $request->maximum_fine == null?0:$request->maximum_fine,
                                'start_fine_day' => $request->start_fine_day == null?0:$request->start_fine_day
                            ]);
            
            DB::commit();
            return 1;
        } catch (QueryException $err) {
            DB::rollBack();
        }
    }
    public function manage_bill(Request $request)
    {
        return view('setting/setting-manageBill',[
            'data' => Setting_bill::where('ref_branch_id', session('branch_id'))->first(),
        ]);
    }
    // รายการที่คิด VAT ของสาขา (VatItem) — vat_items[key][monthly|daily] = 0/1 (ส่งมาเฉพาะตอนเลือก "จด VAT แล้ว")
    private function saveVatItems(Request $request): void
    {
        $items = $request->input('vat_items');
        if (!is_array($items) || !\App\Models\VatItem::tableExists()) {
            return;
        }
        $branch_id = session('branch_id');
        $valid = collect(\App\Models\VatItem::itemsFor($branch_id))->pluck('key')->all();
        foreach ($items as $key => $v) {
            if (!in_array($key, $valid, true)) {
                continue;
            }
            \App\Models\VatItem::updateOrCreate(
                ['ref_branch_id' => $branch_id, 'item_key' => $key],
                ['vat_monthly' => (int) ($v['monthly'] ?? 0) === 1 ? 1 : 0, 'vat_daily' => (int) ($v['daily'] ?? 0) === 1 ? 1 : 0]
            );
        }
        \App\Models\VatItem::forgetCache($branch_id);
    }

    public function manage_billSubmit(Request $request)
    {
        // ประเภทธุรกิจ 0/1/2 (Setting_bill::typeOptions) — สาขาเลขที่ เก็บเฉพาะบริษัท/หจก
        $type = (int) $request->type;
        if (!$request->filled('type') || !array_key_exists($type, Setting_bill::typeOptions())) {
            return response()->json(['status' => false, 'message' => 'กรุณาเลือกประเภทธุรกิจ'], 422);
        }
        $branch_no = $type === Setting_bill::TYPE_PERSON ? null : (trim((string) $request->branch_no) ?: null);

        try{
            $this->saveVatItems($request);
            $data = Setting_bill::where('ref_branch_id', session('branch_id'))->first();
            if($data){
                $data->type  =  $type;
                $data->branch_no  =  $branch_no;
                $data->company_name  =  $request->company_name;
                $data->address  =  $request->address;
                $data->tax_no  =  $request->tax_no;
                $data->phone  =  $request->phone;
                $data->email  =  $request->email;
                $data->type_doc  =  $request->type_doc;
                // $data->detail_footer  =  $request->detail_footer;
                $data->detail_footer  =  null;
                $data->detail_doc  =  $request->detail_doc;
                if($data->save()){
                    DB::commit();
                    return 1;
                }else{
                    return 0;
                }
            }else{
                $data = new Setting_bill;
                $data->ref_branch_id  =  session('branch_id');
                $data->type  =  $type;
                $data->branch_no  =  $branch_no;
                $data->company_name  =  $request->company_name;
                $data->address  =  $request->address;
                $data->tax_no  =  $request->tax_no;
                $data->phone  =  $request->phone;
                $data->email  =  $request->email;
                $data->type_doc  =  $request->type_doc;
                // $data->detail_footer  =  $request->detail_footer;
                $data->detail_footer  =  null;
                $data->detail_doc  =  $request->detail_doc;
                if($data->save()){
                    DB::commit();
                    return 1;
                }else{
                    return 0;
                }
                return 0;
            }
          
        } catch (QueryException $err) {
            // DB::rollBack();
        }
    }
    
    public function rental_contract(Request $request)
    {
        $data['data'] = RentalcontractModel::where('ref_branch_id', session('branch_id'))->first();
        // $data['company'] = Company::where('ref_branch_id', session('branch_id'))->get();

        return view('setting/setting-rentalContract',$data);
    }
    public function rental_contract_en(Request $request)
    {
        $data['data'] = RentalcontractModel::where('ref_branch_id', session('branch_id'))->first();
        // $data['company'] = Company::where('ref_branch_id', session('branch_id'))->get();

        return view('setting/setting-rentalContract-en',$data);
    }
    public function rental_contractSubmit(Request $request)
    {
        try{
            $data = RentalcontractModel::where('ref_branch_id', session('branch_id'))->first();
            if(!$data){
                $data = new RentalcontractModel;
                $data->ref_branch_id  =  session('branch_id');
            }
            if($request->detail){
                $data->detail  =  $request->detail;
            }
            if($request->detail_en){
                $data->detail_en  =  $request->detail_en;
            }
            $data->save();
            DB::commit();
            return 1;
        } catch (QueryException $err) {
            DB::rollBack();
        }
    }
    public function dorm_info()
    {
        $data['province'] = Province::get();
        $data['district'] = District::get();
        $data['subdistrict'] = Subdistrict::get();
        $branch = Branch::with('project')->find(session("branch_id"));
        $data['branch'] = $branch;

        // โครงการที่มีอยู่ (เฉพาะที่มีสาขาที่ผู้ใช้มีสิทธิ์) — เลือกเข้าโครงการเดิมได้
        $data['projects'] = \App\Models\BranchProject::visibleTo(Auth::id())
                                ->with(['branches' => fn ($q) => $q->orderBy('name')->select('id', 'name', 'ref_project_id')])
                                ->orderBy('name')->get(['id', 'name']); // + รายชื่อสาขาสมาชิก (แสดงอย่างเดียว)
        // ลบโครงการได้เมื่อผู้ใช้มีสิทธิ์ทุกสาขาในโครงการ
        $mineIds = \App\Models\UserHasBranch::where('ref_user_id', Auth::id())->pluck('ref_branch_id')->map(fn ($id) => (int) $id)->all();
        foreach ($data['projects'] as $pj) {
            $pj->can_delete = $pj->branches->every(fn ($b) => in_array((int) $b->id, $mineIds, true));
        }
        return view('setting/setting-dormInfo', $data);
    }
    public function update_branch(Request $request)
    {
        try{
            
            $update = Branch::find(session("branch_id"));
            $update->name  =  $request->name;
            $update->address  =  $request->address;
            $update->ref_province_id  =  $request->ref_province_id;
            $update->ref_district_id  =  $request->ref_district_id;
            $update->ref_subdistrict_id  =  $request->ref_subdistrict_id;
            $update->zipcode  =  $request->zipcode;
            $update->phone  =  Branch::joinPhones($request->input('phones', $request->phone)); // หลายเบอร์ คั่น ", "
            $update->email  =  $request->email;
            $update->billing_date  =  $request->billing_date;
            $update->payment_end_date  =  $request->payment_end_date;
            $update->lat  =  $request->lat;
            $update->lng  =  $request->lng;
            $update->save();
            
            DB::commit();
            return 1;
        } catch (QueryException $err) {
            DB::rollBack();
        }
    }
    public function room_rent(Request $request)
    {
        $data['buildings'] = Building::where('ref_branch_id', session("branch_id"))->get();
        $data['floors'] = Floor::whereHas('building', function ($query) {
                                            $query->where('ref_branch_id', session("branch_id"));
                                        })->get();
        $data['page_url'] = 'setting/room-rent';

        return view('setting/setting-roomRent', $data);
    }
    public function room_rent_datatable(Request $request)
    {
        $results = Room::leftJoin('floors', 'rooms.ref_floor_id', '=', 'floors.id')
                        ->leftJoin('buildings', 'floors.ref_building_id', '=', 'buildings.id')
                        ->whereHas('floor.building', function ($query) {
                            $query->where('ref_branch_id', session("branch_id"));
                        })
                        ->orderBy('buildings.id')->orderBy('floors.id')->orderBy('rooms.name') // เรียง ตึก → ชั้น → ห้อง (หัวกลุ่ม partials.floor-group-header)
                        ->select('rooms.*', 'buildings.id as fg_building_id', 'buildings.name as fg_building_name', 'floors.id as fg_floor_id', 'floors.name as fg_floor_name');
        
        if($request->building != "all"){
            $results = $results->Where('buildings.id', $request->building);
        }
        if($request->floor != "all"){
            $results = $results->Where('floors.id', $request->floor);
        }

        $limit = 15;
        if(@$request['limit']){
            $limit = $request['limit'];
        }
        // $data['prefix'] = [ 1 => 'บริษัท', 2 => 'นาย', 3 => 'นางสาว', 4 => 'นาง'];
        $results = $results->paginate(self::NO_PAGINATE_LIMIT, ['*'], 'page', 1); // ทั้งโปรเจ็คไม่แบ่งหน้า
        $results = $this->sortByFloorGroup($results, 'name'); // จัดกลุ่มชั้นแบบผังห้อง
        // eager load กัน N+1 — accessor monthly_rent (rent_items_total) ใช้ room_has_rent_item ที่โหลดไว้ (เดิมยิง query ทีละแถว)
        $results->getCollection()->load('room_has_rent_item');

        $data['list_data'] = $results;

        return view('setting/setting-roomRent-table', $data);
    }

    public function room_rent_month_edit($id)
    {
        $data['page_url'] = 'room_rent';
        $room = Room::find($id); // $id = 'all' (กำหนดหลายห้องพร้อมกัน) → null
        $data['room_rent'] = $room;
        // รายการค่าเช่า "ของสาขานี้" (แต่ละสาขามีรายการไม่เหมือนกัน)
        $data['rent_items'] = RoomRentItem::ofBranch(session("branch_id"));
        $data['rent_item_price'] = $room
            ? RoomHasRentItem::where('ref_room_id', $room->id)->pluck('price', 'ref_room_rent_item_id')
            : collect();
        return view('setting/setting-roomRent-month-form', $data);
    }

    // ---- จัดการ "รายการค่าเช่าห้อง" ของสาขา (เพิ่ม / แก้ชื่อ / ลบ) ----
    public function room_rent_items(Request $request)
    {
        $data['rent_items'] = RoomRentItem::ofBranch(session("branch_id"));
        return view('setting/partials/room-rent-items-manage', $data);
    }

    public function room_rent_item_store(Request $request)
    {
        $name = trim((string) $request->name);
        if($name === ''){
            return response()->json(['status' => false, 'message' => 'กรุณากรอกชื่อรายการ']);
        }
        $exists = RoomRentItem::where('ref_branch_id', session("branch_id"))
                                ->where('status', 1)->where('name', $name)->exists();
        if($exists){
            return response()->json(['status' => false, 'message' => 'มีรายการชื่อนี้อยู่แล้ว']);
        }

        $item = new RoomRentItem;
        $item->name = $name;
        $item->ref_branch_id = session("branch_id");
        $item->sort = (int) RoomRentItem::where('ref_branch_id', session("branch_id"))->max('sort') + 1;
        $item->status = 1;
        $item->save();

        RoomRentItem::forgetCache(); // รายการเปลี่ยน → ฟอร์ม/ยอดรวมต้องอ่านใหม่
        DB::commit();
        return response()->json(['status' => true]);
    }

    public function room_rent_item_update(Request $request, $id)
    {
        $item = RoomRentItem::where('ref_branch_id', session("branch_id"))->find($id);
        if(!$item){
            return response()->json(['status' => false, 'message' => 'ไม่พบรายการ']);
        }
        $name = trim((string) $request->name);
        if($name === ''){
            return response()->json(['status' => false, 'message' => 'กรุณากรอกชื่อรายการ']);
        }
        $item->name = $name;
        $item->save();

        RoomRentItem::forgetCache(); // รายการเปลี่ยน → ฟอร์ม/ยอดรวมต้องอ่านใหม่
        DB::commit();
        return response()->json(['status' => true]);
    }

    public function room_rent_item_delete($id)
    {
        $item = RoomRentItem::where('ref_branch_id', session("branch_id"))->find($id);
        if(!$item){
            return response()->json(['status' => false, 'message' => 'ไม่พบรายการ']);
        }
        // ปิดใช้งานแทนการลบจริง — ราคาที่เคยตั้งไว้ของแต่ละห้องยังอยู่ ถ้าเปิดใช้ใหม่ก็กลับมาเหมือนเดิม
        $item->status = 0;
        $item->save();

        RoomRentItem::forgetCache(); // รายการเปลี่ยน → ฟอร์ม/ยอดรวมต้องอ่านใหม่
        DB::commit();
        return response()->json(['status' => true]);
    }

    public function room_rent_day_edit($id)
    {
        $data['page_url'] = 'room_rent';
        $data['room_rent'] = Room::find($id);
        return view('setting/setting-roomRent-day-form', $data);
    }

    public function room_rent_update(Request $request, $id)
    {
        
        try{
            $updateData = array_filter([
                                        'rent' => $request->rent,
                                        'rent_room_day' => $request->rent_room_day,
                                    ], function ($value) {
                                        return !is_null($value);
                                    });

            $room_ids = explode(',', $id);

            if(!empty($updateData)){
                Room::whereIn('id', $room_ids)->update($updateData);
            }

            // ราคารายการค่าเช่าเพิ่มเติม (ตามรายการของสาขา) — ส่งมาเฉพาะฟอร์มค่าเช่ารายเดือน
            if(is_array($request->rent_item)){
                $valid_item_ids = RoomRentItem::ofBranch(session("branch_id"))->pluck('id')->all();
                foreach($room_ids as $room_id){
                    foreach($request->rent_item as $item_id => $price){
                        if(!in_array((int) $item_id, $valid_item_ids)) continue; // กันส่ง id ของสาขาอื่นเข้ามา
                        RoomHasRentItem::updateOrCreate(
                            ['ref_room_id' => (int) $room_id, 'ref_room_rent_item_id' => (int) $item_id],
                            ['price' => (float) ($price ?: 0)]
                        );
                    }
                }
            }

            DB::commit();
            return 1;
        } catch (QueryException $err) {
            DB::rollBack();
        }
    }
    public function room_layout(Request $request)
    {
        // $response = Http::get('http://100.64.10.101:7953/getRealTimeData.aspx');
        // $xmlString = $response->body();
        
        // // แปลง XML เป็น SimpleXMLElement
        // $xmlObject = simplexml_load_string($xmlString);

        // // แปลง SimpleXMLElement เป็น array ถ้าต้องการ
        // $json = json_encode($xmlObject);
        // $array = json_decode($json, true);

        // return $array; // ส่งกลับเป็น array

        $data['building'] = Building::where('ref_branch_id',session("branch_id"))->get();
        // $data['floor'] = Floor::where('ref_building_id',session("branch_id"))->get();
        return view('setting/setting-roomLayout', $data);
    }

    // ตั้งค่ามิเตอร์ไฟ 3 เฟสของสาขา (ตั้งค่าหอพัก > ข้อมูลหอพัก) — บิลค่าเช่าคิดหน่วยไฟ x 40 (Branch::ELE_3PHASE_MULTIPLIER)
    //   บิลที่ยังไม่สมบูรณ์จะคิดยอดใหม่เองตอนเปิดดู ; บิลที่ส่งแล้ว/ชำระแล้วไม่เปลี่ยน
    public function dorm_info_ele_3phase(Request $request)
    {
        $request->validate(['ele_3phase' => 'nullable|in:0,1']);
        $branch = \App\Models\Branch::findOrFail(session("branch_id"));
        $branch->ele_3phase = (int) $request->input('ele_3phase', 0) === 1 ? 1 : 0;
        $branch->save();
        DB::commit();
        return response()->json(['status' => true, 'ele_multiplier' => $branch->ele_multiplier]);
    }

    /**
     * บันทึกโครงการของสาขานี้ (แต่ละสาขาเลือกเข้าโครงการเอง)
     *   project_id = ''    → สาขานี้ออกจากโครงการ
     *              = id    → เข้าโครงการที่มีอยู่
     *              = 'new' → สร้างโครงการใหม่ชื่อ name แล้วสาขานี้เข้าโครงการนั้น
     *   โครงการที่ไม่เหลือสาขาแล้วยังเก็บไว้ (ลบด้วย dorm_info_project_delete)
     */
    public function dorm_info_project_save(Request $request)
    {
        $branchId = (int) session('branch_id');
        $projectInput = (string) $request->input('project_id', '');
        $name = trim((string) $request->input('name'));
        $project = null;

        if ($projectInput === 'new') {
            if ($name === '') {
                return response()->json(['message' => 'กรุณากรอกชื่อโครงการ'], 422);
            }
        } elseif ($projectInput !== '') {
            $project = \App\Models\BranchProject::visibleTo(Auth::id())->whereKey((int) $projectInput)->first();
            if (!$project) {
                return response()->json(['message' => 'ไม่พบโครงการที่เลือก'], 422);
            }
        }

        try {
            $current = Branch::findOrFail($branchId);
            if ($projectInput === 'new') {
                $project = \App\Models\BranchProject::create(['name' => $name, 'ref_branch_id' => $branchId]);
            }
            $current->ref_project_id = $project ? $project->id : null;
            $current->save();

            DB::commit();
            return response()->json(['success' => true]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    /**
     * แก้ชื่อโครงการ — สิทธิ์เดียวกับลบ: โครงการที่ผู้ใช้เห็น และผู้ใช้มีสิทธิ์ทุกสาขาในโครงการ
     */
    public function dorm_info_project_rename(Request $request, $id)
    {
        $name = trim((string) $request->input('name'));
        if ($name === '') {
            return response()->json(['message' => 'กรุณากรอกชื่อโครงการ'], 422);
        }
        $project = \App\Models\BranchProject::visibleTo(Auth::id())->whereKey((int) $id)->first();
        if (!$project) {
            return response()->json(['message' => 'ไม่พบโครงการ'], 422);
        }
        $mine = \App\Models\UserHasBranch::where('ref_user_id', Auth::id())->pluck('ref_branch_id');
        if (Branch::where('ref_project_id', $project->id)->whereNotIn('id', $mine)->exists()) {
            return response()->json(['message' => 'แก้ไม่ได้ เพราะโครงการนี้มีสาขาที่คุณไม่มีสิทธิ์'], 422);
        }
        try {
            $project->name = mb_substr($name, 0, 255);
            $project->save();
            DB::commit();
            return response()->json(['success' => true]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
    /**
     * ลบโครงการ: ทุกสาขาในโครงการออกจากโครงการ แล้วลบโครงการ
     *   ลบได้เฉพาะโครงการที่ผู้ใช้เห็น และผู้ใช้มีสิทธิ์ทุกสาขาในโครงการ (กันลบโครงการที่มีสาขาของคนอื่น)
     */
    public function dorm_info_project_delete($id)
    {
        $project = \App\Models\BranchProject::visibleTo(Auth::id())->whereKey((int) $id)->first();
        if (!$project) {
            return response()->json(['message' => 'ไม่พบโครงการ'], 422);
        }
        $mine = \App\Models\UserHasBranch::where('ref_user_id', Auth::id())->pluck('ref_branch_id');
        if (Branch::where('ref_project_id', $project->id)->whereNotIn('id', $mine)->exists()) {
            return response()->json(['message' => 'ลบไม่ได้ เพราะโครงการนี้มีสาขาที่คุณไม่มีสิทธิ์'], 422);
        }
        try {
            Branch::where('ref_project_id', $project->id)->update(['ref_project_id' => null]);
            $project->delete();
            DB::commit();
            return response()->json(['success' => true]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
    public function insert_all(Request $request)
    {
        try{
            $targetPath = rand().'_'.$request->file('file')->getClientOriginalName();
            $request->file('file')->move('upload/time_excel/', $targetPath);

            $Reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();

            $spreadSheet = $Reader->load('upload/time_excel/'.$targetPath);
            $excelSheet = $spreadSheet->getActiveSheet();
            $spreadSheetAry = $excelSheet->toArray();
            // $ta = [];
            // กันห้องซ้ำเมื่อ import ไฟล์เดิมซ้ำ / กดส่งฟอร์มซ้ำ (เดิมสร้างตึก/ชั้น/ห้องใหม่ทุกครั้ง → ห้องซ้ำทั้งผัง)
            //   ตึก/ชั้นชื่อเดิม → ใช้ของเดิม, ห้องที่มีชื่อนี้ในตึกเดียวกันแล้ว → ข้าม
            $building = null;
            $floor = null;
            foreach($spreadSheetAry as $key => $value){
                if($key == 0){ continue; }
                $name = trim((string) ($value[0] ?? ''));
                if ($name === '') { continue; }
                if (strpos($name, 'ตึก') !== false) {
                    // firstOrNew + save (ref_branch_id ไม่อยู่ใน $fillable — firstOrCreate จะสร้างตึกที่ไม่มีสาขา)
                    $building = Building::firstOrNew(['name' => $name, 'ref_branch_id' => session("branch_id")]);
                    if (!$building->exists) {
                        $building->ref_branch_id = session("branch_id");
                        $building->save();
                    }
                    $floor = null;
                    continue;
                }
                if (strpos($name, 'ชั้น') !== false) {
                    if (!$building) { continue; } // ไฟล์ไม่มีบรรทัดตึกก่อนชั้น
                    $floor = Floor::firstOrNew(['name' => $name, 'ref_building_id' => $building->id]);
                    if (!$floor->exists) {
                        $floor->ref_building_id = $building->id;
                        $floor->save();
                    }
                    continue;
                }
                if (!$floor) { continue; } // ไฟล์ไม่มีบรรทัดชั้นก่อนห้อง

                if ($this->roomNameExistsInBranch($name, $building->ref_branch_id ?: session('branch_id'))) { continue; }

                $room = new Room;
                $room->name  =  $name;
                $room->ref_floor_id  =  $floor->id;
                $room->save();
                $this->createRoomMeter($room->id); // มิเตอร์เดือนปัจจุบันของห้องใหม่ (เหมือนเพิ่มห้องทีละห้อง)
            }

            DB::commit();
            return 1;
            $data = array(
                "status" => true,
                "modal" => "".view('user-time/import-excel-modal')
            );
            return $data;
            
        } catch (QueryException $err) {
            DB::rollBack();
        }
        
        $data['building'] = Building::where('ref_branch_id',session("branch_id"))->get();
        // $data['floor'] = Floor::where('ref_building_id',session("branch_id"))->get();
        return view('setting/setting-roomLayout', $data);
    }
    public function room_layout_building(Request $request)
    {
        $data['building'] = Building::where('ref_branch_id',session("branch_id"))->get();
        return view('setting/setting-roomLayout-building', $data);
    }
    public function room_layout_building_insert(Request $request)
    {
        try{
            $insert = new Building;
            $insert->name  =  $request->name;
            $insert->ref_branch_id  =  session("branch_id");
            $insert->save();
            
            DB::commit();
            return 1;
        } catch (QueryException $err) {
            DB::rollBack();
        }
        //
    }
    public function room_layout_building_delete($id)
    {
        try{
            $floor = Floor::where('ref_building_id', $id)->pluck('id');
            $roomIds = Room::whereIn('ref_floor_id', $floor)->pluck('id');

            // ห้ามลบตึกถ้ามีห้องที่มีผู้จอง/ผู้พักอยู่; ลบ = soft delete (ประวัติไม่หาย)
            if ($blocked = $this->roomDeleteBlockedResponse($roomIds, 'ตึก')) {
                return $blocked;
            }

            Building::destroy($id);
            Floor::where('ref_building_id', $id)->delete();
            $this->softDeleteRooms($roomIds);

            DB::commit();
            return 1;
        } catch (QueryException $err) {
            DB::rollBack();
        }
        //
    }
    public function room_layout_floor($building_id)
    {
        $data['row']['floor'] = Floor::where('ref_building_id', $building_id)->get();
        return view('setting/setting-roomLayout-floor', $data);
    }
    public function room_layout_floor_insert(Request $request)
    {
        try{
            $insert = new Floor;
            $insert->name  =  $request->name;
            $insert->ref_building_id  =  $request->ref_building_id;
            $insert->save();
            
            DB::commit();
            return 1;
        } catch (QueryException $err) {
            DB::rollBack();
        }
        //
    }
    public function room_layout_floor_delete($id)
    {
        try{
            $roomIds = Room::where('ref_floor_id', $id)->pluck('id');

            // ห้ามลบชั้นถ้ามีห้องที่มีผู้จอง/ผู้พักอยู่; ลบ = soft delete (ประวัติไม่หาย)
            if ($blocked = $this->roomDeleteBlockedResponse($roomIds, 'ชั้น')) {
                return $blocked;
            }

            Floor::destroy($id);
            $this->softDeleteRooms($roomIds);

            DB::commit();
            return 1;
        } catch (QueryException $err) {
            DB::rollBack();
        }
        //
    }
    public function room_layout_room($floor_id)
    {
        $data['floor']['room'] = Room::where('ref_floor_id', $floor_id)->get();
        return view('setting/setting-roomLayout-room', $data);
    }
    // มีห้องชื่อนี้ (ยังไม่ถูกลบ) ในสาขาเดียวกันแล้วหรือยัง — ห้ามชื่อซ้ำทั้งสาขา (ทุกตึก), คนละสาขาซ้ำได้
    private function roomNameExistsInBranch($name, $branch_id, $except_room_id = null)
    {
        return Room::where('name', trim((string) $name))
                    ->when($except_room_id, function ($q) use ($except_room_id) {
                        $q->where('id', '!=', $except_room_id);
                    })
                    ->whereHas('floor.building', function ($q) use ($branch_id) {
                        $q->where('ref_branch_id', $branch_id);
                    })
                    ->exists();
    }
    // สาขาของชั้น (ผ่านตึก) — ไม่เจอใช้สาขาที่เลือกอยู่
    private function branchIdOfFloor($floor_id)
    {
        return optional(optional(Floor::find($floor_id))->building)->ref_branch_id ?: session('branch_id');
    }
    public function room_layout_room_insert(Request $request)
    {
        $branch_id = $this->branchIdOfFloor($request->ref_floor_id);
        if ($branch_id && $this->roomNameExistsInBranch($request->name, $branch_id)) {
            return response()->json(['message' => 'มีห้อง "'.trim((string) $request->name).'" ในสาขานี้แล้ว'], 422);
        }
        try{
            $insert = new Room;
            $insert->name  =  $request->name;
            $insert->ref_floor_id  =  $request->ref_floor_id;
            $insert->minimum_water_bill = 0;
            $insert->save();

            // สร้างมิเตอร์เดือนปัจจุบันให้ห้องใหม่ทันที (เลขตั้งต้น 0) — month/year เป็น INT
            $this->createRoomMeter($insert->id);

            DB::commit();
            return 1;
        } catch (QueryException $err) {
            DB::rollBack();
        }
        //
    }
    
    /**
     * กันลบห้องที่ "กำลังใช้งานอยู่" — มีผู้จอง/ผู้พัก/ค้างชำระ (rooms.status != 0)
     * หรือมีรายการจองที่ยัง active (room_for_rents.status 1=จอง/เข้าพัก, 2=จองซ้อน)
     * ห้องที่มีแค่ประวัติ (ย้ายออก/ยกเลิกแล้ว) ลบได้ เพราะเป็น soft delete ประวัติไม่หาย
     * คืน JSON แจ้งเหตุผลถ้าลบไม่ได้, คืน null ถ้าลบได้
     */
    private function roomDeleteBlockedResponse($roomIds, $label)
    {
        $roomIds = collect($roomIds)->filter()->values();
        if ($roomIds->isEmpty()) {
            return null;
        }

        $busyRoomIds = Room::whereIn('id', $roomIds)->where('status', '!=', 0)->pluck('id')
            ->merge(
                DB::table('room_for_rents')->whereIn('ref_room_id', $roomIds)->whereIn('status', [1, 2])->pluck('ref_room_id')
            )
            ->unique();

        if ($busyRoomIds->isEmpty()) {
            return null;
        }

        $names = Room::whereIn('id', $busyRoomIds)->pluck('name')
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)->values();

        return response()->json([
            'status'  => false,
            'message' => "ไม่สามารถลบ{$label}ได้ เนื่องจากมีห้องที่มีผู้จอง/ผู้พักอาศัยอยู่: " . $names->implode(', ')
                       . ' (กรุณายกเลิกการจองหรือย้ายออกก่อน)',
        ]);
    }

    /**
     * ลบห้องแบบ soft delete (rooms.deleted_at) — ห้องหายจากผังห้อง/รายการเลือกห้อง
     * แต่บิล ใบเสร็จ สัญญา มิเตอร์ และประวัติอื่น ๆ ยังอยู่ครบและยังแสดงชื่อห้องได้ (relation ใช้ withTrashed)
     */
    private function softDeleteRooms($roomIds)
    {
        $roomIds = collect($roomIds)->filter()->values();
        if ($roomIds->isEmpty()) {
            return;
        }
        Room::whereIn('id', $roomIds)->delete();
    }

    /**
     * สร้าง row มิเตอร์เดือนปัจจุบันให้ห้องเดียว (ถ้ายังไม่มี) — ใช้ตอนสร้างห้องใหม่
     */
    private function createRoomMeter($roomId)
    {
        $month = (int) date('m');
        $year  = (int) date('Y');

        $exists = Meter::where('ref_room_id', $roomId)->where('month', $month)->where('year', $year)->exists();
        if ($exists) {
            return;
        }

        $meter = new Meter;
        $meter->ref_room_id      = $roomId;
        $meter->month            = $month;
        $meter->year             = $year;
        $meter->water_unit       = 0;
        $meter->electricity_unit = 0;
        $meter->save();
    }

    public function meter()
    {
        try{    
                 
            $check_this_month = Meter::where('year', date('Y'))->where('month', date('m'))->first();
            // if(!$check_this_month){
                $room = Room::whereHas('floor.building', function ($query) {
                                $query->where('ref_branch_id', session("branch_id"));
                            })->get();
                foreach($room as $ro){
                    $meter = Meter::where('ref_room_id', $ro->id)->orderBy('year', 'desc')->orderBy('month', 'desc')->first();	
                    if(!$meter){
                        $insert_m = new Meter; 					
                        $insert_m->water_unit  =  0;
                        $insert_m->ref_room_id  =  $ro->id;
                        $insert_m->month  =  date('m');
                        $insert_m->year  =  date('Y');
                        $insert_m->electricity_unit  =  0;
                        $insert_m->save();
                        
                        continue;
                    }

                    if($meter->year == date('Y') && $meter->month == date('m')){
                        continue;
                    }
                    // return 456;
                        $insert_m = new Meter; 					
                        $insert_m->water_unit  =  $meter->water_unit ?? 0;
                        $insert_m->ref_room_id  =  $ro->id;
                        $insert_m->month  =  date('m');
                        $insert_m->year  =  date('Y');
                        $insert_m->electricity_unit  =  $meter->electricity_unit ?? 0;
                        $insert_m->save();
                }
            // }
        
            DB::commit();
            return 1;
        } catch (QueryException $err) {
            DB::rollBack();
        }
        //
    }

    public function room_layout_room_update(Request $request)
    {
        // ตรวจชื่อซ้ำทั้งสาขาก่อนบันทึก (ซ้ำกับห้องอื่นใน DB หรือซ้ำกันเองในรายการที่ส่งมา)
        $seen = [];
        foreach (($request->room ?? []) as $room) {
            $r = Room::with('floor.building')->find($room['id'] ?? null);
            $name = trim((string) ($room['value'] ?? ''));
            if (!$r || $name === '') {
                continue;
            }
            $branch_id = optional(optional($r->floor)->building)->ref_branch_id ?: session('branch_id');
            $key = $branch_id.'|'.$name;
            if (isset($seen[$key]) || ($r->name !== $name && $this->roomNameExistsInBranch($name, $branch_id, $r->id))) {
                return response()->json(['message' => 'มีห้อง "'.$name.'" ในสาขานี้แล้ว'], 422);
            }
            $seen[$key] = true;
        }
        try{
            // บันทึกเฉพาะห้องที่ชื่อเปลี่ยน แล้วส่งชื่อปัจจุบันกลับไปอัปเดตหน้าจอ
            $updated = [];
            foreach (($request->room ?? []) as $room) {
                $update = Room::find($room['id'] ?? null);
                if (!$update) {
                    continue;
                }
                $name = trim((string) ($room['value'] ?? ''));
                if ($name !== '' && $update->name !== $name) {
                    $update->name = $name;
                    $update->save();
                }
                $updated[] = ['id' => $update->id, 'name' => $update->name];
            }

            DB::commit();
            return response()->json(['status' => true, 'rooms' => $updated]);
        } catch (QueryException $err) {
            DB::rollBack();
        }
        //
    }
    public function room_layout_room_delete($id)
    {
        try{
            // ห้ามลบห้องที่มีผู้จอง/ผู้พักอยู่
            if ($blocked = $this->roomDeleteBlockedResponse([$id], 'ห้อง')) {
                return $blocked;
            }

            // soft delete — บิล/ใบเสร็จ/สัญญา/มิเตอร์ ยังอยู่ครบ
            $this->softDeleteRooms([$id]);

            DB::commit();
            return 1;
        } catch (QueryException $err) {
            DB::rollBack();
        }
        //
    }
    // public function water_electric_bill(Request $request)
    // {
    //     return view('setting/setting-waterElectricBill');
    // }
    public function water_electric_bill(Request $request)
    {
        $data['buildings'] = Building::where('ref_branch_id', session("branch_id"))->get();
        $data['floors'] = Floor::whereHas('building', function ($query) {
                                            $query->where('ref_branch_id', session("branch_id"));
                                        })->get();
        $data['page_url'] = 'setting/water-electric-bill';

        return view('setting/setting-waterElectricBill', $data);
    }
    public function water_electric_bill_datatable(Request $request)
    {
        $results = Room::leftJoin('floors', 'rooms.ref_floor_id', '=', 'floors.id')
                        ->leftJoin('buildings', 'floors.ref_building_id', '=', 'buildings.id')
                        ->whereHas('floor.building', function ($query) {
                            $query->where('ref_branch_id', session("branch_id"));
                        })
                        ->orderBy('buildings.id')->orderBy('floors.id')->orderBy('rooms.name') // เรียง ตึก → ชั้น → ห้อง (หัวกลุ่ม partials.floor-group-header)
                        ->select('rooms.*', 'buildings.id as fg_building_id', 'buildings.name as fg_building_name', 'floors.id as fg_floor_id', 'floors.name as fg_floor_name');
        
        if($request->building != "all"){
            $results = $results->Where('buildings.id', $request->building);
        }
        if($request->floor != "all"){
            $results = $results->Where('floors.id', $request->floor);
        }

        $limit = 15;
        if(@$request['limit']){
            $limit = $request['limit'];
        }
        // $data['prefix'] = [ 1 => 'บริษัท', 2 => 'นาย', 3 => 'นางสาว', 4 => 'นาง'];
        $results = $results->paginate(self::NO_PAGINATE_LIMIT, ['*'], 'page', 1); // ทั้งโปรเจ็คไม่แบ่งหน้า
        $results = $this->sortByFloorGroup($results, 'name'); // จัดกลุ่มชั้นแบบผังห้อง

        $data['list_data'] = $results;

        return view('setting/setting-waterElectricBill-table', $data);
    }

    public function water_bill_edit($id)
    {
        $data['page_url'] = 'water-electric-bill';
        $water_bill = Room::find($id);
        $data['water_bill'] = $water_bill;
        // ห้องที่ยังไม่กำหนดวิธีคิด (NULL/0 หรือโหมดที่ฟอร์มไม่มีให้เลือกแล้ว) → default คิดตามจริง (3)
        $how_water = (int) optional($water_bill)->how_to_cal_water;
        $data['how'] = [ in_array($how_water, [3, 4]) ? $how_water : 3 => 'checked' ];
        return view('setting/setting-waterBill-form', $data);
    }

    public function electric_bill_edit($id)
    {
        $data['page_url'] = 'water-electric-bill';
        $electric_bill = Room::find($id);
        $data['electric_bill'] = $electric_bill;
        if($electric_bill){
            $data['how'] = [$electric_bill->how_to_cal_ele => 'checked' ];
        }else{
            $data['how'] = [ 3 => 'checked' ];
        }
        return view('setting/setting-electricBill-form', $data);
    }

    public function water_bill_update(Request $request, $id)
    {
        
        try{
            $data_update['how_to_cal_water'] = $request->how_to_cal_water ?? 0;
            if($request->how_to_cal_water == 3){
                $data_update['water_baht_per_unit'] = $request->water_baht_per_unit ?? 0;
            }else{
                $data_update['water_baht_per_unit'] = $request->water_baht_per_unit_2 ?? 0;
            }

            $data_update['water_monthly_rental'] = $request->water_monthly_rental ?? 0;
            $data_update['minimum_water_bill'] = $request->minimum_water_bill ?? 0;
            
            $update = Room::whereIn('id', explode(',', $id))
                            ->update($data_update);
            
            DB::commit();
            return 1;
        } catch (QueryException $err) {
            DB::rollBack();
        }
    }
    public function electric_bill_update(Request $request, $id)
    {
        
        try{

            $data_update['how_to_cal_ele'] = $request->how_to_cal_ele ?? 0;
            if($request->how_to_cal_ele == 2){
                $data_update['ele_baht_per_unit'] = $request->ele_baht_per_unit ?? 0;
            }else{
                $data_update['ele_baht_per_unit'] = $request->ele_baht_per_unit_2 ?? 0;
            }

            $data_update['ele_monthly_rental'] = $request->ele_monthly_rental ?? 0;
            $data_update['minimum_ele_bill'] = $request->minimum_ele_bill ?? 0;
            
            $update = Room::whereIn('id', explode(',', $id))
                            ->update($data_update);
            
            DB::commit();
            return 1;
        } catch (QueryException $err) {
            DB::rollBack();
        }
    }
    public function service_discount(Request $request)
    {
        $data['page_url'] = 'setting/setting-serviceDiscount';
        return view('setting/setting-serviceDiscount', $data);
    }

    public function service_datatable(Request $request)
    {
        $data['building'] = Building::where('ref_branch_id',session("branch_id"))->get();
        // เรียง ชั้น → ตึก → ห้อง (จัดกลุ่มชั้นแบบผังห้อง)
        $data['list_data'] = $this->sortByFloorGroup($this->floorGroupRooms('room_has_service.service'), 'name');

        return view('setting/setting-service-table', $data);
    }
    public function get_service(Request $request)
    {
        $data['service'] = Service::where('ref_branch_id',session("branch_id"))->get();
        
        // $data['list_data'] = $results;

        return view('setting/setting-service-form-add', $data);
    }
    public function delete_service(Request $request)
    {
        $data['service'] = Service::where('ref_branch_id',session("branch_id"))->get();
        
        // $data['list_data'] = $results;

        return view('setting/setting-service-form-delete', $data);
    }
    public function service_room($id)
    {
        // $data['service_id'] = RoomHasService::where('ref_room_id', $id)->pluck('ref_service_id')->toArray();
        $data['service'] = Service::with(['room_has_service' => function ($query) use ($id) {
                                        $query->where('ref_room_id', $id);
                                    }])->where('ref_branch_id',session("branch_id"))->get();
        
        $data['room_id'] = $id;

        return view('setting/setting-service-view', $data);
    }

    public function service_insert(Request $request)
    {
        
        try{
            $insert = new Service;
            $insert->name  =  $request->name;
            $insert->price  =  $request->price;
            $insert->ref_branch_id  =  session("branch_id");
            $insert->save();
            
            DB::commit();
            return 1;
        } catch (QueryException $err) {
            DB::rollBack();
        }
        //
    }
    public function service_update(Request $request, $id)
    {
        // return 1;
        try{

            $update = Service::find($id);
            $update->name  =  $request->name;
            $update->price  =  $request->price;
            $update->save();
            
            DB::commit();
            return 1;
        } catch (QueryException $err) {
            DB::rollBack();
        }
    }
    public function service_room_update(Request $request)
    {
        try{
            $ref_room_id = explode(',',$request->ref_room_id);
            RoomHasService::whereIn('ref_room_id', $ref_room_id)->delete();
            if(@$ref_room_id){
                foreach($ref_room_id as $room_id){
                    if(@$request->ref_service_id){
                        foreach($request->ref_service_id as $id){
                            $price = $request->input('price.'.$id);
                            if($price === null || $price === ''){
                                $price = optional(Service::find($id))->price ?? 0;
                            }
                            $insert = new RoomHasService;
                            $insert->ref_room_id  =  $room_id;
                            $insert->ref_service_id  =  $id;
                            $insert->price  =  $price;
                            $insert->save();
                        }
                    }
                }

            }
            DB::commit();
            return 1;
        } catch (\Throwable $err) {
            DB::rollBack();
            return response()->json(['message' => $err->getMessage()], 500);
        }
    }
    public function service_on_room_delete(Request $request)
    {
        try{
            // return $request->ref_service_id;
            if($request->ref_service_id){
                RoomHasService::whereIn('ref_room_id', $request->id)->whereIn('ref_service_id', $request->ref_service_id)->delete();
            }
        // return 123;

            DB::commit();
            return 1;
        } catch (\Throwable $err) {
            DB::rollBack();
            return response()->json(['message' => $err->getMessage()], 500);
        }
        //
    }
    public function service_delete($id)
    {
        try{
            Service::destroy($id);
            RoomHasService::where('ref_service_id', $id)->delete();
            
            DB::commit();
            return 1;
        } catch (QueryException $err) {
            DB::rollBack();
        }
        //
    }

    /////////////////////////////////////////////////
    /////////////////////////////////////////////////
    
    public function discount_discount(Request $request)
    {
        $data['page_url'] = 'setting/setting-discountDiscount';
        return view('setting/setting-discountDiscount', $data);
    }

    public function discount_datatable(Request $request)
    {
        $data['building'] = Building::where('ref_branch_id',session("branch_id"))->get();
        // เรียง ชั้น → ตึก → ห้อง (จัดกลุ่มชั้นแบบผังห้อง)
        $data['list_data'] = $this->sortByFloorGroup($this->floorGroupRooms('room_has_discount.discount'), 'name');

        return view('setting/setting-discount-table', $data);
    }

    /**
     * ห้องทั้งหมดของสาขา (ตึก/ชั้นที่ยังไม่ถูกลบ) พร้อม fg_floor_name / fg_building_id สำหรับ sortByFloorGroup
     */
    private function floorGroupRooms($with)
    {
        return Room::with($with)
                    ->join('floors', 'rooms.ref_floor_id', '=', 'floors.id')
                    ->join('buildings', 'floors.ref_building_id', '=', 'buildings.id')
                    ->where('buildings.ref_branch_id', session("branch_id"))
                    ->whereNull('floors.deleted_at')
                    ->whereNull('buildings.deleted_at')
                    ->orderBy('buildings.id')->orderBy('floors.id')->orderBy('rooms.name')
                    ->select('rooms.*', 'buildings.id as fg_building_id', 'buildings.name as fg_building_name', 'floors.id as fg_floor_id', 'floors.name as fg_floor_name')
                    ->get();
    }
    public function get_discount(Request $request)
    {
        $data['discount'] = Discount::where('ref_branch_id',session("branch_id"))->get();

        return view('setting/setting-discount-form-add', $data);
    }
    public function delete_discount(Request $request)
    {
        $data['discount'] = Discount::where('ref_branch_id',session("branch_id"))->get();

        return view('setting/setting-discount-form-delete', $data);
    }
    public function discount_room($id)
    {
        // $data['discount_id'] = RoomHasDiscount::where('ref_room_id', $id)->pluck('ref_discount_id')->toArray();
        $data['discount'] = Discount::with(['room_has_discount' => function ($query) use ($id) {
                                        $query->where('ref_room_id', $id);
                                    }])->where('ref_branch_id',session("branch_id"))->get();
        $data['room_id'] = $id;

        return view('setting/setting-discount-view', $data);
    }

    public function discount_insert(Request $request)
    {
        
        try{
            $insert = new Discount;
            $insert->name  =  $request->name;
            $insert->price  =  $request->price;
            $insert->ref_branch_id  =  session("branch_id");
            $insert->save();
            
            DB::commit();
            return 1;
        } catch (QueryException $err) {
            DB::rollBack();
        }
        //
    }
    public function discount_update(Request $request, $id)
    {
        // return 1;
        try{

            $update = Discount::find($id);
            $update->name  =  $request->name;
            $update->price  =  $request->price;
            $update->save();
            
            DB::commit();
            return 1;
        } catch (QueryException $err) {
            DB::rollBack();
        }
    }
    public function discount_room_update(Request $request)
    {
        try{
            $ref_room_id = explode(',',$request->ref_room_id);
            RoomHasDiscount::whereIn('ref_room_id', $ref_room_id)->delete();
            if(@$ref_room_id){
                foreach($ref_room_id as $room_id){
                    if(@$request->ref_discount_id){
                    foreach($request->ref_discount_id as $id){
                        $price = $request->input('price.'.$id);
                        if($price === null || $price === ''){
                            $price = optional(Discount::find($id))->price ?? 0;
                        }
                        $insert = new RoomHasDiscount;
                        $insert->ref_room_id  =  $room_id;
                        $insert->ref_discount_id  =  $id;
                        $insert->price  =  $price;
                        $insert->save();
                            }
                    }
                }
            }
            DB::commit();
            return 1;
        } catch (\Throwable $err) {
            DB::rollBack();
            return response()->json(['message' => $err->getMessage()], 500);
        }
    }
    public function discount_on_room_delete(Request $request)
    {
        try{
            if($request->ref_discount_id){
                RoomHasDiscount::whereIn('ref_room_id', $request->id)->whereIn('ref_discount_id', $request->ref_discount_id)->delete();
            }
            DB::commit();
            return 1;
        } catch (\Throwable $err) {
            DB::rollBack();
            return response()->json(['message' => $err->getMessage()], 500);
        }
        //
    }
    public function discount_delete($id)
    {
        try{
            Discount::destroy($id);
            RoomHasDiscount::where('ref_discount_id', $id)->delete();
            
            DB::commit();
            return 1;
        } catch (QueryException $err) {
            DB::rollBack();
        }
        //
    }

    /////////////////////////////////////////////////
    /////////////////////////////////////////////////

    public function bank(Request $request)
    {
        
        $data['page_url'] = 'setting/bank';
        $data['bank'] = Bank::where('ref_branch_id',session("branch_id"))->get();

        return view('setting/setting-bank', $data);
    }
    public function bank_datatable(Request $request)
    {
        $results = Bank::where('ref_branch_id',session("branch_id"))->orderBy('id','DESC')->get();
        
        $data['list_data'] = $results;

        return view('setting/setting-bank-table', $data);
    }
    
    public function bank_insert(Request $request)
    {
        
        try{
            $insert = new Bank;
            $insert->bank  =  $request->bank;
            $insert->branch  =  $request->branch;
            $insert->bank_account_name  =  $request->bank_account_name;
            $insert->bank_account_number  =  $request->bank_account_number;
            $insert->remark  =  $request->remark;
            $insert->ref_branch_id  =  session("branch_id");
            $insert->save();
            
            DB::commit();
            return 1;
        } catch (QueryException $err) {
            DB::rollBack();
        }
        //
    }
    public function bank_edit($id)
    {
        $data['page_url'] = 'bank';
        $data['bank'] = Bank::find($id);
        return view('setting/setting-bank-form', $data);
    }
 

    public function bank_update(Request $request, $id)
    {
        
        try{

            $update = Bank::find($id);
            $update->bank  =  $request->bank;
            $update->branch  =  $request->branch;
            $update->bank_account_name  =  $request->bank_account_name;
            $update->bank_account_number  =  $request->bank_account_number;
            $update->remark  =  $request->remark;
            $update->save();
            
            DB::commit();
            return 1;
        } catch (QueryException $err) {
            DB::rollBack();
        }
    }
    public function bank_delete($id)
    {
        try{
            Bank::destroy($id);
            
            DB::commit();
            return 1;
        } catch (QueryException $err) {
            DB::rollBack();
        }
        //
    }
    
    /////////////////////////////////////////////////
    /////////////////////////////////////////////////

    public function asset(Request $request)
    {
        
        $data['page_url'] = 'setting/asset';
        $data['asset'] = Asset::get();

        return view('setting/setting-asset', $data);
    }
    public function asset_datatable(Request $request)
    {
        $results = Asset::orderBy('id','DESC')->get();
        
        $data['list_data'] = $results;

        return view('setting/setting-asset-table', $data);
    }
    
    public function asset_insert(Request $request)
    {
        
        try{
            $insert = new Asset;
            $insert->name  =  $request->name;
            $insert->fine  =  $request->fine;
            $insert->save();
            
            DB::commit();
            return 1;
        } catch (QueryException $err) {
            DB::rollBack();
        }
        //
    }
    public function asset_edit($id)
    {
        $data['page_url'] = 'asset';
        $data['asset'] = Asset::find($id);
        return view('setting/setting-asset-form', $data);
    }
 

    public function asset_update(Request $request, $id)
    {
        
        try{

            $update = Asset::find($id);
            $update->name  =  $request->name;
            $update->fine  =  $request->fine;
            $update->save();
            
            DB::commit();
            return 1;
        } catch (QueryException $err) {
            DB::rollBack();
        }
    }
    public function asset_delete($id)
    {
        try{
            Asset::destroy($id);
            
            DB::commit();
            return 1;
        } catch (QueryException $err) {
            DB::rollBack();
        }
        //
    }
    /////////////////////////////////////////////////
    /////////////////////////////////////////////////

    public function equipments(Request $request)
    {
        
        $data['page_url'] = 'setting/equipments';
        $data['equipments'] = Equipments::where('ref_branch_id',session("branch_id"))->get();

        return view('setting/setting-equipments', $data);
    }
    public function equipments_datatable(Request $request)
    {
        $results = Equipments::where('ref_branch_id', session("branch_id"))->orderBy('id', 'desc');
        
        $limit = $request['limit'] ?? 15;

        // $data['prefix'] = [ 1 => 'บริษัท', 2 => 'นาย', 3 => 'นางสาว', 4 => 'นาง'];
        $results = $results->paginate(self::NO_PAGINATE_LIMIT, ['*'], 'page', 1); // ทั้งโปรเจ็คไม่แบ่งหน้า
        $data['list_data'] = $results;

        return view('setting/setting-equipments-table', $data);
    }
    
    public function equipments_insert(Request $request)
    {
        
        try{
            $insert = new Equipments;
            $insert->code  =  $request->code;
            $insert->min_alert_quantity  =  $request->min_alert_quantity;
            $insert->name  =  $request->name;
            $insert->price  =  $request->price;
            $insert->detail  =  $request->detail;
            $insert->ref_branch_id  =  session("branch_id");
            if($request->file('image')){
                // return 123;
                    $request->validate([
                        'image' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
                    ],[
                        'image.required' => 'กรุณาเลือกรูปภาพ',
                        'image.image' => 'ไฟล์ที่เลือกต้องเป็นรูปภาพเท่านั้น',
                        'image.mimes' => 'รูปภาพต้องเป็นไฟล์ประเภท: jpeg, png, jpg, gif หรือ webp',
                        'image.max' => 'ขนาดไฟล์รูปภาพต้องไม่เกิน 2MB',
                    ]);
                $file = $request->file('image');
                $nameExtension = $file->getClientOriginalName();
                $extension = pathinfo($nameExtension, PATHINFO_EXTENSION);
                $img_name = pathinfo($nameExtension, PATHINFO_FILENAME);
                $path = "upload/equipments/";
                $image_name = $img_name.rand().'.'.$extension;
                $insert->image = $image_name;
                $file->move($path, $image_name);

            }
            $insert->save();
            
            DB::commit();
            return 1;
        } catch (QueryException $err) {
            DB::rollBack();
        }
        //
    }

    public function equipments_edit($id)
    {
        $data['page_url'] = 'equipments';
        $data['equipments'] = Equipments::find($id);
        return view('setting/setting-equipments-form', $data);
    }

    public function get_form_import($id)
    {
        $data['page_url'] = 'equipments';
        $data['equipments'] = Equipments::find($id);
        return view('setting/setting-equipments-import-form', $data);
    }

    public function get_history($id)
    {
        $data['page_url'] = 'equipments';
        $data['equipments'] = Equipments::where('ref_branch_id', session('branch_id'))->find($id);
        // ประวัติการเบิก/คืนสต็อก (บันทึกทุกครั้งที่ตัด/คืนสต็อก — EquipmentWithdrawHistory::log)
        $data['histories'] = \App\Models\EquipmentWithdrawHistory::with(['notificate', 'room', 'user'])
                                ->where('ref_equipment_id', $data['equipments'] ? $data['equipments']->id : 0)
                                ->orderBy('id', 'desc')
                                ->get();
        return view('setting/setting-equipments-history', $data);
    }

    public function equipments_update(Request $request, $id)
    {
        
        try{

            $update = Equipments::find($id);
            $update->code  =  $request->code;
            $update->min_alert_quantity  =  $request->min_alert_quantity;
            $update->name  =  $request->name;
            $update->price  =  $request->price;
            $update->detail  =  $request->detail;
            if($request->file('image')){
                // return 123;
                    $request->validate([
                        'image' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
                    ],[
                        'image.required' => 'กรุณาเลือกรูปภาพ',
                        'image.image' => 'ไฟล์ที่เลือกต้องเป็นรูปภาพเท่านั้น',
                        'image.mimes' => 'รูปภาพต้องเป็นไฟล์ประเภท: jpeg, png, jpg, gif หรือ webp',
                        'image.max' => 'ขนาดไฟล์รูปภาพต้องไม่เกิน 2MB',
                    ]);
                $file = $request->file('image');
                $nameExtension = $file->getClientOriginalName();
                $extension = pathinfo($nameExtension, PATHINFO_EXTENSION);
                $img_name = pathinfo($nameExtension, PATHINFO_FILENAME);
                $path = "upload/equipments/";
                $image_name = $img_name.rand().'.'.$extension;
                $update->image = $image_name;
                $file->move($path, $image_name);
            }
            $update->save();
            
            DB::commit();
            return 1;
        } catch (QueryException $err) {
            DB::rollBack();
        }
    }
    public function equipments_update_stock(Request $request, $id)
    {
        
        try{

            $update = Equipments::find($id);
            $update->quantity  =  $request->all_qty;
            $update->save();
            
            $insert = new EquipmentStockHistorys;
            $insert->ref_equipment_id  =  $id;
            $insert->qty  =  $request->new_qty;
            $insert->ref_user_id  =  \Illuminate\Support\Facades\Auth::id();
            $insert->save();

            DB::commit();
            return 1;
        } catch (QueryException $err) {
            DB::rollBack();
        }
    }
    public function equipments_delete($id)
    {
        try{
            Equipments::destroy($id);
            
            DB::commit();
            return 1;
        } catch (QueryException $err) {
            DB::rollBack();
        }
        //
    }
    
    /////////////////////////////////////////////////
    /////////////////////////////////////////////////

    public function blacklist(Request $request)
    {
        $this->blacklist_permission_check();

        $data['page_url'] = 'setting/blacklist';
        $data['renters'] = $this->blacklist_renter_options();

        return view('setting/setting-blacklist', $data);
    }
    public function blacklist_datatable(Request $request)
    {
        $this->blacklist_permission_check();

        $results = Renter::where('blacklist_status', 1)->orderBy('blacklist_date', 'desc');
        
        if(@$request->search){
            $results = $results->where(function ($query) use ($request) {
                                    $query->where('name','LIKE','%'.$request->search.'%')
                                        ->orWhere('surname','LIKE','%'.$request->search.'%')
                                        ->orWhere('phone','LIKE','%'.$request->search.'%')
                                        ->orWhere('id_card_number','LIKE','%'.$request->search.'%');
                                });
        }

        $limit = 15;
        if(@$request['limit']){
            $limit = $request['limit'];
        }
        $results = $results->paginate(self::NO_PAGINATE_LIMIT, ['*'], 'page', 1); // ทั้งโปรเจ็คไม่แบ่งหน้า
        
        $data['list_data'] = $results;

        return view('setting/setting-blacklist-table', $data);
    }

    // รายชื่อในช่อง "เลือกผู้เช่า" = ผู้เช่าของสาขาที่ล็อกอินอยู่ ที่ยังไม่ถูกขึ้นบัญชีดำ (เรียงตามชื่อ)
    private function blacklist_renter_options()
    {
        return Renter::where('blacklist_status', 0)
                        ->where('ref_branch_id', session("branch_id"))
                        ->orderBy('name')
                        ->orderBy('surname')
                        ->get();
    }

    // สิทธิ์เมนูบัญชีดำ (permission id 68) — sidemenu ซ่อนเมนูให้แล้ว แต่เปิด URL ตรง ๆ ได้ จึงต้องกันที่ controller ด้วย
    private function blacklist_permission_check()
    {
        $denied = PermissionGroupHasUserBranch::where('ref_user_id', Auth::id())
                        ->where('ref_branch_id', session('branch_id'))
                        ->where('ref_permission_id', 68)
                        ->where('status', 0)
                        ->first();

        if ($denied) {
            abort(403, 'ไม่มีสิทธิ์เข้าถึงเมนูบัญชีดำ');
        }
    }

    public function blacklist_insert(Request $request)
    {
        $this->blacklist_permission_check();

        $request->validate([
            'id' => 'required|exists:renters,id',
            'blacklist_detail' => 'nullable|string',
        ]);

        try{
            $update = Renter::find($request->id);
            $update->blacklist_detail  =  $request->blacklist_detail;
            $update->blacklist_status  =  1;
            $update->blacklist_date  =  Carbon::now();
            $update->save();
            
            DB::commit();
            return 1;
        } catch (\Throwable $err) {
            DB::rollBack();
            return response()->json(['status' => false, 'message' => $err->getMessage()], 500);
        }
    }
    public function blacklist_edit($id)
    {
        $this->blacklist_permission_check();

        $data['page_url'] = 'setting/blacklist';
        $data['renters'] = $this->blacklist_renter_options();
        $data['blacklist'] = Renter::findOrFail($id);
        return view('setting/setting-blacklist-form', $data);
    }
 

    public function blacklist_update(Request $request)
    {
        $this->blacklist_permission_check();

        $request->validate([
            'last_id' => 'required|exists:renters,id',
            'id' => 'required|exists:renters,id',
            'blacklist_detail' => 'nullable|string',
        ]);

        try{
            $update = Renter::find($request->last_id);
            $update_new = Renter::find($request->id);

            // เปลี่ยนตัวคนที่ถูกขึ้นบัญชีดำ → ปลดคนเก่าให้สะอาด (ล้างวันที่ด้วย เหมือนปุ่มลบ) แล้วคนใหม่เริ่มนับวันที่ใหม่
            if ($update->id != $update_new->id) {
                $update->blacklist_detail  =  null;
                $update->blacklist_status  =  0;
                $update->blacklist_date  =  null;
                $update->save();

                $update_new->blacklist_date  =  Carbon::now();
            }

            $update_new->blacklist_detail  =  $request->blacklist_detail;
            $update_new->blacklist_status  =  1;
            if (!$update_new->blacklist_date) {   // ข้อมูลเก่าที่ไม่มีวันที่ → เติมให้ ไม่งั้นตารางจะโชว์ 01/01/1970
                $update_new->blacklist_date  =  Carbon::now();
            }
            $update_new->save();
                
            DB::commit();
            return 1;
        } catch (\Throwable $err) {
            DB::rollBack();
            return response()->json(['status' => false, 'message' => $err->getMessage()], 500);
        }
    }
    public function blacklist_delete($id)
    {
        $this->blacklist_permission_check();

        if (!Auth::user()->isOwner()) {
            return 0;
        }

        try{
            $update = Renter::find($id);
            if (!$update) {
                DB::rollBack();
                return 0;
            }

            $update->blacklist_detail  =  null;
            $update->blacklist_status  =  0;
            $update->blacklist_date  =  null;
            $update->save();

            DB::commit();
            return 1;
        } catch (\Throwable $err) {
            DB::rollBack();
            return response()->json(['status' => false, 'message' => $err->getMessage()], 500);
        }
    }
    /////////////////////////////////////////////////    /////////////////////////////////////////////////

    public function company(Request $request)
    {
        
        $data['page_url'] = 'setting/company';
        $data['company'] = Company::where('ref_branch_id',session("branch_id"))->get();

        return view('setting/setting-company', $data);
    }
    public function company_datatable(Request $request)
    {
        $results = Company::where('ref_branch_id',session("branch_id"))->orderBy('id','DESC')->get();
        
        $data['list_data'] = $results;

        return view('setting/setting-company-table', $data);
    }
    
    public function company_insert(Request $request)
    {
        
        try{
            $insert = new Company;
            $insert->name  =  $request->name;
            $insert->detail  =  $request->detail;
            $insert->ref_branch_id  =  session("branch_id");
            $insert->save();
            
            DB::commit();
            return 1;
        } catch (QueryException $err) {
            DB::rollBack();
        }
        //
    }
    public function company_edit($id)
    {
        $data['page_url'] = 'company';
        $data['company'] = Company::find($id);
        return view('setting/setting-company-form', $data);
    }
 

    public function company_update(Request $request, $id)
    {
        
        try{

            $update = Company::find($id);
            $update->name  =  $request->name;
            $update->detail  =  $request->detail;
            $update->save();
            
            DB::commit();
            return 1;
        } catch (QueryException $err) {
            DB::rollBack();
        }
    }
    public function company_delete($id)
    {
        try{
            Company::destroy($id);
            
            DB::commit();
            return 1;
        } catch (QueryException $err) {
            DB::rollBack();
        }
        //
    }
    ////////////////////////////////////////////////////////
    ////////////////////////////////////////////////////////
    //    User User User User
    ////////////////////////////////////////////////////////
    ////////////////////////////////////////////////////////
    public function insert_user_has_branch(Request $request) // เพิ่ม บุคลากร จาก เบอร์โทร
    {
        try{
            // Validate required field
            if (empty($request->email)) {
                return "กรุณากรอกอีเมลหรือเบอร์โทรศัพท์เพื่อค้นหา";
            }
            
            // $user = User::where('email', $request->email)->first();
            $email_check = $request->email;
            $user = User::where(function ($query) use ($email_check) {
                $query->where('email', $email_check)
                ->orWhere('phone', $email_check);
            })
            ->first();
            
            if(!$user){
                return "ไม่พบบุคลากร";
            }
            $ref_position_id = $user->ref_position_id;
            $u_h_b = UserHasBranch::where('ref_user_id', $user->id)->where("ref_branch_id", session("branch_id"))->first();
            
            if($u_h_b){
                return "ไม่พบบุคลากร";
            }
            // return $user->id;
            $uhb = new UserHasBranch;
            $uhb->ref_user_id  =  $user->id;
            $uhb->ref_branch_id  =  session("branch_id");
            $uhb->ref_position_id  =  4;
            $uhb->save();

            // สิทธิ์เริ่มต้นตามตำแหน่ง (สร้างแถวที่ขาดให้ครบในตัว)
            PositionHasPermission::applyToUser($user->id, session("branch_id"), $uhb->ref_position_id);

            DB::commit();
            
            return 1;
        } catch (QueryException $err) {
            DB::rollBack();
        }
        //
    }
    public function insert_user_to_branch(Request $request) // สร้าง บุคลากร ด้วยตนเอง
    {
        try{
            // Validate required fields
            if (empty($request->name)) {
                return "กรุณากรอกชื่อพนักงาน";
            }
            // if (empty($request->salary)) {
            //     return "กรุณากรอกเงินเดือน";
            // }
            if (empty($request->phone)) {
                return "กรุณากรอกเบอร์โทรศัพท์";
            }
            if (empty($request->email)) {
                return "กรุณากรอกอีเมล";
            }
            if (empty($request->password)) {
                return "กรุณากรอกรหัสผ่าน";
            }
            
            $work_start_date = null;
            if($request->work_start_date){
                $work_start_date = Carbon::createFromFormat('d/m/Y', $request->work_start_date)->format('Y-m-d');
            }

            $ref_user_id = $request->ref_user_id;
            if($ref_user_id == null){
                $ref_user_id = 0;
            }

            $user = new User;
            $user->name  =  $request->name;
            $user->username  =  $request->username;
            // $user->salary  =  preg_replace('/\D/', '', $request->salary);
            $user->phone  =  $request->phone;
            $user->email  =  $request->email;
            $user->work_start_date  =  $work_start_date;
            $user->ref_position_id  =  $request->ref_position_id;
            $user->ref_user_id  =  $ref_user_id;
            $user->remark  =  $request->remark;
            // $user->ref_branch_id  =  session("branch_id");
            $user->password = Hash::make($request->password);
            $user->save();

            $uhb = new UserHasBranch;
            $uhb->ref_user_id  =  $user->id;
            $uhb->ref_branch_id  =  session("branch_id");
            $uhb->ref_position_id  =  $request->ref_position_id;
            $uhb->save();

            // สิทธิ์เริ่มต้นตามตำแหน่ง (สร้างแถวที่ขาดให้ครบในตัว)
            PositionHasPermission::applyToUser($user->id, session("branch_id"), $uhb->ref_position_id);

            DB::commit();

            return 1;
        } catch (QueryException $err) {
            DB::rollBack();
        }
    }
    public function update_user(Request $request, $id)
    {
        // แก้ข้อมูล/รหัสผ่าน/ตำแหน่ง/สิทธิ์ของผู้อื่นได้เฉพาะเจ้าของสาขา (เกณฑ์เดียวกับหน้า UserController::edit ที่เปิดฟอร์มนี้)
        if (!Auth::user()->isOwner()) {
            return response()->json([ "title"=> "เกิดข้อผิดพลาด", "text"=> "คุณไม่มีสิทธิ์ในการใช้งาน"], 403);
        }

        $pi = User::profileImageRules();
        $request->validate($pi['rules'], $pi['messages']);

        try{
            $work_start_date = Carbon::createFromFormat('d/m/Y', $request->work_start_date)->format('Y-m-d');

            $user = User::find($id);
            $user->applyProfileImage($request); // รูปประจำตัว (อัปโหลดใหม่ / ลบ)
            $user->name  =  $request->name;
            $user->username  =  $request->username;
            // $user->salary  =  preg_replace('/\D/', '', $request->salary);
            $user->phone  =  $request->phone;
            $user->email  =  $request->email;
            $user->work_start_date  =  $work_start_date;
            $user->ref_position_id  =  $request->ref_position_id;
            $user->remark  =  $request->remark;
            if(!empty($request->password)){
                $user->password = Hash::make($request->password);
            }
            $user->save();
            
            $uhb = UserHasBranch::where('ref_user_id',$id)->where('ref_branch_id', session("branch_id"))->first();
            $positionChanged = false;
            if ($uhb) {
                $positionChanged = (int) $uhb->ref_position_id !== (int) $request->ref_position_id;
                $uhb->ref_position_id  =  $request->ref_position_id;
                $uhb->save();
            }

            // เปลี่ยนตำแหน่ง → ตั้งสิทธิ์ตามค่าเริ่มต้นของตำแหน่งใหม่
            // (ฟอร์มแก้ไขโหลดค่าเริ่มต้นลง checkbox ให้แล้วตอนเปลี่ยนตำแหน่ง ถ้ามีส่วน Permission มาด้วย ค่าที่ติ๊กด้านล่างจะเป็นตัวตัดสินสุดท้าย)
            if ($positionChanged) {
                PositionHasPermission::applyToUser($id, session("branch_id"), $request->ref_position_id);
            }

            if ($request->has('permission_form')) {
                // จำกัดเฉพาะแถวของผู้ใช้คนนี้ในสาขานี้ (กันส่ง id แถวของคนอื่นมาเปิดสิทธิ์)
                // ไม่แตะกลุ่ม 3 (ใบเสร็จรับเงินแรกเข้า) เพราะหน้าฟอร์มซ่อนกลุ่มนี้ — เดิมบันทึกทีไรถูกปิดทุกครั้ง
                $rows = PermissionGroupHasUserBranch::where('ref_user_id', $id)
                            ->where('ref_branch_id', session("branch_id"))
                            ->where('ref_permission_group_id', '!=', 3);
                $checked = array_filter((array) $request->input('permission_id', []), 'is_numeric');

                (clone $rows)->update(['status' => 0]);
                if (!empty($checked)) {
                    (clone $rows)->whereIn('id', $checked)->update(['status' => 1]);
                }
            }

            DB::commit();
            return 1;
        } catch (QueryException $err) {
            DB::rollBack();
        }
    }
    
    public function room_layout_qr_code(Request $request)
    {
        $data['qr_code'] = QRCode::where('ref_branch_id', session("branch_id"))->get();
        $data['building'] = Building::with('floor')->where('ref_branch_id',session("branch_id"))->get(); // eager load floor ที่ view วนใช้ กัน N+1
        return view('setting/setting-roomLayout-qr-code', $data);
    }
    
    public function upload_qr_code(Request $request)
    {
            
        try{
            $request->validate([
                'qr_code' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            ],[
                'qr_code.required' => 'กรุณาเลือกรูปภาพ',
                'qr_code.image' => 'ไฟล์ที่เลือกต้องเป็นรูปภาพเท่านั้น',
                'qr_code.mimes' => 'รูปภาพต้องเป็นไฟล์ประเภท: jpeg, png, jpg, gif หรือ webp',
                'qr_code.max' => 'ขนาดไฟล์รูปภาพต้องไม่เกิน 2MB',
            ]);
            $qrc = new QRCode;            
            $qrc->ref_branch_id = session("branch_id");
            if($request->file('qr_code')){
                // return 123;
                $file = $request->file('qr_code');
                $nameExtension = $file->getClientOriginalName();
                $extension = pathinfo($nameExtension, PATHINFO_EXTENSION);
                $img_name = pathinfo($nameExtension, PATHINFO_FILENAME);
                $path = "upload/qr-code/";
                $image_name = $img_name.rand().'.'.$extension;

                $qrc->qr_code = $image_name;

            }
            $qrc->save();

            DB::commit();
            
            if(@$file) {
                @unlink("$path/$lastImage");
                $file->move($path, $image_name);
            }

            return 1;
        } catch (QueryException $err) {
            DB::rollBack();
        }
            
    }
    public function update_qr_code(Request $request)
    {
            
        try{
            Floor::query()->update(['qr_code' => ""]);
            foreach($request->floor as $key => $floor){
                $qrc = Floor::find($key);            
                $qrc->qr_code = $floor;
                $qrc->save();
            }
            
            DB::commit();
            
            return 1;
        } catch (QueryException $err) {
            DB::rollBack();
        }
            
    }
    public function delete_qr_code($id)
    {
        try{
            $qr_code = QRCode::find($id);
            $delete = QRCode::destroy(explode(',',$id));

            Floor::where('qr_code', $qr_code->qr_code)->update(['qr_code' => ""]);

            DB::commit();
            return true;
        } catch (QueryException $err) {
            DB::rollBack();
        }
        //
    }
    public function change_position(Request $request, $user_has_branch_id)
    {
        // เปลี่ยนตำแหน่งได้เฉพาะเจ้าของ และเฉพาะบุคลากรในสาขาปัจจุบัน (หน้าจอซ่อน dropdown แล้ว แต่ยิง URL ตรงได้)
        if (!Auth::user()->isOwner()) {
            return response()->json([ "title"=> "เกิดข้อผิดพลาด", "text"=> "คุณไม่มีสิทธิ์ในการใช้งาน"], 403);
        }
        try{
            // return $user->id;
            $uhb = UserHasBranch::where('id', $user_has_branch_id)->where('ref_branch_id', session("branch_id"))->first();
            if (!$uhb || $uhb->ref_user_id == Auth::id()) {
                return 0; // ไม่ใช่บุคลากรสาขานี้ หรือพยายามเปลี่ยนตำแหน่งตัวเอง (กันเจ้าของลดสิทธิ์ตัวเองจนไม่มีใครเป็นเจ้าของ)
            }
            $uhb->ref_position_id  =  $request->ref_position_id;
            $uhb->save();

            // สิทธิ์ของบุคลากรเปลี่ยนเป็นค่าเริ่มต้นของตำแหน่งใหม่
            PositionHasPermission::applyToUser($uhb->ref_user_id, session("branch_id"), $uhb->ref_position_id);

            DB::commit();

            return 1;
        } catch (QueryException $err) {
            DB::rollBack();
        }
        //
    }

    ////////////////////////////////////////////////////////
    //    สิทธิ์เริ่มต้นตามตำแหน่ง (หน้าบุคลากร → ปุ่ม "สิทธิ์ตามตำแหน่ง")
    ////////////////////////////////////////////////////////
    private function positionPermissionDenied()
    {
        if (!Auth::user()->isOwner()) {
            return response()->json([ "title"=> "เกิดข้อผิดพลาด", "text"=> "คุณไม่มีสิทธิ์ในการใช้งาน"], 403);
        }
        return null;
    }

    // ฟอร์ม checkbox สิทธิ์ของตำแหน่ง (โหลดเข้า modal)
    public function position_permission($position_id)
    {
        if ($denied = $this->positionPermissionDenied()) {
            return $denied;
        }
        $position = Position::find($position_id);
        if (!$position) {
            abort(404);
        }

        $defaults = PositionHasPermission::defaultsFor(session("branch_id"), $position->id);
        $groups = PermissionGroup::whereNotIn('id', PositionHasPermission::HIDDEN_GROUPS)->orderBy('id')->get();
        $perms = Permission::whereNotIn('ref_permission_group_id', PositionHasPermission::HIDDEN_GROUPS)
                    ->orderBy('ref_permission_group_id')->orderBy('id')->get()
                    ->groupBy('ref_permission_group_id');

        $data['position'] = $position;
        $data['defaults'] = $defaults;
        $data['groups'] = $groups;
        $data['perms'] = $perms;
        $data['user_count'] = UserHasBranch::where('ref_branch_id', session("branch_id"))
                                ->where('ref_position_id', $position->id)
                                ->where('ref_user_id', '!=', Auth::id())
                                ->count();
        return view('user/position-permission', $data);
    }

    // ค่าเริ่มต้นของตำแหน่งแบบ JSON [permission_id => status] — ใช้ในฟอร์มแก้ไขบุคลากรตอนเปลี่ยนตำแหน่ง
    public function position_permission_defaults($position_id)
    {
        if ($denied = $this->positionPermissionDenied()) {
            return $denied;
        }
        return response()->json(PositionHasPermission::defaultsFor(session("branch_id"), (int) $position_id));
    }

    public function position_permission_update(Request $request, $position_id)
    {
        if ($denied = $this->positionPermissionDenied()) {
            return $denied;
        }
        $position = Position::find($position_id);
        if (!$position) {
            return "ไม่พบตำแหน่ง";
        }
        try{
            $checked = array_filter((array) $request->input('permission_id', []), 'is_numeric');
            PositionHasPermission::saveFor(session("branch_id"), $position->id, $checked);

            // นำไปใช้กับบุคลากรตำแหน่งนี้ที่มีอยู่แล้วในสาขาทันที (ยกเว้นตัวเอง กันล็อกสิทธิ์ตัวเอง)
            $userIds = UserHasBranch::where('ref_branch_id', session("branch_id"))
                            ->where('ref_position_id', $position->id)
                            ->where('ref_user_id', '!=', Auth::id())
                            ->pluck('ref_user_id');
            foreach ($userIds as $uid) {
                PositionHasPermission::applyToUser($uid, session("branch_id"), $position->id);
            }

            DB::commit();
            return 1;
        } catch (QueryException $err) {
            DB::rollBack();
            return "เกิดข้อผิดพลาด";
        }
    }

    public function delete_user_in_branch($id)
    {
        // นำบุคลากรออกจากสาขาได้เฉพาะเจ้าของ เฉพาะแถวของสาขาปัจจุบัน และห้ามลบตัวเอง
        if (!Auth::user()->isOwner()) {
            return response()->json([ "title"=> "เกิดข้อผิดพลาด", "text"=> "คุณไม่มีสิทธิ์ในการใช้งาน"], 403);
        }
        try{
            $rows = UserHasBranch::whereIn('id', explode(',', $id))
                        ->where('ref_branch_id', session("branch_id"))
                        ->where('ref_user_id', '!=', Auth::id())
                        ->get(['id', 'ref_user_id']);
            $user = UserHasBranch::destroy($rows->pluck('id')->all());
            // ลบแถวสิทธิ์ของสาขานี้ไปด้วย (ไม่ให้ค้างเป็นข้อมูลกำพร้า)
            PermissionGroupHasUserBranch::whereIn('ref_user_id', $rows->pluck('ref_user_id')->all())
                        ->where('ref_branch_id', session("branch_id"))
                        ->delete();
            DB::commit();
            return true;
        } catch (QueryException $err) {
            DB::rollBack();
        }
        //
    }
    /////////////////////////////////////////////////
    
    public function insert_electricity_bill(Request $request)
    {
        return $this->insert_utility_bill(Electricity::class, $request, 'ค่าไฟฟ้า', 'หน่วย');
    }
    /////////////////////////////////////////////////

    public function insert_water_bill(Request $request)
    {
        return $this->insert_utility_bill(Water::class, $request, 'ค่าน้ำประปา', 'หน่วย');
    }

    // บันทึกการชำระค่าน้ำ/ค่าไฟ (หน้าวิเคราะห์) + สร้างรายจ่ายในรายรับ-รายจ่ายอัตโนมัติ
    //   รายจ่ายสร้างแบบเดียวกับฟอร์มรายจ่ายใน IncomeExpensesController::store (มีใบเสร็จ + แถวรายการ discount=1)
    //   เพื่อให้หน้ารายรับ-รายจ่าย พิมพ์/ยกเลิกใบเสร็จได้เหมือนรายจ่ายอื่น
    //   ผูกกันด้วย waters/electricitys.ref_income_expense_id (database/sql/utility_expense_link.sql)
    private function insert_utility_bill($model, Request $request, $label_prefix, $unit_text)
    {
        try{
            $payment_date = Carbon::createFromFormat('d/m/Y', $request->payment_date)->format('Y-m-d');
            // เดือนที่เลือกบนหน้าวิเคราะห์ตอนทำรายการ (YYYY-MM) — รายการจะแสดงในเดือนนี้ ไม่ใช่เดือนของวันที่จ่าย
            try {
                $bill_month = Carbon::createFromFormat('!Y-m', (string) $request->month)->startOfMonth();
            } catch (\Exception $e) {
                $bill_month = Carbon::parse($payment_date)->startOfMonth();
            }
            $insert = new $model;
            $insert->bill_month = $bill_month->format('Y-m-d');
            $insert->use_unit = $request->use_unit;
            $insert->amount = $request->amount;
            $insert->payment_date = $payment_date;
            $insert->ref_branch_id = session("branch_id");
            $slip = null;
            if($request->file('slip')){
                    $request->validate([
                        'slip' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
                    ],[
                        'slip.required' => 'กรุณาเลือกรูปภาพ',
                        'slip.image' => 'ไฟล์ที่เลือกต้องเป็นรูปภาพเท่านั้น',
                        'slip.mimes' => 'รูปภาพต้องเป็นไฟล์ประเภท: jpeg, png, jpg, gif หรือ webp',
                        'slip.max' => 'ขนาดไฟล์รูปภาพต้องไม่เกิน 2MB',
                    ]);
                $file = $request->file('slip');
                $nameExtension = $file->getClientOriginalName();
                $extension = pathinfo($nameExtension, PATHINFO_EXTENSION);
                $img_name = pathinfo($nameExtension, PATHINFO_FILENAME);
                $path = "upload/slip/";
                $slip = $img_name.rand().'.'.$extension;
                $insert->slip = $slip;
            }
            $insert->save();

            // ---- รายจ่าย (รายรับ-รายจ่าย) ----
            // วันที่รายจ่าย = วันที่จ่ายจริง (เดิมลงเป็นวันสุดท้ายของเดือนก่อน ทำให้ไม่ขึ้นในเดือนที่จ่าย)
            // รายละเอียด = ค่าน้ำ/ไฟ "เดือนก่อนหน้า" ของเดือนที่เลือกตอนทำรายการ (จ่ายเดือนนี้ = ค่าที่ใช้ของเดือนก่อน)
            $expense_date = $payment_date;
            $usage_month = $bill_month->copy()->subMonth()->format('m/Y');
            $label = $label_prefix.' เดือน '.$usage_month
                    .' ('.number_format((float) $request->use_unit).' '.$unit_text.')';

            $expense = new IncomeExpenses;
            $expense->type = 2; // รายจ่าย
            $expense->label = $label;
            $expense->amount = $request->amount ?? 0;
            $expense->payment_channel = 0;
            $expense->time = date('H:i');
            $expense->date = $expense_date; // วันที่จ่ายจริง
            $expense->ref_category_id = 1; // ค่าเริ่มต้นเดียวกับ IncomeExpensesController::store
            $expense->ref_room_id = 0;     // รายจ่ายของ Office (ไม่ผูกห้อง)
            $expense->remark = 'บันทึกจากหน้าวิเคราะห์'.$label_prefix;
            $expense->ref_branch_id = session("branch_id");
            $expense->ref_user_id = Auth::id();
            if($slip){
                $expense->proof_of_payment = $slip; // คัดลอกสลิปไปไว้ upload/expenses ด้านล่าง
            }
            $expense->save();

            $receipt = new Receipt;
            $receipt->receipt_number = $this->generateUtilityReceiptCode();
            $receipt->ref_room_id = 0;
            $receipt->ref_rent_bill_id = 0;
            $receipt->ref_contract_id = 0;
            $receipt->ref_renter_id = 0;
            $receipt->payment_format = 0;
            $receipt->payment_channel = 0;
            $receipt->ref_bank_id = 0;
            $receipt->transfer_time = 0;
            $receipt->payment_date = $payment_date;
            $receipt->amount = 0;
            $receipt->ref_type_id = 0;
            $receipt->evidence_of_money_transfer = '';
            $receipt->ref_user_id = Auth::id();
            $receipt->save();

            $expense->ref_receipt_id = $receipt->id;
            $expense->save();

            $pay_list = new PaymentList;
            $pay_list->title = $label;
            $pay_list->price = $request->amount ?? 0;
            $pay_list->ref_payment_id = $receipt->id;
            $pay_list->document_type = 2; // Receipt
            $pay_list->discount = 1;      // รายจ่าย (เหมือนฟอร์มรายจ่าย)
            $pay_list->save();

            $insert->ref_income_expense_id = $expense->id;
            $insert->save();

            if(@$file){
                $file->move($path, $slip);
                // สลิปของรายจ่าย ใช้ไฟล์เดียวกัน (หน้ารายรับ-รายจ่ายอ่านจาก upload/expenses)
                if(!is_dir(public_path('upload/expenses'))){
                    @mkdir(public_path('upload/expenses'), 0775, true);
                }
                @copy(public_path($path.$slip), public_path('upload/expenses/'.$slip));
            }

            DB::commit();

            return true;
        } catch (QueryException $err) {
            DB::rollBack();
            return false;
        }
    }
    // เลขใบเสร็จรูปแบบเดียวกับ IncomeExpensesController::generateReceiptCode
    // (ไม่เรียกข้าม controller — ไฟล์ controller มี DB::beginTransaction() ระดับไฟล์ โหลดซ้อนแล้ว transaction ซ้อน)
    private function generateUtilityReceiptCode()
    {
        $year = Carbon::now()->year;
        $month = Carbon::now()->month;
        $yearMonth = $year . str_pad($month, 2, '0', STR_PAD_LEFT);

        $latestReceipt = Receipt::whereYear('created_at', $year)
                                ->whereMonth('created_at', $month)
                                ->latest('id')
                                ->first();

        $sequence = $latestReceipt ? ((int) substr($latestReceipt->receipt_number, -6)) + 1 : 1;
        return 'RE' . $yearMonth . str_pad($sequence, 6, '0', STR_PAD_LEFT);
    }
    /////////////////////////////////////////////////
    // ยกเลิกรายการชำระเงินค่าน้ำ/ค่าไฟ (หน้าวิเคราะห์) — ตารางไม่มีคอลัมน์สถานะ จึงลบรายการออก
    // ไฟล์สลิปเก็บไว้ไม่ลบ (กันลบผิดแล้วกู้ไม่ได้)
    // รายจ่ายที่ผูกไว้ → ยกเลิกใบเสร็จ (แถวยังอยู่ในรายรับ-รายจ่าย ขึ้น "ยกเลิกแล้ว" และไม่นับยอด)
    public function cancel_water_bill($id)
    {
        return $this->cancel_utility_bill(Water::class, $id);
    }
    public function cancel_electricity_bill($id)
    {
        return $this->cancel_utility_bill(Electricity::class, $id);
    }
    private function cancel_utility_bill($model, $id)
    {
        try{
            $row = $model::where('ref_branch_id', session("branch_id"))->find($id); // เฉพาะสาขาปัจจุบัน
            if(!$row){
                DB::rollBack();
                return response()->json(['message' => 'ไม่พบรายการชำระเงิน'], 404);
            }

            if($row->ref_income_expense_id){
                $expense = IncomeExpenses::where('ref_branch_id', session("branch_id"))->find($row->ref_income_expense_id);
                $receipt = optional($expense)->receipt;
                if($receipt && $receipt->ref_status_id != 0){
                    $receipt->ref_status_id = 0; // 0 = ยกเลิก (เหมือน IncomeExpensesController::cancel_receipt)
                    $receipt->ref_user_cancel_id = Auth::id();
                    $receipt->cancel_remark = 'ยกเลิกรายการชำระเงินจากหน้าวิเคราะห์';
                    $receipt->save();
                }
            }

            $row->delete();

            DB::commit();
            return true;
        } catch (QueryException $err) {
            DB::rollBack();
            return false;
        }
    }
}
