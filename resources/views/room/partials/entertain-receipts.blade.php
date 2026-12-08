{{-- ใบเสร็จค่าเอ็นเตอร์เทน (รายจ่ายของห้อง) ของการจอง/เข้าพักนี้ — แสดงในหน้า check-in-detail (หน้าเต็ม + modal ผังห้อง)
     ข้อมูล: IncomeExpenses::entertainOf($occupancy->id) (ผูกด้วย income_expenses.ref_occupancy_id)
     สร้างจาก partial room.partials.entertain-expense-box ในฟอร์มจองรายวัน / เข้าพักรายวัน
     พิมพ์ = /pdf/income-expenses/receipt/{income_expense_id} (ตัวเดียวกับหน้ารายรับ-รายจ่าย)
     ใช้: @include('room.partials.entertain-receipts', ['occupancy' => $occupancy]) --}}
@php
    $ent_rows = \App\Models\IncomeExpenses::entertainOf(optional($occupancy)->id);
    $ent_channel = \App\Models\IncomeExpenses::PAYMENT_CHANNELS;
@endphp
@if ($ent_rows->count())
    @foreach ($ent_rows as $ent)
        @php
            $ent_receipt = $ent->receipt;
            $ent_cancelled = $ent_receipt && (string) $ent_receipt->ref_status_id === '0';
            $ent_amount = $ent->receipt_payment_list->count() ? $ent->receipt_payment_list->sum('price') : (float) $ent->amount;
            $ent_pay_date = optional($ent_receipt)->payment_date ?: $ent->date;
        @endphp
        <x-receipt-card :receipt="$ent_receipt" title="ใบเสร็จค่าเอ็นเตอร์เทน (รายจ่าย)" :amount="$ent_amount"
                        :color="$ent_cancelled ? 'danger' : 'success'" :note="$ent_cancelled ? 'ยกเลิกแล้ว' : null">
            <table class="table table-detail table-bordered">
                <thead>
                    <tr>
                        <td width="50%">
                            <span style="color: black; font-weight: 500;">ห้อง</span> &nbsp; {{ optional($ent->room)->name ?? '-' }}<br>
                            <span style="color: black; font-weight: 500;">ประเภท</span> &nbsp; <span class="badge bg-label-danger">รายจ่าย</span><br>
                            @if ($ent->remark)
                                <span style="color: black; font-weight: 500;">หมายเหตุ</span> &nbsp; {{ $ent->remark }}
                            @endif
                        </td>
                        <td style="color: black;">
                            <span style="font-weight: 500;">วันที่ชำระเงิน</span> &nbsp; {{ $ent_pay_date ? date('d/m/Y', strtotime($ent_pay_date)) : '-' }}<br>
                            <span style="font-weight: 500;">ช่องทางการชำระเงิน</span> &nbsp; {{ $ent_channel[\App\Models\IncomeExpenses::paymentChannelOf($ent)] ?? '-' }}<br>
                            <span style="font-weight: 500;">บันทึกโดย</span> &nbsp; {{ optional(optional($ent_receipt)->user)->name ?? optional($ent->user)->name ?? '-' }}
                            @if ($ent_cancelled && $ent_receipt->cancel_remark)
                                <br><span class="text-danger"><span style="font-weight: 500;">เหตุผลที่ยกเลิก</span> &nbsp; {{ $ent_receipt->cancel_remark }}</span>
                            @endif
                        </td>
                    </tr>
                </thead>
            </table>
            <table class="table table-detail table-bordered mt-4">
                <thead>
                    <tr>
                        <th width="70%" style="vertical-align: middle;font-weight: 500;">รายการ</th>
                        <th class="text-end" style="text-align: end;vertical-align: middle;font-weight: 500;">จำนวนเงิน (บาท)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($ent->receipt_payment_list as $ent_line)
                        <tr>
                            <td>{{ $ent_line->title }}</td>
                            <td class="text-end" style="text-align: end;">{{ number_format($ent_line->price, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td>{{ $ent->label }}</td>
                            <td class="text-end" style="text-align: end;">{{ number_format($ent->amount, 2) }}</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr>
                        <th>รวม</th>
                        <th class="mb-0 fw-bold text-end" style="color: {{ $ent_cancelled ? '#ff4c51' : '#28c76f' }} !important;text-align: end;">
                            {{ number_format($ent_amount, 2) }}
                        </th>
                    </tr>
                </tfoot>
            </table>
            @include('partials.receipt-evidence', ['receipt' => $ent_receipt])
            <div class="modal-footer rounded-0 justify-content-start mt-2 pb-0">
                <button type="button" class="btn btn-label-primary waves-effect" onclick="printEntertainReceipt({{ $ent->id }})">
                    <span class="ti-sm ti ti-printer me-2"></span>พิมพ์ใบเสร็จค่าเอ็นเตอร์เทน
                </button>
            </div>
        </x-receipt-card>
    @endforeach

    <script>
        // พิมพ์ใบเสร็จรายจ่าย (route เดียวกับหน้ารายรับ-รายจ่าย) — vanilla JS ใช้ได้ทั้งหน้าเต็มและ modal ที่โหลดด้วย AJAX
        window.printEntertainReceipt = window.printEntertainReceipt || function (id) {
            fetch('/pdf/income-expenses/receipt/' + id, { credentials: 'same-origin' })
                .then(function (res) { if (!res.ok) { throw new Error(res.status); } return res.text(); })
                .then(function (html) {
                    var iframe = document.getElementById('entertain-print-iframe');
                    if (!iframe) {
                        iframe = document.createElement('iframe');
                        iframe.id = 'entertain-print-iframe';
                        iframe.style.display = 'none';
                        document.body.appendChild(iframe);
                    }
                    var doc = iframe.contentWindow.document;
                    doc.open();
                    doc.write(html);
                    doc.close();
                    iframe.onload = function () {
                        iframe.contentWindow.focus();
                        iframe.contentWindow.print();
                    };
                })
                .catch(function () {
                    if (window.Swal) { Swal.fire('ไม่สามารถพิมพ์ใบเสร็จได้', '', 'error'); }
                });
        };
    </script>
@endif
