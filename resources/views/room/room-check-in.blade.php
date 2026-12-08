{{-- ทำสัญญาเข้าพักรายเดือน --}}
{{-- ทำสัญญาเข้าพักรายเดือน --}}

<!doctype html>
<html lang="en" class="light-style layout-navbar-fixed layout-menu-fixed layout-compact" dir="ltr"
    data-theme="theme-default" data-assets-path="assets/" data-template="horizontal-menu-template">

<head>
    @include('layout/inc_header')
    <title>Dashboard - CRM | Vuexy - Bootstrap Admin Template</title>
</head>


<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-tagsinput/0.8.0/bootstrap-tagsinput.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-tagsinput/0.8.0/bootstrap-tagsinput.min.js"></script>
<link rel="stylesheet" href="assets/vendor/libs/bootstrap-datepicker/bootstrap-datepicker.css" />
<script src="assets/vendor/libs/bootstrap-datepicker/bootstrap-datepicker.js"></script>
<!-- CSS -->
<link href="https://cdn.jsdelivr.net/npm/tom-select/dist/css/tom-select.css" rel="stylesheet">

<!-- JS -->
<script src="https://cdn.jsdelivr.net/npm/tom-select/dist/js/tom-select.complete.min.js"></script>

<style>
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
  </style>
  
<style>
    .table-detail {
        border-collapse: collapse; /* รวมเส้นขอบของตาราง */
        border-radius: 5px;
        overflow: hidden;
    }
    .table-detail th, .table-detail td {
        border: 1px solid #d9d9d9 !important; /* กำหนดเส้นขอบของ th และ td */
    }
    .table-detail th {
        vertical-align: middle;
        font-weight: 500;
        font-size: 14px;
        color: black !important;
    }
    .new_box .col-md-6 {
        padding: 5px 12px;
    }
    .table th {
        font-size: 15px;
        font-weight: bold;
        border: 1px solid #dbdade
    }
    .border-dbdade th {
        border: 1px solid #dbdade
    }
    .border-dbdade td {
        border: 1px solid #dbdade
    }
    .modalHeadDecor .modal-header {
        padding: 0;
    }

    .modalHeadDecor .modal-title {
        padding: 1.25rem 0.5rem 1.25rem 1.25rem;
        color: white;
        background-color: #54BAB9;
        position: relative;
    }

    .modalHeadDecor .modal-title::after {
        position: absolute;
        top: 0;
        right: -64px;
        content: '';
        width: 0;
        height: 0;
        border-top: 67px solid #54BAB9;
        border-right: 65px solid transparent;
    }

    #pills-tablayout button {
        background: transparent;
    }

    #pills-tablayout button.active {
        color: #54BAB9 !important;
    }

    .select-floor {
        width: 100px;
    }

    .box {
        display: none;
    }

    @media screen and (min-width:1024px) {
        .col-lg5 {
            width: calc(100%/5);
        }
    }


    @media screen and (max-width:767px) {
        .select-floor {
            width: 100%;
        }
    }
    .check_in_day {
        opacity: 0.9;
        pointer-events: none;
    }

    /* ธีมสีตามหัวข้อ - เข้าพักรายเดือน (เขียว) */
    .theme-month .text-main { color: #16a34a !important; }
    .theme-month .btn-main { background-color: #16a34a !important; border-color: #16a34a !important; color:#fff !important; }
    .theme-month .btn-main:hover { background-color: #15803d !important; border-color: #15803d !important; }
    .theme-month h5.border-bottom { background-color: #f0fdf4 !important; border-bottom: 2px solid #16a34a !important; }
    /* ปุ่มสลับโหมด - สีตามปลายทาง (รายวัน=ฟ้า, รายเดือน=เขียว) */
    .btn-to-day { background-color:#ea580c !important; border-color:#ea580c !important; color:#fff !important; }
    .btn-to-day:hover { background-color:#c2410c !important; border-color:#c2410c !important; color:#fff !important; }
    .btn-to-month { background-color:#6d28d9 !important; border-color:#6d28d9 !important; color:#fff !important; }
    .btn-to-month:hover { background-color:#5b21b6 !important; border-color:#5b21b6 !important; color:#fff !important; }
    /* ปุ่มปิด/รอง - โทนธีมแบบอ่อน */
    .btn-soft-theme { background-color:#f0fdf4 !important; color:#16a34a !important; border:1px solid #16a34a !important; }
    .btn-soft-theme:hover { background-color:#16a34a !important; color:#fff !important; }

</style>
<body>
    <!-- Layout wrapper -->
    <div class="layout-wrapper layout-navbar-full layout-horizontal layout-without-menu">
        <div class="layout-container">
            <!-- Menu -->
            <!-- / Menu -->

            <!-- Layout container -->
            <div class="layout-page">
                <!-- Navbar -->

                @include('layout/inc_topmenu')

                <!-- / Navbar -->

                <!-- Content wrapper -->
                <div class="content-wrapper">
                    @include('layout/inc_sidemenu') {{-- เมนูด้านบน (horizontal) --}}
                    <!-- Content -->

                    <div class="container-xxl flex-grow-1 container-p-y" id="reserve">
                        @include('room/check-in-flow-content')
                    </div>
                </div>
                <!-- Content wrapper -->
            </div>
            <!-- / Layout page -->
        </div>

        <!-- Overlay -->
        <div class="layout-overlay layout-menu-toggle"></div>

        <!-- Drag Target Area To SlideIn Menu On Small Screens -->
        <div class="drag-target"></div>
    </div>

    {{-- ///////////////////////////////////////////////////////////// --}}
    {{-- @include('room/add-renter') --}}
    {{-- ///////////////////////////////////////////////////////////// --}}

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
                    {{-- คืน/ไม่คืนเงินมัดจำ (เดิมอยู่ส่วนเช็คอินใน room-check-in-reserve) — รายวันใช้ modal ของ room-check-in-detail แทน --}}
                    @if ($occupancy->status == 1 && $occupancy->booking_type == 2)
                        <div class="d-flex justify-content-center mb-3 w-100">
                            <div class="form-check me-4">
                                <input type="radio" name="deposit_reserve_refund" class="form-check-input" id="cancelReserveRefund1" value="1" checked>
                                <label class="form-check-label" for="cancelReserveRefund1">คืนเงินมัดจำ</label>
                            </div>
                            <div class="form-check">
                                <input type="radio" name="deposit_reserve_refund" class="form-check-input" id="cancelReserveRefund2" value="2">
                                <label class="form-check-label" for="cancelReserveRefund2">ไม่คืนเงินมัดจำ</label>
                            </div>
                        </div>
                    @endif
                    <div class="col-md-12">
                        <label class="form-label">หมายเหตุ</label>
                        <textarea name="remark" class="form-control" placeholder="หมายเหตุ" id="check_out_remark" ></textarea>
                    </div>
                </div>
                <div class="modal-footer rounded-0 justify-content-center">
                    <button type="button" class="btn btn-soft-theme" data-bs-dismiss="modal">ปิด</button>
                    <button type="button" id="submit_insert_contract" class="btn btn-main" onclick="deleteReserve()">ยกเลิกการจอง</button>
                </div>
            {{-- </form> --}}
        </div>
    </div>
</div>
    <!-- / Layout wrapper -->
    @include('layout/inc_js')
</body>
</html>
<iframe id="print-iframe" style="display: none;"></iframe>
<script>
        // function printPdf(id) {
        //     $.ajax({
        //         url: '/pdf/receipt_all/'+id,
        //         type: 'GET',
        //         success: function(response) {
                    
        //             const link = document.createElement('a');
        //             link.href = response.file_url; // ไฟล์ PDF ใน public
        //             link.download = response.file_name; // ชื่อไฟล์ที่ดาวน์โหลด
        //             link.click();

        //             const iframe = document.getElementById('print-iframe');
        //             const doc = iframe.contentWindow.document;
        //             doc.open();
        //             doc.write(response.html);
        //             doc.close();

        //             // รอโหลดก่อนค่อยพิมพ์
        //             iframe.onload = function () {
        //                 iframe.contentWindow.focus();
        //                 iframe.contentWindow.print();
        //             };
        //             document.getElementById('loadingOverlay').style.display = 'none';

        //         },
        //         error: function(xhr) {
        //             alert('เกิดข้อผิดพลาด');
        //             console.error(xhr.responseText);
        //         }
        //     });
        // }
        
        // function openDe(rent_bill_id, contract_id){
        //     $.ajax({
        //         type: "GET",
        //         url: "{{$page_url}}/get-deposit",
        //         data:{
        //             rent_bill_id: rent_bill_id,
        //             contract_id: contract_id
        //         },
        //         success: function(data) {
        //             $("#deposit_form").html(data);
        //             var myModal = new bootstrap.Modal(document.getElementById('deposit'));
        //                 myModal.show();
        //         }
        //     });
        //     // var myModal = new bootstrap.Modal(document.getElementById('deposit'));
        //     //     myModal.show();
        // }
        $('#deposit_form').on('submit', function(event) {
            event.preventDefault(); // ป้องกันการส่งฟอร์มปกติ
            if (!this.checkValidity()) {
                this.reportValidity();
                return console.log('ฟอร์มไม่ถูกต้อง');
            }

            Swal.fire({
                title: 'ยืนยันการดำเนินการ?',
                text: 'คุณต้องการ ชำระเงิน หรือไม่?',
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
                    let form = document.getElementById('deposit_form');
                    let formData = new FormData(form);
                    formData.append('_token', '{{ csrf_token() }}'); // สำหรับ Laravel CSRF

                    $.ajax({
                        url: '{{$page_url}}/receipt',
                        type: 'POST',
                        data: formData,
                        contentType: false, // ต้องมีเพื่อให้ส่ง multipart/form-data ได้
                        processData: false,
                        success: function(response) {
                            // return 1;
                            if (response == true) {
                                // var modalEl = document.getElementById('deposit');
                                // var modalInstance = bootstrap.Modal.getInstance(modalEl); // <-- ดึง instance ที่เปิดอยู่
                                // if (modalInstance) {
                                //     modalInstance.hide(); // <-- ซ่อน modal ที่เปิดอยู่จริง
                                // }
                                Swal.fire('ชำระเงิน เรียบร้อยแล้ว', '', 'success').then((result) => {
                                    window.location.href = '/room';
                                    // location.reload();
                                    // get_contract();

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
        if (document.getElementById('select2RenterContract2')) {
            new TomSelect("#select2RenterContract2", {
                            create: false,
                            maxItems: 1,
                            allowEmptyOption: true,
                            sortField: { field: "text", direction: "asc" }
                        });
        }
        
        $('#form_contract').on('submit', function(event) {
            event.preventDefault(); // ป้องกันการส่งฟอร์มปกติ
            
            if(!this.checkValidity()) {
                // ถ้าฟอร์มไม่ถูกต้อง
                this.reportValidity();
                return console.log('ฟอร์มไม่ถูกต้อง');
            }
            var url = "/room/insert_contract";
            @if(@$occupancy->contract)
                url = "/room/update_contract/{{ $occupancy->contract->id }}"; // แก้ไขสัญญาเดิม
            @endif
            Swal.fire({
                title: 'ยืนยันการดำเนินการ?',
                text: 'คุณต้องการบันทึก สัญญา หรือไม่?',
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
                        url: url,
                        type: 'POST',
                        data: new FormData(document.getElementById('form_contract')), // FormData เพื่อแนบรูปบัตรประชาชนได้
                        processData: false,
                        contentType: false,
                        success: function(response) {
                            Swal.fire('บันทึกสัญญาเรียบร้อยแล้ว', '', 'success').then(function(){
                                @if(@$occupancy->contract)
                                    get_contract();   // แก้ไขสัญญา → แสดงรายละเอียด (เหมือน modal)
                                @else
                                    location.reload(); // สร้างสัญญาใหม่ → โหลดใหม่เข้าสู่สถานะรายละเอียดสัญญา
                                @endif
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

        // datepicker สำหรับฟอร์มแก้ไขการจอง
        if ($.fn.datepicker) {
            $('.datepicker-reserve').datepicker({
                format: 'dd/mm/yyyy',
                autoclose: true,
                todayHighlight: true
            });
        }

        // เช็คอิน → เปลี่ยนสถานะเป็นเข้าพัก แล้วเข้าสู่ขั้นตอนทำสัญญา
        $(document).on('click', '#btn_check_in', function () {
            Swal.fire({
                title: 'ยืนยันการเช็คอิน?',
                text: 'เมื่อเช็คอินแล้วจะเข้าสู่ขั้นตอนการทำสัญญา',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'เช็คอิน',
                cancelButtonText: 'ยกเลิก',
                didOpen: () => { Swal.getConfirmButton().focus(); }
            }).then((result) => {
                if (result.isConfirmed) {
                    // โชว์ overlay ทันที กัน user งงระหว่าง AJAX + reload (จอจะไม่ค้าง/ขาวเงียบ ๆ)
                    document.getElementById('loadingOverlay').style.display = 'flex';
                    $.ajax({
                        url: "{{$page_url}}/check-in/{{ $occupancy->id }}",
                        type: 'POST',
                        data: { _token: "{{ csrf_token() }}" },
                        success: function (response) {
                            if (response.status) {
                                // ฝากธงไว้ให้โชว์ alert หลังโหลดหน้าทำสัญญา แล้ว reload ทันที (ไม่ต้องกด OK)
                                sessionStorage.setItem('checkin_success', '1');
                                location.reload(); // overlay ค้างไว้จนหน้าใหม่แทนที่ → เปิดหน้าทำสัญญาเช่าเลย
                            } else {
                                document.getElementById('loadingOverlay').style.display = 'none';
                                Swal.fire({ html: `<div style="color:red;font-size:18px;">${response.message}</div>`, icon: 'error' });
                            }
                        },
                        error: function (xhr) {
                            document.getElementById('loadingOverlay').style.display = 'none';
                            Swal.fire('เกิดข้อผิดพลาด', '', 'error');
                            console.error(xhr);
                        }
                    });
                }
            });
        });

        // แก้ไขการจอง
        $(document).on('submit', '#form_update_reserve', function (event) {
            event.preventDefault();
            const form = this;
            Swal.fire({
                title: 'ยืนยันการแก้ไขการจอง?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'บันทึก',
                cancelButtonText: 'ยกเลิก',
                didOpen: () => { Swal.getConfirmButton().focus(); }
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: "{{$page_url}}/update-reserve/{{ $occupancy->id }}",
                        type: 'POST',
                        data: new FormData(form), // FormData เพื่อแนบรูปบัตรประชาชนได้
                        processData: false,
                        contentType: false,
                        success: function (response) {
                            if (response.status) {
                                Swal.fire('แก้ไขการจองเรียบร้อยแล้ว', '', 'success').then(() => {
                                    location.reload();
                                });
                            } else if (response.title) {
                                // ข้อความจัดรูปแบบจาก server (เช่น ช่วงวันที่ทับกับการจองอื่น)
                                Swal.fire({ title: response.title, html: response.message || '', icon: response.icon || 'error', confirmButtonText: 'ตกลง',
                                            confirmButtonColor: response.icon === 'warning' ? '#ff9f43' : undefined });
                            } else {
                                Swal.fire({ html: `<div style="color:red;font-size:18px;">${response.message}</div>`, icon: 'error' });
                            }
                        },
                        error: function (xhr) {
                            Swal.fire('เกิดข้อผิดพลาด', '', 'error');
                            console.error(xhr);
                        }
                    });
                }
            });
        });

        // cascading จังหวัด/อำเภอ/ตำบล/รหัสไปรษณีย์ สำหรับฟอร์มแก้ไขการจอง
        $(document).on('change', '#ci_province', function () {
            const provinceId = $(this).val();
            $('#ci_district').html('<option value="">เลือกอำเภอ</option>');
            $('#ci_subdistrict').html('<option value="">เลือกตำบล</option>');
            if (!provinceId) return;
            $.ajax({
                url: '/get-districts/' + provinceId, type: 'GET',
                success: function (data) {
                    data.forEach(function (d) {
                        $('#ci_district').append(`<option value="${d.id}">${d.name_in_thai}</option>`);
                    });
                }
            });
        });
        $(document).on('change', '#ci_district', function () {
            const districtId = $(this).val();
            $('#ci_subdistrict').html('<option value="">เลือกตำบล</option>');
            if (!districtId) return;
            $.ajax({
                url: '/get-subdistricts/' + districtId, type: 'GET',
                success: function (data) {
                    data.forEach(function (s) {
                        $('#ci_subdistrict').append(`<option value="${s.id}">${s.name_in_thai}</option>`);
                    });
                }
            });
        });
        $(document).on('change', '#ci_subdistrict', function () {
            const subId = $(this).val();
            if (!subId) return;
            $.ajax({
                url: '/get-zipcode/' + subId, type: 'GET',
                success: function (data) { $('#ci_zipcode').val(data); }
            });
        });

        // ฟังก์ชันที่ room-detail-contract เรียกหลังแก้ไขใบเสร็จ ฯลฯ — บนหน้านี้ให้รีโหลดรายละเอียด
        if (typeof window.loadData !== 'function') { window.loadData = function(){ get_contract(); }; }
        if (typeof window.summary !== 'function')  { window.summary = function(){}; }
        if (typeof window.page === 'undefined')    { window.page = 1; }

        // แก้ไขสัญญา → แสดงฟอร์มแก้ไข ซ่อนรายละเอียด (เหมือนแท็บสัญญาใน modal)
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
        function edit_contract(contract_id = null){
            $.ajax({
                type: "GET",
                url: "{{ $page_url }}/get-room-form-contract/{{ $room->id }}",
                success: function(data){
                    $("#room-form-contract").html(data);
                sync_contract_renter_select();
                    if (typeof initContractFormScript === 'function') { initContractFormScript(); }
                }
            });
            $('#form_contract').show();
            $('#room-detail-contract').hide();
        }
        // แสดงรายละเอียดสัญญา ซ่อนฟอร์มแก้ไข
        function get_contract(){
            $.ajax({
                type: "GET",
                url: "{{ $page_url }}/get-room-detail-contract/{{ $room->id }}",
                success: function(data){
                    $('#room-detail-contract').html(data);
                }
            });
            $('#form_contract').hide();
            $('#room-detail-contract').show();
        }

        // ยกเลิกใบเสร็จ (หน้าเต็ม check-in-detail) — modal ใช้ของ index.blade.php แต่หน้านี้ไม่มี เลยต้องนิยามเอง
        function changeDeleteReceipt(receipt_id, invoice_id){
            Swal.fire({
                title: 'ยืนยันการดำเนินการ?',
                text: 'คุณต้องการ ยกเลิก ใบเสร็จ หรือไม่?',
                icon: 'warning',
                input: 'textarea',
                inputLabel: 'เหตุผลการยกเลิก',
                inputPlaceholder: 'กรอกเหตุผลการยกเลิก...',
                showCancelButton: true,
                confirmButtonText: 'ตกลง',
                cancelButtonText: 'ยกเลิก',
                focusConfirm: false
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        type: "POST",
                        url: "/bill/cancel-receipt/" + receipt_id,
                        data: { _token: "{{ csrf_token() }}", remark: result.value },
                        success: function(response){
                            if(response == true){
                                Swal.fire('ยกเลิก ใบเสร็จ เรียบร้อยแล้ว', '', 'success').then(() => location.reload());
                            } else {
                                Swal.fire({ html: '<div style="color:red;font-size:18px;">ไม่สามารถยกเลิกใบเสร็จได้</div>', icon: 'error' });
                            }
                        },
                        error: function(xhr){ Swal.fire('เกิดข้อผิดพลาด', '', 'error'); console.error(xhr); }
                    });
                }
            });
        }

        // พิมพ์ใบเสร็จ (ปุ่มในตารางใบเสร็จของ room-detail-contract) — เดิมหน้านี้คอมเมนต์ไว้
        function printPdf(id){
            $.ajax({
                url: '/pdf/receipt_all/' + id,
                type: 'GET',
                success: function(html){
                    const iframe = document.getElementById('print-iframe');
                    const doc = iframe.contentWindow.document;
                    doc.open(); doc.write(html); doc.close();
                    iframe.onload = function(){ iframe.contentWindow.focus(); iframe.contentWindow.print(); };
                },
                error: function(xhr){ alert('เกิดข้อผิดพลาด'); console.error(xhr.responseText); }
            });
        }

        // หลังเช็คอินสำเร็จ (reload มาที่หน้าทำสัญญา) → โชว์ toast แจ้งเตือนแบบไม่บล็อก
        $(function(){
            if (sessionStorage.getItem('checkin_success')) {
                sessionStorage.removeItem('checkin_success');
                Swal.fire({
                    icon: 'success',
                    title: 'เช็คอินเรียบร้อยแล้ว',
                    text: 'กรุณากรอกรายละเอียดสัญญาเช่า',
                    showConfirmButton: false,
                    timer: 2000,
                    timerProgressBar: true
                });
            }
        });

        // ทำสัญญาแล้ว → แสดงรายละเอียดสัญญาเมื่อเปิดหน้า (เหมือนแท็บสัญญาใน modal)
        @if(@$occupancy->contract)
            $(function(){ get_contract(); });
        @else
            // ยังไม่มีสัญญา → ฟอร์มทำสัญญาแสดงอยู่ (include แบบ server-side)
            // ต้องผูก event คำนวณ "วันที่สิ้นสุดสัญญา" ตอนโหลด (ปกติ initContractFormScript เรียกเฉพาะตอนเปลี่ยนผู้เช่า)
            $(function(){ if (typeof initContractFormScript === 'function') initContractFormScript(); });
        @endif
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
  