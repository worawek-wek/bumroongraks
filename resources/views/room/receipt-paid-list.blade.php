{{-- รายการใบเสร็จที่ชำระแล้ว (สไตล์เดียวกับหน้ารายละเอียดบิลค่าเช่า) --}}
@php
    $receipts = $receipts ?? collect();
    $thaiDays = [
        'Sunday' => 'อาทิตย์', 'Monday' => 'จันทร์', 'Tuesday' => 'อังคาร',
        'Wednesday' => 'พุธ', 'Thursday' => 'พฤหัสบดี', 'Friday' => 'ศุกร์', 'Saturday' => 'เสาร์',
    ];
@endphp
@forelse ($receipts as $key => $item_receipt)
@if ((string) $item_receipt->ref_status_id === '0')
{{-- ใบเสร็จที่ยกเลิกแล้ว (เช่น ค่าจองรายเดือนที่ยกเลิกแล้วชำระใหม่) — การ์ดแดง พับไว้ --}}
<x-receipt-card :receipt="$item_receipt" title="ใบเสร็จรับเงิน (ยกเลิกแล้ว)" :open="false" color="danger" note="ยกเลิกแล้ว" class="receipt-card-cancelled">
    @include('partials.receipt-detail', ['receipt' => $item_receipt, 'room' => null])
</x-receipt-card>
@else
<x-receipt-card :receipt="$item_receipt" title="ใบเสร็จรับเงิน">
    <table class="table table-detail table-bordered">
        <thead>
            <tr>
                <th width="50%" style="vertical-align: middle;font-weight: 500;">สถานะบิล</th>
                <th style="vertical-align: middle; font-weight: 500;">
                    <div style="display: flex; align-items: center; gap: 4px;">
                        <i class="ti ti-checkbox text-success" style="font-size: 34px"></i>
                        <div>
                            <span class="text-success">ชำระเงิน ({{ $item_receipt->payment_channel == 1 ? 'ผ่านเคาน์เตอร์หอพัก' : (\App\Models\IncomeExpenses::PAYMENT_CHANNELS[$item_receipt->payment_channel] ?? 'ผ่านเคาน์เตอร์หอพัก') }})</span><br>
                            <span style="font-weight: 500; font-size: smaller;">
                                เมื่อ {{ date('d/m/Y , H:i น.', strtotime($item_receipt->created_at)) }}
                                @if(@$item_receipt->user->name) โดย {{ $item_receipt->user->name }} @endif
                            </span>
                        </div>
                    </div>
                </th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td> วันที่รับชำระเงิน </td>
                <td>
                    @php
                        $date = new DateTime(date('Y-m-d', strtotime($item_receipt->created_at)));
                        $englishDay = $date->format('l');
                    @endphp
                    {!! ($thaiDays[$englishDay] ?? '').' &nbsp;'.date('d/m/Y', strtotime($item_receipt->created_at)) !!}
                </td>
            </tr>
            <tr>
                <td> ช่องทางการชำระเงิน </td>
                <td>{{ \App\Models\IncomeExpenses::PAYMENT_CHANNELS[$item_receipt->payment_channel] ?? '-' }}</td>
            </tr>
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
            @php $amount = 0; @endphp
            @foreach ($item_receipt->payment_list as $k => $item_payment_list)
                <tr>
                    <td class="{{ $item_payment_list->discount == 1 ? 'text-danger fw-bold' : '' }}">
                        {{ $item_payment_list->title }}
                    </td>
                    @if ($item_payment_list->discount == 1)
                        @php $amount -= $item_payment_list->price; @endphp
                        <td class="text-danger fw-bold text-end">{{ number_format(0 - $item_payment_list->price) }}</td>
                    @else
                        @php $amount += $item_payment_list->price; @endphp
                        <td class="text-end">{{ number_format($item_payment_list->price) }}</td>
                    @endif
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <th>รวม</th>
                <th class="mb-0 fw-bold text-end" style="color: #28c76f !important;">{{ number_format($amount) }}</th>
            </tr>
        </tfoot>
    </table>
    @if (filled($item_receipt->remark))
        <p class="mt-3 mb-0 text-black"><b>หมายเหตุ</b> : {{ $item_receipt->remark }}</p>
    @endif
    @include('partials.receipt-evidence', ['receipt' => $item_receipt])
    <div class="modal-footer rounded-0 justify-content-start mt-3 pb-0">
        <button type="button" class="btn btn-label-primary waves-effect" onclick="printPdfPaid({{ $item_receipt->id }})">
            <span class="ti-sm ti ti-printer me-2"></span>พิมพ์ใบเสร็จรับเงิน
        </button>
        {{-- ยกเลิกใบเสร็จ (ค่าจองรายเดือนยกเลิกได้ → ยอดกลับเป็นค้างชำระ ชำระใหม่ได้) ; ใบที่ล็อกไว้ / ไม่มีสิทธิ์ = ไม่แสดง --}}
        @if (!\App\Support\Perm::deniedReceipt($item_receipt, 'cancel'))
            <button type="button" class="btn btn-danger ms-auto" onclick="changeDeleteReceipt({{ $item_receipt->id }}, {{ $item_receipt->ref_rent_bill_id ?: 'null' }})">
                <i class="ti ti-x me-1"></i>ยกเลิกใบเสร็จ
            </button>
        @endif
    </div>
</x-receipt-card>
@endif
@empty
    <div class="text-muted">{{ $empty_text ?? 'ไม่มีใบเสร็จ' }}</div>
@endforelse

@once
<iframe id="print-iframe-paid" style="display: none;"></iframe>
<script>
    function printPdfPaid(id) {
        $.ajax({
            url: '/pdf/receipt/' + id,
            type: 'GET',
            success: function (html) {
                const iframe = document.getElementById('print-iframe-paid');
                const doc = iframe.contentWindow.document;
                doc.open();
                doc.write(html);
                doc.close();
                iframe.onload = function () {
                    iframe.contentWindow.focus();
                    iframe.contentWindow.print();
                };
            },
            error: function (xhr) {
                alert('เกิดข้อผิดพลาด');
                console.error(xhr.responseText);
            }
        });
    }
</script>
@endonce
