{{-- โหลด jQuery เฉพาะตอนหน้ายังไม่มี (เช่น include ก่อน inc_js) — ห้ามโหลดซ้ำตอนเข้า modal ผ่าน AJAX (ทับ $ ของหน้า → plugin/สคริปต์กลาง inc_js เช่นแก้ select2 เลื่อนไม่ได้ ไม่ทำงาน) --}}
<script>window.jQuery || document.write('<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></scr'+'ipt>');</script>
<link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.css" rel="stylesheet">
<!-- ก่อน </body> -->
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
@csrf
<input type="hidden" name="type" value="1">
<div class="modal-body">
    <div class="row g-3">
        <div class="col-sm-12">
            <label for="exampleFormControlInput1" class="form-label">รายละเอียด <span class="text-danger">*</span></label>
            <input name="label" type="text" class="form-control" id="exampleFormControlInput1" placeholder="รายละเอียด" />
        </div>
        {{-- <div class="col-sm-12">
            <label for="exampleFormControlInput1" class="form-label">จำนวนเงิน (บาท) <span class="text-danger">*</span></label>
            <input name="amount" type="text" class="form-control" id="exampleFormControlInput1" placeholder="จำนวนเงิน" />
        </div> --}}
        <div class="col-sm-6">
            <label for="bs-datepicker-format-2" class="form-label">วันที่ <span class="text-danger">*</span></label>
            <input name="date" type="text" class="form-control datepicker" id="bs-datepicker-format-2" placeholder="วันที่" autocomplete="off"/>
        </div>
        {{-- <div class="col-sm-6">
            <label for="C" class="form-label">หมวดหมู่ <span class="text-danger">*</span></label>
            <select name="ref_category_id" id="C" class="select2 form-select form-select-lg" data-allow-clear="true">
                @foreach ($category as $cate)
                    @if ($cate->type == 1)
                        <option value="{{$cate->id}}">{{$cate->name}}</option>
                    @endif
                @endforeach
            </select>
        </div> --}}
        <div class="col-sm-12">
            <label for="selectRoomIncome" class="form-label">รายรับของห้อง <span class="text-danger">*</span></label>
            <select name="ref_room_id" id="selectRoomIncome" onchange="get_room_rental(this.value)" data-allow-clear="true">
                @foreach ($room as $r)
                        <option value="{{$r->room_for_rent_main->id ?? 0}}">{{$r->name}}</option>
                @endforeach
            </select>
        </div>
        <input type="hidden" id="ref_renter_id" name="ref_renter_id">
        <b class="mt-4"><i class="tf-icons ti ti-calculator text-main ti-xl" style="margin-right: 10px;"></i>ใบเสร็จรับเงิน</b>
        <div class="col-sm-12">
            <label for="exampleFormControlInput1" class="form-label">ชื่อบริษัท/ชื่อลูกค้า</label>     
            <input class="form-control" name="name" type="text" id="renter_name" placeholder="ชื่อบริษัท/ชื่อลูกค้า" />
        </div>
        <div class="col-sm-12">
            <label for="exampleFormControlInput1" class="form-label">รายละเอียดที่อยู่</label>
            <input class="form-control" name="address" type="text" id="renter_address" placeholder="รายละเอียดที่อยู่" />
        </div>
        <div class="col-sm-6">
            <label for="exampleFormControlInput1" class="form-label">เลขประจำตัวผู้เสียภาษี</label>
            <input class="form-control" name="id_card_number" type="text" id="renter_id_card_number" placeholder="เลขประจำตัวผู้เสียภาษี" />
        </div>
        <div class="col-sm-6">
            <label for="exampleFormControlInput1" class="form-label">สำนักงาน/สาขาที่อยู่</label>
            <input class="form-control" name="branch" type="text" placeholder="สำนักงาน/สาขาที่อยู่" />
        </div>
        <div class="col-sm-12">
            <label for="exampleFormControlInput1" class="form-label">หมายเลขโทรศัพท์</label>
            <input class="form-control" name="phone" type="text" id="renter_phone" placeholder="หมายเลขโทรศัพท์" />
        </div>
        <b class="mt-4"><i class="tf-icons ti ti-calculator text-main ti-xl" style="margin-right: 10px;"></i>รายการชำระเงิน</b>
        <div class="col-sm-12">
            <table class="table table-bordered" id="discount-table">
                <thead>
                    <tr>
                        <th>รายการ</th>
                        <th class="text-end">จำนวนเงิน (บาท)</th>
                    </tr>
                </thead>
                <tbody>
                    <tr style="background-color: rgb(255, 240, 225);">
                        <td><input class="form-control" name="payment_sd_list[title][]" type="text" placeholder="หัวข้อรายการ" required /></td>
                        <td class="text-end">
                            <input class="form-control calculate" name="payment_sd_list[price][]"  oninput="calculatePrice()" type="number" placeholder="จำนวนเงิน"/>
                            <input type="hidden" name="payment_sd_list[discount][]" value='0'>
                        </td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr>
                        <th>รวม</th>
                        <th class="text-end mb-0 fw-bold total-price">
                        </th>
                    </tr>
                </tfoot>
            </table>
        </div>
        <div class="col-sm-8">
        </div>
        <div class="mt-4 text-end col-12">
            <button
                    id="add_discount"
                    style="padding-right: 14px;padding-left: 14px;"
                    class="btn btn-sm buttons-collection btn-label-danger waves-effect waves-light me-2"
                    tabindex="0" aria-controls="DataTables_Table_0"
                    type="button" aria-haspopup="dialog"
                    aria-expanded="false">
                <span>
                <i class="ti ti-plus"></i> เพิ่มส่วนลด</span>
            </button>
            <button
                    id="add_expenses"
                    style="padding-right: 14px;padding-left: 14px;"
                    class="btn btn-sm buttons-collection btn-label-warning waves-effect waves-light me-2"
                    tabindex="0" aria-controls="DataTables_Table_0"
                    type="button" aria-haspopup="dialog"
                    aria-expanded="false">
                <span>
                <i class="ti ti-plus"></i> เพิ่มรายการ</span>
            </button>
        </div>
        <b class="mt-4"><i class="tf-icons ti ti-currency-dollar text-main ti-xl" style="margin-right: 10px;"></i>รายละเอียดการชำระเงิน</b>
            <div class="row g-3 px-4 mt-0">
                <div class="col-sm-12">
                
                {{-- <div id="paymentChanel_Res2"> --}}
                    <div class="col-sm-6 mb-2">
                        <label for="payment_date">วันที่ชำระเงิน</label>
                        <input type="text" name="payment_date" class="form-control datepicker" id="payment_date" autocomplete="off" value="{{date('d/m/Y')}}"/>
                    </div>
                {{-- </div> --}}
                <div class="mt-3">
                    <label for="exampleFormControlInput31" class="form-label">วิธีการชำระเงิน</label>
                </div>
                <div class="col-sm-11 mt-3">
                    <input name="payment_channel" class="form-check-input me-1 reservation_payment_channel" type="radio" id="reservation_payByCash" value="1" checked>
                    <label class="form-check-label" for="reservation_payByCash"> เงินสด </label>
                </div>

                <div class="col-sm-11 mt-3">
                    <input name="payment_channel" class="form-check-input me-1 reservation_payment_channel" type="radio" id="reservation_payByTransfer" value="2">
                    <label class="form-check-label" for="reservation_payByTransfer"> โอนเงิน </label>
                </div>

                <!-- แสดงเมื่อเลือก โอนเงิน -->
                <div id="paymentChanel_Res" class="mt-3 px-4" style="display:none;">
                    <div class="col-sm-6 mb-2">
                        <label>เลือกบัญชีธนาคาร</label><span class="text-danger"> *</span>
                        <select class="mb-2" name="ref_bank_id" id="exampleFormControlSelect1">
                            @foreach ($bank as $r_bank)
                                <option value="{{ $r_bank->id }}">{{ $r_bank->bank.' '.$r_bank->bank_account_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-3 mb-2">
                        <label for="transfer_time">เวลาโอนเงิน</label>
                        <input type="time" name="transfer_time" class="form-control" placeholder="" id="transfer_time" autocomplete="off"/>
                    </div>
                    {{-- <div class="col-sm-6 mb-2">
                        <label for="payment_date2">วันที่โอนเงิน</label><span class="text-danger"> *</span>
                        <input type="text" name="payment_date2" class="form-control" placeholder="" id="payment_date2" autocomplete="off" value="{{date('d/m/Y')}}" required/>
                    </div> --}}
                    <div class="col-sm-10 mt-3" id="incomeFormSlipBox">
                        <label for="evidence_of_money_transfer">แนบหลักฐานการโอน</label>
                        <input type="file" name="evidence_of_money_transfer" class="form-control mb-2" id="evidence_of_money_transfer" accept="image/*">
                        <div class="preview-container">
                            <img id="preview1" src="" alt="Preview 1" style="display: none; width:30%">
                        </div>
                        
                    </div>
                </div>

                <div class="col-sm-11 mt-3">
                    <input name="payment_channel" class="form-check-input me-1 reservation_payment_channel" type="radio" id="defaultRadioqq3" value="3"> 
                    <label class="form-check-label" for="defaultRadioqq3"> บัตรเครดิต </label>
                </div>
                <div class="col-sm-11 mt-3">
                    <input name="payment_channel" class="form-check-input me-1 reservation_payment_channel" type="radio" id="defaultRadioqq4" value="4"> 
                    <label class="form-check-label" for="defaultRadioqq4"> Agoda </label>
                </div>
                {{-- เลือก Agoda / Expedia / Airbnb → ช่องแนบหลักฐานถูกย้ายมาไว้ใต้ตัวเลือกนั้น (บังคับแนบ) --}}
                <div id="incomeFormSlipAgoda" class="px-4" style="display:none;"></div>
                <div class="col-sm-11 mt-3">
                    <input name="payment_channel" class="form-check-input me-1 reservation_payment_channel" type="radio" id="defaultRadioqq5" value="5"> 
                    <label class="form-check-label" for="defaultRadioqq5"> Expedia </label>
                </div>
                <div class="col-sm-11 mt-3">
                    <input name="payment_channel" class="form-check-input me-1 reservation_payment_channel" type="radio" id="defaultRadioqq6" value="6"> 
                    <label class="form-check-label" for="defaultRadioqq6"> Airbnb </label>
                </div>
                {{-- /////////// --}}
            </div>
        </div>
        <div class="col-sm-12">
            <label for="exampleFormControlInput1" class="form-label">หมายเหตุ</label>
            <textarea class="form-control" name="remark" type="text" placeholder="หมายเหตุ"></textarea>
        </div>
    </div>
</div>
<div class="modal-footer rounded-0 justify-content-center">
    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">ปิด</button>
    <button type="submit" class="btn btn-main">บันทึก</button>
</div>

<script>
    document.getElementById('add_discount').addEventListener('click', function() {
        const tableBody = document.querySelector('#discount-table tbody');
        const newRow = document.createElement('tr');
        newRow.style.backgroundColor = 'rgb(252 228 228)'; // Set background color
        
        newRow.innerHTML = `
            <td>
                <input name="payment_sd_list[title][]" type="text" class="form-control" placeholder="หัวข้อส่วนลด" required />
            </td>
            <td class="text-end">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <input name="payment_sd_list[price][]" type="number" class="form-control calculate discount_price" oninput="calculatePrice()" placeholder="จำนวนเงิน" required style="flex: 1;" autocomplete=off/>
                    <input type="hidden" name="payment_sd_list[discount][]" value='1'>
                    <button type="button" class="btn btn-danger btn-sm remove-row">ลบ</button>
                </div>
            </td>
        `;
        
        tableBody.appendChild(newRow);
        addRemoveEvent(newRow);
    });

    document.getElementById('add_expenses').addEventListener('click', function() {
        const tableBody = document.querySelector('#discount-table tbody');
        const newRow = document.createElement('tr');
        newRow.style.backgroundColor = 'rgb(255 240 225)'; // Set background color
        
        newRow.innerHTML = `
            <td>
                <input name="payment_sd_list[title][]" type="text" class="form-control" placeholder="หัวข้อรายการ" required />
            </td>
            <td class="text-end">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <input name="payment_sd_list[price][]" type="number" class="form-control calculate add_expenses_price" oninput="calculatePrice()" placeholder="จำนวนเงิน" required style="flex: 1;" autocomplete=off/>
                    <input type="hidden" name="payment_sd_list[discount][]" value='0'>
                    <button type="button" class="btn btn-danger btn-sm remove-row">ลบ</button>
                </div>
            </td>
        `;
        
        tableBody.appendChild(newRow);
        addRemoveEvent(newRow);
    });

    function addRemoveEvent(row) {
        row.querySelector('.remove-row').addEventListener('click', function() {
            row.remove();
            calculatePrice();
        });
    }

    $('.reservation_payment_channel').on('change', function() {
        const paymentChannel = $('.reservation_payment_channel:checked').val();

        // Agoda(4) / Expedia(5) / Airbnb(6) ต้องแนบหลักฐาน → ย้ายช่องแนบไปไว้ใต้ตัวเลือกที่เลือก (สคริปต์กลางใน inc_js บังคับ required ให้)
        if (['4', '5', '6'].indexOf(paymentChannel) !== -1) {
            $('#incomeFormSlipAgoda').insertAfter($('.reservation_payment_channel:checked').closest('div')).append($('#incomeFormSlipBox')).show();
        } else {
            $('#paymentChanel_Res').append($('#incomeFormSlipBox'));
            $('#incomeFormSlipAgoda').hide();
        }

        if (paymentChannel === '2') {
            // แสดงช่องโอนเงิน
            $('#paymentChanel_Res').show();
            $('#paymentChanel_Res2').hide();

            // ใส่ required
            $('#ref_bank_id').attr('required', true);
            $('#payment_date2').attr('required', true);
        } else {
            // แสดงช่องเงินสด
            $('#paymentChanel_Res').hide();
            $('#paymentChanel_Res2').show();

            // เอา required ออก
            $('#ref_bank_id').removeAttr('required');
            $('#payment_date2').removeAttr('required');
        }
    });
    
    // ให้รันตอนโหลดหน้าด้วย (กรณีมีค่า checked อยู่แล้ว)
    $(document).ready(function() {
        $('.reservation_payment_channel:checked').trigger('change');
    });
    
    $('.datepicker').datepicker({
        format: 'dd/mm/yyyy', // กำหนดรูปแบบวันที่
        autoclose: true,      // ปิด datepicker เมื่อเลือกวันที่
        todayHighlight: true  // ไฮไลต์วันที่ปัจจุบัน
    });

    setTimeout(() => {
        new TomSelect("#selectRoomIncome", {
                create: false,
                maxItems: 1,
                allowEmptyOption: true,
                sortField: { field: "text", direction: "asc" }
            });
        new TomSelect("#exampleFormControlSelect1", {
                create: false,
                maxItems: 1,
                allowEmptyOption: true,
                sortField: { field: "text", direction: "asc" }
            });
    }, 2000);
</script>