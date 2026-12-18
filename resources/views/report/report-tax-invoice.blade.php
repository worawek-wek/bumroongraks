<!doctype html>
<html lang="en" class="light-style layout-navbar-fixed layout-menu-fixed layout-compact" dir="ltr"
    data-theme="theme-default" data-assets-path="assets/" data-template="horizontal-menu-template">

<head>
    @include('layout/inc_header')
    <title>รายงานใบกำกับภาษี</title>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<style>
/* ตารางแบบหน้าภาพรวม (report/view-overview): ไม่ตัดบรรทัด ตารางกว้างตามเนื้อหา เลื่อนซ้าย-ขวาได้ */
.table th { font-size: 15px; font-weight: bold; }
.table td { padding-top: 14px; padding-bottom: 14px; }
.tax-table th, .tax-table td { white-space: nowrap; }
.tax-table td.tax-remark { white-space: pre-line; min-width: 200px; }
.deposit-stat-card { border: 1px solid #e7e7eb; border-radius: 10px; }
.deposit-stat-icon { width: 56px; height: 56px; display: flex; align-items: center; justify-content: center; border-radius: 50%; }

/* แถบตัวกรอง: ป้ายทุกช่องสูงเท่ากัน + ช่องทุกแบบสูง 40px เท่ากัน (input / select / ปุ่มสลับ / ตัวเลือกเดือน / ปุ่ม Excel) */
.tax-filter { column-gap: 1rem; row-gap: .75rem; }
.tax-filter .tf-item > label.form-label { display: block; margin-bottom: .375rem; font-size: .8125rem; line-height: 1.25rem; white-space: nowrap; }
.tax-filter .form-control,
.tax-filter .form-select,
.tax-filter .btn-group > .btn,
.tax-filter .tf-action > .btn { height: 40px; }
.tax-filter .btn-group > .btn,
.tax-filter .tf-action > .btn { display: inline-flex; align-items: center; padding-top: 0; padding-bottom: 0; white-space: nowrap; }
/* ช่อง ‹ [เดือน] › (หน้าตาเดียวกับ analysis.partials.month-picker) ย่อให้สูง 40px เท่าช่องอื่น */
.month-pill{display:inline-flex;align-items:center;gap:4px;height:40px;padding:3px;box-sizing:border-box;border-radius:999px;background:rgba(115,103,240,.08);border:1px solid rgba(115,103,240,.18)}
.month-pill-btn{width:32px;height:32px;border:0;border-radius:50%;background:transparent;color:var(--bs-primary,#7367f0);display:inline-flex;align-items:center;justify-content:center;transition:background .15s}
.month-pill-btn:hover{background:#fff;box-shadow:0 1px 4px rgba(0,0,0,.08)}
.month-pill-field{display:inline-flex;align-items:center;gap:10px;height:32px;margin:0;padding:0 14px;border-radius:999px;background:#fff;box-shadow:0 1px 4px rgba(0,0,0,.06);cursor:pointer;color:var(--bs-primary,#7367f0)}
.month-pill-field input{border:0;outline:0;background:transparent;font-weight:600;font-size:.9375rem;color:#444050;cursor:pointer;width:9.5em;padding:0}

/* ปฏิทินเลือกเดือน แบบหน้า analysis/monthly-rent (dashboard) — 4 คอลัมน์ ชื่อเดือนไม่ตัดบรรทัด */
.datepicker.dp-month-wide { width: 340px !important; padding: .75rem 1rem 1rem !important; }
.datepicker.dp-month-wide table { width: 100%; }
.datepicker.dp-month-wide .datepicker-switch { font-size: 1.05rem; font-weight: 600; }
.datepicker.dp-month-wide .datepicker-months td,
.datepicker.dp-month-wide .datepicker-years td,
.datepicker.dp-month-wide .datepicker-decades td { padding-top: .5rem; }
.datepicker.dp-month-wide .datepicker-months td span,
.datepicker.dp-month-wide .datepicker-years td span,
.datepicker.dp-month-wide .datepicker-decades td span {
    width: calc(25% - 8px) !important; height: 44px !important; line-height: 44px !important;
    margin: 4px !important; float: left; white-space: nowrap; font-size: .9rem; border-radius: .5rem;
}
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
                                                    <i class="tf-icons ti ti-chart-pie-3 text-main ti-md"></i>
                                                    รายงานใบกำกับภาษี
                                                </h4>
                                            </div>
                                        </div>

                                        {{-- ประเภทธุรกิจ (ตั้งค่าบิล) ไม่ใช่ "จดภาษีมูลค่าเพิ่มแล้ว" -> ไม่คิด VAT --}}
                                        @if (!$setting_bill->isVatRegistered())
                                            <div class="alert alert-warning d-flex align-items-start gap-2 mb-2" role="alert">
                                                <i class="ti ti-alert-triangle ti-md"></i>
                                                <div>
                                                    <strong>สาขานี้ยังไม่ได้จดภาษีมูลค่าเพิ่ม</strong>
                                                    (ประเภทธุรกิจ: {{ \App\Models\Setting_bill::typeOptions()[(int) $setting_bill->type] ?? 'ยังไม่ได้ตั้งค่า' }})
                                                    — รายงานนี้แสดงยอดโดยไม่คิดภาษีมูลค่าเพิ่ม (VAT = 0)
                                                    <br>ถ้าจด VAT แล้ว เปลี่ยนประเภทธุรกิจได้ที่ <a href="/setting/manage-bill">ตั้งค่าหอพัก &gt; จัดการบิล</a>
                                                </div>
                                            </div>
                                        @endif

                                        <div class="row g-3 pt-2">
                                            <div class="col-md-4">
                                                <div class="deposit-stat-card p-4 h-100 d-flex justify-content-between align-items-center">
                                                    <div>
                                                        <h4 class="mb-1 fw-bold text-info"><span id="stat-count">0</span> ใบ</h4>
                                                        <span class="text-muted">จำนวนใบกำกับภาษี</span>
                                                    </div>
                                                    <span class="deposit-stat-icon bg-label-info"><i class="ti ti-file-invoice ti-lg"></i></span>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="deposit-stat-card p-4 h-100 d-flex justify-content-between align-items-center">
                                                    <div>
                                                        <h4 class="mb-1 fw-bold text-warning"><span id="stat-vat">0.00</span> บาท</h4>
                                                        <span class="text-muted">ภาษีมูลค่าเพิ่มรวม</span>
                                                    </div>
                                                    <span class="deposit-stat-icon bg-label-warning"><i class="ti ti-receipt-tax ti-lg"></i></span>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="deposit-stat-card p-4 h-100 d-flex justify-content-between align-items-center">
                                                    <div>
                                                        <h4 class="mb-1 fw-bold text-primary"><span id="stat-total">0.00</span> บาท</h4>
                                                        <span class="text-muted">ยอดรวมทั้งสิ้น</span>
                                                    </div>
                                                    <span class="deposit-stat-icon bg-label-primary"><i class="ti ti-cash ti-lg"></i></span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="card-datatable">
                                        <div class="dataTables_wrapper dt-bootstrap5 no-footer">
                                            {{-- ตัวกรอง: ทุกช่องไม่บังคับ / เดือนใบกำกับ หรือ ช่วงวันที่ใบกำกับ อย่างใดอย่างหนึ่ง --}}
                                            <div class="card-header border-top rounded-0 py-3 d-flex flex-wrap align-items-end justify-content-between gap-3 tax-filter">
                                                <div class="d-flex flex-wrap align-items-end tax-filter">
                                                    <div class="tf-item">
                                                        <label class="form-label">ค้นหา</label>
                                                        <input type="text" name="search" class="form-control p_search" style="width:260px;" placeholder="ห้อง, เลขที่ใบเสร็จ/ใบแจ้งหนี้" onkeyup='loadData("{{$page_url}}/datatable")'>
                                                    </div>
                                                    {{-- ค้นหาตาม "ช่วงวันที่ใบกำกับ" หรือ "เดือนใบกำกับ" อย่างใดอย่างหนึ่ง (ทั้งคู่ดูวันที่ออกใบกำกับ) — แบบที่ซ่อนอยู่ไม่ถูกส่งไปกรอง (ดู collectSearch) --}}
                                                    <div class="tf-item">
                                                        <label class="form-label">ค้นหาตาม</label>
                                                        <div class="btn-group" role="group">
                                                            <input type="radio" class="btn-check" name="filter_mode" id="mode-date" value="date" checked onchange="switchFilterMode()">
                                                            <label class="btn btn-outline-primary" for="mode-date"><i class="ti ti-calendar me-1"></i>ช่วงวันที่ใบกำกับ</label>
                                                            <input type="radio" class="btn-check" name="filter_mode" id="mode-month" value="month" onchange="switchFilterMode()">
                                                            <label class="btn btn-outline-primary" for="mode-month"><i class="ti ti-calendar-month me-1"></i>เดือนใบกำกับ</label>
                                                        </div>
                                                    </div>
                                                    <div class="filter-mode tf-item d-none" data-mode="month">
                                                        <label class="form-label">เดือนที่ออกใบกำกับ</label>
                                                        {{-- ช่อง ‹ [เดือน] › แบบหน้าวิเคราะห์ค่าน้ำ / กดที่เดือน = ปฏิทินเลือกเดือนแบบหน้า analysis/monthly-rent
                                                             ค่าจริง yyyy-mm อยู่ใน hidden name="month" --}}
                                                        <div class="month-pill">
                                                            <button type="button" class="month-pill-btn" data-step="-1" title="เดือนก่อนหน้า"><i class="ti ti-chevron-left"></i></button>
                                                            <label class="month-pill-field" for="tax-month">
                                                                <i class="ti ti-calendar-month"></i>
                                                                <input type="text" id="tax-month" readonly>
                                                            </label>
                                                            <button type="button" class="month-pill-btn" data-step="1" title="เดือนถัดไป"><i class="ti ti-chevron-right"></i></button>
                                                        </div>
                                                        <input type="hidden" name="month" class="p_search" value="{{ date('Y-m') }}">
                                                    </div>
                                                    <div class="filter-mode d-flex flex-wrap align-items-end tax-filter" data-mode="date">
                                                        <div class="tf-item">
                                                            <label class="form-label">วันที่ใบกำกับ ตั้งแต่</label>
                                                            <input type="date" name="date_from" class="form-control p_search" style="width:180px;" value="{{ date('Y-m-01') }}" onchange='loadData("{{$page_url}}/datatable")'>
                                                        </div>
                                                        <div class="tf-item">
                                                            <label class="form-label">ถึง</label>
                                                            <input type="date" name="date_to" class="form-control p_search" style="width:180px;" value="{{ date('Y-m-t') }}" onchange='loadData("{{$page_url}}/datatable")'>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="tf-action">
                                                    <button class="btn btn-label-success waves-effect waves-light text-nowrap" type="button" onclick="exportTaxExcel()">
                                                        <i class="ti ti-file-spreadsheet me-1"></i>ดาวน์โหลด Excel
                                                    </button>
                                                </div>
                                            </div>
                                            <div id="loadData"></div>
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
        var loadXhr = null;

        // ช่องวันที่: inc_js ย้าย name + .p_search ไป hidden (ค่า yyyy-mm-dd) → อ่านจาก .p_search ได้ตรง ๆ
        // ส่งเฉพาะตัวกรองของโหมดที่เลือก (เดือนใบกำกับ หรือ ช่วงวันที่ใบกำกับ) — อีกโหมดไม่เกี่ยว
        function collectSearch() {
            searchData = {};
            const mode = $('input[name="filter_mode"]:checked').val();
            $('.p_search').each(function () {
                const box = $(this).closest('.filter-mode');
                if (box.length && box.data('mode') !== mode) return;
                searchData[$(this).attr('name')] = $(this).val() || '';
            });
        }
        function switchFilterMode() {
            const mode = $('input[name="filter_mode"]:checked').val();
            $('.filter-mode').each(function () {
                const on = $(this).data('mode') === mode;
                $(this).toggleClass('d-none', !on);
                if ($(this).hasClass('d-flex') || $(this).data('flex')) { $(this).data('flex', 1).toggleClass('d-flex', on); }
            });
            loadData("{{$page_url}}/datatable");
        }
        function validRange() {
            if (searchData.date_from && searchData.date_to && searchData.date_from > searchData.date_to) {
                Swal.fire('ช่วงวันที่ไม่ถูกต้อง', 'วันที่เริ่มต้องไม่เกินวันที่สิ้นสุด', 'warning');
                return false;
            }
            return true;
        }
        function loadData(pages) {
            collectSearch();
            if (!validRange()) return;
            page = pages;
            if (loadXhr) loadXhr.abort();
            loadXhr = $.ajax({ type: "GET", url: pages, data: searchData, success: function (data) { $("#loadData").html(data); } });
        }
        // พิมพ์ใบกำกับภาษีของใบเสร็จแถวนั้น
        function printTaxInvoice(receiptId) {
            $.ajax({
                url: '/pdf/{{$page_url}}', type: 'GET', data: { ref_receipt_id: receiptId },
                success: function (html) {
                    const iframe = document.getElementById('print-iframe');
                    const doc = iframe.contentWindow.document;
                    doc.open(); doc.write(html); doc.close();
                    setTimeout(() => { iframe.contentWindow.focus(); iframe.contentWindow.print(); }, 300); // รอ render
                },
                error: function (xhr) { Swal.fire('เกิดข้อผิดพลาด', '', 'error'); console.error(xhr.responseText); }
            });
        }
        // Excel — ใช้ตัวกรองชุดเดียวกับตาราง (ส่งเฉพาะช่องที่กรอก)
        function exportTaxExcel() {
            collectSearch();
            if (!validRange()) return;
            const params = new URLSearchParams();
            Object.keys(searchData).forEach(k => { if (searchData[k]) params.append(k, searchData[k]); });
            window.open('/{{$page_url}}/excel?' + params.toString(), '_self'); // ผ่าน window.open → ถามขอบเขตสาขา/โครงการ (partials.export-scope)
        }
        // ---------- ตัวเลือกเดือน (bootstrap-datepicker โหมดเดือน แบบหน้า analysis/monthly-rent) ----------
        const thMonths = ['มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
        function initTaxMonthPicker() {
            if (!jQuery.fn.datepicker) return;
            jQuery.fn.datepicker.dates['th-month'] = {
                days: ['อาทิตย์', 'จันทร์', 'อังคาร', 'พุธ', 'พฤหัสบดี', 'ศุกร์', 'เสาร์'],
                daysShort: ['อา', 'จ', 'อ', 'พ', 'พฤ', 'ศ', 'ส'],
                daysMin: ['อา', 'จ', 'อ', 'พ', 'พฤ', 'ศ', 'ส'],
                months: thMonths,
                monthsShort: ['มกรา', 'กุมภา', 'มีนา', 'เมษา', 'พฤษภา', 'มิถุนา', 'กรกฎา', 'สิงหา', 'กันยา', 'ตุลา', 'พฤศจิกา', 'ธันวา'],
                today: 'วันนี้', clear: 'ล้าง', format: 'MM/yyyy', titleFormat: 'MM yyyy', weekStart: 0
            };
            const $month = $('#tax-month'), $hidden = $('input[name="month"]');
            const cur = ($hidden.val() || '').split('-');
            $month.datepicker({
                language: 'th-month', format: 'MM yyyy',
                startView: 1, minViewMode: 1, maxViewMode: 2,
                autoclose: true, orientation: 'bottom left'
            });
            const dp = $month.data('datepicker');
            if (dp && dp.picker) dp.picker.addClass('dp-month-wide');
            if (cur.length === 2) $month.datepicker('update', new Date(+cur[0], +cur[1] - 1, 1));
            $month.on('changeDate', function (e) {
                if (!e.date) return;
                const ym = e.date.getFullYear() + '-' + String(e.date.getMonth() + 1).padStart(2, '0');
                if (ym === $hidden.val()) return;
                $hidden.val(ym);
                loadData(page);
            });
            // ปุ่ม ‹ › เลื่อนทีละเดือน (อัปเดตปฏิทิน → changeDate โหลดตารางให้)
            $('.month-pill-btn').on('click', function () {
                const p = ($hidden.val() || '').split('-');
                const d = (p.length === 2) ? new Date(+p[0], +p[1] - 1 + (+$(this).data('step')), 1) : new Date();
                $month.datepicker('setDate', new Date(d.getFullYear(), d.getMonth(), 1));
            });
        }
        $(function () { initTaxMonthPicker(); loadData(page); });
    </script>
</body>
</html>
