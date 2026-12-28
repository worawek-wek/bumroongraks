@php
    $permission_bill_edit = \App\Models\PermissionGroupHasUserBranch::where('ref_user_id', Auth::id())->where('ref_branch_id', session('branch_id'))->where('ref_permission_id', 32)->where('status', 0)->first();

    // ผู้เช่าหลักของห้อง = รายการแรก เพราะ query เรียง room_for_rents.id DESC มาแล้ว
    // ดึงข้อมูลลูกค้ามาใส่หัวบิลให้ตั้งแต่เปิดฟอร์ม ไม่ต้องรอให้ผู้ใช้เลือกจาก dropdown ก่อน
    // (ค่าที่เติมตรงกับที่ get_room_rental_move_out เคยยิง AJAX มาเติมให้ทุกช่อง)
    $default_renter = $renter->first();
    $default_name = $default_renter ? trim($default_renter->prefix.' '.$default_renter->name.' '.$default_renter->surname) : '';
    $default_address = $default_renter ? $default_renter->fullThaiAddress() : '';
    $default_phone = $default_renter->phone ?? '';
    $default_id_card = $default_renter->id_card_number ?? '';

    // บิลที่บันทึกไว้แล้วต้องชนะค่า default เสมอ ไม่งั้นข้อมูลที่แก้ไว้จะโดนทับ
    $selected_renter_id = null;
    if (@$invoice) {
        $selected_renter_id = $renter->firstWhere('room_for_rents_id', $invoice->ref_room_for_rent_id)->id ?? null;
    }
    if (!$selected_renter_id) {
        $selected_renter_id = $default_renter->id ?? null;
    }
@endphp
            @csrf
            <input type="hidden" name="invoice_id" value="{{ @$invoice->id }}">
            <input name="ref_room_for_rent_id" type="hidden" value="{{ $invoice->ref_room_for_rent_id ?? $room->room_for_rent_main->id }}">
            <input name="ref_room_id" type="hidden" value="{{ $invoice->ref_room_id ?? $room->id }}">
            <input name="ref_contract_id" type="hidden" value="{{ $invoice->ref_contract_id ?? optional($contract)->id }}">
            <input name="ref_occupancy_id" type="hidden" value="{{ $invoice->ref_occupancy_id ?? ($room->ref_occupancy_id ?? optional($contract)->ref_occupancy_id) }}">
            <div class="row g-2 pt-1"
            @if($permission_bill_edit)
                style="pointer-events: none;  /* ปิดคลิก */
                        opacity: 0.6;          /* ให้ดูจางลง */
                        cursor: not-allowed;   /* เปลี่ยนเมาส์เป็นรูปห้าม */"
            @endif>
                <div class="p-2">
                    <label class="mb-1 text-black"><i class="ti ti-license text-main mb-1"></i> รายละเอียดหัวบิล</label>
                        <select name="ref_renter_id" id="select-renter" class="select-renter" onchange="get_room_rental_move_out(this.value)" required>
                            @if (!$selected_renter_id)
                                <option selected disabled hidden value="no">เลือกข้อมูลจากผู้เช่า</option>
                            @endif
                            @foreach ($renter as $rent)
                                <option value="{{ $rent->id }}" @if ($selected_renter_id == $rent->id) selected @endif>{{ $rent->prefix.' '.$rent->name.' '.$rent->surname }}</option>
                            @endforeach
                        </select>
                </div>
                <div class="col-sm-12">
                    <label for="renter_name" class="form-label">ชื่อผู้เข้าพัก</label>
                    <input type="text" name="name" class="form-control" id="renter_name" placeholder="ชื่อผู้เข้าพัก" value="{{ @$invoice->name ?: $default_name }}" />
                </div>
                <div class="col-sm-12">
                    <label for="renter_address" class="form-label">ที่อยู่ผู้เข้าพัก</label>
                    <input type="text" name="homeland" class="form-control" id="renter_address" placeholder="ที่อยู่ผู้เข้าพัก" value="{{ @$invoice->address ?: $default_address }}" />
                </div>
                <div class="col-sm-12">
                    <label for="renter_phone" class="form-label">เบอร์โทรผู้เข้าพัก</label>
                    <input type="text" name="phone" class="form-control" id="renter_phone" placeholder="เบอร์โทรผู้เข้าพัก" value="{{ @$invoice->phone ?: $default_phone }}" />
                </div>
                <div class="col-sm-12">
                    <label for="renter_id_card_number" class="form-label">หมายเลขบัตรประชาชน/Passport ผู้เข้าพัก</label>
                    <input type="text" name="id_card_number" class="form-control" id="renter_id_card_number" placeholder="หมายเลขบัตรประชาชน/Passport ผู้เข้าพัก" value="{{ @$invoice->id_card_number ?: $default_id_card }}" />
                </div>
            </div>
            <label class="mt-4 text-black" style="font-weight: 500;font-size: large;" for="">
                รายการชำระเงิน
            </label>
            {{-- <table class="table table-bordered mt-2 table-detail" id="discount-table2" --}}
            <table class="table table-bordered mt-2 table-detail" id="form-receipt-move-out-discount-table2"
            @if($permission_bill_edit)
                style="pointer-events: none;  /* ปิดคลิก */
                        opacity: 0.6;          /* ให้ดูจางลง */
                        cursor: not-allowed;   /* เปลี่ยนเมาส์เป็นรูปห้าม */"
            @endif>
                <thead>
                    <tr>
                        <th>รายการ</th>
                        <th width="35%" class="text-end">จำนวนเงิน (บาท)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($invoice?->payment_list ?? [] as $key => $payment_list_item_4)
                        <tr {{ $payment_list_item_4->discount == 1 ? "class=bg-lob" : "" ; }}>
                            <td>
                                <input name="payment_list[title][]" type="text" class="form-control payment_list_title" placeholder="หัวข้อรายการ" value="{{ $payment_list_item_4->title }}" required>
                            </td>
                            <td class="text-end gap-1">
                                <div class="d-flex">
                                    <input type="number" name="payment_list[price][]" class="form-control me-2 {{ $payment_list_item_4->discount == 1 ? "form-price_increase" : "form-discount-value" ; }} calculate_2" value="{{ $payment_list_item_4->price }}" placeholder="จำนวนเงิน" max="" oninput="calculate_2Price()" required>
                                    <input type="hidden" name="payment_list[discount][]" value="{{ $payment_list_item_4->discount }}">
                                    <button type="button" class="btn btn-sm btn-danger btn-remove-row">ลบ</button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td>
                                <input name="payment_list[title][]" type="text" class="form-control payment_list_title" placeholder="หัวข้อรายการ" required>
                            </td>
                            <td class="text-end">
                                <div class="d-flex">
                                    <input type="number" name="payment_list[price][]" class="form-control form-discount-value calculate_2 me-2" value="" placeholder="จำนวนเงิน" max="" oninput="calculate_2Price()" required>
                                    <input type="hidden" name="payment_list[discount][]" value="0">
                                    <button type="button" class="btn btn-sm btn-danger btn-remove-row">ลบ</button>
                                </div>
                            </td>
                        </tr>

                    @endforelse
                </tbody>
                <tfoot>
                    <tr>
                        <th>รวม</th>
                        <th class="text-end mb-0 fw-bold total-price_2" id="amount_receipt_move_out">
                            0
                        </th>
                    </tr>
                </tfoot>
            </table>
            
            <div class="col-sm-12 mt-2">
                <label for="renter_remark" class="form-label">หมายเหตุ</label>
                <textarea name="remark" class="form-control" id="renter_remark" placeholder="หมายเหตุ">{{ @$invoice->remark }}</textarea>
            </div>

        <div class="mt-4 text-end col-12"
        @if($permission_bill_edit)
                style="pointer-events: none;  /* ปิดคลิก */
                        opacity: 0.6;          /* ให้ดูจางลง */
                        cursor: not-allowed;   /* เปลี่ยนเมาส์เป็นรูปห้าม */"
            @endif>
            
            <button
                    id="add_meter"
                    style="padding-right: 14px;padding-left: 14px;"
                    class="btn btn-sm buttons-collection btn-info waves-effect waves-light me-2"
                    tabindex="0" aria-controls="DataTables_Table_0"
                    type="button" aria-haspopup="dialog"
                    aria-expanded="false"
                    onclick="editMeter()"
                    >
                <span>
                <i class="ti ti-plus"></i> ค่าน้ำ-ค่าไฟฟ้าสุดท้าย</span>
            </button>
            <button
                    id="add_discount"
                    style="padding-right: 14px;padding-left: 14px;"
                    class="btn btn-sm buttons-collection btn-danger waves-effect waves-light me-2"
                    tabindex="0" aria-controls="DataTables_Table_0"
                    type="button" aria-haspopup="dialog"
                    aria-expanded="false">
                <span>
                <i class="ti ti-plus"></i> เพิ่มส่วนลด</span>
            </button>
            <button
                    id="add_expenses"
                    style="padding-right: 14px;padding-left: 14px;"
                    class="btn btn-sm buttons-collection btn-warning waves-effect waves-light me-2"
                    tabindex="0" aria-controls="DataTables_Table_0"
                    type="button" aria-haspopup="dialog"
                    aria-expanded="false">
                <span>
                <i class="ti ti-plus"></i> เพิ่มรายการ</span>
            </button>
            <button 
                    style="padding-right: 14px;padding-left: 14px;"
                    class="btn buttons-collection btn-success waves-effect waves-light me-2"
                    tabindex="0" aria-controls="DataTables_Table_0"
                    type="submit" aria-haspopup="dialog"
                    aria-expanded="false">
                <span>
                <i class="fa fa-save me-1 fa-lg my-2"></i> บันทึกใบเสร็จ</span>
            </button>
        </div>
            <style>
                .bg-lob {
                    background-color: rgb(252 228 228);   
                }
            </style>
            <script>

                function addRow(title = '', price = '', isDiscount = 0) {
                    // alert(isDiscount);
                    const discountClass = isDiscount ? 'form-price_increase' : 'form-discount-value';
                    const trBackground = isDiscount ? 'bg-lob' : '';

                    const html = `
                        <tr class="${trBackground}">
                            <td>
                                <input name="payment_list[title][]" type="text" class="form-control payment_list_title" placeholder="หัวข้อรายการ" value="${title}" required>
                            </td>
                            <td class="text-end gap-1">
                                <div class="d-flex">
                                    <input type="number" name="payment_list[price][]" class="form-control calculate_2 me-2 ${discountClass}" value="${price}" placeholder="จำนวนเงิน" oninput="calculate_2Price()" required>
                                    <input type="hidden" name="payment_list[discount][]" value="${isDiscount}">
                                    <button type="button" class="btn btn-sm btn-danger btn-remove-row">ลบ</button>
                                </div>
                            </td>
                        </tr>`;
                    $('#form-receipt-move-out-discount-table2 tbody').append(html);
                    // $('#discount-table2 tbody').append(html);
                    calculate_2Price();
                }

                // กดเพิ่มส่วนลด
                $('#add_discount').click(() => addRow('ส่วนลด', '', 1));

                // กดเพิ่มรายการปกติ
                $('#add_expenses').click(() => addRow('', '', 0));

                // กดเพิ่มรายการค่าน้ำค่าไฟฟ้าสุดท้าย
                function addWaterElectric() {
                    
                    $.ajax({
                        url: 'meter/get-expenses-water-ele/{{ $room->id }}', // เปลี่ยน URL เป็นจุดหมายที่ต้องการ
                        type: 'get',
                        data: $(this).serialize(),
                        success: function(response) {
                            // if(response == true){
                                // alert(123);
                                // ดึงค่ามิเตอร์น้ำ
                                const waterOld = parseFloat(document.querySelector('.water-old')?.value) || 0;
                                const waterNew = parseFloat(document.querySelector('.water-new')?.value) || 0;
                                const waterUsed = Math.max(waterNew - waterOld, 0);
                                const waterPricePerUnit = response.water_baht_per_unit; // ใส่ราคาต่อหน่วยจริง
                                const waterPrice = waterUsed * waterPricePerUnit;

                                // ดึงค่ามิเตอร์ไฟฟ้า
                                const electricOld = parseFloat(document.querySelector('.electric-old')?.value) || 0;
                                const electricNew = parseFloat(document.querySelector('.electric-new')?.value) || 0;
                                const electricUsed = Math.max(electricNew - electricOld, 0);
                                const electricPricePerUnit = response.ele_baht_per_unit; // ใส่ราคาต่อหน่วยจริง
                                const electricPrice = electricUsed * electricPricePerUnit;

                                    $.ajax({
                                        url: '/meter/unit-rate/{{ $room->id }}',
                                        type: 'GET',
                                        success: function(response) {
                                            
                                            const waterPricePerUnit = response.water_baht_per_unit; // ใส่ราคาต่อหน่วยจริง
                                            const waterPrice = waterUsed * waterPricePerUnit;

                                            const electricPricePerUnit = response.ele_baht_per_unit; // ใส่ราคาต่อหน่วยจริง
                                            // มิเตอร์ไฟ 3 เฟส (ตั้งค่าหอพัก > ข้อมูลหอพัก): หน่วยที่คิดเงิน = หน่วยหน้าปัด x ตัวคูณ
                                            const eleMult = parseInt(response.ele_multiplier, 10) > 1 ? parseInt(response.ele_multiplier, 10) : 1;
                                            const electricBilled = electricUsed * eleMult;
                                            const electricPrice = electricBilled * electricPricePerUnit;
                                            // 3 เฟส: เลขหน้าปัดไม่คูณ คูณเฉพาะหน่วยที่ใช้ เช่น (40 - 22 = 720 ยูนิต)
                                            const electricText = `${electricNew} - ${electricOld} = ${electricBilled} ยูนิต`;

                                            var modalEl = document.getElementById('move-out-edit-meter');
                                            var modalInstance = bootstrap.Modal.getInstance(modalEl); // <-- ดึง instance ที่เปิดอยู่
                                            if (modalInstance) {
                                                modalInstance.hide(); // <-- ซ่อน modal ที่เปิดอยู่จริง
                                            }
                                            // เพิ่มรายการลงในตาราง (ปลายทางขึ้นกับฟอร์มที่เปิด modal: ใบเสร็จย้ายออก หรือ หนี้สูญ)
                                            const _meterAddRow = window.__meterAddRow || addRow;
                                            // แสดงรายการค่าน้ำ/ค่าไฟฟ้าเสมอ แม้หน่วยที่ใช้จะเป็น 0 (ยอด 0 บาท)
                                            _meterAddRow(`ค่าน้ำ (${waterNew} - ${waterOld} = ${waterUsed} ยูนิต)`, waterPrice.toFixed(2), 0);
                                            _meterAddRow(`ค่าไฟฟ้า (${electricText})`, electricPrice.toFixed(2), 0);

                                        },
                                        error: function (xhr) {
                                            if (xhr.responseJSON && xhr.responseJSON.errors) {
                                                Swal.fire('เกิดข้อผิดพลาด', '', 'error');
                                                console.error('เกิดข้อผิดพลาด:', xhr);
                                            }
                                        }
                                    });
                            // }
                        },
                        error: function(error) {
                            Swal.fire('เกิดข้อผิดพลาด', '', 'error');
                            console.error('เกิดข้อผิดพลาด:', error);
                        }
                    });
                }

                // ลบแถวรายการ
                $(document).on('click', '.btn-remove-row', function () {
                    $(this).closest('tr').remove();
                    calculate_2Price();
                });

                // คำนวณราคาเมื่อพิมพ์ค่า
                $(document).on('input', '.calculate_2', function () {
                    calculate_2Price();
                });

                // เรียกคำนวณตอนโหลดหน้า
                $(document).ready(function () {
                    calculate_2Price();

                    new TomSelect("#select-renter", {
                        create: false,      // ไม่ให้พิมพ์เพิ่มเอง
                        maxItems: 1,        // จำกัดให้เลือกได้ 1 ค่า
                        allowEmptyOption: true, // แสดง option แรกที่ไม่มีค่า (เช่น "-- กรุณาเลือก --")
                        sortField: {
                            field: "text",
                            direction: "asc"
                        }
                    });
                    
                });
            </script>