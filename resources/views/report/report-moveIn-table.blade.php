<table class="datatables-products table dataTable no-footer dtr-column"
    id="DataTables_Table_0" aria-describedby="DataTables_Table_0_info"
    style="width: 1396px;">
    <thead class="border-top">
        <tr class=" table-info">
            <th class="control sorting_disabled dtr-hidden" rowspan="1"
                colspan="1" style="width: 0px; display: none;"
                aria-label=""></th>
            <th class="sorting_disabled dt-checkboxes-cell dt-checkboxes-select-all"
                rowspan="1" colspan="1" style="width: 18px;"
                data-col="1" aria-label="">
            #
            </th>
            <th class="text-center" tabindex="0">
                ห้อง
            </th>
            <th class="text-center">
                ผู้เช่า</th>
            <th class="text-center">
                รูปแบบ
            </th>
            <th class="text-center">
                วันที่เข้าพัก
            </th>
            <th class="text-center">
                วันที่สิ้นสุดสัญญา
            </th>
            <th class="text-center">
                หมายเหตุ
            </th>
        </tr>
    </thead>
    <tbody>
        @php $fgKey = null; @endphp
        @forelse ($list_data as $row)
        @php
            // บาง occupancy ยังไม่มีสัญญา/ผู้เช่า (เช่น จองแล้วยกเลิก) → กัน null
            $contract = $row->contract;
            $renter = $contract ? $contract->renter : null;
        @endphp
        {{-- หัวกลุ่มชั้น (รวมทุกตึก) แบบผังห้อง --}}
        @if ($fgKey !== trim((string) $row->fg_floor_name))
            @php $fgKey = trim((string) $row->fg_floor_name); @endphp
            @include('partials.floor-group-header', ['floor_name' => $row->fg_floor_name, 'mode' => 'table', 'colspan' => 8])
        @endif
        <tr class="odd text-center">
            <td class="text-center">
                {{ $loop->iteration + (($list_data->currentPage() - 1) * $list_data->perPage()) }}
            </td>
            <td class="text-center">
                {{ optional($row->room)->name ?? '-' }}
            </td>
            <td class="text-center">
                <span class="text-truncate">{{ $renter ? $renter->fullName() : '-' }}</span>
            </td>
            <td class="text-center" >
                @if($row->booking_type == 1)
                    <span class="badge bg-info" style="font-size: unset;" text-capitalized="">รายวัน</span>
                @else
                    <span class="badge bg-success" style="font-size: unset;" text-capitalized="">รายเดือน</span>
                @endif
            </td>
            <td class="text-center">
                 {{ $contract && $contract->contract_date ? date('d/m/Y', strtotime($contract->contract_date)) : '-' }}
            </td>
            <td class="text-center">
                 {{ $contract && $contract->contract_end_date ? date('d/m/Y', strtotime($contract->contract_end_date)) : '-' }}
            </td>
            <td class="text-start">
                {{ optional($contract)->remark }}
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

