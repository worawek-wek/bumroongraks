{{-- การ์ดใบเสร็จบิลค่าเช่าค้างชำระ (หน้าย้ายออก) — รูปแบบเดียวกับใบเสร็จในแท็บสัญญาเช่า
     ใช้ทั้งใบเสร็จแบ่งจ่าย (บิลยังค้าง) และใบเสร็จหลังชำระครบ
     params: $receipt (Receipt), $title, $open (bool), $contract, $days, $payment_channel --}}
@php
    $mobr_open = $open ?? false;
    $mobr_day = $days[date('l', strtotime($receipt->created_at))] ?? '';
    $mobr_amount = 0;
@endphp
<x-receipt-card :receipt="$receipt" :title="$title ?? 'ใบเสร็จบิลค้างชำระ'" :open="$mobr_open" class="mt-3">
    <table class="table table-detail table-bordered">
        <thead>
            <tr>
                <td width="50%">
                    @include('partials.bill-head', ['doc' => $receipt, 'heading' => 'span'])
                </td>
                <td style="color: black;">
                    <span style="color: black; font-weight: 500;">วันที่รับชำระเงิน</span> &nbsp; &nbsp; &nbsp; {!! e($mobr_day).' &nbsp;'.date('d/m/Y', strtotime($receipt->created_at)) !!}<br>
                    <span style="color: black; font-weight: 500;">ช่องทางการชำระเงิน</span> &nbsp; &nbsp; &nbsp; {{ $payment_channel[$receipt->payment_channel] ?? '-' }}<br>
                    <span style="color: black; font-weight: 500;">รับชำระโดย</span> &nbsp; &nbsp; &nbsp; {{ optional($receipt->user)->name }}<br>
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
            @foreach ($receipt->payment_list as $item_payment_list)
                <tr>
                    {{-- ราคาติดลบ = ส่วนลดที่เลือกมาจากใบแจ้งหนี้ (แบ่งจ่าย) → แสดงสีแดงเหมือนส่วนลด --}}
                    <td class="{{ ($item_payment_list->discount == 1 || $item_payment_list->price < 0) ? 'text-danger fw-bold' : '' }}">
                        {{ $item_payment_list->title }}
                    </td>
                    @if ($item_payment_list->price < 0)
                        @php $mobr_amount += $item_payment_list->price; @endphp
                        <td class="text-end text-danger fw-bold">{{ number_format($item_payment_list->price) }}</td>
                    @elseif ($item_payment_list->discount == 1)
                        @php $mobr_amount -= $item_payment_list->price; @endphp
                        <td class="text-end text-danger fw-bold">{{ number_format(0 - $item_payment_list->price) }}</td>
                    @else
                        @php $mobr_amount += $item_payment_list->price; @endphp
                        <td class="text-end">{{ number_format($item_payment_list->price) }}</td>
                    @endif
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <th>รวม</th>
                <th class="mb-0 fw-bold text-end" style="color: #28c76f !important;">{{ number_format($mobr_amount) }}</th>
            </tr>
        </tfoot>
    </table>
    @include('partials.receipt-evidence', ['receipt' => $receipt])
    <p class="mt-3 text-black"><b>หมายเหตุ</b> : {{ $receipt->remark }}</p>
    <div class="modal-footer rounded-0 justify-content-between mt-2 pb-0">
        <button type="button" class="btn btn-label-primary waves-effect" onclick="printPdf({{ $receipt->id }})">
            <span class="ti-sm ti ti-printer me-2"></span>พิมพ์ใบเสร็จรับเงิน
        </button>
        @unless (\App\Support\Perm::deniedReceipt($receipt, 'cancel')) {{-- สิทธิ์ยกเลิกการชำระเงินตามประเภทใบเสร็จ --}}
        <button type="button" class="btn btn-danger me-2" onclick="changeDeleteReceipt({{ $receipt->id }}, {{ $receipt->ref_rent_bill_id ?? 'null' }})">
            <span><i class="ti ti-x"></i> ยกเลิกใบเสร็จ</span>
        </button>
        @endunless
    </div>
</x-receipt-card>
