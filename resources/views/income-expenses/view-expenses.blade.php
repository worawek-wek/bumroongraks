@php
    $ie = $income_expenses;
    $receipt = $ie->receipt;
    $is_income = $ie->type == 1;
    // ต้องเช็ค receipt ก่อน — null == 0 เป็น true ใน PHP (เหมือน table.blade.php)
    $is_cancelled = $receipt && (string) $receipt->ref_status_id === '0';
    $amount = $is_income ? ($receipt->total_amount ?? $ie->total_amount) : abs($ie->amount);
    $channel = \App\Models\IncomeExpenses::PAYMENT_CHANNELS[\App\Models\IncomeExpenses::paymentChannelOf($ie)] ?? '-';
    $remark = trim((string) $ie->remark);
    $receipt_remark = trim((string) optional($receipt)->remark);
    $accent = $is_cancelled ? '#6b7280' : ($is_income ? '#16a34a' : '#dc2626');

    // ใบเสร็จที่มาจากเมนูอื่น (ค่าเช่า / ประกัน / จอง / ย้ายออก ฯลฯ) → แสดงแบบเดียวกับเมนูบิลค่าเช่า:
    //   ใบแจ้งหนี้ (bill.partials.invoice-detail-items) + ใบเสร็จ (partials.receipt-detail)
    // ใบเสร็จที่เพิ่มจากหน้ารายรับ-รายจ่ายเอง (ref_type_id = 0) → แสดงแบบเดิม
    $rc_type_titles = [
        1 => 'ใบเสร็จค่าเช่า', 2 => 'ใบเสร็จเงินประกัน', 3 => 'ใบเสร็จค่าจอง', 4 => 'ใบเสร็จย้ายออก',
        5 => 'ใบเสร็จหนี้สูญ', 6 => 'ใบเสร็จคืนเงินประกัน', 7 => 'ใบสรุปย้ายออก', 8 => 'ใบเสร็จค่าเช่าล่วงหน้า',
    ];
    $rc_type = $receipt ? (int) $receipt->ref_type_id : 0;
    $is_system = $receipt && isset($rc_type_titles[$rc_type]);
    $sys_invoice = $is_system ? $receipt->invoice : null;
    $sys_room = optional(optional($sys_invoice)->room_for_rent)->room ?? optional($receipt)->room;

    // ปุ่มจัดการ (ย้ายมาจากช่อง "จัดการ" ในตาราง)
    $edit_perm = (int) $ie->type === 2 ? \App\Support\Perm::EXPENSE_EDIT : \App\Support\Perm::INCOME_EDIT; // 54 / 56
    $can_cancel = $receipt && !$is_cancelled && \App\Support\Perm::allowed($edit_perm) && !\App\Support\Perm::deniedReceipt($receipt, 'cancel');
    $can_edit_income = $receipt && $is_income && $rc_type === 0 && !$is_cancelled && \App\Support\Perm::allowed(\App\Support\Perm::INCOME_EDIT);
    $can_edit_move_out =$receipt && $rc_type === 4 && \App\Support\Perm::allowed(\App\Support\Perm::MOVE_OUT_EDIT) && !\App\Models\IncomeExpenses::moveOutEditBlocker($ie);
@endphp
<style>
    .ie-view { --ie-accent: {{ $accent }}; }
    .ie-view .ie-hero { border-radius: 14px; padding: 18px 20px; background: color-mix(in srgb, var(--ie-accent) 9%, #fff); border: 1px solid color-mix(in srgb, var(--ie-accent) 25%, #fff); }
    .ie-view .ie-hero-icon { width: 52px; height: 52px; border-radius: 14px; display: flex; align-items: center; justify-content: center; background: var(--ie-accent); color: #fff; font-size: 26px; flex-shrink: 0; }
    .ie-view .ie-amount { font-size: 1.9rem; font-weight: 700; color: var(--ie-accent); line-height: 1.1; }
    .ie-view .ie-cancelled .ie-amount { text-decoration: line-through; }
    .ie-view .ie-tile { border: 1px solid #e5e7eb; border-radius: 12px; padding: 10px 12px; height: 100%; display: flex; gap: 10px; align-items: flex-start; background: #fff; }
    .ie-view .ie-tile i { font-size: 20px; color: #7367f0; margin-top: 2px; }
    .ie-view .ie-tile .ie-k { font-size: .78rem; color: #6b7280; }
    .ie-view .ie-tile .ie-v { font-weight: 600; color: #111827; word-break: break-word; }
    .ie-view .ie-note { border-radius: 12px; padding: 12px 14px; border: 1px solid #e5e7eb; background: #f9fafb; }
    .ie-view .ie-note.ie-note-cancel { background: #fef2f2; border-color: #fecaca; }
    /* หัวข้อกล่อง = label จาง ๆ ตัวเล็ก + ไอคอนม่วง, เนื้อหา = ตัวหนาเข้ม — แบบเดียวกับการ์ด (.ie-k / .ie-v) */
    .ie-view .ie-section-title { font-size: .78rem; font-weight: 400; color: #6b7280; margin-bottom: .15rem; display: flex; align-items: center; gap: 10px; }
    /* ไอคอนกว้างคงที่ → เนื้อหาเยื้องเท่าไอคอน+gap ให้ตรงกับตัวหนังสือหัวข้อ */
    .ie-view .ie-section-title i { width: 20px; font-size: 20px; text-align: center; flex-shrink: 0; color: #7367f0; }
    .ie-view .ie-note-cancel .ie-section-title i { color: inherit; }
    .ie-view .ie-note > :not(.ie-section-title) { padding-left: 30px; font-weight: 600; color: #111827; }
    .ie-view .ie-note .text-muted { font-weight: 400; }
    .ie-cancel-badge { font-size: 1.35rem; font-weight: 700; padding: .45rem 1.1rem; border-radius: 10px; margin-right: 2.5rem; }
</style>

@if ($rc_type === 1 && $sys_invoice && optional($sys_invoice->room_for_rent)->room)
{{-- ใบเสร็จค่าเช่าห้อง: แสดงเหมือนหน้าต่างบิลค่าเช่าเป๊ะ ๆ (partial เดียวกัน — ไม่รวมฟอร์มชำระเงิน)
     ปุ่มพิมพ์/ยกเลิกใช้ endpoint เดียวกับเมนูบิล (ฟังก์ชัน ie* ใน income-expenses/index) --}}
@include('bill.partials.payment-head', [
    'invoice' => $sys_invoice->loadMissing(['receipt.payment_list', 'receipt.user', 'receipt.user_cancel', 'receipt.bank', 'cancel_receipt.payment_list', 'cancel_receipt.user', 'cancel_receipt.user_cancel', 'room_for_rent.room.floor.building']),
    'jsPrintInvoice' => 'iePrintInvoice',
    'jsPrintReceipt' => 'iePrintBillReceipt',
    'jsCancelReceipt' => 'ieCancelBillReceipt',
    'jsCancelInvoice' => 'ieCancelInvoice',
])
@else
<div class="modal-header rounded-0">
    <span class="modal-title">
        <span class="h5" style="color: white;">
        {{ \Carbon\Carbon::parse($ie->date)->locale('th')->translatedFormat('l, j F Y') }}
        </span>
    </span>
    @if ($is_cancelled)
        <span class="badge bg-label-secondary ie-cancel-badge ms-auto">ยกเลิกแล้ว</span>
    @endif
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body ie-view">

    {{-- หัว: ประเภท + รายการ + ยอดเงิน --}}
    <div class="ie-hero mt-3 mb-3 {{ $is_cancelled ? 'ie-cancelled' : '' }}">
        <div class="d-flex align-items-center gap-3 flex-wrap">
            <div class="ie-hero-icon">
                <i class="ti {{ $is_income ? 'ti-arrow-down-left' : 'ti-arrow-up-right' }}"></i>
            </div>
            <div class="flex-grow-1" style="min-width: 180px;">
                <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                    <span class="badge {{ $is_income ? 'bg-label-success' : 'bg-label-danger' }}">{{ $is_income ? 'รายรับ' : 'รายจ่าย' }}</span>
                    @if ($is_system)<span class="badge bg-label-primary">{{ $rc_type_titles[$rc_type] }}</span>@endif
                </div>
                <div class="h5 mb-0 text-black">{{ $ie->label ?: '-' }}</div>
                @if ($receipt && $receipt->receipt_number)
                    <small class="text-muted">เลขที่ใบเสร็จ {{ $receipt->receipt_number }}</small>
                @endif
            </div>
            <div class="text-end">
                <div class="ie-amount">{{ $is_income ? '' : '- ' }}{{ number_format($amount, 2) }}</div>
                <small class="text-muted">บาท</small>
            </div>
        </div>
    </div>

    {{-- ข้อมูลการยกเลิก --}}
    @if ($is_cancelled)
        <div class="ie-note ie-note-cancel mb-3">
            <div class="ie-section-title text-danger"><i class="ti ti-circle-x"></i> ข้อมูลการยกเลิก</div>
            <div class="row g-2">
                <div class="col-md-12">
                    <span class="text-muted">เหตุผลการยกเลิก :</span>
                    <b class="text-black">{{ $receipt->cancel_remark ?: '-' }}</b>
                </div>
                <div class="col-md-6">
                    <span class="text-muted">ยกเลิกโดย :</span>
                    <b class="text-black">{{ optional($receipt->user_cancel)->name ?? '-' }}</b>
                </div>
                <div class="col-md-6">
                    <span class="text-muted">วันที่ยกเลิก :</span>
                    <b class="text-black">{{ $receipt->updated_at ? date('d/m/Y H:i น.', strtotime($receipt->updated_at)) : '-' }}</b>
                </div>
            </div>
        </div>
    @endif

    {{-- รายละเอียดหลัก --}}
    <div class="row g-2 mb-3">
        <div class="col-6 col-md-4">
            <div class="ie-tile"><i class="ti ti-door"></i><div><div class="ie-k">ห้อง</div><div class="ie-v">{{ $ie->room->name ?? 'รายการของ Office' }}</div></div></div>
        </div>
        <div class="col-6 col-md-4">
            <div class="ie-tile"><i class="ti ti-calendar"></i><div><div class="ie-k">วันที่ / เวลา</div><div class="ie-v">{{ date('d/m/Y', strtotime($ie->date)) }} {{ date('H:i น.', strtotime($ie->time ?? $ie->created_at)) }}</div></div></div>
        </div>
        <div class="col-6 col-md-4">
            <div class="ie-tile"><i class="ti ti-credit-card"></i><div><div class="ie-k">ช่องทางการชำระเงิน</div><div class="ie-v">{{ $channel }}</div></div></div>
        </div>
        @if (!$is_income)
            <div class="col-6 col-md-4">
                <div class="ie-tile"><i class="ti ti-category"></i><div><div class="ie-k">หมวดหมู่</div><div class="ie-v">{{ optional($ie->category)->name ?? '-' }}</div></div></div>
            </div>
        @endif
        <div class="col-6 col-md-4">
            <div class="ie-tile"><i class="ti ti-user"></i><div><div class="ie-k">บันทึกโดย</div><div class="ie-v">{{ optional($ie->user)->name ?? '-' }}</div></div></div>
        </div>
        <div class="col-6 col-md-4">
            <div class="ie-tile"><i class="ti ti-clock-edit"></i><div><div class="ie-k">บันทึกเมื่อ</div><div class="ie-v">{{ $ie->created_at ? date('d/m/Y H:i น.', strtotime($ie->created_at)) : '-' }}</div></div></div>
        </div>
    </div>

    @if ($is_system)
        {{-- แบบเดียวกับเมนูบิลค่าเช่า: ใบแจ้งหนี้ (พับไว้) → ใบเสร็จ --}}
        @if ($sys_invoice)
            <x-receipt-card title="ใบแจ้งหนี้" :number="$sys_invoice->invoice_number" :amount="$sys_invoice->total_amount" :open="false" note="ใบแจ้งหนี้ของใบเสร็จนี้">
                @include('bill.partials.invoice-detail-items', ['invoice' => $sys_invoice, 'withInputs' => false, 'showStatus' => true])
            </x-receipt-card>
        @endif
        <x-receipt-card :receipt="$receipt" :title="$rc_type_titles[$rc_type]" :color="$is_cancelled ? 'danger' : 'success'">
            @include('partials.receipt-detail', ['receipt' => $receipt, 'room' => $sys_room])
        </x-receipt-card>
        {{-- ใบเสร็จค่าจองรายเดือนที่ยกเลิกแล้ว: บิลค่าจองยังค้าง → ชำระค่าจองใหม่ได้ที่นี่เลย ; ชำระใหม่แล้ว → บอกเลขใบเสร็จใบใหม่ --}}
        @if ($rc_type === 3 && $is_cancelled && $sys_invoice)
            @php
                $ie_booking_occ = \App\Models\Occupancy::find($sys_invoice->ref_occupancy_id ?: $receipt->ref_occupancy_id);
                $ie_new_rb = \App\Models\Receipt::where('ref_rent_bill_id', $sys_invoice->id)->where('ref_type_id', 3)->where('ref_status_id', '!=', 0)->orderByDesc('id')->first();
            @endphp
            @if ($ie_new_rb)
                <div class="alert alert-success mt-3 mb-0"><i class="ti ti-circle-check me-1"></i>ชำระค่าจองใหม่แล้ว — ใบเสร็จเลขที่ <b>{{ $ie_new_rb->receipt_number }}</b></div>
            @elseif ($ie_booking_occ && \App\Support\Perm::allowed([\App\Support\Perm::MONTH_BOOK_PAY]))
                @include('room.partials.occupancy-balance-pay', ['occupancy' => $ie_booking_occ, 'obp_types' => [3], 'obp_prefix' => 'ie'])
            @endif
        @endif
    @else
    {{-- หมายเหตุ --}}
    <div class="ie-note mb-3">
        <div class="ie-section-title"><i class="ti ti-notes"></i> หมายเหตุ</div>
        <div class="text-black" style="white-space: pre-line;">{{ $remark !== '' ? $remark : ($receipt_remark !== '' ? $receipt_remark : '-') }}</div>
        @if ($remark !== '' && $receipt_remark !== '' && $receipt_remark !== $remark)
            <div class="mt-2"><span class="text-muted">หมายเหตุใบเสร็จ :</span> <span class="text-black" style="white-space: pre-line;">{{ $receipt_remark }}</span></div>
        @endif
    </div>

    @if ($is_income)
        <div class="ie-note mb-3" style="background:#fff;">
            @php $bill_head = \App\Models\IncomeExpenses::billHeadOf($ie); @endphp
            <div class="ie-section-title"><i class="ti ti-file-invoice"></i> รายละเอียดหัวบิล</div>
            <div class="text-black">
                {{ trim($bill_head['name'].' '.$bill_head['address'].' '.$bill_head['branch']) ?: '-' }} <br>
                เลขประจำตัวผู้เสียภาษี {{ $bill_head['id_card_number'] ?: '-' }} <br>
                โทร {{ $bill_head['phone'] ?: '-' }}
            </div>
        </div>

        <table class="table table-bordered" id="discount-table">
            <thead>
                <tr>
                    <th>รายการ</th>
                    <th class="text-end">จำนวนเงิน (บาท)</th>
                </tr>
            </thead>
            <tbody>
                @if (@$receipt->payment_list)
                    @foreach ($receipt->payment_list as $key => $payment_list_item)
                        <tr>
                            <td class="{{$payment_list_item->discount == 1 ? "text-danger fw-bold" : ""}}">
                                {{ $payment_list_item->title }}
                            </td>
                            <td class="text-end {{$payment_list_item->discount == 1 ? "text-danger fw-bold" : ""}}">
                                @if ($payment_list_item->discount == 1)
                                    {{ number_format(0-$payment_list_item->price, 2) }}
                                    <input type="hidden" class="calculate" value="{{0-$payment_list_item->price}}">
                                @else
                                    {{ number_format($payment_list_item->price, 2) }}
                                    <input type="hidden" class="calculate" value="{{$payment_list_item->price}}">
                                @endif
                            </td>
                        </tr>
                    @endforeach
                @endif
            </tbody>
            <tfoot>
                <tr>
                    <th>รวม</th>
                    <th class="text-end mb-0 fw-bold total-price">
                        {{ number_format($amount, 2) }}
                    </th>
                </tr>
            </tfoot>
        </table>
    @else
        <div class="row">
            @php
                $proofPath = public_path('upload/expenses/' . $ie->proof_of_payment);
                $voucherPath = public_path('upload/expenses/' . $ie->payment_voucher);
            @endphp

            @if(!empty($ie->proof_of_payment) && file_exists($proofPath))
                <div class="col-sm-6 mb-3">
                    <label class="form-label h5">หลักฐานการจ่ายเงิน</label>
                    <a href="/upload/expenses/{{ $ie->proof_of_payment }}" data-image-viewer="หลักฐานการจ่ายเงิน"><img src="/upload/expenses/{{ $ie->proof_of_payment }}" width="80%" class="rounded border" style="cursor: zoom-in;"></a>
                </div>
            @endif

            @if(!empty($ie->payment_voucher) && file_exists($voucherPath))
                <div class="col-sm-6 mb-3">
                    <label class="form-label h5">ใบสำคัญจ่าย</label>
                    <a href="/upload/expenses/{{ $ie->payment_voucher }}" data-image-viewer="ใบสำคัญจ่าย"><img src="/upload/expenses/{{ $ie->payment_voucher }}" width="80%" class="rounded border" style="cursor: zoom-in;"></a>
                </div>
            @endif
        </div>
    @endif
    {{-- สลิป โอนเงิน / บัตรเครดิต (เก็บที่ใบเสร็จของรายการ) --}}
    @include('partials.receipt-evidence', ['receipt' => $receipt])
    @endif

    {{-- ปุ่มจัดการ (เดิมอยู่ช่อง "จัดการ" ในตาราง) --}}
    @if ($receipt)
        <div class="d-flex flex-wrap align-items-center gap-2 mt-4 pt-3 border-top" id="ie_view_actions">
            <button type="button" class="btn btn-label-primary waves-effect" id="ie_btn_print" onclick="printPdfReceipt({{ $ie->id }})">
                <i class="ti ti-printer me-1"></i>พิมพ์ใบเสร็จ
            </button>
            @if ($can_edit_move_out) {{-- ใบเสร็จย้ายออก: แก้ไขรายการได้เลย ไม่ต้องยกเลิก + ชำระใหม่ (สิทธิ์แก้ไขบิลย้ายออก 32) --}}
                <button type="button" class="btn btn-warning waves-effect" id="ie_btn_edit" onclick="editMoveOutReceipt({{ $ie->id }})">
                    <i class="ti ti-pencil me-1"></i>แก้ไขใบเสร็จ
                </button>
            @endif
            @if ($can_edit_income) {{-- รายรับที่เพิ่มเองจากปุ่ม "เพิ่มรายรับ": แก้ไขรายการ/ข้อมูลได้ (เลขใบเสร็จเดิม) --}}
                <button type="button" class="btn btn-warning waves-effect" id="ie_btn_edit_income" onclick="editIncome({{ $ie->id }})">
                    <i class="ti ti-pencil me-1"></i>แก้ไขรายการ
                </button>
            @endif
            @if ($can_cancel) {{-- สิทธิ์แก้ไขรายรับ 54 / รายจ่าย 56 + สิทธิ์ยกเลิกตามประเภทใบเสร็จ --}}
                <button type="button" class="btn btn-danger waves-effect ms-auto" id="ie_btn_cancel" onclick="cancelReceipt({{ $ie->id }})">
                    <i class="ti ti-x me-1"></i>ยกเลิกใบเสร็จ
                </button>
            @endif
        </div>
    @endif
</div>
@endif
