<table class="table table-bordered table-hover mb-0" style="width: 100%;">
    <thead class="border-top">
        <tr class="table-info">
            <th class="text-center">ลำดับ</th>
            <th class="text-center">เลขที่ใบเสร็จ</th>
            <th class="text-center">เลขที่บิล</th>
            <th class="text-center">ห้อง</th>
            <th class="text-center">ผู้เช่า</th>
            <th class="text-center">จำนวนเงิน (บาท)</th>
            <th class="text-center">วันที่ใบเสร็จ</th>
            <th class="text-center">วันที่ยกเลิก</th>
            <th class="text-center">ยกเลิกโดย</th>
            <th class="text-center" width="12%">เหตุผลการยกเลิก</th>
        </tr>
    </thead>
    <tbody>
        @php $fgKey = null; @endphp
        @forelse ($list_data as $r)
            {{-- หัวกลุ่มชั้น (รวมทุกตึก) แบบผังห้อง --}}
            @if ($fgKey !== trim((string) $r->fg_floor_name))
                @php $fgKey = trim((string) $r->fg_floor_name); @endphp
                @include('partials.floor-group-header', ['floor_name' => $r->fg_floor_name, 'mode' => 'table', 'colspan' => 10])
            @endif
            <tr>
                <td class="text-center">{{ $list_data->firstItem() + $loop->index }}</td>
                <td class="text-center">{{ $r->receipt_number }}</td>
                <td class="text-center">{{ $r->invoice_number ?? '-' }}</td>
                <td class="text-center">{{ $r->room_name }}</td>
                <td>{{ trim($r->renter_name) ?: '-' }}</td>
                <td class="text-end text-warning fw-medium">{{ number_format($r->total_amount) }}</td>
                <td class="text-center">{{ $r->payment_date ? date('d/m/Y', strtotime($r->payment_date)) : '-' }}</td>
                <td class="text-center">{{ $r->updated_at ? date('d/m/Y', strtotime($r->updated_at)) : '-' }}</td>
                <td class="text-center">{{ $r->cancel_by ?? '-' }}</td>
                <td>{{ $r->cancel_remark }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="10" class="text-center text-muted py-4">
                    <i class="ti ti-file-search" style="font-size: 24px;"></i><br>
                    ไม่พบข้อมูล
                </td>
            </tr>
        @endforelse
    </tbody>
</table>
@include('layout/pagination')
<script>
    $('#stat-count').text("{{ $count_cancel }}");
    $('#stat-amount').text("{{ number_format($sum_amount) }}");
</script>
