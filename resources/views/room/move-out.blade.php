{{-- ////////////////////////////////////////////////////////////////////////////////////////////////////////
ย้ายออก ย้ายออก ย้ายออก ย้ายออก ย้ายออก ย้ายออก ย้ายออก ย้ายออก ย้ายออก ย้ายออก ย้ายออก ย้ายออก
//////////////////////////////////////////////////////////////////////////////////////////////////////// --}}

<link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.css" rel="stylesheet">
<!-- ก่อน </body> -->
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>

<link rel="stylesheet" href="assets/vendor/libs/bootstrap-datepicker/bootstrap-datepicker.css" />
<script src="assets/vendor/libs/bootstrap-datepicker/bootstrap-datepicker.js"></script>

<style>
.no-data-box {
    background-color: #f8f9fa; /* สีเทาอ่อน */
    border: 1px dashed #dee2e6; /* ขอบเส้นประ */
    padding: 30px;
    text-align: center;
    color: rgb(40 199 111); /* สีน้ำเงินอ่อน (Bootstrap primary) */
    font-size: 1.1rem;
    border-radius: 6px;
    margin-top: 15px;
}
.modal-dialog {
  position: static !important;
}
</style>
{{-- ค่าจองรายเดือนที่ใบเสร็จถูกยกเลิกแล้วยังไม่ชำระใหม่ → ต้องชำระก่อนย้ายออก --}}
@php $mo_booking_occ = \App\Models\Occupancy::find(optional($room ?? null)->ref_occupancy_id); @endphp
@if ($mo_booking_occ && \App\Http\Controllers\RoomController::unpaidBookingBill($mo_booking_occ->id))
    <div class="alert alert-danger m-2 mb-0" id="move_out_booking_unpaid"><i class="ti ti-alert-triangle me-1"></i>ยังมีค่าจองห้องค้างชำระ (ใบเสร็จค่าจองถูกยกเลิก) — ต้องชำระก่อนจึงจะย้ายออกได้</div>
    @include('room.partials.occupancy-balance-pay', ['occupancy' => $mo_booking_occ, 'obp_types' => [3], 'obp_prefix' => 'mo'])
@endif
                            @php
                                // ห้องที่ยังไม่มีสัญญา (เข้าพักแล้วรอทำสัญญา) จะไม่มี $move_contract → แสดง "-" แทน ไม่ให้หน้าพัง
                                $move_contract_date = optional($move_contract)->contract_date;
                                $move_contract_end = $move_contract_date
                                    ? date('Y-m-d', strtotime('+' . (int) $move_contract->period . ' months', strtotime($move_contract_date)))
                                    : null;
                            @endphp
                            <div class="alert alert-success text-black p-2" role="alert" style="margin-left: -37px;"> รายละเอียดสัญญาเช่า</div>
                                <table class="table table-detail table-bordered">
                                    <thead>
                                        <tr>
                                            <th width="50%" style="vertical-align: middle;font-weight: 500;">วันที่ทำสัญญา : {{ $move_contract_date ? date('d/m/Y', strtotime($move_contract_date)) : '-' }}</th>
                                            <th width="50%" style="vertical-align: middle;font-weight: 500;">วันที่สิ้นสุดสัญญา : {{ $move_contract_end ? date('d/m/Y', strtotime($move_contract_end)) : '-' }}</th>
                                            
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td> สถานะสัญญา </td>
                                            @if (!$move_contract_end)
                                                <td class="text-muted">ยังไม่มีสัญญา</td>
                                            @elseif (now()->lt($move_contract_end))
                                                <td class="text-danger">ยังไม่หมดสัญญา</td>
                                            @else
                                                <span class="text-success">หมดสัญญาแล้ว</span>
                                            @endif
                                        </tr>
                                    </tbody>
                                </table>
                                <div class="row">
                                    
                                    <ul class="nav nav-pills nav-fill p-4" role="tablist">
                                        <li class="nav-item pe-4">
                                            <button type="button" class="nav-link btn-warning active" id="move-out-tab" role="tab"
                                                data-bs-toggle="tab" data-bs-target="#navs-pills-top-home"
                                                aria-controls="navs-pills-top-home"
                                                aria-selected="true"
                                                onclick="showMoveOut()"
                                                >
                                                <i class="ti ti-door-exit me-1"></i>ผู้เช่าย้ายออก
                                            </button>
                                        </li>
                                        @if (\App\Support\Perm::allowed(\App\Support\Perm::BAD_DEBT_MOVE_OUT)) {{-- สิทธิ์ย้ายออกกรณีผู้เช่าหนี (43) --}}
                                        <li class="nav-item">
                                            <button type="button" class="nav-link btn-label-danger" id="bad-debt-bill" role="tab"
                                                data-bs-toggle="tab"
                                                data-bs-target="#navs-pills-top-profile"
                                                aria-controls="navs-pills-top-profile"
                                                aria-selected="false"
                                                onclick="showEscapes()"
                                                >
                                                <i class="ti ti-run me-1"></i>ผู้เช่าหนี
                                            </button>
                                        </li>
                                        @endif
                                    </ul>
<script>
    function showMoveOut(){
        // alert(456);
        $('#bad-debt-bill').removeClass('active btn-danger btn-warning');
        $('#bad-debt-bill').addClass('btn-label-danger');
        $('#move-out-tab').removeClass('btn-label-warning');
        $('#move-out-tab').addClass('active btn-warning');

        $('#move_out_type').val(1);
        $('.showMoveOut').show();
        $('.label-move-out').css('background-color', '#54BAB9');
        $('#moveOutReceipt').show();
        $('#badDebtBill').hide();
        get_move_out_detail_receipt();
        $('#payment-receipt').show();
        $('#print-bad-debt-btn').attr('style', 'display: none !important;');
        $('#print-move-out-btn').show();
        $('.move-out-summary').show();
        $('.bad-debt-summary').hide();
        
        
    }
    function showEscapes(){
        
        $('#move-out-tab').removeClass('active btn-danger btn-warning');
        $('#move-out-tab').addClass('btn-label-warning');
        $('#bad-debt-bill').removeClass('btn-label-danger');
        $('#bad-debt-bill').addClass('active btn-danger');

        $('#move_out_type').val(2);
        $('.showMoveOut').hide();
        $('.label-move-out').css('background-color', '#d34c4d');
        $('#badDebtBill').show();
        $('#moveOutReceipt').hide();
        get_move_out_detail_bad_debt_bill();
        $('#payment-receipt').hide();
        $('#print-bad-debt-btn').show();
        $('#print-move-out-btn').attr('style', 'display: none !important;');
        $('.move-out-summary').hide();
        $('.bad-debt-summary').show();
    }
</script>
                                    <div class="tab-content p-0">
                                        <div class="tab-pane fade show active" id="navs-pills-top-home"
                                            role="tabpanel">
                                        </div>
                                        <div class="tab-pane fade" id="navs-pills-top-profile" role="tabpanel">
                                        </div>
                                    </div>
                                </div>

                                {{-- /////////////////////////////// --}}
                                
                                <label class="mb-0 text-black" style="font-weight: 500;font-size: large;margin-left: -37px;" for="">
                                    <span class="badge badge-center rounded-pill me-1 label-move-out" style="background-color: #54BAB9 !important;">1</span>
                                    รายการบิล
                                </label>
                                @if (@$move_invoice_7)
                                <input type="hidden" id="check-rent-bell" value="1">
                                <table class="table table-detail table-bordered mt-4">
                                    <thead>
                                        <tr>
                                            <th style="vertical-align: middle;font-weight: 500;">รายการ</th>
                                            <th class="text-end" style="vertical-align: middle;font-weight: 500;">
                                                จำนวนเงิน (บาท)
                                            </th>
                                            <th class="showMoveOut">
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td>
                                                บิลค่าเช่าห้องเดือน {{ $move_invoice_7->month.'/'.$move_invoice_7->year }}
                                                    @include('partials.overdue-badge', ['class' => 'mx-2'])
                                            </td>
                                            <td class="text-end">
                                                <input class="" type="hidden" value="{{ 0-$move_invoice_7->balance_amount }}">
                                                <span>
                                                    {{-- {{ @$move_invoice_7->receipts->sum(fn($r) => $r->total_amount) }} --}}
                                                    {{-- @if ($move_invoice_7 && $move_invoice_7->receipts)
                                                        {{ $move_invoice_7->receipts->sum(fn($r) => $r->total_amount) }} บาท
                                                    @else --}}
                                                        {{ number_format($move_invoice_7->balance_amount) }}
                                                    {{-- @endif --}}
                                                </span>
                                            </td>
                                            <td class="showMoveOut">
                                                <div class="dropdown">
                                                  <button class="btn btn-main dropdown-toggle" type="button" id="paymentDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                                                    ยืนยันการชำระเงิน
                                                  </button>
                                                  <ul class="dropdown-menu" aria-labelledby="paymentDropdown">
                                                    <li><a class="dropdown-item" href="javascript:void(0)" onclick="pay(1)">ชำระเงิน</a></li>
                                                    <li><a class="dropdown-item" href="javascript:void(0)" onclick="pay(2)">หักจากเงินประกัน</a></li>
                                                  </ul>
                                                </div>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                                <script>
                                    function pay(id){
                                        $('#pay_or').css('border', '1px solid rgb(219, 218, 222)');
                                        if(id == 1){
                                            $('#pay1').show();
                                            $('#payment_rent_bill').hide();
                                        }else{
                                            $('#pay1').hide();
                                            $('#payment_rent_bill').show();
                                        }
                                    }
                                  </script>
                                  <div id="pay_or" class="showMoveOut" style="padding: 15px 2px;">
                                    
                                    <form id="payment_bill" enctype="multipart/form-data">
                                        @csrf
                                        
                                        <input name="ref_room_for_rent_id" type="hidden" value="{{ $room_for_rent->id }}">
                                        <input name="ref_room_id" type="hidden" value="{{ $move_contract->ref_room_id }}">
                                        <input name="ref_rent_bill_id" type="hidden" value="{{ $move_invoice_7->id }}">
                                        <input name="ref_contract_id" type="hidden" value="{{ $move_contract->id }}">
                                        <input name="ref_renter_id" type="hidden" value="{{ $move_contract->ref_renter_id }}">
                                        <input name="ref_type_id" type="hidden" value="1">
                                        <input name="amount" class="total-price" type="hidden">
                                        <input name="paid_on_checkout" type="hidden" value="1" >

                                        <input type="hidden" name="id" value="{{$move_invoice_7->id}}">
                                        <div id="pay1" style="display: none;">
                                            <div class="mb-3" style="padding: 15px 2px;">
                                                <div class="d-flex">
                                                    <div class="flex-grow-1 ms-3 g-3 row">
                                                        @php
                                                            // ===== แบ่งจ่ายบิลค่าเช่าค้างชำระตอนย้ายออก =====
                                                            // รายการในใบแจ้งหนี้ → ให้ popup "เลือกรายการแบ่งจ่ายจากใบแจ้งหนี้" ติ๊กเลือกมาใส่ตาราง
                                                            $mo_split_items = $move_invoice_7->payment_list->values()->map(function ($it) use ($move_invoice_7) {
                                                                $title = $it->title;
                                                                if (strpos($it->title, 'Water rate') !== false && strpos($it->title, 'ยูนิต') === false) {
                                                                    $prev = (int) ($move_invoice_7->previous_water_unit ?? 0);
                                                                    $title = $it->title.number_format($it->unit).' - '.$prev.' = '.($it->unit - $prev).' ยูนิต)';
                                                                }
                                                                return [
                                                                    'title' => $title,
                                                                    'price' => (float) $it->price,
                                                                    'discount' => (int) $it->discount,
                                                                    'rent_item_id' => $it->ref_room_rent_item_id,
                                                                ];
                                                            });
                                                            // เคยแบ่งจ่ายไปแล้ว → จ่ายเต็มจำนวนไม่ได้ (จะคัดลอกรายการบิลทั้งใบซ้ำ) บังคับแบ่งจ่าย
                                                            $mo_paid_receipts = $move_invoice_7->receipt;
                                                            $mo_has_paid = $mo_paid_receipts->count() > 0;
                                                            $mo_paid_total = $mo_paid_receipts->sum(fn ($r) => $r->settled_amount); // ยอดที่ตัดยอดค้างแล้ว (ไม่นับส่วนลด)
                                                        @endphp
                                                        <b class="text-black">รูปแบบการชำระเงิน</b> <br>
                                                                <div class="col-sm-11">
                                                                    <input name="payment_format" class="form-check-input" type="radio" id="moveBillPayFull" value="1"
                                                                    @if ($mo_has_paid) disabled @else checked @endif
                                                                    onchange="moveBillToggleFormat()">
                                                                    <label class="form-check-label" for="moveBillPayFull"> จ่ายเต็มจำนวน </label>
                                                                </div>
                                                                <div class="col-sm-11">
                                                                    <input name="payment_format" class="form-check-input" type="radio" id="moveBillCheckSplit" value="2"
                                                                    @if ($mo_has_paid) checked @endif
                                                                    onchange="moveBillToggleFormat()">
                                                                    <label class="form-check-label" for="moveBillCheckSplit"> แบ่งจ่าย </label>
                                                                </div>

                                                                <div class="col-sm-11">
                                                                    <div class="mb-3" style="border: 1px solid #dbdade;padding: 15px 2px;">
                                                                        <div class="d-flex">
                                                                            <div class="flex-grow-1 ms-3">
                                                                            @include('partials.bill-head', ['doc' => $move_invoice_7])
                                                                            </div>
                                                                        </div>
                                                                    </div>

                                                                    {{-- จ่ายเต็มจำนวน → แสดงรายการในใบแจ้งหนี้ (อ่านอย่างเดียว) --}}
                                                                    <div id="moveBillDivFull" @if ($mo_has_paid) style="display: none;" @endif>
                                                                    <table class="table table-detail table-bordered" id="discount-table2" >
                                                                        <thead>
                                                                            <tr>
                                                                                <th>รายการ</th>
                                                                                <th width="35%" class="text-end">จำนวนเงิน (บาท)</th>
                                                                            </tr>
                                                                        </thead>
                                                                        <tbody>
                                                                        @foreach ($mo_split_items as $mo_item)
                                                                            <tr>
                                                                                <td class="{{ $mo_item['discount'] == 1 ? 'text-danger fw-bold' : '' }}">{{ $mo_item['title'] }}</td>
                                                                                <td class="text-end {{ $mo_item['discount'] == 1 ? 'text-danger fw-bold' : '' }}">
                                                                                    {{ number_format($mo_item['discount'] == 1 ? 0 - $mo_item['price'] : $mo_item['price']) }}
                                                                                </td>
                                                                            </tr>
                                                                        @endforeach
                                                                        </tbody>
                                                                        <tfoot>
                                                                            <tr>
                                                                                <th>รวม</th>
                                                                                <th class="text-end mb-0 fw-bold">
                                                                                    {{ number_format($move_invoice_7->total_amount) }}
                                                                                </th>
                                                                            </tr>
                                                                        </tfoot>
                                                                    </table>
                                                                    </div>

                                                                    {{-- แบ่งจ่าย → กรอกรายการ/ยอดเอง หรือเลือกรายการจากใบแจ้งหนี้ --}}
                                                                    <div id="moveBillDivSplit" @if (!$mo_has_paid) style="display: none;" @endif>
                                                                        @if ($mo_has_paid)
                                                                            <div class="alert alert-warning py-2 mb-2">
                                                                                แบ่งจ่ายไปแล้ว {{ $mo_paid_receipts->count() }} ครั้ง ตัดยอดค้างแล้ว {{ number_format($mo_paid_total, 2) }} บาท
                                                                                (ยอดบิล {{ number_format($move_invoice_7->total_amount, 2) }} บาท)
                                                                            </div>
                                                                        @endif
                                                                        <table class="table table-detail table-bordered" id="moveSplitTable">
                                                                            <thead>
                                                                                <tr>
                                                                                    <th>รายการ</th>
                                                                                    <th width="40%" class="text-end">จำนวนเงิน (บาท)</th>
                                                                                </tr>
                                                                            </thead>
                                                                            <tbody>
                                                                                <tr class="mo-split-empty">
                                                                                    <td colspan="2" class="text-center text-muted py-3">
                                                                                        ยังไม่มีรายการ — กด "เลือกรายการแบ่งจ่ายจากใบแจ้งหนี้" หรือ "เพิ่มรายการ"
                                                                                    </td>
                                                                                </tr>
                                                                            </tbody>
                                                                            <tfoot>
                                                                                <tr>
                                                                                    <th>รวม</th>
                                                                                    <th class="text-end mb-0 fw-bold" id="moveSplitTotal">0</th>
                                                                                </tr>
                                                                            </tfoot>
                                                                        </table>
                                                                        <div class="text-end">
                                                                            <button type="button" class="btn btn-sm btn-label-success waves-effect me-2 mt-2" onclick="moveSplitFillRest()">
                                                                                <i class="ti ti-coin me-2"></i>ยอดคงเหลือที่ยังไม่ชำระ
                                                                            </button>
                                                                            <button type="button" class="btn btn-sm btn-label-primary waves-effect me-2 mt-2" onclick="moveSplitPickFromInvoice()">
                                                                                <i class="ti ti-list-check me-2"></i>เลือกรายการแบ่งจ่ายจากใบแจ้งหนี้
                                                                            </button>
                                                                            <button type="button" class="btn btn-sm btn-label-warning waves-effect me-2 mt-2" onclick="moveSplitAddRow('', '', 0)">
                                                                                <i class="ti ti-plus me-2"></i>เพิ่มรายการ
                                                                            </button>
                                                                            <button type="button" class="btn btn-sm btn-label-danger waves-effect mt-2" onclick="moveSplitAddRow('ส่วนลด', '', 1)">
                                                                                <i class="ti ti-minus me-2"></i>เพิ่มส่วนลด
                                                                            </button>
                                                                        </div>
                                                                    </div>

                                                                    <div class="col-sm-12 mt-3 mb-3">
                                                                        <label>หมายเหตุ</label>
                                                                        <input name="remark" type="text" class="form-control" placeholder="หมายเหตุ" />
                                                                    </div>
                                                                </div>
                                                        <style>
                                                            #moveSplitTable tr.mo-split-discount { background-color: #ffe0e0; }
                                                            .mo-split-pick-table td, .mo-split-pick-table th { padding: 6px 8px; font-size: 14px; }
                                                        </style>
                                                        <script>
                                                            window.moveSplitItems = @json($mo_split_items);
                                                            window.moveSplitBalance = {{ (float) $move_invoice_7->balance_amount }};
                                                            window.moveSplitRoomName = @json(optional(optional($move_invoice_7->room_for_rent)->room)->name ?? '');

                                                            // ปุ่ม "ยอดคงเหลือที่ยังไม่ชำระ" → เพิ่มแถวยอดค้างที่เหลือ (ยอดค้าง − ยอดที่ตัดค้างจากแถวในตารางตอนนี้)
                                                            function moveSplitFillRest() {
                                                                const rest = Math.round((window.moveSplitBalance - moveSplitCalc().settled) * 100) / 100;
                                                                if (rest <= 0) {
                                                                    Swal.fire('ไม่มียอดคงเหลือ', 'รายการในตารางครบยอดค้างชำระแล้ว', 'info');
                                                                    return;
                                                                }
                                                                moveSplitAddRow('ชำระส่วนที่เหลือ ค่าห้อง ' + window.moveSplitRoomName, rest, 0);
                                                            }

                                                            function moveSplitEscape(s) {
                                                                return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
                                                            }

                                                            // เพิ่มแถวในตารางแบ่งจ่าย (ค่าใส่ผ่าน .value ไม่ต่อ string → ชื่อรายการที่มี " หรือ < ไม่พัง)
                                                            // fromInvoice = 1 → ส่วนลดที่เลือกมาจากใบแจ้งหนี้ (หักออกจากยอดตัดค้าง); ส่วนลดที่เพิ่มเองไม่หัก
                                                            function moveSplitAddRow(title, price, isDiscount, rentItemId, fromInvoice) {
                                                                const tbody = document.querySelector('#moveSplitTable tbody');
                                                                if (!tbody) return;
                                                                tbody.querySelectorAll('tr.mo-split-empty').forEach(tr => tr.remove());

                                                                const tr = document.createElement('tr');
                                                                tr.className = 'mo-split-row' + (isDiscount ? ' mo-split-discount' : '');
                                                                tr.innerHTML = `
                                                                    <td>
                                                                        <input name="payment_list[title][]" type="text" class="form-control" placeholder="หัวข้อรายการ" required>
                                                                    </td>
                                                                    <td class="text-end">
                                                                        <div class="d-flex align-items-center gap-2">
                                                                            <input name="payment_list[price][]" type="number" step="0.01" min="0" class="form-control mo-split-price" placeholder="จำนวนเงิน" required oninput="moveSplitCalc()" autocomplete="off">
                                                                            <input type="hidden" name="payment_list[discount][]">
                                                                            <input type="hidden" name="payment_list[ref_room_rent_item_id][]">
                                                                            <input type="hidden" name="payment_list[from_invoice][]">
                                                                            <button type="button" class="btn btn-danger btn-sm" onclick="moveSplitRemoveRow(this)">ลบ</button>
                                                                        </div>
                                                                    </td>`;
                                                                tr.querySelector('[name="payment_list[title][]"]').value = title ?? '';
                                                                tr.querySelector('[name="payment_list[price][]"]').value = (price === '' || price == null) ? '' : price;
                                                                tr.querySelector('[name="payment_list[discount][]"]').value = isDiscount ? 1 : 0;
                                                                tr.querySelector('[name="payment_list[ref_room_rent_item_id][]"]').value = rentItemId ?? '';
                                                                tr.querySelector('[name="payment_list[from_invoice][]"]').value = (isDiscount && fromInvoice) ? 1 : 0;
                                                                tbody.appendChild(tr);
                                                                moveSplitCalc();
                                                            }

                                                            function moveSplitRemoveRow(btn) {
                                                                btn.closest('tr').remove();
                                                                const tbody = document.querySelector('#moveSplitTable tbody');
                                                                if (tbody && !tbody.querySelector('tr.mo-split-row')) {
                                                                    tbody.innerHTML = '<tr class="mo-split-empty"><td colspan="2" class="text-center text-muted py-3">ยังไม่มีรายการ — กด "เลือกรายการแบ่งจ่ายจากใบแจ้งหนี้" หรือ "เพิ่มรายการ"</td></tr>';
                                                                }
                                                                moveSplitCalc();
                                                            }

                                                            // total   = ยอดเงินที่รับจริง (รายการ − ส่วนลดทุกแถว)
                                                            // settled = ยอดที่ตัดยอดค้าง (รายการ − ส่วนลดจากใบแจ้งหนี้) — ส่วนลดที่เพิ่มเองไม่นับเป็นยอดค้าง
                                                            function moveSplitCalc() {
                                                                let total = 0, settled = 0;
                                                                document.querySelectorAll('#moveSplitTable tbody tr.mo-split-row').forEach(tr => {
                                                                    const price = parseFloat(tr.querySelector('.mo-split-price').value) || 0;
                                                                    const disc = tr.querySelector('[name="payment_list[discount][]"]').value == 1;
                                                                    const fromInvoice = tr.querySelector('[name="payment_list[from_invoice][]"]').value == 1;
                                                                    total += disc ? -price : price;
                                                                    if (!disc) settled += price;
                                                                    else if (fromInvoice) settled -= price;
                                                                });
                                                                const fmt = n => n.toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 2 });
                                                                $('#moveSplitTotal, #moveBillTotalSplitValue').text(fmt(total));
                                                                return { total, settled };
                                                            }

                                                            // popup ติ๊กเลือกรายการจากใบแจ้งหนี้ → กด "เพิ่มรายการ" แล้วเติมลงตาราง (แก้ยอดต่อได้)
                                                            function moveSplitPickFromInvoice() {
                                                                const items = window.moveSplitItems || [];
                                                                if (!items.length) {
                                                                    Swal.fire('ไม่มีรายการในใบแจ้งหนี้', '', 'info');
                                                                    return;
                                                                }
                                                                let rows = '';
                                                                items.forEach((it, i) => {
                                                                    const amount = (it.discount == 1 ? -it.price : it.price)
                                                                        .toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 2 });
                                                                    const cls = it.discount == 1 ? 'text-danger fw-bold' : '';
                                                                    rows += `
                                                                        <tr>
                                                                            <td class="text-center" style="width:40px;">
                                                                                <input type="checkbox" class="form-check-input mo-split-pick" id="moSplitPick${i}" value="${i}">
                                                                            </td>
                                                                            <td class="text-start ${cls}"><label for="moSplitPick${i}" style="cursor:pointer;">${moveSplitEscape(it.title)}</label></td>
                                                                            <td class="text-end ${cls}" style="white-space:nowrap;">${amount}</td>
                                                                        </tr>`;
                                                                });
                                                                Swal.fire({
                                                                    title: 'เลือกรายการแบ่งจ่ายจากใบแจ้งหนี้',
                                                                    width: 700,
                                                                    html: `
                                                                        <div class="text-start mb-2">
                                                                            <label style="cursor:pointer;"><input type="checkbox" class="form-check-input me-1" id="moSplitPickAll"> เลือกทั้งหมด</label>
                                                                        </div>
                                                                        <div style="max-height:50vh;overflow:auto;">
                                                                            <table class="table table-bordered mo-split-pick-table mb-0">
                                                                                <thead><tr><th></th><th class="text-start">รายการ</th><th class="text-end">จำนวนเงิน (บาท)</th></tr></thead>
                                                                                <tbody>${rows}</tbody>
                                                                            </table>
                                                                        </div>
                                                                        <div class="text-start text-muted mt-2" style="font-size:13px;">* เพิ่มแล้วสามารถแก้ไขจำนวนเงินในตารางเพื่อแบ่งจ่ายบางส่วนได้</div>`,
                                                                    showCancelButton: true,
                                                                    confirmButtonText: '<i class="ti ti-plus"></i> เพิ่มรายการ',
                                                                    cancelButtonText: 'ยกเลิก',
                                                                    didOpen: (popup) => {
                                                                        const all = popup.querySelector('#moSplitPickAll');
                                                                        const picks = popup.querySelectorAll('.mo-split-pick');
                                                                        all.addEventListener('change', () => picks.forEach(cb => cb.checked = all.checked));
                                                                        picks.forEach(cb => cb.addEventListener('change', () => {
                                                                            all.checked = [...picks].every(p => p.checked);
                                                                        }));
                                                                    },
                                                                    preConfirm: () => {
                                                                        const picked = [...Swal.getPopup().querySelectorAll('.mo-split-pick:checked')].map(cb => parseInt(cb.value, 10));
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
                                                                        if (it) moveSplitAddRow(it.title, it.price, it.discount == 1 ? 1 : 0, it.rent_item_id, 1);
                                                                    });
                                                                });
                                                            }

                                                            // สลับ จ่ายเต็มจำนวน / แบ่งจ่าย
                                                            // ช่องในตารางแบ่งจ่ายถูก disabled ตอนจ่ายเต็ม → ไม่ถูกส่ง/ไม่ติด required
                                                            function moveBillToggleFormat() {
                                                                const split = $('#moveBillCheckSplit').is(':checked');
                                                                $('#moveBillDivSplit').toggle(split);
                                                                $('#moveBillDivFull').toggle(!split);
                                                                $('#moveBillTotalSplit').toggle(split);
                                                                $('#moveBillTotalFull').toggle(!split);
                                                                $('#moveSplitTable').find('input').prop('disabled', !split);
                                                                // เลือก "แบ่งจ่าย" แล้วตารางยังว่าง → ใส่แถวยอดคงเหลือที่ยังไม่ชำระให้ก่อนเลย (ไม่ต้องกดปุ่ม)
                                                                if (split && !document.querySelector('#moveSplitTable tbody tr.mo-split-row')) {
                                                                    const rest = Math.round((window.moveSplitBalance - moveSplitCalc().settled) * 100) / 100;
                                                                    if (rest > 0) moveSplitAddRow('ชำระส่วนที่เหลือ ค่าห้อง ' + window.moveSplitRoomName, rest, 0);
                                                                }
                                                                moveSplitCalc();
                                                            }

                                                            // เรียกจาก submit ของ #payment_bill: ตรวจรายการแบ่งจ่ายก่อนยืนยัน
                                                            function moveSplitValidate() {
                                                                if (!$('#moveBillCheckSplit').is(':checked')) return true;
                                                                if (!document.querySelector('#moveSplitTable tbody tr.mo-split-row')) {
                                                                    Swal.fire('กรุณาเพิ่มรายการแบ่งจ่าย', 'เลือกรายการจากใบแจ้งหนี้ หรือกด "เพิ่มรายการ"', 'warning');
                                                                    return false;
                                                                }
                                                                const { total, settled } = moveSplitCalc();
                                                                if (total < 0) {
                                                                    Swal.fire('ยอดชำระติดลบ', 'ส่วนลดมากกว่ารายการที่ชำระ', 'warning');
                                                                    return false;
                                                                }
                                                                if (settled <= 0) {
                                                                    Swal.fire('ยอดแบ่งจ่ายต้องมากกว่า 0', '', 'warning');
                                                                    return false;
                                                                }
                                                                if (settled - window.moveSplitBalance > 0.009) {
                                                                    Swal.fire('ยอดแบ่งจ่ายเกินยอดค้างชำระ',
                                                                        'ยอดค้างชำระ ' + window.moveSplitBalance.toLocaleString() + ' บาท', 'warning');
                                                                    return false;
                                                                }
                                                                return true;
                                                            }

                                                        </script>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="mb-3 pb-4" style="padding: 15px 2px;">
                                                <div class="d-flex">
                                                    <div class="flex-grow-1 ms-3 g-3 row">
                                                        <b class="text-black">ช่องทางการชำระเงิน</b> <br>
                                                        <div class="col-sm-11">
                                                            <input name="payment_channel" class="form-check-input" type="radio" id="moveBillDefaultRadio1" value="1" data-payment="1" checked onclick="togglePaymentFields()">
                                                            <label class="form-check-label" for="moveBillDefaultRadio1"> เงินสด </label>
                                                        </div>
                                                        
                                                        <div id="paymentDetails2">
                                                            <div class="col-sm-6 mb-2">
                                                                <label for="payment_date">วันที่ชำระเงิน</label>
                                                                <input type="text" name="payment_date" class="form-control datepicker" placeholder="" id="payment_date" required autocomplete="off" value="{{date('d/m/Y')}}"/>
                                                            </div>
                                                        </div>
                                                        <div class="col-sm-11">
                                                            <input name="payment_channel" class="form-check-input" type="radio" id="moveBillDefaultRadio2" value="2" data-payment="2" onclick="togglePaymentFields()"> 
                                                            <label class="form-check-label" for="moveBillDefaultRadio2"> โอนเงิน </label>
                                                        </div>
                                            
                                                        <!-- แสดงเมื่อเลือก โอนเงิน -->
                                                        <div id="paymentDetails" style="display:none;">
                                                            
                                                            <div class="col-sm-6 mb-2">
                                                                <label>เลือกบัญชีธนาคาร</label>
                                                                <select class="select2 form-select mb-2" name="bank" id="exampleFormControlSelect1">
                                                                    {{-- <option value="" disabled="" selected="selected">บัญชีธนาคาร</option> --}}
                                                                    @foreach ($move_bank as $move_r_bank)
                                                                        <option value="{{ $move_r_bank->id }}">{{ $move_r_bank->bank.' '.$move_r_bank->bank_account_name }}</option>
                                                                    @endforeach
                                                            </div>
                                                            <div class="col-sm-4 mb-2">
                                                                <input type="hidden" name="">
                                                            </div>
                                                                {{-- <div class="col-sm-3 mb-2">
                                                                    <label for="transfer_time">เวลาโอนเงิน</label><span class="text-danger"> *</span>
                                                                    <input type="time" name="transfer_time" class="form-control" placeholder="" id="transfer_time" autocomplete="off"/>
                                                                </div> --}}
                                                                <div class="col-sm-6 mb-2">
                                                                    <label for="payment_date2">วันที่โอนเงิน</label><span class="text-danger"> *</span>
                                                                    <input type="text" name="payment_date2" class="form-control datepicker" placeholder="" id="payment_date2" autocomplete="off" value="{{date('d/m/Y')}}" required/>
                                                                </div>
                                                            <div class="col-sm-10 mt-3" id="moveBillSlipBox">
                                                                <label for="paymentReceipt">แนบหลักฐานการโอน / สลิปบัตรเครดิต<span class="text-danger"> *</span></label>
                                                                <input name="evidence_of_money_transfer" type="file" class="form-control mb-2" id="paymentReceipt" accept="image/*">
                                                                <div class="preview-container">
                                                                    <img id="preview1" src="" alt="Preview 1" style="display: none; width:30%">
                                                                </div>
                                                            </div>
                                                        </div>
                                            
                                                        <div class="col-sm-11">
                                                            <input name="payment_channel" class="form-check-input me-1" type="radio" id="moveBillDefaultRadio3" value="3" data-payment="3" onclick="togglePaymentFields()">
                                                            <label class="form-check-label" for="moveBillDefaultRadio3"> บัตรเครดิต </label>
                                                        </div>
                                                        {{-- เลือกบัตรเครดิต → ช่องแนบสลิปถูกย้ายมาไว้ตรงนี้ --}}
                                                        <div id="moveBillSlipCredit" style="display:none;"></div>
                                                        <div class="col-sm-11">
                                                            <input name="payment_channel" class="form-check-input me-1" type="radio" id="moveBillDefaultRadio4" value="4" data-payment="4" onclick="togglePaymentFields()">
                                                            <label class="form-check-label" for="moveBillDefaultRadio4"> Agoda </label>
                                                        </div>
                                                        <div class="col-sm-11">
                                                            <input name="payment_channel" class="form-check-input me-1" type="radio" id="moveBillDefaultRadio5" value="5" data-payment="5" onclick="togglePaymentFields()">
                                                            <label class="form-check-label" for="moveBillDefaultRadio5"> Expedia </label>
                                                        </div>
                                                        <div class="col-sm-11">
                                                            <input name="payment_channel" class="form-check-input me-1" type="radio" id="moveBillDefaultRadio6" value="6" data-payment="6" onclick="togglePaymentFields()">
                                                            <label class="form-check-label" for="moveBillDefaultRadio6"> Airbnb </label>
                                                        </div>

                                                        <div class="col-sm-11 mt-2">
                                                            <b id="moveBillTotalFull">ยอดชำระเงินทั้งหมด&nbsp; <span class="total-price">{{ number_format($move_invoice_7->balance_amount) }}</span> &nbsp;บาท</b>
                                                            {{-- ไม่ใช้ class total-price_2 เพราะ calculate_2Price() ของฟอร์มใบเสร็จย้ายออกเขียนทับ --}}
                                                            <b id="moveBillTotalSplit" style="display: none">ยอดชำระเงินทั้งหมด&nbsp; <span id="moveBillTotalSplitValue">0</span> &nbsp;บาท</b>
                                                            <script>moveBillToggleFormat();</script>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <script>
                                                function togglePaymentFields() {
                                                    // const paymentChannel = document.querySelector('input[name="payment_channel"]:checked').value;
                                                    const checked = document.querySelector('[data-payment]:checked');
                                                    const paymentChannel = checked?.dataset.payment;
                                                    const paymentDetails = document.getElementById('paymentDetails');
                                                    const paymentDetails2 = document.getElementById('paymentDetails2');
                                                    // ช่องแนบสลิปใช้ร่วมกัน: โอนเงิน = อยู่ในกล่องโอนเงิน, บัตรเครดิต = ย้ายไปไว้ใต้ตัวเลือกบัตรเครดิต
                                                    // บัตรเครดิต(3) / Agoda(4) / Expedia(5) / Airbnb(6) ต้องแนบหลักฐาน → ย้ายกล่องแนบสลิปไปไว้ใต้ตัวเลือกที่เลือก
                                                    if (paymentChannel == '3' || paymentChannel == '4' || paymentChannel == '5' || paymentChannel == '6') {
                                                        $('#moveBillSlipCredit').insertAfter($(checked).closest('div')).append($('#moveBillSlipBox')).show();
                                                    } else {
                                                        $(paymentDetails).append($('#moveBillSlipBox'));
                                                        $('#moveBillSlipCredit').hide();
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

                                            
                                            
                                            <div class="modal-footer rounded-0 justify-content-center">
                                                {{-- <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">ยกเลิก</button> --}}
                                                <button class="btn btn-info" type="submit">
                                                    <span>
                                                    <i class="ti-md ti ti-report-money"></i>
                                                    <b class="dam">
                                                    ชำระ
                                                    </b>
                                                </span></button>
                                            </div>
                                    </div>
                                </form>
                                <form method="POST" class="p-4 rounded" id="payment_rent_bill" style="display: none;">
                                    @csrf
                                        <input name="ref_room_for_rent_id" type="hidden" value="{{ $room_for_rent->id }}">
                                        <input name="ref_room_id" type="hidden" value="{{ $move_contract->ref_room_id }}">
                                        <input name="ref_rent_bill_id" type="hidden" value="{{ $move_invoice_7->id }}">
                                        <input name="ref_contract_id" type="hidden" value="{{ $move_contract->id }}">
                                        <input name="ref_renter_id" type="hidden" value="{{ $move_contract->ref_renter_id }}">
                                        <input name="ref_type_id" type="hidden" value="1">
                                        <input name="amount" class="total-price" type="hidden">
                                        <input name="payment_format" type="hidden" value="1" >
                                        <input name="payment_channel" type="hidden" value="7" >
                                        <input name="paid_on_checkout" type="hidden" value="1" >
                                        <input type="hidden" name="id" value="{{$move_invoice_7->id}}">

                                    <!-- หัวเรื่อง -->
                                    <h5 class="mb-3">บิลค้างชำระ</h5>
                                    <hr>
                                    <!-- รายละเอียด -->
                                    <p><strong>เคลียร์บิลค้างชำระด้วยการนำไปหักจากเงินประกัน</strong></p>
                                    <div style="display: flex; justify-content: space-between;">
                                        <p>บิลค่าเช่าห้องเดือน {{ $move_invoice_7->month.'/'.$move_invoice_7->year }}</p>
                                        <p class="text-danger">ค้างชำระ: {{ number_format($move_invoice_7->balance_amount) }} บาท</p>
                                    </div>
                                      
                                
                                    <!-- วันที่หักเงิน -->
                                    <div class="mb-3">
                                        <label for="deduct_date" class="form-label" style="font-size: medium;"><strong>วันที่หักเงินประกัน</strong></label>
                                        <input type="text" id="deduct_date" name="payment_date2" class="form-control datepicker" value="{{ date('d/m/Y') }}" readonly>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label" style="font-size: medium;"><strong>หมายเหตุ</strong></label>
                                        <input name="remark" type="text" class="form-control" placeholder="หมายเหตุ">
                                    </div>

                                    <!-- ปุ่ม -->
                                    <div class="d-flex justify-content-end">
                                        {{-- <a href="#" class="btn btn-outline-secondary me-2">ยกเลิก</a> --}}
                                        <button type="submit" class="btn btn-success">ตกลง</button>
                                    </div>
                                </form>
                                <script>
                                    $('#payment_rent_bill').on('submit', function(event) {
                                        event.preventDefault(); // ป้องกันการส่งฟอร์มปกติ
                                        if(!this.checkValidity()) {
                                            // ถ้าฟอร์มไม่ถูกต้อง
                                            this.reportValidity();
                                            return console.log('ฟอร์มไม่ถูกต้อง');
                                        }
                                        // return alert(123);
                                        Swal.fire({
                                            title: 'ยืนยันการดำเนินการ?',
                                            text: 'คุณต้องการ ชำระเงิน หรือไม่?',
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

                                                var formData = new FormData($('#payment_rent_bill')[0]);

                                                $.ajax({
                                                    url: 'bill/payment_bill', // เปลี่ยน URL เป็นจุดหมายที่ต้องการ
                                                    type: 'POST',
                                                    data: formData,
                                                    processData: false,
                                                    contentType: false,
                                                    success: function(response) {
                                                        if(response == true){
                                                            // $('#invoice').modal('hide');
                                                            // summary();
                                                            loadData(page);
                                                            Swal.fire({
                                                                        title: 'ชำระเงินเรียบร้อยแล้ว',
                                                                        icon: 'success',
                                                                        timer: 1500, // ตั้งเวลาเป็น 1500 มิลลิวินาที (1.5 วินาที)
                                                                        timerProgressBar: true, 
                                                                        showConfirmButton: false,
                                                                        customClass: {
                                                                            title: 'custom-title', // กำหนดคลาสให้กับ title
                                                                        },
                                                                    });
                                                            get_move_out()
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
                            </div>
                                {{-- เคยแบ่งจ่ายบิลนี้ไปแล้ว → แสดงใบเสร็จแต่ละครั้งใต้ส่วนชำระเงิน (รูปแบบเดียวกับแท็บสัญญาเช่า) --}}
                                @php
                                    $mo_partial_receipts = $move_invoice_7->receipt()->with(['payment_list', 'user'])->orderBy('id')->get();
                                @endphp
                                @foreach ($mo_partial_receipts as $mo_i => $mo_receipt)
                                    @include('room.partials.move-out-bill-receipt', [
                                        'receipt' => $mo_receipt,
                                        'title' => 'ใบเสร็จแบ่งจ่าย ครั้งที่ '.($mo_i + 1),
                                        'open' => false,
                                    ])
                                @endforeach
                                <div class="my-5 p-2 text-white" style="background-color: rgb(255, 73, 73);" align="center">
                                    ยอดค้างชำระ {{ number_format($move_invoice_7->balance_amount) }}
                                </div>
                            @else
                                @if (@$receipt_1)
                                    @php
                                        // แบ่งจ่ายหลายครั้ง → แสดงใบเสร็จทุกใบของบิลนี้ (เหมือนแท็บสัญญาเช่า) ไม่ใช่แค่ใบล่าสุด
                                        $mo_bill_receipts = ($receipt_1->ref_status_id != 0 && $receipt_1->ref_rent_bill_id)
                                            ? \App\Models\Receipt::with(['payment_list', 'user'])
                                                ->where('ref_rent_bill_id', $receipt_1->ref_rent_bill_id)
                                                ->where('ref_status_id', '!=', 0)
                                                ->orderBy('id')->get()
                                            : collect([$receipt_1]);
                                        $mo_bill_receipt_count = $mo_bill_receipts->count();
                                    @endphp
                                    @foreach ($mo_bill_receipts as $mo_i => $mo_receipt)
                                        @include('room.partials.move-out-bill-receipt', [
                                            'receipt' => $mo_receipt,
                                            'title' => $mo_bill_receipt_count > 1 ? 'ใบเสร็จบิลค้างชำระ (แบ่งจ่ายครั้งที่ '.($mo_i + 1).')' : 'ใบเสร็จบิลค้างชำระ',
                                            'open' => $mo_bill_receipt_count == 1,
                                        ])
                                    @endforeach
                                @else
                                    <div class="no-data-box">
                                        ไม่มีข้อมูลบิลค้างชำระ
                                    </div>
                                @endif
                            @endif

                                {{-- /////////////////////////////// --}}

                                <label class="mt-4 mb-0 text-black" style="font-weight: 500;font-size: large;margin-left: -37px;" for="">
                                    <span class="badge badge-center rounded-pill me-1 label-move-out" style="background-color: #54BAB9 !important;">2</span>
                                    รายการทรัพย์สิน (รับห้อง)
                                </label>
                                <style>
                                    .custom-file-upload {
                                        display: inline-block;
                                        cursor: pointer;
                                    }
                                    .custom-file-upload input[type="file"] {
                                        display: none;
                                    }
                                </style>
                                <table class="table table-bordered mt-4 table-detail">
                                    <thead>
                                        <tr>
                                            <th class="text-center">รายการ</th>
                                            <th class="text-center">
                                                สถานะทรัพย์สิน
                                            </th>
                                            <th class="text-center">
                                                ค่าปรับ
                                            </th>
                                            <th class="text-center">
                                                รูปภาพก่อนเข้าพัก
                                            </th>
                                            <th class="text-center">
                                                รูปภาพก่อนย้ายออก
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($asset as $key => $item)
                                        @if (@$item->room_has_asset->status == 0)
                                            @continue
                                        @endif
                                        <tr class="text-center">
                                            <td>
                                                {{ $item->name }}
                                            </td>
                                            <td class="text-start">
                                                <div>
                                                    {{-- saveAssetCondition() ต้องมาก่อน sia() — sia อาจ error ถ้าฟอร์มใบเสร็จไม่ได้เปิดอยู่ แล้วจะไม่ได้บันทึก --}}
                                                    <input name="condition[{{$key}}][]" class="form-check-input" type="radio" value="1" id="notDamaged{{$key}}" onchange="saveAssetCondition({{ $item->room_has_asset->id }}, 1); sia(0,'1_damaged{{$key}}','')" @if($item->room_has_asset->condition == 1) checked @endif>
                                                    <label class="form-check-label" for="notDamaged{{$key}}"> ไม่เสียหาย </label>
                                                </div>
                                                <div>
                                                    <input name="condition[{{$key}}][]" class="form-check-input" type="radio" value="0" id="damaged{{$key}}" onchange="saveAssetCondition({{ $item->room_has_asset->id }}, 0); sia({{ $item->fine }},'1_damaged{{$key}}','{{$item->room_has_asset->asset->name}}')" @if($item->room_has_asset->condition == 0) checked @endif>
                                                    <label class="form-check-label" for="damaged{{$key}}"> เสียหาย </label>
                                                    {{-- <input type="hidden" id="1_damaged{{$key}}" class="price_increase"> --}}
                                                </div>
                                            </td>
                                            <td>
                                                <span >{{ number_format($item->fine) }}</span>
                                            </td>
                                            <td>
                                                @if ($item->room_has_asset->image_name == '')
                                                    ไม่ได้อัพโหลดรูป
                                                @else
                                                    <button class="btn btn-xs btn-label-info waves-effect text-black px-2"
                                                            onclick="showImage('{{ asset('upload/asset/' . $item->room_has_asset->image_name) }}')">
                                                        <i class="ti ti-photo me-1"></i>
                                                        ภาพก่อนเข้าพัก
                                                    </button>
                                                @endif
                                            </td>
                                            <td id="id_image_move_out{{$item->room_has_asset->id}}">
                                                @if (!$item->room_has_asset->image_move_out)
                                                    <button class="btn btn-xs btn-label-secondary waves-effect text-black px-2"
                                                            onclick="showUploadImage('{{ $item->room_has_asset->id }}')">
                                                        <i class="ti ti-photo me-1"></i> อัพโหลดหลักฐาน
                                                    </button>
                                                @else
                                                    <button class="btn btn-xs btn-label-info waves-effect text-black px-2"
                                                            onclick="showImage('{{ asset('upload/asset/' . $item->room_has_asset->image_move_out) }}')">
                                                        <i class="ti ti-photo me-1"></i>
                                                        ภาพก่อนย้ายออก
                                                    </button>
                                                @endif
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                               
<script>
    // จำสถานะทรัพย์สิน: บันทึก room_has_assets.condition ทันทีที่เปลี่ยน (URL แบบ absolute เพราะหน้านี้ถูก render จากทั้ง RoomController และ WorkShiftController)
    function saveAssetCondition(room_has_asset_id, condition){
        $.ajax({
            url: '/room/asset/update-condition',
            type: 'POST',
            data: { _token: '{{ csrf_token() }}', id: room_has_asset_id, condition: condition },
            success: function(response){
                if(!response || !response.status){
                    Swal.fire('บันทึกสถานะทรัพย์สินไม่สำเร็จ', (response && response.message) || '', 'error');
                }
            },
            error: function(){
                Swal.fire('บันทึกสถานะทรัพย์สินไม่สำเร็จ', '', 'error');
            }
        });
    }
    function sia(fine, id, title){
        $('#'+id).val(0-fine);
        if(title == ''){
            $('#tr'+id).remove();
        }else{
            addRow(title, fine, 0, id)
        }
        calculateTotal()
        calculate_2Price();
    }
    // ไม่มี input นี้ในแท็บย้ายออก → เดิม error ทุกครั้งที่เปิดแท็บ (สคริปต์ส่วนที่เหลือหลังบรรทัดนี้ไม่ทำงาน)
    document.querySelector('input[name="evidence_file"]')?.addEventListener('change', function(e) {
        const fileName = e.target.files[0]?.name;
        if (fileName) {
            alert("ไฟล์ที่เลือก: " + fileName);
        }
    });
</script>
                                {{-- //////////////// กรณี ย้ายออก /////////////// --}}
                                <div id="moveOutReceipt">
                                    <label class="mt-4 text-black" style="font-weight: 500;font-size: large;margin-left: -37px;" for="">
                                        <span class="badge badge-center rounded-pill me-1 label-move-out" style="background-color: #54BAB9 !important;">3</span>
                                        ใบเสร็จย้ายออก
                                    </label>
                                    
                                    <form id="form_moveout_receipt">

                                        {{-- ajax ใส่ html ตรงนี้ นะจ๊ะ --}}
                                        {{-- @include('room/move-out-form-receipt') --}}
                                    
                                    </form>
                                </div>
                                {{-- /////////////////////////////// --}}

                                {{-- /////////////// กรณี ผู้เช่าหนี //////////////// --}}
                                <div id="badDebtBill" style="display: none;">
                                    <label class="mt-4 text-black" style="font-weight: 500;font-size: large;margin-left: -37px;" for="">
                                        <span class="badge badge-center rounded-pill me-1 label-move-out" style="background-color: #54BAB9 !important;">3</span>
                                        รายการหนี้สูญ
                                    </label>
                                    
                                    <form id="form_bad_debt_bill">

                                        {{-- ajax ใส่ html ตรงนี้ นะจ๊ะ --}}
                                        {{-- @include('room/move-out-form-bad-debt-bill') --}}
                                    
                                    </form>
                                </div>
                                {{-- /////////////////////////////// --}}
                                <form id="form_edit_deposit_refund">
                                    @csrf
                                    <input type="hidden" name="invoice_id" value="{{ @$move_invoice_6->id }}">
                                    <input type="hidden" name="ref_contract_id" value="{{ @$contract->id }}">
                                    <label class="my-4 text-black" style="font-weight: 500;font-size: large;margin-left: -37px;" for="">
                                        <span class="badge badge-center rounded-pill me-1 label-move-out" style="background-color: #54BAB9 !important;">4</span>
                                        เงินประกัน
                                    </label>

                                    {{-- บิลเงินประกัน เพิ่มได้ไม่จำกัดใบ (แต่ละใบ = RentBill ref_type_id 6 ของสัญญานี้) --}}
                                    <div id="deposit-bills-wrapper">
                                        @foreach ($deposit_bills as $bi => $deposit_bill)
                                            <div class="deposit-bill-block" data-bill-index="{{ $bi }}">
                                                <input type="hidden" class="deposit-bill-invoice-id" name="deposit_bills[{{ $bi }}][invoice_id]" value="{{ $deposit_bill->id }}">
                                                <div class="deposit-bill-head">
                                                    <div class="deposit-bill-title">
                                                        ใบเงินประกันที่ <span class="deposit-bill-no">{{ $bi+1 }}</span>
                                                        <span class="deposit-bill-number">เลขที่ {{ $deposit_bill->invoice_number }}</span>
                                                    </div>
                                                    @if ($bi > 0)
                                                        <button type="button" class="btn btn-sm btn-danger waves-effect remove-deposit-bill deposit-edit-only">
                                                            <i class="ti ti-trash me-1"></i>ลบใบนี้
                                                        </button>
                                                    @endif
                                                </div>
                                                <table class="table table-bordered table-detail deposit-bill-table">
                                                    <thead>
                                                        <tr>
                                                            <th>รายการ</th>
                                                            <th class="text-end deposit-col-amount">จำนวนเงิน (บาท)</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach ($deposit_bill->payment_list as $k => $prakan)
                                                        @php
                                                        if ($prakan->discount == 1) {
                                                            continue;
                                                        }
                                                        @endphp
                                                            <tr>
                                                                <td>
                                                                    @if ($bi == 0 && $k == 0)
                                                                        <span class="deposit-row-fixed-title">{{ $prakan->title }}</span>
                                                                        <input name="deposit_bills[{{ $bi }}][title][]" type="hidden" class="payment_list_title" value="{{ $prakan->title }}">
                                                                    @else
                                                                        <input name="deposit_bills[{{ $bi }}][title][]" type="text" class="form-control form-control-sm payment_list_title deposit-list" disabled placeholder="หัวข้อรายการ" value="{{ $prakan->title }}">
                                                                    @endif
                                                                </td>
                                                                <td>
                                                                    <div class="deposit-row-amount">
                                                                        <input type="number" name="deposit_bills[{{ $bi }}][price][]" class="form-control form-control-sm text-end calculate_3 price_increase deposit-list" value="{{ (int)$prakan->price }}" placeholder="จำนวนเงิน" disabled oninput="calculate_3Price()">
                                                                        @if ($bi == 0 && $k == 0)
                                                                            <span class="deposit-row-remove-spacer deposit-edit-only"></span>
                                                                        @else
                                                                            <button type="button" class="btn btn-sm btn-label-danger waves-effect remove-row3 deposit-edit-only" title="ลบรายการ"><i class="ti ti-trash"></i></button>
                                                                        @endif
                                                                    </div>
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                    <tfoot>
                                                        <tr>
                                                            <th>รวมใบนี้</th>
                                                            <th class="text-end deposit-bill-subtotal">
                                                                {{ number_format($deposit_bill->total_amount) }}
                                                            </th>
                                                        </tr>
                                                    </tfoot>
                                                </table>
                                                <div class="deposit-bill-actions deposit-edit-only">
                                                    <button type="button" class="btn btn-sm btn-warning waves-effect waves-light add-deposit-row">
                                                        <i class="ti ti-plus me-1"></i>เพิ่มรายการ
                                                    </button>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>

                                    <input type="hidden" class="total-price_3" id="deposit_amount" value="{{ $deposit_bills->sum(function($b){ return $b->total_amount; }) }}">
                                    <div class="deposit-grand-total">
                                        <span>รวมเงินประกันทั้งหมด</span>
                                        <span class="deposit-grand-total-value"><span class="total-price_3">{{ number_format($deposit_bills->sum(function($b){ return $b->total_amount; })) }}</span> บาท</span>
                                    </div>

                                        <div id="save-deposit-refund" class="deposit-footer-actions" style="display: none;">
                                            <button
                                                    id="add_deposit_bill"
                                                    class="btn btn-info waves-effect waves-light"
                                                    type="button">
                                                <i class="ti ti-file-plus me-1"></i>เพิ่มบิลเงินประกัน
                                            </button>

                                            <button
                                                    class="btn btn-success waves-effect waves-light"
                                                    type="submit">
                                                <i class="fa fa-save me-1"></i>บันทึกรายการคืนเงิน
                                            </button>
                                        </div>
                                        <div id="edit-deposit-refund" class="deposit-footer-actions">
                                            <button
                                                {{-- @if (@$receipt) disabled @endif --}}
                                                class="btn btn-warning waves-effect waves-light"
                                                type="button"
                                                onClick="editFormDepositRefund()"
                                            >
                                                <i class="ti ti-pencil me-1"></i>แก้ไขรายการคืนเงินประกัน
                                            </button>
                                        </div>
                                </form>
                                <style>
                                    /* ส่วนเงินประกัน (ย้ายออก) — บิลได้หลายใบ */
                                    #form_edit_deposit_refund .deposit-bill-block {
                                        border: 1px solid #dbdade;
                                        border-radius: 8px;
                                        padding: 16px;
                                        margin-bottom: 16px;
                                        background-color: #fff;
                                    }
                                    #form_edit_deposit_refund .deposit-bill-block.is-new {
                                        border-color: #ffcfa3;
                                        background-color: #fff8f1;
                                    }
                                    #form_edit_deposit_refund .deposit-bill-head {
                                        display: flex;
                                        justify-content: space-between;
                                        align-items: center;
                                        gap: 12px;
                                        min-height: 34px;
                                        margin-bottom: 10px;
                                    }
                                    #form_edit_deposit_refund .deposit-bill-title {
                                        font-weight: 600;
                                        font-size: 15px;
                                        color: #000;
                                    }
                                    #form_edit_deposit_refund .deposit-bill-number {
                                        font-weight: 400;
                                        font-size: 13px;
                                        color: #a5a3ae;
                                        margin-left: 6px;
                                    }
                                    #form_edit_deposit_refund .deposit-bill-table {
                                        margin-bottom: 0;
                                        width: 100%;
                                    }
                                    #form_edit_deposit_refund .deposit-bill-table th,
                                    #form_edit_deposit_refund .deposit-bill-table td {
                                        padding: 10px 12px;
                                        vertical-align: middle;
                                    }
                                    #form_edit_deposit_refund .deposit-col-amount {
                                        width: 38%;
                                    }
                                    #form_edit_deposit_refund .deposit-row-fixed-title {
                                        display: inline-block;
                                        padding: 6px 0;
                                    }
                                    #form_edit_deposit_refund .deposit-row-amount {
                                        display: flex;
                                        align-items: center;
                                        justify-content: flex-end;
                                        gap: 8px;
                                    }
                                    #form_edit_deposit_refund .deposit-row-amount .form-control {
                                        flex: 1 1 auto;
                                        min-width: 0;
                                    }
                                    /* ปุ่มลบรายการ และช่องว่างแทนปุ่ม (แถวที่ลบไม่ได้) ให้กว้างเท่ากัน คอลัมน์จะได้ตรงกัน */
                                    #form_edit_deposit_refund .deposit-row-amount .remove-row3,
                                    #form_edit_deposit_refund .deposit-row-remove-spacer {
                                        flex: 0 0 34px;
                                        width: 34px;
                                        height: 32px;
                                        padding: 0;
                                    }
                                    #form_edit_deposit_refund .deposit-bill-table tfoot th {
                                        background-color: #f8f7fa;
                                        font-weight: 600;
                                    }
                                    #form_edit_deposit_refund .deposit-bill-actions {
                                        display: flex;
                                        justify-content: flex-end;
                                        margin-top: 12px;
                                    }
                                    #form_edit_deposit_refund .deposit-grand-total {
                                        display: flex;
                                        justify-content: space-between;
                                        align-items: center;
                                        gap: 12px;
                                        border: 1px solid #d9d9d9;
                                        border-radius: 8px;
                                        padding: 14px 16px;
                                        background-color: #f3faf8;
                                        font-weight: 600;
                                        font-size: 15px;
                                        color: #000;
                                    }
                                    #form_edit_deposit_refund .deposit-grand-total-value {
                                        font-size: 16px;
                                    }
                                    #form_edit_deposit_refund .deposit-footer-actions {
                                        display: flex;
                                        justify-content: flex-end;
                                        flex-wrap: wrap;
                                        gap: 10px;
                                        margin-top: 16px;
                                    }
                                    #form_edit_deposit_refund .deposit-edit-only {
                                        display: none;
                                    }
                                    #form_edit_deposit_refund.is-editing .deposit-edit-only {
                                        display: block;
                                    }
                                    #form_edit_deposit_refund.is-editing .deposit-bill-actions.deposit-edit-only {
                                        display: flex;
                                    }
                                    #form_edit_deposit_refund.is-editing .deposit-bill-head .deposit-edit-only,
                                    #form_edit_deposit_refund.is-editing .deposit-row-amount .deposit-edit-only {
                                        display: inline-flex;
                                        align-items: center;
                                        justify-content: center;
                                    }
                                </style>
                                        <script>
                                            function editFormDepositRefund(){
                                                $('#edit-deposit-refund').hide();
                                                $('#save-deposit-refund').css('display', 'flex');
                                                $('.deposit-list').prop('disabled', false);
                                                $('#form_edit_deposit_refund').addClass('is-editing'); // ปุ่มเพิ่ม/ลบ โผล่ตอนแก้ไขเท่านั้น
                                            }

                                            // เพิ่มบิลเงินประกันได้ไม่จำกัดใบ — index ของบิลใหม่ต้องไม่ชนของเดิม
                                            var depositBillIndex = $('#deposit-bills-wrapper .deposit-bill-block').length;

                                            function depositRowHtml(billIndex){
                                                return `
                                                    <td>
                                                        <input name="deposit_bills[${billIndex}][title][]" type="text" class="form-control form-control-sm payment_list_title" placeholder="หัวข้อรายการ" required />
                                                    </td>
                                                    <td>
                                                        <div class="deposit-row-amount">
                                                            <input name="deposit_bills[${billIndex}][price][]" type="number" class="form-control form-control-sm text-end calculate_3" oninput="calculate_3Price()" placeholder="จำนวนเงิน" required autocomplete=off />
                                                            <button type="button" class="btn btn-sm btn-label-danger waves-effect remove-row3 deposit-edit-only" title="ลบรายการ"><i class="ti ti-trash"></i></button>
                                                        </div>
                                                    </td>
                                                `;
                                            }

                                            // เพิ่มรายการ (ในบิลใบที่กด)
                                            $('#deposit-bills-wrapper').on('click', '.add-deposit-row', function(){
                                                const block = $(this).closest('.deposit-bill-block');
                                                const billIndex = block.data('bill-index');
                                                const newRow = document.createElement('tr');
                                                newRow.innerHTML = depositRowHtml(billIndex);
                                                block.find('.deposit-bill-table tbody')[0].appendChild(newRow);
                                                $(newRow).find('.payment_list_title').trigger('focus');
                                                calculate_3Price();
                                            });

                                            // ลบรายการ
                                            $('#deposit-bills-wrapper').on('click', '.remove-row3', function(){
                                                $(this).closest('tr').remove();
                                                calculate_3Price();
                                            });

                                            // ลบบิลทั้งใบ (ลบจริงตอนกดบันทึกรายการคืนเงิน)
                                            $('#deposit-bills-wrapper').on('click', '.remove-deposit-bill', function(){
                                                $(this).closest('.deposit-bill-block').remove();
                                                renumberDepositBills();
                                                calculate_3Price();
                                            });

                                            // เพิ่มบิลเงินประกันใบใหม่
                                            $('#add_deposit_bill').on('click', function(){
                                                const billIndex = depositBillIndex++;
                                                const block = $(`
                                                    <div class="deposit-bill-block is-new" data-bill-index="${billIndex}">
                                                        <input type="hidden" class="deposit-bill-invoice-id" name="deposit_bills[${billIndex}][invoice_id]" value="">
                                                        <div class="deposit-bill-head">
                                                            <div class="deposit-bill-title">
                                                                ใบเงินประกันที่ <span class="deposit-bill-no"></span>
                                                                <span class="deposit-bill-number">(ใบใหม่)</span>
                                                            </div>
                                                            <button type="button" class="btn btn-sm btn-danger waves-effect remove-deposit-bill deposit-edit-only">
                                                                <i class="ti ti-trash me-1"></i>ลบใบนี้
                                                            </button>
                                                        </div>
                                                        <table class="table table-bordered table-detail deposit-bill-table">
                                                            <thead>
                                                                <tr>
                                                                    <th>รายการ</th>
                                                                    <th class="text-end deposit-col-amount">จำนวนเงิน (บาท)</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody></tbody>
                                                            <tfoot>
                                                                <tr>
                                                                    <th>รวมใบนี้</th>
                                                                    <th class="text-end deposit-bill-subtotal">0</th>
                                                                </tr>
                                                            </tfoot>
                                                        </table>
                                                        <div class="deposit-bill-actions deposit-edit-only">
                                                            <button type="button" class="btn btn-sm btn-label-warning waves-effect waves-light add-deposit-row">
                                                                <i class="ti ti-plus me-1"></i>เพิ่มรายการ
                                                            </button>
                                                        </div>
                                                    </div>
                                                `);

                                                $('#deposit-bills-wrapper').append(block);
                                                block.find('.add-deposit-row').trigger('click'); // เริ่มให้ 1 รายการ
                                                renumberDepositBills();
                                            });

                                            function renumberDepositBills(){
                                                $('#deposit-bills-wrapper .deposit-bill-block').each(function(i){
                                                    $(this).find('.deposit-bill-no').first().text(i+1);
                                                });
                                            }

                                            calculate_3Price();
                                        function calculate_3Price() {
                                            let total = 0;

                                            // ยอดรวมของบิลเงินประกันแต่ละใบ
                                            $('#deposit-bills-wrapper .deposit-bill-block').each(function(){
                                                let subtotal = 0;

                                                $(this).find('.calculate_3').each(function(){
                                                    let value = String(this.value).replace(/,/g, '');

                                                    if (value.trim() !== "" && !isNaN(value)) {
                                                        if (this.classList.contains('discount_price_3')) {
                                                            subtotal -= parseFloat(value.replace(/[^0-9.-]+/g, ""));
                                                        } else {
                                                            subtotal += parseFloat(value);
                                                        }
                                                    }
                                                });

                                                $(this).find('.deposit-bill-subtotal').html(subtotal.toLocaleString());
                                                total += subtotal;
                                            });

                                            $('.total-price_3').html(total.toLocaleString());
                                            $('.amount').html('ยอดเงินประกันคืนผู้เช่า '+total.toLocaleString()+' บาท');
                                            $('.total-price_3').val(total);
                                        }
                                </script>

                                {{-- /////////////////////////////// --}}
                                <form id="move_out_submit" class="mb-5">
                                    @csrf
                                    <input type="hidden" id="move_out_type" name="move_out_type" value="1">
                                    <input type="hidden" name="room_id" value="{{ $room->id }}">
                                    <input type="hidden" name="ref_renter_id" value="{{ @$contract->ref_renter_id }}">
                                    <div class="text-center">
                                        <span class="badge bg-label-success text-black mt-5" style="width: 100%;font-size: larger;">
                                            สรุปการย้ายออก
                                        </span>
                                        {{-- <h4 class="my-4 amount">  </h4> --}}
                                        @php
                                            // สรุปกรณีผู้เช่าหนี = เงินประกัน − ค่าเช่าที่หักจากเงินประกันแล้ว − รายการหนี้สูญ − ค่าเช่าที่ยังค้างชำระ
                                            // ติดลบ = หนี้สูญ, ไม่ติดลบ = หอพักได้รับเงินประกัน (ตรงกับ pdf/bad-debt)
                                            $bd_deposit = $deposit_bills->sum(fn ($b) => $b->total_amount);
                                            $bd_rent_deducted = (@$receipt_1 && $receipt_1->payment_channel == 7 && $receipt_1->ref_status_id != 0) ? $receipt_1->total_amount : 0;
                                            $bd_list_total = optional($bad_debt_invoice)->total_amount ?? 0;
                                            $bd_rent_unpaid = @$move_invoice_7 ? max($move_invoice_7->balance_amount, 0) : 0;
                                            $cal_bad_debt = $bd_deposit - $bd_rent_deducted - $bd_list_total - $bd_rent_unpaid;
                                        @endphp
                                        {{-- สรุปกรณีผู้เช่าหนี (แสดงเมื่อเลือกแท็บ "ผู้เช่าหนี" — showEscapes) --}}
                                        <h4 class="my-4 bad-debt-summary" style="display: none;">
                                            @if ($cal_bad_debt < 0)
                                                <span class="text-danger">หนี้สูญ &nbsp; {{ number_format(abs($cal_bad_debt)) }}&nbsp; บาท</span>
                                            @else
                                                <span class="text-success">หอพักได้รับเงินประกัน &nbsp; {{ number_format($cal_bad_debt) }}&nbsp; บาท</span>
                                            @endif
                                        </h4>
                                        <h4 class="my-4 move-out-summary">
                                            @if ($cal >= 0)
                                            <span class="text-danger">
                                                ยอดเงินประกันคืนผู้เช่า
                                            @else
                                            <span class="text-success">
                                                เก็บเงินผู้เช่าเพิ่ม
                                            @endif
                                            &nbsp; {{ number_format(abs($cal)) }}&nbsp; บาท
                                            </span>
                                        </h4>
                                        <table class="table table-bordered mt-4 table-detail" style="width: 60%;margin: auto;">
                                            <thead>
                                            <tr class="text-start">
                                                <th class="align-middle"><label for="move_out_date" class="mb-0">วันที่ย้ายออก</label><span class="text-danger"> *</span></th>
                                                <th>
                                                    {{-- บันทึกลง occupancys.move_out_date ตอนกดจบย้ายออก (move_out_submit) — ค่าเริ่มต้น = วันนี้ แก้ได้ --}}
                                                    <input type="text" name="move_out_date" id="move_out_date" class="form-control datepicker text-danger fw-bold"
                                                        value="{{ date('d/m/Y') }}" autocomplete="off" required>
                                                    <script>
                                                        $('#move_out_date').datepicker({ format: 'dd/mm/yyyy', autoclose: true, todayHighlight: true });
                                                    </script>
                                                </th>
                                            </tr>
                                            </thead>
                                        </table>
                                    </div>
                                    {{-- ปุ่มพิมพ์ใบย้ายออก ย้ายไปอยู่คู่กับปุ่ม "บันทึกยอดเงินทั้งหมดแล้วย้ายออก" ด้านล่าง --}}
                                    <script>

                                        // summary: 1 = แบบมีสรุปยอดเงิน, 0 = แบบไม่มีสรุปยอดเงิน
                                        // kind: 'bad-debt' = ใบย้ายออก(ผู้เช่าหนี) (PDFController::bad_debt_not_yet_recorded), อื่น ๆ = ใบย้ายออกปกติ
                                        function printPdfInvoice(id, summary, kind) {
                                            $.ajax({
                                                url: (kind === 'bad-debt' ? '/pdf/invoice/bad-debt/not-yet-recorded/' : '/pdf/invoice/move-out/not-yet-recorded/') + id,
                                                type: 'GET',
                                                data: { summary: summary === 0 ? 0 : 1 },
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
                                        }
                                        function payment_bad_debt(){
                                            // $('#payment_bad_debt').show();
                                        }
                                    </script>
                                    <div id="payment_bad_debt">
                                        <input type="hidden" name="invoice_id" value="{{ @$move_invoice_type_7->id }}">
                                            <input name="ref_room_for_rent_id" type="hidden" value="{{ @$move_invoice_type_7->ref_room_for_rent_id }}">
                                            <input name="ref_room_id" type="hidden" value="{{ @$move_invoice_type_7->ref_room_id }}">
                                            <input name="ref_contract_id" type="hidden" value="{{ @$move_invoice_type_7->ref_contract_id }}">
                                            <input name="payment_format" type="hidden" value="1">
                                            
                                            <input name="ref_type_id" type="hidden" value="7">
                                            <input name="amount" type="hidden" value="{{ $cal }}">

                                            <input type="hidden" name="id" value="{{@$move_invoice_type_7->id}}">
                                            <h4 align="center">
                                                เคลียร์บิล
                                            </h4>
                                            <div class="mt-3" style="border: 1px solid #dbdade;padding: 15px 2px;">
                                                <div id="payment-receipt">
                                                    <div class="mb-3 pb-4" style="padding: 15px 2px;">
                                                        <div class="d-flex">
                                                            <div class="flex-grow-1 ms-3 g-3 row">
                                                                <b class="text-black">ช่องทางการชำระเงิน</b> <br>
                                                                <div class="col-sm-11">
                                                                    <input name="move_out_payment_channel" class="form-check-input" type="radio" id="radio_bad_debt1" value="1" checked onclick="togglePaymentBadDebtFields()">
                                                                    <label class="form-check-label" for="radio_bad_debt1"> เงินสด </label>
                                                                </div>
                                                                
                                                                <div id="bad_debtPaymentDetails2">
                                                                    <div class="col-sm-6 mb-2">
                                                                        <label for="payment_date">วันที่ชำระเงิน</label>
                                                                        <input type="text" name="payment_date" class="form-control datepicker" placeholder="" id="payment_date" required autocomplete="off" value="{{date('d/m/Y')}}"/>
                                                                    </div>
                                                                </div>
                                                                <div class="col-sm-11">
                                                                    <input name="move_out_payment_channel" class="form-check-input" type="radio" id="radio_bad_debt2" value="2" onclick="togglePaymentBadDebtFields()"> 
                                                                    <label class="form-check-label" for="radio_bad_debt2"> โอนเงิน </label>
                                                                </div>
                                                    
                                                                <!-- แสดงเมื่อเลือก โอนเงิน -->
                                                                <div id="bad_debtPaymentDetails" style="display:none;">
                                                                    
                                                                    <div class="col-sm-6 mb-2">
                                                                        <label>เลือกบัญชีธนาคาร</label>
                                                                        <select class="select2 form-select mb-2" name="ref_bank_id" id="exampleFormControlSelect1">
                                                                            {{-- <option value="" disabled="" selected="selected">บัญชีธนาคาร</option> --}}
                                                                            @foreach ($move_bank as $move_r_bank)
                                                                                <option value="{{ $move_r_bank->id }}">{{ $move_r_bank->bank.' '.$move_r_bank->bank_account_name }}</option>
                                                                            @endforeach
                                                                        </select>
                                                                    </div>
                                                                    <div class="col-sm-4 mb-2">
                                                                    </div>
                                                                        {{-- <div class="col-sm-3 mb-2">
                                                                            <label for="bad_debt_transfer_time">เวลาโอนเงิน</label><span class="text-danger"> *</span>
                                                                            <input type="time" name="transfer_time" class="form-control" placeholder="" id="bad_debt_transfer_time" autocomplete="off"/>
                                                                        </div> --}}
                                                                        <div class="col-sm-3 mb-2">
                                                                            <label for="">วันที่โอนเงิน</label><span class="text-danger"> *</span>
                                                                            <input type="text" name="payment_date2" class="form-control datepicker" placeholder="" id="" autocomplete="off" value="{{date('d/m/Y')}}" required/>
                                                                        </div>
                                                                    <div class="col-sm-10 mt-3" id="badDebtSlipBox">
                                                                        <label for="paymentReceipt">แนบหลักฐานการโอน / สลิปบัตรเครดิต<span class="text-danger"> *</span></label>
                                                                        <input name="evidence_of_money_transfer" type="file" class="form-control mb-2" id="paymentReceipt" accept="image/*">
                                                                        <div class="preview-container">
                                                                            <img id="preview1" src="" alt="Preview 1" style="display: none; width:30%">
                                                                        </div>
                                                                    </div>
                                                                </div>

                                                                <div class="col-sm-11">
                                                                    <input name="move_out_payment_channel" class="form-check-input me-1" type="radio" id="radio_bad_debt3" value="3" onclick="togglePaymentBadDebtFields()">
                                                                    <label class="form-check-label" for="radio_bad_debt3"> บัตรเครดิต </label>
                                                                </div>
                                                                {{-- เลือกบัตรเครดิต → ช่องแนบสลิปถูกย้ายมาไว้ตรงนี้ --}}
                                                                <div id="badDebtSlipCredit" style="display:none;"></div>
                                                                <div class="col-sm-11">
                                                                    <input name="move_out_payment_channel" class="form-check-input me-1" type="radio" id="radio_bad_debt4" value="4" onclick="togglePaymentBadDebtFields()">
                                                                    <label class="form-check-label" for="radio_bad_debt4"> Agoda </label>
                                                                </div>
                                                                <div class="col-sm-11">
                                                                    <input name="move_out_payment_channel" class="form-check-input me-1" type="radio" id="radio_bad_debt5" value="5" onclick="togglePaymentBadDebtFields()">
                                                                    <label class="form-check-label" for="radio_bad_debt5"> Expedia </label>
                                                                </div>
                                                                <div class="col-sm-11">
                                                                    <input name="move_out_payment_channel" class="form-check-input me-1" type="radio" id="radio_bad_debt6" value="6" onclick="togglePaymentBadDebtFields()">
                                                                    <label class="form-check-label" for="radio_bad_debt6"> Airbnb </label>
                                                                </div>

                                                                <div class="col-sm-11 mt-3 mb-3">
                                                                    <label>หมายเหตุ</label>
                                                                    <input name="remark" type="text" class="form-control" placeholder="หมายเหตุ" />
                                                                </div>
                                                                {{-- <div class="col-sm-11 mt-2">
                                                                    <b id="totalsplit" style="display: none">ยอดชำระเงินทั้งหมด&nbsp; <span class="total-price_2">0</span> &nbsp;บาท</b>
                                                                    @if ($cal > 0)
                                                                    <span class="text-success">
                                                                        เก็บเงินผู้เช่าเพิ่ม
                                                                    @else
                                                                    <span class="text-danger">
                                                                        ยอดเงินประกันคืนผู้เช่า
                                                                    @endif
                                                                        {{ number_format(abs($cal)) }} บาท
                                                                    </span>
                                                                </div> --}}
                                                            </div>
                                                        </div>
                                                    </div>
                                                
                                                    <script>
                                                        $('.datepicker').datepicker({
                                                            format: 'dd/mm/yyyy', // กำหนดรูปแบบวันที่
                                                            autoclose: true,      // ปิด datepicker เมื่อเลือกวันที่
                                                            todayHighlight: true  // ไฮไลต์วันที่ปัจจุบัน
                                                        });
                                                        function togglePaymentBadDebtFields() {
                                                            // alert(456)
                                                            const paymentChannel = document.querySelector('input[name="move_out_payment_channel"]:checked').value;
                                                            const bad_debtPaymentDetails = document.getElementById('bad_debtPaymentDetails');
                                                            const bad_debtPaymentDetails2 = document.getElementById('bad_debtPaymentDetails2');
                                                            // ช่องแนบสลิปใช้ร่วมกัน: โอนเงิน = อยู่ในกล่องโอนเงิน, บัตรเครดิต = ย้ายไปไว้ใต้ตัวเลือกบัตรเครดิต
                                                            // บัตรเครดิต(3) / Agoda(4) / Expedia(5) / Airbnb(6) ต้องแนบหลักฐาน → ย้ายกล่องแนบสลิปไปไว้ใต้ตัวเลือกที่เลือก
                                                            if (paymentChannel == '3' || paymentChannel == '4' || paymentChannel == '5' || paymentChannel == '6') {
                                                                $('#badDebtSlipCredit').insertAfter($('input[name="move_out_payment_channel"]:checked').closest('div')).append($('#badDebtSlipBox')).show();
                                                            } else {
                                                                $('#bad_debtPaymentDetails').append($('#badDebtSlipBox'));
                                                                $('#badDebtSlipCredit').hide();
                                                            }
                                                            // หากเลือก โอนเงิน (value=2) ให้แสดงฟอร์มเพิ่ม
                                                            if (paymentChannel == '2') {
                                                                bad_debtPaymentDetails.style.display = 'block';
                                                                bad_debtPaymentDetails2.style.display = 'none';
                                                                $('#bad_debt_ref_bank_id').attr('required', true);
                                                                $('#bad_debt_transfer_time').attr('required', true);
                                                                $('#bad_debt_payment_date2').attr('required', true);
                                                            } else {
                                                                bad_debtPaymentDetails.style.display = 'none';
                                                                bad_debtPaymentDetails2.style.display = 'block';
                                                                $('#bad_debt_ref_bank_id').removeAttr('required');
                                                                $('#bad_debt_transfer_time').removeAttr('required');
                                                                $('#bad_debt_payment_date2').removeAttr('required')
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
                                                        togglePaymentBadDebtFields();
                                                    </script>

                                                    <h4 class="text-center move-out-summary">
                                                        {{-- @if ($cal >= 0)
                                                        <span class="text-danger">
                                                            ยอดเงินประกันคืนผู้เช่า
                                                        @else
                                                        <span class="text-success">
                                                            เก็บเงินผู้เช่าเพิ่ม
                                                        @endif
                                                             &nbsp; {{ number_format(abs($cal)) }}&nbsp; บาท
                                                        </span> --}}
                                                    </h4>
                                                </div>
                                                <div class="modal-footer rounded-0 justify-content-center gap-2">
                                                    {{-- ปุ่มพิมพ์ (เลือกแบบมี/ไม่มีสรุปยอดเงิน) — showMoveOut/showEscapes สลับว่าแสดงอันไหนตามแท็บ --}}
                                                    <div id="print-move-out-btn" class="btn-group dropup">
                                                        <button type="button" class="btn btn-label-primary waves-effect text-black dropdown-toggle"
                                                            data-bs-toggle="dropdown" aria-expanded="false">
                                                            <span class="ti-md ti ti-printer me-2"></span>พิมพ์ใบย้ายออก
                                                        </button>
                                                        <ul class="dropdown-menu">
                                                            <li><a class="dropdown-item" href="javascript:void(0);" onclick="printPdfInvoice({{ @$move_invoice_type_7->id }}, 1)">แบบมีสรุปยอดเงิน</a></li>
                                                            <li><a class="dropdown-item" href="javascript:void(0);" onclick="printPdfInvoice({{ @$move_invoice_type_7->id }}, 0)">แบบไม่มีสรุปยอดเงิน</a></li>
                                                        </ul>
                                                    </div>
                                                    <div id="print-bad-debt-btn" class="btn-group dropup" style="display: none !important;">
                                                        <button type="button" class="btn btn-label-primary waves-effect text-black dropdown-toggle"
                                                            data-bs-toggle="dropdown" aria-expanded="false">
                                                            <span class="ti-md ti ti-printer me-2"></span>พิมพ์ใบย้ายออก(ผู้เช่าหนี)
                                                        </button>
                                                        <ul class="dropdown-menu">
                                                            <li><a class="dropdown-item" href="javascript:void(0);" onclick="printPdfInvoice({{ @$move_invoice_type_7->id }}, 1, 'bad-debt')">แบบมีสรุปยอดเงิน</a></li>
                                                            <li><a class="dropdown-item" href="javascript:void(0);" onclick="printPdfInvoice({{ @$move_invoice_type_7->id }}, 0, 'bad-debt')">แบบไม่มีสรุปยอดเงิน</a></li>
                                                        </ul>
                                                    </div>
                                                    <button class="btn btn-info" type="submit">
                                                        <span>
                                                        <i class="ti-md ti ti-report-money"></i>
                                                        <b class="dam">
                                                        บันทึกยอดเงินทั้งหมดแล้วย้ายออก
                                                        </b>
                                                    </span></button>
                                                </div>
                                        </div>
                                    </div>

                                </form>
                                {{-- /////////////////////////////// --}}
                                <script>
                                    
                                    function calculateUsedRow(row) {
                                        // สำหรับน้ำ
                                        const waterOld = row.querySelector('.water-old');
                                        const waterNew = row.querySelector('.water-new');
                                        const waterUsed = row.querySelector('.water-used');

                                        if (waterOld && waterNew && waterUsed) {
                                            const old = parseFloat(waterOld.value) || 0;
                                            const _new = parseFloat(waterNew.value) || 0;
                                            const used = _new - old;
                                            waterUsed.value = used >= 0 ? used : 0;
                                        }

                                        // สำหรับไฟฟ้า
                                        const electricOld = row.querySelector('.electric-old');
                                        const electricNew = row.querySelector('.electric-new');
                                        const electricUsed = row.querySelector('.electric-used');

                                        if (electricOld && electricNew && electricUsed) {
                                            const old = parseFloat(electricOld.value) || 0;
                                            const _new = parseFloat(electricNew.value) || 0;
                                            const used = _new - old;
                                            electricUsed.value = used >= 0 ? used : 0;
                                        }
                                    }

                                    function calculateUsed(input) {
                                        const row = input.closest('tr');
                                        calculateUsedRow(row);
                                    }

                                    function editMeter() {
                                        // ปลายทางการเพิ่มแถวค่าน้ำ-ค่าไฟ = ตารางใบเสร็จย้ายออก
                                        window.__meterAddRow = (typeof addRow === 'function') ? addRow : null;
                                        const moveOutEditMeter = new bootstrap.Modal(document.getElementById('move-out-edit-meter'));
                                        moveOutEditMeter.show();
                                        // เลขก่อนหน้า = เลขมิเตอร์ที่บิลค่าเช่าใบล่าสุดคิดไปถึง ถ้ายังไม่เคยออกบิลค่าน้ำ-ค่าไฟ ใช้เลขมิเตอร์แรกเข้าในสัญญา
                                        $('.water-old').val('{{ intval(@$move_out_water_start) }}');
                                        $('.electric-old').val('{{ intval(@$move_out_electricity_start) }}');
                                        $('.water-new').val('{{ intval(@$meter->water_unit) }}');
                                        $('.electric-new').val('{{ intval(@$meter->electricity_unit) }}');

                                       document.querySelectorAll('tr').forEach(row => {
                                            calculateUsedRow(row);
                                        });
                                        
                                        // calculateUsed();
                                        // $('#view-edit-meter').html($('#v-edit-meter').html());
                                    }
                                    $('#move_out_submit').on('submit', function(event) { // บันทึกการ ย้ายออก // form สุดท้าย
                                        event.preventDefault(); // ป้องกันการส่งฟอร์มปกติ
                                        if(!this.checkValidity()) {
                                            // ถ้าฟอร์มไม่ถูกต้อง
                                            this.reportValidity();
                                            return console.log('ฟอร์มไม่ถูกต้อง');
                                        }
                                        var move_out_type = $("#move_out_type").val();
                                        if(move_out_type == 1){
                                            var cprmo = $('#check_payment_receipt_move_out').val();
                                            if(cprmo){
                                                return Swal.fire('โปรดเคลียร์ใบเสร็จย้ายออก.!', '', 'warning');
                                            }
                                            // if(total_amount < 0){
                                            //     return Swal.fire('โปรดเคลียร์ให้ครบก่อน.!', '', 'warning');
                                            // }
                                            var check = $('#check-rent-bell').val();
                                            if(check == 1){
                                                return Swal.fire('กรุณาเคลียร์บิลค่าเช่าห้อง.!', '', 'warning');
                                            }
                                        }
                                        Swal.fire({
                                            title: 'ยืนยันการดำเนินการ?',
                                            text: 'คุณต้องการ ย้ายออก หรือไม่?',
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
                                                $.ajax({
                                                    url: '/room/move-out-submit', // เปลี่ยน URL เป็นจุดหมายที่ต้องการ
                                                    type: 'POST',
                                                    data: new FormData(this), // FormData เพื่อส่งไฟล์สลิปได้ (serialize ส่งไฟล์ไม่ได้)
                                                    contentType: false,
                                                    processData: false,
                                                    success: function(response) {
                                                        if(response == true){
                                                            
                                                            var modalEl = document.getElementById('insurance');
                                                            var modalInstance = bootstrap.Modal.getInstance(modalEl); // <-- ดึง instance ที่เปิดอยู่
                                                            if (modalInstance) {
                                                                modalInstance.hide(); // <-- ซ่อน modal ที่เปิดอยู่จริง
                                                            }
                                                            
                                                            loadData(page);
                                                            summary();
                                                            Swal.fire({
                                                                        title: 'ย้ายออกเรียบร้อยแล้ว',
                                                                        icon: 'success',
                                                                        timer: 1500, // ตั้งเวลาเป็น 1500 มิลลิวินาที (1.5 วินาที)
                                                                        timerProgressBar: true, 
                                                                        showConfirmButton: false,
                                                                        customClass: {
                                                                            title: 'custom-title', // กำหนดคลาสให้กับ title
                                                                        },
                                                                    });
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
                                    $('#form_moveout_receipt').on('submit', function(event) { // บันทึกบิลย้ายออก ใบเสร็จย้ายออก function save_moveout_receipt()
                                        event.preventDefault(); // ป้องกันการส่งฟอร์มปกติ
                                        if(!this.checkValidity()) {
                                            // ถ้าฟอร์มไม่ถูกต้อง
                                            this.reportValidity();
                                            return console.log('ฟอร์มไม่ถูกต้อง');
                                        }
                                        var amount_receipt_move_out = parseFloat($('#amount_receipt_move_out').html());

                                        // ถ้าไม่ใช่ตัวเลข ให้ตั้งค่าเป็น 0 เพื่อกัน error
                                        if (isNaN(amount_receipt_move_out)) {
                                            amount_receipt_move_out = 0;
                                        }

                                        if (amount_receipt_move_out < 0) {
                                            console.log('ยอดติดลบ');
                                            // เช่น เปลี่ยนสีข้อความให้เป็นแดง
                                            return Swal.fire('ยอดต้องไม่ติดลบ', '', 'warning');
                                        }

                                        Swal.fire({
                                            title: 'ยืนยันการดำเนินการ?',
                                            text: 'คุณต้องการ บันทึกใบเสร็จย้ายออก หรือไม่?',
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
                                                $.ajax({
                                                    url: '/room/save-move-out-receipt',
                                                    type: 'POST',
                                                    data: $(this).serialize(),
                                                    success: function(response) {
                                                        if(response == true){
                                                            get_move_out();
                                                            calculateTotal()
                                                            calculate_2Price()
                                                            loadData(page);
                                                            summary();
                                                            Swal.fire({
                                                                        title: 'บันทึกใบเสร็จย้ายออกเรียบร้อยแล้ว',
                                                                        icon: 'success',
                                                                        timer: 1500, // ตั้งเวลาเป็น 1500 มิลลิวินาที (1.5 วินาที)
                                                                        timerProgressBar: true, 
                                                                        showConfirmButton: false,
                                                                        customClass: {
                                                                            title: 'custom-title', // กำหนดคลาสให้กับ title
                                                                        },
                                                                    });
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
                                    $('#form_edit_deposit_refund').on('submit', function(event) { // บันทึก รายการคืนเงินประกัน
                                        event.preventDefault(); // ป้องกันการส่งฟอร์มปกติ
                                        if(!this.checkValidity()) {
                                            // ถ้าฟอร์มไม่ถูกต้อง
                                            this.reportValidity();
                                            return console.log('ฟอร์มไม่ถูกต้อง');
                                        }
                                        // var amount_receipt_move_out = parseFloat($('#amount_receipt_move_out').html());

                                        // // ถ้าไม่ใช่ตัวเลข ให้ตั้งค่าเป็น 0 เพื่อกัน error
                                        // if (isNaN(amount_receipt_move_out)) {
                                        //     amount_receipt_move_out = 0;
                                        // }

                                        // if (amount_receipt_move_out < 0) {
                                        //     console.log('ยอดติดลบ');
                                        //     // เช่น เปลี่ยนสีข้อความให้เป็นแดง
                                        //     return Swal.fire('ยอดต้องไม่ติดลบ', '', 'warning');
                                        // }

                                        Swal.fire({
                                            title: 'ยืนยันการดำเนินการ?',
                                            text: 'คุณต้องการ บันทึกรายการคืนเงิน หรือไม่?',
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
                                                $.ajax({
                                                    url: '/room/update-deposit-refund',
                                                    type: 'POST',
                                                    data: $(this).serialize(),
                                                    success: function(response) {
                                                        if(response == true){
                                                            get_move_out();
                                                            calculateTotal()
                                                            calculate_2Price()
                                                            loadData(page);
                                                            summary();
                                                            Swal.fire({
                                                                        title: 'บันทึกรายการคืนเงินเรียบร้อยแล้ว',
                                                                        icon: 'success',
                                                                        timer: 1500, // ตั้งเวลาเป็น 1500 มิลลิวินาที (1.5 วินาที)
                                                                        timerProgressBar: true, 
                                                                        showConfirmButton: false,
                                                                        customClass: {
                                                                            title: 'custom-title', // กำหนดคลาสให้กับ title
                                                                        },
                                                                    });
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
                                    $('#form_bad_debt_bill').on('submit', function(event) { // บันทึกรายการหนี้สูญ ผู้เช่าหนี้
                                        event.preventDefault(); // ป้องกันการส่งฟอร์มปกติ
                                        if(!this.checkValidity()) {
                                            // ถ้าฟอร์มไม่ถูกต้อง
                                            this.reportValidity();
                                            return console.log('ฟอร์มไม่ถูกต้อง');
                                        }
                                        var amount_receipt_move_out = parseFloat(($('#amount_bad_debt').text() || '').replace(/,/g, ''));

                                        // ถ้าไม่ใช่ตัวเลข ให้ตั้งค่าเป็น 0 เพื่อกัน error
                                        if (isNaN(amount_receipt_move_out)) {
                                            amount_receipt_move_out = 0;
                                        }

                                        if (amount_receipt_move_out < 0) {
                                            console.log('ยอดติดลบ');
                                            // เช่น เปลี่ยนสีข้อความให้เป็นแดง
                                            return Swal.fire('ยอดต้องไม่ติดลบ', '', 'warning');
                                        }

                                        Swal.fire({
                                            title: 'ยืนยันการดำเนินการ?',
                                            text: 'คุณต้องการ บันทึกรายการหนี้สูญ หรือไม่?',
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
                                                $.ajax({
                                                    url: '/room/save-move-out-bad-debt-bill',
                                                    type: 'POST',
                                                    data: $(this).serialize(),
                                                    success: function(response) {
                                                        if(response == true){
                                                            get_move_out();
                                                            setTimeout(() => {
                                                                showEscapes();
                                                                calculateTotal()
                                                                calculate_2Price()
                                                                loadData(page);
                                                                summary();
                                                            }, 1000);
                                                            Swal.fire({
                                                                        title: 'บันทึกรายการหนี้สูญเรียบร้อยแล้ว',
                                                                        icon: 'success',
                                                                        timer: 1500, // ตั้งเวลาเป็น 1500 มิลลิวินาที (1.5 วินาที)
                                                                        timerProgressBar: true, 
                                                                        showConfirmButton: false,
                                                                        customClass: {
                                                                            title: 'custom-title', // กำหนดคลาสให้กับ title
                                                                        },
                                                                    });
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
                                    
                                    
                                    function calculate_2Price() {
                                        let total = 0;

                                        $('#form-receipt-move-out-discount-table2 tbody tr').each(function () {
                                        // $('#discount-table2 tbody tr').each(function () {
                                            const priceInput = $(this).find('input[name="payment_list[price][]"]');
                                            const price = parseFloat(priceInput.val());

                                            if (!isNaN(price)) {
                                                // ถ้ามี class discount-value คือรายการส่วนลด (ลบ)
                                                if (priceInput.hasClass('form-price_increase')) {
                                                    total -= price;
                                                } else {
                                                    // รายการปกติ บวกเพิ่ม
                                                    total += price;
                                                }
                                            }
                                        });

                                        $('.total-price_2').text(
                                            total.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })
                                        );
                                    }
                                    var total_amount = 0;
                                    // setTimeout(() => {
                                    //     calculateTotal()
                                    // }, 2000);
                                    function calculateTotal() {
                                        let total = 0;

                                        // รวบรวมค่าปกติ
                                        document.querySelectorAll('.price_increase').forEach(input => {
                                            const value = parseFloat(input.value) || 0;
                                            total += value;
                                            // alert(value);
                                        });
                                        // alert(total);
                                        // ลบค่าที่เป็นส่วนลด
                                        document.querySelectorAll('.discount-value').forEach(input => {
                                            const value = parseFloat(input.value) || 0;
                                            total -= value; // คิดเป็นลบเสมอ
                                            // alert(value);
                                        });
                                        
                                        const formatted = total.toLocaleString('th-TH', { minimumFractionDigits: 2 });
                                        const amountText = document.querySelector('.amount');

                                        if (amountText) {

                                            // เปลี่ยนสีตามค่าบวกหรือลบ
                                            if (total < 0) {
                                                total = total*(-1);
                                                const formatted = total.toLocaleString('th-TH', { minimumFractionDigits: 2 });
                                                amountText.style.color = '#28c76f';
                                                amountText.textContent = `เก็บเงินผู้เช่าเพิ่ม ${formatted} บาท`;
                                            } else if (total > 0) {
                                                amountText.style.color = 'red';
                                                amountText.textContent = `ยอดเงินประกันคืนผู้เช่า ${formatted} บาท`;
                                            } else {
                                                amountText.style.color = ''; // default
                                            }
                                        }
                                        total_amount = total;
                                        // alert(total);
                                    }
                                    $(document).on('input', '.price_increase, .discount-value', function () {
                                        calculateTotal();
                                    });
                                </script>
                                <script>
                                    $('#payment_bill').on('submit', function(event) {
                                        event.preventDefault(); // ป้องกันการส่งฟอร์มปกติ
                                        if(!this.checkValidity()) {
                                            // ถ้าฟอร์มไม่ถูกต้อง
                                            this.reportValidity();
                                            return console.log('ฟอร์มไม่ถูกต้อง');
                                        }
                                        // แบ่งจ่าย: ต้องมีรายการ ยอด > 0 และไม่เกินยอดค้างชำระ
                                        if (typeof moveSplitValidate === 'function' && !moveSplitValidate()) {
                                            return;
                                        }
                                        // return alert(123);
                                        Swal.fire({
                                            title: 'ยืนยันการดำเนินการ?',
                                            text: 'คุณต้องการ ชำระเงิน หรือไม่?',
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
                                                    url: 'bill/payment_bill', // เปลี่ยน URL เป็นจุดหมายที่ต้องการ
                                                    type: 'POST',
                                                    data: formData,
                                                    processData: false,
                                                    contentType: false,
                                                    success: function(response) {
                                                        if(response == true){
                                                            // $('#invoice').modal('hide');
                                                            // summary();
                                                            loadData(page);
                                                            Swal.fire({
                                                                        title: 'ชำระเงินเรียบร้อยแล้ว',
                                                                        icon: 'success',
                                                                        timer: 1500, // ตั้งเวลาเป็น 1500 มิลลิวินาที (1.5 วินาที)
                                                                        timerProgressBar: true, 
                                                                        showConfirmButton: false,
                                                                        customClass: {
                                                                            title: 'custom-title', // กำหนดคลาสให้กับ title
                                                                        },
                                                                    });
                                                            get_move_out()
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
                                