<table
    class="datatables-products table table-bordered dataTable no-footer dtr-column"
    id="DataTables_Table_0" aria-describedby="DataTables_Table_0_info"
    style="width: 1396px;">
    <thead class="border-top table-info">
        <tr class="text-nowrap ">
            <th class="control sorting_disabled dtr-hidden" rowspan="2"
                style="width: 0px; display: none;" aria-label=""></th>
            <th class="text-center" rowspan="2" style="padding: 0 50px;">ห้อง</th>
            <th class="text-center" colspan="7">บิลค่าเช่าห้อง</th>
            <th class="text-center" colspan="2">บิลจองห้อง</th>
            <th class="text-center" colspan="2">บิลเงินประกัน</th>
            <th class="text-center" colspan="2">บิลย้ายออก</th>
            <th class="text-center" rowspan="2">คืนเงินประกัน</th>
            <th class="text-center" rowspan="2">หมายเหตุ</th>
        </tr>
        <tr class="text-nowrap">
            <th>ค่าเช่าห้อง</th>
            <th>ค่าน้ำ</th>
            <th>ค่าไฟ</th>
            <th>ค่าที่จอดรถยนต์</th>
            <th>ค่าที่จอดรถมอเตอร์ไซค์</th>
            <th>ส่วนกลาง</th>
            <th>ค่าไฟเกิน</th>
            <th>ค่ามัดจำการจอง</th>
            <th>คืนมัดจำการจอง</th>
            <th>ค่าประกันห้อง</th>
            <th>หักค่ามัดจำจอง</th>
            <th>ค่าน้ำ</th>
            <th>ค่าไฟ</th>
        </tr>
    </thead>
    <tbody>
        @php $fgKey = null; @endphp
        @forelse ($list_data as $row)
            {{-- หัวกลุ่มชั้น (รวมทุกตึก) แบบผังห้อง --}}
            @if ($fgKey !== trim((string) $row->fg_floor_name))
                @php $fgKey = trim((string) $row->fg_floor_name); @endphp
                @include('partials.floor-group-header', ['floor_name' => $row->fg_floor_name, 'mode' => 'table', 'colspan' => 17])
            @endif
            <tr class="odd text-center">
                <td class="  control" tabindex="0" style="display: none;">
                </td>
                <td class="sorting_1">{{ $row->room_name }}</td>
                <td><span class="text-truncate">{{ number_format($row->rent) }}</span>
                </td>
                <td><span>{{ number_format($row->water) }}</span></td>
                <td><span>{{ number_format($row->electricity) }}</span></td>
                <td><span>{{ number_format($row->car_parking) }}</span></td>
                <td><span>{{ number_format($row->motorcycle_parking) }}</span></td>
                <td><span>{{ number_format($row->common_fee) }}</span></td>
                <td><span>{{ number_format($row->electricity_over) }}</span></td>
                <td><span>{{ number_format($row->booking) }}</span></td>
                <td><span>{{ number_format($row->booking_refund) }}</span></td>
                <td><span>{{ number_format($row->deposit) }}</span></td>
                <td><span>{{ number_format($row->booking_deducted) }}</span></td>
                <td><span>{{ number_format($row->move_out_water) }}</span></td>
                <td><span>{{ number_format($row->move_out_electricity) }}</span></td>
                <td><span>{{ number_format($row->deposit_refund) }}</span></td>
                <td class="text-start"><span>{{ $row->remark }}</span></td>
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
