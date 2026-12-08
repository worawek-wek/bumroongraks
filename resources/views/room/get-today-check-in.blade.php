<style>
    .expires-table td,
    .expires-table th{
        color:black !important;
        font-weight:500;
    }
</style>
<table class="expires-table datatables-basic table dataTable no-footer dtr-column"
    id="DataTables_Table_0" aria-describedby="DataTables_Table_0_info">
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
                วันที่สิ้นสุด
            </th>
            <th class="text-center">
                จัดการ
            </th>
        </tr>
    </thead>
    <tbody>
        @php
            $num = 1;
        @endphp
        @forelse ($list_data as $key => $row2)
        @php
            // เลยวันเข้าพักมาแล้วแต่ยังไม่เช็คอิน -> แถวเหลือง (warning) + บอกจำนวนวันที่เลย
            $start_stay = @$row2->room_for_rent->start_stay_date;
            $late_days = $start_stay ? \Carbon\Carbon::parse($start_stay)->startOfDay()->diffInDays(\Carbon\Carbon::today(), false) : 0;
        @endphp
        <tr class="odd {{ $late_days > 0 ? 'bg-warning-subtle' : 'bg-success-subtle' }}">
            <td class="text-center">
                {{ $num++ }}
            </td>
            <td class="text-center">
                {{ @$row2->room->name }}
            </td>
            <td class="text-center">
                <span class="text-truncate">{{ @$row2->room_for_rent->renter->fullName() ?? '' }}</span>
            </td>
            <td class="text-center" >
                @if($row2->booking_type == 1)
                    <span class="text-info fw-bold">รายวัน</span>
                @else
                    <span class="text-success fw-bold">รายเดือน</span>
                @endif
            </td>
            <td class="text-center">
                {{ $start_stay ? date('d/m/Y', strtotime($start_stay)) : '-' }}
                @if ($late_days > 0)
                    <div class="small text-danger fw-bold">เลยวันเช็คอิน {{ $late_days }} วัน</div>
                @endif
            </td>
            <td class="text-center">
                {{ @$row2->room_for_rent->end_stay_date ? date('d/m/Y', strtotime($row2->room_for_rent->end_stay_date)) : '-' }}
            </td>
            <td class="text-center">
                <a href="{{ url('room/check-in-detail/'.$row2->id) }}"
                    class="btn btn-sm btn-primary waves-effect waves-light">
                    <i class="fa-solid fa-right-to-bracket me-1"></i> เช็คอิน
                </a>
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="7" class="text-center text-muted py-3">ไม่มีห้องรอเช็คอินวันนี้ หรือห้องที่เลยวันเช็คอิน</td>
        </tr>
        @endforelse

    </tbody>
</table>
<!-- END: Data List -->
<!-- BEGIN: Pagination -->

</div>
