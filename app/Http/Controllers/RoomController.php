<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Controllers\BillController;
use App\Models\IncomeExpenses;
use App\Models\CheckInDayRoomRent;
use App\Models\CheckInDayDiscountList;
use App\Models\User;
use App\Models\Equipments;
use App\Models\AdvanceReceipt;
use App\Models\MoveOut;
use App\Models\Occupancy;
use App\Models\RoomMoveHistorie;
use App\Models\Branch;
use App\Models\Receipt;
use App\Models\PaymentList;
use App\Models\Province;
use App\Models\Service;
use App\Models\RoomHasService;
use App\Models\Discount;
use App\Models\RoomHasDiscount;
use App\Models\District;
use App\Models\Subdistrict;
use App\Models\Renter;
use App\Models\Meter;
use App\Models\Building;
use App\Models\Floor;
use App\Models\RentBill;
use App\Models\Room;
use App\Models\Bank;
use App\Models\Asset;
use App\Models\RoomHasAsset;
use App\Models\RoomForRents;
use App\Models\Contract;
use App\Models\StatusRoom;
use App\Models\AdditionalCosts;
use App\Models\Vehicle;
use App\Models\Notificate;
use App\Models\BookingChannel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException; // เดิมไม่มี → catch (QueryException) ทั้งไฟล์ไม่เคยจับได้จริง
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as WriterXlsx;
use Carbon\Carbon;
use App\Models\RentalcontractModel;

DB::beginTransaction();

class RoomController extends Controller
{
    public function index(Request $request, $branch_id = null)
    {
        
        if(!is_null($branch_id)){
            $this->switchBranch($branch_id);
            return redirect('room');
        }

        // return $receipt = Receipt::where('ref_rent_bill_id', 48)->get()->pluck('total_amount')->sum();

        // $room = Room::where('status','!=', 0)->get();
        // foreach($room as $ro){
        //     RoomForRents::where('ref_room_id', $ro->id)->update(['status' => 1]);
        //     // $ro
        // }
        // DB::commit();

        // return Auth::id();
        $data['page_url'] = 'room';
        // $contract_room_has = Contract::groupBy('ref_room_id')->get('ref_room_id')->toArray();
        // $data['renter'] = RoomForRents::leftJoin('renters', 'room_for_rents.ref_renter_id', '=', 'renters.id')
        //                                 // ->whereNotIn('room_for_rents.id', $contract_room_has)
        //                                 ->select('renters.*')
        //                                 ->distinct('renters.id')
        //                                 ->orderBy('renters.id')
        //                                 ->get();
        $data['renter_contract'] = RoomForRents::whereHas('rent_bills', function ($query) {
                                                    $query->where('ref_type_id', 3)
                                                            ->where('ref_status_id', '!=', 5);
                                                })
                                                ->with('renter')
                                                ->select('ref_renter_id') // เลือกเฉพาะ ref_room_id
                                                ->distinct()
                                                ->get();

        $data['renter'] = Renter::whereHas('room_for_rent', function ($query) {
                                    $query->where('ref_branch_id', session("branch_id"));
                                })
                                ->whereHas('room_for_rent.rent_bills', function ($query) {
                                                    $query->where('ref_type_id', 3)
                                                            ->where('ref_status_id', '!=', 5);
                                                })
                                ->whereHas('room_for_rent.room', function ($query) {
                                    $query->where('status', 1);
                                })->get();
                                        
        $data['equipments'] = Equipments::where('ref_branch_id', session('branch_id'))->orderBy('name')->get(); // อุปกรณ์ของสาขานี้ (ฟอร์มแจ้งซ่อม)
        $data['province'] = Province::get();
        $data['district'] = District::get();
        $data['subdistrict'] = Subdistrict::get();
        $data['buildings'] = Building::where('ref_branch_id', session("branch_id"))->get();
        $data['buildings'] = Building::where('ref_branch_id', session("branch_id"))->get();
        $data['floors'] = Floor::get();
        $data['service'] = Service::get();
        $data['bank'] = Bank::get();
        $data['room'] = Room::orderBy('rooms.ref_floor_id','ASC')
                                ->orderBy('rooms.name', 'ASC')
                                ->whereHas('floor.building', function ($query) {
                                    $query->where('ref_branch_id', session("branch_id"));
                                })->get();
        $data['asset'] = Asset::with('room_has_asset.room')->get();
        // ห้องรอเช็คอินวันนี้ + ห้องใกล้หมดสัญญา (ใช้ helper ร่วมกับ room_summary เพื่อให้รีเฟรชทุก 10 วินาทีได้)
        $data = array_merge($data, $this->roomAlertCounts());
        // $data['asset'] = Asset::get();
        // $data['selected_buildings'] = [];

        // $room = Room::where('status', 1)->get('id')->toArray();
        // $room_check = [];
        // foreach($room as $r_f_r){
        //     $room_check[] = $r_f_r['id'];
        // }
        // $data['room_check'] = $room_check;
        $data['summary'] = $this->summary(session("branch_id"));
        
        return view('room/index', $data);
    }
    public function reserve_day_form(Request $request, $room_id = null)
    {
        // return Auth::id();
        $data['page_url'] = 'room';
        $data['room_id'] = $room_id;
        if($room_id){
            $room = Room::find($room_id);
            $data['room'] = $room;
        }
        $data['province'] = Province::get();
        $data['district'] = District::get();
        $data['subdistrict'] = Subdistrict::get();
        $data['buildings'] = Building::where('ref_branch_id', session("branch_id"))->get();
        $data['all_rooms'] = Room::whereHas('floor.building', function ($query) {
                                        $query->where('ref_branch_id', session("branch_id"));
                                    })->get();
        $data['floors'] = Floor::get();
        $data['asset'] = Asset::with('room_has_asset.room')->get();
        $data['bank'] = Bank::where('ref_branch_id', session("branch_id"))->get();
        
        $data['renter'] = Renter::whereHas('room_for_rent', function ($query) {
                                    $query->where('ref_branch_id', session("branch_id"));
                                })
                                ->whereHas('room_for_rent.rent_bills', function ($query) {
                                                    $query->where('ref_type_id', 3)
                                                            ->where('ref_status_id', '!=', 5);
                                                })
                                ->whereHas('room_for_rent.room', function ($query) {
                                    $query->where('status', 1);
                                })->get();
        
        return view('room/room-reserve-day-form', $data);
    }
    public function reserve_form(Request $request, $room_id = null)
    {
        // return Auth::id();
        $data['page_url'] = 'room';
        $data['room_id'] = $room_id;
        if($room_id){
            $room = Room::find($room_id);
            $data['room'] = $room;
        }
        $data['province'] = Province::get();
        $data['district'] = District::get();
        $data['subdistrict'] = Subdistrict::get();
        $data['buildings'] = Building::where('ref_branch_id', session("branch_id"))->get();
        $data['all_rooms'] = Room::whereHas('floor.building', function ($query) {
                                        $query->where('ref_branch_id', session("branch_id"));
                                    })->get();
        $data['floors'] = Floor::get();
        $data['asset'] = Asset::with('room_has_asset.room')->get();
        $data['bank'] = Bank::where('ref_branch_id', session("branch_id"))->get();
        
        $data['renter'] = Renter::whereHas('room_for_rent', function ($query) {
                                    $query->where('ref_branch_id', session("branch_id"));
                                })
                                ->whereHas('room_for_rent.rent_bills', function ($query) {
                                                    $query->where('ref_type_id', 3)
                                                            ->where('ref_status_id', '!=', 5);
                                                })
                                ->whereHas('room_for_rent.room', function ($query) {
                                    $query->where('status', 1);
                                })->get();
        
        return view('room/room-reserve-form', $data);
    }

    // ===== จัดการรายการช่องทางการจอง (booking channels) แยกตามสาขา =====
    public function booking_channel_list(Request $request)
    {
        $channels = BookingChannel::where('ref_branch_id', session("branch_id"))
                                    ->orderBy('id')
                                    ->get(['id', 'name']);
        return response()->json($channels);
    }

    public function booking_channel_store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:225',
        ]);
        try {
            $name = trim($request->name);
            $exists = BookingChannel::where('ref_branch_id', session("branch_id"))
                                    ->where('name', $name)
                                    ->exists();
            if ($exists) {
                return response()->json(['status' => false, 'message' => 'มีรายการนี้อยู่แล้ว'], 422);
            }

            $insert = new BookingChannel;
            $insert->name = $name;
            $insert->ref_branch_id = session("branch_id");
            $insert->save();

            DB::commit();
            return response()->json(['status' => true, 'item' => ['id' => $insert->id, 'name' => $insert->name]]);
        } catch (\Illuminate\Database\QueryException $err) {
            DB::rollBack();
            return response()->json(['status' => false, 'message' => 'บันทึกไม่สำเร็จ'], 500);
        }
    }

    public function booking_channel_delete(Request $request, $id)
    {
        try {
            BookingChannel::where('ref_branch_id', session("branch_id"))
                            ->where('id', $id)
                            ->delete();
            DB::commit();
            return response()->json(['status' => true]);
        } catch (\Illuminate\Database\QueryException $err) {
            DB::rollBack();
            return response()->json(['status' => false, 'message' => 'ลบไม่สำเร็จ'], 500);
        }
    }

    // วันเกิดจากฟอร์ม (partial birthdate-field ส่งมาเป็น dd/mm/yyyy) → Y-m-d สำหรับ renters.birthdate
    // ไม่ได้เลือกครบ 3 ช่อง = ว่าง → คืน null (ไม่บังคับกรอก)
    private function parseBirthdate(Request $request)
    {
        if (!$request->filled('birthdate')) {
            return null;
        }
        try {
            return Carbon::createFromFormat('d/m/Y', $request->birthdate)->format('Y-m-d');
        } catch (\Throwable $err) {
            return null;
        }
    }

    // อัปโหลดรูปบัตรประชาชน/หลักฐานผู้จอง → คืนชื่อไฟล์ (หรือ null ถ้าไม่ได้แนบ)
    private function storeIdCardImage(Request $request)
    {
        if (!$request->hasFile('id_card_image')) {
            return null;
        }
        $request->validate([
            'id_card_image' => 'image|mimes:jpeg,png,jpg,gif,webp|max:4096',
        ], [
            'id_card_image.image' => 'ไฟล์บัตรประชาชน/หลักฐานต้องเป็นรูปภาพเท่านั้น',
            'id_card_image.mimes' => 'รูปภาพต้องเป็นไฟล์ประเภท: jpeg, png, jpg, gif หรือ webp',
            'id_card_image.max'   => 'ขนาดไฟล์รูปภาพต้องไม่เกิน 4MB',
        ]);

        $file = $request->file('id_card_image');
        $image_name = 'idcard_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
        $path = public_path('upload/renter/');
        if (!file_exists($path)) {
            mkdir($path, 0777, true);
        }
        $file->move($path, $image_name);

        return $image_name;
    }

    // form ทำสัญญาหลายห้อง
    public function room_rental_contract_form(Request $request)
    {
        // return Auth::id();
        // ผู้เช่าที่ "รอทำสัญญา" = เช็คอินแล้ว (occupancy/room status 2) แต่ยังไม่มี Contract
        // (เดิมกรอง room.status==1 = ยังไม่เช็คอิน จึงแสดงผู้เช่าที่รอเช็คอินแทน)
        $data['renter_contract'] = RoomForRents::whereHas('room', function ($query) {
                                                    $query->where('status', 2); // เช็คอินแล้ว มีผู้พักอาศัย
                                                })
                                                ->whereHas('occupancy', function ($query) {
                                                    $query->where('status', 2)              // เข้าพักแล้ว
                                                          ->whereDoesntHave('contract');    // ยังไม่ได้ทำสัญญา → รอทำสัญญา
                                                })
                                                ->where('ref_branch_id', session("branch_id"))
                                                ->with('renter')
                                                ->select('ref_renter_id') // เลือกเฉพาะ ref_renter_id
                                                ->distinct('ref_renter_id')
                                                ->get();
        
        return view('room/room-all-form-contract', $data);
    }
    // ส่วนลดของการจองรายวันกรอกเป็น "ต่อคืน" → คูณจำนวนคืน และต่อท้ายชื่อรายการให้เห็นที่มาของยอด
    private function perNightDiscount($discount, $nights)
    {
        $perNight = (float) ($discount['amount'] ?? 0);
        $nights   = (int) $nights;
        return [
            'detail' => ($discount['detail'] ?? '') . ' (' . number_format($perNight, 2) . ' x ' . $nights . ' คืน)',
            'amount' => $perNight * $nights,
        ];
    }

    public function check_date_rent_room(Request $request, $id)
    {
        // ฟอร์มยิงเช็คมาตั้งแต่ยังกรอกวันไม่ครบได้ (เช่น เคลียร์วันที่สิ้นสุดแล้วพิมพ์ใหม่)
        // ถ้าไม่กันไว้ Carbon::createFromFormat จะโยน error → response 500 → success callback ไม่ทำงาน
        if (!$request->filled('start_date') || !$request->filled('end_date')) {
            return response()->json([
                'status' => true,
                'message' => ''
            ]);
        }

        // ไม่ early-return เมื่อห้องว่าง (rooms.status = 0) แล้ว — ห้องว่างวันนี้ยังมีการจองล่วงหน้าได้
        $bookings = $this->activeBookingsOfRoom($id, $request->exclude_occupancy_id);

        $check_start = Carbon::today(); // เริ่มตรวจสอบจากวันนี้
        $check_end   = Carbon::today()->addYear(); // กำหนดช่วงสิ้นสุด (เช่น 1 ปีข้างหน้า)

        $free_periods = [];
        $last_end = $check_start->copy();

        // สร้างช่วงว่างทั้งหมด
        foreach ($bookings as $booking) {
            $start_old = Carbon::parse($booking->start_stay_date);
            $end_old   = Carbon::parse($booking->end_stay_date);

            if ($last_end < $start_old) {
                $free_periods[] = $last_end->format('d/m/Y') 
                    . '&nbsp;-&nbsp;' 
                    . $start_old->format('d/m/Y');
            }

            // จองได้ตั้งแต่วันที่สิ้นสุดของคนก่อน (วันออก = วันเข้าของคนถัดไปได้)
            // การจองที่ซ้อนกันอยู่แล้ว (ข้อมูลเก่า) อาจจบก่อนตัวก่อนหน้า — ใช้วันที่จบที่ไกลที่สุด
            if ($end_old > $last_end) {
                $last_end = $end_old->copy();
            }
        }

        // ช่วงว่างสุดท้าย
        if ($last_end <= $check_end) {
            $free_periods[] = 'และ&nbsp;' . $last_end->format('d/m/Y') . '&nbsp; เป็นต้นไป';
        }

        // รวมช่วงว่างทั้งหมดเป็นข้อความ HTML
        $message = "ช่วง วันที่ ที่จองได้ <br>" . implode("<br>", $free_periods);

        // ตรวจสอบว่าช่วงใหม่ทับกับการจองเดิมหรือไม่ (เข้าพักวันเดียวกับวันสิ้นสุดของคนก่อน = จองได้ ไม่นับว่าทับ)
        $overlap = $this->findOverlappingBooking($bookings, $request->start_date, $request->end_date);

        if ($overlap) {
            // ทับช่วงจอง → return warning พร้อมช่วงว่าง
            return response()->json([
                'status' => false,
                'message' => $message
            ]);
        }

        // ถ้าไม่ทับ → สามารถจองได้
        return response()->json([
            'status' => true,
            'message' => $message // ส่งช่วงว่างให้ด้วย หรือเปลี่ยนเป็น 'สามารถจองได้' ตามต้องการ
        ]);
    }

    // การจองที่ยังมีผลของห้อง (room_for_rents status 1 = จอง/เข้าพัก, 2 = จองซ้อน)
    //   ไม่นับ status 0 (ปิดแล้ว: ยกเลิกจอง / ย้ายออก) — ของเดิมนับด้วย การจองที่ยกเลิกไปแล้วเลยยังกันวันไว้
    private function activeBookingsOfRoom($room_id, $exclude_occupancy_id = null)
    {
        return $this->activeBookingsOfRooms([$room_id], $exclude_occupancy_id)->get($room_id, collect());
    }

    // เหมือน activeBookingsOfRoom แต่ดึงหลายห้องในครั้งเดียว → collection แยกตาม ref_room_id (แต่ละห้องเรียงตามวันเริ่ม)
    private function activeBookingsOfRooms($room_ids, $exclude_occupancy_id = null)
    {
        $bookings = RoomForRents::whereIn('ref_room_id', collect($room_ids)->all())
                    ->whereIn('status', [1, 2])
                    ->when($exclude_occupancy_id, function ($q) use ($exclude_occupancy_id) {
                        $q->where('ref_occupancy_id', '!=', $exclude_occupancy_id); // ตอนแก้ไข ไม่ให้ทับกับตัวเอง
                    })
                    ->whereNotNull('start_stay_date')
                    ->whereNotNull('end_stay_date')
                    ->select('ref_room_id', 'ref_occupancy_id', 'start_stay_date', 'end_stay_date')
                    ->orderBy('start_stay_date')
                    ->get();

        // ทำสัญญาแล้ว → การเข้าพักกินถึงวันสิ้นสุดสัญญา
        // ข้อมูลเก่า end_stay_date ยังเป็นวันจากตอนจอง (ทำ/แก้สัญญาไม่ได้อัปเดต) จึงเลือกวันที่ไกลกว่า
        // วันเริ่มก็เช่นกัน: start_stay_date อาจเป็นวันเช็คอิน แต่สัญญาย้อนไปก่อนหน้า (เช่น เช็คอิน 22/10 สัญญา 22/09-22/10)
        // ถ้าไม่ขยับวันเริ่ม ช่วงจะกลายเป็น 22/10-22/10 แล้วไปชนกฎ "เริ่มวันเดียวกัน = ทับ" ทั้งที่จองต่อจากวันสิ้นสุดได้
        $contract_range = Contract::whereIn('ref_occupancy_id', $bookings->pluck('ref_occupancy_id')->filter()->unique())
                            ->whereNotNull('contract_end_date')
                            ->groupBy('ref_occupancy_id')
                            ->selectRaw('ref_occupancy_id, MIN(contract_date) as start_date, MAX(contract_end_date) as end_date')
                            ->get()
                            ->keyBy('ref_occupancy_id');
        foreach ($bookings as $booking) {
            $range = $contract_range[$booking->ref_occupancy_id] ?? null;
            if (!$range) {
                continue;
            }
            if ($range->end_date && Carbon::parse($range->end_date)->gt(Carbon::parse($booking->end_stay_date))) {
                $booking->end_stay_date = $range->end_date;
            }
            if ($range->start_date && Carbon::parse($range->start_date)->lt(Carbon::parse($booking->start_stay_date))) {
                $booking->start_stay_date = $range->start_date;
            }
        }

        // วันเริ่มอาจเปลี่ยน → เรียงใหม่ (check_date_rent_room ไล่หาช่วงว่างตามลำดับวันเริ่ม)
        return $bookings->sortBy('start_stay_date')->groupBy('ref_room_id')->map(fn ($rows) => $rows->values());
    }

    // ===== ย้ายห้อง: เลือกได้ว่าจะย้าย "การจองช่วงไหน" ของห้อง (ห้องที่มีการจองหลายช่วง/จองซ้อน) =====
    // การจอง/การเข้าพักที่ย้ายได้ของห้อง = การเข้าพักปัจจุบันของห้อง + การจองที่รอเข้าพัก (occupancy status 1) บนห้องนี้
    //   (ปัจจุบันมาก่อน ที่เหลือเรียงตามวันเข้าพัก)
    private function movableBookingsOfRoom($room)
    {
        if (!$room || !(int) $room->ref_occupancy_id) {
            return collect();
        }
        return Occupancy::with('room_for_rent.renter')
                    ->where('ref_room_id', $room->id)
                    ->where(function ($q) use ($room) {
                        $q->where('id', $room->ref_occupancy_id)->orWhere('status', 1);
                    })
                    ->whereIn('status', [1, 2])
                    ->get()
                    ->sortBy(fn ($o) => [(int) $o->id === (int) $room->ref_occupancy_id ? 0 : 1, (string) optional($o->room_for_rent)->start_stay_date])
                    ->values();
    }

    // ย้ายแบบ (A) "ใช้การจองเดิม" ได้ไหม = รายวัน หรือ ยังไม่ทำสัญญา  (ไม่ใช่ = (B) ย้ายออก+เข้าพักใหม่ ของรายเดือนที่มีสัญญา)
    private function isRepointMove($occupancy, $room)
    {
        $booking_type = (int) ($occupancy->booking_type ?: optional($room)->booking_type);
        return $booking_type === 1 || !Contract::where('ref_occupancy_id', $occupancy->id)->exists();
    }

    // ช่วงวันเข้าพักของการจอง [d/m/Y, d/m/Y] หรือ null ถ้าไม่มีวัน
    private function bookingRange($occupancy)
    {
        $rfr = $occupancy->room_for_rent ?? RoomForRents::where('ref_occupancy_id', $occupancy->id)->first();
        if (!$rfr || !$rfr->start_stay_date || !$rfr->end_stay_date) {
            return null;
        }
        return [date('d/m/Y', strtotime($rfr->start_stay_date)), date('d/m/Y', strtotime($rfr->end_stay_date))];
    }

    // ย้ายการจองนี้ไปห้อง $target ได้ไหม — คืนข้อความเหตุผล หรือ null ถ้าย้ายได้
    //   - ห้องว่าง (status 0) → ย้ายได้
    //   - ห้องที่มีการจอง/ผู้พักอยู่ → ย้ายได้เฉพาะ "การจองที่ยังไม่เช็คอิน" แบบ (A) และช่วงวันต้องไม่ทับการจองของห้องนั้น (กลายเป็นจองซ้อน)
    private function moveTargetError($occupancy, $repoint, $range, $target, $target_bookings)
    {
        $name = 'ห้อง '.e($target->name);
        if ((int) $target->status !== 0) {
            if (!in_array((int) $target->status, [1, 2])) {
                return $name.' ไม่พร้อมใช้งาน';
            }
            if (!$repoint || (int) $occupancy->status !== 1) {
                return $name.' ไม่ว่าง (ผู้ที่เข้าพักแล้วย้ายได้เฉพาะห้องว่าง)';
            }
            if (!$range) {
                return $name.' ไม่ว่าง (การจองนี้ไม่มีวันที่เข้าพัก จึงตรวจช่วงทับไม่ได้)';
            }
        }
        if ($range) {
            $overlap = $this->findOverlappingBooking($target_bookings, $range[0], $range[1]);
            if ($overlap) {
                return $name.' มีการจองช่วง '.date('d/m/Y', strtotime($overlap->start_stay_date)).' - '.date('d/m/Y', strtotime($overlap->end_stay_date)).' ทับกับช่วงที่จะย้าย';
            }
        }
        return null;
    }

    // ห้องปลายทางที่ย้ายการจองแต่ละรายการไปได้ (สาขาเดียวกัน ไม่ใช่ห้องเดิม) → [occupancy_id => Collection<Room>]
    private function moveTargetsOfBookings($room, $bookings)
    {
        $rooms = Room::with('floor.building')
                    ->whereHas('floor.building', function ($query) {
                        $query->where('ref_branch_id', session('branch_id'));
                    })
                    ->whereIn('status', [0, 1, 2])
                    ->whereNot('id', $room->id)
                    ->get();
        $bookings_by_room = $this->activeBookingsOfRooms($rooms->pluck('id'));

        $targets = [];
        foreach ($bookings as $occupancy) {
            $repoint = $this->isRepointMove($occupancy, $room);
            $range   = $this->bookingRange($occupancy);
            $targets[$occupancy->id] = $rooms->filter(function ($target) use ($occupancy, $repoint, $range, $bookings_by_room) {
                return $this->moveTargetError($occupancy, $repoint, $range, $target, $bookings_by_room->get($target->id, collect())) === null;
            })->values();
        }
        return $targets;
    }

    // ห้องปลายทางที่ย้ายการจองนี้ไปได้ — ใช้กับช่อง "ห้อง" ในฟอร์มแก้ไขการจองรายวัน (partial check-in-info)
    public function moveTargetRoomsOfOccupancy($occupancy)
    {
        $room = Room::find(optional($occupancy)->ref_room_id);
        if (!$room || !in_array((int) $occupancy->status, [1, 2])) {
            return collect();
        }
        return $this->moveTargetsOfBookings($room, collect([$occupancy]))[$occupancy->id] ?? collect();
    }

    // หาการจองที่ช่วงวันทับกับ [start, end] (d/m/Y) — วันชนขอบไม่นับว่าทับ
    //   (เข้าพักวันเดียวกับวันสิ้นสุดของคนก่อนได้ / สิ้นสุดวันเดียวกับวันเข้าพักของคนถัดไปได้)
    // เทียบแบบ "วันที่ล้วน": Carbon::createFromFormat('d/m/Y') เติมเวลาปัจจุบันให้ (เช่น 28/02 11:40) จึงต้อง startOfDay
    // เริ่มวันเดียวกัน = ทับเสมอ (กันกรณีจองรายวัน 1 วัน ที่วันเริ่ม = วันสิ้นสุด หลุดเงื่อนไขช่วง)
    private function findOverlappingBooking($bookings, $start_date, $end_date)
    {
        $start_new = Carbon::createFromFormat('d/m/Y', $start_date)->startOfDay();
        $end_new   = Carbon::createFromFormat('d/m/Y', $end_date)->startOfDay();

        return $bookings->first(function ($booking) use ($start_new, $end_new) {
            $start_old = Carbon::parse($booking->start_stay_date)->startOfDay();
            $end_old   = Carbon::parse($booking->end_stay_date)->startOfDay();
            return ($start_new < $end_old && $end_new > $start_old) || $start_new->eq($start_old);
        });
    }

    // ด่านฝั่ง server ตอนทำ/แก้ไขสัญญา — ช่วง วันที่ทำสัญญา ถึง วันสิ้นสุดสัญญา ต้องไม่ทับการจองอื่นของห้อง (เช่นมีจองซ้อนรออยู่)
    // ไม่นับการจองของตัวเอง (occupancy เดียวกัน) / คืนข้อความแจ้งเตือน หรือ null ถ้าผ่าน
    private function contractOverlapMessage(Request $request, $room_id, $occupancy_id)
    {
        if (!$room_id || !$request->filled('contract_date') || !$request->filled('contract_end_date')) {
            return null;
        }
        try {
            $overlap = $this->findOverlappingBooking(
                $this->activeBookingsOfRoom($room_id, $occupancy_id),
                $request->contract_date,
                $request->contract_end_date
            );
        } catch (\Exception $e) {
            return null; // รูปแบบวันที่ผิด — ให้ขั้นตอนบันทึกเดิมจัดการ
        }
        if (!$overlap) {
            return null;
        }
        $room_name = optional(Room::find($room_id))->name;
        return 'ห้อง '.$room_name.' ทำสัญญาช่วงนี้ไม่ได้ เนื่องจากทับกับการจองอื่น ('
            .date('d/m/Y', strtotime($overlap->start_stay_date)).' - '.date('d/m/Y', strtotime($overlap->end_stay_date)).')'
            .'<br>กรุณาปรับวันที่ทำสัญญา/ระยะเวลาสัญญา ให้สิ้นสุดไม่เกินวันเข้าพักของการจองถัดไป';
    }

    // ด่านฝั่ง server ตอนบันทึกการจอง/เข้าพัก — ห้องที่เลือกต้องไม่ทับการจองเดิม
    // (หน้าฟอร์มเช็คผ่าน check_date_rent_room แล้ว แต่ถ้า JS ไม่ทำงาน/ข้ามขั้นตอน ยังบันทึกซ้อนได้)
    // คืนข้อความแจ้งเตือน หรือ null ถ้าจองได้
    private function reserveOverlapMessage(Request $request)
    {
        // ห้องที่เลือก: ช่องทางเลือกห้อง 1 (และฟอร์ม walk-in) = room_text_id / แบบเลือกจากผัง = buildings[ตึก][ชั้น][]
        if ($request->select_channel != 1 && is_array($request->buildings)) {
            $room_ids = collect($request->buildings)->flatten()->all();
        } else {
            $room_ids = (array) $request->room_text_id;
        }

        foreach (array_unique($room_ids) as $room_id) {
            $start = $request->input("room.$room_id.start_stay_date");
            $end   = $request->input("room.$room_id.end_stay_date");
            if (!$start || !$end) continue;

            try {
                $overlap = $this->findOverlappingBooking($this->activeBookingsOfRoom($room_id), $start, $end);
            } catch (\Exception $e) {
                continue; // รูปแบบวันที่ผิด — ให้ขั้นตอนบันทึกเดิมจัดการ
            }

            if ($overlap) {
                $room_name = optional(Room::find($room_id))->name;
                return 'ห้อง '.$room_name.' จองไม่ได้ เนื่องจากช่วงวันที่ทับกับการจองเดิม ('
                    .date('d/m/Y', strtotime($overlap->start_stay_date)).' - '.date('d/m/Y', strtotime($overlap->end_stay_date)).')'
                    .'<br>วันที่เข้าพักต้องเริ่มตั้งแต่วันสิ้นสุดของผู้จองก่อนหน้าเป็นต้นไป';
            }
        }
        return null;
    }




    
    // public function check_date_rent_room(Request $request, $id)
    // {
    //     $room = Room::find($id);
    //     if($room->status == 0){
    //         return true;
    //     }else{
    //         $start_date = Carbon::createFromFormat('d/m/Y', $request->start_date)->format('Y-m-d');

    //         if($room->status == 1){
    //             $end_stay_date = RoomForRents::where('ref_room_id', $id)->latest('id')->first()->end_stay_date;
    //         }else{
    //             $end_stay_date = Contract::where('ref_room_id', $id)->latest('id')->first()->contract_end_date;
    //         }
    //         // return $end_stay_date;
    //         if($end_stay_date >= $start_date){
    //             return response()->json([
    //                                         'status' => false,
    //                                         'message' => 'สามารถจองได้ ตั้งแต่วันที่ '.date('d/m/Y', strtotime($end_stay_date . ' +1 day')).' เป็นต้นไป',
    //                                         // '$room' => $room
    //                                     ]);
    //         }
    //     }
    //     return true;
    // }


    // public function reserve_form_check_user(Request $request){
    //     $keyword = $request->input('keyword');
    //     // $room = Room::where('name', $keyword)->first();
    //     $room = Room::orderBy('rooms.ref_floor_id','ASC')
    //         ->whereHas('floor.building', function ($query) {
    //             $query->where('ref_branch_id', session("branch_id"));
    //         })
    //         ->where('rooms.name',$keyword)
    //         ->where('rooms.status',0)
    //         ->first();
    //     return response()->json([
    //         'found' => $room ? true : false
    //     ]);
    // }
    public function show($id)
    {
        $data['page_url'] = 'room';

        $bill = new BillController();
        $bill->insert_payment_advance_receipt();
        DB::commit();
        
        $room = Room::find($id);
        // "ทำสัญญาแล้วหรือยัง" — ใช้แทนความหมายเดิมของ room.status == 2 (ตอนนี้ห้องเป็น "มีผู้พักอาศัย" ตั้งแต่เช็คอิน ก่อนทำสัญญา)
        $data['contract_done'] = (bool) Contract::where('ref_occupancy_id', optional($room)->ref_occupancy_id)->exists();

        $roomForRentQuery = RoomForRents::leftJoin('renters', 'room_for_rents.ref_renter_id', '=', 'renters.id')
                                                    ->where('room_for_rents.ref_room_id', $id)
                                                    ->select('room_for_rents.*','room_for_rents.id as room_for_rent_id', 'renters.*', 'renters.id as renter_id', DB::raw("CONCAT(renters.name, ' ', IFNULL(renters.surname, '')) as full_name"));
        // rfr ของ "การเข้าพักปัจจุบัน" ของห้อง — เดิมเอาแถวล่าสุดของห้องโดยไม่สน occupancy
        // ทำให้ได้ผู้จองซ้อน / การจองที่ยกเลิก แทนผู้เช่าปัจจุบัน
        $room_for_rent = null;
        if(optional($room)->ref_occupancy_id){
            $room_for_rent = (clone $roomForRentQuery)->where('room_for_rents.ref_occupancy_id', $room->ref_occupancy_id)
                                                    ->orderByRaw('room_for_rents.status = 0') // แถวที่ยังเปิดอยู่มาก่อน
                                                    ->orderBy('room_for_rents.id', 'asc')      // ผู้เช่าหลัก (แถวแรก) มาก่อน
                                                    ->first();
        }
        $room_for_rent = $room_for_rent ?? $roomForRentQuery->orderBy('room_for_rents.created_at', 'desc')->first();
        $data['room_for_rent'] = $room_for_rent;
        // $data['contract'] = $room_for_rent;
        // if($room->status == 2){
            $contract = Contract::where('ref_room_id', $id)->orderBy('id','DESC')->first();
            $data['contract'] = $contract;
        // }
        // $data['renter'] = Renter::leftJoin('room_for_rents', 'renters.id', '=', 'room_for_rents.ref_renter_id')
        //                             ->where('room_for_rents.ref_room_id', $id)
        //                             ->select('renters.*')
        //                             ->get();
        // ตัวเลือก "เลือกข้อมูลจากผู้เช่า" ในฟอร์มทำสัญญา = ผู้เช่าของการเข้าพักปัจจุบันของห้อง (เหมือน checkInData)
        // เดิม whereHas('room_for_rent.occupancy') อิง rfr แถวแรกของผู้เช่า (อาจเป็นห้องอื่น) ไม่ใช่การเข้าพักปัจจุบันของห้องนี้
        $renterQuery = Renter::orderBy('room_for_rents.id','asc')
                                    ->leftJoin('room_for_rents', 'renters.id', '=', 'room_for_rents.ref_renter_id')
                                    ->where('room_for_rents.ref_room_id', $id)
                                    ->where('room_for_rents.ref_occupancy_id', optional($room)->ref_occupancy_id)
                                    ->select('renters.*', DB::raw("CONCAT(renters.name, ' ', IFNULL(renters.surname, '')) as full_name"));
        $data['renter'] = (clone $renterQuery)->where('room_for_rents.status', '>', 0)->get();
        if($data['renter']->isEmpty()){
            // rfr ของ occupancy นี้ถูกปิดไปแล้ว (เช่นย้ายออกของผู้เช่าก่อนหน้าปิดทั้งห้อง) → ใช้แถวที่มี ไม่ให้ dropdown ว่าง
            $data['renter'] = $renterQuery->get();
        }

        $data['renter_wait_for_check_in'] = Occupancy::orderBy('id','asc')
                                    // ->whereHas('room_for_rent', function ($query) use ($id) {
                                    //     $query->where('ref_room_id', $id)
                                    //             ->whereIn('status',[1,2]);
                                    // })
                                    ->where('ref_room_id', $id)
                                    ->whereIn('status', [1])
                                    ->with('room_for_rent')
                                    ->get();

        // ประวัติย้ายห้อง: แสดงเฉพาะของ "ผู้เช่าปัจจุบัน" ในห้องนี้ (ไม่เอาของผู้เช่าคนก่อนที่ย้ายออกไปแล้ว)
        $data['room_move_historie'] = $this->currentTenantMoveHistories($room);

        $data['bill_month'] = RentBill::oldest()->first();

        // เดือนในแท็บชำระเงิน (เงื่อนไขเดียวกับ get_bill) ของผู้เช่าปัจจุบัน:
        //   บิลค้างชำระ (7) → เดือนของบิล ; บิลชำระแล้ว (5) → เดือนของ "วันที่ชำระเงิน" ในใบเสร็จ
        $current_occupancy_id = optional($room)->ref_occupancy_id;
        $bill_months = RentBill::whereHas('room_for_rent', function ($q) use ($id, $current_occupancy_id) {
                                    $q->where('ref_room_id', $id)->where('ref_occupancy_id', $current_occupancy_id);
                                })
                                ->where('ref_type_id', 1)
                                ->where('ref_status_id', 7)
                                ->select('month', 'year')
                                ->distinct()
                                ->get();
        $receipt_months = Receipt::whereIn('ref_rent_bill_id', RentBill::whereHas('room_for_rent', function ($q) use ($id, $current_occupancy_id) {
                                        $q->where('ref_room_id', $id)->where('ref_occupancy_id', $current_occupancy_id);
                                    })->where('ref_type_id', 1)->where('ref_status_id', 5)->select('id'))
                                ->where('ref_status_id', '!=', 0)
                                ->selectRaw('YEAR(COALESCE(payment_date, created_at)) as year, MONTH(COALESCE(payment_date, created_at)) as month')
                                ->distinct()
                                ->get();
        // เดือนที่มีบิลค่าเช่าค้างชำระ (ref_status_id = 7) ของผู้เช่าปัจจุบัน → แสดง "(ค้างชำระ)" สีแดงใน dropdown เลือกบิลย้อนหลัง
        $data['overdue_months'] = RentBill::whereHas('room_for_rent', function ($q) use ($id, $current_occupancy_id) {
                                    $q->where('ref_room_id', $id)->where('ref_occupancy_id', $current_occupancy_id);
                                })
                                ->where('ref_type_id', 1)
                                ->where('ref_status_id', 7)
                                ->get(['month', 'year'])
                                ->map(fn ($b) => (int) $b->year.'-'.(int) $b->month)
                                ->unique()->values()->all();
        // แสดงเฉพาะเดือนที่มีบิลให้ดูจริง (ไม่บังคับใส่เดือนปัจจุบันแล้ว) — หน้า view โหลดบิลของ option แรก (เดือนล่าสุด) แทน
        $data['month_year_bill'] = $bill_months->concat($receipt_months)
                                ->map(fn ($m) => (object) ['month' => (int) $m->month, 'year' => (int) $m->year])
                                ->filter(fn ($m) => $m->month >= 1 && $m->month <= 12 && $m->year > 0)
                                ->unique(fn ($m) => $m->year.'-'.$m->month)
                                ->sortByDesc(fn ($m) => $m->year * 100 + $m->month)
                                ->values();
        // $data['bill_month'] = RentBill::leftJoin('room_for_rents', 'rent_bills.ref_room_for_rent_id', '=', 'room_for_rents.id')
        //                     ->where('room_for_rents.ref_room_id', $id)
        //                     // ->where('rent_bills.ref_type_id', 1)
        //                     ->orderBy('rent_bills.year', 'DESC')
        //                     ->orderBy('rent_bills.month', 'DESC')
        //                     ->groupBy('rent_bills.month', 'rent_bills.year')
        //                     ->select('rent_bills.month', 'rent_bills.year')
        //                     ->get();
        // $invoice_old = RentBill::leftJoin('room_for_rents', 'rent_bills.ref_room_for_rent_id', '=', 'room_for_rents.id')
        //                     ->where('room_for_rents.ref_room_id', $id)
        //                     ->where('rent_bills.ref_type_id', 1)
        //                     ->orderBy('rent_bills.created_at', 'ASC')
        //                     ->first();
        $month_thai = [
            "T","มกราคม", "กุมภาพันธ์", "มีนาคม", "เมษายน", "พฤษภาคม", "มิถุนายน",
            "กรกฎาคม", "สิงหาคม", "กันยายน", "ตุลาคม", "พฤศจิกายน", "ธันวาคม"
        ];
        $data['month_thai'] = $month_thai;
        $data['receipt'] = Receipt::where('ref_room_id', $id)->where('ref_type_id', 3)->where('ref_status_id', '!=', 0)->orderBy('id','DESC')->first(); // ไม่เอาใบที่ยกเลิก (ค่าจองรายเดือนยกเลิก/ชำระใหม่ได้)
        if(!$data['receipt']){
            // ห้องที่ย้ายมา: ยกใบเสร็จค่าจอง (type 3) ของผู้เช่าเดิมผ่านประวัติย้ายห้อง มาอ้างอิงในฟอร์มทำสัญญา
            $mvHis = RoomMoveHistorie::where('new_room_id', $id)->orderBy('id','desc')->first();
            if($mvHis){
                $data['receipt'] = Receipt::where('ref_occupancy_id', $mvHis->ref_occupancy_id)->where('ref_type_id', 3)->where('ref_status_id', '!=', 0)->orderBy('id','DESC')->first();
            }
        }
        $data['room'] = $room;
        $data['otherRooms'] = Room::with('floor.building') // ชื่อตึกใช้แยกห้องชื่อซ้ำคนละตึก ใน select ย้ายห้อง
                                    ->whereHas('floor.building', function ($query) {
                                        $query->where('ref_branch_id', session("branch_id"));
                                    })->where('status', 0)->whereNot('id', $id)->get();
        // ย้ายห้อง: เลือกการจองที่จะย้ายได้ (ห้องที่มีหลายช่วง) + ห้องปลายทางที่ย้ายแต่ละการจองไปได้
        $data['moveBookings'] = $this->movableBookingsOfRoom($room);
        $data['moveTargets']  = $data['moveBookings']->isNotEmpty() ? $this->moveTargetsOfBookings($room, $data['moveBookings']) : [];
        if ($data['moveBookings']->isNotEmpty()) {
            $data['otherRooms'] = $data['moveTargets'][$data['moveBookings']->first()->id] ?? $data['otherRooms'];
        }
        $data['service'] = Service::where('ref_branch_id', session("branch_id"))->get();
        $data['discount'] = Discount::where('ref_branch_id', session("branch_id"))->get();
        $meter = Meter::where('ref_room_id', $id)->orderBy('created_at','DESC')->first();
        $data['meter'] = $meter;
        $data['room_has_service'] = RoomHasService::where('ref_room_id', $id)->pluck('ref_service_id')->toArray();
        $data['room_has_discount'] = RoomHasDiscount::where('ref_room_id', $id)->pluck('ref_discount_id')->toArray();
        $province = Province::find(@$room_for_rent->ref_province_id)->name_in_thai ?? '';
        $district = District::find(@$room_for_rent->ref_district_id)->name_in_thai ?? '';
        $subdistrict = Subdistrict::find(@$room_for_rent->ref_subdistrict_id);
        $data['asset'] = Asset::with(['room_has_asset' => function ($query) use ($id) { // ดึงข้อมูล รายการทรัพย์สิน (ทั้งหมดจากเมนู ตั้งค่า > รายการทรัพย์สิน)
                                        $query->where('ref_room_id', $id); // with โดยแค่อันที่ห้องนี้มี
                                    }])->orderBy('id','ASC')->get();
        $data['asset_has_room'] = RoomHasAsset::whereIn('ref_room_id', (array) $id)
                                                ->pluck('status', 'ref_asset_id')
                                                ->toArray();
        $data['address'] = $room_for_rent->addess.' '.@$subdistrict->name_in_thai.' '.@$district.' '.@$province.' '.@$subdistrict->zip_code;
        // return $room_for_rent->room_for_rent_id;
        /////////////////////////
        // $move_invoice_7 = RentBill::where('ref_status_id', 7)->where('ref_room_for_rent_id', $room_for_rent->room_for_rent_id)->first();
        // $move_invoice_2 = RentBill::where('ref_type_id', 2)->where('ref_room_for_rent_id', $room_for_rent->room_for_rent_id)->first();
        // $move_invoice_5 = RentBill::where('ref_type_id', 1)->where('ref_room_for_rent_id', $room_for_rent->room_for_rent_id)->first();
        // $move_contract = Contract::find(@$move_invoice_5->ref_contract_id);
        // $data['move_contract'] = $move_contract;
        // if(@$move_invoice_7){
        //     $data['move_expenses'] = AdditionalCosts::where('ref_rent_bill_id', $id)->get();
        //     $data['move_invoice_7'] = $move_invoice_7;
        //     $data['move_bank'] = Bank::get();
        // }
        // $data['move_invoice_2'] = $move_invoice_2;
        // $data['move_invoice_5'] = $move_invoice_5;
        /////////////////////////
        $data['notificate'] = Notificate::where('ref_room_id', $id)->visibleTypes()->get(); // เฉพาะหมวดที่มีสิทธิ์ (71-74)

        $rent_bill_contract = RentBill::where('ref_type_id', 2)->where('ref_occupancy_id', $room->ref_occupancy_id)->first('id'); // invoice ประกัน
        
        if(@$rent_bill_contract){
            $new_request = Request::create('/fake-url', 'GET', [
                'rent_bill_id' => $rent_bill_contract->id,
                'contract_id'  => $contract->id,
            ]);
            $data['room_deposit_form'] = $this->get_deposit($new_request);
        }

        return view('room/view', $data);
    }
//// เพิ่มผู้เช่า
    public function get_form_add_renter($room_id, $room_for_rent_id = null)
    {
        $data['page_url'] = 'room';
        $data['occupancy'] = null;
        $data['contract'] = null;
        if(@$room_for_rent_id){
            // return $room_for_rent_id;
            $room_for_rent = RoomForRents::find($room_for_rent_id);
            $data['renter_edit'] = $room_for_rent;
            // ข้อมูลการเข้าพัก/สัญญา สำหรับแท็บสัญญา
            if(@$room_for_rent->ref_occupancy_id){
                $occupancy = Occupancy::find($room_for_rent->ref_occupancy_id);
                $data['occupancy'] = $occupancy;
                $data['contract'] = $occupancy ? Contract::where('ref_occupancy_id', $occupancy->id)->orderBy('id','DESC')->first() : null;
            }
        }
        // return $room_for_rent->vehicles;
        $room = Room::find($room_id);
        $province = Province::get();
        $district = District::get();
        $subdistrict = Subdistrict::get();

        $data['room'] = $room;
        $data['province'] = $province;
        $data['district'] = $district;
        $data['subdistrict'] = $subdistrict;

        return view('room/add-renter', $data);
    }
//// ยกเลิกการจอง
    public function delete_reserve(Request $request, $occupancy_id)
    {
        \App\Support\Perm::authorizeReceipt(3, $occupancy_id, null, null, "cancel"); // ยกเลิกการจอง = ยกเลิกการชำระเงินค่าจอง (รายวัน 40 / รายเดือน 37)
        
        try{
            $occupancy = Occupancy::find($occupancy_id);
            $occupancy->status = 3;
            $occupancy->cancel_remark = $request->remark; // เหตุผลการยกเลิก (แสดงในรายงานจองรายเดือน)
            $occupancy->save();

            // ปิดรายการเช่า (room_for_rents) ของการจองที่ยกเลิก — ถ้าค้าง status 1/2 จะไปโผล่เป็นผู้เช่าในฟอร์มทำสัญญา/รายชื่อผู้เช่าปัจจุบันของห้องนี้
            RoomForRents::where('ref_occupancy_id', $occupancy_id)->where('status', '>', 0)->update(['status' => 0]);

            $occupancy_other = Occupancy::where('ref_room_id', $occupancy->ref_room_id)->whereIn('status', [1,2])->where('id', '!=', $occupancy_id)->first();
            if(!$occupancy_other){ // ถ้าไม่พบ occupancy ที่จอง หรือ มีผู้พักอาศัย
                $room = Room::where('id', $occupancy->ref_room_id)->update(['status' => 0]);
            }
            
                if($request->deposit_reserve_refund == 1 && Receipt::where('ref_type_id', 3)->where('ref_occupancy_id', $occupancy_id)->where('ref_status_id', '!=', 0)->exists()){ // คืนเงินเฉพาะเมื่อมีใบเสร็จค่าจองที่ยังใช้ได้

                    $re = Receipt::where('ref_type_id', 3)->where('ref_occupancy_id', $occupancy_id)->where('ref_room_id',$occupancy->ref_room_id)->where('ref_status_id', '!=', 0)->orderBy('id')->first(); // ใบที่ยังใช้ได้ (ใบที่ยกเลิกแล้วไม่ต้องคืนเงิน)

                    $receipt = new Receipt;
                    $receipt->receipt_number =  $this->generateReceiptCode();
                    $receipt->ref_room_id  =  $re->ref_room_id;
                    $receipt->ref_occupancy_id  =  $re->ref_occupancy_id;
                    $receipt->ref_rent_bill_id  =  $re->ref_rent_bill_id;
                    $receipt->ref_contract_id  =  $re->ref_contract_id;
                    $receipt->ref_renter_id  =  $re->ref_renter_id;
                    $receipt->payment_format  =  $re->payment_format;
                    $receipt->payment_channel  =  $re->payment_channel;
                    $receipt->ref_bank_id  =  $re->ref_bank_id;
                    $receipt->transfer_time  =  $re->transfer_time;
                    $receipt->payment_date  =  $re->payment_date;
                    $receipt->amount  =  $re->amount;
                    $receipt->ref_type_id  =  $re->ref_type_id;
                    $receipt->evidence_of_money_transfer  =  $re->evidence_of_money_transfer;
                    $receipt->ref_user_id =  $re->ref_user_id;
                    $receipt->remark  =  $re->remark;
                    $receipt->save();

                    foreach($re->payment_list as $re_list){
                        $pay_list = new PaymentList; // สร้างรายการ ค่าห้อง
                        $pay_list->title  =  $re_list->title;
                        $pay_list->price  =  $re_list->price*-1;
                        $pay_list->ref_payment_id  =  $receipt->id;
                        $pay_list->document_type  =  2;
                        $pay_list->save();
                    }
                    
                    $expenses = new IncomeExpenses;
                    $expenses->type  =  2;
                    $expenses->label  =  "ใบเสร็จคืนเงินค่าจองห้อง";
                    $expenses->amount  =  abs($receipt->total_amount);
                    $expenses->date  =  Carbon::now();
                    $expenses->ref_room_id  =  $occupancy->ref_room_id;
                    $expenses->ref_category_id  =  1;
                    $expenses->name  =  $occupancy->room_for_rent->renter->name;
                    $expenses->address  =  $occupancy->room_for_rent->renter->address;
                    $expenses->id_card_number  =  $occupancy->room_for_rent->renter->id_card_number;
                    $expenses->branch  =  0;
                    $expenses->phone  =  $occupancy->room_for_rent->renter->phone;
                    $expenses->remark  =  $request->remark ?? '';
                    $expenses->ref_user_id  =  Auth::id();
                    $expenses->ref_receipt_id  =  $receipt->id;
                    $expenses->ref_branch_id  =  session("branch_id");
                    $expenses->save();
                }
            DB::commit();

            return true;
        } catch (QueryException $err) {
            DB::rollBack();
            throw $err; // ย้อนข้อมูลแล้วโยนต่อ → ajax ได้ 500 (error handler ของหน้าเว็บ) เหมือนเดิม
        }
    }
    // เช็คอินได้ตั้งแต่ "วันที่เข้าพัก" ของการจองเป็นต้นไป — ยังไม่ถึงวัน คืนข้อความแจ้งเตือน (ถึงวันแล้ว/ไม่มีวันที่ = null)
    // ใช้ทั้งฝั่ง server (check_in, day_insert_check_in) และฝั่ง view (ปิดปุ่มเช็คอิน) ให้เงื่อนไขตรงกัน
    public static function checkInNotYetMessage($occupancy)
    {
        $r_f_r = optional($occupancy)->room_for_rent;
        $start_date = optional($r_f_r)->start_stay_date ?: optional($r_f_r)->date_stay;
        if(!$start_date){
            return null;
        }

        $start_date = Carbon::parse($start_date)->startOfDay();
        if(Carbon::today()->lt($start_date)){
            return 'ยังไม่ถึงวันที่เข้าพัก ('.$start_date->format('d/m/Y').') ไม่สามารถเช็คอินได้';
        }

        return null;
    }
//// เช็คอิน (เปลี่ยนสถานะการจองเป็น เข้าพัก ก่อนทำสัญญา)
    public function check_in(Request $request, $occupancy_id)
    {
        try{
            $occupancy = Occupancy::find($occupancy_id);
            if(!$occupancy){
                return response()->json(['status' => false, 'message' => 'ไม่พบข้อมูลการจอง']);
            }

            $not_yet_message = self::checkInNotYetMessage($occupancy);
            if($not_yet_message){
                return response()->json(['status' => false, 'message' => $not_yet_message]);
            }

            $room = Room::find($occupancy->ref_room_id);
            // กรณีจองซ้อน: ห้องยังมีผู้เช่าอื่นเช็คอินอยู่ (status 2) และยังไม่ย้ายออก (ห้องพักยัง active) → ยังเช็คอินไม่ได้
            // เงื่อนไข room_for_rent.status = 1 กันเคสผู้เช่าเดิมที่ย้ายออกแล้ว (ห้องพักถูกปิด status 0) ไม่ให้บล็อกการเช็คอินผู้เช่าใหม่
            $other_checked_in = Occupancy::where('ref_room_id', $occupancy->ref_room_id)
                                            ->where('status', 2)
                                            ->where('id', '!=', $occupancy->id)
                                            ->whereHas('room_for_rent', function($q){
                                                $q->where('status', 1);
                                            })
                                            ->exists();
            if($other_checked_in){
                return response()->json(['status' => false, 'message' => 'ห้องนี้ยังมีผู้เช่าเดิมเข้าพักอยู่ ไม่สามารถเช็คอินได้ จนกว่าผู้เช่าเดิมจะย้ายออก']);
            }

            $occupancy->status = 2; // เข้าพัก
            $occupancy->check_in_date = date('Y-m-d');
            $occupancy->check_in_at = date('Y-m-d H:i:s'); // วันเวลาที่กดเช็คอินจริง (ใช้แสดงผล)
            $occupancy->save();

            // ค่าจองที่ชำระผ่าน Agoda / Expedia / Airbnb (ยังไม่มีรายรับ) → ลงรายรับตอนเช็คอิน
            $this->createDeferredOtaIncome($occupancy);

            // เช็คอิน = เข้าอยู่: ตั้งห้องเป็น "มีผู้พักอาศัย" (status 2) ทันที เหมือน flow รายวัน
            // ขั้นตอนทำสัญญา/ชำระค่าแรกเข้ายังทำต่อได้ โดยอิงจาก "มีสัญญาแล้วหรือยัง" ($contract_done) แทน room.status
            if($room){
                $room->ref_occupancy_id = $occupancy->id;
                $room->status = 2; // มีผู้พักอาศัย
                $room->save();
            }

            DB::commit();
            return response()->json(['status' => true, 'message' => 'เช็คอินเรียบร้อยแล้ว']);
        } catch (QueryException $err) {
            DB::rollBack();
            return response()->json(['status' => false, 'message' => 'เกิดข้อผิดพลาด']);
        }
    }
//// แก้ไขการจอง (ก่อนเช็คอิน)
    public function update_reserve(Request $request, $occupancy_id)
    {
        try{
            $occupancy = Occupancy::find($occupancy_id);
            if(!$occupancy){
                return response()->json(['status' => false, 'message' => 'ไม่พบข้อมูลการจอง']);
            }

            $r_f_r = RoomForRents::where('ref_occupancy_id', $occupancy_id)->first();

            // ย้ายห้องพร้อมการแก้ไข (ช่อง "ห้อง" ในฟอร์มแก้ไขการจองรายวัน) — ส่ง new_room_id ต่างจากห้องเดิม = ย้าย
            $new_room_id = (int) $request->input('new_room_id');
            $move_room   = $new_room_id > 0 && $new_room_id !== (int) $occupancy->ref_room_id;
            if($move_room){
                if(!\App\Support\Perm::allowed(\App\Support\Perm::CHANGE_ROOM)){
                    return response()->json(['status' => false, 'message' => 'คุณไม่มีสิทธิ์ย้ายห้อง']);
                }
                if(trim((string) $request->input('move_remark')) === ''){
                    return response()->json(['status' => false, 'message' => 'กรุณากรอกหมายเหตุการย้ายห้อง']);
                }
            }

            // ด่านฝั่ง server: ช่วงวันที่ใหม่ต้องไม่ทับการจอง/การเข้าพักอื่นของห้องเดียวกัน (ไม่นับตัวเอง)
            //   ย้ายห้องด้วย → ไม่เช็คทับกับห้องเดิม (เช็คเฉพาะรูปแบบ/ลำดับวัน) ช่วงทับของห้องใหม่ change_room เช็คเองด้านล่าง
            //   ใช้กับทุกฟอร์มที่ยิงมา (แก้ไขการจองรายเดือน / แก้ไขข้อมูลผู้เข้าพักรายวัน) — ฟอร์มรายวันไม่มีเช็คฝั่งหน้าเว็บ
            //   ฟอร์มรายเดือนเช็คตอนเปลี่ยนวัน แต่ข้ามได้ (เปลี่ยนวันซ้อนระหว่างที่กำลังเช็ค / กดบันทึกก่อนผลเช็คกลับมา)
            if($r_f_r && ($request->filled('start_stay_date') || $request->filled('end_stay_date'))){
                $date_message = $this->reserveEditDateMessage($occupancy, $r_f_r, $request, !$move_room);
                if($date_message){
                    // title/icon แยก → หน้าเว็บแสดงเป็น popup จัดรูปแบบ (ไม่ใช่ข้อความแดงก้อนเดียว)
                    // หัวข้อ "ไม่สามารถแก้ไขได้" + สาเหตุเป็นบรรทัดแรกของรายละเอียด
                    return response()->json([
                        'status'  => false,
                        'title'   => 'ไม่สามารถแก้ไขได้',
                        'message' => '<div style="font-weight:600;color:#ff9f43;margin-bottom:12px;">'.$date_message['title'].'</div>'.$date_message['html'],
                        'icon'    => 'warning',
                    ]);
                }
            }

            if($r_f_r){
                // ข้อมูลการเข้าพัก (แก้ไขได้ทุกอย่าง ยกเว้นค่าจอง)
                if(@$request->start_stay_date){
                    $r_f_r->start_stay_date = Carbon::createFromFormat('d/m/Y', $request->start_stay_date)->format('Y-m-d');
                }
                if(@$request->end_stay_date){
                    $r_f_r->end_stay_date = Carbon::createFromFormat('d/m/Y', $request->end_stay_date)->format('Y-m-d');
                }
                if($request->filled('period')){
                    $r_f_r->period = $request->period;
                }
                // รายวันเก็บระยะเวลาในฟิลด์ period_day (คนละฟิลด์กับรายเดือน)
                if($request->filled('period_day')){
                    $r_f_r->period_day = $request->period_day;
                }
                $r_f_r->save();

                // อัปเดตข้อมูลผู้เช่า (ตามฟอร์มจอง ยกเว้นค่าจอง)
                if($r_f_r->ref_renter_id){
                    $renter = Renter::find($r_f_r->ref_renter_id);
                    if($renter){
                        if($request->has('prefix'))               $renter->prefix = $request->prefix ?: null; // ว่าง = ไม่ระบุคำนำหน้า
                        if($request->filled('name'))              $renter->name = $request->name;
                        if($request->has('surname'))              $renter->surname = $request->surname;
                        if($request->has('salary'))               $renter->salary = $request->salary;
                        if($request->filled('phone'))             $renter->phone = $request->phone;
                        if($request->filled('id_card_number'))    $renter->id_card_number = $request->id_card_number;
                        if($request->has('address'))              $renter->address = $request->address;
                        if($request->filled('ref_province_id'))   $renter->ref_province_id = $request->ref_province_id;
                        if($request->filled('ref_district_id'))   $renter->ref_district_id = $request->ref_district_id;
                        if($request->filled('ref_subdistrict_id'))$renter->ref_subdistrict_id = $request->ref_subdistrict_id;
                        if($request->has('zipcode'))              $renter->zipcode = $request->zipcode;
                        if($request->filled('birthdate')){
                            $renter->birthdate = Carbon::createFromFormat('d/m/Y', $request->birthdate)->format('Y-m-d');
                        }
                        if($request->has('booking_channel'))      $renter->booking_channel = $request->booking_channel;
                        if($request->has('booking_number'))       $renter->booking_number = $request->booking_number;
                        if($request->filled('booking_date')){
                            $renter->booking_date = Carbon::createFromFormat('d/m/Y', $request->booking_date)->format('Y-m-d');
                        }
                        // อัปเดตรูปบัตรประชาชน/หลักฐาน เฉพาะเมื่อมีการเลือกไฟล์ใหม่ (ไม่งั้นคงรูปเดิม)
                        $new_id_card_image = $this->storeIdCardImage($request);
                        if($new_id_card_image){
                            $renter->id_card_image = $new_id_card_image;
                        }
                        $renter->save();
                    }
                }
            }

            // ย้ายห้อง = ขั้นสุดท้าย ใช้ flow ย้ายห้องเดิม (change_room) ใน transaction เดียวกัน
            //   อ่านวันที่ที่เพิ่งแก้ด้านบนไปเช็คช่วงทับของห้องใหม่ / สำเร็จ → change_room commit ทั้งชุด
            //   ไม่สำเร็จ → rollback ทั้งหมด (รวมข้อมูลที่แก้ด้านบน) ให้ผู้ใช้แก้แล้วบันทึกใหม่
            if($move_room){
                $move_request = new Request([
                    'remark'       => $request->input('move_remark'),
                    'occupancy_id' => $occupancy->id,
                ]);
                $move_result = $this->change_room($move_request, $occupancy->ref_room_id, $new_room_id)->getData(true);
                if(empty($move_result['status'])){
                    DB::rollBack();
                    return response()->json([
                        'status'  => false,
                        'title'   => 'ไม่สามารถย้ายห้องได้',
                        'message' => $move_result['message'] ?? 'เกิดข้อผิดพลาด',
                        'icon'    => 'error',
                    ]);
                }
                return response()->json([
                    'status'      => true,
                    'message'     => 'แก้ไขการจองและย้ายห้องเรียบร้อยแล้ว',
                    'new_room_id' => $new_room_id,
                ]);
            }

            DB::commit();
            return response()->json(['status' => true, 'message' => 'แก้ไขการจองเรียบร้อยแล้ว']);
        } catch (QueryException $err) {
            DB::rollBack();
            return response()->json(['status' => false, 'message' => 'เกิดข้อผิดพลาด']);
        }
    }
    // ตรวจช่วงวันที่ตอนแก้ไขการจอง — คืน ['title' => หัวข้อ, 'html' => รายละเอียด] หรือ null ถ้าแก้ได้
    //   $check_overlap = false → เช็คเฉพาะรูปแบบ/ลำดับวัน (ใช้ตอนย้ายห้องพร้อมกัน ห้องเดิมไม่เกี่ยวแล้ว)
    private function reserveEditDateMessage($occupancy, $r_f_r, Request $request, $check_overlap = true)
    {
        try {
            $start = $request->filled('start_stay_date')
                ? Carbon::createFromFormat('d/m/Y', $request->start_stay_date)->startOfDay()
                : Carbon::parse($r_f_r->start_stay_date)->startOfDay();
            $end = $request->filled('end_stay_date')
                ? Carbon::createFromFormat('d/m/Y', $request->end_stay_date)->startOfDay()
                : Carbon::parse($r_f_r->end_stay_date)->startOfDay();
        } catch (\Exception $e) {
            return ['title' => 'รูปแบบวันที่ไม่ถูกต้อง', 'html' => 'กรุณาระบุวันที่เป็น วัน/เดือน/ปี'];
        }
        if ($end->lt($start)) {
            return ['title' => 'วันที่ไม่ถูกต้อง', 'html' => 'วันที่ออกต้องไม่ก่อนวันที่เข้าพัก'];
        }

        $room_id = $occupancy->ref_room_id ?: $r_f_r->ref_room_id;
        if (!$room_id || !$check_overlap) {
            return null;
        }
        $overlap = $this->findOverlappingBooking(
            $this->activeBookingsOfRoom($room_id, $occupancy->id),
            $start->format('d/m/Y'),
            $end->format('d/m/Y')
        );
        if (!$overlap) {
            return null;
        }
        $renter_name = optional(optional(RoomForRents::with('renter')->where('ref_occupancy_id', $overlap->ref_occupancy_id)->first())->renter)->fullName();
        // ข้อมูลการจองที่ชน = สี warning (ส้ม Vuexy #ff9f43) ให้เด่น
        $row = function ($label, $value, $warn = false) {
            return '<tr><td style="color:#6f6b7d;padding:4px 16px 4px 0;white-space:nowrap;vertical-align:top;">'.$label.'</td>'
                 .'<td style="padding:4px 0;font-weight:600;'.($warn ? 'color:#ff9f43;' : '').'">'.$value.'</td></tr>';
        };
        $html = '<table style="margin:0 auto;text-align:left;">'
              .$row('ห้อง', e(optional(Room::find($room_id))->name))
              .$row('ช่วงที่แก้ไข', $start->format('d/m/Y').' – '.$end->format('d/m/Y'))
              .$row('ทับกับการจองของ', e($renter_name ?: '-'), true)
              .$row('ช่วงที่จองไว้', date('d/m/Y', strtotime($overlap->start_stay_date)).' – '.date('d/m/Y', strtotime($overlap->end_stay_date)), true)
              .'</table>'
              .'<div style="margin-top:14px;color:#6f6b7d;">กรุณาเลือกช่วงวันที่ที่ไม่ทับกับการจองอื่น</div>';
        return ['title' => 'ช่วงวันที่ทับกับการจองอื่น', 'html' => $html];
    }

    // คืน HTML แถวข้อมูลผู้เข้าพักรายวัน (#ci_view) — ใช้ re-render หลังแก้ไขแบบไม่ refresh
    public function get_check_in_info_view($occupancy_id)
    {
        $occupancy = Occupancy::find($occupancy_id);
        return view('room.partials.check-in-info-view', ['occupancy' => $occupancy]);
    }
// เข้าพักโดยไม่ต้องจอง รายวัน Form
    public function get_walk_in_day($room_id)
    {
        // return Auth::id();
        $data['page_url'] = 'room';
        $data['room_id'] = $room_id;

        $data['province'] = Province::get();
        $data['district'] = District::get();
        $data['subdistrict'] = Subdistrict::get();
        
        $data['all_rooms'] = Room::whereHas('floor.building', function ($query) {
                                        $query->where('ref_branch_id', session("branch_id"));
                                    })->get();
        $data['buildings'] = Building::where('ref_branch_id', session("branch_id"))->get();
        $data['bank'] = Bank::where('ref_branch_id', session("branch_id"))->get();
                                    
        $room = Room::find($room_id);
        $data['check_in'] = "1";
        $data['room'] = $room;
        $data['service'] = Service::where('ref_branch_id', session("branch_id"))->get();
        $data['discount'] = Discount::where('ref_branch_id', session("branch_id"))->get();
        $data['room_has_service'] = RoomHasService::where('ref_room_id', $room_id)->pluck('ref_service_id')->toArray();
        $data['room_has_discount'] = RoomHasDiscount::where('ref_room_id', $room_id)->pluck('ref_discount_id')->toArray();
        $meter = Meter::where('ref_room_id', $room_id)->orderBy('created_at','DESC')->first();
        $data['meter'] = $meter;
        
        return view('room/room-walk-in-day-form', $data);
    }
// เข้าพักโดยไม่ต้องจอง รายเดือน Form
    public function get_check_in($room_id)
    {
        // return Auth::id();
        $data['page_url'] = 'room';

        $room = Room::find($room_id);
        $data['check_in'] = "1";
        $data['room'] = $room;
        $data['service'] = Service::where('ref_branch_id', session("branch_id"))->get();
        $data['discount'] = Discount::where('ref_branch_id', session("branch_id"))->get();
        $data['room_has_service'] = RoomHasService::where('ref_room_id', $room_id)->pluck('ref_service_id')->toArray();
        $data['room_has_discount'] = RoomHasDiscount::where('ref_room_id', $room_id)->pluck('ref_discount_id')->toArray();
        $meter = Meter::where('ref_room_id', $room_id)->orderBy('created_at','DESC')->first();
        $data['meter'] = $meter;
        // เก็บข้อมูลที่อยู่เหมือนหน้าจอง (walk-in รวมขั้นตอนจอง+ทำสัญญา)
        $data['province'] = Province::get();
        $data['district'] = District::get();
        $data['subdistrict'] = Subdistrict::get();
        $data['bank'] = Bank::where('ref_branch_id', session("branch_id"))->get();

        return view('room/room-check-in-form', $data);
    }
// รายละเอียด การจอง การทำสัญญา
    public function get_check_in_detail($occupancy_id)
    {
        \App\Support\Perm::authorize((int) optional(Occupancy::find($occupancy_id))->booking_type === 1 ? \App\Support\Perm::DAY_BOOKING_VIEW : \App\Support\Perm::MONTH_BOOKING_VIEW, "ดูข้อมูลการจอง");
        $data = $this->checkInData($occupancy_id);
        return view('room/room-check-in', $data);
    }
    // สร้าง $data สำหรับ flow เช็คอิน/ทำสัญญา/ชำระเงิน (ใช้ร่วมหน้าเต็ม check-in-detail และโหมด embed ใน modal)
    private function checkInData($occupancy_id)
    {
        $occupancy = Occupancy::find($occupancy_id);
        // return Auth::id();
        $data['page_url'] = 'room';

        $room = Room::find($occupancy->ref_room_id);
        $room_for_rent = RoomForRents::where('ref_occupancy_id', $occupancy_id)->first();

        // ใบเสร็จค่าจอง (สำหรับแสดงในหน้าเช็คอิน)
        $data['receipt_reserve'] = Receipt::where('ref_occupancy_id', $occupancy_id)
                                ->where('ref_type_id', 3)
                                ->orderBy('id',"DESC")
                                ->get();

        $receipt_deposit = Receipt::where('ref_occupancy_id', $occupancy_id)
                                // ->whereHas('room', function ($query) use ($occupancy_id) {
                                //     $query->where('ref_occupancy_id', $occupancy_id);
                                // })
                                ->where('ref_type_id', 2)
                                ->orderBy('id',"DESC")
                                ->first(); // ใบเสร็จ

        $receipt_rent = Receipt::where('ref_occupancy_id', $occupancy_id)
                                // ->whereHas('room', function ($query) use ($occupancy_id) {
                                //     $query->where('ref_occupancy_id', $occupancy_id);
                                // })
                                ->where('ref_type_id', 1)
                                ->orderBy('id',"DESC")
                                ->first(); // ใบเสร็จ

        $data['check_in'] = "1";
        $data['occupancy'] = $occupancy;
        $data['room'] = $room;
        $data['room_for_rent'] = $room_for_rent;
        $data['receipt_deposit'] = $receipt_deposit;
        $data['receipt_rent'] = $receipt_rent;
        $data['service'] = Service::where('ref_branch_id', session("branch_id"))->get();
        $data['discount'] = Discount::where('ref_branch_id', session("branch_id"))->get();
          
        $data['province'] = Province::get();
        $data['district'] = District::get();
        $data['subdistrict'] = Subdistrict::get();
        
        $data['days'] = [
            'Sunday'    => 'อาทิตย์',
            'Monday'    => 'จันทร์',
            'Tuesday'   => 'อังคาร',
            'Wednesday' => 'พุธ',
            'Thursday'  => 'พฤหัสบดี',
            'Friday'    => 'ศุกร์',
            'Saturday'  => 'เสาร์',
        ];

        // รายเดือน
        
        $data['renter'] = Renter::orderBy('room_for_rents.id','asc')
                                    ->leftJoin('room_for_rents', 'renters.id', '=', 'room_for_rents.ref_renter_id')
                                    ->where('room_for_rents.ref_occupancy_id', $occupancy_id)
                                    // ->where('room_for_rents.status', 1)
                                    // ->whereHas('room_for_rent.occupancy', function ($query) use ($id) {
                                    //     $query->where('status', 2);
                                    // })
                                    ->select('renters.*', DB::raw("CONCAT(renters.name, ' ', IFNULL(renters.surname, '')) as full_name"))
                                    ->get();
                                    
        // มิเตอร์เข้าพัก = เลขมิเตอร์ของ "เดือนก่อน" (เช่น เดือนนี้เดือน 7 → ใช้เดือน 6)
        // month/year เก็บเป็น INT ในตาราง meters
        $prevMonth = (int)date('m') - 1;
        $prevYear  = (int)date('Y');
        if ($prevMonth < 1) { $prevMonth = 12; $prevYear -= 1; }

        $meter = Meter::where('ref_room_id', $room->id)
                        ->where('month', $prevMonth)
                        ->where('year', $prevYear)
                        ->first();
        // เผื่อไม่มีแถวเดือนก่อน (ห้องใหม่/ยังไม่ generate) → fallback เป็นแถวล่าสุด
        if(!$meter){
            $meter = Meter::where('ref_room_id', $room->id)->orderBy('created_at','DESC')->first();
        }
        // $data['renter'] = $renter;
        $data['meter'] = $meter;
        $data['province'] = Province::get();
        $data['district'] = District::get();
        $data['subdistrict'] = Subdistrict::get();

        $contractQuery = Renter::leftJoin('room_for_rents', 'renters.id', '=', 'room_for_rents.ref_renter_id')
                                ->where('room_for_rents.ref_occupancy_id', $occupancy_id)
                                ->select('renters.*', 'room_for_rents.deposit', 'room_for_rents.payment_received_date', 'room_for_rents.start_stay_date', 'room_for_rents.period', 'room_for_rents.end_stay_date','renters.id as renter_id', DB::raw("CONCAT(renters.name, ' ', IFNULL(renters.surname, '')) as full_name"))
                                ->orderBy('room_for_rents.status', 'asc');
        // ปกติใช้ rfr ที่ยังเปิดอยู่ (status > 0) — ถ้าถูกปิดไปแล้ว (เช่นโดนย้ายออกของผู้เช่าก่อนหน้าปิดทั้งห้อง) ใช้แถวที่มีแทนการปล่อยหน้าพัง
        $contract = (clone $contractQuery)->where('room_for_rents.status', '>', 0)->first()
                    ?? $contractQuery->first();

        $contract->water_meter_start_living = optional($meter)->water_unit;
        $contract->electricity_meter_start_living = optional($meter)->electricity_unit;

        if(@$occupancy->contract){
            // return 1234;
            $contract = Contract::where('contracts.ref_occupancy_id', $occupancy_id)
                                    ->leftJoin('renters', 'contracts.ref_renter_id', '=', 'renters.id')
                                    ->orderBy('id','DESC')
                                    ->select('renters.*', 'contracts.id as contracts_id', 'contracts.contract_date', 'contracts.address as contracts_address', 'contracts.water_meter_start_living', 'contracts.electricity_meter_start_living', 'contracts.period', 'contracts.contract_end_date', 'renters.id as renter_id', DB::raw("CONCAT(renters.name, ' ', IFNULL(renters.surname, '')) as full_name"))
                                    ->addSelect(self::contractRenterColumns()) // ข้อมูลผู้เช่าตามสัญญา
                                    ->first();
            // $data['contract'] = $contract;
        }
        
        $data['receipt'] = Receipt::where('ref_room_id', $room->id)->where('ref_type_id', 3)->where('ref_status_id', '!=', 0)->orderBy('id','DESC')->first(); // ไม่เอาใบที่ยกเลิก

        $province = Province::find($contract->ref_province_id)->name_in_thai ?? '';
        $district = District::find($contract->ref_district_id)->name_in_thai ?? '';
        $subdistrict = Subdistrict::find($contract->ref_subdistrict_id);
        $data['address'] = $contract->addess.' '.@$subdistrict->name_in_thai.' '.@$district.' '.@$province.' '.@$subdistrict->zip_code;
        $data['contract'] = $contract;
        
        $data['service'] = Service::where('ref_branch_id', session("branch_id"))->get();
        $data['discount'] = Discount::where('ref_branch_id', session("branch_id"))->get();

        $data['room_has_service'] = RoomHasService::where('ref_room_id', $room->id)->pluck('ref_service_id')->toArray();
        $data['room_has_discount'] = RoomHasDiscount::where('ref_room_id', $room->id)->pluck('ref_discount_id')->toArray();
        $rent_bill_id = RentBill::where('ref_type_id', 2)->where('ref_occupancy_id', $occupancy_id)->first('id'); // invoice ประกัน
        
        $bill = new BillController();
        $bill->insert_payment_advance_receipt();

        DB::commit();
        // return $contract;
        if(@$rent_bill_id){
            $new_request = Request::create('/fake-url', 'GET', [
                'rent_bill_id' => $rent_bill_id->id,
                'contract_id'  => $contract->contracts_id,
            ]);
            $data['room_deposit_form'] = $this->get_deposit($new_request);
        }
        // "ทำสัญญาแล้วหรือยัง" — ใช้คุม flow ในหน้า/modal
        $data['contract_done'] = (bool) @$occupancy->contract;

        return $data;
    }
//// รายการทรัพย์สิน
    public function get_asset($room_id, $asset_id)
    {
        $data['page_url'] = 'room';
        
        $room_has_asset = RoomHasAsset::where('ref_room_id', $room_id)->where('ref_asset_id', $asset_id)->first();
        if($room_has_asset){

            $data['room_has_asset'] = $room_has_asset;

        }else{
            $insert = new RoomHasAsset();
            $insert->ref_room_id = $room_id;
            $insert->ref_asset_id = $asset_id;
            $insert->status = 0;
            $insert->condition = 1;
            $insert->image_name = "";
            $insert->remark = "";
            $insert->save();

            $data['room_has_asset'] = $insert;

            DB::commit();
        }
        
        return view('room/room-asset-form', $data);
    }

//// ย้ายออก
    /**
     * ย้ายออกห้องที่เข้าพักแล้วแต่ยังไม่มีสัญญาเช่า (รายวัน / รายเดือนยังไม่ทำสัญญา)
     * หน้าย้ายออกทั้งหมด (บิลย้ายออก/เงินประกัน/หนี้สูญ/สรุป) ผูกกับ ref_contract_id → สร้างสัญญาจากข้อมูลการเข้าพักให้อัตโนมัติ
     * แล้วผูกบิล/ใบเสร็จของการเข้าพักนี้ที่ยังไม่มีสัญญาเข้ากับสัญญานี้ (เช่น บิล/ใบเสร็จเงินประกันรายวัน) ให้คิดยอดคืนประกันได้ถูก
     */
    private function ensureMoveOutContract(Room $room)
    {
        $occupancy_id = $room->ref_occupancy_id;
        if(!$occupancy_id){ return null; }

        $existing = Contract::where('ref_occupancy_id', $occupancy_id)->orderBy('id','DESC')->first();
        if($existing){ return $existing; }

        $rfr = RoomForRents::where('ref_occupancy_id', $occupancy_id)->where('ref_room_id', $room->id)->orderBy('id','DESC')->first()
            ?? RoomForRents::where('ref_occupancy_id', $occupancy_id)->orderBy('id','DESC')->first();
        $renter = optional($rfr)->renter;
        if(!$rfr || !$renter){ return null; }

        $meter = Meter::where('ref_room_id', $room->id)->orderBy('created_at','DESC')->first();
        $start_date = $rfr->start_stay_date ?: optional(Occupancy::find($occupancy_id))->created_at;
        $start_date = $start_date ? Carbon::parse($start_date)->format('Y-m-d') : date('Y-m-d');
        $end_date = $rfr->end_stay_date ? Carbon::parse($rfr->end_stay_date)->format('Y-m-d') : date('Y-m-d');

        $contract = new Contract;
        $contract->ref_occupancy_id = $occupancy_id;
        $contract->ref_renter_id = $renter->id;
        $contract->ref_room_id = $room->id;
        $contract->phone = (string) ($renter->phone ?? '');
        $contract->id_card_number = (string) ($renter->id_card_number ?? '');
        $contract->address = $renter->address;
        $contract->contract_date = $start_date;
        $contract->period = 0;
        $contract->contract_end_date = $end_date;
        $contract->remark = 'สร้างอัตโนมัติตอนย้ายออก (ไม่ได้ทำสัญญาเช่า)';
        $contract->security_deposit = 0;
        $contract->deduction_booking_amount = 0;
        // เลขมิเตอร์ตั้งต้น = เลขย้ายออกของผู้เช่าคนก่อน ถ้าไม่มีใช้เลขมิเตอร์ล่าสุดของห้อง (เหมือน "ไม่ติ๊ก" ในฟอร์มทำสัญญา)
        $contract->water_meter_start_living = (int) ($room->move_out_water_meter ?: optional($meter)->water_unit);
        $contract->electricity_meter_start_living = (int) ($room->move_out_electricity_meter ?: optional($meter)->electricity_unit);
        $contract->use_start_living_meter = 0;
        $contract->save();

        RentBill::where('ref_occupancy_id', $occupancy_id)->whereNull('ref_contract_id')->update(['ref_contract_id' => $contract->id]);
        Receipt::where('ref_occupancy_id', $occupancy_id)->whereNull('ref_contract_id')->update(['ref_contract_id' => $contract->id]);

        return $contract;
    }

    public function get_move_out($id)
    {
        $room = Room::find($id);
        $data['room'] = $room;
        if(in_array($room->status, [0,1])){
            return ['html' => '<div class="text-center mx-4 text-muted">
                        <i class="ti ti-file-x" style="font-size: 60px;"></i>
                        <h5 class="mt-2">ไม่พบข้อมูล</h5>
                    </div>', 'empty' => 1];
        }
        // if($room->status == 2){
            $contract = Contract::where('ref_occupancy_id', $room->ref_occupancy_id)->orderBy('id','DESC')->first();
            $data['contract'] = $contract;
        // }

        if(!$contract){ // เข้าพักแล้วแต่ยังไม่ได้ทำสัญญา (รายวัน / รายเดือนยังไม่ทำสัญญา) → สร้างสัญญาอัตโนมัติ ให้ใช้หน้าย้ายออกปกติได้
            $contract = $this->ensureMoveOutContract($room);
            $data['contract'] = $contract;
        }
        if(!$contract){ // ไม่มีข้อมูลผู้เช่าของการเข้าพักนี้เลย — สร้างสัญญาไม่ได้
            return ['html' => '<div class="text-center mx-4 text-muted">
                        <i class="ti ti-file-x" style="font-size: 60px;"></i>
                        <h5 class="mt-2">ไม่พบข้อมูลผู้เช่าของการเข้าพักนี้</h5>
                    </div>', 'empty' => 1];
        }


        $move_invoice_type_7 = RentBill::where('ref_contract_id', $contract->id)->where('ref_type_id', 7)->first(); // invoice ย้ายออก

        $room_for_rent = RoomForRents::leftJoin('renters', 'room_for_rents.ref_renter_id', '=', 'renters.id')
                                                    ->where('room_for_rents.ref_room_id', $id)
                                                    // ผู้เช่าปัจจุบัน = occupancy ของห้อง (ไม่งั้นได้การจองของคนถัดไปที่จองต่อไว้)
                                                    ->where('room_for_rents.ref_occupancy_id', $room->ref_occupancy_id)
                                                    ->select('room_for_rents.*','room_for_rents.id as room_for_rent_id', 'renters.*', 'renters.id as renter_id', DB::raw("CONCAT(renters.name, ' ', IFNULL(renters.surname, '')) as full_name"))
                                                    ->orderBy('room_for_rents.created_at', 'desc') // หรือใช้ 'id' ตามที่ต้องการ
                                                    ->first();

        $receipt_1 = Receipt::where('ref_contract_id', $contract->id)->where('ref_type_id', 1)->orderBy('id','DESC')->where('paid_on_checkout', 1)->where('ref_status_id', '!=', 0)->latest()->first();
        $cancel_receipt_1 = Receipt::where('ref_contract_id', $contract->id)->where('ref_type_id', 1)->orderBy('id','DESC')->where('paid_on_checkout', 1)->where('ref_status_id', 0)->latest()->first();
        $data['receipt_1'] = $receipt_1;
        $data['cancel_receipt_1'] = $cancel_receipt_1;
        // $invoice = RentBill::where('ref_type_id', 4)->where('ref_room_id', $id)->first(); // บิลย้ายออก
        // if($invoice->receipt_move_out){
        //     $amount_move = 
        // }

        $data['renter'] = Renter::leftJoin('room_for_rents', 'renters.id', '=', 'room_for_rents.ref_renter_id')
                                    ->where('room_for_rents.ref_occupancy_id', $room->ref_occupancy_id)
                                    ->where('room_for_rents.ref_room_id', $id)
                                    ->select('renters.*')
                                    ->orderBy('room_for_rents.id',"DESC")
                                    ->get();

        $data['asset'] = Asset::with(['room_has_asset' => function ($query) use ($id) { // ดึงข้อมูล รายการทรัพย์สิน (ทั้งหมดจากเมนู ตั้งค่า > รายการทรัพย์สิน)
                                        $query->where('ref_room_id', $id); // with โดยแค่อันที่ห้องนี้มี
                                    }])->orderBy('id','ASC')->get();

        $room_for_rent_id = optional($room_for_rent)->room_for_rent_id;
        $move_invoice_7 = RentBill::where('ref_status_id', 7)->where('ref_type_id', 1)->where('ref_room_for_rent_id', $room_for_rent_id)->first(); // บิลค่าเช่า ที่ค้างชำระ
        // บิลประกัน (type 2) ใช้เป็นแม่แบบสร้างบิลย้ายออก/เงินประกัน — ห้องรายวันอาจไม่มี → ใช้ข้อมูลห้อง/สัญญาแทน
        $base_bill = RentBill::where('ref_contract_id', $contract->id)->where('ref_type_id', 2)->first()
            ?? (new RentBill)->forceFill([
                'ref_room_for_rent_id' => $room_for_rent_id,
                'month'                => (int) date('n'),
                'year'                 => (int) date('Y'),
                'ref_room_id'          => $id,
                'ref_contract_id'      => $contract->id,
                'ref_user_id'          => Auth::id(),
                // คอลัมน์ NOT NULL ใน rent_bills
                'electricity_unit'     => 0,
                'electricity_amount'   => 0,
                'water_unit'           => 0,
                'water_amount'         => 0,
            ]);
        $move_invoice_6 = RentBill::where('ref_type_id', 6)->where('ref_contract_id', $contract->id)->latest()->first(); // เงินประกัน
        
$month = date('m');
$year = date('Y');
$check_last_inv = "INV$year$month";
// ดึงเลขล่าสุดครั้งเดียว
$latestInvoice = RentBill::where('invoice_number', 'LIKE', $check_last_inv.'%')
                                    ->whereRaw('LENGTH(invoice_number) = ?', [strlen($check_last_inv) + 6]) // เฉพาะเลขรูปแบบระบบ INVปปปปดด+6 หลัก (เลขนำเข้าที่สั้นกว่า เช่น INV202612001 ไม่ให้ปนตัวนับ)
                            ->lockForUpdate() // 🔒 สำคัญมาก
                            ->latest('id')
                            ->first();

$sequence = $latestInvoice
    ? (int) substr($latestInvoice->invoice_number, -6)
    : 0;
    
        if(!$move_invoice_type_7){

                $rentbill = $base_bill;


                $insert = new RentBill;
                $insert->ref_occupancy_id  =  $room->ref_occupancy_id;
                $insert->ref_room_for_rent_id  = $rentbill->ref_room_for_rent_id;
                $insert->month  = $rentbill->month;
                $insert->year  = $rentbill->year;
                $insert->electricity_unit  = $rentbill->electricity_unit;
                $insert->electricity_amount  = $rentbill->electricity_amount;
                $insert->water_unit  = $rentbill->water_unit;
                $insert->water_amount  = $rentbill->water_amount;

$sequence++;
$invoiceCode = 'INV'. $year
                    . str_pad($month, 2, '0', STR_PAD_LEFT)
                    . str_pad($sequence, 6, '0', STR_PAD_LEFT);

                $insert->invoice_number  = $invoiceCode;

                $insert->ref_room_id = $rentbill->ref_room_id;
                $insert->ref_contract_id = $rentbill->ref_contract_id;
                $insert->ref_status_id = 5;
                $insert->ref_type_id = 7;
                $insert->ref_user_id = $rentbill->ref_user_id;
                $insert->save();
            
            $move_invoice_type_7 = RentBill::where('ref_contract_id', $contract->id)->where('ref_type_id', 7)->first(); // invoice ย้ายออก

        }

        if(!$move_invoice_6){

            $rentbill = $base_bill;
                $insert = new RentBill;
                $insert->ref_occupancy_id  =  $room->ref_occupancy_id;
                $insert->ref_room_for_rent_id  = $rentbill->ref_room_for_rent_id;
                $insert->month  = $rentbill->month;
                $insert->year  = $rentbill->year;
                $insert->electricity_unit  = $rentbill->electricity_unit;
                $insert->electricity_amount  = $rentbill->electricity_amount;
                $insert->water_unit  = $rentbill->water_unit;
                $insert->water_amount  = $rentbill->water_amount;

$sequence++;
$invoiceCode = 'INV'. $year
                    . str_pad($month, 2, '0', STR_PAD_LEFT)
                    . str_pad($sequence, 6, '0', STR_PAD_LEFT);
                    
                $insert->invoice_number  = $invoiceCode;

                $insert->ref_room_id = $rentbill->ref_room_id;
                $insert->ref_contract_id = $rentbill->ref_contract_id;
                $insert->ref_status_id = 5;
                $insert->ref_type_id = 6;
                $insert->ref_user_id = $rentbill->ref_user_id;
                $insert->save();
                foreach(($rentbill->exists ? $rentbill->payment_not_discount : []) as $pay){

                    $pay_list = new PaymentList; // สร้างรายการ ค่าห้อง
                    $pay_list->title  =  $pay->title;
                    $pay_list->ref_room_rent_item_id  =  $pay->ref_room_rent_item_id; // คงเครื่องหมายแถวค่าเช่าห้องไว้ (ใช้แยกประเภทในรายงาน)
                    $pay_list->price  =  $pay->price;
                    $pay_list->ref_payment_id  =  $insert->id;
                    $pay_list->document_type  =  $pay->document_type;
                    $pay_list->save();
                    
                }
            
            $move_invoice_6 = RentBill::where('ref_type_id', 6)->where('ref_contract_id', $contract->id)->latest()->first(); // เงินประกัน

        }

        $deposit_bills = RentBill::depositBills($contract->id); // บิลเงินประกันทุกใบของสัญญานี้ (เพิ่มได้ไม่จำกัด)

        $receipt_move_out_deducted = Receipt::where('ref_contract_id', $contract->id)->where('payment_channel', 7)->where('ref_type_id', 4)->where('ref_status_id', '!=', 0)->latest()->first(); // ใบเสร็จย้ายออก ชำระ หักจากเงิน

        // คำนวนยอดสรุปการย้ายออก เริ่ม
        $cal = $deposit_bills->sum(function ($deposit_bill) {
            return $deposit_bill->total_amount;
        }); // 1. ยอดเงินประกันคืนลูกค้า (รวมทุกใบ)

        if(@$receipt_move_out_deducted){
            $cal = $cal-($receipt_move_out_deducted->total_amount ?? 0); // 2. เอามาลบยอดใบเสร็จย้ายออก ที่ชำระโดย หักจากเงินประกัน
        }
        if(@$receipt_1){
            if($receipt_1->payment_channel == 7){
                $cal = $cal-($receipt_1->total_amount ?? 0); // 3. และลบยอดใบเสร็จค่าเช่าห้อง ที่ชำระโดย หักจากเงินประกัน
            }
        }
        // คำนวนยอดสรุปการย้ายออก จบ

        $data['cal'] = $cal;

        $move_invoice_type_4 = RentBill::where('ref_type_id', 4)->where('ref_room_id', $id)->first(); // ใบเสร็จย้ายออก
        $move_invoice_5 = RentBill::where('ref_type_id', 1)->where('ref_room_for_rent_id', $room_for_rent_id)->first();
        // สัญญาที่ใช้แสดงในหน้าย้ายออก: อ้างจากบิลค่าเช่าใบล่าสุด ถ้ายังไม่มีบิลค่าเช่า (เพิ่งเข้าพัก/ยังไม่ออกบิล) ให้ใช้สัญญาของการเข้าพักปัจจุบัน
        $move_contract = Contract::find(@$move_invoice_5->ref_contract_id) ?? $contract;
        $data['move_contract'] = $move_contract;
        if(@$move_invoice_7){
            $data['move_expenses'] = AdditionalCosts::where('ref_rent_bill_id', $id)->get();
            $data['move_invoice_7'] = $move_invoice_7;
        }

        $meter = Meter::where('ref_room_id', $id)->orderBy('created_at','DESC')->first();

        // เลขมิเตอร์ "ก่อนหน้า" ของรายการค่าน้ำ-ค่าไฟฟ้าสุดท้ายตอนย้ายออก (modal move-out-edit-meter)
        //   1) ปกติ = เลขมิเตอร์แรกเข้าที่บันทึกไว้ในสัญญา
        //   2) ถ้าเคยออกบิลค่าเช่าแล้ว = เลขมิเตอร์ที่บิลค่าเช่าใบล่าสุดคิดไปถึง (payment_lists.unit ของรายการค่าน้ำ/ค่าไฟฟ้า)
        //      เพื่อไม่คิดซ้ำหน่วยที่เก็บเงินไปแล้ว
        //   บิลเดือนแรกไม่คิดค่าน้ำ-ค่าไฟ (unit = 0/ไม่มีรายการ) → ตกกลับไปใช้เลขแรกเข้าตามข้อ 1
        $last_rent_bill = RentBill::where('ref_contract_id', $contract->id)
                            ->where('ref_type_id', 1) // 1 = บิลค่าเช่าห้อง
                            ->orderBy('id', 'desc')
                            ->first();
        $move_out_water_start = (int) optional($contract)->water_meter_start_living;
        $move_out_electricity_start = (int) optional($contract)->electricity_meter_start_living;
        if($last_rent_bill){
            $bill_water_unit = (int) optional($last_rent_bill->payment_water)->unit;
            $bill_electricity_unit = (int) optional($last_rent_bill->payment_electricity)->unit;
            if($bill_water_unit > 0){
                $move_out_water_start = $bill_water_unit;
            }
            if($bill_electricity_unit > 0){
                $move_out_electricity_start = $bill_electricity_unit;
            }
        }
        $data['move_out_water_start'] = $move_out_water_start;
        $data['move_out_electricity_start'] = $move_out_electricity_start;
        // บิลผู้เช่าหนี
        $renter = Renter::leftJoin('room_for_rents', 'renters.id', '=', 'room_for_rents.ref_renter_id')
                            ->where('room_for_rents.ref_room_id', $id)
                            ->where('room_for_rents.status', 1)
                            ->select('renters.*','room_for_rents.id as room_for_rents_id')
                            ->get();

        $renter_ids = $renter->pluck('room_for_rents_id')->toArray();

        $bad_debt_invoice = RentBill::where('ref_type_id', 5)->where('ref_room_id', $id)->whereIn('ref_room_for_rent_id', $renter_ids)->first();
        // บิลผู้เช่าหนี

        $data['bad_debt_invoice'] = $bad_debt_invoice;
        $data['move_bank'] = Bank::where('ref_branch_id', session("branch_id"))->get();
        $data['meter'] = $meter;
        $data['move_invoice_6'] = $move_invoice_6;
        $data['deposit_bills'] = $deposit_bills;
        $data['move_invoice_type_4'] = $move_invoice_type_4;
        $data['move_invoice_5'] = $move_invoice_5;
        $data['room_for_rent'] = $room_for_rent;
        $data['move_invoice_type_7'] = $move_invoice_type_7;
        $data['payment_channel'] = [ 1 => 'เงินสด', 2 => 'โอนเงิน', 3 => 'บัตรเครดิต', 4 => 'Agoda', 5 => 'Expedia', 6 => 'Airbnb', 7 => 'หักจากเงินประกัน'];

        $data['days'] = [
            'Sunday'    => 'อาทิตย์',
            'Monday'    => 'จันทร์',
            'Tuesday'   => 'อังคาร',
            'Wednesday' => 'พุธ',
            'Thursday'  => 'พฤหัสบดี',
            'Friday'    => 'ศุกร์',
            'Saturday'  => 'เสาร์',
        ];
            DB::commit();
        // return view('room/move-out', $data);
        return [
                    'html' => view('room/move-out', $data)->render(),
                    'invoice_move_out' => $move_invoice_type_4 == null ? 0 : 1
                ];
    }
    // ใบเสร็จย้ายออก
    public function get_move_out_detail_receipt($id)
    {
        // $invoice = RentBill::where('ref_type_id', 4)->where('ref_room_id', $id)->first();
        $room = Room::find($id);

        $contract = Contract::where('ref_occupancy_id', $room->ref_occupancy_id)->latest()->first();
        $renter = Renter::leftJoin('room_for_rents', 'renters.id', '=', 'room_for_rents.ref_renter_id')
                            ->where('room_for_rents.ref_room_id', $id)
                            ->where('room_for_rents.ref_occupancy_id', $room->ref_occupancy_id)
                            ->select('renters.*','room_for_rents.id as room_for_rents_id')
                            ->get();

        $renter_ids = $renter->pluck('room_for_rents_id')->toArray();
        
        $deposit_bills = ($contract ? RentBill::depositBills($contract->id) : collect()); // เงินประกันทุกใบ (ดึงด้วย ref_contract_id ให้ตรงกับตอนสร้างบิลใน get_move_out_detail)

        $receipt_1 = Receipt::where('ref_contract_id', optional($contract)->id)->where('ref_type_id', 1)->orderBy('id','DESC')->where('paid_on_checkout', 1)->where('ref_status_id', '!=', 0)->latest()->first(); // ใบเสร็จค่าห้องที่ค้างชำระ

        $invoice = RentBill::where('ref_type_id', 4)->where('ref_room_id', $id)->where('ref_contract_id', optional($contract)->id)->first(); // invoice ใบเสร็จย้ายออก

        // คำนวนยอดสรุปการย้ายออก เริ่ม
        $cal = $deposit_bills->sum(function ($deposit_bill) {
            return $deposit_bill->total_amount;
        }); // 1. ยอดเงินประกันคืนลูกค้า (รวมทุกใบ, เป็น 0 ถ้ายังไม่มีบิลเงินประกัน)

        // if(@$receipt_1){
            // return $receipt_1->payment_channel;
            if(@$receipt_1->payment_channel == 7){
                $cal = $cal-($receipt_1->total_amount ?? 0); // 2. เอามาลบยอดใบเสร็จย้ายออก ที่ชำระโดย หักจากเงินประกัน
            }
        // }

        // if(@$invoice > 0){
        //     if(@count($invoice->receipt) > 0){
        //         // return $invoice->receipt;
                // 2. เอามาลบยอดใบเสร็จย้ายออก ที่ชำระโดย หักจากเงินประกัน (แบ่งจ่ายได้หลายใบ → ดูทุกใบ ไม่ใช่แค่ใบแรก)
                if ($invoice) {
                    $cal = $cal - $invoice->receipt->where('payment_channel', 7)->sum(fn ($r) => $r->total_amount);
                }
        //     }
        // }
        // if(@$receipt_1){
        //     if($receipt_1->payment_channel == 7){
        //         $cal = $cal-($receipt_1->total_amount ?? 0); // 3. และลบยอดใบเสร็จค่าเช่าห้อง ที่ชำระโดย หักจากเงินประกัน
        //     }
        // }
        // คำนวนยอดสรุปการย้ายออก จบ

        if($cal >= 0){
            $html['cal'] = "<span class='text-danger'>
                                ยอดเงินประกันคืนผู้เช่า
                            &nbsp; ".number_format(abs($cal))."&nbsp; บาท</span>";
        }else{
            $html['cal'] = "<span class='text-success'>
                            เก็บเงินผู้เช่าเพิ่ม
                            &nbsp; ".number_format(abs($cal))."&nbsp; บาท</span>";
        }
        if(!$invoice){
            $html["move_out_receipt_bill"] = $this->get_move_out_form_receipt($id)->render();
            return $html;
        }
        $data['invoice'] = $invoice;
        $data['contract'] = $contract;
        $data['receipt'] = $invoice->receipt_move_out ?? null;
        $data['receipts'] = $invoice->receipt; // ทุกใบ (แบ่งจ่ายได้หลายใบ)
        $data['cancel_receipts'] = $invoice->cancel_receipt_move_out ?? null;
        $data['amount_receipt_payment_chanel_deposit'] = 1000;
        // if($invoice->receipt_move_out){
        //     $invoice->receipt_move_out->total_amount 
        // }
        $data['move_bank'] = Bank::where('ref_branch_id', session("branch_id"))->get();

        $data['days'] = [
            'Sunday'    => 'อาทิตย์',
            'Monday'    => 'จันทร์',
            'Tuesday'   => 'อังคาร',
            'Wednesday' => 'พุธ',
            'Thursday'  => 'พฤหัสบดี',
            'Friday'    => 'ศุกร์',
            'Saturday'  => 'เสาร์',
        ];

        $html["move_out_receipt_bill"] = view('room/move-out-detail-receipt', $data)->render();
        return $html;
    }
    public function get_move_out_form_receipt($id)
    {
        $room = Room::find($id);
        $data['room'] = $room;
        $contract = Contract::where('ref_occupancy_id', $room->ref_occupancy_id)->latest()->first();
        $renter = Renter::leftJoin('room_for_rents', 'renters.id', '=', 'room_for_rents.ref_renter_id')
                                    ->where('room_for_rents.ref_occupancy_id', $room->ref_occupancy_id)
                                    ->where('room_for_rents.status', 1)
                                    ->select('renters.*','room_for_rents.id as room_for_rents_id')
                                    ->orderBy('room_for_rents.id',"DESC")
                                    ->get();
        $renter_ids = $renter->pluck('room_for_rents_id')->toArray();

        $invoice = RentBill::where('ref_type_id', 4)->where('ref_room_id', $id)->where('ref_contract_id', optional($contract)->id)->first();
        $data['renter'] = $renter;
        $data['contract'] = $contract;
        $data['invoice'] = $invoice;

        return view('room/move-out-form-receipt', $data);
    }
    public function get_move_out_detail_bad_debt_bill($id) // ดึงรายการหนี้สูญ (กรณีผู้เช่าหนี) - บันทึกแล้วแสดงรายละเอียด ยังไม่บันทึกแสดงฟอร์ม
    {
        $data = $this->build_bad_debt_bill_data($id);

        // ถ้าบันทึกบิลหนี้สูญแล้ว (มี invoice) ให้แสดงรายละเอียดแบบอ่านอย่างเดียว
        if (@$data['invoice']) {
            return view('room/move-out-detail-bad-debt-bill', $data)->render();
        }

        // ยังไม่บันทึก แสดงฟอร์มสำหรับกรอกรายการหนี้สูญ
        return view('room/move-out-form-bad-debt-bill', $data)->render();
    }

    public function get_move_out_form_bad_debt_bill($id) // ดึง Form รายการหนี้สูญ สำหรับแก้ไข (กรณีผู้เช่าหนี)
    {
        $data = $this->build_bad_debt_bill_data($id);

        return view('room/move-out-form-bad-debt-bill', $data)->render();
    }

    private function build_bad_debt_bill_data($id) // เตรียมข้อมูลสำหรับรายการหนี้สูญ (กรณีผู้เช่าหนี)
    {
        $room = Room::find($id);
        $data['room'] = $room;
        $contract = Contract::where('ref_occupancy_id', $room->ref_occupancy_id)->latest()->first();
        $renter = Renter::leftJoin('room_for_rents', 'renters.id', '=', 'room_for_rents.ref_renter_id')
                                    ->where('room_for_rents.ref_occupancy_id', $room->ref_occupancy_id)
                                    ->where('room_for_rents.status', 1)
                                    ->select('renters.*','room_for_rents.id as room_for_rents_id')
                                    ->orderBy('room_for_rents.id',"DESC")
                                    ->get();

        // บิลหนี้สูญที่เคยบันทึกไว้ของสัญญานี้ (ref_type_id = 5) สำหรับโหมดแก้ไข
        $invoice = RentBill::with('payment_list')
                                    ->where('ref_type_id', 5)
                                    ->where('ref_room_id', $id)
                                    ->where('ref_contract_id', optional($contract)->id)
                                    ->latest()
                                    ->first();

        $data['renter'] = $renter;
        $data['renter_main'] = $renter->first();
        $data['contract'] = $contract;
        $data['invoice'] = $invoice;
        $data['room_for_rent'] = $room->room_for_rent_main;

        return $data;
    }

//// Update รายการทรัพย์สิน
    public function update_asset(Request $request)
    {
        try{
            $r_h_a = RoomHasAsset::find($request->id);
            $r_h_a->status  =  $request->status;
            $r_h_a->condition  =  $request->condition;
            $r_h_a->remark  =  $request->remark;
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
                $r_h_a->image_name = $image_name;
            }
            
            $r_h_a->save();

            DB::commit();
            
            if(@$file) {
                @unlink("$path/$lastImage");
                $file->move($path, $image_name);
            }
            
            return true;
        } catch (QueryException $err) {
            DB::rollBack();
            throw $err; // ย้อนข้อมูลแล้วโยนต่อ → ajax ได้ 500 (error handler ของหน้าเว็บ) เหมือนเดิม
        }
        //
    }
//// บันทึกสถานะทรัพย์สิน (ไม่เสียหาย/เสียหาย) ทันทีที่เลือกในหน้าย้ายออก — เปิดหน้าใหม่แล้วยังจำค่าเดิม
    // อัปเดตเฉพาะ condition (update_asset เขียนทับ status/remark ด้วย จึงใช้ร่วมไม่ได้)
    public function update_asset_condition(Request $request)
    {
        try{
            $r_h_a = RoomHasAsset::find($request->id);
            if(!$r_h_a){
                return response()->json(['status' => false, 'message' => 'ไม่พบรายการทรัพย์สิน']);
            }
            $r_h_a->condition = (int) $request->condition === 0 ? 0 : 1; // 1 = ไม่เสียหาย, 0 = เสียหาย
            $r_h_a->save();

            DB::commit();
            return response()->json(['status' => true]);
        } catch (QueryException $err) {
            DB::rollBack();
            return response()->json(['status' => false, 'message' => 'เกิดข้อผิดพลาด']);
        }
    }
//// Update รายการทรัพย์สิน ก่อนย้ายออก
    public function asset_upload_image_move_out(Request $request)
    {
        try{
            $r_h_a = RoomHasAsset::find($request->id);
            if($request->file('image_move_out')){
                // return 123;
                    $request->validate([
                        'image_move_out' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
                    ],[
                        'image_move_out.required' => 'กรุณาเลือกรูปภาพ',
                        'image_move_out.image' => 'ไฟล์ที่เลือกต้องเป็นรูปภาพเท่านั้น',
                        'image_move_out.mimes' => 'รูปภาพต้องเป็นไฟล์ประเภท: jpeg, png, jpg, gif หรือ webp',
                        'image_move_out.max' => 'ขนาดไฟล์รูปภาพต้องไม่เกิน 2MB',
                    ]);
                $file = $request->file('image_move_out');
                $nameExtension = $file->getClientOriginalName();
                $extension = pathinfo($nameExtension, PATHINFO_EXTENSION);
                $img_name = pathinfo($nameExtension, PATHINFO_FILENAME);
                $path = "upload/asset/";
                $image_move_out = $img_name.rand().'.'.$extension;
                //////////////
                $r_h_a->image_move_out = $image_move_out;
                //////////////
            }
            
            $r_h_a->save();

            $button = "<button class='btn btn-xs btn-label-info waves-effect text-black px-2'
                    onclick=\"showImage('" . asset('upload/asset/' . $r_h_a->image_move_out) . "')\">
                    <i class='ti ti-photo me-1'></i> ภาพก่อนย้ายออก
                </button>";

            DB::commit();
            
            if(@$file) {
                @unlink("$path/$lastImage");
                $file->move($path, $image_move_out);
            }
            return response()->json([
                'success' => true,
                'message' => 'บันทึกเรียบร้อยแล้ว',
                'button' => $button
            ]);
        } catch (QueryException $err) {
            DB::rollBack();
            throw $err; // ย้อนข้อมูลแล้วโยนต่อ → ajax ได้ 500 (error handler ของหน้าเว็บ) เหมือนเดิม
        }
        //
    }
    
    // form ชำระค่าประกัน
    public function get_deposit(Request $request)
    {
        // return $request;
        $data['page_url'] = 'room';
        $contract = Contract::leftJoin('renters', 'contracts.ref_renter_id', '=', 'renters.id')
                                ->leftJoin('room_for_rents', 'renters.id', '=', 'room_for_rents.ref_renter_id')
                                ->where('contracts.id', $request->contract_id)
                                ->select('contracts.*', 'renters.*', 'room_for_rents.deposit', 'room_for_rents.payment_received_date','contracts.id as contract_id', DB::raw("COALESCE(renters.id, contracts.ref_renter_id, room_for_rents.ref_renter_id) as renter_id"))
                                ->addSelect(self::contractRenterColumns()) // ข้อมูลผู้เช่าตามสัญญา (แยกจากหน้าผู้เช่า)
                                ->orderBy('contracts.created_at', 'desc') // หรือใช้ 'id' ตามที่ต้องการ
                                ->first();
        $room = Room::find($contract->ref_room_id);
        $receipt_reservation = Receipt::where('ref_type_id', 3)->where('ref_status_id', '!=', 0) // ใบเสร็จค่าจองห้อง (ที่ยังไม่ยกเลิก)
                                ->where(function ($q) use ($contract) { $q->where('receipt_number', $contract->receipt_no)->when($contract->ref_occupancy_id, fn ($q2) => $q2->orWhere('ref_occupancy_id', $contract->ref_occupancy_id)); })
                                ->orderBy('id', 'DESC')->first();
        $receipt_security_deposit = Receipt::where('ref_contract_id', $contract->contract_id)->where('ref_type_id', 2)->get();  // ใบเสร็จค่าประกันทั้งหมด
        
        $data['rent_bill'] = RentBill::find($request->rent_bill_id);
        $data['rent_bill_room'] = RentBill::where('ref_occupancy_id', $room->ref_occupancy_id)->where('ref_type_id', 1)->orderBy('id', 'ASC')->first();
        // ใบเสร็จค่าเช่าห้องแรกเข้า (สำหรับแสดงเมื่อชำระแล้ว)
        $data['receipt_rent'] = $data['rent_bill_room']
                                    ? Receipt::where('ref_rent_bill_id', $data['rent_bill_room']->id)->where('ref_type_id', 1)->get()
                                    : collect();
        $data['bank'] = Bank::get();
        $data['contract'] = $contract;
        $data['room'] = $room;
        $data['receipt_reservation'] = $receipt_reservation;
        $data['receipt_security_deposit'] = $receipt_security_deposit;
        // if($receipt_reservation){

        // }
        // return $contract->security_deposit;
        if($receipt_security_deposit->sum->amount > 0){
            $data['receipt_amount'] = $contract->security_deposit - $contract->deduction_booking_amount - $receipt_security_deposit->sum->amount;
        }else{
            $data['receipt_amount'] = $contract->security_deposit-($receipt_reservation->amount ?? 0);
        }
        
        return view('room/room-deposit-form', $data);
    }

    // เปิด form ชำระค่าจอง
    public function get_reservation(Request $request)
    {
        $data['page_url'] = 'room';
        $data['rent_bill'] = RentBill::leftJoin('room_for_rents', 'rent_bills.ref_room_for_rent_id', '=', 'room_for_rents.id')
                                ->leftJoin('rooms', 'room_for_rents.ref_room_id', '=', 'rooms.id')
                                ->leftJoin('renters', 'room_for_rents.ref_renter_id', '=', 'renters.id')
                                ->where('rent_bills.id', $request->rent_bill_id)
                                ->select('rent_bills.*','rooms.name as room_name','rent_bills.id as rent_bill_id', 'renters.*', 'room_for_rents.ref_room_id', 'room_for_rents.deposit', 'room_for_rents.payment_received_date','rent_bills.id as rent_bill_id','renters.id as renter_id', DB::raw("CONCAT(renters.name, ' ', IFNULL(renters.surname, '')) as full_name"))
                                ->orderBy('rent_bills.created_at', 'desc') // หรือใช้ 'id' ตามที่ต้องการ
                                ->first();
                                
        $data['bank'] = Bank::get();
        
        return view('room/room-reservation-form', $data);
    }

////////////////////////////////////////////////////////////////////////////////////////////////////////////
//    room/receipt ชำระ ค่าจอง, ค่าประกัน + ค่าแรกเข้า    public function insert_receipt(Request $request)
    public function insert_receipt(Request $request)
    {
        \App\Support\Perm::authorizeReceipt($request->ref_type_id, $request->ref_occupancy_id, $request->ref_rent_bill_id, $request->ref_contract_id); // สิทธิ์ยืนยันการชำระเงินตามประเภทใบเสร็จ
        // return 1;
        // return $request;
        // return 456;
        // return 456;
        try{
            $image_name = $request->image_name ?? '';

            // วันที่ในใบเสร็จ: โอนเงิน (2) ใช้ "วันที่โอนเงิน" (payment_date2) ช่องทางอื่นใช้ "วันที่ชำระเงิน" (payment_date)
            $payment_date_input = $request->payment_channel == 2
                                    ? ($request->payment_date2 ?: $request->payment_date)
                                    : $request->payment_date;
            try{
                $payment_date = Carbon::createFromFormat('d/m/Y', trim((string) $payment_date_input))->format('Y-m-d');
            }catch(\Exception $e){
                $payment_date = date('Y-m-d'); // ฟอร์มไม่ได้ส่งวันที่มา/รูปแบบเพี้ยน — ใช้วันนี้แทน ไม่ปล่อยให้ error 500
            }

            if(in_array((int) $request->payment_channel, [2, 3, 4, 5, 6])){ // แนบสลิปได้ทั้ง โอนเงิน (2) บัตรเครดิต (3) Agoda (4) Expedia (5) และ Airbnb (6)

                if ($request->hasFile('evidence_of_money_transfer')) {
                    $request->validate([
                        'evidence_of_money_transfer' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
                    ], [
                        'evidence_of_money_transfer.required' => 'กรุณาเลือกรูปภาพ',
                        'evidence_of_money_transfer.image' => 'ไฟล์ที่เลือกต้องเป็นรูปภาพเท่านั้น',
                        'evidence_of_money_transfer.mimes' => 'รูปภาพต้องเป็นไฟล์ประเภท: jpeg, png, jpg, gif หรือ webp',
                        'evidence_of_money_transfer.max' => 'ขนาดไฟล์รูปภาพต้องไม่เกิน 2MB',
                    ]);

                    $file = $request->file('evidence_of_money_transfer');
                    $extension = $file->getClientOriginalExtension();
                    $image_name = time() . '.' . $extension;

                    $path = public_path('upload/receipt/');
                    if (!file_exists($path)) {
                        mkdir($path, 0777, true);
                    }

                }
            }
            
            // ref_renter_id ห้ามว่าง — บางสัญญาไม่มี contracts.ref_renter_id ทำให้ฟอร์มส่งค่าว่างมา
            // หา renter สำรองจากผู้เช่าปัจจุบันของ occupancy / สัญญา
            $ref_renter_id = $request->ref_renter_id;
            if(empty($ref_renter_id)){
                $occupancy_r = Occupancy::find($request->ref_occupancy_id);
                $ref_renter_id = optional(optional($occupancy_r)->room_for_rent)->ref_renter_id
                    ?? optional(Contract::find($request->ref_contract_id))->ref_renter_id;
            }

            $receipt = new Receipt;
            $receipt->ref_occupancy_id  =  $request->ref_occupancy_id;
            $receipt->receipt_number =  $this->generateReceiptCode();
            $receipt->ref_room_id  =  $request->ref_room_id;
            $receipt->ref_rent_bill_id  =  $request->ref_rent_bill_id;
            $receipt->ref_contract_id  =  $request->ref_contract_id;
            $receipt->ref_renter_id  =  $ref_renter_id;
            $receipt->payment_format  =  $request->payment_format;
            $receipt->payment_channel  =  $request->payment_channel; // รูปแบบชำระเงิน 1=เงินสด / 2=โอนเงิน
            $receipt->ref_bank_id  =  $request->ref_bank_id;
            $receipt->transfer_time  =  $request->transfer_time;
            $receipt->payment_date  =  $payment_date;
            $receipt->amount  =  $request->amount;
            $receipt->ref_type_id  =  $request->ref_type_id;
            $receipt->evidence_of_money_transfer  =  $image_name;
            $receipt->ref_user_id =  Auth::id();
            $receipt->remark  =  $request->payment_remark ?? ($request->remark ?? ''); // หมายเหตุการชำระเงิน (ช่องในส่วนชำระเงิน) ก่อน ถ้าไม่มีใช้ remark เดิม
            $receipt->save();
            
            foreach($request->payment_list['title'] ?? [] as $key => $payment_list_title){
                $pay_list = new PaymentList;
                if($request->payment_format == 1 && $request->ref_type_id == 2){
                    if($key == 0){
                        $pay_list->title  =  "ค่าเงินประกันห้อง";
                    }else{
                        $pay_list->title  =  "หักจากค่าจองห้องพัก";
                        $pay_list->discount  =  1;
                    }
                }else{
                    $pay_list->title  =  $payment_list_title;
                    // if($key == 1 && @$request->discount){
                    //     $pay_list->discount  =  1;
                    // }
                }
                $pay_list->price  =  $request->payment_list['price'][$key];
                $pay_list->ref_payment_id  =  $receipt->id;
                $pay_list->document_type  =  2;
                $pay_list->save();
            }
            
            if($request->has('delete_old_payment_list_invoice')){
                PaymentList::where('document_type', 1)->where('ref_payment_id', $request->ref_rent_bill_id)->delete();
            }
            //////////////////////////////////// รายการ / ส่วนลด ค่าเช่าประกัน เริ่ม //////////////////////
            foreach($request->prakan_payment_list['title'] ?? [] as $key => $prakan_payment_list_title){

                $pay_list = new PaymentList; // เพิ่มรายการ RentBill
                $pay_list->title  =  $prakan_payment_list_title;
                $pay_list->price  =  $request->prakan_payment_list['price'][$key];
                $pay_list->ref_payment_id  =  $request->ref_rent_bill_id;
                $pay_list->discount  =  $request->prakan_payment_list['discount'][$key];
                $pay_list->document_type  =  1;
                $pay_list->save();
                
                $pay_list = new PaymentList; // เพิ่มรายการ Receipt
                $pay_list->title  =  $prakan_payment_list_title;
                $pay_list->price  =  $request->prakan_payment_list['price'][$key];
                $pay_list->ref_payment_id  =  $receipt->id;
                $pay_list->discount  =  $request->prakan_payment_list['discount'][$key];
                $pay_list->document_type  =  2;
                $pay_list->save();
            }
            //////////////////////////////////// รายการ / ส่วนลด ค่าเช่าประกัน จบ //////////////////////

            $receipt_total_amount = Receipt::where('ref_rent_bill_id', $request->ref_rent_bill_id)->where('ref_status_id', '!=', 0)->get()->pluck('total_amount')->sum(); // ไม่รวมใบเสร็จที่ยกเลิก (status 0)
            $invoice_total_amount = RentBill::find($request->ref_rent_bill_id)->total_amount;
            $r_b = RentBill::find($request->ref_rent_bill_id);
            if($invoice_total_amount == $receipt_total_amount){
                $r_b->ref_status_id =  5; //  5 = ชำระแล้ว
            }
            $r_b->remark  =  $request->remark ?? '';
            $r_b->save();
            $expenses = new IncomeExpenses;
            $expenses->type  =  1;
            if($request->ref_type_id == 2){
                $expenses->label  =  "ใบเสร็จค่าประกันห้อง";
            }else{
                $expenses->label  =  "ใบเสร็จค่าจองห้อง";
            }
            $expenses->amount  =  0;
            $expenses->date  =  Carbon::now();
            $expenses->ref_room_id  =  $request->ref_room_id;
            $expenses->ref_category_id  =  0;
            $expenses->name  =  optional($receipt->renter)->fullName();
            $expenses->address  =  optional($receipt->renter)->fullThaiAddress();
            $expenses->id_card_number  =  optional($receipt->renter)->id_card_number;
            $expenses->branch  =  0;
            $expenses->phone  =  optional($receipt->renter)->phone;
            $expenses->remark  =  $request->remark ?? '';
            $expenses->ref_user_id  =  Auth::id();
            $expenses->ref_receipt_id  =  $receipt->id;
            $expenses->ref_branch_id  =  session("branch_id");
            $expenses->save();

            if(@$file){
                $file->move($path, $image_name);
            }

            ///////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
            // ถ้ามี ไม่มี บิล ค่าเช่าห้อง ให้ หยุด แค่นี้
            if(!$request->has('old_rent_payment_list')){
                DB::commit();
                return $receipt->id;
            }
            ///////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
            
            // แต่ถ้ามี บิล ค่าเช่าห้อง ก็ให้ชำระค่าเช่าห้อง

            $rent_bill = RentBill::where('ref_contract_id', $request->ref_contract_id)->first();
            if($request->fine_paid_at){
                $rent_bill->fine_paid_at = date('Y-m-d');
            }
            
            $amount = PaymentList::where('ref_payment_id', $rent_bill->id)->where('document_type', 1)->where('discount', 0)->sum('price') - PaymentList::where('ref_payment_id', $rent_bill->id)->where('document_type', 1)->where('discount', 1)->sum('price');
            // return 2;
            
            if($request->payment_channel != 2){
                $payment_date = Carbon::createFromFormat('d/m/Y', $request->payment_date)->format('Y-m-d');
            }else{
                $payment_date = Carbon::createFromFormat('d/m/Y', $request->payment_date2)->format('Y-m-d');
            }
            $receipt = new Receipt;
            $receipt->ref_occupancy_id  =  $request->ref_occupancy_id;
            $receipt->receipt_number =  $this->generateReceiptCode();
            $receipt->initial_bill  =  1;
            $receipt->ref_room_id  =  $request->ref_room_id;
            $receipt->ref_rent_bill_id  =  $rent_bill->id;
            $receipt->ref_contract_id  =  $request->ref_contract_id;
            $receipt->ref_renter_id  =  $request->ref_renter_id;
            $receipt->payment_format  =  $request->payment_format;
            $receipt->payment_channel  =  $request->payment_channel; // รูปแบบชำระเงิน 1=เงินสด / 2=โอนเงิน
            $receipt->ref_bank_id  =  $request->ref_bank_id;
            $receipt->transfer_time  =  $request->transfer_time;
            $receipt->payment_date  =  $payment_date;
            $receipt->amount  =  $amount;
            $receipt->ref_type_id  =  1;
            $receipt->evidence_of_money_transfer  =  $image_name;
            $receipt->remark  =  $request->payment_remark ?? ($request->remark ?? '');
            $receipt->ref_user_id =  Auth::id();
            $receipt->save();
            
            $room = Room::find($request->ref_room_id);
            $room->status = 2;
            $room->save();

            $total = $room->rent;

            $occup = Occupancy::find($request->ref_occupancy_id);
            $occup->check_in_date = date('Y-m-d');
            $occup->check_in_at = date('Y-m-d H:i:s'); // วันเวลาที่กดเช็คอินจริง (ใช้แสดงผล)
            $occup->status = 2;
            $occup->save();
            $total = $room->rent;

            // if($request->payment_format == 1){
                // return $request->payment_sd_list['title'];
                foreach($rent_bill->payment_list as $payment_list){

                    $pay_list = new PaymentList;
                    $pay_list->title  =  $payment_list->title;
                    $pay_list->ref_room_rent_item_id  =  $payment_list->ref_room_rent_item_id; // คงเครื่องหมายแถวค่าเช่าห้องไว้ (ใช้แยกประเภทในรายงาน)
                    $pay_list->unit  =  $payment_list->unit;
                    $pay_list->price  =  $payment_list->price;
                    $pay_list->ref_payment_id  =  $receipt->id;
                    $pay_list->document_type  =  2;
                    $pay_list->discount  =  $payment_list->discount;
                    $pay_list->save();
                    
                    $total = $this->calculate_total($total, $payment_list->discount, $payment_list->price);
                    
                    // ยอดคงเหลือเงินล่วงหน้าคิดจากแถวหักในบิลแล้ว (AdvanceReceipt::recalc) ไม่ต้องลบซ้ำตอนชำระ
                    if($payment_list->title == AdvanceReceipt::DEDUCT_TITLE){
                        AdvanceReceipt::recalc($rent_bill->ref_occupancy_id);
                    }
                    
                }

                if(@$request->payment_sd_list['title']){
                    foreach($request->payment_sd_list['title'] as $key => $payment_sd_list_title){

                        $pay_list = new PaymentList;
                        $pay_list->title  =  $payment_sd_list_title;
                        $pay_list->price  =  $request->payment_sd_list['price'][$key];
                        $pay_list->ref_payment_id  =  $receipt->id;
                        $pay_list->document_type  =  2; // Receipt ใบเสร็จรับเงิน
                        $pay_list->discount  =  $request->payment_sd_list['discount'][$key];
                        $pay_list->save();
                        
                        $total = $this->calculate_total($total, $request->payment_sd_list['discount'][$key], $request->payment_sd_list['price'][$key]);
                    
                    }
                }

            //////////////////////////////////// รายการ ส่วนลด ค่าเช่าห้อง เริ่ม //////////////////////
            foreach($request->rent_payment_list['title'] ?? [] as $key => $rent_payment_list_title){

                $pay_list = new PaymentList; // เพิ่มรายการ RentBill
                $pay_list->title  =  $rent_payment_list_title;
                $pay_list->price  =  $request->rent_payment_list['price'][$key];
                $pay_list->ref_payment_id  =  $rent_bill->id;
                $pay_list->discount  =  $request->rent_payment_list['discount'][$key];
                $pay_list->ref_room_rent_item_id  =  PaymentList::rentItemIdFromInput($request->rent_payment_list['ref_room_rent_item_id'][$key] ?? null);
                $pay_list->document_type  =  1;
                $pay_list->save();
                
                $pay_list = new PaymentList; // เพิ่มรายการ Receipt
                $pay_list->title  =  $rent_payment_list_title;
                $pay_list->price  =  $request->rent_payment_list['price'][$key];
                $pay_list->ref_payment_id  =  $receipt->id;
                $pay_list->discount  =  $request->rent_payment_list['discount'][$key];
                $pay_list->ref_room_rent_item_id  =  PaymentList::rentItemIdFromInput($request->rent_payment_list['ref_room_rent_item_id'][$key] ?? null);
                $pay_list->document_type  =  2;
                $pay_list->save();
            }
            //////////////////////////////////// รายการ ส่วนลด ค่าเช่าห้อง จบ //////////////////////

                $rent_bill->ref_status_id = 5;

            $rent_bill->total = $rent_bill->total_amount;
            $rent_bill->payment_channel = $request->payment_channel;

            $rent_bill->save();

            $expenses = new IncomeExpenses;
            $expenses->type  =  1;
            $expenses->label  =  "ใบเสร็จค่าเช่าห้อง";
            $expenses->amount  =  0;
            $expenses->date  =  Carbon::now();
            $expenses->ref_room_id  =  $request->ref_room_id;
            $expenses->ref_category_id  =  0;
            $expenses->name  =  optional($receipt->renter)->fullName();
            $expenses->address  =  optional($receipt->renter)->fullThaiAddress();
            $expenses->id_card_number  =  optional($receipt->renter)->id_card_number;
            $expenses->branch  =  0;
            $expenses->phone  =  optional($receipt->renter)->phone;
            $expenses->remark  =  $request->remark ?? '';
            $expenses->ref_receipt_id  =  $receipt->id;
            $expenses->ref_user_id  =  Auth::id();
            $expenses->ref_branch_id  =  session("branch_id");
            $expenses->save();

            $bill = new BillController();
            $bill->createMonthlyRentBill($rent_bill->id);

            DB::commit();
            return true;
        } catch (QueryException $err) {
            DB::rollBack();
            throw $err; // ย้อนข้อมูลแล้วโยนต่อ → ajax ได้ 500 (error handler ของหน้าเว็บ) เหมือนเดิม
        }
        //
    }
//    room/receipt-rent ชำระค่าเช่าห้องแรกเข้า (แยกจากค่าประกัน)
    public function insert_receipt_rent(Request $request)
    {
        \App\Support\Perm::authorizeReceipt(1, $request->ref_occupancy_id, $request->ref_rent_bill_id, $request->ref_contract_id); // สิทธิ์ยืนยันการชำระเงิน
        try{
            $image_name = $request->image_name ?? '';

            if($request->payment_channel != 2){
                $payment_date = Carbon::createFromFormat('d/m/Y', $request->payment_date)->format('Y-m-d');
            }else{
                $payment_date = Carbon::createFromFormat('d/m/Y', trim($request->payment_date2))->format('Y-m-d');
            }

            // แนบสลิปได้ทั้ง โอนเงิน (2) บัตรเครดิต (3) Agoda (4) Expedia (5) และ Airbnb (6)
            if(in_array((int) $request->payment_channel, [2, 3, 4, 5, 6])){

                if ($request->hasFile('evidence_of_money_transfer')) {
                    $request->validate([
                        'evidence_of_money_transfer' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
                    ], [
                        'evidence_of_money_transfer.required' => 'กรุณาเลือกรูปภาพ',
                        'evidence_of_money_transfer.image' => 'ไฟล์ที่เลือกต้องเป็นรูปภาพเท่านั้น',
                        'evidence_of_money_transfer.mimes' => 'รูปภาพต้องเป็นไฟล์ประเภท: jpeg, png, jpg, gif หรือ webp',
                        'evidence_of_money_transfer.max' => 'ขนาดไฟล์รูปภาพต้องไม่เกิน 2MB',
                    ]);

                    $file = $request->file('evidence_of_money_transfer');
                    $extension = $file->getClientOriginalExtension();
                    $image_name = time() . '.' . $extension;

                    $path = public_path('upload/receipt/');
                    if (!file_exists($path)) {
                        mkdir($path, 0777, true);
                    }
                }
            }

            $rent_bill = RentBill::where('ref_contract_id', $request->ref_contract_id)->where('ref_type_id', 1)->first();
            if(!$rent_bill){
                return response()->json(['status' => false, 'message' => 'ไม่พบบิลค่าเช่าห้องแรกเข้า']);
            }
            if($rent_bill->ref_status_id == 5){
                return response()->json(['status' => false, 'message' => 'ค่าเช่าห้องแรกเข้า ชำระเรียบร้อยแล้ว']);
            }
            if($request->fine_paid_at){
                $rent_bill->fine_paid_at = date('Y-m-d');
            }

            $amount = PaymentList::where('ref_payment_id', $rent_bill->id)->where('document_type', 1)->where('discount', 0)->sum('price') - PaymentList::where('ref_payment_id', $rent_bill->id)->where('document_type', 1)->where('discount', 1)->sum('price');

            $receipt = new Receipt;
            $receipt->ref_occupancy_id  =  $request->ref_occupancy_id;
            $receipt->receipt_number =  $this->generateReceiptCode();
            $receipt->initial_bill  =  1;
            $receipt->ref_room_id  =  $request->ref_room_id;
            $receipt->ref_rent_bill_id  =  $rent_bill->id;
            $receipt->ref_contract_id  =  $request->ref_contract_id;
            $receipt->ref_renter_id  =  $request->ref_renter_id;
            $receipt->payment_format  =  $request->payment_format;
            $receipt->payment_channel  =  $request->payment_channel;
            $receipt->ref_bank_id  =  $request->ref_bank_id;
            $receipt->transfer_time  =  $request->transfer_time;
            $receipt->payment_date  =  $payment_date;
            $receipt->amount  =  $amount;
            $receipt->ref_type_id  =  1;
            $receipt->evidence_of_money_transfer  =  $image_name;
            $receipt->remark  =  $request->payment_remark ?? ($request->remark ?? '');
            $receipt->ref_user_id =  Auth::id();
            $receipt->save();

            foreach($rent_bill->payment_list as $payment_list){
                $pay_list = new PaymentList;
                $pay_list->title  =  $payment_list->title;
                $pay_list->ref_room_rent_item_id  =  $payment_list->ref_room_rent_item_id; // คงเครื่องหมายแถวค่าเช่าห้องไว้ (ใช้แยกประเภทในรายงาน)
                $pay_list->unit  =  $payment_list->unit;
                $pay_list->price  =  $payment_list->price;
                $pay_list->ref_payment_id  =  $receipt->id;
                $pay_list->document_type  =  2;
                $pay_list->discount  =  $payment_list->discount;
                $pay_list->save();

                // ยอดคงเหลือเงินล่วงหน้าคิดจากแถวหักในบิลแล้ว (AdvanceReceipt::recalc) ไม่ต้องลบซ้ำตอนชำระ
                if($payment_list->title == AdvanceReceipt::DEDUCT_TITLE){
                    AdvanceReceipt::recalc($rent_bill->ref_occupancy_id);
                }
            }

            //////////////////////////////////// รายการ / ส่วนลด ค่าเช่าห้องเพิ่มเติม //////////////////////
            foreach($request->rent_payment_list['title'] ?? [] as $key => $rent_payment_list_title){
                $pay_list = new PaymentList; // เพิ่มรายการ RentBill
                $pay_list->title  =  $rent_payment_list_title;
                $pay_list->price  =  $request->rent_payment_list['price'][$key];
                $pay_list->ref_payment_id  =  $rent_bill->id;
                $pay_list->discount  =  $request->rent_payment_list['discount'][$key];
                $pay_list->ref_room_rent_item_id  =  PaymentList::rentItemIdFromInput($request->rent_payment_list['ref_room_rent_item_id'][$key] ?? null);
                $pay_list->document_type  =  1;
                $pay_list->save();

                $pay_list = new PaymentList; // เพิ่มรายการ Receipt
                $pay_list->title  =  $rent_payment_list_title;
                $pay_list->price  =  $request->rent_payment_list['price'][$key];
                $pay_list->ref_payment_id  =  $receipt->id;
                $pay_list->discount  =  $request->rent_payment_list['discount'][$key];
                $pay_list->ref_room_rent_item_id  =  PaymentList::rentItemIdFromInput($request->rent_payment_list['ref_room_rent_item_id'][$key] ?? null);
                $pay_list->document_type  =  2;
                $pay_list->save();
            }

            $rent_bill->ref_status_id = 5;
            $rent_bill->total = $rent_bill->total_amount;
            $rent_bill->payment_channel = $request->payment_channel;
            $rent_bill->save();

            // ชำระค่าแรกเข้าแล้ว → ห้องเป็น "มีผู้พักอาศัย"
            $room = Room::find($request->ref_room_id);
            if($room){
                $room->status = 2;
                $room->save();
            }

            if(@$file){
                $file->move($path, $image_name);
            }

            $expenses = new IncomeExpenses;
            $expenses->type  =  1;
            $expenses->label  =  "ใบเสร็จค่าเช่าห้อง";
            $expenses->amount  =  0;
            $expenses->date  =  Carbon::now();
            $expenses->ref_room_id  =  $request->ref_room_id;
            $expenses->ref_category_id  =  0;
            $expenses->name  =  optional($receipt->renter)->fullName();
            $expenses->address  =  optional($receipt->renter)->fullThaiAddress();
            $expenses->id_card_number  =  optional($receipt->renter)->id_card_number;
            $expenses->branch  =  0;
            $expenses->phone  =  optional($receipt->renter)->phone;
            $expenses->remark  =  $request->remark ?? '';
            $expenses->ref_receipt_id  =  $receipt->id;
            $expenses->ref_user_id  =  Auth::id();
            $expenses->ref_branch_id  =  session("branch_id");
            $expenses->save();

            $bill = new BillController();
            $bill->createMonthlyRentBill($rent_bill->id);

            DB::commit();
            return response()->json(['status' => true, 'receipt_id' => $receipt->id]);
        } catch (QueryException $err) {
            DB::rollBack();
            return response()->json(['status' => false, 'message' => 'เกิดข้อผิดพลาด']);
        }
    }
////////////////////////////////////////////////////////////////////////////////////////////////////////////
//    room/insert-initial-bill แก้ไขการชำระเงิน บิลแรกเข้า
    public function insert_initial_bill(Request $request)
    {
        \App\Support\Perm::authorizeReceipt(1, $request->ref_occupancy_id, $request->ref_rent_bill_id, $request->ref_contract_id); // สิทธิ์ยืนยันการชำระเงิน
        // return $request;
        try{
            $image_name = $request->image_name ?? '';

            // วันที่ในใบเสร็จ: โอนเงิน (2) ใช้ "วันที่โอนเงิน" (payment_date2) ช่องทางอื่นใช้ "วันที่ชำระเงิน" (payment_date)
            $payment_date_input = $request->payment_channel == 2
                                    ? ($request->payment_date2 ?: $request->payment_date)
                                    : $request->payment_date;
            try{
                $payment_date = Carbon::createFromFormat('d/m/Y', trim((string) $payment_date_input))->format('Y-m-d');
            }catch(\Exception $e){
                $payment_date = date('Y-m-d'); // ฟอร์มไม่ได้ส่งวันที่มา/รูปแบบเพี้ยน — ใช้วันนี้แทน ไม่ปล่อยให้ error 500
            }

            if(in_array((int) $request->payment_channel, [2, 3, 4, 5, 6])){ // แนบสลิปได้ทั้ง โอนเงิน (2) บัตรเครดิต (3) Agoda (4) Expedia (5) และ Airbnb (6)

                if ($request->hasFile('evidence_of_money_transfer')) {
                    $request->validate([
                        'evidence_of_money_transfer' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
                    ], [
                        'evidence_of_money_transfer.required' => 'กรุณาเลือกรูปภาพ',
                        'evidence_of_money_transfer.image' => 'ไฟล์ที่เลือกต้องเป็นรูปภาพเท่านั้น',
                        'evidence_of_money_transfer.mimes' => 'รูปภาพต้องเป็นไฟล์ประเภท: jpeg, png, jpg, gif หรือ webp',
                        'evidence_of_money_transfer.max' => 'ขนาดไฟล์รูปภาพต้องไม่เกิน 2MB',
                    ]);

                    $file = $request->file('evidence_of_money_transfer');
                    $extension = $file->getClientOriginalExtension();
                    $image_name = time() . '.' . $extension;

                    $path = public_path('upload/receipt/');
                    if (!file_exists($path)) {
                        mkdir($path, 0777, true);
                    }

                    $file->move($path, $image_name); // ย้ายไฟล์สลิปเข้า public/upload/receipt จริง (เดิมบันทึกแต่ชื่อไฟล์ลง DB)

                }
            }
            ///////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
            
            // แต่ถ้ามี บิล ค่าเช่าห้อง ก็ให้ชำระค่าเช่าห้อง

            $rent_bill = RentBill::find($request->ref_rent_bill_id);
            if($request->fine_paid_at){
                $rent_bill->fine_paid_at = date('Y-m-d');
            }
            
            // return 2;
            
            if($request->payment_channel != 2){
                $payment_date = Carbon::createFromFormat('d/m/Y', $request->payment_date)->format('Y-m-d');
            }else{
                $payment_date = Carbon::createFromFormat('d/m/Y', $request->payment_date2)->format('Y-m-d');
            }
            $receipt = new Receipt;
            $receipt->ref_occupancy_id  =  $request->ref_occupancy_id;
            $receipt->receipt_number =  $this->generateReceiptCode();
            $receipt->initial_bill  =  1;
            $receipt->ref_room_id  =  $request->ref_room_id;
            $receipt->ref_rent_bill_id  =  $request->ref_rent_bill_id;
            $receipt->ref_contract_id  =  $request->ref_contract_id;
            $receipt->ref_renter_id  =  $request->ref_renter_id;
            $receipt->payment_format  =  $request->payment_format;
            $receipt->payment_channel  =  $request->payment_channel; // รูปแบบชำระเงิน 1=เงินสด / 2=โอนเงิน
            $receipt->ref_bank_id  =  $request->ref_bank_id;
            $receipt->transfer_time  =  $request->transfer_time;
            $receipt->payment_date  =  $payment_date;
            $receipt->amount  =  0;
            $receipt->ref_type_id  =  1;
            $receipt->evidence_of_money_transfer  =  $image_name;
            $receipt->remark  =  $request->payment_remark ?? ($request->remark ?? '');
            $receipt->ref_user_id =  Auth::id();
            $receipt->save();
            
            $room = Room::find($request->ref_room_id);
            $room->status = 2;
            $room->save();

            $total = $room->rent;

            PaymentList::where('document_type', 1)->where('ref_payment_id', $request->ref_rent_bill_id)->delete(); // ลบ PaymentList อันเก่า ของ RentBill ให้หมด เพื่อสร้างใหม่

            //////////////////////////////////// รายการ ส่วนลด ค่าเช่าห้อง เริ่ม //////////////////////
            foreach($request->rent_payment_list['title'] ?? [] as $key => $rent_payment_list_title){

                $pay_list = new PaymentList; // เพิ่มรายการ RentBill
                $pay_list->title  =  $rent_payment_list_title;
                $pay_list->price  =  $request->rent_payment_list['price'][$key];
                $pay_list->ref_payment_id  =  $request->ref_rent_bill_id;
                $pay_list->discount  =  $request->rent_payment_list['discount'][$key];
                $pay_list->ref_room_rent_item_id  =  PaymentList::rentItemIdFromInput($request->rent_payment_list['ref_room_rent_item_id'][$key] ?? null);
                $pay_list->document_type  =  1;
                $pay_list->save();
                
                $pay_list = new PaymentList; // เพิ่มรายการ Receipt
                $pay_list->title  =  $rent_payment_list_title;
                $pay_list->price  =  $request->rent_payment_list['price'][$key];
                $pay_list->ref_payment_id  =  $receipt->id;
                $pay_list->discount  =  $request->rent_payment_list['discount'][$key];
                $pay_list->ref_room_rent_item_id  =  PaymentList::rentItemIdFromInput($request->rent_payment_list['ref_room_rent_item_id'][$key] ?? null);
                $pay_list->document_type  =  2;
                $pay_list->save();
            }
            //////////////////////////////////// รายการ ส่วนลด ค่าเช่าห้อง จบ //////////////////////

                $rent_bill->ref_status_id = 5;

            $rent_bill->remark  =  $request->remark ?? '';
            $rent_bill->total = $rent_bill->total_amount;
            $rent_bill->payment_channel = $request->payment_channel;

            $rent_bill->save();

            $expenses = new IncomeExpenses;
            $expenses->type  =  1;
            $expenses->label  =  "ใบเสร็จค่าเช่าห้อง";
            $expenses->amount  =  0;
            $expenses->date  =  Carbon::now();
            $expenses->ref_room_id  =  $request->ref_room_id;
            $expenses->ref_category_id  =  0;
            $expenses->name  =  optional($receipt->renter)->fullName();
            $expenses->address  =  optional($receipt->renter)->fullThaiAddress();
            $expenses->id_card_number  =  optional($receipt->renter)->id_card_number;
            $expenses->branch  =  0;
            $expenses->phone  =  optional($receipt->renter)->phone;
            $expenses->remark  =  $request->remark ?? '';
            $expenses->ref_receipt_id  =  $receipt->id;
            $expenses->ref_user_id  =  Auth::id();
            $expenses->ref_branch_id  =  session("branch_id");
            $expenses->save();

            $bill = new BillController();
            $bill->createMonthlyRentBill($rent_bill->id);

            DB::commit();
            return true;
        } catch (QueryException $err) {
            DB::rollBack();
            throw $err; // ย้อนข้อมูลแล้วโยนต่อ → ajax ได้ 500 (error handler ของหน้าเว็บ) เหมือนเดิม
        }
        //
    }

    // แท็บสัญญาเช่า → Form ชำระเงิน (บิลแรกเข้า / บิลค่าประกัน): ปุ่ม "บันทึกรายการ"
    // บันทึกรายการ/ส่วนลดที่เพิ่ม-แก้ไขลงบิล โดย "ยังไม่ชำระเงิน" (ไม่ออกใบเสร็จ ไม่เปลี่ยนสถานะบิล)
    //   - บิลแรกเข้า (rent_payment_list): แถวเดิมจากตอนทำสัญญา อัปเดตชื่อ/ยอดตาม id (ไม่ลบ-สร้างใหม่)
    //     แถวที่ผู้ใช้เพิ่มเอง (new_list_from_incomplate = 1) sync ใหม่ทั้งชุด
    //   - บิลค่าประกัน (prakan_payment_list): ทุกแถวแก้ไข/ลบได้ในฟอร์ม จึงลบของเดิมแล้วสร้างใหม่ทั้งชุด (แบบเดียวกับตอนชำระ)
    public function save_bill_items(Request $request)
    {
        \App\Support\Perm::authorize($request->list_key === "prakan_payment_list" ? \App\Support\Perm::DEPOSIT_EDIT : \App\Support\Perm::BILL_EDIT, "แก้ไขบิล");
        try{
            $rent_bill = RentBill::find($request->ref_rent_bill_id);
            if(!$rent_bill){
                return response()->json(['status' => false, 'message' => 'ไม่พบบิล']);
            }
            if(Receipt::where('ref_rent_bill_id', $rent_bill->id)->where('ref_status_id', '!=', 0)->exists()){
                return response()->json(['status' => false, 'message' => 'บิลนี้ชำระเงินแล้ว ไม่สามารถแก้ไขรายการได้']);
            }

            $is_deposit = $request->list_key === 'prakan_payment_list';
            $list = $request->input($is_deposit ? 'prakan_payment_list' : 'rent_payment_list', []);

            $old = PaymentList::where('document_type', 1)->where('ref_payment_id', $rent_bill->id);
            if(!$is_deposit){
                $old->where('new_list_from_incomplate', 1);
            }
            $old->delete();

            foreach($list['title'] ?? [] as $key => $title){
                $added = ($list['added'][$key] ?? 0) == 1;
                if(!$is_deposit && !$added){
                    // แถวเดิมของบิลแรกเข้า — แก้ไขชื่อรายการ/ยอดเงินได้ อัปเดตแถวเดิมตาม id
                    // (คง discount / ref_room_rent_item_id เดิมไว้) ไม่มี id = แถวที่ล็อคไว้ คงไว้ตามเดิม
                    $row_id = $list['id'][$key] ?? null;
                    if($row_id && trim((string) $title) !== '' && is_numeric($list['price'][$key] ?? null)){
                        PaymentList::where('id', $row_id)
                                    ->where('document_type', 1)
                                    ->where('ref_payment_id', $rent_bill->id)
                                    ->update([
                                        'title' => $title,
                                        'price' => $list['price'][$key],
                                    ]);
                    }
                    continue;
                }
                if(trim((string) $title) === '' || !is_numeric($list['price'][$key] ?? null)){
                    continue; // แถวที่กรอกไม่ครบ ไม่บันทึก
                }

                $pay_list = new PaymentList;
                $pay_list->title  =  $title;
                $pay_list->price  =  $list['price'][$key];
                $pay_list->ref_payment_id  =  $rent_bill->id;
                $pay_list->discount  =  ($list['discount'][$key] ?? 0) == 1 ? 1 : 0;
                $pay_list->document_type  =  1;
                if(!$is_deposit){
                    $pay_list->new_list_from_incomplate  =  1;
                }
                $pay_list->save();
            }

            $rent_bill->remark  =  $request->remark ?? '';
            if(!$is_deposit){
                $rent_bill->load('payment_list');
                $rent_bill->total = $rent_bill->total_amount;
            }
            $rent_bill->save();

            DB::commit(); // commit transaction ที่เปิดไว้ระดับไฟล์
            return response()->json(['status' => true]);
        } catch (QueryException $err) {
            DB::rollBack();
            return response()->json(['status' => false, 'message' => 'เกิดข้อผิดพลาด']);
        }
    }

    public function calculate_total($total, $discount, $price)
    {
        if($discount == 0){
            $total += $price;
        }else{
            $total -= $price;
        }
        return $total;
    }
    // อ่านเลขมิเตอร์ "ค่าน้ำ-ค่าไฟฟ้าสุดท้าย" ตอนจบย้ายออก เพื่อเก็บ snapshot ลง rooms.move_out_*
    // เลขสุดท้ายถูกเก็บอยู่ในชื่อรายการของบิลย้ายออก รูปแบบ "ค่าน้ำ (เลขใหม่ - เลขเก่า = n ยูนิต)"
    // ดูบิลย้ายออก (type 4) ก่อน ถ้าไม่มีรายการค่าน้ำ/ค่าไฟจึงดูบิลหนี้สูญ (type 5) เพราะปุ่ม "ค่าน้ำ-ค่าไฟฟ้าสุดท้าย"
    // ใช้ได้ทั้งสองฟอร์ม
    // *** ไม่เขียนกลับลงตาราง meters (เมนูมิเตอร์) — ย้ายออกต้องไม่ไปแก้เลขในเมนูมิเตอร์ ***
    // คืนค่า ['water_unit' => n, 'electricity_unit' => n] (หรือ null ถ้าห้องยังไม่มีแถวมิเตอร์)
    private function moveOutFinalMeter($room, $summarize_invoice_id)
    {
        $meter = Meter::where('ref_room_id', $room->id)->orderBy('year', 'desc')->orderBy('month', 'desc')->first();
        if(!$meter){
            return null;
        }

        // ตั้งต้นด้วยเลขมิเตอร์ล่าสุดในระบบ เผื่อบิลย้ายออกไม่มีรายการค่าน้ำ/ค่าไฟ
        $final = [
            'water_unit'       => $meter->water_unit,
            'electricity_unit' => $meter->electricity_unit,
        ];

        $contract_id = optional(RentBill::find($summarize_invoice_id))->ref_contract_id; // บิลสรุปย้ายออก (type 7)

        foreach([4, 5] as $bill_type){ // 4 = บิลย้ายออก, 5 = บิลหนี้สูญ
            $bill = RentBill::where('ref_type_id', $bill_type)
                            ->where('ref_room_id', $room->id)
                            ->when($contract_id, fn($q) => $q->where('ref_contract_id', $contract_id))
                            ->latest()
                            ->first();
            if(!$bill){
                continue;
            }

            $found = false;
            foreach(PaymentList::where('ref_payment_id', $bill->id)->where('document_type', 1)->get() as $line){
                if (str_contains($line->title, 'ค่าน้ำ') && preg_match('/\((\d+)/', $line->title, $m)) {
                    $final['water_unit'] = (int) $m[1];
                    $found = true;
                }
                if (str_contains($line->title, 'ค่าไฟฟ้า') && preg_match('/\((\d+)/', $line->title, $m)) {
                    $final['electricity_unit'] = (int) $m[1]; // เลขหน้าปัด (3 เฟสก็ไม่คูณ)
                    $found = true;
                }
            }

            if($found){
                break; // เจอเลขสุดท้ายจากบิลใบแรกที่มีแล้ว ไม่ต้องดูใบถัดไป
            }
        }

        return $final;
    }
    // บันทึก ย้ายออก
    /** บิลค่าจองรายเดือน (type 3) ของการเข้าพักนี้ที่ยังค้างชำระ (ใบเสร็จถูกยกเลิกแล้วยังไม่ชำระใหม่) — null = ไม่มี */
    public static function unpaidBookingBill($occupancy_id): ?RentBill
    {
        if (!$occupancy_id) return null;
        return RentBill::with(['payment_list', 'receipt.payment_list'])
            ->where('ref_occupancy_id', $occupancy_id)->where('ref_type_id', 3)->whereNotIn('ref_status_id', [1, 3])
            ->get()->first(fn ($b) => $b->balance_amount > 0.009);
    }
    public function move_out_submit(Request $request)
    {
        \App\Support\Perm::authorize(\App\Support\Perm::MOVE_OUT_PAY, "ยืนยันการชำระเงินใบเสร็จย้ายออก");
        // return $request;
        // ค่าจองรายเดือนที่ใบเสร็จถูกยกเลิกแล้วยังไม่ชำระใหม่ → ต้องชำระก่อนย้ายออก (กล่อง "ชำระค่าจองใหม่" ด้านบนแท็บย้ายออก)
        if ($unpaid_booking = self::unpaidBookingBill(optional(Room::find($request->room_id))->ref_occupancy_id)) {
            return response()->json(['errors' => ['booking' => ['ยังมีค่าจองห้องค้างชำระ '.number_format($unpaid_booking->balance_amount, 2).' บาท (ใบเสร็จค่าจองถูกยกเลิก) กรุณาชำระค่าจองก่อนย้ายออก']]], 422);
        }
        try{
            $room = Room::find($request->room_id);
            $moved_out_occupancy_id = $room->ref_occupancy_id; // occupancy ของผู้เช่าที่กำลังย้ายออก
            $room->status = 0;
            // เก็บ snapshot เลขมิเตอร์ "ค่าน้ำ-ค่าไฟฟ้าสุดท้าย" จากบิลย้ายออก ลง rooms.move_out_*
            // (ไม่แตะตาราง meters — เลขในเมนูมิเตอร์ต้องไม่ถูกอัปเดตตอนย้ายออก)
            $final_meter = $this->moveOutFinalMeter($room, $request->invoice_id);
            if($final_meter){
                $room->move_out_electricity_meter = $final_meter['electricity_unit'];
                $room->move_out_water_meter = $final_meter['water_unit'];
            }
            $room->save();

            // ปิดสถานะการเข้าพักของผู้เช่าที่ย้ายออก (4 = ย้ายออกแล้ว) กันไม่ให้ระบบเข้าใจว่ายังพักอยู่ → เช็คอินผู้เช่าใหม่ไม่ได้
            // + เก็บวันที่ย้ายออก (เลือกได้ในสรุปการย้ายออก ค่าเริ่มต้น = วันนี้)
            if($moved_out_occupancy_id){
                try {
                    $move_out_date = $request->filled('move_out_date')
                        ? Carbon::createFromFormat('d/m/Y', $request->move_out_date)->format('Y-m-d')
                        : date('Y-m-d');
                } catch (\Throwable $e) {
                    $move_out_date = date('Y-m-d');
                }
                Occupancy::where('id', $moved_out_occupancy_id)->update(['status' => 4, 'move_out_date' => $move_out_date]);
            }

            // ปิด rfr ของห้องนี้ — "อย่า" ปิดของการจองซ้อนที่ยังรอเข้าพัก (occupancy.status = 1) ไม่งั้นหน้าเช็คอินของการจองนั้นพัง
            RoomForRents::where('ref_room_id', $request->room_id)
                ->whereDoesntHave('occupancy', fn ($q) => $q->where('status', 1))
                ->update(['status' => 0]);
            RentBill::where('ref_room_id', $request->room_id)->where('ref_status_id' , 2)->update(['ref_status_id' => 5]);
            // ไม่แตะใบเสร็จที่ยกเลิกแล้ว (status 0) — เดิมย้ายออกครั้งถัดไปของห้องเดียวกันทำให้ใบที่ยกเลิก (รวมหนี้สูญที่ยกเลิก) กลับมานับ
            Receipt::where('ref_room_id', $request->room_id)->where('ref_status_id', '!=', 0)->update(['ref_status_id' => 5]);
            // foreach($rent_bill_wait as $rbw){

            // }
            $invoice = RentBill::where('ref_room_id', $request->room_id)->where('ref_status_id', 3)->first();
            if(@$invoice){
                RentBill::destroy($invoice->id);
                PaymentList::where('ref_payment_id', $invoice->id)->where('document_type', 1)->delete();
            }
            // === อัปเดตรูปทรัพย์สินเสียหายเข้า snapshot ให้เป็นรูปล่าสุด (รวมรูปก่อนย้ายออกที่เพิ่งอัปโหลด) ก่อนลบ room_has_assets ===
            $rha_map = RoomHasAsset::join('assets', 'room_has_assets.ref_asset_id', '=', 'assets.id')
                            ->where('room_has_assets.ref_room_id', $room->id)
                            ->select('assets.name as asset_name', 'room_has_assets.image_name', 'room_has_assets.image_move_out', 'room_has_assets.remark')
                            ->get()
                            ->keyBy('asset_name');
            foreach (\App\Models\DamagedAsset::where('ref_room_id', $room->id)->where('ref_occupancy_id', $room->ref_occupancy_id)->get() as $da) {
                if (isset($rha_map[$da->asset_name])) {
                    $da->image_name     = $rha_map[$da->asset_name]->image_name;
                    $da->image_move_out = $rha_map[$da->asset_name]->image_move_out;
                    $da->remark         = $rha_map[$da->asset_name]->remark;
                    $da->save();
                }
            }
            // === จบอัปเดตรูป ===

            RoomHasAsset::where('ref_room_id', $request->room_id)->delete();

// ใบเสร็จเกี่ยวกับสรุปย้ายออก
            $invoice_summarize = RentBill::find($request->invoice_id);
            PaymentList::where('ref_payment_id', $request->invoice_id)->where('document_type', 1)->delete();
            //////////////////////////////////////////////////////////////////////////////////////////////////////
            
                $payment_date = Carbon::createFromFormat('d/m/Y', $request->payment_date)->format('Y-m-d');
                
                $image_name = "";
                if($request->file('evidence_of_money_transfer')){
                    // return 3;
                        $request->validate([
                            'evidence_of_money_transfer' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
                        ],[
                            'evidence_of_money_transfer.required' => 'กรุณาเลือกรูปภาพ',
                            'evidence_of_money_transfer.image' => 'ไฟล์ที่เลือกต้องเป็นรูปภาพเท่านั้น',
                            'evidence_of_money_transfer.mimes' => 'รูปภาพต้องเป็นไฟล์ประเภท: jpeg, png, jpg, gif หรือ webp',
                            'evidence_of_money_transfer.max' => 'ขนาดไฟล์รูปภาพต้องไม่เกิน 2MB',
                        ]);
                    $file = $request->file('evidence_of_money_transfer');
                    $nameExtension = $file->getClientOriginalName();
                    $extension = pathinfo($nameExtension, PATHINFO_EXTENSION);
                    $img_name = pathinfo($nameExtension, PATHINFO_FILENAME);
                    $path = "upload/receipt/";
                    $image_name = $img_name.rand().'.'.$extension;
                }

                $receipt = new Receipt; // สร้าง ใบเสร็จสรุปการย้ายออก ไม่ใช่ ใบเสร็จย้ายออก
                $receipt->ref_occupancy_id  =  $room->ref_occupancy_id;
                $receipt->receipt_number =  $this->generateReceiptCode();
                $receipt->ref_room_id  =  $room->id;
                $receipt->ref_rent_bill_id  =  $request->invoice_id;
                $receipt->ref_contract_id  =  $invoice_summarize->ref_contract_id;
                $receipt->ref_renter_id  =  $request->ref_renter_id;
                $receipt->payment_format  =  $request->payment_format;
                $receipt->payment_channel  =  $request->move_out_payment_channel; // รูปแบบชำระเงิน 1=เงินสด / 2=โอนเงิน / 3/หักจากเงินประกัน
                $receipt->ref_bank_id  =  $request->ref_bank_id;
                $receipt->transfer_time  =  $request->transfer_time;
                $receipt->payment_date  =  $payment_date;
                $receipt->ref_type_id  =  7;
                $receipt->ref_status_id  =  5;
                $receipt->move_out_type  =  $request->move_out_type;
                $receipt->remark  =  $request->remark;
                $receipt->evidence_of_money_transfer  =  $image_name;
                $receipt->ref_user_id =  Auth::id();
                $receipt->amount  =  0;
                $receipt->save();
                if(@$file) $file->move($path, $image_name); // ย้ายไฟล์สลิปเข้า public/upload/receipt จริง (เดิมบันทึกแต่ชื่อไฟล์ลง DB)

            //////////////////////////////////////////////////////////////////////////////////////////////////////
            $move_invoice_6 = RentBill::mergedDepositBill($invoice_summarize->ref_contract_id); // เงินประกัน (รวมทุกใบของสัญญานี้)

            // ไม่มีเงินประกัน (ทำสัญญาโดยไม่คิดเงินประกัน / ห้องรายวัน) → ไม่ออกใบเสร็จคืนเงินประกัน + รายจ่าย 0 บาท
            if ($move_invoice_6 && $move_invoice_6->payment_list->isNotEmpty()) {
            $receipt_deposit_refun = new Receipt; // สร้าง ใบเสร็จคืนเงินประกัน
            $receipt->ref_occupancy_id  =  $room->ref_occupancy_id;
            $receipt_deposit_refun->receipt_number =  $this->generateReceiptCode();
            $receipt_deposit_refun->ref_room_id  =  $room->id;
            $receipt_deposit_refun->ref_rent_bill_id  =  $move_invoice_6->id;
            $receipt_deposit_refun->ref_contract_id  =  $invoice_summarize->ref_contract_id;
            $receipt_deposit_refun->ref_renter_id  =  $request->ref_renter_id;
            $receipt_deposit_refun->payment_format  =  $request->payment_format;
            $receipt_deposit_refun->payment_channel  =  $request->move_out_payment_channel; // รูปแบบชำระเงิน 1=เงินสด / 2=โอนเงิน / 3/หักจากเงินประกัน
            $receipt_deposit_refun->ref_bank_id  =  $request->ref_bank_id;
            $receipt_deposit_refun->transfer_time  =  $request->transfer_time;
            $receipt_deposit_refun->payment_date  =  $payment_date;
            $receipt_deposit_refun->ref_type_id  =  6;
            $receipt_deposit_refun->ref_status_id  =  5;
            $receipt_deposit_refun->move_out_type  =  $request->move_out_type;
            $receipt_deposit_refun->evidence_of_money_transfer  =  "";
            $receipt_deposit_refun->ref_user_id =  Auth::id();
            $receipt_deposit_refun->amount  =  0;
            $receipt_deposit_refun->save();

            $expenses = new IncomeExpenses;
            // คืนเงินประกันให้ผู้เช่า = เงินออก → รายจ่าย (2) เหมือน "ใบเสร็จคืนเงินประกันห้อง" ที่อื่น
            // ยอดอ้างจากบิลเงินประกันโดยตรง เพราะ payment_list ของใบเสร็จนี้ถูกสร้างหลังบรรทัดนี้ (total_amount จะยังเป็น 0)
            $expenses->type  =  2;
            $expenses->label  =  "ใบเสร็จคืนเงินประกัน";
            $expenses->amount  =  abs($move_invoice_6->total_amount);
            $expenses->date  =  Carbon::now();
            $expenses->ref_room_id  =  $request->ref_room_id;
            $expenses->ref_category_id  =  1;
            $expenses->name  =  $receipt_deposit_refun->renter->fullName();
            $expenses->address  =  $receipt_deposit_refun->renter->fullThaiAddress();
            $expenses->id_card_number  =  $receipt_deposit_refun->renter->id_card_number;
            // $expenses->branch  =  0;
            $expenses->phone  =  $receipt_deposit_refun->renter->phone;
            // $expenses->remark  =  0;
            $expenses->ref_receipt_id  =  $receipt_deposit_refun->id;
            $expenses->ref_user_id  =  Auth::id();
            $expenses->ref_branch_id  =  session("branch_id");
            $expenses->save();
            
            foreach($move_invoice_6->payment_list as $payment_list){
                
                    $pay_list = new PaymentList; // สร้างรายการ Invoice คืนเงินประกัน ใน ใบย้ายออก
                    $pay_list->title  =  $payment_list->title;
                    $pay_list->ref_room_rent_item_id  =  $payment_list->ref_room_rent_item_id; // คงเครื่องหมายแถวค่าเช่าห้องไว้ (ใช้แยกประเภทในรายงาน)
                    $pay_list->price  =  $payment_list->price;
                    $pay_list->ref_payment_id  =  $receipt_deposit_refun->id;
                    $pay_list->document_type  =  2;
                    $pay_list->save();
                    
                    $pay_list = new PaymentList; // สร้างรายการ Invoice คืนเงินประกัน ใน ใบย้ายออก
                    $pay_list->title  =  $payment_list->title;
                    $pay_list->ref_room_rent_item_id  =  $payment_list->ref_room_rent_item_id; // คงเครื่องหมายแถวค่าเช่าห้องไว้ (ใช้แยกประเภทในรายงาน)
                    $pay_list->price  =  $payment_list->price;
                    $pay_list->ref_payment_id  =  $request->invoice_id;
                    $pay_list->document_type  =  1;
                    $pay_list->save();

                    $pay_list = new PaymentList; // สร้างรายการ ใบเสร็จ คืนเงินประกัน ใน ใบย้ายออก
                    $pay_list->title  =  $payment_list->title;
                    $pay_list->ref_room_rent_item_id  =  $payment_list->ref_room_rent_item_id; // คงเครื่องหมายแถวค่าเช่าห้องไว้ (ใช้แยกประเภทในรายงาน)
                    $pay_list->price  =  $payment_list->price;
                    $pay_list->ref_payment_id  =  $receipt->id;
                    $pay_list->document_type  =  2;
                    $pay_list->save();
            }
            } // จบ: มีเงินประกัน

            if($request->move_out_type == 2){
                    $up_renter = Renter::find($request->ref_renter_id);
                    $up_renter->blacklist_detail  =  "ผู้เช่าหนี";
                    $up_renter->blacklist_status  =  1;
                    $up_renter->blacklist_date  =  Carbon::now();
                    $up_renter->save();

                    // ผู้เช่าหนี: บิลค่าเช่า (type 1 รวมบิลแรกเข้า) ที่ยังค้างชำระ (7) ของผู้เช่ารายนี้ → บิลหนี้สูญ (4)
                    // (ยกเลิกรายงานหนี้สูญใน ReportController::badDebt_cancel จะคืนกลับเป็นค้างชำระ)
                    RentBill::where('ref_room_id', $room->id)
                        ->where('ref_type_id', 1)
                        ->where('ref_status_id', 7)
                        ->where(function ($q) use ($moved_out_occupancy_id, $invoice_summarize) {
                            $q->where('ref_occupancy_id', $moved_out_occupancy_id ?: -1)
                              ->orWhere('ref_contract_id', $invoice_summarize->ref_contract_id ?: -1);
                        })
                        ->update(['ref_status_id' => 4]);
                    // $invoice_summarize->ref_contract_id;
                    /////////////////////////////////////////////////////////////////////////////////////////////////////
                    $invoice_bad_debt = RentBill::where('ref_contract_id', $invoice_summarize->ref_contract_id)->where('ref_type_id', 5)->first(); // บิลหนี้สูญ

                    if($invoice_bad_debt){

                        $receipt_bad_debt = new Receipt; // สร้าง ใบเสร็จผู้เช่าหนี้
                        $receipt->ref_occupancy_id  =  $room->ref_occupancy_id;
                        $receipt_bad_debt->receipt_number =  $this->generateReceiptCode();
                        $receipt_bad_debt->ref_room_id  =  $room->id;
                        $receipt_bad_debt->ref_rent_bill_id  =  $invoice_bad_debt->id;
                        $receipt_bad_debt->ref_contract_id  =  $invoice_summarize->ref_contract_id;
                        $receipt_bad_debt->ref_renter_id  =  $request->ref_renter_id;
                        $receipt_bad_debt->payment_format  =  $request->payment_format;
                        $receipt_bad_debt->payment_channel  =  $request->move_out_payment_channel; // รูปแบบชำระเงิน 1=เงินสด / 2=โอนเงิน / 3/หักจากเงินประกัน
                        $receipt_bad_debt->ref_bank_id  =  $request->ref_bank_id;
                        $receipt_bad_debt->transfer_time  =  $request->transfer_time;
                        $receipt_bad_debt->payment_date  =  $payment_date;
                        $receipt_bad_debt->ref_type_id  =  5; // 5 = ผู้เช่าหนี
                        $receipt_bad_debt->ref_status_id  =  5;
                        $receipt_bad_debt->move_out_type  =  $request->move_out_type;
                        $receipt_bad_debt->evidence_of_money_transfer  =  "";
                        $receipt_bad_debt->ref_user_id =  Auth::id();
                        $receipt_bad_debt->amount  =  0;
                        $receipt_bad_debt->save();

                        foreach($invoice_bad_debt->payment_list as $payment_list){
                                $pay_list = new PaymentList; // สร้างรายการ Invoice หักจากเงินประกัน ใน ใบย้ายออก
                                $pay_list->title  =  $payment_list->title;
                                $pay_list->ref_room_rent_item_id  =  $payment_list->ref_room_rent_item_id; // คงเครื่องหมายแถวค่าเช่าห้องไว้ (ใช้แยกประเภทในรายงาน)
                                $pay_list->price  =  $payment_list->price;
                                $pay_list->ref_payment_id  =  $request->invoice_id;
                                $pay_list->discount  =  !$payment_list->discount;
                                $pay_list->document_type  =  1;
                                $pay_list->save();
                                
                                $pay_list = new PaymentList; // สร้างรายการ ใบเสร็จ หักจากเงินประกัน ใน ใบย้ายออก
                                $pay_list->title  =  $payment_list->title;
                                $pay_list->ref_room_rent_item_id  =  $payment_list->ref_room_rent_item_id; // คงเครื่องหมายแถวค่าเช่าห้องไว้ (ใช้แยกประเภทในรายงาน)
                                $pay_list->price  =  $payment_list->price;
                                $pay_list->ref_payment_id  =  $receipt->id;
                                $pay_list->discount  =  !$payment_list->discount;
                                $pay_list->document_type  =  2;
                                $pay_list->save();

                                $pay_list = new PaymentList; // สร้างรายการ ใบเสร็จ คืนเงินประกัน ใน ใบย้ายออก
                                $pay_list->title  =  $payment_list->title;
                                $pay_list->ref_room_rent_item_id  =  $payment_list->ref_room_rent_item_id; // คงเครื่องหมายแถวค่าเช่าห้องไว้ (ใช้แยกประเภทในรายงาน)
                                $pay_list->price  =  $payment_list->price;
                                $pay_list->ref_payment_id  =  $receipt_bad_debt->id;
                                $pay_list->document_type  =  2;
                                $pay_list->save();
                        }
                        // ไม่สร้างรายรับ-รายจ่ายจาก "ใบเสร็จผู้เช่าหนี" แล้ว
                        // ย้ายออกให้บันทึกรายรับ-รายจ่ายแค่ 2 ใบ: ใบเสร็จย้ายออก + ใบเสร็จคืนเงินประกัน
                    }

            }else{
                // return 1;

                // return $receipt_deposit_refun->id;
                // return 456;
                // $move_invoice_6 = RentBill::where('ref_type_id', 6)->where('ref_room_id', $room->id)->latest()->first(); // เงินประกัน

                $receipt_rent_room_deducted = Receipt::where('ref_contract_id', $invoice_summarize->ref_contract_id)->where('payment_channel', 7)->where('ref_type_id', 1)->where('paid_on_checkout', 1)->where('ref_status_id', '!=', 0)->latest()->first(); // ใบเสร็จค่าเช่าห้อง ที่ชำระโดย หักจากเงินประกัน
                if($receipt_rent_room_deducted){
                    foreach($receipt_rent_room_deducted->payment_list as $payment_list){
                            $pay_list = new PaymentList; // สร้างรายการ Invoice หักจากเงินประกัน ใน ใบย้ายออก
                            $pay_list->title  =  $payment_list->title;
                            $pay_list->ref_room_rent_item_id  =  $payment_list->ref_room_rent_item_id; // คงเครื่องหมายแถวค่าเช่าห้องไว้ (ใช้แยกประเภทในรายงาน)
                            $pay_list->price  =  $payment_list->price;
                            $pay_list->ref_payment_id  =  $request->invoice_id;
                            $pay_list->discount  =  !$payment_list->discount;
                            $pay_list->document_type  =  1;
                            $pay_list->save();
                            
                            $pay_list = new PaymentList; // สร้างรายการ ใบเสร็จ หักจากเงินประกัน ใน ใบย้ายออก
                            $pay_list->title  =  $payment_list->title;
                            $pay_list->ref_room_rent_item_id  =  $payment_list->ref_room_rent_item_id; // คงเครื่องหมายแถวค่าเช่าห้องไว้ (ใช้แยกประเภทในรายงาน)
                            $pay_list->price  =  $payment_list->price;
                            $pay_list->ref_payment_id  =  $receipt->id;
                            $pay_list->discount  =  !$payment_list->discount;
                            $pay_list->document_type  =  2;
                            $pay_list->save();
                    }
                }

                $receipt_move_out_deducted = Receipt::where('ref_contract_id', $invoice_summarize->ref_contract_id)->where('payment_channel', 7)->where('ref_type_id', 4)->where('ref_status_id', '!=', 0)->latest()->first(); // ใบเสร็จย้ายออก ที่ชำระโดย หักจากเงินประกัน
                if($receipt_move_out_deducted){
                    foreach($receipt_move_out_deducted->payment_list as $payment_list){
                            $pay_list = new PaymentList; // สร้างรายการ Invoice หักจากเงินประกัน ใน ใบย้ายออก
                            $pay_list->title  =  $payment_list->title;
                            $pay_list->ref_room_rent_item_id  =  $payment_list->ref_room_rent_item_id; // คงเครื่องหมายแถวค่าเช่าห้องไว้ (ใช้แยกประเภทในรายงาน)
                            $pay_list->price  =  $payment_list->price;
                            $pay_list->ref_payment_id  =  $request->invoice_id;
                            $pay_list->discount  =  !$payment_list->discount;
                            $pay_list->document_type  =  1;
                            $pay_list->save();
                            
                            $pay_list = new PaymentList; // สร้างรายการ ใบเสร็จ หักจากเงินประกัน ใน ใบย้ายออก
                            $pay_list->title  =  $payment_list->title;
                            $pay_list->ref_room_rent_item_id  =  $payment_list->ref_room_rent_item_id; // คงเครื่องหมายแถวค่าเช่าห้องไว้ (ใช้แยกประเภทในรายงาน)
                            $pay_list->price  =  $payment_list->price;
                            $pay_list->ref_payment_id  =  $receipt->id;
                            $pay_list->discount  =  !$payment_list->discount;
                            $pay_list->document_type  =  2;
                            $pay_list->save();
                    }
                }
            }

            $invoice_summarize->ref_status_id  =  5;
            $invoice_summarize->save();
            
            // ไม่สร้างรายรับ-รายจ่ายจาก "ใบย้ายออก" (ใบเสร็จสรุปย้ายออก type 7) แล้ว
            // เพราะยอดสรุปเป็นยอดสุทธิของ ใบเสร็จย้ายออก + ใบเสร็จคืนเงินประกัน ซึ่งบันทึกไว้แล้วทั้งคู่ → เดิมนับซ้ำ
            // $request->merge([
            //     'payment_channel' => $request->bad_debt_payment_channel,
            // ]);
            // return $request;
            // return $this->payment_receipt_move_out_bill($request);
            // new MoveOut();

            // หลังย้ายออก: ถ้าห้องยังมีการจองค้างอยู่ (occupancy สถานะจอง = 1) ให้ห้องเป็น "จอง"
            // แทนการเป็นห้องว่าง และชี้ ref_occupancy_id ไปยังการจองถัดไป (จองก่อนได้ก่อน)
            $next_reserve = Occupancy::where('ref_room_id', $room->id)
                                ->where('status', 1)
                                ->where('id', '!=', $room->ref_occupancy_id)
                                ->orderBy('id', 'asc')
                                ->first();
            if ($next_reserve) {
                $room->status = 1; // จอง
                $room->ref_occupancy_id = $next_reserve->id;
                $room->booking_type = $next_reserve->booking_type;
                $room->save();
            }

            DB::commit();
            return true;
        } catch (QueryException $err) {
            DB::rollBack();
            throw $err; // ย้อนข้อมูลแล้วโยนต่อ → ajax ได้ 500 (error handler ของหน้าเว็บ) เหมือนเดิม
        }
    }
    public function save_move_out_receipt(Request $request)
    {
        if ($request->invoice_id) { \App\Support\Perm::authorize(\App\Support\Perm::MOVE_OUT_EDIT, "แก้ไขบิลย้ายออก"); }
        try{
            if($request->invoice_id){

                $invoice = RentBill::find($request->invoice_id);
                PaymentList::where('ref_payment_id', $invoice->id)->where('document_type', 1)->delete();

            }else{
                $invoice = new RentBill;
                $invoice->invoice_number =  $this->generateInvoiceCode();
                $invoice->ref_occupancy_id  =  $request->ref_occupancy_id;
                $invoice->ref_room_id =  $request->ref_room_id;
                $invoice->ref_contract_id =  $request->ref_contract_id;
                $invoice->ref_status_id =  7; // 7 = ค้างชำระ
                $invoice->ref_type_id =  4; // 4 = บิลย้ายออก
                $invoice->ref_user_id =  Auth::id();
                $invoice->ref_room_for_rent_id  =  $request->ref_room_for_rent_id;
                $invoice->month  =  date('m');
                $invoice->year  =  date('Y');
            }
                $invoice->name  =  $request->name;
                $invoice->address  =  $request->homeland;
                $invoice->phone  =  $request->phone;
                $invoice->id_card_number  =  $request->id_card_number;
                $invoice->remark  =  $request->remark;
                $invoice->save();

                foreach($request->payment_list['title'] as $key => $title){
                    $pay_list = new PaymentList; // สร้างรายการ ค่าห้อง
                    $pay_list->title  =  $title;
                    $pay_list->price  =  $request->payment_list['price'][$key];
                    $pay_list->ref_payment_id  =  $invoice->id;
                    $pay_list->document_type  =  1;
                    // ค่าจากฟอร์มเป็นสตริง "1"/"0" (เดิมเทียบ === true → เป็น 0 เสมอ ส่วนลดกลายเป็นค่าใช้จ่าย)
                    $pay_list->discount  =  ($request->payment_list['discount'][$key] ?? 0) == 1 ? 1 : 0;
                    $pay_list->save();
                    // หมายเหตุ: เลขมิเตอร์ "ค่าน้ำ-ค่าไฟฟ้าสุดท้าย" ไม่เขียนลงตาราง meters (เมนูมิเตอร์) ทั้งที่นี่และตอนจบย้ายออก
                    // ตอนจบย้ายออกจะอ่านเลขจาก title ของรายการบิลไปเก็บเป็น snapshot ที่ rooms.move_out_* เท่านั้น (move_out_submit → moveOutFinalMeter)
                }

                // === snapshot ทรัพย์สินเสียหาย (รายการในบิลย้ายออกที่ title ตรงกับชื่อทรัพย์สิน = มีค่าปรับเสียหาย) ===
                // ทำที่นี่เพราะ room_has_assets ยังไม่ถูกลบ (รูปยังอยู่) และรายการบิลเพิ่งถูกบันทึก
                $damaged_lines = PaymentList::join('assets', 'payment_lists.title', '=', 'assets.name')
                                    ->where('payment_lists.ref_payment_id', $invoice->id)
                                    ->where('payment_lists.document_type', 1)
                                    ->where('payment_lists.discount', 0)
                                    ->select('payment_lists.price', 'assets.id as asset_id', 'assets.name as asset_name')
                                    ->get();
                $snap_contract = Contract::find($invoice->ref_contract_id);
                // ลบ snapshot เดิมของการเข้าพักนี้ก่อน (idempotent เมื่อบันทึกซ้ำ)
                \App\Models\DamagedAsset::where('ref_room_id', $invoice->ref_room_id)
                                    ->where('ref_occupancy_id', $invoice->ref_occupancy_id)
                                    ->delete();
                foreach ($damaged_lines as $line) {
                    $rha = RoomHasAsset::where('ref_room_id', $invoice->ref_room_id)->where('ref_asset_id', $line->asset_id)->first();
                    $damaged = new \App\Models\DamagedAsset;
                    $damaged->ref_room_id      = $invoice->ref_room_id;
                    $damaged->ref_branch_id    = session('branch_id');
                    $damaged->ref_renter_id    = $snap_contract->ref_renter_id ?? null;
                    $damaged->ref_contract_id  = $invoice->ref_contract_id;
                    $damaged->ref_occupancy_id = $invoice->ref_occupancy_id;
                    $damaged->asset_name       = $line->asset_name;
                    $damaged->fine             = $line->price;
                    $damaged->image_name       = $rha->image_name ?? null;
                    $damaged->image_move_out   = $rha->image_move_out ?? null;
                    $damaged->remark           = $rha->remark ?? null;
                    $damaged->inspected_by     = Auth::id();
                    $damaged->inspected_at     = Carbon::now();
                    $damaged->save();
                }
                // === จบ snapshot ===

            DB::commit();
            return true;
        } catch (QueryException $err) {
            DB::rollBack();
            throw $err; // ย้อนข้อมูลแล้วโยนต่อ → ajax ได้ 500 (error handler ของหน้าเว็บ) เหมือนเดิม
        }
    }
    // บันทึก การแก้ไข รายการ คืนเงินประกัน ย้ายออก (รองรับบิลเงินประกันหลายใบ เพิ่มได้ไม่จำกัด)
    public function update_deposit_refund(Request $request)
    {
        // return $request;
        try{
                $deposit_bills = $request->input('deposit_bills', []);
                $deposit_bills = is_array($deposit_bills) ? $deposit_bills : [];
                $contract_id = $request->ref_contract_id;

                if(!$contract_id){ // เผื่อฟอร์มเก่าที่ส่งมาแต่ invoice_id
                    $contract_id = optional(RentBill::find($request->invoice_id))->ref_contract_id;
                }

                if(count($deposit_bills) == 0){ // ไม่มีข้อมูลบิลเงินประกันส่งมา = ไม่ต้องแตะของเดิม (กันลบทิ้งทั้งหมด)
                    DB::commit();
                    return true;
                }

                $keep_invoice_ids = []; // id บิลเงินประกันที่ยังอยู่ในฟอร์ม (ที่ไม่อยู่ = ผู้ใช้ลบใบนั้นทิ้ง)

                foreach($deposit_bills as $deposit_bill){

                    if(!is_array($deposit_bill)){
                        continue;
                    }

                    $titles = is_array($deposit_bill['title'] ?? null) ? $deposit_bill['title'] : [];
                    $prices = is_array($deposit_bill['price'] ?? null) ? $deposit_bill['price'] : [];

                    $invoice = null;
                    if(!empty($deposit_bill['invoice_id'])){ // ต้องเป็นบิลเงินประกันของสัญญานี้เท่านั้น
                        $invoice = RentBill::where('id', $deposit_bill['invoice_id'])
                                            ->where('ref_type_id', 6)
                                            ->where('ref_contract_id', $contract_id)
                                            ->first();
                    }

                    if($invoice){
                        PaymentList::where('ref_payment_id', $invoice->id)->where('document_type', 1)->delete();
                    }else{
                        if(count($titles) == 0){ // ใบใหม่ที่ไม่มีรายการเลย ไม่ต้องสร้าง
                            continue;
                        }
                        $invoice = $this->createDepositBill($contract_id); // ใบเงินประกันใบใหม่
                        if(!$invoice){
                            continue;
                        }
                    }

                    foreach($titles as $key => $title){
                        $pay_list = new PaymentList; // สร้างรายการ ในบิลเงินประกัน
                        $pay_list->title  =  $title;
                        $pay_list->price  =  $prices[$key] ?? 0;
                        $pay_list->ref_payment_id  =  $invoice->id;
                        $pay_list->document_type  =  1;
                        $pay_list->save();
                    }

                    $invoice->load('payment_list');
                    $invoice->total  =  $invoice->total_amount;
                    $invoice->save();

                    $keep_invoice_ids[] = $invoice->id;
                }

                if($contract_id && count($keep_invoice_ids) > 0){ // ลบบิลเงินประกันใบที่ถูกเอาออกจากฟอร์ม
                    $removed_bills = RentBill::where('ref_type_id', 6)
                                                ->where('ref_contract_id', $contract_id)
                                                ->whereNotIn('id', $keep_invoice_ids)
                                                ->get();

                    foreach($removed_bills as $removed_bill){
                        PaymentList::where('ref_payment_id', $removed_bill->id)->where('document_type', 1)->delete();
                        $removed_bill->delete();
                    }
                }

            DB::commit();
            return true;
        } catch (QueryException $err) {
            DB::rollBack();
            throw $err; // ย้อนข้อมูลแล้วโยนต่อ → ajax ได้ 500 (error handler ของหน้าเว็บ) เหมือนเดิม
        }
    }
    // สร้างบิลเงินประกัน (ref_type_id = 6) ใบใหม่ให้สัญญานี้ โดยลอกหัวบิลจากใบเดิม (ถ้าไม่มีใช้บิลเงินประกันแรกเข้า ref_type_id = 2)
    private function createDepositBill($contract_id)
    {
        if(!$contract_id){
            return null;
        }

        $template = RentBill::where('ref_contract_id', $contract_id)->where('ref_type_id', 6)->orderBy('id','ASC')->first()
                    ?: RentBill::where('ref_contract_id', $contract_id)->where('ref_type_id', 2)->first();

        if(!$template){
            return null;
        }

        $insert = new RentBill;
        $insert->invoice_number  =  $this->generateInvoiceCode();
        $insert->ref_occupancy_id  =  $template->ref_occupancy_id;
        $insert->ref_room_for_rent_id  =  $template->ref_room_for_rent_id;
        $insert->ref_room_id  =  $template->ref_room_id;
        $insert->ref_contract_id  =  $contract_id;
        $insert->month  =  $template->month;
        $insert->year  =  $template->year;
        $insert->ref_status_id  =  5;
        $insert->ref_type_id  =  6;
        $insert->ref_user_id  =  Auth::id();
        $insert->save();

        return $insert;
    }
    public function save_move_out_bad_debt_bill(Request $request)
    {
        // return $request;
        try{
            if($request->invoice_id){

                $invoice = RentBill::find($request->invoice_id);
                PaymentList::where('ref_payment_id', $invoice->id)->where('document_type', 1)->delete();

            }else{
                $invoice = new RentBill;
                $invoice->invoice_number =  $this->generateInvoiceCode();
                $invoice->ref_occupancy_id  =  $request->ref_occupancy_id;
                $invoice->ref_room_id =  $request->ref_room_id;
                $invoice->ref_contract_id =  $request->ref_contract_id;
                $invoice->ref_status_id =  5;
                $invoice->ref_type_id =  5; // 5 = บิลหนี้สูญ
                $invoice->ref_user_id =  Auth::id();
                $invoice->ref_room_for_rent_id  =  $request->ref_room_for_rent_id;
                $invoice->month  =  date('m');
                $invoice->year  =  date('Y');
            }
                $invoice->name  =  $request->name;
                $invoice->address  =  $request->homeland;
                $invoice->phone  =  $request->phone;
                $invoice->id_card_number  =  $request->id_card_number;
                $invoice->remark  =  $request->remark;
                $invoice->save();

                foreach($request->payment_list['title'] as $key => $title){
                    $pay_list = new PaymentList; // สร้างรายการ ค่าห้อง
                    $pay_list->title  =  $title;
                    $pay_list->price  =  $request->payment_list['price'][$key];
                    $pay_list->ref_payment_id  =  $invoice->id;
                    $pay_list->document_type  =  1;
                    // return $request->payment_list['discount'][$key];
                    $pay_list->discount  =  $request->payment_list['discount'][$key];
                    $pay_list->bad_debt_rent_status  =  $request->payment_list['bad_debt_rent_status'][$key] ?? 0;
                    $pay_list->save();
                }

            DB::commit();
            return true;
        } catch (QueryException $err) {
            DB::rollBack();
            throw $err; // ย้อนข้อมูลแล้วโยนต่อ → ajax ได้ 500 (error handler ของหน้าเว็บ) เหมือนเดิม
        }
    }
    public function payment_receipt_move_out_bill(Request $request)
    {
        \App\Support\Perm::authorize(\App\Support\Perm::MOVE_OUT_PAY, "ยืนยันการชำระเงินใบเสร็จย้ายออก");
        try{
                $invoice = RentBill::find($request->invoice_id);

                // แบ่งจ่าย (partials/split-pay-box → payment_format 2 + payment_list[...]) / เคยแบ่งจ่ายแล้ว
                $has_prev_receipt = $invoice->receipt()->exists();
                $is_split = (int) $request->payment_format === 2;
                $is_deposit_deduct = (int) $request->receipt_payment_channel === 7;
                if ($has_prev_receipt && !$is_split && !$is_deposit_deduct) {
                    return response()->json(['status' => false, 'message' => 'บิลนี้เคยแบ่งจ่ายแล้ว กรุณาเลือก "แบ่งจ่าย"'], 422);
                }

                // วันที่ในใบเสร็จ: โอนเงิน (2) ใช้ "วันที่โอนเงิน" (payment_date2) ช่องทางอื่นใช้ "วันที่ชำระเงิน"
                $payment_date_input = $request->receipt_payment_channel == 2 ? ($request->payment_date2 ?: $request->payment_date) : $request->payment_date;
                try {
                    $payment_date = Carbon::createFromFormat('d/m/Y', trim((string) $payment_date_input))->format('Y-m-d');
                } catch (\Exception $e) {
                    $payment_date = date('Y-m-d');
                }

                $image_name = "";
                if($request->file('evidence_of_money_transfer')){
                    // return 3;
                        $request->validate([
                            'evidence_of_money_transfer' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
                        ],[
                            'evidence_of_money_transfer.required' => 'กรุณาเลือกรูปภาพ',
                            'evidence_of_money_transfer.image' => 'ไฟล์ที่เลือกต้องเป็นรูปภาพเท่านั้น',
                            'evidence_of_money_transfer.mimes' => 'รูปภาพต้องเป็นไฟล์ประเภท: jpeg, png, jpg, gif หรือ webp',
                            'evidence_of_money_transfer.max' => 'ขนาดไฟล์รูปภาพต้องไม่เกิน 2MB',
                        ]);
                    $file = $request->file('evidence_of_money_transfer');
                    $nameExtension = $file->getClientOriginalName();
                    $extension = pathinfo($nameExtension, PATHINFO_EXTENSION);
                    $img_name = pathinfo($nameExtension, PATHINFO_FILENAME);
                    $path = "upload/receipt/";
                    $image_name = $img_name.rand().'.'.$extension;
                }

                $receipt = new Receipt;
                $receipt->ref_occupancy_id  =  $invoice->ref_occupancy_id;
                $receipt->receipt_number =  $this->generateReceiptCode();
                $receipt->ref_room_id  =  $invoice->ref_room_id;
                $receipt->ref_rent_bill_id  =  $invoice->id;
                $receipt->ref_contract_id  =  $invoice->ref_contract_id;
                $receipt->ref_renter_id  =  optional($invoice->room_for_rent)->ref_renter_id;
                // หักจากเงินประกันหลังเคยแบ่งจ่าย → เก็บเฉพาะยอดคงเหลือ (payment_format 2) ไม่คัดลอกรายการทั้งใบซ้ำ
                $receipt->payment_format  =  ($is_split || ($is_deposit_deduct && $has_prev_receipt)) ? 2 : $request->payment_format;
                $receipt->payment_channel  =  $request->receipt_payment_channel; // รูปแบบชำระเงิน 1=เงินสด / 2=โอนเงิน
                // หมายเหตุ: หักจากเงินประกัน (7) ใช้ช่อง receipt_remark_deposit, ช่องทางอื่นใช้ receipt_remark
                $receipt->remark  =  $request->receipt_payment_channel == 7 ? $request->receipt_remark_deposit : $request->receipt_remark;
                $receipt->ref_bank_id  =  $request->ref_bank_id;
                $receipt->transfer_time  =  $request->transfer_time;
                $receipt->payment_date  =  $payment_date;
                $receipt->amount  =  $invoice->total_amount;
                $receipt->ref_type_id  =  $request->ref_type_id;
                $receipt->ref_status_id  =  5;
                $receipt->evidence_of_money_transfer  =  $image_name;
                $receipt->ref_user_id =  Auth::id();
                $receipt->save();
                if(@$file) $file->move($path, $image_name); // ย้ายไฟล์สลิปเข้า public/upload/receipt จริง (เดิมบันทึกแต่ชื่อไฟล์ลง DB)


                if ($is_split) {
                    // แบ่งจ่าย: บันทึกตามแถวที่กรอก (กติกาเดียวกับ BillController::payment_bill)
                    foreach($request->payment_list['title'] ?? [] as $key => $title){
                        $pay_list = new PaymentList;
                        $pay_list->title  =  $title;
                        $pay_list->price  =  $request->payment_list['price'][$key];
                        $pay_list->ref_payment_id  =  $receipt->id;
                        $pay_list->document_type  =  2;
                        $pay_list->discount  =  $request->payment_list['discount'][$key] ?? 0;
                        if (($request->payment_list['from_invoice'][$key] ?? 0) == 1 && $pay_list->discount == 1) {
                            $pay_list->discount = 0;
                            $pay_list->price = 0 - abs((float) $pay_list->price);
                        }
                        $pay_list->save();
                    }
                } elseif ($is_deposit_deduct && $has_prev_receipt) {
                    // หักจากเงินประกันเฉพาะยอดที่ยังค้าง (หลังแบ่งจ่ายไปแล้ว)
                    $pay_list = new PaymentList;
                    $pay_list->title  =  'ชำระส่วนที่เหลือ (หักจากเงินประกัน)';
                    $pay_list->price  =  max((float) $invoice->balance_amount, 0);
                    $pay_list->ref_payment_id  =  $receipt->id;
                    $pay_list->document_type  =  2;
                    $pay_list->discount  =  0;
                    $pay_list->save();
                } else {
                    foreach($invoice->payment_list as $key => $payment_list){
                        $pay_list = new PaymentList; // สร้างรายการ ค่าห้อง
                        $pay_list->title  =  $payment_list->title;
                        $pay_list->ref_room_rent_item_id  =  $payment_list->ref_room_rent_item_id; // คงเครื่องหมายแถวค่าเช่าห้องไว้ (ใช้แยกประเภทในรายงาน)
                        $pay_list->price  =  $payment_list->price;
                        $pay_list->ref_payment_id  =  $receipt->id;
                        $pay_list->document_type  =  2;
                        $pay_list->discount  =  $payment_list->discount;
                        $pay_list->save();
                    }
                }
                $receipt->load('payment_list');
                if ($is_split || $has_prev_receipt) {
                    $receipt->amount = $receipt->total_amount;
                    $receipt->save();
                    // ยอดที่ตัดค้างของทุกใบ ≥ ยอดบิล → ชำระครบ
                    $invoice->unsetRelation('receipt');
                    if ($invoice->receipt()->with('payment_list')->get()->sum(fn ($r) => $r->settled_amount) >= $invoice->total_amount) {
                        $invoice->ref_status_id = 5;
                        $invoice->save();
                    }
                }

                // รายรับ-รายจ่ายของ "ใบเสร็จย้ายออก" (1 ใน 2 ใบที่ย้ายออกต้องบันทึก คู่กับใบเสร็จคืนเงินประกัน)
                //   ยอดบวก = เก็บเงินผู้เช่า → เงินเข้า → รายรับ (1) / ยอดติดลบ = คืนผู้เช่า → รายจ่าย (2)
                //   แบ่งจ่าย = ยอดของใบเสร็จใบนี้
                $bill_total = ($is_split || $has_prev_receipt) ? $receipt->total_amount : $invoice->total_amount;
                $expenses = new IncomeExpenses;
                $expenses->type  =  $bill_total < 0 ? 2 : 1;
                $expenses->label  =  "ใบเสร็จย้ายออก";
                $expenses->amount  =  abs($bill_total);
                $expenses->date  =  Carbon::now();
                $expenses->ref_room_id  =  $invoice->ref_room_id;
                $expenses->ref_category_id  =  1;
                $expenses->name  =  @$receipt->renter->fullName();
                $expenses->address  =  @$receipt->renter->fullThaiAddress();
                $expenses->id_card_number  =  @$receipt->renter->id_card_number;
                $expenses->phone  =  @$receipt->renter->phone;
                $expenses->ref_receipt_id  =  $receipt->id;
                $expenses->ref_user_id  =  Auth::id();
                $expenses->ref_branch_id  =  session("branch_id");
                $expenses->save();

            DB::commit();
            return true;
        } catch (QueryException $err) {
            DB::rollBack();
            throw $err; // ย้อนข้อมูลแล้วโยนต่อ → ajax ได้ 500 (error handler ของหน้าเว็บ) เหมือนเดิม
        }
    }
    public function insert_receipt_all(Request $request)
    {
        try{

            $insert_single = $request->insert_single; // copy ออกมาก่อน
            if($request->file('insert_single.evidence_of_money_transfer')){
                $request->validate([
                    'insert_single.evidence_of_money_transfer' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
                ],[
                    'insert_single.evidence_of_money_transfer.required' => 'กรุณาเลือกรูปภาพ',
                    'insert_single.evidence_of_money_transfer.image' => 'ไฟล์ที่เลือกต้องเป็นรูปภาพเท่านั้น',
                    'insert_single.evidence_of_money_transfer.mimes' => 'รูปภาพต้องเป็นไฟล์ประเภท: jpeg, png, jpg, gif หรือ webp',
                    'insert_single.evidence_of_money_transfer.max' => 'ขนาดไฟล์รูปภาพต้องไม่เกิน 2MB',
                ]);
                $file = $request->file('insert_single.evidence_of_money_transfer');
                $nameExtension = $file->getClientOriginalName();
                $extension = pathinfo($nameExtension, PATHINFO_EXTENSION);
                $img_name = pathinfo($nameExtension, PATHINFO_FILENAME);
                $path = "upload/receipt/";
                $image_name = $img_name.rand().'.'.$extension;
                $file->move($path, $image_name);
                // ✅ แก้ตรงนี้ ให้เพิ่ม image_name เข้า array
                $insert_single['image_name'] = $image_name; // แก้ไขได้ปกติ
            }
            $receipt_id = [];
            foreach($request->insert as $insert){
                $merged = array_merge($insert, $insert_single);
                $receipt_id[] = $this->insert_receipt(new Request($merged));
            }
            return $receipt_id;
        } catch (QueryException $err) {
            DB::rollBack();
            throw $err; // ย้อนข้อมูลแล้วโยนต่อ → ajax ได้ 500 (error handler ของหน้าเว็บ) เหมือนเดิม
        }
    }
    // $id = "ผู้เช่า" (มาจาก select name="ref_renter_id") ไม่ใช่ id ห้อง
    public function get_room_rental_contract($id)
    {
        $renter = Renter::find($id);
        $data['renter'] = $renter;

        $province = Province::find($renter->ref_province_id)->name_in_thai ?? '';
        $district = District::find($renter->ref_district_id)->name_in_thai ?? '';
        $subdistrict = Subdistrict::find($renter->ref_subdistrict_id);
        $data['address'] = $renter->addess.' '.@$subdistrict->name_in_thai.' '.@$district.' '.@$province.' '.@$subdistrict->zip_code;

        // ห้องที่ผู้เช่าคนนี้ทำสัญญาไปแล้ว → ไม่ต้องเอามาให้ทำสัญญาซ้ำ
        $contract_room_has = Contract::where('ref_renter_id', $id)->pluck('ref_room_id')->toArray();

        // ห้องที่ผู้เช่าคนนี้เช่าอยู่ (ยังไม่ย้ายออก) และยังไม่มีสัญญา
        // เดิมบังคับว่าต้องมีบิลค่าจองที่จ่ายแล้ว (type 3/status 5) และห้องต้อง status=1
        // ทำให้ผู้เช่าร่วม/walk-in (ไม่มีบิลค่าจอง หรือห้องเข้าพักแล้ว) หาห้องไม่เจอ → ฟอร์มว่าง
        $data['room_for_rent'] = RoomForRents::where('ref_renter_id', $id)
                                                ->where('ref_branch_id', session("branch_id"))
                                                ->where('status', '>', 0)
                                                ->whereNotIn('ref_room_id', $contract_room_has)
                                                ->orderBy('id')
                                                ->get();

        // ห้อง/มิเตอร์ อ้างอิงจากห้องแรกของผู้เช่า (เดิมใช้ Room::find($id) ซึ่งเอา id ผู้เช่าไปหาห้อง → ได้ห้องผิด)
        $first_rfr = $data['room_for_rent']->first();
        $data['room']  = $first_rfr ? Room::find($first_rfr->ref_room_id) : null;
        $data['meter'] = $first_rfr
            ? Meter::where('ref_room_id', $first_rfr->ref_room_id)->orderBy('created_at','DESC')->first()
            : null;

        return view('room/room-rental-contract', $data);
    }
    // คอลัมน์ข้อมูลผู้เช่า "ตามสัญญา" (contracts → ถอยไป renters ถ้าสัญญาเก่ายังว่าง) วางท้าย select เพื่อทับ renters.*
    //   ใช้กับ query ที่ join contracts + renters (ฟอร์มแก้ไขสัญญา / รายละเอียดสัญญา)
    public static function contractRenterColumns(): array
    {
        $has = "NULLIF(contracts.name, '') IS NOT NULL";
        return [
            DB::raw("IF($has, contracts.prefix, renters.prefix) as prefix"),
            DB::raw("IF($has, contracts.name, renters.name) as name"),
            DB::raw("IF($has, contracts.surname, renters.surname) as surname"),
            DB::raw("IF($has, CONCAT(contracts.name, ' ', IFNULL(contracts.surname, '')), CONCAT(renters.name, ' ', IFNULL(renters.surname, ''))) as full_name"),
            DB::raw("COALESCE(NULLIF(contracts.phone, ''), renters.phone) as phone"),
            DB::raw("COALESCE(NULLIF(contracts.id_card_number, ''), renters.id_card_number) as id_card_number"),
            DB::raw("COALESCE(NULLIF(contracts.id_card_image, ''), renters.id_card_image) as id_card_image"),
        ];
    }

    public function get_room_rental_move_out($id)
    {
        $renter = Renter::find($id);

        return response()->json([
            'success' => (bool) $renter,
            'renter' => $renter,
            'renter_address' => $renter ? $renter->fullThaiAddress() : '' // ไม่พบผู้เช่า → ไม่ 500
        ]);
    }

    // ผู้เช่าปัจจุบันของ "ห้อง" (รับ room id) — ใช้เติมชื่อ/ที่อยู่/เบอร์/เลขบัตรลงใบเสร็จ
    // หน้ารายรับ-รายจ่าย (เพิ่มรายรับ) + หน้ารับชำระล่วงหน้า ; 0 = รายรับของ Office / ห้องว่าง → ค่าว่าง
    public function get_room_current_renter($roomId)
    {
        // middleware perm:a,b = ต้องมีครบทุกตัว → เช็คเองแบบ "มีตัวใดตัวหนึ่ง" (รายรับ-รายจ่าย 15 / รับชำระล่วงหน้า 78 / ผังห้อง 2)
        if (\App\Support\Perm::denied(15) && \App\Support\Perm::denied(78) && \App\Support\Perm::denied(2)) {
            \App\Support\Perm::authorize(15, 'ข้อมูลผู้เช่า');
        }
        $room = (int) $roomId > 0 ? Room::find($roomId) : null;
        $rfr = ($room && $room->ref_occupancy_id)
            ? RoomForRents::with('renter')
                ->where('ref_room_id', $room->id)
                ->where('ref_occupancy_id', $room->ref_occupancy_id)
                ->where('ref_branch_id', session('branch_id'))
                ->whereIn('status', [1, 2])
                ->orderBy('status')->latest('id')
                ->first()
            : null;
        $renter = $rfr ? $rfr->renter : null;

        return response()->json([
            'success' => (bool) $renter,
            'renter' => $renter ? [
                'name' => trim(($renter->prefix ?? '') . ' ' . $renter->name . ' ' . ($renter->surname ?? '')),
                'phone' => $renter->phone,
                'id_card_number' => $renter->id_card_number,
            ] : null,
            'renter_address' => $renter ? $renter->fullThaiAddress() : '',
        ]);
    }
    //// ชำระค่าจองหลายห้อง
    public function get_room_rental_reservation($id)
    {
        $data['page_url'] = 'room';
        // $reservation_room_has = Contract::where('ref_renter_id', $id)->groupBy('ref_room_id')->get('ref_room_id')->toArray();
        $data['rent_bill_s'] = RentBill::leftJoin('room_for_rents', 'rent_bills.ref_room_for_rent_id', '=', 'room_for_rents.id')
                                        ->leftJoin('rooms', 'room_for_rents.ref_room_id', '=', 'rooms.id')
                                        ->leftJoin('renters', 'room_for_rents.ref_renter_id', '=', 'renters.id')
                                        ->where('renters.id', $id)
                                        ->where('rent_bills.ref_status_id', 7)
                                        ->where('rent_bills.ref_type_id', 3)
                                        ->select('rent_bills.*','rooms.name as room_name','room_for_rents.ref_room_id', 'renters.id_card_number', 'renters.phone', 
                                                'room_for_rents.deposit','room_for_rents.ref_renter_id', 'room_for_rents.payment_received_date',
                                                DB::raw("CONCAT(renters.name, ' ', IFNULL(renters.surname, '')) as full_name"))
                                        ->orderBy('rent_bills.created_at', 'desc')
                                        ->get();
                                
        $data['bank'] = Bank::get();
        
        return view('room/room-rental-reservation', $data);
    }
    // form สัญญา
    // $renter_id (optional) = ผู้เช่าที่เลือกจาก dropdown "เลือกข้อมูลจากผู้เช่า"
    // ถ้าไม่ส่งมา → ใช้ผู้เช่าของห้องตามเดิม
    public function get_room_form_contract($id, $renter_id = null)
    {
        $room = Room::find($id);
        $data['room'] = $room;
        // $renter = Renter::where('ref_room_id', $id)->first();

        // มิเตอร์เข้าพัก = เลขมิเตอร์ของ "เดือนก่อน" (เช่น เดือนนี้เดือน 7 → ใช้เดือน 6)
        // month/year เก็บเป็น INT ในตาราง meters
        $prevMonth = (int)date('m') - 1;
        $prevYear  = (int)date('Y');
        if ($prevMonth < 1) { $prevMonth = 12; $prevYear -= 1; }

        $meter = Meter::where('ref_room_id', $id)
                        ->where('month', $prevMonth)
                        ->where('year', $prevYear)
                        ->first();
        // เผื่อไม่มีแถวเดือนก่อน (ห้องใหม่/ยังไม่ generate) → fallback เป็นแถวล่าสุด
        if(!$meter){
            $meter = Meter::where('ref_room_id', $id)->orderBy('created_at','DESC')->first();
        }
        // $data['renter'] = $renter;
        $data['meter'] = $meter;
        $data['province'] = Province::get();
        $data['district'] = District::get();
        $data['subdistrict'] = Subdistrict::get();

        // ผู้เช่าต้องมาจาก "การเข้าพักปัจจุบัน" ของห้อง (room.ref_occupancy_id) เท่านั้น
        // เดิมกรองแค่ห้อง + status > 0 → ไปเจอ rfr เก่าที่ค้าง status 1 (การจองที่ยกเลิก / แขกรายวันที่เช็คเอาท์แล้ว)
        // หรือ rfr จองซ้อน (status 2) แล้วแสดงเป็นผู้เช่าผิดคนในฟอร์มทำสัญญา
        $current_occupancy_id = optional($room)->ref_occupancy_id;
        $contractQuery = Renter::leftJoin('room_for_rents', 'renters.id', '=', 'room_for_rents.ref_renter_id')
                                ->where('room_for_rents.ref_room_id', $id)
                                ->when($renter_id, function ($query) use ($renter_id) {
                                    $query->where('renters.id', $renter_id);
                                })
                                ->select('renters.*', 'room_for_rents.deposit', 'room_for_rents.payment_received_date', 'room_for_rents.start_stay_date', 'room_for_rents.period', 'room_for_rents.end_stay_date','renters.id as renter_id', DB::raw("CONCAT(renters.name, ' ', IFNULL(renters.surname, '')) as full_name"));
        if($current_occupancy_id){
            // แถวที่ยังเปิดอยู่มาก่อน (ถ้าถูกปิดไปแล้ว เช่นย้ายออกของผู้เช่าก่อนหน้าปิดทั้งห้อง ก็ยังใช้แถวของ occupancy นี้ได้) แล้วผู้เช่าหลัก (แถวแรก) มาก่อน
            $contract = $contractQuery->where('room_for_rents.ref_occupancy_id', $current_occupancy_id)
                                ->orderByRaw('room_for_rents.status = 0')
                                ->orderBy('room_for_rents.id', 'asc')
                                ->first();
        }else{
            // ข้อมูลเก่าที่ห้องไม่ได้ผูก occupancy → คงพฤติกรรมเดิม (แถวที่เปิดอยู่ล่าสุด)
            $contract = $contractQuery->where('room_for_rents.status', '>' , 0)
                                ->orderBy('room_for_rents.status', 'asc')
                                ->orderBy('room_for_rents.id', 'desc')
                                ->first();
        }

        // ผู้เช่าที่เลือกอาจยังไม่มีรายการเช่าในห้องนี้ → ใช้ข้อมูลผู้เช่าเปล่าๆ แทนการ fatal
        if(!$contract && $renter_id){
            $contract = Renter::where('id', $renter_id)
                                ->select('renters.*', 'renters.id as renter_id', DB::raw("CONCAT(renters.name, ' ', IFNULL(renters.surname, '')) as full_name"))
                                ->first();
        }
        if($contract){
            $contract->water_meter_start_living = optional($meter)->water_unit;
            $contract->electricity_meter_start_living = optional($meter)->electricity_unit;
        }

        // "ทำสัญญาแล้วหรือยัง" — ใช้แทน room.status == 2 (ห้องเป็นมีผู้พักอาศัยตั้งแต่เช็คอิน ก่อนทำสัญญา)
        $contract_done = (bool) Contract::where('ref_occupancy_id', optional($room)->ref_occupancy_id)->exists();
        $data['contract_done'] = $contract_done;
        if($contract_done){
            // สัญญาของการเข้าพักปัจจุบัน (ไม่ใช่สัญญาล่าสุดของห้อง ซึ่งอาจเป็นของผู้เช่าคนก่อน)
            $contract_query = Contract::where('contracts.ref_occupancy_id', $current_occupancy_id)
                                    ->leftJoin('renters', 'contracts.ref_renter_id', '=', 'renters.id')
                                    ->when($renter_id, function ($query) use ($renter_id) {
                                        $query->where('contracts.ref_renter_id', $renter_id);
                                    })
                                    ->orderBy('contracts.id','DESC')
                                    ->select('renters.*', 'contracts.contract_date', 'contracts.address as contracts_address', 'contracts.water_meter_start_living', 'contracts.electricity_meter_start_living', 'contracts.use_start_living_meter', 'contracts.period', 'contracts.contract_end_date', 'renters.id as renter_id')
                                    ->addSelect(self::contractRenterColumns())
                                    ->first();
            // ถ้าผู้เช่าที่เลือกยังไม่มีสัญญาในห้องนี้ ให้คงข้อมูลผู้เช่าที่หามาได้ไว้
            if($contract_query){
                $contract = $contract_query;
            }
        }
        
        $data['receipt'] = Receipt::where('ref_room_id', $id)->where('ref_type_id', 3)->where('ref_status_id', '!=', 0)->orderBy('id','DESC')->first(); // ไม่เอาใบที่ยกเลิก (ค่าจองรายเดือนยกเลิก/ชำระใหม่ได้)
        if(!$data['receipt']){
            // ห้องที่ย้ายมา: ยกใบเสร็จค่าจอง (type 3) ของผู้เช่าเดิมผ่านประวัติย้ายห้อง
            $mvHis = RoomMoveHistorie::where('new_room_id', $id)->orderBy('id','desc')->first();
            if($mvHis){
                $data['receipt'] = Receipt::where('ref_occupancy_id', $mvHis->ref_occupancy_id)->where('ref_type_id', 3)->where('ref_status_id', '!=', 0)->orderBy('id','DESC')->first();
            }
        }

        $province = Province::find(optional($contract)->ref_province_id)->name_in_thai ?? '';
        $district = District::find(optional($contract)->ref_district_id)->name_in_thai ?? '';
        $subdistrict = Subdistrict::find(optional($contract)->ref_subdistrict_id);
        $data['address'] = optional($contract)->addess.' '.@$subdistrict->name_in_thai.' '.@$district.' '.@$province.' '.@$subdistrict->zip_code;
        $data['contract'] = $contract;

        $data['service'] = Service::where('ref_branch_id', session("branch_id"))->get();
        $data['discount'] = Discount::where('ref_branch_id', session("branch_id"))->get();

        $data['room_has_service'] = RoomHasService::where('ref_room_id', $id)->pluck('ref_service_id')->toArray();
        $data['room_has_discount'] = RoomHasDiscount::where('ref_room_id', $id)->pluck('ref_discount_id')->toArray();

        return view('room/room-form-contract', $data);
    }
    // พิมพ์สัญญาเช่า (แท็บ สัญญาเช่า) = แม่แบบจาก /setting/rental-contract(-en) ของสาขาที่ห้องนี้อยู่ แทนค่า {ตัวแปร} ด้วยข้อมูลสัญญาจริง
    public function print_rental_contract(Request $request, $contract_id)
    {
        $contract = Contract::with(['renter', 'occupancy', 'room.floor.building'])->findOrFail($contract_id);
        $room = $contract->room;
        $branch_id = optional(optional(optional($room)->floor)->building)->ref_branch_id ?: session('branch_id');
        $branch = Branch::find($branch_id);

        $lang = $request->lang == 'en' ? 'en' : 'th';
        $template = RentalcontractModel::where('ref_branch_id', $branch_id)->first();
        $content = $lang == 'en' ? optional($template)->detail_en : optional($template)->detail;

        $thai_date = function ($date, $with_day = true) {
            if (!$date || !strtotime($date)) return '';
            $months = ['', 'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
            $d = Carbon::parse($date);
            return trim(($with_day ? $d->day.' ' : '').$months[$d->month].' '.($d->year + 543));
        };

        // ค่าเช่าเฟอร์นิเจอร์ = รายการค่าเช่าของสาขาที่ชื่อมีคำว่า "เฟอร์นิเจอร์" (หน้าตั้งค่าค่าเช่าห้อง)
        $monthly_rent = $room ? $room->monthly_rent : 0;
        $furniture_rent = $room
            ? collect($room->rent_breakdown)->filter(fn ($row) => mb_strpos($row['name'], 'เฟอร์นิเจอร์') !== false)->sum('price')
            : 0;

        $renter = $contract->renter;
        $renter_name = $contract->renterDisplayName(); // ชื่อตามสัญญา (แยกจากหน้าผู้เช่า)
        $renter_address = $contract->address ?: optional($renter)->fullThaiAddress();
        $branch_address = $branch ? trim($branch->address.' '.$branch->fullThaiAddress().' '.$branch->zipcode) : '';
        $period_unit = optional($contract->occupancy)->booking_type == 1 ? 'วัน' : 'เดือน';

        // ตัวเลขเงินไม่ใส่ "บาท" เพราะแม่แบบพิมพ์ "บาท" ต่อท้ายเอง
        $values = [
            '{ชื่อหอพัก}'                        => optional($branch)->name,
            '{ที่อยู่หอพัก}'                       => $branch_address,
            '{วันที่ปัจจุบัน}'                     => $thai_date(now()),
            '{เดือน/ปีปัจจุบัน}'                  => $thai_date(now(), false),
            '{ชื่อผู้เช่า}'                        => $renter_name,
            '{หมายเลขบัตรประชาชนผู้เช่า}'         => $contract->id_card_number,
            '{เบอร์โทรผู้เช่า}'                    => $contract->phone,
            '{หมายเลขห้องพัก}'                    => optional($room)->name,
            '{หมายเลขชั้นของห้องพัก}'              => optional(optional($room)->floor)->name,
            '{ระยะเวลาสัญญา}'                     => $contract->period.' '.$period_unit,
            '{วันที่เริ่มต้นสัญญา}'                 => $thai_date($contract->contract_date),
            '{วันที่สิ้นสุดสัญญา}'                  => $thai_date($contract->contract_end_date),
            '{เงินประกันห้อง}'                     => number_format((float) $contract->security_deposit),
            '{ค่าเช่าห้อง}'                        => number_format($monthly_rent),
            '{ค่าเช่าเฟอร์นิเจอร์}'                 => number_format($furniture_rent),
            '{ค่าเช่าห้องไม่รวมค่าเฟอร์นิเจอร์}'     => number_format($monthly_rent - $furniture_rent),
            '{วันที่สิ้นสุดการชำระเงิน}'             => optional($branch)->payment_end_date,
            '{เลขมิเตอร์ไฟฟ้าเข้าพัก}'              => (int) $contract->electricity_meter_start_living,
            '{เลขมิเตอร์น้ำเข้าพัก}'                => (int) $contract->water_meter_start_living,
            '{ลายเซนต์ผู้เช่า}'                     => '('.$renter_name.')',
        ];
        $values = array_map(fn ($v) => e((string) $v), $values);

        $data['content'] = $content ? strtr($content, $values) : null;
        $data['lang'] = $lang;
        $data['title'] = 'สัญญาเช่า '.optional($room)->name.' '.$renter_name;

        return view('room/print-rental-contract', $data);
    }
    public function get_room_detail_contract($id)
    {
        // return 1234;
        $room = Room::find($id);
        $data['room'] = $room;
        // $renter = Renter::where('ref_room_id', $id)->first();
        $meter = Meter::where('ref_room_id', $id)->orderBy('created_at','DESC')->first();
        // $data['renter'] = $renter;
        $data['meter'] = $meter;
        $data['province'] = Province::get();
        $data['district'] = District::get();
        $data['subdistrict'] = Subdistrict::get();
        $contract = Contract::leftJoin('renters', 'contracts.ref_renter_id', '=', 'renters.id')
                                ->where('contracts.ref_occupancy_id', $room->ref_occupancy_id)
                                ->select('contracts.*','contracts.id as contract_id', 'renters.*', 'renters.id as renter_id')
                                ->addSelect(self::contractRenterColumns())
                                ->orderBy('contracts.created_at', 'desc') // หรือใช้ 'id' ตามที่ต้องการ
                                ->first();
        $province = Province::find($contract->ref_province_id)->name_in_thai ?? '';
        $district = District::find($contract->ref_district_id)->name_in_thai ?? '';
        $subdistrict = Subdistrict::find($contract->ref_subdistrict_id);
        // $data['contract_end_date'] = Carbon::createFromFormat('Y-m-d', $contract->contract_date)->addMonths($contract->period)->format('d/m/Y'); // แสดงผลแบบ 20/06/2025
        $receipt_first = Receipt::where('ref_contract_id', $contract->contract_id)->first();
        $receipt = Receipt::where('ref_contract_id', $contract->contract_id)->get();
        $data['bank'] = Bank::where('ref_branch_id', session("branch_id"))->get();

        $data['rent_bill_room'] = RentBill::where('ref_occupancy_id', $room->ref_occupancy_id)->where('ref_type_id', 1)->where('initial_bill', 1)->first();
        
        $initial_bill = Receipt::where('ref_occupancy_id', $room->ref_occupancy_id)
                            ->where('ref_type_id', 1)
                            ->where('initial_bill', 1)
                            // ->where('ref_contract_id', $contract->contract_id)
                            ->orderBy('id',"DESC")
                            ->get(); // ใบเสร็จ
        

        $receipt = Receipt::where('ref_occupancy_id', $room->ref_occupancy_id)
                            ->where('ref_type_id', 2)
                            ->where('ref_contract_id', $contract->contract_id)
                            ->orderBy('id',"DESC")
                            ->get(); // ใบเสร็จ

        $all_receipts = $initial_bill->merge($receipt);

        $receipt_jong = Receipt::where('ref_occupancy_id', $room->ref_occupancy_id)
                            ->where('ref_type_id', 3)
                            ->where('ref_status_id', '!=', 0) // ใบที่ยังใช้ได้ (ค่าจองรายเดือนยกเลิก/ชำระใหม่ได้)
                            ->orderBy('id',"DESC")
                            ->first(); // ใบเสร็จ
        $receipt_jong_cancelled = Receipt::where('ref_occupancy_id', $room->ref_occupancy_id)->where('ref_type_id', 3)->where('ref_status_id', 0)->orderBy('id', 'DESC')->get(); // ใบที่ยกเลิกแล้ว (การ์ดแดง)
        
        $rent_bill = RentBill::where('ref_type_id', 2)->where('ref_contract_id', $contract->contract_id)->first();;


        $data['address'] = $contract->addess.' '.@$subdistrict->name_in_thai.' '.@$district.' '.@$province.' '.@$subdistrict->zip_code;
        $data['contract'] = $contract;
        $data['all_receipts'] = $all_receipts;
        $data['receipt_jong'] = $receipt_jong;
        $data['receipt_jong_cancelled'] = $receipt_jong_cancelled;
        $data['rent_bill'] = $rent_bill;
        $data['service'] = Service::where('ref_branch_id', session("branch_id"))->get();
        $data['discount'] = Discount::where('ref_branch_id', session("branch_id"))->get();

        $data['room_has_service'] = RoomHasService::where('ref_room_id', $id)->pluck('ref_service_id')->toArray();
        $data['room_has_discount'] = RoomHasDiscount::where('ref_room_id', $id)->pluck('ref_discount_id')->toArray();

        $data['days'] = [
            'Sunday'    => 'อาทิตย์',
            'Monday'    => 'จันทร์',
            'Tuesday'   => 'อังคาร',
            'Wednesday' => 'พุธ',
            'Thursday'  => 'พฤหัสบดี',
            'Friday'    => 'ศุกร์',
            'Saturday'  => 'เสาร์',
        ];

        $rent_bill_contract = RentBill::where('ref_type_id', 2)->where('ref_occupancy_id', $room->ref_occupancy_id)->first(); // invoice ประกัน (โหลดทุกคอลัมน์ — ใบแจ้งหนี้ใช้ invoice_number / remark / created_at)
        $data['rent_bill_contract'] = $rent_bill_contract;
        // if(@$rent_bill_contract){
        //     $new_request = Request::create('/fake-url', 'GET', [
        //         'rent_bill_id' => $rent_bill_contract->id,
        //         'contract_id'  => $contract->contract_id,
        //     ]);
        //     $data['room_deposit_form'] = $this->get_deposit($new_request);
        // }
        
        return view('room/room-detail-contract', $data);
    }
    public function get_bill($id, $month)
    {
        $data['page_url'] = 'bill';
        $room = Room::find($id);
        // แท็บชำระเงิน = เฉพาะบิลค่าเช่าห้อง (ref_type_id 1) ของผู้เช่าปัจจุบันในเดือนนี้ — ทุกสถานะ รวมบิลที่ชำระแล้ว
        // แสดงแบบเดียวกับหน้า "บิลค่าเช่า" (bill/payment.blade.php): รายละเอียดบิล + ใบเสร็จของบิลนั้นอยู่ใต้บิล
        // บิลค้างชำระ (7) → แสดงในเดือนของบิล (ยอดค้างไม่มีวันที่ชำระ)
        // บิลชำระแล้ว (5) → แสดงในเดือนของ "วันที่ชำระเงิน" (มีใบเสร็จที่ไม่ยกเลิก ชำระในเดือนนี้)
        [$sel_year, $sel_month] = array_map('intval', explode('-', $month));
        $sel_ym = sprintf('%04d-%02d', $sel_year, $sel_month);
        $invoice = RentBill::leftJoin('room_for_rents', 'rent_bills.ref_room_for_rent_id', '=', 'room_for_rents.id')
                            ->leftJoin('rooms', 'room_for_rents.ref_room_id', '=', 'rooms.id')
                            ->whereHas('room_for_rent', function ($query) use ($room) {
                                $query->where('ref_occupancy_id', $room->ref_occupancy_id);
                            })
                            ->where('rooms.id', $id)
                            ->where('rent_bills.ref_type_id', 1)
                            ->where(function ($q) use ($sel_year, $sel_month, $sel_ym) {
                                // month/year เป็น INT — ห้ามใช้ whereYear/whereMonth (YEAR(2026) = NULL → ไม่เคยเจอบิลค้าง)
                                $q->where(function ($overdue) use ($sel_year, $sel_month) {
                                    $overdue->where('rent_bills.ref_status_id', 7)
                                            ->where('rent_bills.year', $sel_year)
                                            ->where('rent_bills.month', $sel_month);
                                })->orWhere(function ($paid) use ($sel_ym) {
                                    $paid->where('rent_bills.ref_status_id', 5)
                                         ->whereHas('receipt', function ($r) use ($sel_ym) {
                                             $r->whereRaw("DATE_FORMAT(COALESCE(receipts.payment_date, receipts.created_at), '%Y-%m') = ?", [$sel_ym]);
                                         });
                                });
                            })
                            ->select('rent_bills.*') // กัน id ของ rooms/room_for_rents ทับ id บิลจาก leftJoin
                            ->with([
                                'payment_list', 'status',
                                'receipt.payment_list', 'receipt.user',
                                'cancel_receipt.payment_list', 'cancel_receipt.user_cancel',
                                'room_for_rent.renter', 'room_for_rent.room',
                            ])
                            ->orderBy('rent_bills.id')
                            ->get();

        $data['days'] = [
            'Sunday'    => 'อาทิตย์',
            'Monday'    => 'จันทร์',
            'Tuesday'   => 'อังคาร',
            'Wednesday' => 'พุธ',
            'Thursday'  => 'พฤหัสบดี',
            'Friday'    => 'ศุกร์',
            'Saturday'  => 'เสาร์',
        ];

        // $data['expenses'] = AdditionalCosts::where('ref_rent_bill_id', $id)->get();
        $data['invoice'] = $invoice;
        $data['bill_month'] = Carbon::createFromFormat('!Y-m', $month)->locale('th')->isoFormat('MMMM/YYYY');
        // ฟอร์มชำระเงินบิลรายเดือนในแท็บชำระเงิน (ส่งไป bill/payment_bill เหมือนหน้าบิล)
        $data['room'] = $room;
        $data['bank'] = Bank::get();
        $data['bill_month_key'] = $month;
        // สถานะค้างชำระของเดือนนี้ (นิยามเดียวกับ overdue_months ใน view(): บิล status 7) → ให้ JS อัปเดตคำว่า "(ค้างชำระ)" ใน dropdown หลังจ่าย/ยกเลิกใบเสร็จ
        $data['bill_month_overdue'] = $invoice->where('ref_status_id', 7)->isNotEmpty();

        return view('room/room-detail-bill', $data);
    }
    
    public function datatable(Request $request)
    {
        // Subquery: เอา room_for_rents ล่าสุดต่อห้อง
        $latestRoomForRent = DB::table('room_for_rents as r1')
            ->select('r1.*')
            ->whereRaw('r1.updated_at = (
                SELECT MAX(r2.updated_at)
                FROM room_for_rents r2
                WHERE r2.ref_room_id = r1.ref_room_id
            )');

        $results = Room::join('floors', 'rooms.ref_floor_id', '=', 'floors.id')
                        ->orderByRaw('MAX(floors.ref_building_id) ASC')
                        ->orderBy('rooms.ref_floor_id','ASC')
                        ->orderBy('rooms.name', 'ASC')
                        ->whereHas('floor.building', function ($query) {
                            $query->where('ref_branch_id', session("branch_id"));
                        })
                        // ->leftJoinSub($latestRoomForRent, 'room_for_rents', function ($join) {
                        //     $join->on('rooms.id', '=', 'room_for_rents.ref_room_id')
                        //     ->where('room_for_rents.status', 1);
                        // })
                        ->leftJoin('contracts', 'rooms.id', '=', 'contracts.ref_room_id')
                        // ->leftJoin('renters', 'room_for_rents.ref_renter_id', '=', 'renters.id')
                        ->leftJoin('rent_bills', function ($join) {
                            $join->on('rooms.id', '=', 'rent_bills.ref_room_id')
                                ->orderBy('rent_bills.created_at', 'desc')
                                ->where('rent_bills.ref_type_id', 3);
                        })
                        // ->leftJoin('users as u', function($join) {
                        //     $join->on('orders.user_id', '=', 'u.id')
                        //         ->where('u.status', 1);
                        // })
                        ->leftJoin('receipts', 'rent_bills.id', '=', 'receipts.ref_rent_bill_id')
                        ->groupBy('rooms.id')
                        ->with(['room_for_rent_main.renter', 'floor.building', 'occupancy_main', 'occupancy_reserve.room_for_rent', 'notificate', 'room_has_rent_item']) // room_for_rent_main.renter = ชื่อผู้เช่าใต้การ์ด/ในตาราง (เดิมยิง query ทีละห้อง), occupancy_reserve.room_for_rent = วันที่เข้าพักบนแถบบน, notificate = ไอคอนหมวดการแจ้งแถบล่าง, room_has_rent_item = ค่าเช่ารวม (กัน N+1)
                        ->select(
                            'rooms.id',
                            DB::raw('MAX(rooms.ref_floor_id) as ref_floor_id'),
                            DB::raw('MAX(floors.ref_building_id) as ref_building_id'),
                            DB::raw('MAX(rooms.name) as room_name'),
                            DB::raw('MAX(rooms.rent) as rent'),
                            DB::raw('MAX(rooms.status) as status'),
                            // ต้อง select มาด้วย ไม่งั้น $row->rent_bill_247() (อิง $this->ref_occupancy_id) จะได้ null → ไม่มีห้องไหนขึ้นสีแดงเลย
                            DB::raw('MAX(rooms.ref_occupancy_id) as ref_occupancy_id'),
                            // DB::raw('MAX(renters.prefix) as renter_prefix'),
                            // DB::raw('MAX(CONCAT(renters.name, " ", COALESCE(renters.surname, ""))) as renter_name'),
                            DB::raw('MAX(rent_bills.ref_status_id) as rent_bill_status'),
                            DB::raw('MAX(rent_bills.id) as rent_bill_id'),
                            DB::raw('MAX(receipts.id) as receipt_id'),
                            DB::raw('MAX(contracts.contract_end_date) as contract_end_date'),
                            DB::raw('
                                CASE 
                                    WHEN MAX(rent_bills.ref_status_id) = 7 AND MAX(rooms.status) = 0 THEN "ค้างชำระ"
                                    WHEN MAX(rooms.status) = 0 THEN "ห้องว่าง"
                                    WHEN MAX(rooms.status) = 1 THEN "ห้องจอง"
                                    WHEN MAX(rooms.status) = 2 THEN "มีผู้พักอาศัย"
                                END as status_name
                            ')
                        );

        // ฟิลเตอร์เพิ่มเติม
        if (@$request->search) {
            $results = $results->Where(function ($query) use ($request) {
                $query
                // ->whereRaw("CONCAT(renters.prefix ,' ' , renters.name, ' ', COALESCE(renters.surname, '')) LIKE ?", ["%{$request->search}%"])
                    ->orWhere('rooms.name', 'LIKE', '%'.$request->search.'%');
            });
        }

        if ($request->building != "all" && @$request->building) {
            $results->whereHas('floor', function ($query) use ($request) {
                $query->where('ref_building_id', $request->building);
            });
            // $results->where('room_for_rents.ref_building_id', $request->building);
        }
        if ($request->floor != "all") {
            $results->where('rooms.ref_floor_id', $request->floor);
        }

        // แสดงทั้งหมด (ไม่แบ่งหน้า)
        $limit = $request->limit ?? 15;

        $results = $results->get();

        // ผังห้อง: จัดกลุ่มตาม "ชื่อชั้น" (ชั้นเดียวกันของทุกตึกรวมเป็นกลุ่มเดียว ไม่แสดงหัวตึก)
        // เรียงชั้นแบบ natural (ชั้น 2 ก่อน ชั้น 10) → ในชั้นเรียงตามตึก → ชื่อห้อง
        $results = $results->sort(function ($a, $b) {
                $fa = trim((string) optional($a->floor)->name);
                $fb = trim((string) optional($b->floor)->name);
                return strnatcasecmp($fa, $fb)
                    ?: ((int) $a->ref_building_id <=> (int) $b->ref_building_id)
                    ?: strnatcasecmp((string) $a->room_name, (string) $b->room_name)
                    ?: ($a->id <=> $b->id);
            })->values();

        // ห้องที่มี "บิลค้างชำระของผู้เช่าปัจจุบัน" (เงื่อนไขเดียวกับ Room::rent_bill_247) — ดึงครั้งเดียวทั้งผัง
        // กัน N+1 (เดิม view เรียก $row->rent_bill_247()->exists() ทีละห้อง ทุก 10 วินาที)
        $bill_247_rooms = Room::overdueRoomIds($results); // ใช้ร่วมกับหน้าบิลค่าเช่าแบบ Box

        // filter สถานะห้อง (เลือกได้หลายสถานะ → แสดงห้องที่ตรงสถานะใดสถานะหนึ่ง) ; ไม่เลือก = แสดงทุกห้อง
        $statuses = array_values(array_intersect(array_keys(self::ROOM_FILTER_STATUSES), (array) $request->input('statuses', [])));
        if ($statuses) {
            $tags = $this->roomFilterTags($results, $bill_247_rooms);
            $results = $results->filter(fn ($room) => array_intersect($tags[$room->id] ?? [], $statuses))->values();
        }

        $status_room = StatusRoom::select('name', 'color')->get()->toArray();

        $status_room = array_column($status_room, 'color', 'name');

        $data['bill_247_rooms'] = $bill_247_rooms;

        // return $results->items();
        // dd($results);
        $data['list_data'] = $results;
        $data['query'] = request()->query();
        $data['query']['limit'] = $limit;
        $data['status_room'] = $status_room;

        $data['list_data'] = $results;

        return view('room/table', $data);
    }
    // ตัวเลือก filter สถานะห้องในผังห้อง (key => ชื่อที่แสดง) — view ใช้วาด dropdown
    const ROOM_FILTER_STATUSES = [
        'overdue'      => 'ห้องค้างชำระ',
        'paid'         => 'ห้องชำระเงินแล้ว',
        'vacant'       => 'ห้องว่าง',
        'reserve_month'=> 'ห้องจองรายเดือน',
        'reserve_day'  => 'ห้องจองรายวัน',
        'stay_month'   => 'ห้องมีผู้เช่ารายเดือน',
        'stay_day'     => 'ห้องมีผู้เช่ารายวัน',
        'expiring'     => 'ห้องที่ใกล้หมดสัญญา',
        'expired'      => 'ห้องที่หมดสัญญาแล้ว',
        'noti_1'       => 'ห้องแจ้งซ่อม',
        'noti_2'       => 'ห้องแจ้งทำความสะอาด',
        'noti_3'       => 'ห้องแจ้งย้ายออก',
        'noti_4'       => 'ห้องแจ้งฉุกเฉิน',
    ];

    // สถานะของแต่ละห้อง สำหรับ filter → [room_id => ['vacant', 'noti_1', ...]] (ห้องหนึ่งมีได้หลายสถานะ)
    //   ค้างชำระ    = มีบิลค้างของผู้เช่าปัจจุบัน (ชุดเดียวกับการ์ดสีแดง Room::overdueRoomIds)
    //   ชำระเงินแล้ว = มีผู้พักอาศัย ไม่ค้างชำระ และบิลค่าเช่าใบล่าสุดของผู้เช่าปัจจุบันชำระแล้ว
    //   จอง/มีผู้เช่า แยกรายเดือน/รายวัน ตาม occupancy ของห้อง
    //   ใกล้หมดสัญญา = เหลือ 0–60 วัน (เกณฑ์เดียวกับแถบ "ห้องใกล้หมดสัญญา") ; หมดสัญญาแล้ว = เลยวันสิ้นสุด แต่ยังพักอยู่
    //   แจ้งซ่อม/ทำความสะอาด/ย้ายออก/ฉุกเฉิน = มีรายการแจ้งที่ยังไม่ปิดงาน (relation notificate ที่ eager load มาแล้ว)
    private function roomFilterTags($rooms, array $overdueIds): array
    {
        $rooms = collect($rooms);
        $occIds = $rooms->where('status', 2)->pluck('ref_occupancy_id')->filter()->unique()->values();

        // บิลค่าเช่าใบล่าสุดที่ "ออกบิลแล้ว" ของผู้เช่าปัจจุบัน (ต่อ occupancy)
        //   ไม่นับบิลไม่สมบูรณ์ (3) / รอออกบิล (1) ของเดือนถัดไป ไม่งั้นห้องรายเดือนที่จ่ายครบจะไม่ขึ้น "ชำระเงินแล้ว"
        $latestBillStatus = RentBill::whereIn('ref_occupancy_id', $occIds)->where('ref_type_id', 1)
                                ->whereNotIn('ref_status_id', [1, 3])
                                ->orderBy('id')->get(['ref_occupancy_id', 'ref_status_id'])
                                ->keyBy('ref_occupancy_id')->map(fn ($b) => (int) $b->ref_status_id);
        $contractEnd = Contract::whereIn('ref_occupancy_id', $occIds)->orderBy('id')
                                ->get(['ref_occupancy_id', 'contract_end_date'])
                                ->keyBy('ref_occupancy_id')->map(fn ($c) => $c->contract_end_date);
        $today = Carbon::today();

        $tags = [];
        foreach ($rooms as $room) {
            $t = [];
            $status = (int) $room->status;
            $overdue = isset($overdueIds[$room->id]);
            if ($overdue) $t[] = 'overdue';

            if ($status === 0) $t[] = 'vacant';
            if ($status === 1) {
                foreach ($room->occupancy_reserve as $occ) {
                    $t[] = (int) $occ->booking_type === 1 ? 'reserve_day' : 'reserve_month';
                }
            }
            if ($status === 2) {
                $occ = $room->occupancy_main;
                $t[] = ($occ && (int) $occ->booking_type === 1) ? 'stay_day' : 'stay_month';

                $occId = $room->ref_occupancy_id;
                if (!$overdue && ($latestBillStatus[$occId] ?? null) === 5) $t[] = 'paid';

                if (!empty($contractEnd[$occId])) {
                    $daysLeft = $today->diffInDays(Carbon::parse($contractEnd[$occId]), false);
                    if ($daysLeft < 0) $t[] = 'expired';
                    elseif ($daysLeft <= 60) $t[] = 'expiring';
                }
            }
            foreach ($room->notificate as $n) {
                $t[] = 'noti_'.(int) $n->type;
            }
            $tags[$room->id] = array_values(array_unique($t));
        }
        return $tags;
    }

    public function get_today_check_in(Request $request)
    {
        // เรียงวันเข้าพักเก่าสุดก่อน (ห้องที่เลยวันเช็คอินมานานสุดอยู่บน)
        $results = $this->todayCheckInQuery(session("branch_id"))
                                ->with(['room', 'room_for_rent.renter'])
                                ->get()
                                ->sortBy(fn ($row) => optional($row->room_for_rent)->start_stay_date)
                                ->values();

        $data['list_data'] = $results;

        return view('room/get-today-check-in', $data);
    }
    public function get_expires(Request $request)
    {
        $results = Room::orderBy('ref_floor_id','ASC')
                        ->where('status', 2)
                        ->whereHas('floor.building', function ($query) {
                            $query->where('ref_branch_id', session("branch_id"));
                        })
                        ->with(['contract', 'occupancy', 'room_for_rent_main.renter'])
                        ->get();

        // เรียงตามสถานะสัญญา: หมดสัญญาแล้ว (เกินกำหนดมากสุดก่อน) -> ใกล้หมดสัญญา (เหลือน้อยวันก่อน)
        $today = Carbon::today();
        $results = $results->filter(function ($room) use ($today) {
                                if(!$room->contract || !$room->contract->contract_end_date){
                                    return false; // ยังไม่มีสัญญา ไม่ต้องแสดง
                                }
                                $room->days_left = $today->diffInDays(Carbon::parse($room->contract->contract_end_date), false);
                                return $room->days_left <= 60; // แสดงเฉพาะใกล้หมด/หมดแล้ว (logic เดียวกับ expires_count)
                            })
                            ->sort(function ($a, $b) {
                                $group_a = $a->days_left < 0 ? 0 : 1; // 0 = หมดสัญญาแล้ว, 1 = ใกล้หมดสัญญา
                                $group_b = $b->days_left < 0 ? 0 : 1;
                                if($group_a !== $group_b){
                                    return $group_a <=> $group_b;
                                }
                                return $a->days_left <=> $b->days_left;
                            })
                            ->values();

        $data['list_data'] = $results;

        return view('room/expires', $data);
    }
    public function change_room(Request $request, $old_room_id, $new_room_id)
    {
        // ย้ายห้อง แยกตามสถานะ:
        //   (A) รายวัน (booking_type=1) หรือ "ยังไม่ทำสัญญา" (ห้องจอง/เช็คอินแต่ยังไม่เซ็นสัญญา — ไม่มี Contract)
        //       = ย้ายทันที "ใช้สัญญา/การจองเดิม" แค่ re-point เปลี่ยนห้องในสัญญา/บิล/ใบเสร็จ ไปห้องใหม่
        //       (ไม่เช็คยอดค้าง ไม่สร้างสัญญาใหม่ — เพราะยังไม่มีสัญญา/ประกัน/บิลจริงให้ต้องย้ายออก)
        //   (B) รายเดือน + "ทำสัญญาแล้ว" (เข้าพักจริง) = ย้ายออกห้องเก่า (ปล่อยว่าง) แล้วเข้าพักใหม่ที่ห้องใหม่
        //       ห้องใหม่ = "เช็คอินแล้ว แต่ยังไม่ทำสัญญา" (copy ข้อมูลผู้เช่าเดิม) → ทำสัญญาปกติ = บิลแรกเข้า+ประกันชุดใหม่
        try{

            // หมายเหตุการย้ายห้อง (บังคับกรอกจากฟอร์ม) — เก็บลงประวัติการย้ายห้องทั้งสอง flow
            $remark = trim((string) $request->input('remark'));
            if($remark === ''){
                return response()->json(['status' => false, 'message' => 'กรุณากรอกหมายเหตุการย้ายห้อง']);
            }

            $o_room = Room::find($old_room_id);
            if(!$o_room){
                return response()->json(['status' => false, 'message' => 'ไม่พบห้องต้นทาง']);
            }
            // ห้องต้นทางต้องมีผู้จอง/ผู้พักอยู่จริง
            if(!in_array((int) $o_room->status, [1, 2]) || !(int) $o_room->ref_occupancy_id){
                return response()->json(['status' => false, 'message' => 'ห้องต้นทางไม่มีผู้จอง/ผู้พักอาศัย']);
            }

            // ตรวจห้องปลายทาง "ก่อน" แก้ข้อมูลใด ๆ (กันเลือก option "ย้ายห้อง"=all / modal ค้างข้อมูลเก่า / มีคนจองห้องนั้นไปแล้ว)
            //   ต้องเป็นห้องว่าง (status 0) คนละห้องกับต้นทาง และอยู่สาขาเดียวกัน — lockForUpdate กันสองคนย้ายเข้าห้องเดียวกันพร้อมกัน
            $target = ctype_digit((string) $new_room_id) ? Room::with('floor.building')->lockForUpdate()->find($new_room_id) : null;
            if(!$target){
                return response()->json(['status' => false, 'message' => 'กรุณาเลือกห้องปลายทาง']);
            }
            if((int) $target->id === (int) $o_room->id){
                return response()->json(['status' => false, 'message' => 'ห้องปลายทางต้องไม่ใช่ห้องเดิม']);
            }
            $o_room->loadMissing('floor.building');
            if(optional(optional($target->floor)->building)->ref_branch_id != optional(optional($o_room->floor)->building)->ref_branch_id){
                return response()->json(['status' => false, 'message' => 'ห้องปลายทางต้องอยู่สาขาเดียวกัน']);
            }

            // การจองที่จะย้าย — ห้องที่มีหลายช่วง เลือกได้จากฟอร์ม (occupancy_id) ไม่ส่งมา = การเข้าพักปัจจุบันของห้อง
            $move_occupancy_id = (int) ($request->input('occupancy_id') ?: $o_room->ref_occupancy_id);
            $move_occupancy = $this->movableBookingsOfRoom($o_room)->firstWhere('id', $move_occupancy_id);
            if(!$move_occupancy){
                return response()->json(['status' => false, 'message' => 'ไม่พบการจองที่จะย้ายในห้องนี้ กรุณารีเฟรชแล้วลองใหม่']);
            }
            $is_current_occupancy = (int) $move_occupancy->id === (int) $o_room->ref_occupancy_id;

            $old_occupancy_id  = $move_occupancy->id;         // occupancy ของผู้เช่าที่กำลังย้าย
            $old_booking_type  = $move_occupancy->booking_type ?: $o_room->booking_type; // ประเภทการเข้าพัก (1=รายวัน, 2=รายเดือน)
            // (A) re-point = รายวัน หรือ ยังไม่ทำสัญญา — ตัดสินจากการจองที่ย้าย (เหมือน $contract_done ใน show())
            $repoint           = $this->isRepointMove($move_occupancy, $o_room);

            // ห้องปลายทาง: ว่าง หรือ (การจองที่ยังไม่เช็คอิน) ช่วงวันไม่ทับการจองของห้องนั้น
            $target_error = $this->moveTargetError(
                $move_occupancy, $repoint, $this->bookingRange($move_occupancy), $target, $this->activeBookingsOfRoom($target->id)
            );
            if($target_error){
                return response()->json(['status' => false, 'message' => $target_error.'<br>กรุณารีเฟรชแล้วเลือกห้องใหม่']);
            }

            // ===== (A) ย้ายทันที "ใช้สัญญา/การจองเดิม" แค่เปลี่ยนห้องในสัญญา (re-point) =====
            // เข้าเงื่อนไขนี้เมื่อ: รายวัน (booking_type=1) หรือ ยังไม่ทำสัญญา (ห้องจอง/ยังไม่เซ็น = ไม่มี Contract)
            // ไม่เช็คยอดค้าง / ไม่สร้างสัญญา-บิลใหม่ — ย้ายผู้เช่า+สัญญา(ถ้ามี)+บิล+ใบเสร็จ ทั้งชุดไปห้องใหม่ แล้วปล่อยห้องเก่าว่าง
            if($repoint){
                $n_room = Room::find($new_room_id);
                if(!$n_room){
                    return response()->json(['status' => false, 'message' => 'ไม่พบห้องปลายทาง']);
                }

                // ประวัติการย้ายห้อง
                $historie = new RoomMoveHistorie;
                $historie->ref_occupancy_id = $old_occupancy_id;
                $historie->old_room_id = $old_room_id;
                $historie->new_room_id = $new_room_id;
                $historie->moved_at = now();
                $historie->remark = $remark;
                $historie->ref_user_id = Auth::id();
                $historie->save();

                // ย้าย room_for_rents "เฉพาะของ occupancy ที่กำลังย้าย" → ห้องใหม่ (อัปเดตชั้น/ตึกให้ตรงห้องใหม่ เผื่อฟิลเตอร์บิลใช้)
                // อย่าย้าย rfr ของการจองซ้อนตัวอื่นบนห้องเดิม — ต้องคงไว้กับห้องเดิม
                $rfrIds = RoomForRents::where('ref_room_id', $old_room_id)->where('ref_occupancy_id', $old_occupancy_id)->pluck('id');
                RoomForRents::whereIn('id', $rfrIds)->update([
                    'ref_room_id'     => $new_room_id,
                    'ref_floor_id'    => $n_room->ref_floor_id,
                    'ref_building_id' => optional($n_room->floor)->ref_building_id,
                ]);

                // ย้ายสัญญา/บิล/ใบเสร็จ ของ occupancy นี้ → ห้องใหม่ (ผูกด้วย ref_room_id ตรง ๆ + ตาม rfr ที่ย้าย)
                Contract::where('ref_room_id', $old_room_id)->where('ref_occupancy_id', $old_occupancy_id)->update(['ref_room_id' => $new_room_id]);
                RentBill::where('ref_room_id', $old_room_id)->where('ref_occupancy_id', $old_occupancy_id)->update(['ref_room_id' => $new_room_id]);
                if($rfrIds->count()){
                    RentBill::whereIn('ref_room_for_rent_id', $rfrIds)->update(['ref_room_id' => $new_room_id]);
                }
                Receipt::where('ref_room_id', $old_room_id)->where('ref_occupancy_id', $old_occupancy_id)->update(['ref_room_id' => $new_room_id]);
                if($old_occupancy_id){
                    Occupancy::where('id', $old_occupancy_id)->update(['ref_room_id' => $new_room_id]);
                }

                $target_was_empty = (int) $n_room->status === 0;
                // สถานะรายการเช่าที่ย้าย: ห้องว่าง/ผู้เข้าพักแล้ว = 1, เข้าไปซ้อนในห้องที่มีการจองอยู่ = 2 (จองซ้อน เหมือนตอนจอง)
                // (แก้เฉพาะแถวที่ยังเปิดอยู่ — แถวที่ปิดแล้ว status 0 ต้องคงไว้)
                RoomForRents::whereIn('id', $rfrIds)->where('status', '>', 0)->update([
                    'status' => ($target_was_empty || (int) $move_occupancy->status === 2) ? 1 : 2,
                ]);

                // ห้องใหม่ว่าง → รับการจอง/ผู้พักที่ย้ายมาเป็นของห้อง / ห้องใหม่มีการจองอยู่แล้ว → คงการจองเดิมของห้องนั้น (ตัวที่ย้ายมาเป็นจองซ้อน)
                if($target_was_empty){
                    $n_room->status           = (int) $move_occupancy->status === 2 ? 2 : 1;
                    $n_room->ref_occupancy_id = $old_occupancy_id;
                    $n_room->booking_type     = $old_booking_type;
                    $n_room->save();
                }

                // ห้องเก่า: ย้ายการเข้าพักปัจจุบันของห้อง → ตั้งสถานะตามผู้พัก/การจองที่ยังเหลือ (จองซ้อน → คงเป็นห้องจอง แทนห้องว่าง)
                //           ย้ายการจองช่วงอื่น (รอเข้าพัก) → ห้องเก่าคงเดิม
                if($is_current_occupancy){
                    $this->settleOldRoomAfterMove($o_room, $old_occupancy_id);
                }

                DB::commit();
                return response()->json([
                    'status'      => true,
                    'message'     => 'ย้ายห้องเรียบร้อยแล้ว',
                    'new_room_id' => $new_room_id,
                ]);
            }

            // ===== รายเดือน (booking_type = 2): ย้ายออก + เข้าพักใหม่ (รายละเอียดด้านล่าง) =====
            // ใช้ได้กับการเข้าพักปัจจุบันของห้องเท่านั้น (ข้อมูลด้านล่างอิงห้อง/ผู้เช่าปัจจุบัน)
            if(!$is_current_occupancy){
                return response()->json(['status' => false, 'message' => 'การจองนี้ทำสัญญาแล้ว ย้ายห้องได้เมื่อเข้าพักแล้วเท่านั้น']);
            }
            // 1) ต้องเคลียร์ยอดค้างทั้งหมดของห้องเก่าก่อน จึงจะย้ายได้
            //    เช็คบิลที่ผู้เช่าต้องชำระ = ค่าเช่า (type 1) + ค่าประกัน (type 2) ของ occupancy นี้
            //    รวมบิลเดือนปัจจุบันที่ยังไม่จ่ายด้วย (ตามข้อกำหนด "ทุกบิลที่ผู้เช่าต้องชำระ")
            //    ข้าม "บิลไม่สมบูรณ์" (ref_status_id 1,3 = ยังไม่ได้ออกบิลจริง เช่น บิลเดือนล่าสุดที่ระบบ pre-create ไว้)
            //    → ถ้าบิลเดือนล่าสุดยังไม่สมบูรณ์ ก็ยังย้ายห้องได้ นับเฉพาะบิลที่ออกแล้วและยังค้างชำระ
            $outstanding = RentBill::where('ref_room_id', $old_room_id)
                                    ->where('ref_occupancy_id', $old_occupancy_id)
                                    ->whereIn('ref_type_id', [1, 2, 3]) // 3 = ค่าจองรายเดือนที่ยกเลิกใบเสร็จแล้วยังไม่ชำระใหม่
                                    ->whereNotIn('ref_status_id', [1, 3])
                                    ->get()
                                    ->first(function ($bill) {
                                        return $bill->balance_amount > 0;
                                    });
            if($outstanding){
                return response()->json([
                    'status'  => false,
                    'message' => 'ผู้เช่าต้องเคลียร์ยอดค้างชำระทั้งหมดของห้องนี้ก่อน จึงจะย้ายห้องได้',
                ]);
            }

            // ข้อมูลการเช่าเดิม (ผู้เช่า/ระยะเวลา/ค่าจอง) เพื่อ copy ไปห้องใหม่
            $old_rfr = RoomForRents::where('ref_occupancy_id', $old_occupancy_id)
                                    ->where('ref_room_id', $old_room_id)
                                    ->orderBy('id', 'desc')
                                    ->first();

            // 2) บันทึกประวัติการย้ายห้อง
            $historie = new RoomMoveHistorie;
            $historie->ref_occupancy_id = $old_occupancy_id;
            $historie->old_room_id = $old_room_id;
            $historie->new_room_id = $new_room_id;
            $historie->moved_at = now();
            $historie->remark = $remark;
            $historie->ref_user_id = Auth::id();
            $historie->save();

            // 3) ปล่อยห้องเก่าให้ว่าง — ไม่ทำ move-out การเงิน / ไม่คืน-ไม่ยึดเงินประกัน
            //    (เจ้าของไปทำในเมนูรายรับ-รายจ่ายเอง) และ "ไม่แตะ" contracts/receipts/rent_bills เก่า
            //    เพื่อให้ประวัติยังผูกกับห้องเก่า
            $meter = Meter::where('ref_room_id', $old_room_id)->orderBy('year', 'desc')->orderBy('month', 'desc')->first();
            if($meter){
                $o_room->move_out_water_meter = $meter->water_unit;
                $o_room->move_out_electricity_meter = $meter->electricity_unit;
            }
            if($old_occupancy_id){
                Occupancy::where('id', $old_occupancy_id)->update(['status' => 4]); // 4 = ย้ายออกแล้ว
            }
            // ปิดเฉพาะ rfr ของผู้เช่าที่ย้ายออก — "อย่า" ปิดของการจองซ้อนที่ยังเหลือบนห้องนี้
            RoomForRents::where('ref_room_id', $old_room_id)->where('ref_occupancy_id', $old_occupancy_id)->where('status', '>', 0)->update(['status' => 0]);
            // ตั้งสถานะห้องเก่าตามผู้พัก/การจองที่ยังเหลือ ($o_room ถูก set move_out_meter ไว้แล้วด้านบน — settle จะ save รวมให้):
            //   ไม่เหลือใคร → ว่าง (status 0, "ห้าม" reset booking_type=0 ไม่งั้นบิลค่าเช่าเก่าหายจากเมนูบิล BillController::datatable ที่กรอง booking_type=2)
            //   เหลือการจองซ้อน (status 1) → คงเป็นห้องจอง แทนห้องว่าง
            $this->settleOldRoomAfterMove($o_room, $old_occupancy_id);

            // 4) ตั้งห้องใหม่ = "เช็คอินแล้ว แต่ยังไม่ทำสัญญา" โดย copy ข้อมูลผู้เช่าจากห้องเก่า
            $n_room = Room::find($new_room_id);

            $new_occupancy = new Occupancy;
            $new_occupancy->ref_room_id   = $new_room_id;
            $new_occupancy->booking_type  = $old_booking_type;
            $new_occupancy->status        = 2; // เข้าพัก (เช็คอินแล้ว) — ยังไม่มี Contract จึงจะโชว์ฟอร์มทำสัญญา
            $new_occupancy->check_in_date = date('Y-m-d');
            $new_occupancy->check_in_at   = date('Y-m-d H:i:s'); // วันเวลาที่ย้ายเข้า/เช็คอินจริง (ใช้แสดงผล)
            $new_occupancy->save();

            // RoomForRents ใหม่ผูกห้องใหม่ + occupancy ใหม่ + ผู้เช่าเดิม
            $new_rfr = new RoomForRents;
            $new_rfr->ref_occupancy_id      = $new_occupancy->id;
            $new_rfr->ref_room_id           = $new_room_id;
            $new_rfr->ref_floor_id          = $n_room->ref_floor_id;
            $new_rfr->ref_building_id       = optional($n_room->floor)->ref_building_id;
            $new_rfr->ref_branch_id         = optional($old_rfr)->ref_branch_id ?? session('branch_id');
            $new_rfr->ref_renter_id         = optional($old_rfr)->ref_renter_id;
            $new_rfr->ref_user_id           = Auth::id();
            $new_rfr->start_stay_date       = optional($old_rfr)->start_stay_date;
            $new_rfr->end_stay_date         = optional($old_rfr)->end_stay_date;
            $new_rfr->period                = optional($old_rfr)->period;
            $new_rfr->period_day            = optional($old_rfr)->period_day;
            $new_rfr->deposit               = optional($old_rfr)->deposit ?? 0; // ยกยอดค่าจองจากห้องเก่ามาแสดงในฟอร์มทำสัญญา
            $new_rfr->payment_method        = optional($old_rfr)->payment_method ?? 1;
            $new_rfr->payment_received_date = optional($old_rfr)->payment_received_date; // ยกวันที่หักค่าจองจากห้องเก่า
            $new_rfr->status                = 1;
            $new_rfr->save();

            // copy บริการ/ส่วนลด ของห้องเก่า → ห้องใหม่ (keyed by ref_room_id) ให้ฟอร์มทำสัญญา pre-check เหมือนเดิม
            RoomHasService::where('ref_room_id', $new_room_id)->delete();
            foreach(RoomHasService::where('ref_room_id', $old_room_id)->get() as $rhs){
                $copy = new RoomHasService;
                $copy->ref_room_id    = $new_room_id;
                $copy->ref_service_id = $rhs->ref_service_id;
                $copy->price          = $rhs->price;
                $copy->save();
            }
            RoomHasDiscount::where('ref_room_id', $new_room_id)->delete();
            foreach(RoomHasDiscount::where('ref_room_id', $old_room_id)->get() as $rhd){
                $copy = new RoomHasDiscount;
                $copy->ref_room_id     = $new_room_id;
                $copy->ref_discount_id = $rhd->ref_discount_id;
                $copy->price           = $rhd->price;
                $copy->save();
            }

            // ตั้งห้องใหม่เป็นมีผู้พักอาศัย (ฟอร์มทำสัญญาโผล่เพราะยังไม่มี Contract ของ occupancy ใหม่)
            $n_room->status = 2;
            $n_room->ref_occupancy_id = $new_occupancy->id;
            $n_room->booking_type = $old_booking_type;
            $n_room->save();

            DB::commit();
            return response()->json([
                'status'      => true,
                'message'     => 'ย้ายห้องเรียบร้อยแล้ว',
                'new_room_id' => $new_room_id,
            ]);
        } catch (\Throwable $err) {
            DB::rollBack();
            \Log::error('change_room failed: '.$err->getMessage(), [
                'old_room_id' => $old_room_id,
                'new_room_id' => $new_room_id,
                'line'        => $err->getLine(),
            ]);
            return response()->json([
                'status'  => false,
                'message' => 'เกิดข้อผิดพลาดในการย้ายห้อง',
            ]);
        }
    }

    // หลังย้าย occupancy หนึ่งออกจากห้องเดิม: ตั้งสถานะห้องเดิมตาม occupancy ที่ "ยังเหลือ" อยู่ (รองรับจองซ้อน)
    //   - เหลือผู้พักอาศัย (status=2) → ห้องยังมีผู้พักอาศัย
    //   - เหลือการจอง (status=1)    → ห้องเป็น "จอง" (จองก่อนได้ก่อน) แทนห้องว่าง
    //   - ไม่เหลือใคร                → ห้องว่าง (ไม่แตะ booking_type — กันบิลเก่าหายจากเมนูบิล)
    private function settleOldRoomAfterMove($room, $moved_occupancy_id)
    {
        $remaining = Occupancy::where('ref_room_id', $room->id)
                        ->where('id', '!=', $moved_occupancy_id)
                        ->whereIn('status', [1, 2])
                        ->orderByRaw('FIELD(status, 2, 1)') // ผู้พักอาศัย (2) มาก่อน การจอง (1)
                        ->orderBy('id', 'asc')
                        ->first();
        if ($remaining) {
            $room->status           = $remaining->status;      // 2 = มีผู้พักอาศัย, 1 = จอง
            $room->ref_occupancy_id = $remaining->id;
            $room->booking_type     = $remaining->booking_type;
        } else {
            $room->status           = 0;
            $room->ref_occupancy_id = 0;
        }
        $room->save();
    }

    // ประวัติการย้ายห้องของ "ผู้เช่าปัจจุบัน" ในห้องนี้เท่านั้น (แท็บผู้เช่า หน้า view ห้อง)
    // ไล่ chain ย้อนกลับจาก occupancy ปัจจุบันของห้อง ทีละก้าว จนไม่พบการย้ายที่ปลายทาง = ห้องที่กำลังไล่:
    //   (A) re-point (รายวัน / ยังไม่ทำสัญญา) — occupancy เดิมถูกย้ายตามไปห้องใหม่ → match ด้วย ref_occupancy_id เดิม
    //   (B) ย้ายออก-เข้าพักใหม่ (รายเดือน + มีสัญญา) — ห้องใหม่ได้ occupancy ใหม่ (คนละ id กับที่บันทึกในประวัติ)
    //       → match ด้วยห้องปลายทาง + ผู้เช่าคนเดียวกัน + เวลาย้ายตรงกับ check_in_at ของ occupancy ใหม่
    //       (สองอย่างนี้ถูกบันทึกใน request เดียวกันตอน change_room)
    private function currentTenantMoveHistories($room)
    {
        $occupancy_id = (int) optional($room)->ref_occupancy_id;
        if(!$room || !$occupancy_id){
            return collect();
        }

        // ผู้เช่าที่พักอยู่ตอนนี้ (ใช้ยืนยันว่าประวัติก้อนก่อนหน้าเป็นคนเดียวกัน — flow B copy ผู้เช่าเดิมมาห้องใหม่)
        $renter_ids = RoomForRents::where('ref_occupancy_id', $occupancy_id)
                                    ->pluck('ref_renter_id')
                                    ->filter()
                                    ->unique();

        $histories   = collect();
        $cursor_occ  = $occupancy_id;
        $cursor_room = (int) $room->id;
        $visited     = [];

        while($cursor_occ && count($visited) < 20){
            $key = $cursor_occ.'-'.$cursor_room;
            if(isset($visited[$key])){
                break; // กัน loop ถ้าข้อมูลย้ายวนกลับห้องเดิม
            }
            $visited[$key] = true;

            // (A) occupancy เดิมถูกย้ายมาที่ห้องนี้
            $row = RoomMoveHistorie::where('ref_occupancy_id', $cursor_occ)
                                    ->where('new_room_id', $cursor_room)
                                    ->orderBy('id', 'desc')
                                    ->first();

            // (B) occupancy ปัจจุบันถูกสร้างใหม่ตอนย้ายเข้า → โยงด้วยห้องปลายทาง + เวลา + ผู้เช่า
            if(!$row){
                $occupancy = Occupancy::find($cursor_occ);
                $moved_in_at = optional($occupancy)->check_in_at;
                if($moved_in_at){
                    $moved_in_at = Carbon::parse($moved_in_at);
                    $row = RoomMoveHistorie::where('new_room_id', $cursor_room)
                                            ->where('ref_occupancy_id', '!=', $cursor_occ)
                                            ->whereBetween('moved_at', [
                                                $moved_in_at->copy()->subMinutes(10),
                                                $moved_in_at->copy()->addMinutes(10),
                                            ])
                                            ->orderBy('id', 'desc')
                                            ->get()
                                            ->first(function($historie) use ($renter_ids){
                                                if($renter_ids->isEmpty()){
                                                    return true;
                                                }
                                                $previous_renters = RoomForRents::where('ref_occupancy_id', $historie->ref_occupancy_id)
                                                                                ->pluck('ref_renter_id');
                                                return $renter_ids->intersect($previous_renters)->isNotEmpty();
                                            });
                }
            }

            if(!$row){
                break;
            }

            $histories->push($row);
            $cursor_occ  = (int) $row->ref_occupancy_id;
            $cursor_room = (int) $row->old_room_id;
        }

        return $histories->sortByDesc('moved_at')->values();
    }

    public function room_summary()
    {
        // รวมข้อมูลสรุปการ์ด + จำนวนห้อง check-in วันนี้/ใกล้หมดสัญญา สำหรับรีเฟรชอัตโนมัติทุก 10 วินาที
        // เดิมเรียก $this->summary() ทั้งก้อน (โหลดใบเสร็จ/บิลทั้งสาขาหลายรอบ + overdue_rooms) ทุก 10 วินาที
        // แต่หน้าผังห้องใช้แค่ all_booking_room / vacant_room / percent → คิดเฉพาะค่าที่ใช้ ด้วย query เดียวกับ summary()
        return array_merge($this->roomSummaryCounts(session("branch_id")), $this->roomAlertCounts());
    }

    // ตัวเลขห้อง (logic เดียวกับ Controller::summary() ทุกตัว) สำหรับ room_summary
    private function roomSummaryCounts($branch_id)
    {
        $inBranch = function ($query) use ($branch_id) {
            $query->where('ref_branch_id', $branch_id);
        };

        $all_booking_rented = Room::whereHas('floor.building', $inBranch)->where('rooms.status', 2)->count();
        $all_booking_room = Room::whereHas('floor.building', $inBranch)->where('rooms.status', 1)->count();
        $all_room = Room::join('floors', 'rooms.ref_floor_id', '=', 'floors.id')
                            ->join('buildings', 'floors.ref_building_id', '=', 'buildings.id')
                            ->where('buildings.ref_branch_id', $branch_id)->count();
        $vacant_room = Room::whereHas('floor.building', $inBranch)->where('status', 0)->count();

        $percent = 0; // อัตราเข้าพัก
        if ($all_room > 0) {
            $percent = number_format((100/$all_room)*$all_booking_rented, 2);
        }

        return [
            'percent' => $percent,
            'all_booking_rented' => $all_booking_rented,
            'all_room' => $all_room,
            'all_booking_room' => $all_booking_room,
            'vacant_room' => $vacant_room,
        ];
    }

    // ห้องรอเช็คอิน = การจอง (occupancy status=1) ที่ถึงวันเข้าพักวันนี้ หรือเลยวันเข้าพักมาแล้ว แต่ยังไม่เช็คอิน (เฉพาะสาขาที่เลือก)
    // ใช้ร่วมกันระหว่าง popup รายการ (get_today_check_in) กับตัวเลขบนแถบแจ้งเตือน (roomAlertCounts) ให้ตรงกันเสมอ
    private function todayCheckInQuery($branch_id)
    {
        return Occupancy::where('status', 1)
                    ->whereHas('room.floor.building', function ($query) use ($branch_id) {
                        $query->where('ref_branch_id', $branch_id);
                    })
                    ->whereHas('room_for_rent', function ($query) {
                        $query->whereDate('start_stay_date', '<=', today());
                    });
    }
    // จำนวนห้องรอเช็คอินวันนี้ + ห้องใกล้หมดสัญญา (ใช้ร่วมกันระหว่างหน้าผังห้องตอนโหลด และ endpoint summary)
    private function roomAlertCounts()
    {
        $branch_id = session("branch_id");
        return [
            'today_check_in' => $this->todayCheckInQuery($branch_id)->count(),
            // จำนวนห้องใกล้หมดสัญญา (เหลือ <= 60 วัน หรือหมดแล้ว) ใช้ logic เดียวกับ popup ห้องใกล้หมดสัญญา (เฉพาะสาขาที่เลือก)
            'expires_count' => Room::where('status', 2)
                                    ->whereHas('floor.building', function ($query) use ($branch_id) {
                                        $query->where('ref_branch_id', $branch_id);
                                    })
                                    ->with('contract')->get()
                                    ->filter(function ($room) {
                                        if (!optional($room->contract)->contract_end_date) return false;
                                        $daysLeft = \Carbon\Carbon::today()->diffInDays(\Carbon\Carbon::parse($room->contract->contract_end_date), false);
                                        return $daysLeft <= 60;
                                    })->count(),
        ];
    }
    public function get_districts($id)
    {
        return $district = District::where('province_id', $id)->get();
    }
    public function get_subdistricts($id)
    {
        return Subdistrict::where('district_id', $id)->get();
    }
    public function get_zipcode($id)
    {
        return Subdistrict::find($id)->zip_code;
    }

    // ดึงข้อมูลผู้เช่าเดิมจากเลขบัตร (ฟอร์มจอง/walk-in/เข้าพัก — partial room.partials.renter-lookup)
    //   ค้นทุกสาขา เพราะเช็คเลขบัตรซ้ำ/บัญชีดำตอนบันทึกก็ค้นทุกสาขา (Renter::where('id_card_number') ไม่กรองสาขา)
    //   status: current = เช่า/จองอยู่ (rfr.ref_occupancy_id = room.ref_occupancy_id), past = เคยเช่า, none = มีข้อมูลแต่ไม่มีประวัติห้อง
    public function renter_lookup(Request $request)
    {
        $id_card = trim((string) $request->id_card_number);
        if ($id_card === '') {
            return response()->json(['found' => false]);
        }

        $renters = Renter::where('id_card_number', $id_card)->orderBy('id', 'DESC')->get();
        if ($renters->isEmpty()) {
            return response()->json(['found' => false]);
        }
        $renter = $renters->first(); // ข้อมูลล่าสุด
        $ids = $renters->pluck('id');

        $blacklisted = $renters->firstWhere('blacklist_status', 1);

        $rentQuery = fn () => DB::table('room_for_rents as rfr')
            ->join('rooms', 'rooms.id', '=', 'rfr.ref_room_id')
            ->leftJoin('branchs', 'branchs.id', '=', 'rfr.ref_branch_id')
            ->whereIn('rfr.ref_renter_id', $ids)
            ->select('rooms.name as room', 'branchs.name as branch', 'rfr.start_stay_date', 'rfr.end_stay_date', 'rfr.updated_at');

        $current = $rentQuery()->where('rfr.status', 1)->whereColumn('rooms.ref_occupancy_id', 'rfr.ref_occupancy_id')
                        ->orderBy('rfr.id', 'DESC')->first();
        $last = $current ? null : $rentQuery()->orderBy('rfr.id', 'DESC')->first();
        $rent = $current ?: $last;

        $sub = $renter->ref_subdistrict_id ? Subdistrict::find($renter->ref_subdistrict_id) : null;
        $dis = $renter->ref_district_id ? District::find($renter->ref_district_id) : null;
        $pro = $renter->ref_province_id ? Province::find($renter->ref_province_id) : null;

        return response()->json([
            'found'  => true,
            'renter' => [
                'prefix'         => $renter->prefix,
                'name'           => $renter->name,
                'surname'        => $renter->surname,
                'phone'          => $renter->phone,
                'id_card_number' => $renter->id_card_number,
                'address'        => $renter->address,
                'birthdate'      => $renter->birthdate ? date('d/m/Y', strtotime($renter->birthdate)) : '',
                'zipcode'        => $renter->zipcode ?: ($sub->zip_code ?? ''),
                'subdistrict_id' => $sub->id ?? null,  'subdistrict' => $sub->name_in_thai ?? '',
                'district_id'    => $dis->id ?? null,  'district'    => $dis->name_in_thai ?? '',
                'province_id'    => $pro->id ?? null,  'province'    => $pro->name_in_thai ?? '',
            ],
            'status' => $current ? 'current' : ($last ? 'past' : 'none'),
            'room'   => $rent->room ?? null,
            'branch' => $rent->branch ?? null,
            'date'   => $rent ? date('d/m/Y', strtotime($current ? ($rent->start_stay_date ?: $rent->updated_at) : ($rent->end_stay_date ?: $rent->updated_at))) : null,
            'times'  => $renters->count(),
            'blacklist' => $blacklisted ? [
                'detail' => (string) $blacklisted->blacklist_detail,
                'date'   => $blacklisted->blacklist_date ? date('d/m/Y', strtotime($blacklisted->blacklist_date)) : null,
            ] : null,
        ]);
    }

    // ค้นหาที่อยู่แบบพิมพ์แล้วเลือก (ช่อง ตำบล/อำเภอ/จังหวัด/รหัสไปรษณีย์ ทุกฟอร์ม — script กลาง layout/inc_js "address-autocomplete")
    //   field = ช่องที่กำลังพิมพ์ (subdistrict|district|province|zipcode), q = คำค้น
    //   คืนชุด ตำบล+อำเภอ+จังหวัด+รหัสไปรษณีย์ (ขึ้นต้นด้วยคำค้นมาก่อน แล้วค่อยที่มีคำค้นอยู่ตรงกลาง)
    public function address_search(Request $request)
    {
        $q = trim((string) $request->q);
        if ($q === '') {
            return response()->json([]);
        }
        $columns = [
            'subdistrict' => 's.name_in_thai',
            'district'    => 'd.name_in_thai',
            'province'    => 'p.name_in_thai',
            'zipcode'     => 's.zip_code',
        ];
        $col = $columns[$request->field] ?? 's.name_in_thai';
        $like = str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $q);

        $rows = DB::table('subdistricts as s')
            ->join('districts as d', 'd.id', '=', 's.district_id')
            ->join('provinces as p', 'p.id', '=', 'd.province_id')
            ->where($col, 'LIKE', '%'.$like.'%')
            ->orderByRaw("CASE WHEN $col LIKE ? THEN 0 ELSE 1 END", [$like.'%'])
            ->orderBy($col)
            ->orderBy('p.name_in_thai')
            ->orderBy('d.name_in_thai')
            ->orderBy('s.name_in_thai')
            ->limit(20)
            ->get([
                's.id as subdistrict_id', 's.name_in_thai as subdistrict',
                'd.id as district_id',    'd.name_in_thai as district',
                'p.id as province_id',    'p.name_in_thai as province',
                's.zip_code as zipcode',
            ]);

        return response()->json($rows);
    }
    public function get_floors($id)
    {
        if($id == "all"){
            return Floor::get();
        }
        return Floor::where('ref_building_id', $id)->get();
    }
    public function selected(Request $request)
    {
        // return $request;
        if(empty($request->all())){
            return view('room/selected');
        }
        // return 123;
        $data['structure'] = $request;
        // $structure = [
        //     "buildings" => [
        //         1 => [2 => [12, 13, 14]],
        //         2 => [4 => [17, 133]],
        //     ]
        // ];
        // ดึงข้อมูลชื่อจาก DB ทีละชุด
        // {
            // "buildings":{
            //                 "1":{
            //                         "1":[
            //                             "1","2","3","4"
            //                             ]
            //                     }
            //                 }
            //             }
        if(@$request['buildings']){
            $data['buildings'] = Building::whereIn('id', array_keys($request['buildings']))->pluck('name', 'id');
            $data['class'] = 'col-sm-6';
        }else{
            $roomIds = $request['rooms'];
            $rooms = Room::with('floor')->whereIn('id', $roomIds)->get();
            if(count($rooms) == 0){
                return view('room/selected');
            }
            $structure = [];
            foreach ($rooms as $ro) {
                $buildingId = $ro->floor->ref_building_id;
                $floorId    = $ro->floor->id;
                $roomId     = $ro->id;

                $structure[$buildingId][$floorId][] = $roomId;
                $buildings[$buildingId] = $ro->floor->building->name;
            }
            $data['structure']['buildings'] = $structure;

            $data['buildings'] = $buildings;
            $data['class'] = 'col-sm-4';
        }

            $data['floors'] = Floor::whereHas('building', function ($query) {
                                    $query->where('ref_branch_id', session("branch_id"));
                                })->pluck('name', 'id');
            $data['rooms'] = Room::whereHas('floor.building', fn($q) =>
                                                                    $q->where('ref_branch_id', session("branch_id"))
                                                                )
                                                                ->get(['id', 'name', 'rent_room_day'])
                                                                ->keyBy('id')
                                                                ->map(fn($r) => [
                                                                    'name' => $r->name,
                                                                    'rent_room_day' => $r->rent_room_day
                                                                ]);
            // $data['rooms_name'] = Room::whereHas('floor.building', function ($query) {
            //                         $query->where('ref_branch_id', session("branch_id"));
            //                     })->pluck('rent_room_day', 'id');
        // return $data;
        return view('room/selected', $data);
        
        // return view('room/selected', $data);
    }
    // เข้าพักทันทีโดยไม่ต้องจอง รายเดือน
    /**
     * แบ่งจ่ายตอนเข้าพัก walk-in (รายเดือน/รายวัน) — บิลถูกสร้างแล้ว แต่ชำระเพียงบางส่วน
     * แถวแบ่งจ่ายมาจาก partials/split-pay-box ผ่าน request split_list[title|price|discount|from_invoice|bill][]
     *   bill = 'rent' / 'deposit' (แถวที่เลือกจาก popup ใบแจ้งหนี้) หรือว่าง (แถวที่เพิ่มเอง / ยอดคงเหลือ)
     * $bills = ['rent' => [RentBill, ...], 'deposit' => [RentBill, ...]] — ลำดับการตัดยอดแถวที่ไม่ระบุบิล: ค่าเช่าก่อน แล้วเงินประกัน
     * สร้างใบเสร็จ (payment_format 2) แยกตามบิล + รายรับ ; บิลที่ตัดยอดครบ → status 5 ไม่ครบ → $open_status
     * คืน [receipt_id, ...]
     */
    private function splitPayWalkInBills(Request $request, array $bills, array $opt = [])
    {
        $open_status = $opt['open_status'] ?? 7;
        $initial_rent = $opt['initial_rent'] ?? false;
        $renter_id = $opt['renter_id'] ?? null;

        // บิลเรียงตามลำดับตัดยอด + ยอดคงเหลือของแต่ละบิล
        $order = [];
        foreach (['rent', 'deposit'] as $kind) {
            foreach ($bills[$kind] ?? [] as $b) {
                if ($b) { $b->refresh(); $order[] = ['kind' => $kind, 'bill' => $b, 'left' => (float) $b->balance_amount, 'rows' => []]; }
            }
        }
        if (!count($order)) return [];

        $list = $request->split_list ?? [];
        $unassigned = [];
        foreach ($list['title'] ?? [] as $i => $title) {
            $row = [
                'title' => $title,
                'price' => (float) ($list['price'][$i] ?? 0),
                'discount' => (int) ($list['discount'][$i] ?? 0),
                'from_invoice' => (int) ($list['from_invoice'][$i] ?? 0),
                'bill' => $list['bill'][$i] ?? '',
            ];
            $target = null;
            foreach ($order as $k => $o) { if ($row['bill'] !== '' && $o['kind'] === $row['bill']) { $target = $k; break; } }
            if ($target === null) { $unassigned[] = $row; continue; }
            $order[$target]['rows'][] = $row;
            if ($row['discount'] == 0) $order[$target]['left'] -= $row['price'];
            elseif ($row['from_invoice'] == 1) $order[$target]['left'] += $row['price'];
        }
        // แถวที่ไม่ระบุบิล: ส่วนลดเพิ่มเองไปบิลแรกที่มีแถว ; รายการ → ตัดยอดบิลตามลำดับ (แยกแถวได้ถ้าเกินยอดบิล)
        foreach ($unassigned as $row) {
            if ($row['discount'] == 1) continue;
            $amount = $row['price'];
            foreach ($order as $k => $o) {
                if ($amount <= 0) break;
                $take = min($amount, max($order[$k]['left'], 0));
                if ($take <= 0) continue;
                $order[$k]['rows'][] = ['title' => $row['title'], 'price' => $take, 'discount' => 0, 'from_invoice' => 0];
                $order[$k]['left'] -= $take;
                $amount -= $take;
            }
            if ($amount > 0) { // เกินยอดค้างทุกบิล — ใส่บิลสุดท้าย (หน้าฟอร์มกันไว้แล้ว)
                $order[count($order) - 1]['rows'][] = ['title' => $row['title'], 'price' => $amount, 'discount' => 0, 'from_invoice' => 0];
            }
        }
        foreach ($unassigned as $row) {
            if ($row['discount'] != 1) continue;
            foreach ($order as $k => $o) { if (count($o['rows'])) { $order[$k]['rows'][] = $row; break; } }
        }

        // วันที่ / สลิป (ย้ายไฟล์ครั้งเดียว ใช้ชื่อเดียวกันทุกใบเสร็จ)
        $date_in = $request->payment_channel == 2 ? ($request->payment_date2 ?: $request->payment_date) : $request->payment_date;
        try { $payment_date = Carbon::createFromFormat('d/m/Y', trim((string) $date_in))->format('Y-m-d'); }
        catch (\Exception $e) { $payment_date = date('Y-m-d'); }
        $image_name = '';
        if (in_array((int) $request->payment_channel, [2, 3, 4, 5, 6]) && $request->hasFile('evidence_of_money_transfer')) { // 4-6 = Agoda / Expedia / Airbnb
            $file = $request->file('evidence_of_money_transfer');
            $image_name = time().rand(10, 99).'.'.$file->getClientOriginalExtension();
            $file->move(public_path('upload/receipt/'), $image_name);
        }

        $receipt_ids = [];
        foreach ($order as $o) {
            if (!count($o['rows'])) continue;
            $bill = $o['bill'];
            $receipt = new Receipt;
            $receipt->ref_occupancy_id = $bill->ref_occupancy_id;
            $receipt->receipt_number = $this->generateReceiptCode();
            $receipt->ref_room_id = $bill->ref_room_id;
            $receipt->ref_rent_bill_id = $bill->id;
            $receipt->ref_contract_id = $bill->ref_contract_id;
            $receipt->ref_renter_id = $renter_id ?: optional($bill->room_for_rent)->ref_renter_id;
            $receipt->payment_format = 2;
            $receipt->payment_channel = $request->payment_channel;
            $receipt->ref_bank_id = $request->ref_bank_id;
            $receipt->payment_date = $payment_date;
            $receipt->amount = 0;
            $receipt->ref_type_id = $o['kind'] === 'deposit' ? 2 : 1;
            $receipt->ref_status_id = 5;
            if ($o['kind'] === 'rent' && $initial_rent) $receipt->initial_bill = 1;
            $receipt->evidence_of_money_transfer = $image_name;
            $receipt->ref_user_id = Auth::id();
            $receipt->remark = $request->payment_remark ?? ($request->remark_payment ?? '');
            $receipt->save();

            foreach ($o['rows'] as $row) {
                $pl = new PaymentList;
                $pl->title = $row['title'];
                $pl->price = $row['price'];
                $pl->discount = $row['discount'];
                if ($row['from_invoice'] == 1 && $row['discount'] == 1) { // ส่วนลดจากใบแจ้งหนี้ → แถวติดลบ (หักจากยอดตัดค้าง)
                    $pl->discount = 0;
                    $pl->price = 0 - abs((float) $row['price']);
                }
                $pl->ref_payment_id = $receipt->id;
                $pl->document_type = 2;
                if ($row['title'] && str_contains($row['title'], 'ค่าปรับ')) $pl->fine = 1;
                $pl->save();
            }
            $receipt->load('payment_list');
            $receipt->amount = $receipt->total_amount;
            $receipt->save();

            $bill->unsetRelation('receipt');
            $bill->ref_status_id = $bill->balance_amount <= 0.009 ? 5 : $open_status;
            $bill->total = $bill->total_amount;
            $bill->payment_channel = $request->payment_channel;
            $bill->save();

            $expenses = new IncomeExpenses;
            $expenses->type = 1;
            $expenses->label = $o['kind'] === 'deposit' ? 'ใบเสร็จค่าประกันห้อง' : 'ใบเสร็จค่าเช่าห้อง';
            $expenses->amount = 0;
            $expenses->date = Carbon::now();
            $expenses->ref_room_id = $bill->ref_room_id;
            $expenses->ref_category_id = 0;
            $expenses->name = optional($receipt->renter)->fullName();
            $expenses->address = optional($receipt->renter)->fullThaiAddress();
            $expenses->id_card_number = optional($receipt->renter)->id_card_number;
            $expenses->branch = 0;
            $expenses->phone = optional($receipt->renter)->phone;
            $expenses->remark = $receipt->remark;
            $expenses->ref_user_id = Auth::id();
            $expenses->ref_receipt_id = $receipt->id;
            $expenses->ref_branch_id = session('branch_id');
            $expenses->save();

            $receipt_ids[] = $receipt->id;
        }
        // บิลที่ไม่ได้ชำระรอบนี้ → ค้างชำระ
        foreach ($order as $o) {
            if (count($o['rows'])) continue;
            $o['bill']->ref_status_id = $o['bill']->balance_amount <= 0.009 ? 5 : $open_status;
            $o['bill']->save();
        }
        return $receipt_ids;
    }

    public function insert_walk_in(Request $request)
    {
        // ลูกค้าบริษัทไม่บังคับเลขบัตร → ค่าว่างเก็บเป็น '' (renters/contracts.id_card_number เป็น NOT NULL)
        $request->merge(['id_card_number' => $request->id_card_number ?? '']);
        // ตรวจ "ขั้นชำระเงิน" ก่อนเขียนข้อมูลใด ๆ — insert_contract ด้านล่าง commit เอง ถ้าไปล้มตอน insert_receipt (สิทธิ์ 403 / สลิปไม่ผ่าน 422)
        //   จะค้าง occupancy status 1 + สัญญา + บิล แต่ไม่มีใบเสร็จ → ไปโผล่แท็บ "การจอง" ของห้อง (เคส A107 occupancy 34 วันที่ 02/12/2026)
        if ((int) $request->split_pay !== 1) {
            \App\Support\Perm::authorizeReceipt(2); // ชำระค่าประกัน (รายเดือน)
            \App\Support\Perm::authorizeReceipt(1); // ชำระค่าเช่าแรกเข้า (รายเดือน)
        }
        if ($request->hasFile('evidence_of_money_transfer')) {
            $request->validate([
                'evidence_of_money_transfer' => 'image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            ], [
                'evidence_of_money_transfer.image' => 'ไฟล์ที่เลือกต้องเป็นรูปภาพเท่านั้น',
                'evidence_of_money_transfer.mimes' => 'รูปภาพต้องเป็นไฟล์ประเภท: jpeg, png, jpg, gif หรือ webp',
                'evidence_of_money_transfer.max' => 'ขนาดไฟล์รูปภาพต้องไม่เกิน 2MB',
            ]);
        }
        // return 123456;
        $booking_date = Carbon::createFromFormat('d/m/Y', $request->contract_date)->format('Y-m-d');
        $date_stay = Carbon::createFromFormat('d/m/Y', $request->contract_date)->format('Y-m-d');
        $payment_received_date = Carbon::createFromFormat('d/m/Y', $request->contract_date)->format('Y-m-d');
        // return $request;
        // ===== walk-in = ทั้งหมดหรือไม่มีเลย =====
        //   insert_contract / insert_receipt ต่าง DB::commit() เอง (ลดระดับ transaction ทีละ 1) — เดิม insert_contract commit ปิด transaction ระดับไฟล์
        //   ไปก่อนขั้นชำระเงิน ถ้าชำระล้มจะค้าง occupancy status 1 + สัญญา + บิล ไม่มีใบเสร็จ (เคส A107 occupancy 34)
        //   เปิด transaction ซ้อนอีกชั้น → commit ข้างในเหลือแค่ปลด savepoint ; ล้มที่ไหน rollBack(0) ย้อนทั้งหมด ; สำเร็จค่อย commit จริงที่ walkInFinish()
        DB::beginTransaction();
        try{
            // return 123;
            $blacklist_message = $this->blacklist_message($request->id_card_number, 'เข้าพัก');
            if ($blacklist_message) {
                $this->walkInAbort();
                return response()->json([
                    'status' => false,
                    'message' => $blacklist_message
                ]);
            }

            $occupancy = new Occupancy;
            $occupancy->ref_room_id  =  $request->room_id;
            $occupancy->booking_type  =  2;
            $occupancy->status  =  1; // 1 = ทำสัญญาแล้ว รอชำระเงิน+เช็คอิน (ขั้นชำระเงินจะเปลี่ยนเป็น 2)
            $occupancy->save();

            $room = Room::find($request->room_id);

            $renter = new Renter;
            $renter->ref_branch_id  =  session("branch_id");
            $renter->prefix  =  $request->prefix;
            $renter->name  =  $request->name;
            $renter->surname  =  $request->surname;
            $renter->phone  =  $request->phone;
            $renter->id_card_number  =  $request->id_card_number;
            $renter->address  =  $request->address;
            $renter->ref_subdistrict_id  =  $request->ref_subdistrict_id;
            $renter->ref_district_id  =  $request->ref_district_id;
            $renter->ref_province_id  =  $request->ref_province_id;
            $renter->zipcode  =  $request->zipcode;
            $renter->birthdate  =  $this->parseBirthdate($request);
            $renter->booking_date  =  $booking_date;
            $renter->booking_channel  =  'จองโดยตรงกับที่พัก';
            $renter->id_card_image  =  $this->storeIdCardImage($request);
            $renter->save();
                    
                    // return $request->room[$r_n->id]['start_stay_date'];
                            $start_stay_date = Carbon::createFromFormat('d/m/Y', $request->contract_date)->format('Y-m-d');
                            $end_stay_date = Carbon::createFromFormat('d/m/Y', $request->contract_end_date)->format('Y-m-d');
                            // $advance_notice_date = Carbon::createFromFormat('d/m/Y', $request->room[$r_n->id]['advance_notice_date'])->format('Y-m-d');

                            $r_f_r = new RoomForRents;
                            // $r_f_r->date_stay  =  $date_stay;
                            $r_f_r->ref_occupancy_id  =  $occupancy->id;
                            $r_f_r->start_stay_date  =  $start_stay_date;
                            $r_f_r->end_stay_date  =  $end_stay_date;
                            $r_f_r->period  =  $request->period;
                            // $r_f_r->advance_notice_date  =  $advance_notice_date;
                            $r_f_r->ref_room_id  =  $request->room_id;
                            $r_f_r->ref_floor_id  =  $room->ref_floor_id;
                            $r_f_r->ref_building_id  =  $room->floor->ref_building_id;
                            $r_f_r->ref_branch_id  =  session("branch_id");
                            $r_f_r->ref_renter_id  =  $renter->id;
                            $r_f_r->ref_user_id  =  Auth::id();
                            $r_f_r->deposit  =  0;
                            $r_f_r->payment_method  =  1;
                            $r_f_r->payment_received_date  =  $payment_received_date;

                            $r_f_r->status  =  1;

                            $r_f_r->save();
                
                    // $update_room = Room::find($r_n->id);
                    $room->status  =  1;
                    $room->booking_type  =  2; // เข้าพักรายเดือน (ให้ตรงกับ flow การจอง)
                    $room->ref_occupancy_id  =  $occupancy->id;
                    $room->save();
                            
            // $merged = array_merge($insert, $request);
            $request->merge([
                'occupancy_id' => $occupancy->id,
                'check_in' => 1,
                'ref_room_id' => $request->room_id,
                'ref_renter_id' => $renter->id
            ]);
            // return "iohihu";
            // $this->day_insert_check_in($request, $occupancy->id);
            $contract_response = $this->insert_contract($request);
            $contract_data = $contract_response instanceof \Illuminate\Http\JsonResponse
                ? $contract_response->getData(true)
                : null;

            // ทำสัญญาไม่สำเร็จ → ไม่ส่งต่อไปขั้นตอนชำระเงิน
            if (empty($contract_data['success'])) {
                $this->walkInAbort();
                // insert_contract ตอบ 422 พร้อมเหตุผล (เช่น วันที่ทับการจองเดิม) → ส่งต่อให้ฟอร์มแสดง
                if ($contract_response instanceof \Illuminate\Http\JsonResponse && $contract_response->getStatusCode() === 422) {
                    return $contract_response;
                }
                return response()->json([
                    'message' => 'ไม่สามารถทำสัญญาเข้าพักได้ กรุณาลองใหม่อีกครั้ง'
                ]);
            }

            // ===== walk-in form เดียวจบ: ชำระเงิน + เช็คอิน ต่อทันที (reuse insert_receipt เหมือน flow การจอง) =====
            $deposit_bill = RentBill::where('ref_occupancy_id', $occupancy->id)->where('ref_type_id', 2)->latest('id')->first(); // บิลค่าประกัน
            $rent_bill    = RentBill::where('ref_occupancy_id', $occupancy->id)->where('ref_type_id', 1)->latest('id')->first(); // บิลค่าเช่าห้อง
            $contract     = Contract::where('ref_occupancy_id', $occupancy->id)->latest('id')->first();

            // ===== แบ่งจ่าย (split_pay = 1): เช็คอินเลย แต่ออกใบเสร็จเฉพาะยอดที่ชำระ — ส่วนที่เหลือชำระต่อที่แท็บสัญญาเช่า =====
            if ((int) $request->split_pay === 1) {
                $room->status = 2;
                $room->save();
                $occupancy->status = 2;
                $occupancy->check_in_date = date('Y-m-d');
                $occupancy->check_in_at = date('Y-m-d H:i:s');
                $occupancy->save();

                $this->splitPayWalkInBills($request, ['rent' => [$rent_bill], 'deposit' => [$deposit_bill]], [
                    'initial_rent' => true,
                    'renter_id' => $renter->id,
                    'open_status' => 7,
                ]);
                $rent_bill->refresh();
                if ((int) $rent_bill->ref_status_id === 5) {
                    (new BillController())->createMonthlyRentBill($rent_bill->id); // บิลแรกเข้าครบแล้ว → บิลเดือนถัดไป (เหมือนชำระเต็ม)
                }
                $this->walkInFinish();
                return response()->json(['occupancy_id' => $occupancy->id, 'success' => true]);
            }

            $rent_items    = PaymentList::where('ref_payment_id', $rent_bill->id)->where('document_type', 1)->get();

            $deposit_items = PaymentList::where('ref_payment_id', $deposit_bill->id)->where('document_type', 1)->get();

            $request->merge([
                'ref_occupancy_id'  => $occupancy->id,
                'ref_room_id'       => $request->room_id,
                'ref_rent_bill_id'  => $deposit_bill->id, // บิลค่าประกัน (type 2)
                'ref_contract_id'   => $contract->id,
                'ref_renter_id'     => $renter->id,
                'ref_type_id'       => 2,
                'payment_format'    => 2,
                'amount'            => $deposit_bill->total_amount,
                'payment_list'      => [
                    'title' => $deposit_items->pluck('title')->toArray(),
                    'price' => $deposit_items->pluck('price')->toArray(),
                ],
                'old_rent_payment_list' => [ // ส่งมาเพื่อให้ insert_receipt ชำระค่าเช่า + เช็คอินด้วย
                    'title'    => $rent_items->pluck('title')->toArray(),
                    'price'    => $rent_items->pluck('price')->toArray(),
                    'discount' => $rent_items->pluck('discount')->toArray(),
                ],
            ]);
            // payment_channel / ref_bank_id / payment_date / payment_date2 / evidence_of_money_transfer มาจากฟอร์ม walk-in
            $paid = $this->insert_receipt($request); // สร้างใบเสร็จ + มาร์คบิลชำระแล้ว + ตั้งห้อง/occupancy = เข้าพัก (status 2)

            if ($paid !== true) {
                $this->walkInAbort(); // ย้อนทั้งหมด (สัญญา/บิล/ผู้เช่า/ห้อง) — ไม่เหลือรายการค้างในแท็บการจอง
                return response()->json([
                    'message' => 'ชำระเงินไม่สำเร็จ ระบบยังไม่ได้บันทึกการเข้าพัก กรุณาลองใหม่อีกครั้ง'
                ]);
            }

            $this->walkInFinish();
            return response()->json([
                'occupancy_id' => $occupancy->id,
                'success' => true,
            ]);
        } catch (\Throwable $err) {
            // ทุก error (DB / สิทธิ์ 403 / validate 422 / อื่น ๆ) → ย้อนทั้งหมด
            $this->walkInAbort();
            if ($err instanceof \Illuminate\Database\QueryException) {
                // ไฟล์นี้ไม่ได้ use QueryException → catch (QueryException) เดิมไม่เคยจับได้จริง จึงใช้ชื่อเต็ม
                report($err);
                return response()->json(['message' => 'บันทึกไม่สำเร็จ ระบบยังไม่ได้บันทึกการเข้าพัก กรุณาลองใหม่อีกครั้ง']);
            }
            throw $err; // ให้ Laravel ตอบ 403/422/500 ตามเดิม (ข้อมูลไม่ค้างแล้ว)
        }
        //
    }

    // walk-in ล้ม → ย้อนทุกระดับ (รวม transaction ระดับไฟล์ — request นี้ยังไม่มีอะไรต้องเก็บ)
    //   ไม่เปิด transaction ใหม่ต่อ: ให้จบที่ระดับ 0 เหมือนเดิม (session/log ที่เขียนหลังจากนี้จะได้ไม่ค้างใน transaction ที่ไม่มีใคร commit)
    private function walkInAbort(): void
    {
        if (DB::transactionLevel() > 0) {
            DB::rollBack(0);
        }
    }

    // walk-in สำเร็จ → commit จริงทุกระดับที่ค้าง (commit ภายใน insert_contract/insert_receipt เหลือแค่ปลด savepoint
    //   และการโหลด BillController ครั้งแรกเปิด transaction ระดับไฟล์เพิ่มอีกชั้น) — จบที่ระดับ 0 เหมือนพฤติกรรมเดิมหลังชำระสำเร็จ
    private function walkInFinish(): void
    {
        while (DB::transactionLevel() > 0) {
            DB::commit();
        }
    }
    // เข้าพักทันทีโดยไม่ต้องจอง รายวัน
    public function day_insert_walk_in(Request $request)
    {
        // ลูกค้าบริษัทไม่บังคับเลขบัตร → ค่าว่างเก็บเป็น '' (renters/contracts.id_card_number เป็น NOT NULL)
        $request->merge(['id_card_number' => $request->id_card_number ?? '']);
        // return $request;
        $booking_date = Carbon::createFromFormat('d/m/Y', $request->booking_date)->format('Y-m-d');
        $payment_received_date = Carbon::createFromFormat('d/m/Y', $request->booking_date)->format('Y-m-d');
        $this->validateEntertain($request); // ค่าเอ็นเตอร์เทน — ตรวจก่อนเขียนข้อมูล
        $entertain_occupancies = []; // room_id => occupancy_id สำหรับผูกค่าเอ็นเตอร์เทน

        try{
            // return 123;
            $blacklist_message = $this->blacklist_message($request->id_card_number, 'เข้าพัก');
            if ($blacklist_message) {
                return response()->json([
                    'status' => false,
                    'message' => $blacklist_message
                ]);
            }

            // ห้องที่เลือกต้องไม่ทับการจองเดิม (วันชนขอบก็ไม่ได้) — ด่านฝั่ง server ซ้ำกับที่ฟอร์มเช็ค
            $overlap_message = $this->reserveOverlapMessage($request);
            if ($overlap_message) {
                return response()->json([
                    'status' => false,
                    'message' => $overlap_message
                ]);
            }

            // เลขบัตรว่าง = ข้ามเช็คซ้ำ ไม่งั้นจะไปเจอผู้เช่าคนอื่นที่เลขบัตรว่างเหมือนกัน
            $renter_check = trim((string) $request->id_card_number) !== '' ? Renter::where('id_card_number', $request->id_card_number)->first() : null;
            if ($renter_check) {
                if ($renter_check->prefix != $request->prefix || $renter_check->name != $request->name || $renter_check->surname != $request->surname) {
                    return response()->json([
                        'status' => false,
                        'message' => 'บุคคลนี้ไม่สามารถ เข้าพัก ได้ เนื่องจาก เลขบัตรประชาชน/Passport* ซ้ำกับผู้ใช้ ปัจจุบัน '.$renter_check->prefix.' '.$renter_check->name.' '.$renter_check->surname
                    ]);
                }
            }

            // แยกชำระ 2 ใบ (จ่ายพร้อมกัน) — ค่าห้องห้องละใบเสร็จ 2 ใบ ใช้ชุดเดียวกับจองรายวัน (dayReserveSplit*)
            //   ใช้ชื่อ split_two ไม่ชนกับ split_pay (= แบ่งจ่าย/ค้างชำระ ของ partials/split-pay-box)
            //   เงินประกัน (ถ้ามี) ยังออกใบเสร็จใบเดียวตามช่องทางใบที่ 1 เหมือนเดิม
            $split_two = (int) $request->split_two === 1 && (int) $request->split_pay !== 1;
            if ($split_two && ($split_message = $this->dayReserveSplitError($request, array_map('intval', (array) $request->room_text_id)))) {
                return response()->json([
                    'status' => false,
                    'message' => $split_message
                ]);
            }
            $split_slips = $split_two ? $this->dayReserveSplitSlips($request) : [];

            $renter = new Renter;
            $renter->ref_branch_id  =  session("branch_id");
            $renter->prefix  =  $request->prefix;
            $renter->name  =  $request->name;
            $renter->surname  =  $request->surname;
            $renter->phone  =  $request->phone;
            $renter->id_card_number  =  $request->id_card_number;
            $renter->address  =  $request->address;
            $renter->ref_subdistrict_id  =  $request->ref_subdistrict_id;
            $renter->ref_district_id  =  $request->ref_district_id;
            $renter->ref_province_id  =  $request->ref_province_id;
            $renter->zipcode  =  $request->zipcode;
            $renter->birthdate  =  $this->parseBirthdate($request);
            $renter->booking_date  =  $booking_date;
            $renter->booking_channel  =  $request->booking_channel;
            $renter->booking_number  =  $request->booking_number; // เลขการจอง (ฟอร์มจองรายวัน)
            $renter->id_card_image  =  $this->storeIdCardImage($request);
            $renter->save();

            $receipt_id = [];
            // แบ่งจ่าย (partials/split-pay-box → split_pay = 1): สร้างบิลค้างชำระ แล้วออกใบเสร็จเฉพาะยอดที่ชำระ (splitPayWalkInBills)
            $is_split = (int) $request->split_pay === 1;
            $split_rent_bills = [];
            $split_deposit_bills = [];

$month = date('m');
$year = date('Y');
$check_last_inv = "INV$year$month";
// ดึงเลขล่าสุดครั้งเดียว
$latestInvoice = RentBill::where('invoice_number', 'LIKE', $check_last_inv.'%')
                                    ->whereRaw('LENGTH(invoice_number) = ?', [strlen($check_last_inv) + 6]) // เฉพาะเลขรูปแบบระบบ INVปปปปดด+6 หลัก (เลขนำเข้าที่สั้นกว่า เช่น INV202612001 ไม่ให้ปนตัวนับ)
                            ->lockForUpdate() // 🔒 สำคัญมาก
                            ->latest('id')
                            ->first();

$sequence = $latestInvoice
    ? (int) substr($latestInvoice->invoice_number, -6)
    : 0;
            // return $request->room_text_id;
            // $room_text_id = explode(',', preg_replace('/\s+/', '', $request->room_text_id));
            $room_all = Room::whereIn('id', $request->room_text_id)->get();
            
            foreach($room_all as $r_n){
                    // return $request->room[$r_n->id]['rent_room_day'];
            // return 456789;
            
                    //////////////////////////////////////////////////////

                    $occupancy = new Occupancy;
                    $occupancy->ref_room_id  =  $r_n->id;
                    $occupancy->booking_type  =  1;
                    $occupancy->status  =  2;
                    $occupancy->save();
                    $entertain_occupancies[$r_n->id] = $occupancy->id;

                    // $occupancy->id = Room::orderBy('ref_occupancy_id', 'DESC')->first()->ref_occupancy_id + 1;

            // return $request->room[$r_n->id]['start_stay_date'];
                    $start_stay_date = Carbon::createFromFormat('d/m/Y', $request->room[$r_n->id]['start_stay_date'])->format('Y-m-d');
                    $end_stay_date = Carbon::createFromFormat('d/m/Y', $request->room[$r_n->id]['end_stay_date'])->format('Y-m-d');
                    // $advance_notice_date = Carbon::createFromFormat('d/m/Y', $request->room[$r_n->id]['advance_notice_date'])->format('Y-m-d');

                    $r_f_r = new RoomForRents;
                    // $r_f_r->date_stay  =  $date_stay;
                    $r_f_r->ref_occupancy_id  =  $occupancy->id;
                    $r_f_r->start_stay_date  =  $start_stay_date;
                    $r_f_r->end_stay_date  =  $end_stay_date;
                    $r_f_r->period  =  $request->room[$r_n->id]['period'];
                    $r_f_r->period_day  =  $request->room[$r_n->id]['period_day'];
                    // $r_f_r->advance_notice_date  =  $advance_notice_date;
                    $r_f_r->ref_room_id  =  $r_n->id;
                    $r_f_r->ref_floor_id  =  $r_n->ref_floor_id;
                    $r_f_r->ref_building_id  =  $r_n->floor->ref_building_id;
                    $r_f_r->ref_branch_id  =  session("branch_id");
                    $r_f_r->ref_renter_id  =  $renter->id;
                    $r_f_r->ref_user_id  =  Auth::id();
                    $r_f_r->deposit  =  0;  // รออออ
                    $r_f_r->payment_method  =  $request->payment_channel;
                    $r_f_r->payment_received_date  =  $payment_received_date;

                    if($r_n->status != 0){ // ถ้าห้องไม่ว่าง (เช็คอินแล้ว) → จองซ้อนได้
                        $r_f_r->status  =  2; // จองซ้อน ยังไม่ถึงวันที่เข้าพัก
                    }

                    $r_f_r->save();
                    
                    $update_room = Room::find($r_n->id);
                    
                    if($r_n->status == 0){ // ถ้าห้องไม่ว่าง
                        $update_room->status  =  1;
                        $update_room->booking_type  =  1;
                        $update_room->ref_occupancy_id  =  $occupancy->id;
                        $update_room->save();
                    }
                    

                    $contract = new Contract;

                    $contract->ref_renter_id  =  $renter->id;
                    $contract->ref_occupancy_id  =  $occupancy->id;
                    // $contract->homeland  =  $request->homeland;
                    $contract->phone  =  $request->phone;
                    $contract->id_card_number  =  $request->id_card_number; 
                    $contract->address  =  $renter->fullThaiAddress();
                    $contract->contract_date  =  $start_stay_date;
                    $contract->period  =  $request->room[$r_n->id]['period_day'];
                    $contract->contract_end_date  =  $end_stay_date;
                    $contract->remark  =  $request->remark ?? '';

                    $contract->ref_room_id  =  $r_n->id;

                    $contract->security_deposit  = 0;
                    
                    $contract->deduction_booking_amount  =  0;
                    $contract->deduction_booking_date  =  null;
                    $contract->receipt_no  =  null;

                    $contract->water_meter_start_living  =  0;
                    $contract->electricity_meter_start_living  =  0;
                    $contract->save();
                    ////////////////////////////////////////////////////////////////////

                    // $prevMonth = (int)date('m') - 1;
                    // $prevYear = (int)date('Y');

                    // if ($prevMonth < 1) {
                    //     $prevMonth = 12;
                    //     $prevYear -= 1;
                    // }

                    // $prevMonth = str_pad($prevMonth, 2, '0', STR_PAD_LEFT);

                    
                    // // $meterPrevious = Meter::where('ref_room_id', $room->id)->where('month', $prevMonth)->where('year', $prevYear)->first();
                    

                    // $prevMonth = str_pad($prevMonth, 2, '0', STR_PAD_LEFT);

                    $cidrr = new CheckInDayRoomRent;
                    $cidrr->ref_occupancy_id  =  $occupancy->id;
                    $cidrr->rent_room_day  =  $request->room[$r_n->id]['rent_room_day'];
                    $cidrr->ref_room_id  =  $r_n->id;
                    $cidrr->save();

                    $rent_room_day = $request->room[$r_n->id]['rent_room_day'];
                    //////////////////////////////////////////////////////

                    $r_b_room = new RentBill;  // สร้างบิลค่าเช่าห้อง
                    $r_b_room->initial_bill  =  1;
                    $r_b_room->ref_occupancy_id  =  $occupancy->id;
                    $r_b_room->ref_room_for_rent_id  =  $r_f_r->id;
                    $r_b_room->month  =  date('m', strtotime($start_stay_date));
                    $r_b_room->year  =  date('Y', strtotime($start_stay_date));
                    $r_b_room->electricity_unit  =  0;
                    $r_b_room->electricity_amount  =  0;
                    $r_b_room->water_unit  =  0;
                    $r_b_room->water_amount  =  0;
                    
$sequence++;

$invoiceCode = 'INV'. $year
                    . str_pad($month, 2, '0', STR_PAD_LEFT)
                    . str_pad($sequence, 6, '0', STR_PAD_LEFT);

                    $r_b_room->invoice_number =  $invoiceCode;
                    $r_b_room->ref_room_id =  $r_n->id;
                    $r_b_room->ref_contract_id =  $contract->id;
                    $r_b_room->ref_status_id =  $is_split ? 7 : 5; // 5 = ชำระแล้ว / แบ่งจ่าย = 7 ค้างชำระ (ตั้งใหม่ตามยอดหลังออกใบเสร็จ)
                    $r_b_room->ref_type_id =  1; // 1 = ค่าเช่าห้อง
                    $r_b_room->ref_user_id =  Auth::id();
                    $r_b_room->save();

                    $pay_list = new PaymentList; // สร้างรายการ ค่าห้อง
                    $pay_list->title  =  "ค่าเช่าห้องรายวัน (Room rate) $update_room->name วันที่ ".$request->room[$r_n->id]['start_stay_date'] .'-'. $request->room[$r_n->id]['end_stay_date'];
                    $pay_list->price  =  $request->room[$r_n->id]['rent_room_day']*$request->room[$r_n->id]['period_day'];
                    $pay_list->ref_payment_id  =  $r_b_room->id;
                    $pay_list->document_type  =  1;
                    $pay_list->save();
                    
                    //////////////////////////////////////////////////////
                    if(@$request->room[$r_n->id]['discounts']){
                        foreach($request->room[$r_n->id]['discounts'] as $discounts){
                            $discounts = $this->perNightDiscount($discounts, $request->room[$r_n->id]['period_day']); // ส่วนลดรายวัน = ส่วนลดต่อคืน × จำนวนคืน
                            $ciddl = new CheckInDayDiscountList;
                            $ciddl->title  =  $discounts['detail'];
                            $ciddl->price  =  $discounts['amount'];
                            $ciddl->ref_check_in_day_room_rent_id  =  $cidrr->id;
                            $ciddl->save();

                            $pay_list = new PaymentList; // สร้างรายการ ค่าห้อง
                            $pay_list->title  =  $discounts['detail'];
                            $pay_list->price  =  $discounts['amount'];
                            $pay_list->ref_payment_id  =  $r_b_room->id;
                            $pay_list->document_type  =  1;
                            $pay_list->discount  =  1;
                            $pay_list->save();

                            // $rent_room_day += $discounts['amount'];

                        }
                    }
                    
                    $update_r_1 = RentBill::find($r_b_room->id);
                    $update_r_1->total = $update_r_1->total_amount;
                    $update_r_1->save();
                    // return 333;

                    if ($is_split) { // แบ่งจ่าย → ยังไม่ออกใบเสร็จค่าเช่า (ออกรวมท้ายฟังก์ชัน)
                        $split_rent_bills[] = $update_r_1;
                        continue;
                    }

                    if ($split_two) { // แยกชำระ 2 ใบ → ใบเสร็จค่าห้อง 2 ใบ (แต่ละใบช่องทาง/บัญชี/สลิปของตัวเอง)
                        $split_ids = $this->dayReserveSplitReceipts($request, $update_r_1,
                            "ค่าเช่าห้องรายวัน (Room rate) $update_room->name วันที่ ".$request->room[$r_n->id]['start_stay_date'].'-'.$request->room[$r_n->id]['end_stay_date'],
                            $renter->id, $split_slips);
                        $receipt_id[] = ['receipt_id' => implode(',', $split_ids), 'occupancy_id' => $occupancy->id];
                        continue;
                    }

                    // ชำระเงินค่าจอง
                    $image_name = "";
                    if($request->payment_channel == 1){
                        $payment_date = Carbon::createFromFormat('d/m/Y', $request->payment_date)->format('Y-m-d');
                    }else{
                        $payment_date = Carbon::createFromFormat('d/m/Y', trim($request->payment_date))->format('Y-m-d');
                        
                        if($request->file('evidence_of_money_transfer')){
                            $request->validate([
                                'evidence_of_money_transfer' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
                            ],[
                                'evidence_of_money_transfer.required' => 'กรุณาเลือกรูปภาพ',
                                'evidence_of_money_transfer.image' => 'ไฟล์ที่เลือกต้องเป็นรูปภาพเท่านั้น',
                                'evidence_of_money_transfer.mimes' => 'รูปภาพต้องเป็นไฟล์ประเภท: jpeg, png, jpg, gif หรือ webp',
                                'evidence_of_money_transfer.max' => 'ขนาดไฟล์รูปภาพต้องไม่เกิน 2MB',
                            ]);
                            $file = $request->file('evidence_of_money_transfer');
                            $nameExtension = $file->getClientOriginalName();
                            $extension = pathinfo($nameExtension, PATHINFO_EXTENSION);
                            $img_name = pathinfo($nameExtension, PATHINFO_FILENAME);
                            $path = "upload/receipt/";
                            $image_name = $img_name.rand().'.'.$extension;
                        }
                    }
                    $receipt = new Receipt;
                    $receipt->initial_bill  =  1;
                    $receipt->ref_occupancy_id  =  $occupancy->id;
                    $receipt->receipt_number =  $this->generateReceiptCode();
                    $receipt->ref_room_id  =  $r_n->id;
                    $receipt->ref_rent_bill_id  =  $r_b_room->id;
                    // $receipt->ref_contract_id  =  '';
                    $receipt->ref_renter_id  =  $renter->id;
                    $receipt->payment_format  =  1; // รูปแบบชำระเงิน 1=เงินสด / 2=โอนเงิน
                    $receipt->payment_channel  =  $request->payment_channel;
                    $receipt->ref_bank_id  =  $request->ref_bank_id ?? null;
                    $receipt->transfer_time  =  $request->transfer_time;
                    $receipt->payment_date  =  $payment_date;
                    $receipt->amount  =  $request->room[$r_n->id]['rent_room_day']*$request->room[$r_n->id]['period_day'];
                    $receipt->ref_type_id  =  1;
                    $receipt->ref_status_id  =  5;
                    $receipt->evidence_of_money_transfer  =  $image_name;
                    $receipt->ref_user_id =  Auth::id();
                    $receipt->remark  =  $request->payment_remark ?? ''; // หมายเหตุการชำระเงินจากฟอร์ม
                    $receipt->save();

                        
                    $payment_list = new PaymentList;
                    $payment_list->title  =  "ค่าเช่าห้องรายวัน (Room rate) $update_room->name วันที่ ".$request->room[$r_n->id]['start_stay_date'] ."-". $request->room[$r_n->id]['end_stay_date'];
                    $payment_list->price  =  $request->room[$r_n->id]['rent_room_day']*$request->room[$r_n->id]['period_day'];
                    $payment_list->ref_payment_id  =  $receipt->id;
                    $payment_list->document_type  =  2;     //  1 = rent_bill
                    $payment_list->save();
                    
                    //////////////////////////////////////////////////////
                    if(@$request->room[$r_n->id]['discounts']){
                        foreach($request->room[$r_n->id]['discounts'] as $discounts){
                            $discounts = $this->perNightDiscount($discounts, $request->room[$r_n->id]['period_day']); // ส่วนลดรายวัน = ส่วนลดต่อคืน × จำนวนคืน

                            $payment_list = new PaymentList;
                            $payment_list->title  =  $discounts['detail'];
                            $payment_list->price  =  $discounts['amount'];
                            $payment_list->ref_payment_id  =  $receipt->id;
                            $payment_list->document_type  =  2;     //  1 = rent_bill
                            $payment_list->discount  =  1;
                            $payment_list->save();

                        }
                    }

                    $expenses = new IncomeExpenses;
                    $expenses->type  =  1;
                    $expenses->label  =  "ค่าเช่าห้องรายวัน (Room rate) $update_room->name วันที่ ".$request->room[$r_n->id]['start_stay_date'] ."-". $request->room[$r_n->id]['end_stay_date'];
                    $expenses->amount  =  0;
                    $expenses->date  =  Carbon::now();
                    $expenses->ref_room_id  =  $r_n->id;
                    $expenses->ref_category_id  =  0;
                    $expenses->name  =  $receipt->renter->fullName();
                    $expenses->address  =  $receipt->renter->fullThaiAddress();
                    $expenses->id_card_number  =  $receipt->renter->id_card_number;
                    $expenses->branch  =  0;
                    $expenses->phone  =  $receipt->renter->phone;
                    $expenses->remark  =  0;
                    $expenses->ref_user_id  =  Auth::id();
                    $expenses->ref_receipt_id  =  $receipt->id;
                    $expenses->ref_branch_id  =  session("branch_id");
                    $expenses->save();

                    if(@$file) $file->move($path, $image_name);

                    $receipt_id[] = ['receipt_id' => $receipt->id, 'occupancy_id' => $occupancy->id];

            }
/////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
        $contract_date = $occupancy->room_for_rent->start_stay_date;
        $contract_end_date = $occupancy->room_for_rent->end_stay_date;
    // return $request->contract;
        // return $row;
            $room = Room::find($occupancy->ref_room_id); //save อยู่ข้างล่าง

            // $contract = new Contract;

            // $contract->ref_occupancy_id  =  $occupancy->id;
            // $contract->ref_renter_id  =  $occupancy->room_for_rent->ref_renter_id;
            // // $contract->homeland  =  $request->homeland;
            // $contract->phone  =  $occupancy->room_for_rent->renter->phone;
            // $contract->id_card_number  =  $occupancy->room_for_rent->renter->id_card_number; 
            // $contract->address  =  $occupancy->room_for_rent->renter->fullThaiAddress();
            // $contract->contract_date  =  $contract_date;
            // $contract->period  =  $occupancy->room_for_rent->period_day;
            // $contract->contract_end_date  =  $contract_end_date;
            // $contract->remark  =  $occupancy->room_for_rent->remark;

            // $contract->ref_room_id  =  $occupancy->ref_room_id;
            
            // $contract->security_deposit  = 0;
            // // $contract->security_deposit  = $security_deposit;
            
            // $contract->deduction_booking_amount  =  $row['deduction_booking_amount'] ?? 0;
            // $contract->deduction_booking_date  =  null;
            // $contract->receipt_no  =  $row['receipt_no'] ?? null;

            // $contract->water_meter_start_living  =  @$row['water_meter_start_living'] ?? 0;
            // $contract->electricity_meter_start_living  =  @$row['electricity_meter_start_living'] ?? 0;
            // $contract->save();
            
            // รายวันไม่บังคับเงินประกัน — เอาเฉพาะรายการที่กรอกจำนวนเงินมากกว่า 0
            $deposit_items = $this->filledDepositItems($request->deposit);

            if(count($deposit_items) > 0){ // ไม่มีเงินประกัน → ไม่สร้างบิล/ใบเสร็จค่าประกัน
                $r_b = new RentBill; // สร้างบิลค่าประกันห้อง
                $r_b->ref_occupancy_id  =  $occupancy->id;
                $r_b->ref_room_for_rent_id  =  $occupancy->room_for_rent->id;
                $r_b->month  =  date('m', strtotime($contract_date));
                $r_b->year  =  date('Y', strtotime($contract_date));
                $r_b->electricity_unit  =  0;
                $r_b->electricity_amount  =  0;
                $r_b->water_unit  =  0;
                $r_b->water_amount  =  0;
                $r_b->invoice_number  =  $this->generateInvoiceCode();
                $r_b->ref_room_id =  $occupancy->ref_room_id;
                $r_b->ref_contract_id =  $contract->id;
                $r_b->ref_status_id =  $is_split ? 7 : 5; // 5 = ชำระเงินแล้ว / แบ่งจ่าย = 7 ค้างชำระ
                $r_b->ref_type_id =  2; // 2 = ค่าประกันห้อง
                $r_b->ref_user_id =  Auth::id();
                $r_b->save();

              if ($is_split) { // แบ่งจ่าย → สร้างแค่รายการบิล ใบเสร็จออกท้ายฟังก์ชัน
                foreach($deposit_items as $r){
                    $pay_list = new PaymentList;
                    $pay_list->title  =  $r['title'];
                    $pay_list->price  =  $r['security_deposit'];
                    $pay_list->ref_payment_id  =  $r_b->id;
                    $pay_list->document_type  =  1;
                    $pay_list->save();
                }
                RentBill::where('id', $r_b->id)->update(['total' => $r_b->total_amount]);
                $split_deposit_bills[] = $r_b;
              } else {

                $receipt = new Receipt;
                $receipt->ref_occupancy_id  =  $occupancy->id;
                $receipt->receipt_number =  $this->generateReceiptCode();
                $receipt->ref_room_id  =  $occupancy->ref_room_id;
                $receipt->ref_rent_bill_id  =  $r_b->id;
                $receipt->ref_contract_id  =  $contract->id;
                $receipt->ref_renter_id  =  $occupancy->room_for_rent->ref_renter_id;
                $receipt->payment_format  =  1; // รูปแบบชำระเงิน 1=เงินสด / 2=โอนเงิน
                $receipt->payment_channel  =  $request->payment_channel;
                $receipt->ref_bank_id  =  null;
                $receipt->transfer_time  =  null;
                $receipt->payment_date  =  date('Y-m-d');
                $receipt->amount  =  0;
                $receipt->ref_type_id  =  2;
                $receipt->evidence_of_money_transfer  =  null;
                $receipt->ref_user_id =  Auth::id();
                $receipt->remark  =  $request->payment_remark ?? ''; // หมายเหตุการชำระเงินจากฟอร์ม
                $receipt->save();

                foreach($deposit_items as $r){

                    $pay_list = new PaymentList; // สร้างรายการ ค่าห้อง
                    $pay_list->title  =  $r['title'];
                    $pay_list->price  =  $r['security_deposit'];
                    $pay_list->ref_payment_id  =  $r_b->id;
                    $pay_list->document_type  =  1;
                    $pay_list->save();

                    $pay_list = new PaymentList; // สร้างรายการ ค่าห้อง
                    $pay_list->title  =  $r['title'];
                    $pay_list->price  =  $r['security_deposit'];
                    $pay_list->ref_payment_id  =  $receipt->id;
                    $pay_list->document_type  =  2;
                    $pay_list->save();

                }

                RentBill::where('id', $r_b->id)->update(['total' => $r_b->total_amount]);
                Receipt::where('id', $receipt->id)->update(['amount' => $r_b->total_amount]);

                $expenses = new IncomeExpenses;
                $expenses->type  =  1;
                $expenses->label  =  "ใบเสร็จค่าประกันห้อง";
                $expenses->amount  =  0;
                $expenses->date  =  Carbon::now();
                $expenses->ref_room_id  =  $occupancy->ref_room_id;
                $expenses->ref_category_id  =  0;
                $expenses->name  =  $occupancy->room_for_rent->renter->name;
                $expenses->address  =  $occupancy->room_for_rent->renter->address;
                $expenses->id_card_number  =  $occupancy->room_for_rent->renter->id_card_number;
                $expenses->branch  =  0;
                $expenses->phone  =  $occupancy->room_for_rent->renter->phone;
                $expenses->remark  =  $request->remark ?? '';
                $expenses->ref_user_id  =  Auth::id();
                $expenses->ref_receipt_id  =  $receipt->id;
                $expenses->ref_branch_id  =  session("branch_id");
                $expenses->save();

                $receipt_id[] = ['receipt_id' => $receipt->id, 'occupancy_id' => $occupancy->id];
              }
            }

            if ($is_split) {
                foreach ($this->splitPayWalkInBills($request, ['rent' => $split_rent_bills, 'deposit' => $split_deposit_bills], [
                    'initial_rent' => true,
                    'renter_id' => $renter->id,
                    'open_status' => 7,
                ]) as $rid) {
                    $receipt_id[] = ['receipt_id' => $rid, 'occupancy_id' => $occupancy->id];
                }
            }

            $room->ref_occupancy_id  =  $occupancy->id;
            $room->status = 2;
            $room->save();

            // ค่าเอ็นเตอร์เทน (รายจ่ายของห้อง) — ถ้าเปิดฟอร์มไว้
            $this->createEntertainExpense($request, $entertain_occupancies, $renter);

        DB::commit();
        return $receipt_id;
            // return $renter->id;
            // return true;
        } catch (\Throwable $err) {
            // walk-in รายวัน: ล้มตรงไหน (DB / สิทธิ์ / validate) ย้อนทั้งหมด — ไม่ปล่อยการเข้าพักค้างโดยไม่มีใบเสร็จ
            $this->walkInAbort();
            if ($err instanceof \Illuminate\Database\QueryException) {
                report($err);
                return false; // พฤติกรรมเดิมของหน้าเข้าพักรายวัน
            }
            throw $err;
        }
        //
    }
/////////////////////////////////////////////////////// ทำสัญญา
    public function insert_contract(Request $request) /// ทำสัญญา
    {
        // ลูกค้าบริษัทไม่บังคับเลขบัตร → ค่าว่างเก็บเป็น '' (renters/contracts.id_card_number เป็น NOT NULL)
        $request->merge(['id_card_number' => $request->id_card_number ?? '']);

        // ส่วนลดอื่น ๆ: กรอกจำนวนเงินแล้วต้องกรอกชื่อรายการด้วย (ไม่งั้นบิลมีส่วนลดไม่มีชื่อ)
        foreach ((array) $request->contract as $row) {
            foreach ((array) ($row['discount_other'] ?? []) as $d) {
                if ((float) ($d['security_discount_other'] ?? 0) > 0 && trim((string) ($d['title'] ?? '')) === '') {
                    $msg = 'กรุณากรอกรายการค่าส่วนลดอื่น ๆ ให้ครบ (มีจำนวนเงินแต่ไม่มีชื่อรายการ)';
                    return response()->json(['message' => $msg, 'errors' => ['discount_other' => [$msg]]], 422);
                }
            }
        }

        // ช่วงสัญญาต้องไม่ทับการจองอื่นของห้อง — เช็คก่อนเขียนข้อมูลใด ๆ
        foreach ((array) $request->contract as $row) {
            $check_room_id = $row['ref_room_id'] ?? $request->ref_room_id;
            // บางฟอร์ม (view-reserve) ไม่ส่ง occupancy_id → ใช้การเข้าพักปัจจุบันของห้อง ไม่งั้นจะชนกับการจองของตัวเอง
            $check_occupancy_id = ($row['occupancy_id'] ?? null) ?: $request->occupancy_id ?: optional(Room::find($check_room_id))->ref_occupancy_id;
            $overlap_message = $this->contractOverlapMessage($request, $check_room_id, $check_occupancy_id);
            if ($overlap_message) {
                return response()->json(['message' => $overlap_message, 'errors' => ['contract_date' => [$overlap_message]]], 422);
            }
        }
    // return $request;
        // return response()->json([
        //     'success' => true,
        //     'message' => 'บันทึกเรียบร้อยแล้ว',
        //     'rent_bill_id' => 65,
        //     'contract_id' => 76,
        // ]);
        try{
            $contract_date = Carbon::createFromFormat('d/m/Y', $request->contract_date)->format('Y-m-d');
            $contract_end_date = Carbon::createFromFormat('d/m/Y', $request->contract_end_date)->format('Y-m-d');

            // ข้อมูลผู้เช่า "ในสัญญา" (ชื่อ/รูปบัตร) เก็บที่ contracts — ไม่เขียนทับ renters (หน้าผู้เช่าต้องไม่เปลี่ยน)
            $new_id_card_image = $this->storeIdCardImage($request);
            $renter_contract = $request->ref_renter_id ? Renter::find($request->ref_renter_id) : null;
            [$c_prefix, $c_name, $c_surname] = Contract::splitFormName($request->prefix, $request->name);
            if($c_name === '' && $renter_contract){ // ฟอร์มที่ไม่ส่งชื่อมา → ใช้ข้อมูลผู้เช่า ณ วันทำสัญญา
                [$c_prefix, $c_name, $c_surname] = [$renter_contract->prefix, $renter_contract->name, $renter_contract->surname];
            }
            $c_image = $new_id_card_image ?: optional($renter_contract)->id_card_image;

$month = date('m');
$year = date('Y');
$check_last_inv = "INV$year$month";
// ดึงเลขล่าสุดครั้งเดียว
$latestInvoice = RentBill::where('invoice_number', 'LIKE', $check_last_inv.'%')
                                    ->whereRaw('LENGTH(invoice_number) = ?', [strlen($check_last_inv) + 6]) // เฉพาะเลขรูปแบบระบบ INVปปปปดด+6 หลัก (เลขนำเข้าที่สั้นกว่า เช่น INV202612001 ไม่ให้ปนตัวนับ)
                            ->lockForUpdate() // 🔒 สำคัญมาก
                            ->latest('id')
                            ->first();

$sequence = $latestInvoice
    ? (int) substr($latestInvoice->invoice_number, -6)
    : 0;

        // return $request->contract;
            foreach($request->contract as $row){
            // return $row;
                $occupancy_id = $row['occupancy_id'] ?? $request->occupancy_id;

                $room = Room::find($row['ref_room_id'] ?? $request->ref_room_id); //save อยู่ข้างล่าง

                // $occupancy = Occupancy::find($occupancy_id);
                // $occupancy->status = 2;
                // $occupancy->save();

                if(@$row['deduction_booking_date']){
                    $deduction_booking_date = Carbon::createFromFormat('d/m/Y', $row['deduction_booking_date'])->format('Y-m-d');
                }
                
                $contract = new Contract;
                // dd($request->period);
                $contract->ref_occupancy_id  =  $occupancy_id;
                $contract->ref_renter_id  =  $request->ref_renter_id;
                $contract->prefix  =  $c_prefix ?: optional($renter_contract)->prefix;
                $contract->name  =  $c_name;
                $contract->surname  =  $c_surname;
                $contract->id_card_image  =  $c_image;
                // $contract->homeland  =  $request->homeland;
                $contract->phone  =  $request->phone;
                $contract->id_card_number  =  $request->id_card_number;
                $contract->address  =  $request->address;
                $contract->contract_date  =  $contract_date;
                $contract->period  =  $request->period;
                $contract->contract_end_date  =  $contract_end_date;
                $contract->remark  =  $request->remark;

                $contract->ref_room_id  =  $row['ref_room_id'] ?? $request->ref_room_id;

                    $contracts = $row['deposit'];
                    $security_deposit = collect($contracts)->sum(function ($item) { // รวมจำนวนเงิน ค่าประกัน security_deposit ทั้งหมด
                        return (float) $item['security_deposit'];
                    });

                    if(@$row['discount_other']){
                        $discount_other = $row['discount_other'];
                        $security_discount_other = collect($discount_other)->sum(function ($item) { // รวมจำนวนเงิน ค่าประกัน security_discount_other ทั้งหมด
                            return (float) $item['security_discount_other'];
                        });
                    }
                $contract->security_deposit  = $security_deposit;
                
                $contract->deduction_booking_amount  =  $row['deduction_booking_amount'] ?? 0;
                $contract->deduction_booking_date  =  $deduction_booking_date ?? null;
                $contract->receipt_no  =  $row['receipt_no'] ?? null;

                $meter = Meter::where('ref_room_id', $room->id)->where('month', date('m'))->where('year', date('Y'))->first();

                // เลขมิเตอร์แรกเข้า (ฐานคำนวณบิล):
                //   ติ๊ก  = ใช้เลขมิเตอร์(เข้าพัก)ที่กรอกในฟอร์ม
                //   ไม่ติ๊ก = ใช้เลขมิเตอร์ปัจจุบันของห้อง (ค่าล่าสุดในระบบ = เลขสุดท้ายของผู้เช่าคนก่อน)
                $use_start_living = (int) (@$row['use_start_living_meter'] ?? 1) ? 1 : 0;
                if($use_start_living){
                    $water_meter_start = (int) @$row['water_meter_start_living'];
                    $electricity_meter_start = (int) @$row['electricity_meter_start_living'];
                }else{
                    // ไม่ติ๊ก → ใช้เลขมิเตอร์จากบิลย้ายออกของผู้เช่าคนก่อน (rooms.move_out_*)
                    // ถ้าไม่มีข้อมูลย้ายออก (ห้องใหม่/ไม่เคยมีผู้เช่า) fallback เป็นเลขมิเตอร์ปัจจุบัน
                    $water_meter_start = (int) ($room->move_out_water_meter ?: optional($meter)->water_unit);
                    $electricity_meter_start = (int) ($room->move_out_electricity_meter ?: optional($meter)->electricity_unit);
                }

                $contract->water_meter_start_living  =  $water_meter_start;
                $contract->electricity_meter_start_living  =  $electricity_meter_start;
                $contract->use_start_living_meter  =  $use_start_living;
                $contract->save();

                // วันสิ้นสุดการเข้าพัก = วันสิ้นสุดสัญญา (เช็ควันจองห้องอ่านจาก room_for_rents.end_stay_date)
                RoomForRents::where('ref_occupancy_id', $occupancy_id)->where('status', '>', 0)
                    ->update(['end_stay_date' => $contract_end_date]);

                // ไม่เขียน "เลขมิเตอร์เข้าอยู่" ทับตารางมิเตอร์ (เมนูมิเตอร์เก็บเฉพาะเลขที่เจ้าหน้าที่กรอกเอง)
                // ฐานตั้งต้นของบิลใบแรกอ่านจาก contracts.water/electricity_meter_start_living แทน
                // (ดู BillController::utilityBaselineUnits)

                // ผู้เช่าของสัญญานี้ = room_for_rents ของ occupancy นี้ (ห้ามหยิบ "ล่าสุดของห้อง" — ถ้ามีคนจองต่อไว้แล้ว จะได้การจองของคนถัดไปแทน)
                $rfr_occupancy_id = $occupancy_id ?: optional($room)->ref_occupancy_id;
                $r_f_r = ($rfr_occupancy_id ? RoomForRents::where('ref_occupancy_id', $rfr_occupancy_id)->orderBy('id', 'DESC')->first() : null)
                    ?? RoomForRents::where('ref_room_id', $row['ref_room_id'] ?? $request->ref_room_id)->latest()->first();
                $current_month_usage_water = (int)$meter->water_unit+(int)$meter->meter_before_change-(int)$meter->start_value_of_new_meter - $water_meter_start;
                $current_month_usage_electricity = (int)$meter->electricity_unit+(int)$meter->ele_meter_before_change-(int)$meter->ele_start_value_of_new_meter - $electricity_meter_start; // ไฟใช้คอลัมน์ ele_* ของตัวเอง

                $r_b_room = new RentBill;  // สร้างบิลค่าเช่าห้อง สำหรับ Test
                $r_b_room->initial_bill  =  1;
                $r_b_room->ref_occupancy_id  =  $occupancy_id;
                $r_b_room->ref_room_for_rent_id  =  $r_f_r->id;
                $r_b_room->month  =  date('m', strtotime($contract_date));
                $r_b_room->year  =  date('Y', strtotime($contract_date));
                $r_b_room->electricity_unit  =  0;
                $r_b_room->electricity_amount  =  0;
                $r_b_room->water_unit  =  0;
                $r_b_room->water_amount  =  0;
$sequence++;

$invoiceCode = 'INV'. $year
                    . str_pad($month, 2, '0', STR_PAD_LEFT)
                    . str_pad($sequence, 6, '0', STR_PAD_LEFT);

                $r_b_room->invoice_number =  $invoiceCode;
                $r_b_room->ref_room_id =  $row['ref_room_id'] ?? $request->ref_room_id;
                $r_b_room->ref_contract_id =  $contract->id;
                $r_b_room->ref_status_id =  3; // 3 = ไม่สมบูรณ์ / ค้างชำระ
                $r_b_room->ref_type_id =  1; // 1 = ค่าเช่าห้อง
                $r_b_room->ref_user_id =  Auth::id();
                $r_b_room->save();

                $r_b = new RentBill; // สร้างบิลค่าประกันห้อง
                $r_b->ref_occupancy_id  =  $occupancy_id;
                $r_b->ref_room_for_rent_id  =  $r_f_r->id;
                $r_b->month  =  date('m', strtotime($contract_date));
                $r_b->year  =  date('Y', strtotime($contract_date));
                $r_b->electricity_unit  =  0;
                $r_b->electricity_amount  =  0;
                $r_b->water_unit  =  0;
                $r_b->water_amount  =  0;
$sequence++;

$invoiceCode = 'INV'. $year
                    . str_pad($month, 2, '0', STR_PAD_LEFT)
                    . str_pad($sequence, 6, '0', STR_PAD_LEFT);

                $r_b->invoice_number  =  $invoiceCode;
                $r_b->ref_room_id =  $row['ref_room_id'] ?? $request->ref_room_id;
                $r_b->ref_contract_id =  $contract->id;
                $r_b->ref_status_id =  7; // 7 = ค้างชำระ
                $r_b->ref_type_id =  2; // 2 = ค่าประกันห้อง
                $r_b->ref_user_id =  Auth::id();
                $r_b->save();

                foreach($row['deposit'] as $r){
                    $pay_list = new PaymentList; // สร้างรายการ ค่าห้อง
                    $pay_list->title  =  $r['title'];
                    $pay_list->price  =  $r['security_deposit'];
                    $pay_list->ref_payment_id  =  $r_b->id;
                    $pay_list->document_type  =  1;
                    $pay_list->save();
                }


                // สร้างรายการ ค่าเช่าห้อง + รายการค่าเช่าของสาขา แยกแถวตามที่ตั้งค่า (ให้ตรงกับที่แสดง)
                PaymentList::createRentRows($room, "ค่าเช่าห้อง (Room rate) $room->name เดือน ".(date('m'))."/".date('Y'), $r_b_room->id);

                // ค่าบริการ + ส่วนลด ที่เลือกไว้ในฟอร์มทำสัญญา ต้องเข้าบิลแรกเข้าด้วย
                // (ของเดิมบันทึกแค่ที่ตารางห้อง ยอดบิลแรกเข้าจึงไม่ตรงกับยอดรวมในฟอร์ม)
                if(@$request->ref_service_id){
                    foreach($request->ref_service_id as $ser){
                        $service_price = (float) (@$request->service_price[$ser] ?? 0);
                        if($service_price <= 0) continue;
                        $pay_list = new PaymentList; // สร้างรายการ ค่าบริการ
                        $pay_list->title  =  optional(Service::find($ser))->name ?: 'ค่าบริการ';
                        $pay_list->price  =  $service_price;
                        $pay_list->ref_payment_id  =  $r_b_room->id;
                        $pay_list->document_type  =  1;
                        $pay_list->save();
                    }
                }
                if(@$request->ref_discount_id){
                    foreach($request->ref_discount_id as $dis){
                        $discount_price = (float) (@$request->discount_price[$dis] ?? 0);
                        if($discount_price <= 0) continue;
                        $pay_list = new PaymentList; // สร้างรายการ ส่วนลด
                        $pay_list->title  =  optional(Discount::find($dis))->name ?: 'ส่วนลด';
                        $pay_list->price  =  $discount_price;
                        $pay_list->ref_payment_id  =  $r_b_room->id;
                        $pay_list->document_type  =  1;
                        $pay_list->discount  =  1; // 1 = ส่วนลด
                        $pay_list->save();
                    }
                }

                // กรณีห้องที่ย้ายมา (รายเดือน): ถ้า "ห้องเก่าจ่ายบิลแรกเข้าครบแล้ว" → ห้องใหม่ไม่ต้องหักค่าจองซ้ำ
                // ถ้าห้องเก่ายังไม่จ่ายบิลแรกเข้า → ห้องใหม่ยังหักจากค่าจองตามปกติ
                // ตรวจผ่านประวัติย้ายห้อง (new_room_id = ห้องนี้ + renter ตรงกับผู้ทำสัญญา) → บิลแรกเข้าของห้องเก่า
                $suppressBookingDeduction = false;
                $moveHis = RoomMoveHistorie::where('new_room_id', $room->id)->orderBy('id', 'desc')->first();
                if($moveHis){
                    $oldRfr = RoomForRents::where('ref_occupancy_id', $moveHis->ref_occupancy_id)->orderBy('id', 'desc')->first();
                    if($oldRfr && (int)$oldRfr->ref_renter_id === (int)$request->ref_renter_id){
                        $oldFirstBill = RentBill::where('ref_occupancy_id', $moveHis->ref_occupancy_id)
                                                ->where('ref_type_id', 1)
                                                ->where('initial_bill', 1)
                                                ->orderBy('id', 'desc')->first();
                        if($oldFirstBill && $oldFirstBill->balance_amount <= 0){
                            $suppressBookingDeduction = true; // ห้องเก่าจ่ายบิลแรกเข้าครบแล้ว
                        }
                    }
                }

                if((float) (@$row['deduction_booking_amount'] ?? 0) > 0 && !$suppressBookingDeduction){ // มีค่าจองให้หักจริง + ไม่ใช่เคสห้องเก่าจ่ายบิลแรกเข้าแล้ว
                    $pay_list = new PaymentList; // สร้างรายการ ค่าห้อง
                    $pay_list->title  =  "หักจากค่าจองห้องพัก";
                    $pay_list->price  =  $row['deduction_booking_amount'] ?? 0;
                    $pay_list->ref_payment_id  =  $r_b_room->id;
                    $pay_list->document_type  =  1;
                    $pay_list->discount  =  1;
                    $pay_list->save();
                }
                if(@$row['discount_other']){

                    foreach($row['discount_other'] as $r){
                        if($r['security_discount_other'] <= 0){
                            continue;
                        }
                        $pay_list = new PaymentList; // สร้างรายการ ค่าห้อง
                        $pay_list->title  =  $r['title'];
                        $pay_list->price  =  $r['security_discount_other'];
                        $pay_list->ref_payment_id  =  $r_b_room->id;
                        $pay_list->document_type  =  1;
                        $pay_list->discount  =  1;
                        $pay_list->save();
                    }
                }
                // $pay_list = new PaymentList; // สร้างรายการ ค่าน้ำ
                // $pay_list->title  =  "ค่าน้ำ (Water rate) เดือน ".(date('m')-1)." ( 0 - ";  // เดือน 5/2025
                // $pay_list->unit  =  15;
                // $pay_list->price  =  360;
                // $pay_list->ref_payment_id  =  $r_b_room->id;
                // $pay_list->document_type  =  1;
                // $pay_list->save();

                // $pay_list = new PaymentList; // สร้างรายการ ค่าไฟ
                // $pay_list->title  =  "ค่าไฟฟ้า (Electrical rate) เดือน ".(date('m')-1)." ( 358-456 = 98 ยูนิต)";
                // $pay_list->unit  =  456;
                // $pay_list->price  =  105;
                // $pay_list->ref_payment_id  =  $r_b_room->id;
                // $pay_list->document_type  =  1;
                // $pay_list->save();
                
                RoomHasService::where('ref_room_id', $row['ref_room_id'] ?? $request->ref_room_id)->delete(); // ลบค่าบริการห้อง เพื่อ สร้างใหม่
                if(@$request->ref_service_id){
                    foreach($request->ref_service_id as $ser){ // for เพื่อสร้าง ค่าบริการห้องใหม่
                        
                        $insert = new RoomHasService;
                        $insert->ref_room_id  =  $row['ref_room_id'] ?? $request->ref_room_id;
                        $insert->ref_service_id  =  $ser;
                        $insert->price  =  $request->service_price[$ser];
                        $insert->save();

                        // $payment_list_title = Service::find($ser)->name;
                        // $pay_list = new PaymentList;
                        // $pay_list->title  =  $payment_list_title;
                        // $pay_list->price  =  $request->service_price[$ser];
                        // $pay_list->ref_payment_id  =  $r_b_room->id;
                        // $pay_list->document_type  =  1;
                        // $pay_list->save();
                    }
                }
                RoomHasDiscount::where('ref_room_id', $row['ref_room_id'] ?? $request->ref_room_id)->delete(); // ลบส่วนลดห้อง เพื่อ สร้างใหม่
                if(@$request->ref_discount_id){
                    foreach($request->ref_discount_id as $dis){ // for เพื่อสร้าง ส่วนลดห้อง ใหม่

                        $insert = new RoomHasDiscount;
                        $insert->ref_room_id  =  $row['ref_room_id'] ?? $request->ref_room_id;
                        $insert->ref_discount_id  =  $dis;
                        $insert->price  =  $request->discount_price[$dis];
                        $insert->save();

                        // $payment_list_title = Discount::find($dis)->name;
                        // $pay_list = new PaymentList;
                        // $pay_list->title  =  $payment_list_title;
                        // $pay_list->price  =  $request->discount_price[$dis];
                        // $pay_list->ref_payment_id  =  $r_b_room->id;
                        // $pay_list->document_type  =  1; // 1 = ใบแจ้งหนี้ หรือ ใบเรียกเก็บเงิน
                        // $pay_list->discount  =  1; // 1 = ส่วนลด
                        // $pay_list->save();

                    }
                }
                
                $update_r_1 = RentBill::find($r_b_room->id);
                $update_r_1->total = $update_r_1->total_amount;
                $update_r_1->save();

                $update_r_2 = RentBill::find($r_b->id);
                $update_r_2->total = $update_r_2->total_amount;
                $update_r_2->save();
                // return 333;

                $room->ref_occupancy_id  =  $occupancy_id;
                // $room->status = 2;
                $room->save();
                
            }

            
            DB::commit();
            return response()->json([
                'success' => true,
                'message' => 'บันทึกเรียบร้อยแล้ว',
                'rent_bill_id' => $r_b->id,
                'contract_id' => $contract->id,
            ]);
        } catch (QueryException $err) {
            DB::rollBack();
            throw $err; // ย้อนข้อมูลแล้วโยนต่อ → ajax ได้ 500 (error handler ของหน้าเว็บ) เหมือนเดิม
        }
        //
    }


////////////////////////////////////////////////////////////////////////////////////////////////////////////
    public function update_contract(Request $request, $id)
    {
        // ลูกค้าบริษัทไม่บังคับเลขบัตร → ค่าว่างเก็บเป็น '' (renters/contracts.id_card_number เป็น NOT NULL)
        $request->merge(['id_card_number' => $request->id_card_number ?? '']);

        // แก้ระยะเวลาสัญญา → ช่วงใหม่ต้องไม่ทับการจองอื่นของห้อง (ไม่นับการเข้าพักของสัญญานี้เอง)
        $current_contract = Contract::find($id);
        if ($current_contract) {
            $overlap_message = $this->contractOverlapMessage(
                $request,
                $current_contract->ref_room_id ?: data_get($request->contract, '0.ref_room_id'),
                $current_contract->ref_occupancy_id
            );
            if ($overlap_message) {
                return response()->json(['message' => $overlap_message, 'errors' => ['contract_date' => [$overlap_message]]], 422);
            }
        }
        try{
            $contract_date = Carbon::createFromFormat('d/m/Y', $request->contract_date)->format('Y-m-d');
            $contract_end_date = Carbon::createFromFormat('d/m/Y', $request->contract_end_date)->format('Y-m-d');
            // อัปโหลดรูปบัตรประชาชน/หลักฐาน "นอกลูป" (ไฟล์ move ได้ครั้งเดียว) — null ถ้าไม่ได้เลือกไฟล์ใหม่
            $new_id_card_image = $this->storeIdCardImage($request);
        // return $request->contract;
            foreach($request->contract as $row){
            // return $row;

                // ข้อมูลผู้เช่าในสัญญาเก็บที่ contracts เท่านั้น — ไม่เขียนทับ renters (หน้าผู้เช่าต้องไม่เปลี่ยน)
                $update = Contract::find($id);
                [$c_prefix, $c_name, $c_surname] = Contract::splitFormName($request->prefix, $request->name);
                if($c_prefix !== null){
                    $update->prefix = $c_prefix;
                }
                $update->name     = $c_name;
                $update->surname  = $c_surname;
                if($new_id_card_image){
                    $update->id_card_image = $new_id_card_image;
                }

                $update->ref_renter_id  =  $request->ref_renter_id;
                // $update->homeland  =  $request->homeland;
                $update->phone  =  $request->phone;
                $update->id_card_number  =  $request->id_card_number;
                $update->address  =  $request->address;
                $update->contract_date  =  $contract_date;
                $update->period  =  $request->period;
                $update->contract_end_date  =  $contract_end_date;
                $update->remark  =  $request->remark;

                $update->ref_room_id  =  $row['ref_room_id'];

                // เลขมิเตอร์แรกเข้า (ฐานคำนวณบิลค่าน้ำ/ไฟ) — ตรรกะเดียวกับ insert_contract
                $room = Room::find($row['ref_room_id']);
                $meterCurrent = Meter::where('ref_room_id', $room->id)->where('month', date('m'))->where('year', date('Y'))->first();

                $use_start_living = (int) (@$row['use_start_living_meter'] ?? 1) ? 1 : 0;
                if($use_start_living){
                    // ติ๊ก = ใช้เลขที่กรอกในฟอร์ม
                    $water_meter_start = (int) @$row['water_meter_start_living'];
                    $electricity_meter_start = (int) @$row['electricity_meter_start_living'];
                }else{
                    // ไม่ติ๊ก = ใช้เลขมิเตอร์ย้ายออกของผู้เช่าคนก่อน (fallback เลขปัจจุบัน)
                    $water_meter_start = (int) ($room->move_out_water_meter ?: optional($meterCurrent)->water_unit);
                    $electricity_meter_start = (int) ($room->move_out_electricity_meter ?: optional($meterCurrent)->electricity_unit);
                }

                $update->water_meter_start_living  =  $water_meter_start;
                $update->electricity_meter_start_living  =  $electricity_meter_start;
                $update->use_start_living_meter  =  $use_start_living;
                $update->save();

                // แก้ระยะเวลาสัญญา → วันสิ้นสุดการเข้าพักต้องตามด้วย (เช็ควันจองห้องอ่านจาก room_for_rents.end_stay_date)
                RoomForRents::where('ref_occupancy_id', $update->ref_occupancy_id)->where('status', '>', 0)
                    ->update(['end_stay_date' => $contract_end_date]);

                // ไม่แตะตารางมิเตอร์ (เมนูมิเตอร์เก็บเฉพาะเลขที่เจ้าหน้าที่กรอกเอง)
                // แก้เลขแรกเข้าในสัญญาแล้วบิลจะอิงค่าใหม่เอง ผ่าน BillController::utilityBaselineUnits

            }


            DB::commit();
            return true;
        } catch (QueryException $err) {
            DB::rollBack();
            throw $err; // ย้อนข้อมูลแล้วโยนต่อ → ajax ได้ 500 (error handler ของหน้าเว็บ) เหมือนเดิม
        }
        //
    }
    // เงินประกันของรายวันไม่บังคับ — คืนเฉพาะรายการที่กรอกจำนวนเงินจริง (> 0)
    // ถ้าไม่เหลือรายการเลย = ไม่คิดเงินประกัน → ผู้เรียกจะไม่สร้างบิล/ใบเสร็จค่าประกัน
    private function filledDepositItems($deposit)
    {
        return collect($deposit ?? [])
            ->filter(function ($r) {
                return isset($r['security_deposit']) && (float) $r['security_deposit'] > 0;
            })
            ->values()
            ->all();
    }

    public function find_meter_by_name($room_name)
    {
        $ip_meter = Branch::find(session("branch_id"))->ip_meter;

        $response = Http::get('http://' . $ip_meter . ':7953/getRealTimeData.aspx');
        $xmlString = $response->body();
        $xmlObject = simplexml_load_string($xmlString);
        $json = json_encode($xmlObject);
        $array = json_decode($json, true);

        $meters = $array['Meters']['Meter'];

        // ห่อด้วย collection
        $collection = collect(array_keys($meters) !== range(0, count($meters) - 1) ? [$meters] : $meters);


        // ใช้ firstWhere หา GroupName ที่ตรงกับชื่อห้อง
        $data = $collection->firstWhere('@attributes.GroupName', $room_name);
        
        $electricity_unit = 0;
        if ($data) {
            $electricity_unit = $data['Value'][0];
        }
        return $electricity_unit;
    }
    // เพิ่ม หรือ แก้ไข ผู้เช่า
    public function insert_or_update_renter(Request $request)
    {
        // ลูกค้าบริษัทไม่บังคับเลขบัตร → ค่าว่างเก็บเป็น '' (renters/contracts.id_card_number เป็น NOT NULL)
        $request->merge(['id_card_number' => $request->id_card_number ?? '']);
        // $booking_date = Carbon::createFromFormat('d/m/Y', $request->booking_date)->format('Y-m-d');
        // $date_stay = Carbon::createFromFormat('d/m/Y', $request->date_stay)->format('Y-m-d');
        $birthdate = null;
        if($request->birthdate){
            $birthdate = Carbon::createFromFormat('d/m/Y', $request->birthdate)->format('Y-m-d');
        }
        $room = Room::find($request->room_id);
        // return $request;
        $room_for_rent = RoomForRents::find($request->room_for_rent_id);

        // โหมด "เพิ่มผู้เช่า(ร่วม)" ฟอร์มไม่ส่ง room_for_rent_id มา (มีเฉพาะตอนแก้ไข)
        // → ใช้รายการเช่าปัจจุบันของห้องเป็นต้นแบบ (คัดลอก ชั้น/ตึก/มัดจำ/วันชำระ)
        if(!$room_for_rent && $room){
            $room_for_rent = RoomForRents::where('ref_room_id', $room->id)
                                ->when($room->ref_occupancy_id, function($q) use ($room){
                                    $q->where('ref_occupancy_id', $room->ref_occupancy_id);
                                })
                                ->where('status', '>', 0)
                                ->orderBy('id', 'ASC')
                                ->first();
        }
        if(!$room_for_rent){
            return response()->json(['status' => false, 'message' => 'ไม่พบข้อมูลการเช่าของห้องนี้ กรุณาทำสัญญา/จองห้องก่อน'], 422);
        }

        try{
            
            // return $this->generateInvoiceCode();
            if(@$request->renter_id){
                $renter = Renter::find($request->renter_id);

                $vehicle_images = Vehicle::imagesByPlate(Vehicle::where('ref_room_for_rent_id', $request->room_for_rent_id)); // รูปรถเดิม (ย้ายให้แถวใหม่ตามทะเบียน)
                Vehicle::where('ref_room_for_rent_id', $request->room_for_rent_id)->delete();

            }else{
                $renter = new Renter;
            }

                $renter->ref_branch_id  =  session("branch_id");
                $renter->prefix  =  $request->prefix;
                $renter->name  =  $request->name;
                $renter->surname  =  $request->surname;
                $renter->phone  =  $request->phone;
                $renter->salary  =  $request->salary ?? 0;
                $renter->id_card_number  =  $request->id_card_number;
                $renter->address  =  $request->address;
                $renter->ref_subdistrict_id  =  $request->ref_subdistrict_id;
                $renter->ref_district_id  =  $request->ref_district_id;
                $renter->ref_province_id  =  $request->ref_province_id;
                $renter->birthdate  =  $birthdate;
                $renter->zipcode  =  $request->zipcode;
                $renter->booking_date  =  optional($room_for_rent->renter)->booking_date;
                $renter->booking_channel  =  optional($room_for_rent->renter)->booking_channel;
                // รูปบัตรประชาชน/หลักฐาน — อัปเดตเฉพาะเมื่อเลือกไฟล์ใหม่ (แก้ไขผู้เช่าแล้วไม่เลือก = คงรูปเดิม)
                $new_id_card_image = $this->storeIdCardImage($request);
                if($new_id_card_image){
                    $renter->id_card_image = $new_id_card_image;
                }
                $renter->save();

            $room_for_rent_id = $room_for_rent->id;

            if(!$request->renter_id){

                $r_t_r = new RoomForRents;
                $r_t_r->ref_occupancy_id  =  $room->ref_occupancy_id; // เดิมเขียน occupancy_id ซึ่งไม่มีคอลัมน์นี้ → insert พัง
                $r_t_r->date_stay  =  $room_for_rent->payment_received_date;
                // ผู้เช่าร่วมอยู่ช่วงเดียวกับผู้เช่าหลัก — ไม่ copy ไว้ ฟอร์มสัญญาจะได้วันที่ว่าง
                $r_t_r->start_stay_date  =  $room_for_rent->start_stay_date;
                $r_t_r->end_stay_date  =  $room_for_rent->end_stay_date;
                $r_t_r->period  =  $room_for_rent->period;
                $r_t_r->ref_room_id  =  $request->room_id;
                $r_t_r->ref_floor_id  =  $room_for_rent->ref_floor_id;
                $r_t_r->ref_building_id  =  $room_for_rent->ref_building_id;
                $r_t_r->ref_branch_id  =  session("branch_id");
                $r_t_r->ref_renter_id  =  $renter->id;
                $r_t_r->ref_user_id  =  Auth::id();
                $r_t_r->deposit  =  $room_for_rent->deposit;
                $r_t_r->payment_method  =  $room_for_rent->payment_method;
                $r_t_r->payment_received_date  =  $room_for_rent->payment_received_date;
                $r_t_r->status  =  1;
                $r_t_r->save();

                $room_for_rent_id = $r_t_r->id;
            }
            // return $request->vehicles;
            foreach($request->vehicles ?? [] as $vehicle){
                if($vehicle['car_registration'] == '' & $vehicle['detail'] == ''){
                    continue;
                }
                $vehi = new Vehicle();
                $vehi->ref_renter_id = $renter->id;
                $vehi->ref_room_for_rent_id = $room_for_rent_id;
                $vehi->ref_room_id = $request->room_id;
                $vehi->ref_type_id = $vehicle['ref_type_id'];
                $vehi->car_registration = $vehicle['car_registration'];
                $vehi->detail = $vehicle['detail'];
                $vehi->remark = "-";
                Vehicle::keepImages($vehi, $vehicle_images ?? []);
                $vehi->save();
            }

            DB::commit();
            return true;
        } catch (\Illuminate\Database\QueryException $err) {
            DB::rollBack();
            return false;
        }

    }

    // เข้าอยู่ รายวัน ปุ่มเช็คอิน
    public function day_insert_check_in(Request $request, $occupancy_id)
    {
        try{
            // return $request;
            $occupancy = Occupancy::find($occupancy_id);

            // ยังไม่ถึงวันที่เข้าพัก → ยังเช็คอินไม่ได้ (หน้า room-check-in-detail แสดง response.message เป็น error)
            $not_yet_message = self::checkInNotYetMessage($occupancy);
            if($not_yet_message){
                return response()->json(['message' => $not_yet_message]);
            }

            $contract_date = $occupancy->room_for_rent->start_stay_date;
            $contract_end_date = $occupancy->room_for_rent->end_stay_date;
        // return $request->contract;
            // return $row;
                $room = Room::find($occupancy->ref_room_id); //save อยู่ข้างล่าง

                $contract = new Contract;

                $contract->ref_occupancy_id  =  $occupancy->id;
                $contract->ref_renter_id  =  $occupancy->room_for_rent->ref_renter_id;
                // $contract->homeland  =  $request->homeland;
                $contract->phone  =  $occupancy->room_for_rent->renter->phone;
                $contract->id_card_number  =  $occupancy->room_for_rent->renter->id_card_number; 
                $contract->address  =  $occupancy->room_for_rent->renter->fullThaiAddress();
                $contract->contract_date  =  $contract_date;
                $contract->period  =  $occupancy->room_for_rent->period_day;
                $contract->contract_end_date  =  $contract_end_date;
                $contract->remark  =  $occupancy->room_for_rent->remark;

                $contract->ref_room_id  =  $occupancy->ref_room_id;
                
                $contract->security_deposit  = 0;
                // $contract->security_deposit  = $security_deposit;
                
                $contract->deduction_booking_amount  =  $row['deduction_booking_amount'] ?? 0;
                $contract->deduction_booking_date  =  null;
                $contract->receipt_no  =  $row['receipt_no'] ?? null;

                $contract->water_meter_start_living  =  @$row['water_meter_start_living'] ?? 0;
                $contract->electricity_meter_start_living  =  @$row['electricity_meter_start_living'] ?? 0;
                $contract->save();
                
                // รายวันไม่บังคับเงินประกัน — เอาเฉพาะรายการที่กรอกจำนวนเงินมากกว่า 0
                $deposit_items = $this->filledDepositItems($request->deposit);

                if(count($deposit_items) > 0){ // ไม่มีเงินประกัน → ไม่สร้างบิล/ใบเสร็จค่าประกัน
                    $r_b = new RentBill; // สร้างบิลค่าประกันห้อง
                    $r_b->ref_occupancy_id  =  $occupancy->id;
                    $r_b->ref_room_for_rent_id  =  $occupancy->room_for_rent->id;
                    $r_b->month  =  date('m', strtotime($contract_date));
                    $r_b->year  =  date('Y', strtotime($contract_date));
                    $r_b->electricity_unit  =  0;
                    $r_b->electricity_amount  =  0;
                    $r_b->water_unit  =  0;
                    $r_b->water_amount  =  0;
                    $r_b->invoice_number  =  $this->generateInvoiceCode();
                    $r_b->ref_room_id =  $occupancy->ref_room_id;
                    $r_b->ref_contract_id =  $contract->id;
                    $r_b->ref_status_id =  5; // 7 = ค้างชำระ
                    $r_b->ref_type_id =  2; // 2 = ค่าประกันห้อง
                    $r_b->ref_user_id =  Auth::id();
                    $r_b->save();

                    $receipt = new Receipt;
                    $receipt->ref_occupancy_id  =  $occupancy->id;
                    $receipt->receipt_number =  $this->generateReceiptCode();
                    $receipt->ref_room_id  =  $occupancy->ref_room_id;
                    $receipt->ref_rent_bill_id  =  $r_b->id;
                    $receipt->ref_contract_id  =  $contract->id;
                    $receipt->ref_renter_id  =  $occupancy->room_for_rent->ref_renter_id;
                    $receipt->payment_format  =  1; // รูปแบบชำระเงิน 1=เงินสด / 2=โอนเงิน
                    $receipt->payment_channel  =  1;
                    $receipt->ref_bank_id  =  null;
                    $receipt->transfer_time  =  null;
                    $receipt->payment_date  =  date('Y-m-d');
                    $receipt->amount  =  0;
                    $receipt->ref_type_id  =  2;
                    $receipt->evidence_of_money_transfer  =  null;
                    $receipt->ref_user_id =  Auth::id();
                    $receipt->remark  =  '';
                    $receipt->save();

                    foreach($deposit_items as $r){

                        $pay_list = new PaymentList; // สร้างรายการ ค่าห้อง
                        $pay_list->title  =  $r['title'];
                        $pay_list->price  =  $r['security_deposit'];
                        $pay_list->ref_payment_id  =  $r_b->id;
                        $pay_list->document_type  =  1;
                        $pay_list->save();

                        $pay_list = new PaymentList; // สร้างรายการ ค่าห้อง
                        $pay_list->title  =  $r['title'];
                        $pay_list->price  =  $r['security_deposit'];
                        $pay_list->ref_payment_id  =  $receipt->id;
                        $pay_list->document_type  =  2;
                        $pay_list->save();

                    }

                    RentBill::where('id', $r_b->id)->update(['total' => $r_b->total_amount]);
                    Receipt::where('id', $receipt->id)->update(['amount' => $r_b->total_amount]);

                    $expenses = new IncomeExpenses;
                    $expenses->type  =  1;
                    $expenses->label  =  "ใบเสร็จค่าประกันห้อง";
                    $expenses->amount  =  0;
                    $expenses->date  =  Carbon::now();
                    $expenses->ref_room_id  =  $occupancy->ref_room_id;
                    $expenses->ref_category_id  =  0;
                    $expenses->name  =  $occupancy->room_for_rent->renter->name;
                    $expenses->address  =  $occupancy->room_for_rent->renter->address;
                    $expenses->id_card_number  =  $occupancy->room_for_rent->renter->id_card_number;
                    $expenses->branch  =  0;
                    $expenses->phone  =  $occupancy->room_for_rent->renter->phone;
                    $expenses->remark  =  $request->remark ?? '';
                    $expenses->ref_user_id  =  Auth::id();
                    $expenses->ref_receipt_id  =  $receipt->id;
                    $expenses->ref_branch_id  =  session("branch_id");
                    $expenses->save();
                }

                $room->ref_occupancy_id  =  $occupancy->id;
                $room->status = 2;
                $room->save();
                
                $occupancy->status = 2;
                $occupancy->check_in_date = date('Y-m-d');
                $occupancy->check_in_at = date('Y-m-d H:i:s'); // วันเวลาที่กดเช็คอินจริง (ใช้แสดงผล)
                $occupancy->save();

                // ค่าจองที่ชำระผ่าน Agoda / Expedia / Airbnb → ลงรายรับตอนเช็คอิน (ตอนจองยังไม่ลง)
                $this->createDeferredOtaIncome($occupancy);
            // return 123;
            
            DB::commit();
            return 1;
            // return $receipt_id;
        } catch (QueryException $err) {
            DB::rollBack();
            throw $err; // ย้อนข้อมูลแล้วโยนต่อ → ajax ได้ 500 (error handler ของหน้าเว็บ) เหมือนเดิม
        }
        //
    }
    
    // ย้ายออก รายวัน เช็คเอาท์ 
    public function day_insert_check_out(Request $request, $occupancy_id)
    {
        try{
        // return $request;
            // return $row;
                $occupancy = Occupancy::find($occupancy_id);
                $room = Room::find($occupancy->ref_room_id); //save อยู่ข้างล่าง

                $room->status = 0;
                $room->save();

                // ผูกกับ occupancy ปัจจุบัน กันไปเจอใบเสร็จเงินประกันของผู้เช่าคนก่อนในห้องเดียวกัน
                $re = Receipt::where('ref_type_id', 2)
                                ->where('ref_room_id', $occupancy->ref_room_id)
                                ->where('ref_occupancy_id', $occupancy_id)
                                ->first();
                // คืนเงินประกันเฉพาะเมื่อเลือก "คืน" และมีใบเสร็จเงินประกันจริง (รายวันอาจไม่มีเงินประกัน → $re เป็น null)
                if($request->deposit_refund == 1 && $re){

                    $receipt = new Receipt;
                    $receipt->ref_occupancy_id  =  $occupancy_id;
                    $receipt->receipt_number =  $this->generateReceiptCode();
                    $receipt->ref_room_id  =  $re->ref_room_id;
                    $receipt->ref_rent_bill_id  =  $re->ref_rent_bill_id;
                    $receipt->ref_contract_id  =  $re->ref_contract_id;
                    $receipt->ref_renter_id  =  $re->ref_renter_id;
                    $receipt->payment_format  =  $re->payment_format;
                    $receipt->payment_channel  =  $re->payment_channel;
                    $receipt->ref_bank_id  =  $re->ref_bank_id;
                    $receipt->transfer_time  =  $re->transfer_time;
                    $receipt->payment_date  =  $re->payment_date;
                    $receipt->amount  =  $re->amount;
                    $receipt->ref_type_id  =  $re->ref_type_id;
                    $receipt->evidence_of_money_transfer  =  $re->evidence_of_money_transfer;
                    $receipt->ref_user_id =  $re->ref_user_id;
                    $receipt->remark  =  $re->remark;
                    $receipt->save();

                    foreach($re->payment_list as $re_list){
                        $pay_list = new PaymentList; // สร้างรายการ ค่าห้อง
                        $pay_list->title  =  $re_list->title;
                        $pay_list->price  =  $re_list->price*-1;
                        $pay_list->ref_payment_id  =  $receipt->id;
                        $pay_list->document_type  =  2;
                        $pay_list->save();
                    }
                    
                    $expenses = new IncomeExpenses;
                    $expenses->type  =  2;
                    $expenses->label  =  "ใบเสร็จคืนเงินประกันห้อง";
                    $expenses->amount  =  abs($receipt->total_amount);
                    $expenses->date  =  Carbon::now();
                    $expenses->ref_room_id  =  $occupancy->ref_room_id;
                    $expenses->ref_category_id  =  1;
                    $expenses->name  =  $occupancy->room_for_rent->renter->name;
                    $expenses->address  =  $occupancy->room_for_rent->renter->address;
                    $expenses->id_card_number  =  $occupancy->room_for_rent->renter->id_card_number;
                    $expenses->branch  =  0;
                    $expenses->phone  =  $occupancy->room_for_rent->renter->phone;
                    $expenses->remark  =  $request->remark ?? '';
                    $expenses->ref_user_id  =  Auth::id();
                    $expenses->ref_receipt_id  =  $receipt->id;
                    $expenses->ref_branch_id  =  session("branch_id");
                    $expenses->save();
                }
                $occupancy->status = 0;
                $occupancy->save();

                // ปิดรายการเช่า (room_for_rents) ของแขกที่เช็คเอาท์ — เหมือนย้ายออกรายเดือน กันไปโผล่เป็นผู้เช่าในฟอร์มทำสัญญาของผู้เช่าคนถัดไป
                RoomForRents::where('ref_occupancy_id', $occupancy_id)->where('status', '>', 0)->update(['status' => 0]);
                // return 123;
            // return 123;

                // หลังเช็คเอาท์: ถ้าห้องยังมีการจองค้างอยู่ (occupancy สถานะจอง = 1) ให้ห้องเป็น "จอง"
                $next_reserve = Occupancy::where('ref_room_id', $room->id)
                                    ->where('status', 1)
                                    ->where('id', '!=', $occupancy_id)
                                    ->orderBy('id', 'asc')
                                    ->first();
                if ($next_reserve) {
                    $room->status = 1; // จอง
                    $room->ref_occupancy_id = $next_reserve->id;
                    $room->booking_type = $next_reserve->booking_type;
                    $room->save();
                }

            DB::commit();
            return 1;
            // return $receipt_id;
        } catch (QueryException $err) {
            DB::rollBack();
            throw $err; // ย้อนข้อมูลแล้วโยนต่อ → ajax ได้ 500 (error handler ของหน้าเว็บ) เหมือนเดิม
        }
        //
    }
    // จองห้อง รายวัน
    // ===== จองรายวัน "แยกชำระ 2 ใบ" (จ่ายพร้อมกัน) — ห้องละ 1 บิล + ใบเสร็จ 2 ใบ (แต่ละใบช่องทาง/บัญชี/สลิปของตัวเอง) =====
    //   request: split_pay = 1, split_amount[room_id] = ยอดใบที่ 1 ; ใบที่ 2 = ยอดสุทธิของห้อง − ใบที่ 1
    //            ใบที่ 1 ใช้ payment_channel / ref_bank_id / evidence_of_money_transfer เดิม
    //            ใบที่ 2 ใช้ payment_channel_2 / ref_bank_id_2 / evidence_of_money_transfer_2

    // ห้องที่จองในคำขอนี้ (ตามแผงเลือกห้องที่ใช้)
    private function dayReserveRoomIds(Request $request)
    {
        if ($request->select_channel == 1) {
            return collect((array) $request->room_text_id)->map(fn ($v) => (int) $v)->filter()->values()->all();
        }
        $ids = [];
        foreach ((array) $request->buildings as $floors) {
            foreach ((array) $floors as $rooms) {
                foreach ((array) $rooms as $r) { $ids[] = (int) $r; }
            }
        }
        return array_values(array_filter($ids));
    }

    // ยอดสุทธิค่าห้องรายวันของห้องนี้ (ค่าห้อง × คืน − ส่วนลดต่อคืน × คืน) — ตรงกับบิลที่ day_reserve สร้าง
    private function dayReserveRoomNet(Request $request, $room_id)
    {
        $r = $request->room[$room_id] ?? [];
        $nights = (int) ($r['period_day'] ?? 0);
        $net = (float) ($r['rent_room_day'] ?? 0) * $nights;
        foreach ((array) ($r['discounts'] ?? []) as $d) {
            $net -= $this->perNightDiscount($d, $nights)['amount'];
        }
        return round($net, 2);
    }

    // ตรวจข้อมูลแยกชำระก่อนบันทึก — คืนข้อความ error หรือ null
    // $room_ids = null → ห้องตามแผงเลือกห้องของฟอร์มจอง ; walk-in รายวันส่ง room_text_id มาเอง
    private function dayReserveSplitError(Request $request, $room_ids = null)
    {
        if (!in_array((int) $request->payment_channel_2, [1, 2, 3, 4, 5, 6])) return 'กรุณาเลือกวิธีการชำระเงินของใบเสร็จที่ 2';
        if ((int) $request->payment_channel_2 === 2 && !$request->ref_bank_id_2) return 'กรุณาเลือกบัญชีธนาคารของใบเสร็จที่ 2';
        foreach ($room_ids ?? $this->dayReserveRoomIds($request) as $room_id) {
            $name = optional(Room::find($room_id))->name ?? $room_id;
            $net = $this->dayReserveRoomNet($request, $room_id);
            $a1 = round((float) ($request->split_amount[$room_id] ?? 0), 2);
            if ($net <= 0) return "ห้อง $name ยอดค่าห้องเป็น 0 แยกชำระไม่ได้";
            if ($a1 <= 0 || $a1 >= $net) {
                return "ห้อง $name ยอดใบเสร็จที่ 1 ต้องมากกว่า 0 และน้อยกว่ายอดค่าห้อง ".number_format($net, 2)." บาท";
            }
        }
        return null;
    }

    // ย้ายสลิปของใบที่ 1 / ใบที่ 2 ครั้งเดียว (ใช้ชื่อเดียวกันทุกห้อง) — คืน [1 => ชื่อไฟล์, 2 => ชื่อไฟล์]
    private function dayReserveSplitSlips(Request $request)
    {
        $out = [1 => '', 2 => ''];
        foreach ([1 => ['payment_channel', 'evidence_of_money_transfer'], 2 => ['payment_channel_2', 'evidence_of_money_transfer_2']] as $no => [$ch, $field]) {
            if (!in_array((int) $request->$ch, [2, 3, 4, 5, 6]) || !$request->hasFile($field)) continue;
            $request->validate([
                $field => 'image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            ], [
                $field.'.image' => "สลิปใบเสร็จที่ $no ต้องเป็นรูปภาพเท่านั้น",
                $field.'.mimes' => "สลิปใบเสร็จที่ $no ต้องเป็นไฟล์ประเภท: jpeg, png, jpg, gif หรือ webp",
                $field.'.max' => "สลิปใบเสร็จที่ $no ต้องมีขนาดไม่เกิน 2MB",
            ]);
            $file = $request->file($field);
            $out[$no] = time().rand(100, 999).'_'.$no.'.'.$file->getClientOriginalExtension();
            $file->move(public_path('upload/receipt/'), $out[$no]);
        }
        return $out;
    }

    // ===== Agoda / Expedia / Airbnb (payment_channel 4-6) ของ "การจองรายวัน" =====
    //   ตอนจองยังไม่ลงรายรับ-รายจ่าย (เงินยังอยู่ที่ OTA) → ลงตอนเช็คอิน (day_insert_check_in → createDeferredOtaIncome)
    //   walk-in รายวัน = เช็คอินทันที จึงลงรายรับเลยตามปกติ
    const OTA_CHANNELS = [4, 5, 6];

    public static function isOtaChannel($channel)
    {
        return in_array((int) $channel, self::OTA_CHANNELS, true);
    }

    // รายรับ (income_expenses) ของใบเสร็จ 1 ใบ — ฟิลด์เดียวกับที่ day_reserve / walk-in สร้าง
    private function createReceiptIncome(Receipt $receipt, $label, $room_id)
    {
        $receipt->loadMissing('renter');
        $expenses = new IncomeExpenses;
        $expenses->type = 1;
        $expenses->label = $label;
        $expenses->amount = 0;
        $expenses->date = Carbon::now();
        $expenses->ref_room_id = $room_id;
        $expenses->ref_category_id = 0;
        $expenses->name = optional($receipt->renter)->fullName();
        $expenses->address = optional($receipt->renter)->fullThaiAddress();
        $expenses->id_card_number = optional($receipt->renter)->id_card_number;
        $expenses->branch = 0;
        $expenses->phone = optional($receipt->renter)->phone;
        $expenses->remark = 0;
        $expenses->ref_user_id = Auth::id();
        $expenses->ref_receipt_id = $receipt->id;
        $expenses->ref_branch_id = session("branch_id");
        $expenses->save();
        return $expenses;
    }

    // เช็คอินการจองรายวัน → ลงรายรับของใบเสร็จค่าจองที่ชำระผ่าน OTA (ที่ยังไม่มีรายรับ และไม่ถูกยกเลิก)
    private function createDeferredOtaIncome(Occupancy $occupancy)
    {
        $receipts = Receipt::with('renter')
            ->where('ref_occupancy_id', $occupancy->id)
            ->whereIn('payment_channel', self::OTA_CHANNELS)
            ->where(function ($q) { $q->whereNull('ref_status_id')->orWhere('ref_status_id', '!=', 0); }) // 0 = ยกเลิก
            ->whereNotIn('id', IncomeExpenses::whereNotNull('ref_receipt_id')->select('ref_receipt_id'))
            ->get();
        foreach ($receipts as $receipt) {
            // ชื่อรายการ = รายการแรก (ไม่ใช่ส่วนลด) ในใบเสร็จ เช่น "ค่าเช่าห้องรายวัน ... (แยกชำระ ใบที่ 1/2)"
            $label = PaymentList::where('ref_payment_id', $receipt->id)->where('document_type', 2)
                        ->where(function ($q) { $q->whereNull('discount')->orWhere('discount', '!=', 1); })
                        ->orderBy('id')->value('title') ?: 'ค่าเช่าห้องรายวัน';
            $this->createReceiptIncome($receipt, $label, $receipt->ref_room_id);
        }
    }

    // สร้างใบเสร็จ 2 ใบของบิลค่าห้องรายวัน (payment_format 2 = ตัดยอดตามรายการ) + รายรับ ; คืน [receipt_id, receipt_id]
    //   $defer_ota = true (การจองรายวัน) → ใบที่ชำระผ่าน Agoda/Expedia/Airbnb ยังไม่ลงรายรับ (ลงตอนเช็คอิน)
    private function dayReserveSplitReceipts(Request $request, RentBill $bill, $title, $renter_id, array $slips, $defer_ota = false)
    {
        $bill->unsetRelation('payment_list');
        $net = round((float) $bill->total_amount, 2);
        $a1 = round((float) ($request->split_amount[$bill->ref_room_id] ?? 0), 2);
        $parts = [
            1 => ['amount' => $a1, 'channel' => $request->payment_channel, 'bank' => $request->ref_bank_id],
            2 => ['amount' => round($net - $a1, 2), 'channel' => $request->payment_channel_2, 'bank' => $request->ref_bank_id_2],
        ];
        try { $payment_date = Carbon::createFromFormat('d/m/Y', trim((string) $request->payment_date))->format('Y-m-d'); }
        catch (\Exception $e) { $payment_date = date('Y-m-d'); }

        $ids = [];
        foreach ($parts as $no => $p) {
            $receipt = new Receipt;
            $receipt->initial_bill = 1;
            $receipt->ref_occupancy_id = $bill->ref_occupancy_id;
            $receipt->receipt_number = $this->generateReceiptCode();
            $receipt->ref_room_id = $bill->ref_room_id;
            $receipt->ref_rent_bill_id = $bill->id;
            $receipt->ref_contract_id = $bill->ref_contract_id;
            $receipt->ref_renter_id = $renter_id;
            $receipt->payment_format = 2; // ตัดยอดตามรายการในใบเสร็จ (ใบละส่วน)
            $receipt->payment_channel = $p['channel'];
            $receipt->ref_bank_id = (int) $p['channel'] === 1 ? null : ($p['bank'] ?: null);
            $receipt->transfer_time = $no === 1 ? $request->transfer_time : null;
            $receipt->payment_date = $payment_date;
            $receipt->amount = $p['amount'];
            $receipt->ref_type_id = 1;
            $receipt->ref_status_id = 5;
            $receipt->evidence_of_money_transfer = $slips[$no] ?? '';
            $receipt->ref_user_id = Auth::id();
            $receipt->remark = $request->payment_remark ?? '';
            $receipt->save();

            $pl = new PaymentList;
            $pl->title = $title." (แยกชำระ ใบที่ $no/2)";
            $pl->price = $p['amount'];
            $pl->ref_payment_id = $receipt->id;
            $pl->document_type = 2;
            $pl->save();

            if (!($defer_ota && self::isOtaChannel($p['channel']))) {
                $this->createReceiptIncome($receipt, $pl->title, $bill->ref_room_id);
            }

            $ids[] = $receipt->id;
        }
        return $ids;
    }

    public function day_reserve(Request $request)
    {
        // return $request;
        $booking_date = Carbon::createFromFormat('d/m/Y', $request->booking_date)->format('Y-m-d');
        $payment_received_date = Carbon::createFromFormat('d/m/Y', $request->booking_date)->format('Y-m-d');
        $this->validateEntertain($request); // ค่าเอ็นเตอร์เทน — ตรวจก่อนเขียนข้อมูล
        $entertain_occupancies = []; // room_id => occupancy_id สำหรับผูกค่าเอ็นเตอร์เทน

        // จองรายวัน: เบอร์โทร/เลขบัตร ไม่บังคับกรอก
        // renters/contracts คอลัมน์ phone, id_card_number เป็น NOT NULL → ค่าว่างเก็บเป็น '' แทน null (ไม่งั้น insert error)
        $has_id_card = $request->filled('id_card_number');
        $request->merge([
            'phone' => $request->phone ?? '',
            'id_card_number' => $request->id_card_number ?? '',
        ]);

        try{
            // return 123;
            // ไม่กรอกเลขบัตร → ข้ามเช็คบัญชีดำ/เลขบัตรซ้ำ (ไม่งั้นจะไปเจอผู้เช่าคนอื่นที่เลขบัตรว่างเหมือนกัน)
            $blacklist_message = $this->blacklist_message($request->id_card_number, 'จอง');
            if ($blacklist_message) {
                return response()->json([
                    'status' => false,
                    'message' => $blacklist_message
                ]);
            }

            // ห้องที่เลือกต้องไม่ทับการจองเดิม (วันชนขอบก็ไม่ได้) — ด่านฝั่ง server ซ้ำกับที่ฟอร์มเช็ค
            $overlap_message = $this->reserveOverlapMessage($request);
            if ($overlap_message) {
                return response()->json([
                    'status' => false,
                    'message' => $overlap_message
                ]);
            }

            // แยกชำระ 2 ใบ (จ่ายพร้อมกัน) — ตรวจยอดก่อนเขียนข้อมูล
            $split = (int) $request->split_pay === 1;
            if ($split && ($split_message = $this->dayReserveSplitError($request))) {
                return response()->json([
                    'status' => false,
                    'message' => $split_message
                ]);
            }

            $renter_check = $has_id_card ? Renter::where('id_card_number', $request->id_card_number)->first() : null;
            if ($renter_check) {
                if ($renter_check->prefix != $request->prefix || $renter_check->name != $request->name || $renter_check->surname != $request->surname) {
                    return response()->json([
                        'status' => false,
                        'message' => 'บุคคลนี้ไม่สามารถ จอง ได้ เนื่องจาก เลขบัตรประชาชน/Passport* ซ้ำกับผู้ใช้ ปัจจุบัน '.$renter_check->prefix.' '.$renter_check->name.' '.$renter_check->surname
                    ]);
                }
            }
            // สลิปใบเสร็จที่ 1/2 ของการแยกชำระ — ย้ายไฟล์ครั้งเดียว ใช้ร่วมทุกห้อง
            $split_slips = $split ? $this->dayReserveSplitSlips($request) : [];

            $renter = new Renter;
            $renter->ref_branch_id  =  session("branch_id");
            $renter->prefix  =  $request->prefix;
            $renter->name  =  $request->name;
            $renter->surname  =  $request->surname;
            $renter->phone  =  $request->phone;
            $renter->id_card_number  =  $request->id_card_number;
            $renter->address  =  $request->address;
            $renter->ref_subdistrict_id  =  $request->ref_subdistrict_id;
            $renter->ref_district_id  =  $request->ref_district_id;
            $renter->ref_province_id  =  $request->ref_province_id;
            $renter->zipcode  =  $request->zipcode;
            $renter->birthdate  =  $this->parseBirthdate($request);
            $renter->booking_date  =  $booking_date;
            $renter->booking_channel  =  $request->booking_channel;
            $renter->booking_number  =  $request->booking_number; // เลขการจอง (ฟอร์มจองรายวัน)
            $renter->id_card_image  =  $this->storeIdCardImage($request);
            $renter->save();

            $receipt_id = [];

$month = date('m');
$year = date('Y');
$check_last_inv = "INV$year$month";
// ดึงเลขล่าสุดครั้งเดียว
$latestInvoice = RentBill::where('invoice_number', 'LIKE', $check_last_inv.'%')
                                    ->whereRaw('LENGTH(invoice_number) = ?', [strlen($check_last_inv) + 6]) // เฉพาะเลขรูปแบบระบบ INVปปปปดด+6 หลัก (เลขนำเข้าที่สั้นกว่า เช่น INV202612001 ไม่ให้ปนตัวนับ)
                            ->lockForUpdate() // 🔒 สำคัญมาก
                            ->latest('id')
                            ->first();

$sequence = $latestInvoice
    ? (int) substr($latestInvoice->invoice_number, -6)
    : 0;


            if($request->select_channel == 1){
                // return $request->room_text_id;
                // $room_text_id = explode(',', preg_replace('/\s+/', '', $request->room_text_id));
                $room_all = Room::whereIn('id', $request->room_text_id)->get();
                
                foreach($room_all as $r_n){
                        // return $request->room[$r_n->id]['rent_room_day'];
                // return 456789;
                
                        //////////////////////////////////////////////////////

                        $occupancy = new Occupancy;
                        $occupancy->ref_room_id  =  $r_n->id;
                        $occupancy->booking_type  =  1;
                        $occupancy->status  =  1;
                        $occupancy->save();
                        $entertain_occupancies[$r_n->id] = $occupancy->id;

                        // $occupancy->id = Room::orderBy('ref_occupancy_id', 'DESC')->first()->ref_occupancy_id + 1;

                // return $request->room[$r_n->id]['start_stay_date'];
                        $start_stay_date = Carbon::createFromFormat('d/m/Y', $request->room[$r_n->id]['start_stay_date'])->format('Y-m-d');
                        $end_stay_date = Carbon::createFromFormat('d/m/Y', $request->room[$r_n->id]['end_stay_date'])->format('Y-m-d');
                        // $advance_notice_date = Carbon::createFromFormat('d/m/Y', $request->room[$r_n->id]['advance_notice_date'])->format('Y-m-d');

                        $r_f_r = new RoomForRents;
                        // $r_f_r->date_stay  =  $date_stay;
                        $r_f_r->ref_occupancy_id  =  $occupancy->id;
                        $r_f_r->start_stay_date  =  $start_stay_date;
                        $r_f_r->end_stay_date  =  $end_stay_date;
                        $r_f_r->period  =  $request->room[$r_n->id]['period'];
                        $r_f_r->period_day  =  $request->room[$r_n->id]['period_day'];
                        // $r_f_r->advance_notice_date  =  $advance_notice_date;
                        $r_f_r->ref_room_id  =  $r_n->id;
                        $r_f_r->ref_floor_id  =  $r_n->ref_floor_id;
                        $r_f_r->ref_building_id  =  $r_n->floor->ref_building_id;
                        $r_f_r->ref_branch_id  =  session("branch_id");
                        $r_f_r->ref_renter_id  =  $renter->id;
                        $r_f_r->ref_user_id  =  Auth::id();
                        $r_f_r->deposit  =  preg_replace('/\D/', '', $request->deposit);
                        $r_f_r->payment_method  =  $request->payment_channel;
                        $r_f_r->payment_received_date  =  $payment_received_date;

                        if($r_n->status != 0){ // ถ้าห้องไม่ว่าง (เช็คอินแล้ว) → จองซ้อนได้
                            $r_f_r->status  =  2; // จองซ้อน ยังไม่ถึงวันที่เข้าพัก
                        }

                        $r_f_r->save();
                        
                        $update_room = Room::find($r_n->id);
                        
                        if($r_n->status == 0){ // ถ้าห้องไม่ว่าง
                            $update_room->status  =  1;
                            $update_room->booking_type  =  1;
                            $update_room->ref_occupancy_id  =  $occupancy->id;
                            $update_room->save();
                        }
                        

                        $contract = new Contract;

                        $contract->ref_renter_id  =  $renter->id;
                        $contract->ref_occupancy_id  =  $occupancy->id;
                        // $contract->homeland  =  $request->homeland;
                        $contract->phone  =  $request->phone;
                        $contract->id_card_number  =  $request->id_card_number; 
                        $contract->address  =  $renter->fullThaiAddress();
                        $contract->contract_date  =  $start_stay_date;
                        $contract->period  =  $request->room[$r_n->id]['period_day'];
                        $contract->contract_end_date  =  $end_stay_date;
                        $contract->remark  =  $request->remark ?? '';

                        $contract->ref_room_id  =  $r_n->id;

                        $contract->security_deposit  = 0;
                        
                        $contract->deduction_booking_amount  =  0;
                        $contract->deduction_booking_date  =  null;
                        $contract->receipt_no  =  null;

                        $contract->water_meter_start_living  =  0;
                        $contract->electricity_meter_start_living  =  0;
                        $contract->save();
                        ////////////////////////////////////////////////////////////////////

                        // $prevMonth = (int)date('m') - 1;
                        // $prevYear = (int)date('Y');

                        // if ($prevMonth < 1) {
                        //     $prevMonth = 12;
                        //     $prevYear -= 1;
                        // }

                        // $prevMonth = str_pad($prevMonth, 2, '0', STR_PAD_LEFT);

                        
                        // // $meterPrevious = Meter::where('ref_room_id', $room->id)->where('month', $prevMonth)->where('year', $prevYear)->first();
                        

                        // $prevMonth = str_pad($prevMonth, 2, '0', STR_PAD_LEFT);



                        $cidrr = new CheckInDayRoomRent;
                        $cidrr->ref_occupancy_id  =  $occupancy->id;
                        $cidrr->rent_room_day  =  $request->room[$r_n->id]['rent_room_day'];
                        $cidrr->ref_room_id  =  $r_n->id;
                        $cidrr->save();

                        $rent_room_day = $request->room[$r_n->id]['rent_room_day'];
                        //////////////////////////////////////////////////////

                        $r_b_room = new RentBill;  // สร้างบิลค่าเช่าห้อง สำหรับ Test
                        $r_b_room->initial_bill  =  1;
                        $r_b_room->ref_occupancy_id  =  $occupancy->id;
                        $r_b_room->ref_room_for_rent_id  =  $r_f_r->id;
                        $r_b_room->month  =  date('m', strtotime($start_stay_date));
                        $r_b_room->year  =  date('Y', strtotime($start_stay_date));
                        $r_b_room->electricity_unit  =  0;
                        $r_b_room->electricity_amount  =  0;
                        $r_b_room->water_unit  =  0;
                        $r_b_room->water_amount  =  0;
                        
$sequence++;

    $invoiceCode = 'INV'. $year
                        . str_pad($month, 2, '0', STR_PAD_LEFT)
                        . str_pad($sequence, 6, '0', STR_PAD_LEFT);

                        $r_b_room->invoice_number =  $invoiceCode;
                        $r_b_room->ref_room_id =  $r_n->id;
                        $r_b_room->ref_contract_id =  $contract->id;
                        $r_b_room->ref_status_id =  5; // 5 = ชำระเงินแล้ว
                        $r_b_room->ref_type_id =  1; // 1 = ค่าเช่าห้อง
                        $r_b_room->ref_user_id =  Auth::id();
                        $r_b_room->save();

                        $pay_list = new PaymentList; // สร้างรายการ ค่าห้อง
                        $pay_list->title  =  "ค่าเช่าห้องรายวัน (Room rate) $update_room->name วันที่ ".$request->room[$r_n->id]['start_stay_date'] .'-'. $request->room[$r_n->id]['end_stay_date'];
                        $pay_list->price  =  $request->room[$r_n->id]['rent_room_day']*$request->room[$r_n->id]['period_day'];
                        $pay_list->ref_payment_id  =  $r_b_room->id;
                        $pay_list->document_type  =  1;
                        $pay_list->save();
                        
                        //////////////////////////////////////////////////////
                        if(@$request->room[$r_n->id]['discounts']){
                            foreach($request->room[$r_n->id]['discounts'] as $discounts){
                            $discounts = $this->perNightDiscount($discounts, $request->room[$r_n->id]['period_day']); // ส่วนลดรายวัน = ส่วนลดต่อคืน × จำนวนคืน
                                $ciddl = new CheckInDayDiscountList;
                                $ciddl->title  =  $discounts['detail'];
                                $ciddl->price  =  $discounts['amount'];
                                $ciddl->ref_check_in_day_room_rent_id  =  $cidrr->id;
                                $ciddl->save();

                                $pay_list = new PaymentList; // สร้างรายการ ค่าห้อง
                                $pay_list->title  =  $discounts['detail'];
                                $pay_list->price  =  $discounts['amount'];
                                $pay_list->ref_payment_id  =  $r_b_room->id;
                                $pay_list->document_type  =  1;
                                $pay_list->discount  =  1;
                                $pay_list->save();

                                // $rent_room_day += $discounts['amount'];

                            }
                        }
                        
                        $update_r_1 = RentBill::find($r_b_room->id);
                        $update_r_1->total = $update_r_1->total_amount;
                        $update_r_1->save();
                        // return 333;

                        // แยกชำระ 2 ใบ (จ่ายพร้อมกัน) → ใบเสร็จ 2 ใบ แทนใบเดียวด้านล่าง ; receipt_id = "id1,id2" (พิมพ์ทั้ง 2 ใบ)
                        if ($split) {
                            $split_ids = $this->dayReserveSplitReceipts($request, $update_r_1,
                                "ค่าเช่าห้องรายวัน (Room rate) $update_room->name วันที่ ".$request->room[$r_n->id]['start_stay_date'] .'-'. $request->room[$r_n->id]['end_stay_date'],
                                $renter->id, $split_slips, true); // จองรายวัน: OTA ลงรายรับตอนเช็คอิน
                            $receipt_id[] = ['receipt_id' => implode(',', $split_ids), 'occupancy_id' => $occupancy->id];
                            continue;
                        }

                        // ชำระเงินค่าจอง
                        $image_name = "";
                        if($request->payment_channel == 1){
                            $payment_date = Carbon::createFromFormat('d/m/Y', $request->payment_date)->format('Y-m-d');
                        }else{
                            $payment_date = Carbon::createFromFormat('d/m/Y', trim($request->payment_date))->format('Y-m-d');
                            
                            if($request->file('evidence_of_money_transfer')){
                                $request->validate([
                                    'evidence_of_money_transfer' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
                                ],[
                                    'evidence_of_money_transfer.required' => 'กรุณาเลือกรูปภาพ',
                                    'evidence_of_money_transfer.image' => 'ไฟล์ที่เลือกต้องเป็นรูปภาพเท่านั้น',
                                    'evidence_of_money_transfer.mimes' => 'รูปภาพต้องเป็นไฟล์ประเภท: jpeg, png, jpg, gif หรือ webp',
                                    'evidence_of_money_transfer.max' => 'ขนาดไฟล์รูปภาพต้องไม่เกิน 2MB',
                                ]);
                                $file = $request->file('evidence_of_money_transfer');
                                $nameExtension = $file->getClientOriginalName();
                                $extension = pathinfo($nameExtension, PATHINFO_EXTENSION);
                                $img_name = pathinfo($nameExtension, PATHINFO_FILENAME);
                                $path = "upload/receipt/";
                                $image_name = $img_name.rand().'.'.$extension;
                            }
                        }
                        $receipt = new Receipt;
                        $receipt->initial_bill  =  1;
                        $receipt->ref_occupancy_id  =  $occupancy->id;
                        $receipt->receipt_number =  $this->generateReceiptCode();
                        $receipt->ref_room_id  =  $r_n->id;
                        $receipt->ref_rent_bill_id  =  $r_b_room->id;
                        // $receipt->ref_contract_id  =  '';
                        $receipt->ref_renter_id  =  $renter->id;
                        $receipt->payment_format  =  1; // รูปแบบชำระเงิน 1=เงินสด / 2=โอนเงิน
                        $receipt->payment_channel  =  $request->payment_channel;
                        $receipt->ref_bank_id  =  $request->ref_bank_id ?? null;
                        $receipt->transfer_time  =  $request->transfer_time;
                        $receipt->payment_date  =  $payment_date;
                        $receipt->amount  =  $request->room[$r_n->id]['rent_room_day']*$request->room[$r_n->id]['period_day'];
                        $receipt->ref_type_id  =  1;
                        $receipt->ref_status_id  =  5;
                        $receipt->evidence_of_money_transfer  =  $image_name;
                        $receipt->ref_user_id =  Auth::id();
                        $receipt->remark  =  $request->payment_remark ?? ''; // หมายเหตุการชำระเงินจากฟอร์ม
                        $receipt->save();

                            
                        $payment_list = new PaymentList;
                        $payment_list->title  =  "ค่าเช่าห้องรายวัน (Room rate) $update_room->name วันที่ ".$request->room[$r_n->id]['start_stay_date'] ."-". $request->room[$r_n->id]['end_stay_date'];
                        $payment_list->price  =  $request->room[$r_n->id]['rent_room_day']*$request->room[$r_n->id]['period_day'];
                        $payment_list->ref_payment_id  =  $receipt->id;
                        $payment_list->document_type  =  2;     //  1 = rent_bill
                        $payment_list->save();
                        
                        //////////////////////////////////////////////////////
                        if(@$request->room[$r_n->id]['discounts']){
                            foreach($request->room[$r_n->id]['discounts'] as $discounts){
                            $discounts = $this->perNightDiscount($discounts, $request->room[$r_n->id]['period_day']); // ส่วนลดรายวัน = ส่วนลดต่อคืน × จำนวนคืน

                                $payment_list = new PaymentList;
                                $payment_list->title  =  $discounts['detail'];
                                $payment_list->price  =  $discounts['amount'];
                                $payment_list->ref_payment_id  =  $receipt->id;
                                $payment_list->document_type  =  2;     //  1 = rent_bill
                                $payment_list->discount  =  1;
                                $payment_list->save();

                            }
                        }

                        // Agoda / Expedia / Airbnb → ยังไม่ลงรายรับ (ลงตอนเช็คอิน: createDeferredOtaIncome)
                        if (!self::isOtaChannel($receipt->payment_channel)) {
                        $expenses = new IncomeExpenses;
                        $expenses->type  =  1;
                        $expenses->label  =  "ค่าเช่าห้องรายวัน (Room rate) $update_room->name วันที่ ".$request->room[$r_n->id]['start_stay_date'] ."-". $request->room[$r_n->id]['end_stay_date'];
                        $expenses->amount  =  0;
                        $expenses->date  =  Carbon::now();
                        $expenses->ref_room_id  =  $r_n->id;
                        $expenses->ref_category_id  =  0;
                        $expenses->name  =  $receipt->renter->fullName();
                        $expenses->address  =  $receipt->renter->fullThaiAddress();
                        $expenses->id_card_number  =  $receipt->renter->id_card_number;
                        $expenses->branch  =  0;
                        $expenses->phone  =  $receipt->renter->phone;
                        $expenses->remark  =  0;
                        $expenses->ref_user_id  =  Auth::id();
                        $expenses->ref_receipt_id  =  $receipt->id;
                        $expenses->ref_branch_id  =  session("branch_id");
                        $expenses->save();
                        }

                        if(@$file) $file->move($path, $image_name);

                        $receipt_id[] = ['receipt_id' => $receipt->id, 'occupancy_id' => $occupancy->id];

                }
            }else{
                foreach($request->buildings as $key => $building){
                    foreach($building as $key_2 => $floor){
                        foreach($floor as $room){
                            // return $request->room[$room]['rent_room_day'];
                        //////////////////////////////////////////////////////

                            $occupancy = new Occupancy;
                            $occupancy->ref_room_id  =  $room;
                            $occupancy->booking_type  =  1;
                            $occupancy->status  =  1;
                            $occupancy->save();
                            $entertain_occupancies[$room] = $occupancy->id;

                            $start_stay_date = Carbon::createFromFormat('d/m/Y', $request->room[$room]['start_stay_date'])->format('Y-m-d');
                            $end_stay_date = Carbon::createFromFormat('d/m/Y', $request->room[$room]['end_stay_date'])->format('Y-m-d');
                            // $advance_notice_date = Carbon::createFromFormat('d/m/Y', $request->room[$room]['advance_notice_date'])->format('Y-m-d');

                            $update_room = Room::find($room);

                            $r_f_r = new RoomForRents;
                            // $r_f_r->date_stay  =  $date_stay;
                            $r_f_r->ref_occupancy_id  =  $occupancy->id;
                            $r_f_r->start_stay_date  =  $start_stay_date;
                            $r_f_r->end_stay_date  =  $end_stay_date;
                            $r_f_r->period  =  $request->room[$room]['period'];
                            // $r_f_r->advance_notice_date  =  $advance_notice_date;
                            $r_f_r->ref_room_id  =  $room;
                            $r_f_r->ref_floor_id  =  $key_2;
                            $r_f_r->ref_building_id  =  $key;
                            $r_f_r->ref_branch_id  =  session("branch_id");
                            $r_f_r->ref_renter_id  =  $renter->id;
                            $r_f_r->ref_user_id  =  Auth::id();
                            $r_f_r->deposit  =  preg_replace('/\D/', '', $request->deposit);
                            $r_f_r->payment_method  =  $request->payment_channel;
                            $r_f_r->payment_received_date  =  $payment_received_date;
                            
                            if($update_room->status != 0){ // ถ้าห้องไม่ว่าง (เช็คอินแล้ว) → จองซ้อนได้
                                $r_f_r->status  =  2; // จองซ้อน ยังไม่ถึงวันที่เข้าพัก
                            }

                            $r_f_r->save();

                            //////////////////////////////////////////////////////
                            $cidrr = new CheckInDayRoomRent;
                            $cidrr->ref_occupancy_id  =  $occupancy->id;
                            $cidrr->rent_room_day  =  $request->room[$room]['rent_room_day'];
                            $cidrr->ref_room_id  =  $room;
                            $cidrr->save();
                            //////////////////////////////////////////////////////

                            // $update_room = Room::find($r_n->id);
                            
                            if($update_room->status == 0){ // ถ้าห้องไม่ว่าง
                                $update_room->status  =  1;
                                $update_room->booking_type  =  1;
                                $update_room->ref_occupancy_id  =  $occupancy->id;
                                $update_room->save();
                            }

                            ////////////////////////////////////////////////////////////////////
                            $contract = new Contract;

                            $contract->ref_renter_id  =  $renter->id;
                            $contract->ref_occupancy_id  =  $occupancy->id;
                            $contract->phone  =  $request->phone;
                            $contract->id_card_number  =  $request->id_card_number; 
                            $contract->address  =  $request->address;
                            $contract->contract_date  =  $start_stay_date;
                            $contract->period  =  $request->room[$room]['period_day'];
                            $contract->contract_end_date  =  $end_stay_date;
                            $contract->remark  =  $request->remark ?? '';

                            $contract->ref_room_id  =  $room;

                            $contract->security_deposit  = 0;
                            
                            $contract->deduction_booking_amount  =  0;
                            $contract->deduction_booking_date  =  null;
                            $contract->receipt_no  =  null;

                            $contract->water_meter_start_living  =  0;
                            $contract->electricity_meter_start_living  =  0;
                            $contract->save();
                            ////////////////////////////////////////////////////////////////////

                            // $prevMonth = (int)date('m') - 1;
                            // $prevYear = (int)date('Y');

                            // if ($prevMonth < 1) {
                            //     $prevMonth = 12;
                            //     $prevYear -= 1;
                            // }

                            // $prevMonth = str_pad($prevMonth, 2, '0', STR_PAD_LEFT);

                            
                            // // $meterPrevious = Meter::where('ref_room_id', $room->id)->where('month', $prevMonth)->where('year', $prevYear)->first();
                            

                            // $prevMonth = str_pad($prevMonth, 2, '0', STR_PAD_LEFT);

                            $r_b_room = new RentBill;  // สร้างบิลค่าเช่าห้อง สำหรับ Test
                            $r_b_room->initial_bill  =  1;
                            $r_b_room->ref_occupancy_id  =  $occupancy->id;
                            $r_b_room->ref_room_for_rent_id  =  $r_f_r->id;
                            $r_b_room->month  =  date('m', strtotime($start_stay_date));
                            $r_b_room->year  =  date('Y', strtotime($start_stay_date));
                            $r_b_room->electricity_unit  =  0;
                            $r_b_room->electricity_amount  =  0;
                            $r_b_room->water_unit  =  0;
                            $r_b_room->water_amount  =  0;
$sequence++;

    $invoiceCode = 'INV'. $year
                        . str_pad($month, 2, '0', STR_PAD_LEFT)
                        . str_pad($sequence, 6, '0', STR_PAD_LEFT);

                            $r_b_room->invoice_number =  $invoiceCode;
                            $r_b_room->ref_room_id =  $room;
                            $r_b_room->ref_contract_id =  $contract->id;
                            $r_b_room->ref_status_id =  5; // 5 = ชำระเงินแล้ว
                            $r_b_room->ref_type_id =  1; // 1 = ค่าเช่าห้อง
                            $r_b_room->ref_user_id =  Auth::id();
                            $r_b_room->save();

                            $pay_list = new PaymentList; // สร้างรายการ ค่าห้อง
                            $pay_list->title  =  "ค่าเช่าห้องรายวัน (Room rate) $update_room->name วันที่ ".$request->room[$room]['start_stay_date'] .'-'. $request->room[$room]['end_stay_date'];
                            $pay_list->price  =  $request->room[$room]['rent_room_day']*$request->room[$room]['period_day'];;
                            $pay_list->ref_payment_id  =  $r_b_room->id;
                            $pay_list->document_type  =  1;
                            $pay_list->save();
                            
                            //////////////////////////////////////////////////////
                            if(@$request->room[$room]['discounts']){
                                foreach($request->room[$room]['discounts'] as $discounts){
                                    $discounts = $this->perNightDiscount($discounts, $request->room[$room]['period_day']); // ส่วนลดรายวัน = ส่วนลดต่อคืน × จำนวนคืน
                                    $ciddl = new CheckInDayDiscountList;
                                    $ciddl->title  =  $discounts['detail'];
                                    $ciddl->price  =  $discounts['amount'];
                                    $ciddl->ref_check_in_day_room_rent_id  =  $cidrr->id;
                                    $ciddl->save();

                                    $pay_list = new PaymentList; // สร้างรายการ ค่าห้อง
                                    $pay_list->title  =  $discounts['detail'];
                                    $pay_list->price  =  $discounts['amount'];
                                    $pay_list->ref_payment_id  =  $r_b_room->id;
                                    $pay_list->document_type  =  1;
                                    $pay_list->discount  =  1;
                                    $pay_list->save();

                                    // $rent_room_day += $discounts['amount'];

                                }
                            }
                            
                            $update_r_1 = RentBill::find($r_b_room->id);
                            $update_r_1->total = $update_r_1->total_amount;
                            $update_r_1->save();
                            // return 333;

                            // แยกชำระ 2 ใบ (จ่ายพร้อมกัน) → ใบเสร็จ 2 ใบ แทนใบเดียวด้านล่าง ; receipt_id = "id1,id2" (พิมพ์ทั้ง 2 ใบ)
                            if ($split) {
                                $split_ids = $this->dayReserveSplitReceipts($request, $update_r_1,
                                    "ค่าเช่าห้องรายวัน (Room rate) $update_room->name วันที่ ".$request->room[$room]['start_stay_date'] .'-'. $request->room[$room]['end_stay_date'],
                                    $renter->id, $split_slips, true); // จองรายวัน: OTA ลงรายรับตอนเช็คอิน
                                $receipt_id[] = ['receipt_id' => implode(',', $split_ids), 'occupancy_id' => $occupancy->id];
                                continue;
                            }

                            // ชำระเงินค่าจอง
                            $image_name = "";
                            if($request->payment_channel == 1){
                                $payment_date = Carbon::createFromFormat('d/m/Y', $request->payment_date)->format('Y-m-d');
                            }else{
                                $payment_date = Carbon::createFromFormat('d/m/Y', trim($request->payment_date))->format('Y-m-d');
                                
                                if($request->file('evidence_of_money_transfer')){
                                    $request->validate([
                                        'evidence_of_money_transfer' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
                                    ],[
                                        'evidence_of_money_transfer.required' => 'กรุณาเลือกรูปภาพ',
                                        'evidence_of_money_transfer.image' => 'ไฟล์ที่เลือกต้องเป็นรูปภาพเท่านั้น',
                                        'evidence_of_money_transfer.mimes' => 'รูปภาพต้องเป็นไฟล์ประเภท: jpeg, png, jpg, gif หรือ webp',
                                        'evidence_of_money_transfer.max' => 'ขนาดไฟล์รูปภาพต้องไม่เกิน 2MB',
                                    ]);
                                    $file = $request->file('evidence_of_money_transfer');
                                    $nameExtension = $file->getClientOriginalName();
                                    $extension = pathinfo($nameExtension, PATHINFO_EXTENSION);
                                    $img_name = pathinfo($nameExtension, PATHINFO_FILENAME);
                                    $path = "upload/receipt/";
                                    $image_name = $img_name.rand().'.'.$extension;
                                }
                            }
                            $receipt = new Receipt;
                            $receipt->initial_bill  =  1;
                            $receipt->ref_occupancy_id  =  $occupancy->id;
                            $receipt->receipt_number =  $this->generateReceiptCode();
                            $receipt->ref_room_id  =  $room;
                            $receipt->ref_rent_bill_id  =  $r_b_room->id;
                            // $receipt->ref_contract_id  =  '';
                            $receipt->ref_renter_id  =  $renter->id;
                            $receipt->payment_format  =  1; // รูปแบบชำระเงิน 1=เงินสด / 2=โอนเงิน
                            $receipt->payment_channel  =  $request->payment_channel;
                            $receipt->ref_bank_id  =  $request->ref_bank_id ?? null;
                            $receipt->transfer_time  =  $request->transfer_time;
                            $receipt->payment_date  =  $payment_date;
                            $receipt->amount  =  $request->room[$room]['rent_room_day']*$request->room[$room]['period_day'];
                            $receipt->ref_type_id  =  1;
                            $receipt->ref_status_id  =  5;
                            $receipt->evidence_of_money_transfer  =  $image_name;
                            $receipt->ref_user_id =  Auth::id();
                            $receipt->remark  =  $request->payment_remark ?? ''; // หมายเหตุการชำระเงินจากฟอร์ม
                            $receipt->save();

                               
                            $payment_list = new PaymentList;
                            $payment_list->title  =  "ค่าเช่าห้องรายวัน (Room rate) $update_room->name วันที่ ".$request->room[$room]['start_stay_date'] ."-". $request->room[$room]['end_stay_date'];
                            $payment_list->price  =  $request->room[$room]['rent_room_day']*$request->room[$room]['period_day'];
                            $payment_list->ref_payment_id  =  $receipt->id;
                            $payment_list->document_type  =  2;     //  1 = rent_bill
                            $payment_list->save();

                        //////////////////////////////////////////////////////
                            if(@$request->room[$room]['discounts']){
                                foreach($request->room[$room]['discounts'] as $discounts){
                                    $discounts = $this->perNightDiscount($discounts, $request->room[$room]['period_day']); // ส่วนลดรายวัน = ส่วนลดต่อคืน × จำนวนคืน

                                    $payment_list = new PaymentList;
                                    $payment_list->title  =  $discounts['detail'];
                                    $payment_list->price  =  $discounts['amount'];
                                    $payment_list->ref_payment_id  =  $receipt->id;
                                    $payment_list->document_type  =  2;     //  1 = rent_bill
                                    $payment_list->discount  =  1;
                                    $payment_list->save();

                                }
                            }
                            // Agoda / Expedia / Airbnb → ยังไม่ลงรายรับ (ลงตอนเช็คอิน: createDeferredOtaIncome)
                            if (!self::isOtaChannel($receipt->payment_channel)) {
                            $expenses = new IncomeExpenses;
                            $expenses->type  =  1;
                            $expenses->label  =  "ค่าเช่าห้องรายวัน (Room rate) $update_room->name วันที่ ".$request->room[$room]['start_stay_date'] ."-". $request->room[$room]['end_stay_date'];
                            $expenses->amount  =  0;
                            $expenses->date  =  Carbon::now();
                            $expenses->ref_room_id  =  $room;
                            $expenses->ref_category_id  =  0;
                            $expenses->name  =  $receipt->renter->fullName();
                            $expenses->address  =  $receipt->renter->fullThaiAddress();
                            $expenses->id_card_number  =  $receipt->renter->id_card_number;
                            $expenses->branch  =  0;
                            $expenses->phone  =  $receipt->renter->phone;
                            $expenses->remark  =  0;
                            $expenses->ref_user_id  =  Auth::id();
                            $expenses->ref_receipt_id  =  $receipt->id;
                            $expenses->ref_branch_id  =  session("branch_id");
                            $expenses->save();
                            }

                            if(@$file) $file->move($path, $image_name);

                            // $receipt_id[] = $receipt->id;
                            
                            $receipt_id[] = ['receipt_id' => $receipt->id, 'occupancy_id' => $occupancy->id];
                            // $receipt_id[] = ['occupancy_id'] = $occupancy->id;

                        }
                    }
                }
            }
            // ค่าเอ็นเตอร์เทน (รายจ่ายของห้อง) — ถ้าเปิดฟอร์มไว้
            $this->createEntertainExpense($request, $entertain_occupancies, $renter);

            DB::commit();
            return $receipt_id;
        } catch (QueryException $err) {
            DB::rollBack();
            throw $err; // ย้อนข้อมูลแล้วโยนต่อ → ajax ได้ 500 (error handler ของหน้าเว็บ) เหมือนเดิม
        }
        //
    }
    // จองห้อง
    public function store(Request $request)
    {
        // ลูกค้าบริษัทไม่บังคับเลขบัตร → ค่าว่างเก็บเป็น '' (renters/contracts.id_card_number เป็น NOT NULL)
        $request->merge(['id_card_number' => $request->id_card_number ?? '']);
        // return 123;
        $booking_date = Carbon::createFromFormat('d/m/Y', $request->booking_date)->format('Y-m-d');
        $payment_received_date = Carbon::createFromFormat('d/m/Y', $request->booking_date)->format('Y-m-d');
    
        try{
            // return 123;
            $blacklist_message = $this->blacklist_message($request->id_card_number, 'จอง');
            if ($blacklist_message) {
                return response()->json([
                    'status' => false,
                    'message' => $blacklist_message
                ]);
            }

            // ห้องที่เลือกต้องไม่ทับการจองเดิม (วันชนขอบก็ไม่ได้) — ด่านฝั่ง server ซ้ำกับที่ฟอร์มเช็ค
            $overlap_message = $this->reserveOverlapMessage($request);
            if ($overlap_message) {
                return response()->json([
                    'status' => false,
                    'message' => $overlap_message
                ]);
            }

            // เลขบัตรว่าง = ข้ามเช็คซ้ำ ไม่งั้นจะไปเจอผู้เช่าคนอื่นที่เลขบัตรว่างเหมือนกัน
            $renter_check = trim((string) $request->id_card_number) !== '' ? Renter::where('id_card_number', $request->id_card_number)->first() : null;
            if ($renter_check) {
                if ($renter_check->prefix != $request->prefix || $renter_check->name != $request->name || $renter_check->surname != $request->surname) {
                    return response()->json([
                        'status' => false,
                        'message' => 'บุคคลนี้ไม่สามารถ จอง ได้ เนื่องจาก เลขบัตรประชาชน/Passport* ซ้ำกับผู้ใช้ ปัจจุบัน '.$renter_check->prefix.' '.$renter_check->name.' '.$renter_check->surname
                    ]);
                }
            }

            $renter = new Renter;
            $renter->ref_branch_id  =  session("branch_id");
            $renter->prefix  =  $request->prefix;
            $renter->name  =  $request->name;
            $renter->surname  =  $request->surname;
            $renter->phone  =  $request->phone;
            $renter->id_card_number  =  $request->id_card_number;
            $renter->address  =  $request->address;
            $renter->ref_subdistrict_id  =  $request->ref_subdistrict_id;
            $renter->ref_district_id  =  $request->ref_district_id;
            $renter->ref_province_id  =  $request->ref_province_id;
            $renter->zipcode  =  $request->zipcode;
            $renter->birthdate  =  $this->parseBirthdate($request);
            $renter->booking_date  =  $booking_date;
            $renter->booking_channel  =  $request->booking_channel;
            $renter->booking_number  =  $request->booking_number; // เลขการจอง (ฟอร์มจองรายวัน)
            $renter->id_card_image  =  $this->storeIdCardImage($request);
            $renter->save();

            $receipt_id = [];

$month = date('m');
$year = date('Y');
$check_last_inv = "INV$year$month";
// ดึงเลขล่าสุดครั้งเดียว
$latestInvoice = RentBill::where('invoice_number', 'LIKE', $check_last_inv.'%')
                                    ->whereRaw('LENGTH(invoice_number) = ?', [strlen($check_last_inv) + 6]) // เฉพาะเลขรูปแบบระบบ INVปปปปดด+6 หลัก (เลขนำเข้าที่สั้นกว่า เช่น INV202612001 ไม่ให้ปนตัวนับ)
                            ->lockForUpdate() // 🔒 สำคัญมาก
                            ->latest('id')
                            ->first();

$sequence = $latestInvoice
    ? (int) substr($latestInvoice->invoice_number, -6)
    : 0;

            if($request->select_channel == 1){
                // return $request->room_text_id;
                // $room_text_id = explode(',', preg_replace('/\s+/', '', $request->room_text_id));
                $room_all = Room::whereIn('id', $request->room_text_id)->get();
                
                foreach($room_all as $r_n){
                    
                            $occupancy = new Occupancy;
                            $occupancy->ref_room_id  =  $r_n->id;
                            $occupancy->booking_type  =  2;
                            $occupancy->status  =  1;
                            $occupancy->save();
                    // return $request->room[$r_n->id]['start_stay_date'];
                            $start_stay_date = Carbon::createFromFormat('d/m/Y', $request->room[$r_n->id]['start_stay_date'])->format('Y-m-d');
                            $end_stay_date = Carbon::createFromFormat('d/m/Y', $request->room[$r_n->id]['end_stay_date'])->format('Y-m-d');
                            // $advance_notice_date = Carbon::createFromFormat('d/m/Y', $request->room[$r_n->id]['advance_notice_date'])->format('Y-m-d');

                            $r_f_r = new RoomForRents;
                            // $r_f_r->date_stay  =  $date_stay;
                            $r_f_r->ref_occupancy_id  =  $occupancy->id;
                            $r_f_r->start_stay_date  =  $start_stay_date;
                            $r_f_r->end_stay_date  =  $end_stay_date;
                            $r_f_r->period  =  $request->room[$r_n->id]['period'];
                            // $r_f_r->advance_notice_date  =  $advance_notice_date;
                            $r_f_r->ref_room_id  =  $r_n->id;
                            $r_f_r->ref_floor_id  =  $r_n->ref_floor_id;
                            $r_f_r->ref_building_id  =  $r_n->floor->ref_building_id;
                            $r_f_r->ref_branch_id  =  session("branch_id");
                            $r_f_r->ref_renter_id  =  $renter->id;
                            $r_f_r->ref_user_id  =  Auth::id();
                            $r_f_r->deposit  =  preg_replace('/\D/', '', $request->deposit);
                            $r_f_r->payment_method  =  $request->payment_channel;
                            $r_f_r->payment_received_date  =  $payment_received_date;

                            if($r_n->status != 0){ // ถ้าห้องไม่ว่าง (เช็คอินแล้ว) → จองซ้อนได้
                                $r_f_r->status  =  2; // จองซ้อน ยังไม่ถึงวันที่เข้าพัก
                            }

                            $r_f_r->save();
                            $update_room = Room::find($r_n->id);
                            
                            if($r_n->status == 0){ // ถ้าห้องไม่ว่าง
                                $update_room->status  =  1;
                                $update_room->booking_type  =  2;
                                $update_room->ref_occupancy_id  =  $occupancy->id;
                                $update_room->save();
                            }

                            $r_b = new RentBill;
                            $r_b->ref_occupancy_id  =  $occupancy->id;
                            $r_b->ref_room_for_rent_id  =  $r_f_r->id;
                            $r_b->month  =  date('m', strtotime($start_stay_date));
                            $r_b->year  =  date('Y', strtotime($start_stay_date));
                            $r_b->electricity_unit  =  0;
                            $r_b->electricity_amount  =  0;
                            $r_b->water_unit  =  0;
                            $r_b->water_amount  =  0;
                            $r_b->total  =  preg_replace('/\D/', '', $request->deposit);
                            
$sequence++;

$invoiceCode = 'INV'. $year
                    . str_pad($month, 2, '0', STR_PAD_LEFT)
                    . str_pad($sequence, 6, '0', STR_PAD_LEFT);

                            $r_b->invoice_number  =  $invoiceCode;
                            $r_b->ref_room_id =  $r_n->id;
                            $r_b->ref_status_id =  7; //  7 = ค้างชำระ
                            $r_b->ref_type_id =  3;  //  3 ค่าจอง
                            $r_b->ref_user_id =  Auth::id();
                            $r_b->save();

                            // $receipt = new Receipt;
                            // $receipt->receipt_number =  $this->generateReceiptCode();
                            // $receipt->ref_room_id  =  $r_n->id;
                            // $receipt->ref_rent_bill_id  =  1; // รอ
                            // // $receipt->ref_contract_id  =  $request->ref_contract_id;
                            // $receipt->ref_renter_id  =  $renter->id;
                            // $receipt->payment_format  =  1;
                            // $receipt->payment_channel  =  $request->payment_method;
                            // $receipt->payment_date  =  $payment_received_date;
                            // $receipt->amount  =  preg_replace('/\D/', '', $request->deposit);
                            // $receipt->save();
                                
                            $payment_list = new PaymentList;
                            $payment_list->title  =  'เงินประกันห้อง';
                            $payment_list->price  =  preg_replace('/\D/', '', $request->deposit);
                            $payment_list->ref_payment_id  =  $r_b->id;
                            $payment_list->document_type  =  1;     //  1 = rent_bill
                            $payment_list->save();

                            // ชำระเงินค่าจอง
                            $image_name = "";
                            if($request->payment_channel == 1){
                                $payment_date = Carbon::createFromFormat('d/m/Y', $request->payment_date)->format('Y-m-d');
                            }else{
                                $payment_date = Carbon::createFromFormat('d/m/Y', trim($request->payment_date))->format('Y-m-d');
                                
                                if($request->file('evidence_of_money_transfer')){
                                    $request->validate([
                                        'evidence_of_money_transfer' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
                                    ],[
                                        'evidence_of_money_transfer.required' => 'กรุณาเลือกรูปภาพ',
                                        'evidence_of_money_transfer.image' => 'ไฟล์ที่เลือกต้องเป็นรูปภาพเท่านั้น',
                                        'evidence_of_money_transfer.mimes' => 'รูปภาพต้องเป็นไฟล์ประเภท: jpeg, png, jpg, gif หรือ webp',
                                        'evidence_of_money_transfer.max' => 'ขนาดไฟล์รูปภาพต้องไม่เกิน 2MB',
                                    ]);
                                    $file = $request->file('evidence_of_money_transfer');
                                    $nameExtension = $file->getClientOriginalName();
                                    $extension = pathinfo($nameExtension, PATHINFO_EXTENSION);
                                    $img_name = pathinfo($nameExtension, PATHINFO_FILENAME);
                                    $path = "upload/receipt/";
                                    $image_name = $img_name.rand().'.'.$extension;
                                }
                            }
                            $receipt = new Receipt;
                            $receipt->ref_occupancy_id  =  $occupancy->id;
                            $receipt->receipt_number =  $this->generateReceiptCode();
                            $receipt->ref_room_id  =  $r_n->id;
                            $receipt->ref_rent_bill_id  =  $r_b->id;
                            // $receipt->ref_contract_id  =  '';
                            $receipt->ref_renter_id  =  $renter->id;
                            $receipt->payment_format  =  1; // รูปแบบชำระเงิน 1=เงินสด / 2=โอนเงิน
                            $receipt->payment_channel  =  $request->payment_channel;
                            $receipt->ref_bank_id  =  $request->ref_bank_id ?? null;
                            $receipt->transfer_time  =  $request->transfer_time;
                            $receipt->payment_date  =  $payment_date;
                            $receipt->amount  =  $request->deposit;
                            $receipt->ref_type_id  =  3;
                            $receipt->ref_status_id  =  5;
                            $receipt->evidence_of_money_transfer  =  $image_name;
                            $receipt->ref_user_id =  Auth::id();
                            $receipt->remark  =  $request->payment_remark ?? ''; // หมายเหตุการชำระเงินจากฟอร์ม
                            $receipt->save();

                               
                            $payment_list = new PaymentList;
                            $payment_list->title  =  'รับชำระค่าจองห้อง '.$update_room->name;
                            $payment_list->price  =  $request->deposit;
                            $payment_list->ref_payment_id  =  $receipt->id;
                            $payment_list->document_type  =  2;     //  1 = rent_bill
                            $payment_list->save();

                            // foreach($request->payment_list['title'] as $key => $payment_list_title){
                            //     $pay_list = new PaymentList;
                            //     $pay_list->title  =  $payment_list_title;
                            //     $pay_list->price  =  $request->payment_list['price'][$key];
                            //     $pay_list->discount  =  $request->payment_list['discount'][$key] ?? 0;
                            //     $pay_list->ref_payment_id  =  $receipt->id;
                            //     $pay_list->document_type  =  2;
                            //     $pay_list->save();
                            // }

                            $receipt_total_amount = Receipt::where('ref_rent_bill_id', $r_b->id)->where('ref_status_id', '!=', 0)->get()->pluck('total_amount')->sum(); // ไม่รวมใบเสร็จที่ยกเลิก (status 0)
                            $invoice_total_amount = RentBill::find($r_b->id)->total_amount;
                            if($invoice_total_amount == $receipt_total_amount){
                                $r_b = RentBill::find($r_b->id);
                                $r_b->ref_status_id =  5; //  5 = ชำระแล้ว
                                $r_b->save();
                            }
                            $expenses = new IncomeExpenses;
                            $expenses->type  =  1;
                            $expenses->label  =  "ใบเสร็จค่าจองห้อง";
                            $expenses->amount  =  0;
                            $expenses->date  =  Carbon::now();
                            $expenses->ref_room_id  =  $r_n->id;
                            $expenses->ref_category_id  =  0;
                            $expenses->name  =  $receipt->renter->fullName();
                            $expenses->address  =  $receipt->renter->fullThaiAddress();
                            $expenses->id_card_number  =  $receipt->renter->id_card_number;
                            $expenses->branch  =  0;
                            $expenses->phone  =  $receipt->renter->phone;
                            $expenses->remark  =  0;
                            $expenses->ref_user_id  =  Auth::id();
                            $expenses->ref_receipt_id  =  $receipt->id;
                            $expenses->ref_branch_id  =  session("branch_id");
                            $expenses->save();

                            if(@$file) $file->move($path, $image_name);

                            $receipt_id[] = ['receipt_id' => $receipt->id, 'occupancy_id' => $occupancy->id];
                            // $receipt_id[] = $receipt->id;
                }
            }else{
                foreach($request->buildings as $key => $building){
                    foreach($building as $key_2 => $floor){
                        foreach($floor as $room){

                            $occupancy = new Occupancy;
                            $occupancy->ref_room_id  =  $room;
                            $occupancy->booking_type  =  2;
                            $occupancy->status  =  1;
                            $occupancy->save();

                            $start_stay_date = Carbon::createFromFormat('d/m/Y', $request->room[$room]['start_stay_date'])->format('Y-m-d');
                            $end_stay_date = Carbon::createFromFormat('d/m/Y', $request->room[$room]['end_stay_date'])->format('Y-m-d');
                            // $advance_notice_date = Carbon::createFromFormat('d/m/Y', $request->room[$room]['advance_notice_date'])->format('Y-m-d');

                            $update_room = Room::find($room);

                            $r_f_r = new RoomForRents;
                            // $r_f_r->date_stay  =  $date_stay;
                            $r_f_r->ref_occupancy_id  =  $occupancy->id;
                            $r_f_r->start_stay_date  =  $start_stay_date;
                            $r_f_r->end_stay_date  =  $end_stay_date;
                            $r_f_r->period  =  $request->room[$room]['period'];
                            // $r_f_r->advance_notice_date  =  $advance_notice_date;
                            $r_f_r->ref_room_id  =  $room;
                            $r_f_r->ref_floor_id  =  $key_2;
                            $r_f_r->ref_building_id  =  $key;
                            $r_f_r->ref_branch_id  =  session("branch_id");
                            $r_f_r->ref_renter_id  =  $renter->id;
                            $r_f_r->ref_user_id  =  Auth::id();
                            $r_f_r->deposit  =  preg_replace('/\D/', '', $request->deposit);
                            $r_f_r->payment_method  =  $request->payment_channel;
                            $r_f_r->payment_received_date  =  $payment_received_date;
                            
                            if($update_room->status != 0){ // ถ้าห้องไม่ว่าง (เช็คอินแล้ว) → จองซ้อนได้
                                $r_f_r->status  =  2; // จองซ้อน ยังไม่ถึงวันที่เข้าพัก
                            }

                            $r_f_r->save();

                            if($update_room->status == 0){ // ถ้าห้องไม่ว่าง
                                $update_room->status  =  1;
                                $update_room->booking_type  =  2;
                                $update_room->ref_occupancy_id  =  $occupancy->id;
                                $update_room->save();
                            }
                            
                            $r_b = new RentBill;
                            $r_b->ref_occupancy_id  =  $occupancy->id;
                            $r_b->ref_room_for_rent_id  =  $r_f_r->id;
                            $r_b->month  =  date('m', strtotime($start_stay_date));
                            $r_b->year  =  date('Y', strtotime($start_stay_date));
                            $r_b->electricity_unit  =  0;
                            $r_b->electricity_amount  =  0;
                            $r_b->water_unit  =  0;
                            $r_b->water_amount  =  0;
                            $r_b->total  =  preg_replace('/\D/', '', $request->deposit);

$sequence++;

$invoiceCode = 'INV'. $year
                    . str_pad($month, 2, '0', STR_PAD_LEFT)
                    . str_pad($sequence, 6, '0', STR_PAD_LEFT);

                            $r_b->invoice_number  =  $invoiceCode;
                            $r_b->ref_room_id =  $room;
                            $r_b->ref_status_id =  7; //  3 = ไม่สมบูรณ์
                            $r_b->ref_type_id =  3;  //  3 ค่าจอง
                            $r_b->ref_user_id =  Auth::id();
                            $r_b->save();

                            // $receipt = new Receipt;
                            // $receipt->receipt_number =  $this->generateReceiptCode();
                            // $receipt->ref_room_id  =  $room;
                            // $receipt->ref_rent_bill_id  =  1; // รอ
                            // // $receipt->ref_contract_id  =  $request->ref_contract_id;
                            // $receipt->ref_renter_id  =  $renter->id;
                            // $receipt->payment_format  =  1;
                            // $receipt->payment_channel  =  $request->payment_method;
                            // $receipt->payment_date  =  $payment_received_date;
                            // $receipt->amount  =  preg_replace('/\D/', '', $request->deposit);
                            // $receipt->save();
                                
                            $payment_list = new PaymentList;
                            $payment_list->title  =  'ใบเสร็จค่าจองห้อง';
                            $payment_list->price  =  preg_replace('/\D/', '', $request->deposit);
                            $payment_list->ref_payment_id  =  $r_b->id;
                            $payment_list->document_type  =  1;     //  1 = rent_bill
                            $payment_list->save();

                            
                            // ชำระเงินค่าจอง
                            $image_name = "";
                            if($request->payment_channel == 1){
                                $payment_date = Carbon::createFromFormat('d/m/Y', $request->payment_date)->format('Y-m-d');
                            }else{
                                $payment_date = Carbon::createFromFormat('d/m/Y', trim($request->payment_date))->format('Y-m-d');
                                
                                if($request->file('evidence_of_money_transfer')){
                                    $request->validate([
                                        'evidence_of_money_transfer' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
                                    ],[
                                        'evidence_of_money_transfer.required' => 'กรุณาเลือกรูปภาพ',
                                        'evidence_of_money_transfer.image' => 'ไฟล์ที่เลือกต้องเป็นรูปภาพเท่านั้น',
                                        'evidence_of_money_transfer.mimes' => 'รูปภาพต้องเป็นไฟล์ประเภท: jpeg, png, jpg, gif หรือ webp',
                                        'evidence_of_money_transfer.max' => 'ขนาดไฟล์รูปภาพต้องไม่เกิน 2MB',
                                    ]);
                                    $file = $request->file('evidence_of_money_transfer');
                                    $nameExtension = $file->getClientOriginalName();
                                    $extension = pathinfo($nameExtension, PATHINFO_EXTENSION);
                                    $img_name = pathinfo($nameExtension, PATHINFO_FILENAME);
                                    $path = "upload/receipt/";
                                    $image_name = $img_name.rand().'.'.$extension;
                                }
                            }
                            $receipt = new Receipt;
                            $receipt->ref_occupancy_id  =  $occupancy->id;
                            $receipt->receipt_number =  $this->generateReceiptCode();
                            $receipt->ref_room_id  =  $room;
                            $receipt->ref_rent_bill_id  =  $r_b->id;
                            // $receipt->ref_contract_id  =  '';
                            $receipt->ref_renter_id  =  $renter->id;
                            $receipt->payment_format  =  1; // รูปแบบชำระเงิน 1=เงินสด / 2=โอนเงิน
                            $receipt->payment_channel  =  $request->payment_channel;
                            $receipt->ref_bank_id  =  $request->ref_bank_id ?? null;
                            $receipt->transfer_time  =  $request->transfer_time;
                            $receipt->payment_date  =  $payment_date;
                            $receipt->amount  =  $request->deposit;
                            $receipt->ref_type_id  =  3;
                            $receipt->ref_status_id  =  5;
                            $receipt->evidence_of_money_transfer  =  $image_name;
                            $receipt->ref_user_id =  Auth::id();
                            $receipt->remark  =  $request->payment_remark ?? ''; // หมายเหตุการชำระเงินจากฟอร์ม
                            $receipt->save();

                               
                            $payment_list = new PaymentList;
                            $payment_list->title  =  'รับชำระค่าจองห้อง '.$update_room->name;
                            $payment_list->price  =  $request->deposit;
                            $payment_list->ref_payment_id  =  $receipt->id;
                            $payment_list->document_type  =  2;     //  1 = rent_bill
                            $payment_list->save();

                            // foreach($request->payment_list['title'] as $key => $payment_list_title){
                            //     $pay_list = new PaymentList;
                            //     $pay_list->title  =  $payment_list_title;
                            //     $pay_list->price  =  $request->payment_list['price'][$key];
                            //     $pay_list->discount  =  $request->payment_list['discount'][$key] ?? 0;
                            //     $pay_list->ref_payment_id  =  $receipt->id;
                            //     $pay_list->document_type  =  2;
                            //     $pay_list->save();
                            // }

                            $receipt_total_amount = Receipt::where('ref_rent_bill_id', $r_b->id)->where('ref_status_id', '!=', 0)->get()->pluck('total_amount')->sum(); // ไม่รวมใบเสร็จที่ยกเลิก (status 0)
                            $invoice_total_amount = RentBill::find($r_b->id)->total_amount;
                            if($invoice_total_amount == $receipt_total_amount){
                                $r_b = RentBill::find($r_b->id);
                                $r_b->ref_status_id =  5; //  5 = ชำระแล้ว
                                $r_b->save();
                            }
                            $expenses = new IncomeExpenses;
                            $expenses->type  =  1;
                            $expenses->label  =  "ใบเสร็จค่าจองห้อง";
                            $expenses->amount  =  0;
                            $expenses->date  =  Carbon::now();
                            $expenses->ref_room_id  =  $room;
                            $expenses->ref_category_id  =  0;
                            $expenses->name  =  $receipt->renter->fullName();
                            $expenses->address  =  $receipt->renter->fullThaiAddress();
                            $expenses->id_card_number  =  $receipt->renter->id_card_number;
                            $expenses->branch  =  0;
                            $expenses->phone  =  $receipt->renter->phone;
                            $expenses->remark  =  0;
                            $expenses->ref_user_id  =  Auth::id();
                            $expenses->ref_receipt_id  =  $receipt->id;
                            $expenses->ref_branch_id  =  session("branch_id");
                            $expenses->save();

                            if(@$file) $file->move($path, $image_name);

                            $receipt_id[] = ['receipt_id' => $receipt->id, 'occupancy_id' => $occupancy->id];
                            // $receipt_id[] = $receipt->id;

                        }
                    }
                }
            }
            // return 123;
            
            DB::commit();
            return $receipt_id;
        } catch (QueryException $err) {
            DB::rollBack();
            throw $err; // ย้อนข้อมูลแล้วโยนต่อ → ajax ได้ 500 (error handler ของหน้าเว็บ) เหมือนเดิม
        }
        //
    }
    public function generateInvoiceCode()
    {
        // Get the current year and month
        $year = Carbon::now()->year; // 2024
        $month = Carbon::now()->month+1; // 10
        
        // Format year and month

$month = date('m');
$year = date('Y');
$yearMonth = $year . str_pad($month, 2, '0', STR_PAD_LEFT); // 202410
$check_last_inv = "INV$year$month";
// ดึงเลขล่าสุดครั้งเดียว
$latestInvoice = RentBill::where('invoice_number', 'LIKE', $check_last_inv.'%')
                                    ->whereRaw('LENGTH(invoice_number) = ?', [strlen($check_last_inv) + 6]) // เฉพาะเลขรูปแบบระบบ INVปปปปดด+6 หลัก (เลขนำเข้าที่สั้นกว่า เช่น INV202612001 ไม่ให้ปนตัวนับ)
                            ->lockForUpdate() // 🔒 สำคัญมาก
                            ->latest('id')
                            ->first();

        // Calculate the new invoice number (sequence)
        $sequence = $latestInvoice ? substr($latestInvoice->invoice_number, -6) + 1 : 1;
        $sequenceCode = str_pad($sequence, 6, '0', STR_PAD_LEFT); // 000001

        // Generate the invoice code
        $invoiceCode = 'INV' . $yearMonth . $sequenceCode;

        return $invoiceCode;
    }
    // ===== ค่าเอ็นเตอร์เทน (partial room.partials.entertain-expense-box) — ฟอร์มจองรายวัน / เข้าพักรายวัน =====
    // ตรวจไฟล์สลิปก่อนเขียนข้อมูลใด ๆ (validate ล้ม = 422 ตั้งแต่ต้น ไม่ค้างครึ่งทาง)
    private function validateEntertain(Request $request)
    {
        if (!$request->entertain_enabled) {
            return;
        }
        // ค่าเอ็นเตอร์เทน ใช้ได้เฉพาะรายวันที่เช่า "ห้องเดียว" เท่านั้น
        //   ห้องที่เลือก = room_text_id[] (เลือกจากรายชื่อ / หน้าห้องเดียว) + buildings[ตึก][ชั้น][] (ติ๊กชื่อห้อง)
        $entertain_room_ids = collect((array) $request->room_text_id)
            ->merge(collect((array) $request->buildings)->flatten())
            ->filter(function ($id) { return $id !== null && $id !== ''; })
            ->map(function ($id) { return (int) $id; })
            ->unique();
        if ($entertain_room_ids->count() !== 1) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'entertain_enabled' => 'เพิ่มใบเสร็จค่าเอ็นเตอร์เทนได้เฉพาะการเช่ารายวันห้องเดียวเท่านั้น',
            ]);
        }
        // ยอดค่าเอ็นเตอร์เทน = ค่าเช่าห้องรวมเสมอ (rent_room_day = #grand_total) — ช่องในฟอร์มแก้ไม่ได้ ใช้ค่าจาก server เป็นหลัก
        $rent_total = str_replace(',', '', (string) $request->rent_room_day);
        if (is_numeric($rent_total)) {
            $request->merge(['entertain_amount' => (float) $rent_total]);
        }
        $request->validate([
            'entertain_amount' => 'required|numeric|min:0.01',
            'entertain_evidence_of_money_transfer' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
        ], [
            'entertain_amount.required' => 'ยังไม่มีค่าเช่าห้อง จึงคำนวณค่าเอ็นเตอร์เทนไม่ได้',
            'entertain_amount.min' => 'ค่าเอ็นเตอร์เทน (ตามค่าเช่าห้อง) ต้องมากกว่า 0',
            'entertain_evidence_of_money_transfer.image' => 'สลิปค่าเอ็นเตอร์เทนต้องเป็นรูปภาพเท่านั้น',
            'entertain_evidence_of_money_transfer.mimes' => 'สลิปค่าเอ็นเตอร์เทนต้องเป็นไฟล์ jpeg, png, jpg, gif หรือ webp',
            'entertain_evidence_of_money_transfer.max' => 'ขนาดไฟล์สลิปค่าเอ็นเตอร์เทนต้องไม่เกิน 2MB',
        ]);
    }

    // สร้างรายจ่าย "ค่าเอ็นเตอร์เทน" ของห้อง — รูปแบบเดียวกับ IncomeExpensesController::store (รายจ่าย + ใบเสร็จ + แถว discount=1)
    //   $occupancies = [room_id => occupancy_id] ที่เพิ่งสร้าง ; ห้อง = entertain_room_id ถ้าอยู่ในรายการ ไม่งั้นห้องแรก
    //   ใบเสร็จไม่ผูก occupancy/renter/contract (ref_* = 0) — กันไปปนกับใบเสร็จรายรับของการเข้าพัก
    //   ไม่ใช้ DB::commit ที่นี่ (ผู้เรียก commit เอง — transaction ระดับไฟล์)
    private function createEntertainExpense(Request $request, array $occupancies, $renter)
    {
        if (!$request->entertain_enabled || !count($occupancies)) {
            return null;
        }
        $amount = (float) $request->entertain_amount;
        if ($amount <= 0) {
            return null;
        }

        $room_id = isset($occupancies[$request->entertain_room_id]) ? (int) $request->entertain_room_id : (int) array_key_first($occupancies);
        // ช่องทาง 1=เงินสด 2=โอนเงิน 3=บัตรเครดิต 4=Agoda 5=Expedia 6=Airbnb (เหมือนฟอร์มชำระเงินหลัก)
        $channel = in_array((int) $request->entertain_payment_channel, [1, 2, 3, 4, 5, 6]) ? (int) $request->entertain_payment_channel : 1;
        try {
            $payment_date = Carbon::createFromFormat('d/m/Y', trim((string) $request->entertain_payment_date))->format('Y-m-d');
        } catch (\Throwable $e) {
            $payment_date = date('Y-m-d');
        }

        $slip_name = '';
        $slip_file = null;
        if (in_array($channel, [2, 3, 4, 5, 6]) && $request->hasFile('entertain_evidence_of_money_transfer')) { // 4-6 = Agoda / Expedia / Airbnb
            $slip_file = $request->file('entertain_evidence_of_money_transfer');
            $original = $slip_file->getClientOriginalName();
            $slip_name = pathinfo($original, PATHINFO_FILENAME).rand().'.'.pathinfo($original, PATHINFO_EXTENSION);
        }

        // ชื่อรายการ = "ค่าเอ็นเตอร์เทน ห้อง {ชื่อห้อง}"
        $room_name = optional(Room::find($room_id))->name;
        $title = 'ค่าเอ็นเตอร์เทน'.($room_name ? ' ห้อง '.$room_name : '');
        // ผู้ใช้พิมพ์ชื่อรายการเองได้ (entertain_title) — ว่าง = ใช้ชื่อตั้งต้นด้านบน
        $custom_title = trim((string) $request->entertain_title);
        if ($custom_title !== '') {
            $title = mb_substr($custom_title, 0, 255);
        }

        $expense = new IncomeExpenses;
        $expense->type = 2; // รายจ่าย
        $expense->label = $title;
        $expense->amount = $amount;
        $expense->payment_channel = $channel;
        $expense->time = date('H:i');
        $expense->date = $payment_date;
        $expense->ref_category_id = 1; // ค่าเริ่มต้นเดียวกับ IncomeExpensesController::store
        $expense->ref_room_id = $room_id;
        if (IncomeExpenses::hasOccupancyColumn()) { // database/sql/income_expense_occupancy.sql
            $expense->ref_occupancy_id = $occupancies[$room_id]; // แสดงในหน้า check-in-detail ของการจอง/เข้าพักนี้
        }
        $expense->name = $renter ? $renter->fullName() : '';
        $expense->phone = $renter->phone ?? '';
        $expense->remark = $request->entertain_remark ?? '';
        $expense->ref_branch_id = session("branch_id");
        $expense->ref_user_id = Auth::id();
        $expense->save();

        $receipt = new Receipt;
        $receipt->receipt_number = $this->generateReceiptCode();
        $receipt->ref_room_id = $room_id;
        $receipt->ref_rent_bill_id = 0;
        $receipt->ref_contract_id = 0;
        $receipt->ref_renter_id = 0;
        $receipt->payment_format = 0;
        $receipt->payment_channel = $channel;
        $receipt->ref_bank_id = $channel == 2 ? ($request->entertain_ref_bank_id ?? 0) : 0;
        $receipt->transfer_time = 0;
        $receipt->payment_date = $payment_date;
        $receipt->amount = 0;
        $receipt->ref_type_id = 0;
        $receipt->evidence_of_money_transfer = $slip_name;
        $receipt->remark = $request->entertain_remark ?? '';
        $receipt->ref_user_id = Auth::id();
        $receipt->save();

        $expense->ref_receipt_id = $receipt->id;
        $expense->save();

        $pay_list = new PaymentList;
        $pay_list->title = $title;
        $pay_list->price = $amount;
        $pay_list->ref_payment_id = $receipt->id;
        $pay_list->document_type = 2; // Receipt
        $pay_list->discount = 1;      // รายจ่าย (เหมือนฟอร์มรายจ่าย)
        $pay_list->save();

        if ($slip_file) {
            $slip_file->move('upload/receipt/', $slip_name);
        }

        return $expense;
    }

    public function generateReceiptCode()
    {
        $year = Carbon::now()->year;
        $month = Carbon::now()->month;
        
        $yearMonth = $year . str_pad($month, 2, '0', STR_PAD_LEFT);
        
        $latestReceipt = Receipt::whereYear('created_at', $year)
                                ->whereMonth('created_at', $month)
                                ->latest('id')
                                ->first();
        
        $sequence = $latestReceipt ? ((int) substr($latestReceipt->receipt_number, -6)) + 1 : 1;
        $sequenceCode = str_pad($sequence, 6, '0', STR_PAD_LEFT);
        
        $receiptCode = 'RE' . $yearMonth . $sequenceCode;
        
        return $receiptCode;
        
    }
    
    public function export_excel(Request $request)
    {
        // แถวชุดเดียวกับผังห้อง (datatable): ตัวกรองค้นหา / ตึก / ชั้น / สถานะห้อง เดียวกัน เรียงกลุ่มชั้นแบบเดียวกัน
        // ชื่อผู้เช่า = room_for_rent_main.renter (ผู้เช่าปัจจุบัน) ; สถานะ = กติกาเดียวกับมุมมองตาราง (room/table)
        $isProject = $this->exportIsProject(); // ทั้งโครงการ → เพิ่มคอลัมน์สาขา
        $branchIds = $this->exportBranchIds(); // สาขานี้ / ทั้งโครงการ (?scope=project)

        $results = Room::join('floors', 'rooms.ref_floor_id', '=', 'floors.id')
                            ->leftJoin('buildings as export_buildings', 'floors.ref_building_id', '=', 'export_buildings.id')
                            ->whereHas('floor.building', function ($query) use ($branchIds) {
                                $query->whereIn('ref_branch_id', $branchIds);
                            })
                            ->leftJoin('rent_bills', function ($join) {
                                $join->on('rooms.id', '=', 'rent_bills.ref_room_id')
                                    ->where('rent_bills.ref_type_id', 3);
                            })
                            ->leftJoin('receipts', 'rent_bills.id', '=', 'receipts.ref_rent_bill_id')
                            ->groupBy('rooms.id')
                            ->with(['room_for_rent_main.renter', 'floor'])
                            ->select(
                                'rooms.id',
                                DB::raw('MAX(rooms.ref_floor_id) as ref_floor_id'),
                                DB::raw('MAX(floors.ref_building_id) as ref_building_id'),
                                DB::raw('MAX(rooms.name) as room_name'),
                                DB::raw('MAX(rooms.status) as status'),
                                DB::raw('MAX(rooms.ref_occupancy_id) as ref_occupancy_id'),
                                DB::raw('MAX(rent_bills.ref_status_id) as rent_bill_status'),
                                DB::raw('
                                    CASE 
                                        WHEN MAX(rent_bills.ref_status_id) = 7 AND MAX(rooms.status) = 0 THEN "ค้างชำระ"
                                        WHEN MAX(rooms.status) = 0 THEN "ห้องว่าง"
                                        WHEN MAX(rooms.status) = 1 THEN "ห้องจอง"
                                        WHEN MAX(rooms.status) = 2 THEN "มีผู้พักอาศัย"
                                    END as status_name
                                '),
                                DB::raw('MAX(export_buildings.ref_branch_id) as export_branch_id')
                            );

        if (@$request->search) {
            $results->where('rooms.name', 'LIKE', '%'.$request->search.'%');
        }
        if (@$request->building && $request->building != "all") {
            $results->whereHas('floor', function ($query) use ($request) {
                $query->where('ref_building_id', $request->building);
            });
        }
        if (@$request->floor && $request->floor != "all") {
            $results->where('rooms.ref_floor_id', $request->floor);
        }

        // เรียงเหมือนผังห้อง: ชื่อชั้น (natural) → ตึก → ชื่อห้อง ; ทั้งโครงการเรียงตามสาขาก่อน
        $results = $results->get()->sort(function ($a, $b) use ($isProject) {
                return ($isProject ? ((int) $a->export_branch_id <=> (int) $b->export_branch_id) : 0)
                    ?: strnatcasecmp(trim((string) optional($a->floor)->name), trim((string) optional($b->floor)->name))
                    ?: ((int) $a->ref_building_id <=> (int) $b->ref_building_id)
                    ?: strnatcasecmp((string) $a->room_name, (string) $b->room_name)
                    ?: ($a->id <=> $b->id);
            })->values();

        // filter สถานะห้อง (เลือกหลายสถานะได้) เหมือน datatable
        $statuses = array_values(array_intersect(array_keys(self::ROOM_FILTER_STATUSES), (array) $request->input('statuses', [])));
        if ($statuses) {
            $tags = $this->roomFilterTags($results, Room::overdueRoomIds($results));
            $results = $results->filter(fn ($room) => array_intersect($tags[$room->id] ?? [], $statuses))->values();
        }

        $data =
        [
            [ $isProject ? $this->exportScopeName() : Branch::find(session('branch_id'))->name ],
            array_merge($isProject ? ["สาขา"] : [], [
                "ห้อง",
                "ผู้เช่า",
                "สถานะ"
            ])
        ];
        foreach($results as $row){
            $name = '-';
            if ($row->status_name != "ห้องว่าง"){
                $name = trim((string) optional(optional($row->room_for_rent_main)->renter)->fullName()) ?: '-';
            }
            if ($row->status == 1 && $row->rent_bill_status != 5){
                $status = "ห้องจอง(ค้างชำระ)";
            }else{
                $status = $row->status_name;
            }

            $data[] = array_merge($isProject ? [$this->exportBranchName($row->export_branch_id)] : [], [
                        $row->room_name,
                        $name,
                        $status,
            ]);
        }

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray($data, null, 'A1', true);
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
        // ชื่อไฟล์ผังห้อง (ไม่ชนกับไฟล์บิลค่าเช่า)
        $file = "upload/export_excel/ผังห้อง-".Carbon::now()->format('Y-m-d-His').($isProject ? "-ทั้งโครงการ" : "").".xlsx";
        $writer->save($file);
        return redirect($file);
    }
}
