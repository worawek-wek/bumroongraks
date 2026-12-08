<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Controllers\LeaveController;
use App\Models\IncomeExpenses;
use App\Models\User;
use App\Models\RoomHasService;
use App\Models\Service;
use App\Models\DummyRoom;
use App\Models\Discount;
use App\Models\Contract;
use App\Models\Receipt;
use App\Models\PaymentList;
use App\Models\Bank;
use App\Models\AdditionalCosts;
use App\Models\RentBill;
use App\Models\Branch;
use App\Models\Building;
use App\Models\Floor;
use App\Models\Room;
use App\Models\RoomForRents;
use App\Models\StatusRentBill;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as WriterXlsx;
use Carbon\Carbon;

DB::beginTransaction();

class DummyController extends Controller
{
    /////////////////////////////////////////////////
    /////////////////////////////////////////////////

    public function index(Request $request)
    {
        
        $data['page_url'] = 'dummy';
        $data['dummy'] = DummyRoom::where('ref_branch_id',session("branch_id"))->get();

        return view('dummy/index', $data);
    }
    public function datatable(Request $request)
    {
        $results = DummyRoom::where('ref_branch_id', session("branch_id"))->orderBy('id', 'desc');
        
        $limit = $request['limit'] ?? 15;

        // $data['prefix'] = [ 1 => 'บริษัท', 2 => 'นาย', 3 => 'นางสาว', 4 => 'นาง'];
        $results = $results->paginate(self::NO_PAGINATE_LIMIT, ['*'], 'page', 1); // ทั้งโปรเจ็คไม่แบ่งหน้า
        // เรียง ชั้น → ตึก → ห้อง (จัดกลุ่มชั้นแบบผังห้อง)
        $results->getCollection()->load('room.floor')->each(function ($row) {
            $row->fg_floor_name = optional(optional($row->room)->floor)->name;
            $row->fg_building_id = optional(optional($row->room)->floor)->ref_building_id;
            $row->fg_room_name = optional($row->room)->name;
        });
        $results = $this->sortByFloorGroup($results, 'fg_room_name');
        $data['list_data'] = $results;

        return view('dummy/table', $data);
    }
    
    public function insert(Request $request)
    {
        
        try{
            $insert = new DummyRoom;
            $insert->code  =  $request->code;
            $insert->min_alert_quantity  =  $request->min_alert_quantity;
            $insert->name  =  $request->name;
            $insert->price  =  $request->price;
            $insert->detail  =  $request->detail;
            $insert->ref_branch_id  =  session("branch_id");
            if($request->file('image_name')){
                // return 123;
                    $request->validate([
                        'image_name' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
                    ],[
                        'image_name.required' => 'กรุณาเลือกรูปภาพ',
                        'image_name.image' => 'ไฟล์ที่เลือกต้องเป็นรูปภาพเท่านั้น',
                        'image_name.mimes' => 'รูปภาพต้องเป็นไฟล์ประเภท: jpeg, png, jpg, gif หรือ webp',
                        'image_name.max' => 'ขนาดไฟล์รูปภาพต้องไม่เกิน 2MB',
                    ]);
                $file = $request->file('image_name');
                $nameExtension = $file->getClientOriginalName();
                $extension = pathinfo($nameExtension, PATHINFO_EXTENSION);
                $img_name = pathinfo($nameExtension, PATHINFO_FILENAME);
                $path = "upload/asset/";
                $image_name = $img_name.rand().'.'.$extension;
                $r_h_a->image = $image_name;
            }
            $insert->save();
            
            DB::commit();
            return 1;
        } catch (QueryException $err) {
            DB::rollBack();
        }
        //
    }
    public function edit($id)
    {
        $data['page_url'] = 'dummy';
        $data['dummy'] = DummyRoom::find($id);
        return view('dummy/form', $data);
    }
 

    public function update(Request $request, $id)
    {
        
        try{

            $update = DummyRoom::find($id);
            $update->dummy  =  $request->dummy;
            $update->branch  =  $request->branch;
            $update->dummy_account_name  =  $request->dummy_account_name;
            $update->dummy_account_number  =  $request->dummy_account_number;
            $update->remark  =  $request->remark;
            $update->save();
            
            DB::commit();
            return 1;
        } catch (QueryException $err) {
            DB::rollBack();
        }
    }
    public function delete($id)
    {
        try{
            DummyRoom::destroy($id);
            
            DB::commit();
            return 1;
        } catch (QueryException $err) {
            DB::rollBack();
        }
        //
    }
}