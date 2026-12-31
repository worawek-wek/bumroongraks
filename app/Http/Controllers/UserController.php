<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\News;
use App\Models\User;
use App\Models\UserTime;
use App\Models\Position;
use App\Models\Branch;
use App\Models\Permission;
use App\Models\PermissionGroup;
use App\Models\PermissionGroupHasUserBranch;
use App\Models\PositionHasPermission;
use App\Models\UserHasBranch;
use App\Models\Schedule;
use App\Models\Leave;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as WriterXlsx;
use Carbon\Carbon;
use Mpdf\Mpdf;

DB::beginTransaction();

class UserController extends Controller
{
    
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
        // สร้าง instance ของ mPDF
        
    public function index()
    {

        $data['page_url'] = 'user';
        $data['page'] = 'พนักงาน';
        $data['position'] = Position::get();

        // $data['title'] = 'Profile';
        
        return view('user/index', $data);
    }
    public function register()
    {

        $data['page_url'] = 'register';
        $data['page'] = 'พนักงาน';
        $data['position'] = Position::whereIn('id', [1,2])->get();
        // $data['title'] = 'Profile';
        
        return view('register/index', $data);
    }

    public function profile($id = null)
    {
        if($id){
            $user = User::find($id);
        }else{
            $user = Auth::user();
        }

        $user->birthday_th = $this->ChangeDateToTH($user->birthday);
        ////////////////////// แปลงรูปแบบวันเกิดเป็น ไทย

        $user->position_name = Position::find($user->ref_position_id)->position_name;
        $data['page_url'] = 'user';
        $data['title'] = 'Profile';
        $data['user'] = $user;
        
        return view('user/profile', $data);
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
        $results = User::whereHas('user_has_branch', function ($query) {
                            $query->where('ref_branch_id', session("branch_id"));
                        })->orderBy(
                                    // เรียงตามลำดับตำแหน่ง positions.sort_order (เจ้าของ ผู้จัดการ บัญชี ธุรการ พนักงาน ช่างซ่อม) ไม่ใช่ id
                                    DB::table('user_has_branchs')
                                    ->join('positions', 'positions.id', '=', 'user_has_branchs.ref_position_id')
                                    ->select('positions.sort_order')
                                    ->whereColumn('user_has_branchs.ref_user_id', 'users.id')
                                    ->where('user_has_branchs.ref_branch_id', session("branch_id"))
                                    ->limit(1),
                                    'asc'
                                )->orderBy('users.id');
        
        if(@$request->search){
            $results = $results->where(function ($query) use ($request) {
                                    $query->where('users.name','LIKE','%'.$request->search.'%')
                                        ->orWhere('users.email','LIKE','%'.$request->search.'%')
                                        // ->orWhere('users.salary','LIKE','%'.$request->search.'%')
                                        ->orWhere('users.phone','LIKE','%'.$request->search.'%')
                                        ->orWhere('users.remark','LIKE','%'.$request->search.'%');
                                });
        }
        $limit = 15;
        if(@$request['limit']){
            $limit = $request['limit'];
        }

        $results = $results->with('user_has_branch.position')->paginate(self::NO_PAGINATE_LIMIT, ['*'], 'page', 1); // ทั้งโปรเจ็คไม่แบ่งหน้า ; eager load position กัน N+1
        // return $results->items();
        // dd($results);
        $data['list_data'] = $results->appends(request()->query());
        $data['query'] = request()->query();
        $data['query']['limit'] = $limit;
        $data['position'] = Position::get();

        $data['list_data'] = $results;

        return view('user/table', $data);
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
        $data['boss'] = User::get();
        $data['action'] = route('user.store');
        $data['user'] = [
                            'leave_just_id' => ["1","2","3","9"],
                            'leave_id_number' => ["1"=>"6","2"=>"30","3"=>"6","9"=>"10"]
                        ];
        // return $data['user'];
        return view('user/form', $data);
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
        $validated = $request->validate([
            'name'            => ['required', 'string', 'max:255'],
            'username'        => ['required', 'string', 'max:225'],
            'phone'           => ['required', 'digits_between:9,10'],
            'email'           => ['required', 'email', 'max:255', 'unique:users,email'],
            'work_start_date' => ['nullable', 'date_format:d/m/Y'],
            'password'        => ['required', 'string', 'min:8'],
            'remark'          => ['nullable', 'string'],
        ], [
            'name.required'            => 'กรุณากรอกชื่อพนักงาน',
            'phone.required'           => 'กรุณากรอกเบอร์โทรศัพท์',
            'phone.digits_between'     => 'เบอร์โทรศัพท์ต้องเป็นตัวเลข 9-10 หลัก',
            'email.required'           => 'กรุณากรอกอีเมล',
            'email.email'              => 'รูปแบบอีเมลไม่ถูกต้อง',
            'email.unique'             => 'Email นี้ถูกใช้แล้ว',
            'work_start_date.date_format' => 'วันที่เข้าทำงานต้องอยู่ในรูปแบบ วัน/เดือน/ปี',
            'password.required'        => 'กรุณากรอกรหัสผ่าน',
            'password.min'             => 'รหัสผ่านต้องมีอย่างน้อย 8 ตัวอักษร',
        ]);

        try{
            // ปล่อยว่างได้ (คอลัมน์รองรับ NULL) ไว้ไปเติมทีหลังในหน้าจัดการพนักงาน
            $work_start_date = empty($validated['work_start_date'])
                ? null
                : Carbon::createFromFormat('d/m/Y', $validated['work_start_date'])->format('Y-m-d');
            $ref_user_id = $request->ref_user_id;
            if($ref_user_id == null){
                $ref_user_id = 0;
            }

            $user = new User;
            $user->name  =  $validated['name'];
            $user->username  =  $validated['username'];
            // $user->salary  =  preg_replace('/\D/', '', $request->salary);
            $user->phone  =  $validated['phone'];
            $user->email  =  $validated['email'];
            $user->work_start_date  =  $work_start_date;
            $user->ref_position_id  =  4;
            $user->ref_user_id  =  $ref_user_id;
            $user->remark  =  $request->remark;
            // $user->ref_branch_id  =  session("branch_id");
            $user->password = Hash::make($validated['password']);
            $user->save();

            DB::commit();
        } catch (QueryException $err) {
            DB::rollBack();
            return response()->json([
                'message' => 'ไม่สามารถบันทึกข้อมูลได้ กรุณาลองใหม่อีกครั้ง',
            ], 500);
        }

        // สมัครสำเร็จแล้ว ล็อกอินให้เลย (ไม่ต้องเช็ครหัสผ่านซ้ำ เพราะเพิ่งตั้งเอง)
        Auth::login($user);
        $request->session()->regenerate();

        return 1;
    }
    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }
    public function check_have_email(Request $request)
    {
        $email = User::where('email', $request->email)->first();
        if(@$email){
            return false;
        }
            return true;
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
        $user_check = Auth::guard()->user();
        if($user_check){
            if(!$user_check->isOwner()){
                return response()->json([ "title"=> "เกิดข้อผิดพลาด", "text"=> "คุณไม่มีสิทธิ์ในการใช้งาน"],403);
            }
        }
        $data['page_url'] = 'user';
        $data['position'] = Position::get();
        $data['user'] = User::find($id);
        
        // สร้างแถวสิทธิ์ที่ขาดของผู้ใช้คนนี้ในสาขานี้ให้ครบก่อน
        // (เดิมยืมแถวของ user 1 สาขา 1 มาแสดง → กดบันทึกแล้วไปแก้สิทธิ์ของ user 1 และสร้างแถวได้แค่แถวเดียว)
        PermissionGroupHasUserBranch::ensureRows($id, session("branch_id"));
        $pghub = PermissionGroupHasUserBranch::with('permission','permission_group')->where('ref_branch_id', session("branch_id"))->where('ref_user_id', $id)->orderBy('ref_permission_group_id')->orderBy('ref_permission_id')->get();

        $permission = [];

        // // จัดกลุ่มตาม ref_permission_group_id
        // $permis = Permission::get();
        // foreach ($permis as $per) {
        //     $branch = UserHasBranch::get();
        //     foreach($branch as $bra){
        //         $insert = new PermissionGroupHasUserBranch();
        //         $insert->ref_user_id = $bra->ref_user_id;
        //         $insert->ref_branch_id = $bra->ref_branch_id;
        //         $insert->ref_permission_group_id = $per->ref_permission_group_id;
        //         $insert->ref_permission_id = $per->id;
        //         $insert->status = 1;
        //         $insert->save();
        //     }
        //     // $bra
        // }
        // DB::commit();
        // return 1;
        foreach ($pghub as $item) {
            $groupId = $item['ref_permission_group_id'];

            // ถ้ายังไม่มี group นี้ใน $permission ให้สร้าง
            if (!isset($permission[$groupId])) {
                $permission[$groupId] = [
                    "id" => $item['id'],
                    "ref_user_id" => $item['ref_user_id'],
                    "ref_branch_id" => $item['ref_branch_id'],
                    "ref_permission_group_id" => $groupId,
                    "ref_permission_id" => $item['ref_permission_id'],
                    "status" => $item['status'],
                    "created_at" => $item['created_at'],
                    "updated_at" => $item['updated_at'],
                    "permission_group" => $item['permission_group'],
                    "permission" => []
                ];
            }

            // ดึงข้อมูล permission ของ item นี้
            $permission[$groupId]["permission"][] = [
                "id" => $item["permission"]["id"],
                "name" => $item["permission"]["name"],
                "description" => $item["permission"]["description"],
                "ref_permission_id" => $item["permission"]["ref_permission_id"],
                "ref_permission_group_id" => $item["permission"]["ref_permission_group_id"],
                "permission_group_has_user_branch_id" => $item['id'],
                "permission_group_has_user_branch_status" => $item['status'],
                "created_at" => $item["permission"]["created_at"],
                "updated_at" => $item["permission"]["updated_at"],
            ];
        }
        DB::commit();
        // แปลง associative array เป็น index array
        $permission = array_values($permission);

        $data['permission'] = $permission;
        // สิทธิ์เริ่มต้นของทุกตำแหน่ง → ใช้เทียบ/แสดงว่าสิทธิ์ผู้ใช้ไม่ตรงตำแหน่ง + ปุ่มรีเซ็ตตามตำแหน่ง
        $data['position_defaults'] = PositionHasPermission::defaultsForPositions(session("branch_id"), $data['position']->pluck('id')->all());
        return view('user/view', $data);
     }


     public function check_user($email)
     {
        $data['page_url'] = 'user';
        $user_has_branch = UserHasBranch::where('ref_branch_id', session("branch_id"))->pluck('ref_user_id')->toArray();
        $user = User::whereNotIn('id', $user_has_branch)
                ->where(function ($query) use ($email) {
                    $query->where('email', $email)
                          ->orWhere('phone', $email);
                })
                ->first();
        if($user){
            return "ค้นพบบุคลากร : <span class='text-success'>$user->name</span>";
        }else{
            return "<span class='text-warning'>ไม่พบบุคลากร</span>";
        }
     }
 

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        
        try{

            $work_start_date = Carbon::createFromFormat('d/m/Y', $request->work_start_date)->format('Y-m-d');

            $user = User::find($id);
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
            
            DB::commit();
            return 1;
        } catch (QueryException $err) {
            DB::rollBack();
        }
    }
    // แก้ไขข้อมูลส่วนตัว (เมนูผู้ใช้มุมขวาบน) — แก้ได้เฉพาะบัญชีที่ล็อกอินอยู่ ไม่รับ id จาก request
    // ตำแหน่ง / เงินเดือน / สถานะ ไม่ให้แก้เอง (เจ้าของแก้ที่หน้าจัดการบุคลากร)
    // เปลี่ยนรหัสผ่าน: กรอกรหัสใหม่เมื่อไหร่ ต้องยืนยันด้วยรหัสผ่านปัจจุบันเสมอ
    public function update_profile(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name'             => ['required', 'string', 'max:255'],
            'username'         => ['required', 'string', 'max:225'],
            // ไม่บังคับตัวเลข 9-10 หลัก — เบอร์เดิมบางคนมีขีด/รูปแบบอื่น ถ้าบังคับจะบันทึกไม่ได้ทั้งที่ไม่ได้แก้เบอร์ (คอลัมน์ varchar(20))
            'phone'            => ['nullable', 'string', 'max:20'],
            'email'            => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'new_password'     => ['nullable', 'string', 'min:8', 'confirmed'],
            'current_password' => ['required_with:new_password', 'nullable', 'string'],
        ] + User::profileImageRules()['rules'], User::profileImageRules()['messages'] + [
            'name.required'                  => 'กรุณากรอกชื่อ',
            'username.required'              => 'กรุณากรอกชื่อผู้ใช้',
            'phone.max'                      => 'เบอร์โทรศัพท์ยาวเกิน 20 ตัวอักษร',
            'email.required'                 => 'กรุณากรอกอีเมล',
            'email.email'                    => 'รูปแบบอีเมลไม่ถูกต้อง',
            'email.unique'                   => 'อีเมลนี้ถูกใช้แล้ว',
            'new_password.min'               => 'รหัสผ่านใหม่ต้องมีอย่างน้อย 8 ตัวอักษร',
            'new_password.confirmed'         => 'ยืนยันรหัสผ่านใหม่ไม่ตรงกัน',
            'current_password.required_with' => 'กรุณากรอกรหัสผ่านปัจจุบันเพื่อเปลี่ยนรหัสผ่าน',
        ]);

        if (!empty($validated['new_password']) && !Hash::check($request->current_password, $user->password)) {
            return response()->json(['errors' => ['current_password' => ['รหัสผ่านปัจจุบันไม่ถูกต้อง']]], 422);
        }

        $user->applyProfileImage($request); // รูปประจำตัว (อัปโหลดใหม่ / ลบ)
        $user->name     = $validated['name'];
        $user->username = $validated['username'];
        $user->phone    = $validated['phone'] ?? null;
        $user->email    = $validated['email'];
        if (!empty($validated['new_password'])) {
            $user->password = Hash::make($validated['new_password']);
        }
        $user->save();
        DB::commit();

        return response()->json(['status' => true, 'message' => 'บันทึกข้อมูลส่วนตัวเรียบร้อยแล้ว']);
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
            $user = User::find($id);
            $user->status = "0";
            $user->save();
            DB::commit();
            return true;
        } catch (QueryException $err) {
            DB::rollBack();
        }
        //
    }

    public function exportExcel(Request $request)
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        // ดึงข้อมูลผู้ใช้เฉพาะสาขาปัจจุบัน (ป้องกันข้อมูลซ้ำ) / ทั้งโครงการ (?scope=project)
        // ทั้งโครงการ: 1 แถวต่อ 1 สาขาที่พนักงานสังกัด (พนักงานที่อยู่หลายสาขาในโครงการจะมีหลายแถว แยกด้วยคอลัมน์สาขา)
        $isProject = $this->exportIsProject();
        $results = User::join('user_has_branchs', 'users.id', '=', 'user_has_branchs.ref_user_id')
                      ->leftJoin('positions', 'positions.id', '=', 'user_has_branchs.ref_position_id')
                      ->whereIn('user_has_branchs.ref_branch_id', $this->exportBranchIds())
                      ->select('users.*', 'user_has_branchs.ref_branch_id as export_branch_id', 'positions.position_name as export_position_name', 'positions.sort_order as export_position_sort')
                      ->distinct();
        // ค้นหาเดียวกับหน้าจอ (datatable)
        if(@$request->search){
            $results = $results->where(function ($query) use ($request) {
                                    $query->where('users.name','LIKE','%'.$request->search.'%')
                                        ->orWhere('users.email','LIKE','%'.$request->search.'%')
                                        ->orWhere('users.phone','LIKE','%'.$request->search.'%')
                                        ->orWhere('users.remark','LIKE','%'.$request->search.'%');
                                });
        }
        if ($isProject) {
            $results = $results->orderBy('user_has_branchs.ref_branch_id', 'ASC'); // จัดกลุ่มตามสาขา
        }
        // เรียงแบบหน้าจอ: ลำดับตำแหน่ง (positions.sort_order) แล้ว users.id
        $results = $results->orderBy('positions.sort_order', 'ASC')
                      ->orderBy('users.id','ASC')
                      ->get();
        $data =
        [
            [ $isProject ? $this->exportScopeName() : Branch::find(session('branch_id'))->name ],
            ['ข้อมูลผู้ใช้งาน'],
            [
                'รายงานผู้ใช้งาน วันที่ '.date('d/m/Y')
            ],
            array_merge(["ลำดับ"], $isProject ? ["สาขา"] : [], [
                "ชื่อพนักงาน",
                "ชื่อผู้ใช้งาน",
                "เบอร์โทรศัพท์",
                "อีเมล",
                // "เงินเดือน",
                "วันที่เริ่มทำงาน",
                "ตำแหน่ง",
                "หมายเหตุ"
            ])
        ];
        // return $data;
        foreach($results as $key=>$row){
            $data[] = array_merge([$key+1], $isProject ? [$this->exportBranchName($row->export_branch_id)] : [], [
                        $row->name,
                        $row->username,
                        $row->phone,
                        $row->email,
                        // $row->salary,
                        // ไม่มีวันที่เริ่มทำงาน → "-" แบบหน้าจอ (เดิมได้ 01/01/1970)
                        $row->work_start_date ? date('d/m/Y', strtotime($row->work_start_date)) : '-',
                        (string) $row->export_position_name,
                        (string) $row->remark,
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
        $file = "upload/export_excel/ข้อมูลผู้ใช้งาน ".date('d-m-Y His').".xlsx"; // ใส่วันเวลา กันเบราว์เซอร์ส่งไฟล์เดิมที่แคชไว้
        $writer->save($file);
        return redirect($file);
    }

    
}



// $targetPath = $request->file('image_name')->getClientOriginalName();
// $request->file('image_name')->move('upload/excel/', $targetPath);

// $Reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();

// $spreadSheet = $Reader->load('upload/excel/'.$targetPath);
// $excelSheet = $spreadSheet->getActiveSheet();
// return $spreadSheetAry = $excelSheet->toArray();

