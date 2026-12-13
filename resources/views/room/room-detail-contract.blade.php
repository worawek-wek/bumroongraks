        {{-- อันนี้แหละ หน้า สัญญาเช่า -> แสดงข้อมูลสัญญา --}}
        {{-- อันนี้แหละ หน้า สัญญาเช่า -> แสดงข้อมูลสัญญา --}}
        {{-- อันนี้แหละ หน้า สัญญาเช่า -> แสดงข้อมูลสัญญา --}}

        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0" style="color: black;">ข้อมูลสัญญา</h5>
            <div class="d-flex gap-2">
                {{-- พิมพ์สัญญา = แม่แบบจาก ตั้งค่า > สัญญาเช่า ของสาขานี้ (RoomController::print_rental_contract) --}}
                <div class="btn-group">
                    <button type="button" class="btn btn-label-primary" onclick="printRentalContract({{ $contract->contract_id }}, 'th')">
                        <i class="ti ti-printer me-1"></i> พิมพ์สัญญา
                    </button>
                    <button type="button" class="btn btn-label-primary" onclick="printRentalContract({{ $contract->contract_id }}, 'en')" title="พิมพ์สัญญาภาษาอังกฤษ">EN</button>
                </div>
                @if (\App\Support\Perm::allowed(\App\Support\Perm::CONTRACT_EDIT)) {{-- สิทธิ์แก้ไขสัญญาเช่า (47) --}}
                <button type="button" class="btn btn-warning" onclick="edit_contract()">
                    <span>
                        <i class="ti ti-pencil"></i> แก้ไขข้อมูลสัญญา
                    </span>
                </button>
                @endif
            </div>
        </div>
        <style>
        .table-detail td, .table-detail th {
            color: black;
        }
        </style>
            <table class="table table-detail table-bordered mb-4">
                <tbody>
                    <tr>
                        <td width="70%">ชื่อผู้เข้าพัก</td>
                        <td>{{ $contract ? $contract->renterDisplayName() : '' }}</td> {{-- ชื่อตามสัญญา (แยกจากหน้าผู้เช่า) --}}
                    </tr>
                    <tr>
                        <td>เลขบัตรประชาชน/Passport</td>
                        <td>{{ @$contract->id_card_number }}</td>
                    </tr>
                    <tr>
                        <td>เบอร์โทร</td>
                        <td>{{ @$contract->phone }}</td>
                    </tr>
                    <tr>
                        <td>วันที่ทำสัญญา</td>
                        <td>{{ date('d/m/Y', strtotime(@$contract->contract_date)) }}</td>
                    </tr>
                    <tr>
                        <td>ระยะเวลาสัญญา</td>
                        <td>
                            {{ @$contract->period }}
                            @if ($contract->occupancy->booking_type == 1)
                                วัน
                            @else
                                เดือน
                            @endif
                        </td>
                    </tr>
                    @php
                        // ไฮไลต์ช่องวันที่สิ้นสุดสัญญา (เกณฑ์เดียวกับรายการ "ห้องใกล้หมดสัญญา")
                        // เหลือ <= 60 วัน = เหลือง, เลยกำหนดแล้ว = แดง
                        $contract_end_date = @$contract->contract_end_date;
                        $contract_days_left = $contract_end_date && strtotime($contract_end_date)
                            ? \Carbon\Carbon::today()->diffInDays(\Carbon\Carbon::parse($contract_end_date), false)
                            : null;
                        $contract_end_style = '';
                        if (!is_null($contract_days_left)) {
                            if ($contract_days_left < 0) {
                                $contract_end_style = 'background-color:#fbe0e0 !important;font-weight:700;';   // หมดสัญญาแล้ว
                            } elseif ($contract_days_left <= 60) {
                                $contract_end_style = 'background-color:#fff3cd !important;font-weight:700;';   // ใกล้หมดสัญญา
                            }
                        }
                    @endphp
                    <tr>
                        <td style="{{ $contract_end_style }}">วันที่สิ้นสุดสัญญา</td>
                        <td style="{{ $contract_end_style }}">{{ date('d/m/Y', strtotime(@$contract->contract_end_date)) }}</td>
                    </tr>
                    <tr>
                        <td>ค่าน้ำ(แรกเข้า)</td>
                        <td>{{ (int) $contract->water_meter_start_living }} หน่วย</td>
                    </tr>
                    <tr>
                        <td>ค่าไฟฟ้า(แรกเข้า)</td>
                        <td>{{ (int) $contract->electricity_meter_start_living }} หน่วย</td>
                    </tr>
                    <tr>
                        <td>ค่าเช่าห้อง</td>
                        <td>
                            {{ @number_format($room->monthly_rent) }}
                            {{-- แยกรายการตามหน้าตั้งค่าค่าเช่าห้อง (แสดงเมื่อมีมากกว่า 1 รายการ) --}}
                            @if ($room && count($room->rent_breakdown) > 1)
                                @foreach ($room->rent_breakdown as $rent_row)
                                    <div class="small text-muted">- {{ $rent_row['name'] }} {{ number_format($rent_row['price']) }}</div>
                                @endforeach
                            @endif
                        </td>
                    </tr>
                </tbody>    
            </table>
        
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0" style="color: black;">ข้อมูลการชำระเงิน</h5>
            {{-- <button class="btn btn-warning" onclick="openDe({{ @$rent_bill->id }} , {{ $contract->contract_id }})"
                role="tab" data-bs-toggle="tab" data-bs-target="#navs-pills-top-contract-edit" aria-controls="navs-pills-top-contract-edit" aria-selected="false" tabindex="-1"
                @if(($contract->security_deposit) <= $all_receipts->sum->amount)
                disabled
                @endif
                >
                <span>
                    <i class="ti ti-pencil"></i> แก้ไขการชำระเงิน
                </span>
            </button> --}}
        </div>

{{--  --}}
        {{-- @if(($contract->security_deposit+$rent_bill_room->total_amount) > $all_receipts->sum->amount) --}}

        {{-- <h5 class="text-center text-danger">ยอดค้างชำระเงินทั้งหมด&nbsp; <span>
            {{ number_format(($contract->security_deposit+$rent_bill_room->total_amount) - $all_receipts->sum->amount) }}
            </span> &nbsp;บาท
        </h5> --}}
            {{-- <form id="deposit_form">
                {!! $room_deposit_form !!}
            </form> --}}
        {{-- @else

        <h5 class="text-center text-success">ชำระเงินแล้ว&nbsp;
            @php
                $total = $receipt_jong->total_amount ?? 0;
             foreach ($all_receipts as $key => $item){
                    $total += $item->total_amount;
             }
             echo number_format($total)." บาท"
            @endphp
        </h5>
        
        @endif --}}
{{--  --}}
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
        {{-- ///////////////////////////////////////////////////////////////////////////////////////////////////// --}}
        {{-- ///////////////////////////////////////////////////////////////////////////////////////////////////// --}}
        {{-- ///////////////////////////////////////////////////////////////////////////////////////////////////// --}}
        {{-- บิลแรกเข้า --}}
        {{-- บิลแรกเข้า --}}
        {{-- id = จุดหมายของการ scroll หลังชำระเงินบิลแรกเข้า (ดู get_contract ใน room/view.blade.php) --}}
        {{-- d-flex flex-column + order-first ที่การ์ดใบแจ้งหนี้ → ใบแจ้งหนี้ (ยอดค้าง) แสดงบนสุด เหนือใบเสร็จ --}}
        <div id="section-initial-bill" class="p-4 mb-2 d-flex flex-column" style="border: 1px solid #59d57a;border-radius: 5px;">
            {{-- ใบเสร็จทุกใบของบิลแรกเข้า (แบ่งจ่ายได้หลายใบ) แล้วตามด้วยฟอร์มชำระเงินถ้ายังมียอดค้าง --}}
            @php $ib_receipts = $rent_bill_room->receipt ?? collect(); @endphp
            @foreach ($ib_receipts as $ib_i => $ib_receipt)
                <x-receipt-card :receipt="$ib_receipt" :title="'ใบเสร็จบิลแรกเข้า'.(count($ib_receipts) > 1 ? ' (ครั้งที่ '.($ib_i + 1).')' : '')" :open="false" flush class="mb-3">
                <table class="table table-detail table-bordered">
                    <thead>
                        <tr>
                            <td width="50%">
                                @include('partials.bill-head', ['doc' => $ib_receipt, 'heading' => 'span'])
                            </td>
                            <td style="color: black;">
                                        @php
                                            $date = new DateTime(date('Y-m-d', strtotime($ib_receipt->created_at)));
                                            $englishDay = $date->format('l');
                                            
                                        @endphp
                                            <span style="color: black; font-weight: 500;">วันที่รับชำระเงิน</span> &nbsp; &nbsp; &nbsp; {!! $days[$englishDay].' &nbsp;'.date('d/m/Y', strtotime($ib_receipt->created_at)) !!}<br>
                                            <span style="color: black; font-weight: 500;">ช่องทางการชำระเงิน</span> &nbsp; &nbsp; &nbsp; {{ $payment_chanel[$ib_receipt->payment_channel] }}<br>
                                            <span style="color: black; font-weight: 500;">รับชำระโดย</span> &nbsp; &nbsp; &nbsp; {{ $ib_receipt->user->name }}<br>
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
                        @foreach ($ib_receipt->payment_list as $item_payment_list)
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
                                    <td class="text-end">{{ number_format(\App\Models\Room::billItemDisplayPrice($room, $item_payment_list)) }}</td>
                                @endif
                        </tr>
                        {{-- แถวย่อยค่าเช่าแยกรายการ — ขึ้นเฉพาะใบเสร็จที่มีแถว "ค่าเช่าห้อง (Room rate)" (ใบเสร็จเงินประกันไม่มี จึงไม่ขึ้น) --}}
                        @include('partials.rent-breakdown-rows', ['item' => $item_payment_list, 'room' => $room])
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
                {{--  --}}
                @include('partials.receipt-evidence', ['receipt' => $ib_receipt])
                <p class="mt-3 text-black"><b>หมายเหตุ</b> : {{ $ib_receipt->remark }}</p>
                <div class="modal-footer rounded-0 justify-content-between mt-2 pb-0">
                    <button type="button" class="btn btn-label-primary waves-effect" onclick="printPdf({{$ib_receipt->id}})"><span
                            class="ti-sm ti ti-printer me-2"></span>พิมพ์ใบเสร็จรับเงิน</button>
                    @unless (\App\Support\Perm::deniedReceipt($ib_receipt, 'cancel')) {{-- สิทธิ์ยกเลิกการชำระเงินตามประเภทใบเสร็จ --}}
                    <button type="button" class="btn btn-danger me-2" onclick="changeDeleteReceipt({{ $ib_receipt->id }}, {{ $ib_receipt->ref_rent_bill_id }})">
                        <span>
                            <i class="ti ti-x"></i>
                            ยกเลิกใบเสร็จ
                        </span>
                    </button>
                    @endunless
                </div>
                </x-receipt-card>
            @endforeach
            @if ($rent_bill_room && (count($ib_receipts) == 0 || $rent_bill_room->balance_amount > 0))
            {{-- //////////////////////////////////////////////////////////////////////////// --}}
            {{-- Form ชำระเงิน บิลแรกเข้า --}}
            {{-- Form ชำระเงิน บิลแรกเข้า --}}
            {{-- ฟอร์มชำระเงินพับไว้ตอนเปิดแท็บ (กางเองหลังบันทึกรายการ — ดู showInvoiceSection) --}}
            <x-receipt-card title="บิลแรกเข้า" :number="$rent_bill_room->invoice_number" :amount="$rent_bill_room->total_amount" :overdue="true" color="danger" :open="false" flush class="order-first mb-3">
            <form id="initial_bill">
                <input name="ref_occupancy_id" type="hidden" value="{{ $contract->ref_occupancy_id }}">
                <input name="ref_room_id" type="hidden" value="{{ $contract->ref_room_id }}">
                <input name="ref_rent_bill_id" type="hidden" value="{{ $rent_bill_room->id }}">
                <input name="ref_contract_id" type="hidden" value="{{ $contract->contract_id }}">
                <input name="ref_renter_id" type="hidden" value="{{ $contract->renter_id }}">
                <input name="ref_type_id" type="hidden" value="2">
                <input name="amount" class="total-price" type="hidden">
                {{-- แสดงใบแจ้งหนี้เป็นค่าเริ่มต้น — ฟอร์มแก้ไขรายการ (.bill-edit-view) ซ่อนไว้ กด "แก้ไขรายการ" จึงแสดง --}}
                @include('room.partials.bill-invoice-view', ['bill' => $rent_bill_room, 'title' => 'ใบแจ้งหนี้บิลแรกเข้า'])
                <div class="flex-grow-1 ms-3 g-3 row bill-edit-view" style="display:none;">
                    <b class="text-black" style="font-size: large;">รูปแบบการชำระเงิน</b> <br>
                        <div class="col-sm-11">
                            <input name="payment_format" class="form-check-input me-1" type="radio" id="checksplit2" value="2" checked > 
                            <label class="form-check-label" for="checksplit2"> จ่ายเต็มจำนวน </label>
                        </div>
                        <div class="col-sm-11" id="divsplit2">
                            
                            <table class="table table-detail border-dbdade" id="rent-bill-contract-table2">
                                <thead>
                                    <tr>
                                        <th>รายการ</th>
                                        <th width="35%">จำนวนเงิน (บาท)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {{-- รายการที่มีอยู่ในบิลแล้ว (ค่าเช่าห้อง / ค่าบริการ / ส่วนลด / รายการหัก) มาจากตอนทำสัญญา
                                         จึงแก้ไข-ลบไม่ได้ และแสดงผลแบบเดียวกับบิลค่าเช่า (ส่วนลด = แดง + ติดลบ)
                                         แถวที่เพิ่มใหม่จากปุ่ม "เพิ่มส่วนลด" / "เพิ่มรายการ" ยังแก้ไขได้ตามเดิม --}}
                                    @foreach ($rent_bill_room->payment_list as $key => $rent_bill_room_list)
                                        {{-- แถวที่ผู้ใช้เพิ่มเองแล้วกด "บันทึกรายการ" ไว้ (new_list_from_incomplate = 1) → ยังแก้ไข/ลบได้ --}}
                                        @if ($rent_bill_room_list['new_list_from_incomplate'] == 1)
                                            <tr style="background-color: {{ $rent_bill_room_list['discount'] == 1 ? 'rgb(252 228 228)' : 'rgb(255 240 225)' }};">
                                                <td>
                                                    <input name="rent_payment_list[title][]" type="text" class="form-control" placeholder="{{ $rent_bill_room_list['discount'] == 1 ? 'หัวข้อส่วนลด' : 'หัวข้อรายการ' }}" value="{{ $rent_bill_room_list['title'] }}" required />
                                                </td>
                                                <td class="text-end">
                                                    <div style="display: flex; align-items: center; gap: 10px;">
                                                        <input name="rent_payment_list[price][]" type="number" class="form-control calculateR @if($rent_bill_room_list['discount'] == 1) r-discount_price @endif" oninput="calculatePPrice()" placeholder="จำนวนเงิน" value="{{ $rent_bill_room_list['price'] + 0 }}" required style="flex: 1;" autocomplete="off" />
                                                        <input name="rent_payment_list[discount][]" type="hidden" value="{{ $rent_bill_room_list['discount'] }}">
                                                        <input name="rent_payment_list[ref_room_rent_item_id][]" type="hidden" value="">
                                                        <input name="rent_payment_list[added][]" type="hidden" value="1">
                                                        <input name="rent_payment_list[id][]" type="hidden" value="">
                                                        <button type="button" class="btn btn-danger btn-sm r-remove-row">ลบ</button>
                                                    </div>
                                                </td>
                                            </tr>
                                            @continue
                                        @endif
                                        @php
                                            $rc_is_discount = $rent_bill_room_list['discount'] == 1;
                                            $rc_text_class  = $rc_is_discount ? 'text-danger fw-bold' : '';
                                            // บิลเก่าที่ค่าเช่ารวมเป็นรายการเดียว (แสดงแยกด้วย rent-breakdown-rows) → คงล็อคไว้
                                            // เพราะราคาที่แสดงเป็นแค่ส่วนค่าเช่าห้อง ไม่ใช่ราคาที่เก็บจริงของรายการ
                                            $rc_locked = count(\App\Models\Room::rentRowsOfBillItem($room, $rent_bill_room_list)) > 1;
                                        @endphp
                                        @if (!$rc_locked)
                                            {{-- แถวเดิมจากตอนทำสัญญา — แก้ไขชื่อรายการ/ยอดเงินได้ (ส่ง id ไปให้ save_bill_items อัปเดตแถวเดิม) --}}
                                            <tr @if(in_array($rent_bill_room_list['title'], ['หักจากค่าจองห้องพัก','หักจากยอดชำระเงินล่วงหน้า']) && $key > 0) style="background-color: #e6e6e6" @endif >
                                                <td>
                                                    <input name="rent_payment_list[title][]" type="text" class="form-control {{ $rc_text_class }}" placeholder="หัวข้อรายการ" value="{{ $rent_bill_room_list['title'] }}" required />
                                                </td>
                                                <td class="text-end">
                                                    <input name="rent_payment_list[price][]" type="number" class="form-control text-end calculateR {{ $rc_text_class }} @if($rc_is_discount) r-discount_price @endif" oninput="calculatePPrice()" placeholder="จำนวนเงิน" value="{{ $rent_bill_room_list['price'] + 0 }}" min="0" step="any" required autocomplete="off" />
                                                    <input name="rent_payment_list[discount][]" type="hidden" value="{{ $rent_bill_room_list['discount'] }}">
                                                    <input name="rent_payment_list[ref_room_rent_item_id][]" type="hidden" value="{{ $rent_bill_room_list['ref_room_rent_item_id'] }}">
                                                    <input name="rent_payment_list[added][]" type="hidden" value="0">
                                                    <input name="rent_payment_list[id][]" type="hidden" value="{{ $rent_bill_room_list['id'] }}">
                                                </td>
                                            </tr>
                                            @continue
                                        @endif
                                        <tr @if(in_array($rent_bill_room_list['title'], ['หักจากค่าจองห้องพัก','หักจากยอดชำระเงินล่วงหน้า']) && $key > 0) style="background-color: #e6e6e6" @endif >
                                            <td class="{{ $rc_text_class }}">
                                                {{ $rent_bill_room_list['title'] }}
                                                <input name="rent_payment_list[title][]" type="hidden" value="{{ $rent_bill_room_list['title'] }}">
                                            </td>
                                            <td class="text-end {{ $rc_text_class }}">
                                                {{ number_format($rc_is_discount ? 0-$rent_bill_room_list['price'] : \App\Models\Room::billItemDisplayPrice($room, $rent_bill_room_list)) }}
                                                <input name="rent_payment_list[price][]" type="hidden" class="calculateR @if($rc_is_discount) r-discount_price @endif" value="{{ $rent_bill_room_list['price'] }}">
                                                <input name="rent_payment_list[discount][]" type="hidden" value="{{ $rent_bill_room_list['discount'] }}">
                                                <input name="rent_payment_list[ref_room_rent_item_id][]" type="hidden" value="{{ $rent_bill_room_list['ref_room_rent_item_id'] }}">
                                                <input name="rent_payment_list[added][]" type="hidden" value="0">
                                                <input name="rent_payment_list[id][]" type="hidden" value="">
                                            </td>
                                        </tr>
                                        {{-- ค่าเช่าห้องแยกตามรายการที่ตั้งค่าไว้ (แสดงผลอย่างเดียว ไม่มี input ไม่กระทบยอดรวม) --}}
                                        @include('partials.rent-breakdown-rows', ['item' => $rent_bill_room_list, 'room' => $room])
                                    @endforeach

                                </tbody>
                                <tfoot>
                                    <tr>
                                        <th>รวม</th>
                                        <th class="text-end mb-0 fw-bold r-total-price">
                                            {{ number_format($rent_bill_room->total_amount) }}
                                        </th>
                                    </tr>
                                </tfoot>
                            </table>
                            <div class="mt-4 text-end col-12">
                                <button
                                        id="add_discount2"
                                        style="padding-right: 14px;padding-left: 14px;"
                                        class="btn btn-sm buttons-collection btn-label-danger waves-effect waves-light me-2"
                                        tabindex="0" aria-controls="DataTables_Table_0"
                                        type="button" aria-haspopup="dialog"
                                        aria-expanded="false">
                                    <span>
                                    <i class="ti ti-plus"></i> เพิ่มส่วนลด</span>
                                </button>
                                <button
                                        id="add_expenses2"
                                        style="padding-right: 14px;padding-left: 14px;"
                                        class="btn btn-sm buttons-collection btn-label-warning waves-effect waves-light me-2"
                                        tabindex="0" aria-controls="DataTables_Table_0"
                                        type="button" aria-haspopup="dialog"
                                        aria-expanded="false">
                                    <span>
                                    <i class="ti ti-plus"></i> เพิ่มรายการ</span>
                                </button>
                            </div>
                                <label class="mt-4" for="">หมายเหตุ</label>
                                <textarea class="form-control" name="remark">{{ $rent_bill_room->remark }}</textarea>
                            {{-- บันทึกรายการ/ส่วนลดที่เพิ่ม ลงบิลไว้ก่อน โดยยังไม่ชำระเงิน --}}
                            <div class="mt-3 text-end col-12">
                                <button
                                        style="padding-right: 14px;padding-left: 14px;"
                                        class="btn btn-sm buttons-collection btn-warning waves-effect waves-light me-2 btn_save_bill_items"
                                        data-list-key="rent_payment_list" data-section="#section-initial-bill"
                                        type="button">
                                    <span>
                                    <i class="ti ti-device-floppy"></i> บันทึกรายการ</span>
                                </button>
                            </div>
                    </div>
                </div>
                    {{-- ช่องทางการชำระเงิน + ปุ่มยืนยัน — ซ่อนไว้ก่อน แสดงเมื่อกดปุ่ม "ชำระเงิน" บนใบแจ้งหนี้ (partials/bill-invoice-view) --}}
                    <div class="bill-pay-section" style="display:none;">
                    <div class="ms-3 mt-4">
                        @include('partials.split-pay-box', ['sp_id' => 'initial_'.$rent_bill_room->id, 'sp_bill' => $rent_bill_room, 'sp_room' => $room->name])
                    </div>
                    <div class="d-flex mt-4">
                        <div class="flex-grow-1 ms-3 g-3 row">
                            <b class="text-black" style="font-size: large;">ช่องทางการชำระเงิน</b> <br>
                            <div class="col-sm-11">
                                <input name="payment_channel" class="form-check-input me-1 initial_bill_payment_channel" type="radio" id="payByCash_1" value="1" checked>
                                <label class="form-check-label" for="payByCash_1"> เงินสด </label>
                            </div>

                            <div id="paymentChanel_1">
                                <div class="col-sm-6 mb-2">
                                    <label for="payment_date_1">วันที่ชำระเงิน</label>
                                    <input type="text" name="payment_date" class="form-control" placeholder="" id="payment_date_1" autocomplete="off" value="{{date('d/m/Y')}}"/>
                                </div>
                            </div>

                            <div class="col-sm-11">
                                <input name="payment_channel" class="form-check-input me-1 initial_bill_payment_channel" type="radio" id="payByTransfer_1" value="2">
                                <label class="form-check-label" for="payByTransfer_1"> โอนเงิน </label>
                            </div>

                            <!-- แสดงเมื่อเลือก โอนเงิน -->
                            <div id="paymentChanel_2" style="display:none;">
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
                                    <label for="payment_date_2">วันที่โอนเงิน</label><span class="text-danger"> *</span>
                                    <input type="text" name="payment_date2" class="form-control" placeholder="" id="payment_date_2" autocomplete="off" value="{{date('d/m/Y')}}" required/>
                                </div>
                                <div class="col-sm-10 mt-3" id="initialSlipBox">
                                    <label for="evidence_of_money_transfer">แนบหลักฐานการโอน / สลิปบัตรเครดิต<span class="text-danger"> *</span></label>
                                    <input type="file" class="file-input form-control mb-2" data-preview="preview1" name="evidence_of_money_transfer" accept="image/*">
                                    <div class="preview-container">
                                        <img id="preview1" style="display: none; width:30%">
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-11">
                                <input name="payment_channel" class="form-check-input me-1 initial_bill_payment_channel" type="radio" id="defaultRadio3" value="3"> 
                                <label class="form-check-label" for="defaultRadio3"> บัตรเครดิต </label>
                            </div>
                            {{-- เลือกบัตรเครดิต → ช่องแนบสลิปถูกย้ายมาไว้ตรงนี้ --}}
                            <div id="initialSlipCredit" style="display:none;"></div>
                            <div class="col-sm-11">
                                <input name="payment_channel" class="form-check-input me-1 initial_bill_payment_channel" type="radio" id="defaultRadio4" value="4"> 
                                <label class="form-check-label" for="defaultRadio4"> Agoda </label>
                            </div>
                            <div class="col-sm-11">
                                <input name="payment_channel" class="form-check-input me-1 initial_bill_payment_channel" type="radio" id="defaultRadio5" value="5"> 
                                <label class="form-check-label" for="defaultRadio5"> Expedia </label>
                            </div>
                            <div class="col-sm-11">
                                <input name="payment_channel" class="form-check-input me-1 initial_bill_payment_channel" type="radio" id="defaultRadio6" value="6"> 
                                <label class="form-check-label" for="defaultRadio6"> Airbnb </label>
                            </div>

                            {{-- หมายเหตุการชำระเงิน → receipts.remark (ช่อง remark ในฟอร์มแก้ไขรายการ = หมายเหตุบิล ซ่อนอยู่ตอนชำระ) --}}
                            <div class="col-sm-11 mt-3">
                                <label class="form-label">หมายเหตุการชำระเงิน</label>
                                <textarea name="payment_remark" class="form-control" rows="2" placeholder="หมายเหตุ"></textarea>
                            </div>
                            <div class="col-sm-11 mt-3">
                                <b id="totalpayfull2">ยอดชำระเงินทั้งหมด&nbsp;
                                    <span class="r-total-price">
                                        0
                                    </span> 
                                    &nbsp;บาท
                                </b>
                            </div>
                        </div>
                    </div>
                <div class="modal-footer rounded-0 justify-content-center mt-4" align="center">
                    {{-- <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">ยกเลิก</button> --}}
                    <button class="btn btn-info" type="submit">
                        <span>
                            <i class="ti-sm ti ti-report-money"></i>
                            <b>
                                ชำระเงินบิลแรกเข้า
                            </b>
                        </span>
                    </button>
                </div>
                    </div>{{-- /.bill-pay-section --}}
            </form>
            </x-receipt-card>
            @endif
            <hr>
            <div class="col-md mb-4 mb-md-2">
                  <div class="accordion mt-3" id="accordionWithIcon">
                @foreach ($rent_bill_room->cancel_receipt as $cancel_receipt)
                    <div class="card accordion-item">
                      <h2 class="accordion-header d-flex align-items-center">
                        <button
                            type="button"
                            class="accordion-button bg-label-danger d-flex collapsed"
                            data-bs-toggle="collapse"
                            data-bs-target="#accordionWithIcon-1{{ $cancel_receipt->id }}"
                            aria-expanded="false"
                            >
                                <div class="d-flex w-100 justify-content-between me-3">
                                    <span>บิลยกเลิกแล้ว : {{ $cancel_receipt->receipt_number }}@if($cancel_receipt->cancel_remark) &nbsp;|&nbsp; เหตุผลการยกเลิก: {{ $cancel_receipt->cancel_remark }}@endif</span>
                                    <span>{{ @$cancel_receipt->user_cancel->name }}</span>
                                </div>
                        </button>
                      </h2>

                      <div id="accordionWithIcon-1{{ $cancel_receipt->id }}" class="accordion-collapse collapse p-4" style="background-color: rgb(255 243 243);">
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
                                                        <span style="color: black; font-weight: 500;">ช่องทางการชำระเงิน</span> &nbsp; &nbsp; &nbsp; {{ $payment_chanel[$cancel_receipt->payment_channel] }}<br>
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
        </div>

        {{-- ///////////////////////////////////////////////////////////////////////////////////////////////////// --}}
        {{-- ///////////////////////////////////////////////////////////////////////////////////////////////////// --}}
        {{-- ///////////////////////////////////////////////////////////////////////////////////////////////////// --}}
        {{-- บิลค่าประกัน --}}
        {{-- บิลค่าประกัน --}}

        {{-- id = จุดหมายของการ scroll หลังชำระเงินค่าประกัน (ดู get_contract ใน room/view.blade.php) --}}
        {{-- การจองที่ไม่มีบิลค่าประกัน (เช่น รายวันที่ไม่เก็บประกัน) → ไม่แสดงส่วนนี้ ไม่งั้น ->receipt บน null = 500 --}}
        @if ($rent_bill_contract)
        <div id="section-deposit-bill" class="p-4 mb-2 d-flex flex-column" style="border: 1px solid #59d57a;border-radius: 5px;">
            {{-- ใบเสร็จทุกใบของบิลค่าประกัน (แบ่งจ่ายได้หลายใบ) แล้วตามด้วยฟอร์มชำระเงินถ้ายังมียอดค้าง --}}
            @php $dp_receipts = $rent_bill_contract->receipt; @endphp
            @foreach ($dp_receipts as $dp_i => $dp_receipt)
                <x-receipt-card :receipt="$dp_receipt" :title="'ใบเสร็จค่าประกัน'.(count($dp_receipts) > 1 ? ' (ครั้งที่ '.($dp_i + 1).')' : '')" :open="false" flush class="mb-3">
                <table class="table table-detail table-bordered">
                    <thead>
                        <tr>
                            <td width="50%">
                                @include('partials.bill-head', ['doc' => $dp_receipt, 'heading' => 'span'])
                            </td>
                            <td style="color: black;">
                                        @php
                                            $date = new DateTime(date('Y-m-d', strtotime($dp_receipt->created_at)));
                                            $englishDay = $date->format('l');
                                            
                                        @endphp
                                            <span style="color: black; font-weight: 500;">วันที่รับชำระเงิน</span> &nbsp; &nbsp; &nbsp; {!! $days[$englishDay].' &nbsp;'.date('d/m/Y', strtotime($dp_receipt->created_at)) !!}<br>
                                            <span style="color: black; font-weight: 500;">ช่องทางการชำระเงิน</span> &nbsp; &nbsp; &nbsp; {{ $payment_chanel[$dp_receipt->payment_channel] }}<br>
                                            <span style="color: black; font-weight: 500;">รับชำระโดย</span> &nbsp; &nbsp; &nbsp; {{ $dp_receipt->user->name }}<br>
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
                        @foreach ($dp_receipt->payment_list as $item_payment_list)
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
                                    <td class="text-end">{{ number_format(\App\Models\Room::billItemDisplayPrice($room, $item_payment_list)) }}</td>
                                @endif
                        </tr>
                        {{-- แถวย่อยค่าเช่าแยกรายการ — ขึ้นเฉพาะใบเสร็จที่มีแถว "ค่าเช่าห้อง (Room rate)" (ใบเสร็จเงินประกันไม่มี จึงไม่ขึ้น) --}}
                        @include('partials.rent-breakdown-rows', ['item' => $item_payment_list, 'room' => $room])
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
                @include('partials.receipt-evidence', ['receipt' => $dp_receipt])
                <p class="mt-3 text-black"><b>หมายเหตุ</b> : {{ $dp_receipt->remark }}</p>
                <div class="modal-footer rounded-0 justify-content-between mt-2 pb-0">
                    <button type="button" class="btn btn-label-primary waves-effect" onclick="printPdf({{$dp_receipt->id}})"><span
                            class="ti-sm ti ti-printer me-2"></span>พิมพ์ใบเสร็จรับเงิน</button>
                    @unless (\App\Support\Perm::deniedReceipt($dp_receipt, 'cancel')) {{-- สิทธิ์ยกเลิกการชำระเงินตามประเภทใบเสร็จ --}}
                    <button type="button" class="btn btn-danger me-2" onclick="changeDeleteReceipt({{ $dp_receipt->id }}, {{ $dp_receipt->ref_rent_bill_id }})">
                        <span>
                            <i class="ti ti-x"></i>
                            ยกเลิกใบเสร็จ
                        </span>
                    </button>
                    @endunless
                </div>
                </x-receipt-card>
            @endforeach

            @if (count($dp_receipts) == 0 || $rent_bill_contract->balance_amount > 0)
            
            {{-- //////////////////////////////////////////////////////////////////////////// --}}
            {{-- Form ชำระเงิน บิลค่าประกัน --}}
            {{-- Form ชำระเงิน บิลค่าประกัน --}}

            {{-- ฟอร์มชำระเงินพับไว้ตอนเปิดแท็บ (กางเองหลังบันทึกรายการ — ดู showInvoiceSection) --}}
            <x-receipt-card title="บิลค่าประกัน" :number="$rent_bill_contract->invoice_number" :amount="$rent_bill_contract->total_amount" :overdue="true" color="danger" :open="false" flush class="order-first mb-3">
            <form id="deposit_form">
                <input name="ref_occupancy_id" type="hidden" value="{{ $contract->ref_occupancy_id }}">
                <input name="ref_room_id" type="hidden" value="{{ $contract->ref_room_id }}">
                <input name="ref_rent_bill_id" type="hidden" value="{{ $rent_bill_contract->id }}">
                <input name="ref_contract_id" type="hidden" value="{{ $contract->contract_id }}">
                <input name="ref_renter_id" type="hidden" value="{{ $contract->renter_id }}">
                <input name="ref_type_id" type="hidden" value="2">
                <input name="delete_old_payment_list_invoice" type="hidden" value="1"> {{-- ถ้าส่ง delete_old_payment_list_invoice ให้ลบ payment_list อันเดิมให้หมด แล้ว สร้างใหม่ --}}
                <input name="amount" class="total-price" type="hidden">
                {{-- แสดงใบแจ้งหนี้เป็นค่าเริ่มต้น — ฟอร์มแก้ไขรายการ (.bill-edit-view) ซ่อนไว้ กด "แก้ไขรายการ" จึงแสดง --}}
                @include('room.partials.bill-invoice-view', ['bill' => $rent_bill_contract, 'title' => 'ใบแจ้งหนี้ค่าประกัน'])
                <div class="flex-grow-1 ms-3 g-3 row bill-edit-view" style="display:none;">
                    <b class="text-black" style="font-size: large;">รูปแบบการชำระเงิน</b> <br>
                        <div class="col-sm-11">
                            <input name="payment_format" class="form-check-input me-1" type="radio" id="checksplit2" value="2" checked > 
                            <label class="form-check-label" for="checksplit2"> จ่ายเต็มจำนวน </label>
                        </div>
                        <div class="col-sm-11" id="divsplit2">
                            
                            <table class="table table-detail border-dbdade" id="prakan-contract-table2">
                                <thead>
                                    <tr>
                                        <th>รายการ</th>
                                        <th width="35%">จำนวนเงิน (บาท)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($rent_bill_contract->payment_list as $bill_list)
                                        <tr @if($bill_list['discount'] == 1) style="background-color: rgb(252, 228, 228);" @endif>
                                            <td>
                                                {{-- {{ $bill_list['title'] }} --}}
                                                <input name="prakan_payment_list[title][]" class="form-control" type="text" value="{{ $bill_list['title'] }}">
                                            </td>
                                            <td class="text-end">
                                                <div style="display: flex; align-items: center; gap: 10px;">
                                                    <input type="number" name="prakan_payment_list[price][]" class="form-control calculateP @if($bill_list['discount'] == 1) p-discount_price @endif" value="{{ (int) $bill_list['price'] }}" placeholder="จำนวนเงิน" oninput="calculatePPrice()">
                                                    <input name="prakan_payment_list[discount][]" type="hidden" value="{{ $bill_list['discount'] }}">
                                                    <button type="button" class="btn btn-danger btn-sm r-remove-row">ลบ</button>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach

                                </tbody>
                                <tfoot>
                                    <tr>
                                        <th>รวม</th>
                                        <th class="text-end mb-0 fw-bold total-price">
                                            {{-- {{ $receipt_amount_total }} --}}
                                        </th>
                                    </tr>
                                </tfoot>
                            </table>
                            <div class="mt-4 text-end col-12">
                                <button
                                        id="prakan_add_discount2"
                                        style="padding-right: 14px;padding-left: 14px;"
                                        class="btn btn-sm buttons-collection btn-label-danger waves-effect waves-light me-2"
                                        tabindex="0" aria-controls="DataTables_Table_0"
                                        type="button" aria-haspopup="dialog"
                                        aria-expanded="false">
                                    <span>
                                    <i class="ti ti-plus"></i> เพิ่มส่วนลด</span>
                                </button>
                                <button
                                        id="prakan_add_expenses2"
                                        style="padding-right: 14px;padding-left: 14px;"
                                        class="btn btn-sm buttons-collection btn-label-warning waves-effect waves-light me-2"
                                        tabindex="0" aria-controls="DataTables_Table_0"
                                        type="button" aria-haspopup="dialog"
                                        aria-expanded="false">
                                    <span>
                                    <i class="ti ti-plus"></i> เพิ่มรายการ</span>
                                </button>
                            </div>
                                <label class="mt-4" for="">หมายเหตุ</label>
                                <textarea class="form-control" name="remark">{{ $rent_bill_contract->remark }}</textarea>
                            {{-- บันทึกรายการ/ส่วนลดที่เพิ่ม-แก้ไข ลงบิลไว้ก่อน โดยยังไม่ชำระเงิน --}}
                            <div class="mt-3 text-end col-12">
                                <button
                                        style="padding-right: 14px;padding-left: 14px;"
                                        class="btn btn-sm buttons-collection btn-warning waves-effect waves-light me-2 btn_save_bill_items"
                                        data-list-key="prakan_payment_list" data-section="#section-deposit-bill"
                                        type="button">
                                    <span>
                                    <i class="ti ti-device-floppy"></i> บันทึกรายการ</span>
                                </button>
                            </div>
                            
                        {{-- <b>ยอดชำระเงินทั้งหมด&nbsp; <span class="total-price">{{ number_format($invoice->room_for_rent->room->rent + $invoice->water_amount+$invoice->electricity_amount) }}</span> &nbsp;บาท</b> --}}
                    </div>
                </div>
                    {{-- ช่องทางการชำระเงิน + ปุ่มยืนยัน — ซ่อนไว้ก่อน แสดงเมื่อกดปุ่ม "ชำระเงิน" บนใบแจ้งหนี้ (partials/bill-invoice-view) --}}
                    <div class="bill-pay-section" style="display:none;">
                    <div class="ms-3 mt-4">
                        @include('partials.split-pay-box', ['sp_id' => 'deposit_'.$rent_bill_contract->id, 'sp_bill' => $rent_bill_contract, 'sp_room' => $room->name])
                    </div>
                    <div class="d-flex mt-4">
                        <div class="flex-grow-1 ms-3 g-3 row">
                            <b class="text-black" style="font-size: large;">ช่องทางการชำระเงิน</b> <br>
                            <div class="col-sm-11">
                                <input name="payment_channel" class="form-check-input me-1 deposit_payment_channel" type="radio" id="payByCash_2" value="1" checked>
                                <label class="form-check-label" for="payByCash_2"> เงินสด </label>
                            </div>

                            <div id="paymentChanel_3">
                                <div class="col-sm-6 mb-2">
                                    <label for="payment_date_3">วันที่ชำระเงิน</label>
                                    <input type="text" name="payment_date" class="form-control" placeholder="" id="payment_date_3" autocomplete="off" value="{{date('d/m/Y')}}"/>
                                </div>
                            </div>

                            <div class="col-sm-11">
                                <input name="payment_channel" class="form-check-input me-1 deposit_payment_channel" type="radio" id="payByTransfer_2" value="2">
                                <label class="form-check-label" for="payByTransfer_2"> โอนเงิน </label>
                            </div>

                            <!-- แสดงเมื่อเลือก โอนเงิน -->
                            <div id="paymentChanel_4" style="display:none;">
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
                                    <label for="payment_date_4">วันที่โอนเงิน</label><span class="text-danger"> *</span>
                                    {{-- ชื่อต้องเป็น payment_date2 (วันที่โอนเงิน) ตามที่ insert_receipt อ่าน — เดิมตั้งชื่อ payment_date ทำให้ชำระแบบโอนเงินแล้ว error --}}
                                    <input type="text" name="payment_date2" class="form-control" placeholder="" id="payment_date_4" autocomplete="off" value="{{date('d/m/Y')}}" required/>
                                </div>
                                <div class="col-sm-10 mt-3" id="depositSlipBox">
                                    <label for="evidence_of_money_transfer">แนบหลักฐานการโอน / สลิปบัตรเครดิต<span class="text-danger"> *</span></label>
                                    <input type="file" class="file-input form-control mb-2" data-preview="preview2" name="evidence_of_money_transfer" accept="image/*">
                                    <div class="preview-container">
                                        <img id="preview2" style="display: none; width:30%">
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-11">
                                <input name="payment_channel" class="form-check-input me-1 deposit_payment_channel" type="radio" id="defaultRadio7" value="3"> 
                                <label class="form-check-label" for="defaultRadio7"> บัตรเครดิต </label>
                            </div>
                            {{-- เลือกบัตรเครดิต → ช่องแนบสลิปถูกย้ายมาไว้ตรงนี้ --}}
                            <div id="depositSlipCredit" style="display:none;"></div>
                            <div class="col-sm-11">
                                <input name="payment_channel" class="form-check-input me-1 deposit_payment_channel" type="radio" id="defaultRadio8" value="4"> 
                                <label class="form-check-label" for="defaultRadio8"> Agoda </label>
                            </div>
                            <div class="col-sm-11">
                                <input name="payment_channel" class="form-check-input me-1 deposit_payment_channel" type="radio" id="defaultRadio9" value="5"> 
                                <label class="form-check-label" for="defaultRadio9"> Expedia </label>
                            </div>
                            <div class="col-sm-11">
                                <input name="payment_channel" class="form-check-input me-1 deposit_payment_channel" type="radio" id="defaultRadio10" value="6"> 
                                <label class="form-check-label" for="defaultRadio10"> Airbnb </label>
                            </div>

                            {{-- หมายเหตุการชำระเงิน → receipts.remark (ช่อง remark ในฟอร์มแก้ไขรายการ = หมายเหตุบิล ซ่อนอยู่ตอนชำระ) --}}
                            <div class="col-sm-11 mt-3">
                                <label class="form-label">หมายเหตุการชำระเงิน</label>
                                <textarea name="payment_remark" class="form-control" rows="2" placeholder="หมายเหตุ"></textarea>
                            </div>
                            <div class="col-sm-11 mt-3">
                                <b id="totalpayfull2">ยอดชำระเงินทั้งหมด&nbsp;
                                    <span class="total-price">
                                        0
                                    </span> 
                                    &nbsp;บาท
                                </b>
                            </div>
                        </div>
                    </div>
                <div class="modal-footer rounded-0 justify-content-center mt-4" align="center">
                    {{-- <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">ยกเลิก</button> --}}
                    <button class="btn btn-info" type="submit">
                        <span>
                            <i class="ti-sm ti ti-report-money"></i>
                            <b>
                                ชำระเงินค่าประกัน
                            </b>
                        </span>
                    </button>
                </div>
                    </div>{{-- /.bill-pay-section --}}
            </form>
            </x-receipt-card>
            @endif
            <hr>
            <div class="col-md mb-4 mb-md-2">
                  <div class="accordion mt-3" id="accordionWithIcon">
                @foreach ($rent_bill_contract->cancel_receipt as $c_cancel_receipt)
                    <div class="card accordion-item">
                      <h2 class="accordion-header d-flex align-items-center">
                        <button
                            type="button"
                            class="accordion-button bg-label-danger d-flex collapsed"
                            data-bs-toggle="collapse"
                            data-bs-target="#accordionWithIcon-1{{ $c_cancel_receipt->id }}"
                            aria-expanded="false"
                            >
                                <div class="d-flex w-100 justify-content-between me-3">
                                    <span>บิลยกเลิกแล้ว : {{ $c_cancel_receipt->receipt_number }}@if($c_cancel_receipt->cancel_remark) &nbsp;|&nbsp; เหตุผลการยกเลิก: {{ $c_cancel_receipt->cancel_remark }}@endif</span>
                                    <span>{{ @$c_cancel_receipt->user_cancel->name }}</span>
                                </div>
                        </button>
                      </h2>

                      <div id="accordionWithIcon-1{{ $c_cancel_receipt->id }}" class="accordion-collapse collapse p-4" style="background-color: rgb(255 243 243);">
                        <div class="accordion-body">
                            <table class="table table-detail table-bordered">
                                <thead>
                                    <tr>
                                        <td width="50%">
                                            @include('partials.bill-head', ['doc' => $c_cancel_receipt, 'heading' => 'span', 'editable' => false])
                                        </td>
                                        <td style="color: black;">
                                                    @php
                                                        $date = new DateTime(date('Y-m-d', strtotime($c_cancel_receipt->created_at)));
                                                        $englishDay = $date->format('l');
                                                        
                                                    @endphp
                                                        <span style="color: black; font-weight: 500;">วันที่รับชำระเงิน</span> &nbsp; &nbsp; &nbsp; {!! $days[$englishDay].' &nbsp;'.date('d/m/Y', strtotime($c_cancel_receipt->created_at)) !!}<br>
                                                        <span style="color: black; font-weight: 500;">ช่องทางการชำระเงิน</span> &nbsp; &nbsp; &nbsp; {{ $payment_chanel[$c_cancel_receipt->payment_channel] }}<br>
                                                        <span style="color: black; font-weight: 500;">รับชำระโดย</span> &nbsp; &nbsp; &nbsp; {{ $c_cancel_receipt->user->name }}<br>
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
                                    @foreach ($c_cancel_receipt->payment_list as $item_payment_list)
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
                            @include('partials.receipt-evidence', ['receipt' => $c_cancel_receipt])
                            <p class="mt-3 text-black"><b>หมายเหตุ</b> : {{ $c_cancel_receipt->remark }}</p>
                            <p class="text-black"><b>เหตุผลการยกเลิก</b> : {{ $c_cancel_receipt->cancel_remark }}</p>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
        @endif {{-- /$rent_bill_contract --}}

        {{-- ///////////////////////////////////////////////////////////////////////////////////////////////////// --}}
        {{-- ///////////////////////////////////////////////////////////////////////////////////////////////////// --}}
        {{-- ///////////////////////////////////////////////////////////////////////////////////////////////////// --}}

        <script>
            calculatePPrice();
        
            //////////////////////////////////////////////////////////////////////////////////////////////
            document.addEventListener('click', function(e) {
                const btn = e.target.closest('.r-remove-row');
                if (btn) {
                    const row = btn.closest('tr');
                    if (row) {
                        row.remove();
                        calculatePPrice();
                    }
                }
            });
            
            document.getElementById('add_discount2')?.addEventListener('click', function() {
                const tableBody = document.querySelector('#rent-bill-contract-table2 tbody');
                const newRow = document.createElement('tr');
                newRow.style.backgroundColor = 'rgb(252 228 228)'; // Set background color
                
                newRow.innerHTML = `
                    <td>
                        <input name="rent_payment_list[title][]" type="text" class="form-control" placeholder="หัวข้อส่วนลด" required />
                    </td>
                    <td class="text-end">
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <input name="rent_payment_list[price][]" type="number" class="form-control calculateR r-discount_price" oninput="calculatePPrice()" placeholder="จำนวนเงิน" required style="flex: 1;" autocomplete=off />
                            <input name="rent_payment_list[discount][]" type="hidden" value="1">
                            <input name="rent_payment_list[ref_room_rent_item_id][]" type="hidden" value="">
                            <input name="rent_payment_list[added][]" type="hidden" value="1">
                            <button type="button" class="btn btn-danger btn-sm r-remove-row">ลบ</button>
                        </div>
                    </td>
                `;
                
                tableBody.appendChild(newRow);
                addRemoveEventR(newRow);
            });

            document.getElementById('add_expenses2')?.addEventListener('click', function() {
                const tableBody = document.querySelector('#rent-bill-contract-table2 tbody');
                const newRow = document.createElement('tr');
                newRow.style.backgroundColor = 'rgb(255 240 225)'; // Set background color
                console.log(newRow);
                newRow.innerHTML = `
                    <td>
                        <input name="rent_payment_list[title][]" type="text" class="form-control" placeholder="หัวข้อรายการ" required />
                    </td>
                    <td class="text-end">
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <input name="rent_payment_list[price][]" type="number" class="form-control calculateR add_expenses2_price" oninput="calculatePPrice()" placeholder="จำนวนเงิน" required style="flex: 1;" autocomplete=off />
                            <input name="rent_payment_list[discount][]" type="hidden" value="0">
                            <input name="rent_payment_list[ref_room_rent_item_id][]" type="hidden" value="">
                            <input name="rent_payment_list[added][]" type="hidden" value="1">
                            <button type="button" class="btn btn-danger btn-sm r-remove-row">ลบ</button>
                        </div>
                    </td>
                `;
                
                tableBody.appendChild(newRow);
                addRemoveEventR(newRow);
            });
            ////////////////////////////////////////////////////
            function calculatePPrice() { 
                const inputs = document.querySelectorAll('.calculateP');  // เลือกทุก input ที่มี class="calculateP"
                let total = 0;

                inputs.forEach((input, index) => {
                    // console.log(`  ➤ HTML:`, input.outerHTML); // <<< ดู HTML element เต็ม
                    // ลบเครื่องหมายจุลภาคจากค่าที่รับมา
                    let value = input.value.replace(/,/g, ''); 
                    
                    if (value.trim() !== "" && !isNaN(value)) {
                        // ตรวจสอบว่า input มี class="r-discount_price" หรือไม่
                        if (input.classList.contains('p-discount_price')) {
                            // ถ้ามี class="r-discount_price", ลบค่าออกจาก total
                            total -= parseFloat(value.replace(/[^0-9.-]+/g, ""));
                        } else {
                            // ถ้าไม่มี class="r-discount_price", เพิ่มค่าเข้าไปใน total
                            if (!isNaN(value) && value.trim() !== "") {
                                total += parseFloat(value);
                            }
                        }
                    }
                    // all_total += total;
                    // console.log(value);
                });
                // console.log(total);
                $('.total-price').html(total.toLocaleString());
                $('.total-price').val(total);

                const inputRs = document.querySelectorAll('.calculateR');  // เลือกทุก input ที่มี class="calculateR"
                let totalR = 0;
                inputRs.forEach((inputR, index) => {
                    // console.log(`  ➤ HTML:`, inputR.outerHTML); // <<< ดู HTML element เต็ม
                    // ลบเครื่องหมายจุลภาคจากค่าที่รับมา
                    let valueR = inputR.value.replace(/,/g, ''); 
                    // console.log(valueR);
                    
                    if (valueR.trim() !== "" && !isNaN(valueR)) {
                        // ตรวจสอบว่า inputR มี class="r-discount_price" หรือไม่
                        if (inputR.classList.contains('r-discount_price')) {
                            // ถ้ามี class="r-discount_price", ลบค่าออกจาก totalR
                            totalR -= parseFloat(valueR.replace(/[^0-9.-]+/g, ""));
                        } else {
                            // ถ้าไม่มี class="r-discount_price", เพิ่มค่าเข้าไปใน totalR
                            if (!isNaN(valueR) && valueR.trim() !== "") {
                                totalR += parseFloat(valueR);
                            }
                        }
                // alert('qq'+totalR);

                    }
                    // console.log(value);
                });
                // console.log(totalR);
                $('.r-total-price').html(totalR.toLocaleString());
                $('.r-total-price').val(totalR);
            }
            document.getElementById('prakan_add_discount2')?.addEventListener('click', function() {
                const tableBody = document.querySelector('#prakan-contract-table2 tbody');
                const newRow = document.createElement('tr');
                newRow.style.backgroundColor = 'rgb(252 228 228)'; // Set background color
                
                newRow.innerHTML = `
                    <td>
                        <input name="prakan_payment_list[title][]" type="text" class="form-control" placeholder="หัวข้อส่วนลด" required />
                    </td>
                    <td class="text-end">
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <input name="prakan_payment_list[price][]" type="number" class="form-control calculateP p-discount_price" oninput="calculatePPrice()" placeholder="จำนวนเงิน" required style="flex: 1;" autocomplete=off />
                            <input name="prakan_payment_list[discount][]" type="hidden" value="1">
                            <button type="button" class="btn btn-danger btn-sm r-remove-row">ลบ</button>
                        </div>
                    </td>
                `;
                
                tableBody.appendChild(newRow);
                addRemoveEventR(newRow);
            });

            document.getElementById('prakan_add_expenses2')?.addEventListener('click', function() {
                const tableBody = document.querySelector('#prakan-contract-table2 tbody');
                const newRow = document.createElement('tr');
                newRow.style.backgroundColor = 'rgb(255 240 225)'; // Set background color
                console.log(newRow);
                newRow.innerHTML = `
                    <td>
                        <input name="prakan_payment_list[title][]" type="text" class="form-control" placeholder="หัวข้อรายการ" required />
                    </td>
                    <td class="text-end">
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <input name="prakan_payment_list[price][]" type="number" class="form-control calculateP add_expenses2_price" oninput="calculatePPrice()" placeholder="จำนวนเงิน" required style="flex: 1;" autocomplete=off />
                            <input name="prakan_payment_list[discount][]" type="hidden" value="0">
                            <button type="button" class="btn btn-danger btn-sm r-remove-row">ลบ</button>
                        </div>
                    </td>
                `;
                
                tableBody.appendChild(newRow);
                addRemoveEventR(newRow);
            });
        
            function addRemoveEvent(row) {
                row.querySelector('.remove-row').addEventListener('click', function() {
                    row.remove();
                    calculatePPrice();
                });
            }
            // กัน plugin หาย (เช่นมี partial โหลด jQuery ซ้ำ) แล้ว script พังก่อนผูกช่องทางชำระเงิน/ช่องแนบสลิปด้านล่าง
            if ($.fn.select2) { $('#select2RenterContract').select2(); }

            $('.initial_bill_payment_channel').on('change', function() {
                const paymentChannel = $('.initial_bill_payment_channel:checked').val();

                // ช่องแนบสลิปใช้ร่วมกัน: โอนเงิน = อยู่ในกล่องโอนเงิน, บัตรเครดิต = ย้ายไปไว้ใต้ตัวเลือกบัตรเครดิต
                // บัตรเครดิต(3) / Agoda(4) / Expedia(5) / Airbnb(6) ต้องแนบหลักฐาน → ย้ายกล่องแนบสลิปไปไว้ใต้ตัวเลือกที่เลือก
                if (paymentChannel === '3' || paymentChannel === '4' || paymentChannel === '5' || paymentChannel === '6') {
                    $('#initialSlipCredit').insertAfter($('.initial_bill_payment_channel:checked').closest('div')).append($('#initialSlipBox')).show();
                } else {
                    $('#paymentChanel_2').append($('#initialSlipBox'));
                    $('#initialSlipCredit').hide();
                }

                if (paymentChannel === '2') {
                    $('#paymentChanel_1').hide();
                    $('#paymentChanel_2').show();
                    // ใส่ required
                    $('#ref_bank_id').attr('required', true);
                    $('#payment_date_1').removeAttr('required');
                    $('#payment_date_2').attr('required', true);
                } else {
                    $('#paymentChanel_1').show();
                    $('#paymentChanel_2').hide();
                    // เอา required ออก
                    $('#ref_bank_id').removeAttr('required');
                    $('#payment_date_1').attr('required', true);
                    $('#payment_date_2').removeAttr('required');
                }
            });

            $('.deposit_payment_channel').on('change', function() {
                const paymentChannel = $('.deposit_payment_channel:checked').val();

                // ช่องแนบสลิปใช้ร่วมกัน: โอนเงิน = อยู่ในกล่องโอนเงิน, บัตรเครดิต = ย้ายไปไว้ใต้ตัวเลือกบัตรเครดิต
                // บัตรเครดิต(3) / Agoda(4) / Expedia(5) / Airbnb(6) ต้องแนบหลักฐาน → ย้ายกล่องแนบสลิปไปไว้ใต้ตัวเลือกที่เลือก
                if (paymentChannel === '3' || paymentChannel === '4' || paymentChannel === '5' || paymentChannel === '6') {
                    $('#depositSlipCredit').insertAfter($('.deposit_payment_channel:checked').closest('div')).append($('#depositSlipBox')).show();
                } else {
                    $('#paymentChanel_4').append($('#depositSlipBox'));
                    $('#depositSlipCredit').hide();
                }

                if (paymentChannel === '2') {
                    $('#paymentChanel_3').hide();
                    $('#paymentChanel_4').show();
                    // ใส่ required
                    $('#ref_bank_id_2').attr('required', true);
                    $('#payment_date_3').removeAttr('required');
                    $('#payment_date_4').attr('required', true);
                } else {
                    $('#paymentChanel_3').show();
                    $('#paymentChanel_4').hide();
                    // เอา required ออก
                    $('#ref_bank_id_2').removeAttr('required');
                    $('#payment_date_3').attr('required', true);
                    $('#payment_date_4').removeAttr('required');
                }
            });
            
            document.querySelectorAll('.file-input').forEach(input => {
                input.addEventListener('change', function () {
                    const previewId = this.dataset.preview;
                    const previewImage = document.getElementById(previewId);
                    const file = this.files[0];

                    if (file) {
                        const reader = new FileReader();

                        reader.onload = function (e) {
                            previewImage.src = e.target.result;
                            previewImage.style.display = 'block';
                        };

                        reader.readAsDataURL(file);
                    } else {
                        previewImage.style.display = 'none';
                    }
                });
            });
        </script>
        {{-- ///////////////////////////////////////////////////////////////////////////////////////////////////// --}}
        {{-- ///////////////////////////////////////////////////////////////////////////////////////////////////// --}}
        {{-- ///////////////////////////////////////////////////////////////////////////////////////////////////// --}}
    {{-- @foreach ($all_receipts as $key => $item_receipt)
        <div class="p-4" style="border: 1px solid #59d57a;border-radius: 5px;">
        <p align="right" style="color: black; font-weight: 500;">เลขที่ใบเสร็จ: &nbsp; <span class="text-success">{{ $item_receipt->receipt_number }}</span></p>
            <table class="table table-detail table-bordered">
                <thead>
                    <tr>
                        <td width="50%">
                            <span style="color: black; font-weight: 500;">รายละเอียดหัวบิล</span> <br>
                            {{ $contract->full_name }} <br>
                            เลขประจำตัวผู้เสียภาษี {{ $contract->id_card_number }} <br>
                            โทร {{ $contract->phone }}
                        </td>
                        <td style="color: black;">
                                    @php
                                        $date = new DateTime(date('Y-m-d', strtotime($item_receipt->created_at)));
                                        $englishDay = $date->format('l');
                                        
                                    @endphp
                                        <span style="color: black; font-weight: 500;">วันที่รับชำระเงิน</span> &nbsp; &nbsp; &nbsp; {!! $days[$englishDay].' &nbsp;'.date('d/m/Y', strtotime($item_receipt->created_at)) !!}<br>
                                        <span style="color: black; font-weight: 500;">ช่องทางการชำระเงิน</span> &nbsp; &nbsp; &nbsp; {{ $payment_chanel[$item_receipt->payment_channel] }}<br>
                                        <span style="color: black; font-weight: 500;">รับชำระโดย</span> &nbsp; &nbsp; &nbsp; {{ $item_receipt->user->name }}<br>
                                        &nbsp;
                        </td>
                        
                    </tr>
                </thead>
            </table>
            <table class="table table-detail table-bordered mt-4">
                <thead>
                    <tr>
                        <th width="70%" style="vertical-align: middle;font-weight: 500;">รายการ</th>
                        <th style="vertical-align: middle;font-weight: 500;">
                            จำนวนเงิน (บาท)
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $amount = 0;
                    @endphp
                    @foreach ($item_receipt->payment_list as $item_payment_list)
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
                                <td class="text-danger fw-bold">{{ number_format(0-$item_payment_list->price) }}</td>

                            @else
                                @php    
                                $amount += $item_payment_list->price;
                                @endphp
                                <td>{{ number_format($item_payment_list->price) }}</td>
                            @endif
                    </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <th>รวม</th>
                        <th class=" mb-0 fw-bold" style="color: #28c76f !important;">
                        {{ number_format($amount) }}
                        </th>
                    </tr>
                </tfoot>
            </table>
            <div class="modal-footer rounded-0 justify-content-between mt-2 pb-0">
                <button type="button" class="btn btn-label-primary waves-effect" onclick="printPdf({{$item_receipt->id}})"><span
                        class="ti-sm ti ti-printer me-2"></span>พิมพ์ใบเสร็จรับเงิน</button>
                @unless (\App\Support\Perm::deniedReceipt($item_receipt, 'cancel'))
                <button type="button" class="btn btn-danger me-2" onclick="changeDeleteReceipt({{ $item_receipt->id }}, {{ $item_receipt->ref_rent_bill_id }})">
                    <span>
                        <i class="ti ti-x"></i>
                        ยกเลิกใบเสร็จ
                    </span>
                </button>
                @endunless
            </div>

            @if ($key+1 < count($all_receipts))
                <hr class="mb-4">
            @endif
        </div>
        
    @endforeach    --}}
    @if ($receipt_jong)
        
        <x-receipt-card :receipt="$receipt_jong" title="ใบเสร็จค่าจองห้อง" :open="false">
            <table class="table table-detail table-bordered">
                <thead>
                    <tr>
                        <td width="50%">
                            @include('partials.bill-head', ['doc' => $receipt_jong, 'heading' => 'span'])
                        </td>
                        <td style="color: black;">
                                    @php
                                        $date = new DateTime(date('Y-m-d', strtotime($receipt_jong->created_at)));
                                        $englishDay = $date->format('l');
                                        
                                    @endphp
                                        <span style="color: black; font-weight: 500;">วันที่รับชำระเงิน</span> &nbsp; &nbsp; &nbsp; {!! $days[$englishDay].' &nbsp;'.date('d/m/Y', strtotime($receipt_jong->created_at)) !!}<br>
                                        <span style="color: black; font-weight: 500;">ช่องทางการชำระเงิน</span> &nbsp; &nbsp; &nbsp; {{ $payment_chanel[$receipt_jong->payment_channel] }}<br>
                                        <span style="color: black; font-weight: 500;">รับชำระโดย</span> &nbsp; &nbsp; &nbsp; {{ optional($receipt_jong->user)->name ?? "-" }}<br>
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
                    @foreach ($receipt_jong->payment_list as $item_payment_list)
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
                        <th class="mb-0 fw-bold text-end" style="color: #28c76f !important;">
                        {{ number_format($amount) }}
                        </th>
                    </tr>
                </tfoot>
            </table>
            @include('partials.receipt-evidence', ['receipt' => $receipt_jong])
            <div class="modal-footer rounded-0 justify-content-start mt-2 pb-0">
                <button type="button" class="btn btn-label-primary waves-effect" onclick="printPdf({{$receipt_jong->id}})"><span
                        class="ti-sm ti ti-printer me-2"></span>พิมพ์ใบเสร็จรับเงิน</button>
                {{-- ค่าจองรายเดือน: ยกเลิกได้แม้เข้าพักแล้ว → ยอดมัดจำกลับเป็นค้างชำระ ชำระใหม่ได้ (Perm::isUncancellableReceipt / สิทธิ์ 37) --}}
                @unless (\App\Support\Perm::deniedReceipt($receipt_jong, 'cancel'))
                    <button type="button" class="btn btn-danger ms-auto" onclick="changeDeleteReceipt({{ $receipt_jong->id }}, {{ $receipt_jong->ref_rent_bill_id ?: 'null' }})">
                        <i class="ti ti-x me-1"></i>ยกเลิกใบเสร็จ
                    </button>
                @endunless
            </div>
            {{--  --}}
        </x-receipt-card>
    @endif
    {{-- ใบเสร็จค่าจองที่ยกเลิกแล้ว (การ์ดแดง พับไว้) --}}
    @foreach ($receipt_jong_cancelled ?? [] as $rj_cancelled)
        <x-receipt-card :receipt="$rj_cancelled" title="ใบเสร็จค่าจองห้อง (ยกเลิกแล้ว)" :open="false" color="danger" note="ยกเลิกแล้ว" class="receipt-card-cancelled">
            @include('partials.receipt-detail', ['receipt' => $rj_cancelled, 'room' => null])
        </x-receipt-card>
    @endforeach
    {{-- ค่าจองรายเดือนที่ใบเสร็จถูกยกเลิก → ชำระค่าจองใหม่ (ผ่าน bill/payment_bill) --}}
    @include('room.partials.occupancy-balance-pay', ['occupancy' => \App\Models\Occupancy::find($room->ref_occupancy_id), 'obp_types' => [3]])
<iframe id="print-iframe" style="display: none;"></iframe>                   
<script>
        // เพิ่งชำระเงินสำเร็จ (ตั้ง window.openReceiptSection ไว้ก่อนโหลด partial นี้ใหม่) → กางใบเสร็จของส่วนนั้นให้เห็นเลย
        // เปิดหน้าปกติไม่มี flag ใบเสร็จจึงพับไว้ตามเดิม
        (function () {
            var sel = window.openReceiptSection;
            window.openReceiptSection = null;
            if (!sel) return;
            var card = document.querySelector(sel + ' .receipt-card');
            if (!card) return;
            var toggle = card.querySelector('.receipt-card-toggle');
            var body   = card.querySelector('.collapse');
            if (body) body.classList.add('show');
            if (toggle) { toggle.classList.remove('collapsed'); toggle.setAttribute('aria-expanded', 'true'); }
        })();

        // เพิ่งกด "บันทึกรายการ" สำเร็จ (ตั้ง window.showInvoiceSection ไว้ก่อนโหลด partial นี้ใหม่)
        // → ส่วนนั้นแสดงเป็นใบแจ้งหนี้ (.bill-invoice-view) แทนฟอร์มแก้ไขรายการ (.bill-edit-view)
        (function () {
            var sel = window.showInvoiceSection;
            window.showInvoiceSection = null;
            if (!sel) return;
            var $section = $(sel);
            if (!$section.find('.bill-invoice-view').length) return;
            $section.find('.bill-edit-view').hide();
            $section.find('.bill-invoice-view').show();
            // ฟอร์มพับไว้ตอนเปิดแท็บ — เพิ่งบันทึกรายการ จึงกางการ์ดของส่วนนี้ให้เห็นใบแจ้งหนี้
            var card = document.querySelector(sel + ' .receipt-card');
            if (card) {
                card.querySelector('.collapse').classList.add('show');
                var toggle = card.querySelector('.receipt-card-toggle');
                toggle.classList.remove('collapsed');
                toggle.setAttribute('aria-expanded', 'true');
            }
        })();
        // ปุ่ม "แก้ไขรายการ" บนใบแจ้งหนี้ → กลับไปแสดงฟอร์มแก้ไขรายการ
        $('.btn_bill_invoice_edit').on('click', function() {
            var $form = $(this).closest('form');
            $form.find('.bill-invoice-view').hide();
            $form.find('.bill-pay-section').hide();   // ฟอร์มแก้ไขไม่มีปุ่มชำระเงิน — ต้องบันทึกรายการก่อนแล้วค่อยชำระจากใบแจ้งหนี้
            $form.find('.bill-edit-view').show();
        });

        // จำตำแหน่ง scroll ของ modal ผังห้องไว้ แล้วคืนให้หลังกล่อง SweetAlert เปิด
        // (กัน modal เด้งขึ้นบนสุดตอนกดชำระเงิน) — คืน null ถ้าไม่ได้เปิดจาก modal
        function keepRoomModalScroll(){
            var sc = document.getElementById('insurance');
            if (!sc || !sc.classList.contains('show') || !sc.scrollTop) return function(){};
            var top = sc.scrollTop;
            return function(){ requestAnimationFrame(function(){ sc.scrollTop = top; }); };
        }

        // ===== แบ่งจ่าย (partials/split-pay-box) — บิลแรกเข้า / บิลค่าประกัน ส่งผ่าน bill/payment_bill (payment_format 2) =====
        // คืน true = จัดการแล้ว (เลือกแบ่งจ่าย) ; false = ไม่ได้เลือกแบ่งจ่าย → ใช้ทางจ่ายเต็มจำนวนเดิม
        function contractSplitPay(form, extra, section) {
            if (!window.splitPay || !window.splitPay.isActive(form)) return false;
            // ตรวจเฉพาะช่องที่มองเห็นในส่วนชำระเงิน (วันที่ / สลิป) — ช่องในฟอร์มแก้ไขรายการที่ซ่อนอยู่ไม่เกี่ยวกับแบ่งจ่าย
            var $bad = $(form).find('.bill-pay-section :input:visible').filter(function () { return !this.checkValidity(); }).first();
            if ($bad.length) { $bad[0].reportValidity(); return true; }
            if (!window.splitPay.validate(form)) return true;
            var restoreScroll = keepRoomModalScroll();
            Swal.fire({
                title: 'ยืนยันการแบ่งจ่าย?',
                text: 'ยอดชำระครั้งนี้ ' + window.splitPay.totals(form).total.toLocaleString() + ' บาท',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'ตกลง',
                cancelButtonText: 'ยกเลิก',
                didOpen: () => { Swal.getConfirmButton().focus(); restoreScroll(); }
            }).then((result) => {
                if (!result.isConfirmed) return;
                var fd = window.splitPay.formData(form, extra);
                fd.append('_token', '{{ csrf_token() }}');
                $.ajax({
                    url: 'bill/payment_bill',
                    type: 'POST',
                    data: fd,
                    contentType: false,
                    processData: false,
                    success: function(response) {
                        if (response == true) {
                            Swal.fire('ชำระเงิน เรียบร้อยแล้ว', '', 'success');
                            if (typeof loadData === 'function' && typeof page !== 'undefined') loadData(page);
                            window.openReceiptSection = section;
                            get_contract(section);
                            if (typeof summary === 'function') summary();
                        } else {
                            Swal.fire('เกิดข้อผิดพลาด', 'บันทึกการชำระเงินไม่สำเร็จ', 'error');
                        }
                    },
                    error: function (xhr) {
                        var msg = '';
                        if (xhr.responseJSON && xhr.responseJSON.errors) $.each(xhr.responseJSON.errors, function (k, v) { msg += v + '<br>'; });
                        Swal.fire({ title: 'เกิดข้อผิดพลาด', html: msg, icon: 'error' });
                        console.error('เกิดข้อผิดพลาด:', xhr);
                    }
                });
            });
            return true;
        }

        $('#initial_bill').on('submit', function(event) {
            event.preventDefault(); // ป้องกันการส่งฟอร์มปกติ
            // แบ่งจ่ายบิลแรกเข้า → ref_type_id 1 + initial_bill (ใบเสร็จติดธงบิลแรกเข้า, ครบยอดแล้วสร้างบิลเดือนถัดไป)
            if (contractSplitPay(this, {
                id: '{{ @$rent_bill_room->id }}', ref_rent_bill_id: '{{ @$rent_bill_room->id }}',
                ref_type_id: '1', initial_bill: '1'
            }, '#section-initial-bill')) return;
            if (!this.checkValidity()) {
                this.reportValidity();
                return console.log('ฟอร์มไม่ถูกต้อง');
            }
            var restoreScroll = keepRoomModalScroll();
            Swal.fire({
                title: 'ยืนยันการดำเนินการ?',
                text: 'คุณต้องการ ชำระเงิน หรือไม่?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'ตกลง',
                cancelButtonText: 'ยกเลิก',
                showDenyButton: false,
                didOpen: () => {
                    Swal.getConfirmButton().focus();
                    restoreScroll();   // คืนตำแหน่ง scroll เดิมของ modal
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    // ใช้ FormData แทน serialize เพื่อส่งไฟล์ได้
                    let form = document.getElementById('initial_bill');
                    let formData = new FormData(form);
                    formData.append('_token', '{{ csrf_token() }}'); // สำหรับ Laravel CSRF

                    $.ajax({
                        url: 'room/insert-initial-bill',
                        type: 'POST',
                        data: formData,
                        contentType: false, // ต้องมีเพื่อให้ส่ง multipart/form-data ได้
                        processData: false,
                        success: function(response) {
                            // return 1;
                            // if (response == true) {
                                Swal.fire('ชำระเงิน เรียบร้อยแล้ว', '', 'success');
                                loadData(page);
                                window.openReceiptSection = '#section-initial-bill';   // โหลดกลับมาแล้วให้กางใบเสร็จที่เพิ่งออก
                                get_contract('#section-initial-bill');   // เลื่อนไปที่ใบเสร็จบิลแรกเข้าที่เพิ่งออก
                                summary()
                            // }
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
                }
            });
        });
        // ปุ่ม "บันทึกรายการ" (บิลแรกเข้า / บิลค่าประกัน) — บันทึกรายการ/ส่วนลดลงบิล โดยยังไม่ชำระเงิน
        // ตรวจเฉพาะช่องในตารางรายการ (ไม่ validate ทั้งฟอร์ม เพราะช่องชำระเงิน/สลิปยังไม่เกี่ยว)
        $('.btn_save_bill_items').on('click', function() {
            var form    = this.closest('form');
            var section = $(this).data('section');
            var listKey = $(this).data('list-key');
            var fields  = form.querySelectorAll('table input:not([type=hidden])');
            for (var i = 0; i < fields.length; i++) {
                if (!fields[i].checkValidity() || fields[i].value.trim() === '') {
                    fields[i].setCustomValidity(fields[i].value.trim() === '' ? 'กรุณากรอกข้อมูล' : '');
                    fields[i].reportValidity();
                    fields[i].setCustomValidity('');
                    return;
                }
            }
            var data = $(form).find('table input, textarea[name="remark"], input[name="ref_rent_bill_id"]').serializeArray();
            data.push({ name: 'list_key', value: listKey });
            data.push({ name: '_token', value: '{{ csrf_token() }}' });

            var restoreScroll = keepRoomModalScroll();
            Swal.fire({
                title: 'บันทึกรายการ?',
                text: 'ระบบจะบันทึกรายการลงบิล โดยยังไม่ชำระเงิน',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'บันทึก',
                cancelButtonText: 'ยกเลิก',
                showDenyButton: false,
                didOpen: () => {
                    Swal.getConfirmButton().focus();
                    restoreScroll();   // คืนตำแหน่ง scroll เดิมของ modal
                }
            }).then((result) => {
                if (!result.isConfirmed) return;
                $.ajax({
                    url: 'room/save-bill-items',
                    type: 'POST',
                    data: data,
                    success: function(response) {
                        if (response && response.status === true) {
                            Swal.fire('บันทึกรายการเรียบร้อยแล้ว', '', 'success');
                            if (typeof loadData === 'function' && typeof page !== 'undefined') { loadData(page); }
                            window.showInvoiceSection = section;   // โหลดกลับมาแล้วให้แสดงเป็นใบแจ้งหนี้แทนฟอร์ม
                            get_contract(section);
                        } else {
                            Swal.fire((response && response.message) || 'เกิดข้อผิดพลาด', '', 'error');
                        }
                    },
                    error: function(xhr) {
                        Swal.fire('เกิดข้อผิดพลาด', '', 'error');
                        console.error('เกิดข้อผิดพลาด:', xhr);
                    }
                });
            });
        });
        // ปุ่ม "ชำระเงิน" บนใบแจ้งหนี้ — กดแล้วค่อยแสดงช่องทางการชำระเงินของฟอร์มนั้น แล้วเลื่อนลงไปให้เห็น
        $('.btn_show_bill_pay').on('click', function() {
            var $section = $(this).closest('form').find('.bill-pay-section');
            if ($section.is(':visible')) { $section.slideUp(200); return; }   // กดซ้ำ = ซ่อนกลับ
            $section.slideDown(200, function() {
                this.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            });
        });
        $('#deposit_form').on('submit', function(event) {
            event.preventDefault(); // ป้องกันการส่งฟอร์มปกติ
            // แบ่งจ่ายบิลค่าประกัน → ref_type_id 2 (รายรับ "ใบเสร็จค่าประกันห้อง")
            if (contractSplitPay(this, {
                id: '{{ @$rent_bill_contract->id }}', ref_rent_bill_id: '{{ @$rent_bill_contract->id }}',
                ref_type_id: '2'
            }, '#section-deposit-bill')) return;
            if (!this.checkValidity()) {
                this.reportValidity();
                return console.log('ฟอร์มไม่ถูกต้อง');
            }
            var restoreScroll = keepRoomModalScroll();
            Swal.fire({
                title: 'ยืนยันการดำเนินการ?',
                text: 'คุณต้องการ ชำระเงิน หรือไม่?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'ตกลง',
                cancelButtonText: 'ยกเลิก',
                showDenyButton: false,
                didOpen: () => {
                    Swal.getConfirmButton().focus();
                    restoreScroll();   // คืนตำแหน่ง scroll เดิมของ modal
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    // ใช้ FormData แทน serialize เพื่อส่งไฟล์ได้
                    let form = document.getElementById('deposit_form');
                    let formData = new FormData(form);
                    formData.append('_token', '{{ csrf_token() }}'); // สำหรับ Laravel CSRF

                    $.ajax({
                        url: 'room/receipt',
                        type: 'POST',
                        data: formData,
                        contentType: false, // ต้องมีเพื่อให้ส่ง multipart/form-data ได้
                        processData: false,
                        success: function(response) {
                            // return 1;
                            // if (response == true) {
                                Swal.fire('ชำระเงิน เรียบร้อยแล้ว', '', 'success');
                                loadData(page);
                                window.openReceiptSection = '#section-deposit-bill';   // โหลดกลับมาแล้วให้กางใบเสร็จที่เพิ่งออก
                                get_contract('#section-deposit-bill');   // เลื่อนไปที่ใบเสร็จค่าประกันที่เพิ่งออก
                                summary()
                            // }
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
                }
            });
        });
    // พิมพ์สัญญาเช่าในหน้าเดิม: โหลดหน้า room/print-rental-contract ลง iframe ซ่อน แล้วหน้านั้นสั่ง print() เอง (รอฟอนต์ Sarabun)
    function printRentalContract(contract_id, lang) {
        let iframe = document.getElementById('contract-print-iframe');
        if (iframe) iframe.remove();
        iframe = document.createElement('iframe');
        iframe.id = 'contract-print-iframe';
        iframe.style.cssText = 'position:fixed;width:0;height:0;border:0;visibility:hidden;';
        iframe.onload = function () {
            // ยังไม่ได้ตั้งแม่แบบของสาขานี้ -> หน้าพิมพ์แสดง .empty แทนเนื้อหา (ไม่สั่ง print)
            const doc = iframe.contentDocument;
            if (doc && doc.querySelector('.empty')) {
                Swal.fire({
                    icon: 'warning',
                    title: 'ยังไม่ได้ตั้งค่าแม่แบบสัญญาเช่า' + (lang == 'en' ? 'ภาษาอังกฤษ' : ''),
                    text: 'ตั้งค่าได้ที่เมนู ตั้งค่า > สัญญาเช่า',
                });
            }
        };
        iframe.src = '/room/print-rental-contract/' + contract_id + (lang == 'en' ? '?lang=en' : '') + (lang == 'en' ? '&' : '?') + '_=' + Date.now();
        document.body.appendChild(iframe);
    }
    function printPdf(id) {
        $.ajax({
            url: '/pdf/receipt/'+id,
            type: 'GET',
            success: function(html) {
                const iframe = document.getElementById('print-iframe');
                const doc = iframe.contentWindow.document;
                doc.open();
                doc.write(html);
                doc.close();

                // รอโหลดก่อนค่อยพิมพ์
                iframe.onload = function () {
                    iframe.contentWindow.focus();
                    iframe.contentWindow.print();
                };
            },
            error: function(xhr) {
                alert('เกิดข้อผิดพลาด');
                console.error(xhr.responseText);
            }
        });
    }
    
    function printInvoicePdf(id) {
        $.ajax({
            url: '/pdf/invoice/'+id,
            type: 'GET',
            success: function(html) {
                const iframe = document.getElementById('print-iframe');
                const doc = iframe.contentWindow.document;
                doc.open();
                doc.write(html);
                doc.close();

                // รอโหลดก่อนค่อยพิมพ์
                iframe.onload = function () {
                    iframe.contentWindow.focus();
                    iframe.contentWindow.print();
                };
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
    }
</script>
