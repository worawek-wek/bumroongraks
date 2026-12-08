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
    border: 1px solid black
}
.table td {
    padding-top: 14px;
    padding-bottom: 14px;
}
/* การ์ดสรุปด้านบน (4 ใบ) */
.mb-stat-card { border: 1px solid rgba(0,0,0,.08); box-shadow: none; }
.mb-stat-card .card-body { min-height: 125px; }
.mb-stat-icon {
    width: 80px; height: 80px; border-radius: 50%; flex-shrink: 0;
    display: inline-flex; align-items: center; justify-content: center;
}
.mb-stat-icon i { font-size: 28px; }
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
                                        <div class="row g-3 justify-content-between mb-4">
                                            <div class="col-sm-12">
                                                <h4 class="mb-0">
                                                    <i class="tf-icons ti ti-chart-pie-3 text-main ti-md"></i>
                                                    รายงานจองรายเดือน
                                                </h4>
                                            </div>
                                            {{-- การ์ดสรุป 4 ใบแถวเดียว: จองทั้งหมด / ยกเลิก / รับมัดจำ / คืนมัดจำ (ค่าจาก report-monthlyBooking-table) --}}
                                            <div class="col-xl-3 col-md-6">
                                                <div class="card h-100 mb-stat-card">
                                                    <div class="card-body d-flex justify-content-between align-items-center">
                                                        <div>
                                                            <h4 class="mb-3 fw-bold text-primary"><span id="all-booking">0</span> การจอง</h4>
                                                            <span class="text-body">มีการจองทั้งหมด</span>
                                                        </div>
                                                        <span class="mb-stat-icon bg-label-primary"><i class="ti ti-calendar-check"></i></span>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-xl-3 col-md-6">
                                                <div class="card h-100 mb-stat-card">
                                                    <div class="card-body d-flex justify-content-between align-items-center">
                                                        <div>
                                                            <h4 class="mb-3 fw-bold text-danger"><span id="all-booking-cancel">0</span> การจอง</h4>
                                                            <span class="text-body">ถูกยกเลิกการจองทั้งหมด</span>
                                                        </div>
                                                        <span class="mb-stat-icon bg-label-danger"><i class="ti ti-calendar-x"></i></span>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-xl-3 col-md-6">
                                                <div class="card h-100 mb-stat-card">
                                                    <div class="card-body d-flex flex-column justify-content-between">
                                                        <div><span class="badge rounded-pill bg-success mb-3">รับค่ามัดจำการจองทั้งหมด</span></div>
                                                        <div class="d-flex justify-content-between align-items-end">
                                                            <h4 class="mb-0 fw-bold text-success"><span id="booking-in-total">0</span> บาท</h4>
                                                            <a href="javascript:void(0)" class="text-body text-decoration-underline" data-bs-toggle="modal" data-bs-target="#bookingInModal">ดูรายละเอียด</a>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-xl-3 col-md-6">
                                                <div class="card h-100 mb-stat-card">
                                                    <div class="card-body d-flex flex-column justify-content-between">
                                                        <div><span class="badge rounded-pill bg-danger mb-3">คืนมัดจำการจองทั้งหมด</span></div>
                                                        <div class="d-flex justify-content-between align-items-end">
                                                            <h4 class="mb-0 fw-bold text-danger"><span id="booking-out-total">0</span> บาท</h4>
                                                            <a href="javascript:void(0)" class="text-body text-decoration-underline" data-bs-toggle="modal" data-bs-target="#bookingOutModal">ดูรายละเอียด</a>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="card-datatable table-responsive">
                                        <div id="DataTables_Table_0_wrapper"
                                            class="dataTables_wrapper dt-bootstrap5 no-footer">
                                            <div
                                                class="card-header d-flex border-top rounded-0 flex-wrap py-0 flex-column flex-md-row align-items-start">
                                                <div class="me-5 ms-n4 pe-5 mb-n6 mb-md-0">

                                                    <!-- <label><input type="search" class="form-control"
                                                                placeholder="Search Product"
                                                                aria-controls="DataTables_Table_0"></label> -->
                                                    <div class="dataTables_length d-none mx-n2 ms-2"
                                                        id="DataTables_Table_0_length">
                                                        <label>Show
                                                            <select name="limit" onchange='loadData("{{$page_url}}/datatable")'
                                                                aria-controls="DataTables_Table_0" class="form-select p_search">
                                                                <option value="7">7</option>
                                                                <option value="10">10</option>
                                                                <option value="20">20</option>
                                                                <option value="50">50</option>
                                                                <option value="70">70</option>
                                                                <option value="100">100</option>
                                                            </select>
                                                        </label>
                                                    </div>
                                                </div>
                                                <div
                                                    class="d-flex justify-content-start justify-content-md-end align-items-baseline">
                                                    <div
                                                        class="dt-action-buttons d-flex flex-column align-items-start align-items-sm-center justify-content-sm-center pt-0 gap-sm-2 gap-sm-0 flex-sm-row">
                                                        <div id="DataTables_Table_0_filter"
                                                            class="dataTables_filter mx-n2 me-2">
                                                            <input type="month" name="month" class="form-control p_search" onchange='loadData("{{$page_url}}/datatable")' value="{{ date('Y-m') }}">
                                                        </div>
                                                        <div class="dt-buttons btn-group flex-wrap d-flex mb-6 mb-sm-0">

                                                            <button
                                                                class="btn btn-secondary add-new btn-label-primary me-2 ms-sm-0 waves-effect waves-light"
                                                                tabindex="0" aria-controls="DataTables_Table_0"
                                                                type="button"
                                                                onclick="printPdf()">
                                                                <span>
                                                                    <i class="ti ti-file-upload me-0 me-sm-1"></i>
                                                                    <span class="d-none d-sm-inline-block">พิมพ์
                                                                    </span>
                                                                </span>
                                                            </button>
                                                            <div class="btn-group">
                                                                <button
                                                                    class="btn btn-success buttons-collection  btn-label-warning waves-effect waves-light"
                                                                    tabindex="0" aria-controls="DataTables_Table_0"
                                                                    type="button" aria-haspopup="dialog"
                                                                    aria-expanded="false"
                                                                    onclick="exportExcel()">
                                                                    <span><i class="ti ti-upload me-1"></i>ดาวน์โหลด
                                                                        Excel
                                                                    </span>
                                                                </button>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div id="loadData">

                                            </div>
                                            <div style="width: 1%;"></div>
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
    <!-- / Layout wrapper -->
    {{-- รายละเอียด รับ/คืน ค่ามัดจำการจอง แยกตามพนักงาน (เนื้อหาเติมจาก report-monthlyBooking-table) --}}
    @foreach (['In' => 'รับค่ามัดจำการจองทั้งหมด', 'Out' => 'คืนค่ามัดจำการจองทั้งหมด'] as $bk => $btitle)
        <div class="modal fade" id="booking{{ $bk }}Modal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
                <div class="modal-content">
                    <div class="modal-header border-bottom">
                        <h5 class="modal-title">{{ $btitle }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body" id="booking{{ $bk }}Body"></div>
                </div>
            </div>
        </div>
    @endforeach
    <iframe id="print-iframe" style="display: none;"></iframe>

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
                    $("#loadData").html(data);
                }
            });
            // alert(page);
        }
        
        function printPdf() {

            $('.p_search').each(function () {
                var inputName = $(this).attr('name');
                var inputValue = $(this).val();
                searchData[inputName] = inputValue;
            });

            $.ajax({
                url: '/pdf/{{$page_url}}',
                type: 'GET',
                data: searchData,
                success: function(html) {
                    const iframe = document.getElementById('print-iframe');
                    const doc = iframe.contentWindow.document;
                    doc.open();
                    doc.write(html);
                    doc.close();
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
        function exportExcel() {

            $('.p_search').each(function () {
                var inputName = $(this).attr('name');
                var inputValue = $(this).val();
                searchData[inputName] = inputValue;
            });

            // แปลงเป็น query string
            const queryString = new URLSearchParams(searchData).toString();

            // สร้าง URL พร้อมพารามิเตอร์
            const targetUrl = `/{{$page_url}}/excel?${queryString}`;

            // เปิด URL ใหม่ (แท็บใหม่)
            window.open(targetUrl, '_blank');
        }
    </script>
</body>

</html>