@include('partials.room-card-colors') {{-- สีห้องแบบผังห้อง --}}
<style>
    /* การ์ดแบบผังห้อง: ชื่อห้องอยู่เหนือการ์ด, ซองบิลกลางการ์ด, ยอดเงินด้านล่าง */
    .bill-room-name{ color:#333; font-weight:700; margin-bottom:.35rem; text-align:center;
        white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .bill-room-card{ position:relative; height:150px; border-radius:10px; overflow:hidden; color:#5d586c; }
    .bill-room-card.is-dark{ color:#fff; }
    .bg-bill-incomplete{ background:#e9e9ea !important; color:#3d3d3d !important; } /* บิลไม่สมบูรณ์ (status 3) = เทาอ่อน */
    .bill-room-card .card-body{ padding:10px 10px 6px; }
    .bill-room-card .room-state-icon{
        position:absolute; top:8px; left:10px; font-size:18px; line-height:1; opacity:.9;
    }
    .bill-split-info{ margin-top:.5rem; text-align:center; font-size:15px; line-height:1.6; }
    .bill-split-info .dot{ display:inline-block; width:11px; height:11px; border-radius:50%; margin-right:7px; vertical-align:0; }
    .bill-room-card .bill-amount{ font-size:1.2rem; font-weight:700; line-height:1.2; }
</style>
<div class="tab-pane fade show" id="pills-home" role="tabpanel"
aria-labelledby="pills-home-tab" tabindex="0">
    <div class="card card-body shadow-none" style="padding: 10px;line-height: 5px;">
        <div class="row g-3 new_box" style="padding: 0px 30px;line-height: normal;">
            @php $fgKey = null; @endphp
            @foreach ($list_data as $row)
            @if ($fgKey !== trim((string) $row->fg_floor_name))
                @php $fgKey = trim((string) $row->fg_floor_name); @endphp
                @include('partials.floor-group-header', ['floor_name' => $row->fg_floor_name, 'first' => $loop->first])
            @endif
            @php
                // สีการ์ด = สถานะบิลใบนี้เท่านั้น (ไม่ดูสถานะห้องปัจจุบัน — เดือนที่เลือกอาจเป็นบิลของผู้เช่าเก่า ขณะที่ห้องตอนนี้ว่าง/จองแล้ว)
                //   ไม่สมบูรณ์ (3) = เทาอ่อน | ค้างชำระ (2/4/7) หรือแบ่งจ่ายยังไม่ครบ = แดง | ชำระแล้ว (5) = เขียว
                $bPaid   = (int) $row->ref_status_id == 5;
                // จ่ายบางส่วน (มีใบเสร็จแต่ยังไม่ครบ) → แสดงยอดค้าง/ชำระแล้วใต้การ์ด
                $bRemain = (!$bPaid && count($row->receipt ?? []) > 0 && $row->total_paid_including_fine < $row->total_amount)
                    ? $row->total_amount - $row->total_paid_including_fine : 0;
                $bIncomplete = (int) $row->ref_status_id == 3;
                $bState = ['icon' => 'fa fa-user']; // ไอคอนผู้เช่าของบิล
                if ($bIncomplete) { // บิลไม่สมบูรณ์ → การ์ดเทาอ่อน + ไอคอนกระดาษ + ข้อความ "ไม่สมบูรณ์"
                    $bClass = 'bg-bill-incomplete';
                    $bDark  = false;
                    $bState = null;
                } elseif ($bPaid && $bRemain <= 0) {
                    $bClass = 'bg-stay-month';
                    $bDark  = true;
                } else {
                    // ค้างชำระ (สถานะเดียวกับ rent_bill_247) / แบ่งจ่ายยังไม่ครบ / สถานะอื่นที่ยังไม่ได้ชำระ
                    $bClass = 'bg-wait-payment';
                    $bDark  = true;
                }
            @endphp
            <div class="col-md-6 col-lg5" style="cursor: pointer; line-height: normal;" data-bs-toggle="modal" data-bs-target="#invoice" onclick="view({{ $row->id }},'table')">
                <h5 class="bill-room-name" title="{{ $row->room_name }}">{{ $row->room_name }}</h5>
                <div class="card bill-room-card {{ $bClass }} {{ $bDark ? 'is-dark' : '' }} card-check shadow-sm"
                    title="สถานะบิล: {{ $row->status->name }}{{ $bRemain > 0 ? ' | จ่ายแล้ว '.number_format($row->total_paid_including_fine).' บาท' : '' }}">
                    @if ($bState)
                        <span class="room-state-icon"><i class="{{ $bState['icon'] }}"></i></span>
                    @endif
                    <div class="card-body d-flex flex-column justify-content-between align-items-center text-center">
                        {{-- ซองเปิด = ชำระแล้ว, ซองปิด = ยังไม่ชำระ/ค้างชำระ, กระดาษ = ไม่สมบูรณ์ --}}
                        <div class="flex-grow-1 d-flex align-items-center">
                            @include('partials.bill-envelope-icon', ['open' => $bPaid, 'paper' => $bIncomplete, 'size' => $bIncomplete ? 62 : 78])
                        </div>
                        <div class="bill-amount">
                            @if ($bIncomplete && empty($row->has_meter))
                                ไม่สมบูรณ์
                            @else
                                {{ number_format($row->total_amount) }} บาท
                                {{-- // total_amount ไม่ใช่ collomn ใน database แต่มาจาก Function ใน Model payment_list(), getTotalAmountAttribute() --}}
                            @endif
                        </div>
                    </div>
                </div>
                {{-- แบ่งจ่ายแล้วยังค้าง → ยอดค้าง/ยอดที่ชำระแล้วใต้การ์ด --}}
                @if ($bRemain > 0)
                    <div class="bill-split-info">
                        <div class="text-danger"><span class="dot bg-danger"></span>ค้างชำระ {{ number_format($bRemain) }}</div>
                        <div class="text-success"><span class="dot bg-success"></span>ชำระแล้ว {{ number_format($row->total_paid_including_fine) }}</div>
                    </div>
                @endif
            </div>
            @endforeach
        </div>
    </div>
</div>
<div class="tab-pane fade show" id="pills-profile" role="tabpanel"
aria-labelledby="pills-profile-tab" tabindex="0">
    <table class="datatables-basic table dataTable no-footer dtr-column"
        id="DataTables_Table_0" aria-describedby="DataTables_Table_0_info">
        <thead class="border-top">
            <tr class=" table-info">
                <th class="control sorting_disabled dtr-hidden" rowspan="1"
                    colspan="1" style="width: 0px; display: none;"
                    aria-label=""></th>
                
                <th class="sorting_disabled dt-checkboxes-cell-t dt-checkboxes-select-all-t"
                    rowspan="1" colspan="1" style="width: 0px;"
                    data-col="1" aria-label="">
                    <input id="checkAll-T" type="checkbox" class="form-check-input">
                </th>
                <th class="control sorting_disabled dtr-hidden" rowspan="1"
                    colspan="1" style="width: 0px;"
                    aria-label="">
                    #
                </th>
                <th class="text-center" tabindex="0" style="width: 40px;">
                    ห้อง
                </th>
                <th class="text-center" tabindex="0">
                    ประเภท
                </th>
                <th class="text-center">
                    ผู้เช่า
                </th>
                <th class="text-center">
                    จำนวนเงินรวม
                </th>
                <th class="text-center">
                    สถานะบิล
                </th>
                <th class="text-center">
                    &nbsp;
                </th>
            </tr>
        </thead>
        <tbody>
        @php $fgKey = null; @endphp
        @forelse ($list_data as $key => $row_2)
            @if ($fgKey !== trim((string) $row_2->fg_floor_name))
                @php $fgKey = trim((string) $row_2->fg_floor_name); @endphp
                @include('partials.floor-group-header', ['floor_name' => $row_2->fg_floor_name, 'mode' => 'table', 'colspan' => 9])
            @endif
            <tr class="odd">
                <td class="control" tabindex="0" style="display: none;">
                </td>
                <td class="dt-checkboxes-cell-t">
                    {{-- @if ($row_2->ref_status_id == 2) --}}
                        <input type="checkbox" class="dt-checkboxes form-check-input ids_invoice" id="check-table-{{ $row_2->id }}" value="{{ $row_2->id }}">
                    {{-- @endif --}}
                </td>
                <td class="dt-checkboxes-cell" style="cursor: pointer" data-bs-toggle="modal" data-bs-target="#invoice" onclick="view({{ $row_2->id }},'table')">
                    {{ $loop->iteration + (($list_data->currentPage() - 1) * $list_data->perPage()) }}
                </td>
                <td class="text-center" style="cursor: pointer" data-bs-toggle="modal" data-bs-target="#invoice" onclick="view({{ $row_2->id }},'table')">{{ $row_2->room_name }}</td>
                <td class="text-center" style="cursor: pointer" data-bs-toggle="modal" data-bs-target="#invoice" onclick="view({{ $row_2->id }},'table')">
                    @php
                        if($row_2->occupancy->booking_type == 1){
                            echo "รายวัน";
                        }else{
                            echo "รายเดือน";
                        }
                    @endphp
                </td>
                <td class="text-center" style="cursor: pointer" data-bs-toggle="modal" data-bs-target="#invoice" onclick="view({{ $row_2->id }},'table')"><span class="text-truncate">{{ $row_2->prefix.' '.$row_2->renter_name }}</span>
                </td>
                <td class="text-center" style="cursor: pointer" data-bs-toggle="modal" data-bs-target="#invoice" onclick="view({{ $row_2->id }},'table')">
                    <span class="text-truncate">
                        {{-- @if($row_2->total > 0)
                            {{ number_format($row_2->room_monthly_rent+$row_2->electricity_amount+$row_2->water_amount) }}
                        @else
                            {{ number_format($row_2->total) }}
                        @endif --}}
                        {{
                            number_format($row_2->total_amount)
                        }}
                        {{$row_2->total_fine_amount}}
                         {{-- // total_amount ไม่ใช่ collomn ใน database แต่มาจาก Function ใน Model payment_list(), getTotalAmountAttribute() --}}
                    </span>
                    @if (count($row_2->receipt ?? []) > 0 & $row_2->ref_status_id != 5)
                        <br><span class="text-truncate text-success"> จ่ายแล้ว {{ number_format($row_2->total_paid_including_fine) }}</span>
                        @if ($row_2->total_not_discount_amount < $row_2->total_amount)
                            <br><span class="text-truncate text-danger">ค้างจ่าย {{ number_format($row_2->total_amount - $row_2->total_not_discount_amount) }}</span>
                        @endif
                    @endif
                </td>
                <td class="text-center" style="cursor: pointer" data-bs-toggle="modal" data-bs-target="#invoice" onclick="view({{ $row_2->id }},'table')">
                    @if ($row_2->ref_status_id == 7)
                        @include('partials.overdue-badge')
                    @else
                        <span class="badge bg-{{ $row_2->status->color }} py-1" aria-expanded="false" text-capitalized="" style="font-size: unset;">
                            <i class="{{ $row_2->status->icon }} me-2" style="font-size: 20px;"></i>
                            {{ $row_2->status->name }}</span>
                    @endif
                </td>
                <td class="text-end px-5">
                    <div class="d-inline-block text-nowrap">
                        <button class="btn btn-sm btn-icon btn-text-secondary rounded-pill waves-effect waves-light" onclick="printPdf({{ $row_2->id }})">
                            <i class="ti ti-printer ti-md" style="color:#6f6b7d !important;"></i>
                        </button>
                    </div>
                </td>
            </tr>
            @empty

                <tr>
                    <td colspan="20" class="text-center text-muted py-4">
                        <i class="ti ti-file-search" style="font-size: 24px;"></i><br>
                        ไม่พบข้อมูล
                    </td>
                </tr>

            @endforelse
        </tbody>
    </table>
    @include('layout/pagination')
</div>

<script>
    $(document).ready(function () {
        // เมื่อคลิกที่ checkbox ใน <th>
        $('.dt-checkboxes-select-all-t input[type="checkbox"]').on('change', function () {
            // ตรวจสอบสถานะของ checkbox ใน <th>
            var isChecked = $(this).prop('checked');
            
            // ทำให้ checkbox ทุกอันใน <td> ถูกเช็คหรือยกเลิกการเช็ค
            $('td.dt-checkboxes-cell-t input[type="checkbox"]').prop('checked', isChecked);
            checkNoCheckedT();
        });

        // เมื่อคลิกที่ checkbox ใน <td> (ตรวจสอบสถานะของทุก checkbox)
        $('td.dt-checkboxes-cell-t input[type="checkbox"]').on('change', function () {
            // ตรวจสอบว่า checkbox ใน <td> ถูกเช็คหรือไม่
            var allChecked = $('td.dt-checkboxes-cell-t input[type="checkbox"]').length === $('td.dt-checkboxes-cell-t input[type="checkbox"]:checked').length;
            
            // ถ้าทุก checkbox ใน <td> ถูกเช็ค จะทำให้ checkbox ใน <th> ถูกเช็ค
            $('.dt-checkboxes-select-all-t input[type="checkbox"]').prop('checked', allChecked);
            checkNoCheckedT();
        });
        
    });
    checkNoCheckedT();
    function floorCheckedT() {
        $('.dt-checkboxes-select-all-t input[type="checkbox"]').prop('checked', true);
            $('td.dt-checkboxes-cell-t input[type="checkbox"]').prop('checked', true);
            checkNoCheckedT();
        // });
    }
    function checkNoCheckedT() {
        if ($('td.dt-checkboxes-cell-t input[type="checkbox"]:checked').length === 0) {
        // ทำให้ปุ่มถูก disabled
            $('#edit-rent').prop('disabled', true);
        } else {
            // ถ้ามี checkbox ถูกเช็ค ให้เปิดใช้งานปุ่ม
            $('#edit-rent').prop('disabled', false);
        }
    }
</script>