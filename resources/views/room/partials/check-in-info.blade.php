{{-- ข้อมูลส่วนตัว (view + ฟอร์มแก้ไข) สำหรับห้องรายวัน — ใช้ร่วมหน้าเต็ม check-in-detail และ modal ผังห้อง
     ต้องส่ง: $occupancy, $room
     พึ่งพาตัวเองครบ (form id/select id/date class เป็นของตัวเอง ไม่ชนกับ handler รายเดือนใน room-check-in.blade.php)
     บันทึกแล้วอัปเดต #ci_view ในที่ (ไม่ refresh) ผ่าน endpoint room/check-in-info-view/{id} --}}
@php
    $rfr = \App\Models\RoomForRents::where('ref_occupancy_id', $occupancy->id)->first();
    $ci_renter    = optional($rfr)->renter;
    $ci_prefix    = optional($ci_renter)->prefix;
    $ci_bookdate  = optional($ci_renter)->booking_date ? date('d/m/Y', strtotime($ci_renter->booking_date)) : null;
    $ci_channel   = optional($ci_renter)->booking_channel;
    $bk_start  = optional($rfr)->start_stay_date;
    $bk_end    = optional($rfr)->end_stay_date;

    $ci_channel_list     = \App\Models\BookingChannel::where('ref_branch_id', session('branch_id'))->orderBy('id')->get();
    $ci_channel_names    = $ci_channel_list->pluck('name')->toArray();
    $ci_province_list    = \App\Models\Province::get();
    $ci_district_list    = \App\Models\District::get();
    $ci_subdistrict_list = \App\Models\Subdistrict::get();
    $ci_cur_district     = $ci_district_list->firstWhere('id', optional($ci_renter)->ref_district_id);
    $ci_cur_subdistrict  = $ci_subdistrict_list->firstWhere('id', optional($ci_renter)->ref_subdistrict_id);

    // ย้ายห้อง: ห้องปัจจุบัน + ห้องปลายทางที่ย้ายการจองนี้ไปได้ (เฉพาะผู้มีสิทธิ์ย้ายห้อง 42)
    $ci_cur_room   = \App\Models\Room::find($occupancy->ref_room_id) ?: $room;
    $ci_can_move   = \App\Support\Perm::allowed(\App\Support\Perm::CHANGE_ROOM);
    $ci_move_rooms = $ci_can_move
        ? app(\App\Http\Controllers\RoomController::class)->moveTargetRoomsOfOccupancy($occupancy)->sortBy('name', SORT_NATURAL)->values()
        : collect();
@endphp

<style>
    .detail-item { padding: 12px 4px; border-bottom: 1px solid #e7e9ee; }
    .detail-label { display: block; color: #566074; font-size: .9rem; font-weight: 500; margin-bottom: 4px; }
    .detail-value { display: block; color: #2f3349; font-size: 1rem; font-weight: 600; line-height: 1.5; word-break: break-word; }
    .detail-value .text-muted { font-weight: 400; }
</style>

<div class="m-2" style="border: 1px solid #dbdbdb;border-radius: 5px;">
    <h5 class="border-bottom p-2 d-flex justify-content-between align-items-center" style="background-color: rgb(255, 248, 237);">
        <span>
            <i class="tf-icons ti ti-user text-main" style="font-size: 25px;vertical-align: baseline;"></i>
            ข้อมูลส่วนตัว
        </span>
        <button type="button" id="btn_toggle_edit_ci" class="btn btn-sm btn-warning" onclick="toggleEditCheckinDetail()">
            <i class="ti ti-edit me-1"></i> แก้ไข
        </button>
    </h5>

    {{-- ---------- มุมมองข้อมูล ---------- --}}
    <div id="ci_view">
        @include('room.partials.check-in-info-view', ['occupancy' => $occupancy])
    </div>

    {{-- ---------- ฟอร์มแก้ไขข้อมูล ---------- --}}
    <form id="form_update_checkin" style="display:none;">
        @csrf
        <div class="row g-3 p-4 pt-3">
            <div class="col-sm-2">
                <label class="form-label">คำนำหน้า</label>
                <select name="prefix" class="form-select">
                    <option value="" @selected(blank($ci_prefix))>ไม่ระบุ</option>
                    <option value="บริษัท" @selected($ci_prefix == 'บริษัท')>บริษัท</option>
                    <option value="นาย" @selected($ci_prefix == 'นาย')>นาย</option>
                    <option value="นางสาว" @selected($ci_prefix == 'นางสาว')>นางสาว</option>
                    <option value="นาง" @selected($ci_prefix == 'นาง')>นาง</option>
                </select>
            </div>
            <div class="col-sm-3">
                <label class="form-label">ชื่อจริง</label><span class="text-danger">*</span>
                <input type="text" name="name" class="form-control" placeholder="ชื่อจริง" value="{{ optional($ci_renter)->name }}" required>
            </div>
            <div class="col-sm-3">
                <label class="form-label">นามสกุล</label>
                <input type="text" name="surname" class="form-control" placeholder="นามสกุล" value="{{ optional($ci_renter)->surname }}">
            </div>
            <div class="w-100 m-0 p-0"></div> {{-- ขึ้นบรรทัดใหม่หลังแถวชื่อ --}}
            <div class="col-sm-4">
                <label class="form-label">เลขการจอง</label>
                <input type="text" name="booking_number" class="form-control" placeholder="เลขการจอง" value="{{ optional($ci_renter)->booking_number }}" maxlength="100" autocomplete="off">
            </div>
            <div class="col-sm-3">
                {{-- จองรายวันไม่บังคับเบอร์โทร (เว้นว่าง = คงค่าเดิม เพราะ update_reserve ใช้ filled) --}}
                <label class="form-label">เบอร์โทรศัพท์</label>
                <input type="text" name="phone" class="form-control" value="{{ optional($ci_renter)->phone }}" placeholder="เบอร์โทรศัพท์ (ตัวอย่าง. 0815578945)" oninput="this.value=this.value.slice(0,10);">
            </div>
            <div class="col-sm-4">
                {{-- จองรายวันไม่บังคับเลขบัตร (เว้นว่าง = คงค่าเดิม เพราะ update_reserve ใช้ filled) --}}
                <label class="form-label">เลขบัตรประชาชน/Passport</label>
                <input type="text" name="id_card_number" class="form-control" placeholder="เลขบัตรประชาชน 13 หลัก หรือเลข Passport" value="{{ optional($ci_renter)->id_card_number }}" oninput="this.value=this.value.slice(0,13);">
            </div>
            <div class="col-sm-12">
                <label class="form-label">ที่อยู่ตามสำเนาทะเบียนบ้าน</label>
                <input type="text" name="address" class="form-control" value="{{ optional($ci_renter)->address }}" placeholder="เลขที่ ซอย ถนน อาคาร ห้องเลขที่ หรือหมู่บ้าน">
            </div>
            <div class="col-sm-3">
                <label class="form-label">จังหวัด</label>
                <select name="ref_province_id" id="cid_province" class="">
                    <option value="">เลือกจังหวัด</option>
                    @foreach ($ci_province_list as $p)
                        <option value="{{ $p->id }}" @selected($p->id == optional($ci_renter)->ref_province_id)>{{ $p->name_in_thai }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-3">
                <label class="form-label">อำเภอ</label>
                <select name="ref_district_id" id="cid_district" class="">
                    <option value="">เลือกอำเภอ</option>
                    @if ($ci_cur_district)
                        <option value="{{ $ci_cur_district->id }}" selected>{{ $ci_cur_district->name_in_thai }}</option>
                    @endif
                </select>
            </div>
            <div class="col-sm-3">
                <label class="form-label">ตำบล</label>
                <select name="ref_subdistrict_id" id="cid_subdistrict" class="">
                    <option value="">เลือกตำบล</option>
                    @if ($ci_cur_subdistrict)
                        <option value="{{ $ci_cur_subdistrict->id }}" selected>{{ $ci_cur_subdistrict->name_in_thai }}</option>
                    @endif
                </select>
            </div>
            <div class="col-sm-3">
                <label class="form-label">รหัสไปรษณีย์</label>
                <input type="text" name="zipcode" id="cid_zipcode" class="form-control" placeholder="รหัสไปรษณีย์" value="{{ optional($ci_renter)->zipcode }}">
            </div>
            <div class="col-sm-5">
                <label class="form-label">รูปบัตรประชาชน/หลักฐานผู้จอง</label>
                @if (optional($ci_renter)->id_card_image)
                    <div class="mb-1">
                        <a href="javascript:void(0)" title="คลิกเพื่อดูรูปขนาดใหญ่"
                           onclick="showIdCardImage('{{ asset('upload/renter/'.$ci_renter->id_card_image) }}')">
                            <img src="{{ asset('upload/renter/'.$ci_renter->id_card_image) }}" alt="รูปปัจจุบัน"
                                style="max-height:80px;border:1px solid #dbdbdb;border-radius:5px;cursor:zoom-in;">
                        </a>
                        <small class="text-muted d-block">รูปปัจจุบัน — เลือกไฟล์ใหม่เพื่อเปลี่ยน</small>
                    </div>
                @endif
                <input type="file" name="id_card_image" class="form-control" id="cid_id_card_image" accept="image/*"
                    onchange="var p=document.getElementById('cid_id_card_image_preview'); if(this.files&&this.files[0]){var r=new FileReader();r.onload=function(e){p.src=e.target.result;p.style.display='block';};r.readAsDataURL(this.files[0]);}else{p.style.display='none';}">
                <img id="cid_id_card_image_preview" src="#" alt="" style="display:none;max-height:110px;margin-top:8px;border:1px solid #dbdbdb;border-radius:5px;">
            </div>

            <div class="col-12"><hr class="my-1"></div>

            <div class="col-md-3">
                <label class="form-label">วันที่จอง</label>
                <input type="text" name="booking_date" class="form-control datepicker-checkin" autocomplete="off"
                    value="{{ $ci_bookdate }}" placeholder="วัน/เดือน/ปี">
            </div>
            <div class="col-md-5">
                <label class="form-label">ช่องทางการจอง</label>
                <select name="booking_channel" id="cid_booking_channel" class="form-select" required>
                    {{-- เผื่อค่าที่บันทึกไว้เดิมไม่มีในรายการปัจจุบัน จะได้ไม่หาย --}}
                    @if (!empty($ci_channel) && !in_array($ci_channel, $ci_channel_names))
                        <option value="{{ $ci_channel }}" selected>{{ $ci_channel }}</option>
                    @endif
                    @foreach ($ci_channel_list as $bc)
                        <option value="{{ $bc->name }}" @selected($ci_channel == $bc->name)>{{ $bc->name }}</option>
                    @endforeach
                    @if ($ci_channel_list->isEmpty() && empty($ci_channel))
                        <option value="จองโดยตรงกับที่พัก" selected>จองโดยตรงกับที่พัก</option>
                    @endif
                </select>
                <a href="javascript:void(0)" id="cidBcToggle" class="d-inline-block mt-1 text-primary" style="font-size:0.85rem;">
                    <i class="ti ti-edit"></i> ตั้งค่ารายการช่องทางการจอง
                </a>
                {{-- แผงจัดการช่องทางการจอง (inline ในฟอร์ม — เลี่ยงปัญหา modal ซ้อนในผังห้อง) --}}
                <div id="cidBcPanel" class="mt-2 p-3 border rounded" style="display:none;background:#fafafa;">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <b class="text-black" style="font-size:.9rem;">รายการช่องทางการจอง</b>
                        <button type="button" class="btn btn-sm btn-primary" id="cidBcAddBtn"><i class="ti ti-plus"></i> เพิ่มรายการ</button>
                    </div>
                    <div id="cidBcAddRow" class="d-none mb-2">
                        <div class="d-flex align-items-center gap-2">
                            <input type="text" id="cidBcNewName" class="form-control form-control-sm" placeholder="กรอกชื่อรายการ" maxlength="225" autocomplete="off">
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="cidBcCancelBtn">ยกเลิก</button>
                            <button type="button" class="btn btn-sm btn-warning text-white" id="cidBcSaveBtn">บันทึก</button>
                        </div>
                        <div class="text-danger small mt-1 d-none" id="cidBcAddError"></div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm mb-0">
                            <thead>
                                <tr class="text-center" style="background:#f0f0f0;">
                                    <th>รายการ</th>
                                    <th style="width:60px;"></th>
                                </tr>
                            </thead>
                            <tbody id="cidBcTableBody">
                                <tr><td colspan="2" class="text-center text-muted py-3">กำลังโหลด...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-12"><hr class="my-1"></div>

            {{-- ย้ายห้อง: เลือกห้องอื่น = ย้ายการจองนี้ไปห้องนั้นตอนบันทึก (flow เดียวกับปุ่มย้ายห้องในผังห้อง) --}}
            @if ($ci_can_move && $ci_cur_room)
            <div class="col-md-4">
                <label class="form-label">ห้อง</label>
                <select name="new_room_id" id="cid_new_room" class="form-select" data-current="{{ $ci_cur_room->id }}">
                    <option value="{{ $ci_cur_room->id }}" selected>{{ $ci_cur_room->name }} (ห้องปัจจุบัน)</option>
                    @foreach ($ci_move_rooms as $mr)
                        <option value="{{ $mr->id }}">{{ $mr->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-8" id="cid_move_remark_wrap" style="display:none;">
                <label class="form-label">หมายเหตุการย้ายห้อง</label><span class="text-danger">*</span>
                <input type="text" name="move_remark" id="cid_move_remark" class="form-control" placeholder="ระบุเหตุผล/รายละเอียดการย้ายห้อง" autocomplete="off">
            </div>
            <div class="col-12 m-0"></div>
            @endif

            <div class="col-md-4">
                <label class="form-label">วันที่เข้าพัก</label>
                <input type="text" name="start_stay_date" id="cid_start_stay_date" class="form-control datepicker-checkin" autocomplete="off"
                    value="{{ $bk_start ? date('d/m/Y', strtotime($bk_start)) : '' }}" placeholder="วัน/เดือน/ปี">
            </div>
            <div class="col-md-4">
                <label class="form-label">ระยะเวลา (คืน)</label>
                <input type="number" name="period_day" id="cid_period" class="form-control" value="{{ optional($rfr)->period_day }}" min="0">
            </div>
            <div class="col-md-4">
                <label class="form-label">วันที่ออก</label>
                <input type="text" name="end_stay_date" id="cid_end_stay_date" class="form-control datepicker-checkin" autocomplete="off"
                    value="{{ $bk_end ? date('d/m/Y', strtotime($bk_end)) : '' }}" placeholder="วัน/เดือน/ปี">
            </div>
        </div>
        <div class="modal-footer rounded-0 justify-content-end">
            <button type="button" class="btn btn-label-secondary me-2" onclick="toggleEditCheckinDetail()"><i class="ti ti-x me-1"></i> ยกเลิก</button>
            <button type="submit" class="btn btn-success"><i class="ti ti-device-floppy me-1"></i> บันทึกการแก้ไข</button>
        </div>
    </form>

    {{-- popup ดูรูปบัตร (include ครั้งเดียวต่อหน้า ผ่าน @once ภายใน partial) --}}
    @include('room.partials.id-card-image-modal')
</div>

@once
<script>
    // สลับมุมมองข้อมูล ↔ ฟอร์มแก้ไข
    window.toggleEditCheckinDetail = function(){
        var view = document.getElementById('ci_view');
        var form = document.getElementById('form_update_checkin');
        var btn  = document.getElementById('btn_toggle_edit_ci');
        var show = form && form.style.display === 'none';
        if (form) form.style.display = show ? '' : 'none';
        if (view) view.style.display = show ? 'none' : '';
        if (btn)  btn.innerHTML = show
            ? '<i class="ti ti-x me-1"></i> ปิดการแก้ไข'
            : '<i class="ti ti-edit me-1"></i> แก้ไข';
    };
    function ciShowView(){
        var view = document.getElementById('ci_view');
        var form = document.getElementById('form_update_checkin');
        var btn  = document.getElementById('btn_toggle_edit_ci');
        if (form) form.style.display = 'none';
        if (view) view.style.display = '';
        if (btn)  btn.innerHTML = '<i class="ti ti-edit me-1"></i> แก้ไข';
    }

    (function initCheckinInfo(){
        // รอจนหน้าโหลดครบ (readyState complete) ไม่ใช่แค่มี jQuery — หน้า check-in-detail โหลด jQuery 2 ตัว
        // (CDN จาก room-check-in-detail ก่อน แล้ว inc_js โหลดตัวของโปรเจ็คทับท้ายหน้า) ถ้า bind กับตัวแรก
        // datepicker (ผูกกับตัวหลัง) ยิง changeDate/change ไม่ถึง handler → แก้วันที่แล้วจำนวนคืนไม่เปลี่ยน
        // โหลดผ่าน ajax ใน modal ผังห้อง = หน้า complete อยู่แล้ว → ทำงานทันที
        if (!window.jQuery || document.readyState !== 'complete') { return setTimeout(initCheckinInfo, 100); }
        var $ = window.jQuery;
        var OCC_ID = {{ $occupancy->id }};

        // datepicker (คลาสเฉพาะ ไม่ชนกับ .datepicker-reserve รายเดือน)
        if ($.fn.datepicker) {
            $('.datepicker-checkin').datepicker({ format: 'dd/mm/yyyy', autoclose: true, todayHighlight: true });
        }

        // วันที่เข้าพัก / ระยะเวลา (คืน) / วันที่ออก ผูกกัน (รายวัน: วันที่ออก = วันเข้าพัก + จำนวนคืน)
        //   แก้จำนวนคืน      → คำนวณวันที่ออกใหม่
        //   แก้วันที่เข้าพัก/ออก → คำนวณจำนวนคืนใหม่จาก 2 วันที่ (ถ้าวันที่ออกไม่ถูกต้อง → ใช้จำนวนคืนเดิมคำนวณวันที่ออก)
        function cidParse(v){
            var p = (v || '').split('/'); if (p.length !== 3) return null;
            var t = Date.UTC(+p[2], +p[1]-1, +p[0]);
            return isNaN(t) ? null : t;
        }
        function cidFormat(t){
            var d = new Date(t);
            return String(d.getUTCDate()).padStart(2,'0')+'/'+String(d.getUTCMonth()+1).padStart(2,'0')+'/'+d.getUTCFullYear();
        }
        var DAY_MS = 86400000, cidSyncing = false;
        function updateEnd(){
            var s = cidParse($('#cid_start_stay_date').val()), p = parseInt($('#cid_period').val(), 10);
            if (s === null || isNaN(p) || p < 0) return;
            var out = cidFormat(s + p * DAY_MS);
            cidSyncing = true;
            $('#cid_end_stay_date').val(out);
            try { $('#cid_end_stay_date').datepicker('update', out); } catch(e){}
            cidSyncing = false;
        }
        function updateNights(){
            if (cidSyncing) return;
            var s = cidParse($('#cid_start_stay_date').val()), e = cidParse($('#cid_end_stay_date').val());
            if (s === null) return;
            if (e === null || e < s) { updateEnd(); return; }
            $('#cid_period').val(Math.round((e - s) / DAY_MS));
        }
        $(document).off('.cidDates')
            .on('input.cidDates change.cidDates', '#cid_period', updateEnd)
            .on('change.cidDates changeDate.cidDates', '#cid_start_stay_date, #cid_end_stay_date', updateNights);

        // ย้ายห้อง: เลือกห้องอื่นจากห้องปัจจุบัน → แสดง+บังคับกรอกหมายเหตุการย้ายห้อง
        function cidRoomChanged(){
            var $sel = $('#cid_new_room');
            return $sel.length > 0 && String($sel.val()) !== String($sel.data('current'));
        }
        function cidSyncMoveRemark(){
            var moving = cidRoomChanged();
            $('#cid_move_remark_wrap').toggle(moving);
            $('#cid_move_remark').prop('required', moving);
            if (!moving) { $('#cid_move_remark').val(''); }
        }
        $(document).off('change.cidRoom').on('change.cidRoom', '#cid_new_room', cidSyncMoveRemark);
        cidSyncMoveRemark();

        // จังหวัด/อำเภอ/ตำบล เป็น TomSelect (ค้นหาได้ เหมือนหน้าจอง) — cascading แบบ destroy/recreate
        var TS_OPTS = { create:false, maxItems:1, allowEmptyOption:true, sortField:{ field:'text', direction:'asc' } };
        var tsCidDistrict = null, tsCidSubdistrict = null;
        function ciNewTom(sel){ return window.TomSelect ? new TomSelect(sel, TS_OPTS) : null; }
        if (window.TomSelect) {
            var elP = document.getElementById('cid_province');     if (elP && !elP.tomselect) ciNewTom(elP);
            var elD = document.getElementById('cid_district');     if (elD && !elD.tomselect) tsCidDistrict = ciNewTom(elD);
            var elS = document.getElementById('cid_subdistrict');  if (elS && !elS.tomselect) tsCidSubdistrict = ciNewTom(elS);
        }

        $(document).on('change', '#cid_province', function(){
            var id = $(this).val();
            if (tsCidDistrict)    { tsCidDistrict.destroy();    tsCidDistrict = null; }
            if (tsCidSubdistrict) { tsCidSubdistrict.destroy(); tsCidSubdistrict = null; }
            $('#cid_district').html('<option value="">เลือกอำเภอ</option>');
            $('#cid_subdistrict').html('<option value="">เลือกตำบล</option>');
            if (!id) {
                tsCidDistrict = ciNewTom('#cid_district');
                tsCidSubdistrict = ciNewTom('#cid_subdistrict');
                return;
            }
            $.getJSON('/get-districts/'+id, function(data){
                data.forEach(function(d){ $('#cid_district').append('<option value="'+d.id+'">'+d.name_in_thai+'</option>'); });
                tsCidDistrict = ciNewTom('#cid_district');
                tsCidSubdistrict = ciNewTom('#cid_subdistrict');
            });
        });
        $(document).on('change', '#cid_district', function(){
            var id = $(this).val();
            if (tsCidSubdistrict) { tsCidSubdistrict.destroy(); tsCidSubdistrict = null; }
            $('#cid_subdistrict').html('<option value="">เลือกตำบล</option>');
            if (!id) { tsCidSubdistrict = ciNewTom('#cid_subdistrict'); return; }
            $.getJSON('/get-subdistricts/'+id, function(data){
                data.forEach(function(s){ $('#cid_subdistrict').append('<option value="'+s.id+'">'+s.name_in_thai+'</option>'); });
                tsCidSubdistrict = ciNewTom('#cid_subdistrict');
            });
        });
        $(document).on('change', '#cid_subdistrict', function(){
            var id = $(this).val(); if (!id) return;
            $.getJSON('/get-zipcode/'+id, function(data){ $('#cid_zipcode').val(data); });
        });

        // บันทึก → update-reserve → ดึง #ci_view ใหม่มาแทน (ไม่ refresh)
        $(document).on('submit', '#form_update_checkin', function(event){
            event.preventDefault();
            var form = this;
            if (!form.checkValidity()) { form.reportValidity(); return; }
            var moving = cidRoomChanged();
            // Swal ต้อง render ใน modal ที่เปิดอยู่ (ผังห้อง) ไม่งั้น focus trap ของ modal แย่งโฟกัส
            var openModals = document.querySelectorAll('.modal.show');
            Swal.fire({
                target: openModals.length ? openModals[openModals.length - 1] : document.body,
                title: 'ยืนยันการแก้ไขข้อมูล?', icon: 'warning',
                html: moving
                    ? 'พร้อมย้ายไปห้อง &nbsp;<span class="text-success">'+$('<div>').text($.trim($('#cid_new_room option:selected').text())).html()+'</span>'
                    : '',
                showCancelButton: true, confirmButtonText: 'บันทึก', cancelButtonText: 'ยกเลิก',
                didOpen: function(){ Swal.getConfirmButton().focus(); }
            }).then(function(result){
                if (!result.isConfirmed) return;
                $.ajax({
                    url: '/room/update-reserve/'+OCC_ID,
                    type: 'POST',
                    data: new FormData(form),
                    processData: false,
                    contentType: false,
                    success: function(response){
                        if (response && response.status && response.new_room_id) {
                            // ย้ายห้องแล้ว → ทั้งหน้าอิงห้องเดิม ต้องโหลดใหม่
                            //   ใน modal ผังห้อง = รีเฟรชผัง + เปิดห้องใหม่ / หน้าเต็ม (URL อิง occupancy เดิม) = reload
                            var inModal = $(form).closest('.modal').length > 0 && typeof window.view === 'function';
                            Swal.fire({ icon:'success', title:'แก้ไขข้อมูลและย้ายห้องเรียบร้อยแล้ว', showConfirmButton:false, timer:1500, timerProgressBar:true })
                                .then(function(){ if (!inModal) { location.reload(); } });
                            if (inModal) {
                                if (typeof window.loadData === 'function') { window.loadData(typeof page !== 'undefined' ? page : 1); }
                                if (typeof window.summary === 'function') { window.summary(); }
                                window.view(response.new_room_id);
                            }
                        } else if (response && response.status) {
                            // โหลดแถวข้อมูลใหม่มาแทนใน #ci_view แล้วสลับกลับเป็นมุมมอง
                            $.get('/room/check-in-info-view/'+OCC_ID, function(html){
                                $('#ci_view').html(html);
                                ciShowView();
                                Swal.fire({ icon:'success', title:'แก้ไขข้อมูลเรียบร้อยแล้ว', showConfirmButton:false, timer:1500, timerProgressBar:true });
                            });
                        } else if (response && response.title) {
                            // ข้อความจัดรูปแบบจาก server (เช่น ช่วงวันที่ทับกับการจองอื่น)
                            Swal.fire({ title: response.title, html: response.message || '', icon: response.icon || 'error', confirmButtonText: 'ตกลง',
                                        confirmButtonColor: response.icon === 'warning' ? '#ff9f43' : undefined });
                        } else {
                            Swal.fire({ html: '<div style="color:red;font-size:18px;">'+((response && response.message) || 'เกิดข้อผิดพลาด')+'</div>', icon:'error' });
                        }
                    },
                    error: function(xhr){ Swal.fire('เกิดข้อผิดพลาด', '', 'error'); console.error(xhr); }
                });
            });
        });

        // ===== จัดการรายการช่องทางการจอง (standalone, id เฉพาะ cidBc*) =====
        var CID_BC_TOKEN  = '{{ csrf_token() }}';
        var CID_BC_LIST   = '{{ route('booking-channel.list') }}';
        var CID_BC_STORE  = '{{ route('booking-channel.store') }}';
        var CID_BC_DELETE = '{{ url('room/booking-channel/delete') }}';

        function cidBcEscape(s){ return $('<div>').text(s == null ? '' : s).html(); }

        // สร้าง option ของ select ใหม่ โดยพยายามคงค่าที่เลือกไว้เดิม
        function cidBcRebuildSelect(channels){
            var $sel = $('#cid_booking_channel');
            var current = $sel.val();
            var names = channels.map(function(c){ return c.name; });
            $sel.empty();
            if (current && names.indexOf(current) === -1) {
                $sel.append($('<option>').val(current).text(current).prop('selected', true));
            }
            channels.forEach(function(c){
                var $opt = $('<option>').val(c.name).text(c.name);
                if (c.name === current) { $opt.prop('selected', true); }
                $sel.append($opt);
            });
        }
        function cidBcRenderTable(channels){
            var $body = $('#cidBcTableBody');
            $body.empty();
            if (!channels.length) {
                $body.append('<tr><td colspan="2" class="text-center text-muted py-4">ไม่มีข้อมูลรายการ</td></tr>');
                return;
            }
            channels.forEach(function(c){
                var $tr = $('<tr>');
                $tr.append($('<td>').text(c.name));
                var $act = $('<td class="text-center">');
                var $del = $('<button type="button" class="btn btn-sm btn-outline-danger">')
                            .html('<i class="ti ti-trash"></i>').attr('data-id', c.id).attr('data-name', c.name);
                $act.append($del); $tr.append($act); $body.append($tr);
            });
        }
        function cidBcLoad(){
            return $.getJSON(CID_BC_LIST).done(function(channels){
                cidBcRenderTable(channels);
                cidBcRebuildSelect(channels);
            }).fail(function(){
                $('#cidBcTableBody').html('<tr><td colspan="2" class="text-center text-danger py-4">โหลดข้อมูลไม่สำเร็จ</td></tr>');
            });
        }

        // เปิด/ปิดแผงจัดการช่องทางการจอง (inline — ไม่มี modal ซ้อน)
        $(document).on('click', '#cidBcToggle', function(){
            var $p = $('#cidBcPanel');
            if ($p.is(':visible')) { $p.slideUp(120); return; }
            $('#cidBcAddRow').addClass('d-none');
            $('#cidBcAddError').addClass('d-none').text('');
            $('#cidBcTableBody').html('<tr><td colspan="2" class="text-center text-muted py-3">กำลังโหลด...</td></tr>');
            $p.slideDown(120);
            cidBcLoad();
        });
        $(document).on('click', '#cidBcAddBtn', function(){
            $('#cidBcAddRow').removeClass('d-none');
            $('#cidBcNewName').val('').focus();
            $('#cidBcAddError').addClass('d-none').text('');
        });
        $(document).on('click', '#cidBcCancelBtn', function(){
            $('#cidBcAddRow').addClass('d-none');
            $('#cidBcNewName').val('');
            $('#cidBcAddError').addClass('d-none').text('');
        });
        function cidBcSave(){
            var name = $.trim($('#cidBcNewName').val());
            if (!name) { $('#cidBcAddError').removeClass('d-none').text('กรุณากรอกชื่อรายการ'); return; }
            $('#cidBcSaveBtn').prop('disabled', true);
            $.ajax({ url: CID_BC_STORE, method: 'POST', data: { _token: CID_BC_TOKEN, name: name }, dataType: 'json' })
            .done(function(){ $('#cidBcNewName').val(''); $('#cidBcAddRow').addClass('d-none'); cidBcLoad(); })
            .fail(function(xhr){
                var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'บันทึกไม่สำเร็จ';
                $('#cidBcAddError').removeClass('d-none').text(msg);
            })
            .always(function(){ $('#cidBcSaveBtn').prop('disabled', false); });
        }
        $(document).on('click', '#cidBcSaveBtn', cidBcSave);
        $(document).on('keypress', '#cidBcNewName', function(e){ if (e.which === 13) { e.preventDefault(); cidBcSave(); } });
        $(document).on('click', '#cidBcTableBody button[data-id]', function(){
            var id = $(this).data('id'), name = $(this).data('name');
            Swal.fire({
                title: 'ยืนยันการลบ?', text: 'คุณต้องการลบ "' + name + '" หรือไม่?', icon: 'warning',
                showCancelButton: true, confirmButtonText: 'ตกลง', cancelButtonText: 'ยกเลิก'
            }).then(function(result){
                if (!result.isConfirmed) return;
                $.ajax({ url: CID_BC_DELETE + '/' + id, method: 'POST', data: { _token: CID_BC_TOKEN }, dataType: 'json' })
                .done(function(){ cidBcLoad(); })
                .fail(function(){ Swal.fire({ title: 'ลบไม่สำเร็จ', icon: 'error', confirmButtonText: 'ตกลง' }); });
            });
        });
    })();
</script>
@endonce
