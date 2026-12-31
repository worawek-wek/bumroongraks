<!doctype html>

<html lang="en" class="light-style layout-navbar-fixed layout-menu-fixed layout-compact" dir="ltr"
    data-theme="theme-default" data-assets-path="assets/" data-template="horizontal-menu-template">

<head>
    @include('layout/inc_header')
    <title>Dashboard - CRM | Vuexy - Bootstrap Admin Template</title>
</head>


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
        padding: 6px 24px;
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
</style>
{{-- <link rel="stylesheet" href="assets/vendor/libs/select2/select2.css" />
<link rel="stylesheet" href="assets/vendor/libs/bootstrap-select/bootstrap-select.css" /> --}}
<link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.css" rel="stylesheet">
<!-- ก่อน </body> -->
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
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
                                <div>
                                    <h4 class="mb-0">
                                        <i class="tf-icons ti ti-sitemap text-main ti-xl me-2"></i>
                                        ผังห้อง
                                    </h4>
                                </div>
                                <!-- แถบสถิติด้านบน (แบบเดียวกับ Dashboard) -->
                                        <div class="row g-4 mb-4" id="room-stats">
                                            <div class="col-sm-6 col-lg-3">
                                                <div class="card card-border-shadow-primary h-100">
                                                    <div class="card-body">
                                                        <div class="d-flex align-items-center mb-2 pb-1">
                                                            <div class="avatar me-2" style="cursor: unset;">
                                                            <span class="avatar-initial rounded bg-label-primary"><i class="ti ti-chart-pie-2 ti-md"></i></span>
                                                            </div>
                                                            <h4 class="ms-1 mb-0"><span id="percent">{{ $summary['percent'] }}</span> %</h4>
                                                        </div>
                                                        <p class="mb-1">อัตราการเข้าพัก</p>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-sm-6 col-lg-3">
                                                <div class="card card-border-shadow-warning h-100">
                                                    <div class="card-body">
                                                        <div class="d-flex align-items-center mb-2 pb-1">
                                                            <div class="avatar me-2" style="cursor: unset;">
                                                            <span class="avatar-initial rounded bg-label-info"><i class="ti ti-calendar-time ti-md"></i></span>
                                                            </div>
                                                            <h4 class="ms-1 mb-0"><span id="all_booking_room">{{ $summary['all_booking_room'] }}</span> ห้อง</h4>
                                                        </div>
                                                        <p class="mb-1">ห้องจอง</p>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-sm-6 col-lg-3">
                                                <div class="card card-border-shadow-danger h-100">
                                                    <div class="card-body">
                                                        <div class="d-flex align-items-center mb-2 pb-1">
                                                            <div class="avatar me-2" style="cursor: unset;">{{-- ผังห้อง: การ์ดค้างชำระแสดงอย่างเดียว คลิกเข้าหน้าค้างชำระไม่ได้ --}}
                                                            <span class="avatar-initial rounded bg-label-danger"><i class="ti ti-report-money ti-md"></i></span>
                                                            </div>
                                                            <h4 class="ms-1 mb-0">{{ $summary['overdueRoomCount'] }} ห้อง</h4>
                                                        </div>
                                                        <p class="mb-1">ค้างชำระ</p>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-sm-6 col-lg-3">
                                                <div class="card card-border-shadow-info h-100">
                                                    <div class="card-body">
                                                        <div class="d-flex align-items-center mb-2 pb-1">
                                                            <div class="avatar me-2" style="cursor: unset;">
                                                            <span class="avatar-initial rounded bg-label-success"><i class="ti ti-door ti-md"></i></span>
                                                            </div>
                                                            <h4 class="ms-1 mb-0"><span id="vacant_room">{{ $summary['vacant_room'] }}</span> ห้อง</h4>
                                                        </div>
                                                        <p class="mb-1">ห้องว่าง</p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                <div class="card mb-3">
                                    <div class="row p-3">
                                        <div class="row mt-3">
                                            <div class="col-md-3" style="padding-right: unset !important;">
                                                <div class="input-group input-group-merge">
                                                    <span class="input-group-text" id="basic-addon-search31"><i class="ti ti-search"></i></span>
                                                    <input
                                                        name="search"
                                                        type="text"
                                                        class="form-control p_search"
                                                        placeholder="Search..."
                                                        aria-label="Search..."
                                                        oninput="loadData('{{$page_url}}/datatable')"
                                                        aria-describedby="basic-addon-search31" />
                                                  </div>
                                            </div>
                                            <div class="col-md-4 select_off" style="padding-right: unset !important;">
                                                <div class="row">
                                                    <div class="col-md-4">
                                                        <select onchange='loadData("{{$page_url}}/datatable")' name="building" id="selectpickerBuilding" class="select2 form-select form-select-lg p_search" data-style="btn-default">
                                                                <option value="all">ทุกตึก</option>
                                                                @foreach ($buildings as $b)
                                                                    <option value="{{ $b->id }}">{{ $b->name }}</option>
                                                                @endforeach
                                                        </select>
                                                    </div>
                                                    <div class="col-md-4">
                                                        <select onchange='loadData("{{$page_url}}/datatable")' name="floor" id="selectpickerFloor" class="select2 form-select form-select-lg p_search" data-style="btn-default" disabled>
                                                                <option value="all">ทุกชั้น</option>
                                                                @foreach ($floors as $f)
                                                                    <option value="{{ $f->id }}">{{ $f->name }}</option>
                                                                @endforeach
                                                        </select>
                                                    </div>
                                                    <div class="col-md-4">
                                                        <div class="form-check mt-2">
                                                            <input class="form-check-input" type="checkbox" id="toggleTenant" />
                                                            <label class="form-check-label text-black" for="toggleTenant"> แสดงชื่อผู้เช่า </label>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-md-5 text-end" style="padding-right: unset !important;">
                                                <button
                                                        style="padding-right: 14px;padding-left: 14px;"
                                                        class="btn buttons-collection btn-warning waves-effect waves-light me-2"
                                                        tabindex="0" aria-controls="DataTables_Table_0"
                                                        type="button" aria-haspopup="dialog"
                                                        {{-- aria-expanded="false"
                                                        data-bs-toggle="modal" data-bs-target="#deposit" --}}
                                                        onclick="exportRoomExcel()"
                                                        >
                                                <span>
                                                <i class="ti ti-upload"></i> ดาวน์โหลด Excel</span>
                                                </button>
                                                <button class="btn btn-info buttons-collection dropdown-toggle px-2"
                                                        data-bs-toggle="dropdown"
                                                        data-trigger="hover"
                                                        id="hover-dropdown-demo"
                                                        {{-- onclick="window.location.href='/room/reserve/{{ $room->id }}'" --}}
                                                        >
                                                    <span class="me-2"><i class="ti ti-plus"></i> เพิ่มการจอง</span>
                                                </button>
                                                <ul class="dropdown-menu">
                                                    <li><a class="dropdown-item" href="/room/reserve">รายเดือน</a></li>
                                                    <li><a class="dropdown-item" href="/room/reserve/day">รายวัน</a></li>
                                                </ul>
                                                <button
                                                        style="padding-right: 14px;padding-left: 14px;margin-right: 0px;"
                                                        class="btn btn-success buttons-collection btn-success"
                                                        tabindex="0" aria-controls="DataTables_Table_0"
                                                        type="button" aria-haspopup="dialog"
                                                        aria-expanded="false" data-bs-toggle="modal" data-bs-target="#roomRentalContract"
                                                        onclick="roomRentalContract()">
                                                    <span><i class="ti ti-pencil"></i> ทำสัญญาเช่า</span>
                                                </button>
                                                {{-- <button
                                                        style="padding-right: 14px;padding-left: 14px;margin-right: 0px;"
                                                        class="btn btn-danger buttons-collection btn-danger"
                                                        tabindex="0" aria-controls="DataTables_Table_0"
                                                        type="button" aria-haspopup="dialog"
                                                        aria-expanded="false" data-bs-toggle="modal" data-bs-target="#roomRentalReservation">
                                                    <span><i class="ti ti-plus"></i> ชำระค่าจอง</span>
                                                </button> --}}
                                            </div>
                                                    {{-- filter สถานะห้อง (เลือกได้หลายสถานะ / ไม่เลือก = แสดงทุกห้อง) --}}
                                                    <div class="col-12 mt-4 text-start">
                                                        <div class="dropdown room-status-filter d-inline-block">
                                                            <button type="button" class="btn btn-outline-secondary dropdown-toggle text-start" id="roomStatusFilterBtn"
                                                                data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
                                                                <i class="ti ti-filter me-1"></i><span id="roomStatusFilterLabel">สถานะห้อง: ทั้งหมด</span>
                                                            </button>
                                                            <div class="dropdown-menu p-2" style="min-width: 260px; max-height: 360px; overflow-y: auto;">
                                                                <button type="button" class="btn btn-sm btn-outline-secondary w-100 mb-2" id="roomStatusFilterAll">
                                                                    <i class="ti ti-building me-1"></i>แสดงทุกห้อง
                                                                </button>
                                                                @foreach (\App\Http\Controllers\RoomController::ROOM_FILTER_STATUSES as $rsKey => $rsLabel)
                                                                    <div class="form-check py-1">
                                                                        <input class="form-check-input js-room-status-filter" type="checkbox" value="{{ $rsKey }}" id="rsf_{{ $rsKey }}">
                                                                        <label class="form-check-label text-black" for="rsf_{{ $rsKey }}">{{ $rsLabel }}</label>
                                                                    </div>
                                                                @endforeach
                                                            </div>
                                                        </div>
                                                    </div>
                                        {{-- </div>
                                        <div class="card-body px-0 pt-0"> --}}
                                            {{-- แถบแจ้งเตือนเหนือผังห้อง (คลิกเพื่อเปิดรายการ) --}}
                                            <div class="g-2 px-4">
                                                <div class="col-md-12 mb-3 mt-4">
                                                    <div class="alert alert-success border-0 d-flex align-items-center mb-0 shadow-sm"
                                                        role="button" style="cursor:pointer;"
                                                        data-bs-toggle="modal" data-bs-target="#todayCheckInModal"
                                                        onclick="get_today_check_in()">
                                                        <i class="fa-solid fa-right-to-bracket me-3" style="font-size:24px;"></i>
                                                        <div>
                                                            <strong>ห้อง Check-in วันนี้</strong>
                                                            <div class="small mb-0">จำนวน &nbsp; <span id="today_check_in_count">{{ $today_check_in }}</span> &nbsp; ห้อง</div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-md-12">
                                                    <div class="alert alert-warning border-0 d-flex align-items-center mb-0 shadow-sm"
                                                        role="button" style="cursor:pointer;"
                                                        data-bs-toggle="modal" data-bs-target="#expiresModal"
                                                        onclick="get_expires()">
                                                        <i class="fa-solid fa-bullhorn me-3" style="font-size:24px;"></i>
                                                        <div>
                                                            <strong>ห้องใกล้หมดสัญญา</strong>
                                                            <div class="small mb-0">จำนวน &nbsp; <span id="expires_count_text">{{ $expires_count }}</span> &nbsp; ห้อง</div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="tab-content p-0" id="pills-tabContent">
                                            </div>
                                        </div>
                                        <div class="col-lg-1 mt-4">
                                            <div class="d-flex align-items-center mb-2 mb-md-0">
                                                {{-- <ul class="nav nav-pills" id="pills-tablayout" role="tablist">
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
                                                </ul> --}}
                                                
                                                {{-- <ul class="nav nav-pills" id="pills-tablayout" role="tablist">
                                                    <li class="nav-item me-1" role="presentation">
                                                        <button type="button"
                                                            class="btn btn-icon btn-sm btn-label-secondary waves-effect active"
                                                            id="pills-home-tab" data-bs-toggle="pill"
                                                            data-bs-target="#pills-home" type="button" role="tab"
                                                            aria-controls="pills-home" aria-selected="true">
                                                            <span class="ti ti-layout-grid ti-md"></span>
                                                        </button>
                                                    </li>
                                                    <li class="nav-item" role="presentation">
                                                        <button type="button"
                                                            class="btn btn-icon btn-sm btn-label-secondary waves-effect"
                                                            data-bs-toggle="pill" data-bs-target="#pills-profile"
                                                            type="button" role="tab" aria-controls="pills-profile"
                                                            aria-selected="false">
                                                            <span class="ti ti-list ti-md"></span>
                                                        </button>
                                                    </li>
                                                </ul> --}}
                                            </div>
                                        </div>
                                        
                                        {{-- <div class="col-lg-3 mt-4">
                                        </div> --}}
                                        {{-- <div class="col-lg-6 mt-4 text-end">
                                            <h5 for="toggleTenant">จำนวนผู้เช่า Check-in วันนี้ <span class="text-success">&nbsp;{{ $today_check_in }}&nbsp; </span>ห้อง</h5>
                                        </div> --}}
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
    <div class="modal fade modalHeadDecor" id="insertRenter" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
            <div class="modal-content rounded-0">
                <div class="modal-header rounded-0">
                    <h5 class="modal-title" id="exampleModalLabel1">เพิ่มการจอง</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="insert_renter">
                    @csrf
                <div class="modal-body" id="reserve">
                    {{-- @include('room/room-reserve-form') --}}
                </div>
                <div class="modal-footer rounded-0 justify-content-center">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">ปิด</button>
                    <button type="submit" class="btn btn-main">บันทึก</button>
                </div>
                </form>
            </div>
        </div>
    </div>
    <div class="modal fade modalHeadDecor" id="reserveOneRoomModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
            <div class="modal-content rounded-0">
                <div class="modal-header rounded-0">
                    <h5 class="modal-title" id="exampleModalLabel1">จองห้อง <span id="room_name_reserve" ></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="reserve_one_room">
                    @csrf
                    <input type="hidden" name="room_text_id[]" id="id_reserve_one">
                <div class="modal-body" id="reserveOneRoom">
                    {{-- @include('room/room-reserve-form') --}}
                </div>
                <div class="modal-footer rounded-0 justify-content-center">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">ปิด</button>
                    <button type="submit" class="btn btn-main">บันทึก</button>
                </div>
                </form>
            </div>
        </div>
    </div>
    <div class="modal fade modalHeadDecor" id="roomRentalContract" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
            <div class="modal-content rounded-0">
                <div class="modal-header rounded-0">
                    <h5 class="modal-title" id="exampleModalLabel1">ทำสัญญาเช่าหลายห้อง</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="insert_contract">
                    @csrf
                    <div class="modal-body" id="formRoomRentalContract">
                        
                    </div>
                    <div class="modal-footer rounded-0 justify-content-center">
                        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">ปิด</button>
                        <button type="submit" id="submit_insert_contract" class="btn btn-main" disabled >บันทึก</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="modal fade modalHeadDecor" id="roomRentalReservation" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
            <div class="modal-content rounded-0">
                <div class="modal-header rounded-0">
                    <h5 class="modal-title" id="exampleModalLabel1">ชำระค่าจองหลายห้อง</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="reservation_form_all" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body">
                        <div class="p-2">
                            <label class="h5 mb-1">เลือกข้อมูลจากผู้เช่า</label>
                                <select name="ref_renter_id" id="select2Renter2" class="select2 form-select form-select-lg" onchange="get_room_rental_reservation(this.value)" required>
                                    <option selected hidden value="no">เลือกข้อมูลจากผู้เช่า</option>
                                    @foreach ($renter as $rent)
                                        <option {{$rent->contracts_id}} value="{{ $rent->id }}">{{ $rent->prefix.' '.$rent->name.' '.$rent->surname }}</option>
                                    @endforeach
                                </select>
                        </div>
                        <div id="room-rental-reservation" class="pt-2">

                        </div>
                    </div>
                    <div class="modal-footer rounded-0 justify-content-center">
                        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">ปิด</button>
                        <button type="submit" id="submit_reservation_form_all" class="btn btn-main" disabled>บันทึก</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    {{-- data-bs-focus="false" = ปิด focus trap ของ Bootstrap modal
         (เวลากล่อง SweetAlert เปิด มันจะดึง focus กลับมาที่ #insurance ทำให้ modal เด้ง scroll ขึ้นบนสุด) --}}
    <div class="modal fade modalHeadDecor" id="insurance" tabindex="-1" aria-hidden="true" data-bs-focus="false">
        <div class="modal-dialog modal-dialog-centered modal-xl" role="document" id="view">
            
        </div>
    </div>

    <div class="modal fade modalHeadDecor" id="editAssetModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
            <div class="modal-content rounded-0">
                <div class="modal-header rounded-0">
                    <span class="modal-title">
                        <span class="h5" style="color: white;">&nbsp;แก้ไขข้อมูลทรัพย์สิน&nbsp;</span>
                    </span>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="col-md-12" style="padding-right: unset !important;">
                    <div class="card shadow-none bg-transparent mb-3">
                        <div class="modal-body px-5">
                
                            <form method="POST" enctype="multipart/form-data" id="formAssetModal">
                                
                            </form>
            <!-- ชื่อทรัพย์สิน + โทรทัศน์ -->

                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 justify-content-end">
                    {{-- <button type="button" class="btn btn-light" data-bs-dismiss="modal">ปิด</button>
                    <button type="submit" class="btn btn-info text-white">บันทึก</button> --}}
                </div>
            </div>
        </div>
    </div>

{{-- ชำระค่าประกันห้อง และ ค่าห้องแรกเข้า 
---------------------------- --}}
    <div class="modal fade modalHeadDecor" id="deposit" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
            <div class="modal-content rounded-0">
                <div class="modal-header rounded-0">
                    <span class="modal-title">
                        <span class="h5" style="color: white;">&nbsp;ชำระค่าประกัน&nbsp;</span>
                    </span>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="col-md-12" style="padding-right: unset !important;">
                    <div class="card shadow-none bg-transparent mb-3">
                        <div class="card-body">
                            {{-- <form id="deposit_form">
                                จ่ายค่าประกันห้อง แสดง ตรงนี้
                            </form> --}}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
{{-- ----------------------
    ชำระค่าประกันห้อง และ ค่าห้องแรกเข้า --}}

{{-- ชำระค่าจองห้อง 
-------------------}}
    <div class="modal fade modalHeadDecor" id="reservation" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
            <div class="modal-content rounded-0">
                <div class="modal-header rounded-0">
                    <span class="modal-title">
                        <span class="h5" style="color: white;">&nbsp;ชำระค่าจองห้อง&nbsp;</span>
                    </span>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="col-md-12" style="padding-right: unset !important;">
                    <div class="card shadow-none bg-transparent mb-3">
                        <div class="card-body">
                            <form id="reservation_form">
                                {{-- จ่ายค่าจองห้อง แสดง ตรงนี้ --}}
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
{{-- --------
    ชำระค่าจองห้อง --}}

    <div class="modal fade" id="imageModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-body p-3">
                    <img id="previewImage" src="" class="img-fluid w-100" alt="Preview">
                </div>
                <div class="modal-footer rounded-0 justify-content-center">
                    <button type="button" class="btn btn-label-secondary text-black" data-bs-dismiss="modal">ปิด</button>
                </div>
            </div>
        </div>
    </div>
    <div class="modal fade modalHeadDecor" id="move-out-upload" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
            <div class="modal-content rounded-0">
                <div class="modal-header rounded-0">
                    <h5 class="modal-title">อัพโหลดหลักฐาน</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="asset_upload_image_move_out" method="POST" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="id" id="room_has_asset_id">
                    <div class="modal-body px-5">
                        <div class="row mt-1">
                            <label for="image" class="col-sm-12 col-form-label text-black">
                            <strong>อัพโหลดรูปภาพก่อนย้ายออก</strong>
                            <input class="form-control mt-1" type="file" id="image_move_out" name="image_move_out" accept="image/*" onchange="previewImageMoveOutImage(event)">
                            </label>
                        </div>

                        <div class="row mt-2">
                            <div class="col-sm-12">
                            <img id="image_move_out_preview" alt="Preview" style="display: none;" class="img-thumbnail">
                            </div>
                        </div>
                        
                        <script>
                            function previewImageMoveOutImage(event) {
                                const input = event.target;
                                const preview = document.getElementById('image_move_out_preview');
                            
                                if (input.files && input.files[0]) {
                                    const reader = new FileReader();
                            
                                    reader.onload = function(e) {
                                    preview.src = e.target.result;
                                    preview.style.display = 'block';
                                    };
                            
                                    reader.readAsDataURL(input.files[0]);
                                } else {
                                    preview.src = '#';
                                    preview.style.display = 'none';
                                }
                            }
                        </script>
                    </div>
                    <div class="modal-footer rounded-0 justify-content-center">
                        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">ปิด</button>
                        <button type="submit" class="btn btn-main">อัพโหลด</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<div class="modal fade modalHeadDecor" id="addRenter" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content rounded-0">
            <div class="modal-header rounded-0">
                <h5 class="modal-title" id="exampleModalLabel1">เพิ่มผู้เช่าห้อง</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="form_renterAddRenter">
                @csrf
            <div class="modal-body" id="bodyAddRenter">
                {{-- Form เพิ่มผู้เช่าห้อง อยู่ตรงนี้ นะจ๊ะ --}}
            </div>
            <div class="modal-footer rounded-0 justify-content-center">
                <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">ปิด</button>
                <button type="submit" class="btn btn-main">บันทึก</button>
            </div>
            </form>
        </div>
    </div>
</div>
    <div class="modal fade modalHeadDecor" id="move-out-edit-meter" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
            <div class="modal-content rounded-0" id="view-edit-meter">
                <div class="modal-header rounded-0">
                    <h5 class="modal-title">เพิ่มค่าน้ำ-ค่าไฟ</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="asset_upload_image_move_out" method="POST" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="id" id="room_has_asset_id">
                    <div class="modal-body px-5">
                        <table class="table table-detail table-bordered" id="edit-meter-table">
                            <thead>
                                <tr align="center">
                                    <th width="30%">รายการ</th>
                                    <th>หน่วยก่อนหน้า</th>
                                    <th>หน่วยล่าสุด</th>
                                    <th width="25%">หน่วยที่ใช้</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr align="center" style="background: #ecfcff;">
                                    <td>มิเตอร์น้ำ</td>
                                    <td>
                                        <input type="number" class="form-control water-old" oninput="calculateUsed(this)" readonly/>
                                    </td>
                                    <td>
                                        <input type="number" class="form-control water-new" oninput="calculateUsed(this)" />
                                    </td>
                                    <td>
                                        <input type="number" class="form-control water-used" readonly />
                                    </td>
                                </tr>
                                <tr align="center" style="background: #ffeeec;">
                                    <td>มิเตอร์ไฟ</td>
                                    <td>
                                        <input type="number" class="form-control electric-old" oninput="calculateUsed(this)" readonly/>
                                    </td>
                                    <td>
                                        <input type="number" class="form-control electric-new" oninput="calculateUsed(this)" />
                                    </td>
                                    <td>
                                        <input type="number" class="form-control electric-used" readonly />
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="modal-footer rounded-0 justify-content-center">
                        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">ปิด</button>
                        <button type="button" class="btn btn-main" onclick="addWaterElectric()">คำนวณ</button>
                    </div>
                </form>
            </div>
        </div>
    </div>


    <!--add service  Modal -->
    <div class="modal fade modalHeadDecor" id="addserviceModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
            <div class="modal-content rounded-0">
                <div class="modal-header rounded-0">
                    <h5 class="modal-title" id="exampleModalLabel1">&nbsp;เพิ่มการแจ้ง ห้อง <span class="notificate-name-text"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="insert_notificate" enctype="multipart/form-data">		
                    @csrf
                    <div class="modal-body">
                        <div class="row g-3 p-4">
                            @include('partials.notificate-type-radios')
                            <input type="hidden" name="ref_room_id" id="notificate-id">
                            <div class="col-sm-4">
                                <label for="" class="form-label">เลือกห้อง</label>
                                <input type="text" name="name" class="form-control notificate-name" readonly>
                            </div>
                            @include('partials.notificate-equipment-fields') {{-- แสดงเฉพาะแจ้งซ่อมแซม --}}

                            {{-- แสดงเฉพาะเมื่อเลือก "แจ้งย้ายออก" (type=3) - ไม่บังคับกรอก --}}
                            <div class="col-sm-4" id="move_out_date_wrap" style="display:none;">
                                <label for="" class="form-label">วันที่ต้องการแจ้งออก <span class="text-warning">(กรณีแจ้งย้ายออก)</span></label>
                                <input name="move_out_date" type="date" class="form-control">
                            </div>

                            <div class="col-sm-12">
                                <label for="" class="form-label">เรื่องที่แจ้ง</label>
                                <input name="title" class="form-control">
                            </div>

                            <div class="col-sm-12">
                                <label for="" class="form-label">รายละเอียด (ธุรการ)</label>
                                <textarea name="detail" class="form-control" placeholder="อาการ / ปัญหาที่ได้รับแจ้ง"></textarea>
                            </div>

                            <div class="col-sm-10 mt-3">
                                <label for="image_notificate">แนบรูปภาพ</label>
                                <input type="file" class="form-control mb-2" id="image_notificate" name="image_notificate" accept="image/*" onchange="previewImageNotificate(event)">
                                <div class="preview-container">
                                    <img id="preview_image_notificate" src="" alt="Preview 1" style="display: none; width:30%">
                                </div>
                                <script>
                                    function previewImageNotificate(event) {
                                        const input = event.target;
                                        const preview = document.getElementById('preview_image_notificate');

                                        if (input.files && input.files[0]) {
                                            const reader = new FileReader();
                                            reader.onload = function(e) {
                                                preview.src = e.target.result;
                                                preview.style.display = 'block';
                                            };
                                            reader.readAsDataURL(input.files[0]);
                                        } else {
                                            preview.src = '';
                                            preview.style.display = 'none';
                                        }
                                    }
                                </script>
                            </div>

                        </div>
                    </div>
                    <div class="modal-footer rounded-0 justify-content-center">
                        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">ปิด</button>
                        <button type="submit" class="btn btn-main">บันทึก</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!--add service  Modal --> {{-- รายละเอียด การแจ้ง --}}
    <div class="modal fade modalHeadDecor" id="notiDetail" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
            <div class="modal-content rounded-0" id="viewNotificate">
            </div>
        </div>
    </div>
</div>


<div class="modal fade modalHeadDecor" id="todayCheckInModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl" role="document">
        <div class="modal-content rounded-0">
            <div class="modal-header rounded-0">
                <h5 class="modal-title" id="exampleModalLabel1">&nbsp;Check-in วันนี้ <span class="notificate-name-text"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="table_today_check_in">

            </div>
        </div>
    </div>
</div>


<div class="modal fade modalHeadDecor" id="expiresModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl" role="document">
        <div class="modal-content rounded-0">
            <div class="modal-header rounded-0">
                <h5 class="modal-title" id="exampleModalLabel1">&nbsp;ห้องใกล้หมดสัญญา <span class="notificate-name-text"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="table_expires">

            </div>
        </div>
    </div>
</div>

<style>
    .floating-btn-extended {
        position: fixed;
        right: 25px;
        border-radius: 50px;
        padding: 12px 20px;
        z-index: 999;
    }

    /* ปุ่มแรก */
    .btn-checkin {
        bottom: 80px; /* ขยับขึ้น */
    }

    /* ปุ่มที่สอง */
    .btn-expires {
        bottom: 25px;
    }
</style>
{{-- <iframe id="pdfFrame" src="/pdf/receipt_all/32" style="width:100%;height:700px;border:none"></iframe> --}}
<iframe id="print-iframe" style="display: none;"></iframe>
    {{-- ///////////////////////////////////////////////////////////// --}}
    {{-- @include('room/add-renter') --}}
    {{-- ///////////////////////////////////////////////////////////// --}}


    <!-- / Layout wrapper -->
    @include('layout/inc_js')
    <script>
        
        function get_today_check_in(){
            // alert(page);
            $.ajax({
                type: "GET",
                url: 'room/get-today-check-in',
                data: searchData,
                success: function(data) {
                    $("#table_today_check_in").html(data);
                }
            });
        }

        function get_expires(){
            // alert(page);
            $.ajax({
                type: "GET",
                url: 'room/get-expires',
                data: searchData,
                success: function(data) {
                    $("#table_expires").html(data);
                }
            });
        }

        function addserviceModal(id, name){
            $('#notificate-id').val(id);
            $('.notificate-name').val(name);
            $('.notificate-name-text').html(name);
            // เปิด modal ใหม่ เริ่มที่หมวด "แจ้งซ่อมแซม" และซ่อนช่องวันที่แจ้งออก
            $('#notiType1').prop('checked', true);
            toggleNotificateMoveOutDate();
            if (window.syncNotiEquipment) { window.syncNotiEquipment($('#addserviceModal')); }
        }

        // ช่อง "วันที่ต้องการแจ้งออก" แสดงเฉพาะเมื่อเลือก "แจ้งย้ายออก" (type=3) และไม่บังคับกรอก
        function toggleNotificateMoveOutDate(){
            if($('input[name="type"]:checked').val() == '3'){
                $('#move_out_date_wrap').show();
            }else{
                $("#move_out_date_wrap").hide();
                // ล้างทั้งช่องที่แสดง (dd/mm/yyyy) และ hidden ที่ถือค่า yyyy-mm-dd ของปฏิทินกลาง
                $("#move_out_date_wrap").find("input").val("");
            }
        }
        $(document).on('change', 'input[name="type"]', toggleNotificateMoveOutDate);

        $('#insert_notificate').on('submit', function(event) {
            event.preventDefault(); // ป้องกันการส่งฟอร์มปกติ
            if(!this.checkValidity()) {
                // ถ้าฟอร์มไม่ถูกต้อง
                this.reportValidity();
                return console.log('ฟอร์มไม่ถูกต้อง');
            }
            // return alert(123);
            Swal.fire({
                title: 'ยืนยันการดำเนินการ?',
                text: 'คุณต้องการเพิ่มการแจ้งหรือไม่?',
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
                    
                    let form = document.getElementById('insert_notificate');
                    let formData = new FormData(form);
                    formData.append('_token', '{{ csrf_token() }}'); // สำหรับ Laravel CSRF

                    $.ajax({
                        url: '/notificate', // เปลี่ยน URL เป็นจุดหมายที่ต้องการ
                        type: 'POST',
                        data: formData,
                        contentType: false, // ต้องมีเพื่อให้ส่ง multipart/form-data ได้
                        processData: false,
                        success: function(response) {
                            if(response == true){
                                $('#insert_notificate')[0].reset();
                                // Swal.fire('เพิ่มการแจ้งเรียบร้อยแล้ว', '', 'success');
                                // $('#addserviceModal').modal('hide');
                                    location.reload();
                                // loadData(page);
                            }
                        },
                        error: function(error) {
                            // 422 จาก store (สต็อกไม่พอ/ไม่ระบุจำนวน) ส่ง message มา
                            Swal.fire('เกิดข้อผิดพลาด', (error.responseJSON && error.responseJSON.message) || '', 'error');
                            console.error('เกิดข้อผิดพลาด:', error);
                        }
                    });
                } else if (result.isDismissed) {
                    // Swal.fire('ยกเลิกการดำเนินการ', '', 'info');
                }
            });
        });

        let tomProvince = null;
        let tomDistrict = null;
        let tomSubdistrict = null;

        let tomProvince2 = null;
        let tomDistrict2 = null;
        let tomSubdistrict2 = null;

        var page = "{{$page_url}}/datatable";
        var searchData = {};
        loadData(page);

        // ดึงข้อมูลผังห้อง + การ์ดสรุป อัตโนมัติทุก 10 วินาที
        setInterval(function(){
            // โหลดเบื้องหลัง → ไม่แสดงตัวบอก "กำลังโหลดข้อมูล..." (layout/inc_js) ไม่งั้นกระพริบทุก 10 วิ
            window.ajaxLoadingSilent = true;
            try {
                loadData(page);
                summary();
            } finally {
                window.ajaxLoadingSilent = false;
            }
        }, 10000);

        var ch = "pills-home";
        function ch_div(id_ch){
            ch = id_ch;
        }
        function openDe(rent_bill_id, contract_id){
            $.ajax({
                type: "GET",
                url: "{{$page_url}}/get-deposit",
                data:{
                    rent_bill_id: rent_bill_id,
                    contract_id: contract_id
                },
                success: function(data) {
                    $("#deposit_form").html(data);
                    var myModal = new bootstrap.Modal(document.getElementById('deposit'));
                        myModal.show();
                }
            });
            // var myModal = new bootstrap.Modal(document.getElementById('deposit'));
            //     myModal.show();
        }
// function แสดงรูป ทรัพย์สิน ในย้ายออก
        function showImage(src) {
            document.getElementById('previewImage').src = src;

            // ดึง modal instance
            const imageModal = new bootstrap.Modal(document.getElementById('imageModal'));
            imageModal.show();
        }

        function showUploadImage(id) {
            document.getElementById("asset_upload_image_move_out").reset();
            document.getElementById('image_move_out_preview').style.display = 'none';

            document.getElementById('room_has_asset_id').value = id;
            // ดึง modal instance

            const imageModal = new bootstrap.Modal(document.getElementById('move-out-upload'));
            imageModal.show();
        }
        function addRenter(room_id, renter_id = null) {
            
            const imageModal = new bootstrap.Modal(document.getElementById('addRenter'));
            imageModal.show();

            $.ajax({
                type: "GET",
                url: "{{$page_url}}/get-form-add-renter/"+room_id+"/"+renter_id,
                success: function(data) {
                    $("#bodyAddRenter").html(data);

                    // header ของ modal: แก้ไข/เพิ่ม + ชื่อห้อง (#renter_edit จะมีเฉพาะโหมดแก้ไข)
                    var roomName = $('#add_renter_room_name').val() || '';
                    var isEdit   = $('#renter_edit').length > 0;
                    $('#addRenter .modal-title').text(
                        (isEdit ? 'แก้ไขผู้เช่าห้อง ' : 'เพิ่มผู้เช่าห้อง ') + roomName
                    );

                    tomProvince2 = new TomSelect("#select2BasicAddRenter", {
                                    create: false,
                                    maxItems: 1,
                                    allowEmptyOption: false,
                                    sortField: { field: "text", direction: "asc" }
                                });

                    tomDistrict2 = new TomSelect("#select2DistrictAddRenter", {
                                    create: false,
                                    maxItems: 1,
                                    allowEmptyOption: false,
                                    sortField: { field: "text", direction: "asc" }
                                });

                    tomSubdistrict2 = new TomSelect("#select2SubdistrictAddRenter", {
                                    create: false,
                                    maxItems: 1,
                                    allowEmptyOption: false,
                                    sortField: { field: "text", direction: "asc" }
                                });
                }
            });
        }
        function deleteReserve(room_id, renter_id = null) 
        {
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
                        url: "{{$page_url}}/delete-reserve/"+room_id+"/"+renter_id, // เปลี่ยน URL เป็นจุดหมายที่ต้องการ
                        type: 'POST',
                        data: {
                            _token : "{{ csrf_token() }}"
                        },
                        success: function(response) {
                            if(response.message == null){
                                
                                var modalEl = document.getElementById('insurance');
                                var modalInstance = bootstrap.Modal.getInstance(modalEl); // <-- ดึง instance ที่เปิดอยู่
                                if (modalInstance) {
                                    modalInstance.hide(); // <-- ซ่อน modal ที่เปิดอยู่จริง
                                }
                                loadData(page);
                                summary();
                                // Swal.fire('เพิ่มการจองเรียบร้อยแล้ว', '', 'success');
                                
                                Swal.fire('ยกเลิกการจองเรียบร้อยแล้ว', '', 'success').then((result) => {
                                    // location.reload();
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

        function openReservation(rent_bill_id){ // show form ชำระค่าจอง
            $.ajax({
                type: "GET",
                url: "{{$page_url}}/get-reservation",
                data:{
                    rent_bill_id: rent_bill_id
                },
                success: function(data) {
                    $("#reservation_form").html(data);
                    var myModal = new bootstrap.Modal(document.getElementById('reservation'));
                        myModal.show();
                }
            });
            // var myModal = new bootstrap.Modal(document.getElementById('reservation'));
            //     myModal.show();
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
        // function exportExcel(){
            
        // }
        var view_id = 0;
        // activeTab (optional) = selector ของ tab-pane ที่ต้องการให้เปิดหลังโหลดเสร็จ เช่น '#navs-pills-top-edit' (แท็บผู้เช่า)
        function view(id, activeTab = null){
            document.getElementById('loadingOverlay').style.display = 'flex';
            view_id = id;
            $.ajax({
                type: "GET",
                url: "{{$page_url}}/"+id,
                success: function(data) {
                    // ไม่ซ่อน overlay ตรงนี้ — รอให้สัญญาเช่า (get_contract/edit_contract ใน view.blade.php) โหลดเสร็จก่อน
                    $("#view").html(data);

                    // เปิดแท็บที่ระบุ (เช่น หลังบันทึกผู้เช่า → เปิดแท็บ "ผู้เช่า")
                    if (activeTab) {
                        var tabBtn = document.querySelector('#view [data-bs-target="' + activeTab + '"]');
                        if (tabBtn && window.bootstrap && window.bootstrap.Tab) {
                            window.bootstrap.Tab.getOrCreateInstance(tabBtn).show();
                        }
                    }
                    setTimeout(() => {            
                        document.querySelector('#select2RenterContract2') &&
                            new TomSelect('#select2RenterContract2', {
                                create: false,
                                maxItems: 1,
                                allowEmptyOption: true,
                                sortField: { field: "text", direction: "asc" }
                            });
                        // #change_room (ย้ายห้อง) ใช้ select2 — init ใน room/view.blade.php
                    }, 100);
                    $('#select2month').select2({
                        placeholder: 'เลือกเดือน',
                        allowClear: true,
                        dropdownParent: $('#insurance'), // 💥 สำคัญมาก ถ้าอยู่ใน modal
                        width: '100%',
                        templateResult: window.formatBillMonth,    // "(ค้างชำระ)" สีแดง — นิยามใน room/view.blade.php
                        templateSelection: window.formatBillMonth
                    }); // ปัญหาเลื่อน modal ไม่ได้ตอนเปิด dropdown แก้รวมไว้ที่ layout/inc_js
                },
                error: function(error) {
                    document.getElementById('loadingOverlay').style.display = 'none';
                    Swal.fire('เกิดข้อผิดพลาด', '', 'error');
                    console.error('เกิดข้อผิดพลาด:', error);
                }
            });
        }

        // เปิด modal รายละเอียดห้อง แล้วไปที่แท็บ "การแจ้ง" โดยตรง (กดจาก icon ประแจในผังห้อง)
        function openRoomNotificate(id){
            var modalEl = document.getElementById('insurance');
            if (modalEl && window.bootstrap && window.bootstrap.Modal) {
                window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
            }
            view(id, '#navs-pills-top-Notificate');
        }

        // เปิด modal รายละเอียดห้อง แล้วไปที่แท็บ "สัญญาเช่า" โดยตรง (กดจากรายการห้องใกล้หมดสัญญา)
        // ต้องรอ popup รายการปิดสนิทก่อนค่อยเปิดอันใหม่ ไม่งั้น bootstrap คืนค่า scroll ของ body ผิด (หน้าเลื่อนไม่ได้)
        function openRoomContract(id){
            var expiresEl = document.getElementById('expiresModal');
            var openView = function(){
                var modalEl = document.getElementById('insurance');
                if (modalEl && window.bootstrap && window.bootstrap.Modal) {
                    window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
                }
                view(id, '#navs-pills-top-contract');
            };
            if (expiresEl && expiresEl.classList.contains('show') && window.bootstrap && window.bootstrap.Modal) {
                expiresEl.addEventListener('hidden.bs.modal', openView, { once: true });
                window.bootstrap.Modal.getOrCreateInstance(expiresEl).hide();
            } else {
                openView();
            }
        }

        function reserve(){
            document.getElementById('loadingOverlay').style.display = 'flex';
            $.ajax({
                type: "GET",
                url: "{{$page_url}}/reserve",
                success: function(data) {
                    $("#reserve").html(data);
                    document.getElementById('loadingOverlay').style.display = 'none';
                    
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
                    
                },
                error: function(error) {
                    document.getElementById('loadingOverlay').style.display = 'none';
                    Swal.fire('เกิดข้อผิดพลาด', '', 'error');
                    console.error('เกิดข้อผิดพลาด:', error);
                }
            });
        }

        function reserveOneRoom(id, name){
            document.getElementById('loadingOverlay').style.display = 'flex';
            $("#room_name_reserve").html(name);
            $("#id_reserve_one").val(id);
            $.ajax({
                type: "GET",
                url: "{{$page_url}}/reserve",
                data:{
                    room_id: id
                },
                success: function(data) {
                    $("#reserveOneRoom").html(data);

                    document.getElementById('loadingOverlay').style.display = 'none';
                    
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
                    
                    $.ajax({
                        url: '/room/selected', // เปลี่ยน URL เป็นจุดหมายที่ต้องการ
                        type: 'get',
                        data: { rooms: [id] },
                        success: function(response) {
                                document.getElementById('loadingOverlay').style.display = 'none';
                                $("#room-selected1").html(response);
                                
                                $('.datepicker').datepicker({
                                    format: 'dd/mm/yyyy', // กำหนดรูปแบบวันที่
                                    autoclose: true,      // ปิด datepicker เมื่อเลือกวันที่
                                    todayHighlight: true  // ไฮไลต์วันที่ปัจจุบัน
                                });
                                // $('.datepicker').datepicker({
                                //     format: 'dd/mm/yyyy', // กำหนดรูปแบบวันที่
                                //     autoclose: true,      // ปิด datepicker เมื่อเลือกวันที่
                                //     todayHighlight: true  // ไฮไลต์วันที่ปัจจุบัน
                                // });
                                createNewRoomInputs()
                        },
                        error: function(error) {
                            document.getElementById('loadingOverlay').style.display = 'none';
                            Swal.fire('เกิดข้อผิดพลาด', '', 'error');
                            console.error('เกิดข้อผิดพลาด:', error);
                        }
                    });
                    
                },
                error: function(error) {
                    document.getElementById('loadingOverlay').style.display = 'none';
                    Swal.fire('เกิดข้อผิดพลาด', '', 'error');
                    console.error('เกิดข้อผิดพลาด:', error);
                }
            });
        }
        
        function roomRentalContract(){
            document.getElementById('loadingOverlay').style.display = 'flex';
            $.ajax({
                type: "GET",
                url: "{{$page_url}}/form-room-rental-contract",
                success: function(data) {
                    $("#formRoomRentalContract").html(data);
                    document.getElementById('loadingOverlay').style.display = 'none';
                    $('#submit_insert_contract').prop('disabled', true);
                    
                    $('#select2Renter').select2({
                        placeholder: 'เลือกข้อมูลจากผู้เช่า',
                        allowClear: true,
                        dropdownParent: $('#roomRentalContract'), // 💥 สำคัญมาก ถ้าอยู่ใน modal
                        width: '100%'
                    });

                },
                error: function(error) {
                    document.getElementById('loadingOverlay').style.display = 'none';
                    Swal.fire('เกิดข้อผิดพลาด', '', 'error');
                    console.error('เกิดข้อผิดพลาด:', error);
                }
            });
        }
        
        function getDetailAsset(room_id, asset_id){
            $.ajax({
                type: "GET",
                url: "{{$page_url}}/asset/"+room_id+"/"+asset_id,
                success: function(data) {
                    $("#formAssetModal").html(data);
                    var myModal = new bootstrap.Modal(document.getElementById('editAssetModal'));
                        myModal.show();
                    // $('#select2District').select2('destroy');
                }
            });
        }
        function get_room_rental_contract(id){
            
            if(id == 'no'){
                $("#room-rental-contract").html('');
                $('#submit_insert_contract').prop('disabled', true);
                return false;
            }

            $.ajax({
                type: "GET",
                url: "{{ $page_url }}/get-room-rental-contract/"+id,
                success: function(data) {
                    $("#room-rental-contract").html(data);
                $('#submit_insert_contract').prop('disabled', false);
                }
            });
        }
        function get_room_rental_move_out(id){
            $.ajax({
                type: "GET",
                url: "{{ $page_url }}/get-room-rental-move-out/"+id,
                success: function(data) {
                    $("#renter_name").val([data.renter.prefix, data.renter.name, data.renter.surname].filter(Boolean).join(' ')) // ไม่มีคำนำหน้า → ไม่ขึ้น "null"
                    $("#renter_address").val(data.renter_address)
                    $("#renter_phone").val(data.renter.phone)
                    $("#renter_id_card_number").val(data.renter.id_card_number)
                }
            });
        }
        
        // คืนค่าสถานะ checkbox "แสดงชื่อผู้เช่า" จาก localStorage (เรียกซ้ำได้ทุกครั้งที่โหลดตารางใหม่)
        function applyTenantVisibility() {
            var isChecked = localStorage.getItem('showTenant') === 'true';
            $('#toggleTenant').prop('checked', isChecked);
            $('.current-tenant').toggle(isChecked);
        }

        $('#toggleTenant').on('change', function() {
            localStorage.setItem('showTenant', this.checked);
            $('.current-tenant').toggle(this.checked);
        });

        applyTenantVisibility();

        // $(document).ready(function() {
        // });
        // ===== filter สถานะห้อง — จำค่าที่เลือกไว้ในเครื่อง (localStorage) ใช้ต่อทุกครั้งที่โหลด/รีเฟรชอัตโนมัติ =====
        function roomStatusFilterValues() {
            // loadData ครั้งแรกถูกเรียกก่อนสคริปต์ส่วนนี้คืนค่า checkbox → อ่านจาก localStorage ตรง ๆ
            if (!window.roomStatusFilterRestored) {
                try { return JSON.parse(localStorage.getItem('roomStatusFilter') || '[]'); } catch (e) { return []; }
            }
            return $('.js-room-status-filter:checked').map(function () { return this.value; }).get();
        }
        function roomStatusFilterLabel() {
            var $checked = $('.js-room-status-filter:checked');
            var text = 'สถานะห้อง: ทั้งหมด';
            if ($checked.length === 1) text = $checked.next('label').text();
            else if ($checked.length > 1) text = 'สถานะห้อง: ' + $checked.length + ' สถานะ';
            $('#roomStatusFilterLabel').text(text);
            $('#roomStatusFilterBtn').toggleClass('btn-outline-secondary', $checked.length === 0)
                                      .toggleClass('btn-outline-primary', $checked.length > 0);
        }
        (function restoreRoomStatusFilter() {
            var saved = [];
            try { saved = JSON.parse(localStorage.getItem('roomStatusFilter') || '[]'); } catch (e) {}
            $('.js-room-status-filter').each(function () { this.checked = saved.indexOf(this.value) !== -1; });
            window.roomStatusFilterRestored = true;
            roomStatusFilterLabel();
        })();
        function roomStatusFilterChanged() {
            try { localStorage.setItem('roomStatusFilter', JSON.stringify(roomStatusFilterValues())); } catch (e) {}
            roomStatusFilterLabel();
            loadData(page);
        }
        $(document).on('change', '.js-room-status-filter', roomStatusFilterChanged);
        $('#roomStatusFilterAll').on('click', function () {
            $('.js-room-status-filter').prop('checked', false);
            roomStatusFilterChanged();
        });

        // ดาวน์โหลด Excel ตามตัวกรองเดียวกับผังห้อง (ค้นหา / ตึก / ชั้น / สถานะห้อง)
        function exportRoomExcel() {
            var params = {};
            $('.p_search').each(function() {
                var name = $(this).attr('name');
                if (!name || name === 'limit') return;
                params[name] = $(this).val() == null ? '' : $(this).val();
            });
            params['statuses'] = roomStatusFilterValues();
            window.open('{{$page_url}}/export/excel?' + $.param(params), '_blank');
        }
        function loadData(pages){

            $('.p_search').each(function() {
                var inputName = $(this).attr('name'); // ดึงชื่อ attribute 'name' ของ input
                var inputValue = $(this).val(); // ดึงค่า value ของ input

                searchData[inputName] = inputValue; // เก็บข้อมูลลงในออบเจ็กต์ searchData
            });
            searchData['statuses'] = roomStatusFilterValues(); // filter สถานะห้อง (ว่าง = ทุกห้อง)

            // alert(page);
            page = pages;
            $.ajax({
                type: "GET",
                url: pages,
                data: searchData,
                success: function(data) {
                    $("#pills-tabContent").html(data);
                    $('#'+ch).addClass('active');
                    applyTenantVisibility();
                    // $("#table-data").html(data);
                }
            });
            // alert(page);
        }
        function summary(){
            // alert(page);
            $.ajax({
                type: "GET",
                url: 'room/summary',
                success: function(data) {
                    // $("#pills-tabContent").html(data);
                    $('#all_booking_room').html(data.all_booking_room);
                    $('#vacant_room').html(data.vacant_room);
                    // $('#').html(data.);
                    $('#percent').html(data.percent);
                    // ห้อง Check-in วันนี้ + ห้องใกล้หมดสัญญา
                    $('#today_check_in_count').html(data.today_check_in);
                    $('#expires_count_text').html(data.expires_count);

                    // $("#table-data").html(data);
                }
            });
            // alert(page);
        }
        $('#select2District').select2();
        $('#select2District99').select2();
        $('#select2Subdistrict').select2();
        
        $('#insert_renter').on('submit', function(event) {  // อันนี้คือ เพิ่มการจอง
            event.preventDefault(); // ป้องกันการส่งฟอร์มปกติ
            if(!this.checkValidity()) {
                // ถ้าฟอร์มไม่ถูกต้อง
                this.reportValidity();
                return console.log('ฟอร์มไม่ถูกต้อง');
                
            }
            
            const selectChannel = document.querySelector('input[name="select_channel"]:checked').value;

            if ($(".date_data").length == 0) { 
                // ไม่พบ input
                return Swal.fire('! โปรดเลือกห้องเช่า', '', 'warning');
            }
            // return alert(123);
            Swal.fire({
                title: 'ยืนยันการดำเนินการ?',
                text: 'คุณต้องการเพิ่ม การจอง หรือไม่?',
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
                        url: '/room', // เปลี่ยน URL เป็นจุดหมายที่ต้องการ
                        type: 'POST',
                        data: $(this).serialize(),
                        success: function(response) {
                            if(response.message == null){
                                
                                var modalEl = document.getElementById('insertRenter');
                                var modalInstance = bootstrap.Modal.getInstance(modalEl); // <-- ดึง instance ที่เปิดอยู่
                                if (modalInstance) {
                                    modalInstance.hide(); // <-- ซ่อน modal ที่เปิดอยู่จริง
                                }
                                // $('#insertRenter').modal('hide');
                                $('#roomRentalReservation').modal('show');
                                get_room_rental_reservation(response);
                                $('#insert_renter')[0].reset();
                                loadData(page);
                                summary();
                                // Swal.fire('เพิ่มการจองเรียบร้อยแล้ว', '', 'success');
                                
                                Swal.fire('เพิ่มการจองเรียบร้อยแล้ว', '', 'success').then((result) => {
                                    // location.reload();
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
        });
        
        $('#reserve_one_room').on('submit', function(event) {  // อันนี้คือ เพิ่มการจอง
            event.preventDefault(); // ป้องกันการส่งฟอร์มปกติ
            if(!this.checkValidity()) {
                // ถ้าฟอร์มไม่ถูกต้อง
                this.reportValidity();
                return console.log('ฟอร์มไม่ถูกต้อง');
                
            }
            
            const selectChannel = document.querySelector('input[name="select_channel"]:checked').value;

            if ($(".date_data").length == 0) { 
                // ไม่พบ input
                return Swal.fire('! โปรดเลือกห้องเช่า', '', 'warning');
            }
            // return alert(123);
            Swal.fire({
                title: 'ยืนยันการดำเนินการ?',
                text: 'คุณต้องการเพิ่ม การจอง หรือไม่?',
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
                        url: '/room', // เปลี่ยน URL เป็นจุดหมายที่ต้องการ
                        type: 'POST',
                        data: $(this).serialize(),
                        success: function(response) {
                            if(response.message == null){
                                
                                var modalEl = document.getElementById('reserveOneRoomModal');
                                var modalInstance = bootstrap.Modal.getInstance(modalEl); // <-- ดึง instance ที่เปิดอยู่
                                if (modalInstance) {
                                    modalInstance.hide(); // <-- ซ่อน modal ที่เปิดอยู่จริง
                                }
                                // $('#insertRenter').modal('hide');
                                $('#roomRentalReservation').modal('show');
                                get_room_rental_reservation(response);
                                $('#reserve_one_room')[0].reset();
                                loadData(page);
                                summary();
                                // Swal.fire('เพิ่มการจองเรียบร้อยแล้ว', '', 'success');
                                
                                Swal.fire('เพิ่มการจองเรียบร้อยแล้ว', '', 'success').then((result) => {
                                    // location.reload();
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
        });
        //  เพิ่ม หรือ แก้ไข ผู้เช่า
        $('#form_renterAddRenter').on('submit', function(event) {
            event.preventDefault(); // ป้องกันการส่งฟอร์มปกติ
            if(!this.checkValidity()) {
                // ถ้าฟอร์มไม่ถูกต้อง
                this.reportValidity();
                return console.log('ฟอร์มไม่ถูกต้อง');
            }
            var title = 'เพิ่ม';
            if($('#renter_edit').val() != null){
                var title = 'แก้ไข';
            }
            // return alert(123);
            Swal.fire({
                title: 'ยืนยันการดำเนินการ?',
                text: 'คุณต้องการ'+title+' ผู้เช่า หรือไม่?',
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
                        url: '/room/insert-or-update-renter', // เปลี่ยน URL เป็นจุดหมายที่ต้องการ
                        type: 'POST',
                        data: new FormData(document.getElementById('form_renterAddRenter')), // FormData เพื่อแนบรูปบัตรประชาชนได้
                        processData: false,
                        contentType: false,
                        success: function(response) {
                            if(response == true){
                                var modalAR = document.getElementById('addRenter');
                                var modalFormRenter = bootstrap.Modal.getInstance(modalAR); // <-- ดึง instance ที่เปิดอยู่
                                if (modalFormRenter) {
                                    modalFormRenter.hide(); // <-- ซ่อน modal ที่เปิดอยู่จริง
                                }
                                // $('#insertRenter').modal('hide');
                                $('#form_renterAddRenter')[0].reset();
                                view(view_id, '#navs-pills-top-edit'); // บันทึกเสร็จ → เปิดแท็บ "ผู้เช่า"
                                loadData(page);
                                summary();
                                Swal.fire(title+'ผู้เช่าเรียบร้อยแล้ว', '', 'success');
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
        
        function deleteRenter(room_id, renter_id){
                Swal.fire({
                    title: 'ยืนยันการดำเนินการ?',
                    text: 'คุณต้องการลบผู้เช่าหรือไม่?',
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
                            url: 'renter/'+renter_id+'/'+room_id, // เปลี่ยน URL เป็นจุดหมายที่ต้องการ
                            type: 'DELETE',
                            data: {
                                _token : "{{ csrf_token() }}"
                            },
                            success: function(response) {
                                if(response == true){
                                    loadData(page);
                                    view(view_id);
                                    Swal.fire('ลบผู้เช่าเรียบร้อยแล้ว', '', 'success');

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
        }

        // Show PDF ใบเสร็จ
        function printPdf(id) {
            $.ajax({
                url: '/pdf/receipt_all/'+id,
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
                error: function(xhr) {
                    alert('เกิดข้อผิดพลาด');
                    console.error(xhr.responseText);
                }
            });
        }

        function printInvoicePdf(id) {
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
        // บันทึก ทำสัญญา
        $('#insert_contract').on('submit', function(event) {
            event.preventDefault(); // ป้องกันการส่งฟอร์มปกติ
            if(!this.checkValidity()) {
                // ถ้าฟอร์มไม่ถูกต้อง
                this.reportValidity();
                return console.log('ฟอร์มไม่ถูกต้อง');
            }
            // return alert(123);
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
                        url: '/room/insert_contract', // เปลี่ยน URL เป็นจุดหมายที่ต้องการ
                        type: 'POST',
                        data: $(this).serialize(),
                        success: function(response) {
                            if(response.success == true){
                                // $('#roomRentalContract').modal('hide');
                                $('#insert_contract')[0].reset();
                                loadData(page);
                                summary();
                                Swal.fire('เพิ่มสัญญาเรียบร้อยแล้ว', '', 'success').then((result) => {
                                    location.reload();
                                });
                                summary()

                                // $('#room-rental-contract').html('');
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

        $('#asset_upload_image_move_out').on('submit', function(event) {
            event.preventDefault(); // ป้องกันการส่งฟอร์มปกติ
            if (!this.checkValidity()) {
                this.reportValidity();
                return console.log('ฟอร์มไม่ถูกต้อง');
            }

            Swal.fire({
                title: 'ยืนยันการดำเนินการ?',
                text: 'คุณต้องการ อัพโหลดรูปก่อนย้ายออก หรือไม่?',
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
                    let form = document.getElementById('asset_upload_image_move_out');
                    let formData = new FormData(form);
                    formData.append('_token', '{{ csrf_token() }}'); // สำหรับ Laravel CSRF

                    $.ajax({
                        url: '{{$page_url}}/asset/asset-upload-image-move-out',
                        type: 'POST',
                        data: formData,
                        contentType: false, // ต้องมีเพื่อให้ส่ง multipart/form-data ได้
                        processData: false,
                        success: function(response) {
                            if (response.success == true) {
                                var modalEl = document.getElementById('move-out-upload');
                                var modalInstance = bootstrap.Modal.getInstance(modalEl); // <-- ดึง instance ที่เปิดอยู่
                                if (modalInstance) {
                                    modalInstance.hide(); // <-- ซ่อน modal ที่เปิดอยู่จริง
                                }

                                Swal.fire('อัพโหลดรูปก่อนย้ายออก เรียบร้อยแล้ว', '', 'success');
                                loadData(page);
                                summary()
                                var room_has_asset_id = $('#room_has_asset_id').val();
                                $('#id_image_move_out'+room_has_asset_id).html(response.button);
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

        $('#reservation_form').on('submit', function(event) {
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
                    let form = document.getElementById('reservation_form');
                    let formData = new FormData(form);
                    formData.append('_token', '{{ csrf_token() }}'); // สำหรับ Laravel CSRF

                    $.ajax({
                        url: '{{$page_url}}/receipt',
                        type: 'POST',
                        data: formData,
                        contentType: false, // ต้องมีเพื่อให้ส่ง multipart/form-data ได้
                        processData: false,
                        success: function(response) {
                            // if (response == true) {
                                var modalEl = document.getElementById('reservation');
                                var modalInstance = bootstrap.Modal.getInstance(modalEl); // <-- ดึง instance ที่เปิดอยู่
                                if (modalInstance) {
                                    modalInstance.hide(); // <-- ซ่อน modal ที่เปิดอยู่จริง
                                }
                                Swal.fire('ชำระเงิน ค่าจองห้อง เรียบร้อยแล้ว', '', 'success').then((result) => {
                                    printPdf(response)
                                    // location.reload();
                                });
                                loadData(page);
                                summary()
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
                }
            });
        });
        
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
                    let form = document.getElementById('reservation_form_all'); // enctype="multipart/form-data"
                    let formData = new FormData(form);
                    formData.append('_token', '{{ csrf_token() }}'); // สำหรับ Laravel CSRF

                    $.ajax({
                        url: '{{$page_url}}/receipt/all',
                        type: 'POST',
                        data: formData,
                        contentType: false, // ต้องมีเพื่อให้ส่ง multipart/form-data ได้
                        processData: false,
                        success: function(response) {
                            if (response == true) {
                                var modalEl = document.getElementById('roomRentalReservation');
                                var modalInstance = bootstrap.Modal.getInstance(modalEl); // <-- ดึง instance ที่เปิดอยู่
                                if (modalInstance) {
                                    modalInstance.hide(); // <-- ซ่อน modal ที่เปิดอยู่จริง
                                }
                                Swal.fire('ชำระเงิน ค่าจองห้อง เรียบร้อยแล้ว', '', 'success').then((result) => {
                                    // location.reload();
                                });
                                loadData(page);
                                summary()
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
        
        // $('#payment_bill').on('submit', function(event) {
        //     event.preventDefault(); // ป้องกันการส่งฟอร์มปกติ
        //     if(!this.checkValidity()) {
        //         // ถ้าฟอร์มไม่ถูกต้อง
        //         this.reportValidity();
        //         return console.log('ฟอร์มไม่ถูกต้อง');
        //     }
        //     // return alert(123);
        //     Swal.fire({
        //         title: 'ยืนยันการดำเนินการ?',
        //         text: 'คุณต้องการ บันทึกการเปลี่ยนแปลง หรือไม่?',
        //         icon: 'warning',
        //         showCancelButton: true,
        //         confirmButtonText: 'ตกลง',
        //         cancelButtonText: 'ยกเลิก',
        //         showDenyButton: false,
        //         didOpen: () => {
        //             // โฟกัสที่ปุ่ม confirm
        //             Swal.getConfirmButton().focus();
        //         }
        //     }).then((result) => {
        //         if (result.isConfirmed) {

        //             var formData = new FormData($('#payment_bill')[0]);

        //             $.ajax({
        //                 url: 'bill/payment_bill', // เปลี่ยน URL เป็นจุดหมายที่ต้องการ
        //                 type: 'POST',
        //                 data: formData,
        //                 processData: false,
        //                 contentType: false,
        //                 success: function(response) {
        //                     if(response == true){
        //                         // $('#invoice').modal('hide');
        //                         // summary();
        //                         loadData(page);
        //                         Swal.fire('บันทึกเรียบร้อยแล้ว', '', 'success');
        //                     }
        //                 },
        //                 error: function(error) {
        //                     Swal.fire('เกิดข้อผิดพลาด', '', 'error');
        //                     console.error('เกิดข้อผิดพลาด:', error);
        //                 }
        //             });
        //         } else if (result.isDismissed) {
        //             // Swal.fire('ยกเลิกการดำเนินการ', '', 'info');
        //         }
        //     });
        // });

        function changeDeleteReceipt(receipt_id, invoice_id){

            // 🔥 ปลดล็อก focus ของ Bootstrap modal
            $(document).off('focusin.modal');

            Swal.fire({
                target: document.getElementById('insurance'), // 🔥 ใส่ id modal ของคุณ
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
                        url: "bill/cancel-receipt/" + receipt_id,
                        data: {
                            _token: "{{ csrf_token() }}",
                            remark: result.value
                        },
                        success: function(response) {
                            if(response == true){
                                Swal.fire('ยกเลิก ใบเสร็จ เรียบร้อยแล้ว', '', 'success');
                                get_move_out();
                                loadData(page);
                                summary();
                                get_contract();
                                // แท็บชำระเงิน: โหลดบิลของเดือนที่เลือกอยู่ใหม่ → ใบเสร็จย้ายไปส่วน "ยกเลิกแล้ว" และบิลกลับมาค้างชำระ
                                if (typeof get_bill === 'function' && $('#select2month').val()) {
                                    get_bill($('#select2month').val());
                                }
                            }
                        }
                    });
                }
            });
        }
        $(document).ready(function() {
            $('#select2Basic').on('change', function () {
                const provinceId = $(this).val();

                // ล้างอำเภอ
                tsDistrict.clear();         // ล้างค่าที่เลือก
                tsDistrict.clearOptions();  // ลบ options ทั้งหมด
                tsDistrict.addOption({value: "", text: "เลือกอำเภอ"}); // เพิ่ม default

                if (provinceId) {
                    $.ajax({
                        url: '/get-districts/' + provinceId,
                        type: 'GET',
                        success: function (data) {
                            let newOptions = data.map(d => ({ value: d.id, text: d.name_in_thai }));
                            tsDistrict.addOptions(newOptions);
                            tsDistrict.refreshOptions(false);
                        }
                    });
                }
            });

            $('#select2District99').change(function() {
                var districtId = $(this).val();
                
                // เคลียร์ dropdown สำหรับตำบล
                $('#select2Subdistrict').empty().append('<option selected disabled hidden value="">เลือกตำบล</option>');

                if (districtId) {
                    $.ajax({
                        url: '/get-subdistricts/' + districtId,
                        type: 'GET',
                        success: function(data) {
                            data.forEach(function(subdistrict) {
                                $('#select2Subdistrict').append('<option value="' + subdistrict.id + '">' + subdistrict.name_in_thai + '</option>');
                            });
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
        });
        

    </script>
    
    {{-- <script>
                                                
        var modalElement = document.getElementById('roomRentalContract');
        var insuranceModal = new bootstrap.Modal(modalElement);

        modalElement.addEventListener('hidden.bs.modal', function () {
            // console.log("Modal is hidden");
            document.querySelector('.select_off').style.display = 'block';
        });
        modalElement.addEventListener('shown.bs.modal', function () {
            // console.log("Modal is hidden");
            document.querySelector('.select_off').style.display = 'none';
        });
        </script> --}}
    <script>
        // เปิดฟอร์มแก้ไขรายละเอียดผู้เช่าอัตโนมัติ เมื่อมาจากแท็บผู้เช่า (ไอคอนดูรายละเอียด)
        $(function () {
            const params = new URLSearchParams(window.location.search);
            const editRoomId = params.get('edit_room_id');
            const editRfrId = params.get('edit_rfr_id');
            if (editRoomId) {
                if (typeof addRenter === 'function') {
                    addRenter(editRoomId, editRfrId || null);
                }
            }
        });
    </script>
</body>

</html>
