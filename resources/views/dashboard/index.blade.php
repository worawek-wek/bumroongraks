<!doctype html>

<html lang="en" class="light-style layout-navbar-fixed layout-menu-fixed layout-compact" dir="ltr"
    data-theme="theme-default" data-assets-path="assets/" data-template="horizontal-menu-template">

<head>
    @include('layout/inc_header')
    <title>Dashboard - CRM | Vuexy - Bootstrap Admin Template</title>

</head>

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
                        {{-- view นี้ใช้ร่วมกับ Dashboard / วิเคราะห์ค่าเช่ารายเดือน → หัวเรื่องตามหน้า (script กลางใน inc_js ย้ายขึ้น navbar) --}}
                        <div class="card card-body mb-4">
                            <h4 class="mb-0">
                                @if (($page_url ?? '') === 'analysis/monthly-rent')
                                    <i class="tf-icons ti ti-circle-half-2 text-main ti-md"></i>
                                    วิเคราะห์ค่าเช่ารายเดือน
                                @else
                                    <i class="tf-icons ti ti-smart-home text-main ti-md"></i>
                                    Dashboards
                                @endif
                            </h4>
                        </div>
                        <!-- แถบสถิติด้านบน (แบบเดียวกับผังห้อง) -->
                        <div class="row g-4 mb-4" id="dash-stats">
                            <div class="col-sm-6 col-lg-3">
                                <div class="card card-border-shadow-primary h-100">
                                    <div class="card-body">
                                        <div class="d-flex align-items-center mb-2 pb-1">
                                            <div class="avatar me-2" style="cursor: unset;">
                                                <span class="avatar-initial rounded bg-label-primary"><i class="ti ti-chart-pie-2 ti-md"></i></span>
                                            </div>
                                            <h4 class="ms-1 mb-0">{{ $summary['percent'] }} %</h4>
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
                                            <h4 class="ms-1 mb-0">{{ $summary['all_booking_room'] }} ห้อง</h4>
                                        </div>
                                        <p class="mb-1">ห้องจอง</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-6 col-lg-3">
                                <div class="card card-border-shadow-danger h-100">
                                    <div class="card-body">
                                        <div class="d-flex align-items-center mb-2 pb-1">
                                            <div class="avatar me-2" style="cursor: inherit;">
                                                <span class="avatar-initial rounded bg-label-danger"><i class="ti ti-report-money ti-md"></i></span>
                                            </div>
                                            {{-- จำนวนบิลค่าเช่าห้องที่ค้างชำระของเดือนที่เลือก (ค่าเริ่มต้น = เดือนปัจจุบัน) --}}
                                            <h4 class="ms-1 mb-0">{{ number_format($rent_overdue_bill_count ?? 0) }} ห้อง</h4>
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
                                            <h4 class="ms-1 mb-0">{{ $summary['vacant_room'] }} ห้อง</h4>
                                        </div>
                                        <p class="mb-1">ห้องว่าง</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        @php
                            $rentPaid = (float) $rent_paid;
                            $rentOverdue = (float) $rent_overdue;
                            $rentNet = (float) $rent_net;
                            $thMonths = ['', 'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
                            $trendEnd = $target_month->copy();
                            $trendStart = $trendEnd->copy()->subMonths(12);
                        @endphp
                        <style>
                            .rent-summary-box { border: 1px solid #e6e6e8; border-radius: .5rem; padding: 1rem 1.25rem; }
                            .rent-summary-box .rs-head { display: flex; justify-content: space-between; align-items: center; gap: .5rem; }
                            .rent-summary-box .rs-head h6 { margin: 0; font-weight: 600; font-size: 1rem; display: flex; align-items: center; gap: .5rem; }
                            .rent-summary-box .rs-amount { font-weight: 700; font-size: 1.05rem; color: #2f2b3d; white-space: nowrap; }
                            .rent-summary-box .rs-icon { width: 22px; height: 22px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; color: #fff; font-size: .85rem; }
                            .rent-summary-box ul { list-style: none; padding: 0 0 0 1.75rem; margin: .85rem 0 0; }
                            .rent-summary-box li { display: flex; justify-content: space-between; align-items: center; font-size: .85rem; padding: .3rem 0; }
                            .rent-summary-box .rs-dot { width: 10px; height: 10px; border-radius: 50%; display: inline-block; margin-right: .6rem; }
                            .rent-donut-wrap { position: relative; max-width: 340px; margin: 0 auto; }

                            /* ปฏิทินเลือกเดือน/ปี ของ Dashboard — กว้างขึ้น 4 คอลัมน์ ชื่อเดือนไม่ตัดบรรทัด */
                            .datepicker.dp-month-wide { width: 340px !important; padding: .75rem 1rem 1rem !important; }
                            .datepicker.dp-month-wide table { width: 100%; }
                            .datepicker.dp-month-wide .datepicker-switch { font-size: 1.05rem; font-weight: 600; }
                            .datepicker.dp-month-wide .datepicker-months td,
                            .datepicker.dp-month-wide .datepicker-years td,
                            .datepicker.dp-month-wide .datepicker-decades td { padding-top: .5rem; }
                            .datepicker.dp-month-wide .datepicker-months td span,
                            .datepicker.dp-month-wide .datepicker-years td span,
                            .datepicker.dp-month-wide .datepicker-decades td span {
                                width: calc(25% - 8px) !important;
                                height: 44px !important;
                                line-height: 44px !important;
                                margin: 4px !important;
                                float: left;
                                white-space: nowrap;
                                font-size: .9rem;
                                border-radius: .5rem;
                            }
                        </style>
                        <div class="row">
                            <!-- สรุปการชำระค่าเช่ารายเดือน (เดือนปัจจุบัน) -->
                            <div class="col-12 mb-4">
                                <div class="card">
                                    <div class="card-header pb-0 d-flex justify-content-between align-items-center flex-wrap gap-2">
                                        <h5 class="card-title mb-0" id="dash-summary-title">สรุปการชำระค่าเช่ารายเดือน {{ $thMonths[$trendEnd->month] }}/{{ $trendEnd->year }}</h5>
                                        <div>
                                            <label for="dashboard-month" class="form-label fw-semibold mb-1">เลือกเดือน/ปี</label>
                                            <div class="input-group" style="width: 340px; max-width: 100%;">
                                                <span class="input-group-text"><i class="ti ti-calendar"></i></span>
                                                <input type="text" id="dashboard-month" class="form-control text-center" readonly
                                                    style="background-color: #fff; cursor: pointer;"
                                                    value="{{ $thMonths[$trendEnd->month] }}/{{ $trendEnd->year }}"
                                                    data-month="{{ $trendEnd->format('Y-m') }}">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="card-body">
                                        {{-- ห้ามใช้ gy-* ที่นี่: margin-top ติดลบของ row จะทับ dropdown เดือนใน card-header จนกดไม่ได้ --}}
                                        {{-- กล่องสรุปชิดบนเสมอ (สูงไม่เท่ากันตามจำนวนช่องทาง) → ระยะห่างใต้ช่องเลือกเดือนคงที่ทุกเดือน; โดนัทยังอยู่กึ่งกลาง --}}
                                        <div class="row">
                                            <div class="col-lg-6 mb-4 mb-lg-0 align-self-center">
                                                <div class="rent-donut-wrap">
                                                    <div id="chart01"></div>
                                                </div>
                                            </div>
                                            <div class="col-lg-6 align-self-start mt-lg-4" id="dash-summary-boxes">
                                                <div class="rent-summary-box mb-3">
                                                    <div class="rs-head">
                                                        <h6><span class="rs-icon" style="background:#28c76f"><i class="ti ti-check"></i></span>ผู้เช่าชำระค่าเช่าแล้ว</h6>
                                                        <span class="rs-amount">฿{{ number_format($rentPaid, 2) }}</span>
                                                    </div>
                                                    <ul>
                                                        @foreach ($rent_channels as $ch)
                                                            <li>
                                                                <span><span class="rs-dot" style="background:{{ $ch['color'] }}"></span>{{ $ch['label'] }}</span>
                                                                <span>{{ number_format($ch['amount'], 2) }} บาท</span>
                                                            </li>
                                                        @endforeach
                                                    </ul>
                                                </div>
                                                <div class="rent-summary-box">
                                                    <div class="rs-head">
                                                        <h6><span class="rs-icon" style="background:#ea2a5a"><i class="ti ti-x"></i></span>ผู้เช่าค้างชำระค่าเช่า</h6>
                                                        <span class="rs-amount">฿{{ number_format($rentOverdue, 2) }}</span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <!-- สรุปรายรับค่าเช่ารายเดือน ย้อนหลัง 1 ปี -->
                            <div class="col-12 mb-4">
                                <div class="card h-100">
                                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                                        <h5 class="card-title mb-0" id="dash-trend-title">สรุปรายรับค่าเช่ารายเดือน {{ $thMonths[$trendStart->month] }}/{{ $trendStart->year }} - {{ $thMonths[$trendEnd->month] }}/{{ $trendEnd->year }}</h5>
                                        <small class="text-body">ข้อมูลเปรียบเทียบย้อนหลัง 1 ปี</small>
                                    </div>
                                    <div class="card-body">
                                        <div id="chart02"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        {{-- ข้อมูลกราฟของเดือนที่แสดงอยู่ (JS อ่านไปวาดกราฟ / ตอนเปลี่ยนเดือนดึงก้อนใหม่จาก response AJAX) --}}
                        <script type="application/json" id="dash-chart-data">{!! json_encode([
                            'channels' => $rent_channels,
                            'overdue'  => $rentOverdue,
                            'net'      => $rentNet,
                            'trend'    => $rent_trend,
                        ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!}</script>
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
    @include('layout/inc_js')
    <script>
        (function () {
            const fontFamily = 'IBM Plex Sans Thai';
            const fmt2 = v => Number(v || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            const fmt0 = v => Number(v || 0).toLocaleString('en-US', { maximumFractionDigits: 0 });

            // ---------- filter เลือกเดือน/ปี (bootstrap-datepicker แบบเลือกเดือน) ----------
            if (window.jQuery && jQuery.fn.datepicker) {
                jQuery.fn.datepicker.dates['th-month'] = {
                    days: ['อาทิตย์', 'จันทร์', 'อังคาร', 'พุธ', 'พฤหัสบดี', 'ศุกร์', 'เสาร์'],
                    daysShort: ['อา', 'จ', 'อ', 'พ', 'พฤ', 'ศ', 'ส'],
                    daysMin: ['อา', 'จ', 'อ', 'พ', 'พฤ', 'ศ', 'ส'],
                    months: ['มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'],
                    monthsShort: ['มกรา', 'กุมภา', 'มีนา', 'เมษา', 'พฤษภา', 'มิถุนา', 'กรกฎา', 'สิงหา', 'กันยา', 'ตุลา', 'พฤศจิกา', 'ธันวา'],
                    today: 'วันนี้',
                    clear: 'ล้าง',
                    format: 'MM/yyyy',
                    titleFormat: 'MM yyyy',
                    weekStart: 0
                };

                const $month = jQuery('#dashboard-month');
                const cur = ($month.data('month') || '').split('-');
                const now = new Date();

                $month.datepicker({
                    language: 'th-month',
                    format: 'MM/yyyy',
                    startView: 1,
                    minViewMode: 1,
                    maxViewMode: 2,
                    autoclose: true,
                    endDate: new Date(now.getFullYear(), now.getMonth(), 1), // ห้ามเลือกเดือนในอนาคต
                    orientation: 'bottom right' // ช่องอยู่ชิดขวาของการ์ด → ให้ปฏิทินชิดขวา ไม่ล้นจอ
                });
                // ใส่ class ให้ปฏิทินตัวนี้ตัวเดียว (ไม่กระทบปฏิทินวันที่อื่นในระบบ)
                const dp = $month.data('datepicker');
                if (dp && dp.picker) dp.picker.addClass('dp-month-wide');
                if (cur.length === 2) {
                    $month.datepicker('update', new Date(Number(cur[0]), Number(cur[1]) - 1, 1));
                }
                $month.on('changeDate', function (e) {
                    if (!e.date) return;
                    const ym = e.date.getFullYear() + '-' + String(e.date.getMonth() + 1).padStart(2, '0');
                    if (ym === $month.data('month')) return;
                    loadMonth(ym);
                });
            }

            // ---------- เปลี่ยนเดือนแบบ AJAX (ไม่เปลี่ยน URL) ----------
            // ดึงหน้าเดิมพร้อม ?month= แล้วสลับเฉพาะส่วนที่ขึ้นกับเดือน + วาดกราฟใหม่
            // ใช้ DOMParser (ไม่รัน script ใน response) — view นี้ใช้ทั้ง /dashboard และ /analysis/monthly-rent
            const SWAP_IDS = ['dash-stats', 'dash-summary-title', 'dash-summary-boxes', 'dash-trend-title'];
            let loadSeq = 0;
            function loadMonth(ym) {
                const seq = ++loadSeq;
                const $wrap = jQuery('#dash-stats, #dash-summary-boxes, #chart01, #chart02');
                $wrap.css('opacity', .5);
                jQuery.ajax({
                    type: 'GET',
                    url: @json(url()->current()),
                    data: { month: ym },
                    dataType: 'html',
                    success: function (html) {
                        if (seq !== loadSeq) return; // มีการเลือกเดือนใหม่ทับแล้ว
                        const doc = new DOMParser().parseFromString(html, 'text/html');
                        SWAP_IDS.forEach(function (id) {
                            const src = doc.getElementById(id), dst = document.getElementById(id);
                            if (src && dst) dst.innerHTML = src.innerHTML;
                        });
                        const dataEl = doc.getElementById('dash-chart-data');
                        if (dataEl) {
                            try { renderCharts(JSON.parse(dataEl.textContent)); } catch (err) { console.error(err); }
                        }
                        jQuery('#dashboard-month').data('month', ym);
                    },
                    error: function () {
                        if (window.Swal) Swal.fire({ icon: 'error', title: 'โหลดข้อมูลไม่สำเร็จ' });
                    },
                    complete: function () {
                        if (seq === loadSeq) $wrap.css('opacity', '');
                    }
                });
            }

            let chart01 = null, chart02 = null;
            function renderCharts(d) {
                if (chart01) { chart01.destroy(); chart01 = null; }
                if (chart02) { chart02.destroy(); chart02 = null; }

            // ---------- โดนัท: ช่องทางที่ชำระแล้ว + ค้างชำระ (เดือนที่เลือก) ----------
            const channels = d.channels || [];
            const overdue = Number(d.overdue) || 0;
            const net = Number(d.net) || 0;
            const donutSeries = channels.map(c => Number(c.amount) || 0).concat([overdue]);
            const donutLabels = channels.map(c => c.label).concat(['ค้างชำระค่าเช่า']);
            const donutColors = channels.map(c => c.color).concat(['#ea2a5a']);
            const hasData = donutSeries.some(v => v > 0);

            chart01 = new ApexCharts(document.querySelector('#chart01'), {
                series: hasData ? donutSeries : [1],
                labels: hasData ? donutLabels : ['ไม่มีข้อมูล'],
                colors: hasData ? donutColors : ['#e6e6e8'],
                chart: { type: 'donut', height: 320, fontFamily: fontFamily },
                stroke: { width: 0 },
                legend: { show: false },
                dataLabels: { enabled: false },
                tooltip: {
                    enabled: hasData,
                    y: { formatter: v => fmt2(v) + ' บาท' }
                },
                plotOptions: {
                    pie: {
                        donut: {
                            size: '68%',
                            labels: {
                                show: true,
                                name: { show: true, offsetY: -6, fontSize: '0.95rem', color: '#a5a3ae' },
                                value: { show: true, offsetY: 6, fontSize: '1.5rem', fontWeight: 700, color: '#2f2b3d', formatter: v => fmt2(v) },
                                total: {
                                    show: true,
                                    showAlways: true,
                                    label: 'รวมสุทธิ',
                                    fontSize: '0.95rem',
                                    color: '#a5a3ae',
                                    formatter: () => fmt2(net)
                                }
                            }
                        }
                    }
                }
            });
            chart01.render();

            // ---------- กราฟแท่ง (รายรับสุทธิ) + เส้น (ยอดชำระ) ย้อนหลัง 13 เดือน ----------
            const trend = d.trend || [];

            chart02 = new ApexCharts(document.querySelector('#chart02'), {
                series: [
                    { name: 'ยอดชำระค่าเช่ารายเดือน', type: 'line', data: trend.map(t => t.paid) },
                    { name: 'รายรับสุทธิ', type: 'column', data: trend.map(t => t.net) }
                ],
                chart: { height: 420, type: 'line', fontFamily: fontFamily, toolbar: { show: false } },
                colors: ['#28c76f', '#8fc3ff'],
                stroke: { width: [2, 1], colors: ['#28c76f', '#1e88ff'] },
                fill: { opacity: [1, 0.95] },
                markers: { size: [5, 0], colors: ['#28c76f'], strokeWidth: 0 },
                plotOptions: {
                    bar: {
                        columnWidth: '70%',
                        dataLabels: { position: 'top' }
                    }
                },
                // แสดงยอดบนแท่ง "รายรับสุทธิ" เลย ไม่ต้อง hover
                dataLabels: {
                    enabled: true,
                    enabledOnSeries: [1],
                    offsetY: -20,
                    formatter: v => (Number(v) ? fmt0(v) : ''),
                    style: { fontSize: '11px', fontWeight: 500, colors: ['#6d6b77'] },
                    background: { enabled: false }
                },
                xaxis: {
                    categories: trend.map(t => t.label),
                    labels: { style: { colors: '#a5a3ae', fontSize: '11px' } },
                    axisBorder: { show: false },
                    axisTicks: { show: false }
                },
                yaxis: {
                    min: 0,
                    forceNiceScale: true,
                    labels: { formatter: v => fmt0(v), style: { colors: '#a5a3ae', fontSize: '11px' } }
                },
                grid: {
                    borderColor: '#ececed',
                    xaxis: { lines: { show: true } },
                    padding: { top: 10 }
                },
                legend: { position: 'bottom', horizontalAlign: 'center', fontSize: '12px', markers: { size: 7 } },
                tooltip: {
                    shared: true,
                    intersect: false,
                    y: { formatter: v => fmt2(v) + ' บาท' }
                }
            });
            chart02.render();
            } // end renderCharts

            // วาดกราฟครั้งแรกจากข้อมูลที่ฝังในหน้า
            try {
                renderCharts(JSON.parse(document.getElementById('dash-chart-data').textContent));
            } catch (err) { console.error(err); }
        })();
    </script>
</body>

</html>
