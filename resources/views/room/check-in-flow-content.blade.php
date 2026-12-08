{{-- เนื้อหา flow ทำสัญญา/เข้าพัก/ชำระเงิน — ใช้ร่วมหน้าเต็ม (room-check-in) และ modal แท็บสัญญา (view.blade.php) --}}
@php $contract_done = $contract_done ?? (bool) @$occupancy->contract; @endphp
{{-- ดึง Form การเตรียมเช็คอินมาแสดง check --}}
@if ($occupancy->booking_type == 1)
    @include('room/room-check-in-detail')
@else
<div class="row ">
    <div class="col-sm-12">
        <div class="card mb-3 theme-month">
            <div class="card-header p-0 border-0" style="overflow:hidden;">
                <div class="col-sm-12 p-0">
                    <div class="d-inline-block text-white fw-bold py-3 ps-4" style="background: linear-gradient(135deg, #4ade80 0%, #16a34a 100%); padding-right:54px; clip-path: polygon(0 0, 100% 0, calc(100% - 30px) 100%, 0 100%); font-size:1.2rem;">
                        <i class="tf-icons ti ti-login me-2"></i>@php $bt = $occupancy->booking_type == 1 ? 'รายวัน' : 'รายเดือน'; @endphp@if($occupancy->status == 1)เช็คอิน {{ $bt }} @elseif(!@$occupancy->contract)ทำสัญญา เข้าพัก {{ $bt }} @else ข้อมูลการ เข้าพัก {{ $bt }} @endif ห้อง {{ $room->name }}
                    </div>
                </div>
            </div>
            <div class="card-body pt-3 px-5">
            @if ($occupancy->status == 1)
                {{-- จองแล้ว ยังไม่เช็คอิน --}}
                @include('room/room-check-in-reserve')
            @else
                {{-- เช็คอินแล้ว: ฟอร์มสัญญา (สร้าง/แก้ไข) + รายละเอียดสัญญา สลับแสดงเหมือนแท็บสัญญาใน modal --}}
                <form id="form_contract" @if(@$occupancy->contract) style="display:none;" @endif>
                    @csrf
                    {{-- ค่าเริ่มต้น = ผู้เช่าปัจจุบันของห้อง (ref_renter_id ไม่ใช่ id ของ room_for_rents) — ถูก select ด้านล่างเขียนทับเมื่อเลือกจาก dropdown --}}
                    <input type="hidden" name="ref_renter_id" value="{{ $room_for_rent->ref_renter_id }}">
                    <input type="hidden" name="contract[1][ref_room_id]" value="{{ @$room->id }}">
                    <input type="hidden" name="contract[1][occupancy_id]" value="{{ @$occupancy->id }}">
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
                            @if(@$occupancy->contract)
                                <button type="button" class="btn btn-lg btn-label-secondary me-4" onclick="get_contract()"><i class="ti ti-arrow-back-up me-1"></i> ย้อนกลับ</button>
                            @endif
                            <button type="submit" class="btn btn-lg btn-success"><i class="fa-solid fa-right-to-bracket me-2"></i>บันทึกสัญญา</button>
                        </div>
                    </div>
                </form>
                {{-- ทำสัญญาแล้ว → รายละเอียดสัญญา (เหมือนแท็บสัญญาใน modal) --}}
                <div id="room-detail-contract" class="m-2" @if(!@$occupancy->contract) style="display:none;" @endif></div>
                {{-- วันเวลาเช็คอิน (แสดงเมื่อเช็คอินแล้ว) --}}
                <div class="row g-3 mt-2">
                    @include('room.partials.check-in-datetime', ['occupancy' => $occupancy])
                </div>
            @endif
            </div>
        </div>
    </div>
</div>
@endif
