{{-- ใบแจ้งหนี้ (อ่านอย่างเดียว) ของบิลที่ยังไม่ชำระ — แท็บสัญญาเช่า (บิลแรกเข้า / บิลค่าประกัน)
     แสดงแทนฟอร์มแก้ไขรายการหลังกด "บันทึกรายการ" (สลับด้วย JS ใน room-detail-contract: .bill-invoice-view / .bill-edit-view)
     ต้องวางไว้ "ใน <form>" ของบิลนั้น เพราะปุ่มชำระเงินใช้ .bill-pay-section ของฟอร์มเดียวกัน

     @include('room.partials.bill-invoice-view', ['bill' => $rent_bill_room, 'title' => 'ใบแจ้งหนี้บิลแรกเข้า'])
     ใช้ตัวแปร $contract, $room, $days จาก view แม่ --}}
@php
    $iv_total = 0;
    $iv_date  = $bill->created_at ? new DateTime(date('Y-m-d', strtotime($bill->created_at))) : null;
@endphp
<div class="bill-invoice-view ms-3">
    <b class="text-black d-block mb-3" style="font-size: large;">{{ $title }}</b>
    <table class="table table-detail table-bordered">
        <thead>
            <tr>
                <td width="50%">
                    @include('partials.bill-head', ['doc' => $bill, 'heading' => 'span'])
                </td>
                <td style="color: black;">
                    <span style="color: black; font-weight: 500;">เลขที่ใบแจ้งหนี้</span> &nbsp; &nbsp; &nbsp; {{ $bill->invoice_number ?: '-' }}<br>
                    <span style="color: black; font-weight: 500;">วันที่ออกใบแจ้งหนี้</span> &nbsp; &nbsp; &nbsp;
                    @if ($iv_date)
                        {!! ($days[$iv_date->format('l')] ?? '').' &nbsp;'.$iv_date->format('d/m/Y') !!}
                    @else
                        -
                    @endif
                    <br>
                    <span style="color: black; font-weight: 500;">ห้อง</span> &nbsp; &nbsp; &nbsp; {{ $room->name }}<br>
                    &nbsp;
                </td>
            </tr>
        </thead>
    </table>

    <table class="table table-detail table-bordered mt-4">
        <thead>
            <tr>
                <th width="70%" style="vertical-align: middle;font-weight: 500;">รายการ</th>
                <th class="text-end" style="vertical-align: middle;font-weight: 500;">จำนวนเงิน (บาท)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($bill->payment_list as $iv_item)
                <tr>
                    @if ($iv_item->discount == 1)
                        @php $iv_total -= $iv_item->price; @endphp
                        <td class="text-danger fw-bold">{{ $iv_item->title }}</td>
                        <td class="text-danger fw-bold text-end">{{ number_format(0 - $iv_item->price) }}</td>
                    @else
                        @php $iv_total += $iv_item->price; @endphp
                        <td>{{ $iv_item->title }}</td>
                        <td class="text-end">{{ number_format(\App\Models\Room::billItemDisplayPrice($room, $iv_item)) }}</td>
                    @endif
                </tr>
                {{-- แถวย่อยค่าเช่าแยกรายการ (มีเฉพาะแถวค่าเช่าห้อง) --}}
                @include('partials.rent-breakdown-rows', ['item' => $iv_item, 'room' => $room])
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <th>รวม</th>
                <th class="text-end mb-0 fw-bold" style="color: #ff9f43 !important;">{{ number_format($iv_total) }}</th>
            </tr>
        </tfoot>
    </table>

    {{-- เคยแบ่งจ่ายแล้ว → แสดงยอดชำระแล้ว/คงค้าง และห้ามแก้รายการบิล (ใบเสร็จอ้างอิงยอดบิลเดิมอยู่) --}}
    @php $iv_has_receipt = $bill->receipt->count() > 0; @endphp
    @if ($iv_has_receipt)
        <table class="table table-bordered mt-3 mb-0">
            <tbody>
                <tr>
                    <th width="70%" style="color:#28c76f !important;">ชำระแล้ว</th>
                    <th class="text-end fw-bold" style="color:#28c76f !important;">{{ number_format($iv_total - $bill->balance_amount) }}</th>
                </tr>
                <tr>
                    <th class="text-danger">ยอดค้างชำระ</th>
                    <th class="text-end fw-bold text-danger">{{ number_format($bill->balance_amount) }}</th>
                </tr>
            </tbody>
        </table>
    @endif

    <p class="mt-3 text-black"><b>หมายเหตุ</b> : {{ $bill->remark }}</p>
    <div class="modal-footer rounded-0 justify-content-between mt-2 pb-0">
        <!-- ซ้าย: พิมพ์ใบแจ้งหนี้ -->
        <button type="button" class="btn btn-primary waves-effect btn_print_bill_invoice" onclick="printInvoicePdf({{ $bill->id }})">
            <span class="ti-sm ti ti-printer me-2"></span>พิมพ์ใบแจ้งหนี้
        </button>

        <!-- ขวา: แก้ไขรายการ + ชำระเงิน -->
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-label-warning waves-effect btn_bill_invoice_edit" @if($iv_has_receipt) style="display:none;" @endif>
                <span class="ti-sm ti ti-pencil me-2"></span>แก้ไขรายการ
            </button>

            <button type="button" class="btn btn-info waves-effect btn_show_bill_pay">
                <span class="ti-sm ti ti-report-money me-2"></span>ชำระเงิน
            </button>
        </div>
    </div>
</div>
