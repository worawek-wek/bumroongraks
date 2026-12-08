<!doctype html>
<html lang="en" class="light-style layout-navbar-fixed layout-menu-fixed layout-compact" dir="ltr"
    data-theme="theme-default" data-assets-path="assets/" data-template="horizontal-menu-template">

<head>
    @include('layout/inc_header')
    <title>ภาพรวมจองรายวัน</title>
</head>
<style>
.table th { font-size: 12px; font-weight: bold; white-space: nowrap; }
.table td { font-size: 12px; padding-top: 8px; padding-bottom: 8px; white-space: nowrap; }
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
                                        {{-- หัวรายงาน --}}
                                        <div class="row g-3 justify-content-between align-items-center mb-2">
                                            <div class="col-sm-12">
                                                <h4 class="mb-0">
                                                    <i class="tf-icons ti ti-chart-pie-3 text-main ti-md"></i>
                                                    ภาพรวมจองรายวัน <span id="title-month"></span>
                                                </h4>
                                            </div>
                                        </div>

                                        {{-- การ์ดสรุปจำนวน --}}
                                        <div class="row g-3 pt-2">
                                            <div class="col-md-3 col-sm-6">
                                                <div class="deposit-stat-card p-4 h-100 d-flex justify-content-between align-items-center">
                                                    <div>
                                                        <h4 class="mb-1 fw-bold text-primary"><span id="stat-total">0</span> การจอง</h4>
                                                        <span class="text-muted">มีการจองทั้งหมด</span>
                                                    </div>
                                                    <span class="deposit-stat-icon bg-label-primary"><i class="ti ti-calendar-check ti-lg"></i></span>
                                                </div>
                                            </div>
                                            <div class="col-md-3 col-sm-6">
                                                <div class="deposit-stat-card p-4 h-100 d-flex justify-content-between align-items-center">
                                                    <div>
                                                        <h4 class="mb-1 fw-bold text-success"><span id="stat-checkin">0</span> การจอง</h4>
                                                        <span class="text-muted">เช็คอินทั้งหมด</span>
                                                    </div>
                                                    <span class="deposit-stat-icon bg-label-success"><i class="ti ti-login ti-lg"></i></span>
                                                </div>
                                            </div>
                                            <div class="col-md-3 col-sm-6">
                                                <div class="deposit-stat-card p-4 h-100 d-flex justify-content-between align-items-center">
                                                    <div>
                                                        <h4 class="mb-1 fw-bold text-warning"><span id="stat-checkout">0</span> การจอง</h4>
                                                        <span class="text-muted">เช็คเอ้าท์ทั้งหมด</span>
                                                    </div>
                                                    <span class="deposit-stat-icon bg-label-warning"><i class="ti ti-logout ti-lg"></i></span>
                                                </div>
                                            </div>
                                            <div class="col-md-3 col-sm-6">
                                                <div class="deposit-stat-card p-4 h-100 d-flex justify-content-between align-items-center">
                                                    <div>
                                                        <h4 class="mb-1 fw-bold text-danger"><span id="stat-cancel">0</span> การจอง</h4>
                                                        <span class="text-muted">ยกเลิกทั้งหมด</span>
                                                    </div>
                                                    <span class="deposit-stat-icon bg-label-danger"><i class="ti ti-x ti-lg"></i></span>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- การ์ดสรุปยอดเงิน --}}
                                        <div class="row g-3 pt-3">
                                            <div class="col-md-4">
                                                <div class="deposit-stat-card p-4 h-100 d-flex justify-content-between align-items-center">
                                                    <div>
                                                        <h4 class="mb-1 fw-bold text-primary"><span id="sum-net">0</span> บาท</h4>
                                                        <span class="text-muted">รายรับการจองทั้งหมด</span>
                                                    </div>
                                                    <span class="deposit-stat-icon bg-label-primary"><i class="ti ti-cash ti-lg"></i></span>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="deposit-stat-card p-4 h-100 d-flex justify-content-between align-items-center">
                                                    <div>
                                                        <h4 class="mb-1 fw-bold text-success"><span id="sum-paid">0</span> บาท</h4>
                                                        <span class="text-muted">ชำระเงินแล้ว</span>
                                                    </div>
                                                    <span class="deposit-stat-icon bg-label-success"><i class="ti ti-circle-check ti-lg"></i></span>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="deposit-stat-card p-4 h-100 d-flex justify-content-between align-items-center">
                                                    <div>
                                                        <h4 class="mb-1 fw-bold text-danger"><span id="sum-balance">0</span> บาท</h4>
                                                        <span class="text-muted">ค้างชำระ</span>
                                                    </div>
                                                    <span class="deposit-stat-icon bg-label-danger"><i class="ti ti-alert-circle ti-lg"></i></span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="card-datatable table-responsive">
                                        <div id="DataTables_Table_0_wrapper" class="dataTables_wrapper dt-bootstrap5 no-footer">
                                            <div class="card-header border-top rounded-0 py-3 d-flex flex-column align-items-stretch">
                                                {{-- แถวบน: ค้นหา / สถานะ / การชำระ --}}
                                                <div class="d-flex flex-wrap align-items-center gap-2 mb-3 w-100">
                                                    <input type="text" name="search" class="form-control p_search" style="width:430px;" placeholder="ค้นหาตามหมายเลขห้อง, ชื่อผู้จอง, เลขที่บิล" onkeyup='loadData("{{$page_url}}/datatable")'>
                                                    <label class="mb-0 ms-1 me-1 text-nowrap">สถานะ :</label>
                                                    <select name="status" class="form-select p_search" style="width:140px;" onchange='loadData("{{$page_url}}/datatable")'>
                                                        <option value="">ทั้งหมด</option>
                                                        <option value="wait">รอเช็คอิน</option>
                                                        <option value="checkin">เช็คอิน</option>
                                                        <option value="checkout">เช็คเอ้าท์</option>
                                                        <option value="cancel">ยกเลิก</option>
                                                    </select>
                                                    <label class="mb-0 ms-1 me-1 text-nowrap">การชำระ :</label>
                                                    <select name="payment_status" class="form-select p_search" style="width:140px;" onchange='loadData("{{$page_url}}/datatable")'>
                                                        <option value="">ทั้งหมด</option>
                                                        <option value="paid">ชำระแล้ว</option>
                                                        <option value="unpaid">ค้างชำระ</option>
                                                    </select>
                                                </div>
                                                {{-- แถวล่าง: Show (ซ้าย) / เดือน-พิมพ์-Excel (ขวา) --}}
                                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 w-100">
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
                                                        {{-- เลือกดูตามวันที่ + เดือน + ช่วงวันที่ในเดือนนั้น (ReportController::daily_booking_range) --}}
                                                        <label class="mb-0 text-nowrap">เลือกดูตามวันที่ :</label>
                                                        <select name="date_type" class="form-select p_search" style="width:150px;" onchange='loadData("{{$page_url}}/datatable")'>
                                                            <option value="">ทั้งหมด</option>
                                                            <option value="checkin">วันที่เข้าพัก</option>
                                                            <option value="checkout">วันที่ออก</option>
                                                            <option value="booking">วันที่จอง</option>
                                                        </select>
                                                        <input type="month" name="month" id="db-month" class="form-control p_search" style="width:200px;" value="{{ date('Y-m') }}" onchange='syncDateRange(true); loadData("{{$page_url}}/datatable")'>
                                                        <span class="text-nowrap">แสดงตั้งแต่วันที่</span>
                                                        <input type="date" name="date_from" id="db-date-from" class="form-control p_search" style="width:190px;" value="{{ date('Y-m-01') }}" onchange='syncDateRange(false); loadData("{{$page_url}}/datatable")'>
                                                        <span class="text-nowrap">ถึง</span>
                                                        <input type="date" name="date_to" id="db-date-to" class="form-control p_search" style="width:190px;" value="{{ date('Y-m-t') }}" onchange='syncDateRange(false); loadData("{{$page_url}}/datatable")'>
                                                        <button class="btn btn-label-primary waves-effect waves-light text-nowrap" type="button" onclick="printPdf()">
                                                            <i class="ti ti-file-upload me-1"></i>พิมพ์
                                                        </button>
                                                        <button class="btn btn-label-warning waves-effect waves-light text-nowrap" type="button" onclick="export_excel()">
                                                            <i class="ti ti-upload me-1"></i>ดาวน์โหลด Excel
                                                        </button>
                                                    </div>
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
            } else {
                $('#title-month').text('');
            }
        }
        // ช่วงวันที่ต้องอยู่ในเดือนที่เลือก: เปลี่ยนเดือน → รีเซ็ตเป็นวันแรก-วันสุดท้ายของเดือน; วันเริ่ม > วันสิ้นสุด → สลับ
        //   ช่อง type="date" ถูก inc_js (initDateInputs) แปลงเป็น datepicker แสดง dd/mm/yyyy — ค่าจริง (yyyy-mm-dd) อยู่ใน hidden ชื่อเดียวกัน
        const isoToDmy = iso => { const p = (iso || '').split('-'); return p.length === 3 ? p[2] + '/' + p[1] + '/' + p[0] : ''; };
        function dbDateGet(name) {
            const $h = $('input[type=hidden][name="' + name + '"]');
            return $h.length ? $h.val() : $('input[name="' + name + '"]').val();
        }
        function dbDateSet(name, visibleId, iso, first, last) {
            const $vis = $('#' + visibleId);
            const $h = $('input[type=hidden][name="' + name + '"]');
            if ($h.length) {
                $h.val(iso);
                $vis.val(isoToDmy(iso));
                if ($vis.data('datepicker')) {
                    // ห้าม datepicker('update', date) — แบบมีอาร์กิวเมนต์ยิง change → onchange เรียกซ้ำวนไม่จบ; แบบไม่มีอาร์กิวเมนต์อ่านค่าจากช่อง ไม่ยิง change
                    $vis.datepicker('setStartDate', first ? isoToDmy(first) : false);
                    $vis.datepicker('setEndDate', last ? isoToDmy(last) : false);
                    $vis.datepicker('update');
                }
            } else { // ยังไม่ถูกแปลง → ช่อง date ปกติ
                $vis.val(iso).attr({min: first || null, max: last || null});
            }
        }
        function syncDateRange(resetToMonth) {
            const month = $('#db-month').val();
            let from = dbDateGet('date_from'), to = dbDateGet('date_to');
            if (!month) {
                dbDateSet('date_from', 'db-date-from', from, null, null);
                dbDateSet('date_to', 'db-date-to', to, null, null);
                return;
            }
            const [y, m] = month.split('-').map(Number);
            const first = month + '-01';
            const last  = month + '-' + String(new Date(y, m, 0).getDate()).padStart(2, '0');
            const inMonth = d => d && d >= first && d <= last;
            if (resetToMonth || !inMonth(from)) from = first;
            if (resetToMonth || !inMonth(to))   to = last;
            if (from > to) { const t = from; from = to; to = t; }
            dbDateSet('date_from', 'db-date-from', from, first, last);
            dbDateSet('date_to', 'db-date-to', to, first, last);
        }
        function collectSearch(){
            $('.p_search').each(function() { searchData[$(this).attr('name')] = $(this).val(); });
        }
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
        $(function(){ syncDateRange(false); updateTitleMonth(); loadData(page); });
    </script>
</body>
</html>
