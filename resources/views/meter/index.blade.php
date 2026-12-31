<!doctype html>

<html lang="en" class="light-style layout-navbar-fixed layout-menu-fixed layout-compact" dir="ltr"
    data-theme="theme-default" data-assets-path="assets/" data-template="horizontal-menu-template">

<head>
    @include('layout/inc_header')
    <title>Dashboard - CRM | Vuexy - Bootstrap Admin Template</title>
</head>
<style>
table {
    border-collapse: unset;
  }
.table th {
    font-size: 15px;
    font-weight: bold;
    border: 1px solid black
}
.table td {
    /* padding-top: 14px;
    padding-bottom: 14px; */
}
.modalHeadDecor .modal-header {
    padding: 0;
}

.modalHeadDecor .modal-title {
    padding: 1.25rem 1.5rem 1.25rem;
    color: white;
    background-color: #54BAB9;
    position: relative;
}

.modalHeadDecor .modal-title::after {
    position: absolute;
    top: 0;
    right: -65px;
    content: '';
    width: 0;
    height: 0;
    border-top: 65px solid #54BAB9;
    border-right: 65px solid transparent;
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
                                    <div class="card-header border-bottom border-light">
                                        <div class="row g-3 justify-content-between">
                                            <div class="col-sm-12">
                                                <h4 class="mb-0">
                                                    <i class="tf-icons ti ti-id text-main ti-md"></i>
                                                    มิเตอร์
                                                    
                                                </h4>
                                            </div>
                                            
                                            <div class="col-md-5" style="padding-right: unset !important;">
                                            </div>
                                            <div class="col-md-2" style="padding-right: unset !important;">
                                                <input name="month" type="month" class="form-control p_water_search" value="{{ date('Y-m') }}" onchange='loadWaterData("{{$page_url}}/water/datatable")'/>
                                            </div>
                                            <div class="col-sm-5 text-end">
                                                <button
                                                    style="padding-right: 14px;padding-left: 14px;"
                                                    class="btn btn-warning buttons-collection waves-effect waves-light me-2"
                                                    tabindex="0" aria-controls="DataTables_Table_0"
                                                    type="button" aria-haspopup="dialog"
                                                    aria-expanded="false"
                                                    onclick="all_export_excel()">
                                                    <span>
                                                        <i class="ti ti-upload"></i> 
                                                        Excel ค่าน้ำ ค่าไฟฟ้า
                                                    </span>
                                                </button>
                                            </div>
                                            <div class="col-sm-12" style="font-weight: 500;">
                                                <ul class="nav nav-pills nav-fill " role="tablist">
                                                    <li class="nav-item pe-4">
                                                        <button type="button" class="nav-link btn-info active" id="meter_water" role="tab"
                                                            data-bs-toggle="tab" data-bs-target="#navs-pills-top-home"
                                                            aria-controls="navs-pills-top-home"
                                                            aria-selected="true">
                                                            <span class="ti ti-droplet me-2"></span>
                                                            มิเตอร์น้ำ
                                                        </button>
                                                    </li>
                                                    <li class="nav-item">
                                                        <button type="button" class="nav-link btn-label-danger" id="meter_electricity" role="tab"
                                                            data-bs-toggle="tab"
                                                            data-bs-target="#navs-pills-top-profile"
                                                            aria-controls="navs-pills-top-profile"
                                                            aria-selected="false">
                                                            <span class="ti ti-plug me-2"></span>
                                                            มิเตอร์ไฟ
                                                            @if(($ele_multiplier ?? 1) > 1)
                                                                {{-- สาขาใช้มิเตอร์ 3 เฟส: จดเลขหน้าปัด บิลคิด x ตัวคูณ (ตั้งค่าหอพัก > ข้อมูลหอพัก) --}}
                                                                <span class="badge bg-warning text-dark ms-2" title="จดเลขตามหน้าปัด ; บิลค่าเช่าคิดหน่วยที่ใช้ x {{ $ele_multiplier }}">3 เฟส x{{ $ele_multiplier }}</span>
                                                            @endif
                                                        </button>
                                                    </li>
                                                </ul>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="card-body" style="padding: unset;">
                                        <div class="tab-content p-0">
                                            <div class="tab-pane fade show active" id="navs-pills-top-home"
                                                role="tabpanel">
                                                
                                                <div class="meter-toolbar border-bottom border-light p-3">
                                                    <div class="meter-tb-show">
                                                        <div class="d-flex align-items-center mb-2 mb-md-0">
                                                            <label class="">Show</label>
                                                            <select onchange='loadWaterData("{{$page_url}}/water/datatable")' name="limit" class="form-select ms-2 me-2 p_water_search" style="width:100px">
                                                                <option value="20">20</option>
                                                                <option value="50">50</option>
                                                                <option value="100">100</option>
                                                                <option value="999999">ทั้งหมด</option>
                                                            </select>
                                                            <ul class="nav nav-pills flex-nowrap" id="pills-tablayout" role="tablist">
                                                                <li class="nav-item" role="presentation">
                                                                    <button type="button"
                                                                        class="btn btn-icon btn-sm btn-label-secondary waves-effect active"
                                                                        data-bs-toggle="pill" data-bs-target="#pills-profile"
                                                                        type="button" role="tab" aria-controls="pills-profile"
                                                                        aria-selected="false">
                                                                        <span class="ti ti-list ti-md"></span>
                                                                    </button>
                                                                </li>
                                                            </ul>
                                                        </div>
                                                    </div>
                                                        <div class="select_off meter-tb-select2">
                                                            <div class="row g-2">
                                                                <div class="col-6">
                                                                <select onchange='loadWaterData("{{$page_url}}/water/datatable")' name="building" id="selectpickerBuilding" class="select2 form-select form-select-lg p_water_search" data-style="btn-default">
                                                                            <option value="all">ทุกตึก</option>
                                                                            @foreach ($buildings as $b)
                                                                                <option value="{{ $b->id }}">{{ $b->name }}</option>
                                                                            @endforeach
                                                                </select>
                                                                </div>
                                                                <div class="col-6">
                                                                <select onchange='loadWaterData("{{$page_url}}/water/datatable")' name="floor" id="selectpickerFloor" class="select2 form-select form-select-lg p_water_search" data-style="btn-default" disabled>
                                                                            <option value="all">ทุกชั้น</option>
                                                                            @foreach ($floors as $f)
                                                                                <option value="{{ $f->id }}">{{ $f->name }}</option>
                                                                            @endforeach
                                                                </select>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        {{-- <div class="col-md-2" style="padding-right: unset !important;">
                                                            <input name="month" type="month" class="form-control p_water_search" value="{{ date('Y-m') }}" onchange='loadWaterData("{{$page_url}}/water/datatable")'/>
                                                        </div> --}}
                                                        {{-- filter ชื่อห้อง / สถานะ — กรองฝั่งหน้าจอ (ไม่โหลดตารางใหม่ เลขที่กรอกค้างไว้จึงไม่หาย) --}}
                                                        <div class="meter-tb-name">
                                                            <input type="text" class="form-control js-meter-filter-name" data-target=".water_table" placeholder="ค้นหาชื่อห้อง" autocomplete="off">
                                                        </div>
                                                        <div class="meter-tb-status">
                                                            <select class="form-select js-meter-filter-status" data-target=".water_table">
                                                                <option value="all">ทุกสถานะ</option>
                                                                @foreach ($room_statuses as $st)
                                                                    <option value="{{ $st->id }}" data-color="{{ $st->color }}">{{ $st->name }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                        <div class="meter-tb-btn">
                                                            <button
                                                                    style="padding-right: 14px;padding-left: 14px;"
                                                                    class="btn btn-warning buttons-collection waves-effect waves-light me-2"
                                                                    tabindex="0" aria-controls="DataTables_Table_0"
                                                                    type="button" aria-haspopup="dialog"
                                                                    aria-expanded="false"
                                                                    onclick="water_export_excel()">
                                                                    <span>
                                                                        <i class="ti ti-upload"></i> 
                                                                        Excel ค่าน้ำ
                                                                    </span>
                                                            </button>
                                                        </div>
                                                        <div class="meter-tb-btn d-flex align-items-center">
                                                            <button onclick="updateRoomWater()"
                                                                    style="padding-right: 14px;padding-left: 14px;"
                                                                    class="btn btn-success buttons-collection btn-label-success me-2"
                                                                    tabindex="0" aria-controls="DataTables_Table_0"
                                                                    type="button" aria-haspopup="dialog"
                                                                    aria-expanded="false">
                                                                    <span>
                                                                        <i class="ti ti-save"></i>
                                                                        บันทึกทั้งหมด
                                                                    </span>
                                                            </button>
                                                            <span class="small text-warning fw-semibold text-nowrap js-meter-dirty-count" data-type="water" style="display:none;"></span>
                                                        </div>
                                                    
                                                </div>
                                                <div class="card-body px-0 pt-0">
                                                    <div class="tab-content p-0" id="pills-tabContent">
                                                        <div class="tab-pane fade show" id="pills-home" role="tabpanel"
                                                            aria-labelledby="pills-home-tab" tabindex="0">
                                                            <div class="card card-body shadow-none" style="padding: 10px;line-height: 5px;">
                                                                <div class="row g-3 new_box" style="padding: 0px 30px;">
                                                                    
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="tab-pane fade show active water_table" id="pills-profile" role="tabpanel"
                                                            aria-labelledby="pills-profile-tab" tabindex="0">
                                                            
                                                            {{-- ตาราง มิเตอร์น้ำ อยู่ตรงนี้นะจ๊ะ --}}
                                                            
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="tab-pane fade" id="navs-pills-top-profile" role="tabpanel">
                                                
                                                <div class="meter-toolbar border-bottom border-light p-3">
                                                    <div class="meter-tb-show">
                                                        <div class="d-flex align-items-center mb-2 mb-md-0">
                                                            <label class="">Show</label>
                                                            <select onchange='loadElectricityData("{{$page_url}}/electricity/datatable")' name="limit" class="form-select ms-2 me-2 p_electricity_search" style="width:100px">
                                                                <option value="20">20</option>
                                                                <option value="50">50</option>
                                                                <option value="100">100</option>
                                                                <option value="999999">ทั้งหมด</option>
                                                            </select>
                                                            <ul class="nav nav-pills flex-nowrap" id="pills-tablayout" role="tablist">
                                                                <li class="nav-item" role="presentation">
                                                                    <button type="button"
                                                                        class="btn btn-icon btn-sm btn-label-secondary waves-effect active"
                                                                        data-bs-toggle="pill" data-bs-target="#pills-profile"
                                                                        type="button" role="tab" aria-controls="pills-profile"
                                                                        aria-selected="false">
                                                                        <span class="ti ti-list ti-md"></span>
                                                                    </button>
                                                                </li>
                                                            </ul>
                                                        </div>
                                                    </div>
                                                        {{-- <div class="col-md-1" style="padding-right: unset !important;"></div> --}}
                                                        {{-- <div class="col-md-2" style="padding-right: unset !important;">
                                                        <select onchange='loadElectricityData("{{$page_url}}/electricity/datatable")' name="floor" id="selectpickerElectricityFloor" class="select2 form-select form-select-lg p_electricity_search" data-style="btn-default">
                                                                <option value="all">ทุกชั้น</option>
                                                                @foreach ($floors as $f)
                                                                    <option value="{{ $f->id }}">{{ $f->name }}</option>
                                                                @endforeach
                                                        </select>
                                                        </div> --}}
                                                        
                                                        <div class="select_off meter-tb-select">
                                                            <select onchange='loadElectricityData("{{$page_url}}/electricity/datatable")' name="building" id="selectpickerBuilding_2" class="select2 form-select form-select-lg p_electricity_search" data-style="btn-default">
                                                                    <option value="all">ทุกตึก</option>
                                                                    @foreach ($buildings as $b)
                                                                        <option value="{{ $b->id }}">{{ $b->name }}</option>
                                                                    @endforeach
                                                            </select>
                                                        </div>
                                                        <!-- Group -->
                                                        <div class="select_off meter-tb-select">
                                                            <select onchange='loadElectricityData("{{$page_url}}/electricity/datatable")' name="floor" id="selectpickerFloor_2" class="select2 form-select form-select-lg p_electricity_search" data-style="btn-default" disabled>
                                                                    <option value="all">ทุกชั้น</option>
                                                                    @foreach ($floors as $f)
                                                                        <option value="{{ $f->id }}">{{ $f->name }}</option>
                                                                    @endforeach
                                                            </select>
                                                        </div>
                                                        {{-- filter ชื่อห้อง / สถานะ — กรองฝั่งหน้าจอ (ไม่โหลดตารางใหม่ เลขที่กรอกค้างไว้จึงไม่หาย) --}}
                                                        <div class="meter-tb-name">
                                                            <input type="text" class="form-control js-meter-filter-name" data-target=".electricity_table" placeholder="ค้นหาชื่อห้อง" autocomplete="off">
                                                        </div>
                                                        <div class="meter-tb-status">
                                                            <select class="form-select js-meter-filter-status" data-target=".electricity_table">
                                                                <option value="all">ทุกสถานะ</option>
                                                                @foreach ($room_statuses as $st)
                                                                    <option value="{{ $st->id }}" data-color="{{ $st->color }}">{{ $st->name }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                        <div class="meter-tb-btn">
                                                            <button
                                                                    style="padding-right: 14px;padding-left: 14px;"
                                                                    class="btn btn-warning buttons-collection btn-warning waves-effect waves-light me-2"
                                                                    tabindex="0" aria-controls="DataTables_Table_0"
                                                                    type="button" aria-haspopup="dialog"
                                                                    aria-expanded="false"
                                                                    onclick="electricity_export_excel()">
                                                                    <span>
                                                                        <i class="ti ti-upload"></i> 
                                                                        Excel ค่าไฟฟ้า
                                                                    </span>
                                                            </button>
                                                        </div>
                                                        <div class="meter-tb-btn d-flex align-items-center">
                                                            <button onclick="updateRoomElectricity()"
                                                                    style="padding-right: 14px;padding-left: 14px;"
                                                                    class="btn btn-success buttons-collection btn-label-success me-2"
                                                                    tabindex="0" aria-controls="DataTables_Table_0"
                                                                    type="button" aria-haspopup="dialog"
                                                                    aria-expanded="false">
                                                                    <span>
                                                                        <i class="ti ti-save"></i>
                                                                        บันทึกทั้งหมด
                                                                    </span>
                                                            </button>
                                                            <span class="small text-warning fw-semibold text-nowrap js-meter-dirty-count" data-type="ele" style="display:none;"></span>
                                                        </div>
                                                    
                                                </div>
                                                <div class="card-body px-0 pt-0">
                                                    <div class="tab-content p-0" id="pills-tabContent">
                                                        <div class="tab-pane fade show" id="pills-home" role="tabpanel"
                                                            aria-labelledby="pills-home-tab" tabindex="0">
                                                            <div class="card card-body shadow-none" style="padding: 10px;line-height: 5px;">
                                                                <div class="row g-3 new_box" style="padding: 0px 30px;">
                                                                    
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="tab-pane fade show electricity_table active" id="pills-profile" role="tabpanel"
                                                            aria-labelledby="pills-profile-tab" tabindex="0">
                                                            
                                                            {{-- ตาราง มิเตอร์ไฟ อยู่ตรงนี้นะจ๊ะ --}}

                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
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

        <div class="modal fade modalHeadDecor" id="change_meter" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
                <div class="modal-content rounded-0">
                    <div class="modal-header rounded-0">
                        <span class="modal-title">
                            <span class="h5" style="color: white;">&nbsp;เปลี่ยนมิเตอร์<span class="js-cm-kind">น้ำ</span>&nbsp;</span>
                        </span>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form id="change_meter_form">
                        @csrf
                        {{-- เลขเดือนนี้ก่อนเปลี่ยน (จากช่องกรอกในตาราง) → server ใช้เป็นเลขสุดท้ายของมิเตอร์ตัวเก่า --}}
                        <input type="hidden" name="current_unit" id="cm_current_unit" value="">
                        <div class="col-md-12">
                            <div class="card shadow-none bg-transparent mb-3">
                                <div class="card-body p-5">
                                    <div class="row g-3">

                                        <!-- Radio: มิเตอร์น้ำเต็ม -->
                                        <div class="col-12">
                                            <div class="form-check">
                                                <input name="ref_reason_id" class="form-check-input" type="radio" id="defaultRadio1" value="1" checked onclick="toggleReasonFields()">
                                                <label class="form-check-label" for="defaultRadio1">มิเตอร์<span class="js-cm-kind">น้ำ</span>เต็ม</label>
                                            </div>
                                        </div>

                                        <!-- Input + Button Group -->
                                        <div class="col-12 px-5 pb-3" id="div_reason1">
                                            <label for="max_meter" class="form-label">กรุณาเลือกค่าสูงสุดของมิเตอร์<span class="js-cm-kind">น้ำ</span></label>
                                            <div class="input-group">
                                                <!-- ปุ่มลบ -->
                                                <button class="btn" style="border: 2px solid #a69feb" type="button" id="btn-decrease">
                                                    <i class="tf-icons ti ti-minus"></i>
                                                </button>

                                                <!-- input -->
                                                <input readonly
                                                    name="meter_before_change[1]"
                                                    type="number"
                                                    class="form-control text-center"
                                                    value="9999"
                                                    id="max_meter"
                                                    style="background-color: rgba(75, 70, 92, 0.08);"
                                                />
                                                <input type="hidden" name="start_value_of_new_meter[1]" value="0">

                                                <!-- ปุ่มเพิ่ม -->
                                                <button class="btn" style="border: 2px solid #a69feb" type="button" id="btn-increase">
                                                    <i class="tf-icons ti ti-plus"></i>
                                                </button>
                                            </div>
                                        </div>

                                        <!-- Radio: เปลี่ยนมิเตอร์น้ำ -->
                                        <div class="col-12">
                                            <div class="form-check">
                                                <input name="ref_reason_id" class="form-check-input" type="radio" id="defaultRadio2" value="2" onclick="toggleReasonFields()">
                                                <label class="form-check-label" for="defaultRadio2">เปลี่ยนมิเตอร์<span class="js-cm-kind">น้ำ</span></label>
                                            </div>
                                        </div>

                                        <!-- รายละเอียดเพิ่มเติม (เมื่อเลือก "เปลี่ยนมิเตอร์น้ำ") -->
                                        <div id="div_reason2" class="col-12 px-5" style="display:none;">
                                            <div class="mb-3">
                                                <label for="meter_before_change[2]" class="form-label">
                                                    กรุณากรอกหน่วยมิเตอร์ล่าสุดของมิเตอร์<span class="js-cm-kind">น้ำ</span>ตัวเก่า<span class="text-danger"> *</span>
                                                </label>
                                                <input type="number" name="meter_before_change[2]" class="form-control text-center" id="meter_before_change" autocomplete="off" required>
                                            </div>

                                            <div class="mb-3">
                                                <label for="start_value_of_new_meter" class="form-label">
                                                    กรุณากรอกหน่วยมิเตอร์เริ่มต้นของมิเตอร์<span class="js-cm-kind">น้ำ</span>ตัวใหม่<span class="text-danger"> *</span>
                                                </label>
                                                <input type="number" name="start_value_of_new_meter[2]" class="form-control text-center" id="start_value_of_new_meter" autocomplete="off" value="0" required>
                                            </div>
                                        </div>

                                    </div>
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
        <!-- Overlay -->
        <div class="layout-overlay layout-menu-toggle"></div>

        <!-- Drag Target Area To SlideIn Menu On Small Screens -->
        <div class="drag-target"></div>
    </div>
    <!--add service  Modal -->
    <!-- / Layout wrapper -->
    @include('layout/inc_js')
    
    <script src="assets/vendor/libs/select2/select2.js"></script>
    <script src="assets/vendor/libs/bootstrap-select/bootstrap-select.js"></script>
    <script src="assets/js/forms-selects.js"></script>
</body>

</html>
<style>
    /* ห้องที่กรอกเลขมิเตอร์แล้วแต่ยังไม่กด "บันทึกทั้งหมด" */
    tr.meter-dirty > td { background-color: #fff6db !important; }

    /* แถบเครื่องมือเหนือตารางมิเตอร์ — flex เรียงแถวเดียว ช่องค้นหาชื่อห้องยืด/หดตามพื้นที่ที่เหลือ
       จอแคบค่อยตัดลงบรรทัดใหม่ทั้งชิ้น (ไม่ใช่ grid col-* ที่รวมเกิน 12 แล้วตกแถว) */
    .meter-toolbar { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem .75rem; }
    .meter-toolbar .meter-tb-show { flex: 0 0 auto; }
    .meter-toolbar .meter-tb-show .d-flex { margin-bottom: 0 !important; }
    .meter-toolbar .meter-tb-select2 { flex: 0 0 280px; }
    .meter-toolbar .meter-tb-select { flex: 0 0 140px; }
    .meter-toolbar .meter-tb-name { flex: 0 0 170px; }
    .meter-toolbar .meter-tb-status { flex: 0 0 170px; }
    .meter-toolbar .meter-tb-btn { flex: 0 0 auto; }
    /* ปุ่ม Excel / บันทึกทั้งหมด ชิดขวา */
    .meter-toolbar .meter-tb-status + .meter-tb-btn { margin-left: auto; }
    .meter-toolbar .meter-tb-btn .btn { white-space: nowrap; margin-right: 0 !important; }
    .meter-toolbar .meter-tb-btn .js-meter-dirty-count { margin-left: .5rem; }
    /* select2 คำนวณความกว้างจาก element เดิม — บังคับให้เต็มช่องของมัน */
    .meter-toolbar .select2-container { width: 100% !important; }
    @media (max-width: 575.98px) {
        .meter-toolbar .meter-tb-select2,
        .meter-toolbar .meter-tb-select,
        .meter-toolbar .meter-tb-status { flex: 1 1 100%; }
    }
</style>
<script>
    var water_page = "{{$page_url}}/water/datatable";
    var electricity_page = "{{$page_url}}/electricity/datatable";
    var searchWaterData = {};
    var searchElectricityData = {};

    // ===== คำนวณ "หน่วยที่ใช้" ทันทีที่กรอก + ทำเครื่องหมายห้องที่กรอกแล้วแต่ยังไม่กด "บันทึกทั้งหมด" =====
    // ช่องกรอกในตาราง (water-table / electricity-table) มี class js-meter-input
    //   data-type = water|ele, data-key = ลำดับแถว, data-saved = ค่าที่บันทึกใน DB, data-offset = ปรับจากการเปลี่ยนมิเตอร์ (น้ำ)
    // เลขตั้งต้นอ่านจาก #prev_{type}_{key} (ติ๊ก "เลขเข้าพัก" จะเปลี่ยนค่าในช่องนั้น)
    function meterRecalcUsage(input) {
        var type = input.dataset.type, key = input.dataset.key;
        var baseCell = document.getElementById('prev_' + type + '_' + key);
        var base = baseCell ? parseInt(baseCell.textContent || 0, 10) : 0;
        var current = parseInt(input.value || 0, 10) || 0;
        var offset = parseInt(input.dataset.offset || 0, 10);
        var usageCell = document.getElementById('usage_' + type + '_' + key);
        if (usageCell) {
            // ยังไม่กรอกเลขมิเตอร์ (= 0) → หน่วยที่ใช้ 0 (ให้ตรงกับฝั่ง blade)
            //   ยกเว้นเดือนที่เปลี่ยนมิเตอร์ (data-changed=1) → 0 คือเลขจริงของตัวใหม่ ต้องคำนวณ
            var usage = (current === 0 && input.dataset.changed !== '1') ? 0 : current + offset - base;
            usageCell.textContent = usage;
            usageCell.classList.toggle('badge', usage < 0);
            usageCell.classList.toggle('bg-label-danger', usage < 0);
            usageCell.style.padding = usage < 0 ? '15px' : '';
        }
        var usage3p = document.getElementById('usage3p_' + type + '_' + key); // มิเตอร์ไฟ 3 เฟส: หน่วยที่ใช้ x 40
        if (usage3p && usageCell) usage3p.textContent = (parseInt(usageCell.textContent, 10) || 0) * (parseInt(usage3p.dataset.mult, 10) || 1);
        meterMarkDirty(input);
    }

    function meterIsDirty(input) {
        return String(parseInt(input.value || 0, 10) || 0) !== String(parseInt(input.dataset.saved || 0, 10));
    }

    function meterMarkDirty(input) {
        var $tr = $(input).closest('tr');
        var dirty = meterIsDirty(input);
        $tr.toggleClass('meter-dirty', dirty);
        $tr.find('.js-meter-dirty-badge').toggle(dirty);
        meterUpdateDirtyCount();
    }

    function meterDirtyCount(type) {
        return $('.js-meter-input[data-type="' + type + '"]').filter(function () { return meterIsDirty(this); }).length;
    }

    function meterUpdateDirtyCount() {
        $('.js-meter-dirty-count').each(function () {
            var n = meterDirtyCount(this.dataset.type);
            $(this).text(n ? 'ยังไม่บันทึก ' + n + ' ห้อง' : '').toggle(n > 0);
        });
    }

    $(document).on('input change', '.js-meter-input', function () { meterRecalcUsage(this); });

    // ===== filter ชื่อห้อง / สถานะห้อง (กรองแถวในตารางที่โหลดมาแล้ว) =====
    // ซ่อนแค่แถว ไม่โหลดใหม่ → เลขที่กรอกค้างไว้ไม่หาย และ "บันทึกทั้งหมด" ยังบันทึกครบทุกห้อง
    // หัวตึก/หัวชั้นที่ไม่มีห้องเหลือหลังกรอง จะถูกซ่อนตาม
    function meterApplyFilter(target) {
        var $table = $(target);
        var name = String($('.js-meter-filter-name[data-target="' + target + '"]').val() || '').trim().toLowerCase();
        var status = String($('.js-meter-filter-status[data-target="' + target + '"]').val() || 'all');

        $table.find('tr.js-meter-room-row').each(function () {
            var roomName = String($(this).data('room-name') || '').toLowerCase();
            var ok = (name === '' || roomName.indexOf(name) !== -1)
                  && (status === 'all' || String($(this).data('status')) === status);
            $(this).toggle(ok);
        });

        // หัวชั้น: แสดงเมื่อมีห้องที่มองเห็นก่อนถึงหัวชั้น/หัวตึกถัดไป
        $table.find('tr.js-meter-floor-row').each(function () {
            var $rooms = $(this).nextUntil('tr.js-meter-floor-row, tr.js-meter-building-row', 'tr.js-meter-room-row');
            $(this).toggle($rooms.filter(function () { return this.style.display !== 'none'; }).length > 0);
        });
        $table.find('tr.js-meter-building-row').each(function () {
            var $rooms = $(this).nextUntil('tr.js-meter-building-row', 'tr.js-meter-room-row');
            $(this).toggle($rooms.filter(function () { return this.style.display !== 'none'; }).length > 0);
        });
    }

    $(document).on('input', '.js-meter-filter-name', function () { meterApplyFilter(this.dataset.target); });
    $(document).on('change', '.js-meter-filter-status', function () { meterApplyFilter(this.dataset.target); });

    // dropdown สถานะ แสดงเป็น badge สีเดียวกับคอลัมน์ "สถานะห้อง" ในตาราง (bg-label-{status_rooms.color})
    function meterStatusBadge(opt) {
        if (!opt.id || !opt.element) return opt.text;
        var color = opt.element.getAttribute('data-color');
        if (!color) return opt.text; // "ทุกสถานะ"
        return $('<span class="badge bg-label-' + color + '" style="font-size: small;"></span>').text(opt.text);
    }
    // ต้อง init ใน document-ready (หลัง forms-selects.js) — ถ้า init ก่อน, forms-selects จะเจอ span.select2
    // ที่ select2 สร้างขึ้น แล้วไป init select2 ซ้อนบน span นั้น กลายเป็นกล่องเปล่า "Select value"
    $(function () {
        if (!$.fn.select2) return;
        $('.js-meter-filter-status').each(function () {
            $(this).select2({
                minimumResultsForSearch: Infinity,
                dropdownParent: $(this).parent(),
                templateResult: meterStatusBadge,
                templateSelection: meterStatusBadge
            });
        });
    });

    // กันออกจากหน้า/รีเฟรช ทั้งที่ยังมีเลขที่กรอกไว้แต่ไม่ได้บันทึก
    window.addEventListener('beforeunload', function (e) {
        if (meterDirtyCount('water') + meterDirtyCount('ele') > 0) {
            e.preventDefault();
            e.returnValue = '';
        }
    });

    loadWaterData(water_page);
    loadElectricityData(electricity_page);

    // reloadElectricity = false → โหลดเฉพาะตารางน้ำ (หลังบันทึกน้ำ ไม่ล้างเลขไฟที่กรอกค้างไว้)
    function loadWaterData(pages, reloadElectricity){

        // เลือกเดือนถัดไปได้ (ไม่ล็อกเดือนอนาคต) — ช่องว่างให้กลับเป็นเดือนปัจจุบัน
        $('.p_water_search[type="month"]').each(function() {
            if (!$(this).val()) {
                $(this).val('{{ date('Y-m') }}');
            }
        });

        $('.p_water_search').each(function() {
            var inputName = $(this).attr('name'); // ดึงชื่อ attribute 'name' ของ input
            var inputValue = $(this).val(); // ดึงค่า value ของ input
            
            searchWaterData[inputName] = inputValue; // เก็บข้อมูลลงในออบเจ็กต์ searchWaterData
        });

        water_page = pages;

        $.ajax({
            type: "GET",
            url: water_page,
            data: searchWaterData,
            success: function(data) {
                $(".water_table").html(data);
                meterApplyFilter('.water_table');
                $('[data-bs-toggle="tooltip"]').tooltip();
                meterUpdateDirtyCount();
            }
        });

        if (reloadElectricity === false) return;
        $.ajax({
            type: "GET",
            url: electricity_page,
            data: searchWaterData,
            success: function(data) {
                $(".electricity_table").html(data);
                meterApplyFilter('.electricity_table');
                meterUpdateDirtyCount();
                $('[data-bs-toggle="tooltip"]').tooltip();
            }
        });

    }
    const input = document.getElementById("max_meter");
    const btnPlus = document.getElementById("btn-increase");
    const btnMinus = document.getElementById("btn-decrease");

    btnPlus.addEventListener("click", () => {
        let value = input.value;
        input.value = value + "9"; // เพิ่ม 9 ต่อท้าย
    });

    btnMinus.addEventListener("click", () => {
        let value = input.value;
        if (value.length > 1) {
            input.value = value.slice(0, -1); // ลบ 1 หลักด้านท้าย
        }
    });
    function toggleReasonFields() {
            const input_reason = document.querySelector('input[name="ref_reason_id"]:checked').value;
            const div_reason1 = document.getElementById('div_reason1');
            const div_reason2 = document.getElementById('div_reason2');
            // หากเลือก โอนเงิน (value=2) ให้แสดงฟอร์มเพิ่ม
            if (input_reason == '1') {
                div_reason1.style.display = 'block';
                div_reason2.style.display = 'none';
            } else {
                div_reason1.style.display = 'none';
                div_reason2.style.display = 'block';
            }
            // ช่องของตัวเลือกที่ซ่อนอยู่ไม่ต้อง required (กันเบราว์เซอร์บล็อกการส่งฟอร์ม)
            $('#div_reason2 input').prop('required', input_reason == '2');
        }

    // ===== เปลี่ยนมิเตอร์ / มิเตอร์เต็ม — ฟอร์มเดียวใช้ทั้งน้ำและไฟ =====
    //   ปุ่มในตารางน้ำเรียก changeMeter_form() ; ตารางไฟเรียก changeMeterElectricity_form()
    //   (เดิมแต่ละตารางผูก submit เอง → ผูกซ้ำทุกครั้งที่โหลดตาราง + กดฝั่งไฟแต่ส่งไปฝั่งน้ำ)
    var changeMeterType = 'water', changeMeterId = null, changeMeterRoom = '';
    function openChangeMeter(type, p_meter_id, p_room_name) {
        changeMeterType = type;
        changeMeterId = p_meter_id;
        changeMeterRoom = p_room_name;
        var kind = type === 'electricity' ? 'ไฟ' : 'น้ำ';
        $('#change_meter_form')[0].reset();
        $('#defaultRadio1').prop('checked', true);
        toggleReasonFields();
        $('#change_meter .js-cm-kind').text(kind);
        $('#change_meter').attr('data-meter-type', type);
        // ช่อง "เลขล่าสุดของมิเตอร์ตัวเก่า" = เลขของ "เดือนก่อนหน้า" (คอลัมน์เลขเดือนก่อนในตาราง เช่น A104 = 7)
        //   อ่านจาก #prev_{water|ele}_{key} ของแถวนั้น (ถ้าติ๊ก "เลขเข้าพัก" จะเป็นเลขเข้าพัก) ; ไม่เจอค่อยถาม server
        var tableInput = $((type === 'electricity' ? '.electricity_table' : '.water_table') + ' #room' + p_meter_id);
        var prevCell = tableInput.length ? $('#prev_' + (type === 'electricity' ? 'ele' : 'water') + '_' + tableInput.data('key')) : $();
        $("#meter_before_change").val('');
        $('#cm_current_unit').val(tableInput.length ? tableInput.val() : '');
        if (prevCell.length && $.trim(prevCell.text()) !== '') {
            $("#meter_before_change").val(parseInt($.trim(prevCell.text()), 10) || 0);
        } else {
            $.get('/meter/get-' + type + '-meter-unit/' + p_meter_id, function (data) {
                $("#meter_before_change").val(data);
            });
        }
    }
    function changeMeter_form(p_meter_id, p_room_name) { openChangeMeter('water', p_meter_id, p_room_name); }
    function changeMeterElectricity_form(p_meter_id, p_room_name) { openChangeMeter('electricity', p_meter_id, p_room_name); }

    $('#change_meter_form').on('submit', function (event) {
        event.preventDefault();
        var form = this;
        var type = changeMeterType, kind = type === 'electricity' ? 'ไฟ' : 'น้ำ';
        Swal.fire({
            title: 'ยืนยันการดำเนินการ?',
            text: 'คุณต้องการ เปลี่ยนมิเตอร์' + kind + ' ห้อง ' + changeMeterRoom + ' หรือไม่?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'ตกลง',
            cancelButtonText: 'ยกเลิก',
            didOpen: () => { Swal.getConfirmButton().focus(); }
        }).then((result) => {
            if (!result.isConfirmed) return;
            $.ajax({
                url: '/meter/change-meter/' + type + '/' + changeMeterId,
                type: 'POST',
                data: $(form).serialize(),
                success: function (response) {
                    if (response != true) return;
                    if (type === 'electricity') { loadElectricityData(electricity_page); } else { loadWaterData(water_page, false); }
                    var modalInstance = bootstrap.Modal.getInstance(document.getElementById('change_meter'));
                    if (modalInstance) modalInstance.hide();
                    $(form)[0].reset();
                    $('#defaultRadio1').prop('checked', true);
                    toggleReasonFields();
                    Swal.fire({
                        title: 'เปลี่ยน มิเตอร์' + kind + ' เรียบร้อยแล้ว',
                        icon: 'success', timer: 1500, timerProgressBar: true, showConfirmButton: false,
                        customClass: { title: 'custom-title' },
                    });
                },
                error: function (xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) || '';
                    Swal.fire('เกิดข้อผิดพลาด', msg, 'error');
                }
            });
        });
    });
    function loadElectricityData(pages){
        
        $('.p_electricity_search').each(function() {
            var inputName = $(this).attr('name'); // ดึงชื่อ attribute 'name' ของ input
            var inputValue = $(this).val(); // ดึงค่า value ของ input
            
            searchElectricityData[inputName] = inputValue; // เก็บข้อมูลลงในออบเจ็กต์ searchElectricityData
        });

        electricity_page = pages;

        $.ajax({
            type: "GET",
            url: electricity_page,
            data: searchElectricityData,
            success: function(data) {
                $(".electricity_table").html(data);
                meterApplyFilter('.electricity_table');
                meterUpdateDirtyCount();
            }
        });
        // alert(page);
    }
    
    // ห้องที่ติ๊ก "เลขเข้าพัก" (จำไว้ใน localStorage: meter_move_in_ele_{meters.id} / meter_move_in_water_{meters.id})
    // → ส่งไปกับ Excel ให้ใช้เลขเข้าพักเป็นเลขก่อนหน้า ; ฝั่ง server เช็คเงื่อนไขสัญญาเข้าพักซ้ำอีกชั้น
    function moveInExportQuery(){
        var ele = [], water = [];
        try {
            for (var i = 0; i < localStorage.length; i++) {
                var k = localStorage.key(i), m;
                if (localStorage.getItem(k) !== '1') continue;
                // id = meters.id หรือรหัสชั่วคราว n{ห้อง}-{ปี}-{เดือน} (ห้องที่เดือนนั้นยังไม่มีแถวมิเตอร์)
                if ((m = k.match(/^meter_move_in_ele_(\d+|n\d+-\d{4}-\d{1,2})$/))) ele.push(m[1]);
                else if ((m = k.match(/^meter_move_in_water_(\d+|n\d+-\d{4}-\d{1,2})$/))) water.push(m[1]);
            }
        } catch (e) {}
        return (ele.length ? '&move_in_ele=' + ele.join(',') : '') + (water.length ? '&move_in_water=' + water.join(',') : '');
    }

    // filter ชื่อห้อง / สถานะ ที่กรองไว้บนหน้าจอ → ส่งไปกับ Excel ให้ได้แถวเดียวกับที่เห็น
    function meterFilterExportQuery(target){
        var name = String($('.js-meter-filter-name[data-target="' + target + '"]').val() || '').trim();
        var status = String($('.js-meter-filter-status[data-target="' + target + '"]').val() || 'all');
        return (name !== '' ? '&room_name=' + encodeURIComponent(name) : '') + (status !== 'all' ? '&room_status=' + encodeURIComponent(status) : '');
    }

    function all_export_excel(){
        // ส่งเดือน + ตึก/ชั้น + filter ของแท็บน้ำ (ตารางน้ำ/ไฟโหลดด้วยเงื่อนไขเดียวกัน)
        var month = $('.p_water_search[name="month"]').val() || '';
        var building = $('.p_water_search[name="building"]').val() || 'all';
        var floor = $('.p_water_search[name="floor"]').val() || 'all';
        var fullUrl = '{{$page_url}}/all/export/excel?month=' + encodeURIComponent(month)
            + '&building=' + encodeURIComponent(building) + '&floor=' + encodeURIComponent(floor)
            + meterFilterExportQuery('.water_table') + moveInExportQuery();

        window.open(fullUrl, '_blank');
    }
    function water_export_excel(){
        var searchWaterData = {};

        $('.p_water_search').each(function() {
            var inputName = $(this).attr('name');
            var inputValue = $(this).val();
            searchWaterData[inputName] = inputValue;
        });

        // แปลงเป็น query string
        var queryString = Object.keys(searchWaterData)
            .map(key => encodeURIComponent(key) + '=' + encodeURIComponent(searchWaterData[key]))
            .join('&');

        var fullUrl = '{{$page_url}}/water/export/excel' + '?' + queryString + meterFilterExportQuery('.water_table') + moveInExportQuery();

        window.open(fullUrl, '_blank');
    }
    
    function electricity_export_excel(){
        var searchElectricityData = {};

        $('.p_electricity_search').each(function() {
            var inputName = $(this).attr('name');
            var inputValue = $(this).val();
            searchElectricityData[inputName] = inputValue;
        });
        // ช่องเลือกเดือนมีช่องเดียว (class p_water_search) ใช้ร่วมกันทั้งน้ำและไฟ — เดิมไม่ได้ส่งเดือน → ได้เดือนปัจจุบันเสมอ
        searchElectricityData.month = $('.p_water_search[name="month"]').val() || '';

        // แปลงเป็น query string
        var queryString = Object.keys(searchElectricityData)
            .map(key => encodeURIComponent(key) + '=' + encodeURIComponent(searchElectricityData[key]))
            .join('&');

        var fullUrl = '{{$page_url}}/electricity/export/excel' + '?' + queryString + meterFilterExportQuery('.electricity_table') + moveInExportQuery();

        window.open(fullUrl, '_blank');
    }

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
            $('#selectpickerBuilding_2').change(function() {
                var building = $(this).val();
                
                // เคลียร์ dropdown สำหรับตำบล
                $('#selectpickerFloor_2').empty().append('<option value="all">ทุกชั้น</option>');

                if(building == 'all'){
                    $('#selectpickerFloor_2').prop('disabled', true);
                    return;
                }
                if (building) {
                    $.ajax({
                        url: '/get-floors/' + building,
                        type: 'GET',
                        success: function(data) {
                            $('#selectpickerFloor_2').prop('disabled', false);
                            data.forEach(function(floor) {
                                $('#selectpickerFloor_2').append('<option value="' + floor.id + '">' + floor.name + '</option>');
                            });
                        }
                    });
                }
            });
            
    function updateRoomWater(){
        let data = [];
        $('input[name="id_room_water[]"]').each(function () {
            data.push({
                id: $(this).attr('id').replace('room', ''), // ดึง meters_id จาก id เช่น room4951
                value: $(this).val()
            });
        });
        $.ajax({
            url: '/meter/water_unit', // เปลี่ยน URL เป็นจุดหมายที่ต้องการ
            type: 'POST',
            data: {
                _token : "{{ csrf_token() }}",
                meter: data,
            },
            success: function(response) {
                if(response == true){
                    try { localStorage.setItem("meter_saved_at", Date.now()); } catch (e) {} // แจ้งหน้าบิลค่าเช่าที่เปิดค้างไว้ให้โหลดยอดใหม่
                    loadWaterData(water_page, false) // โหลดเฉพาะตารางน้ำ ไม่ล้างเลขไฟที่กรอกค้าง
                    // $('#water_unit' + id).val(response);
                    // $('#updateRoom' + id).prop('disabled', true);
                    // $('#updateRoom' + id).removeClass('btn-success').addClass('btn-secondary');
                    Swal.fire({
                        title: 'แก้ไข มิเตอร์น้ำ เรียบร้อยแล้ว',
                        icon: 'success',
                        timer: 1500, // ตั้งเวลาเป็น 1500 มิลลิวินาที (1.5 วินาที)
                        timerProgressBar: true, 
                        showConfirmButton: false,
                        customClass: {
                            title: 'custom-title', // กำหนดคลาสให้กับ title
                        },
                    });
                }
            },
            error: function(error) {
                Swal.fire('เกิดข้อผิดพลาด', '', 'error');
                console.error('เกิดข้อผิดพลาด:', error);
            }
        });
    }
    function updateRoomElectricity(){
        let data = [];
        $('input[name="id_room_electricity[]"]').each(function () {
            data.push({
                id: $(this).attr('id').replace('room', ''), // ดึง meters_id จาก id เช่น room4951
                value: $(this).val()
            });
        });
        $.ajax({
            url: '/meter/electricity_unit', // เปลี่ยน URL เป็นจุดหมายที่ต้องการ
            type: 'POST',
            data: {
                _token : "{{ csrf_token() }}",
                meter: data,
            },
            success: function(response) {
                if(response == true){
                    try { localStorage.setItem("meter_saved_at", Date.now()); } catch (e) {} // แจ้งหน้าบิลค่าเช่าที่เปิดค้างไว้ให้โหลดยอดใหม่
                    loadElectricityData(electricity_page)
                    // $('#electricity_unit' + id).val(response);
                    // $('#updateRoom' + id).prop('disabled', true);
                    // $('#updateRoom' + id).removeClass('btn-success').addClass('btn-secondary');
                    Swal.fire({
                        title: 'แก้ไข มิเตอร์น้ำ เรียบร้อยแล้ว',
                        icon: 'success',
                        timer: 1500, // ตั้งเวลาเป็น 1500 มิลลิวินาที (1.5 วินาที)
                        timerProgressBar: true, 
                        showConfirmButton: false,
                        customClass: {
                            title: 'custom-title', // กำหนดคลาสให้กับ title
                        },
                    });
                }
            },
            error: function(error) {
                Swal.fire('เกิดข้อผิดพลาด', '', 'error');
                console.error('เกิดข้อผิดพลาด:', error);
            }
        });
    }

    $('#meter_water').on('click', function() {
        $('.nav-link').removeClass('active btn-danger');
        $('#meter_electricity').addClass('btn-label-danger');
        $(this).removeClass('btn-label-info');
        $(this).addClass('active btn-info');
    });
    $('#meter_electricity').on('click', function() {
        $('.nav-link').removeClass('active btn-info');
        $('#meter_water').addClass('btn-label-info');
        $(this).removeClass('btn-label-danger');
        $(this).addClass('active btn-danger');
    });
</script>