{{-- สถานะ: จองแล้ว ยังไม่เช็คอิน → แยกเป็นส่วน: (1) แก้ไขข้อมูลการจอง (2) ใบเสร็จค่าจอง (3) เช็คอิน/ยกเลิก --}}
@php
    $r = @$room_for_rent->renter;
    $curDistrict = isset($district) ? $district->firstWhere('id', @$r->ref_district_id) : null;
    $curSubdistrict = isset($subdistrict) ? $subdistrict->firstWhere('id', @$r->ref_subdistrict_id) : null;
@endphp

{{-- ============ ส่วนที่ 1: แก้ไขข้อมูลการจอง ============ --}}
<form id="form_update_reserve">
    @csrf
    <div class="m-2" style="border: 1px solid #dbdbdb;border-radius: 5px;">
        <h5 class="border-bottom p-2 d-flex justify-content-between align-items-center" style="background-color: rgb(240, 253, 244);">
            <span>
                <i class="tf-icons ti ti-edit text-main" style="font-size: 25px;vertical-align: baseline;"></i>
                ข้อมูลการจอง ห้อง {{ $room->name }}
            </span>
            <span class="badge rounded-pill {{ $occupancy->booking_type == 1 ? 'bg-label-info' : 'bg-label-success' }}"
                style="background-color: {{ $occupancy->booking_type == 1 ? '#b6e9f2' : '#b9edcb' }} !important; color: {{ $occupancy->booking_type == 1 ? '#0a8ea0' : 'green' }} !important;">
                {{ $occupancy->booking_type == 1 ? 'รายวัน' : 'รายเดือน' }}
            </span>
        </h5>
        {{-- สรุปข้อมูลการจอง (แสดงเมื่อยังไม่กดแก้ไข) --}}
        <div id="reserve_summary" class="p-4 pt-3 px-5">
            <div class="row g-3">
                <div class="col-md-6">
                    <small class="text-muted">ผู้จอง</small>
                    <div class="fw-medium">{{ trim((@$r->prefix ?? '').' '.(@$r->name ?? '').' '.(@$r->surname ?? '')) ?: '-' }}</div>
                </div>
                <div class="col-md-6">
                    <small class="text-muted">เบอร์โทรศัพท์</small>
                    <div class="fw-medium">{{ @$r->phone ?: '-' }}</div>
                </div>
                <div class="col-md-6">
                    <small class="text-muted">เลขบัตรประชาชน/Passport</small>
                    <div class="fw-medium">{{ @$r->id_card_number ?: '-' }}</div>
                </div>
                <div class="col-md-6">
                    <small class="text-muted">วันเดือนปีเกิด</small>
                    <div class="fw-medium">{{ @$r->birthdate ? date('d/m/Y', strtotime($r->birthdate)) : '-' }}</div>
                </div>
                <div class="col-md-6">
                    <small class="text-muted">วันที่จอง</small>
                    <div class="fw-medium">{{ @$r->booking_date ? date('d/m/Y', strtotime($r->booking_date)) : '-' }}</div>
                </div>
                <div class="col-md-6">
                    <small class="text-muted">ช่องทางการจอง</small>
                    <div class="fw-medium">{{ @$r->booking_channel ?: '-' }}</div>
                </div>
                <div class="col-md-6">
                    <small class="text-muted">วันที่เข้าพัก</small>
                    <div class="fw-medium">{{ @$room_for_rent->start_stay_date ? date('d/m/Y', strtotime($room_for_rent->start_stay_date)) : '-' }} &nbsp;–&nbsp; {{ @$room_for_rent->end_stay_date ? date('d/m/Y', strtotime($room_for_rent->end_stay_date)) : '-' }}</div>
                </div>
                <div class="col-md-6">
                    <small class="text-muted">ระยะเวลา</small>
                    <div class="fw-medium">{{ @$room_for_rent->period ?: '-' }} {{ $occupancy->booking_type == 1 ? 'วัน' : 'เดือน' }}</div>
                </div>
                <div class="col-md-6">
                    <small class="text-muted">ค่าจอง/มัดจำ</small>
                    <div class="fw-medium">{{ number_format(@$room_for_rent->deposit ?? 0) }} บาท</div>
                </div>
                <div class="col-12">
                    <small class="text-muted">ที่อยู่ตามสำเนาทะเบียนบ้าน</small>
                    <div class="fw-medium">{{ $r ? (trim($r->fullThaiAddress()) ?: '-') : '-' }}</div>
                </div>
                <div class="col-12">
                    <small class="text-muted">รูปบัตรประชาชน/หลักฐานผู้จอง</small>
                    <div class="fw-medium">
                        @if (@$r->id_card_image)
                            <a href="javascript:void(0)" title="คลิกเพื่อดูรูปขนาดใหญ่"
                               onclick="showIdCardImage('{{ asset('upload/renter/'.$r->id_card_image) }}')">
                                <img src="{{ asset('upload/renter/'.$r->id_card_image) }}" alt="รูปบัตรประชาชน/หลักฐาน"
                                    style="max-height:140px;border:1px solid #dbdbdb;border-radius:5px;cursor:zoom-in;">
                            </a>
                        @else
                            <span class="text-muted">-</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        <div class="row g-3 p-4 pt-1" id="reserve_edit_fields" style="display:none;">
            <div class="col-sm-2">
                <label class="form-label">คำนำหน้า</label>
                <select name="prefix" class="form-select">
                    <option value="" @selected(blank(@$r->prefix))>ไม่ระบุ</option>
                    <option value="บริษัท" @selected(@$r->prefix == 'บริษัท')>บริษัท</option>
                    <option value="นาย" @selected(@$r->prefix == 'นาย')>นาย</option>
                    <option value="นางสาว" @selected(@$r->prefix == 'นางสาว')>นางสาว</option>
                    <option value="นาง" @selected(@$r->prefix == 'นาง')>นาง</option>
                </select>
            </div>
            <div class="col-sm-3">
                <label class="form-label">ชื่อจริง</label><span class="text-danger">*</span>
                <input type="text" name="name" class="form-control" placeholder="ชื่อจริง" value="{{ @$r->name }}" required>
            </div>
            <div class="col-sm-3">
                <label class="form-label">นามสกุล</label>
                <input type="text" name="surname" class="form-control" placeholder="นามสกุล" value="{{ @$r->surname }}">
            </div>
            <div class="w-100 m-0 p-0"></div> {{-- ขึ้นบรรทัดใหม่หลังแถวชื่อ --}}
            <div class="col-sm-3">
                <label class="form-label">เบอร์โทรศัพท์</label>
                <input type="text" name="phone" class="form-control" placeholder="เบอร์โทรศัพท์ (ไม่บังคับ)" maxlength="30" inputmode="tel" value="{{ @$r->phone }}" >
            </div>
            <div class="col-sm-4">
                <label class="form-label">หมายเลขบัตรประชาชน/Passport</label><span class="text-danger">*</span>
                <input type="text" name="id_card_number" class="form-control" placeholder="เลขบัตรประชาชน 13 หลัก หรือเลข Passport" value="{{ @$r->id_card_number }}" required>
            </div>
            <div class="col-sm-6">
                @include('room.partials.birthdate-field', [
                    'birthdate' => @$r->birthdate,
                    'uid' => 'checkin_reserve',
                ])
            </div>
            <div class="col-sm-12">
                <label class="form-label">ที่อยู่ตามสำเนาทะเบียนบ้าน</label>
                <input type="text" name="address" class="form-control" value="{{ @$r->address }}" placeholder="เลขที่ ซอย ถนน อาคาร ห้องเลขที่ หรือหมู่บ้าน">
            </div>
            <div class="col-sm-3">
                <label class="form-label">จังหวัด</label>
                <select name="ref_province_id" id="ci_province" class="form-select">
                    <option value="">เลือกจังหวัด</option>
                    @foreach ($province as $p)
                        <option value="{{ $p->id }}" @selected($p->id == @$r->ref_province_id)>{{ $p->name_in_thai }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-3">
                <label class="form-label">อำเภอ</label>
                <select name="ref_district_id" id="ci_district" class="form-select">
                    <option value="">เลือกอำเภอ</option>
                    @if ($curDistrict)
                        <option value="{{ $curDistrict->id }}" selected>{{ $curDistrict->name_in_thai }}</option>
                    @endif
                </select>
            </div>
            <div class="col-sm-3">
                <label class="form-label">ตำบล</label>
                <select name="ref_subdistrict_id" id="ci_subdistrict" class="form-select">
                    <option value="">เลือกตำบล</option>
                    @if ($curSubdistrict)
                        <option value="{{ $curSubdistrict->id }}" selected>{{ $curSubdistrict->name_in_thai }}</option>
                    @endif
                </select>
            </div>
            <div class="col-sm-3">
                <label class="form-label">รหัสไปรษณีย์</label>
                <input type="text" name="zipcode" id="ci_zipcode" class="form-control" placeholder="รหัสไปรษณีย์" value="{{ @$r->zipcode }}">
            </div>
            <div class="col-sm-5">
                <label class="form-label">รูปบัตรประชาชน/หลักฐานผู้จอง</label>
                @if (@$r->id_card_image)
                    <div class="mb-1">
                        <a href="javascript:void(0)" title="คลิกเพื่อดูรูปขนาดใหญ่"
                           onclick="showIdCardImage('{{ asset('upload/renter/'.$r->id_card_image) }}')">
                            <img src="{{ asset('upload/renter/'.$r->id_card_image) }}" alt="รูปปัจจุบัน"
                                style="max-height:90px;border:1px solid #dbdbdb;border-radius:5px;cursor:zoom-in;">
                        </a>
                        <small class="text-muted d-block">รูปปัจจุบัน — เลือกไฟล์ใหม่เพื่อเปลี่ยน</small>
                    </div>
                @endif
                <input type="file" name="id_card_image" class="form-control" id="ci_id_card_image" accept="image/*"
                    onchange="var p=document.getElementById('ci_id_card_image_preview'); if(this.files&&this.files[0]){var r=new FileReader();r.onload=function(e){p.src=e.target.result;p.style.display='block';};r.readAsDataURL(this.files[0]);}else{p.style.display='none';}">
                <img id="ci_id_card_image_preview" src="#" alt="" style="display:none;max-height:120px;margin-top:8px;border:1px solid #dbdbdb;border-radius:5px;">
            </div>

            <div class="col-12"><hr class="my-1"></div>

            <div class="col-md-3">
                <label class="form-label">วันที่จอง</label>
                <input type="text" name="booking_date" class="form-control datepicker-reserve" autocomplete="off"
                    value="{{ @$r->booking_date ? date('d/m/Y', strtotime($r->booking_date)) : '' }}" placeholder="วัน/เดือน/ปี">
            </div>
            <div class="col-md-4">
                <label class="form-label">ช่องทางการจอง</label>
                @include('room.partials.booking-channel-field', ['selected_channel' => @$r->booking_channel])
            </div>

            <div class="col-12"><hr class="my-1"></div>

            <div class="col-md-4">
                <label class="form-label">วันที่เข้าพัก</label>
                <input type="text" name="start_stay_date" id="ci_start_stay_date" class="form-control datepicker-reserve" autocomplete="off"
                    value="{{ @$room_for_rent->start_stay_date ? date('d/m/Y', strtotime($room_for_rent->start_stay_date)) : '' }}" placeholder="วัน/เดือน/ปี">
            </div>
            <div class="col-md-4">
                <label class="form-label">ระยะเวลา ({{ $occupancy->booking_type == 1 ? 'วัน' : 'เดือน' }})</label>
                <input type="number" name="period" class="form-control" value="{{ @$room_for_rent->period }}" min="0">
            </div>
            <div class="col-md-4">
                <label class="form-label">วันที่สิ้นสุด</label>
                <input type="text" name="end_stay_date" class="form-control datepicker-reserve" autocomplete="off"
                    value="{{ @$room_for_rent->end_stay_date ? date('d/m/Y', strtotime($room_for_rent->end_stay_date)) : '' }}" placeholder="วัน/เดือน/ปี">
            </div>
            <div class="col-md-4">
                <label class="form-label">ค่าจอง/มัดจำ (บาท) <small class="text-muted">(แก้ไขไม่ได้)</small></label>
                <input type="text" class="form-control" value="{{ number_format(@$room_for_rent->deposit ?? 0) }}" disabled>
            </div>
        </div>
        <div class="modal-footer rounded-0 justify-content-end">
            <button type="button" id="btn_toggle_edit_reserve" class="btn btn-warning me-2" onclick="toggleEditReserve()">
                <i class="ti ti-edit me-1"></i> แก้ไขการจอง
            </button>
            <button type="submit" id="reserve_save_btn" class="btn btn-success" style="display:none !important;">
                <i class="ti ti-device-floppy me-1"></i> บันทึกการแก้ไข
            </button>
        </div>
    </div>
</form>
<script>
    // สลับแสดง/ซ่อนฟอร์มแก้ไขข้อมูลการจอง (กดปุ่ม "แก้ไขการจอง" ก่อน)
    function toggleEditReserve(){
        var fields  = document.getElementById('reserve_edit_fields');
        var saveBtn = document.getElementById('reserve_save_btn');
        var summary = document.getElementById('reserve_summary');
        var btn     = document.getElementById('btn_toggle_edit_reserve');
        // ซ่อนอยู่ → ให้แสดง (true), ถ้ากำลังแสดง → ให้ซ่อน (false)
        var show = fields && fields.style.display === 'none';
        if (fields)  fields.style.display  = show ? '' : 'none';
        // ปุ่มบันทึกใช้ !important เพื่อชนะกฎ .btn ของธีม → toggle ผ่าน setProperty/removeProperty
        if (saveBtn) {
            if (show) saveBtn.style.removeProperty('display');
            else      saveBtn.style.setProperty('display', 'none', 'important');
        }
        if (summary) summary.style.display = show ? 'none' : '';
        if (btn)     btn.innerHTML = show
            ? '<i class="ti ti-x me-1"></i> ยกเลิกการแก้ไข'
            : '<i class="ti ti-edit me-1"></i> แก้ไขการจอง';
    }

    // คำนวณ "วันที่สิ้นสุด" อัตโนมัติจาก "วันที่เข้าพัก" + "ระยะเวลา" (เหมือนแท็บสัญญาเช่า)
    // หมายเหตุ: partial นี้ถูก include ก่อนโหลด jQuery (inc_js อยู่ท้าย body) จึงต้องรอจน jQuery + ฟอร์มพร้อมก่อน bind
    (function initEndStayDateCalc(){
        // รอหน้าโหลดครบ — หน้านี้มี jQuery 2 ตัว (CDN ก่อน + inc_js ทับท้ายหน้า) ต้อง bind กับตัวสุดท้ายที่ datepicker ใช้
        if (!window.jQuery || document.readyState !== 'complete') { return setTimeout(initEndStayDateCalc, 100); }
        var $ = window.jQuery;
        var $form = $('#form_update_reserve');
        if (!$form.length) { return setTimeout(initEndStayDateCalc, 100); }

        var $start  = $form.find('input[name="start_stay_date"]');
        var $period = $form.find('input[name="period"]');
        var $end    = $form.find('input[name="end_stay_date"]');
        var isDaily = {{ $occupancy->booking_type == 1 ? 'true' : 'false' }};

        function updateEndStayDate(){
            var startVal  = $start.val();
            var periodVal = parseInt($period.val(), 10);
            if (!startVal || !periodVal || isNaN(periodVal)) return;

            var parts = startVal.split('/');
            if (parts.length !== 3) return;
            var endDate = new Date(parts[2], parts[1] - 1, parts[0]);

            if (isDaily) {
                // รายวัน: วันสิ้นสุด = วันเริ่ม + (จำนวนวัน - 1)
                endDate.setDate(endDate.getDate() + (periodVal - 1));
            } else {
                // รายเดือน: บวกตามจำนวนเดือน (เดือนชนเดือน)
                var __day = endDate.getDate(); // บวกเดือนแบบไม่ล้น: 31/01 + 1 เดือน = 28/02 (ไม่ใช่ 03/03)
                endDate.setMonth(endDate.getMonth() + periodVal);
                if (endDate.getDate() !== __day) endDate.setDate(0);
            }

            var day   = String(endDate.getDate()).padStart(2, '0');
            var month = String(endDate.getMonth() + 1).padStart(2, '0');
            var year  = endDate.getFullYear();
            var formatted = day + '/' + month + '/' + year;

            $end.val(formatted);
            // sync ค่ากับ datepicker ภายใน (ถ้า init แล้ว)
            try { $end.datepicker('update', formatted); } catch (e) {}
        }

        // ===== เช็ควันที่ที่จองได้ เหมือนหน้าจอง (กันช่วงวันที่ทับกับการจอง/สัญญาอื่นของห้องนี้) =====
        var roomId       = {{ $room->id }};
        var excludeOccId = {{ $occupancy->id }};
        // ค่าเดิมไว้คืนกลับเมื่อช่วงวันที่ที่เลือกใหม่ไม่ว่าง
        var origDates = { start: $start.val(), period: $period.val(), end: $end.val() };
        var bcChecking = false;

        function restoreOrigDates(){
            $start.val(origDates.start);
            $period.val(origDates.period);
            $end.val(origDates.end);
            try { $start.datepicker('update', origDates.start); } catch (e) {}
            try { $end.datepicker('update', origDates.end); } catch (e) {}
        }

        function checkReserveAvailability(){
            var s = $start.val(), e = $end.val();
            if (!s || !e || bcChecking) return;
            bcChecking = true;
            $.ajax({
                url: '/check-date-rent-room/' + roomId,
                type: 'GET',
                data: { start_date: s, end_date: e, exclude_occupancy_id: excludeOccId },
                success: function (data) {
                    if (data && data.status === false) {
                        Swal.fire({
                            title: 'ช่วงเวลาไม่ถูกต้อง',
                            html: (data.message || '').replace(/\n/g, '<br>'),
                            icon: 'warning'
                        });
                        restoreOrigDates();
                    } else {
                        // ช่วงใหม่ใช้ได้ → อัปเดตเป็นค่าเดิมชุดใหม่
                        origDates = { start: $start.val(), period: $period.val(), end: $end.val() };
                    }
                },
                complete: function () { bcChecking = false; }
            });
        }

        $period.on('input', updateEndStayDate);
        $start.on('change changeDate', function () { updateEndStayDate(); checkReserveAvailability(); });
        $period.on('change', function () { updateEndStayDate(); checkReserveAvailability(); });
        $end.on('change changeDate', checkReserveAvailability);
    })();
</script>

{{-- ============ ส่วนที่ 2: ใบเสร็จค่าจอง ============ --}}
<div class="m-2 mt-4" style="border: 1px solid #dbdbdb;border-radius: 5px;">
    <h5 class="border-bottom p-2" style="background-color: rgb(240, 253, 244);">
        <i class="tf-icons ti ti-receipt text-main" style="font-size: 25px;vertical-align: baseline;"></i>
        ใบเสร็จค่าจอง
    </h5>
    <div class="p-3 px-5">
        @include('room/receipt-paid-list', ['receipts' => @$receipt_reserve ?? collect(), 'empty_text' => 'ยังไม่มีใบเสร็จค่าจอง'])
    </div>
    {{-- ค่าจองรายเดือนที่ใบเสร็จถูกยกเลิก → ชำระค่าจองใหม่ --}}
    @include('room.partials.occupancy-balance-pay', ['occupancy' => $occupancy, 'obp_types' => [3]])
</div>

{{-- ============ ส่วนที่ 3: เช็คอิน / ยกเลิกการจอง ============ --}}
<div class="m-2 mt-4" style="border: 1px solid #16a34a;border-radius: 5px;">
    <h5 class="border-bottom p-2" style="background-color: rgb(240, 253, 244);">
        <i class="tf-icons fa-solid fa-right-to-bracket text-main" style="font-size: 22px;vertical-align: baseline;"></i>
        เช็คอินเข้าพัก
    </h5>
    <div class="p-4">
        <p class="mb-3">เมื่อกดเช็คอินแล้วจะเข้าสู่ขั้นตอนการทำสัญญา → ชำระเงิน</p>
        {{-- ยังไม่ถึงวันที่เข้าพัก → ปิดปุ่มเช็คอิน (server เช็คซ้ำใน RoomController::check_in) --}}
        @php
            $check_in_not_yet = \App\Http\Controllers\RoomController::checkInNotYetMessage($occupancy);
        @endphp
        @if ($check_in_not_yet)
            <div class="alert alert-warning text-black text-center mb-3" role="alert">
                <i class="ti ti-calendar-time me-1"></i>{{ $check_in_not_yet }}
            </div>
        @endif
        {{-- ตัวเลือก คืน/ไม่คืนเงินมัดจำ ย้ายไปอยู่ใน modal #deleteReserve (room-check-in.blade.php) --}}
        <div class="d-flex justify-content-center flex-wrap gap-2">
            <button type="button" id="btn_check_in" class="btn btn-success btn-lg waves-effect waves-light" @disabled($check_in_not_yet)>
                <i class="fa-solid fa-right-to-bracket me-1"></i> เช็คอิน
            </button>
            <button type="button" class="btn btn-danger btn-lg waves-effect waves-light"
                data-bs-toggle="modal" data-bs-target="#deleteReserve">
                <i class="ti ti-x me-1"></i> ยกเลิกการจอง
            </button>
        </div>
    </div>
</div>

{{-- popup ดูรูปบัตรประชาชน/หลักฐาน (ใช้ร่วมกับรูปย่อในส่วนสรุปและฟอร์มแก้ไข) --}}
@include('room.partials.id-card-image-modal')
