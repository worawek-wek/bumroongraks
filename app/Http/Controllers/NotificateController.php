<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Models\Renter;
use App\Models\CreditRenter;
use App\Models\Position;
use App\Models\Branch;
use App\Models\Notificate;
use App\Models\Equipments;
use App\Models\EquipmentWithdrawHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Mpdf\Mpdf;

DB::beginTransaction();

class NotificateController extends Controller
{
    
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
        // สร้าง instance ของ mPDF
        
    public function index()
    {

        $data['page_url'] = 'notificate';
        $data['page'] = 'สรุปการแจ้ง';
        // จำนวนการแจ้งแต่ละประเภท สำหรับป้ายตัวเลขบนแท็บ
        $data['type_counts'] = Notificate::inBranch()->visibleTypes()->selectRaw('type, COUNT(*) as total')->groupBy('type')->pluck('total', 'type');
        // นับตามสถานะ — สถานะ 0 ของหมวดที่ไม่ใช่แจ้งซ่อม = "ปกติ" (key -1) ไม่นับเป็นรอช่างอนุมัติ
        $data['status_counts'] = Notificate::inBranch()->visibleTypes()->selectRaw('(CASE WHEN approve = 0 AND type <> ' . Notificate::TYPE_REPAIR . ' THEN -1 ELSE approve END) as st, COUNT(*) as total')->groupBy('st')->pluck('total', 'st');
        $data['room'] = Room::whereHas('floor.building', function ($query) {
                                    $query->where('ref_branch_id', session("branch_id"));
                                })->get();
        $data['equipments'] = Equipments::where('ref_branch_id', session('branch_id'))->orderBy('name')->get(); // ฟอร์มแจ้งซ่อม
        // $data['title'] = 'Profile';
        
        return view('notificate/index', $data);
    }

    public function profile($id = null)
    {
        if($id){
            $user = CreditRenter::find($id);
        }else{
            $user = Auth::user();
        }

        $user->birthday_th = $this->ChangeDateToTH($user->birthday);
        ////////////////////// แปลงรูปแบบวันเกิดเป็น ไทย

        $user->position_name = Position::find($user->ref_position_id)->position_name;
        $data['page_url'] = 'notificate';
        $data['title'] = 'Profile';
        $data['notificate'] = $user;
        
        return view('notificate/profile', $data);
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

    public function datatable(Request $request)
    {
        $results = Notificate::inBranch()->visibleTypes()->with(['equipment', 'user', 'approver', 'closer'])->orderBy('id','DESC'); // เฉพาะหมวดที่มีสิทธิ์ (สิทธิ์ 71-74)
        // แท็บประเภทการแจ้งด้านบน (ว่าง = ทั้งหมด)
        if (array_key_exists((int) $request->noti_type, Notificate::TYPES)) {
            $results = $results->where('type', (int) $request->noti_type);
        }
        // กรองสถานะ (ว่าง = ทั้งหมด) — 0 รอช่างอนุมัติ 1 อนุมัติ 2 เสร็จสิ้น 3 ยกเลิก
        if ($request->noti_status !== null && $request->noti_status !== '' && array_key_exists((int) $request->noti_status, Notificate::STATUSES)) {
            $results = $results->where('approve', (int) $request->noti_status);
            if ((int) $request->noti_status === Notificate::STATUS_PENDING) {
                $results = $results->where('type', Notificate::TYPE_REPAIR); // รอช่างอนุมัติ มีแค่แจ้งซ่อม (หมวดอื่นสถานะ 0 = ปกติ)
            }
        }
        if (trim((string) $request->search) !== '') {
            $kw = '%'.trim($request->search).'%';
            $results = $results->where(function ($q) use ($kw) {
                $q->where('title', 'LIKE', $kw)->orWhere('detail', 'LIKE', $kw)->orWhere('tech_detail', 'LIKE', $kw)
                  ->orWhereHas('room', fn ($r) => $r->where('name', 'LIKE', $kw));
            });
        }

        // if(@$request->search){
        //     $results = $results->orWhere(function ($query) use ($request) {
        //                             $query->where('name','LIKE','%'.$request->search.'%')
        //                                 ->orWhere('email','LIKE','%'.$request->search.'%')
        //                                 ->orWhere('salary','LIKE','%'.$request->search.'%')
        //                                 ->orWhere('phone','LIKE','%'.$request->search.'%')
        //                                 ->orWhere('remark','LIKE','%'.$request->search.'%');
        //                         });
        // }

        $limit = 15;
        if(@$request['limit']){
            $limit = $request['limit'];
        }

        $results = $results->paginate(self::NO_PAGINATE_LIMIT, ['*'], 'page', 1); // ทั้งโปรเจ็คไม่แบ่งหน้า
        // เรียง ชั้น → ตึก → ห้อง (จัดกลุ่มชั้นแบบผังห้อง) ; ในห้องเดียวกันคงลำดับเดิม (ล่าสุดก่อน)
        $results->getCollection()->load('room.floor')->each(function ($row) {
            $row->fg_floor_name = optional(optional($row->room)->floor)->name;
            $row->fg_building_id = optional(optional($row->room)->floor)->ref_building_id;
            $row->fg_room_name = optional($row->room)->name;
        });
        $results = $this->sortByFloorGroup($results, 'fg_room_name');
        // return $results->items();
        // dd($results);
        $data['list_data'] = $results->appends(request()->query());
        $data['query'] = request()->query();
        $data['query']['limit'] = $limit;

        $data['list_data'] = $results;

        return view('notificate/table', $data);
    }
    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $data['title'] = 'Add New Employee';
        $data['branch'] = Branch::get();
        $data['position'] = Position::get();
        $data['work_shift'] = Work_shift::get();
        $data['schedule'] = Schedule::get();
        $data['leave'] = Leave::get();
        $data['boss'] = CreditRenter::get();
        $data['action'] = route('notificate.store');
        $data['notificate'] = [
                            'leave_just_id' => ["1","2","3","9"],
                            'leave_id_number' => ["1"=>"6","2"=>"30","3"=>"6","9"=>"10"]
                        ];
        // return $data['notificate'];
        return view('notificate/form', $data);
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        try{
            // หมวดหมู่การแจ้ง 1=ซ่อมแซม 2=ทำความสะอาด 3=ย้ายออก 4=ฉุกเฉิน (Notificate::TYPES) — ค่าแปลก ๆ ถือเป็นซ่อมแซม
            $type = array_key_exists((int) $request->type, Notificate::TYPES) ? (int) $request->type : Notificate::TYPE_REPAIR;
            if (!Notificate::canSeeType($type)) { // สิทธิ์แยกหมวด 71-74
                return response()->json(['message' => 'ไม่มีสิทธิ์'.(Notificate::TYPES[$type]['label'] ?? 'การแจ้ง')], 422);
            }

            // อุปกรณ์ + ตัดสต็อกอัตโนมัติ เฉพาะ "แจ้งซ่อมแซม" — หมวดอื่นไม่รับอุปกรณ์ (ฟอร์มซ่อนช่องไว้)
            $equipmentId = 0; // 0 = ไม่มีอุปกรณ์
            $qty = 0;
            if ($type === Notificate::TYPE_REPAIR && $request->ref_equipment_id) {
                $equipment = Equipments::where('ref_branch_id', session('branch_id'))->lockForUpdate()->find($request->ref_equipment_id);
                $qty = (int) $request->qty;
                if (!$equipment) {
                    return response()->json(['message' => 'ไม่พบอุปกรณ์ที่เลือก'], 422);
                }
                if ($qty < 1) {
                    return response()->json(['message' => 'กรุณาระบุจำนวนอุปกรณ์อย่างน้อย 1'], 422);
                }
                if ($qty > (int) $equipment->quantity) {
                    return response()->json(['message' => 'อุปกรณ์ "'.$equipment->name.'" คงเหลือ '.(int) $equipment->quantity.' ไม่พอเบิก '.$qty], 422);
                }
                $equipment->quantity = (int) $equipment->quantity - $qty;
                $equipment->save();
                $equipmentId = $equipment->id;
            }

            $insert = new Notificate;
            $insert->ref_room_id  =  $request->ref_room_id;
            $insert->ref_equipment_id  =  $equipmentId;
            $insert->ref_user_id  =  Auth::id();
            $insert->type  =  $type;
            $insert->approve  =  Notificate::STATUS_PENDING; // รอช่างอนุมัติ
            $insert->qty  =  $qty;
            $insert->title  =  $request->title;
            $insert->detail  =  $request->detail;
            $insert->move_out_date  =  $request->move_out_date ?: null; // วันที่ต้องการแจ้งออก (เฉพาะ "แจ้งย้ายออก" type 3, ไม่บังคับ)
            
            if ($request->hasFile('image_notificate')) {
                // return 123;
                    $request->validate([
                        'image_notificate' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
                    ],[
                        'image_notificate.required' => 'กรุณาเลือกรูปภาพ',
                        'image_notificate.image' => 'ไฟล์ที่เลือกต้องเป็นรูปภาพเท่านั้น',
                        'image_notificate.mimes' => 'รูปภาพต้องเป็นไฟล์ประเภท: jpeg, png, jpg, gif หรือ webp',
                        'image_notificate.max' => 'ขนาดไฟล์รูปภาพต้องไม่เกิน 2MB',
                    ]);
                $file = $request->file('image_notificate');
                $nameExtension = $file->getClientOriginalName();
                $extension = pathinfo($nameExtension, PATHINFO_EXTENSION);
                $img_name = pathinfo($nameExtension, PATHINFO_FILENAME);
                $path = "upload/notificate/";
                $image_name = $img_name.rand().'.'.$extension;
                $insert->image  =  $image_name;
                $file->move($path, $image_name);
            }
            $insert->save();

            // ตัดสต็อกแล้ว → บันทึกประวัติการเบิก
            EquipmentWithdrawHistory::log($equipmentId, $qty, $insert, 'เบิก (แจ้งซ่อม)');

            DB::commit();
            return 1;
        } catch (QueryException $err) {
            DB::rollBack();
        }
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        \App\Support\Perm::authorize(\App\Support\Perm::NOTIFICATE, "ดูข้อมูลการแจ้ง");
        //
        $data['page_url'] = 'notificate';
        $data['notificate'] = Notificate::visibleTypes()->with(['room', 'equipment', 'user', 'approver', 'closer'])->findOrFail($id); // หมวดที่ไม่มีสิทธิ์ = 404
        // ช่างอนุมัติ = ฟอร์มแก้ไขได้ (ห้อง/อุปกรณ์/จำนวน/เรื่อง/รายละเอียด) ก่อนกดอนุมัติ
        if ($data['notificate']->canApprove(Auth::user())) {
            $data['rooms'] = Room::whereHas('floor.building', function ($q) {
                                $q->where('ref_branch_id', session('branch_id'));
                            })->orderBy('name')->get();
            $data['equipments'] = Equipments::where('ref_branch_id', session('branch_id'))->orderBy('name')->get();
        }

        return view('room/notificate-detail', $data);

    }

    // แจ้งเตือนลอย (position:fixed ทุกหน้า — partials/notificate-alerts) ดึงทุก 30 วิ
    //   ช่างซ่อม = การแจ้งที่รออนุมัติ ; ธุระการ = การแจ้งที่ช่างอนุมัติแล้ว รอกดเสร็จสิ้น/ยกเลิก
    public function alerts()
    {
        if (\App\Support\Perm::denied(\App\Support\Perm::NOTIFICATE)) { return response()->json(["count" => 0, "ids" => [], "html" => ""]); }
        $user = Auth::user();
        $isTech = \App\Models\Position::isTechnician($user);
        $query = Notificate::inBranch()->visibleTypes($user)->with(['room', 'equipment', 'approver'])->orderBy('id', 'DESC');
        if ($isTech) {
            $query->where('approve', Notificate::STATUS_PENDING)->where('type', Notificate::TYPE_REPAIR);
        } elseif (Notificate::isClerk($user)) { // ธุรการ / เจ้าของ
            $query->where('approve', Notificate::STATUS_APPROVED);
        } else { // ตำแหน่งอื่นไม่มีแจ้งเตือนลอย
            return response()->json(['count' => 0, 'ids' => [], 'html' => '']);
        }
        $items = $query->limit(50)->get();

        return response()->json([
            'count' => $items->count(),
            'ids'   => $items->pluck('id'),
            'html'  => view('partials.notificate-alert-items', ['items' => $items, 'is_tech' => $isTech, 'user' => $user])->render(),
        ]);
    }

    // ธุระการกด "เสร็จสิ้น" (หลังช่างอนุมัติ)
    public function complete($id)
    {
        \App\Support\Perm::authorize(\App\Support\Perm::NOTIFICATE_EDIT, "ปิดงานการแจ้ง");
        $noti = Notificate::inBranch()->visibleTypes()->find($id);
        if (!$noti) return response()->json(['message' => 'ไม่พบการแจ้ง'], 404);
        if (!$noti->canComplete(Auth::user())) {
            return response()->json(['message' => 'ไม่สามารถกดเสร็จสิ้นได้ (ต้องให้ช่างอนุมัติก่อน และช่างซ่อมกดเสร็จสิ้นเองไม่ได้)'], 422);
        }
        $this->updateNotificate($noti->id, [
            'approve'   => Notificate::STATUS_DONE,
            'closed_by' => Auth::id(),
            'closed_at' => now(),
        ]);
        DB::commit();
        return 1;
    }

    // notificates.created_at มี ON UPDATE CURRENT_TIMESTAMP — ต้องเขียน created_at = created_at ทุกครั้งที่อัปเดต
    // ไม่งั้นวันที่แจ้งเปลี่ยนเป็นวันที่กดอนุมัติ/ปิดงาน (Eloquent save() ข้ามคอลัมน์ที่ไม่เปลี่ยน จึงใช้ query update)
    private function updateNotificate($id, array $fields)
    {
        Notificate::whereKey($id)->update($fields + ['created_at' => DB::raw('created_at')]);
    }

    // ธุระการกด "ยกเลิก" (ก่อนหรือหลังช่างอนุมัติ) — คืนอุปกรณ์ที่ตัดสต็อกไปตอนแจ้ง
    public function cancel($id)
    {
        \App\Support\Perm::authorize(\App\Support\Perm::NOTIFICATE_EDIT, "ยกเลิกการแจ้ง");
        try {
            $noti = Notificate::inBranch()->visibleTypes()->lockForUpdate()->find($id);
            if (!$noti) return response()->json(['message' => 'ไม่พบการแจ้ง'], 404);
            if (!$noti->canCancel(Auth::user())) {
                return response()->json(['message' => 'ไม่สามารถยกเลิกการแจ้งนี้ได้'], 422);
            }
            if ((int) $noti->ref_equipment_id > 0 && (int) $noti->qty > 0) {
                $equipment = Equipments::lockForUpdate()->find($noti->ref_equipment_id);
                if ($equipment) {
                    $equipment->quantity = (int) $equipment->quantity + (int) $noti->qty;
                    $equipment->save();
                    EquipmentWithdrawHistory::log($equipment->id, -(int) $noti->qty, $noti, 'คืนสต็อก (ยกเลิกการแจ้ง)');
                }
            }
            $this->updateNotificate($noti->id, [
                'approve'   => Notificate::STATUS_CANCEL,
                'closed_by' => Auth::id(),
                'closed_at' => now(),
            ]);
            DB::commit();
            return 1;
        } catch (\Throwable $err) {
            DB::rollBack();
            throw $err;
        }
    }
    public function ChangeDateFormat($date)
    { 
        $dateCreate = date_create_from_format('d F, Y', $date);
        $formattedDate = date_format($dateCreate, 'Y-m-d');
        return $formattedDate;
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    
     public function edit($id)
     {
        $data['page_url'] = 'notificate';
        $data['position'] = Position::get();
        $data['notificate'] = CreditRenter::find($id);
        return view('notificate/view', $data);
     }
 

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function approve(Request $request, $id)
    {
        
        try{

            $update = Notificate::inBranch()->visibleTypes()->find($id);
            if (!$update) return response()->json(['message' => 'ไม่พบการแจ้ง'], 404);
            // แจ้งซ่อม = ช่างซ่อม (หรือเจ้าของ) เท่านั้น ; หมวดอื่น = สิทธิ์ 69 เหมือนเดิม — ดู Notificate::canApprove
            if (!$update->canApprove(Auth::user())) {
                return response()->json(['message' => 'ไม่มีสิทธิ์อนุมัติ หรือการแจ้งนี้ไม่ได้อยู่ในสถานะรออนุมัติ'], 422);
            }
            // ช่างแก้รายละเอียดในฟอร์มก่อนอนุมัติ — ห้อง / เรื่องที่แจ้ง บังคับกรอก
            // รายละเอียดแยก 2 ช่อง: detail = ธุรการ (ช่างแก้ไม่ได้), tech_detail = ช่างซ่อม (บังคับกรอกเฉพาะแจ้งซ่อมแซม)
            $roomId     = (int) $request->ref_room_id;
            $title      = trim((string) $request->title);
            $techDetail = trim((string) $request->tech_detail);
            $roomOk = $roomId && Room::whereKey($roomId)->whereHas('floor.building', function ($q) {
                            $q->where('ref_branch_id', session('branch_id'));
                        })->exists();
            if (!$roomOk || $title === '') {
                return response()->json(['message' => 'กรุณากรอก ห้อง และเรื่องที่แจ้ง ให้ครบ'], 422);
            }
            if ((int) $update->type === Notificate::TYPE_REPAIR && $techDetail === '') {
                return response()->json(['message' => 'กรุณากรอกรายละเอียด (ช่างซ่อม)'], 422);
            }

            // อุปกรณ์/จำนวนเปลี่ยน → คืนสต็อกของเดิม แล้วตัดสต็อกของใหม่
            $newEqId = (int) $request->ref_equipment_id;
            $newQty  = $newEqId ? (int) $request->qty : 0;
            $oldEqId = (int) $update->ref_equipment_id;
            $oldQty  = (int) $update->qty;
            if ($newEqId && $newQty < 1) {
                return response()->json(['message' => 'กรุณาระบุจำนวนอุปกรณ์อย่างน้อย 1'], 422);
            }
            if ($newEqId !== $oldEqId || $newQty !== $oldQty) {
                if ($oldEqId && $oldQty > 0 && ($old = Equipments::lockForUpdate()->find($oldEqId))) {
                    $old->quantity = (int) $old->quantity + $oldQty;
                    $old->save();
                }
                if ($newEqId) {
                    $new = Equipments::where('ref_branch_id', session('branch_id'))->lockForUpdate()->find($newEqId);
                    if (!$new) {
                        DB::rollBack(); DB::beginTransaction();
                        return response()->json(['message' => 'ไม่พบอุปกรณ์ที่เลือก'], 422);
                    }
                    if ($newQty > (int) $new->quantity) {
                        DB::rollBack(); DB::beginTransaction(); // ยกเลิกการคืนสต็อกของเดิมด้านบน
                        return response()->json(['message' => 'อุปกรณ์ "'.$new->name.'" คงเหลือ '.(int) $new->quantity.' ไม่พอเบิก '.$newQty], 422);
                    }
                    $new->quantity = (int) $new->quantity - $newQty;
                    $new->save();
                }
                // ประวัติการเบิก: คืนของเดิม + เบิกของใหม่ (บันทึกหลังผ่านการตรวจทั้งหมด กันแถวค้างตอน rollBack)
                if ($oldEqId && $oldQty > 0 && !empty($old)) {
                    EquipmentWithdrawHistory::log($oldEqId, -$oldQty, $update, 'คืนสต็อก (แก้ไขอุปกรณ์ตอนอนุมัติ)');
                }
                if ($newEqId) {
                    $update->ref_room_id = $roomId; // ห้องตามที่ช่างแก้ในฟอร์ม
                    EquipmentWithdrawHistory::log($newEqId, $newQty, $update, 'เบิก (แก้ไขตอนอนุมัติ)');
                }
            }

            $fields = [
                'ref_room_id'      => $roomId,
                'title'            => $title,
                'tech_detail'      => $techDetail !== '' ? $techDetail : null,
                'ref_equipment_id' => $newEqId,
                'qty'              => $newQty,
                'approve'          => Notificate::STATUS_APPROVED,
                'approved_by'      => Auth::id(),
                'approved_at'      => now(),
            ];
            // แก้วันที่แจ้งออกได้ก่อนกดอนุมัติ (ส่งมาเฉพาะเมื่อมีช่องในฟอร์ม)
            if ($request->has('move_out_date')) {
                $date = trim((string) $request->move_out_date);
                $fields['move_out_date'] = preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? $date : null;
            }
            $this->updateNotificate($update->id, $fields);

            DB::commit();
            return 1;
        } catch (QueryException $err) {
            DB::rollBack();
        }
    }
    public function update(Request $request, $id)
    {
        
        try{

            $work_start_date = Carbon::createFromFormat('d/m/Y', $request->work_start_date)->format('Y-m-d');

            $user = CreditRenter::find($id);
            $user->name  =  $request->name;
            $user->username  =  $request->username;
            $user->salary  =  preg_replace('/\D/', '', $request->salary);
            $user->phone  =  $request->phone;
            $user->email  =  $request->email;
            $user->work_start_date  =  $work_start_date;
            $user->ref_position_id  =  $request->ref_position_id;
            $user->remark  =  $request->remark;
            if(!empty($request->password)){
                $user->password = Hash::make($request->password);
            }
            $user->save();
            
            DB::commit();
            return 1;
        } catch (QueryException $err) {
            DB::rollBack();
        }
    }
    public function check_password(Request $request)
    {
        $user = Auth::user();
        if(Hash::check($request->password, $user->password)){
            return true;
        }
        return false;

    }
    public function change_password(Request $request)
    {
        try{
            $user = Auth::user();
            $user->password = Hash::make($request->password);
            $user->save();
            // return $user->password;
            DB::commit();
            return redirect('/')->with('message', 'Insert Employee "'.$request->name.'" success');
        } catch (QueryException $err) {
            DB::rollBack();
        }

    }
    public function edit_news(Request $request,$id = 1)
    {
        try{
            $news = News::find($id);
            $news->detail = $request->detail;
            $news->save();
            
            DB::commit();
            // $data['news_detail'] = $user->detail;
            return $news->detail;
        } catch (QueryException $err) {
            DB::rollBack();
        }
        //
    }
    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        try{
            $user = CreditRenter::find($id);
            $user->status = "0";
            $user->save();
            DB::commit();
            return true;
        } catch (QueryException $err) {
            DB::rollBack();
        }
        //
    }
}

// $targetPath = $request->file('image_name')->getClientOriginalName();
// $request->file('image_name')->move('upload/excel/', $targetPath);

// $Reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();

// $spreadSheet = $Reader->load('upload/excel/'.$targetPath);
// $excelSheet = $spreadSheet->getActiveSheet();
// return $spreadSheetAry = $excelSheet->toArray();

