<base href="{{ url('/') }}/">
<!-- Icons -->

<!-- Core CSS -->
<link rel="stylesheet" href="assets/vendor/css/rtl/core.css" class="template-customizer-core-css" />
<link rel="stylesheet" href="assets/vendor/css/rtl/theme-default.css" class="template-customizer-theme-css" />
<link rel="stylesheet" href="assets/css/demo.css" />

<!-- Vendors CSS -->
<link rel="stylesheet" href="assets/vendor/libs/node-waves/node-waves.css" />
<link rel="stylesheet" href="assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
<link rel="stylesheet" href="assets/vendor/libs/typeahead-js/typeahead.css" />
<link rel="stylesheet" href="assets/vendor/libs/bootstrap-datepicker/bootstrap-datepicker.css" />
<link rel="stylesheet" href="assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css" />
<link rel="stylesheet" href="assets/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.css" />
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

<link rel="stylesheet" href="assets/vendor/libs/select2/select2.css" />
<link rel="stylesheet" href="assets/vendor/libs/bootstrap-select/bootstrap-select.css" />
<link rel="stylesheet" href="../../assets/vendor/libs/spinkit/spinkit.css" />
                                            <!-- Header -->
                                        <div class="p-4 text-black">
                                            <h4 align="center" class="fw-bold">{{ @App\Models\Branch::find(session('branch_id'))->name }}</h4>
                                            <h4 align="center" class="fw-bold">ภาพรวมยอดประเภทรายได้และรายได้ประจำวัน วันที่ {{ date('d/m/Y', strtotime($query['date'] ?? 'now')) }}</h4>
                                            <h5 align="center" class="fw-bold">Trial Balance Report</h5>
                                            @if(!empty($is_pdf))
                                                @include('partials.report-pdf-filename', ['fileTitle' => 'ภาพรวมยอดประเภทรายได้และรายได้ประจำวัน วันที่ '.date('d-m-Y', strtotime($query['date'] ?? 'now'))])
                                            @endif
                                            
                                            <div class="text-end">
                                                <b>DATE</b> <span class="d-inline-block mx-4" style="width:200px;border-bottom: 2px dotted #000;">{{ date('d/m/Y', strtotime($query['date'] ?? 'now')) }}</span>
                                            </div>
                                            <div class="table-responsive mb-4">
                                                <table style="width: 100%;">
                                                    <thead class="table-light">
                                                        <tr>
                                                            <th class="text-center" width="1px" style="border-bottom: 2px solid #000;"><b>Revenue:</b></th>
                                                            {{-- ช่องหมายเหตุ (คอลัมน์ขวาสุดของทุกแถว) --}}
                                                            <th></th>
                                                            <th></th>
                                                            <th></th>
                                                            <th class="text-center" style="border-bottom: 2px solid #000;"><b>หมายเหตุ</b></th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <tr>
                                                            <td></td>
                                                            <td width="50%">ค่าห้องพัก</td>
                                                            <td width="1px"></td>
                                                            <td class="text-end">{{ number_format($total_rent_room, 2) }}</td>
                                                            <td width="20%"></td>
                                                        </tr>
                                                        <tr>
                                                            <td></td>
                                                            <td>ค่าน้ำ</td>
                                                            <td></td>
                                                            <td class="text-end">{{ number_format($water, 2) }}</td>
                                                            <td></td>
                                                        </tr>
                                                        <tr>
                                                            <td></td>
                                                            <td>ค่าไฟ</td>
                                                            <td></td>
                                                            <td class="text-end">{{ number_format($electricity, 2) }}</td>
                                                            <td></td>
                                                        </tr>
                                                        <tr>
                                                            <td></td>
                                                            <td>ค่าทำความสะอาด</td>
                                                            <td></td>
                                                            <td class="text-end">{{ number_format($cleaning, 2) }}</td>
                                                            <td></td>
                                                        </tr>
                                                        <tr>
                                                            <td></td>
                                                            <td><a data-bs-toggle="modal" data-bs-target="#insurance" href="javascript:void()" onclick="viewOther()">อื่นๆ</a></td>
                                                            <td></td>
                                                            <td class="text-end" style="border-bottom: 2px solid #000;">{{ number_format($other, 2) }}</td>
                                                            <td></td>
                                                        </tr>
                                                    </tbody>
                                                    <tfoot>
                                                        <tr class="fw-bold table-light">
                                                            <td></td>
                                                            <td></td>
                                                            <td>
                                                                Total
                                                            </td>
                                                            <td class="text-end">{{ number_format($total_all, 2) }}</td>
                                                            <td></td>
                                                        </tr>
                                                    </tfoot>
                                                </table>
                                            </div>

                                            <div class="table-responsive">
                                                <table style="width: 100%; border-collapse: collapse;">
                                                    <thead>
                                                        <tr>
                                                            <th class="text-center" width="1px" style="border-bottom: 2px solid #000;"><b>Payment:</b></th>
                                                            {{-- ช่องหมายเหตุ (คอลัมน์ขวาสุดของทุกแถว) --}}
                                                            <th></th>
                                                            <th></th>
                                                            <th></th>
                                                            <th class="text-center" style="border-bottom: 2px solid #000;"><b>หมายเหตุ</b></th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <tr>
                                                            <td></td>
                                                            <td width="50%">เงินสด</td>
                                                            <td width="1px"></td>
                                                            <td class="text-end">
                                                                {{ number_format($cash, 2) }}
                                                            </td>
                                                            <td width="20%"></td>
                                                        </tr>

                                                        <tr>
                                                            <td></td>
                                                            <td>เงินโอน</td>
                                                            <td></td>
                                                            <td class="text-end">
                                                                {{ number_format($transfer, 2) }}
                                                            </td>
                                                            <td></td>
                                                        </tr>

                                                        <tr>
                                                            <td></td>
                                                            <td>บัตรเครดิต</td>
                                                            <td></td>
                                                            <td class="text-end">
                                                                {{ number_format($credit, 2) }}
                                                            </td>
                                                            <td></td>
                                                        </tr>

                                                        <tr>
                                                            <td></td>
                                                            <td>City Ledger (Agoda/Expedia/Other)</td>
                                                            <td></td>
                                                            <td class="text-end" style="border-bottom: 1px solid #000; padding-bottom: 4px;">
                                                                {{ number_format($pay_other, 2) }}
                                                            </td>
                                                            <td></td>
                                                        </tr>
                                                    </tbody>

                                                    <tfoot>
                                                        <tr class="fw-bold table-light">
                                                            <td></td>
                                                            <td></td>
                                                            <td>
                                                                <b>Total</b>
                                                            </td>
                                                            <td class="text-end">
                                                                <b>{{ number_format($total_all, 2) }}</b>
                                                            </td>
                                                            <td></td>
                                                        </tr>
                                                    </tfoot>
                                                </table>
                                            </div>
                                        </div>
                                            

    <script src="assets/vendor/libs/jquery/jquery.js"></script>
    <script src="assets/vendor/js/bootstrap.js"></script>
    
