{{-- ใบเสร็จของการจอง/เข้าพักรายวัน: เงินประกัน (type 2) + ค่าเช่าห้อง (type 1) + ค่าเอ็นเตอร์เทน
     ใช้ร่วม: หน้า room-check-in-detail (หน้าเต็ม) และแท็บสัญญาเช่ารายวันใน modal ผังห้อง (room/view)
     ส่ง $occupancy ; $receipt_deposit / $receipt_rent ส่งมาได้ (ไม่ส่ง = ดึงเองตาม occupancy)
     ปุ่มพิมพ์เรียก printPdf(id) ของหน้าแม่ (room-check-in-detail / room/index) --}}
@php
    $cir_occ_id = optional($occupancy)->id;
    $cir_deposit = isset($receipt_deposit) ? $receipt_deposit
        : ($cir_occ_id ? \App\Models\Receipt::where('ref_occupancy_id', $cir_occ_id)->where('ref_type_id', 2)->orderBy('id', 'DESC')->first() : null);
    $cir_rent = isset($receipt_rent) ? $receipt_rent
        : ($cir_occ_id ? \App\Models\Receipt::where('ref_occupancy_id', $cir_occ_id)->where('ref_type_id', 1)->orderBy('id', 'DESC')->first() : null);
    $cir_days = ['Sunday' => 'อาทิตย์', 'Monday' => 'จันทร์', 'Tuesday' => 'อังคาร', 'Wednesday' => 'พุธ', 'Thursday' => 'พฤหัสบดี', 'Friday' => 'ศุกร์', 'Saturday' => 'เสาร์'];
    $cir_channel = [1 => 'เงินสด', 2 => 'โอนเงิน', 3 => 'บัตรเครดิต', 4 => 'Agoda', 5 => 'Expedia', 6 => 'Airbnb', 7 => 'หักจากเงินประกัน'];
    $cir_list = [];
    if ($cir_deposit) { $cir_list[] = ['receipt' => $cir_deposit, 'title' => 'ใบเสร็จเงินประกัน', 'neg_discount' => false]; }
    // จองรายวันแบบ "แยกชำระ 2 ใบ" → บิลค่าห้องเดียวกันมีใบเสร็จหลายใบ ต้องแสดงครบทุกใบ (เดิมแสดงแค่ใบล่าสุด)
    //   ใบเสร็จของบิลเดียวกัน เรียงเก่า→ใหม่ ; ไม่รวมใบที่ยกเลิก (ยกเว้นใบที่ได้มาเองข้างบน)
    if ($cir_rent) {
        $cir_rents = $cir_rent->ref_rent_bill_id
            ? \App\Models\Receipt::where('ref_rent_bill_id', $cir_rent->ref_rent_bill_id)->where('ref_type_id', 1)
                ->where(function ($q) use ($cir_rent) { $q->where('ref_status_id', '!=', 0)->orWhere('id', $cir_rent->id); })
                ->orderBy('id')->get()
            : collect([$cir_rent]);
        foreach ($cir_rents as $i => $r) {
            $cir_list[] = ['receipt' => $r, 'title' => 'ใบเสร็จค่าเช่าห้อง'.($cir_rents->count() > 1 ? ' (ใบที่ '.($i + 1).'/'.$cir_rents->count().')' : ''), 'neg_discount' => true];
        }
    }
@endphp

@foreach ($cir_list as $cir)
    @php $cir_r = $cir['receipt']; $cir_amount = 0; @endphp
    <x-receipt-card :receipt="$cir_r" :title="$cir['title']">
        <table class="table table-detail table-bordered">
            <thead>
                <tr>
                    <td width="50%">
                        @include('partials.bill-head', ['doc' => $cir_r, 'heading' => 'span'])
                    </td>
                    <td style="color: black;">
                        <span style="color: black; font-weight: 500;">วันที่รับชำระเงิน</span> &nbsp; &nbsp; &nbsp; {!! ($cir_days[date('l', strtotime($cir_r->created_at))] ?? '').' &nbsp;'.date('d/m/Y', strtotime($cir_r->created_at)) !!}<br>
                        <span style="color: black; font-weight: 500;">ช่องทางการชำระเงิน</span> &nbsp; &nbsp; &nbsp; {{ $cir_channel[$cir_r->payment_channel] ?? '-' }}<br>
                        <span style="color: black; font-weight: 500;">รับชำระโดย</span> &nbsp; &nbsp; &nbsp; {{ optional($cir_r->user)->name ?? '-' }}<br>
                        &nbsp;
                    </td>
                </tr>
            </thead>
        </table>
        <table class="table table-detail table-bordered mt-4">
            <thead>
                <tr>
                    <th width="70%" style="vertical-align: middle;font-weight: 500;">รายการ</th>
                    <th class="text-end" style="text-align: end;vertical-align: middle;font-weight: 500;">จำนวนเงิน (บาท)</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($cir_r->payment_list as $cir_line)
                    <tr>
                        <td class="{{ $cir_line->discount == 1 ? 'text-danger fw-bold' : '' }}">{{ $cir_line->title }}</td>
                        @if ($cir_line->discount == 1)
                            @php $cir_amount -= $cir_line->price; @endphp
                            <td class="text-danger fw-bold text-end" style="text-align: end;">{{ number_format($cir['neg_discount'] ? 0 - $cir_line->price : $cir_line->price) }}</td>
                        @else
                            @php $cir_amount += $cir_line->price; @endphp
                            <td class="text-end" style="text-align: end;">{{ number_format($cir_line->price) }}</td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <th>รวม</th>
                    <th class="mb-0 fw-bold text-end" style="color: #28c76f !important;text-align: end;">{{ number_format($cir_amount) }}</th>
                </tr>
            </tfoot>
        </table>
        @include('partials.receipt-evidence', ['receipt' => $cir_r])
        <div class="modal-footer rounded-0 justify-content-start mt-2 pb-0">
            <button type="button" class="btn btn-label-primary waves-effect" onclick="printPdf({{ $cir_r->id }})"><span
                    class="ti-sm ti ti-printer me-2"></span>พิมพ์ใบเสร็จรับเงิน</button>
        </div>
    </x-receipt-card>
@endforeach

{{-- ใบเสร็จค่าเอ็นเตอร์เทน (รายจ่ายของห้อง) จากฟอร์มจอง/เข้าพักรายวัน --}}
@include('room.partials.entertain-receipts', ['occupancy' => $occupancy])
