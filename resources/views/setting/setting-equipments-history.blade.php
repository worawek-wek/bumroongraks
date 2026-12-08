{{-- ประวัติการเบิก/คืนอุปกรณ์ — จาก equipment_withdraw_historys (บวก = เบิก, ลบ = คืนสต็อก) --}}
<table class="datatables-basic table dataTable no-footer dtr-column"
        id="DataTables_Table_0" aria-describedby="DataTables_Table_0_info">
    <thead class="border-top">
        <tr class=" table-info">
            <th class="text-center" style="width: 40px;">ลำดับ</th>
            <th class="text-center">วันที่</th>
            <th class="text-center">รายการ</th>
            <th class="text-center">ห้อง</th>
            <th class="text-center">จำนวน</th>
            <th class="text-center">โดย</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($histories as $row)
            <tr class="odd">
                <td class="text-center">{{ $loop->iteration }}</td>
                <td class="text-center text-nowrap">{{ $row->created_at ? date('d/m/Y H:i', strtotime($row->created_at)) : '-' }}</td>
                <td class="text-center">
                    {{ optional($row->notificate)->title ?? '-' }}
                    <div class="small text-muted">{{ $row->remark }}</div>
                </td>
                <td class="text-center">{{ optional($row->room)->name ?? '-' }}</td>
                <td class="text-center text-nowrap">
                    @if ($row->qty > 0)
                        <span class="text-danger fw-semibold">เบิก {{ number_format($row->qty) }}</span>
                    @else
                        <span class="text-success fw-semibold">คืน {{ number_format(abs($row->qty)) }}</span>
                    @endif
                </td>
                <td class="text-center">
                    @if ($row->user)
                        @include('partials.user-avatar', ['avatarUser' => $row->user, 'size' => 40, 'zoom' => true])
                    @else
                        -
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="text-center text-muted py-4">
                    <i class="ti ti-file-search" style="font-size: 24px;"></i><br>
                    ยังไม่มีประวัติการเบิก
                </td>
            </tr>
        @endforelse
    </tbody>
</table>
