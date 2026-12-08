<table class="datatables-products table table-bordered dataTable no-footer dtr-column"
    id="DataTables_Table_0" aria-describedby="DataTables_Table_0_info" style="width: 100%;">
    <thead class="border-top">
        <tr class="text-center table-info text-nowrap">
            <th class="text-center">ลำดับ</th>
            <th class="text-center">ห้อง</th>
            <th class="text-center">ผู้เช่า</th>
            <th class="text-center">วันเริ่มสัญญา</th>
            <th class="text-center">วันสิ้นสุดสัญญา</th>
            <th class="text-center">สถานะ</th>
            <th class="text-center">เงินประกัน (บาท)</th>
            <th class="text-center">วันที่รับเงินประกัน</th>
            <th class="text-center">เลขที่ใบเสร็จ</th>
            <th class="text-center">ยอดชำระเงินประกัน <br>(บาท)</th>
            <th class="text-center">คืนเงินประกัน <br>(บาท)</th>
            <th class="text-center">ยึดเงินประกัน <br>(บาท)</th>
            <th class="text-center">วันที่ย้ายออก</th>
            <th class="text-center">หมายเหตุ</th>
        </tr>
    </thead>
    <tbody>
        @php $fgKey = null; @endphp
        @forelse ($list_data as $row)
            {{-- หัวกลุ่มชั้น (รวมทุกตึก) แบบผังห้อง --}}
            @if ($fgKey !== trim((string) $row->fg_floor_name))
                @php $fgKey = trim((string) $row->fg_floor_name); @endphp
                @include('partials.floor-group-header', ['floor_name' => $row->fg_floor_name, 'mode' => 'table', 'colspan' => 14])
            @endif
            @php
                $moved  = $row->deposit_move_out ? true : false;
                $seized = $moved ? $row->deposit_seized : 0; // ยึด = รายการ "ยึดเงินประกัน" (บิลย้ายออก) + ผู้เช่าหนี้
                $refund = $moved ? max(0, $row->deposit_move_out->total_amount - $seized) : null; // คืนสุทธิ
            @endphp
            <tr class="text-center text-nowrap">
                <td>{{ $list_data->firstItem() + $loop->index }}</td>
                <td class="fw-bold">{{ $row->room_name }}</td>
                <td class="text-start">{{ trim($row->renter_name) !== '' ? $row->renter_name : '-' }}</td>
                <td>{{ $row->contract_date ? date('d/m/Y', strtotime($row->contract_date)) : '-' }}</td>
                <td>{{ $row->contract_end_date ? date('d/m/Y', strtotime($row->contract_end_date)) : '-' }}</td>
                <td>
                    @php $ds = \App\Models\Receipt::DEPOSIT_STATUS[$row->deposit_status]; @endphp
                    <span class="badge bg-label-{{ $ds['class'] }}"><i class="ti {{ $ds['icon'] }} me-1"></i>{{ $ds['label'] }}</span>
                </td>
                <td class="text-end">{{ number_format($row->security_deposit ?? $row->total_amount) }}</td>
                <td>{{ $row->created_at ? date('d/m/Y', strtotime($row->created_at)) : '-' }}</td>
                <td>{{ $row->receipt_number ?? '-' }}</td>
                <td class="text-end">{{ number_format($row->total_amount) }}</td>
                <td class="text-end text-success">{{ $moved ? number_format($refund) : '' }}</td>
                <td class="text-end text-danger">{{ $moved ? number_format($seized) : '' }}</td>
                <td>{{ $moved && $row->deposit_move_out->created_at ? date('d/m/Y', strtotime($row->deposit_move_out->created_at)) : '' }}</td>
                <td class="text-start">{{ $row->remark }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="14" class="text-center text-muted py-4">
                    <i class="ti ti-file-search" style="font-size: 24px;"></i><br>
                    ไม่พบข้อมูล
                </td>
            </tr>
        @endforelse
    </tbody>
</table>
@include('layout/pagination')
