<div class="modal-header rounded-0">
    <span class="modal-title">
        <span class="h5" style="color: rgb(232, 255, 226);">ห้อง {{ $invoice->room_for_rent->room->name }}</span>
        <span class="ms-2">
            {{-- {{ date('m/Y', strtotime($invoice->month.' '.$invoice->year)) }} --}}
            @php
            $monthNames = [
                            '1' => 'มกราคม', '2' => 'กุมภาพันธ์', '3' => 'มีนาคม', '4' => 'เมษายน',
                            '5' => 'พฤษภาคม', '6' => 'มิถุนายน', '7' => 'กรกฎาคม', '8' => 'สิงหาคม',
                            '9' => 'กันยายน', '10' => 'ตุลาคม', '11' => 'พฤศจิกายน', '12' => 'ธันวาคม'
                        ];
                        echo $monthNames[$invoice->month].' '.$invoice->year;
            @endphp

        </span>
        <span class="ms-2" style="border: 1px solid #69c2c1;padding: 7px 12px;border-radius: 5px;font-size: smaller;">{{ $invoice->invoice_number }}</span>
    </span>
    {{-- สถานะบิลย้ายไปแสดงในกล่องหัวบิล (invoice-detail-items showStatus) --}}
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>

    <div class="modal-body pb-1">
        {{-- รวมแท็บ "รายละเอียด" + "ชำระเงิน" เป็นหน้าเดียว: ใบแจ้งหนี้ → ใบเสร็จ → ฟอร์มชำระเงิน (แสดงเมื่อยังมียอดค้าง) --}}
        @php $bill_can_pay = $invoice->total_amount - $invoice->total_not_discount_amount > 0 || count($invoice->receipt) == 0; @endphp
        <div class="tab-content" style="box-shadow: unset;padding:0px">
            <div class="tab-pane fade active show" id="navs-pills-top-edit" role="tabpanel">
            @include('bill.partials.invoice-detail-items', ['invoice' => $invoice, 'tableId' => 'discount-table', 'withInputs' => true, 'showStatus' => true])
            
            <div class="modal-footer d-flex justify-content-between rounded-0 mt-4">
                <div>
                    <button type="button" class="btn btn-primary waves-effect" onclick="printPdf({{ $invoice->id }})">
                        <span class="ti-md ti ti-printer me-2"></span>พิมพ์ใบแจ้งหนี้
                    </button>
                </div>
                    @if ($invoice->ref_status_id == 7 & count($invoice->receipt) == 0)
                        <button class="btn btn-danger" onclick="changeStatusBill({{ $invoice->id }},3,'ยกเลิกใบแจ้งหนี้')">
                            <span>
                                <i class="ti-md ti ti-x"></i>
                                ยกเลิกใบแจ้งหนี้
                            </span>
                        </button>
                    @endif
            </div>
            {{-- ใบเสร็จรับเงินของบิลนี้ — แยกลงมาใต้ปุ่มพิมพ์ (เดิมอยู่ใน modal-footer แบบ flex → ใบเสร็จไปอยู่ข้างปุ่ม) --}}
            <div class="mt-3">
                    @foreach ($invoice->receipt as $key => $item_receipt)
                    <x-receipt-card :receipt="$item_receipt" title="ใบเสร็จรับเงิน" :open="false">
                        @php
                            $payment_chanel = [
                                1 => 'เงินสด',
                                2 => 'โอนเงิน',
                                3 => 'บัตรเครดิต',
                                4 => 'Agoda',
                                5 => 'Expedia',
                                6 => 'Airbnb'
                            ]
                        @endphp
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
                                                        เมื่อ {{ date('d/m/Y , H:i น.', strtotime($item_receipt->created_at)) }} โดย {{ $item_receipt->user->name }}
                                                    </span>
                                                </div>
                                            </div>
                                            {{-- <span class="text-danger">ค้างชำระ</span><br> --}}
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
                                            {!! $days[$englishDay].' &nbsp;'.date('d/m/Y', strtotime($item_receipt->created_at)) !!}</td>
                                    </tr>
                                    <tr>
                                        <td> ช่องทางการชำระเงิน </td>
                                        <td>{{ $payment_chanel[$item_receipt->payment_channel] }}</td>
                                    </tr>
                                </tbody>
                            </table>
                            <table class="table table-detail table-bordered mt-4">
                                <thead>
                                    <tr>
                                        <th width="70%" style="vertical-align: middle;font-weight: 500;">รายการ</th>
                                        <th class="text-end" style="vertical-align: middle;font-weight: 500;">
                                            จำนวนเงิน (บาท)
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                        @php
                                            $amount = 0;
                                        @endphp
                                    @foreach ($item_receipt->payment_list as $key => $item_payment_list)
                                        <tr>
                                            <td class="{{$item_payment_list->discount == 1 ? "text-danger fw-bold" : ""}}">
                                                {{ $item_payment_list->title }}
                                            </td>

                                                @if ($item_payment_list->discount == 1)
                                                    @php
                                                        $amount -= $item_payment_list->price;
                                                    @endphp
                                                    <td class="text-danger fw-bold text-end">{{ number_format(0-$item_payment_list->price) }}</td>

                                                @else
                                                    @php
                                                    $amount += $item_payment_list->price;
                                                    @endphp
                                                    <td class="text-end">{{ number_format(\App\Models\Room::billItemDisplayPrice(optional($invoice->room_for_rent)->room, $item_payment_list)) }}</td>

                                                @endif
                                        </tr>
                                        @include('partials.rent-breakdown-rows', ['item' => $item_payment_list, 'room' => optional($invoice->room_for_rent)->room])
                                    @endforeach
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <th>รวม</th>
                                        <th class=" mb-0 fw-bold text-end" style="color: #28c76f !important;">
                                        {{ number_format($amount) }}
                                        </th>
                                    </tr>
                                </tfoot>
                            </table>
                            @if (filled($item_receipt->remark))
                                <p class="mt-3 mb-0 text-black"><b>หมายเหตุ</b> : {{ $item_receipt->remark }}</p>
                            @endif
                            @include('partials.receipt-evidence', ['receipt' => $item_receipt])
                            {{-- พิมพ์ + ยกเลิกใบเสร็จ อยู่แถวเดียวกัน --}}
                            <div class="d-flex flex-wrap align-items-center gap-2 mt-3">
                                <button type="button" class="btn btn-label-primary waves-effect" onclick="printPdfReceipt({{$item_receipt->id}})"><span
                                        class="ti-sm ti ti-printer me-2"></span>พิมพ์ใบเสร็จรับเงิน</button>
                            {{-- @if ($invoice->ref_status_id != 5) --}}
                                @unless (\App\Support\Perm::deniedReceipt($item_receipt, 'cancel')) {{-- สิทธิ์ยกเลิกการชำระเงินตามประเภทใบเสร็จ --}}
                                <button type="button" class="btn btn-danger ms-auto" onclick="changeDeleteReceipt({{ $item_receipt->id }},{{$invoice->id}})">
                                    <span>
                                        <i class="ti-md ti ti-x"></i>
                                        ยกเลิกใบเสร็จ
                                    </span>
                                </button>
                                @endunless
                            {{-- @endif --}}
                            </div>
                    </x-receipt-card>
                    @endforeach
                </div>
                </div>
            </div>
          </div>
        </div>
<form id="payment_bill" enctype="multipart/form-data">
    @csrf
    
    <input name="ref_room_id" type="hidden" value="{{ $contract->ref_room_id }}">
    <input name="ref_rent_bill_id" type="hidden" value="{{ $invoice->id }}">
    <input name="ref_contract_id" type="hidden" value="{{ $contract->id }}">
    <input name="ref_renter_id" type="hidden" value="{{ $contract->ref_renter_id }}">
    <input name="ref_type_id" type="hidden" value="1">
    <input name="amount" class="total-price" type="hidden">

    <input type="hidden" name="id" value="{{$invoice->id}}">
        {{-- ////////////////////////////////////////////////// --}}
        <div class="tab-content" style="box-shadow: unset;padding:0px">
            {{-- ไม่มียอดค้าง → ซ่อนไว้ (คง DOM ไว้ให้ script ของฟอร์มทำงานเหมือนเดิม) --}}
            <div class="mt-2 px-4" id="navs-pills-top-contract" @unless ($bill_can_pay) style="display:none;" @endunless>
                <h5 class="text-black mb-3 d-flex align-items-center"><i class="ti ti-report-money me-2"></i>ชำระเงิน</h5>
                <div style="box-shadow: unset;padding:0px">
                        <div class="mb-3 pb-4" style="border: 1px solid #dbdade;padding: 15px 2px;">
                            <div class="d-flex">
                                <div class="flex-grow-1 ms-3 g-3 row">
                                    <b class="text-black">รูปแบบการชำระเงิน</b> <br>
                                            <div class="col-sm-11">
                                                <input name="payment_format" class="form-check-input" type="radio" id="payfull" value="1" 
                                                @if (count($invoice->receipt) == 0)
                                                checked    
                                                @else
                                                disabled
                                                @endif
                                                >
                                                <label class="form-check-label" for="payfull"> จ่ายเต็มจำนวน </label>
                                            </div>
                                            <div class="col-sm-11">
                                                <input name="payment_format" class="form-check-input" type="radio" id="checksplit" value="2"
                                                @if (count($invoice->receipt) > 0)
                                                checked    
                                                @endif
                                                > 
                                                <label class="form-check-label" for="checksplit"> แบ่งจ่าย </label>
                                            </div>

                                            {{-- จ่ายเต็มจำนวน → รายการตามใบแจ้งหนี้ด้านบน (รวมแท็บแล้ว ไม่แสดงตารางซ้ำ) --}}
                                            <div class="col-sm-11 text-muted" id="divpayfull"
                                                @if (count($invoice->receipt) > 0)
                                                    style="display: none;"
                                                @endif
                                            >
                                                ชำระเต็มจำนวนตามรายการในใบแจ้งหนี้ด้านบน
                                            </div>

                                            {{-- แบ่งจ่าย → แบบเดียวกับบิลค้างชำระแท็บย้ายออก / แท็บชำระเงินผังห้อง:
                                                 เลือกรายการจากใบแจ้งหนี้ (popup) / เพิ่มรายการ / เพิ่มส่วนลด แล้วแก้ยอดในตารางได้ --}}
                                            @php
                                                $bs_items = $invoice->payment_list->values()->map(function ($it) use ($invoice) {
                                                    $title = $it->title;
                                                    if (strpos($it->title, 'Water rate') !== false && strpos($it->title, 'ยูนิต') === false) {
                                                        $prev = (int) ($invoice->previous_water_unit ?? 0);
                                                        $title = $it->title.number_format($it->unit).' - '.$prev.' = '.($it->unit - $prev).' ยูนิต)';
                                                    }
                                                    return [
                                                        'title' => $title,
                                                        'price' => (float) $it->price,
                                                        'discount' => (int) $it->discount,
                                                        'rent_item_id' => $it->ref_room_rent_item_id,
                                                    ];
                                                });
                                                $bs_paid_settled = $invoice->receipt->sum(fn ($r) => $r->settled_amount);
                                            @endphp
                                            <div class="col-sm-11" id="divsplit"
                                                @if (count($invoice->receipt) == 0)
                                                    style="display: none;"
                                                @endif
                                            >
                                                {{-- หัวบิลแสดงในใบแจ้งหนี้ด้านบนแล้ว (รวมแท็บ) — ไม่แสดงซ้ำ --}}
                                                @if (count($invoice->receipt) > 0)
                                                    <div class="alert alert-warning py-2 mb-2">
                                                        แบ่งจ่ายไปแล้ว {{ count($invoice->receipt) }} ครั้ง ตัดยอดค้างแล้ว {{ number_format($bs_paid_settled, 2) }} บาท
                                                        (ยอดบิล {{ number_format($invoice->total_amount, 2) }} บาท)
                                                    </div>
                                                @endif
                                                {{-- fine_paid_at เปิดใช้ตอนส่งเมื่อมีแถว "ค่าปรับ" ในรายการแบ่งจ่าย --}}
                                                <input type="hidden" name="fine_paid_at" value="1" id="billSplitFineFlag" disabled>
                                                <table class="table table-bordered" id="billSplitTable">
                                                    <thead>
                                                        <tr>
                                                            <th>รายการ</th>
                                                            <th width="40%" class="text-end">จำนวนเงิน (บาท)</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <tr class="bill-split-empty">
                                                            <td colspan="2" class="text-center text-muted py-3">
                                                                ยังไม่มีรายการ — กด "เลือกรายการแบ่งจ่ายจากใบแจ้งหนี้" หรือ "เพิ่มรายการ"
                                                            </td>
                                                        </tr>
                                                    </tbody>
                                                    <tfoot>
                                                        <tr>
                                                            <th>รวม</th>
                                                            <th class="text-end mb-0 fw-bold" id="billSplitTotal">0</th>
                                                        </tr>
                                                    </tfoot>
                                                </table>
                                                <div class="text-end">
                                                    <button type="button" class="btn btn-sm btn-label-success waves-effect me-2 mt-2" onclick="billSplitFillRest()">
                                                        <i class="ti ti-coin me-2"></i>ยอดคงเหลือที่ยังไม่ชำระ
                                                    </button>
                                                    <button type="button" class="btn btn-sm btn-label-primary waves-effect me-2 mt-2" onclick="billSplitPickFromInvoice()">
                                                        <i class="ti ti-list-check me-2"></i>เลือกรายการแบ่งจ่ายจากใบแจ้งหนี้
                                                    </button>
                                                    <button type="button" class="btn btn-sm btn-label-warning waves-effect me-2 mt-2" onclick="billSplitAddRow('', '', 0)">
                                                        <i class="ti ti-plus me-2"></i>เพิ่มรายการ
                                                    </button>
                                                    <button type="button" class="btn btn-sm btn-label-danger waves-effect mt-2" onclick="billSplitAddRow('ส่วนลด', '', 1)">
                                                        <i class="ti ti-minus me-2"></i>เพิ่มส่วนลด
                                                    </button>
                                                </div>
                                                <style>
                                                    #billSplitTable tr.bill-split-discount { background-color: #ffe0e0; }
                                                    .bill-split-pick-table td, .bill-split-pick-table th { padding: 6px 8px; font-size: 14px; }
                                                </style>
                                                <script>
                                                    // partial นี้โหลดซ้ำทุกครั้งที่เปิดบิล → ประกาศใหม่ทับของบิลก่อนหน้าได้
                                                    window.billSplitItems = @json($bs_items);
                                                    window.billSplitBalance = {{ (float) $invoice->balance_amount }};
                                                    window.billSplitRoomName = @json(optional(optional($invoice->room_for_rent)->room)->name ?? '');

                                                    // ปุ่ม "ยอดคงเหลือที่ยังไม่ชำระ" → เพิ่มแถวยอดค้างที่เหลือ (ยอดค้าง − ยอดที่ตัดค้างจากแถวในตารางตอนนี้)
                                                    function billSplitFillRest() {
                                                        const rest = Math.round((window.billSplitBalance - billSplitCalc().settled) * 100) / 100;
                                                        if (rest <= 0) {
                                                            Swal.fire('ไม่มียอดคงเหลือ', 'รายการในตารางครบยอดค้างชำระแล้ว', 'info');
                                                            return;
                                                        }
                                                        billSplitAddRow('ชำระส่วนที่เหลือ ค่าห้อง ' + window.billSplitRoomName, rest, 0);
                                                    }

                                                    function billSplitFmt(n) {
                                                        return n.toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 2 });
                                                    }
                                                    function billSplitEscape(s) {
                                                        return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
                                                    }
                                                    function billSplitIsOn() {
                                                        return $('#checksplit').is(':checked');
                                                    }

                                                    // เพิ่มแถวในตารางแบ่งจ่าย (ค่าใส่ผ่าน .value → ชื่อรายการที่มี " หรือ < ไม่พัง)
                                                    // fromInvoice = 1 → ส่วนลดที่เลือกมาจากใบแจ้งหนี้ (payment_bill เก็บเป็นแถวติดลบ หักจากยอดตัดค้าง)
                                                    function billSplitAddRow(title, price, isDiscount, rentItemId, fromInvoice) {
                                                        const tbody = document.querySelector('#billSplitTable tbody');
                                                        if (!tbody) return;
                                                        tbody.querySelectorAll('tr.bill-split-empty').forEach(tr => tr.remove());
                                                        const tr = document.createElement('tr');
                                                        tr.className = 'bill-split-row' + (isDiscount ? ' bill-split-discount' : '');
                                                        tr.innerHTML = `
                                                            <td>
                                                                <input name="payment_list[title][]" type="text" class="form-control" placeholder="หัวข้อรายการ" required>
                                                            </td>
                                                            <td class="text-end">
                                                                <div class="d-flex align-items-center gap-2">
                                                                    <input name="payment_list[price][]" type="number" step="0.01" min="0" class="form-control bill-split-price" placeholder="จำนวนเงิน" required oninput="billSplitCalc()" autocomplete="off">
                                                                    <input type="hidden" name="payment_list[discount][]">
                                                                    <input type="hidden" name="payment_list[ref_room_rent_item_id][]">
                                                                    <input type="hidden" name="payment_list[from_invoice][]">
                                                                    <button type="button" class="btn btn-danger btn-sm" onclick="billSplitRemoveRow(this)">ลบ</button>
                                                                </div>
                                                            </td>`;
                                                        tr.querySelector('[name="payment_list[title][]"]').value = title ?? '';
                                                        tr.querySelector('[name="payment_list[price][]"]').value = (price === '' || price == null) ? '' : price;
                                                        tr.querySelector('[name="payment_list[discount][]"]').value = isDiscount ? 1 : 0;
                                                        tr.querySelector('[name="payment_list[ref_room_rent_item_id][]"]').value = rentItemId ?? '';
                                                        tr.querySelector('[name="payment_list[from_invoice][]"]').value = (isDiscount && fromInvoice) ? 1 : 0;
                                                        tbody.appendChild(tr);
                                                        billSplitCalc();
                                                    }

                                                    function billSplitRemoveRow(btn) {
                                                        btn.closest('tr').remove();
                                                        const tbody = document.querySelector('#billSplitTable tbody');
                                                        if (tbody && !tbody.querySelector('tr.bill-split-row')) {
                                                            tbody.innerHTML = '<tr class="bill-split-empty"><td colspan="2" class="text-center text-muted py-3">ยังไม่มีรายการ — กด "เลือกรายการแบ่งจ่ายจากใบแจ้งหนี้" หรือ "เพิ่มรายการ"</td></tr>';
                                                        }
                                                        billSplitCalc();
                                                    }

                                                    // total   = ยอดเงินที่รับจริง (รายการ − ส่วนลดทุกแถว)
                                                    // settled = ยอดที่ตัดยอดค้าง (รายการ − ส่วนลดจากใบแจ้งหนี้) — ส่วนลดที่เพิ่มเองไม่นับเป็นยอดค้าง
                                                    function billSplitCalc() {
                                                        let total = 0, settled = 0;
                                                        document.querySelectorAll('#billSplitTable tbody tr.bill-split-row').forEach(tr => {
                                                            const price = parseFloat(tr.querySelector('.bill-split-price').value) || 0;
                                                            const disc = tr.querySelector('[name="payment_list[discount][]"]').value == 1;
                                                            const fromInvoice = tr.querySelector('[name="payment_list[from_invoice][]"]').value == 1;
                                                            total += disc ? -price : price;
                                                            if (!disc) settled += price;
                                                            else if (fromInvoice) settled -= price;
                                                        });
                                                        $('#billSplitTotal, #totalsplit .total-price_2').text(billSplitFmt(total));
                                                        if (typeof updateOutstandingAfterPay === 'function') updateOutstandingAfterPay(settled);
                                                        return { total, settled };
                                                    }
                                                    // ชื่อเดิม — ยังมีที่เรียกอยู่ในไฟล์นี้
                                                    function calculate_2Price() { billSplitCalc(); }

                                                    // popup ติ๊กเลือกรายการจากใบแจ้งหนี้ → กด "เพิ่มรายการ" แล้วเติมลงตาราง (แก้ยอดต่อได้)
                                                    function billSplitPickFromInvoice() {
                                                        const items = window.billSplitItems || [];
                                                        if (!items.length) {
                                                            Swal.fire('ไม่มีรายการในใบแจ้งหนี้', '', 'info');
                                                            return;
                                                        }
                                                        let rows = '';
                                                        items.forEach((it, i) => {
                                                            const amount = billSplitFmt(it.discount == 1 ? -it.price : it.price);
                                                            const cls = it.discount == 1 ? 'text-danger fw-bold' : '';
                                                            rows += `
                                                                <tr>
                                                                    <td class="text-center" style="width:40px;">
                                                                        <input type="checkbox" class="form-check-input bill-split-pick" id="billSplitPick${i}" value="${i}">
                                                                    </td>
                                                                    <td class="text-start ${cls}"><label for="billSplitPick${i}" style="cursor:pointer;">${billSplitEscape(it.title)}</label></td>
                                                                    <td class="text-end ${cls}" style="white-space:nowrap;">${amount}</td>
                                                                </tr>`;
                                                        });
                                                        Swal.fire({
                                                            title: 'เลือกรายการแบ่งจ่ายจากใบแจ้งหนี้',
                                                            width: 700,
                                                            html: `
                                                                <div class="text-start mb-2">
                                                                    <label style="cursor:pointer;"><input type="checkbox" class="form-check-input me-1" id="billSplitPickAll"> เลือกทั้งหมด</label>
                                                                </div>
                                                                <div style="max-height:50vh;overflow:auto;">
                                                                    <table class="table table-bordered bill-split-pick-table mb-0">
                                                                        <thead><tr><th></th><th class="text-start">รายการ</th><th class="text-end">จำนวนเงิน (บาท)</th></tr></thead>
                                                                        <tbody>${rows}</tbody>
                                                                    </table>
                                                                </div>
                                                                <div class="text-start text-muted mt-2" style="font-size:13px;">* เพิ่มแล้วสามารถแก้ไขจำนวนเงินในตารางเพื่อแบ่งจ่ายบางส่วนได้</div>`,
                                                            showCancelButton: true,
                                                            confirmButtonText: '<i class="ti ti-plus"></i> เพิ่มรายการ',
                                                            cancelButtonText: 'ยกเลิก',
                                                            didOpen: (popup) => {
                                                                const all = popup.querySelector('#billSplitPickAll');
                                                                const picks = popup.querySelectorAll('.bill-split-pick');
                                                                all.addEventListener('change', () => picks.forEach(cb => cb.checked = all.checked));
                                                                picks.forEach(cb => cb.addEventListener('change', () => {
                                                                    all.checked = [...picks].every(p => p.checked);
                                                                }));
                                                            },
                                                            preConfirm: () => {
                                                                const picked = [...Swal.getPopup().querySelectorAll('.bill-split-pick:checked')].map(cb => parseInt(cb.value, 10));
                                                                if (!picked.length) {
                                                                    Swal.showValidationMessage('กรุณาติ๊กเลือกอย่างน้อย 1 รายการ');
                                                                    return false;
                                                                }
                                                                return picked;
                                                            }
                                                        }).then(result => {
                                                            if (!result.isConfirmed) return;
                                                            result.value.forEach(i => {
                                                                const it = items[i];
                                                                if (it) billSplitAddRow(it.title, it.price, it.discount == 1 ? 1 : 0, it.rent_item_id, 1);
                                                            });
                                                        });
                                                    }

                                                    // ตรวจรายการแบ่งจ่ายก่อนยืนยัน (เงื่อนไขเดียวกับแท็บย้ายออก) — เรียกจาก submit ของ #payment_bill
                                                    function billSplitValidate() {
                                                        if (!billSplitIsOn()) return true;
                                                        if (!document.querySelector('#billSplitTable tbody tr.bill-split-row')) {
                                                            Swal.fire('กรุณาเพิ่มรายการแบ่งจ่าย', 'เลือกรายการจากใบแจ้งหนี้ หรือกด "เพิ่มรายการ"', 'warning');
                                                            return false;
                                                        }
                                                        const { total, settled } = billSplitCalc();
                                                        if (total < 0) {
                                                            Swal.fire('ยอดชำระติดลบ', 'ส่วนลดมากกว่ารายการที่ชำระ', 'warning');
                                                            return false;
                                                        }
                                                        if (settled <= 0) {
                                                            Swal.fire('ยอดแบ่งจ่ายต้องมากกว่า 0', '', 'warning');
                                                            return false;
                                                        }
                                                        if (settled - window.billSplitBalance > 0.009) {
                                                            Swal.fire('ยอดแบ่งจ่ายเกินยอดค้างชำระ',
                                                                'ยอดค้างชำระ ' + billSplitFmt(window.billSplitBalance) + ' บาท', 'warning');
                                                            return false;
                                                        }
                                                        // มีแถว "ค่าปรับ" → ส่ง fine_paid_at ให้ payment_bill บันทึกวันที่ชำระค่าปรับ
                                                        const hasFine = [...document.querySelectorAll('#billSplitTable tr.bill-split-row [name="payment_list[title][]"]')]
                                                            .some(inp => inp.value.indexOf('ค่าปรับ') !== -1);
                                                        $('#billSplitFineFlag').prop('disabled', !hasFine);
                                                        return true;
                                                    }
                                                </script>
                                            </div>

                                            {{-- หมายเหตุ — ใช้ได้ทั้งจ่ายเต็มจำนวน/แบ่งจ่าย (อยู่นอก #divsplit จึงไม่ถูก disable) --}}
                                            <div class="col-sm-11 mb-3">
                                                <label>หมายเหตุ</label>
                                                <input name="remark" type="text" class="form-control" placeholder="หมายเหตุ" />
                                            </div>

                                    {{-- <b>ยอดชำระเงินทั้งหมด&nbsp; <span class="total-price">{{ number_format($invoice->room_for_rent->room->rent + $invoice->water_amount+$invoice->electricity_amount) }}</span> &nbsp;บาท</b> --}}
                                </div>
                                        {{-- <div class="row mt-2" id="expenses-split-container">
                                        </div> --}}
                                <script>
                                    // สลับ จ่ายเต็มจำนวน / แบ่งจ่าย — ช่องในกล่องแบ่งจ่ายถูก disabled ตอนจ่ายเต็ม (ไม่ถูกส่ง/ไม่ติด required)
                                    function billToggleFormat() {
                                        const split = $('#checksplit').is(':checked');
                                        $('#divsplit').toggle(split);
                                        $('#divpayfull').toggle(!split);
                                        $('#totalsplit').toggle(split);
                                        $('#totalpayfull').toggle(!split);
                                        $('#divsplit').find(':input').not('#billSplitFineFlag').prop('disabled', !split);
                                        if (!split) $('#billSplitFineFlag').prop('disabled', true);
                                        if (split) billSplitAutoFillRest();
                                        if (split) billSplitCalc(); else updateOutstandingAfterPay(0);
                                    }
                                    // เลือก "แบ่งจ่าย" แล้วตารางยังว่าง → ใส่แถวยอดคงเหลือที่ยังไม่ชำระให้ก่อนเลย (ไม่ต้องกดปุ่ม)
                                    function billSplitAutoFillRest() {
                                        if (document.querySelector('#billSplitTable tbody tr.bill-split-row')) return;
                                        const rest = Math.round((window.billSplitBalance - billSplitCalc().settled) * 100) / 100;
                                        if (rest > 0) billSplitAddRow('ชำระส่วนที่เหลือ ค่าห้อง ' + window.billSplitRoomName, rest, 0);
                                    }
                                    $('#checksplit, #payfull').on('change', billToggleFormat);
                                    if ($('#checksplit').is(':checked')) billSplitAutoFillRest(); // เคยแบ่งจ่ายแล้ว (เปิดมาเป็นแบ่งจ่าย)
                                </script>
                            </div>
                            </div>
                        </div>

                        <div class="mb-3 pb-4" style="border: 1px solid #dbdade;padding: 15px 2px;">
                            <div class="d-flex">
                                <div class="flex-grow-1 ms-3 g-3 row">
                                    <b class="text-black">ช่องทางการชำระเงิน</b> <br>
                                    <div class="col-sm-11">
                                        <input name="payment_channel" class="form-check-input" type="radio" id="defaultRadio1" value="1" checked onclick="togglePaymentFields()">
                                        <label class="form-check-label" for="defaultRadio1"> เงินสด </label>
                                    </div>
                                    
                                    <div id="paymentDetails2">
                                        <div class="col-sm-6 mb-2">
                                            <label for="payment_date">วันที่ชำระเงิน</label>
                                            <input type="text" name="payment_date" class="form-control" placeholder="" id="payment_date" required autocomplete="off" value="{{date('d/m/Y')}}"/>
                                        </div>
                                    </div>
                                    <div class="col-sm-11">
                                        <input name="payment_channel" class="form-check-input" type="radio" id="defaultRadio2" value="2" onclick="togglePaymentFields()"> 
                                        <label class="form-check-label" for="defaultRadio2"> โอนเงิน </label>
                                    </div>
                        
                                    <!-- แสดงเมื่อเลือก โอนเงิน -->
                                    <div id="paymentDetails" style="display:none;">
                                        
                                        <div class="col-sm-6 mb-2">
                                            <label>เลือกบัญชีธนาคาร</label>
                                            {{-- name ต้องเป็น ref_bank_id ให้ตรงกับ BillController::payment_bill (เดิม name="bank" + ไม่ปิด </select> → ไม่เคยบันทึกบัญชีที่โอนเข้า) --}}
                                            <select class="select2 form-select mb-2" name="ref_bank_id" id="ref_bank_id">
                                                {{-- <option value="" disabled="" selected="selected">บัญชีธนาคาร</option> --}}
                                                @foreach ($bank as $r_bank)
                                                    <option value="{{ $r_bank->id }}">{{ $r_bank->bank.' '.$r_bank->bank_account_name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-sm-4 mb-2">
                                            <input type="hidden" name="">
                                        </div>
                                            {{-- <div class="col-sm-3 mb-2">
                                                <label for="transfer_time">เวลาโอนเงิน</label>
                                                <input type="time" name="transfer_time" class="form-control" placeholder="" id="transfer_time" autocomplete="off"/>
                                            </div> --}}
                                            <div class="col-sm-6 mb-2">
                                                <label for="payment_date2">วันที่โอนเงิน</label><span class="text-danger"> *</span>
                                                <input type="text" name="payment_date2" class="form-control" placeholder="" id="payment_date2" autocomplete="off" value="{{date('d/m/Y')}}" required/>
                                            </div>
                                        <div class="col-sm-10 mt-3" id="paymentSlipBox">
                                            <label for="paymentReceipt">แนบหลักฐานการโอน / สลิปบัตรเครดิต<span class="text-danger"> *</span></label>
                                            <input name="evidence_of_money_transfer" type="file" class="form-control mb-2" id="paymentReceipt" accept="image/*">
                                            <div class="preview-container">
                                                <img id="preview1" src="" alt="Preview 1" style="display: none; width:30%">
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="col-sm-11">
                                        <input name="payment_channel" class="form-check-input me-1" type="radio" id="defaultRadio3" value="3" onclick="togglePaymentFields()"> 
                                        <label class="form-check-label" for="defaultRadio3"> บัตรเครดิต </label>
                                    </div>
                                    {{-- เลือกบัตรเครดิต → ช่องแนบสลิปถูกย้ายมาไว้ตรงนี้ --}}
                                    <div id="paymentSlipCredit" style="display:none;"></div>
                                    <div class="col-sm-11">
                                        <input name="payment_channel" class="form-check-input me-1" type="radio" id="defaultRadio4" value="4" onclick="togglePaymentFields()"> 
                                        <label class="form-check-label" for="defaultRadio4"> Agoda </label>
                                    </div>
                                    <div class="col-sm-11">
                                        <input name="payment_channel" class="form-check-input me-1" type="radio" id="defaultRadio5" value="5" onclick="togglePaymentFields()"> 
                                        <label class="form-check-label" for="defaultRadio5"> Expedia </label>
                                    </div>
                                    <div class="col-sm-11">
                                        <input name="payment_channel" class="form-check-input me-1" type="radio" id="defaultRadio6" value="6" onclick="togglePaymentFields()"> 
                                        <label class="form-check-label" for="defaultRadio6"> Airbnb </label>
                                    </div>
                        
                                    <div class="col-sm-11 mt-2">
                                         @if (count($invoice->receipt) == 0)
                                            <b id="totalpayfull">ยอดชำระเงินทั้งหมด&nbsp; <span class="total-price">{{ number_format($invoice->total_amount - $invoice->total_not_discount_amount) }}</span> &nbsp;บาท</b>
                                        @endif
                                            <b id="totalsplit" 
                                                @if (count($invoice->receipt) == 0)
                                                    style="display: none"
                                                @endif
                                            >ยอดชำระเงินทั้งหมด&nbsp; <span class="total-price_2">0</span> &nbsp;บาท</b>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <script>
                            function togglePaymentFields() {
                                const paymentChannel = document.querySelector('input[name="payment_channel"]:checked').value;
                                const paymentDetails = document.getElementById('paymentDetails');
                                const paymentDetails2 = document.getElementById('paymentDetails2');
                                // ช่องแนบสลิปใช้ร่วมกัน: โอนเงิน = อยู่ในกล่องโอนเงิน, บัตรเครดิต = ย้ายไปไว้ใต้ตัวเลือกบัตรเครดิต
                                // บัตรเครดิต(3) / Agoda(4) / Expedia(5) / Airbnb(6) ต้องแนบหลักฐาน → ย้ายกล่องแนบสลิปไปไว้ใต้ตัวเลือกที่เลือก
                                if (paymentChannel == '3' || paymentChannel == '4' || paymentChannel == '5' || paymentChannel == '6') {
                                    $('#paymentSlipCredit').insertAfter($('input[name="payment_channel"]:checked').closest('div')).append($('#paymentSlipBox')).show();
                                } else {
                                    $('#paymentDetails').append($('#paymentSlipBox'));
                                    $('#paymentSlipCredit').hide();
                                }
                                // หากเลือก โอนเงิน (value=2) ให้แสดงฟอร์มเพิ่ม
                                if (paymentChannel == '2') {
                                    paymentDetails.style.display = 'block';
                                    paymentDetails2.style.display = 'none';
                                    $('#ref_bank_id').attr('required', true);
                                    $('#transfer_time').attr('required', true);
                                    $('#payment_date2').attr('required', true);
                                } else {
                                    paymentDetails.style.display = 'none';
                                    paymentDetails2.style.display = 'block';
                                    $('#ref_bank_id').removeAttr('required');
                                    $('#transfer_time').removeAttr('required');
                                    $('#payment_date2').removeAttr('required')
                                }
                            }
                            function handleFileInput(fileInputId, previewId) {
                                const fileInput = document.getElementById(fileInputId);
                                const previewImage = document.getElementById(previewId);

                                fileInput.addEventListener('change', function () {
                                    const file = fileInput.files[0];

                                    if (file) {
                                        const reader = new FileReader();

                                        reader.onload = function (e) {
                                            previewImage.src = e.target.result;
                                            previewImage.style.display = 'block';  // แสดงภาพพรีวิว
                                        };

                                        reader.readAsDataURL(file);
                                    } else {
                                        previewImage.style.display = 'none'; // ซ่อนพรีวิวถ้าไม่ได้เลือกไฟล์
                                    }
                                });
                            }
                        
                            handleFileInput('paymentReceipt', 'preview1');
                            // เรียกใช้ฟังก์ชั่นเริ่มต้นเมื่อเพจโหลด
                            togglePaymentFields();
                        </script>

                        
                        
                        {{-- ปุ่มพิมพ์ใบแจ้งหนี้อยู่ใต้ใบแจ้งหนี้ด้านบนแล้ว --}}
                        <div class="modal-footer d-flex justify-content-end rounded-0">
                            @if (\App\Support\Perm::allowed(\App\Support\Perm::BILL_PAY)) {{-- สิทธิ์ยืนยันการชำระเงิน บิลค่าเช่า (23) --}}
                            <div>
                                <button class="btn btn-info" type="submit">
                                    <span>
                                        <i class="ti-md ti ti-report-money"></i>
                                        <b class="dam">ชำระ</b>
                                    </span>
                                </button>
                            </div>
                            @endif
                        </div>

                </div>
            </div>
        </div>
    </form>               
    </div>
<script>
    
        $('#transfer_date').datepicker({
            format: 'dd/mm/yyyy', // กำหนดรูปแบบของวันที่
            todayBtn: "linked",   // เพิ่มปุ่มวันนี้
            clearBtn: true,       // เพิ่มปุ่มล้างข้อมูล
            autoclose: true       // เมื่อเลือกวันที่แล้วจะปิดปฏิทิน
        })
        $('#transfer_date2').datepicker({
            format: 'dd/mm/yyyy', // กำหนดรูปแบบของวันที่
            todayBtn: "linked",   // เพิ่มปุ่มวันนี้
            clearBtn: true,       // เพิ่มปุ่มล้างข้อมูล
            autoclose: true       // เมื่อเลือกวันที่แล้วจะปิดปฏิทิน
        })

        
        function paymentChannel(i) {
            $('#payment_channel').val(i);
        }

        // ยอดค้างชำระเงินทั้งหมด = ยอดค้างปัจจุบัน − ยอดที่ตัดยอดค้างของรอบนี้ (settled จาก billSplitCalc)
        //   แบ่งจ่าย = ยอดค้าง − settled (ส่วนลดที่เพิ่มเองไม่นับ) / จ่ายเต็ม = แสดงยอดค้างปัจจุบันตรง ๆ
        function updateOutstandingAfterPay(settled) {
            var el = document.getElementById('outstanding_after_pay');
            if (!el) return;
            var base = parseFloat(el.dataset.base) || 0;
            var paid = 0;
            if ($('#checksplit').is(':checked')) {
                paid = (typeof settled === 'number') ? settled : billSplitCalc().settled;
            }
            el.textContent = billSplitFmt(Math.max(base - paid, 0));
        }
        billToggleFormat();
        
        $('#payment_bill').on('submit', function(event) {
            event.preventDefault(); // ป้องกันการส่งฟอร์มปกติ
            if(!this.checkValidity()) {
                // ถ้าฟอร์มไม่ถูกต้อง
                this.reportValidity();
                return console.log('ฟอร์มไม่ถูกต้อง');
            }
            if (!billSplitValidate()) return; // แบ่งจ่าย: ต้องมีรายการ / ยอด > 0 / ไม่เกินยอดค้าง
            // return alert(123);
            Swal.fire({
                title: 'ยืนยันการดำเนินการ?',
                text: 'คุณต้องการ บันทึกการเปลี่ยนแปลง หรือไม่?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'ตกลง',
                cancelButtonText: 'ยกเลิก',
                showDenyButton: false,
                didOpen: () => {
                    // โฟกัสที่ปุ่ม confirm
                    Swal.getConfirmButton().focus();
                }
            }).then((result) => {
                if (result.isConfirmed) {

                    var formData = new FormData($('#payment_bill')[0]);

                    $.ajax({
                        url: '{{ $page_url }}/payment_bill', // เปลี่ยน URL เป็นจุดหมายที่ต้องการ
                        type: 'POST',
                        data: formData,
                        processData: false,
                        contentType: false,
                        success: function(response) {
                            if(response == true){
                                $('#invoice').modal('hide');
                                summary();
                                loadData(page);
                                Swal.fire('บันทึกเรียบร้อยแล้ว', '', 'success');
                            }
                        },
                        error: function (xhr) {
                            if (xhr.responseJSON && xhr.responseJSON.errors) {
                                let messages = '';
                                $.each(xhr.responseJSON.errors, function (key, value) {
                                    messages += value + '<br>';
                                });

                                Swal.fire({
                                    title: 'เกิดข้อผิดพลาด',
                                    html: messages,
                                    icon: 'error',
                                });
                            } else {
                                Swal.fire('เกิดข้อผิดพลาด', '', 'error');
                                console.error('เกิดข้อผิดพลาด:', xhr);
                            }
                        }
                    });
                } else if (result.isDismissed) {
                    // Swal.fire('ยกเลิกการดำเนินการ', '', 'info');
                }
            });
        });
</script>