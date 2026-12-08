@php
    $permission_bill_edit = \App\Models\PermissionGroupHasUserBranch::where('ref_user_id', Auth::id())->where('ref_branch_id', session('branch_id'))->where('ref_permission_id', 32)->where('status', 0)->first();
@endphp
            @csrf
            <input type="hidden" name="invoice_id" value="{{ @$invoice->id }}">
            <input name="ref_room_for_rent_id" type="hidden" value="{{ $invoice->ref_room_for_rent_id ?? @$room_for_rent->id }}">
            <input name="ref_room_id" type="hidden" value="{{ $invoice->ref_room_id ?? $room->id }}">
            <input name="ref_contract_id" type="hidden" value="{{ $invoice->ref_contract_id ?? optional($contract)->id }}">
            <input name="ref_occupancy_id" type="hidden" value="{{ $invoice->ref_occupancy_id ?? ($room->ref_occupancy_id ?? optional($contract)->ref_occupancy_id) }}">
            <div class="row g-2 pt-1"
            @if($permission_bill_edit)
                style="pointer-events: none; opacity: 0.6; cursor: not-allowed;"
            @endif>
                <div class="col-sm-12">
                    <label for="bad_debt_name" class="form-label">ชื่อผู้เช่า (ผู้เป็นหนี้)</label>
                    <input type="text" name="name" class="form-control" id="bad_debt_name" placeholder="ชื่อผู้เช่า" value="{{ $invoice->name ?? (@$renter_main ? $renter_main->fullName() : '') }}" />
                </div>
                <div class="col-sm-12">
                    <label for="bad_debt_address" class="form-label">ที่อยู่ผู้เช่า</label>
                    <input type="text" name="homeland" class="form-control" id="bad_debt_address" placeholder="ที่อยู่ผู้เช่า" value="{{ $invoice->address ?? (@$renter_main ? $renter_main->fullThaiAddress() : '') }}" />
                </div>
                <div class="col-sm-12">
                    <label for="bad_debt_phone" class="form-label">เบอร์โทรผู้เช่า</label>
                    <input type="text" name="phone" class="form-control" id="bad_debt_phone" placeholder="เบอร์โทรผู้เช่า" value="{{ $invoice->phone ?? @$renter_main->phone }}" />
                </div>
                <div class="col-sm-12">
                    <label for="bad_debt_id_card" class="form-label">หมายเลขบัตรประชาชน/Passport ผู้เช่า</label>
                    <input type="text" name="id_card_number" class="form-control" id="bad_debt_id_card" placeholder="หมายเลขบัตรประชาชน/Passport ผู้เช่า" value="{{ $invoice->id_card_number ?? @$renter_main->id_card_number }}" />
                </div>
            </div>
            <label class="mt-4 text-black" style="font-weight: 500;font-size: large;" for="">
                รายการหนี้สูญ
            </label>
            <table class="table table-bordered mt-2 table-detail" id="bad-debt-table"
            @if($permission_bill_edit)
                style="pointer-events: none; opacity: 0.6; cursor: not-allowed;"
            @endif>
                <thead>
                    <tr>
                        <th>รายการ</th>
                        <th width="35%" class="text-end">จำนวนเงิน (บาท)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($invoice?->payment_list ?? [] as $payment_list_item)
                        <tr class="{{ $payment_list_item->discount == 1 ? 'bg-lob' : '' }}">
                            <td>
                                <input name="payment_list[title][]" type="text" class="form-control" placeholder="หัวข้อรายการ" value="{{ $payment_list_item->title }}" required>
                            </td>
                            <td class="text-end">
                                <div class="d-flex">
                                    <input type="number" step="1" min="0" name="payment_list[price][]" class="form-control me-2 calculate_bad_debt" value="{{ (int) $payment_list_item->price }}" placeholder="จำนวนเงิน" oninput="calculate_bad_debt_total()" required>
                                    <input type="hidden" name="payment_list[discount][]" value="{{ $payment_list_item->discount }}">
                                    <input type="hidden" name="payment_list[bad_debt_rent_status][]" value="{{ $payment_list_item->bad_debt_rent_status ?? 0 }}">
                                    <button type="button" class="btn btn-sm btn-danger" onclick="badDebtRemoveRow(this)">ลบ</button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td>
                                <input name="payment_list[title][]" type="text" class="form-control" placeholder="หัวข้อรายการ" required>
                            </td>
                            <td class="text-end">
                                <div class="d-flex">
                                    <input type="number" step="1" min="0" name="payment_list[price][]" class="form-control me-2 calculate_bad_debt" value="" placeholder="จำนวนเงิน" oninput="calculate_bad_debt_total()" required>
                                    <input type="hidden" name="payment_list[discount][]" value="0">
                                    <input type="hidden" name="payment_list[bad_debt_rent_status][]" value="0">
                                    <button type="button" class="btn btn-sm btn-danger" onclick="badDebtRemoveRow(this)">ลบ</button>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr>
                        <th>รวม</th>
                        <th class="text-end mb-0 fw-bold" id="amount_bad_debt">0</th>
                    </tr>
                </tfoot>
            </table>

            <div class="col-sm-12 mt-2">
                <label for="bad_debt_remark" class="form-label">หมายเหตุ</label>
                <textarea name="remark" class="form-control" id="bad_debt_remark" placeholder="หมายเหตุ">{{ @$invoice->remark }}</textarea>
            </div>

            <div class="mt-4 text-end col-12"
            @if($permission_bill_edit)
                style="pointer-events: none; opacity: 0.6; cursor: not-allowed;"
            @endif>
                <button type="button" style="padding-right: 14px;padding-left: 14px;"
                        class="btn btn-sm buttons-collection btn-info waves-effect waves-light me-2"
                        onclick="badDebtEditMeter()">
                    <span><i class="ti ti-plus"></i> ค่าน้ำ-ค่าไฟฟ้าสุดท้าย</span>
                </button>
                <button type="button" style="padding-right: 14px;padding-left: 14px;"
                        class="btn btn-sm buttons-collection btn-danger waves-effect waves-light me-2"
                        onclick="badDebtAddRow('ส่วนลด', '', 1)">
                    <span><i class="ti ti-plus"></i> เพิ่มส่วนลด</span>
                </button>
                <button type="button" style="padding-right: 14px;padding-left: 14px;"
                        class="btn btn-sm buttons-collection btn-warning waves-effect waves-light me-2"
                        onclick="badDebtAddRow('', '', 0)">
                    <span><i class="ti ti-plus"></i> เพิ่มรายการ</span>
                </button>
                <button type="submit" style="padding-right: 14px;padding-left: 14px;"
                        class="btn buttons-collection btn-success waves-effect waves-light me-2">
                    <span><i class="fa fa-save me-1 fa-lg my-2"></i> บันทึกรายการหนี้สูญ</span>
                </button>
            </div>
            <style>
                #bad-debt-table .bg-lob { background-color: rgb(252 228 228); }
            </style>
            <script>
                function calculate_bad_debt_total() {
                    let total = 0;
                    document.querySelectorAll('#bad-debt-table tbody tr').forEach(function (tr) {
                        const priceEl = tr.querySelector('input[name="payment_list[price][]"]');
                        const discEl = tr.querySelector('input[name="payment_list[discount][]"]');
                        const price = parseFloat((priceEl ? priceEl.value : '').toString().replace(/,/g, '')) || 0;
                        if (discEl && discEl.value == 1) {
                            total -= price;
                        } else {
                            total += price;
                        }
                    });
                    document.getElementById('amount_bad_debt').innerText =
                        total.toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 0 });
                }

                function badDebtRemoveRow(btn) {
                    $(btn).closest('tr').remove();
                    calculate_bad_debt_total();
                }

                function badDebtAddRow(title = '', price = '', isDiscount = 0) {
                    const trClass = isDiscount ? 'bg-lob' : '';
                    const html = `
                        <tr class="${trClass}">
                            <td>
                                <input name="payment_list[title][]" type="text" class="form-control" placeholder="หัวข้อรายการ" value="${title}" required>
                            </td>
                            <td class="text-end">
                                <div class="d-flex">
                                    <input type="number" step="1" min="0" name="payment_list[price][]" class="form-control me-2 calculate_bad_debt" value="${price}" placeholder="จำนวนเงิน" oninput="calculate_bad_debt_total()" required>
                                    <input type="hidden" name="payment_list[discount][]" value="${isDiscount}">
                                    <input type="hidden" name="payment_list[bad_debt_rent_status][]" value="0">
                                    <button type="button" class="btn btn-sm btn-danger" onclick="badDebtRemoveRow(this)">ลบ</button>
                                </div>
                            </td>
                        </tr>`;
                    $('#bad-debt-table tbody').append(html);
                    calculate_bad_debt_total();
                }

                function badDebtEditMeter() {
                    // เปิด modal มิเตอร์เดิม (prefill ค่าน้ำ-ค่าไฟจาก editMeter) แล้วตั้งปลายทางเป็นตารางหนี้สูญ
                    if (typeof editMeter === 'function') {
                        editMeter();
                    }
                    window.__meterAddRow = badDebtAddRow;
                }

                calculate_bad_debt_total();
            </script>
