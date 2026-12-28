<!doctype html>

<html lang="en" class="light-style layout-navbar-fixed layout-menu-fixed layout-compact" dir="ltr"
    data-theme="theme-default" data-assets-path="assets/" data-template="horizontal-menu-template">

<head>
    @include('layout/inc_header')
    <title>Dashboard - CRM | Vuexy - Bootstrap Admin Template</title>
</head>
<style>
.table th {
    font-size: 15px;
    font-weight: bold;
}
.table td {
    padding-top: 14px;
    padding-bottom: 14px;
}
.modalHeadDecor .modal-header {
    padding: 0;
}
.noti-type-tab {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 16px;
    border: 1.5px solid var(--tab-color);
    border-radius: 999px;
    background: #fff;
    color: var(--tab-color);
    font-weight: 600;
    cursor: pointer;
    transition: all .15s ease;
}
.noti-type-tab:hover {
    background: color-mix(in srgb, var(--tab-color) 10%, #fff);
}
.noti-type-tab.active {
    background: var(--tab-color);
    color: #fff;
    box-shadow: 0 2px 6px color-mix(in srgb, var(--tab-color) 40%, transparent);
}
.noti-type-count {
    min-width: 22px;
    padding: 0 7px;
    border-radius: 999px;
    font-size: 12px;
    line-height: 20px;
    text-align: center;
    background: color-mix(in srgb, var(--tab-color) 15%, #fff);
    color: var(--tab-color);
}
.noti-type-tab.active .noti-type-count {
    background: rgba(255,255,255,.25);
    color: #fff;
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
                                    <div class="card-header border-bottom border-bottom">
                                        <div class="row g-3 justify-content-between">
                                            <div class="col-sm-12">
                                                <h4 class="mb-0">
                                                    <i class="tf-icons ti ti-copy text-main ti-md me-2"></i>
                                                    การแจ้ง
                                                </h4>
                                            </div>
                                            <div class="col-sm-12">
                                                <div class="row">
                                                        <div class="input-group input-group-merge">
                                                            <span class="input-group-text" id="basic-addon-search31"><i class="ti ti-search"></i></span>
                                                            <input
                                                            name="search"
                                                            type="text"
                                                            class="form-control p_search"
                                                            placeholder="ค้นหาคีเวิร์ดที่ต้องการ"
                                                            aria-label="ค้นหาคีเวิร์ดที่ต้องการ"
                                                            aria-describedby="basic-addon-search31" />
                                                        </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="card-body">
                                        {{-- แท็บประเภทการแจ้ง — กดแล้วกรองตารางตามประเภท (ค่าเก็บใน hidden noti_type ส่งไปกับ loadData) --}}
                                        <input type="hidden" name="noti_type" class="p_search" value="">
                                        <div class="noti-type-tabs d-flex flex-wrap gap-2 px-3 pt-3">
                                            <button type="button" class="noti-type-tab active" data-type="" style="--tab-color: #54BAB9;">
                                                <i class="ti ti-list"></i> ทั้งหมด
                                                <span class="noti-type-count">{{ $type_counts->sum() }}</span>
                                            </button>
                                            @foreach (\App\Models\Notificate::allowedTypeList() as $nt_value => $nt)
                                                <button type="button" class="noti-type-tab" data-type="{{ $nt_value }}" style="--tab-color: {{ $nt['color'] }};">
                                                    @include('partials.notificate-icon', ['type' => $nt_value])
                                                    {{ $nt['label'] }}
                                                    <span class="noti-type-count">{{ $type_counts[$nt_value] ?? 0 }}</span>
                                                </button>
                                            @endforeach
                                        </div>
                                        {{-- กรองสถานะ: รอช่างอนุมัติ → อนุมัติ → เสร็จสิ้น / ยกเลิก (ค่าเก็บใน hidden noti_status) --}}
                                        <div class="d-flex align-items-center gap-2 px-3 pt-3">
                                            <label class="mb-0 text-nowrap" for="notiStatusSelect">สถานะ</label>
                                            <select id="notiStatusSelect" name="noti_status" class="form-select p_search" style="width: auto; min-width: 200px;">
                                                <option value="">ทุกสถานะ ({{ $status_counts->sum() }})</option>
                                                @foreach (\App\Models\Notificate::STATUSES as $st_value => $st)
                                                    <option value="{{ $st_value }}">{{ $st['label'] }} ({{ $status_counts[$st_value] ?? 0 }})</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="tab-content p-0">
                                            <div class="tab-pane fade show active" id="navs-pills-top-home"
                                                role="tabpanel">
                                                <div class="row p-3">
                                                    <div class="col-lg-4">
                                                        <div class="d-flex align-items-center mb-2 mb-md-0">
                                                            <label class="">Show</label>
                                                            <select onchange='loadData("{{$page_url}}/datatable")' name="limit" class="form-select ms-2 me-2 p_search" style="width:100px">
                                                                <option value="5">5</option>
                                                                <option value="10">10</option>
                                                                <option value="15">15</option>
                                                                <option value="20">20</option>
                                                                <option value="100">100</option>
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-8 flex text-end" style="padding-right: unset !important;">
                                                        {{-- ซ่อนไว้ก่อน: ยังไม่มีระบบดาวน์โหลด Excel ของหน้าการแจ้ง (เดิมกดแล้วไม่เกิดอะไร)
                                                        <button
                                                                style="padding-right: 14px;padding-left: 14px;"
                                                                class="btn btn-success buttons-collection btn-warning waves-effect waves-light me-2"
                                                                tabindex="0" aria-controls="DataTables_Table_0"
                                                                type="button" aria-haspopup="dialog"
                                                                aria-expanded="false">
                                                                <span>
                                                                    <i class="ti ti-upload"></i>
                                                                    ดาวน์โหลด Excel
                                                                </span>
                                                        </button>
                                                        --}}
                                                        <button
                                                                style="padding-right: 14px;padding-left: 14px;margin-right: 0px;"
                                                                class="btn btn-success buttons-collection  btn-info waves-effect waves-light"
                                                                tabindex="0" aria-controls="DataTables_Table_0"
                                                                type="button" aria-haspopup="dialog"
                                                                aria-expanded="false" data-bs-toggle="modal" data-bs-target="#addserviceModal">
                                                            <span><i class="ti ti-plus"></i> เพิ่มการแจ้ง</span>
                                                        </button>
                                                    </div>
                                                </div>
                                                <div class="card-body px-0 pt-0">
                                                    <div class="tab-content p-0" id="pills-tabContent">
                                                        <div class="tab-pane fade show active" id="pills-profile" role="tabpanel"
                                                            aria-labelledby="pills-profile-tab" tabindex="0">

                                                            <div id="table-data">

                                                                {{-- ตารางอยู่ตรงนี้นะจ๊ะ --}}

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
    <!--add service  Modal -->
    <div class="modal fade modalHeadDecor" id="addserviceModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
            <div class="modal-content rounded-0">
                <div class="modal-header rounded-0">
                    <h5 class="modal-title" id="exampleModalLabel1">&nbsp;เพิ่มการแจ้งเตือน</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="insert_notificate">		
                    @csrf
                    <div class="modal-body">
                        <div class="row g-3 p-4">
                            @include('partials.notificate-type-radios')

                            <div class="col-sm-6">
                                <label for="" class="form-label">เลือกห้อง</label>
                                <select name="ref_room_id" id="select2Position1" class="select2 form-select form-select-lg" data-allow-clear="true">
                                    @foreach ($room as $ro)
                                        <option value="{{$ro->id}}">{{$ro->name}}</option>
                                    @endforeach
                                </select>
                            </div>

                            @include('partials.notificate-equipment-fields') {{-- แสดงเฉพาะแจ้งซ่อมแซม --}}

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
                                <input type="file" class="form-control mb-2" id="image_notificate" name="image_notificate" accept="image/*">
                                <div class="preview-container">
                                    <img id="preview_image_notificate" src="" alt="Preview 1" style="display: none; width:30%">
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
    {{-- data-bs-focus="false" กัน focus trap ของ BS5.3 ดึงโฟกัส/เลื่อนจอตอน Swal ยืนยันอนุมัติเปิด --}}
    <div class="modal fade modalHeadDecor" id="insurance" tabindex="-1" aria-hidden="true" data-bs-focus="false">
        <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
            <div class="modal-content rounded-0" id="viewNotificate"></div>
        </div>
    </div>
    
    <!--set rent Modal -->
    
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

        // แท็บประเภทการแจ้ง → ตั้งค่า noti_type แล้วโหลดตารางใหม่ (เริ่มหน้า 1)
        $(document).on('click', '.noti-type-tab', function () {
            $('.noti-type-tab').removeClass('active');
            $(this).addClass('active');
            $('input[name="noti_type"]').val($(this).data('type'));
            loadData("{{$page_url}}/datatable");
        });
        // select สถานะ → โหลดตารางใหม่ (ค่า noti_status ส่งไปกับ loadData ผ่าน class p_search)
        $(document).on('change', '#notiStatusSelect', function () {
            loadData("{{$page_url}}/datatable");
        });
        // ค้นหา (หน่วงเล็กน้อยระหว่างพิมพ์)
        var notiSearchTimer = null;
        $(document).on('input', 'input[name="search"].p_search', function () {
            clearTimeout(notiSearchTimer);
            notiSearchTimer = setTimeout(function () { loadData("{{$page_url}}/datatable"); }, 400);
        });

        // รายละเอียดการแจ้ง — ใช้ partial เดียวกับผังห้อง (room/notificate-detail ผ่าน notificate/view/{id})
        // เดิมเรียก notificate/{id} ซึ่งชน route notificate/{branch_id} (หน้า index ทั้งหน้า) จึงเปิดดูไม่ได้
        function view(id){
            $("#viewNotificate").html('<div class="p-5 text-center text-muted">กำลังโหลด...</div>');
            $.ajax({
                type: "GET",
                url: "/notificate/view/"+id,
                success: function(data) {
                    $("#viewNotificate").html(data);
                },
                error: function() {
                    $("#viewNotificate").html('<div class="p-5 text-center text-danger">โหลดข้อมูลไม่สำเร็จ</div>');
                }
            });
        }

        // ปุ่มอนุมัติ/เสร็จสิ้น/ยกเลิก ใน modal รายละเอียด = notiAction() กลาง (partials/notificate-alerts) → เสร็จแล้วโหลดตารางใหม่
        window.onNotificateChanged = function () { loadData(page); };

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
                    // FormData — ส่งรูปแนบได้ (เดิม serialize ส่งไฟล์ไม่ไป)
                    $.ajax({
                        url: '/notificate',
                        type: 'POST',
                        data: new FormData(this),
                        contentType: false,
                        processData: false,
                        success: function(response) {
                            if(response == true){
                                $('#insert_notificate')[0].reset();
                                $('#preview_image_notificate').hide();
                                Swal.fire('เพิ่มการแจ้งเรียบร้อยแล้ว', '', 'success');
                                $('#addserviceModal').modal('hide');
                                loadData(page);
                                window.loadNotiAlerts && window.loadNotiAlerts();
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

        function handleFileInput(fileInputId, previewId) {
            const fileInput = document.getElementById(fileInputId);
            const previewImage = document.getElementById(previewId);

            fileInput.addEventListener('change', function () {
                const file = fileInput.files[0];

                if (file) {
                    const reader = new FileReader();

                    reader.onload = function (e) {
                        previewImage.src = e.target.result;
                        previewImage.style.display = 'block';  // แสดงภาพพรีวิว
                    };

                    reader.readAsDataURL(file);
                } else {
                    previewImage.style.display = 'none'; // ซ่อนพรีวิวถ้าไม่ได้เลือกไฟล์
                }
            });
        }
        handleFileInput('image_notificate', 'preview_image_notificate');
        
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
</body>

</html>