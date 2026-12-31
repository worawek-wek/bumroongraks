<table class="datatables-products table dataTable no-footer dtr-column"
    id="DataTables_Table_0" aria-describedby="DataTables_Table_0_info">
    <thead class="border-top">
        <tr class="text-center table-info">
            <th class="control  dtr-hidden" rowspan="1"
                colspan="1" style="width: 0px; display: none;"
                aria-label=""></th>
            <th class="text-center" style="padding: 0 50px;">
                ห้อง
            </th>
            <th class="text-center">
                ชื่อผู้เช่า
            </th>
            <th class="text-center" style="width: 57px;">
                เลขที่ใบเสร็จ
            </th>
            <th class="text-center" style="width: 150px;">
                วันที่รับชำระ
            </th>
            <th class="text-nowrap text-center" style="padding: 0 20px !important;">
                ช่องทาง
            </th>
            <th class="text-nowrap text-center" style="padding: 0 50px !important;">
                รับชำระโดย
            </th>
            {{-- <th class="text-center">
                รวม
            </th> --}}
            <th class="text-center" style="width: 100px;">
                ค่าห้องเช่า
            </th>
            <th class="text-center">
                ค่าน้ำ
            </th>
            <th class="text-center">
                ค่าไฟ
            </th>
            <th class="text-center">
                ค่าที่จอด <br> รถยนต์
            </th>
            <th class="text-center">
                ค่าที่จอด <br> รถมอเตอร์ไซค์
            </th>
            <th class="text-nowrap text-center">
                อื่น ๆ
            </th>
            <th class="text-nowrap text-center">
                ส่วนลด
            </th>
            <th class="text-center">
                รวม
            </th>
            <th class="text-center">
                สถานะ
            </th>
            <th class="text-center">
                หมายเหตุ
            </th>
            <!-- <th class="sorting_disabled" rowspan="1" colspan="1"
                style="width: 87px;" aria-label="Actions">จัดการ</th> -->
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
            <tr class="even table-success" align="center">
                <td class="control" tabindex="0" style="display: none;">
                </td>
                <td class="sorting_1">{{ optional($row->room)->name ?? $row->room_name }}</td>
                {{-- ชื่อผู้จ่ายตามใบเสร็จ (receipts.ref_renter_id) — เดิมใช้ผู้เช่าปัจจุบันของห้อง ทำให้รายงานเดือนเก่าขึ้นชื่อคนใหม่ --}}
                <td><span class="text-truncate">{{ optional($row->renter)->fullName() }}</span></td>
                <td><span>{{ @$row->receipt_number ?? '-' }}</span></td>
                <td style="padding: 0 22px;"><span>
                    @if ($row->payment_date)
                        {{ date('d/m/Y', strtotime($row->payment_date)) }}
                    @endif
                </span></td>
                <td>
                    @if (in_array($row->ref_status_id,[2,5]))
                        <span>
                        {{ \App\Models\IncomeExpenses::PAYMENT_CHANNELS[$row->payment_channel] ?? '-' }}    
                        </span>
                    @endif    

                </td>
                <td>
                    <span>
                        @if (in_array($row->ref_status_id,[2,5]))
                            {{ optional($row->user)->name }}
                        @endif    
                    </span>
                </td>
                <td><span>{{ number_format($row->rent_room_amount) }}</span></td>
                <td><span>{{ number_format(@$row->payment_water->price ?? 0) }}</span></td>
                <td><span>{{ number_format(@$row->payment_electricity->price ?? 0) }}</span></td>
                <td><span>{{ number_format(@$row->payment_car_parking_fee->price ?? 0) }}</span></td>
                <td><span>{{ number_format(@$row->payment_motorcycle_parking_fee->price ?? 0) }}</span></td>
                <td><span>{{ number_format($row->rb_other_amount ?? 0) }}</span></td>{{-- ReportController::rentBillReceipts (ไม่นับซ้ำกับคอลัมน์อื่น) --}}
                <td><span>{{ number_format(@$row->payment_discount_total_amount ?? 0) }}</span></td>
                <td><span>{{ number_format($row->total_amount) }}</span></td>
                <td><span class="badge bg-label-{{ @$row->status->color ?? 'secondary' }}"
                        text-capitalized="">{{ @$row->status->name ?? '-' }}</span></td>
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
    <div class="ps-4 py-3 text-muted">ทั้งหมด {{ number_format($list_data->count()) }} รายการ</div>
