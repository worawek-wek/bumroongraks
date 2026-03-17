<!doctype html>

<html lang="en" class="light-style layout-navbar-fixed layout-menu-fixed layout-compact" dir="ltr"
    data-theme="theme-default" data-assets-path="assets/" data-template="vertical-menu-template">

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
                                
</style>
<body>
    <!-- Layout wrapper -->
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            <!-- Menu -->
            @include('layout/inc_sidemenu')
            <!-- / Menu -->

            <!-- Layout container -->
            <div class="layout-page">
                <!-- Navbar -->

                @include('layout/inc_topmenu')

                <!-- / Navbar -->

                <!-- Content wrapper -->
                <div class="content-wrapper">
                    <!-- Content -->

                    <div class="container-xxl flex-grow-1 container-p-y" id="reserve">
                        {{-- ดึง Form การเตรียมเช็คอินมาแสดง check --}}
                         @if ($occupancy->booking_type == 1)
                         {{-- <div class="check_in_day"> --}}
                            @include('room/room-check-in-detail')
                         {{-- </div> --}}
                         @else
                         <div class="row ">
                            <div class="col-sm-12">
                                <div class="card mb-3">
                                    <div class="card-header">
                                        <div class="col-sm-12">
                                            <h4 class="mb-0">
                                                <i class="tf-icons ti ti-sitemap text-main ti-xl me-2"></i>
                                                @if($occupancy->status == 1)ข้อมูลการ จอง รายเดือน @else ข้อมูลการการ เข้าพัก @endif ห้อง <span class="text-primary"><b>{{ $room->name }}</b></span>
                                            </h4>
                                        </div>
                                    </div>
                                    <div class="card-body">
                                    <form id="form_contract">
                                        @csrf
                                        <input type="hidden" name="ref_renter_id" value="{{ $room_for_rent->id }}">
                                        <input type="hidden" name="contract[1][ref_room_id]" value="{{ @$room->id }}">
                                        <input type="hidden" name="contract[1][occupancy_id]" value="{{ @$occupancy->id }}">
                                        <div class="m-2" style="border: 1px solid #dbdbdb;border-radius: 5px;" id="">
                                            <h5 class="border-bottom p-2" style="background-color: rgb(255, 248, 237);">
                                                <i class="tf-icons ti ti-vocabulary text-main" style="font-size: 25px;"></i>
                                                กรุณากรอกรายละเอียดสัญญาเช่า
                                            </h5>
                                            <div class="row g-2 p-4 pt-1 @if($room->status == 2 && $occupancy->status == 1) check_in_day @endif">
                                                <div class="col-sm-12">
                                                    <select name="ref_renter_id" id="select2RenterContract2" onchange="get_room_rental_contract(this.value)" required>
                                                        <option selected disabled hidden value="no">เลือกข้อมูลจากผู้เช่า</option>
                                                        @foreach ($renter as $rent)
                                                            <option value="{{ $rent->id }}" selected>{{ $rent->prefix.' '.$rent->name.' '.$rent->surname }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="row col-sm-12 g-2" id="room-form-contract">
                                                    @include('room/room-form-contract')
                                                </div>
                                            </div>
                                            <div class="modal-footer rounded-0 justify-content-center">
                                                @if($room->status == 1)
                                                    <button type="submit" class="btn btn-lg btn-success"><i class="fa-solid fa-right-to-bracket me-2"></i>บันทึกสัญญาและเช็คอิน</button>
                                                @endif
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
                                            </div>
                                        </div>
                                    </form>
                                    </div>
                                </div>
                                
                    
                            </div>
                        </div>
                        @endif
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
                            deposit_reserve_refund : deposit_reserve_refund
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
        new TomSelect("#select2RenterContract2", {
                        create: false,
                        maxItems: 1,
                        allowEmptyOption: true,
                        sortField: { field: "text", direction: "asc" }
                    });
        
        $('#form_contract').on('submit', function(event) {
            event.preventDefault(); // ป้องกันการส่งฟอร์มปกติ
            
            if(!this.checkValidity()) {
                // ถ้าฟอร์มไม่ถูกต้อง
                this.reportValidity();
                return console.log('ฟอร์มไม่ถูกต้อง');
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
                        url: "/room/insert_contract", // เปลี่ยน URL เป็นจุดหมายที่ต้องการ
                        type: 'POST',
                        data: $(this).serialize(),
                        success: function(response) {
                            // if("{{$room->status}}" != 2 ){   // ถ้าทำสัญญาแล้ว ให้เรียกใช้ funtion get_contract()
                            //     openDe(response.rent_bill_id,response.contract_id);
                            // }
                            // $('#form_contract')[0].reset();
                            // loadData(page);
                            // summary();
                            Swal.fire('เพิ่มสัญญาเรียบร้อยแล้ว', '', 'success').then((result) => {
                                window.location.href = '/room';
                                // location.reload();
                                // get_contract();

                            });
                                
                                // $('#room-rental-contract').html('');
                            // }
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
  