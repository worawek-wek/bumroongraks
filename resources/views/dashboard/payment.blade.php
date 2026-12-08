<div class="modal-header rounded-0">
    <span class="modal-title">
        <span class="h5" style="color: rgb(232, 255, 226);">ห้อง {{ $invoice->room_for_rent->room->name }}</span>
        <span class="ms-2">
            {{-- {{ date('m/Y', strtotime($invoice->month.' '.$invoice->year)) }} --}}
            @php
            $monthNames = [
                            '1' => 'มกราคม', '2' => 'กุมภาพันธ์', '3' => 'มีนาคม', '4' => 'เมษายน',
                            '5' => 'พฤษภาคม', '6' => 'มิถุนายน', '7' => 'กรกฎาคม', '8' => 'สิงหาคม',
                            '9' => 'กันยายน', '10' => 'ตุลาคม', '11' => 'พฤศจิกายน', '12' => 'ธันวาคม'
                        ];
                        echo $monthNames[$invoice->month].' '.$invoice->year;
            @endphp

        </span>
        <span class="ms-2" style="border: 1px solid #69c2c1;padding: 7px 12px;border-radius: 5px;font-size: smaller;">{{ $invoice->invoice_number }}</span>
    </span>
    <span class="badge bg-label-{{ $invoice->status->color }} m-auto" text-capitalized="" style="font-size: unset;" >
        <span class="ti-md ti {{ $invoice->status->icon }} me-2"></span>{{ $invoice->status->name }}
    </span>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>

    <div class="modal-body pb-1">
        <div class="card shadow-none bg-transparent ms-auto mb-4">
            <ul class="nav nav-pills" role="tablist" style="">
                <li class="nav-item" role="presentation">
                    <button type="button" class="btn btn-outline-primary nav-link active" 
                    role="tab" data-bs-toggle="tab" data-bs-target="#navs-pills-top-edit" aria-controls="navs-pills-top-edit" aria-selected="false" tabindex="-1">
                    <span>
                        <i class="ti-md ti ti-file"></i>
                        <b class="dam">
                        รายละเอียด
                        </b>
                    </span>
                    </button>
                </li>
            </ul>
        </div>
        <div class="tab-content" style="box-shadow: unset;padding:0px">
            <div class="tab-pane fade active show" id="navs-pills-top-edit" role="tabpanel">
                <div class="mb-3" style="border: 1px solid #dbdade;padding: 15px 2px;">
                    <div class="d-flex">
                        <div class="flex-grow-1 ms-3">
                        @include('partials.bill-head', ['doc' => $invoice])
                        </div>
                    </div>
                </div>
            <table class="table table-bordered" id="discount-table">
                <thead>
                    <tr>
                        <th>รายการ</th>
                        <th class="text-end">จำนวนเงิน (บาท)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($invoice->payment_list as $key => $payment_list_item)
                        <tr>
                            {{-- <td>ค่าเช่าห้อง (Room rate) {{ $invoice->room_for_rent->room->name }} เดือน {{ $invoice->month.'/'.$invoice->year }}</td> --}}
                            <td class="{{$payment_list_item->discount == 1 ? "text-danger fw-bold" : ""}}" style="display: flex; align-items: center;">
                                {{ $payment_list_item->title }}@if (strpos($payment_list_item->title, 'Water rate') !== false && strpos($payment_list_item->title, 'ยูนิต') === false){{ number_format($payment_list_item->unit) }}&nbsp;- &nbsp;{{ $invoice->previous_water_unit ?? 0 }} = {{ $payment_list_item->unit-$invoice->previous_water_unit }} ยูนิต)@endif
                            </td>
                            <td class="text-end {{$payment_list_item->discount == 1 ? "text-danger fw-bold" : ""}}">
                            @if ($payment_list_item->unit > 0)
                                <input type="hidden" class="calculate" name="water_amount" id="water_amount" value="{{ $payment_list_item->price }}">
                                    <span id="text_water_amount">
                                        {{ number_format($payment_list_item->price) }}
                                    </span>
                            @else
                                @if ($payment_list_item->discount == 1)
                                    {{ number_format(0-$payment_list_item->price) }}
                                    <input type="hidden" class="calculate" value="{{0-$payment_list_item->price}}">
                                @else
                                    {{ number_format(\App\Models\Room::billItemDisplayPrice(optional($invoice->room_for_rent)->room, $payment_list_item)) }}
                                    <input type="hidden" class="calculate" value="{{$payment_list_item->price}}">
                                @endif
                            @endif
                            </td>
                        </tr>
                        {{-- ค่าเช่าห้องแยกตามรายการที่ตั้งค่าไว้ --}}
                        @include('partials.rent-breakdown-rows', ['item' => $payment_list_item, 'room' => optional($invoice->room_for_rent)->room])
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
                        
            <div class="modal-footer d-flex justify-content-between rounded-0 mt-4">
                <div>
                    <button type="button" class="btn btn-primary waves-effect" onclick="printPdf({{ $invoice->id }})">
                        <span class="ti-md ti ti-printer me-2"></span>พิมพ์ใบแจ้งหนี้
                    </button>
                </div>
                    @foreach ($invoice->receipt as $key => $item_receipt)
                    <x-receipt-card :receipt="$item_receipt" title="ใบเสร็จรับเงิน">
                        @php
                            $payment_chanel = [
                                1 => 'เงินสด',
                                2 => 'โอนเงิน',
                                3 => 'บัตรเครดิต',
                                4 => 'Agoda',
                                5 => 'Expedia',
                                6 => 'Airbnb'
                            ]
                        @endphp
                            <table class="table table-detail table-bordered">
                                <thead>
                                    <tr>
                                        <th width="50%" style="vertical-align: middle;font-weight: 500;">สถานะบิล</th>
                                        <th style="vertical-align: middle; font-weight: 500;">
                                            <div style="display: flex; align-items: center; gap: 4px;">
                                                <i class="ti ti-checkbox text-success" style="font-size: 34px"></i>
                                                <div>
                                                    <span class="text-success">ชำระเงิน ({{ $item_receipt->payment_channel == 1 ? 'ผ่านเคาน์เตอร์หอพัก' : (\App\Models\IncomeExpenses::PAYMENT_CHANNELS[$item_receipt->payment_channel] ?? 'ผ่านเคาน์เตอร์หอพัก') }})</span><br>
                                                    <span style="font-weight: 500; font-size: smaller;">
                                                        เมื่อ {{ date('d/m/Y , H:i น.', strtotime($item_receipt->created_at)) }} โดย {{ $item_receipt->user->name }}
                                                    </span>
                                                </div>
                                            </div>
                                            {{-- <span class="text-danger">ค้างชำระ</span><br> --}}
                                        </th>
                                        
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td> วันที่รับชำระเงิน </td>
                                        <td>
                                        @php
                                            $date = new DateTime(date('Y-m-d', strtotime($item_receipt->created_at)));
                                            $englishDay = $date->format('l');
                                            
                                        @endphp
                                            {!! $days[$englishDay].' &nbsp;'.date('d/m/Y', strtotime($item_receipt->created_at)) !!}</td>
                                    </tr>
                                    <tr>
                                        <td> ช่องทางการชำระเงิน </td>
                                        <td>{{ $payment_chanel[$item_receipt->payment_channel] }}</td>
                                    </tr>
                                </tbody>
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
                                    @foreach ($item_receipt->payment_list as $key => $item_payment_list)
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
                            @if (filled($item_receipt->remark))
                                <p class="mt-3 mb-0 text-black"><b>หมายเหตุ</b> : {{ $item_receipt->remark }}</p>
                            @endif
                            @include('partials.receipt-evidence', ['receipt' => $item_receipt])
                            <div class="modal-footer rounded-0 justify-content-start mt-2 pb-0">
                                <button type="button" class="btn btn-label-primary waves-effect" onclick="printPdfReceipt({{$item_receipt->id}})"><span
                                        class="ti-sm ti ti-printer me-2"></span>พิมพ์ใบเสร็จรับเงิน</button>
                            </div>
                            {{-- ยกเลิกใบเสร็จได้เฉพาะบิลที่ชำระครบแล้ว (สถานะ 5) — ให้ตรงกับหน้า bill/invoice --}}
                            @if ($invoice->ref_status_id == 5)
                                @unless (\App\Support\Perm::deniedReceipt($item_receipt, 'cancel')) {{-- สิทธิ์ยกเลิกการชำระเงินตามประเภทใบเสร็จ --}}
                                <button class="btn btn-danger me-2" onclick="changeDeleteReceipt({{ $item_receipt->id }},{{$invoice->id}})">
                                    <span>
                                        <i class="ti-md ti ti-x"></i>
                                        ยกเลิกใบเสร็จ
                                    </span>
                                </button>
                                @endunless
                            @endif
                    </x-receipt-card>
                    @endforeach
                </div>
                </div>
            </div>
          </div>
        </div>            
    </div>
<script>
    
        $('#transfer_date').datepicker({
            format: 'dd/mm/yyyy', // กำหนดรูปแบบของวันที่
            todayBtn: "linked",   // เพิ่มปุ่มวันนี้
            clearBtn: true,       // เพิ่มปุ่มล้างข้อมูล
            autoclose: true       // เมื่อเลือกวันที่แล้วจะปิดปฏิทิน
        })
        $('#transfer_date2').datepicker({
            format: 'dd/mm/yyyy', // กำหนดรูปแบบของวันที่
            todayBtn: "linked",   // เพิ่มปุ่มวันนี้
            clearBtn: true,       // เพิ่มปุ่มล้างข้อมูล
            autoclose: true       // เมื่อเลือกวันที่แล้วจะปิดปฏิทิน
        })

        
        function paymentChannel(i) {
            $('#payment_channel').val(i);
        }
        function calculatePrice_2() { 
            const inputs = document.querySelectorAll('.calculate_2');  // เลือกทุก input ที่มี class="calculate"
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
            $('.total-price_2').html(total.toLocaleString());

            // อัปเดตค่า total ใน span#total-price
            // document.getElementById('total-price').innerText = total.toLocaleString();
        }
        
        $('#payment_bill').on('submit', function(event) {
            event.preventDefault(); // ป้องกันการส่งฟอร์มปกติ
            if(!this.checkValidity()) {
                // ถ้าฟอร์มไม่ถูกต้อง
                this.reportValidity();
                return console.log('ฟอร์มไม่ถูกต้อง');
            }
            // return alert(123);
            Swal.fire({
                title: 'ยืนยันการดำเนินการ?',
                text: 'คุณต้องการ บันทึกการเปลี่ยนแปลง หรือไม่?',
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
                        url: '{{ $page_url }}/payment_bill', // เปลี่ยน URL เป็นจุดหมายที่ต้องการ
                        type: 'POST',
                        data: formData,
                        processData: false,
                        contentType: false,
                        success: function(response) {
                            if(response == true){
                                $('#invoice').modal('hide');
                                summary();
                                loadData(page);
                                Swal.fire('บันทึกเรียบร้อยแล้ว', '', 'success');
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