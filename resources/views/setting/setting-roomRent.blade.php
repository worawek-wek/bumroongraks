<!doctype html>

<html lang="en" class="light-style layout-navbar-fixed layout-menu-fixed layout-compact" dir="ltr"
    data-theme="theme-default" data-assets-path="assets/" data-template="horizontal-menu-template">

<head>
    @include('layout/inc_header')
    <title>Dashboard - CRM | Vuexy - Bootstrap Admin Template</title>
</head>
<style>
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
                                        <div class="row g-3 justify-content-between align-items-center">
                                            <div class="col-sm-6">
                                                <h4 class="mb-0">
                                                    <i class="tf-icons ti ti-door text-main ti-md"></i>
                                                    ค่าเช่าห้อง
                                                </h4>
                                            </div>
                                            {{-- รายการค่าเช่า (ค่าเช่าเฟอร์นิเจอร์ / ค่าเช่าแอร์ / ฯลฯ) กำหนดแยกตามสาขา --}}
                                            <div class="col-sm-6 text-sm-end">
                                                <button
                                                    type="button"
                                                    class="btn btn-warning waves-effect waves-light"
                                                    onclick="openRentItemsManage()">
                                                    <span class="ti-xs ti ti-settings me-2"></span>จัดการรายการค่าเช่า
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row border-bottom border-top border-light p-3">
                                        <div class="col-lg-4">
                                            <div class="d-flex align-items-center mb-2 mb-md-0">
                                                <label class="">Show</label>
                                                <select name="limit" class="form-select ms-2 me-2 p_search" style="width:100px" onchange='loadData("{{$page_url}}/datatable")'>
                                                    <option value="10">10</option>
                                                    <option value="25">25</option>
                                                    <option value="50">50</option>
                                                    <option value="75">75</option>
                                                    <option value="100">100</option>
                                                </select>
                                                <ul class="nav nav-pills" id="pills-tablayout" role="tablist">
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
                                                </ul>
                                            </div>
                                        </div>
                                        <div class="col-lg-8">
                                            <div class="d-flex justify-content-end flex-column flex-md-row gap-2">
                                                {{-- <div class="col-md-2 select_off" style="padding-right: unset !important;"> --}}
                                                <select onchange='loadData("{{$page_url}}/datatable")' name="building" id="selectpickerBuilding" class="select2 form-select form-select-lg p_search" data-style="btn-default">
                                                        <option value="all"> &nbsp; &nbsp; ทุกตึก &nbsp; &nbsp; </option>
                                                        @foreach ($buildings as $b)
                                                            <option value="{{ $b->id }}"> &nbsp; &nbsp; {{ $b->name }} &nbsp; &nbsp; </option>
                                                        @endforeach
                                                </select>
                                                {{-- </div> --}}
                                                <!-- Group -->
                                                {{-- <div class="col-md-2 select_off" style="padding-right: unset !important;"> --}}
                                                <select onchange='loadData("{{$page_url}}/datatable")' name="floor" id="selectpickerFloor" class="select2 form-select form-select-lg p_search" data-style="btn-default" disabled>
                                                        <option value="all"> &nbsp; &nbsp; ทุกชั้น &nbsp; &nbsp; </option>
                                                        @foreach ($floors as $f)
                                                            <option value="{{ $f->id }}"> &nbsp; &nbsp; {{ $f->name }} &nbsp; &nbsp; </option>
                                                        @endforeach
                                                </select>
                                                {{-- </div> --}}
                                                <button
                                                    id="edit-rent"
                                                    type="button"
                                                    class="btn btn-info waves-effect waves-light edit-rent"
                                                    data-bs-toggle="modal" data-bs-target="#editDayModal" onclick="view_day('all')">
                                                    <span class="ti-xs ti ti-cash-banknote me-2"></span>กำหนดค่าเช่ารายวัน
                                                </button>
                                                <button
                                                    id="edit-rent"
                                                    type="button"
                                                    class="btn btn-primary waves-effect waves-light edit-rent"
                                                    data-bs-toggle="modal" data-bs-target="#editMonthModal" onclick="view_month('all')">
                                                    <span class="ti-xs ti ti-cash-banknote me-2"></span>กำหนดค่าเช่ารายเดือน
                                                </button>
                                                <button type="button"
                                                    class="btn btn-label-info waves-effect waves-light text-dark"
                                                    onclick="floorChecked()"
                                                    disabled
                                                    id="all_floor"
                                                    >
                                                    <span class="ti-xs ti ti-list-check me-2"></span>เลือกทั้งชั้น
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="card-body px-0 pt-0">
                                        <div class="tab-content p-0" id="table-data">
                                            {{-- @include('setting/setting-roomRent-table') --}}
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
    <div class="modal fade modalHeadDecor" id="editDayModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg  modal-dialog-scrollable" role="document">
            <div class="modal-content rounded-0">
                <form id="update_room_day">
                    @csrf
                    <div class="modal-header rounded-0">
                        <h5 class="modal-title" id="exampleModalLabel1">กำหนดค่าเช่ารายวัน</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body" id="view_day">
                        
                    </div>
                    <div class="modal-footer rounded-0 justify-content-center">
                        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">ปิด</button>
                        <button type="submit" class="btn btn-main">บันทึก</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!--set rent Modal -->
    <div class="modal fade modalHeadDecor" id="editMonthModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg  modal-dialog-scrollable" role="document">
            <div class="modal-content rounded-0">
                <form id="update_room_month">
                    @csrf
                    <div class="modal-header rounded-0">
                        <h5 class="modal-title" id="exampleModalLabel1">กำหนดค่าเช่ารายเดือน</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body" id="view_month">
                        
                    </div>
                    <div class="modal-footer rounded-0 justify-content-center">
                        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">ปิด</button>
                        <button type="submit" class="btn btn-main">บันทึก</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- จัดการรายการค่าเช่าห้องของสาขา (ค่าเช่าเฟอร์นิเจอร์ / ค่าเช่าแอร์ / ฯลฯ — แต่ละสาขากำหนดเอง) --}}
    <div class="modal fade modalHeadDecor" id="rentItemsModal" tabindex="-1" aria-hidden="true" data-bs-focus="false">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable" role="document">
            <div class="modal-content rounded-0">
                <div class="modal-header rounded-0">
                    <h5 class="modal-title">จัดการรายการค่าเช่าห้อง</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="view_rent_items"></div>
                <div class="modal-footer rounded-0 justify-content-center">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">ปิด</button>
                </div>
            </div>
        </div>
    </div>

    <!-- / Layout wrapper -->
    @include('layout/inc_js')
    <script>
        var page = "{{$page_url}}/datatable";
        var searchData = {};
        loadData(page);
        
        function loadData(pages){
            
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
                success: function(data) {
                    $("#table-data").html(data);
                }
            });
            // alert(page);
        }
        var update_id = 999999999999;
        function view_day(id){
            $.ajax({
                type: "GET",
                url: "{{ $page_url }}/day/"+id,
                success: function(data) {
                    $("#view_day").html(data);
                    $("#view_month").html('');
                    update_id = id;
                }
            });
        }
        function view_month(id){
            $.ajax({
                type: "GET",
                url: "{{ $page_url }}/month/"+id,
                success: function(data) {
                    $("#view_month").html(data);
                    $("#view_day").html('');
                    update_id = id;
                }
            });
        }

        // ---- จัดการรายการค่าเช่าห้องของสาขา ----
        function openRentItemsManage(){
            loadRentItems();
            var m = new bootstrap.Modal(document.getElementById('rentItemsModal'));
            m.show();
        }
        function loadRentItems(){
            $.ajax({
                type: "GET",
                url: "{{ $page_url }}/items",
                success: function(data) {
                    $("#view_rent_items").html(data);
                }
            });
        }
        // เพิ่ม/แก้/ลบรายการ แล้วโหลดฟอร์มค่าเช่ารายเดือนใหม่ เพื่อให้แถวในฟอร์มตรงกับรายการล่าสุด
        function afterRentItemChanged(){
            loadRentItems();
            // ถ้ากำลังเปิดฟอร์มค่าเช่ารายเดือนอยู่ ให้โหลดใหม่ แถวในฟอร์มจะได้ตรงกับรายการล่าสุด
            if($('#view_month').children().length > 0){
                view_month(update_id);
            }
        }
        function rentItemRequest(url, data, okMessage){
            $.ajax({
                url: url,
                type: 'POST',
                data: $.extend({ _token: '{{ csrf_token() }}' }, data),
                success: function(res) {
                    if(res.status){
                        Swal.fire(okMessage, '', 'success');
                        afterRentItemChanged();
                    }else{
                        Swal.fire(res.message || 'เกิดข้อผิดพลาด', '', 'error');
                    }
                },
                error: function(err) {
                    Swal.fire('เกิดข้อผิดพลาด', '', 'error');
                    console.error(err);
                }
            });
        }
        function storeRentItem(){
            var name = $('#new_rent_item_name').val();
            rentItemRequest("{{ $page_url }}/items/store", { name: name }, 'เพิ่มรายการเรียบร้อยแล้ว');
        }
        function updateRentItem(id){
            var name = $('.rent-item-name[data-id="'+id+'"]').val();
            rentItemRequest("{{ $page_url }}/items/update/"+id, { name: name }, 'แก้ไขรายการเรียบร้อยแล้ว');
        }
        function deleteRentItem(id){
            Swal.fire({
                title: 'ยืนยันการดำเนินการ?',
                text: 'ต้องการลบรายการค่าเช่านี้ของสาขา หรือไม่?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'ตกลง',
                cancelButtonText: 'ยกเลิก'
            }).then((result) => {
                if (result.isConfirmed) {
                    rentItemRequest("{{ $page_url }}/items/delete/"+id, {}, 'ลบรายการเรียบร้อยแล้ว');
                }
            });
        }

        $('#update_room_day').on('submit', function(event) {
            event.preventDefault(); // ป้องกันการส่งฟอร์มปกติ
            if(!this.checkValidity()) {
                // ถ้าฟอร์มไม่ถูกต้อง
                this.reportValidity();
                return console.log('ฟอร์มไม่ถูกต้อง');
            }
            if(update_id == 'all'){
                var update_ids = [];
                
                // ตรวจสอบ checkbox ที่ถูกเลือก
                $('input.ids:checked').each(function() {
                    update_ids.push($(this).val());
                });
                update_id = update_ids;
            }
            // return alert(123);
            Swal.fire({
                title: 'ยืนยันการดำเนินการ?',
                text: 'คุณต้องการแก้ไขค่าเช่ารายวัน หรือไม่?',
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
                        url: '{{$page_url}}/update/'+update_id, // เปลี่ยน URL เป็นจุดหมายที่ต้องการ
                        type: 'POST',
                        data: $(this).serialize(),
                        success: function(response) {
                            if(response == true){
                                Swal.fire('แก้ไขค่าเช่ารายวันเรียบร้อยแล้ว', '', 'success');
                                $('#editDayModal').modal('hide');
                                loadData(page);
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
        });
        
        
        $('#update_room_month').on('submit', function(event) {
            event.preventDefault(); // ป้องกันการส่งฟอร์มปกติ
            if(!this.checkValidity()) {
                // ถ้าฟอร์มไม่ถูกต้อง
                this.reportValidity();
                return console.log('ฟอร์มไม่ถูกต้อง');
            }
            if(update_id == 'all'){
                var update_ids = [];
                
                // ตรวจสอบ checkbox ที่ถูกเลือก
                $('input.ids:checked').each(function() {
                    update_ids.push($(this).val());
                });
                update_id = update_ids;
            }
            // return alert(123);
            Swal.fire({
                title: 'ยืนยันการดำเนินการ?',
                text: 'คุณต้องการแก้ไขค่าเช่ารายเดือน หรือไม่?',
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
                        url: '{{$page_url}}/update/'+update_id, // เปลี่ยน URL เป็นจุดหมายที่ต้องการ
                        type: 'POST',
                        data: $(this).serialize(),
                        success: function(response) {
                            if(response == true){
                                Swal.fire('แก้ไขค่าเช่ารายเดือนเรียบร้อยแล้ว', '', 'success');
                                $('#editMonthModal').modal('hide');
                                loadData(page);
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
        });
        
        $('#selectpickerBuilding').change(function() {
                var building = $(this).val();
                
                // เคลียร์ dropdown สำหรับตำบล
                $('#selectpickerFloor').empty().append('<option value="all"> &nbsp; &nbsp; ทุกชั้น &nbsp; &nbsp; </option>');

                if(building == 'all'){
                    $('#selectpickerFloor').prop('disabled', true);
                    $("#all_floor").prop('disabled', true)
                    return;
                }
                if (building) {
                    $.ajax({
                        url: '/get-floors/' + building,
                        type: 'GET',
                        success: function(data) {
                            $('#selectpickerFloor').prop('disabled', false);
                            data.forEach(function(floor) {
                                $('#selectpickerFloor').append('<option value="' + floor.id + '"> &nbsp; &nbsp; ' + floor.name + ' &nbsp; &nbsp; </option>');
                            });
                        }
                    });
                }
            });

        $('#selectpickerFloor').change(function() {
                let floor = $(this).val();
                if(floor == "all"){
                    $("#all_floor").prop('disabled', true)
                }else{
                    // alert(12);
                    $("#all_floor").prop('disabled', false)
                }
            });
        
        // window.onload = function() {
        //     $('#addserviceModal').modal('show');
        // };
        $('#bs-datepicker-format').datepicker({
            format: 'dd/mm/yyyy', // กำหนดรูปแบบวันที่
            autoclose: true,      // ปิด datepicker เมื่อเลือกวันที่
            todayHighlight: true  // ไฮไลต์วันที่ปัจจุบัน
        });
        $('#select2Position1').select2();

    </script>
    <script>
        $(document).ready(function() {
            $('input[type="radio"]').click(function() {
                var inputValue = $(this).attr("value");
                var targetBox = $("." + inputValue);
                $(".box").not(targetBox).hide();
                $(targetBox).show();
            });
        });
    </script>

</body>

</html>