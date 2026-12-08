<table class="table table-bordered table-hover mb-0" id="DataTables_Table_0" style="min-width: 1400px;">
    <thead class="border-top">
        <tr class="table-info">
            <th class="text-center">หมายเลขการจอง</th>
            <th class="text-center">วันที่จอง</th>
            <th class="text-center">วันที่ยกเลิก</th>
            <th class="text-center">ช่องทางการจอง</th>
            <th class="text-center">ชื่อผู้จอง</th>
            <th class="text-center">วันที่เช็คอิน</th>
            <th class="text-center">วันที่เช็คเอ้าท์</th>
            <th class="text-center">จำนวนคืน</th>
            <th class="text-center">ห้อง</th>
            <th class="text-center">สถานะ</th>
            <th class="text-center">ค่าห้องพัก</th>
            <th class="text-center">รวมสุทธิ</th>
            <th class="text-center">ชำระเงินแล้ว</th>
            <th class="text-center">ค้างชำระ</th>
            <th class="text-center">หมายเหตุ</th>
        </tr>
    </thead>
    <tbody>
        @php $fgKey = null; @endphp
        @forelse ($list_data as $r)
            {{-- หัวกลุ่มชั้น (รวมทุกตึก) แบบผังห้อง --}}
            @if ($fgKey !== trim((string) $r->fg_floor_name))
                @php $fgKey = trim((string) $r->fg_floor_name); @endphp
                @include('partials.floor-group-header', ['floor_name' => $r->fg_floor_name, 'mode' => 'table', 'colspan' => 15])
            @endif
            <tr>
                <td class="text-primary fw-medium">{{ $r->invoice_number }}</td>
                <td class="text-center">{{ $r->booking_date ? date('d/m/Y', strtotime($r->booking_date)) : '-' }}</td>
                <td class="text-center">{{ $r->cancel_date ? date('d/m/Y', strtotime($r->cancel_date)) : '-' }}</td>
                <td class="text-center">{{ $r->booking_channel ?? '-' }}</td>
                <td>{{ $r->renter_name }}</td>
                <td class="text-center">{{ $r->check_in ? date('d/m/Y', strtotime($r->check_in)) : '-' }}</td>
                <td class="text-center">{{ $r->check_out ? date('d/m/Y', strtotime($r->check_out)) : '-' }}</td>
                <td class="text-center">{{ $r->nights }} คืน</td>
                <td>{{ $r->room_name }}</td>
                <td class="text-center">
                    <span class="badge bg-label-{{ $r->status_class }}">{{ $r->status_label }}</span>
                </td>
                <td class="text-end">{{ number_format($r->room_rate) }}</td>
                <td class="text-end">{{ number_format($r->net_total) }}</td>
                <td class="text-end text-success fw-medium">{{ number_format($r->paid) }}</td>
                <td class="text-end {{ $r->balance > 0 ? 'text-danger fw-medium' : '' }}">{{ number_format($r->balance) }}</td>
                <td>{{ $r->remark }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="15" class="text-center text-muted py-4">
                    <i class="ti ti-file-search" style="font-size: 24px;"></i><br>
                    ไม่พบข้อมูล
                </td>
            </tr>
        @endforelse
    </tbody>
</table>
@include('layout/pagination')
<script>
    $('#stat-total').text("{{ $count_total }}");
    $('#stat-checkin').text("{{ $count_checkin }}");
    $('#stat-checkout').text("{{ $count_checkout }}");
    $('#stat-cancel').text("{{ $count_cancel }}");
    $('#sum-net').text("{{ number_format($sum_net) }}");
    $('#sum-paid').text("{{ number_format($sum_paid) }}");
    $('#sum-balance').text("{{ number_format($sum_balance) }}");
</script>
