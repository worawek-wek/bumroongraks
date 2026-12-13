{{-- เนื้อหาใบเสร็จรับเงิน (สถานะการชำระ + วันที่/ช่องทาง + ตารางรายการ + หมายเหตุ + หลักฐานการชำระ)
     ใช้ร่วม: เมนูบิลค่าเช่า (bill/payment.blade.php) และหน้าต่างรายละเอียดรายรับ-รายจ่าย (income-expenses/view-expenses.blade.php)
     @include('partials.receipt-detail', ['receipt' => $item_receipt, 'room' => $room])
     ปุ่มพิมพ์/ยกเลิก ให้หน้าที่เรียกใส่เอง (ฟังก์ชัน JS ของแต่ละหน้าไม่เหมือนกัน) --}}
@php
    $rd = $receipt;
    $rd_room = $room ?? null;
    $rd_channels = [1 => 'เงินสด', 2 => 'โอนเงิน', 3 => 'บัตรเครดิต', 4 => 'Agoda', 5 => 'Expedia', 6 => 'Airbnb', 7 => 'หักจากเงินประกัน'];
    $rd_days = ['Monday' => 'วันจันทร์', 'Tuesday' => 'วันอังคาร', 'Wednesday' => 'วันพุธ', 'Thursday' => 'วันพฤหัสบดี', 'Friday' => 'วันศุกร์', 'Saturday' => 'วันเสาร์', 'Sunday' => 'วันอาทิตย์'];
    $rd_is_cancelled = (string) $rd->ref_status_id === '0';
@endphp
<table class="table table-detail table-bordered">
    <thead>
        <tr>
            <th width="50%" style="vertical-align: middle;font-weight: 500;">สถานะบิล</th>
            <th style="vertical-align: middle; font-weight: 500;">
                <div style="display: flex; align-items: center; gap: 4px;">
                    @if ($rd_is_cancelled)
                        <i class="ti ti-square-x text-danger" style="font-size: 34px"></i>
                        <div>
                            <span class="text-danger">ยกเลิกแล้ว</span><br>
                            <span style="font-weight: 500; font-size: smaller;">
                                โดย {{ optional($rd->user_cancel)->name ?? '-' }}
                            </span>
                        </div>
                    @else
                        <i class="ti ti-checkbox text-success" style="font-size: 34px"></i>
                        <div>
                            <span class="text-success">ชำระเงิน ({{ $rd->payment_channel == 1 ? 'ผ่านเคาน์เตอร์หอพัก' : (\App\Models\IncomeExpenses::PAYMENT_CHANNELS[$rd->payment_channel] ?? 'ผ่านเคาน์เตอร์หอพัก') }})</span><br>
                            <span style="font-weight: 500; font-size: smaller;">
                                เมื่อ {{ date('d/m/Y , H:i น.', strtotime($rd->created_at)) }} โดย {{ optional($rd->user)->name ?? '-' }}
                            </span>
                        </div>
                    @endif
                </div>
            </th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td> วันที่รับชำระเงิน </td>
            <td>{!! ($rd_days[date('l', strtotime($rd->created_at))] ?? '').' &nbsp;'.date('d/m/Y', strtotime($rd->created_at)) !!}</td>
        </tr>
        <tr>
            <td> ช่องทางการชำระเงิน </td>
            <td>{{ $rd_channels[$rd->payment_channel] ?? '-' }}</td>
        </tr>
        @if ($rd_is_cancelled)
            {{-- ใบเสร็จที่ยกเลิกแล้ว: เหตุผล / ผู้ยกเลิก / วันที่ยกเลิก (updated_at = เวลาที่บันทึกการยกเลิก) --}}
            <tr class="table-danger">
                <td> เหตุผลการยกเลิก </td>
                <td class="text-danger fw-semibold">{{ filled($rd->cancel_remark) ? $rd->cancel_remark : '-' }}</td>
            </tr>
            <tr class="table-danger">
                <td> ยกเลิกโดย / วันที่ยกเลิก </td>
                <td>{{ optional($rd->user_cancel)->name ?? '-' }} &nbsp;·&nbsp; {{ $rd->updated_at ? date('d/m/Y , H:i น.', strtotime($rd->updated_at)) : '-' }}</td>
            </tr>
        @endif
    </tbody>
</table>
<table class="table table-detail table-bordered mt-4">
    <thead>
        <tr>
            <th width="70%" style="vertical-align: middle;font-weight: 500;">รายการ</th>
            <th class="text-end" style="vertical-align: middle;font-weight: 500;">จำนวนเงิน (บาท)</th>
        </tr>
    </thead>
    <tbody>
        @php $rd_amount = 0; @endphp
        @foreach ($rd->payment_list as $rd_item)
            <tr>
                <td class="{{ $rd_item->discount == 1 ? 'text-danger fw-bold' : '' }}">{{ $rd_item->title }}</td>
                @if ($rd_item->discount == 1)
                    @php $rd_amount -= $rd_item->price; @endphp
                    <td class="text-danger fw-bold text-end">{{ number_format(0 - $rd_item->price) }}</td>
                @else
                    @php $rd_amount += $rd_item->price; @endphp
                    <td class="text-end">{{ number_format(\App\Models\Room::billItemDisplayPrice($rd_room, $rd_item)) }}</td>
                @endif
            </tr>
            @include('partials.rent-breakdown-rows', ['item' => $rd_item, 'room' => $rd_room])
        @endforeach
    </tbody>
    <tfoot>
        <tr>
            <th>รวม</th>
            <th class="mb-0 fw-bold text-end" style="color: {{ $rd_is_cancelled ? '#ff4c51' : '#28c76f' }} !important;">{{ number_format($rd_amount) }}</th>
        </tr>
    </tfoot>
</table>
@if (filled($rd->remark))
    <p class="mt-3 mb-0 text-black"><b>หมายเหตุ</b> : {{ $rd->remark }}</p>
@endif
@include('partials.receipt-evidence', ['receipt' => $rd])
