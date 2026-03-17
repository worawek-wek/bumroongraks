        {{-- อันนี้แหละ หน้า สัญญาเช่า -> Form ทำสัญญา --}}
        {{-- อันนี้แหละ หน้า สัญญาเช่า -> Form ทำสัญญา --}}
        {{-- อันนี้แหละ หน้า สัญญาเช่า -> Form ทำสัญญา --}}
        <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
        <link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css" rel="stylesheet" />
        <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
        <link rel="stylesheet" href="assets/vendor/libs/bootstrap-datepicker/bootstrap-datepicker.css" />
        
        <script src="assets/vendor/libs/bootstrap-datepicker/bootstrap-datepicker.js"></script>

        <div class="col-sm-5">
            <label for="exampleFormControlInput1" class="form-label">ชื่อผู้เข้าพัก</label>
            <input type="text" name="name" class="form-control" id="exampleFormControlInput1" placeholder="" value="{{ @$contract->renter?->fullName() ?? $contract->fullName() }}" />
        </div>
        <div class="col-sm-7">
            <label for="exampleFormControlInput2" class="form-label">ที่อยู่ผู้เข้าพัก</label>
            <input type="text" name="address" class="form-control" id="exampleFormControlInput2" placeholder="" value="{{ @$contract->contracts_address ?? $contract->fullThaiAddress() }}" />
        </div>
        <div class="col-sm-6">
            <label for="exampleFormControlInput3" class="form-label">เบอร์โทรผู้เข้าพัก</label>
            <input type="text" name="phone" class="form-control" id="exampleFormControlInput3" placeholder="" value="{{ @$contract->phone }}" />
        </div>
        <div class="col-sm-6">
            <label for="exampleFormControlInput4" class="form-label">หมายเลขบัตรประชาชนผู้เข้าพัก</label>
            <input type="text" name="id_card_number" class="form-control" id="exampleFormControlInput4" placeholder="" value="{{ @$contract->id_card_number }}" />
        </div>
        <div class="col-sm-6">
            <label for="contract_date" class="form-label">วันที่ทำสัญญา</label>
            <input type="text" name="contract_date" class="form-control" placeholder="" id="contract_date" required autocomplete="off" value="{{ @$contract->contract_date != '' ? date('d/m/Y', strtotime($contract->contract_date)) : date('d/m/Y', strtotime(@$contract->start_stay_date)); }}"/>
        </div>
        <div class="col-sm-6">
            <label class="form-label">ระยะเวลาสัญญา(เดือน)</label>
            <input type="number" name="period" class="form-control" placeholder="" value="{{ @$contract->period }}" required id="period"/>
        </div>
        <div class="col-sm-6">
            <label for="contract_end_date" class="form-label">วันที่สิ้นสุดสัญญา </label>
            <input type="text" name="contract_end_date" class="form-control" placeholder="" id="contract_end_date" required autocomplete="off" value="{{ date('d/m/Y', strtotime(@$contract->end_stay_date ?? @$contract->contract_end_date)) }}"/>
        </div>
        <div></div>
        @if (@$room->status != 2)
        <table class="table table-detail table-bordered mb-4" id="discount-table">
            <tbody>
                <tr>
                    <td>ค่าเช่าห้อง (Room rate)</td>
                    <td class="text-end" width="18%">
                        {{ number_format($room->rent) }}
                        <input type="hidden" id="room-rent" value="{{ $room->rent }}">
                    </td>
                </tr>
        
                <tr>
                    <td class="align-top">
                        <div class="row">
                            <div class="col-sm-12">
                                <label class="form-label" style="margin-bottom: 12px;">ค่าบริการ</label>
                            </div>
                            @foreach ($service as $ser)
                                <div class="col-sm-12">
                                    <input 
                                        name="ref_service_id[]"
                                        type="checkbox" 
                                        class="form-check-input mb-3" 
                                        id="service_checkbox_{{ $ser->id }}" 
                                        value="{{ $ser->id }}" 
                                        @if (in_array($ser->id, $room_has_service)) checked @endif
                                        oninput="calculateTotal()"
                                    >
                                    <label class="custom-option-header" for="service_checkbox_{{ $ser->id }}">
                                        <span class="h6 mb-0">&nbsp;{{ $ser->name }}</span>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    </td>
                    
                    <td class="text-end">
                        <label class="form-label"> &nbsp; </label>
                            @foreach ($service as $ser2)
                                {{-- <div class="col-sm-12"> --}}

                                    <input 
                                        name="service_price[{{$ser2->id}}]"
                                        type="number" 
                                        class="form-control text-end" 
                                        id="service_price_{{ $ser2->id }}" 
                                        value="{{ (int) $ser2->price }}" 
                                        oninput="calculateTotal()"
                                        readonly
                                    >
                                {{-- </div> --}}
                            @endforeach
                    </td>
                </tr>
                <tr>
                    <td class="align-top">
                        <div class="row">
                            <div class="col-sm-12">
                                <label class="form-label" style="margin-bottom: 12px;">ส่วนลด</label>
                            </div>
                            @foreach ($discount as $dis)
                                <div class="col-sm-12">
                                    <input 
                                        name="ref_discount_id[]"
                                        type="checkbox" 
                                        class="form-check-input mb-3" 
                                        id="discount_checkbox_{{ $dis->id }}" 
                                        value="{{ $dis->id }}" 
                                        @if (in_array($dis->id, $room_has_discount)) checked @endif
                                        oninput="calculateTotal()"
                                    >
                                    <label class="custom-option-header" for="discount_checkbox_{{ $dis->id }}">
                                        <span class="h6 mb-0">&nbsp;{{ $dis->name }}</span>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    </td>
                    
                    <td class="text-end">
                        <label class="form-label"> &nbsp; </label>
                            @foreach ($discount as $dis2)
                                {{-- <div class="col-sm-12"> --}}

                                    <input 
                                        name="discount_price[{{$dis2->id}}]"
                                        type="number" 
                                        class="form-control text-end" 
                                        id="discount_price_{{ $dis2->id }}" 
                                        value="{{ (int) $dis2->price }}" 
                                        oninput="calculateTotal()"
                                        readonly
                                    >
                                {{-- </div> --}}
                            @endforeach
                    </td>
                </tr>
            <tfoot>
                <tr>
                    <th>รวม</th>
                    <th class="text-end fw-bold" id="total-price">0</th>
                </tr>
            </tfoot>
        </table>
        <script>
            function calculateTotal() {
                let total = 0;
                
                // ดึงค่าเช่าห้อง
                const roomRent = parseFloat(document.getElementById('room-rent').value) || 0;
                total += roomRent;
            
                // เช็คค่าบริการ
                @foreach ($service as $ser)
                    const checkbox{{ $ser->id }} = document.getElementById('service_checkbox_{{ $ser->id }}');
                    const price{{ $ser->id }} = parseFloat(document.getElementById('service_price_{{ $ser->id }}').value.replace(/,/g, '')) || 0;
            
                    if (checkbox{{ $ser->id }} && checkbox{{ $ser->id }}.checked) {
                        total += price{{ $ser->id }};
                    }
                @endforeach
            
                // เช็คส่วนลด (ลบออก)
                @foreach ($discount as $dis)
                    const discountCheckbox{{ $dis->id }} = document.getElementById('discount_checkbox_{{ $dis->id }}');
                    const discountPrice{{ $dis->id }} = parseFloat(document.getElementById('discount_price_{{ $dis->id }}').value.replace(/,/g, '')) || 0;
            
                    if (discountCheckbox{{ $dis->id }} && discountCheckbox{{ $dis->id }}.checked) {
                        total -= discountPrice{{ $dis->id }}; // <<<<< ลบลดราคาออก
                    }
                @endforeach
            
                // แสดงผลรวม
                document.getElementById('total-price').textContent = total.toLocaleString();
            }
            
            // เรียกครั้งแรกตอนเปิดหน้า
            calculateTotal();
            </script>
        <!-- ✅ ชุดที่ 2 : ค่าใช้จ่ายอื่น ๆ -->
        <div class="row" id="discount_other-list">
            <div class="col-md-12 discount_other-item mb-2">
                <div class="row">
                    <div class="col-md-6">
                        <label class="form-label">รายการค่าส่วนลดอื่น ๆ</label>
                        <input type="text" name="contract[1][discount_other][0][title]" class="form-control" placeholder="รายการค่าส่วนลดอื่น ๆ" />
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">จำนวนเงิน (บาท)</label>
                        <input type="number" name="contract[1][discount_other][0][security_discount_other]" class="form-control" placeholder="จำนวนเงิน (บาท)" />
                    </div>
                </div>
            </div>
        </div>

        <!-- ปุ่มเพิ่มรายการค่าใช้จ่ายอื่น -->
        <div class="col-sm-12 text-end mb-3">
            <button type="button" id="add_discount_other" class="btn btn-sm btn-danger">
                <i class="ti ti-plus"></i> เพิ่มส่วนลดอื่น ๆ
            </button>
        </div>

        <!-- Container ที่จะเก็บรายการเงินประกัน -->
        <div class="row" id="deposit-list">
            <div class="col-md-12 deposit-item mb-2">
                <input type="hidden" name="contract[1][deposit][0][title]" class="form-control" required value="เงินประกันห้อง" />
                <div class="col-md-12">
                    <label class="form-label">เงินประกันห้อง (บาท)</label>
                    <input type="number" name="contract[1][deposit][0][security_deposit]" class="form-control" placeholder="เงินประกันห้อง (บาท)" required />
                </div>
            </div>
        </div>
            <!-- ปุ่มเพิ่มรายการ -->
        <div class="col-sm-12 text-end mb-3">
            <button type="button" id="add_expenses" class="btn btn-sm btn-warning">
                <i class="ti ti-plus"></i> เพิ่มรายการเงินประกัน
            </button>
        </div>
        <div></div>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
  $(document).ready(function () {
    let depositIndex = 1;
    let discount_otherIndex = 1;
    // กดเพิ่มรายการเงินประกันใหม่
    $('#add_expenses').on('click', function () {
      const html = `
        <div class="col-md-12 deposit-item mb-2">
          <div class="row">
            <div class="col-md-6">
              <label class="form-label">ชื่อรายการ</label>
              <input type="text" name="contract[1][deposit][${depositIndex}][title]" class="form-control" placeholder="เช่น เงินประกันคีย์การ์ด" required />
            </div>
            <div class="col-md-4">
              <label class="form-label">จำนวนเงิน (บาท)</label>
              <input type="number" name="contract[1][deposit][${depositIndex}][security_deposit]" class="form-control" required />
            </div>
            <div class="col-md-2 d-flex align-items-end">
              <button type="button" class="btn btn-label-danger waves-effect btn-sm remove-expense">
                ลบ
              </button>
            </div>
          </div>
        </div>
      `;
      $('#deposit-list').append(html);
      depositIndex++;
    });
      // ✅ เพิ่มส่วนลดอื่นๆ
    $('#add_discount_other').on('click', function () {
        const html = `
        <div class="col-md-12 discount_other-item mb-2">
            <div class="row">
            <div class="col-md-6">
                <label class="form-label">รายการค่าส่วนลดอื่น ๆ</label>
                <input type="text" name="contract[1][discount_other][${discount_otherIndex}][title]" class="form-control" placeholder="รายการค่าส่วนลดอื่น ๆ" required />
            </div>
            <div class="col-md-4">
                <label class="form-label">จำนวนเงิน (บาท)</label>
                <input type="number" name="contract[1][discount_other][${discount_otherIndex}][security_discount_other]" class="form-control" placeholder="จำนวนเงิน (บาท)" required />
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="button" class="btn btn-label-danger waves-effect btn-sm remove-discount_other">ลบ</button>
            </div>
            </div>
        </div>`;
        $('#discount_other-list').append(html);
        discount_otherIndex++;
    });

    // กดลบ
    $('#deposit-list').on('click', '.remove-expense', function () {
        $(this).closest('.deposit-item').remove();
    });
    
    $('#other-list').on('click', '.remove-other', function () {
        $(this).closest('.other-item').remove();
    });

  });
</script>

        <!-- Container where new items will be appended -->
        <div id="expenses-list"></div>

        <!-- Template for the new expense item (hidden by default) -->
        <div id="new-expense-template" style="display: none;">
            <div class="expense-row d-flex mb-2">
                <div class="col-sm-2">
                    <button
                        class="btn btn-sm buttons-collection btn-danger waves-effect waves-light me-2 remove-expense"
                        tabindex="0" aria-controls="DataTables_Table_0"
                        type="button" aria-haspopup="dialog"
                        aria-expanded="false">
                        <span>
                            <i class="ti ti-subtract"></i> ลบรายการ
                        </span>
                    </button>
                </div>
                <div class="col-sm-4 text-end me-2 d-flex align-items-center">
                    <input type="text" class="form-control" placeholder="รายละเอียด" />
                </div>
                <div class="col-sm-3 text-end me-2 d-flex align-items-center">
                    <input type="number" class="form-control" placeholder="จำนวนเงิน(บาท)" />
                </div>
                
            </div>
        </div>

        <div class="col-sm-6">
            <label for="deduction_booking_amount" class="form-label">ยอดยกจากค่าจองห้อง(บาท)</label>
            <input type="text" name="contract[1][deduction_booking_amount]" class="form-control" id="deduction_booking_amount" placeholder="" value="{{ @$contract->deposit }}" />
        </div>
        <div class="col-sm-6">
            <label for="deduction_booking_date" class="form-label">หักค่าจองห้องเมื่อวันที่</label>
            <input type="text" name="contract[1][deduction_booking_date]" class="form-control" id="deduction_booking_date" placeholder="" autocomplete="off" value="{{ @$contract->payment_received_date != null ? date('d/m/Y', strtotime($contract->payment_received_date)) : ''; }}"/>
        </div>
        <div class="col-sm-6">
            <label for="receipt_no" class="form-label">อ้างอิงจากใบเสร็จค่าจองเลขที่</label>
            <input type="text" name="contract[1][receipt_no]" class="form-control" id="receipt_no" placeholder="" value="{{ @$receipt->receipt_number }}"/>
        </div>
        @endif

        <div></div>
        <div class="col-sm-6">
            <label for="water_meter_start_living" class="form-label">เลขมิเตอร์น้ำประปา(เข้าพัก)*</label>
            <input type="number" name="contract[1][water_meter_start_living]" class="form-control" id="water_meter_start_living" placeholder="" value="{{ (int) @$contract->water_meter_start_living ?? (int) $meter->water_unit }}" step="1" min="0" />
        </div>
        <div class="col-sm-6">
            <label for="electricity_meter_start_living" class="form-label">เลขมิเตอร์ค่าไฟ(เข้าพัก)*</label>
            <input type="number" name="contract[1][electricity_meter_start_living]" class="form-control" placeholder="" required value="{{ (int) @$contract->electricity_meter_start_living ?? (int) $meter->electricity_unit }}" step="1" min="0" />
        </div>
        <div class="col-sm-12">
            <label for="" class="form-label">หมายเหตุ</label>
            <textarea name="remark" class="form-control"></textarea>
        </div>
        
<!-- JavaScript คำนวณรวม -->
<script>
    // คำนวณวันที่เริ่มต้นเมื่อเอกสารโหลดเสร็จ
    updateContractDateTo();

    function initContractFormScript() {
        const contractDateField = $('#contract_date');
        const periodField = $('#period');
        const contractDateToField = $('#contract_end_date');

        // ใช้ on('input') เพื่อให้ตอบสนองทันทีที่พิมพ์
        contractDateField.on('input', updateContractDateTo);
        periodField.on('input', updateContractDateTo);

        function updateContractDateTo() {
            const contractDate = contractDateField.val();
            const periodMonths = parseInt(periodField.val(), 10);

            if (contractDate && periodMonths && !isNaN(periodMonths)) {
                const dateParts = contractDate.split('/');
                const contractDateObject = new Date(dateParts[2], dateParts[1] - 1, dateParts[0]);

                // ✅ บวกเดือนตาม period (เดือนชนเดือน)
                const endDateObject = new Date(contractDateObject);
                endDateObject.setMonth(endDateObject.getMonth() + periodMonths);

                // 🔧 ปรับให้ "วันก่อนหน้า" ถ้าต้องการให้นับสิ้นสุดก่อนวันเริ่ม 1 วัน
                // endDateObject.setDate(endDateObject.getDate() - 1);

                // แปลงเป็น dd/mm/yyyy
                const day = String(endDateObject.getDate()).padStart(2, '0');
                const month = String(endDateObject.getMonth() + 1).padStart(2, '0');
                const year = endDateObject.getFullYear();

                contractDateToField.val(`${day}/${month}/${year}`);
            }
        }

        updateContractDateTo(); // คำนวณค่าตอนเริ่ม
    }

</script>

<script>
    $('#deduction_booking_date').datepicker({
        format: 'dd/mm/yyyy', // กำหนดรูปแบบวันที่
        autoclose: true,      // ปิด datepicker เมื่อเลือกวันที่
        todayHighlight: true  // ไฮไลต์วันที่ปัจจุบัน
    });
</script>
<script>
    $('#contract_date').datepicker({
            format: 'dd/mm/yyyy', // กำหนดรูปแบบวันที่
            autoclose: true,      // ปิด datepicker เมื่อเลือกวันที่
            todayHighlight: true  // ไฮไลต์วันที่ปัจจุบัน
        });
</script>
