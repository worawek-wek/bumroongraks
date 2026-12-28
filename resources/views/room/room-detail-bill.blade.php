{{-- หน้าชำระเงิน (แท็บ "ชำระเงิน" ใน modal ผังห้อง) — RoomController::get_bill
     แสดงเฉพาะบิลค่าเช่าห้อง (ref_type_id 1) ของเดือนที่เลือก ทุกสถานะ
     แต่ละบิลแสดงแบบเดียวกับหน้า "บิลค่าเช่า" (bill/payment.blade.php):
       หัวบิล (เลขที่ + สถานะ) → รายละเอียดบิล → ฟอร์มชำระ (ถ้ายังค้าง) → ใบเสร็จของบิลนั้น → ใบเสร็จที่ยกเลิกแล้ว --}}
{{-- marker ให้ get_bill() ใน room/view อัปเดต "(ค้างชำระ)" ของเดือนนี้ใน #select2month --}}
<span id="bill-month-state" hidden data-month="{{ (int) explode('-', $bill_month_key)[0] }}-{{ (int) explode('-', $bill_month_key)[1] }}" data-overdue="{{ !empty($bill_month_overdue) ? 1 : 0 }}"></span>
<div class="alert alert-success text-black py-2 px-3 mt-4 mb-4 room-bill-title" role="alert" style="font-size: large;">บิลค่าเช่าห้อง เดือน {{ $bill_month }}</div>
@php
    $invoice = $invoice ?? collect();
@endphp

@if (count($invoice) == 0)
    <div class="text-center text-muted py-4">
        <i class="ti ti-file-search" style="font-size: 28px;"></i><br>
        ไม่มีบิลค่าเช่าห้องในเดือนนี้
    </div>
@endif

@foreach ($invoice as $item_invoice)
    @php
        $bid = $item_invoice->id;
        $inv_total = $item_invoice->total_amount;
        $inv_balance = $item_invoice->balance_amount;
        $inv_paid = $inv_total - $inv_balance;
        $inv_status = $item_invoice->status;
        $inv_room = optional($item_invoice->room_for_rent)->room ?? $room;
        // ชำระจากแท็บนี้ได้เฉพาะบิลที่ออกแล้ว/ค้างชำระ (status 7) — บิลไม่สมบูรณ์ (1,3) ต้องยืนยันที่หน้าบิลก่อน
        $payable = (int) $item_invoice->ref_status_id === 7 && $inv_balance > 0;
        $has_receipt = $item_invoice->receipt->count() > 0;
        $fine_left = max(
            $item_invoice->payment_list->where('fine', 1)->sum('price')
            - $item_invoice->receipt->sum(fn ($r) => $r->payment_list->where('fine', 1)->sum('price')),
            0
        );
        $rest_amount = $inv_balance - $fine_left;
    @endphp
    <div class="room-bill-block mb-5 {{ [7 => 'room-bill-danger', 5 => 'room-bill-success'][(int) $item_invoice->ref_status_id] ?? '' }}">
        {{-- หัวบิลแบบหน้าบิลค่าเช่า: ห้อง + เลขที่บิล + สถานะบิล --}}
        <div class="room-bill-head">
            <span class="d-flex align-items-center flex-wrap gap-2">
                <i class="ti ti-file-invoice" style="font-size: 22px;"></i>
                <b>ห้อง {{ optional($inv_room)->name }}</b>
                <span class="room-bill-number">{{ $item_invoice->invoice_number }}</span>
            </span>
            @if ($inv_status)
                <span class="badge bg-label-{{ $inv_status->color }}" style="font-size: 14px;">
                    @if ($inv_status->icon)<span class="{{ $inv_status->icon }} me-1"></span>@endif{{ $inv_status->name }}
                </span>
            @endif
        </div>

        <div class="room-bill-body">
            @include('bill.partials.invoice-detail-items', ['invoice' => $item_invoice, 'withInputs' => false])

            {{-- ยอดชำระแล้ว / คงเหลือ --}}
            <table class="table table-bordered mb-0" style="margin-top: 2.5rem;">
                <tbody>
                    @if ($inv_paid > 0)
                        <tr>
                            <th width="70%" style="color: #28c76f !important;">ชำระแล้ว</th>
                            <th class="text-end fw-bold" style="color: #28c76f !important;">{{ number_format($inv_paid) }}</th>
                        </tr>
                    @endif
                    <tr>
                        <th width="70%" class="{{ $inv_balance > 0 ? 'text-danger' : 'text-success' }}">ยอดค้างชำระ</th>
                        <th class="text-end fw-bold {{ $inv_balance > 0 ? 'text-danger' : 'text-success' }}">{{ number_format($inv_balance) }}</th>
                    </tr>
                </tbody>
            </table>

            <div class="d-flex justify-content-between flex-wrap gap-3 mt-4" style="margin-bottom: 3rem;">
                <button type="button" class="btn btn-label-primary waves-effect" onclick="printInvoicePdf({{ $bid }})">
                    <span class="ti-sm ti ti-printer me-2"></span>พิมพ์ใบแจ้งหนี้
                </button>
                @if ($payable)
                    <button type="button" class="btn btn-info btn_room_bill_show_pay" data-form="#room_bill_pay_{{ $bid }}">
                        <i class="ti ti-report-money me-1"></i> ชำระเงิน
                    </button>
                @endif
            </div>

            {{-- ===== ชำระเงินบิลค่าเช่าจากแท็บนี้ — ทำแบบเดียวกับหน้าบิลค่าเช่า (bill/payment.blade.php) =====
                 บันทึกผ่าน bill/payment_bill (BillController::payment_bill) ตัวเดียวกับหน้าบิล
                 - จ่ายเต็มจำนวน (payment_format 1) = คัดลอกทุกแถวของบิล — เลือกได้เฉพาะบิลที่ยังไม่มีใบเสร็จ
                 - แบ่งจ่าย (payment_format 2) = แถวค่าปรับที่ค้าง + แถวแก้ไขได้ + เพิ่มส่วนลด/เพิ่มรายการ
                 id/คลาสทุกตัวผูกกับ $bid หรือหาในฟอร์ม (เดือนหนึ่งอาจมีหลายบิล + partial นี้อยู่ใน modal ผังห้องร่วมกับแท็บอื่น) --}}
            @if ($payable)
                @php
                    $bill_renter = optional($item_invoice->room_for_rent)->renter;
                    // รายการในใบแจ้งหนี้ → popup "เลือกรายการแบ่งจ่ายจากใบแจ้งหนี้" (แบบเดียวกับบิลค้างชำระแท็บย้ายออก)
                    $split_items = $item_invoice->payment_list->values()->map(function ($it) use ($item_invoice) {
                        $title = $it->title;
                        if (strpos($it->title, 'Water rate') !== false && strpos($it->title, 'ยูนิต') === false) {
                            $prev = (int) ($item_invoice->previous_water_unit ?? 0);
                            $title = $it->title.number_format($it->unit).' - '.$prev.' = '.($it->unit - $prev).' ยูนิต)';
                        }
                        return [
                            'title' => $title,
                            'price' => (float) $it->price,
                            'discount' => (int) $it->discount,
                            'rent_item_id' => $it->ref_room_rent_item_id,
                        ];
                    });
                    $paid_settled = $item_invoice->receipt->sum(fn ($r) => $r->settled_amount); // ยอดที่ตัดยอดค้างแล้ว (ไม่นับส่วนลดที่เพิ่มเอง)
                @endphp
                <form class="room-bill-pay-form" id="room_bill_pay_{{ $bid }}" enctype="multipart/form-data"
                      data-balance="{{ $inv_balance }}" data-room="{{ optional($inv_room)->name }}" data-items="{{ json_encode($split_items, JSON_UNESCAPED_UNICODE) }}">
                    {{-- เปิดใช้ (enable) อัตโนมัติตอนส่ง ถ้ารายการแบ่งจ่ายมี "ค่าปรับ" → payment_bill บันทึก fine_paid_at --}}
                    <input type="hidden" name="fine_paid_at" value="1" class="rbp-fine-flag" disabled>
                    <input type="hidden" name="id" value="{{ $bid }}">
                    <input type="hidden" name="ref_rent_bill_id" value="{{ $bid }}">
                    <input type="hidden" name="ref_room_id" value="{{ optional($room)->id }}">
                    <input type="hidden" name="ref_contract_id" value="{{ $item_invoice->ref_contract_id }}">
                    <input type="hidden" name="ref_renter_id" value="{{ optional($item_invoice->room_for_rent)->ref_renter_id }}">
                    <input type="hidden" name="ref_type_id" value="1">

                    {{-- ซ่อนไว้ก่อน แสดงเมื่อกดปุ่ม "ชำระเงิน" --}}
                    <div class="room-bill-pay-section mt-4" style="display:none;">
                        {{-- ===== รูปแบบการชำระเงิน ===== --}}
                        <div class="room-bill-box mb-4">
                            <b class="text-black" style="font-size: large;">รูปแบบการชำระเงิน</b>
                            <div class="row g-3 mt-2 ms-3">
                                <div class="col-12">
                                    <input name="payment_format" class="form-check-input me-1 rbp-format" type="radio" id="rbp_full_{{ $bid }}" value="1"
                                           {{ $has_receipt ? 'disabled' : 'checked' }}>
                                    <label class="form-check-label" for="rbp_full_{{ $bid }}"> จ่ายเต็มจำนวน </label>
                                    @if ($has_receipt)
                                        <span class="small text-muted">(บิลนี้เคยแบ่งจ่ายแล้ว)</span>
                                    @endif
                                </div>
                                <div class="col-12">
                                    <input name="payment_format" class="form-check-input me-1 rbp-format" type="radio" id="rbp_split_{{ $bid }}" value="2"
                                           {{ $has_receipt ? 'checked' : '' }}>
                                    <label class="form-check-label" for="rbp_split_{{ $bid }}"> แบ่งจ่าย </label>
                                </div>

                                {{-- จ่ายเต็มจำนวน → ชำระตามรายการในใบแจ้งหนี้ด้านบนทั้งหมด --}}
                                <div class="col-sm-11 rbp-full-box">
                                    <div class="small text-muted"><i class="ti ti-info-circle me-1"></i>ชำระตามรายการในใบแจ้งหนี้ด้านบนทั้งหมด</div>
                                </div>

                                {{-- แบ่งจ่าย → แก้ยอด/เพิ่มส่วนลด/เพิ่มรายการได้ (input ในกล่องนี้ถูก disable เมื่อเลือกจ่ายเต็ม) --}}
                                <div class="col-sm-11 rbp-split-box" style="display:none;">
                                    <div class="mb-3" style="border: 1px solid #dbdade;padding: 15px 2px;">
                                        <div class="ms-3">
                                            @include('partials.bill-head', ['doc' => $item_invoice])
                                        </div>
                                    </div>
                                    @if ($has_receipt)
                                        <div class="alert alert-warning py-2 mb-2">
                                            แบ่งจ่ายไปแล้ว {{ $item_invoice->receipt->count() }} ครั้ง ตัดยอดค้างแล้ว {{ number_format($paid_settled, 2) }} บาท
                                            (ยอดบิล {{ number_format($inv_total, 2) }} บาท)
                                        </div>
                                    @endif
                                    <table class="table table-bordered rbp-split-table">
                                        <thead>
                                            <tr>
                                                <th>รายการ</th>
                                                <th width="40%" class="text-end">จำนวนเงิน (บาท)</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr class="rbp-split-empty">
                                                <td colspan="2" class="text-center text-muted py-3">
                                                    ยังไม่มีรายการ — กด "เลือกรายการแบ่งจ่ายจากใบแจ้งหนี้" หรือ "เพิ่มรายการ"
                                                </td>
                                            </tr>
                                        </tbody>
                                        <tfoot>
                                            <tr>
                                                <th>รวม</th>
                                                <th class="text-end mb-0 fw-bold rbp-split-total">0</th>
                                            </tr>
                                        </tfoot>
                                    </table>
                                    <div class="text-end">
                                        <button type="button" class="btn btn-sm btn-label-success waves-effect me-2 mt-2 rbp-fill-rest">
                                            <i class="ti ti-coin me-2"></i>ยอดคงเหลือที่ยังไม่ชำระ
                                        </button>
                                        <button type="button" class="btn btn-sm btn-label-primary waves-effect me-2 mt-2 rbp-pick-invoice">
                                            <i class="ti ti-list-check me-2"></i>เลือกรายการแบ่งจ่ายจากใบแจ้งหนี้
                                        </button>
                                        <button type="button" class="btn btn-sm btn-label-warning waves-effect me-2 mt-2 rbp-add-item">
                                            <i class="ti ti-plus me-2"></i>เพิ่มรายการ
                                        </button>
                                        <button type="button" class="btn btn-sm btn-label-danger waves-effect mt-2 rbp-add-discount">
                                            <i class="ti ti-minus me-2"></i>เพิ่มส่วนลด
                                        </button>
                                    </div>
                                </div>

                                {{-- หมายเหตุ — ใช้ได้ทั้งจ่ายเต็มจำนวน/แบ่งจ่าย (อยู่นอกกล่องแบ่งจ่าย จึงไม่ถูก disable) --}}
                                <div class="col-sm-11">
                                    <label>หมายเหตุ</label>
                                    <input name="remark" type="text" class="form-control" placeholder="หมายเหตุ">
                                </div>
                            </div>
                        </div>
                        <div class="room-bill-box mb-4">
                            <b class="text-black" style="font-size: large;">ช่องทางการชำระเงิน</b>
                            <div class="row g-3 mt-2 ms-3">
                                <div class="col-12">
                                    <input name="payment_channel" class="form-check-input me-1 room-bill-channel" type="radio" id="rbp_cash_{{ $bid }}" value="1" checked>
                                    <label class="form-check-label" for="rbp_cash_{{ $bid }}"> เงินสด </label>
                                </div>
                                <div class="col-sm-6 rbp-cash-box">
                                    <label for="rbp_date_{{ $bid }}">วันที่ชำระเงิน</label>
                                    <input type="text" name="payment_date" class="form-control rbp-date" id="rbp_date_{{ $bid }}" autocomplete="off" value="{{ date('d/m/Y') }}" required>
                                </div>

                                <div class="col-12">
                                    <input name="payment_channel" class="form-check-input me-1 room-bill-channel" type="radio" id="rbp_transfer_{{ $bid }}" value="2">
                                    <label class="form-check-label" for="rbp_transfer_{{ $bid }}"> โอนเงิน </label>
                                </div>
                                <div class="col-12 rbp-transfer-box" style="display:none;">
                                    <div class="row g-2">
                                        <div class="col-sm-6">
                                            <label>เลือกบัญชีธนาคาร</label>
                                            <select class="form-select" name="ref_bank_id">
                                                @foreach ($bank ?? [] as $r_bank)
                                                    <option value="{{ $r_bank->id }}">{{ $r_bank->bank.' '.$r_bank->bank_account_name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-sm-6">
                                            {{-- ชื่อต้องเป็น payment_date2 (วันที่โอนเงิน) ตามที่ payment_bill อ่าน --}}
                                            <label for="rbp_date2_{{ $bid }}">วันที่โอนเงิน</label><span class="text-danger"> *</span>
                                            <input type="text" name="payment_date2" class="form-control rbp-date" id="rbp_date2_{{ $bid }}" autocomplete="off" value="{{ date('d/m/Y') }}">
                                        </div>
                                        <div class="col-sm-10 rbp-slip-box">
                                            <label>แนบหลักฐานการโอน / สลิปบัตรเครดิต<span class="text-danger"> *</span></label>
                                            <input type="file" class="form-control mb-2" name="evidence_of_money_transfer" accept="image/*">
                                        </div>
                                    </div>
                                </div>

                                <div class="col-12">
                                    <input name="payment_channel" class="form-check-input me-1 room-bill-channel" type="radio" id="rbp_credit_{{ $bid }}" value="3">
                                    <label class="form-check-label" for="rbp_credit_{{ $bid }}"> บัตรเครดิต </label>
                                </div>
                                {{-- เลือกบัตรเครดิต → ช่องแนบสลิปถูกย้ายมาไว้ตรงนี้ --}}
                                <div class="col-12 rbp-slip-credit" style="display:none;"></div>
                                <div class="col-12">
                                    <input name="payment_channel" class="form-check-input me-1 room-bill-channel" type="radio" id="rbp_agoda_{{ $bid }}" value="4">
                                    <label class="form-check-label" for="rbp_agoda_{{ $bid }}"> Agoda </label>
                                </div>
                                <div class="col-12">
                                    <input name="payment_channel" class="form-check-input me-1 room-bill-channel" type="radio" id="rbp_expedia_{{ $bid }}" value="5">
                                    <label class="form-check-label" for="rbp_expedia_{{ $bid }}"> Expedia </label>
                                </div>
                                <div class="col-12">
                                    <input name="payment_channel" class="form-check-input me-1 room-bill-channel" type="radio" id="rbp_airbnb_{{ $bid }}" value="6">
                                    <label class="form-check-label" for="rbp_airbnb_{{ $bid }}"> Airbnb </label>
                                </div>

                                <div class="col-12 mt-3">
                                    {{-- จ่ายเต็ม = ยอดค้างทั้งหมด / แบ่งจ่าย = ยอดรวมที่กรอก (อัปเดตด้วย JS) --}}
                                    <b>ยอดชำระเงินทั้งหมด&nbsp; <span class="text-danger rbp-pay-total">{{ number_format($inv_balance) }}</span> &nbsp;บาท</b>
                                </div>
                            </div>
                        </div>
                        <div class="text-center">
                            <button class="btn btn-info" type="submit">
                                <i class="ti-sm ti ti-report-money me-1"></i><b>ชำระ</b>
                            </button>
                        </div>
                    </div>
                </form>
            @elseif (in_array((int) $item_invoice->ref_status_id, [1, 3]))
                <div class="small text-muted mt-2"><i class="ti ti-info-circle me-1"></i>บิลยังไม่สมบูรณ์ — ยืนยันบิลที่หน้า "บิล" ก่อนจึงจะชำระเงินได้</div>
            @endif

            {{-- ใบเสร็จของบิลนี้ — รูปแบบเดียวกับหน้าบิลค่าเช่า --}}
            @foreach ($item_invoice->receipt->sortByDesc('id') as $item_receipt)
                <x-receipt-card :receipt="$item_receipt" title="ใบเสร็จรับเงิน" :open="false" class="mt-4">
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
                                                เมื่อ {{ date('d/m/Y , H:i น.', strtotime($item_receipt->paid_at)) }} โดย {{ optional($item_receipt->user)->name }}
                                            </span>
                                        </div>
                                    </div>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td> วันที่รับชำระเงิน </td>
                                <td>{!! $days[date('l', strtotime($item_receipt->paid_at))].' &nbsp;'.date('d/m/Y', strtotime($item_receipt->paid_at)) !!}</td>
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
                            @foreach ($item_receipt->payment_list as $item_payment_list)
                                <tr>
                                    <td class="{{ $item_payment_list->discount == 1 ? 'text-danger fw-bold' : '' }}">{{ $item_payment_list->title }}</td>
                                    @if ($item_payment_list->discount == 1)
                                        @php $amount -= $item_payment_list->price; @endphp
                                        <td class="text-danger fw-bold text-end">{{ number_format(0 - $item_payment_list->price) }}</td>
                                    @else
                                        @php $amount += $item_payment_list->price; @endphp
                                        <td class="text-end">{{ number_format(\App\Models\Room::billItemDisplayPrice($inv_room, $item_payment_list)) }}</td>
                                    @endif
                                </tr>
                                @include('partials.rent-breakdown-rows', ['item' => $item_payment_list, 'room' => $inv_room])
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
                    {{-- พิมพ์ใบเสร็จ + ยกเลิกใบเสร็จ (changeDeleteReceipt ใน room/index.blade.php → ถามเหตุผล → bill/cancel-receipt) --}}
                    <div class="modal-footer rounded-0 justify-content-between mt-2 pb-0">
                        <button type="button" class="btn btn-label-primary waves-effect" onclick="printPdf({{ $item_receipt->id }})">
                            <span class="ti-sm ti ti-printer me-2"></span>พิมพ์ใบเสร็จรับเงิน
                        </button>
                        @unless (\App\Support\Perm::deniedReceipt($item_receipt, 'cancel')) {{-- สิทธิ์ยกเลิกการชำระเงินตามประเภทใบเสร็จ --}}
                        <button type="button" class="btn btn-danger me-2" onclick="changeDeleteReceipt({{ $item_receipt->id }}, {{ $bid }})">
                            <span><i class="ti ti-x"></i> ยกเลิกใบเสร็จ</span>
                        </button>
                        @endunless
                    </div>
                </x-receipt-card>
            @endforeach

            {{-- ใบเสร็จที่ยกเลิกแล้วของบิลนี้ — ปิดไว้ก่อน ไม่ปนกับรายการชำระเงินจริง --}}
            @foreach ($item_invoice->cancel_receipt->sortByDesc('id') as $cancel_receipt)
                <x-receipt-card :receipt="$cancel_receipt" title="ใบเสร็จที่ยกเลิกแล้ว" color="danger" :open="false" class="mt-4"
                                note="ยกเลิกโดย {{ optional($cancel_receipt->user_cancel)->name ?: '-' }}">
                    <table class="table table-detail table-bordered">
                        <tbody>
                            <tr>
                                <td width="50%">วันที่รับชำระเงิน</td>
                                <td>{{ date('d/m/Y , H:i น.', strtotime($cancel_receipt->paid_at)) }}</td>
                            </tr>
                            <tr>
                                <td>ช่องทางการชำระเงิน</td>
                                <td>{{ \App\Models\IncomeExpenses::PAYMENT_CHANNELS[$cancel_receipt->payment_channel] ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td>เหตุผลการยกเลิก</td>
                                <td class="text-danger">{{ $cancel_receipt->cancel_remark ?: '-' }}</td>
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
                            @foreach ($cancel_receipt->payment_list as $c_payment_list)
                                <tr>
                                    <td class="{{ $c_payment_list->discount == 1 ? 'text-danger fw-bold' : '' }}">{{ $c_payment_list->title }}</td>
                                    @if ($c_payment_list->discount == 1)
                                        <td class="text-danger fw-bold text-end">{{ number_format(0 - $c_payment_list->price) }}</td>
                                    @else
                                        <td class="text-end">{{ number_format($c_payment_list->price) }}</td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <th>รวม</th>
                                <th class="mb-0 fw-bold text-end">{{ number_format($cancel_receipt->total_amount) }}</th>
                            </tr>
                        </tfoot>
                    </table>
                    @if (filled($cancel_receipt->remark))
                        <p class="mt-3 mb-0 text-black"><b>หมายเหตุ</b> : {{ $cancel_receipt->remark }}</p>
                    @endif
                    @include('partials.receipt-evidence', ['receipt' => $cancel_receipt])
                </x-receipt-card>
            @endforeach
        </div>
    </div>
@endforeach

<style>
    /* การ์ดบิลกว้างไม่เกิน 920px จัดกึ่งกลาง (ใกล้เคียง modal หน้าบิลค่าเช่า) — หัวข้อเดือนกว้างเท่าการ์ด */
    .room-bill-block, .room-bill-title { max-width: 920px; margin-left: auto !important; margin-right: auto !important; }
    .room-bill-block { border: 1px solid #dbdade; border-radius: 6px; overflow: hidden; background: #fff; }
    .room-bill-head {
        display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;
        padding: 14px 20px; background: #f8f7fa; border-bottom: 1px solid #dbdade; color: #000;
    }
    .room-bill-number { border: 1px solid #69c2c1; padding: 3px 10px; border-radius: 5px; font-size: 13px; }
    /* บิลค้างชำระ (status 7) = theme danger (โทนเดียวกับ receipt-card-danger) */
    .room-bill-danger { border-color: #ffb1b1; }
    .room-bill-danger .room-bill-head { background: #fff3f3; border-bottom-color: #ffb1b1; }
    .room-bill-danger .room-bill-head .ti-file-invoice { color: #ff4c51; }
    .room-bill-danger .room-bill-number { border-color: #ff4c51; color: #ff4c51; }
    /* บิลชำระเงินแล้ว (status 5) = theme success (โทนเดียวกับ receipt-card ใบเสร็จปกติ) */
    .room-bill-success { border-color: #59d57a; }
    .room-bill-success .room-bill-head { background: #eefaf1; border-bottom-color: #59d57a; }
    .room-bill-success .room-bill-head .ti-file-invoice { color: #28c76f; }
    .room-bill-success .room-bill-number { border-color: #28c76f; color: #28c76f; }
    /* ช่องไฟ: เนื้อหาในกล่องบิลไม่อัดแน่น */
    .room-bill-body { padding: 24px; }
    .room-bill-box { border: 1px solid #dbdade; border-radius: 6px; padding: 20px 24px; }
    /* ตารางให้หน้าตาเท่าหน้าเมนูบิลค่าเช่า: หัวตาราง 15px ตัวหนา, เส้น #d9d9d9 ช่องละเส้นเดียว, ความสูงแถวตามธีม */
    .room-bill-body .table { border-collapse: collapse !important; border-spacing: 0 !important; }
    .room-bill-body .table > :not(caption) > * { border-width: 0 !important; } /* เส้นของ tr ซ้อนกับเส้นของ td = เส้นเบิ้ล → ใช้เส้นที่ td อย่างเดียว */
    /* invoice-detail-items ใส่ display:flex ที่ td ช่องรายการ → td หลุดจากการเป็นช่องตาราง เส้นเลยเบิ้ล/ไม่ต่อกัน */
    .room-bill-body .table td { display: table-cell !important; vertical-align: middle; }
    .room-bill-body .table th { font-size: 15px; font-weight: bold; }
    .room-bill-body .table th, .room-bill-body .table td { border: 1px solid #d9d9d9 !important; }
    .room-bill-body .table-detail th { font-size: 15px; color: inherit !important; }
    .room-bill-body .form-check-input + .form-check-label { margin-left: 4px; }
    @media (max-width: 575px) { .room-bill-body { padding: 16px; } .room-bill-box { padding: 16px; } }
    .rbp-split-table tr.rbp-split-discount { background-color: #ffe0e0; }
    .rbp-pick-table td, .rbp-pick-table th { padding: 6px 8px; font-size: 14px; }
</style>
<iframe id="print-iframe" style="display: none;"></iframe>
<script>
    // ===== ชำระเงินบิลรายเดือนในแท็บชำระเงิน =====
    // partial นี้ถูกโหลดใหม่ทุกครั้งที่เปลี่ยนเดือน (get_bill) → ผูกที่ฟอร์มโดยตรง ไม่ผูกที่ document (กัน handler ซ้อน)
    (function () {
        var billMonthKey = @json($bill_month_key ?? date('Y-m'));

        $('.room-bill-pay-form').each(function () {
            var $form = $(this);

            if ($.fn.datepicker) {
                $form.find('.rbp-date').datepicker({ format: 'dd/mm/yyyy', autoclose: true, todayHighlight: true });
            }

            // ปุ่ม "ชำระเงิน" — แสดง/ซ่อนช่องทางการชำระเงิน
            // ปุ่มอยู่นอกฟอร์ม (แถวเดียวกับปุ่มพิมพ์ใบแจ้งหนี้) → หาจาก data-form
            $('.btn_room_bill_show_pay[data-form="#' + $form.attr('id') + '"]').on('click', function () {
                var $section = $form.find('.room-bill-pay-section');
                if ($section.is(':visible')) { $section.slideUp(200); return; }
                $section.slideDown(200, function () {
                    this.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                });
            });

            // เปลี่ยนช่องทาง: โอนเงิน = แสดงบัญชี/วันที่โอน/สลิป, บัตรเครดิต = ย้ายช่องสลิปไปใต้ตัวเลือกบัตรเครดิต
            function syncChannel() {
                var ch = $form.find('.room-bill-channel:checked').val();
                var $slip = $form.find('.rbp-slip-box');
                // บัตรเครดิต(3) / Agoda(4) / Expedia(5) / Airbnb(6) ต้องแนบหลักฐาน → ย้ายกล่องแนบสลิปไปไว้ใต้ตัวเลือกที่เลือก
                if (ch === '3' || ch === '4' || ch === '5' || ch === '6') {
                    $form.find('.rbp-slip-credit').insertAfter($form.find('.room-bill-channel:checked').closest('div')).append($slip).show();
                } else {
                    $form.find('.rbp-transfer-box .row').append($slip);
                    $form.find('.rbp-slip-credit').hide();
                }
                var isTransfer = ch === '2';
                $form.find('.rbp-transfer-box').toggle(isTransfer);
                $form.find('.rbp-cash-box').toggle(!isTransfer);
                $form.find('input[name="payment_date"]').prop('required', !isTransfer);
                $form.find('input[name="payment_date2"]').prop('required', isTransfer);
                if (typeof window.syncSlipRequired === 'function') window.syncSlipRequired();
            }
            $form.find('.room-bill-channel').on('change', syncChannel);
            syncChannel();

            // ===== รูปแบบการชำระเงิน: จ่ายเต็มจำนวน / แบ่งจ่าย =====
            // แบ่งจ่ายทำแบบเดียวกับบิลค้างชำระแท็บย้ายออก (room/move-out.blade.php → moveSplit*)
            //   - เลือกรายการจาก popup ใบแจ้งหนี้ / เพิ่มรายการ / เพิ่มส่วนลด แล้วแก้ยอดในตารางได้
            //   - from_invoice = 1 → ส่วนลดที่เลือกมาจากใบแจ้งหนี้ (payment_bill เก็บเป็นแถวติดลบ หักออกจากยอดตัดค้าง)
            var balance = parseFloat($form.data('balance')) || 0;
            var invoiceItems = $form.data('items') || [];   // jQuery แปลง JSON ใน data-items ให้แล้ว
            var EMPTY_ROW = '<tr class="rbp-split-empty"><td colspan="2" class="text-center text-muted py-3">ยังไม่มีรายการ — กด "เลือกรายการแบ่งจ่ายจากใบแจ้งหนี้" หรือ "เพิ่มรายการ"</td></tr>';

            function isSplit() { return $form.find('.rbp-format:checked').val() === '2'; }
            function fmt(n) { return n.toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 2 }); }
            function escapeHtml(s) {
                return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
                    return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
                });
            }
            // คืนตำแหน่ง scroll ของ modal ผังห้องหลัง Swal เปิด (กัน modal เด้งขึ้นบนสุด)
            function keepModalScroll() {
                var sc = document.getElementById('insurance');
                var top = (sc && sc.classList.contains('show')) ? sc.scrollTop : null;
                return function () { if (top !== null) requestAnimationFrame(function () { sc.scrollTop = top; }); };
            }

            // total   = ยอดเงินที่รับจริง (รายการ − ส่วนลดทุกแถว)
            // settled = ยอดที่ตัดยอดค้าง (รายการ − ส่วนลดจากใบแจ้งหนี้) — ส่วนลดที่เพิ่มเองไม่นับเป็นยอดค้าง
            function calcSplit() {
                var total = 0, settled = 0;
                $form.find('.rbp-split-table tbody tr.rbp-split-row').each(function () {
                    var $tr = $(this);
                    var price = parseFloat($tr.find('.rbp-calc').val()) || 0;
                    var disc = $tr.find('[name="payment_list[discount][]"]').val() == 1;
                    var fromInvoice = $tr.find('[name="payment_list[from_invoice][]"]').val() == 1;
                    total += disc ? -price : price;
                    if (!disc) settled += price;
                    else if (fromInvoice) settled -= price;
                });
                $form.find('.rbp-split-total').text(fmt(total));
                return { total: total, settled: settled };
            }
            function syncTotals() {
                if (isSplit()) {
                    var r = calcSplit();
                    $form.find('.rbp-pay-total').text(fmt(r.total));
                    $form.find('.rbp-outstanding').text(fmt(Math.max(balance - r.settled, 0)));
                } else {
                    $form.find('.rbp-pay-total').text(fmt(balance));
                    // จ่ายเต็มจำนวน → แสดงยอดค้างเต็มจำนวน (เหมือนหน้าเมนูบิลค่าเช่า: updateOutstandingAfterPay)
                    $form.find('.rbp-outstanding').text(fmt(balance));
                }
            }
            function syncFormat() {
                var split = isSplit();
                $form.find('.rbp-split-box').toggle(split);
                $form.find('.rbp-full-box').toggle(!split);
                // input ในกล่องแบ่งจ่ายไม่ส่ง/ไม่ validate เมื่อเลือกจ่ายเต็ม
                $form.find('.rbp-split-box :input').prop('disabled', !split);
                // เลือก "แบ่งจ่าย" แล้วตารางยังว่าง → ใส่แถวยอดคงเหลือที่ยังไม่ชำระให้ก่อนเลย (ไม่ต้องกดปุ่ม)
                if (split && !$form.find('.rbp-split-table tbody tr.rbp-split-row').length) {
                    var rest = Math.round((balance - calcSplit().settled) * 100) / 100;
                    if (rest > 0) addSplitRow('ชำระส่วนที่เหลือ ค่าห้อง ' + ($form.data('room') || ''), rest, 0);
                }
                syncTotals();
            }
            $form.find('.rbp-format').on('change', syncFormat);
            $form.on('input', '.rbp-calc', syncTotals);

            // เพิ่มแถวในตารางแบ่งจ่าย (ค่าใส่ผ่าน .val() ไม่ต่อ string → ชื่อรายการที่มี " หรือ < ไม่พัง)
            function addSplitRow(title, price, isDiscount, rentItemId, fromInvoice) {
                var $tbody = $form.find('.rbp-split-table tbody');
                $tbody.find('tr.rbp-split-empty').remove();
                var $row = $('<tr class="rbp-split-row">').toggleClass('rbp-split-discount', !!isDiscount);
                $row.append(
                    $('<td>').append(
                        $('<input type="text" name="payment_list[title][]" class="form-control" placeholder="หัวข้อรายการ" required>').val(title || '')
                    ),
                    $('<td class="text-end">').append(
                        $('<div class="d-flex align-items-center gap-2">').append(
                            $('<input type="number" name="payment_list[price][]" class="form-control rbp-calc" placeholder="จำนวนเงิน" min="0" step="0.01" required autocomplete="off">')
                                .val(price === '' || price == null ? '' : price),
                            $('<input type="hidden" name="payment_list[discount][]">').val(isDiscount ? 1 : 0),
                            $('<input type="hidden" name="payment_list[ref_room_rent_item_id][]">').val(rentItemId == null ? '' : rentItemId),
                            $('<input type="hidden" name="payment_list[from_invoice][]">').val(isDiscount && fromInvoice ? 1 : 0),
                            $('<button type="button" class="btn btn-danger btn-sm">ลบ</button>').on('click', function () {
                                $row.remove();
                                if (!$tbody.find('tr.rbp-split-row').length) $tbody.html(EMPTY_ROW);
                                syncTotals();
                            })
                        )
                    )
                );
                $tbody.append($row);
                syncTotals();
            }
            $form.find('.rbp-add-item').on('click', function () { addSplitRow('', '', 0); });
            $form.find('.rbp-add-discount').on('click', function () { addSplitRow('ส่วนลด', '', 1); });
            // ปุ่ม "ยอดคงเหลือที่ยังไม่ชำระ" → เพิ่มแถวยอดค้างที่เหลือ (ยอดค้าง − ยอดที่ตัดค้างจากแถวในตารางตอนนี้)
            $form.find('.rbp-fill-rest').on('click', function () {
                var rest = Math.round((balance - calcSplit().settled) * 100) / 100;
                if (rest <= 0) {
                    Swal.fire({ title: 'ไม่มียอดคงเหลือ', text: 'รายการในตารางครบยอดค้างชำระแล้ว', icon: 'info', didOpen: keepModalScroll() });
                    return;
                }
                addSplitRow('ชำระส่วนที่เหลือ ค่าห้อง ' + ($form.data('room') || ''), rest, 0);
            });

            // popup ติ๊กเลือกรายการจากใบแจ้งหนี้ → กด "เพิ่มรายการ" แล้วเติมลงตาราง (แก้ยอดต่อได้)
            $form.find('.rbp-pick-invoice').on('click', function () {
                if (!invoiceItems.length) {
                    Swal.fire('ไม่มีรายการในใบแจ้งหนี้', '', 'info');
                    return;
                }
                var rows = '';
                invoiceItems.forEach(function (it, i) {
                    var amount = fmt(it.discount == 1 ? -it.price : it.price);
                    var cls = it.discount == 1 ? 'text-danger fw-bold' : '';
                    rows += '<tr>' +
                        '<td class="text-center" style="width:40px;"><input type="checkbox" class="form-check-input rbp-pick" id="rbpPick' + i + '" value="' + i + '"></td>' +
                        '<td class="text-start ' + cls + '"><label for="rbpPick' + i + '" style="cursor:pointer;">' + escapeHtml(it.title) + '</label></td>' +
                        '<td class="text-end ' + cls + '" style="white-space:nowrap;">' + amount + '</td>' +
                        '</tr>';
                });
                var restoreScroll = keepModalScroll();
                Swal.fire({
                    title: 'เลือกรายการแบ่งจ่ายจากใบแจ้งหนี้',
                    width: 700,
                    html:
                        '<div class="text-start mb-2"><label style="cursor:pointer;"><input type="checkbox" class="form-check-input me-1" id="rbpPickAll"> เลือกทั้งหมด</label></div>' +
                        '<div style="max-height:50vh;overflow:auto;">' +
                            '<table class="table table-bordered rbp-pick-table mb-0">' +
                                '<thead><tr><th></th><th class="text-start">รายการ</th><th class="text-end">จำนวนเงิน (บาท)</th></tr></thead>' +
                                '<tbody>' + rows + '</tbody>' +
                            '</table>' +
                        '</div>' +
                        '<div class="text-start text-muted mt-2" style="font-size:13px;">* เพิ่มแล้วสามารถแก้ไขจำนวนเงินในตารางเพื่อแบ่งจ่ายบางส่วนได้</div>',
                    showCancelButton: true,
                    confirmButtonText: '<i class="ti ti-plus"></i> เพิ่มรายการ',
                    cancelButtonText: 'ยกเลิก',
                    didOpen: function (popup) {
                        restoreScroll();
                        var all = popup.querySelector('#rbpPickAll');
                        var picks = popup.querySelectorAll('.rbp-pick');
                        all.addEventListener('change', function () { picks.forEach(function (cb) { cb.checked = all.checked; }); });
                        picks.forEach(function (cb) {
                            cb.addEventListener('change', function () {
                                all.checked = Array.prototype.every.call(picks, function (p) { return p.checked; });
                            });
                        });
                    },
                    preConfirm: function () {
                        var picked = Array.prototype.map.call(
                            Swal.getPopup().querySelectorAll('.rbp-pick:checked'),
                            function (cb) { return parseInt(cb.value, 10); }
                        );
                        if (!picked.length) {
                            Swal.showValidationMessage('กรุณาติ๊กเลือกอย่างน้อย 1 รายการ');
                            return false;
                        }
                        return picked;
                    }
                }).then(function (result) {
                    if (!result.isConfirmed) return;
                    result.value.forEach(function (i) {
                        var it = invoiceItems[i];
                        if (it) addSplitRow(it.title, it.price, it.discount == 1 ? 1 : 0, it.rent_item_id, 1);
                    });
                });
            });
            syncFormat();

            // ตรวจรายการแบ่งจ่ายก่อนยืนยัน (เงื่อนไขเดียวกับ moveSplitValidate ของแท็บย้ายออก)
            function validateSplit() {
                if (!isSplit()) return true;
                if (!$form.find('.rbp-split-table tbody tr.rbp-split-row').length) {
                    Swal.fire({ title: 'กรุณาเพิ่มรายการแบ่งจ่าย', text: 'เลือกรายการจากใบแจ้งหนี้ หรือกด "เพิ่มรายการ"', icon: 'warning', didOpen: keepModalScroll() });
                    return false;
                }
                var r = calcSplit();
                if (r.total < 0) {
                    Swal.fire({ title: 'ยอดชำระติดลบ', text: 'ส่วนลดมากกว่ารายการที่ชำระ', icon: 'warning', didOpen: keepModalScroll() });
                    return false;
                }
                if (r.settled <= 0) {
                    Swal.fire({ title: 'ยอดแบ่งจ่ายต้องมากกว่า 0', icon: 'warning', didOpen: keepModalScroll() });
                    return false;
                }
                if (r.settled - balance > 0.009) {
                    Swal.fire({ title: 'ยอดแบ่งจ่ายเกินยอดค้างชำระ', text: 'ยอดค้างชำระ ' + fmt(balance) + ' บาท', icon: 'warning', didOpen: keepModalScroll() });
                    return false;
                }
                return true;
            }

            $form.on('submit', function (event) {
                event.preventDefault();
                if (!this.checkValidity()) { this.reportValidity(); return; }
                if (!validateSplit()) return;
                // มีรายการ "ค่าปรับ" ในแบ่งจ่าย → ส่ง fine_paid_at ให้ payment_bill บันทึกวันที่ชำระค่าปรับ (เหมือนหน้าบิล)
                var hasFine = isSplit() && $form.find('.rbp-split-row [name="payment_list[title][]"]').filter(function () {
                    return this.value.indexOf('ค่าปรับ') !== -1;
                }).length > 0;
                $form.find('.rbp-fine-flag').prop('disabled', !hasFine);

                // คืนตำแหน่ง scroll ของ modal ผังห้องหลัง Swal เปิด (กัน modal เด้งขึ้นบนสุด)
                var sc = document.getElementById('insurance');
                var top = (sc && sc.classList.contains('show')) ? sc.scrollTop : null;
                var form = this;

                Swal.fire({
                    title: 'ยืนยันการดำเนินการ?',
                    text: 'คุณต้องการ ชำระเงิน หรือไม่?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'ตกลง',
                    cancelButtonText: 'ยกเลิก',
                    didOpen: function () {
                        Swal.getConfirmButton().focus();
                        if (top !== null) requestAnimationFrame(function () { sc.scrollTop = top; });
                    }
                }).then(function (result) {
                    if (!result.isConfirmed) return;
                    var formData = new FormData(form);   // FormData เพื่อส่งไฟล์สลิปได้
                    formData.append('_token', '{{ csrf_token() }}');
                    $.ajax({
                        url: 'bill/payment_bill',
                        type: 'POST',
                        data: formData,
                        contentType: false,
                        processData: false,
                        success: function (response) {
                            // payment_bill คืน true (= "1") เมื่อสำเร็จ, false (= "") เมื่อบันทึกไม่ได้
                            if (response == true) {
                                Swal.fire('ชำระเงิน เรียบร้อยแล้ว', '', 'success');
                                // บิลที่ชำระครบย้ายไปแสดงใน "เดือนของวันที่ชำระเงิน" → เปิดเดือนนั้น (เพิ่มตัวเลือกถ้ายังไม่มี)
                                var paidKey = billMonthKey;
                                var dateField = $(form).find('.room-bill-channel:checked').val() === '2' ? 'payment_date2' : 'payment_date';
                                var dm = String($(form).find('input[name="' + dateField + '"]').val() || '').match(/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/);
                                if (dm) paidKey = (+dm[3]) + '-' + (+dm[2]);
                                if (typeof roomBillGotoMonth === 'function') roomBillGotoMonth(paidKey, billMonthKey);
                                else if (typeof get_bill === 'function') get_bill(billMonthKey);   // โหลดบิลเดือนนี้ใหม่ → เห็นใบเสร็จที่เพิ่งออก
                                if (typeof loadData === 'function' && typeof page !== 'undefined') loadData(page);   // รีเฟรชผังห้อง
                                if (typeof summary === 'function') summary();
                            } else {
                                Swal.fire('เกิดข้อผิดพลาด', 'บันทึกการชำระเงินไม่สำเร็จ', 'error');
                            }
                        },
                        error: function (xhr) {
                            if (xhr.responseJSON && xhr.responseJSON.errors) {
                                var messages = '';
                                $.each(xhr.responseJSON.errors, function (key, value) { messages += value + '<br>'; });
                                Swal.fire({ title: 'เกิดข้อผิดพลาด', html: messages, icon: 'error' });
                            } else {
                                Swal.fire('เกิดข้อผิดพลาด', '', 'error');
                                console.error('เกิดข้อผิดพลาด:', xhr);
                            }
                        }
                    });
                });
            });
        });
    })();
</script>
<script>
    // พิมพ์ใบแจ้งหนี้ (route เดียวกับหน้าบิลค่าเช่า) — แยกชื่อจาก printPdf ที่ใช้พิมพ์ใบเสร็จ
    function printInvoicePdf(id) {
        $.ajax({
            url: '/pdf/invoice/' + id,
            type: 'GET',
            success: function (html) {
                const iframe = document.getElementById('print-iframe');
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
    function printPdf(id) {
        $.ajax({
            url: '/pdf/receipt/'+id,
            type: 'GET',
            success: function(html) {
                const iframe = document.getElementById('print-iframe');
                const doc = iframe.contentWindow.document;
                doc.open();
                doc.write(html);
                doc.close();

                // รอโหลดก่อนค่อยพิมพ์
                iframe.onload = function () {
                    iframe.contentWindow.focus();
                    iframe.contentWindow.print();
                };
            },
            error: function(xhr) {
                alert('เกิดข้อผิดพลาด');
                console.error(xhr.responseText);
            }
        });
    }
</script>