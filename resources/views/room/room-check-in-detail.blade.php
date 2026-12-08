{{-- โหลด jQuery เฉพาะตอนหน้ายังไม่มี (เช่น include ก่อน inc_js) — ห้ามโหลดซ้ำตอนเข้า modal ผ่าน AJAX (ทับ $ ของหน้า → plugin/สคริปต์กลาง inc_js เช่นแก้ select2 เลื่อนไม่ได้ ไม่ทำงาน) --}}
<script>window.jQuery || document.write('<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></scr'+'ipt>');</script>
<style>
    /* ธีมสีตามหัวข้อ - รายวัน (ฟ้า) */
    .theme-day .text-main { color: #0284c7 !important; }
    .theme-day .btn-main { background-color: #0284c7 !important; border-color: #0284c7 !important; color:#fff !important; }
    .theme-day .btn-main:hover { background-color: #0369a1 !important; border-color: #0369a1 !important; }
    .theme-day h5.border-bottom { background-color: #f0f9ff !important; border-bottom: 2px solid #0284c7 !important; }
    /* ธีมสีตามหัวข้อ - รายเดือน (เขียว) */
    .theme-month .text-main { color: #16a34a !important; }
    .theme-month .btn-main { background-color: #16a34a !important; border-color: #16a34a !important; color:#fff !important; }
    .theme-month .btn-main:hover { background-color: #15803d !important; border-color: #15803d !important; }
    .theme-month h5.border-bottom { background-color: #f0fdf4 !important; border-bottom: 2px solid #16a34a !important; }
</style>
                        <div class="row ">
                            <div class="col-sm-12">
                                <div class="card mb-3 {{ $occupancy->booking_type == 1 ? 'theme-day' : 'theme-month' }}">
                                    <div class="card-header p-0 border-0" style="overflow:hidden;">
                                        <div class="col-sm-12 p-0 d-flex justify-content-center">
                                            <div class="d-inline-block text-white fw-bold py-3 px-5 text-center" style="background: linear-gradient(135deg, {{ $occupancy->booking_type == 1 ? '#38bdf8 0%, #0284c7' : '#4ade80 0%, #16a34a' }} 100%); clip-path: polygon(25px 0, calc(100% - 25px) 0, 100% 100%, 0 100%); font-size:1.2rem;">
                                                <i class="tf-icons ti ti-login me-2"></i>@if($room->status == 1)ข้อมูลการ จอง รายวัน @else ข้อมูลการการ เข้าพัก @endif ห้อง {{ $room->name }}
                                            </div>
                                        </div>
                                    </div>
                                    <div class="card-body pt-3">
                                    <div class="tab-content p-0" id="pills-tabContent">
                                    @include("room.partials.check-in-info", ["occupancy" => $occupancy, "room" => $room, "embed" => false])
                                    {{-- เข้าพักแบบแบ่งจ่าย → ชำระส่วนที่เหลือของบิลที่ยังค้าง (อยู่นอก form#check_in_day เพราะฟอร์มซ้อนไม่ได้) --}}
                                    @include('room.partials.occupancy-balance-pay', ['occupancy' => $occupancy])

                                    <form id="check_in_day">
                                        @csrf
                                        @if (@$room_id)
                                            <input type="hidden" name="room_text_id[]" id="id_reserve_one" value="{{ $room_id }}">
                                        @endif
                                        <input name="booking_type" type="hidden" id="booking_type_2" value="day">

                                                <div class="m-2 mt-4" style="border: 1px solid #dbdbdb;border-radius: 5px;">
                                                    <h5 class="border-bottom p-2" style="background-color: rgb(255, 248, 237);">
                                                        <i class="tf-icons ti ti-device-ipad-dollar text-main" style="font-size: 25px;vertical-align: baseline;"></i>
                                                        รายละเอียดการชำระเงิน
                                                    </h5>
                                                    <div class="row g-3 p-4 pt-3">
                                                    <!-- Container ที่จะเก็บรายการเงินประกัน -->
                                                    @if (!$receipt_deposit)
                                                    <div
                                                        @if ($occupancy->status == 1 && $room->status == 2)
                                                            style="pointer-events: none;
                                                                    cursor: not-allowed;
                                                                    opacity: 0.7;"
                                                        @endif>
                                                        <div class="row" id="deposit-list">
                                                                <div class="col-md-6">
                                                                    <label class="form-label">รายการเงินประกัน</label>
                                                                    <input type="text" name="deposit[0][title]" class="form-control" placeholder="เช่น เงินประกันคีย์การ์ด" />
                                                                </div>
                                                                <div class="col-md-4">
                                                                    <label class="form-label">จำนวนเงิน (บาท)</label>
                                                                    <input type="number" name="deposit[0][security_deposit]" class="form-control" placeholder="ไม่คิดเงินประกัน = เว้นว่าง / 0" />
                                                                </div>
                                                                <div class="col-md-12 deposit-item mb-2">
                                                                </div>
                                                        </div>
                                                            <!-- ปุ่มเพิ่มรายการ -->
                                                        <div class="col-sm-12 text-end mb-3">
                                                            <button type="button" id="add_expenses" class="btn btn-sm btn-warning">
                                                                <i class="ti ti-plus"></i> เพิ่มรายการเงินประกัน
                                                            </button>
                                                        </div>
                                                    </div>
                                                    
                                                    @endif

                                                    {{-- ใบเสร็จเงินประกัน + ค่าเช่าห้อง + ค่าเอ็นเตอร์เทน (partial ใช้ร่วมกับแท็บสัญญาเช่ารายวันใน modal ผังห้อง) --}}
                                                    @include('room.partials.check-in-receipts', ['occupancy' => $occupancy, 'receipt_deposit' => $receipt_deposit, 'receipt_rent' => $receipt_rent])
                                                </div>
                                            </div>
                                            <div class="m-2 mt-4" style="border: 1px solid #dbdbdb; border-radius: 5px;">
                                                <h5 class="border-bottom p-2" style="background-color: rgb(255, 248, 237);">
                                                    <i class="tf-icons ti ti-device-ipad-dollar text-main" style="font-size: 25px; vertical-align: baseline;"></i>
                                                    ดำเนินการ
                                                </h5>

                                                <div class="row g-3 p-4 pt-3">

                                                    @include('room.partials.check-in-datetime', ['occupancy' => $occupancy])

                                                    <div class="modal-footer rounded-0 flex-column justify-content-center">

                                                        {{-- ถ้ายังไม่เช็คอิน --}}
                                                        @if ($occupancy->status == 1)

                                                            {{-- ยังไม่ถึงวันที่เข้าพัก → ปิดปุ่มเช็คอิน (server เช็คซ้ำใน RoomController::day_insert_check_in) --}}
                                                            @php
                                                                $check_in_not_yet = \App\Http\Controllers\RoomController::checkInNotYetMessage($occupancy);
                                                            @endphp
                                                            @if ($check_in_not_yet)
                                                                <div class="alert alert-warning text-black text-center w-100 mb-3" role="alert">
                                                                    <i class="ti ti-calendar-time me-1"></i>{{ $check_in_not_yet }}
                                                                </div>
                                                            @endif
                                                            <div class="text-center w-100">
                                                                <button type="submit" class="btn btn-success btn-lg"
                                                                        @if (($occupancy->status == 1 && $room->status == 2) || $check_in_not_yet)
                                                                            @disabled(true)
                                                                        @endif>
                                                                    <i class="fa-solid fa-right-to-bracket me-2"></i>
                                                                    เช็คอิน
                                                                </button>
                                                            </div>

                                                                    <div class="d-flex justify-content-center mb-3 w-100 pt-5">
                                                                        @if ($occupancy->booking_type == 2)
                                                                            <div class="form-check me-4">
                                                                                <input type="radio"
                                                                                    name="deposit_reserve_refund"
                                                                                    class="form-check-input"
                                                                                    id="typeChooseRoom1"
                                                                                    value="1"
                                                                                    checked>
                                                                                <label class="form-check-label" for="typeChooseRoom1">
                                                                                    คืนเงินมัดจำ
                                                                                </label>
                                                                            </div>
                                                                        @endif

                                                                        <div class="form-check">
                                                                            <input type="radio"
                                                                                name="deposit_reserve_refund"
                                                                                class="form-check-input"
                                                                                id="typeChooseRoom2"
                                                                                value="2"
                                                                                @if ($occupancy->booking_type == 1)
                                                                                    checked
                                                                                @endif
                                                                                >
                                                                            <label class="form-check-label" for="typeChooseRoom2">
                                                                                ไม่คืนเงินมัดจำ
                                                                            </label>
                                                                        </div>

                                                                    </div>
                                                                <button class="btn btn-danger waves-effect waves-light btn-lg"
                                                                        type="button"
                                                                        tabindex="0" aria-controls="DataTables_Table_0"
                                                                        type="button" aria-haspopup="dialog"
                                                                        aria-expanded="false" data-bs-toggle="modal" data-bs-target="#deleteReserve"
                                                                        {{-- onclick="deleteReserve()" --}}
                                                                        >
                                                                    <span><i class="ti ti-x"></i> ยกเลิกการจอง</span>
                                                                </button>
                                                        @else

                                                            {{-- แถวบน = radio คืน/ไม่คืนเงินประกัน — แสดงเฉพาะเมื่อมีการชำระเงินประกันจริง --}}
                                                            @if ($receipt_deposit)
                                                            <div class="d-flex justify-content-center mb-3 w-100 py-4">

                                                                <div class="form-check me-4">
                                                                    <input type="radio"
                                                                        name="deposit_refund"
                                                                        class="form-check-input"
                                                                        id="typeChooseRoom4"
                                                                        value="1"
                                                                        checked>
                                                                    <label class="form-check-label" for="typeChooseRoom4">
                                                                        คืนเงินประกัน
                                                                    </label>
                                                                </div>

                                                                <div class="form-check">
                                                                    <input type="radio"
                                                                        name="deposit_refund"
                                                                        class="form-check-input"
                                                                        id="typeChooseRoom4"
                                                                        value="2">
                                                                    <label class="form-check-label" for="typeChooseRoom4">
                                                                        ไม่คืนเงินประกัน
                                                                    </label>
                                                                </div>

                                                            </div>
                                                            @endif

                                                            {{-- แถวล่าง = ปุ่ม --}}
                                                            <div class="text-center w-100">
                                                                <button type="button" class="btn btn-warning btn-lg"
                                                                    tabindex="0" aria-controls="DataTables_Table_0"
                                                                    type="button" aria-haspopup="dialog"
                                                                    aria-expanded="false" data-bs-toggle="modal" data-bs-target="#checkOut"
                                                                >
                                                                    เช็คเอาท์
                                                                </button>
                                                            </div>

                                                        @endif

                                                    </div>

                                                </div>
                                            </div>


                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="modal fade modalHeadDecor" id="deleteReserve" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
                            <div class="modal-content rounded-0">
                                <div class="modal-header rounded-0">
                                    <h5 class="modal-title" id="exampleModalLabel1">ยกเลิกการจอง</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                {{-- <form id="delete_reserve"> --}}
                                    @csrf
                                    <div class="modal-body">
                                        <div class="col-md-12">
                                            <label class="form-label">หมายเหตุ</label>
                                            <textarea name="remark" class="form-control" placeholder="หมายเหตุ" id="check_out_remark" ></textarea>
                                        </div>
                                    </div>
                                    <div class="modal-footer rounded-0 justify-content-center">
                                        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">ปิด</button>
                                        <button type="button" id="submit_insert_contract" class="btn btn-main" onclick="deleteReserve()">ยกเลิกการจอง</button>
                                    </div>
                                {{-- </form> --}}
                            </div>
                        </div>
                    </div>
                    <div class="modal fade modalHeadDecor" id="checkOut" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
                            <div class="modal-content rounded-0">
                                <div class="modal-header rounded-0">
                                    <h5 class="modal-title" id="exampleModalLabel1">เช็คเอาท์</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>
                                {{-- <form id="delete_reserve"> --}}
                                    @csrf
                                    <div class="modal-body">
                                        <div class="col-md-12">
                                            <label class="form-label">หมายเหตุ</label>
                                            <textarea name="remark" class="form-control" placeholder="หมายเหตุ" ></textarea>
                                        </div>
                                    </div>
                                    <div class="modal-footer rounded-0 justify-content-center">
                                        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">ปิด</button>
                                        <button type="button" id="submit_insert_contract" class="btn btn-main" onclick="checkOut()">เช็คเอาท์</button>
                                    </div>
                                {{-- </form> --}}
                            </div>
                        </div>
                    </div>
<script>
  $(document).ready(function () {
    let depositIndex = 1;
    let discount_otherIndex = 1;
    // กดเพิ่มรายการเงินประกันใหม่
    $('#add_expenses').on('click', function () {
      const html = `
        <div class="col-md-12 deposit-item mb-2">
          <div class="row">
            <div class="col-md-6">
              <label class="form-label">รายการเงินประกัน</label>
              <input type="text" name="deposit[${depositIndex}][title]" class="form-control" placeholder="เช่น เงินประกันคีย์การ์ด" required />
            </div>
            <div class="col-md-4">
              <label class="form-label">จำนวนเงิน (บาท)</label>
              <input type="number" name="deposit[${depositIndex}][security_deposit]" class="form-control" required />
            </div>
            <div class="col-md-2 d-flex align-items-end">
              <button type="button" class="btn btn-label-danger waves-effect btn-sm remove-expense">
                ลบ
              </button>
            </div>
          </div>
        </div>
      `;
      $('#deposit-list').append(html);
      depositIndex++;
    });
    // กดลบ
    $('#deposit-list').on('click', '.remove-expense', function () {
        $(this).closest('.deposit-item').remove();
    });

  });
</script>
<script>
    var bookingType = 'day';
    reserve_day_month(bookingType);
    
        $('#check_in_day').on('submit', function(event) {  // อันนี้คือ เพิ่มการจอง
            // alert(123);
            event.preventDefault(); // ป้องกันการส่งฟอร์มปกติ
            // return alert(123);
            var url = "/room/day-check-in/{{ $occupancy->id }}";
            if("{{ $room->status }}" == 2){
                url = "/room/day-check-out/{{ $occupancy->id }}";
            }
            // return alert(url);
            Swal.fire({
                title: 'ยืนยันการดำเนินการ?',
                text: 'คุณต้องการเพิ่ม การเข้าพัก หรือไม่?',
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
                    document.getElementById('loadingOverlay').style.display = 'flex';
                    $.ajax({
                        url: url, // เปลี่ยน URL เป็นจุดหมายที่ต้องการ
                        type: 'POST',
                        data: $(this).serialize(),
                        success: function(response) {
                                document.getElementById('loadingOverlay').style.display = 'none';
                            if(response.message == null){
                                // Swal.fire('เพิ่มการจองเรียบร้อยแล้ว', '', 'success').then((result) => {
                                //     printPdf(response);
                                //     document.getElementById('loadingOverlay').style.display = 'flex';
                                if("{{ $room->status }}" == 2){
                                    window.location.href = '/room';
                                }else{
                                    location.reload();
                                }
                                // });
                            }else{
                                Swal.fire({ html: `<div style="color:red; font-size: 20px;">${response.message}</div>`, icon: 'error'} );
                            }
                        },
                        error: function (xhr) {
                            document.getElementById('loadingOverlay').style.display = 'none';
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

        function deleteReserve() 
        {
            var deposit_reserve_refund = $('input[name="deposit_reserve_refund"]:checked').val();
            Swal.fire({
                title: 'ยืนยันการดำเนินการ?',
                text: 'คุณต้องการ ยกเลิก การจอง หรือไม่?',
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
                        url: "{{$page_url}}/delete-reserve/{{ $occupancy->id }}", // เปลี่ยน URL เป็นจุดหมายที่ต้องการ
                        type: 'POST',
                        data: {
                            _token : "{{ csrf_token() }}",
                            deposit_reserve_refund : deposit_reserve_refund,
                            remark : $('#deleteReserve textarea[name="remark"]').val()
                        },
                        success: function(response) {
                            if(response.message == null){
                                Swal.fire('ยกเลิกการจองเรียบร้อยแล้ว', '', 'success').then((result) => {
                                    window.location.href = '/room';
                                });
                            }else{
                                Swal.fire({ html: `<div style="color:red; font-size: 20px;">${response.message}</div>`, icon: 'error'} );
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
        }

        function checkOut() 
        {
            var deposit_refund = $('input[name="deposit_refund"]:checked').val();
            var check_out_remark = $('#check_out_remark').val(); // textarea หมายเหตุ (เดิม selector ผิด → หมายเหตุหาย)
            Swal.fire({
                title: 'ยืนยันการดำเนินการ?',
                text: 'คุณต้องการ เช็คเอาท์ หรือไม่?',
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
                    document.getElementById('loadingOverlay').style.display = 'flex';
                    $.ajax({
                        url: "/room/day-check-out/{{ $occupancy->id }}", // เปลี่ยน URL เป็นจุดหมายที่ต้องการ
                        type: 'POST',
                        data: {
                            _token : "{{ csrf_token() }}",
                            deposit_refund : deposit_refund,
                            remark : check_out_remark
                        },
                        success: function(response) {
                                document.getElementById('loadingOverlay').style.display = 'none';
                            if(response.message == null){
                                // Swal.fire('เพิ่มการจองเรียบร้อยแล้ว', '', 'success').then((result) => {
                                //     printPdf(response);
                                //     document.getElementById('loadingOverlay').style.display = 'flex';
                                if("{{ $room->status }}" == 2){
                                    window.location.href = '/room';
                                }else{
                                    location.reload();
                                }
                                // });
                            }else{
                                Swal.fire({ html: `<div style="color:red; font-size: 20px;">${response.message}</div>`, icon: 'error'} );
                            }
                        },
                        error: function (xhr) {
                            document.getElementById('loadingOverlay').style.display = 'none';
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
            
        }
    function reserve_day_month(i){
        bookingType = i;
        if(i == 'day'){
            toggle_booking_fields($('.reserve_month'), false);
            toggle_booking_fields($('.reserve_day'), true);
        }else{
            toggle_booking_fields($('.reserve_day'), false);
            toggle_booking_fields($('.reserve_month'), true);
        }
    }

    // ซ่อน/แสดงช่องตามรูปแบบการจอง พร้อมถอด required ของฝั่งที่ถูกซ่อน
    // ช่อง required ที่ซ่อนอยู่ทำให้ checkValidity() เป็น false แต่ reportValidity() โชว์ข้อความไม่ได้
    // (เบราว์เซอร์โฟกัสช่องที่ซ่อนไม่ได้) ผลคือ "กดบันทึกแล้วเงียบ ไม่มีอะไรเกิดขึ้น"
    function toggle_booking_fields($group, show){
        $group.css('display', show ? 'block' : 'none');
        sync_required_fields($group, show);
    }

    // ถอด required ของช่องในกลุ่มที่ถูกซ่อน และคืนให้เมื่อกลับมาแสดง
    // ใช้ทั้งกับรูปแบบการจอง (รายวัน/รายเดือน) และแผงเลือกห้องที่สลับไปมา
    function sync_required_fields($group, show){
        $group.find('input, select, textarea').each(function(){
            if (show) {
                if ($(this).data('reqHidden')) {
                    this.required = true;
                    $(this).removeData('reqHidden');
                }
            } else if (this.required) {
                this.required = false;
                $(this).data('reqHidden', true);
            }
        });
    }

    $('.reservation_payment_channel').on('change', function() {
        const paymentChannel = $('.reservation_payment_channel:checked').val();

        if (paymentChannel === '2') {
            // แสดงช่องโอนเงิน
            $('#paymentChanel_Res').show();
            $('#paymentChanel_Res2').hide();

            // ใส่ required
            $('#ref_bank_id').attr('required', true);
            $('#payment_date2').attr('required', true);
        } else {
            // แสดงช่องเงินสด
            $('#paymentChanel_Res').hide();
            $('#paymentChanel_Res2').show();

            // เอา required ออก
            $('#ref_bank_id').removeAttr('required');
            $('#payment_date2').removeAttr('required');
        }
    });

    // ให้รันตอนโหลดหน้าด้วย (กรณีมีค่า checked อยู่แล้ว)
    $(document).ready(function() {
        $('.reservation_payment_channel:checked').trigger('change');
    });
    function room_in_building_selected(buildingClass) {
        // checkbox หลัก
        const buildingCheckbox = document.querySelector(`input[value="${buildingClass}"]`);
        const roomCheckboxes = document.querySelectorAll(`.room-selected.${buildingClass}`);

        // เมื่อ checkbox หลักถูกกด → ปรับค่าของ checkbox ห้องทั้งหมด (ที่ไม่ disabled)
        const isChecked = buildingCheckbox.checked;
        roomCheckboxes.forEach(cb => {
            if (!cb.disabled) cb.checked = isChecked;
        });

        room_selected();
    }
    function room_in_floor_selected(floorClass) {
        // checkbox หลัก
        const floorCheckbox = document.querySelector(`input[value="${floorClass}"]`);
        const roomCheckboxes = document.querySelectorAll(`.room-selected.${floorClass}`);

        // เมื่อ checkbox หลักถูกกด → ปรับค่าของ checkbox ห้องทั้งหมด (ที่ไม่ disabled)
        const isChecked = floorCheckbox.checked;
        roomCheckboxes.forEach(cb => {
            if (!cb.disabled) cb.checked = isChecked;
        });

        room_selected();
    }

    function update_building_checkbox(buildingClass) {
        const buildingCheckbox = document.querySelector(`input[value="${buildingClass}"]`);
        const roomCheckboxes = document.querySelectorAll(`.room-selected.${buildingClass}`);

        const allChecked = Array.from(roomCheckboxes).every(cb => cb.checked);
        buildingCheckbox.checked = allChecked;
    }
</script>

<script>
    // $(document).ready(function() {
        
        let tomAllRooms = null;
        let tomProvince = null;
        let tomDistrict = null;
        let tomSubdistrict = null;

        tomAllRooms = new TomSelect("#selectAllRooms", {
                                    create: false,
                                    maxItems: null,
                                    allowEmptyOption: true,
                                    plugins: ['remove_button'], // ✅ เพิ่มปุ่มลบทีละตัว
                                    sortField: { field: "text", direction: "asc" }
                                });

        tomProvince = new TomSelect("#select2Basic", {
                        create: false,
                        maxItems: 1,
                        allowEmptyOption: false,
                        sortField: { field: "text", direction: "asc" }
                    });

        tomDistrict = new TomSelect("#select2District99", {
                        create: false,
                        maxItems: 1,
                        allowEmptyOption: false,
                        sortField: { field: "text", direction: "asc" }
                    });

        tomSubdistrict = new TomSelect("#select2Subdistrict", {
                        create: false,
                        maxItems: 1,
                        allowEmptyOption: false,
                        sortField: { field: "text", direction: "asc" }
                    });

        // $('#select2Info').select2({
        //     placeholder: 'เลือกข้อมูลจากผู้เช่า',
        //     allowClear: true,
        //     dropdownParent: $('#insertRenter'), // 💥 สำคัญมาก ถ้าอยู่ใน modal
        //     width: '100%'
        // });
        setTimeout(() => {
            // $('#bs-datepicker-format').datepicker({
            //     format: 'dd/mm/yyyy', // กำหนดรูปแบบวันที่
            //     autoclose: true,      // ปิด datepicker เมื่อเลือกวันที่
            //     todayHighlight: true  // ไฮไลต์วันที่ปัจจุบัน
            // });
            $('#bs-datepicker-format2').datepicker({
                format: 'dd/mm/yyyy', // กำหนดรูปแบบวันที่
                autoclose: true,      // ปิด datepicker เมื่อเลือกวันที่
                todayHighlight: true  // ไฮไลต์วันที่ปัจจุบัน
            });
            $('#exampleFormControlInput13').datepicker({
                format: 'dd/mm/yyyy', // กำหนดรูปแบบวันที่
                autoclose: true,      // ปิด datepicker เมื่อเลือกวันที่
                todayHighlight: true  // ไฮไลต์วันที่ปัจจุบัน
            });
            $('#exampleFormControlInput33').datepicker({
                format: 'dd/mm/yyyy', // กำหนดรูปแบบวันที่
                autoclose: true,      // ปิด datepicker เมื่อเลือกวันที่
                todayHighlight: true  // ไฮไลต์วันที่ปัจจุบัน
            });
        }, 2000);

        $('.datepicker').datepicker({
            format: 'dd/mm/yyyy', // กำหนดรูปแบบวันที่
            autoclose: true,      // ปิด datepicker เมื่อเลือกวันที่
            todayHighlight: true  // ไฮไลต์วันที่ปัจจุบัน
        });

        $('#select2Basic').on('change', function () {
            const provinceId = $(this).val();
            if (provinceId) {
            
                document.getElementById('loadingOverlay').style.display = 'flex';

            if (tomDistrict) {
                tomDistrict.destroy();
            }
            $('#select2District99').html('<option selected disabled hidden value="">เลือกอำเภอ</option>');

                $.ajax({
                    url: '/get-districts/' + provinceId,
                    type: 'GET',
                    success: function (data) {
                        data.forEach(function (district) {
                            $('#select2District99').append(
                                `<option value="${district.id}">${district.name_in_thai}</option>`
                            );
                        });

                        tomDistrict = new TomSelect("#select2District99", {
                            create: false,
                            maxItems: 1,
                            allowEmptyOption: false,
                            sortField: { field: "text", direction: "asc" }
                        });
                        document.getElementById('loadingOverlay').style.display = 'none';
                    },
                    error: function(error) {
                        document.getElementById('loadingOverlay').style.display = 'none';
                        Swal.fire('เกิดข้อผิดพลาด', '', 'error');
                        console.error('เกิดข้อผิดพลาด:', error);
                    }
                });
            }
        });

        $('#select2District99').on('change', function () {
            var districtId = $(this).val();
            
            if (districtId) {
            
                document.getElementById('loadingOverlay').style.display = 'flex';

            if (tomSubdistrict) {
                tomSubdistrict.destroy();
            }
            $('#select2Subdistrict').html('<option selected disabled hidden value="">เลือกตำบล</option>');

                $.ajax({
                    url: '/get-subdistricts/' + districtId,
                    type: 'GET',
                    success: function (data) {
                        data.forEach(function (subdistrict) {
                            $('#select2Subdistrict').append(
                                `<option value="${subdistrict.id}">${subdistrict.name_in_thai}</option>`
                            );
                        });

                        tomSubdistrict = new TomSelect("#select2Subdistrict", {
                            create: false,
                            maxItems: 1,
                            allowEmptyOption: false,
                            sortField: { field: "text", direction: "asc" }
                        });
                        document.getElementById('loadingOverlay').style.display = 'none';
                    },
                    error: function(error) {
                        document.getElementById('loadingOverlay').style.display = 'none';
                        Swal.fire('เกิดข้อผิดพลาด', '', 'error');
                        console.error('เกิดข้อผิดพลาด:', error);
                    }
                });
            }
        });

        $('#selectpickerBuilding').change(function() {
            var building = $(this).val();
            
            // เคลียร์ dropdown สำหรับตำบล
            $('#selectpickerFloor').empty().append('<option value="all">ทุกชั้น</option>');

            if(building == 'all'){
                $('#selectpickerFloor').prop('disabled', true);
                return;
            }
            if (building) {
                $.ajax({
                    url: '/get-floors/' + building,
                    type: 'GET',
                    success: function(data) {
                        $('#selectpickerFloor').prop('disabled', false);
                        data.forEach(function(floor) {
                            $('#selectpickerFloor').append('<option value="' + floor.id + '">' + floor.name + '</option>');
                        });
                    }
                });
            }
        });
        
        $('#select2Subdistrict').change(function() {
            var subdistrictsid = $(this).val();
            if (subdistrictsid) {
                $.ajax({
                    url: '/get-zipcode/' + subdistrictsid,
                    type: 'GET',
                    success: function(data) {
                        $('#zipcode').val(data);
                    }
                });
            }
        });
    // });

// พิมพ์ชื่อห้อง ดึงห้องที่พิมพ์ใน Select Multiple
    const room_id = "{{ $room_id ?? '' }}"; // ถ้าไม่มีจะเป็นค่าว่าง

    $(document).ready(function() {
        $('#selectAllRooms').on('change', function (event) {
            const value = event.item;
                let rooms = $("#selectAllRooms").val(); // เช่น "101,102,201"

                $.ajax({
                    url: '/room/selected', // เปลี่ยน URL เป็นจุดหมายที่ต้องการ
                    type: 'get',
                    data: { rooms: rooms },
                    success: function(response) {
                            document.getElementById('loadingOverlay').style.display = 'none';
                            $("#room-selected1").html(response);
                            
                            $('.datepicker').datepicker({
                                format: 'dd/mm/yyyy', // กำหนดรูปแบบวันที่
                                autoclose: true,      // ปิด datepicker เมื่อเลือกวันที่
                                todayHighlight: true  // ไฮไลต์วันที่ปัจจุบัน
                            });
                            createNewRoomInputs()
                    },
                    error: function(error) {
                        document.getElementById('loadingOverlay').style.display = 'none';
                        Swal.fire('เกิดข้อผิดพลาด', '', 'error');
                        console.error('เกิดข้อผิดพลาด:', error);
                    }
            });
            
        });
    });
    
    if (typeof savedDates === "undefined") {
        var savedDates = {};
    }

    // เก็บค่าทุกครั้งที่พิมพ์หรือเลือกจาก datepicker
    $(document).on("change changeDate", ".date_data", function() {
        rememberDates();
    });

    // เก็บค่า สำหรับ input selected
    function rememberDates() {
        savedDates = {}; // เคลียร์ของเก่าก่อน (ถ้าต้องการให้ sync ทั้งหมดใหม่)

        $(".date_data").each(function() {
            let id = $(this).attr("id");
            savedDates[id] = $(this).val();
        });
        console.log(savedDates);
    }

    // restore ค่าที่เคยเก็บ สำหรับ input ที่มีอยู่แล้ว
    let restoring = false;

    function restoreDates() { // restore ค่าที่เคยเก็บ สำหรับ input ที่มีอยู่แล้ว
        restoring = true;
        $(".date_data").each(function() {
            let id = $(this).attr("id");
            let val = savedDates[id];
            if (!val) return;

            if ($(this).hasClass('datepicker')) {
                let parts = val.split('/');
                if (parts.length === 3) {
                    let day = parseInt(parts[0], 10);
                    let month = parseInt(parts[1], 10) - 1;
                    let year = parseInt(parts[2], 10);
                    setTimeout(() => {
                        $(this).datepicker('setDate', new Date(year, month, day));
                        $(this).val(val);
                    }, 0);
                }
            } else {
                this.value = val; // period
            }
        });
        restoring = false;
    }
    
    function room_selected() {
        document.getElementById('loadingOverlay').style.display = 'flex';
            $.ajax({
            url: '/room/selected', // เปลี่ยน URL เป็นจุดหมายที่ต้องการ
            type: 'get',
            data: $('#check_in_day .room-selected:checked').serialize(),
            success: function(response) {
                    document.getElementById('loadingOverlay').style.display = 'none';
                    $("#room-selected").html(response);
                    
                    $('.datepicker').datepicker({
                        format: 'dd/mm/yyyy', // กำหนดรูปแบบวันที่
                        autoclose: true,      // ปิด datepicker เมื่อเลือกวันที่
                        todayHighlight: true  // ไฮไลต์วันที่ปัจจุบัน
                    });
                    restoreDates();
                    // Swal.fire('เพิ่มการจองเรียบร้อยแล้ว', '', 'success');
                    // $('#addserviceModal').modal('hide');
                    // setTimeout(function() {
                    //   location.reload();
                    // }, 4000);
            },
            error: function(error) {
                document.getElementById('loadingOverlay').style.display = 'none';
                Swal.fire('เกิดข้อผิดพลาด', '', 'error');
                console.error('เกิดข้อผิดพลาด:', error);
            }
        });
    };

    // ตัวอย่าง: ถ้า HTML ถูกสร้างใหม่
    function createNewRoomInputs() {
        // ...โค้ดสร้าง input ใหม่...
        
        // restore ค่าวันที่เดิม
        restoreDates();
    }
    
        function get_room_rental_reservation(id){ // Show form ชำระค่าจอง หลายห้อง
            if(id == 'no'){
                $("#room-rental-reservation").html('');
                $('#submit_reservation_form_all').prop('disabled', true);
                return false;
            }
            $.ajax({
                type: "GET",
                url: "{{ $page_url }}/get-room-rental-reservation/"+id,
                success: function(data) {

                    $("#room-rental-reservation").html(data);
                    $('#submit_reservation_form_all').prop('disabled', false);

                }
            });
        }
        
        
        $('#reservation_form_all').on('submit', function(event) {
            event.preventDefault(); // ป้องกันการส่งฟอร์มปกติ

            if (!this.checkValidity()) {
                this.reportValidity();
                return console.log('ฟอร์มไม่ถูกต้อง');
            }

            Swal.fire({
                title: 'ยืนยันการดำเนินการ?',
                text: 'คุณต้องการ ชำระเงิน ค่าจองห้อง หรือไม่?',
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
                    let form = document.getElementById('reservation_form_all');
                    let formData = new FormData(form);
                    formData.append('_token', '{{ csrf_token() }}'); // สำหรับ Laravel CSRF
                    document.getElementById('loadingOverlay').style.display = 'flex';

                    $.ajax({
                        url: '{{$page_url}}/receipt/all',
                        type: 'POST',
                        data: formData,
                        contentType: false, // ต้องมีเพื่อให้ส่ง multipart/form-data ได้
                        processData: false,
                        success: function(response) {
                            document.getElementById('loadingOverlay').style.display = 'none';
                            // if (response == true) {
                            
                                var modalEl = document.getElementById('roomRentalReservation');
                                var modalInstance = bootstrap.Modal.getInstance(modalEl); // <-- ดึง instance ที่เปิดอยู่
                                if (modalInstance) {
                                    modalInstance.hide(); // <-- ซ่อน modal ที่เปิดอยู่จริง
                                }
                                
                                Swal.fire('ชำระค่าจองเรียบร้อยแล้ว', '', 'success').then((result) => {
                                    printPdf(response)
                                    // window.location.href = '/room';
                                    // location.reload();
                                });
                            // }
                        },
                        error: function (xhr) {
                            document.getElementById('loadingOverlay').style.display = 'none';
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
        
        function printPdf(id) {
            $.ajax({
                url: '/pdf/receipt_all_download/'+id,
                type: 'GET',
                success: function(response) {
                    // เปิดหน้าพิมพ์ผ่าน iframe (เหมือนเดิม)
                    function openPrint() {
                        const iframe = document.getElementById('print-iframe');
                        const doc = iframe.contentWindow.document;
                        doc.open();
                        doc.write(response.html);
                        doc.close();

                        // รอโหลดก่อนค่อยพิมพ์
                        iframe.onload = function () {
                            iframe.contentWindow.focus();
                            iframe.contentWindow.print();
                        };
                        document.getElementById('loadingOverlay').style.display = 'none';
                    }

                    // ยกเลิกการดาวน์โหลดไฟล์ PDF อัตโนมัติ (downloadReceiptPdf) — เปิดหน้าพิมพ์อย่างเดียว
                    openPrint();

                },
                error: function(xhr) {
                    alert('เกิดข้อผิดพลาด');
                    console.error(xhr.responseText);
                }
            });
        }
</script>
































































{{-- <style>
    .bootstrap-tagsinput {
      width: 100%;
    }
    .bootstrap-tagsinput .tag.invalid {
      background-color: #dc3545 !important;
      color: white;
    }

    .bootstrap-tagsinput .tag {
        color: white !important; 
        background-color: #007bff !important; 
        padding: 5px;
        border-radius: 4px;
        margin-right: 2px;
    }

    .bootstrap-tagsinput .tag.invalid {
        background-color: #dc3545 !important; /* สีแดง */
        color: white !important;
    }
    select#selectAllRooms + .ts-wrapper .ts-control .item {
        background-color: #0d6efd !important; /* ฟ้าแบบ Bootstrap Primary */
        color: #fff !important;               /* ตัวหนังสือขาว */
        border-radius: 12px;                  /* มุมโค้ง */
        padding: 4px 10px;
        margin: 2px;
        font-weight: 500;
    }
    select#selectAllRooms + .ts-wrapper .ts-control .item:hover {
        background-color: #0e5ed7 !important; /* เขียวเข้มขึ้น */
    }
  </style> --}}
  