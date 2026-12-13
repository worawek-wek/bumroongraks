
<table class="datatables-basic table table-hover dataTable no-footer dtr-column"
id="DataTables_Table_0" aria-describedby="DataTables_Table_0_info">
<thead class="border-top">
    <tr class=" table-info">
        <th class="text-center">
            วันที่
        </th>
        <th class="text-center">
            เลขที่ใบเสร็จ
        </th>
        <th class="text-center">
            รายละเอียด
        </th>
        <th class="text-center">
            ห้อง
        </th>
        <th class="text-center">
            หมวดหมู่
        </th>
        <th class="text-center">
            จำนวนเงิน
        </th>
        <th class="text-center">
            ช่องทางการชำระเงิน
        </th>
        <th class="text-center">
            โดย
        </th>
    </tr>
</thead>
<tbody>
    @foreach ($list_data as $key => $row)
    @php
        // ต้องเช็ค receipt ก่อน เพราะ null == 0 เป็น true ใน PHP (แถวที่ไม่มีใบเสร็จจะขึ้นยกเลิกผิด ๆ)
        $is_cancelled = $row->receipt && $row->receipt->ref_status_id == 0; // 0 = ยกเลิก

        // การคลิกเพื่อดูรายละเอียดอยู่ที่ "ช่องข้อมูล" ไม่ใช่ทั้งแถว
        // ปุ่มพิมพ์ / ยกเลิก / แก้ไข ย้ายไปอยู่ในหน้าต่างรายละเอียด (view-expenses) — ตารางไม่มีช่องจัดการ
        $row_click = 'style="cursor: pointer" data-bs-toggle="modal" data-bs-target="#insurance" onclick="view('.$row->id.')"';
    @endphp
    <tr class="odd">
        <td class="text-center" {!! $row_click !!}>{{ date('d/m/Y', strtotime($row->date)) }}</td>
        {{-- <td class="text-center">RC202404000121</td> --}}
        <td class="text-center" {!! $row_click !!}>
            {{ $row->receipt->receipt_number ?? '-' }}
            @if ($is_cancelled)
                <br><span class="badge bg-label-danger">ยกเลิกแล้ว</span>
            @endif
        </td>
        <td class="text-center" {!! $row_click !!}>{{ $row->label }}</td>
        <td class="text-center" {!! $row_click !!}>{{ $row->room->name ?? "รายจ่ายของ Office" }}</td>
        <td class="text-center" {!! $row_click !!}>{{ $row->category->name ?? '-' }}</td>
        @php
            // ใบที่ยกเลิก = 0.00 แบบ Horga (ผลรวมตารางตรงกับยอดสรุป) — ดู IncomeExpenses::displayAmountOf
            $amount_value = \App\Models\IncomeExpenses::displayAmountOf($row);
        @endphp
        <td class="text-center {{ $is_cancelled ? 'text-muted' : ($amount_value < 0 ? 'text-danger' : 'text-success') }}" {!! $row_click !!}>
            {{ number_format($amount_value, 2) }}
        </td>
        @php
            $ie_channel = \App\Models\IncomeExpenses::paymentChannelOf($row);
            $ie_slip_url = \App\Models\IncomeExpenses::slipUrlOf($row);
        @endphp
        {{-- ช่องนี้ไม่ผูก row_click — คลิกรูปสลิปแล้วไม่เปิดโมดัลรายละเอียดตามไปด้วย --}}
        <td class="text-center">
            {{ \App\Models\IncomeExpenses::PAYMENT_CHANNELS[$ie_channel] ?? '-' }}
            @if ($ie_slip_url)
                <div class="mt-1">
                    <a href="{{ $ie_slip_url }}" title="ดูสลิปขนาดเต็ม"
                       data-image-viewer="หลักฐานการโอนเงิน {{ $row->receipt->receipt_number ?? '' }}">
                        <img src="{{ $ie_slip_url }}" alt="สลิปโอนเงิน" style="max-width: 60px; max-height: 60px; border: 1px solid #dbdade; border-radius: 4px; cursor: zoom-in;">
                    </a>
                    @php $ie_slip_count = $row->receipt ? count($row->receipt->evidence_list) : 0; @endphp
                    @if ($ie_slip_count > 1)
                        <span class="badge bg-label-primary ms-1" title="มีสลิป {{ $ie_slip_count }} รูป (ดูทั้งหมดในรายละเอียด)">+{{ $ie_slip_count - 1 }}</span>
                    @endif
                </div>
            @endif
        </td>
        {{-- โดย = รูปประจำตัว (ชี้ดูชื่อ / คลิกดูรูปใหญ่) --}}
        <td class="text-center" {!! $row_click !!}>@include('partials.user-avatar', ['avatarUser' => $row->user, 'size' => 40, 'zoom' => true])</td>
    </tr>
    @endforeach
</tbody>
</table>
    @include('layout/pagination')
