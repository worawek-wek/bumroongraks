{{-- ชำระส่วนที่เหลือของบิลที่แบ่งจ่ายไว้ (เข้าพักรายวัน walk-in แบบแบ่งจ่าย) — แสดงเฉพาะบิลค่าเช่า/เงินประกันของการเข้าพักนี้ที่ยังมียอดค้าง
     วาง "นอก <form>" อื่น (ฟอร์มซ้อนไม่ได้) ; ส่ง $occupancy
     ชำระผ่าน bill/payment_bill (payment_format 2) ด้วย partials/split-pay-box ; ใบเสร็จทุกใบของบิลแสดงเป็นรายการย่อ (พิมพ์ได้) --}}
@php
    $obp_bills = $occupancy
        ? \App\Models\RentBill::with(['payment_list', 'receipt.payment_list'])
            ->where('ref_occupancy_id', $occupancy->id)
            ->whereIn('ref_type_id', [1, 2])
            ->get()
            ->filter(fn ($b) => $b->receipt->count() > 0 && $b->balance_amount > 0.009)
        : collect();
    $obp_banks = \App\Models\Bank::where('ref_branch_id', session('branch_id'))->get();
@endphp
@foreach ($obp_bills as $obp_bill)
    @php $obp_id = $obp_bill->id; $obp_kind = (int) $obp_bill->ref_type_id === 2 ? 'เงินประกัน' : 'ค่าเช่าห้อง'; @endphp
    <div class="m-2 mt-4 p-3" style="border: 1px solid #ffb1b1; border-radius: 5px; background: #fff8f8;">
        <div class="d-flex justify-content-between flex-wrap gap-2 mb-2">
            <b class="text-danger"><i class="ti ti-coins me-1"></i>บิล{{ $obp_kind }} {{ $obp_bill->invoice_number }} — แบ่งจ่ายแล้ว ยังค้างชำระ</b>
            <span>ยอดบิล {{ number_format($obp_bill->total_amount, 2) }} · ค้าง <b class="text-danger">{{ number_format($obp_bill->balance_amount, 2) }}</b> บาท</span>
        </div>
        <table class="table table-sm table-bordered bg-white mb-3">
            <thead><tr><th>ใบเสร็จ</th><th>วันที่</th><th class="text-end">ยอด (บาท)</th><th></th></tr></thead>
            <tbody>
                @foreach ($obp_bill->receipt as $obp_r)
                    <tr>
                        <td>{{ $obp_r->receipt_number }}</td>
                        <td>{{ date('d/m/Y', strtotime($obp_r->payment_date ?? $obp_r->created_at)) }}</td>
                        <td class="text-end">{{ number_format($obp_r->total_amount, 2) }}</td>
                        <td class="text-center"><button type="button" class="btn btn-sm btn-label-primary" onclick="printPdf({{ $obp_r->id }})"><i class="ti ti-printer"></i></button></td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <form class="obp-form" id="obp_form_{{ $obp_id }}" enctype="multipart/form-data">
            <input type="hidden" name="id" value="{{ $obp_id }}">
            <input type="hidden" name="ref_rent_bill_id" value="{{ $obp_id }}">
            <input type="hidden" name="ref_room_id" value="{{ $obp_bill->ref_room_id }}">
            <input type="hidden" name="ref_occupancy_id" value="{{ $obp_bill->ref_occupancy_id }}">
            <input type="hidden" name="ref_contract_id" value="{{ $obp_bill->ref_contract_id }}">
            <input type="hidden" name="ref_renter_id" value="{{ optional($obp_bill->room_for_rent)->ref_renter_id }}">
            <input type="hidden" name="ref_type_id" value="{{ (int) $obp_bill->ref_type_id }}">
            @if ((int) $obp_bill->ref_type_id === 1 && $obp_bill->initial_bill)
                <input type="hidden" name="initial_bill" value="1">
            @endif

            @include('partials.split-pay-box', ['sp_id' => 'obp_'.$obp_id, 'sp_bill' => $obp_bill, 'sp_room' => optional($obp_bill->room)->name])

            <div class="row g-2 ms-2">
                <b class="text-black">ช่องทางการชำระเงิน</b>
                <div class="col-12 d-flex flex-wrap gap-3">
                    @foreach ([1 => 'เงินสด', 2 => 'โอนเงิน', 3 => 'บัตรเครดิต', 4 => 'Agoda', 5 => 'Expedia', 6 => 'Airbnb'] as $obp_ch => $obp_label)
                        <label class="form-check-label"><input type="radio" name="payment_channel" class="form-check-input me-1 obp-channel" value="{{ $obp_ch }}" {{ $obp_ch == 1 ? 'checked' : '' }}> {{ $obp_label }}</label>
                    @endforeach
                </div>
                <div class="col-sm-4 obp-cash">
                    <label>วันที่ชำระเงิน</label>
                    <input type="text" name="payment_date" class="form-control obp-date" value="{{ date('d/m/Y') }}" autocomplete="off" required>
                </div>
                <div class="col-12 obp-transfer" style="display:none;">
                    <div class="row g-2">
                        <div class="col-sm-4">
                            <label>เลือกบัญชีธนาคาร</label>
                            <select class="form-select" name="ref_bank_id">
                                @foreach ($obp_banks as $obp_bank)
                                    <option value="{{ $obp_bank->id }}">{{ $obp_bank->bank.' '.$obp_bank->bank_account_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-4">
                            <label>วันที่โอนเงิน</label>
                            <input type="text" name="payment_date2" class="form-control obp-date" value="{{ date('d/m/Y') }}" autocomplete="off">
                        </div>
                    </div>
                </div>
                <div class="col-sm-8 obp-slip" style="display:none;">
                    <label>แนบหลักฐานการโอน / สลิปบัตรเครดิต<span class="text-danger"> *</span></label>
                    <input type="file" class="form-control" name="evidence_of_money_transfer" accept="image/*">
                </div>
                <div class="col-sm-11">
                    <label>หมายเหตุ</label>
                    <input type="text" name="remark" class="form-control" placeholder="หมายเหตุ">
                </div>
                <div class="col-12 text-center mt-3">
                    <button type="submit" class="btn btn-info"><i class="ti ti-report-money me-1"></i> ชำระส่วนที่เหลือ</button>
                </div>
            </div>
        </form>
    </div>
@endforeach

@if ($obp_bills->count())
<script>
(function () {
    function boot() {
        if (!window.jQuery || !window.splitPay) return setTimeout(boot, 50);
        var $ = window.jQuery;
        $('.obp-form').each(function () {
            var $f = $(this);
            if ($f.data('obpBound')) return;
            $f.data('obpBound', 1);
            if ($.fn.datepicker) $f.find('.obp-date').datepicker({ format: 'dd/mm/yyyy', autoclose: true, todayHighlight: true });
            function syncCh() {
                var ch = $f.find('.obp-channel:checked').val();
                $f.find('.obp-transfer').toggle(ch === '2');
                $f.find('.obp-cash').toggle(ch !== '2');
                var needSlip = ch === '2' || ch === '3' || ch === '4' || ch === '5' || ch === '6'; // โอนเงิน / บัตรเครดิต / Agoda / Expedia / Airbnb ต้องแนบหลักฐาน
                $f.find('.obp-slip').toggle(needSlip);
                $f.find('[name="evidence_of_money_transfer"]').prop('required', needSlip);
                $f.find('[name="payment_date"]').prop('required', ch !== '2');
                $f.find('[name="payment_date2"]').prop('required', ch === '2');
            }
            $f.on('change', '.obp-channel', syncCh);
            syncCh();
            $f.on('submit', function (e) {
                e.preventDefault();
                var form = this;
                var $bad = $f.find(':input:visible').filter(function () { return !this.checkValidity(); }).first();
                if ($bad.length) { $bad[0].reportValidity(); return; }
                if (!window.splitPay.validate(form)) return;
                Swal.fire({
                    title: 'ยืนยันการชำระส่วนที่เหลือ?',
                    text: 'ยอดชำระครั้งนี้ ' + window.splitPay.totals(form).total.toLocaleString() + ' บาท',
                    icon: 'warning', showCancelButton: true, confirmButtonText: 'ตกลง', cancelButtonText: 'ยกเลิก'
                }).then(function (r) {
                    if (!r.isConfirmed) return;
                    var fd = window.splitPay.formData(form);
                    fd.append('_token', '{{ csrf_token() }}');
                    $.ajax({
                        url: '/bill/payment_bill', type: 'POST', data: fd, contentType: false, processData: false,
                        success: function (res) {
                            if (res == true) {
                                Swal.fire('ชำระเงิน เรียบร้อยแล้ว', '', 'success').then(function () { location.reload(); });
                            } else {
                                Swal.fire('เกิดข้อผิดพลาด', 'บันทึกการชำระเงินไม่สำเร็จ', 'error');
                            }
                        },
                        error: function (xhr) {
                            var msg = '';
                            if (xhr.responseJSON && xhr.responseJSON.errors) $.each(xhr.responseJSON.errors, function (k, v) { msg += v + '<br>'; });
                            Swal.fire({ title: 'เกิดข้อผิดพลาด', html: msg, icon: 'error' });
                        }
                    });
                });
            });
        });
    }
    boot();
})();
</script>
@endif
