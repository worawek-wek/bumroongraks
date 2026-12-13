{{--
    ตารางรายการแบบแยก VAT (สาขาจดภาษีมูลค่าเพิ่มแล้ว) — ใช้ในใบแจ้งหนี้ (pdf/invoice) และใบเสร็จ/ใบกำกับภาษี (pdf/receipt)
    คอลัมน์ V/N: V = รายการที่คิด VAT / N = ยกเว้นภาษี (ตั้งค่าบิล > รายการที่คิดภาษีมูลค่าเพิ่ม)
    ราคาในบิลรวม VAT แล้ว -> จำนวนเงิน (Amount) = ก่อน VAT, ภาษี (VAT), รวมเงิน (Total) = ราคาในบิล
    พารามิเตอร์:
      $vat_lists   รายการ (PaymentList)
      $vat_tax     ผลจาก taxAmounts() (VatItem::breakdown)
      $vat_titles  [payment_list.id => ข้อความรายการ] (ไม่ส่ง = ใช้ title)
      $vat_summary true = แสดงยอดสรุป NON-VAT / VAT Items / VAT ใต้ตาราง
--}}
@once
<style>
    .vt-table { width: 100%; border-collapse: collapse; margin-top: 10px; border-top: 1px solid #000; border-bottom: 1px solid #000; }
    .vt-table th { border-bottom: 1px solid #000; padding: 6px 4px; text-align: center; font-size: 13px; white-space: nowrap; }
    .vt-table td { padding: 1px 4px; font-size: 13px; }
    .vt-table .vt-c { text-align: center; }
    .vt-table .vt-r { text-align: right; white-space: nowrap; }
    .vt-table tr.vt-first td { padding-top: 6px; }
    .vt-table tr.vt-last td { padding-bottom: 6px; }
    .vt-sum { width: 100%; border-collapse: collapse; margin-top: 4px; }
    .vt-sum td { padding: 0 4px; font-size: 13px; vertical-align: top; }
    .vt-sum .vt-legend { color: #333; }
    .vt-sum .vt-label { font-weight: bold; }
    .vt-sum .vt-r { text-align: right; white-space: nowrap; font-weight: bold; }
</style>
@endonce
@php
    $vat_titles = $vat_titles ?? [];
    $vat_summary = $vat_summary ?? false;
    $vt_sign = fn ($n) => ($n < 0 ? '-' : '').number_format(abs($n), 2);
@endphp
<table class="vt-table">
    <tr>
        <th style="width: 1px;">ลำดับ(#)</th>
        <th style="width: 1px;">V/N*</th>
        <th>รายการ (Description)</th>
        <th style="text-align: right;">จำนวนเงิน(Amount)</th>
        <th style="text-align: right;">ภาษี(VAT)</th>
        <th style="text-align: right;">รวมเงิน(Total)</th>
    </tr>
    @foreach ($vat_lists as $vt_i => $vt_pl)
        @php $vt_line = $vat_tax['lines'][$vt_pl->id] ?? ['is_vat' => false, 'amount' => 0, 'vat' => 0, 'total' => 0]; @endphp
        <tr class="{{ $loop->first ? 'vt-first' : '' }} {{ $loop->last ? 'vt-last' : '' }}">
            <td class="vt-c">{{ $loop->iteration }}</td>
            <td class="vt-c">{{ $vt_line['is_vat'] ? 'V' : 'N' }}</td>
            <td>{{ $vat_titles[$vt_pl->id] ?? $vt_pl->title }}</td>
            <td class="vt-r">{{ $vt_sign($vt_line['amount']) }}</td>
            <td class="vt-r">{{ $vt_sign($vt_line['vat']) }}</td>
            <td class="vt-r">{{ $vt_sign($vt_line['total']) }}</td>
        </tr>
    @endforeach
</table>
<table class="vt-sum">
    <tr>
        <td class="vt-legend" style="width: 40%;">* V = ภาษี / N = ยกเว้นภาษี<br>* V = VAT Items / N = NON-VAT Items</td>
        @if ($vat_summary)
            <td style="width: 60%; padding: 0;">
                <table style="width: 100%; border-collapse: collapse;">
                    <tr><td class="vt-label">มูลค่าสินค้าที่ยกเว้นภาษีมูลค่าเพิ่ม (NON-VAT Items)</td><td class="vt-r">{{ $vt_sign($vat_tax['exempt']) }}</td></tr>
                    <tr><td class="vt-label">มูลค่าสินค้าที่เสียภาษีมูลค่าเพิ่ม (VAT Items)</td><td class="vt-r">{{ $vt_sign($vat_tax['taxable']) }}</td></tr>
                    <tr><td class="vt-label">ภาษีมูลค่าเพิ่ม 7% (VAT amount)</td><td class="vt-r">{{ $vt_sign($vat_tax['vat']) }}</td></tr>
                </table>
            </td>
        @else
            <td></td>
        @endif
    </tr>
</table>
