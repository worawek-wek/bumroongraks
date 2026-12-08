<!doctype html>

<html lang="en" class="light-style layout-navbar-fixed layout-menu-fixed layout-compact" dir="ltr"
    data-theme="theme-default" data-assets-path="assets/" data-template="horizontal-menu-template">

<head>
    @include('layout/inc_header')
    <title>รายงานความเคลื่อนไหวอุปกรณ์</title>
</head>
<style>
.table th {
    font-size: 12px;
    font-weight: bold;
}
.table td {
    font-size: 12px;
    padding-top: 8px;
    padding-bottom: 8px;
}
.eq-filter-row th { background: #f8f8fa; }
.eq-filter-row .form-control { font-size: 12px; min-width: 70px; font-weight: normal; }
.eq-filter-row th:first-child .form-control { min-width: 105px; } /* ช่องวันที่ (ปฏิทิน dd/mm/yyyy) */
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
                        <h4 class="mb-0"><i class="tf-icons ti ti-chart-pie-3 text-main ti-md"></i> รายงานความเคลื่อนไหวอุปกรณ์</h4> {{-- หัวเรื่องหน้า (inc_js จัดตำแหน่ง/ระยะให้) --}}
                        <div class="row">
                            <div class="col-sm-12">
                                <div class="card mb-3">
                                    <div class="card-header" id="page_header">
                                        {{-- หัวรายงาน + การ์ดสรุป โหลดผ่าน AJAX (summary) --}}
                                    </div>

                                    <div class="card-datatable table-responsive">
                                        <div id="DataTables_Table_0_wrapper" class="dataTables_wrapper dt-bootstrap5 no-footer">
                                            <div class="card-header border-top rounded-0 py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                                                <div class="dataTables_length d-none">
                                                    <label class="d-flex align-items-center mb-0">Show
                                                        <select name="limit" onchange='loadData("{{$page_url}}/datatable")' class="form-select ms-2 p_search" style="width:80px">
                                                            <option value="15">15</option>
                                                            <option value="25">25</option>
                                                            <option value="50">50</option>
                                                            <option value="100">100</option>
                                                            <option value="all">ทั้งหมด</option>
                                                        </select>
                                                    </label>
                                                </div>
                                                <div class="d-flex flex-wrap align-items-center gap-2">
                                                    <input type="month" name="month" class="form-control p_search" style="width:210px;" onchange='loadData("{{$page_url}}/datatable")' value="{{ date('Y-m') }}">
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
        // ช่อง filter อยู่ในตารางที่โหลดใหม่ทุกครั้ง → จำช่อง/ตำแหน่งเคอร์เซอร์ไว้ แล้วโฟกัสกลับหลังโหลด
        var focused = document.activeElement && $(document.activeElement).hasClass('eq-col-filter')
            ? { name: document.activeElement.name, pos: document.activeElement.selectionStart } : null;
        $.ajax({
            type: "GET",
            url: pages,
            data: searchData,
            success: function(data) {
                $("#table-data").html(data);
                if (focused) {
                    var el = $('#table-data .eq-col-filter[name="' + focused.name + '"]')[0];
                    if (el) { el.focus(); try { el.setSelectionRange(focused.pos, focused.pos); } catch (e) {} }
                }
                summary();
            }
        });
    }

    // filter รายคอลัมน์: พิมพ์แล้วรอ 400ms ค่อยโหลด (กันยิงทุกตัวอักษร)
    var eqFilterTimer = null;
    $(document).on('input', '.eq-col-filter', function () {
        clearTimeout(eqFilterTimer);
        eqFilterTimer = setTimeout(function () { loadData(page); }, 400);
    });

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
