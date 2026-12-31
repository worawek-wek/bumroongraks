<!doctype html>

<html lang="en" class="light-style layout-navbar-fixed layout-menu-fixed layout-compact" dir="ltr"
    data-theme="theme-default" data-assets-path="assets/" data-template="horizontal-menu-template">

<head>
    @include('layout/inc_header')
    <title>Dashboard - CRM | Vuexy - Bootstrap Admin Template</title>
</head>
<style>
    .new_box .col-md-6 {
        padding: 5px 12px;
    }
    .table th {
        font-size: 15px;
        font-weight: bold;
    }
    /* .table td {
        padding-top: 14px;
        padding-bottom: 14px;
    } */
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
</style>

<link rel="stylesheet" href="assets/vendor/libs/select2/select2.css" />
<link rel="stylesheet" href="assets/vendor/libs/bootstrap-select/bootstrap-select.css" />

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

                    <div class="container-xxl flex-grow-1 container-p-y">
                        <div class="row ">
                            <div class="col-sm-12">
                                <div class="card mb-3">
                                    <div class="card-header">
                                        <div class="row g-3 justify-content-between">
                                            <div class="col">
                                                <h4 class="mb-0">
                                                    <i class="tf-icons ti ti-sitemap text-main ti-xl" style="margin-right: 10px;"></i>
                                                    บิลค่าเช่า
                                                </h4>
                                            </div>
                                            {{-- ทางลัดตั้งค่าบิล (หน้า ตั้งค่า > ตั้งค่าบิล) — สิทธิ์เดียวกับหน้านั้น (perm:21,60) --}}
                                            @if (\App\Support\Perm::allowed([21, 60]))
                                                <div class="col-auto">
                                                    <div class="dropdown">
                                                        <button type="button" id="bill_setting_btn" class="btn btn-icon btn-label-secondary rounded-pill" data-bs-toggle="dropdown" aria-expanded="false" title="ตั้งค่าบิล">
                                                            <i class="ti ti-settings"></i>
                                                        </button>
                                                        <ul class="dropdown-menu dropdown-menu-end">
                                                            <li><a class="dropdown-item" href="{{ url('setting/manage-bill') }}">ตั้งค่าหัวบิล</a></li>
                                                            <li><a class="dropdown-item" href="{{ url('setting/manage-bill') }}#vat">ตั้งค่าบิล VAT</a></li>
                                                        </ul>
                                                    </div>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                    {{-- <div class="card-header row pt-0 g-3">
                                        <div class="col-sm-5 col-lg-5 text-warning">
                                            <div class="card card-border-shadow-warning">
                                                <div class="card-body">
                                                    <div class="d-flex align-items-center pb-1">
                                                        <h4 class="ms-1 mb-0 text-warning" id="confirm_by_employee">
                                                        </h4>
                                                    </div>
                                                    <h5 class="mb-0 d-flex">รอคอนเฟิร์ม
                                                        <button type="button"
                                                            class="btn btn-main btn-sm rounded-2 ms-auto d-write change_status_all_check"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#editserviceModal"
                                                            onclick="waitingForConfirmation()">
                                                            รายละเอียด
                                                        </button>
                                                    </h5>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="col-sm-5 col-lg-5">
                                            <div class="card card-border-shadow-success">
                                                <div class="card-body">
                                                    <div class="d-flex align-items-center pb-1">
                                                        <h4 class="ms-1 mb-0 text-success" id="confirm_by_ceo">
                                                        </h4>
                                                    </div>
                                                    <h5 class="mb-0">ยอดในบัญชี</h5>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-sm-5 col-lg-5">
                                            <div class="card card-border-shadow-success">
                                                <div class="card-body">
                                                    <div class="d-flex align-items-center pb-1">
                                                        <h4 class="ms-1 mb-0 text-success" id="transfer">
                                                        </h4>
                                                    </div>
                                                    <h5 class="mb-0">โอนเงิน</h5>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-sm-5 col-lg-5 text-warning">
                                            <div class="card card-border-shadow-warning">
                                                <div class="card-body">
                                                    <div class="d-flex align-items-center pb-1">
                                                        <h4 class="ms-1 mb-0 text-warning" id="cash_wait_for_confirm" >
                                                        </h4>
                                                    </div>
                                                    <h5 class="mb-0">เงินสด</h5>
                                                </div>
                                            </div>
                                        </div>
                                    </div> --}}
                                    <div class="row border-bottom border-light p-3">
                                        <div class="row">
                                                <div class="col-md-3" style="padding-right: unset !important;">
                                                    <select onchange='loadData("{{$page_url}}/datatable")' name="ref_status_id" id="selectpickerStatus" class="select2 form-select form-select-lg p_search" data-style="btn-default">
                                                        <option value="all">สถานะบิล</option>
                                                        @foreach ($status_rent_bill as $sta_tus)
                                                            <option value="{{ $sta_tus->id }}">{{ $sta_tus->name }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="col-md-3" style="padding-right: unset !important;">
                                                    <div class="input-group input-group-merge">
                                                        <span class="input-group-text" id="basic-addon-search31"><i class="ti ti-search"></i></span>
                                                        <input
                                                            name="room_name"
                                                            type="text"
                                                            class="form-control p_search"
                                                            placeholder="ค้นหาตามหมายเลขห้อง"
                                                            aria-label="ค้นหาตามหมายเลขห้อง"
                                                            oninput="loadData('{{$page_url}}/datatable')"
                                                            aria-describedby="basic-addon-search31" />
                                                    </div>
                                                </div>
                                                <!-- Group -->
                                                <div class="col-md-3" style="padding-right: unset !important;">
                                                    <div class="input-group input-group-merge">
                                                        <span class="input-group-text" id="basic-addon-search31"><i class="ti ti-search"></i></span>
                                                        <input
                                                            name="invoice_number"
                                                            type="text"
                                                            class="form-control p_search"
                                                            placeholder="ค้นหาตามใบแจ้งหนี้/ใบเสร็จรับเงิน"
                                                            aria-label="ค้นหาตามใบแจ้งหนี้/ใบเสร็จรับเงิน"
                                                            oninput="loadData('{{$page_url}}/datatable')"
                                                            aria-describedby="basic-addon-search31" />
                                                      </div>
                                                </div>
                                                <div class="col-md-3" style="padding-right: unset !important;">
                                                    <div class="input-group input-group-merge">
                                                        <span class="input-group-text" id="basic-addon-search31"><i class="ti ti-search"></i></span>
                                                        <input
                                                            name="room_rent"
                                                            type="text"
                                                            class="form-control p_search"
                                                            placeholder="ค้นหาตามยอดเงินรวม"
                                                            aria-label="ค้นหาตามยอดเงินรวม"
                                                            oninput="loadData('{{$page_url}}/datatable')"
                                                            aria-describedby="basic-addon-search31" />
                                                      </div>
                                                </div>
                                    </div>
                                    <div class="row border-top mt-3 border-light p-3">
                                            {{-- <div class="col-md-2" style="padding-right: unset !important;">
                                                <select onchange='loadData("{{$page_url}}/datatable")' name="booking_type" id="selectpickerBuilding" class="select2 form-select p_search" data-style="btn-default">
                                                        <option value="all">ทั้งหมด</option>
                                                        <option value="1">รายวัน</option>
                                                        <option value="2">รายเดือน</option>
                                                </select>
                                            </div> --}}
                                            <div class="col-md-2" style="padding-right: unset !important;">
                                                <select onchange='loadData("{{$page_url}}/datatable")' name="building" id="selectpickerBuilding" class="select2 form-select form-select-lg p_search" data-style="btn-default">
                                                        <option value="all">ทุกตึก</option>
                                                        @foreach ($buildings as $b)
                                                            <option value="{{ $b->id }}">{{ $b->name }}</option>
                                                        @endforeach
                                                </select>
                                            </div>
                                            <!-- Group -->
                                            <div class="col-md-2" style="padding-right: unset !important;">
                                            {{-- ชั้นเลือกได้หลังเลือกตึก (โหลดชั้นของตึกนั้นผ่าน /get-floors — ดู script ท้ายหน้า) --}}
                                            <select onchange='loadData("{{$page_url}}/datatable")' name="floor" id="selectpickerFloor" class="select2 form-select form-select-lg p_search" data-style="btn-default" disabled>
                                                    <option value="all">ทุกชั้น</option>
                                                    @foreach ($floors as $f)
                                                        <option value="{{ $f->id }}">{{ $f->name }}</option>
                                                    @endforeach
                                            </select>
                                            </div>
                                            <div class="col-md-8 d-flex gap-2 justify-content-end align-items-start flex-wrap flex-lg-nowrap bill-action-btns" style="padding-right: unset !important;">
                                                {{-- <button
                                                        class="btn btn-success buttons-collection  btn-info waves-effect waves-light d-write change_status_all_check"
                                                        tabindex="0" aria-controls="DataTables_Table_0"
                                                        type="button" aria-haspopup="dialog"
                                                        aria-expanded="false" data-bs-toggle="modal" data-bs-target="#123"
                                                        onclick="changeStatusAllCheck()"
                                                        >
                                                    <span><i class="ti ti-send"></i> ชำระเงิน</span>
                                                </button> --}}
                                                
                                                @if(Auth::user()->isOwner())
                                                        <button class="btn btn-danger buttons-collection waves-effect waves-light text-nowrap"
                                                                type="button"
                                                                onclick="cancel_bill()"
                                                                >
                                                            <span><i class="ti ti ti-x"></i> ยกเลิกบิล</span>
                                                        </button>
                                                @endif
                                                <button 
                                                        style="padding-right: 14px;padding-left: 14px;"
                                                        class="btn btn-success buttons-collection btn-warning waves-effect waves-light text-nowrap d-write"
                                                        tabindex="0" aria-controls="DataTables_Table_0"
                                                        type="button" aria-haspopup="dialog"
                                                        aria-expanded="false"
                                                        onclick="exportBillExcel('{{$page_url}}/export/excel')">
                                                    <span>
                                                    <i class="ti ti-upload"></i> ดาวน์โหลด Excel</span>
                                                </button>
                                                <button
                                                        style="padding-right: 14px;padding-left: 14px;"
                                                        class="btn btn-success buttons-collection btn-primary waves-effect waves-light text-nowrap d-write"
                                                        tabindex="0" aria-controls="DataTables_Table_0"
                                                        type="button" aria-haspopup="dialog"
                                                        aria-expanded="false"
                                                        onclick="exportBillExcel('{{$page_url}}/export/excel-summary')"
                                                        {{-- onclick="printPdfBill()" --}}
                                                        >
                                                    <span>
                                                    <i class="ti ti-file-upload"></i> พิมพ์ใบสรุปบิล</span>
                                                </button>
                                                <button
                                                        style="padding-right: 14px;padding-left: 14px;"
                                                        class="btn btn-success buttons-collection btn-danger waves-effect waves-light text-nowrap d-write"
                                                        tabindex="0" aria-controls="DataTables_Table_0"
                                                        type="button" aria-haspopup="dialog"
                                                        aria-expanded="false"
                                                        onclick="printPdfMany()"
                                                        >
                                                    <span>
                                                    <i class="ti ti-file-upload"></i> พิมพ์หลายห้อง</span>
                                                </button>
                                            </div>
                                </div>
                                <div class="row mt-4">
                                        <div class="col-lg-7">
                                            <div class="d-flex align-items-center mb-2 mb-md-0">
                                                <label class="">Show</label>
                                                <select onchange='loadData("{{$page_url}}/datatable")' name="limit" class="form-select ms-2 me-2 p_search" style="width:100px">
                                                    <option value="50">50</option>
                                                    <option value="100">100</option>
                                                    <option value="500">500</option>
                                                </select>
                                                <ul class="nav nav-pills" id="pills-tablayout" role="tablist">
                                                    <li class="nav-item me-1" role="presentation">
                                                        <button type="button" onclick="ch_div('pills-home')"
                                                            class="btn btn-icon btn-sm btn-label-secondary waves-effect active"
                                                            id="pills-home-tab" data-bs-toggle="pill"
                                                            data-bs-target="#pills-home" type="button" role="tab"
                                                            aria-controls="pills-home" aria-selected="true">
                                                            <span class="ti ti-layout-grid ti-md"></span>
                                                        </button>
                                                    </li>
                                                    <li class="nav-item" role="presentation">
                                                        <button type="button" onclick="ch_div('pills-profile')"
                                                            class="btn btn-icon btn-sm btn-label-secondary waves-effect"
                                                            data-bs-toggle="pill" data-bs-target="#pills-profile"
                                                            type="button" role="tab" aria-controls="pills-profile"
                                                            aria-selected="false">
                                                            <span class="ti ti-list ti-md"></span>
                                                        </button>
                                                    </li>
                                                </ul>
                                            </div>
                                        </div>
                                        <div class="col-md-2 mt-1" style="padding-right: unset !important;">
                                            <h4 id="thai-month-label"></h4>
                                        </div>
                                        <div class="col-md-2" style="padding-right: unset !important;">
                                            <input onchange='loadData("{{$page_url}}/datatable")' name="month" type="month" class="form-control p_search" id="exampleFormControlInput1" placeholder="" value="{{ $default_month ?? now()->format('Y-m') }}" />
                                        </div>
                                        
                                    </div>
                                </div>
                                
                                <div class="card-body px-0 pt-0">
                                    <div class="tab-content p-0" id="pills-tabContent">
                                        
                                        {{-- table อยู่ตรงนี้ครับ --}}

                                    </div>
                                </div>
                                
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- / Content -->

                    <!-- Footer -->
                    @include('layout/inc_footer')
                    <!-- / Footer -->

                    <div class="content-backdrop fade"></div>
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
    <!--set rent Modal -->
    <div class="modal fade modalHeadDecor" id="invoice" tabindex="-1" aria-hidden="true" data-bs-focus="false">
        <div class="modal-dialog modal-dialog-centered modal-xl" role="document">
            <div class="modal-content rounded-0" id="viewInvoice">
                
            </div>
        </div>
    </div>
    <div class="modal fade modalHeadDecor" id="editserviceModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
            <div class="modal-content rounded-0">
                <div class="modal-header rounded-0">
                    <h5 class="modal-title" id="exampleModalLabel1">รอคอนเฟิร์ม</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="detail">
                    
                </div>
                <div class="modal-footer rounded-0 justify-content-center">
                    <button class="btn btn-success buttons-collection  btn-info waves-effect waves-light change_status_all_check"
                            type="button"
                            onclick="changeStatusAllCheck()"
                            >
                        <span><i class="ti ti-send"></i> ชำระเงิน</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <iframe id="print-iframe" style="display: none;"></iframe>    
    <!-- / Layout wrapper -->
    @include('layout/inc_js')
    <script>
        
        function printPdf(id) {
            $.ajax({
                url: '/pdf/invoice/'+id,
                type: 'GET',
                success: function(html) {
                    const iframe = document.getElementById('print-iframe');
                    const doc = iframe.contentWindow.document;
                    doc.open();
                    doc.write(html);
                    doc.close();

                    // รอโหลดก่อนค่อยพิมพ์
                    iframe.onload = function () {
                        iframe.contentWindow.focus();
                        iframe.contentWindow.print();
                    };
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
        function printPdfReceipt(id) {
            $.ajax({
                url: '/pdf/receipt/'+id,
                type: 'GET',
                success: function(html) {
                    const iframe = document.getElementById('print-iframe');
                    const doc = iframe.contentWindow.document;
                    doc.open();
                    doc.write(html);
                    doc.close();

                    // รอโหลดก่อนค่อยพิมพ์
                    iframe.onload = function () {
                        iframe.contentWindow.focus();
                        iframe.contentWindow.print();
                    };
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
        function printPdfMany() {
            $.ajax({
                url: '/pdf/invoice-many/1',
                type: 'GET',
                success: function(html) {
                    const iframe = document.getElementById('print-iframe');
                    const doc = iframe.contentWindow.document;
                    doc.open();
                    doc.write(html);
                    doc.close();

                    // รอโหลดก่อนค่อยพิมพ์
                    iframe.onload = function () {
                        iframe.contentWindow.focus();
                        iframe.contentWindow.print();
                    };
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
        function printPdfBill() {
            $.ajax({
                url: '/pdf/invoice-bill-all/1',
                type: 'GET',
                success: function(html) {
                    const iframe = document.getElementById('print-iframe');
                    const doc = iframe.contentWindow.document;
                    doc.open();
                    doc.write(html);
                    doc.close();

                    // รอโหลดก่อนค่อยพิมพ์
                    iframe.onload = function () {
                        iframe.contentWindow.focus();
                        iframe.contentWindow.print();
                    };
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
        $(document).ready(function() {
            $('input[type="radio"]').click(function() {
                var inputValue = $(this).attr("value");
                var targetBox = $("." + inputValue);
                $(".box").not(targetBox).hide();
                $(targetBox).show();
            });
        });
        
        function view(id,de){
            if(de == 'table'){
                status_detail_waiting_confirm = 0;
            }else{
                status_detail_waiting_confirm = 1;
            }
            $.ajax({
                type: "GET",
                url: "{{ $page_url }}/"+id,
                cache: false, // กันเบราว์เซอร์คืน HTML เดิม ให้ดึงรายละเอียดบิลสดเสมอ
                success: function(data) {
                    $("#viewInvoice").html(data);
                }
            });
        }
        summary();
        function summary(){
            $.ajax({
                type: "GET",
                url: "{{ $page_url }}/summary",
                success: function(data) {
                    $('#confirm_by_employee').html(data.confirm_by_employee);
                    $('.detail_confirm_by_employee').html(data.confirm_by_employee);
                    $('#confirm_by_ceo').html(data.confirm_by_ceo);
                    $('.confirm_by_ceo').html(data.confirm_by_ceo);
                    $('.confirm_by_employee_confirm_by_ceo').html(data.confirm_by_employee_confirm_by_ceo);
                    $('#transfer').html(data.transfer+' บาท');
                    $('#cash_wait_for_confirm').html(data.cash_wait_for_confirm+' บาท');

                    if(data.confirm_by_employee != "0 บาท"){
                        $('.change_status_all_check').prop("disabled", false)
                    }else{
                        $('.change_status_all_check').prop("disabled", true)
                    }
                    
                }
            });
        }
        // function incomplete(id){
        //     $.ajax({
        //         type: "GET",
        //         url: "{{ $page_url }}/incomplete/"+id,
        //         success: function(data) {
        //             $("#incompleteInvoice").html(data);
        //         }
        //     });
        // }
        function changeStatusBill(id, status, title){
            Swal.fire({
                title: 'ยืนยันการดำเนินการ?',
                text: 'คุณต้องการ '+title+' หรือไม่?',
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
                        type: "POST",
                        url: "{{ $page_url }}/change_status_bill/"+id,
                        data: {
                            _token: "{{ csrf_token() }}",
                            status: status
                        },
                        success: function(response) {
                            if(response == true){
                                $('#invoice').modal('hide');
                                loadData(page);
                                Swal.fire(title+' เรียบร้อยแล้ว', '', 'success');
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
        // ยกเลิกใบเสร็จ = ใบเสร็จเป็น "ยกเลิกแล้ว" (เก็บไว้ดูย้อนหลังในใบแจ้งหนี้) + เหตุผล + บิลกลับเป็นค้างชำระ
        //   เดิมเรียก bill/delete-receipt ซึ่งลบใบเสร็จและรายการรายรับทิ้ง
        function changeDeleteReceipt(receipt_id, invoice_id){
            Swal.fire({
                target: document.querySelector('.modal.show') || 'body', // วางใน modal ที่เปิดอยู่ → พิมพ์เหตุผลได้ (ไม่โดน focus trap)
                title: 'ยืนยันการดำเนินการ?',
                text: 'คุณต้องการ ยกเลิก ใบเสร็จ หรือไม่?',
                icon: 'warning',
                input: 'textarea',
                inputLabel: 'เหตุผลการยกเลิก',
                inputPlaceholder: 'กรอกเหตุผลการยกเลิก...',
                showCancelButton: true,
                confirmButtonText: 'ตกลง',
                cancelButtonText: 'ยกเลิก',
                showDenyButton: false,
                focusConfirm: false,
                didOpen: () => {
                    // ช่องกรอกเหตุผลเป็นตัวแรก — ไม่ต้องย้ายโฟกัสไปปุ่ม
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        type: "POST",
                        url: "{{ $page_url }}/cancel-receipt/"+receipt_id,
                        data: {
                            _token: "{{ csrf_token() }}",
                            remark: result.value
                        },
                        success: function(response) {
                            if(response == true){
                                loadData(page);
                                if (typeof summary === 'function') summary();
                                Swal.fire('ยกเลิก ใบเสร็จ เรียบร้อยแล้ว', '', 'success');
                                view(invoice_id,'table');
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

        var page = "{{$page_url}}/datatable";
        var searchData = {};
        var billLoadSeq = 0; // ลำดับการโหลด — ผลของรอบเก่าที่ตอบกลับช้ากว่าจะไม่ทับรอบใหม่ (เช่น โหลดอัตโนมัติชนกับเปลี่ยนเดือน)
        loadData(page);

        // อัปเดตยอดบิลอัตโนมัติ ไม่ต้องกดรีเฟรชเอง
        //   - บันทึกมิเตอร์จากแท็บอื่น (หน้ามิเตอร์ตั้ง localStorage 'meter_saved_at') → โหลดรายการบิลใหม่ทันที
        //   - กลับมาที่แท็บนี้ (สลับแท็บ/หน้าต่าง) → โหลดใหม่ ให้ยอดตรงกับเลขมิเตอร์ล่าสุด
        //   ไม่โหลดตอนเปิด modal บิลอยู่ (กันรายการที่กำลังดู/แก้ไขหาย)
        //   โหลดแบบ "คงสถานะเดิม" (keepState): บิลที่ติ๊กไว้ / ติ๊กทั้งหมด / ตำแหน่ง scroll ยังอยู่หลังโหลด
        //   เมนู dropdown ที่เปิดค้างในตาราง → ข้ามรอบนั้น (รอบถัดไปค่อยโหลด)
        function billAutoReload() {
            if ($('.modal.show').length) return;
            if ($('#pills-tabContent .dropdown-menu.show').length) return;
            // โหลดเบื้องหลัง → ไม่แสดง overlay "กำลังโหลด" (layout/inc_header) เหมือนผังห้องที่รีเฟรชทุก 10 วิ
            window.ajaxLoadingSilent = true;
            try {
                loadData(page, { keepState: true });
            } finally {
                window.ajaxLoadingSilent = false;
            }
        }
        window.addEventListener('storage', function (e) {
            if (e.key === 'meter_saved_at') billAutoReload();
        });
        document.addEventListener('visibilitychange', function () {
            if (document.visibilityState === 'visible') billAutoReload();
        });
        // ดึงข้อมูลใหม่ทุก 1 นาที (เช่น คนอื่นบันทึกมิเตอร์/ชำระบิลจากเครื่องอื่น)
        //   เฉพาะตอนหน้านี้แสดงอยู่บนจอ — ย่อหน้าต่าง/อยู่แท็บอื่นไม่ดึง (กลับมาค่อยดึงผ่าน visibilitychange)
        setInterval(function () {
            if (document.visibilityState === 'visible') billAutoReload();
        }, 60000);

        // เลือกตึก → รีเซ็ตชั้นเป็น "ทุกชั้น" แล้วโหลดเฉพาะชั้นของตึกนั้น (เหมือนผังห้อง room/index)
        $('#selectpickerBuilding').on('change', function() {
            var building = $(this).val();
            var $floor = $('#selectpickerFloor');
            var hadFloor = $floor.val() && $floor.val() != 'all';
            $floor.empty().append('<option value="all">ทุกชั้น</option>').prop('disabled', true);
            // onchange ของตึกยิง loadData ไปก่อนแล้วโดยยังติดชั้นเดิม (ของตึกเก่า) → โหลดใหม่ด้วย "ทุกชั้น"
            if (hadFloor) { loadData(page); }
            if (!building || building == 'all') { return; }
            $.ajax({
                url: '/get-floors/' + building,
                type: 'GET',
                success: function(data) {
                    $floor.prop('disabled', false);
                    data.forEach(function(floor) {
                        $floor.append($('<option>').val(floor.id).text(floor.name));
                    });
                }
            });
        });
        
        var ch = "pills-home"; // ค่าเริ่มต้นแสดงแบบ Box
        function ch_div(id_ch){
            ch = id_ch;
        }
        // billLoadSeq ประกาศไว้ก่อน loadData(page) ครั้งแรก (ด้านบน) — ถ้าประกาศตรงนี้ ตอนโหลดครั้งแรกค่ายังเป็น undefined → NaN → ทิ้งผล หน้าว่าง
        function loadData(pages, opts){
            opts = opts || {};
            var mySeq = ++billLoadSeq;
            // เก็บสถานะก่อนโหลด (เฉพาะโหลดอัตโนมัติ) เพื่อคืนให้หลังโหลด
            var keptIds = opts.keepState ? $('.ids_invoice:checked').map(function () { return String(this.value); }).get() : [];
            var keptScroll = window.pageYOffset || document.documentElement.scrollTop;

            $('.p_search').each(function() {
                var inputName = $(this).attr('name'); // ดึงชื่อ attribute 'name' ของ input
                var inputValue = $(this).val(); // ดึงค่า value ของ input
                
                searchData[inputName] = inputValue; // เก็บข้อมูลลงในออบเจ็กต์ searchData
            });

            // alert(page);
            page = pages;
            $.ajax({
                type: "GET",
                url: pages,
                data: searchData,
                cache: false, // ดึงยอดสดเสมอ (กันเบราว์เซอร์คืนรายการเดิม)
                success: function(data) {
                    if (mySeq !== billLoadSeq) return; // มีการโหลดรอบใหม่กว่าแล้ว → ทิ้งผลรอบนี้
                    // ระหว่างรอผล ผู้ใช้อาจติ๊กเพิ่ม/เอาออก หรือเปิด modal → ใช้สถานะล่าสุด ณ ตอนได้ผล
                    if (opts.keepState) {
                        if ($('.modal.show').length) return; // เปิดบิลอยู่ → ไม่ทับ (รอบหน้าค่อยโหลด)
                        keptIds = $('.ids_invoice:checked').map(function () { return String(this.value); }).get();
                        keptScroll = window.pageYOffset || document.documentElement.scrollTop;
                    }
                    $("#pills-tabContent").html(data);
                    $('#'+ch).addClass('active');
                    if (opts.keepState) {
                        if (keptIds.length) {
                            $('.ids_invoice').each(function () {
                                if (keptIds.indexOf(String(this.value)) !== -1) this.checked = true;
                            });
                            var $rows = $('td.dt-checkboxes-cell-t input[type="checkbox"]');
                            $('.dt-checkboxes-select-all-t input[type="checkbox"]').prop('checked', $rows.length > 0 && $rows.length === $rows.filter(':checked').length);
                            if (typeof checkNoCheckedT === 'function') checkNoCheckedT(); // เปิด/ปิดปุ่มที่ใช้กับบิลที่เลือก
                        }
                        window.scrollTo(0, keptScroll);
                    }
                    summary();
                    let selectedMonth = $('#exampleFormControlInput1').val(); // เช่น "2024-05"
                    let thaiMonthText = formatThaiMonth(selectedMonth);        // ได้ "พฤษภาคม 2024"
                    // console.log(thaiMonthText);
                     $('#thai-month-label').html(thaiMonthText);

                    // $("#table-data").html(data);
                }
            });
            // alert(page);
        }
        // ดาวน์โหลด Excel ตามตัวกรองเดียวกับรายการบนจอ (เดือน / สถานะ / ตึก / ชั้น / ค้นหา) — ไม่ส่ง limit
        function exportBillExcel(url) {
            var params = {};
            $('.p_search').each(function() {
                var name = $(this).attr('name');
                if (!name || name === 'limit') return;
                params[name] = $(this).val() == null ? '' : $(this).val();
            });
            window.open(url + '?' + $.param(params), '_blank');
        }
        function formatThaiMonth(monthStr) {
            const months = [
                'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน',
                'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'
            ];

            const parts = monthStr.split('-'); // ["2024", "05"]
            const year = parts[0];
            const monthIndex = parseInt(parts[1], 10) - 1;

            return `${months[monthIndex]} ${year}`;
        }


        var status_detail_waiting_confirm = 0;
        $('#invoice').on('hidden.bs.modal', function () {
            if(status_detail_waiting_confirm == 1){
                $('#editserviceModal').modal('show');
            };
        });
        function waitingForConfirmation(){ // Modal รอคอนเฟิร์ม
            $.ajax({
                type: "GET",
                url: "{{$page_url}}/waiting-for-confirmation",
                data: searchData,
                success: function(data) {
                    $("#detail").html(data);
                    summary();
                }
            });
            // alert(page);
        }
        function changeStatusAllCheck(){
            Swal.fire({
                title: 'ยืนยันการดำเนินการ?',
                text: 'คุณต้องการ ชำระเงินทั้งหมด หรือไม่?',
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
                        type: "POST",
                        url: "{{ $page_url }}/change_status_bill/all",
                        data: {
                            _token: "{{ csrf_token() }}",
                            status: 3
                        },
                        success: function(response) {
                            if(response == true){
                                $('#invoice').modal('hide');
                                loadData(page);
                                waitingForConfirmation();
                                Swal.fire('ชำระเงินทั้งหมด เรียบร้อยแล้ว', '', 'success');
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
        function cancel_bill(){
            
            let ids = [];
            $('.ids_invoice:checked').each(function() {
                ids.push($(this).val());
            });
            
            // ✅ ตรวจสอบก่อนส่ง
            if (ids.length === 0) {
                Swal.fire('กรุณาเลือกอย่างน้อย 1 รายการ', '', 'warning');
                return;
            }
            
            Swal.fire({
                title: 'ยืนยันการดำเนินการ?',
                text: 'คุณต้องการ ยกเลิกบิล หรือไม่?',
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
                        type: "POST",
                        url: "{{ $page_url }}/cancel",
                        data: {
                            _token: "{{ csrf_token() }}",
                            id: ids,
                            status: 3
                        },
                        success: function(response) {
                            if(response == true){
                                $('#invoice').modal('hide');
                                loadData(page);
                                waitingForConfirmation();
                                Swal.fire('ยกเลิกบิล เรียบร้อยแล้ว', '', 'success');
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
        
    </script>
    <script src="assets/vendor/libs/select2/select2.js"></script>
    <script src="assets/vendor/libs/bootstrap-select/bootstrap-select.js"></script>
    <script src="assets/js/forms-selects.js"></script>

</body>

</html>