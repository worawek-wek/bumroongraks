{{--
    รายละเอียดบิล (หัวบิล + ตารางรายการ + รวม + หมายเหตุ)
    ใช้ร่วม: แท็บ "รายละเอียด" และกล่อง "จ่ายเต็มจำนวน" ในแท็บชำระเงิน (bill/payment.blade.php)
    $withInputs = true → ใส่ hidden input .calculate / #water_amount ตามเดิม (ใช้เฉพาะแท็บรายละเอียด
                         ห้ามใส่ซ้ำในกล่องจ่ายเต็ม ไม่งั้น id/คลาสคำนวณซ้ำ)
    $tableId    = id ของตาราง
--}}
@php
    $withInputs = $withInputs ?? true;
    $renter = optional($invoice->room_for_rent)->renter;
    $billRoom = optional($invoice->room_for_rent)->room;
@endphp
<div class="mb-3" style="border: 1px solid #dbdade;padding: 15px 2px;">
    <div class="d-flex">
        <div class="flex-grow-1 ms-3 me-3">
        {{-- showStatus → สถานะบิลอยู่เหนือปุ่มแก้ไขหัวบิล (statusInvoice ของ partials.bill-head) --}}
        @include('partials.bill-head', ['doc' => $invoice, 'statusInvoice' => ($showStatus ?? false) ? $invoice : null])
        </div>
    </div>
</div>
<table class="table table-bordered" @isset($tableId) id="{{ $tableId }}" @endisset>
    <thead>
        <tr>
            <th>รายการ</th>
            <th class="text-end">จำนวนเงิน (บาท)</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($invoice->payment_list as $key => $payment_list_item)
            <tr>
                <td class="{{$payment_list_item->discount == 1 ? "text-danger fw-bold" : ""}}" style="display: flex; align-items: center;">
                    {{ $payment_list_item->title }}@if (strpos($payment_list_item->title, 'Water rate') !== false && strpos($payment_list_item->title, 'ยูนิต') === false){{ number_format($payment_list_item->unit) }}&nbsp;- &nbsp;{{ $invoice->previous_water_unit ?? 0 }} = {{ $payment_list_item->unit-$invoice->previous_water_unit }} ยูนิต)@endif
                </td>
                <td class="text-end {{$payment_list_item->discount == 1 ? "text-danger fw-bold" : ""}}">
                @if ($payment_list_item->unit > 0)
                    @if ($withInputs)
                        <input type="hidden" class="calculate" name="water_amount" id="water_amount" value="{{ $payment_list_item->price }}">
                    @endif
                        <span @if ($withInputs) id="text_water_amount" @endif>
                            {{ number_format($payment_list_item->price) }}
                        </span>
                @else
                    @if ($payment_list_item->discount == 1)
                        {{ number_format(0-$payment_list_item->price) }}
                        @if ($withInputs)
                            <input type="hidden" class="calculate" value="{{0-$payment_list_item->price}}">
                        @endif
                    @else
                        {{ number_format(\App\Models\Room::billItemDisplayPrice($billRoom, $payment_list_item)) }}
                        @if ($withInputs)
                            <input type="hidden" class="calculate" value="{{$payment_list_item->price}}">
                        @endif
                    @endif
                @endif
                </td>
            </tr>
            {{-- ค่าเช่าห้องแยกตามรายการที่ตั้งค่าไว้ --}}
            @include('partials.rent-breakdown-rows', ['item' => $payment_list_item, 'room' => $billRoom])
        @endforeach
    </tbody>
    <tfoot>
        <tr>
            <th>รวม</th>
            <th class="text-end mb-0 fw-bold {{ $withInputs ? 'total-price' : '' }}">
                {{ number_format($invoice->total_amount) }}
            </th>
        </tr>
    </tfoot>
</table>

<div class="my-2 mx-2"><b>หมายเหตุ: </b>{{ $invoice->remark }}</div>
