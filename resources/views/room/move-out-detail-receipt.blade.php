    @php
        $permission_bill_move_edit = \App\Models\PermissionGroupHasUserBranch::where('ref_user_id', Auth::id())->where('ref_branch_id', session('branch_id'))->where('ref_permission_id', 32)->where('status', 0)->first();
        $payment_channel = [1 => 'เงินสด', 2 => 'โอนเงิน', 3 => 'บัตรเครดิต', 4 => 'Agoda', 5 => 'Expedia', 6 => 'Airbnb', 7 => 'หักจากเงินประกัน'];
        // แบ่งจ่ายได้หลายใบ: $mo_receipts = ทุกใบ, $mo_open = ยังมียอดค้าง (ชำระต่อได้ / ยังจบย้ายออกไม่ได้)
        $mo_receipts = $receipts ?? (@$receipt ? collect([$receipt]) : collect());
        $mo_balance = (float) $invoice->balance_amount;
        $mo_open = $mo_receipts->isEmpty() || $mo_balance > 0;
        $mo_deposit_receipt = $mo_receipts->firstWhere('payment_channel', 7);
    @endphp
<style>
    .table-detail-receipt th,
    .table-detail-receipt td {
        border: 1px solid #d9d9d9 !important;
    }
</style>
            <div class="my-3" style="border: 1px solid #dbdade;padding: 15px 2px;">
                <div class="d-flex">
                    <div class="flex-grow-1 ms-3">
                    @include('partials.bill-head', ['doc' => $invoice])
                    </div>
                </div>
            </div>
            <table class="table table-detail-receipt">
                <thead>
                    <tr>
                        <th>รายการ</th>
                        <th width="20%" class="text-end">จำนวนเงิน (บาท)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($invoice->payment_list as $key => $payment_list_item)
                        <tr>
                            {{-- <td>ค่าเช่าห้อง (Room rate) {{ $invoice->room_for_rent->room->name }} เดือน {{ $invoice->month.'/'.$invoice->year }}</td> --}}
                            <td>
                                {{ $payment_list_item->title }}
                            </td>
                            <td class="text-end {{$payment_list_item->discount == 1 ? "text-danger fw-bold" : ""}}">
                                @if ($payment_list_item->discount == 1)
                                    {{ number_format(0-$payment_list_item->price) }}
                                    <input type="hidden" class="calculate" value="{{0-$payment_list_item->price}}">
                                @else
                                    {{ number_format($payment_list_item->price) }}
                                    <input type="hidden" class="calculate" value="{{$payment_list_item->price}}">
                                @endif
                                <input type="hidden" name="payment_list[price][]" class="{{ $payment_list_item->discount == 1 ? "" : "" ; }} calculate_2" value="{{ $payment_list_item->price }}">
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <th>รวม</th>
                        <th class="text-end mb-0 fw-bold total-price">
                            {{ number_format($invoice->total_amount) }}
                        </th>
                    </tr>
                </tfoot>
            </table>
            
            <div class="my-2 mx-2"><b>หมายเหตุ: </b>{{ $invoice->remark }}</div>

            <div class="mt-4 col-12 d-flex justify-content-end align-items-start gap-2">
                {{-- พิมพ์ใบแจ้งหนี้ย้ายออก — อยู่นอกกลุ่มที่ถูกปิดคลิก เพื่อให้พิมพ์ได้เสมอแม้ออกใบเสร็จแล้ว --}}
                <button type="button" class="btn btn-primary waves-effect me-auto" onclick="printPdfMoveOutInvoice({{ $invoice->id }})">
                    <span class="ti ti-printer me-2"></span>พิมพ์ใบแจ้งหนี้
                </button>

                <div class="d-flex gap-2"
                        @if($permission_bill_move_edit || !$mo_open || $invoice->payment_channel == 4)
                            style="pointer-events: none;  /* ปิดคลิก */
                                    opacity: 0.6;          /* ให้ดูจางลง */
                                    cursor: not-allowed;   /* เปลี่ยนเมาส์เป็นรูปห้าม */"
                        @endif
                        {{-- @if () disabled @endif  --}}
                        >
                    <button
                        @if (@$receipt) disabled @endif
                        style="padding-right: 14px;padding-left: 14px;"
                        class="btn buttons-collection btn-warning waves-effect waves-light"
                        type="button"
                        onClick="editFormReceipt()"
                    >
                        <i class="ti ti-pencil me-1"></i> แก้ไขใบเสร็จ
                    </button>
                    <div class="dropdown">
                        <button class="btn btn-main dropdown-toggle" type="button" id="paymentDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                            เคลียร์ใบเสร็จย้ายออก
                        </button>
                        <ul class="dropdown-menu" aria-labelledby="paymentDropdown">
                            <li><a class="dropdown-item" href="javascript:void(0)" onclick="payReceiptMoveOut(1)">ชำระเงิน</a></li>
                            <li><a class="dropdown-item" href="javascript:void(0)" onclick="payReceiptMoveOutByDeposit(1)">หักจากเงินประกัน</a></li>
                            {{-- <li><a class="dropdown-item" href="javascript:void(0)" onclick="pay(2)">หักจากเงินประกัน</a></li> --}}
                        </ul>
                    </div>
                </div>
            </div>
                @if ($mo_deposit_receipt)
                    <h4 class="text-danger mt-4" align="center">หมายเหตุ : ยอดชำระด้วยวิธี “หักจากเงินประกัน” จะถูกนำไปดำเนินการในขั้นตอนเคลียร์บิลย้ายออก</h4>
                    <input type="hidden" class="discount-value" value="{{ $mo_deposit_receipt->total_amount }}"> <!-- เอายอดนี้ ไปหักค่าประกัน ถ้า payment_channel = 7 (ชำระโดย หักจากเงินประกัน) -->
                @endif
            <script>
                function payReceiptMoveOut(ch){
                    $('#payment_receipt').show();
                    $('#payment_receipt_by_deposit').hide();
                    $('#defaultRadio1').prop('checked', true);
                }
                function payReceiptMoveOutByDeposit(ch){
                    $('#payment_receipt_by_deposit').show();
                    $('#payment_receipt').hide();
                    $('#defaultRadio123').prop('checked', true);
                }

                // พิมพ์ใบแจ้งหนี้ย้ายออก (แยกจาก printPdf ของหน้าผังห้อง ที่ยิงไป /pdf/receipt_all/ = ใบเสร็จ)
                function printPdfMoveOutInvoice(id){
                    $.ajax({
                        url: '/pdf/invoice/' + id,
                        type: 'GET',
                        success: function(html){
                            var iframe = document.getElementById('print-iframe');
                            if(!iframe){ // เผื่อหน้าที่ include partial นี้ไม่มี iframe สำหรับพิมพ์
                                var w = window.open('', '_blank');
                                w.document.write(html);
                                w.document.close();
                                w.focus();
                                w.print();
                                return;
                            }
                            var doc = iframe.contentWindow.document;
                            doc.open();
                            doc.write(html);
                            doc.close();
                            iframe.onload = function(){
                                iframe.contentWindow.focus();
                                iframe.contentWindow.print();
                            };
                        },
                        error: function(xhr){
                            Swal.fire('ไม่สามารถพิมพ์ใบแจ้งหนี้ได้', '', 'error');
                            console.error(xhr.responseText);
                        }
                    });
                }
            </script>

            @foreach ($mo_receipts as $mo_i => $receipt)
                <x-receipt-card :receipt="$receipt" :title="'ใบเสร็จย้ายออก'.($mo_receipts->count() > 1 ? ' (ครั้งที่ '.($mo_i + 1).')' : '')" class="mt-4">
                        <table class="table table-detail table-bordered">
                            <thead>
                                <tr>
                                    <td width="50%">
                                        @include('partials.bill-head', ['doc' => $receipt, 'heading' => 'span'])
                                    </td>
                                    <td style="color: black;">
                                                @php
                                                    $date = new DateTime(date('Y-m-d', strtotime($receipt->created_at)));
                                                    $englishDay = $date->format('l');
                                                    $payment_channel = [1 => 'เงินสด', 2 => 'โอนเงิน', 3 => 'บัตรเครดิต', 4 => 'Agoda', 5 => 'Expedia', 6 => 'Airbnb', 7 => 'หักจากเงินประกัน'];
                                                @endphp
                                                    <span style="color: black; font-weight: 500;">วันที่รับชำระเงิน</span> &nbsp; &nbsp; &nbsp; {!! $days[$englishDay].' &nbsp;'.date('d/m/Y', strtotime($receipt->created_at)) !!}<br>
                                                    <span style="color: black; font-weight: 500;">ช่องทางการชำระเงิน</span> &nbsp; &nbsp; &nbsp; {{ $payment_channel[$receipt->payment_channel] }}<br>
                                                    <span style="color: black; font-weight: 500;">รับชำระโดย</span> &nbsp; &nbsp; &nbsp; {{ $receipt->user->name }}<br>
                                                    &nbsp;
                                    </td>
                                </tr>
                            </thead>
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
                                @foreach ($receipt->payment_list as $key => $item_payment_list)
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
                                            <td class="text-end">{{ number_format($item_payment_list->price) }}</td>
                                        @endif
                                </tr>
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
                        {{--  --}}
                        @if (filled($receipt->remark))
                            <p class="mt-3 mb-0 text-black"><b>หมายเหตุ</b> : {{ $receipt->remark }}</p>
                        @endif
                        @include('partials.receipt-evidence', ['receipt' => $receipt])
                        <div class="modal-footer rounded-0 d-flex justify-content-between mt-2 pb-0">
                            <button type="button" class="btn btn-label-primary waves-effect" onclick="printPdf({{ $receipt->id }})">
                                <span class="ti-sm ti ti-printer me-2"></span>พิมพ์ใบเสร็จรับเงิน
                            </button>

                            @unless (\App\Support\Perm::deniedReceipt($receipt, 'cancel')) {{-- สิทธิ์ยกเลิกการชำระเงินตามประเภทใบเสร็จ --}}
                            <button type="button" class="btn btn-danger me-2" onclick="changeDeleteReceipt({{ $receipt->id }}, {{ $invoice->id }})">
                                <span>
                                    <i class="ti ti-x"></i>
                                    ยกเลิกใบเสร็จ
                                </span>
                            </button>
                            @endunless
                        </div>
                    </x-receipt-card>
            @endforeach
            @if ($mo_open)
            {{-- ยังไม่ออกใบเสร็จ / แบ่งจ่ายยังไม่ครบ → จบย้ายออกไม่ได้ (move-out.blade.php เช็ค #check_payment_receipt_move_out) --}}
            <input type="hidden" id="check_payment_receipt_move_out" value="1">
            @endif

                                    <form id="payment_receipt_move_out_bill" enctype="multipart/form-data">
                                        @csrf
                                        
                                        <input type="hidden" name="invoice_id" value="{{ @$invoice->id }}">
                                        <input name="ref_room_for_rent_id" type="hidden" value="{{ $invoice->ref_room_for_rent_id }}">
                                        <input name="ref_room_id" type="hidden" value="{{ $invoice->ref_room_id }}">
                                        <input name="ref_contract_id" type="hidden" value="{{ $invoice->ref_contract_id }}">
                                        <input name="payment_format" type="hidden" value="1">
                                        
                                        <input name="ref_type_id" type="hidden" value="4">
                                        <input name="amount" class="total-price" type="hidden">

                                        <input type="hidden" name="id" value="{{$invoice->id}}">
                                        <div class="mt-3" id="payment_receipt" style="display: none;border: 1px solid #dbdade;padding: 15px 2px;">

                                            {{-- จ่ายเต็มจำนวน / แบ่งจ่าย (เฉพาะชำระเงิน ช่องทาง 1-6 — หักจากเงินประกันหักยอดคงเหลือทั้งหมดเสมอ) --}}
                                            @if ($invoice->total_amount > 0)
                                                <div class="ms-3 mt-2">
                                                    @include('partials.split-pay-box', [
                                                        'sp_id' => 'moveout_'.$invoice->id,
                                                        'sp_bill' => $invoice,
                                                        'sp_balance' => max($mo_balance, 0),
                                                        'sp_has_receipt' => $mo_receipts->isNotEmpty(),
                                                        'sp_room' => optional(optional($invoice->room_for_rent)->room)->name,
                                                    ])
                                                </div>
                                            @endif

                                            <div class="mb-3 pb-4" style="padding: 15px 2px;">
                                                <div class="d-flex">
                                                    <div class="flex-grow-1 ms-3 g-3 row">
                                                        <b class="text-black">ช่องทางการชำระเงิน</b> <br>
                                                        <div class="col-sm-11">
                                                            <input name="receipt_payment_channel" class="form-check-input" type="radio" id="defaultRadio1" value="1" checked onclick="togglePaymentReceiptFields()">
                                                            <label class="form-check-label" for="defaultRadio1"> เงินสด </label>
                                                        </div>
                                                        
                                                        <div id="receiptPaymentDetails2">
                                                            <div class="col-sm-6 mb-2">
                                                                <label for="payment_date">วันที่ชำระเงิน</label>
                                                                <input type="text" name="payment_date" class="form-control" placeholder="" id="payment_date" required autocomplete="off" value="{{date('d/m/Y')}}"/>
                                                            </div>
                                                        </div>
                                                        <div class="col-sm-11">
                                                            <input name="receipt_payment_channel" class="form-check-input" type="radio" id="defaultRadio2" value="2" onclick="togglePaymentReceiptFields()"> 
                                                            <label class="form-check-label" for="defaultRadio2"> โอนเงิน </label>
                                                        </div>
                                            
                                                        <!-- แสดงเมื่อเลือก โอนเงิน -->
                                                        <div id="receiptPaymentDetails" style="display:none;">
                                                            
                                                            <div class="col-sm-6 mb-2">
                                                                <label>เลือกบัญชีธนาคาร</label>
                                                                <select class="select2 form-select mb-2" name="ref_bank_id" id="exampleFormControlSelect1">
                                                                    {{-- <option value="" disabled="" selected="selected">บัญชีธนาคาร</option> --}}
                                                                    @foreach ($move_bank as $move_r_bank)
                                                                        <option value="{{ $move_r_bank->id }}">{{ $move_r_bank->bank.' '.$move_r_bank->bank_account_name }}</option>
                                                                    @endforeach
                                                            </div>
                                                            <div class="col-sm-4 mb-2">
                                                                <input type="hidden" name="">
                                                            </div>
                                                                {{-- <div class="col-sm-3 mb-2">
                                                                    <label for="receipt_transfer_time">เวลาโอนเงิน</label><span class="text-danger"> *</span>
                                                                    <input type="time" name="transfer_time" class="form-control" placeholder="" id="receipt_transfer_time" autocomplete="off"/>
                                                                </div> --}}
                                                                <div class="col-sm-6 mb-2">
                                                                    <label for="receipt_payment_date2">วันที่โอนเงิน</label><span class="text-danger"> *</span>
                                                                    <input type="text" name="payment_date2" class="form-control" placeholder="" id="receipt_payment_date2" autocomplete="off" value="{{date('d/m/Y')}}" required/>
                                                                </div>
                                                            <div class="col-sm-10 mt-3" id="receiptSlipBox">
                                                                <label for="paymentReceipt">แนบหลักฐานการโอน / สลิปบัตรเครดิต<span class="text-danger"> *</span></label>
                                                                <input name="evidence_of_money_transfer" type="file" class="form-control mb-2" id="paymentReceipt" accept="image/*">
                                                                <div class="preview-container">
                                                                    <img id="preview1" src="" alt="Preview 1" style="display: none; width:30%">
                                                                </div>
                                                            </div>
                                                        </div>
                                            
                                                        <div class="col-sm-11">
                                                            <input name="receipt_payment_channel" class="form-check-input me-1" type="radio" id="receiptDefaultRadio3" value="3" onclick="togglePaymentReceiptFields()">
                                                            <label class="form-check-label" for="receiptDefaultRadio3"> บัตรเครดิต </label>
                                                        </div>
                                                        {{-- เลือกบัตรเครดิต → ช่องแนบสลิปถูกย้ายมาไว้ตรงนี้ --}}
                                                        <div id="receiptSlipCredit" style="display:none;"></div>
                                                        <div class="col-sm-11">
                                                            <input name="receipt_payment_channel" class="form-check-input me-1" type="radio" id="receiptDefaultRadio4" value="4" onclick="togglePaymentReceiptFields()">
                                                            <label class="form-check-label" for="receiptDefaultRadio4"> Agoda </label>
                                                        </div>
                                                        <div class="col-sm-11">
                                                            <input name="receipt_payment_channel" class="form-check-input me-1" type="radio" id="receiptDefaultRadio5" value="5" onclick="togglePaymentReceiptFields()">
                                                            <label class="form-check-label" for="receiptDefaultRadio5"> Expedia </label>
                                                        </div>
                                                        <div class="col-sm-11">
                                                            <input name="receipt_payment_channel" class="form-check-input me-1" type="radio" id="receiptDefaultRadio6" value="6" onclick="togglePaymentReceiptFields()">
                                                            <label class="form-check-label" for="receiptDefaultRadio6"> Airbnb </label>
                                                        </div>
                                                        {{-- หมายเหตุการชำระเงิน → receipts.remark (ช่องทาง 1-6) --}}
                                                        <div class="col-sm-11 mt-3">
                                                            <label class="form-label">หมายเหตุการชำระเงิน</label>
                                                            <textarea name="receipt_remark" class="form-control" rows="2" placeholder="หมายเหตุ"></textarea>
                                                        </div>

                                                        <div class="col-sm-11 mt-2">
                                                            <b id="totalpayfull">ยอดชำระเงินทั้งหมด&nbsp; <span class="total-price">{{ number_format($invoice->balance_amount) }}</span> &nbsp;บาท</b>
                                                            <b id="totalsplit" style="display: none">ยอดชำระเงินทั้งหมด&nbsp; <span class="total-price_2">0</span> &nbsp;บาท</b>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        
                                        <script>
                                            function togglePaymentReceiptFields() {
                                                const paymentChannel = document.querySelector('input[name="receipt_payment_channel"]:checked').value;
                                                const receiptPaymentDetails = document.getElementById('receiptPaymentDetails');
                                                const receiptPaymentDetails2 = document.getElementById('receiptPaymentDetails2');
                                                // ช่องแนบสลิปใช้ร่วมกัน: โอนเงิน = อยู่ในกล่องโอนเงิน, บัตรเครดิต = ย้ายไปไว้ใต้ตัวเลือกบัตรเครดิต
                                                // บัตรเครดิต(3) / Agoda(4) / Expedia(5) / Airbnb(6) ต้องแนบหลักฐาน → ย้ายกล่องแนบสลิปไปไว้ใต้ตัวเลือกที่เลือก
                                                if (paymentChannel == '3' || paymentChannel == '4' || paymentChannel == '5' || paymentChannel == '6') {
                                                    $('#receiptSlipCredit').insertAfter($('input[name="receipt_payment_channel"]:checked').closest('div')).append($('#receiptSlipBox')).show();
                                                } else {
                                                    $('#receiptPaymentDetails').append($('#receiptSlipBox'));
                                                    $('#receiptSlipCredit').hide();
                                                }
                                                // หากเลือก โอนเงิน (value=2) ให้แสดงฟอร์มเพิ่ม
                                                if (paymentChannel == '2') {
                                                    receiptPaymentDetails.style.display = 'block';
                                                    receiptPaymentDetails2.style.display = 'none';
                                                    $('#receipt_ref_bank_id').attr('required', true);
                                                    $('#receipt_transfer_time').attr('required', true);
                                                    $('#receipt_payment_date2').attr('required', true);
                                                } else {
                                                    receiptPaymentDetails.style.display = 'none';
                                                    receiptPaymentDetails2.style.display = 'block';
                                                    $('#receipt_ref_bank_id').removeAttr('required');
                                                    $('#receipt_transfer_time').removeAttr('required');
                                                    $('#receipt_payment_date2').removeAttr('required')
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
                                            togglePaymentReceiptFields();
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
                                    
                                <div class="mt-3" id="payment_receipt_by_deposit" style="display: none;border: 1px solid #dbdade;padding: 15px 2px;">

                                    <div class="mb-3 pb-4" style="padding: 15px 2px;">
                                        <div class="d-flex">
                                            <div class="flex-grow-1 ms-3 g-3 row">
                                                <b class="text-black">ช่องทางการชำระเงิน</b> <br>
                                                <div class="col-sm-11">
                                                    <input name="receipt_payment_channel" class="form-check-input" type="radio" id="defaultRadio123" value="7">
                                                    <label class="form-check-label" for="defaultRadio123"> หักจากเงินประกัน </label>
                                                </div>
                                                {{-- หมายเหตุ (หักจากเงินประกัน) — ชื่อแยกจากช่องด้านบนเพราะอยู่ฟอร์มเดียวกัน --}}
                                                <div class="col-sm-11">
                                                    <label class="form-label">หมายเหตุการชำระเงิน</label>
                                                    <textarea name="receipt_remark_deposit" class="form-control" rows="2" placeholder="หมายเหตุ"></textarea>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                        <div class="col-sm-11 mt-2 px-4">
                                            <b id="totalpayfullDeposit">ยอดชำระเงินทั้งหมด&nbsp; <span class="total-price">{{ number_format($invoice->balance_amount) }}</span> &nbsp;บาท</b>
                                            <b id="totalsplitDeposit" style="display: none">ยอดชำระเงินทั้งหมด&nbsp; <span class="total-price_2">0</span> &nbsp;บาท</b>
                                        </div>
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
                                <script>
                                    setTimeout(() => {
                                        calculateTotal()
                                    }, 2000);

                                    $('#payment_receipt_move_out_bill').on('submit', function(event) { // บันทึกบิลย้ายออก ใบเสร็จย้ายออก function save_moveout_receipt()
                                        event.preventDefault(); // ป้องกันการส่งฟอร์มปกติ
                                        var moForm = this;
                                        // แบ่งจ่ายใช้ได้เฉพาะ "ชำระเงิน" (#payment_receipt) — "หักจากเงินประกัน" ปิดกล่องแบ่งจ่ายไว้ไม่ให้ส่ง/validate
                                        var moSplit = $('#payment_receipt').is(':visible') && window.splitPay && window.splitPay.isActive(moForm);
                                        if (!$('#payment_receipt').is(':visible')) $(moForm).find('.sp-split-box :input').prop('disabled', true);
                                        if(!this.checkValidity()) {
                                            // ถ้าฟอร์มไม่ถูกต้อง
                                            this.reportValidity();
                                            return console.log('ฟอร์มไม่ถูกต้อง');
                                        }
                                        if (moSplit && !window.splitPay.validate(moForm)) return;
                                        Swal.fire({
                                            title: 'ยืนยันการดำเนินการ?',
                                            text: 'คุณต้องการ ชำระเงิน ใบเสร็จย้ายออก หรือไม่?',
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
                                                    url: '/room/payment-receipt-move-out-bill',
                                                    type: 'POST',
                                                    // FormData เพื่อส่งไฟล์สลิปได้ (serialize ส่งไฟล์ไม่ได้) ; แบ่งจ่าย = แถวในตาราง → payment_list[...] + payment_format 2
                                                    data: moSplit ? window.splitPay.formData(moForm) : new FormData(moForm),
                                                    contentType: false,
                                                    processData: false,
                                                    success: function(response) {
                                                        if(response == true){
                                                            get_move_out();
                                                            calculateTotal()
                                                            calculate_2Price()
                                                            loadData(page);
                                                            summary();
                                                            Swal.fire('ชำระเงินใบเสร็จย้ายออกเรียบร้อยแล้ว', '', 'success');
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
                                                            Swal.fire('เกิดข้อผิดพลาด', (xhr.responseJSON && xhr.responseJSON.message) || '', 'error');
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
<hr>
<div class="col-md mb-4 mb-md-2">
        <div class="accordion mt-3" id="accordionWithIcon">
    @foreach ($cancel_receipts as $cancel_receipt)
        <div class="card accordion-item">
            <h2 class="accordion-header d-flex align-items-center">
            <button
                type="button"
                class="accordion-button bg-label-danger d-flex collapsed"
                data-bs-toggle="collapse"
                data-bs-target="#accordionWithIcon-2{{ $cancel_receipt->id }}"
                aria-expanded="false"
                >
                    <div class="d-flex w-100 justify-content-between me-3">
                        <span>บิลยกเลิกแล้ว : {{ $cancel_receipt->receipt_number }}@if($cancel_receipt->cancel_remark) &nbsp;|&nbsp; เหตุผลการยกเลิก: {{ $cancel_receipt->cancel_remark }}@endif</span>
                        <span>{{ @$cancel_receipt->user_cancel->name }}</span>
                    </div>
            </button>
            </h2>

            <div id="accordionWithIcon-2{{ $cancel_receipt->id }}" class="accordion-collapse collapse p-4" style="background-color: rgb(255 243 243);">
            <div class="accordion-body">
                <table class="table table-detail table-bordered">
                    <thead>
                        <tr>
                            <td width="50%">
                                @include('partials.bill-head', ['doc' => $cancel_receipt, 'heading' => 'span', 'editable' => false])
                            </td>
                            <td style="color: black;">
                                        @php
                                            $date = new DateTime(date('Y-m-d', strtotime($cancel_receipt->created_at)));
                                            $englishDay = $date->format('l');
                                            
                                        @endphp
                                            <span style="color: black; font-weight: 500;">วันที่รับชำระเงิน</span> &nbsp; &nbsp; &nbsp; {!! $days[$englishDay].' &nbsp;'.date('d/m/Y', strtotime($cancel_receipt->created_at)) !!}<br>
                                            <span style="color: black; font-weight: 500;">ช่องทางการชำระเงิน</span> &nbsp; &nbsp; &nbsp; {{ $payment_channel[$cancel_receipt->payment_channel] }}<br>
                                            <span style="color: black; font-weight: 500;">รับชำระโดย</span> &nbsp; &nbsp; &nbsp; {{ $cancel_receipt->user->name }}<br>
                                            &nbsp;
                            </td>
                            
                        </tr>
                    </thead>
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
                        @foreach ($cancel_receipt->payment_list as $item_payment_list)
                        <tr>
                            <td class="{{$item_payment_list->discount == 1 ? "text-danger fw-bold" : ""}}">
                                {{ $item_payment_list->title }}
                                @if($item_payment_list->unit > 0 && $key == 1)    
                                    {{ number_format($item_payment_list->unit) }} = {{ $item_payment_list->unit - 0 }} ยูนิต)
                                @endif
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
                                    <td class="text-end">{{ number_format($item_payment_list->price) }}</td>
                                @endif
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th>รวม</th>
                            <th class="text-end mb-0 fw-bold" style="color: #28c76f !important;">
                            {{ number_format($amount) }}
                            </th>
                        </tr>
                    </tfoot>
                </table>
                @include('partials.receipt-evidence', ['receipt' => $cancel_receipt])
                <p class="mt-3 text-black"><b>หมายเหตุ</b> : {{ $cancel_receipt->remark }}</p>
                <p class="text-black"><b>เหตุผลการยกเลิก</b> : {{ $cancel_receipt->cancel_remark }}</p>
                </div>
            </div>
        </div>
        @endforeach
    </div>
</div>