<div class="tab-pane fade show" id="pills-home" role="tabpanel"
    aria-labelledby="pills-home-tab" tabindex="0">
    <div class="card card-body shadow-none" style="padding: 10px;">
        {{-- ผู้เช่าเก่า (เดิมเป็นข้อมูลตัวอย่าง hard-code) — จัดกลุ่มหัว "ชั้น · ตึก" แบบผังห้อง --}}
        <div class="row g-3 new_box" style="padding: 0px 30px;">
            @php $fgKey = null; @endphp
            @foreach ($list_data as $key => $row)
                @if ($fgKey !== trim((string) $row->fg_floor_name))
                    @php $fgKey = trim((string) $row->fg_floor_name); @endphp
                    @include('partials.floor-group-header', ['floor_name' => $row->fg_floor_name, 'first' => $loop->first])
                @endif
                <div class="col-md-6 col-lg5" style="cursor: pointer; line-height: 5px;" onclick="showRenterDetail({{ (int) $row->room_for_rent_id }})">
                    <div class="card bg-lightGray card-check shadow-sm h-100">
                        <div class="card-body text-center">
                            <h5 class="card-title" style="color: black"><b>{{ $row->room_name ?? '-' }}</b></h5>
                            <p style="color: rgb(40, 40, 40);font-weight: 430;">{{ $row->prefix.' '.$row->name.' '.$row->surname }}</p>
                            <div class="text-danger text-center" style="margin-top: 0;margin-bottom: 0;">
                                ย้ายออก {{ $row->move_out_date ? date('d/m/Y', strtotime($row->move_out_date)) : '-' }}
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
<div class="tab-pane fade show active" id="pills-profile" role="tabpanel"
    aria-labelledby="pills-profile-tab" tabindex="0">
    <table class="datatables-basic table dataTable no-footer dtr-column"
            id="DataTables_Table_0" aria-describedby="DataTables_Table_0_info">
            <thead class="border-top">
                <tr class=" table-info">
                    <th class="text-center" tabindex="0" style="width: 40px;">
                        ลำดับ
                    </th>
                    <th class="text-center">
                        ชื่อผู้เช่า
                    </th>
                    <th class="text-center">
                        ห้อง</th>
                    <th class="text-center">
                        วันที่เข้าพัก
                    </th>
                    <th class="text-center">
                        วันสิ้นสุดสัญญาเช่า
                    </th>
                    <th class="text-center">
                        อายุสัญญา
                    </th>
                    <th class="text-center text-danger">
                        วันที่ย้ายออก
                    </th>
                    <th class="text-center">
                        จัดการ
                    </th>
                </tr>
            </thead>
            <tbody>
                @php $fgKey = null; @endphp
                @foreach ($list_data as $key => $row)
                    @if ($fgKey !== trim((string) $row->fg_floor_name))
                        @php $fgKey = trim((string) $row->fg_floor_name); @endphp
                        @include('partials.floor-group-header', ['floor_name' => $row->fg_floor_name, 'mode' => 'table', 'colspan' => 8])
                    @endif
                    @php
                        // สัญญาของการเข้าพักครั้งนั้น (ไม่ใช้ room->contract เพราะจะได้สัญญาของผู้เช่าปัจจุบันในห้องนั้นแทน)
                        $old_contract = $contracts[$row->occupancy_id] ?? null;
                        $old_contract_end = null;
                        if ($old_contract) {
                            $old_contract_end = $old_contract->contract_end_date
                                ?: ($old_contract->contract_date && $old_contract->period
                                    ? date('Y-m-d', strtotime("+{$old_contract->period} months", strtotime($old_contract->contract_date)))
                                    : null);
                        }
                    @endphp
                    <tr class="odd">
                        <td class="text-center">
                            {{ $loop->iteration + (($list_data->currentPage() - 1) * $list_data->perPage()) }}
                        </td>
                        <td class="text-center">
                            {{ $row->prefix.' '.$row->name.' '.$row->surname }}
                        </td>
                        <td class="text-center">{{ @$row->room_name ?? '-' }}
                        </td>
                        <td class="text-center">
                            {{ optional($old_contract)->contract_date ? date('d/m/Y', strtotime($old_contract->contract_date)) : '-' }}
                        </td>
                        <td class="text-center">
                            {{ $old_contract_end ? date('d/m/Y', strtotime($old_contract_end)) : '-' }}
                        </td>
                        <td class="text-center">
                            {{ optional($old_contract)->period ?? '-' }}
                        </td>
                        <td class="text-center text-danger">
                            {{-- วันที่ย้ายออก = วันที่ใบย้ายออก(สรุป) ของการเข้าพักครั้งนั้น (subquery ใน RenterController::old_datatable) --}}
                            {{ $row->move_out_date ? date('d/m/Y', strtotime($row->move_out_date)) : '-' }}
                        </td>
                        <td class="text-center">
                            <div class="d-inline-block text-nowrap">
                                <a href="javascript:void(0)" onclick="showRenterDetail({{ (int) $row->room_for_rent_id }})"
                                    class="btn btn-sm btn-label-secondary waves-effect waves-light">
                                    <i class="ti ti-eye me-1"></i> ดูรายละเอียด
                                </a>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    
    <div class="row">
        <div class="col-sm-12 col-md-6 ps-4">
            <div class="dataTables_info" id="DataTables_Table_1_info" role="status" aria-live="polite">
                All &nbsp; {{$list_data->total()}} &nbsp; entries
            </div>
        </div>

        <div class="col-sm-12 col-md-6 pe-4">
            <div class="dataTables_paginate paging_simple_numbers" id="DataTables_Table_1_paginate">
                @if ($list_data->lastPage() > 1)
                    <ul class="pagination">
                        <!-- ปุ่ม First -->
                        <li class="page-item {{ ($list_data->currentPage() == 1) ? ' disabled' : '' }}">
                            <a class="page-link" href="javascript:void(0)" onclick='loadElectricityData("{{ $list_data->url(1) }}")'>First</a>
                        </li>

                        <?php
                            // จำนวนหน้าที่ย่อ (ตัวอย่างนี้แสดงแค่ 8 หน้า)
                            $total_links = 9;  // เปลี่ยนจาก 5 เป็น 9
                            $half_total_links = floor($total_links / 2);
                            $from = $list_data->currentPage() - $half_total_links;
                            $to = $list_data->currentPage() + $half_total_links;

                            // แก้ไขการคำนวณจากหน้าแรกหรือหน้าสุดท้าย
                            if ($list_data->currentPage() < $half_total_links) {
                                $to += $half_total_links - $list_data->currentPage();
                            }
                            if ($list_data->lastPage() - $list_data->currentPage() < $half_total_links) {
                                $from -= $half_total_links - ($list_data->lastPage() - $list_data->currentPage()) - 1;
                            }

                            // กำหนดให้ค่าของ $from และ $to ไม่ให้ต่ำกว่า 1 หรือมากกว่าหน้าสุดท้าย
                            $from = max($from, 1);
                            $to = min($to, $list_data->lastPage());
                        ?>

                        <!-- แสดงหน้าที่ในช่วงที่คำนวณ -->
                        @for ($i = $from; $i <= $to; $i++)
                            <li class="page-item {{ ($list_data->currentPage() == $i) ? ' active' : '' }}">
                                <a class="page-link" href="javascript:void(0)" onclick='loadElectricityData("{{ $list_data->url($i) }}")'>{{ $i }}</a>
                            </li>
                        @endfor

                        <!-- เพิ่มการแสดงเลขหน้าสุดท้าย -->
                        @if ($to < $list_data->lastPage())
                            <li class="px-2 pe-1 mt-4">
                                ...
                            </li>
                            <li class="page-item">
                                <a class="page-link" href="javascript:void(0)" onclick='loadElectricityData("{{ $list_data->url($list_data->lastPage()) }}")'>{{ $list_data->lastPage() }}</a>
                            </li>
                        @endif

                        <!-- ปุ่ม Last -->
                        <li class="page-item {{ ($list_data->currentPage() == $list_data->lastPage()) ? ' disabled' : '' }}">
                            <a class="page-link" href="javascript:void(0)" onclick='loadElectricityData("{{ $list_data->url($list_data->lastPage()) }}")'>Last</a>
                        </li>
                    </ul>
                @endif
            </div>
        </div>
    </div>
</div>
