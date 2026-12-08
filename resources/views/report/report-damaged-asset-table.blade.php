<table class="datatables-products table table-bordered dataTable no-footer dtr-column"
    id="DataTables_Table_0" aria-describedby="DataTables_Table_0_info" style="width: 100%;">
    <thead class="border-top">
        <tr class="text-center table-info text-nowrap">
            <th class="text-center">ห้อง</th>
            <th class="text-center">ผู้เช่า</th>
            <th class="text-center">ทรัพย์สินที่เสียหาย</th>
            <th class="text-center">ราคาทรัพย์สินที่เสียหาย</th>
            <th class="text-center">วันที่ตรวจสอบ</th>
            <th class="text-center">ตรวจสอบโดย</th>
            <th class="text-center">หมายเหตุ</th>
            <th class="text-center">รูปภาพ</th>
        </tr>
    </thead>
    <tbody>
        @php $fgKey = null; @endphp
        @forelse ($groups as $group)
            @php
                $first    = $group->first();
                $room_sum = $group->sum('damage_price');
            @endphp
            {{-- หัวกลุ่มชั้น (รวมทุกตึก) แบบผังห้อง --}}
            @if ($fgKey !== trim((string) $first->fg_floor_name))
                @php $fgKey = trim((string) $first->fg_floor_name); @endphp
                @include('partials.floor-group-header', ['floor_name' => $first->fg_floor_name, 'mode' => 'table', 'colspan' => 8])
            @endif
            {{-- แถวหัวกลุ่ม: ห้อง / ผู้เช่า / จำนวนชิ้น / ราคารวมของห้อง --}}
            <tr class="fw-bold" style="background-color:#f5f5f7;">
                <td class="align-middle">{{ $first->room_name }}</td>
                <td class="align-middle">{{ trim($first->renter_name) ? $first->renter_name : '-' }}</td>
                <td class="text-center align-middle">{{ count($group) }}</td>
                <td class="text-end align-middle">{{ number_format($room_sum) }}</td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
            </tr>
            {{-- แถวรายละเอียดทีละชิ้น --}}
            @foreach ($group as $row)
                <tr class="text-center">
                    <td></td>
                    <td></td>
                    <td class="text-center">{{ $row->asset_name }}</td>
                    <td class="text-end">{{ number_format($row->damage_price) }}</td>
                    <td>{{ $row->inspected_at ? date('d/m/Y', strtotime($row->inspected_at)) : '-' }}</td>
                    <td>{{ $row->inspector_name ?? '-' }}</td>
                    <td class="text-start">{{ $row->remark }}</td>
                    <td class="text-nowrap">
                        @if ($row->image_name)
                            <button type="button" class="btn btn-xs btn-label-info text-black px-2 mb-1"
                                    onclick="showAssetImage('{{ asset('upload/asset/' . $row->image_name) }}')">
                                <i class="ti ti-photo me-1"></i>ภาพก่อนเข้าพัก
                            </button>
                        @endif
                        @if ($row->image_move_out)
                            <button type="button" class="btn btn-xs btn-label-warning text-black px-2 mb-1"
                                    onclick="showAssetImage('{{ asset('upload/asset/' . $row->image_move_out) }}')">
                                <i class="ti ti-photo me-1"></i>ภาพก่อนย้ายออก
                            </button>
                        @endif
                        @if (!$row->image_name && !$row->image_move_out)
                            <span class="text-muted">-</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        @empty
            <tr>
                <td colspan="8" class="text-center text-muted py-4">
                    <i class="ti ti-file-search" style="font-size: 24px;"></i><br>
                    ไม่พบข้อมูล
                </td>
            </tr>
        @endforelse

        @if (count($groups) > 0)
            <tr class="fw-bold" style="background-color:#ececef;">
                <td colspan="3" class="text-end">รวม</td>
                <td class="text-end">{{ number_format($grand_total) }}</td>
                <td colspan="4"></td>
            </tr>
        @endif
    </tbody>
</table>
