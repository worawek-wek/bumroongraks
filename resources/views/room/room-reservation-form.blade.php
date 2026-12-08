{{-- Form ชำระ ค่า จองห้องเดียว --}}
{{-- โหลด jQuery เฉพาะตอนหน้ายังไม่มี (เช่น include ก่อน inc_js) — ห้ามโหลดซ้ำตอนเข้า modal ผ่าน AJAX (ทับ $ ของหน้า → plugin/สคริปต์กลาง inc_js เช่นแก้ select2 เลื่อนไม่ได้ ไม่ทำงาน) --}}
<script>window.jQuery || document.write('<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></scr'+'ipt>');</script>
<link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css" rel="stylesheet" />
<script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
<link rel="stylesheet" href="assets/vendor/libs/bootstrap-datepicker/bootstrap-datepicker.css" />

<script src="assets/vendor/libs/bootstrap-datepicker/bootstrap-datepicker.js"></script>

<input name="ref_room_id" type="hidden" value="{{ $rent_bill->ref_room_id }}">
<input name="ref_rent_bill_id" type="hidden" value="{{ $rent_bill->rent_bill_id }}">
<input name="ref_contract_id" type="hidden" value="{{ $rent_bill->contract_id }}">
<input name="ref_renter_id" type="hidden" value="{{ $rent_bill->renter_id }}">
<input name="ref_type_id" type="hidden" value="3">
<input name="amount" class="total-price" type="hidden">

<h4 class="text-center text-danger">ยอดค้างชำระเงินทั้งหมด&nbsp; <span class="">
    {{ number_format($rent_bill->deposit) }}
    {{-- {{ number_format($rent_bill->room_for_rent->room->rent + $rent_bill->water_amount+$rent_bill->electricity_amount) }} --}}
    </span> &nbsp;บาท
</h4>
<div class="mb-3 pb-4" style="border: 1px solid #dbdade;padding: 15px 2px;">
    <div class="d-flex">
        <div class="flex-grow-1 ms-3 g-3 row">
            <b class="text-black">รูปแบบการชำระเงิน</b> <br>
                    <div class="col-sm-11">
                        <input name="payment_format" class="form-check-input me-1" type="radio" id="payfull2" value="1" checked>
                        <label class="form-check-label" for="payfull2"> จ่ายเต็มจำนวน </label>
                    </div>
                    <div class="col-sm-11" id="divsplit2">
                        
                        <div class="mb-3" style="border: 1px solid #dbdade;padding: 15px 2px;">
                            <div class="d-flex">
                                <div class="flex-grow-1 ms-3">
                                @include('partials.bill-head', ['doc' => \App\Models\RentBill::find($rent_bill->rent_bill_id)]) {{-- select renters.* ทับ id → ใช้ rent_bill_id --}}
                                </div>
                            </div>
                        </div>
                        <table class="table table-detail border-dbdade" id="discount-table2">
                            <thead>
                                <tr>
                                    <th>รายการ</th>
                                    <th width="35%" class="text-end">จำนวนเงิน (บาท)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>
                                        รับชำระค่าจองห้อง {{ $rent_bill->room_name }}
                                        <input name="payment_list[title][]" type="hidden" value="รับชำระค่าจองห้อง {{ $rent_bill->room_name }}">
                                    </td>
                                    <td class="text-end">
                                        {{-- {{ number_format($rent_bill->room_for_rent->room->rent) }} --}}
                                        {{ number_format($rent_bill->deposit) }}
                                        <input type="hidden" name="payment_list[price][]" value="{{ $rent_bill->deposit }}">

                                    </td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <th>รวม</th>
                                    <th class="text-end mb-0 fw-bold total-price">
                                        0
                                    </th>
                                </tr>
                            </tfoot>
                        </table>
                        
                    {{-- <b>ยอดชำระเงินทั้งหมด&nbsp; <span class="total-price">{{ number_format($rent_bill->room_for_rent->room->rent + $rent_bill->water_amount+$rent_bill->electricity_amount) }}</span> &nbsp;บาท</b> --}}
                </div>
        </div>
    </div>
</div>

<div class="mb-3 pb-4" style="border: 1px solid #dbdade;padding: 15px 2px;">
    <div class="d-flex">
        <div class="flex-grow-1 ms-3 g-3 row">
            <b class="text-black">ช่องทางการชำระเงิน</b> <br>
            <div class="col-sm-11">
                <input name="payment_channel" class="form-check-input me-1 reservation_payment_channel" type="radio" id="reservation_payByCash" value="1" checked>
                <label class="form-check-label" for="reservation_payByCash"> เงินสด </label>
            </div>

            <div id="paymentChanel_Res2">
                <div class="col-sm-6 mb-2">
                    <label for="payment_date">วันที่ชำระเงิน</label>
                    <input type="text" name="payment_date" class="form-control" placeholder="" id="payment_date" autocomplete="off" value="{{date('d/m/Y')}}"/>
                </div>
            </div>

            <div class="col-sm-11">
                <input name="payment_channel" class="form-check-input me-1 reservation_payment_channel" type="radio" id="reservation_payByTransfer" value="2">
                <label class="form-check-label" for="reservation_payByTransfer"> โอนเงิน </label>
            </div>

            <!-- แสดงเมื่อเลือก โอนเงิน -->
            <div id="paymentChanel_Res" style="display:none;">
                <div class="col-sm-6 mb-2">
                    <label>เลือกบัญชีธนาคาร</label><span class="text-danger"> *</span>
                    <select class="select2 form-select mb-2" name="ref_bank_id" id="exampleFormControlSelect1">
                        @foreach ($bank as $r_bank)
                            <option value="{{ $r_bank->id }}">{{ $r_bank->bank.' '.$r_bank->bank_account_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-3 mb-2">
                    {{-- <label for="transfer_time">เวลาโอนเงิน</label>
                    <input type="time" name="transfer_time" class="form-control" placeholder="" id="transfer_time" autocomplete="off"/>
                </div> --}}
                <div class="col-sm-6 mb-2">
                    <label for="payment_date2">วันที่โอนเงิน</label><span class="text-danger"> *</span>
                    <input type="text" name="payment_date2" class="form-control" placeholder="" id="payment_date2" autocomplete="off" value="{{date('d/m/Y')}}" required/>
                </div>
                <div class="col-sm-10 mt-3" id="reservationSlipBox">
                    <label for="evidence_of_money_transfer">แนบหลักฐานการโอน / สลิปบัตรเครดิต<span class="text-danger"> *</span></label>
                    <input type="file" name="evidence_of_money_transfer" class="form-control mb-2" id="evidence_of_money_transfer" accept="image/*">
                    <div class="preview-container">
                        <img id="preview1" src="" alt="Preview 1" style="display: none; width:30%">
                    </div>
                    
                </div>
            </div>

            <div class="col-sm-11">
                <input name="payment_channel" class="form-check-input me-1 reservation_payment_channel" type="radio" id="defaultRadioqq3" value="3"> 
                <label class="form-check-label" for="defaultRadioqq3"> บัตรเครดิต </label>
            </div>
            {{-- เลือกบัตรเครดิต → ช่องแนบสลิปถูกย้ายมาไว้ตรงนี้ --}}
            <div id="reservationSlipCredit" style="display:none;"></div>
            <div class="col-sm-11">
                <input name="payment_channel" class="form-check-input me-1 reservation_payment_channel" type="radio" id="defaultRadioqq4" value="4"> 
                <label class="form-check-label" for="defaultRadioqq4"> Agoda </label>
            </div>
            <div class="col-sm-11">
                <input name="payment_channel" class="form-check-input me-1 reservation_payment_channel" type="radio" id="defaultRadioqq5" value="5"> 
                <label class="form-check-label" for="defaultRadioqq5"> Expedia </label>
            </div>
            <div class="col-sm-11">
                <input name="payment_channel" class="form-check-input me-1 reservation_payment_channel" type="radio" id="defaultRadioqq6" value="6"> 
                <label class="form-check-label" for="defaultRadioqq6"> Airbnb </label>
            </div>
            {{-- หมายเหตุการชำระเงิน → บันทึกลงใบเสร็จ (receipts.remark) --}}
            <div class="col-sm-11 mt-3">
                <label class="form-label">หมายเหตุการชำระเงิน</label>
                <textarea name="remark" class="form-control" rows="2" placeholder="หมายเหตุ"></textarea>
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
      {{-- <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">ยกเลิก</button> --}}
      <button class="btn btn-info" type="submit">
        <span>
        <i class="ti-md ti ti-report-money"></i>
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
                $('#totalpayfull2').hide();
                calculatePrice();
            }
        });
        $(document).ready(function() {
            $('.total-price').html("{{ number_format($rent_bill->deposit) }}");
            $('.total-price').val("{{ $rent_bill->deposit }}");
        });
        $('#payfull2').on('change', function () {
            if (this.checked) {
                $('#divsplit2').hide();
                $('#totalsplit').hide();
                $('#totalpayfull2').show();
                $('.total-price').html("{{ number_format($rent_bill->deposit) }}");
                $('.total-price').val("{{ $rent_bill->deposit }}");
            }
        });
        $('.reservation_payment_channel').on('change', function() {
            const paymentChannel = $('.reservation_payment_channel:checked').val();

            // ช่องแนบสลิปใช้ร่วมกัน: โอนเงิน = อยู่ในกล่องโอนเงิน, บัตรเครดิต = ย้ายไปไว้ใต้ตัวเลือกบัตรเครดิต
            // บัตรเครดิต(3) / Agoda(4) / Expedia(5) / Airbnb(6) ต้องแนบหลักฐาน → ย้ายกล่องแนบสลิปไปไว้ใต้ตัวเลือกที่เลือก
            if (paymentChannel === '3' || paymentChannel === '4' || paymentChannel === '5' || paymentChannel === '6') {
                $('#reservationSlipCredit').insertAfter($('.reservation_payment_channel:checked').closest('div')).append($('#reservationSlipBox')).show();
            } else {
                $('#paymentChanel_Res').append($('#reservationSlipBox'));
                $('#reservationSlipCredit').hide();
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
        handleFileInput('evidence_of_money_transfer', 'preview1');

        calculatePrice();
        
        document.getElementById('add_discount2').addEventListener('click', function() {
            const tableBody = document.querySelector('#discount-table2 tbody');
            const newRow = document.createElement('tr');
            newRow.style.backgroundColor = 'rgb(252 228 228)'; // Set background color
            
            newRow.innerHTML = `
                <td>
                    <input name="discount_title" type="text" class="form-control" placeholder="หัวข้อส่วนลด" required />
                </td>
                <td class="text-end">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <input name="discount_price" type="number" class="form-control calculate discount_price" oninput="calculatePrice()" placeholder="จำนวนเงิน" required style="flex: 1;" autocomplete=off />
                        <button type="button" class="btn btn-danger btn-sm remove-row">ลบ</button>
                    </div>
                </td>
            `;
            
            tableBody.appendChild(newRow);
            addRemoveEvent(newRow);
        });

        document.getElementById('add_expenses2').addEventListener('click', function() {
            const tableBody = document.querySelector('#discount-table2 tbody');
            const newRow = document.createElement('tr');
            newRow.style.backgroundColor = 'rgb(255 240 225)'; // Set background color
            console.log(newRow);
            newRow.innerHTML = `
                <td>
                    <input name="expenses_title" type="text" class="form-control" placeholder="หัวข้อรายการ" required />
                </td>
                <td class="text-end">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <input name="expenses_price" type="number" class="form-control calculate add_expenses2_price" oninput="calculatePrice()" placeholder="จำนวนเงิน" required style="flex: 1;" autocomplete=off />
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
        
        function calculatePrice() { 
            const inputs = document.querySelectorAll('.calculate');  // เลือกทุก input ที่มี class="calculate"
            let total = 0;

            inputs.forEach(input => {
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
            });
            console.log(total);
            $('.total-price').html(total.toLocaleString());
            $('.total-price').val(total);

            // อัปเดตค่า total ใน span#total-price
            // document.getElementById('total-price').innerText = total.toLocaleString();
        }
        $('#select2RenterContract').select2();

        // เรียกใช้ฟังก์ชั่นเริ่มต้นเมื่อเพจโหลด
        // togglePaymentFields();
        

  </script>