<style>
    .expires-table td,
    .expires-table th{
        color:black !important;
        font-weight:500;
    }
    /* แถวคลิกได้ → ไปที่แท็บสัญญาเช่าของห้องนั้น */
    .expires-row{
        cursor:pointer;
    }
    .expires-row:hover td{
        background-color:rgba(0,0,0,0.06);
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
                สถานะสัญญา
            </th>
            <th class="text-center">
                วันที่สิ้นสุดสัญญา
            </th>
        </tr>
    </thead>
    <tbody>
        @php
            $num = 1;
        @endphp
        @foreach ($list_data as $key => $row2)
        @php
            // ข้ามห้องที่ยังไม่มีสัญญา (ไม่มี contract ผูกกับ occupancy)
            if(!$row2->contract || !$row2->contract->contract_end_date){
                continue;
            }
            $today = Carbon\Carbon::today();
            $endDate = Carbon\Carbon::parse($row2->contract->contract_end_date); // สมมุติว่า field = contract_end_date
            $daysLeft = $today->diffInDays($endDate, false); // false = ให้ได้ค่าติดลบถ้าเลยแล้ว

            if($daysLeft > 60){
                continue;
            }
        @endphp
        {{-- คลิกแถว → เปิดรายละเอียดห้องที่แท็บ "สัญญาเช่า" (openRoomContract อยู่ใน room/index.blade.php) --}}
        <tr class="odd expires-row @if($row2->status > 1) @if($daysLeft <= 60 && $daysLeft >= 0) bg-warning-subtle  {{-- ห้องใกล้ครบกำหนด --}}@elseif($daysLeft < 0) bg-secondary-subtle {{-- ห้องที่หมดสัญญาแล้ว --}}@endif @endif"
            title="ดูสัญญาเช่าห้อง {{ $row2->name }}" onclick="openRoomContract({{ $row2->id }})">
            <td class="text-center">
                {{ $num++ }}
            </td>
            <td class="text-center">
                {{ $row2->name }}
            </td>
            <td class="text-center">
                @if ($row2->status != 0)
                    <span class="text-truncate">{{ $row2->room_for_rent_main?->renter?->fullName() ?? $row2->contract?->renter?->fullName() ?? $row2->contract?->name ?? '' }}</span>
                @endif
            </td>
            <td class="text-center" >
                @if($row2->occupancy?->booking_type == 1)
                    <span class="text-info fw-bold">รายวัน</span>
                @else
                    <span class="text-success fw-bold">รายเดือน</span>
                @endif
            </td>
            <td class="text-center">
                 @if($row2->status > 1) @if($daysLeft <= 60 && $daysLeft >= 0) <span class="text-warning"><b>ใกล้หมดสัญญา</b></span> @elseif($daysLeft < 0) <span class="text-danger"><b>หมดสัญญาแล้ว</b></span> @endif @endif
            </td>
            <td class="text-center">
                 <b>{{ date('d/m/Y',strtotime($row2->contract->contract_end_date)) }}</b>
            </td>
        </tr>
        @endforeach

    </tbody>
</table>
<!-- END: Data List -->
<!-- BEGIN: Pagination -->

</div>
