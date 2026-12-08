<table class="datatables-products table dataTable no-footer dtr-column"
    id="DataTables_Table_0" aria-describedby="DataTables_Table_0_info"
    style="width: 1396px;">
    <thead class="border-top">
        <tr class=" table-info">
            <th class="text-center" tabindex="0" style="width: 40px;">
                ห้อง
            </th>
            <th class="text-center">
                ชื่อผู้จอง</th>
            <th class="text-center">
                วันที่จอง
            </th>
            <th class="text-center">
                วันที่เข้าพัก
            </th>
            <th class="text-center">
                ช่องทาง
            </th>
            <th class="text-center">
                รับจองโดย
            </th>
            <th class="text-center">
                ค่ามัดจำ
            </th>
            <th class="text-center">
                สถานะ
            </th>
        </tr>
    </thead>
    <tbody>
        @php $fgKey = null; @endphp
        @forelse ($list_data as $row)
            {{-- หัวกลุ่มชั้น (รวมทุกตึก) แบบผังห้อง --}}
            @if ($fgKey !== trim((string) $row->fg_floor_name))
                @php $fgKey = trim((string) $row->fg_floor_name); @endphp
                @include('partials.floor-group-header', ['floor_name' => $row->fg_floor_name, 'mode' => 'table', 'colspan' => 8])
            @endif
            <tr class="odd">
                <td class="text-center">{{ $row->room_name }}</td>
                <td class="text-center"><span class="text-truncate">{{ $row->renter_name }}</span>
                </td>
                <td class="text-center"><span>{{ $row->booking_date ? date('d/m/Y', strtotime($row->booking_date)) : '-' }}</span></td>
                <td class="text-center"><span>{{ $row->stay_date ? date('d/m/Y', strtotime($row->stay_date)) : '-' }}</span></td>
                <td class="text-center"><span>{{ $row->channel }}</span></td>
                <td class="text-center"><span>{{ $row->user_name }}</span></td>
                <td class="text-center"><span>{{ number_format($row->deposit) }}</span></td>
                <td class="text-center">
                    @if (!$row->is_cancel)
                    <span class="badge bg-label-success"
                        text-capitalized="">{{ $row->status_label }}</span>
                    @else
                    <span class="badge bg-label-danger"
                        text-capitalized="">{{ $row->status_label }}</span>
                    <div class="small text-muted mt-1" style="white-space: pre-line; max-width: 220px; margin: 0 auto;">เหตุผล: {{ $row->cancel_remark ?: '-' }}</div>
                    @endif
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
{{-- เนื้อหา popup รับ/คืน ค่ามัดจำการจอง แยกตามพนักงาน — script ด้านล่างย้ายเข้า modal ในหน้าหลัก --}}
@foreach (['In' => [$booking_in, 'รับโดย'], 'Out' => [$booking_out, 'คืนโดย']] as $bk => [$bdata, $blabel])
    <template id="booking{{ $bk }}Tpl">
        @forelse ($bdata['users'] as $u)
            <div class="d-flex align-items-center justify-content-between py-2">
                <div class="d-flex align-items-center">
                    <span class="text-muted me-3">{{ $blabel }} :</span>
                    <span class="avatar avatar-sm me-3">
                        <span class="avatar-initial rounded-circle bg-label-secondary"><i class="ti ti-user"></i></span>
                    </span>
                    <span>{{ $u['name'] }}</span>
                </div>
                <span>{{ number_format($u['amount']) }}</span>
            </div>
        @empty
            <div class="text-center text-muted py-3">ไม่มีรายการ</div>
        @endforelse
    </template>
@endforeach
<script>
    $('#all-booking').html("{{ $reserve }}");
    $('#all-booking-cancel').html("{{ $cancel }}");
    $('#booking-in-total').text("{{ number_format($booking_in['total']) }}");
    $('#booking-out-total').text("{{ number_format($booking_out['total']) }}");
    $('#bookingInBody').html($('#bookingInTpl').html());
    $('#bookingOutBody').html($('#bookingOutTpl').html());
</script>
