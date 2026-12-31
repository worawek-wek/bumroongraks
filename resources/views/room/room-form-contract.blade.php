        {{-- อันนี้แหละ หน้า สัญญาเช่า -> Form ทำสัญญา --}}
        {{-- อันนี้แหละ หน้า สัญญาเช่า -> Form ทำสัญญา --}}
        {{-- อันนี้แหละ หน้า สัญญาเช่า -> Form ทำสัญญา --}}
        @php
            // "ทำสัญญาแล้วหรือยัง" — ใช้แทน room.status == 2 (ห้องเป็นมีผู้พักอาศัยตั้งแต่เช็คอิน ก่อนทำสัญญา)
            $contract_done = $contract_done ?? (bool) optional(optional($room)->occupancy)->contract;

            // ยอดค่าบริการ/ส่วนลด "ของห้องนี้" (ตั้งใน ตั้งค่า > ค่าบริการ/ส่วนลด > แก้ไขรายห้อง) — แต่ละห้องคิดไม่เท่ากันได้
            // ห้องที่ยังไม่ได้ตั้ง → ถอยไปใช้ราคากลางของบริการ/ส่วนลดนั้น
            $room_service_price  = \App\Models\RoomHasService::where('ref_room_id', optional($room)->id)->pluck('price', 'ref_service_id');
            $room_discount_price = \App\Models\RoomHasDiscount::where('ref_room_id', optional($room)->id)->pluck('price', 'ref_discount_id');
        @endphp
        {{-- ผู้เช่าที่ฟอร์มนี้กำลังแสดงอยู่ — ให้ JS sync dropdown "เลือกข้อมูลจากผู้เช่า" ให้ตรงกัน
             (ไม่ใส่ name เพื่อไม่ให้ชนกับ select name="ref_renter_id" ตอน submit) --}}
        <input type="hidden" id="contract_form_renter_id" value="{{ @$contract->renter_id ?? @$contract->ref_renter_id }}">
        {{-- ค่าตั้งต้นของการเตือน "ช่วงสัญญาทับการจองอื่น" (สคริปต์ท้ายไฟล์) --}}
        <input type="hidden" id="contract_overlap_cfg" data-url="{{ url('check-date-rent-room/'.optional($room)->id) }}" data-exclude="{{ optional($room)->ref_occupancy_id }}">

        {{-- โหลด jQuery เฉพาะตอนหน้ายังไม่มี (เช่น include ก่อน inc_js) — ห้ามโหลดซ้ำตอนเข้า modal ผ่าน AJAX (ทับ $ ของหน้า → plugin/สคริปต์กลาง inc_js เช่นแก้ select2 เลื่อนไม่ได้ ไม่ทำงาน) --}}
        <script>window.jQuery || document.write('<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></scr'+'ipt>');</script>
        <link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css" rel="stylesheet" />
        <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
        <link rel="stylesheet" href="assets/vendor/libs/bootstrap-datepicker/bootstrap-datepicker.css" />
        
        <script src="assets/vendor/libs/bootstrap-datepicker/bootstrap-datepicker.js"></script>

        <div class="col-sm-5">
            <label for="exampleFormControlInput1" class="form-label">ชื่อผู้เข้าพัก</label>
            {{-- แสดงคำนำหน้า + ชื่อ + นามสกุล; ส่งคำนำหน้าไปแยกใน hidden เพื่อให้ฝั่งบันทึกตัดออกก่อน split ชื่อ/นามสกุล --}}
            <input type="hidden" name="prefix" value="{{ @$contract->prefix }}">
            <input type="text" name="name" class="form-control" id="exampleFormControlInput1" placeholder="" value="{{ trim((@$contract->prefix ? $contract->prefix.' ' : '').(@$contract->full_name ?? '')) }}" />
        </div>
        <div class="col-sm-7">
            <label for="exampleFormControlInput2" class="form-label">ที่อยู่ผู้เข้าพัก</label>
            <input type="text" name="address" class="form-control" id="exampleFormControlInput2" placeholder="" value="{{ @$contract->contracts_address ?? optional($contract)->fullThaiAddress() }}" />
        </div>
        <div class="col-sm-6">
            <label for="exampleFormControlInput3" class="form-label">เบอร์โทรผู้เข้าพัก</label>
            <input type="text" name="phone" class="form-control" id="exampleFormControlInput3" placeholder="" value="{{ @$contract->phone }}" />
        </div>
        <div class="col-sm-6">
            <label for="exampleFormControlInput4" class="form-label">หมายเลขบัตรประชาชน/Passport ผู้เข้าพัก</label>
            <input type="text" name="id_card_number" class="form-control" id="exampleFormControlInput4" placeholder="" value="{{ @$contract->id_card_number }}" />
        </div>
        <div class="col-sm-6">
            @include('room.partials.id-card-image-field', [
                'renter_image' => @$contract->id_card_image,
                'uid' => 'contract',
            ])
        </div>
        @php $isDaily = optional(optional($room)->occupancy)->booking_type == 1; @endphp
        <div class="col-sm-12">
            <div class="row g-2">
                <div class="col-sm-4">
                    <label for="contract_date" class="form-label">วันที่ทำสัญญา</label>
                    <input type="text" name="contract_date" class="form-control" placeholder="" id="contract_date" required autocomplete="off" value="{{ @$contract->contract_date != '' ? date('d/m/Y', strtotime($contract->contract_date)) : date('d/m/Y', strtotime(@$contract->start_stay_date)); }}"/>
                </div>
                <div class="col-sm-4">
                    <label for="period" class="form-label">ระยะเวลาสัญญา({{ $isDaily ? 'วัน' : 'เดือน' }})</label>
                    <input type="number" name="period" class="form-control" placeholder="" value="{{ @$contract->period }}" required id="period"/>
                </div>
                <div class="col-sm-4">
                    <label for="contract_end_date" class="form-label">วันที่สิ้นสุดสัญญา </label>
                    <input type="text" name="contract_end_date" class="form-control" placeholder="" id="contract_end_date" required autocomplete="off" value="{{ date('d/m/Y', strtotime(@$contract->end_stay_date ?? @$contract->contract_end_date)) }}"/>
                </div>
            </div>
        </div>
        <div></div>
        @if (!$contract_done)
        <table class="table table-detail table-bordered mb-4" id="discount-table">
            <tbody>
                {{-- ค่าเช่าแยกตามรายการในหน้าตั้งค่าค่าเช่าห้อง (ค่าเช่าห้อง + รายการค่าเช่าของสาขา) --}}
                @foreach ($room->rent_breakdown as $rent_row)
                    <tr>
                        <td>{{ $rent_row['name'] }}{{ $loop->first ? ' (Room rate)' : '' }}</td>
                        <td class="text-end" width="18%">
                            {{ number_format($rent_row['price']) }}
                            @if ($loop->first)
                                {{-- ยอดรวมค่าเช่าทั้งหมด ใช้คำนวณยอดรวมของฟอร์ม --}}
                                <input type="hidden" id="room-rent" value="{{ $room->monthly_rent }}">
                            @endif
                        </td>
                    </tr>
                @endforeach
        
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
                                        value="{{ (float) ($room_service_price[$ser2->id] ?? $ser2->price) }}"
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
                                        value="{{ (float) ($room_discount_price[$dis2->id] ?? $dis2->price) }}"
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
{{-- ห้ามโหลด jQuery ซ้ำใน partial นี้ (ถูกโหลดด้วย AJAX เข้า modal ผังห้อง) — เดิมมี <script src="jquery-3.6.0"> ทับ window.$ ของหน้า
     ทำให้ plugin (select2/datepicker) หาย → script ของแท็บสัญญาที่โหลดทีหลังพังที่ .select2() → เลือกโอนเงินแล้วช่องแนบสลิปไม่ขึ้นจนกว่าจะรีเฟรช --}}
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
    
    // ส่วนลดอื่น ๆ: กรอกจำนวนเงินแล้วต้องกรอกชื่อรายการ (และกลับกัน) — ทั้งแถวว่าง = ไม่ใช้ ไม่บังคับ
    function syncDiscountOtherRequired($item) {
        var $title = $item.find('input[name$="[title]"]');
        var $amount = $item.find('input[name$="[security_discount_other]"]');
        var hasTitle = $.trim($title.val()) !== '';
        var hasAmount = $.trim($amount.val()) !== '' && parseFloat($amount.val()) !== 0;
        var isAdded = $item.find('.remove-discount_other').length > 0; // แถวที่กดเพิ่มเอง = บังคับกรอกเสมอ (เดิม)
        $title.prop('required', isAdded || hasAmount);
        $amount.prop('required', isAdded || hasTitle);
        $title[0].setCustomValidity(hasAmount && !hasTitle ? 'กรุณากรอกรายการค่าส่วนลดอื่น ๆ' : '');
        $amount[0].setCustomValidity(hasTitle && !hasAmount ? 'กรุณากรอกจำนวนเงินส่วนลด' : '');
    }
    $('#discount_other-list').on('input change', 'input', function () {
        syncDiscountOtherRequired($(this).closest('.discount_other-item'));
    });
    $('#discount_other-list .discount_other-item').each(function () { syncDiscountOtherRequired($(this)); });

    // ลบแถวส่วนลดอื่น ๆ ที่กดเพิ่มเกิน (เดิมไม่มี handler → กดลบไม่ได้ และช่อง required ว่างทำให้บันทึกสัญญาไม่ได้)
    $('#discount_other-list').on('click', '.remove-discount_other', function () {
        $(this).closest('.discount_other-item').remove();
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
        <div class="col-sm-12">
            <div class="form-check">
                <input type="hidden" name="contract[1][use_start_living_meter]" value="0" />
                <input type="checkbox" class="form-check-input" id="use_start_living_meter" name="contract[1][use_start_living_meter]" value="1" {{ (int) (@$contract->use_start_living_meter ?? 1) === 1 ? 'checked' : '' }} />
                <label class="form-check-label" for="use_start_living_meter">ใช้เลขมิเตอร์แรกเข้าในการคำนวณบิล</label>
                <small class="text-muted d-block">ติ๊ก = ใช้เลขมิเตอร์(เข้าพัก)ด้านล่างเป็นเลขตั้งต้น • ไม่ติ๊ก = ใช้เลขมิเตอร์ปัจจุบันของห้อง (เลขสุดท้ายของผู้เช่าคนก่อน)</small>
            </div>
        </div>
        <div class="col-sm-6">
            <label for="water_meter_start_living" class="form-label">เลขมิเตอร์น้ำประปา(เข้าพัก)*</label>
            <input type="number" name="contract[1][water_meter_start_living]" class="form-control" id="water_meter_start_living" placeholder="" value="{{ (int) (@$contract->water_meter_start_living ?? $meter->water_unit) }}" step="1" min="0" oninput="this.value=this.value.replace(/[^0-9]/g,'')" />
        </div>
        <div class="col-sm-6">
            <label for="electricity_meter_start_living" class="form-label">เลขมิเตอร์ค่าไฟ(เข้าพัก)*</label>
            <input type="number" name="contract[1][electricity_meter_start_living]" class="form-control" id="electricity_meter_start_living" placeholder="" required value="{{ (int) (@$contract->electricity_meter_start_living ?? $meter->electricity_unit) }}" step="1" min="0" oninput="this.value=this.value.replace(/[^0-9]/g,'')" />
        </div>
        <div class="col-sm-12">
            <label for="" class="form-label">หมายเหตุ</label>
            <textarea name="remark" class="form-control"></textarea>
        </div>
        
<!-- JavaScript คำนวณรวม -->
<script>
    // คำนวณวันที่เริ่มต้นเมื่อเอกสารโหลดเสร็จ
    if (typeof updateContractDateTo === 'function') { updateContractDateTo(); }

    function initContractFormScript() {
        // หน้า check-in-detail include ฟอร์มนี้ก่อน inc_js → ฟอร์มโหลด jQuery (CDN) ของตัวเอง แล้วผูกปฏิทินไว้กับ jQuery ตัวนั้น
        // จากนั้น inc_js โหลด jQuery ใหม่ทับ $ → ถ้าใช้ $ ปัจจุบัน จะมองไม่เห็นปฏิทิน (data/event อยู่คนละตัว)
        // = เลือกวันจากปฏิทินแล้วไม่คำนวณ และ sync ปฏิทินวันสิ้นสุดไม่ได้ → ใช้ jQuery ตัวที่ init ปฏิทิน (contractDpJq)
        const jq = window.contractDpJq || $;
        const contractDateField = jq('#contract_date');
        const periodField = jq('#period');
        const contractDateToField = jq('#contract_end_date');

        // ใช้ on('input') เพื่อให้ตอบสนองทันทีที่พิมพ์
        // เลือกวันจากปฏิทินยิง change/changeDate ไม่ใช่ input → ต้องดักด้วย ไม่งั้นแก้วันที่เริ่มสัญญาแล้ววันสิ้นสุดไม่ตาม
        // namespace .calcEnd + off ก่อน กันผูกซ้ำเมื่อ initContractFormScript ถูกเรียกหลายรอบ
        contractDateField.off('.calcEnd').on('input.calcEnd change.calcEnd changeDate.calcEnd', updateContractDateTo);
        periodField.off('.calcEnd').on('input.calcEnd change.calcEnd', updateContractDateTo);

        function updateContractDateTo() {
            const contractDate = contractDateField.val();
            const periodVal = parseInt(periodField.val(), 10);
            const isDaily = {{ $isDaily ? 'true' : 'false' }};

            if (contractDate && periodVal && !isNaN(periodVal)) {
                const dateParts = contractDate.split('/');
                const contractDateObject = new Date(dateParts[2], dateParts[1] - 1, dateParts[0]);

                const endDateObject = new Date(contractDateObject);
                if (isDaily) {
                    // ✅ รายวัน: วันสิ้นสุด = วันเริ่ม + (จำนวนวัน - 1) ตามสูตรระบบ
                    endDateObject.setDate(endDateObject.getDate() + (periodVal - 1));
                } else {
                    // ✅ รายเดือน: บวกตามจำนวนเดือน (เดือนชนเดือน)
                    var __day = endDateObject.getDate(); // บวกเดือนแบบไม่ล้น: 31/01 + 1 เดือน = 28/02 (ไม่ใช่ 03/03)
                    endDateObject.setMonth(endDateObject.getMonth() + periodVal);
                    if (endDateObject.getDate() !== __day) endDateObject.setDate(0);
                }

                // 🔧 ปรับให้ "วันก่อนหน้า" ถ้าต้องการให้นับสิ้นสุดก่อนวันเริ่ม 1 วัน
                // endDateObject.setDate(endDateObject.getDate() - 1);

                // แปลงเป็น dd/mm/yyyy
                const day = String(endDateObject.getDate()).padStart(2, '0');
                const month = String(endDateObject.getMonth() + 1).padStart(2, '0');
                const year = endDateObject.getFullYear();

                contractDateToField.val(`${day}/${month}/${year}`);
                // sync ปฏิทินให้เปิดมาที่วันที่คำนวณ (val() อย่างเดียวปฏิทินยังจำวันนี้)
                // update แบบไม่ส่ง argument ไม่ยิง change → ไม่วนกลับมาคำนวณซ้ำ
                if (contractDateToField.data('datepicker')) {
                    contractDateToField.datepicker('update');
                }
            }
        }

        updateContractDateTo(); // คำนวณค่าตอนเริ่ม
    }

</script>

<script>
    // เตือนทันทีเมื่อช่วงสัญญาทับการจองอื่นของห้อง (เช่นมีจองซ้อนรออยู่) — server เช็คซ้ำตอนบันทึก (insert/update_contract)
    // partial นี้ถูกโหลดซ้ำผ่าน AJAX และโหลด jQuery ใหม่ทุกรอบ → $(document).off() ของ jQuery ตัวใหม่ลบ handler ของตัวเก่าไม่ได้ (เคยเด้งซ้ำ 4 ครั้ง)
    // จึง bind ด้วย native listener "ครั้งเดียวต่อหน้า" (ธง window) แล้วอ่านห้อง/การเข้าพักจาก #contract_overlap_cfg ของฟอร์มล่าสุด
    window.contractOverlapState = window.contractOverlapState || { timer: null, lastKey: '' };
    window.contractOverlapState.lastKey = ''; // ฟอร์มเพิ่งโหลดใหม่ → เริ่มนับใหม่
    if (!window.contractOverlapBound) {
        window.contractOverlapBound = true;
        var contractOverlapIds = ['contract_date', 'period', 'contract_end_date'];
        var onContractDateChange = window.contractOverlapOnChange = function (e) {
            if (!e.target || contractOverlapIds.indexOf(e.target.id) === -1) return;
            var st = window.contractOverlapState;
            clearTimeout(st.timer);
            st.timer = setTimeout(function () { // รอให้ updateContractDateTo คำนวณวันสิ้นสุดก่อน
                var cfg = document.getElementById('contract_overlap_cfg');
                var start = (document.getElementById('contract_date') || {}).value;
                var end = (document.getElementById('contract_end_date') || {}).value;
                if (!cfg || !start || !end) return;
                var key = cfg.dataset.url + '|' + start + '|' + end;
                if (key === st.lastKey) return; // ช่วงเดิม ไม่ต้องเตือนซ้ำ
                st.lastKey = key;
                var q = new URLSearchParams({ start_date: start, end_date: end, exclude_occupancy_id: cfg.dataset.exclude || '' });
                fetch(cfg.dataset.url + '?' + q.toString(), { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
                    .then(function (r) { return r.json(); })
                    .then(function (res) {
                        if (res && res.status === false) {
                            Swal.fire({ title: 'ช่วงสัญญาทับการจองอื่น', html: res.message, icon: 'warning' });
                        }
                    })
                    .catch(function () {});
            }, 600);
        };
        document.addEventListener('input', onContractDateChange);
        document.addEventListener('change', onContractDateChange);
    }
    // datepicker ยิง change ผ่าน jQuery (ไม่ถึง native listener) — bind ซ้ำได้ไม่เป็นไร เพราะ timer ใช้ร่วมกัน (debounce เหลือครั้งเดียว)
    $(document).off('change.contractOverlap').on('change.contractOverlap', '#contract_date, #contract_end_date', function (e) {
        window.contractOverlapOnChange(e);
    });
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
    $('#contract_end_date').datepicker({
            format: 'dd/mm/yyyy', // กำหนดรูปแบบวันที่
            autoclose: true,      // ปิด datepicker เมื่อเลือกวันที่
            todayHighlight: true  // ไฮไลต์วันที่ปัจจุบัน
        });
    // จำ jQuery ตัวที่ผูกปฏิทินไว้ — initContractFormScript ใช้ตัวนี้ (inc_js อาจโหลด jQuery ใหม่ทับ $ ภายหลัง)
    window.contractDpJq = jQuery;
    // ค่าที่คำนวณไว้ก่อน init ปฏิทิน → sync ให้ปฏิทินเปิดมาที่วันที่นั้น
    $('#contract_date, #contract_end_date').datepicker('update');
</script>
<script>
    // ซ่อน/แสดงช่องกรอกเลขมิเตอร์แรกเข้า ตามการติ๊ก "ใช้เลขมิเตอร์แรกเข้าในการคำนวณบิล"
    // ไม่ติ๊ก = ระบบใช้เลขมิเตอร์ย้ายออกของผู้เช่าคนก่อน ไม่ได้ใช้เลขที่กรอก → ซ่อนช่องไว้ (disable กัน required บล็อก)
    (function () {
        function toggleStartLivingMeterFields() {
            var checked = $('#use_start_living_meter').is(':checked');
            var $fields = $('#water_meter_start_living, #electricity_meter_start_living');
            $fields.prop('disabled', !checked);
            $fields.closest('.col-sm-6').toggle(checked);
        }
        $(document).off('change.startLivingMeter', '#use_start_living_meter')
                   .on('change.startLivingMeter', '#use_start_living_meter', toggleStartLivingMeterFields);
        toggleStartLivingMeterFields(); // ตั้งสถานะเริ่มต้นตอนโหลดฟอร์ม
    })();
</script>
