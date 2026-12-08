<!doctype html>

<html lang="en" class="light-style layout-navbar-fixed layout-menu-fixed layout-compact" dir="ltr"
    data-theme="theme-default" data-assets-path="assets/" data-template="horizontal-menu-template">

<head>
    @include('layout/inc_header')
    <title>วิเคราะห์รายรับ-รายจ่าย</title>
    <style>
        /* หน้าวิเคราะห์รายรับ-รายจ่าย (prefix ie-) */
        .ie-card { border: 0; border-radius: 12px; box-shadow: 0 2px 12px rgba(47, 43, 61, .08); }
        .ie-card .ie-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; padding: 1.25rem 1.5rem .5rem; }
        .ie-card .ie-title { font-size: 1.05rem; font-weight: 600; color: #2f2b3d; margin: 0; line-height: 1.4; }
        .ie-card .ie-month { width: 190px; flex-shrink: 0; }
        .ie-card .ie-body { padding: .5rem 1.5rem 1.25rem; }

        .ie-donut-wrap { position: relative; max-width: 320px; margin: 0 auto; }
        .ie-donut-center { position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; pointer-events: none; }
        .ie-donut-center small { color: #a8aaae; font-size: .95rem; }
        .ie-donut-center strong { color: #2f2b3d; font-size: 1.5rem; font-weight: 700; }

        .ie-legend { list-style: none; padding: 0; margin: 1rem 0 0; }
        .ie-legend li { display: flex; align-items: center; justify-content: space-between; padding: .4rem 0; color: #4b465c; }
        .ie-legend .ie-dot { display: inline-block; width: 12px; height: 12px; border-radius: 50%; margin-right: 8px; vertical-align: -1px; }

        .ie-stat { border: 1px solid #e6e6e8; border-radius: 8px; padding: 1rem 1.1rem; display: flex; justify-content: space-between; align-items: center; height: 100%; }
        .ie-stat .ie-stat-value { font-size: 1.35rem; font-weight: 600; color: #2f2b3d; line-height: 1.3; }
        .ie-stat .ie-stat-label { font-size: .85rem; color: #6f6b7d; }
        .ie-stat .ie-stat-icon { width: 46px; height: 46px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.35rem; flex-shrink: 0; }
        .ie-icon-income { background: #e5f8ed; color: #22c55e; }
        .ie-icon-expense { background: #ffe5ea; color: #ff2d5b; }
        .ie-icon-net { background: #e3efff; color: #1e88ff; }

        @media (max-width: 575.98px) {
            .ie-card .ie-head { flex-direction: column; }
            .ie-card .ie-month { width: 100%; }
        }
    </style>
</head>

<body>
    @php
        // dropdown เลือกเดือน (ใช้ซ้ำทุกการ์ด) — data-target = การ์ดที่จะโหลดใหม่
        $monthSelect = function ($target) use ($month_options) {
            $html = '<select class="form-select ie-month" data-target="'.$target.'">';
            foreach ($month_options as $value => $label) {
                $html .= '<option value="'.e($value).'">'.e($label).'</option>';
            }
            return $html.'</select>';
        };
    @endphp
    <!-- Layout wrapper -->
    <div class="layout-wrapper layout-navbar-full layout-horizontal layout-without-menu">
        <div class="layout-container">

            <div class="layout-page">
                @include('layout/inc_topmenu')

                <div class="content-wrapper">
                    @include('layout/inc_sidemenu') {{-- เมนูด้านบน (horizontal) --}}
                    <div class="container-xxl flex-grow-1 container-p-y">
                        <div class="card card-body mb-3">
                            <h4 class="mb-0">
                                <i class="tf-icons ti ti-circle-half-2 text-main ti-md"></i>
                                วิเคราะห์รายรับ-รายจ่าย
                            </h4>
                        </div>

                        <div class="row g-4 mb-4">
                            <!-- สรุปรายรับรวม (รายวัน) -->
                            <div class="col-lg-8">
                                <div class="card ie-card h-100">
                                    <div class="ie-head">
                                        <h5 class="ie-title">สรุปรายรับรวม</h5>
                                        {!! $monthSelect('incomeBar') !!}
                                    </div>
                                    <div class="ie-body"><div id="ieIncomeBar"></div></div>
                                </div>
                            </div>
                            <!-- สรุปรายรับรวมแยกตามประเภท -->
                            <div class="col-lg-4">
                                <div class="card ie-card h-100">
                                    <div class="ie-head">
                                        <h5 class="ie-title">สรุปรายรับรวมแยก<br>ตามประเภท</h5>
                                        {!! $monthSelect('incomeDonut') !!}
                                    </div>
                                    <div class="ie-body">
                                        <div class="ie-donut-wrap">
                                            <div id="ieIncomeDonut"></div>
                                            <div class="ie-donut-center"><small>รวมสุทธิ</small><strong id="ieIncomeDonutTotal">0.00</strong></div>
                                        </div>
                                        <ul class="ie-legend" id="ieIncomeLegend"></ul>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row g-4 mb-4">
                            <!-- สรุปรายจ่ายรวม (รายวัน) -->
                            <div class="col-lg-8">
                                <div class="card ie-card h-100">
                                    <div class="ie-head">
                                        <h5 class="ie-title">สรุปรายจ่ายรวม</h5>
                                        {!! $monthSelect('expenseBar') !!}
                                    </div>
                                    <div class="ie-body"><div id="ieExpenseBar"></div></div>
                                </div>
                            </div>
                            <!-- สรุปรายจ่ายรวมแยกตามประเภท -->
                            <div class="col-lg-4">
                                <div class="card ie-card h-100">
                                    <div class="ie-head">
                                        <h5 class="ie-title">สรุปรายจ่ายรวมแยก<br>ตามประเภท</h5>
                                        {!! $monthSelect('expenseDonut') !!}
                                    </div>
                                    <div class="ie-body">
                                        <div class="ie-donut-wrap">
                                            <div id="ieExpenseDonut"></div>
                                            <div class="ie-donut-center"><small>รวมสุทธิ</small><strong id="ieExpenseDonutTotal">0.00</strong></div>
                                        </div>
                                        <ul class="ie-legend" id="ieExpenseLegend"></ul>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- เปรียบเทียบรายรับและรายจ่ายรวม -->
                        <div class="card ie-card mb-4">
                            <div class="ie-head">
                                <h5 class="ie-title">เปรียบเทียบรายรับและรายจ่ายรวม</h5>
                                {!! $monthSelect('compare') !!}
                            </div>
                            <div class="ie-body">
                                <div class="row g-3 mb-2">
                                    <div class="col-md-4">
                                        <div class="ie-stat">
                                            <div>
                                                <div class="ie-stat-value" id="ieStatIncome">0.00</div>
                                                <div class="ie-stat-label">รายรับรวมทั้งหมด</div>
                                            </div>
                                            <div class="ie-stat-icon ie-icon-income"><i class="ti ti-wallet"></i></div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="ie-stat">
                                            <div>
                                                <div class="ie-stat-value" id="ieStatExpense">0.00</div>
                                                <div class="ie-stat-label">รายจ่ายรวมทั้งหมด</div>
                                            </div>
                                            <div class="ie-stat-icon ie-icon-expense"><i class="ti ti-wallet"></i></div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="ie-stat">
                                            <div>
                                                <div class="ie-stat-value" id="ieStatNet">0.00</div>
                                                <div class="ie-stat-label">รายรับสุทธิ</div>
                                            </div>
                                            <div class="ie-stat-icon ie-icon-net"><i class="ti ti-wallet"></i></div>
                                        </div>
                                    </div>
                                </div>
                                <div id="ieCompareArea"></div>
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
    @include('layout/inc_js')
    <script>
        (function () {
            var SUMMARY_URL = "{{ url($page_url.'/summary') }}";
            var FONT = 'IBM Plex Sans Thai';
            var GREEN = '#22c55e', RED = '#ff2d5b';
            var INCOME_COLORS = ['#1e88ff', '#ff2d5b', '#f5be0b'];
            var EXPENSE_COLORS = ['#ff2d5b', '#2e7dd7', '#f97316', '#f5be0b'];
            var EMPTY_RING = '#eceef1';

            function money(v) {
                return Number(v || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            }
            function axisNum(v) {
                return Number(v || 0).toLocaleString('en-US', { maximumFractionDigits: 0 });
            }

            // ดึงข้อมูลเดือนเดียวครั้งเดียว แล้วแชร์ให้ทุกการ์ดที่เลือกเดือนเดียวกัน
            var cache = {};
            function fetchMonth(month) {
                if (!cache[month]) {
                    cache[month] = $.getJSON(SUMMARY_URL, { month: month }).fail(function () {
                        delete cache[month];
                    });
                }
                return cache[month];
            }

            function barOptions(id, color, name) {
                return new ApexCharts(document.querySelector(id), {
                    chart: { type: 'bar', height: 380, fontFamily: FONT, toolbar: { show: false } },
                    plotOptions: { bar: { columnWidth: '70%', borderRadius: 2 } },
                    colors: [color],
                    fill: { opacity: 0.55 },
                    stroke: { show: true, width: 1, colors: [color] },
                    dataLabels: { enabled: false },
                    grid: { borderColor: '#e6e6e8', xaxis: { lines: { show: true } } },
                    xaxis: { categories: [], labels: { style: { colors: '#a8aaae' } } },
                    yaxis: { labels: { formatter: axisNum, style: { colors: '#a8aaae' } } },
                    legend: { show: true, showForSingleSeries: true, position: 'bottom' },
                    tooltip: { y: { formatter: function (v) { return '฿ ' + money(v); } } },
                    noData: { text: 'กำลังโหลด...' },
                    series: [{ name: name, data: [] }]
                });
            }

            function donutOptions(id) {
                return new ApexCharts(document.querySelector(id), {
                    chart: { type: 'donut', height: 320, fontFamily: FONT },
                    labels: [],
                    series: [],
                    colors: [],
                    legend: { show: false },
                    dataLabels: { enabled: false },
                    stroke: { width: 0 },
                    plotOptions: { pie: { donut: { size: '68%', labels: { show: false } } } },
                    tooltip: { y: { formatter: function (v) { return money(v) + ' บาท'; } } }
                });
            }

            var charts = {
                incomeBar: barOptions('#ieIncomeBar', GREEN, 'รายรับรวม'),
                expenseBar: barOptions('#ieExpenseBar', RED, 'รายจ่ายรวม'),
                incomeDonut: donutOptions('#ieIncomeDonut'),
                expenseDonut: donutOptions('#ieExpenseDonut'),
                compare: new ApexCharts(document.querySelector('#ieCompareArea'), {
                    chart: { type: 'area', height: 460, fontFamily: FONT, toolbar: { show: false } },
                    colors: [RED, GREEN],
                    stroke: { curve: 'straight', width: 1.5 },
                    fill: { type: 'solid', opacity: 0.18 },
                    markers: { size: 4, strokeWidth: 0 },
                    dataLabels: { enabled: false },
                    grid: { borderColor: '#e6e6e8', xaxis: { lines: { show: true } } },
                    xaxis: { categories: [], labels: { style: { colors: '#a8aaae' } } },
                    yaxis: { labels: { formatter: axisNum, style: { colors: '#a8aaae' } } },
                    legend: { position: 'bottom' },
                    tooltip: { shared: true, y: { formatter: function (v) { return '฿ ' + money(v); } } },
                    noData: { text: 'กำลังโหลด...' },
                    series: [{ name: 'รายจ่ายรวม', data: [] }, { name: 'รายได้รวม', data: [] }]
                })
            };
            Object.keys(charts).forEach(function (k) { charts[k].render(); });

            function renderDonut(chart, types, colors, total, totalEl, legendEl) {
                var hasData = total > 0;
                chart.updateOptions({
                    labels: hasData ? types.map(function (t) { return t.label; }) : ['ไม่มีข้อมูล'],
                    colors: hasData ? colors : [EMPTY_RING],
                    tooltip: { enabled: hasData }
                });
                chart.updateSeries(hasData ? types.map(function (t) { return t.amount; }) : [1]);
                $(totalEl).text(money(total));
                $(legendEl).html(types.map(function (t, i) {
                    return '<li><span><span class="ie-dot" style="background:' + colors[i] + '"></span>' + t.label + '</span>' +
                           '<span>' + money(t.amount) + ' บาท</span></li>';
                }).join(''));
            }

            var renderers = {
                incomeBar: function (d) {
                    charts.incomeBar.updateOptions({ xaxis: { categories: d.days } });
                    charts.incomeBar.updateSeries([{ name: 'รายรับรวม', data: d.income_daily }]);
                },
                expenseBar: function (d) {
                    charts.expenseBar.updateOptions({ xaxis: { categories: d.days } });
                    charts.expenseBar.updateSeries([{ name: 'รายจ่ายรวม', data: d.expense_daily }]);
                },
                incomeDonut: function (d) {
                    renderDonut(charts.incomeDonut, d.income_types, INCOME_COLORS, d.income_total, '#ieIncomeDonutTotal', '#ieIncomeLegend');
                },
                expenseDonut: function (d) {
                    renderDonut(charts.expenseDonut, d.expense_types, EXPENSE_COLORS, d.expense_total, '#ieExpenseDonutTotal', '#ieExpenseLegend');
                },
                compare: function (d) {
                    $('#ieStatIncome').text(money(d.income_total));
                    $('#ieStatExpense').text(money(d.expense_total));
                    $('#ieStatNet').text(money(d.income_total - d.expense_total));
                    charts.compare.updateOptions({ xaxis: { categories: d.days } });
                    charts.compare.updateSeries([
                        { name: 'รายจ่ายรวม', data: d.expense_daily },
                        { name: 'รายได้รวม', data: d.income_daily }
                    ]);
                }
            };

            function load(target, month) {
                fetchMonth(month).done(function (d) { renderers[target](d); });
            }

            $('.ie-month').on('change', function () {
                load($(this).data('target'), $(this).val());
            }).each(function () {
                load($(this).data('target'), $(this).val());
            });
        })();
    </script>
</body>

</html>
