@php
    // "ทำสัญญาแล้วหรือยัง" — ใช้แทนความหมายเดิมของ room.status == 2 (ห้องเป็น "มีผู้พักอาศัย" ตั้งแต่เช็คอิน ก่อนทำสัญญา)
    $contract_done = $contract_done ?? (bool) optional(optional($room)->occupancy)->contract;
@endphp
@if ($room->status != 2)
    {{-- ห้องที่ยังไม่เข้าพัก (ว่าง/จอง) ไม่มีสัญญาเช่าให้รอ → ซ่อน overlay ทันที (วางบนสุด รันก่อน include อื่น) --}}
    <script>document.getElementById('loadingOverlay') && (document.getElementById('loadingOverlay').style.display = 'none');</script>
@endif
<link rel="stylesheet" href="assets/vendor/libs/bootstrap-datepicker/bootstrap-datepicker.css" />

<script src="assets/vendor/libs/bootstrap-datepicker/bootstrap-datepicker.js"></script>

<style>
    /* .select2-container--open {
        z-index: 9999;
    } */
    .swal2-container {
        z-index: 9999 !important;
    }
    .nav-pills .nav-link.active {
        border: 2px solid #007bff;
        border-width: 1px;
        border-style: solid;
    }
    .nav-item .nav-link {
        border: none; /* ป้องกันไม่ให้มีเส้นโดยตรงบน .nav-link */
    }
    .dam {
        color: rgb(23, 23, 23);
        font-weight: 500;
        font-size: medium;
    }
    .dam-l {
        font-size: unset;
        color: rgb(23, 23, 23);
        font-weight: 410;
    }
    .nav-pills {
        --bs-nav-pills-link-active-bg: #ffffff;
    }
    /* แท็บย้ายออก — แคบลงจากเต็มความกว้าง และจัดกึ่งกลางแนวนอน */
    #navs-pills-top-MoveOut {
        width: 80% !important;
        max-width: 840px;
        margin-left: auto;
        margin-right: auto;
    }
</style>
<div class="modal-content rounded-0">
    <div class="modal-header rounded-0">
        <span class="modal-title">
            <span class="h5" style="color: white;">&nbsp;{{ @$room->name }}&nbsp;</span>
        </span>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
    </div>
    <div class="col-md-12" style="padding-right: unset !important;">
        <div class="card shadow-none bg-transparent mb-3">
            <div class="card-body">
                <ul class="nav nav-pills" role="tablist" style="justify-content: space-between;padding: 0 35px;">
                    <li class="nav-item" role="presentation">
                    {{-- <button type="button" class="btn btn-outline-primary">Primary</button> --}}
                      {{-- แท็บผู้เช่าเป็นแท็บเริ่มต้นเสมอเมื่อเปิดดูห้อง --}}
                      <button class="btn btn-outline-info nav-link active"
                        role="tab" data-bs-toggle="tab" data-bs-target="#navs-pills-top-edit" aria-controls="navs-pills-top-edit" aria-selected="true">
                        <span>
                          <i class="ti ti-users pe-1"></i>
                          <b class="dam">
                            ผู้เช่า
                          </b>
                        </span>
                      </button>
                    </li>
                    @if ($room->status == 2)
                    <li class="nav-item" role="presentation">
                      <button class="btn btn-outline-danger nav-link"
                        role="tab" data-bs-toggle="tab" data-bs-target="#navs-pills-top-contract" aria-controls="navs-pills-top-contract" aria-selected="false" tabindex="-1">
                        <span>
                          <i class="ti ti-vocabulary pe-1"></i>
                          <b class="dam">
                          สัญญาเช่า
                          </b>
                        </span>
                      </button>
                    </li>
                    <li class="nav-item" role="presentation">
                      <button class="btn btn-outline-primary nav-link" 
                                role="tab" data-bs-toggle="tab"
                                data-bs-target="#navs-pills-top-payment"
                                aria-controls="navs-pills-top-payment"
                                aria-selected="false" tabindex="-1"
                                onclick="get_bill_selected()"
                                >
                        <span>
                          <i class="ti ti-cash-banknote pe-1"></i>
                          <b class="dam">
                          ชำระเงิน
                          </b>
                        </span>
                      </button>
                    </li>
                    <li class="nav-item" role="presentation">
                      <button class="btn btn-outline-success nav-link" 
                        role="tab" data-bs-toggle="tab" data-bs-target="#navs-pills-top-assets" aria-controls="navs-pills-top-assets" aria-selected="false" tabindex="-1">
                        <span>
                          <i class="ti ti-building-warehouse pe-1"></i>
                          <b class="dam">
                          รายการทรัพย์สิน
                          </b>
                        </span>
                      </button>
                    </li>
                    {{-- ย้ายออกเฉพาะห้องรายเดือนที่มีผู้พักอาศัย — ห้องรายวันใช้ปุ่มเช็คเอาท์ (แท็บผู้เช่า) แทน --}}
                    @if (optional($room->occupancy)->booking_type != 1)
                    <li class="nav-item" role="presentation">
                      <button class="btn btn-outline-danger nav-link"
                        role="tab" data-bs-toggle="tab" data-bs-target="#navs-pills-top-MoveOut" aria-controls="navs-pills-top-MoveOut" aria-selected="false" tabindex="-1"
                        onclick="get_move_out()"
                        >
                        <span>
                          <i class="ti ti-door-exit pe-1"></i>
                          <b class="dam">
                          ย้ายออก
                          </b>
                        </span>
                      </button>
                    </li>
                    @endif
                    @endif
                    <li class="nav-item" role="presentation">
                      <button class="btn btn-outline-warning nav-link" 
                        role="tab" data-bs-toggle="tab" data-bs-target="#navs-pills-top-Notificate" aria-controls="navs-pills-top-Notificate" aria-selected="false" tabindex="-1"
                        {{-- onclick="get_move_out()" --}}
                        >
                        <span>
                          <i class="ti ti-bell pe-1"></i>
                          <b class="dam">
                          การแจ้ง
                          </b>
                        </span>
                      </button>
                    </li>
                    <li class="nav-item" role="presentation">
                      <button class="btn btn-outline-info nav-link"
                        role="tab" data-bs-toggle="tab" data-bs-target="#navs-pills-top-double-reserve" aria-controls="navs-pills-top-double-reserve" aria-selected="false" tabindex="-1"
                        {{-- onclick="get_move_out()" --}}
                        >
                        <span>
                          <i class="ti ti-calendar pe-1"></i>
                          <b class="dam">
                          จองห้อง
                          </b>
                        </span>
                      </button>
                    </li>
                </ul>
            </div>
        </div>
        <div class="modal-body" style="padding: 0 3em;">
            <div class="nav-align-top mb-3">
                    <div class="tab-content" style="box-shadow: unset;padding:0px">
                        
{{-- ////////////////////////////////////////////////////////////////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////////////////

ผู้เช่า ผู้เช่า ผู้เช่า ผู้เช่า ผู้เช่า ผู้เช่า ผู้เช่า ผู้เช่า ผู้เช่า ผู้เช่า ผู้เช่า ผู้เช่า
ผู้เช่า ผู้เช่า ผู้เช่า ผู้เช่า ผู้เช่า ผู้เช่า ผู้เช่า ผู้เช่า ผู้เช่า ผู้เช่า ผู้เช่า ผู้เช่า

////////////////////////////////////////////////////////////////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////////////////
//////////////////////////////////////////////////////////////////////////////////////////////////////// --}}

                      <div class="tab-pane fade mb-5 active show" id="navs-pills-top-edit" role="tabpanel">
                        <div class="card shadow-none bg-transparent">
                            <div class="card-body mb-4" style="background-color: #f5f5f5;border-radius: 1em;border: 1.6px solid #b5b5b56b;">
                                <div class="row mb-3">
                                    @php
                                        // ห้องที่มีการจองหลายช่วง → เลือกได้ว่าจะย้ายการจองช่วงไหน (RoomController::movableBookingsOfRoom)
                                        $move_bookings = $moveBookings ?? collect();
                                        $show_move_booking = $move_bookings->count() > 1 && \App\Support\Perm::allowed(\App\Support\Perm::CHANGE_ROOM);
                                    @endphp
                                    <div class="col-md-8 d-flex justify-content-end align-items-center" style="padding-right: unset !important;">
                                        @if ($show_move_booking)
                                            <label for="move_occupancy" class="me-2 text-nowrap">การจองที่จะย้าย</label>
                                            <div style="width: 100%; max-width: 440px;">
                                            <select id="move_occupancy" class="form-select">
                                                @foreach ($move_bookings as $mb)
                                                    @php
                                                        $mb_rfr = $mb->room_for_rent;
                                                        $mb_rooms = collect($moveTargets[$mb->id] ?? [])->map(fn ($r) => ['id' => $r->id, 'name' => $r->name])->values();
                                                    @endphp
                                                    <option value="{{ $mb->id }}" data-rooms='@json($mb_rooms)'>
                                                        {{ $mb_rfr?->renter?->fullName() ?? '-' }}
                                                        @if ($mb_rfr && $mb_rfr->start_stay_date)
                                                            ({{ date('d/m/Y', strtotime($mb_rfr->start_stay_date)) }} - {{ date('d/m/Y', strtotime($mb_rfr->end_stay_date)) }})
                                                        @endif
                                                        — {{ (int) $mb->status === 2 ? 'เข้าพักอยู่' : 'จอง' }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            </div>
                                        @endif
                                    </div>
                                    @if (\App\Support\Perm::allowed(\App\Support\Perm::CHANGE_ROOM)) {{-- สิทธิ์ย้ายห้อง (42) --}}
                                    <div class="col-md-2" style="padding-right: 0">
                                        <select name="change_room" id="change_room" data-style="btn-default" onchange="change_room(this.val)">
                                                <option value="all">ย้ายห้อง</option>
                                                @foreach ($otherRooms as $or)

                                                    <option value="{{ $or->id }}">{{ $or->name }}</option>
                                                @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-2 d-flex justify-content-bottom align-items-bottom">
                                        <div class="text-end">
                                            <button type="submit" id="change_room_btn" class="btn btn-warning waves-effect waves-light" disabled>ยืนยัน</button>
                                        </div>
                                    </div>
                                    @endif
                                </div>
                                @foreach ($room->room_for_rent_all as $key => $rorc)
                                    
                                <div class="d-flex mb-2">
                                    <div class="col-sm-2">
                                        <img src="/main_picture/user-detail.png" width="100%" style="border-radius: 50%;">
                                    </div>
                                    <div class="col-sm-9 px-4">
                                        <b class="dam border-bottom border-light mb-2" style="display: block;">
                                            {{ $rorc->renter->fullName() }}
                                            <span class="text-main mx-2" style="cursor: pointer; font-size: 0.85rem; font-weight: 500;" onclick="addRenter({{ $room->id }}, {{ $rorc->id }})"><i class="ti ti-search"></i> แก้ไขผู้เช่า</span>
                                            @if ($key > 0)
                                                <span class="text-danger" style="cursor: pointer;" onclick="deleteRenter({{ $room->id }}, {{ $rorc->id }})"><i class="ti ti-trash"></i></span>
                                            @endif
                                        </b>
                                            <b class="dam-l">
                                                เบอร์โทร :
                                            </b>
                                            <span>{{ $rorc->renter->phone }}</span>
                                            <br>
                                            <b class="dam-l">
                                                เลขบัตรประชาชน/Passport :
                                            </b>
                                            <span>{{ $rorc->renter->id_card_number }}</span>
                                            
                                        </div>
                                </div>
                                @endforeach

                            </div>
                            <div class="card-body mb-4" style="background-color: #f5f5f5;border-radius: 1em;border: 1.6px solid #b5b5b56b;">
                                <div class="row">
                                    <label class="text-black h5"> ประวัติการย้ายห้อง</label>
                                </div>
                                {{-- แสดงเฉพาะประวัติการย้ายของผู้เช่าที่พักอยู่ในห้องนี้ตอนนี้ --}}
                                @forelse ($room_move_historie as $key => $room_m_his)

                                <div class="d-flex mb-2">
                                    <div class="col-sm-9 px-4">
                                            <b class="dam-l">
                                                การย้าย &nbsp;:&nbsp;
                                            </b>
                                            <span> {{ optional($room_m_his->old_room)->name." -> ".optional($room_m_his->new_room)->name }}</span>
                                            <br>
                                            <b class="dam-l">
                                                วันที่ &nbsp;:&nbsp;
                                            </b>
                                            <span>{{ date('d/m/Y H:i น.', strtotime($room_m_his->moved_at)) }}</span>
                                            <br>
                                            <b class="dam-l">
                                                โดย &nbsp;:&nbsp;
                                            </b>
                                            <span>{{ optional($room_m_his->user)->name }}</span>
                                            <br>
                                            <b class="dam-l">
                                                หมายเหตุ &nbsp;:&nbsp;
                                            </b>
                                            <span>{{ $room_m_his->remark ?: '-' }}</span>

                                        </div>
                                </div>
                                <hr>
                                @empty
                                <div class="px-4 text-muted">ไม่มีประวัติการย้ายห้องของผู้เช่าปัจจุบัน</div>
                                @endforelse

                            </div>
                            <div class="d-flex gap-2 justify-content-center mt-3">
                                <button class="btn btn-success waves-effect waves-light"
                                        type="button"
                                        onclick="addRenter({{ $room->id }})">
                                    <span><i class="ti ti-plus"></i> เพิ่มข้อมูลผู้เช่า</span>
                                </button>
                                {{-- @if ($room->status == 1)
                                    <button class="btn btn-danger waves-effect waves-light"
                                            type="button"
                                            onclick="deleteReserve({{ $room->id }},{{ $room->room_for_rent_main->id }})">
                                        <span><i class="ti ti-x"></i> ยกเลิกการจอง</span>
                                    </button>
                                @endif --}}
                            </div>

                        </div>
                    </div>

@if ($room->status == 2)
{{-- ////////////////////////////////////////////////////////////////////////////////////////////////////////
    ////////////////////////////////////////////////////////////////////////////////////////////////////////

สัญญาเช่า สัญญาเช่า สัญญาเช่า สัญญาเช่า สัญญาเช่า สัญญาเช่า สัญญาเช่า สัญญาเช่า สัญญาเช่า สัญญาเช่า สัญญาเช่า สัญญาเช่า
สัญญาเช่า สัญญาเช่า สัญญาเช่า สัญญาเช่า สัญญาเช่า สัญญาเช่า สัญญาเช่า สัญญาเช่า สัญญาเช่า สัญญาเช่า สัญญาเช่า สัญญาเช่า

////////////////////////////////////////////////////////////////////////////////////////////////////////
//////////////////////////////////////////////////////////////////////////////////////////////////////// --}}

                        <div class="tab-pane fade" id="navs-pills-top-contract" role="tabpanel">
                            @php $ci_occ = optional($room)->occupancy; @endphp
                            @if ($room->status == 2 && optional($ci_occ)->booking_type == 1)
                                {{-- ห้องรายวันที่เช็คอินแล้ว → แสดงข้อมูลผู้เข้าพัก (view + แก้ไข) + วันเวลาเช็คอิน (เช็คเอาท์คงเดิมด้านล่าง) --}}
                                @include('room.partials.check-in-info', ['occupancy' => $ci_occ, 'room' => $room, 'embed' => true])
                                {{-- แบ่งจ่ายแล้วยังค้าง → ชำระส่วนที่เหลือ (เหมือนหน้า check-in-detail) --}}
                                @include('room.partials.occupancy-balance-pay', ['occupancy' => $ci_occ])
                                {{-- รายละเอียดการชำระเงิน: ใบเสร็จเงินประกัน / ค่าเช่าห้อง / ค่าเอ็นเตอร์เทน (partial เดียวกับหน้า check-in-detail) --}}
                                <div class="m-2 mt-4" style="border: 1px solid #dbdbdb;border-radius: 5px;">
                                    <h5 class="border-bottom p-2" style="background-color: rgb(255, 248, 237);">
                                        <i class="tf-icons ti ti-device-ipad-dollar text-main" style="font-size: 25px;vertical-align: baseline;"></i>
                                        รายละเอียดการชำระเงิน
                                    </h5>
                                    <div class="row g-3 p-4 pt-3">
                                        @include('room.partials.check-in-receipts', ['occupancy' => $ci_occ, 'receipt_deposit' => null, 'receipt_rent' => null])
                                    </div>
                                </div>
                                <div class="row g-3 px-2 pb-2 mt-3">
                                    @include('room.partials.check-in-datetime', ['occupancy' => $ci_occ])
                                </div>
                            @else
                            <form id="form_contract" @if($contract_done) style="display:none;" @endif>
                                @csrf
                                {{-- ค่าเริ่มต้น = ผู้เช่าปัจจุบันของห้อง (ref_renter_id ไม่ใช่ id ของ room_for_rents) — ถูก select ด้านล่างเขียนทับเมื่อเลือกจาก dropdown --}}
                                <input type="hidden" name="ref_renter_id" value="{{ @$room_for_rent->ref_renter_id }}">
                                <input type="hidden" name="contract[1][ref_room_id]" value="{{ @$room->id }}">
                                <input type="hidden" name="contract[1][occupancy_id]" value="{{ @$room->ref_occupancy_id }}">
                                <div class="m-2" style="border: 1px solid #dbdbdb;border-radius: 5px;" id="">
                                    <h5 class="border-bottom p-2" style="background-color: rgb(255, 248, 237);">
                                        <i class="tf-icons ti ti-vocabulary text-main" style="font-size: 25px;"></i>
                                        กรุณากรอกรายละเอียดสัญญาเช่า
                                    </h5>
                                    <div class="row g-2 p-4 pt-1">
                                        <div class="col-sm-12">
                                            @php $current_renter_id = optional($room_for_rent)->ref_renter_id; @endphp
                                            {{-- dropdown = ตัวช่วยโหลดข้อมูลผู้เช่าอื่น (default ไม่เลือก) ; ผู้เช่าที่บันทึกจริง = hidden ref_renter_id (sync จากฟอร์มสัญญา) --}}
                                            <input type="hidden" name="ref_renter_id" id="contract_ref_renter_id" value="{{ $current_renter_id }}">
                                            <select id="select2RenterContract2" onchange="get_room_form_contract_renter({{ $room->id }}, this.value)" {{ $current_renter_id ? '' : 'required' }}>
                                                <option disabled hidden value="no" selected>เลือกข้อมูลจากผู้เช่า</option>
                                                @foreach ($renter as $rent)
                                                    <option value="{{ $rent->id }}">{{ $rent->prefix.' '.$rent->name.' '.$rent->surname }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="row col-sm-12 g-2" id="room-form-contract">
                                            @include('room/room-form-contract')
                                        </div>
                                    </div>
                                <div class="modal-footer rounded-0 justify-content-center">
                                    @if($contract_done)
                                        <button type="button" class="btn btn-label-secondary" onclick="get_contract()">ยกเลิก</button>
                                    @endif
                                    <button type="submit" class="btn btn-main">บันทึกสัญญา</button>
                                </div>
                                </div>
                            </form>

                            <div class="m-2" id="room-detail-contract" @if(!$contract_done) style="display:none;" @endif>
                                {{-- รายละเอียดสัญญา --}}
                            </div>
                            {{-- วันเวลาเช็คอิน (ห้องรายเดือนที่เช็คอินแล้ว) --}}
                            <div class="row g-3 mt-2">
                                @include('room.partials.check-in-datetime', ['occupancy' => $ci_occ])
                            </div>
                            @endif

                            {{-- ===== เช็คเอาท์ (เฉพาะห้องรายวันที่มีผู้พักอาศัย) เหมือนหน้า check-in-detail ===== --}}
                            @if ($room->status == 2 && optional($room->occupancy)->booking_type == 1)
                            <div class="m-2 mt-3" style="border: 1px solid #dbdbdb;border-radius: 5px;">
                                <h5 class="border-bottom p-2" style="background-color: rgb(255, 248, 237);">
                                    <i class="tf-icons ti ti-door-exit text-main" style="font-size: 25px;vertical-align: baseline;"></i>
                                    เช็คเอาท์
                                </h5>
                                <div class="p-4 pt-3">
                                    @php
                                        // มีการชำระเงินประกันของ occupancy นี้หรือไม่ (Receipt type 2) → ถึงจะให้เลือกคืน/ไม่คืน
                                        $co_has_deposit = \App\Models\Receipt::where('ref_type_id', 2)
                                                            ->where('ref_room_id', $room->id)
                                                            ->where('ref_occupancy_id', $room->ref_occupancy_id)
                                                            ->exists();
                                    @endphp
                                    @if ($co_has_deposit)
                                    <div class="d-flex justify-content-center mb-3">
                                        <div class="form-check me-4">
                                            <input type="radio" name="checkout_deposit_refund" class="form-check-input" id="checkoutRefund1" value="1" checked>
                                            <label class="form-check-label" for="checkoutRefund1">คืนเงินประกัน</label>
                                        </div>
                                        <div class="form-check">
                                            <input type="radio" name="checkout_deposit_refund" class="form-check-input" id="checkoutRefund2" value="2">
                                            <label class="form-check-label" for="checkoutRefund2">ไม่คืนเงินประกัน</label>
                                        </div>
                                    </div>
                                    @endif
                                    <div class="col-md-12 mb-3">
                                        <label class="form-label" style="color:black;">หมายเหตุ</label>
                                        <textarea name="checkout_remark" id="checkout_remark" class="form-control" placeholder="หมายเหตุ"></textarea>
                                    </div>
                                    <div class="text-center">
                                        <button type="button" class="btn btn-warning btn-lg" onclick="checkOutDaily()">
                                            <i class="ti ti-door-exit me-1"></i> เช็คเอาท์
                                        </button>
                                    </div>
                                </div>
                            </div>
                            @endif
                        </div>
<script>
    // เลือกผู้เช่าจาก dropdown → โหลดฟอร์มสัญญาของ "ผู้เช่าคนที่เลือก" เข้า #room-form-contract
    // เดิม onchange เรียก get_room_rental_contract() ซึ่งใส่ผลลัพธ์ลง #room-rental-contract
    // แต่หน้านี้ไม่มี element นั้น (มีแค่ใน modal สัญญาหลายห้อง) → ฟอร์มจึงค้างเป็นข้อมูลผู้เช่าเดิมของห้อง
    // ทำให้ dropdown "เลือกข้อมูลจากผู้เช่า" ตรงกับผู้เช่าที่ฟอร์มสัญญาแสดงอยู่จริง
    // (dropdown นี้คือ name="ref_renter_id" ที่ส่งตอนบันทึกสัญญา ถ้าไม่ตรงจะบันทึกให้ผิดคน)
    function sync_contract_renter_select(){
        // ผู้เช่าที่ฟอร์มแสดงอยู่ → hidden ref_renter_id (ค่าที่บันทึกจริง) ; dropdown คงตามที่ผู้ใช้เลือก (default ว่าง)
        var rid = $('#contract_form_renter_id').val();
        var el  = document.getElementById('select2RenterContract2');
        if(rid){ $('#contract_ref_renter_id').val(rid); }
        if(el){ el.required = !$('#contract_ref_renter_id').val(); } // ยังไม่รู้ผู้เช่า → บังคับเลือกจาก dropdown
    }
    function get_room_form_contract_renter(room_id, renter_id){
        if(!renter_id || renter_id === 'no'){ return; }
        $.ajax({
            type: "GET",
            url: "{{ $page_url }}/get-room-form-contract/" + room_id + "/" + renter_id,
            success: function(data){
                $("#room-form-contract").html(data);
                sync_contract_renter_select();
                if (typeof initContractFormScript === 'function') { initContractFormScript(); }
            }
        });
    }
    function edit_contract(contract_id = null, hideOverlay = false){   // function ดึงข้อมูล แสดง form แก้ไขสัญญา
        $.ajax({
            type: "GET",
            url: "{{ $page_url }}/get-room-form-contract/{{$room->id}}",
            success: function(data) {
                if(contract_id != null){
                    url = "/room/update_contract/"+contract_id;
                }
                $("#room-form-contract").html(data);
                sync_contract_renter_select();

                // ซ่อน overlay ก่อน เผื่อ initContractFormScript() throw จะได้ไม่ค้าง
                if(hideOverlay){ var ov = document.getElementById('loadingOverlay'); if(ov) ov.style.display = 'none'; }
                try { initContractFormScript(); } catch(e){ console.error(e); }
            },
            error: function(xhr){
                if(hideOverlay){ var ov = document.getElementById('loadingOverlay'); if(ov) ov.style.display = 'none'; }
                console.error(xhr);
            }
        });

        $('#form_contract').show(); // ซ่อน Form แก้ไขสัญญา
        $('#room-detail-contract').hide(); // แสดง ข้อมูลสัญญา
    }

    @if ($room->status == 2 && optional($room->occupancy)->booking_type == 1)
        // ห้องรายวันที่เช็คอินแล้ว → ใช้ partial ข้อมูลผู้เข้าพัก (ไม่มีฟอร์มสัญญา) แค่ซ่อน overlay
        (function(){ var ov = document.getElementById('loadingOverlay'); if(ov) ov.style.display = 'none'; })();
    @elseif ($contract_done)
        edit_contract();        // โหลดฟอร์มแก้ไขสัญญา (ซ่อนไว้) — ไม่ซ่อน overlay
        get_contract();         // แสดงรายละเอียดสัญญาเช่า แล้วค่อยซ่อน overlay
    @else
        edit_contract();        // ยังไม่ทำสัญญา → โหลดฟอร์มทำสัญญา (async)
        // ห้องที่ยังไม่เข้าพัก/ยังไม่ทำสัญญา ไม่มีสัญญาเช่าให้รอ → ซ่อน overlay ทันที
        (function(){ var ov = document.getElementById('loadingOverlay'); if(ov) ov.style.display = 'none'; })();
    @endif


    // ตัวที่ scroll จริง: ถ้าเปิดจากผังห้อง = modal #insurance, ถ้าเป็นหน้าเต็ม = ตัวหน้าเว็บ
    function contractScroller(){
        var modalEl = document.getElementById('insurance');
        if (modalEl && modalEl.classList.contains('show')) return modalEl;
        return document.scrollingElement || document.documentElement;
    }

    // คืนตำแหน่ง scroll เดิม (ย้ำหลายเฟรม เพราะความสูงเนื้อหายังขยับหลังแทน html)
    function restoreContractScroll(scroller, top){
        if (!scroller || !top) return;
        var tries = 0;
        (function set(){
            scroller.scrollTop = top;
            if (++tries < 12) requestAnimationFrame(set);
        })();
    }

    // เลื่อนให้ส่วนที่ระบุ (เช่น กล่องบิลค่าประกัน) มาอยู่บนสุดของ modal พอดี
    // ทำ 2 รอบ เพราะความสูงเนื้อหายังขยับหลัง render (ตาราง/รูปในใบเสร็จ)
    function scrollContractTo(selector, offset){
        var scroller = contractScroller();
        var gap = (offset == null) ? 16 : offset;
        var run = function(){
            var el = document.querySelector(selector);
            if (!el) return;
            var isPage = (scroller === document.scrollingElement || scroller === document.documentElement);
            var base = isPage ? 0 : scroller.getBoundingClientRect().top;
            scroller.scrollTop = scroller.scrollTop + el.getBoundingClientRect().top - base - gap;
        };
        requestAnimationFrame(function(){ run(); setTimeout(run, 200); });
    }

    // scrollTo (optional) = selector ที่อยากให้เลื่อนไปหลังโหลดเสร็จ เช่น '#section-deposit-bill'
    // ไม่ส่งมา = คงตำแหน่ง scroll เดิมไว้
    function get_contract(scrollTo){   // function ดึงข้อมูล แสดง ข้อมูลสัญญา
        var scroller = contractScroller();
        var scrollTop = scroller.scrollTop;   // จำตำแหน่งไว้ก่อน เพื่อไม่ให้เด้งขึ้นบนหลังชำระเงิน
        $.ajax({
            type: "GET",
            url: "{{ $page_url }}/get-room-detail-contract/{{$room->id}}",
            success: function(data) {
                try { $("#room-detail-contract").html(data); } catch(e){ console.error(e); }
                // แสดงสัญญาเช่าเสร็จแล้ว → ค่อยซ่อน overlay (ครอบ try ไว้ด้านบนกัน overlay ค้างถ้า html มี script พัง)
                var ov = document.getElementById('loadingOverlay'); if(ov) ov.style.display = 'none';
                if (scrollTo) scrollContractTo(scrollTo);
                else restoreContractScroll(scroller, scrollTop);
            },
            error: function(xhr){
                var ov = document.getElementById('loadingOverlay'); if(ov) ov.style.display = 'none';
                console.error(xhr);
            }
        });

        $('#form_contract').hide(); // ซ่อน Form แก้ไขสัญญา
        $('#room-detail-contract').show(); // แสดง ข้อมูลสัญญา
    }

    // เช็คเอาท์ ห้องรายวัน (ใช้ endpoint เดียวกับหน้า check-in-detail)
    function checkOutDaily() {
        var deposit_refund = $('input[name="checkout_deposit_refund"]:checked').val();
        var remark = $('#checkout_remark').val();
        Swal.fire({
            title: 'ยืนยันการเช็คเอาท์?',
            text: 'คุณต้องการเช็คเอาท์ห้องนี้หรือไม่?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'ตกลง',
            cancelButtonText: 'ยกเลิก',
            didOpen: () => { Swal.getConfirmButton().focus(); }
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: "/room/day-check-out/{{ $room->ref_occupancy_id }}",
                    type: 'POST',
                    data: {
                        _token: "{{ csrf_token() }}",
                        deposit_refund: deposit_refund,
                        remark: remark
                    },
                    success: function(response) {
                        if (response.message == null) {
                            Swal.fire('เช็คเอาท์เรียบร้อยแล้ว', '', 'success').then(() => {
                                window.location.href = '/room';
                            });
                        } else {
                            Swal.fire({ html: `<div style="color:red; font-size: 20px;">${response.message}</div>`, icon: 'error' });
                        }
                    },
                    error: function (xhr) {
                        if (xhr.responseJSON && xhr.responseJSON.errors) {
                            let messages = '';
                            $.each(xhr.responseJSON.errors, function (key, value) { messages += value + '<br>'; });
                            Swal.fire({ title: 'เกิดข้อผิดพลาด', html: messages, icon: 'error' });
                        } else {
                            Swal.fire('เกิดข้อผิดพลาด', '', 'error');
                            console.error('เกิดข้อผิดพลาด:', xhr);
                        }
                    }
                });
            }
        });
    }

    document.getElementById('add_expenses').addEventListener('click', function() {
        var newExpense = document.getElementById('new-expense-template').cloneNode(true);
        newExpense.style.display = 'block';
        newExpense.removeAttribute('id');
        document.getElementById('expenses-list').appendChild(newExpense);
        newExpense.querySelector('.remove-expense').addEventListener('click', function() {
            newExpense.remove();
        });
    });
</script>





{{-- ////////////////////////////////////////////////////////////////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////////////////

ชำระเงิน ชำระเงิน ชำระเงิน ชำระเงิน ชำระเงิน ชำระเงิน ชำระเงิน ชำระเงิน ชำระเงิน ชำระเงิน ชำระเงิน ชำระเงิน
ชำระเงิน ชำระเงิน ชำระเงิน ชำระเงิน ชำระเงิน ชำระเงิน ชำระเงิน ชำระเงิน ชำระเงิน ชำระเงิน ชำระเงิน ชำระเงิน

////////////////////////////////////////////////////////////////////////////////////////////////////////
//////////////////////////////////////////////////////////////////////////////////////////////////////// --}}
                    <div class="tab-pane fade" id="navs-pills-top-payment" role="tabpanel">
                            <style>
                                /* แถวที่ชี้อยู่พื้นฟ้า ให้ตัวสถานะเป็นสีขาวตามแถว จะได้อ่านออก */
                                .select2-results__option--highlighted .bill-month-status { color: inherit !important; }
                            </style>
                            <label class="mb-1">เลือกบิลย้อนหลัง</label>
                            <select name="month" id="select2month" class="select2 form-select form-select-lg" onchange="get_bill(this.value)" required @if($month_year_bill->isEmpty()) disabled @endif>
                                @if ($month_year_bill->isEmpty())
                                    <option value="">ไม่มีบิลค้างชำระ / ชำระเงิน</option>
                                @endif
                                @foreach ($month_year_bill as $month)
                                    @php
                                        $month_key = $month->year.'-'.$month->month;
                                        $month_overdue = in_array($month_key, $overdue_months ?? []);
                                    @endphp
                                    <option value="{{ $month_key }}" data-status="{{ $month_overdue ? 'overdue' : '' }}">{{ $month_thai[$month->month].'/'.$month->year.($month_overdue ? ' (ค้างชำระ)' : '') }}</option>
                                @endforeach
                            </select>
                        <div id="bill">

                        </div>

                        {{-- ผู้เช่ารายวัน: ใบเสร็จค่าเอ็นเตอร์เทน (รายจ่ายของห้อง) ของการจอง/เข้าพักปัจจุบัน --}}
                        @if (optional($room->occupancy)->booking_type == 1)
                            <div class="mt-4">
                                @include('room.partials.entertain-receipts', ['occupancy' => $room->occupancy])
                            </div>
                        @endif
                    </div>




                    
{{-- ////////////////////////////////////////////////////////////////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////////////////

รายการทรัพย์สิน รายการทรัพย์สิน รายการทรัพย์สิน รายการทรัพย์สิน รายการทรัพย์สิน รายการทรัพย์สิน รายการทรัพย์สิน รายการทรัพย์สิน รายการทรัพย์สิน รายการทรัพย์สิน รายการทรัพย์สิน รายการทรัพย์สิน
รายการทรัพย์สิน รายการทรัพย์สิน รายการทรัพย์สิน รายการทรัพย์สิน รายการทรัพย์สิน รายการทรัพย์สิน รายการทรัพย์สิน รายการทรัพย์สิน รายการทรัพย์สิน รายการทรัพย์สิน รายการทรัพย์สิน รายการทรัพย์สิน

////////////////////////////////////////////////////////////////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////////////////
//////////////////////////////////////////////////////////////////////////////////////////////////////// --}}

                        <div class="tab-pane fade mb-5 px-5" id="navs-pills-top-assets" role="tabpanel">
                          {{-- <label class="mb-2" style="font-weight: 500;font-size: large;color:black;margin-left:30px;" for="">รายการทรัพย์สินทั้งหมด</label> --}}
                              <table class="table table-detail table-bordered">
                                  <thead>
                                      <tr>
                                          <th style="vertical-align: middle;font-weight: 500;">รายการ</th>
                                          <th style="vertical-align: middle;font-weight: 500;">ค่าปรับ</th>
                                          <th width="30%" style="vertical-align: middle;font-weight: 500;">สถานะ</th>
                                      </tr>
                                  </thead>
                                  <tbody>
                                    @foreach ($asset as $asset_v)
                                      <tr>
                                          <td> {{ $asset_v->name }} </td>
                                          <td> {{number_format($asset_v->fine)}} </td>
                                          <td>
                                            @if (@$asset_has_room[$asset_v->id] == 1) {{-- ถ้า status = 1 ให้แสดงว่ามี --}}
                                                <span class="text-success">
                                                    <i class="ti ti-checkbox"></i>
                                                    มี
                                                </span>
                                            @endif
                                            <a href="javascript:void(0);" onclick="getDetailAsset({{ @$room->id}},{{$asset_v->id}})"><span class="badge bg-label-dark">ตั้งค่าข้อมูล</span></a>
                                          </td>
                                      </tr>
                                    @endforeach
                                      {{-- <tr>
                                          <td>ตู้เย็น</td>
                                          <td> {{number_format(2000)}} </td>
                                          <td>
                                            <span class="text-success">
                                                <i class="ti ti-checkbox"></i>
                                                มี
                                            </span>
                                          </td>
                                      </tr> --}}
                                  </tbody>
                              </table>
                          </div>





{{-- ////////////////////////////////////////////////////////////////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////////////////

ย้ายออก ย้ายออก ย้ายออก ย้ายออก ย้ายออก ย้ายออก ย้ายออก ย้ายออก ย้ายออก ย้ายออก ย้ายออก ย้ายออก
ย้ายออก ย้ายออก ย้ายออก ย้ายออก ย้ายออก ย้ายออก ย้ายออก ย้ายออก ย้ายออก ย้ายออก ย้ายออก ย้ายออก

////////////////////////////////////////////////////////////////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////////////////
//////////////////////////////////////////////////////////////////////////////////////////////////////// --}}

                            <div class="tab-pane fade" id="navs-pills-top-MoveOut" role="tabpanel">
                                @if($room->status == 2)
                                    {{-- @include('room/move-out') --}}
                                @else
                                
                                @endif
                            </div>
@endif


                            
{{-- ////////////////////////////////////////////////////////////////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////////////////

การแจ้ง การแจ้ง การแจ้ง การแจ้ง การแจ้ง การแจ้ง การแจ้ง การแจ้ง การแจ้ง การแจ้ง การแจ้ง การแจ้ง
การแจ้ง การแจ้ง การแจ้ง การแจ้ง การแจ้ง การแจ้ง การแจ้ง การแจ้ง การแจ้ง การแจ้ง การแจ้ง การแจ้ง

////////////////////////////////////////////////////////////////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////////////////
//////////////////////////////////////////////////////////////////////////////////////////////////////// --}}

                            <div class="tab-pane fade" id="navs-pills-top-Notificate" role="tabpanel">
                                <div class="card shadow-none bg-transparent">
                                    <div class="card-body mb-4" style="background-color: #f5f5f5;border-radius: 1em;border: 1.6px solid #b5b5b56b;">
                                        @foreach ($notificate as $key => $noti)
                                            
                                        <div class="d-flex mb-2">
                                            {{-- วงกลมเต็มความกว้างคอลัมน์ เท่ารูป notificate.png เดิม (width 100%) — ไอคอนย่อ/ขยายตามวงด้วย cqw --}}
                                            <div class="col-sm-2" style="container-type: inline-size;">
                                                @php $nt_cur = \App\Models\Notificate::TYPES[(int) $noti->type] ?? null; @endphp
                                                <span class="d-flex align-items-center justify-content-center rounded-circle text-white" style="width:100%;aspect-ratio:1/1;font-size:48cqw;background: {{ $nt_cur['color'] ?? '#6b7280' }};">
                                                    @include('partials.notificate-icon', ['type' => $noti->type])
                                                </span>
                                            </div>
                                            <div class="col-sm-9 px-4">
                                                <b class="dam border-bottom border-light mb-2" style="display: block;">
                                                    <span style="color: {{ $nt_cur['color'] ?? '#6b7280' }};">[{{ $noti->type_label }}]</span>
                                                    ห้อง {{ $noti->room->name.' '.$noti->title }}
                                                </b>
                                                    <span>{{ $noti->detail }}</span>
                                                    @if (!empty($noti->tech_detail))<div class="small text-muted"><i class="fas fa-tools me-1"></i>ช่าง: {{ $noti->tech_detail }}</div>@endif
                                                    <br>
                                                    <button class="btn btn-info btn-sm waves-effect waves-light mt-3 m-auto me-1" onclick="viewNotiDetail({{$noti->id}})" >
                                                        ดูรายละเอียด
                                                    </button>
                                                    {{-- สถานะ + ปุ่มตามบทบาท (ช่างซ่อม=อนุมัติ, ธุระการ=เสร็จสิ้น/ยกเลิก) → notiAction() กลาง --}}
                                                    <span class="ms-1" style="vertical-align: bottom;">{!! $noti->status_badge !!}</span>
                                                    @if ($noti->canApprove(Auth::user()))
                                                        <button class="btn btn-warning btn-sm waves-effect waves-light mt-3 m-auto" onclick="viewNotiDetail({{$noti->id}})" >
                                                            <i class="fas fa-user-check me-1"></i>อนุมัติ
                                                        </button>
                                                    @endif
                                                    @if ($noti->canComplete(Auth::user()))
                                                        <button class="btn btn-success btn-sm waves-effect waves-light mt-3 m-auto" onclick="notiAction({{$noti->id}}, 'complete')" >
                                                            <i class="fa fa-check me-1"></i>เสร็จสิ้น
                                                        </button>
                                                    @endif
                                                    @if ($noti->canCancel(Auth::user()))
                                                        <button class="btn btn-label-secondary btn-sm waves-effect mt-3 m-auto" onclick="notiAction({{$noti->id}}, 'cancel')" >
                                                            <i class="fas fa-ban me-1"></i>ยกเลิก
                                                        </button>
                                                    @endif
                                            </div>
                                        </div>
                                        @if (!$loop->last)
                                            <hr>
                                        @endif
                                        @endforeach

                                    </div>
                                    {{-- <button type="button" class="btn btn-success waves-effect waves-light mt-3 m-auto"></button> --}}
                                    <button class="btn btn-success waves-effect waves-light mt-3 m-auto"
                                            tabindex="0" aria-controls="DataTables_Table_0"
                                            type="button" aria-haspopup="dialog"
                                            aria-expanded="false" data-bs-toggle="modal" data-bs-target="#addserviceModal"
                                            onclick="addserviceModal({{ $room->id }},'{{ $room->name }}')"
                                            {{-- aria-expanded="false" data-bs-toggle="modal" data-bs-target="#addRenter" --}}
                                            {{-- onclick="reserveOneRoom({{ $room->id }}, '{{ $room->room_name}} ')" --}}
                                            >
                                        <span><i class="ti ti-plus"></i> เพิ่มการแจ้ง</span>
                                    </button>

                                </div>
                            </div>





{{-- ////////////////////////////////////////////////////////////////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////////////////

การจอง การจอง การจอง การจอง การจอง การจอง การจอง การจอง การจอง การจอง การจอง การจอง
การจอง การจอง การจอง การจอง การจอง การจอง การจอง การจอง การจอง การจอง การจอง การจอง

////////////////////////////////////////////////////////////////////////////////////////////////////////
////////////////////////////////////////////////////////////////////////////////////////////////////////
//////////////////////////////////////////////////////////////////////////////////////////////////////// --}}

                            <div class="tab-pane fade" id="navs-pills-top-double-reserve" role="tabpanel">
                                
                                <div class="card shadow-none bg-transparent">
                                    <div class="card-body mb-4" style="background-color: #f5f5f5;border-radius: 1em;border: 1.6px solid #b5b5b56b;">
                                        @foreach ($renter_wait_for_check_in as $key => $rwfci)
                                        <a href="/room/check-in-detail/{{ $rwfci->id }}">
                                            <div class="d-flex mb-2">
                                                <div class="col-sm-2">
                                                    {{-- @if ()
                                                        
                                                    @endif --}}
                                                    @if ($rwfci->booking_type == 1)
                                                        <img src="upload/renter/day.png" width="100%" style="border-radius: 50%;">
                                                    @else
                                                        <img src="upload/renter/month.png" width="100%" style="border-radius: 50%;">
                                                    @endif
                                                </div>
                                                <div class="col-sm-9 px-4">
                                                    <b class="dam border-bottom border-light mb-2" style="display: block;">
                                                        {{ $rwfci->room_for_rent?->renter?->fullName() ?? '-' }}
                                                    </b>
                                                    @if ($rwfci->room_for_rent)
                                                    <b class="dam border-bottom border-light mb-2" style="display: block;">
                                                        วันที่เข้าพัก {{ date('d/m/Y', strtotime($rwfci->room_for_rent->start_stay_date)).' - '.date('d/m/Y', strtotime($rwfci->room_for_rent->end_stay_date)) }}
                                                    </b>
                                                    @endif
                                                    {{-- <b class="dam border-bottom border-light mb-2" style="display: block;">
                                                        มัดจำแล้ว {{ number_format($rwfci->deposit) }}
                                                    </b> --}}
                                                    @php
                                                        // การจองที่ยังไม่มีใบเสร็จค่าเช่า/ค่าจอง (เช่น จองแบบไม่เก็บมัดจำ) — เดิม ?? ฝั่งขวาอ่าน property ของ null → หน้าห้องพังทั้งหน้า
                                                        $rwfci_total = $rwfci->receipt_rent_bill?->total_amount ?? $rwfci->receipt_reserve_bill?->total_amount;
                                                    @endphp
                                                    <b class="dam border-bottom border-light mb-2" style="display: block;">
                                                        ราคาทั้งหมด {{ $rwfci_total !== null ? number_format($rwfci_total).' บาท' : '- (ยังไม่มีใบเสร็จ)' }}
                                                    </b>
                                                    @if (@$rwfci->contract)
                                                        <b class="dam border-bottom border-light mb-2 text-warning" style="display: block;">
                                                            ทำสัญญาเช่าแล้ว
                                                        </b>
                                                    @endif
                                                </div>
                                            </div>
                                        </a>
                                        @endforeach

                                    </div>
                                    <button class="btn btn-info waves-effect waves-light mt-3 m-auto dropdown-toggle px-2"
                                            data-bs-toggle="dropdown"
                                            data-trigger="hover"
                                            id="hover-dropdown-demo"
                                            {{-- onclick="window.location.href='/room/reserve/{{ $room->id }}'" --}}
                                            >
                                        <span class="me-2"><i class="ti ti-plus"></i> เพิ่มการจอง</span>
                                    </button>
                                    <ul class="dropdown-menu">
                                        <li><a class="dropdown-item" href="/room/reserve/{{ $room->id }}">รายเดือน</a></li>
                                        <li><a class="dropdown-item" href="/room/reserve/day/{{ $room->id }}">รายวัน</a></li>
                                    </ul>
                                </div>
                            </div>
                            
{{-- //////////////////////////////////////////////////////////////////////////////////////////////////////// --}}
                        </div>
                    </div>
                </div>
                
        </div>
        
    </div>
      
<script>    
    get_bill_selected();
    // dropdown มีเฉพาะเดือนที่มีบิล (ค้างชำระ/ชำระเงิน) → โหลดบิลของเดือนที่เลือกอยู่ (ค่าเริ่มต้น = เดือนล่าสุด)
    // ไม่มีเดือนเลย → แสดงข้อความแทน ไม่ยิง get-bill
    function get_bill_selected(){
        var month = $('#select2month').val();
        if (month) {
            get_bill(month);
        } else {
            $("#bill").html('<div class="alert alert-secondary text-center mt-4 mb-0">ไม่มีบิลค่าเช่าค้างชำระหรือชำระเงินของผู้เช่าปัจจุบัน</div>');
        }
    }
    function editAssetModal(){
        var myModal = new bootstrap.Modal(document.getElementById('editAssetModal'));
            myModal.show();
    }
    function viewNotiDetail(id) {
        const modalNotiDetail = new bootstrap.Modal(document.getElementById('notiDetail'));
        modalNotiDetail.show();
        $.ajax({
            type: "GET",
            url: "notificate/view/"+id,
            success: function(data) {
                $("#viewNotificate").html(data);
            }
        });

    }
    // get_bill()
    function get_bill(month){
        if (window._syncingBillMonth) return; // เรียกจาก syncBillMonthOption → ไม่ต้องโหลดซ้ำ
        $.ajax({
            type: "GET",
            url: "{{ $page_url }}/get-bill/{{$room->id}}/"+month,
            success: function(data) {
                $("#bill").html(data);
                syncBillMonthOption();
            }
        });
    }
    // หลังชำระเงินในแท็บชำระเงิน: บิลที่ชำระครบย้ายไปแสดงใน "เดือนของวันที่ชำระเงิน" → เลือกเดือนนั้น (เพิ่มตัวเลือกถ้ายังไม่มี) แล้วโหลดบิล
    function roomBillGotoMonth(key, fallbackKey){
        var $sel = $('#select2month');
        var p = String(key || '').split('-'), y = +p[0], m = +p[1];
        if (!y || !m) { get_bill(fallbackKey); return; }
        key = y + '-' + m;
        if (!$sel.find('option[value="' + key + '"]').length) {
            var thai = ['', 'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
            var $opt = $('<option>').val(key).attr('data-status', '').text(thai[m] + '/' + y);
            var placed = false;
            $sel.find('option').each(function () { // เรียงเดือนล่าสุดก่อน
                var q = String(this.value).split('-');
                if ((+q[0]) * 100 + (+q[1]) < y * 100 + m) { $opt.insertBefore(this); placed = true; return false; }
            });
            if (!placed) $sel.append($opt);
        }
        window._syncingBillMonth = true;
        try { $sel.prop('disabled', false).val(key).trigger('change.select2'); } finally { window._syncingBillMonth = false; }
        get_bill(key);
    }
    // หลังโหลดบิล: ปรับ "(ค้างชำระ)" ของเดือนนั้นใน dropdown ให้ตรงสถานะจริง (จ่ายครบ → เอาออก, ยกเลิกใบเสร็จ → ใส่กลับ)
    function syncBillMonthOption(){
        var $state = $('#bill-month-state');
        if (!$state.length) return;
        var $opt = $('#select2month option[value="' + $state.data('month') + '"]');
        if (!$opt.length) return;
        var overdue = String($state.data('overdue')) === '1';
        var base = $opt.text().replace(/\s*\(ค้างชำระ\)\s*$/, '');
        $opt.text(overdue ? base + ' (ค้างชำระ)' : base)
            .attr('data-status', overdue ? 'overdue' : '')
            .data('status', overdue ? 'overdue' : '');
        // ให้ select2 วาดข้อความที่เลือกอยู่ใหม่ — jQuery trigger ยังเรียก onchange="get_bill()" แม้ใส่ namespace
        // จึงต้องกันด้วย flag ไม่งั้นโหลดบิลวนไม่หยุด (ฟอร์มถูกแทนที่ตลอด กดชำระเงินไม่ติด)
        window._syncingBillMonth = true;
        try { $('#select2month').trigger('change.select2'); } finally { window._syncingBillMonth = false; }
    }
    function get_move_out(){
        $.ajax({
            type: "GET",
            url: "{{ $page_url }}/get-move-out/{{$room->id}}",
            success: function(data) {
                $("#navs-pills-top-MoveOut").html(data.html);
                if (data.empty) return; // ห้องว่าง/ยังไม่มีสัญญา → แสดงข้อความอย่างเดียว ไม่ต้องโหลดฟอร์มใบเสร็จต่อ
                calculateTotal()
                if(data.invoice_move_out == 0){
                    editFormReceipt();   
                }else{
                    get_move_out_detail_receipt();   
                }
                // alert(123);
                // $(".move-out-summary").html(data.cal);

                new TomSelect("#select-renter", {
                    create: false,      // ไม่ให้พิมพ์เพิ่มเอง
                    maxItems: 1,        // จำกัดให้เลือกได้ 1 ค่า
                    allowEmptyOption: true, // แสดง option แรกที่ไม่มีค่า (เช่น "-- กรุณาเลือก --")
                    sortField: {
                        field: "text",
                        direction: "asc"
                    }
                });
            }
        });
    }
    function editFormReceipt(){  // ดึง Form ใบเสร็จย้ายออก
        $.ajax({
            type: "GET",
            url: "{{ $page_url }}/get-move-out-form-receipt/{{$room->id}}",
            success: function(data) {
                $("#form_moveout_receipt").html(data);
                // $(".move-out-summary").html(data.cal);
                calculateTotal()
                calculate_2Price()
            }
        });
    }
    function get_move_out_detail_receipt(){  // ดึง รายละเอียด ใบเสร็จย้ายออก
        $.ajax({
            type: "GET",
            url: "{{ $page_url }}/get-move-out-detail-receipt/{{$room->id}}",
            success: function(data) {
                calculateTotal()
                calculate_2Price()
                $("#form_moveout_receipt").html(data.move_out_receipt_bill);
                $(".move-out-summary").html(data.cal);
            }
        });
    }
    function get_move_out_detail_bad_debt_bill(){  // ดึงรายการหนี้สูญ (บันทึกแล้วแสดงรายละเอียด ยังไม่บันทึกแสดงฟอร์ม)
        $.ajax({
            type: "GET",
            url: "{{ $page_url }}/get-move-out-detail-bad-debt-bill/{{$room->id}}",
            success: function(data) {
                $("#form_bad_debt_bill").html(data);
            }
        });
    }
    function editFormBadDebt(){  // ดึง Form รายการหนี้สูญ สำหรับแก้ไข (กรณีผู้เช่าหนี)
        $.ajax({
            type: "GET",
            url: "{{ $page_url }}/get-move-out-form-bad-debt-bill/{{$room->id}}",
            success: function(data) {
                $("#form_bad_debt_bill").html(data);
            }
        });
    }
    // ปุ่มอนุมัติ/เสร็จสิ้น/ยกเลิก การแจ้ง = notiAction() กลาง (partials/notificate-alerts) → เสร็จแล้วรีเฟรชผังห้อง + modal ห้องนี้ (ถ้ายังเปิดอยู่) แล้วกลับแท็บการแจ้ง
    window.onNotificateChanged = function () {
        if (typeof loadData === 'function' && typeof page !== 'undefined') { loadData(page); }
        var $tabPane = $('#navs-pills-top-Notificate');
        if (!$tabPane.length || !$tabPane.closest('.modal').hasClass('show')) { return; }
        view('{{$room->id}}');
        setTimeout(function () {
            var triggerEl = document.querySelector('[data-bs-target="#navs-pills-top-Notificate"]');
            if (triggerEl) { new bootstrap.Tab(triggerEl).show(); }
        }, 1000);
    };
    $('#pay2').on('submit', function(event) {
            event.preventDefault(); // ป้องกันการส่งฟอร์มปกติ
            if(!this.checkValidity()) {
                // ถ้าฟอร์มไม่ถูกต้อง
                this.reportValidity();
                return console.log('ฟอร์มไม่ถูกต้อง');
            }
            // return alert(123);
            Swal.fire({
                title: 'ยืนยันการดำเนินการ?',
                text: 'คุณต้องการ หักจากเงินประกัน หรือไม่?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'ตกลง',
                cancelButtonText: 'ยกเลิก',
                showDenyButton: false,
            didOpen: () => {
                // โฟกัสที่ปุ่ม confirm
                Swal.getConfirmButton().focus();
            }
            }).then((result) => {
                Swal.fire('หักจากเงินประกันเรียบร้อยแล้ว', '', 'success');

                if (result.isConfirmed) {
                    $.ajax({
                        url: '{{$page_url}}/approve/{{$room->id}}', // เปลี่ยน URL เป็นจุดหมายที่ต้องการ
                        type: 'POST',
                        data: $(this).serialize(),
                        success: function(response) {
                            if(response == true){
                                Swal.fire('แก้ไขพนักงานเรียบร้อยแล้ว', '', 'success');
                                loadData(page);
                                view('{{$room->id}}');
                            }
                        },
                        error: function(error) {
                            Swal.fire('เกิดข้อผิดพลาด', '', 'error');
                            console.error('เกิดข้อผิดพลาด:', error);
                        }
                    });
                } else if (result.isDismissed) {
                    // Swal.fire('ยกเลิกการดำเนินการ', '', 'info');
                }
            });
        });
    $('#edit_user').on('submit', function(event) {
            event.preventDefault(); // ป้องกันการส่งฟอร์มปกติ
            if(!this.checkValidity()) {
                // ถ้าฟอร์มไม่ถูกต้อง
                this.reportValidity();
                return console.log('ฟอร์มไม่ถูกต้อง');
            }
            // return alert(123);
            Swal.fire({
                title: 'ยืนยันการดำเนินการ?',
                text: 'คุณต้องการ แก้ไข พนักงาน หรือไม่?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'ตกลง',
                cancelButtonText: 'ยกเลิก',
                showDenyButton: false,
            didOpen: () => {
                // โฟกัสที่ปุ่ม confirm
                Swal.getConfirmButton().focus();
            }
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: '{{$page_url}}/{{$room->id}}', // เปลี่ยน URL เป็นจุดหมายที่ต้องการ
                        type: 'POST',
                        data: $(this).serialize(),
                        success: function(response) {
                            if(response == true){
                                Swal.fire('แก้ไขพนักงานเรียบร้อยแล้ว', '', 'success');
                                loadData(page);
                                view('{{$room->id}}');
                            }
                        },
                        error: function (xhr) {
                            if (xhr.responseJSON && xhr.responseJSON.errors) {
                                let messages = '';
                                $.each(xhr.responseJSON.errors, function (key, value) {
                                    messages += value + '<br>';
                                });

                                Swal.fire({
                                    title: 'เกิดข้อผิดพลาด',
                                    html: messages,
                                    icon: 'error',
                                });
                            } else {
                                Swal.fire('เกิดข้อผิดพลาด', '', 'error');
                                console.error('เกิดข้อผิดพลาด:', xhr);
                            }
                        }
                    });
                } else if (result.isDismissed) {
                    // Swal.fire('ยกเลิกการดำเนินการ', '', 'info');
                }
            });
        });
        $('#formAssetModal').on('submit', function(event) {
            event.preventDefault(); // ป้องกันการส่งฟอร์มปกติ

            if (!this.checkValidity()) {
                this.reportValidity();
                return console.log('ฟอร์มไม่ถูกต้อง');
            }

            Swal.fire({
                title: 'ยืนยันการดำเนินการ?',
                text: 'คุณต้องการ แก้ไข ทรัพย์สิน หรือไม่?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'ตกลง',
                cancelButtonText: 'ยกเลิก',
                showDenyButton: false,
                didOpen: () => {
                    Swal.getConfirmButton().focus();
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    // ใช้ FormData แทน serialize เพื่อส่งไฟล์ได้
                    let form = document.getElementById('formAssetModal');
                    let formData = new FormData(form);
                    formData.append('_token', '{{ csrf_token() }}'); // สำหรับ Laravel CSRF

                    $.ajax({
                        url: '{{$page_url}}/asset/update_asset',
                        type: 'POST',
                        data: formData,
                        contentType: false, // ต้องมีเพื่อให้ส่ง multipart/form-data ได้
                        processData: false,
                        success: function(response) {
                            if (response == true) {
                                var modalEl = document.getElementById('editAssetModal');
                                var modalInstance = bootstrap.Modal.getInstance(modalEl); // <-- ดึง instance ที่เปิดอยู่
                                if (modalInstance) {
                                    modalInstance.hide(); // <-- ซ่อน modal ที่เปิดอยู่จริง
                                }
                                loadData(page);
                                view('{{$room->id}}');
                                Swal.fire('แก้ไข ทรัพย์สิน เรียบร้อยแล้ว', '', 'success').then((result) => {
                                    if (result.isConfirmed) {
                                        // สั่งให้เปิด Tap รายการทรัพย์สิน
                                        const targetTab = document.querySelector('button[data-bs-target="#navs-pills-top-assets"]');
                                        if (targetTab) {
                                            const tab = new bootstrap.Tab(targetTab);
                                            tab.show();
                                        }
                                    }
                                });

                            }
                        },
                        error: function (xhr) {
                            if (xhr.responseJSON && xhr.responseJSON.errors) {
                                let messages = '';
                                $.each(xhr.responseJSON.errors, function (key, value) {
                                    messages += value + '<br>';
                                });

                                Swal.fire({
                                    title: 'เกิดข้อผิดพลาด',
                                    html: messages,
                                    icon: 'error',
                                });
                            } else {
                                Swal.fire('เกิดข้อผิดพลาด', '', 'error');
                                console.error('เกิดข้อผิดพลาด:', xhr);
                            }
                        }
                    });
                }
            });
        });

    $('#change_room_btn').on('click', function(event) {
            event.preventDefault(); // ป้องกันการส่งฟอร์มปกติ
            if(!this.checkValidity()) {
                // ถ้าฟอร์มไม่ถูกต้อง
                this.reportValidity();
                return console.log('ฟอร์มไม่ถูกต้อง');
            }
            var room_name = $("#change_room option:selected").text();
            // ห้องที่มีหลายช่วง: ระบุการจองที่จะย้ายในข้อความยืนยันด้วย
            var move_booking_text = $('#move_occupancy').length ? $.trim($('#move_occupancy option:selected').text()).replace(/\s+/g, ' ') : '';
            // หน้านี้ถูกโหลดอยู่ใน modal ของ bootstrap ซึ่ง enforceFocus จะแย่งโฟกัสกลับเข้า modal ตลอด
            // ทำให้พิมพ์ในช่องของ Swal ไม่ได้ → สั่ง Swal ให้ render อยู่ "ใน" modal ที่เปิดอยู่ (ตัวบนสุด)
            var open_modals = document.querySelectorAll('.modal.show');
            var swal_target = open_modals.length ? open_modals[open_modals.length - 1] : document.body;
            Swal.fire({
                target: swal_target,
                title: 'ยืนยันการดำเนินการ?',
                html: (move_booking_text ? 'การจอง: <b>'+$('<div>').text(move_booking_text).html()+'</b><br>' : '')
                    + 'คุณต้องการย้ายไปห้อง &nbsp;<span class="text-success">'+room_name+'</span> &nbsp;หรือไม่?',
                icon: 'warning',
                // หมายเหตุการย้ายห้อง — บันทึกลงประวัติการย้ายห้อง (room_move_histories.remark)
                input: 'textarea',
                inputLabel: 'หมายเหตุการย้ายห้อง',
                inputPlaceholder: 'ระบุเหตุผล/รายละเอียดการย้ายห้อง',
                inputAttributes: { 'aria-label': 'หมายเหตุการย้ายห้อง' },
                inputValidator: (value) => {
                    if (!value || !value.trim()) {
                        return 'กรุณากรอกหมายเหตุการย้ายห้อง';
                    }
                },
                showCancelButton: true,
                confirmButtonText: 'ตกลง',
                cancelButtonText: 'ยกเลิก',
                showDenyButton: false,
                didOpen: () => {
                    // โฟกัสที่ช่องหมายเหตุ
                    var input = Swal.getInput();
                    if (input) { setTimeout(function(){ input.focus(); }, 0); }
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: '/room/change_room/{{$room->id}}/'+$("#change_room").val(), // เปลี่ยน URL เป็นจุดหมายที่ต้องการ
                        type: 'POST',
                        data: {
                            _token: '{{ csrf_token() }}',
                            remark: (result.value || '').trim(),
                            occupancy_id: $('#move_occupancy').val() || ''   // การจองที่จะย้าย (ว่าง = การเข้าพักปัจจุบันของห้อง)
                        },
                        success: function(response) {
                            if(response && response.status){
                                loadData(page);
                                if (typeof summary === 'function') { summary(); }
                                Swal.fire('ย้ายห้องเรียบร้อยแล้ว', '', 'success')
                                // เปิดห้องใหม่ (สถานะ "เช็คอินแล้ว รอทำสัญญา") เพื่อทำสัญญาต่อ
                                view(response.new_room_id)
                                // $('#room-rental-contract').html('');
                            } else {
                                Swal.fire({
                                    title: 'ไม่สามารถย้ายห้องได้',
                                    html: (response && response.message) ? response.message : 'เกิดข้อผิดพลาด',
                                    icon: 'error',
                                });
                            }
                        },
                        error: function (xhr) {
                            if (xhr.responseJSON && xhr.responseJSON.errors) {
                                let messages = '';
                                $.each(xhr.responseJSON.errors, function (key, value) {
                                    messages += value + '<br>';
                                });

                                Swal.fire({
                                    title: 'เกิดข้อผิดพลาด',
                                    html: messages,
                                    icon: 'error',
                                });
                            } else {
                                Swal.fire('เกิดข้อผิดพลาด', '', 'error');
                                console.error('เกิดข้อผิดพลาด:', xhr);
                            }
                        }
                    });
                } else if (result.isDismissed) {
                    // Swal.fire('ยกเลิกการดำเนินการ', '', 'info');
                }
            });
        });
        $('#period, #contract_date').on('input', function() {
            var contractDate = $('#contract_date').val();
            var period = $('#period').val();

            // ตรวจสอบว่า contractDate และ period มีค่าหรือไม่
            if (contractDate && period && !isNaN(period)) {
                var dateParts = contractDate.split('/');
                var day = dateParts[0];
                var month = dateParts[1];
                var year = dateParts[2];

                // สร้างวันในรูปแบบปี, เดือน, วัน
                var date = new Date(year, month - 1, day);

                // เพิ่มเดือนตาม period ที่ใส่
                var __day = date.getDate(); // บวกเดือนแบบไม่ล้น: 31/01 + 1 เดือน = 28/02 (ไม่ใช่ 03/03)
                date.setMonth(date.getMonth() + parseInt(period));
                if (date.getDate() !== __day) date.setDate(0);

                // แปลงวันที่กลับเป็นรูปแบบ day/month/year
                var newDate = ('0' + date.getDate()).slice(-2) + '/' + ('0' + (date.getMonth() + 1)).slice(-2) + '/' + date.getFullYear();

                // ใส่วันที่ที่คำนวณในฟิลด์ contract_end_date
                $('#contract_end_date').val(newDate);
            }
        });
        var url = "/room/insert_contract";

        $('#form_contract').on('submit', function(event) {
            event.preventDefault(); // ป้องกันการส่งฟอร์มปกติ

            if(!this.checkValidity()) {
                // ถ้าฟอร์มไม่ถูกต้อง
                this.reportValidity();
                return console.log('ฟอร์มไม่ถูกต้อง');
            }


            if("{{ $contract_done ? 1 : 0 }}" == 1 ){   // ถ้าทำสัญญาแล้ว → แก้ไขสัญญาเดิม

                url = "/room/update_contract/{{ @$contract->id }}";

            }
            Swal.fire({
                title: 'ยืนยันการดำเนินการ?',
                text: 'คุณต้องการเพิ่ม สัญญา หรือไม่?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'ตกลง',
                cancelButtonText: 'ยกเลิก',
                showDenyButton: false,
                didOpen: () => {
                    // โฟกัสที่ปุ่ม confirm
                    Swal.getConfirmButton().focus();
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: url, // เปลี่ยน URL เป็นจุดหมายที่ต้องการ
                        type: 'POST',
                        data: new FormData(document.getElementById('form_contract')), // FormData เพื่อแนบรูปบัตรประชาชนได้
                        processData: false,
                        contentType: false,
                        success: function(response) {
                            loadData(page);
                            summary();
                            Swal.fire('บันทึกสัญญาเรียบร้อยแล้ว', '', 'success').then(function(){
                                get_contract();   // แสดงรายละเอียดสัญญาที่บันทึกในแท็บเดิม
                            });
                        },
                        error: function (xhr) {
                            if (xhr.responseJSON && xhr.responseJSON.errors) {
                                let messages = '';
                                $.each(xhr.responseJSON.errors, function (key, value) {
                                    messages += value + '<br>';
                                });

                                Swal.fire({
                                    title: 'เกิดข้อผิดพลาด',
                                    html: messages,
                                    icon: 'error',
                                });
                            } else {
                                Swal.fire('เกิดข้อผิดพลาด', '', 'error');
                                console.error('เกิดข้อผิดพลาด:', xhr);
                            }
                        }
                    });
                } else if (result.isDismissed) {
                    // Swal.fire('ยกเลิกการดำเนินการ', '', 'info');
                }
            });
        });
        function change_room(){
            // เลือกกลับเป็น "ย้ายห้อง" (value=all) → ปิดปุ่มยืนยัน
            var v = $('#change_room').val();
            $('#change_room_btn').prop('disabled', !v || v === 'all');
        }
        // เปลี่ยนการจองที่จะย้าย → รายการห้องปลายทาง = ห้องที่ย้ายการจองนั้นไปได้ (ว่าง / ช่วงวันไม่ทับ)
        $(document).off('change.moveOcc').on('change.moveOcc', '#move_occupancy', function () {
            var rooms = $(this).find('option:selected').data('rooms') || [];
            var $sel = $('#change_room');
            if (!$sel.length) return;
            $sel.empty().append($('<option>', { value: 'all', text: 'ย้ายห้อง' }));
            rooms.forEach(function (r) { $sel.append($('<option>', { value: r.id, text: r.name })); });
            $sel.val('all').trigger('change');   // select2 อัปเดตตัวที่แสดง + ปิดปุ่มยืนยัน (onchange → change_room)
        });
        // select2 ของ "การจองที่จะย้าย" และ "ห้องปลายทาง" (ค้นหาได้) — dropdown ต้องอยู่ใน modal ไม่งั้นพิมพ์ค้นหา/เลื่อนไม่ได้
        (function initMoveRoomSelect2() {
            if (!$.fn.select2) return;
            var $room = $('#change_room');
            var $parent = $room.closest('.modal').length ? $room.closest('.modal') : $room.parent();
            $('#move_occupancy, #change_room').each(function () {
                var $el = $(this);
                if ($el.hasClass('select2-hidden-accessible')) $el.select2('destroy');
                $el.select2({
                    dropdownParent: $parent,
                    width: '100%',
                    minimumResultsForSearch: this.id === 'move_occupancy' ? Infinity : 0, // การจองมีไม่กี่ตัว ไม่ต้องมีช่องค้นหา
                    // ไม่ใช้ dropdownAutoWidth — รายการยาว (ชื่อ+ช่วงวัน) ทำให้ dropdown กว้างล้นออกนอก modal / ให้กว้างเท่าช่องแทน
                    language: { noResults: function () { return 'ไม่มีห้องที่ย้ายไปได้'; } }
                });
            });
        })();
        $('#bs-datepicker-format2').datepicker({
            format: 'dd/mm/yyyy', // กำหนดรูปแบบวันที่
            autoclose: true,      // ปิด datepicker เมื่อเลือกวันที่
            todayHighlight: true  // ไฮไลต์วันที่ปัจจุบัน
        });
        $('#bs-datepicker-basic').datepicker({
            format: 'mm/dd/yyyy', // Set the date format
            autoclose: true        // Close the datepicker when a date is selected
        });
        // แสดงวงเล็บ "(ค้างชำระ)" เป็นตัวอักษรสีแดง — ใช้ซ้ำตอน index.blade.php init select2 ใหม่ใน modal (window.formatBillMonth)
        window.formatBillMonth = function (opt) {
            if (!opt.id) return opt.text;
            // อ่านข้อความจาก <option> จริง — opt.text เป็นค่าที่ select2 แคชไว้ตอนสร้าง ไม่อัปเดตตาม syncBillMonthOption()
            var text = opt.element ? $(opt.element).text() : opt.text;
            var cls = { overdue: 'text-danger' }[$(opt.element).data('status')];
            if (!cls) return text;
            var m = text.match(/^(.*?)(\s*\(.*\))$/);
            if (!m) return text;
            return $('<span>').text(m[1]).append($('<span class="bill-month-status">').addClass(cls).text(m[2]));
        };
        $('#select2month').select2({
            templateResult: window.formatBillMonth,
            templateSelection: window.formatBillMonth
        });
        // $('#select2RenterDetail').select2();
        $('#select2RenterContract').select2();
        // $('#select2RenterContract2').select2();

</script>