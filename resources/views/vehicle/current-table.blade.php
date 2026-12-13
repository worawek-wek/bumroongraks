   <table class="datatables-basic table dataTable no-footer dtr-column"
        id="DataTables_Table_0" aria-describedby="DataTables_Table_0_info">
        <thead class="border-top">
            <tr class=" table-info">
                <th class="text-center" tabindex="0" style="width: 40px;">
                    วันที่เพิ่มข้อมูล
                </th>
                <th class="text-center">
                    เลขห้อง
                </th>
                <th class="text-center">
                    ผู้เช่า
                </th>
                <th class="text-center">
                    ประเภทรถ
                </th>
                <th class="text-center">
                    ทะเบียนรถ</th>
                <th class="text-center">
                    รายละเอียดรถ
                </th>
                <th class="text-center">
                    หมายเหตุ
                </th>
                <th class="text-center">
                    รูปภาพ
                </th>
            </tr>
        </thead>
        <tbody>
            @php $fgKey = null; @endphp
            @forelse ($list_data as $key => $row)
            @if ($fgKey !== trim((string) $row->fg_floor_name))
                @php $fgKey = trim((string) $row->fg_floor_name); @endphp
                @include('partials.floor-group-header', ['floor_name' => $row->fg_floor_name, 'mode' => 'table', 'colspan' => 8])
            @endif
            <tr class="odd">
                <td class="text-center">
                    {{ date('d/m/Y',strtotime($row->created_at)) }}
                </td>
                <td class="text-center">
                    {{ $row->room_for_rent->room->name ?? '-' }}
                </td>
                <td class="text-center">
                    @php $vh_renter_name = trim(($row->renter->prefix ?? '').' '.($row->renter->name ?? '').' '.($row->renter->surname ?? '')); @endphp
                    {{-- กดชื่อ → ดูข้อมูลผู้เช่า (renter/detail ต้องมีสิทธิ์เมนูผู้เช่า 18 + ดูข้อมูลผู้เช่า 57) --}}
                    @if ($row->ref_room_for_rent_id && $vh_renter_name !== '' && \App\Support\Perm::allowed([\App\Support\Perm::RENTER, \App\Support\Perm::RENTER_VIEW]))
                        <a href="javascript:void(0)" class="vh-renter-link" onclick="showRenterDetail({{ (int) $row->ref_room_for_rent_id }})" title="ดูข้อมูลผู้เช่า">
                            <i class="ti ti-user-search me-1"></i>{{ $vh_renter_name }}
                        </a>
                    @else
                        {{ $vh_renter_name }}
                    @endif
                </td>
                <td class="text-center">
                    {{ $row->type->name }}
                </td>
                <td class="text-center">
                    {{ $row->car_registration }}
                </td>
                <td class="text-center">
                    {{ $row->detail }}
                </td>
                <td class="text-center">
                    {{ $row->remark }}
                </td>
                <td class="text-center text-nowrap">
                    @include('vehicle.partials.image-cell', ['vehicle' => $row])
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
<!-- END: Data List -->
<!-- BEGIN: Pagination -->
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
                        <a class="page-link" href="javascript:void(0)" onclick='loadCurrentData("{{ $list_data->url(1) }}")'>First</a>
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
                            <a class="page-link" href="javascript:void(0)" onclick='loadCurrentData("{{ $list_data->url($i) }}")'>{{ $i }}</a>
                        </li>
                    @endfor

                    <!-- เพิ่มการแสดงเลขหน้าสุดท้าย -->
                    @if ($to < $list_data->lastPage())
                        <li class="px-2 pe-1 mt-4">
                            ...
                        </li>
                        <li class="page-item">
                            <a class="page-link" href="javascript:void(0)" onclick='loadCurrentData("{{ $list_data->url($list_data->lastPage()) }}")'>{{ $list_data->lastPage() }}</a>
                        </li>
                    @endif

                    <!-- ปุ่ม Last -->
                    <li class="page-item {{ ($list_data->currentPage() == $list_data->lastPage()) ? ' disabled' : '' }}">
                        <a class="page-link" href="javascript:void(0)" onclick='loadCurrentData("{{ $list_data->url($list_data->lastPage()) }}")'>Last</a>
                    </li>
                </ul>
            @endif
        </div>
    </div>
</div>