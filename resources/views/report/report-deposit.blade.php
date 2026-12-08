<!doctype html>

<html lang="en" class="light-style layout-navbar-fixed layout-menu-fixed layout-compact" dir="ltr"
    data-theme="theme-default" data-assets-path="assets/" data-template="horizontal-menu-template">

<head>
    @include('layout/inc_header')
    <title>รายงานเงินประกัน</title>
</head>
<style>
.table th {
    font-size: 11px;
    font-weight: bold;
}
.table td {
    font-size: 11px;
    padding-top: 5px;
    padding-bottom: 5px;
}
.deposit-stat-card {
    border: 1px solid #e7e7eb;
    border-radius: 10px;
}
.deposit-stat-icon {
    width: 56px;
    height: 56px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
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
                        <h4 class="mb-0"><i class="tf-icons ti ti-chart-pie-3 text-main ti-md"></i> รายงานเงินประกัน</h4> {{-- หัวเรื่องหน้า (inc_js จัดตำแหน่ง/ระยะให้) --}}
                        <div class="row">
                            <div class="col-sm-12">
                                <div class="card mb-3">
                                    <div class="card-header" id="page_header">
                                        {{-- หัวรายงาน + การ์ดสรุป โหลดผ่าน AJAX (summary) --}}
                                    </div>

                                    <div class="card-datatable table-responsive">
                                        <div id="DataTables_Table_0_wrapper" class="dataTables_wrapper dt-bootstrap5 no-footer">
                                            <div class="card-header border-top rounded-0 py-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
                                                <div class="dataTables_length d-none">
                                                    <label class="d-flex align-items-center mb-0">Show
                                                        <select name="limit" onchange='loadData("{{$page_url}}/datatable")' class="form-select ms-2 p_search" style="width:80px">
                                                            <option value="15">15</option>
                                                            <option value="25">25</option>
                                                            <option value="50">50</option>
                                                            <option value="100">100</option>
                                                        </select>
                                                    </label>
                                                </div>
                                                <div class="d-flex flex-wrap align-items-center gap-2">
                                                    <input type="month" name="month" class="form-control p_search" style="width:160px;" onchange='loadData("{{$page_url}}/datatable")' value="{{ date('Y-m') }}">
                                                    <label class="mb-0 ms-2 me-1 text-nowrap">สถานะ :</label>
                                                    <select name="status" class="form-select p_search" style="width:150px;" onchange='loadData("{{$page_url}}/datatable")'>
                                                        <option value="all">ทั้งหมด</option>
                                                        <option value="renting">เช่าอยู่</option>
                                                        <option value="notice">แจ้งย้ายออก</option>
                                                        <option value="moved">ย้ายออก</option>
                                                    </select>
                                                    <button class="btn btn-label-primary waves-effect waves-light text-nowrap" type="button" onclick="printPdf()">
                                                        <i class="ti ti-file-upload me-1"></i>พิมพ์
                                                    </button>
                                                    <button class="btn btn-label-warning waves-effect waves-light text-nowrap" type="button" onclick="export_excel()">
                                                        <i class="ti ti-upload me-1"></i>ดาวน์โหลด Excel
                                                    </button>
                                                </div>
                                            </div>
                                            <div id="table-data"></div>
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
        <div class="drag-target"></div>
    </div>
    @include('layout/inc_js')
</body>
<iframe id="print-iframe" style="display: none;"></iframe>
</html>
<script>
    var page = "{{$page_url}}/datatable";
    var searchData = {};
    loadData(page);
    summary();

    function collectSearch(){
        $('.p_search').each(function() {
            searchData[$(this).attr('name')] = $(this).val();
        });
    }

    function loadData(pages){
        collectSearch();
        page = pages;
        $.ajax({
            type: "GET",
            url: pages,
            data: searchData,
            success: function(data) {
                $("#table-data").html(data);
                summary();
            }
        });
    }

    function summary(){
        collectSearch();
        $.ajax({
            type: "GET",
            url: "{{ $page_url }}/summary",
            data: searchData,
            success: function(data) {
                $('#page_header').html(data);
            }
        });
    }

    function export_excel() {
        collectSearch();
        const queryString = new URLSearchParams(searchData).toString();
        window.open('{{$page_url}}/excel?' + queryString, '_blank');
    }

    function printPdf() {
        collectSearch();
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
</script>
