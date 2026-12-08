<!doctype html>
<html lang="en" class="light-style layout-navbar-fixed layout-menu-fixed layout-compact" dir="ltr"
    data-theme="theme-default" data-assets-path="assets/" data-template="horizontal-menu-template">

<head>
    @include('layout/inc_header')
    <title>รายงานการยกเลิกบิล</title>
</head>
<style>
.table th { font-size: 12px; font-weight: bold; }
.table td { font-size: 12px; padding-top: 8px; padding-bottom: 8px; }
.table th, .table td { word-break: break-word; }
.deposit-stat-card { border: 1px solid #e7e7eb; border-radius: 10px; }
.deposit-stat-icon { width: 56px; height: 56px; display: flex; align-items: center; justify-content: center; border-radius: 50%; }
</style>

<body>
    <div class="layout-wrapper layout-navbar-full layout-horizontal layout-without-menu">
        <div class="layout-container">
            <div class="layout-page">
                @include('layout/inc_topmenu')
                <div class="content-wrapper">
                    @include('layout/inc_sidemenu') {{-- เมนูด้านบน (horizontal) --}}
                    <div class="container-xxl flex-grow-1 container-p-y">
                        <div class="row">
                            <div class="col-sm-12">
                                <div class="card mb-3">
                                    <div class="card-header">
                                        <div class="row g-3 justify-content-between align-items-center mb-2">
                                            <div class="col-sm-12">
                                                <h4 class="mb-0">
                                                    <i class="tf-icons ti ti-receipt-off text-main ti-md"></i>
                                                    รายงานการยกเลิกบิล <span id="title-month"></span>
                                                </h4>
                                            </div>
                                        </div>

                                        <div class="row g-3 pt-2">
                                            <div class="col-md-6">
                                                <div class="deposit-stat-card p-4 h-100 d-flex justify-content-between align-items-center">
                                                    <div>
                                                        <h4 class="mb-1 fw-bold text-danger"><span id="stat-count">0</span> รายการ</h4>
                                                        <span class="text-muted">จำนวนบิลที่ยกเลิก</span>
                                                    </div>
                                                    <span class="deposit-stat-icon bg-label-danger"><i class="ti ti-receipt-off ti-lg"></i></span>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="deposit-stat-card p-4 h-100 d-flex justify-content-between align-items-center">
                                                    <div>
                                                        <h4 class="mb-1 fw-bold text-primary"><span id="stat-amount">0</span> บาท</h4>
                                                        <span class="text-muted">มูลค่ารวมที่ยกเลิก</span>
                                                    </div>
                                                    <span class="deposit-stat-icon bg-label-primary"><i class="ti ti-cash-off ti-lg"></i></span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="card-datatable">
                                        <div id="DataTables_Table_0_wrapper" class="dataTables_wrapper dt-bootstrap5 no-footer">
                                            <div class="card-header border-top rounded-0 py-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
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
                                                    <input type="text" name="search" class="form-control p_search" style="width:250px;" placeholder="ค้นหาตามห้อง, ผู้เช่า, เลขที่บิล/ใบเสร็จ" onkeyup='loadData("{{$page_url}}/datatable")'>
                                                    <input type="month" name="month" class="form-control p_search" style="width:160px;" value="{{ date('Y-m') }}" onchange='loadData("{{$page_url}}/datatable")'>
                                                    <button class="btn btn-label-primary waves-effect waves-light text-nowrap" type="button" onclick="printPdf()">
                                                        <i class="ti ti-file-upload me-1"></i>พิมพ์
                                                    </button>
                                                    <button class="btn btn-label-warning waves-effect waves-light text-nowrap" type="button" onclick="export_excel()">
                                                        <i class="ti ti-upload me-1"></i>ดาวน์โหลด Excel
                                                    </button>
                                                </div>
                                            </div>
                                            <div id="loadData"></div>
                                            <div style="width: 1%;"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    @include('layout/inc_footer')
                    <div class="content-backdrop fade"></div>
                </div>
            </div>
        </div>
        <div class="layout-overlay layout-menu-toggle"></div>
        <div class="drag-target"></div>
    </div>
    <iframe id="print-iframe" style="display: none;"></iframe>
    @include('layout/inc_js')
    <script>
        var page = "{{$page_url}}/datatable";
        var searchData = {};
        const thaiMonths = ['','มกราคม','กุมภาพันธ์','มีนาคม','เมษายน','พฤษภาคม','มิถุนายน','กรกฎาคม','สิงหาคม','กันยายน','ตุลาคม','พฤศจิกายน','ธันวาคม'];

        function updateTitleMonth() {
            const month = $('input[name="month"]').val();
            if (month) {
                const [y, m] = month.split('-');
                $('#title-month').text('เดือน ' + thaiMonths[parseInt(m)] + '/' + y);
            } else { $('#title-month').text(''); }
        }
        function collectSearch(){ $('.p_search').each(function() { searchData[$(this).attr('name')] = $(this).val(); }); }
        function loadData(pages){
            collectSearch();
            page = pages;
            updateTitleMonth();
            $.ajax({ type: "GET", url: pages, data: searchData, success: function(data){ $("#loadData").html(data); } });
        }
        function export_excel() {
            collectSearch();
            window.open('/{{$page_url}}/excel?' + new URLSearchParams(searchData).toString(), '_blank');
        }
        function printPdf() {
            collectSearch();
            $.ajax({
                url: '/pdf/{{$page_url}}', type: 'GET', data: searchData,
                success: function(html){
                    const iframe = document.getElementById('print-iframe');
                    const doc = iframe.contentWindow.document;
                    doc.open(); doc.write(html); doc.close();
                    iframe.onload = function(){ iframe.contentWindow.focus(); iframe.contentWindow.print(); };
                },
                error: function(xhr){ alert('เกิดข้อผิดพลาด'); console.error(xhr.responseText); }
            });
        }
        $(function(){ updateTitleMonth(); loadData(page); });
    </script>
</body>
</html>
