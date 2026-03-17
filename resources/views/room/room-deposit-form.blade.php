<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
<link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css" rel="stylesheet" />
<script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
<link rel="stylesheet" href="assets/vendor/libs/bootstrap-datepicker/bootstrap-datepicker.css" />

<script src="assets/vendor/libs/bootstrap-datepicker/bootstrap-datepicker.js"></script>

<input name="ref_occupancy_id" type="hidden" value="{{ $contract->ref_occupancy_id }}">
<input name="ref_room_id" type="hidden" value="{{ $contract->ref_room_id }}">
<input name="ref_rent_bill_id" type="hidden" value="{{ $rent_bill->id }}">
<input name="ref_contract_id" type="hidden" value="{{ $contract->contract_id }}">
<input name="ref_renter_id" type="hidden" value="{{ $contract->renter_id }}">
<input name="ref_type_id" type="hidden" value="2">
<input name="amount" class="total-price" type="hidden">

<h4 class="text-center text-danger">ยอดค้างชำระเงินทั้งหมด&nbsp; <span class="">
    {{ number_format($contract->security_deposit+$rent_bill_room->total_amount) }}
    {{-- {{ number_format($invoice->room_for_rent->room->rent + $invoice->water_amount+$invoice->electricity_amount) }} --}}
    </span> &nbsp;บาท
</h4>
<div class="mb-3 pb-4" style="border: 1px solid #dbdade;padding: 15px 2px;">
    <div class="d-flex">
        <div class="flex-grow-1 ms-3 g-3 row">
            <b class="text-black">รูปแบบการชำระเงิน</b> <br>
                    {{-- <div class="col-sm-11">
                        <input name="payment_format" class="form-check-input me-1" type="radio" id="payfull2" value="1" @if (count($receipt_security_deposit) == 0)
                        checked
                        @else
                        disabled
                        @endif 
                        >
                        <label class="form-check-label" for="payfull2"> จ่ายเต็มจำนวน </label>
                    </div> --}}
                    <div class="col-sm-11">
                        <input name="payment_format" class="form-check-input me-1" type="radio" id="checksplit2" value="2" checked
                         {{-- @if (count($receipt_security_deposit) > 0)
                        checked
                        @endif --}}
                        > 
                        <label class="form-check-label" for="checksplit2"> จ่ายเต็มจำนวน </label>
                    </div>
                    <div class="col-sm-11" id="divsplit2"
                    {{-- @if (count($receipt_security_deposit) == 0)
                        style="display: none;"
                    @endif --}}
                    >
                        
                        <div class="mb-3" style="border: 1px solid #dbdade;padding: 15px 2px;">
                            <div class="d-flex">
                                <div class="flex-grow-1 ms-3">
                                <b class="text-black">รายละเอียดหัวบิล</b> <br>
                                    {{ $contract->full_name }} <br>
                                    เลขประจำตัวผู้เสียภาษี {{ $contract->id_card_number }} <br>
                                    โทร {{ $contract->phone }}
                                </div>
                            </div>
                        </div>
                        <table class="table table-detail border-dbdade" id="discount-table2">
                            <thead>
                                <tr>
                                    <th>รายการ</th>
                                    <th width="35%">จำนวนเงิน (บาท)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rent_bill->payment_list as $bill_list)
                                    <tr>
                                        <td>
                                            {{ $bill_list['title'] }}
                                            <input name="payment_list[title][]" type="hidden" value="{{ $bill_list['title'] }}">
                                        </td>
                                        <td class="text-end">
                                            @php
                                                $receipt_amount_total = $receipt_amount;
                                                if (count($receipt_security_deposit) == 0){
                                                    $receipt_amount_total = $contract->security_deposit;
                                                }
                                            @endphp
                                            {{-- {{ number_format($invoice->room_for_rent->room->rent) }} --}}
                                            <input type="number" name="payment_list[price][]" class="form-control calculateP" value="{{ (int) $bill_list['price'] }}" placeholder="จำนวนเงิน" max="{{ $receipt_amount_total }}" oninput="calculatePPrice()" readonly>
                                        </td>
                                    </tr>
                                @endforeach

                            </tbody>
                            <tfoot>
                                <tr>
                                    <th>รวม</th>
                                    <th class="text-end mb-0 fw-bold">
                                        {{ $receipt_amount_total }}
                                    </th>
                                </tr>
                            </tfoot>
                        </table>
                        <hr>
                        <div class="mb-3" style="border: 1px solid #dbdade;padding: 15px 2px;">
                            <div class="d-flex">
                                <div class="flex-grow-1 ms-3">
                                <b class="text-black">รายละเอียดหัวบิล</b> <br>
                                    {{ $contract->full_name }} <br>
                                    เลขประจำตัวผู้เสียภาษี {{ $contract->id_card_number }} <br>
                                    โทร {{ $contract->phone }}
                                </div>
                            </div>
                        </div>
                        <table class="table table-detail border-dbdade" id="discount-table2">
                            <thead>
                                <tr>
                                    <th>รายการ</th>
                                    <th width="35%">จำนวนเงิน (บาท)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rent_bill_room->payment_list as $rent_bill_room_list)
                                    @if ($rent_bill_room_list['discount'] == 0)
                                    <tr>
                                        <td>
                                            {{ $rent_bill_room_list['title'] }}
                                            <input name="rent_payment_list[title][]" type="hidden" value="{{ $rent_bill_room_list['title'] }}">
                                        </td>
                                        <td class="text-end">
                                            {{-- {{ number_format($invoice->room_for_rent->room->rent) }} --}}
                                            <input type="number" name="rent_payment_list[price][]" class="form-control calculateP" value="{{ $room->rent }}" placeholder="จำนวนเงิน" oninput="calculatePPrice()" readonly>
                                            <input name="rent_payment_list[discount][]" type="hidden" value="{{ $rent_bill_room_list['discount'] }}">
                                        </td>
                                    </tr>
                                    @else
                                    <tr style="background-color: #e6e6e6">
                                        <td>
                                            {{ $rent_bill_room_list['title'] }}
                                            <input name="rent_payment_list[title][]" type="hidden" value="หักจากค่าจองห้องพัก">
                                        </td>
                                        <td class="text-end">
                                            <input type="number" name="rent_payment_list[price][]" class="form-control calculateP discount_price" value="{{ (int) $rent_bill_room_list['price'] }}" placeholder="จำนวนเงิน" oninput="calculatePPrice()" readonly>
                                            <input name="rent_payment_list[discount][]" type="hidden" value="1">
                                        </td>
                                    </tr>
                                    @endif
                                @endforeach

                            </tbody>
                            <tfoot>
                                <tr>
                                    <th>รวม</th>
                                    <th class="text-end mb-0 fw-bold">
                                        {{ number_format($rent_bill_room->total_amount) }}
                                    </th>
                                </tr>
                            </tfoot>
                        </table>
                        
                        {{-- ////////////////////////////////////////////////// --}}
                        
                            <label class="mt-4" for="">หมายเหตุ</label>
                            <textarea class="form-control" name="remark"></textarea>
                        <div class="mt-4 text-end col-12">
                            {{-- <button
                                    id="add_discount2"
                                    style="padding-right: 14px;padding-left: 14px;"
                                    class="btn btn-sm buttons-collection btn-label-danger waves-effect waves-light me-2"
                                    tabindex="0" aria-controls="DataTables_Table_0"
                                    type="button" aria-haspopup="dialog"
                                    aria-expanded="false">
                                <span>
                                <i class="ti ti-plus"></i> เพิ่มส่วนลด</span>
                            </button> --}}
                            {{-- <button
                                    id="add_expenses2"
                                    style="padding-right: 14px;padding-left: 14px;"
                                    class="btn btn-sm buttons-collection btn-label-warning waves-effect waves-light me-2"
                                    tabindex="0" aria-controls="DataTables_Table_0"
                                    type="button" aria-haspopup="dialog"
                                    aria-expanded="false">
                                <span>
                                <i class="ti ti-plus"></i> เพิ่มรายการ</span>
                            </button> --}}
                        </div>
                        
                    {{-- <b>ยอดชำระเงินทั้งหมด&nbsp; <span class="total-price">{{ number_format($invoice->room_for_rent->room->rent + $invoice->water_amount+$invoice->electricity_amount) }}</span> &nbsp;บาท</b> --}}
                </div>
        </div>
    </div>
</div>

<div class="mb-3 pb-4" style="border: 1px solid #dbdade;padding: 15px 2px;">
    <div class="d-flex">
        <div class="flex-grow-1 ms-3 g-3 row">
            <b class="text-black">ช่องทางการชำระเงิน</b> <br>
            <div class="col-sm-11">
                <input name="payment_channel" class="form-check-input me-1 deposit_payment_channel" type="radio" id="payByCash" value="1" checked>
                <label class="form-check-label" for="payByCash"> เงินสด </label>
            </div>

            <div id="paymentChanel_2">
                <div class="col-sm-6 mb-2">
                    <label for="payment_date">วันที่ชำระเงิน</label>
                    <input type="text" name="payment_date" class="form-control" placeholder="" id="payment_date" autocomplete="off" value="{{date('d/m/Y')}}"/>
                </div>
            </div>

                <div class="col-sm-11">
                    <input name="payment_channel" class="form-check-input me-1 deposit_payment_channel" type="radio" id="payByTransfer" value="2">
                    <label class="form-check-label" for="payByTransfer"> โอนเงิน </label>
                </div>

            <!-- แสดงเมื่อเลือก โอนเงิน -->
            <div id="paymentChanel_" style="display:none;">
                <div class="col-sm-6 mb-2">
                    <label>เลือกบัญชีธนาคาร</label>
                    <select class="select2 form-select mb-2" name="ref_bank_id" id="exampleFormControlSelect1">
                        @foreach ($bank as $r_bank)
                            <option value="{{ $r_bank->id }}">{{ $r_bank->bank.' '.$r_bank->bank_account_name }}</option>
                        @endforeach
                    </select>
                </div>
                {{-- <div class="col-sm-3 mb-2">
                    <label for="transfer_time">เวลาโอนเงิน</label><span class="text-danger"> *</span>
                    <input type="time" name="transfer_time" class="form-control" placeholder="" id="transfer_time" autocomplete="off"/>
                </div> --}}
                <div class="col-sm-6 mb-2">
                    <label for="payment_date2">วันที่โอนเงิน</label><span class="text-danger"> *</span>
                    <input type="text" name="payment_date2" class="form-control" placeholder="" id="payment_date2" autocomplete="off" value="{{date('d/m/Y')}}" required/>
                </div>
                <div class="col-sm-10 mt-3">
                    <label for="evidence_of_money_transfer">แนบหลักฐานการโอน</label>
                    <input type="file" class="form-control mb-2" id="evidence_of_money_transfer" name="evidence_of_money_transfer" accept="image/*">
                    <div class="preview-container">
                        <img id="preview_evidence_of_money_transfer" src="" alt="Preview 1" style="display: none; width:30%">
                    </div>
                </div>
            </div>
            <div class="col-sm-11">
                <input name="payment_channel" class="form-check-input me-1 deposit_payment_channel" type="radio" id="defaultRadio3" value="3"> 
                <label class="form-check-label" for="defaultRadio3"> บัตรเครดิต </label>
            </div>
            <div class="col-sm-11">
                <input name="payment_channel" class="form-check-input me-1 deposit_payment_channel" type="radio" id="defaultRadio4" value="4"> 
                <label class="form-check-label" for="defaultRadio4"> Agoda </label>
            </div>
            <div class="col-sm-11">
                <input name="payment_channel" class="form-check-input me-1 deposit_payment_channel" type="radio" id="defaultRadio5" value="5"> 
                <label class="form-check-label" for="defaultRadio5"> Expedia </label>
            </div>
            <div class="col-sm-11">
                <input name="payment_channel" class="form-check-input me-1 deposit_payment_channel" type="radio" id="defaultRadio6" value="6"> 
                <label class="form-check-label" for="defaultRadio6"> Airbnb </label>
            </div>

            <div class="col-sm-11 mt-3">
                <b id="totalpayfull2">ยอดชำระเงินทั้งหมด&nbsp; <span class="total-price">
                    0
                </span> &nbsp;บาท</b>
                <b id="totalsplit" style="display: none">ยอดชำระเงินทั้งหมด&nbsp; <span class="total-price_2">0</span> &nbsp;บาท</b>
            </div>
        </div>
    </div>
</div>

<script>
    
</script>

  
  <div class="modal-footer rounded-0 justify-content-center">
      <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">ยกเลิก</button>
      <button class="btn btn-info" type="submit">
        <span>
        <i class="ti-sm ti ti-report-money"></i>
        <b class="dam">
          ชำระ
        </b>
      </span></button>
  </div>
  <script>
    
        $('#payment_date').datepicker({
            format: 'dd/mm/yyyy', // กำหนดรูปแบบของวันที่
            todayBtn: "linked",   // เพิ่มปุ่มวันนี้
            clearBtn: true,       // เพิ่มปุ่มล้างข้อมูล
            autoclose: true       // เมื่อเลือกวันที่แล้วจะปิดปฏิทิน
        })
        $('#payment_date2').datepicker({
            format: 'dd/mm/yyyy', // กำหนดรูปแบบของวันที่
            todayBtn: "linked",   // เพิ่มปุ่มวันนี้
            clearBtn: true,       // เพิ่มปุ่มล้างข้อมูล
            autoclose: true       // เมื่อเลือกวันที่แล้วจะปิดปฏิทิน
        })
        $('#checksplit2').on('change', function () {
            if (this.checked) {
                $('#divsplit2').show();
                $('#totalsplit').show();
                $('#totalpayfull2').show();
                calculatePPrice();
            }
        });
        $(document).ready(function() {
            // $('.total-price').html("{{ number_format($contract->security_deposit) }}");
            // $('.total-price').val("{{ $contract->security_deposit }}");
        });
        $('#payfull2').on('change', function () {
            if (this.checked) {
                $('#divsplit2').hide();
                $('#totalsplit').hide();
                $('#totalpayfull2').show();
                $('.total-price').html("{{ number_format($contract->security_deposit) }}");
                $('.total-price').val("{{ $contract->security_deposit }}");
            }
        });
        $('.deposit_payment_channel').on('change', function() {
            const paymentChannel = $('.deposit_payment_channel:checked').val();

            if (paymentChannel === '2') {
                $('#paymentChanel_').show();
                $('#paymentChanel_2').hide();
                // ใส่ required
                $('#ref_bank_id').attr('required', true);
                $('#payment_date2').attr('required', true);
            } else {
                $('#paymentChanel_').hide();
                $('#paymentChanel_2').show();
                // เอา required ออก
                $('#ref_bank_id').removeAttr('required');
                $('#payment_date2').removeAttr('required');
            }
        });
        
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
        handleFileInput('evidence_of_money_transfer', 'preview_evidence_of_money_transfer');
        calculatePPrice();
        
        // document.getElementById('add_discount2').addEventListener('click', function() {
        //     const tableBody = document.querySelector('#discount-table2 tbody');
        //     const newRow = document.createElement('tr');
        //     newRow.style.backgroundColor = 'rgb(252 228 228)'; // Set background color
            
        //     newRow.innerHTML = `
        //         <td>
        //             <input name="payment_list_discount[title][]" type="text" class="form-control" placeholder="หัวข้อส่วนลด" required />
        //         </td>
        //         <td class="text-end">
        //             <div style="display: flex; align-items: center; gap: 10px;">
        //                 <input name="payment_list_discount[price][]" type="number" class="form-control calculateP discount_price" oninput="calculatePPrice()" placeholder="จำนวนเงิน" required style="flex: 1;" autocomplete=off />
        //                 <button type="button" class="btn btn-danger btn-sm remove-row">ลบ</button>
        //             </div>
        //         </td>
        //     `;
            
        //     tableBody.appendChild(newRow);
        //     addRemoveEvent(newRow);
        // });

        document.getElementById('add_expenses2').addEventListener('click', function() {
            const tableBody = document.querySelector('#discount-table2 tbody');
            const newRow = document.createElement('tr');
            newRow.style.backgroundColor = 'rgb(255 240 225)'; // Set background color
            console.log(newRow);
            newRow.innerHTML = `
                <td>
                    <input name="payment_list[title][]" type="text" class="form-control" placeholder="หัวข้อรายการ" required />
                </td>
                <td class="text-end">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <input name="payment_list[price][]" type="number" class="form-control calculateP add_expenses2_price" oninput="calculatePPrice()" placeholder="จำนวนเงิน" required style="flex: 1;" autocomplete=off />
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
                calculatePPrice();
            });
        }
        
        function calculatePPrice() { 
            const inputs = document.querySelectorAll('.calculateP');  // เลือกทุก input ที่มี class="calculateP"
            let total = 0;

            inputs.forEach((input, index) => {
                console.log(`  ➤ HTML:`, input.outerHTML); // <<< ดู HTML element เต็ม
                // ลบเครื่องหมายจุลภาคจากค่าที่รับมา
                let value = input.value.replace(/,/g, ''); 
                
                if (value.trim() !== "" && !isNaN(value)) {
                    // ตรวจสอบว่า input มี class="discount_price" หรือไม่
                    if (input.classList.contains('discount_price')) {
                        // ถ้ามี class="discount_price", ลบค่าออกจาก total
                        total -= parseFloat(value.replace(/[^0-9.-]+/g, ""));
                    } else {
                        // ถ้าไม่มี class="discount_price", เพิ่มค่าเข้าไปใน total
                        if (!isNaN(value) && value.trim() !== "") {
                            total += parseFloat(value);
                        }
                    }
                }
                console.log(value);
            });
            // console.log(total);
            $('.total-price').html(total.toLocaleString());
            $('.total-price').val(total);

            // อัปเดตค่า total ใน span#total-price
            // document.getElementById('total-price').innerText = total.toLocaleString();
        }
        $('#select2RenterContract').select2();

        // เรียกใช้ฟังก์ชั่นเริ่มต้นเมื่อเพจโหลด
        // togglePaymentFields();
        

  </script>