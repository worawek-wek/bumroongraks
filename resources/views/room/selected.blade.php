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
                            
                            <div class="{{ $class ?? ''}}">
                                <b> {{ $rooms[$roomId]['name'] ?? 'ห้อง ' . $roomId }} &nbsp;</b>
                                <div style="margin-left: 10px;">
                                    <label for="start_stay_date{{$roomId}}" class="form-label">วันที่เข้าพัก</label>
                                    <input type="text" name="room[{{$roomId}}][start_stay_date]" class="form-control datepicker date_data" id="start_stay_date{{$roomId}}" placeholder="วัน/เดือน/ปี" autocomplete="off" required onchange="checkStartDate({{$roomId}})" />
                                </div>
                                <div class="mt-2 reserve_month" style="margin-left: 10px;">
                                    <label for="period{{$roomId}}" class="form-label">ระยะเวลาสัญญา(เดือน)</label>
                                    <input type="number" name="room[{{$roomId}}][period]" class="form-control date_data" id="period{{$roomId}}" placeholder="ระยะเวลาสัญญา(เดือน)" autocomplete="off" required />
                                </div>
                                <div class="mt-2 reserve_day" style="margin-left: 10px;">
                                    <label for="num_period_day{{$roomId}}" class="form-label">ระยะเวลาสัญญา(วัน)</label>
                                    <input type="number" name="room[{{$roomId}}][period_day]" class="form-control date_data num_period_day" id="num_period_day{{$roomId}}" placeholder="ระยะเวลาสัญญา(วัน)" autocomplete="off" rent_room_day="{{ $rooms[$roomId]['rent_room_day'] }}" required />
                                </div>
                                <div class="mt-2 mb-2" style="margin-left: 10px;">
                                    <label for="end_stay_date{{$roomId}}" class="form-label">วันที่สิ้นสุดสัญญา</label>
                                    <input type="text" name="room[{{$roomId}}][end_stay_date]" class="form-control datepicker date_data" id="end_stay_date{{$roomId}}" placeholder="วัน/เดือน/ปี" autocomplete="off" required onchange="checkStartDate({{$roomId}})" />
                                </div>
                                <div class="mt-2 mb-2 reserve_day" style="margin-left: 10px;">
                                    <label for="rent_room_day{{$roomId}}" class="form-label">ค่าเช่าห้องรายวัน</label>
                                    <input type="text" name="room[{{$roomId}}][rent_room_day]" class="form-control" id="rent_room_day{{$roomId}}" placeholder="ค่าเช่าห้องรายวัน" autocomplete="off" value="{{ $rooms[$roomId]['rent_room_day'] }}" readonly required />
                                </div>
                                <div class="mt-2 mb-2 reserve_day" style="margin-left: 10px;">


                                    <!-- ปุ่มเพิ่มรายการส่วนลด -->
                                    <button type="button" class="btn btn-sm btn-success mt-2"
                                        onclick="addDiscount({{ $roomId }})">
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
function addDiscount(roomId) {
    document.getElementById('loadingOverlay').style.display = 'flex';

    // ดีLAY เพื่อให้ Browser แสดง overlay ก่อน
    setTimeout(() => {
        let wrapper = $("#discount_wrapper" + roomId);
        let index = wrapper.children(".discount-item").length;

        let html = `
            <div class="row discount-item mt-1" id="discount_${roomId}_${index}">
                <div class="col-md-6">
                    <label class="form-label text-danger">รายละเอียดส่วนลด</label>
                    <input type="text" name="room[${roomId}][discounts][${index}][detail]"
                           class="form-control" placeholder="เช่น ส่วนลดพิเศษ" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label text-danger">จำนวนเงิน</label>
                    <input type="number" name="room[${roomId}][discounts][${index}][amount]"
                           class="form-control discount_amount" 
                           oninput="calculateTotal()" placeholder="0" required>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="button" class="btn btn-danger"
                            onclick="removeDiscount(${roomId}, ${index})">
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

function removeDiscount(roomId, index) {
    document.getElementById('loadingOverlay').style.display = 'flex';

    // ดีLAY เพื่อให้ Browser แสดง overlay ก่อน
    setTimeout(() => {
        $("#discount_" + roomId + "_" + index).remove();
        calculateTotal();
        document.getElementById('loadingOverlay').style.display = 'none';
    }, 50); // 30–100ms ก็พอ
}
calculateTotal()
function calculateTotal() {
    let grandTotal = 0;
    let totalDeposit = 0;

    $('.deposit_price').each(function () {
        totalDeposit += parseFloat(this.value) || 0;
    });

    $('.num_period_day').each(function () {
        let days = parseFloat($(this).val());
        let pricePerDay = parseFloat($(this).attr('rent_room_day'));

        if (isNaN(days)) days = 0;
        if (isNaN(pricePerDay)) pricePerDay = 0;

        let totalPerRoom = days * pricePerDay;

        // รวมยอดนี้เข้ายอดรวมใหญ่

        grandTotal += totalPerRoom + totalDeposit;
    });
    // รวมส่วนลดทั้งหมด
    $(".discount_amount").each(function () {
        let discount = parseFloat($(this).val());
        if (!isNaN(discount)) grandTotal -= discount;
    });
    // อัปเดตยอดรวมทั้งหมด
    $('#grand_total').val(grandTotal.toLocaleString());
    // alert(grandTotal.toLocaleString());
}

function checkStartDate(roomId){
    var startDate = $("#start_stay_date"+roomId).val();
    var endDate = $("#end_stay_date"+roomId).val();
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
                $("#period"+roomId).val('');
                $("#start_stay_date"+roomId).val('');
                $("#num_period_day"+roomId).val('');
                $("#end_stay_date"+roomId).val('');
                rememberDates();
            }
            calculateTotal()
        }
    });
}

$(function() {

    // ฟังก์ชันนับจำนวนเดือน
    function countMonths(start, end, room_id) {
        if (!start || !end) return 0;

        let years = end.getFullYear() - start.getFullYear();
        let months = end.getMonth() - start.getMonth();
        let totalMonths = years * 12 + months;

        if (end.getDate() > start.getDate()) totalMonths++;

        $("#period" + room_id).val(totalMonths > 0 ? totalMonths : 0);
        return totalMonths > 0 ? totalMonths : 0;
    }

    // ฟังก์ชันนับจำนวนวันทั้งหมด
    function countDays(start, end, room_id) {
        if (!start || !end) return 0;
        let diffTime = end - start; // มิลลิวินาที
        let diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24))+1; // แปลงเป็นวัน
        $("#num_period_day" + room_id).val(diffDays > 0 ? diffDays : 0);
        return diffDays > 0 ? diffDays : 0;
    }

    // เมื่อเปลี่ยนวันที่เข้าพัก
    $(document).on("change", "[id^=start_stay_date]", function() {
        let roomId = $(this).attr("id").replace("start_stay_date", "");
        let startDate = $("#start_stay_date" + roomId).datepicker("getDate");

        if (startDate) {
            $("#end_stay_date" + roomId).datepicker("option", "minDate", startDate);
            let endDate = $("#end_stay_date" + roomId).datepicker("getDate");

            if (endDate && endDate < startDate) {
                $("#end_stay_date" + roomId).val("");
                Swal.fire("วันที่สิ้นสุดสัญญา ต้อง มากกว่า วันที่เข้าพัก!", '', 'warning');
            }

            countMonths(startDate, endDate, roomId);
            countDays(startDate, endDate, roomId);
            rememberDates();
        }
    });

    // เมื่อเปลี่ยนวันที่สิ้นสุดสัญญา
    $(document).on("change", "[id^=end_stay_date]", function() {
        let roomId = $(this).attr("id").replace("end_stay_date", "");
        let endDate = $("#end_stay_date" + roomId).datepicker("getDate");
        let startDate = $("#start_stay_date" + roomId).datepicker("getDate");

        if (endDate && startDate && endDate < startDate) {
            Swal.fire("วันที่สิ้นสุดสัญญา ต้อง มากกว่า วันที่เข้าพัก!", '', 'warning');
            $(this).val(""); 
            return;
        }

        if (endDate && startDate) {
            countMonths(startDate, endDate, roomId);
            countDays(startDate, endDate, roomId);
        }
        rememberDates();
    });
    $(document).on("input", "[id^=num_period_day]", function() {
        if (restoring) return; // ข้ามถ้าเป็นการ restore
        let roomId = $(this).attr("id").replace("num_period_day", "");
        let days = parseInt($(this).val());
        let startDate = $("#start_stay_date" + roomId).datepicker("getDate");

        if (!startDate || isNaN(days) || days <= 0) {
            $("#end_stay_date" + roomId).val("");
            $("#period" + roomId).val("");
            return;
        }

        // 🔥 แก้ตรงนี้
        let endDate = new Date(startDate);
        endDate.setDate(endDate.getDate() + (days - 1));

        let d = String(endDate.getDate()).padStart(2, '0');
        let m = String(endDate.getMonth() + 1).padStart(2, '0');
        let y = endDate.getFullYear();
        $("#end_stay_date" + roomId).val(`${d}/${m}/${y}`);

        // อัปเดตจำนวนเดือน
        countMonths(startDate, endDate, roomId);

        rememberDates();
        checkStartDate(roomId)
    });
    // เมื่อป้อนระยะเวลาสัญญา (เดือน)
    $(document).on("input", "[id^=period]", function() {
        if (restoring) return; // ข้ามถ้าเป็นการ restore
        let roomId = $(this).attr("id").replace("period", "");

        let months = parseInt($(this).val());
        let startDate = $("#start_stay_date" + roomId).datepicker("getDate");

        if (!startDate || isNaN(months) || months <= 0) {
            $("#end_stay_date" + roomId).val("");
            $("#num_period_day" + roomId).val("");
            return;
        }

        let endDate = new Date(startDate);
        endDate.setMonth(endDate.getMonth() + months);

        let d = String(endDate.getDate()).padStart(2, '0');
        let m = String(endDate.getMonth() + 1).padStart(2, '0');
        let y = endDate.getFullYear();
        $("#end_stay_date" + roomId).val(`${d}/${m}/${y}`);

        countDays(startDate, endDate, roomId);
        rememberDates();
        checkStartDate(roomId)
        // console.log(roomId+'m1')
    });

});

// ถ้าเป็นรายวัน ให้แสดง ช่องจำนวนวัน / ถ้าเป็นรายเดือน ให้แสดง ช่องจำนวนเดือน
var bookingType = $('input[name="booking_type"]').val();
reserve_day_month(bookingType)
// ถ้าเป็นรายวัน ให้แสดง ช่องจำนวนวัน / ถ้าเป็นรายเดือน ให้แสดง ช่องจำนวนเดือน

</script>