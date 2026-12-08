{{-- โหลด jQuery เฉพาะตอนหน้ายังไม่มี (เช่น include ก่อน inc_js) — ห้ามโหลดซ้ำตอนเข้า modal ผ่าน AJAX (ทับ $ ของหน้า → plugin/สคริปต์กลาง inc_js เช่นแก้ select2 เลื่อนไม่ได้ ไม่ทำงาน) --}}
<script>window.jQuery || document.write('<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></scr'+'ipt>');</script>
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
            <b class="text-black" style="display:none;">รูปแบบการชำระเงิน</b>
                    {{-- <div class="col-sm-11">
                        <input name="payment_format" class="form-check-input me-1" type="radio" id="payfull2" value="1" @if (count($receipt_security_deposit) == 0)
                        checked
                        @else
                        disabled
                        @endif 
                        >
                        <label class="form-check-label" for="payfull2"> จ่ายเต็มจำนวน </label>
                    </div> --}}
                    <div class="col-sm-11" style="display:none;">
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
                        
                        <div class="d-inline-block text-white fw-bold py-2 ps-3 mb-3" style="background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%); padding-right:38px; clip-path: polygon(0 0, 100% 0, calc(100% - 20px) 100%, 0 100%); font-size:1rem;">
                            <i class="tf-icons ti ti-shield-check me-2"></i> ชำระเงินค่าประกัน
                        </div>
                        <div class="mb-3" style="border: 1px solid #dbdade;padding: 15px 2px;">
                            <div class="d-flex">
                                <div class="flex-grow-1 ms-3">
                                @include('partials.bill-head', ['doc' => $rent_bill])
                                </div>
                            </div>
                        </div>
                        <table class="table table-detail border-dbdade" id="deposit-table2">
                            <thead>
                                <tr>
                                    <th>รายการ</th>
                                    <th width="35%" class="text-end">จำนวนเงิน (บาท)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    $receipt_amount_total = $receipt_amount;
                                    if (count($receipt_security_deposit) == 0){
                                        $receipt_amount_total = $contract->security_deposit;
                                    }
                                @endphp
                                @foreach ($rent_bill->payment_list as $bill_list)
                                    @php $is_discount = (int) ($bill_list['discount'] ?? 0) === 1; @endphp
                                    <tr @if ($is_discount) style="background-color: #e6e6e6" @endif>
                                        <td>
                                            {{ $bill_list['title'] }}
                                            <input name="payment_list[title][]" type="hidden" value="{{ $bill_list['title'] }}">
                                        </td>
                                        <td class="text-end">
                                            {{-- {{ number_format($invoice->room_for_rent->room->rent) }} --}}
                                            <input type="number" name="payment_list[price][]" class="form-control calculateP text-end @if ($is_discount) discount_price @endif" value="{{ (int) $bill_list['price'] }}" placeholder="จำนวนเงิน" max="{{ $receipt_amount_total }}" oninput="calculatePPrice()" readonly>
                                        </td>
                                    </tr>
                                @endforeach

                            </tbody>
                            <tfoot>
                                <tr>
                                    <th>รวม</th>
                                    <th class="text-end mb-0 fw-bold" id="sum-deposit-table2">
                                        {{ number_format((int) $receipt_amount_total) }}
                                    </th>
                                </tr>
                            </tfoot>
                        </table>
                        <div class="d-flex justify-content-end gap-2 mt-4 mb-4 pe-1">
                            <button type="button" class="btn btn-sm btn-label-danger add-row-btn" data-table="deposit-table2" data-prefix="prakan_payment_list" data-discount="1"><i class="ti ti-plus"></i> เพิ่มส่วนลด</button>
                            <button type="button" class="btn btn-sm btn-label-warning add-row-btn" data-table="deposit-table2" data-prefix="prakan_payment_list" data-discount="0"><i class="ti ti-plus"></i> เพิ่มรายการ</button>
                        </div>
                        {{-- ช่องทางการชำระเงิน (เฉพาะค่าประกัน) --}}
                        <div class="mt-2 p-4" style="border:1px solid #dbdade;border-radius:5px;">
                            <b class="text-black" style="font-size: large;">ช่องทางการชำระเงิน</b>
                            <div class="d-flex flex-wrap gap-3 mt-2">
                                <div class="form-check"><input type="radio" name="pc_d" class="form-check-input pc_d" id="cash_d" value="1" checked> <label class="form-check-label" for="cash_d">เงินสด</label></div>
                                <div class="form-check"><input type="radio" name="pc_d" class="form-check-input pc_d" id="trans_d" value="2"> <label class="form-check-label" for="trans_d">โอนเงิน</label></div>
                                <div class="form-check"><input type="radio" name="pc_d" class="form-check-input pc_d" id="credit_d" value="3"> <label class="form-check-label" for="credit_d">บัตรเครดิต</label></div>
                                <div class="form-check"><input type="radio" name="pc_d" class="form-check-input pc_d" id="agoda_d" value="4"> <label class="form-check-label" for="agoda_d">Agoda</label></div>
                                <div class="form-check"><input type="radio" name="pc_d" class="form-check-input pc_d" id="expedia_d" value="5"> <label class="form-check-label" for="expedia_d">Expedia</label></div>
                                <div class="form-check"><input type="radio" name="pc_d" class="form-check-input pc_d" id="airbnb_d" value="6"> <label class="form-check-label" for="airbnb_d">Airbnb</label></div>
                            </div>
                            <div id="cashdate_d" class="mt-2" style="max-width:260px;">
                                <label class="form-label mb-1">วันที่ชำระเงิน</label>
                                <input type="text" id="payment_date_d" class="form-control dp-pay" autocomplete="off" value="{{date('d/m/Y')}}">
                            </div>
                            <div id="transbox_d" class="row g-2 mt-1" style="display:none;">
                                <div class="col-md-6"><label class="form-label mb-1">เลือกบัญชีธนาคาร</label>
                                    <select class="form-select" id="bank_d">@foreach ($bank as $r_bank)<option value="{{ $r_bank->id }}">{{ $r_bank->bank.' '.$r_bank->bank_account_name }}</option>@endforeach</select></div>
                                <div class="col-md-6"><label class="form-label mb-1">วันที่โอนเงิน <span class="text-danger">*</span></label>
                                    <input type="text" id="payment_date2_d" class="form-control dp-pay" autocomplete="off" value="{{date('d/m/Y')}}"></div>
                            </div>
                            {{-- สลิป: แสดงเมื่อเลือก โอนเงิน หรือ บัตรเครดิต --}}
                            <div id="slipbox_d" class="mt-2" style="display:none;">
                                <label class="form-label mb-1">แนบหลักฐานการโอน / สลิปบัตรเครดิต<span class="text-danger"> *</span></label>
                                <input type="file" class="form-control" id="evidence_d" accept="image/*">
                            </div>
                            <div class="mt-2"><label class="form-label mb-1">หมายเหตุ</label><textarea class="form-control" id="remark_d" rows="1"></textarea></div>
                            <div class="text-center mt-3">
                                <button type="button" id="btn_pay_deposit" class="btn btn-info"><i class="ti ti-report-money me-1"></i> ชำระค่าประกัน</button>
                            </div>
                        </div>
                        <hr>
                        <div class="d-inline-block text-white fw-bold py-2 ps-3 mb-3" style="background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%); padding-right:38px; clip-path: polygon(0 0, 100% 0, calc(100% - 20px) 100%, 0 100%); font-size:1rem;">
                            <i class="tf-icons ti ti-home me-2"></i> ชำระเงินค่าแรกเข้า
                        </div>
                        <div class="mb-3" style="border: 1px solid #dbdade;padding: 15px 2px;">
                            <div class="d-flex">
                                <div class="flex-grow-1 ms-3">
                                @include('partials.bill-head', ['doc' => $rent_bill_room])
                                </div>
                            </div>
                        </div>
                        <table class="table table-detail border-dbdade" id="rent-table2">
                            <thead>
                                <tr>
                                    <th>รายการ</th>
                                    <th width="35%" class="text-end">จำนวนเงิน (บาท)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rent_bill_room->payment_list as $rent_bill_room_list)
                                    @if ($rent_bill_room_list['discount'] == 0)
                                    <tr>
                                        <td>{{ $rent_bill_room_list['title'] }}</td>
                                        <td class="text-end">
                                            <input type="number" class="form-control calculateP text-end" value="{{ (int) $rent_bill_room_list['price'] }}" readonly>
                                        </td>
                                    </tr>
                                    @else
                                    <tr style="background-color: #e6e6e6">
                                        <td>{{ $rent_bill_room_list['title'] }}</td>
                                        <td class="text-end">
                                            <input type="number" class="form-control calculateP discount_price text-end" value="{{ (int) $rent_bill_room_list['price'] }}" readonly>
                                        </td>
                                    </tr>
                                    @endif
                                @endforeach

                            </tbody>
                            <tfoot>
                                <tr>
                                    <th>รวม</th>
                                    <th class="text-end mb-0 fw-bold" id="sum-rent-table2">
                                        {{ number_format((int) $rent_bill_room->total_amount) }}
                                    </th>
                                </tr>
                            </tfoot>
                        </table>
                        <div class="d-flex justify-content-end gap-2 mt-4 mb-4 pe-1">
                            <button type="button" class="btn btn-sm btn-label-danger add-row-btn" data-table="rent-table2" data-prefix="rent_payment_list" data-discount="1"><i class="ti ti-plus"></i> เพิ่มส่วนลด</button>
                            <button type="button" class="btn btn-sm btn-label-warning add-row-btn" data-table="rent-table2" data-prefix="rent_payment_list" data-discount="0"><i class="ti ti-plus"></i> เพิ่มรายการ</button>
                        </div>
                        {{-- ช่องทางการชำระเงิน (เฉพาะค่าแรกเข้า) --}}
                        <div class="mt-2 p-4" style="border:1px solid #dbdade;border-radius:5px;">
                            <b class="text-black" style="font-size: large;">ช่องทางการชำระเงิน</b>
                            <div class="d-flex flex-wrap gap-3 mt-2">
                                <div class="form-check"><input type="radio" name="pc_r" class="form-check-input pc_r" id="cash_r" value="1" checked> <label class="form-check-label" for="cash_r">เงินสด</label></div>
                                <div class="form-check"><input type="radio" name="pc_r" class="form-check-input pc_r" id="trans_r" value="2"> <label class="form-check-label" for="trans_r">โอนเงิน</label></div>
                                <div class="form-check"><input type="radio" name="pc_r" class="form-check-input pc_r" id="credit_r" value="3"> <label class="form-check-label" for="credit_r">บัตรเครดิต</label></div>
                                <div class="form-check"><input type="radio" name="pc_r" class="form-check-input pc_r" id="agoda_r" value="4"> <label class="form-check-label" for="agoda_r">Agoda</label></div>
                                <div class="form-check"><input type="radio" name="pc_r" class="form-check-input pc_r" id="expedia_r" value="5"> <label class="form-check-label" for="expedia_r">Expedia</label></div>
                                <div class="form-check"><input type="radio" name="pc_r" class="form-check-input pc_r" id="airbnb_r" value="6"> <label class="form-check-label" for="airbnb_r">Airbnb</label></div>
                            </div>
                            <div id="cashdate_r" class="mt-2" style="max-width:260px;">
                                <label class="form-label mb-1">วันที่ชำระเงิน</label>
                                <input type="text" id="payment_date_r" class="form-control dp-pay" autocomplete="off" value="{{date('d/m/Y')}}">
                            </div>
                            <div id="transbox_r" class="row g-2 mt-1" style="display:none;">
                                <div class="col-md-6"><label class="form-label mb-1">เลือกบัญชีธนาคาร</label>
                                    <select class="form-select" id="bank_r">@foreach ($bank as $r_bank)<option value="{{ $r_bank->id }}">{{ $r_bank->bank.' '.$r_bank->bank_account_name }}</option>@endforeach</select></div>
                                <div class="col-md-6"><label class="form-label mb-1">วันที่โอนเงิน <span class="text-danger">*</span></label>
                                    <input type="text" id="payment_date2_r" class="form-control dp-pay" autocomplete="off" value="{{date('d/m/Y')}}"></div>
                            </div>
                            {{-- สลิป: แสดงเมื่อเลือก โอนเงิน หรือ บัตรเครดิต --}}
                            <div id="slipbox_r" class="mt-2" style="display:none;">
                                <label class="form-label mb-1">แนบหลักฐานการโอน / สลิปบัตรเครดิต<span class="text-danger"> *</span></label>
                                <input type="file" class="form-control" id="evidence_r" accept="image/*">
                            </div>
                            <div class="mt-2"><label class="form-label mb-1">หมายเหตุ</label><textarea class="form-control" id="remark_r" rows="1"></textarea></div>
                            <div class="text-center mt-3">
                                <button type="button" id="btn_pay_rent" class="btn btn-info"><i class="ti ti-report-money me-1"></i> ชำระค่าแรกเข้า</button>
                            </div>
                        </div>

                        {{-- ////////////////////////////////////////////////// --}}
                        
                    {{-- <b>ยอดชำระเงินทั้งหมด&nbsp; <span class="total-price">{{ number_format($invoice->room_for_rent->room->rent + $invoice->water_amount+$invoice->electricity_amount) }}</span> &nbsp;บาท</b> --}}
                </div>
        </div>
    </div>
</div>


<script>
    
</script>

  
  {{-- ปุ่มชำระแยกอยู่ในแต่ละส่วนด้านบนแล้ว (ชำระค่าประกัน / ชำระค่าแรกเข้า) --}}
  <script>
    (function(){
      function buildCommon(fd, sfx){
        fd.append('_token','{{ csrf_token() }}');
        fd.append('ref_occupancy_id', $('input[name="ref_occupancy_id"]').val());
        fd.append('ref_room_id', $('input[name="ref_room_id"]').val());
        fd.append('ref_contract_id', $('input[name="ref_contract_id"]').val());
        fd.append('ref_renter_id', $('input[name="ref_renter_id"]').val());
        fd.append('payment_format','2');
        var ch = $('input[name="pc_'+sfx+'"]:checked').val();
        fd.append('payment_channel', ch);
        fd.append('payment_date', $('#payment_date_'+sfx).val() || '{{ date("d/m/Y") }}');
        fd.append('payment_date2', $('#payment_date2_'+sfx).val() || '{{ date("d/m/Y") }}');
        fd.append('remark', $('#remark_'+sfx).val() || '');
        if(ch === '2'){
          fd.append('ref_bank_id', $('#bank_'+sfx).val() || '');
        }
        if(ch === '2' || ch === '3' || ch === '4' || ch === '5' || ch === '6'){ // แนบสลิปได้ทั้ง โอนเงิน / บัตรเครดิต / Agoda / Expedia / Airbnb
          var f = document.getElementById('evidence_'+sfx);
          if(f && f.files.length) fd.append('evidence_of_money_transfer', f.files[0]);
        }
      }
      function payConfirm(url, fd, label){
        Swal.fire({title:'ยืนยันการชำระเงิน?', text:'ต้องการชำระ '+label+' หรือไม่?', icon:'warning', showCancelButton:true, confirmButtonText:'ตกลง', cancelButtonText:'ยกเลิก'})
        .then(function(r){
          if(!r.isConfirmed) return;
          $.ajax({url:url, type:'POST', data:fd, contentType:false, processData:false,
            success:function(res){
              var ok = (res===true)||(typeof res==='number')||(typeof res==='string'&&res.trim()!==''&&res.indexOf('false')===-1)||(res&&res.status===true);
              if(ok){ Swal.fire('ชำระ '+label+' เรียบร้อยแล้ว','','success').then(function(){ location.reload(); }); }
              else { Swal.fire({html:'<div style="color:red;font-size:18px;">'+((res&&res.message)||'ไม่สามารถชำระเงินได้')+'</div>', icon:'error'}); }
            },
            error:function(xhr){ Swal.fire('เกิดข้อผิดพลาด','','error'); console.error(xhr); }
          });
        });
      }
      // โอนเงิน / บัตรเครดิต ต้องแนบสลิปก่อนชำระ (ส่วนนี้ไม่มี <form> จึงเช็คเอง ไม่ผ่าน required กลางใน inc_js)
      function slipMissing(sfx){
        var ch = $('input[name="pc_'+sfx+'"]:checked').val();
        if(ch !== '2' && ch !== '3' && ch !== '4' && ch !== '5' && ch !== '6') return false; // โอนเงิน / บัตรเครดิต / Agoda / Expedia / Airbnb ต้องแนบ
        var f = document.getElementById('evidence_'+sfx);
        if(f && f.files.length) return false;
        Swal.fire('กรุณาแนบสลิป / หลักฐานการชำระเงิน','','warning');
        return true;
      }
      // ตรวจว่าแถวที่เพิ่มกรอกครบ (รายการ + จำนวนเงิน)
      function validateRows(tableId, prefix){
        var ok = true;
        $('#'+tableId+' input[name="'+prefix+'[title][]"]').each(function(){
          if(($(this).val()||'').trim() === '') ok = false;
        });
        $('#'+tableId+' input[name="'+prefix+'[price][]"]').each(function(){
          if(($(this).val()||'').trim() === '') ok = false;
        });
        return ok;
      }
      // ชำระค่าประกัน → room/receipt (เฉพาะค่าประกัน)
      $(document).on('click','#btn_pay_deposit',function(){
        if(!validateRows('deposit-table2','prakan_payment_list')){ Swal.fire('กรุณากรอกรายการและจำนวนเงินให้ครบ','','warning'); return; }
        if(slipMissing('d')) return;
        var fd = new FormData();
        buildCommon(fd, 'd');
        fd.append('ref_rent_bill_id', $('input[name="ref_rent_bill_id"]').val());
        fd.append('ref_type_id','2');
        var amt=0;
        $('#deposit-table2 .calculateP').each(function(){
            var v = parseFloat(($(this).val()||'0').replace(/,/g,''))||0;
            if($(this).hasClass('discount_price')) amt -= v; else amt += v;
        });
        fd.append('amount', amt);
        $('input[name="payment_list[title][]"]').each(function(){ fd.append('payment_list[title][]', $(this).val()); });
        $('input[name="payment_list[price][]"]').each(function(){ fd.append('payment_list[price][]', $(this).val()); });
        // รายการ/ส่วนลด ที่เพิ่มเข้ามา (ค่าประกัน)
        $('#deposit-table2 input[name="prakan_payment_list[title][]"]').each(function(){ fd.append('prakan_payment_list[title][]', $(this).val()); });
        $('#deposit-table2 input[name="prakan_payment_list[price][]"]').each(function(){ fd.append('prakan_payment_list[price][]', $(this).val()); });
        $('#deposit-table2 input[name="prakan_payment_list[discount][]"]').each(function(){ fd.append('prakan_payment_list[discount][]', $(this).val()); });
        payConfirm('{{$page_url}}/receipt', fd, 'ค่าประกัน');
      });
      // ชำระค่าแรกเข้า → room/receipt-rent (เฉพาะค่าแรกเข้า)
      $(document).on('click','#btn_pay_rent',function(){
        if(!validateRows('rent-table2','rent_payment_list')){ Swal.fire('กรุณากรอกรายการและจำนวนเงินให้ครบ','','warning'); return; }
        if(slipMissing('r')) return;
        var fd = new FormData();
        buildCommon(fd, 'r');
        // รายการ/ส่วนลด ที่เพิ่มเข้ามา (ค่าแรกเข้า) — แถวฐานใช้จากบิลอยู่แล้ว
        $('#rent-table2 input[name="rent_payment_list[title][]"]').each(function(){ fd.append('rent_payment_list[title][]', $(this).val()); });
        $('#rent-table2 input[name="rent_payment_list[price][]"]').each(function(){ fd.append('rent_payment_list[price][]', $(this).val()); });
        $('#rent-table2 input[name="rent_payment_list[discount][]"]').each(function(){ fd.append('rent_payment_list[discount][]', $(this).val()); });
        payConfirm('{{$page_url}}/receipt-rent', fd, 'ค่าแรกเข้า');
      });
    })();
  </script>
  <script>
    
        $('.dp-pay').datepicker({ format: 'dd/mm/yyyy', todayBtn: "linked", clearBtn: true, autoclose: true });
        // toggle ช่องทางโอนเงิน แยกแต่ละส่วน (d = ค่าประกัน, r = ค่าแรกเข้า)
        function toggleCh(sfx){
            var v = $('input[name="pc_'+sfx+'"]:checked').val();
            if(v === '2'){ $('#transbox_'+sfx).show(); $('#cashdate_'+sfx).hide(); }
            else { $('#transbox_'+sfx).hide(); $('#cashdate_'+sfx).show(); }
            $('#slipbox_'+sfx).toggle(v === '2' || v === '3' || v === '4' || v === '5' || v === '6'); // แนบสลิปได้ทั้ง โอนเงิน / บัตรเครดิต / Agoda / Expedia / Airbnb
        }
        $(document).on('change','.pc_d',function(){ toggleCh('d'); });
        $(document).on('change','.pc_r',function(){ toggleCh('r'); });

        // เพิ่มส่วนลด / เพิ่มรายการ ต่อตาราง
        $(document).on('click','.add-row-btn',function(){
            var tableId = $(this).data('table');
            var prefix = $(this).data('prefix');
            var isDiscount = String($(this).data('discount')) === '1';
            var bg = isDiscount ? 'rgb(252 228 228)' : 'rgb(255 240 225)';
            var priceClass = 'form-control calculateP text-end' + (isDiscount ? ' discount_price' : '');
            var ph = isDiscount ? 'หัวข้อส่วนลด' : 'หัวข้อรายการ';
            var $row = $('<tr style="background-color:'+bg+';">' +
                '<td><input name="'+prefix+'[title][]" type="text" class="form-control" placeholder="'+ph+'" required></td>' +
                '<td class="text-end"><div style="display:flex;gap:8px;">' +
                    '<input name="'+prefix+'[price][]" type="number" class="'+priceClass+'" oninput="calculatePPrice()" placeholder="จำนวนเงิน" required>' +
                    '<input name="'+prefix+'[discount][]" type="hidden" value="'+(isDiscount?1:0)+'">' +
                    '<button type="button" class="btn btn-danger btn-sm remove-row">ลบ</button>' +
                '</div></td></tr>');
            $('#'+tableId+' tbody').append($row);
            $row.find('.remove-row').on('click', function(){ $row.remove(); calculatePPrice(); });
        });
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

        var _addExp2 = document.getElementById('add_expenses2');
        if(_addExp2) _addExp2.addEventListener('click', function() {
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
        
        function recalcTable(tableId) {
            var total = 0;
            $('#' + tableId + ' .calculateP').each(function () {
                var v = parseFloat(($(this).val() || '0').replace(/,/g, '')) || 0;
                if ($(this).hasClass('discount_price')) total -= v; else total += v;
            });
            $('#sum-' + tableId).text(total.toLocaleString(undefined, { maximumFractionDigits: 0 }));
            return total;
        }
        function calculatePPrice() {
            recalcTable('deposit-table2');
            recalcTable('rent-table2');
        }
        $('#select2RenterContract').select2();

        // เรียกใช้ฟังก์ชั่นเริ่มต้นเมื่อเพจโหลด
        // togglePaymentFields();
        

  </script>