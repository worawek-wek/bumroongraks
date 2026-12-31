@if(isset($structure['buildings']))
    @foreach ($structure['buildings'] as $buildingId => $floorsData)
        <input type="hidden" id="checkHasRoom" value="1">
        <div>
            <strong style="color: purple;">{{ $buildings[$buildingId] ?? 'ตึก ' . $buildingId }}</strong>
            @foreach ($floorsData as $floorId => $roomIds)
                <div style="color: orange;">{{ $floors[$floorId] ?? $floorId }}</div>
                <div style="margin-left: 10px;">
                    <div class="row col-sm-12">
                        @foreach ($roomIds as $roomId)
                            
                            {{-- ฟอร์มมีแผงเลือกห้อง 2 แผง (พิมพ์ชื่อห้อง/ติ๊กชื่อห้อง) ที่ render ช่องชุดเดียวกัน id จึงซ้ำกันได้
                                 ทุกฟังก์ชันจึงต้องค้นหาช่องภายใน .room-block ของตัวเอง ไม่ใช่ $("#id") ทั้งหน้า --}}
                            <div class="{{ $class ?? ''}} room-block" data-room-id="{{ $roomId }}">
                                <b> {{ $rooms[$roomId]['name'] ?? 'ห้อง ' . $roomId }} &nbsp;</b>
                                <div style="margin-left: 10px;">
                                    <label for="start_stay_date{{$roomId}}" class="form-label">วันที่เข้าพัก</label>
                                    <input type="text" name="room[{{$roomId}}][start_stay_date]" class="form-control datepicker date_data" id="start_stay_date{{$roomId}}" placeholder="วัน/เดือน/ปี" autocomplete="off" required />{{-- เช็คห้องว่างทำใน handler change ด้านล่าง หลังคำนวณวันสิ้นสุดใหม่แล้ว (ไม่งั้นเช็คด้วยวันสิ้นสุดเก่า) --}}
                                </div>
                                <div class="mt-2 reserve_month" style="margin-left: 10px;">
                                    <label for="period{{$roomId}}" class="form-label">ระยะเวลาสัญญา(เดือน)</label>
                                    <input type="number" name="room[{{$roomId}}][period]" class="form-control date_data" id="period{{$roomId}}" placeholder="ระยะเวลาสัญญา(เดือน)" autocomplete="off" required />
                                </div>
                                <div class="mt-2 reserve_day" style="margin-left: 10px;">
                                    <label for="num_period_day{{$roomId}}" class="form-label">ระยะเวลาสัญญา(คืน)</label>
                                    <input type="number" name="room[{{$roomId}}][period_day]" class="form-control date_data num_period_day" id="num_period_day{{$roomId}}" placeholder="ระยะเวลาสัญญา(คืน)" autocomplete="off" rent_room_day="{{ $rooms[$roomId]['rent_room_day'] }}" required />
                                </div>
                                <div class="mt-2 mb-2" style="margin-left: 10px;">
                                    <label for="end_stay_date{{$roomId}}" class="form-label">วันที่สิ้นสุดสัญญา</label>
                                    <input type="text" name="room[{{$roomId}}][end_stay_date]" class="form-control datepicker date_data" id="end_stay_date{{$roomId}}" placeholder="วัน/เดือน/ปี" autocomplete="off" required onchange="checkStartDate({{$roomId}}, this)" />
                                </div>
                                <div class="mt-2 mb-2 reserve_day" style="margin-left: 10px;">
                                    <label for="rent_room_day{{$roomId}}" class="form-label">ค่าเช่าห้องรายวัน</label>
                                    <input type="text" name="room[{{$roomId}}][rent_room_day]" class="form-control" id="rent_room_day{{$roomId}}" placeholder="ค่าเช่าห้องรายวัน" autocomplete="off" value="{{ $rooms[$roomId]['rent_room_day'] }}" readonly required />
                                </div>
                                <div class="mt-2 mb-2 reserve_day" style="margin-left: 10px;">


                                    <!-- ปุ่มเพิ่มรายการส่วนลด -->
                                    <button type="button" class="btn btn-sm btn-success mt-2"
                                        onclick="addDiscount({{ $roomId }}, this)">
                                        + เพิ่มส่วนลด
                                    </button>
                                    {{-- <label class="form-label text-danger mb-0">#ส่วนลด</label> --}}
                                    <!-- กล่องรวมรายการส่วนลด -->
                                    <div id="discount_wrapper{{ $roomId }}">
                                        <!-- รายการส่วนลดจะถูกเพิ่มที่นี่ -->
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
                <hr>
            @endforeach
        </div>
    @endforeach
@else
    <input type="hidden" id="check_selected" value="0">
    <h5 class="text-warning">! โปรดเลือกห้องเช่า</h5>
@endif
<script>
// ───────── ค้นหาช่องแบบผูกกับห้องของตัวเอง ─────────
// ฟอร์มจองมีแผงเลือกห้อง 2 แผง (#room-selected1 = พิมพ์ชื่อห้อง, #room-selected = ติ๊กชื่อห้อง)
// ถ้าห้องเดียวกันอยู่ทั้งสองแผง id จะซ้ำ แล้ว $("#end_stay_date5") จะได้ช่องของแผงแรกใน DOM (ที่มักถูกซ่อนอยู่)
// ทำให้ "คำนวณลงช่องที่มองไม่เห็น" — ช่องที่ผู้ใช้กรอกอยู่จริงเลยว่างตลอด
// จึงต้องหาใน .room-block ของ element ที่ผู้ใช้แตะก่อนเสมอ แล้วค่อย fallback เป็นทั้งหน้า
function roomField(el, prefix, roomId) {
    var $block = $(el).closest('.room-block');
    if ($block.length) {
        var $found = $block.find('[id="' + prefix + roomId + '"]');
        if ($found.length) { return $found; }
    }
    return $('[id="' + prefix + roomId + '"]').filter(':visible').first().length
            ? $('[id="' + prefix + roomId + '"]').filter(':visible').first()
            : $('[id="' + prefix + roomId + '"]').first();
}

function addDiscount(roomId, el) {
    document.getElementById('loadingOverlay').style.display = 'flex';

    // ดีLAY เพื่อให้ Browser แสดง overlay ก่อน
    setTimeout(() => {
        let wrapper = roomField(el, 'discount_wrapper', roomId);
        let index = wrapper.children(".discount-item").length;

        let html = `
            <div class="row discount-item mt-1" id="discount_${roomId}_${index}">
                <div class="col-md-6">
                    <label class="form-label text-danger">รายละเอียดส่วนลด</label>
                    <input type="text" name="room[${roomId}][discounts][${index}][detail]"
                           class="form-control" placeholder="เช่น ส่วนลดพิเศษ" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label text-danger">ส่วนลดต่อคืน (บาท)</label>
                    <input type="number" name="room[${roomId}][discounts][${index}][amount]"
                           class="form-control discount_amount" step="0.01" min="0"
                           oninput="calculateTotal()" placeholder="0" required>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="button" class="btn btn-danger"
                            onclick="removeDiscount(this)">
                        ลบ
                    </button>
                </div>
            </div>
        `;

        wrapper.append(html);

        // ปิด overlay หลังเพิ่ม HTML เสร็จ
        document.getElementById('loadingOverlay').style.display = 'none';
    }, 50); // 30–100ms ก็พอ
}

function removeDiscount(el) {
    document.getElementById('loadingOverlay').style.display = 'flex';
    var $item = $(el).closest('.discount-item');   // ลบรายการของปุ่มที่กดโดยตรง ไม่ต้องอ้าง id (ซึ่งซ้ำกันได้ 2 แผง)

    // ดีLAY เพื่อให้ Browser แสดง overlay ก่อน
    setTimeout(() => {
        $item.remove();
        calculateTotal();
        document.getElementById('loadingOverlay').style.display = 'none';
    }, 50); // 30–100ms ก็พอ
}
// ตอน render ครั้งแรกพร้อมหน้า (ก่อนโหลด jQuery) ยังเรียกไม่ได้ — ครั้งที่โหลดผ่าน AJAX (selected()) jQuery มีแล้ว
if (window.jQuery) calculateTotal();
function calculateTotal() {
    let grandTotal = 0;
    let totalDeposit = 0;

    $('.deposit_price').each(function () {
        totalDeposit += parseFloat(this.value) || 0;
    });

    // นับเฉพาะช่องที่แสดงอยู่ ไม่งั้นห้องในแผงเลือกห้องที่ซ่อนอยู่จะถูกบวกซ้ำเข้ายอดรวม
    $('.num_period_day:visible').each(function () {
        let days = parseFloat($(this).val());
        let pricePerDay = parseFloat($(this).attr('rent_room_day'));

        if (isNaN(days)) days = 0;
        if (isNaN(pricePerDay)) pricePerDay = 0;

        let totalPerRoom = days * pricePerDay;

        // ส่วนลดกรอกเป็น "ต่อคืน" → คูณจำนวนคืนของห้องนี้ (เอาเฉพาะส่วนลดใน .room-block ของห้องนี้)
        $(this).closest('.room-block').find('.discount_amount').each(function () {
            let discount = parseFloat($(this).val());
            if (!isNaN(discount)) totalPerRoom -= discount * days;
        });

        grandTotal += totalPerRoom + totalDeposit;
    });
    // อัปเดตยอดรวมทั้งหมด
    $('#grand_total').val(grandTotal.toLocaleString());
    // alert(grandTotal.toLocaleString());
}

function checkStartDate(roomId, el){
    var startDate = roomField(el, 'start_stay_date', roomId).val();
    var endDate = roomField(el, 'end_stay_date', roomId).val();
    if (!startDate || !endDate) { return; }   // ยังกรอกไม่ครบ ยังไม่ต้องเช็คช่วงวันที่
    $.ajax({
        url: '/check-date-rent-room/' + roomId,
        type: 'GET',
        data: { start_date: startDate,end_date: endDate },
        success: function (data) {
            if(data.status == false){
                Swal.fire({
                    title: "ช่วงเวลาไม่ถูกต้อง",
                    html: data.message.replace(/\n/g, "<br>"), // แปลง \n เป็น <br> เพื่อขึ้นบรรทัดใหม่
                    icon: 'warning'
                });
                // alert(123456);
                roomField(el, 'period', roomId).val('');
                roomField(el, 'start_stay_date', roomId).val('').datepicker('update');
                roomField(el, 'num_period_day', roomId).val('');
                roomField(el, 'end_stay_date', roomId).val('').datepicker('update');
                rememberDates();
            }
            calculateTotal()
        }
    });
}

// ไฟล์นี้ถูก include ตอน render หน้า (ก่อนโหลด jQuery) และโหลดซ้ำผ่าน AJAX (selected()) — ทำงานเฉพาะเมื่อมี jQuery แล้ว
// (เดิม ReferenceError: $ is not defined ทุกครั้งที่เปิดหน้าจอง; พฤติกรรมเหมือนเดิมเพราะรอบแรกไม่เคยทำงานอยู่แล้ว)
if (window.jQuery) {
$(function() {

    // ฟังก์ชันนับจำนวนเดือน
    function countMonths(start, end, room_id, el) {
        if (!start || !end) return 0;

        let years = end.getFullYear() - start.getFullYear();
        let months = end.getMonth() - start.getMonth();
        let totalMonths = years * 12 + months;

        if (end.getDate() > start.getDate()) totalMonths++;

        roomField(el, 'period', room_id).val(totalMonths > 0 ? totalMonths : 0);
        return totalMonths > 0 ? totalMonths : 0;
    }

    // ฟังก์ชันนับจำนวนคืน (รายวันคิดเป็นคืน: เข้า 01 ออก 04 = 3 คืน)
    function countDays(start, end, room_id, el) {
        if (!start || !end) return 0;
        let diffTime = end - start; // มิลลิวินาที
        let diffDays = Math.round(diffTime / (1000 * 60 * 60 * 24)); // จำนวนคืน (round กันคลาดจาก DST)
        roomField(el, 'num_period_day', room_id).val(diffDays > 0 ? diffDays : 0);
        return diffDays > 0 ? diffDays : 0;
    }

    // เมื่อเปลี่ยนวันที่เข้าพัก
    $(document).on("change", "[id^=start_stay_date]", function() {
        let roomId = $(this).attr("id").replace("start_stay_date", "");
        let startDate = roomField(this, 'start_stay_date', roomId).datepicker("getDate");

        if (startDate) {
            roomField(this, 'end_stay_date', roomId).datepicker("option", "minDate", startDate);
            let endDate = roomField(this, 'end_stay_date', roomId).datepicker("getDate");

            // มีระยะเวลาสัญญาอยู่แล้ว → แก้วันที่เข้าพักต้องเลื่อนวันที่สิ้นสุดสัญญาตาม (คงระยะเวลาเดิม)
            // เลือกช่องตามประเภทการจองที่แสดงอยู่ (รายเดือน = period, รายวัน = num_period_day)
            // handler input ของช่องนั้นคำนวณวันสิ้นสุด + เช็คห้องว่าง (checkStartDate) ให้แล้ว
            var $period = roomField(this, 'period', roomId);
            var $days   = roomField(this, 'num_period_day', roomId);
            if ($period.is(':visible') && parseInt($period.val()) > 0) {
                $period.trigger("input");   // รายเดือน: วันสิ้นสุด = วันเริ่ม + จำนวนเดือน
                return;
            }
            if ($days.is(':visible') && parseInt($days.val()) > 0) {
                $days.trigger("input");     // รายวัน: วันสิ้นสุด = วันเริ่ม + จำนวนคืน
                return;
            }

            // ยังไม่มีระยะเวลา → คำนวณระยะเวลาจากวันสิ้นสุดที่กรอกไว้ (ถ้ามี)
            if (endDate && endDate < startDate) {
                roomField(this, 'end_stay_date', roomId).val("").datepicker('update');
                Swal.fire("วันที่สิ้นสุดสัญญา ต้อง มากกว่า วันที่เข้าพัก!", '', 'warning');
                rememberDates();
                return;
            }
            countMonths(startDate, endDate, roomId, this);
            countDays(startDate, endDate, roomId, this);
            rememberDates();
            checkStartDate(roomId, this);
        }
    });

    // เมื่อเปลี่ยนวันที่สิ้นสุดสัญญา
    $(document).on("change", "[id^=end_stay_date]", function() {
        let roomId = $(this).attr("id").replace("end_stay_date", "");
        let endDate = roomField(this, 'end_stay_date', roomId).datepicker("getDate");
        let startDate = roomField(this, 'start_stay_date', roomId).datepicker("getDate");

        if (endDate && startDate && endDate < startDate) {
            Swal.fire("วันที่สิ้นสุดสัญญา ต้อง มากกว่า วันที่เข้าพัก!", '', 'warning');
            $(this).val(""); 
            return;
        }

        if (endDate && startDate) {
            countMonths(startDate, endDate, roomId, this);
            countDays(startDate, endDate, roomId, this);
        }
        rememberDates();
    });
    $(document).on("input", "[id^=num_period_day]", function() {
        if (restoring) return; // ข้ามถ้าเป็นการ restore
        let roomId = $(this).attr("id").replace("num_period_day", "");
        let days = parseInt($(this).val());
        let startDate = roomField(this, 'start_stay_date', roomId).datepicker("getDate");

        if (!startDate || isNaN(days) || days <= 0) {
            roomField(this, 'end_stay_date', roomId).val("").datepicker('update');
            roomField(this, 'period', roomId).val("");
            return;
        }

        // รายวันคิดเป็นคืน → วันออก = วันเข้าพัก + จำนวนคืน
        let endDate = new Date(startDate);
        endDate.setDate(endDate.getDate() + days);

        let d = String(endDate.getDate()).padStart(2, '0');
        let m = String(endDate.getMonth() + 1).padStart(2, '0');
        let y = endDate.getFullYear();
        roomField(this, 'end_stay_date', roomId).val(`${d}/${m}/${y}`).datepicker('update'); // sync ปฏิทินให้เปิดมาที่วันที่คำนวณ (val() อย่างเดียวปฏิทินยังจำวันเดิม/วันนี้)

        // อัปเดตจำนวนเดือน
        countMonths(startDate, endDate, roomId, this);

        rememberDates();
        checkStartDate(roomId, this)
    });
    // เมื่อป้อนระยะเวลาสัญญา (เดือน)
    $(document).on("input", "[id^=period]", function() {
        if (restoring) return; // ข้ามถ้าเป็นการ restore
        let roomId = $(this).attr("id").replace("period", "");

        let months = parseInt($(this).val());
        let startDate = roomField(this, 'start_stay_date', roomId).datepicker("getDate");

        if (!startDate || isNaN(months) || months <= 0) {
            roomField(this, 'end_stay_date', roomId).val("").datepicker('update');
            roomField(this, 'num_period_day', roomId).val("");
            return;
        }

        let endDate = new Date(startDate);
        var __day = endDate.getDate(); // บวกเดือนแบบไม่ล้น: 31/01 + 1 เดือน = 28/02 (ไม่ใช่ 03/03)
        endDate.setMonth(endDate.getMonth() + months);
        if (endDate.getDate() !== __day) endDate.setDate(0);

        let d = String(endDate.getDate()).padStart(2, '0');
        let m = String(endDate.getMonth() + 1).padStart(2, '0');
        let y = endDate.getFullYear();
        roomField(this, 'end_stay_date', roomId).val(`${d}/${m}/${y}`).datepicker('update'); // sync ปฏิทินให้เปิดมาที่วันที่คำนวณ

        countDays(startDate, endDate, roomId, this);
        rememberDates();
        checkStartDate(roomId, this)
        // console.log(roomId+'m1')
    });

});

// ถ้าเป็นรายวัน ให้แสดง ช่องจำนวนวัน / ถ้าเป็นรายเดือน ให้แสดง ช่องจำนวนเดือน
var bookingType = $('input[name="booking_type"]').val();
reserve_day_month(bookingType)
// ถ้าเป็นรายวัน ให้แสดง ช่องจำนวนวัน / ถ้าเป็นรายเดือน ให้แสดง ช่องจำนวนเดือน
}

</script>