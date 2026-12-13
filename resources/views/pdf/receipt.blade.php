<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ใบเสร็จรับเงิน</title>
    {{-- เทมเพลตนี้ใช้ 2 ทาง (เรนเดอร์ด้วยเบราว์เซอร์ทั้งคู่ หน้าตาจึงเหมือนกันเป๊ะ):
         (1) พิมพ์ผ่าน iframe  (2) ไฟล์ PDF ที่ดาวน์โหลด — public/assets/js/receipt-pdf-download.js ถ่ายภาพแต่ละ .page ลง A4
         สคริปต์ดาวน์โหลดอาศัย .page = 1 หน้า A4 — ถ้าเปลี่ยนโครงหน้า ต้องคงคลาส .page ไว้ --}}
    <style>
        @page {
            size: A4;  /* บังคับ A4 — ถ้าเครื่องพิมพ์ตั้ง Letter (สั้นกว่า) เนื้อหาจะล้นเกิดหน้าว่างแทรก */
            margin: 0; /* ไม่ให้เบราว์เซอร์ใส่ขอบเอง ไม่งั้นหน้าล้นเป็น 2 หน้า */
        }
        body {
            font-family: "Sarabun", sans-serif;
            font-size: 13px;
            margin: 0;
            padding: 0;
        }
        .page {
            width: 210mm;
        }
        .page-break {
            page-break-after: always;
        }
        /* ครึ่งหน้า A4 (297mm / 2) — ใช้ความสูงตายตัวแทน flex เพื่อให้ฉบับสำเนาเริ่มกลางหน้าเสมอ */
        .half {
            height: 148mm;
        }
        .half-first {
            border-bottom: 1px dashed #000;
        }
        .half-inner {
            padding: 5mm;
        }
        .header-row {
            width: 100%;
            border-collapse: collapse;
        }
        .header-row td {
            padding: 0;
            vertical-align: bottom;
        }
        .header-company {
            text-align: left;
            font-size: 15px;
            font-weight: bold;
        }
        .header {
            text-align: right;
            font-size: 15px;
            font-weight: bold;
        }
        .header-sub {
            text-align: right;
            font-size: 12px;
            padding-top: 2px !important;
        }
        .table-info {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
        }
        .table-info td {
            vertical-align: top;
            font-size: 13px;
            padding: 4px;
        }
        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            border-top: 1px solid #000;
            border-bottom: 1px solid #000;
        }
        .table th {
            border-bottom: 1px solid #000;
            padding: 6px 8px;
            font-size: 13px;
            white-space: nowrap;
        }
        .table td {
            padding: 1px 8px;
            font-size: 13px;
        }
        .col-no {
            width: 18mm;
            text-align: center;
        }
        .col-title {
            text-align: left;
        }
        .col-price {
            width: 35mm;
            text-align: right;
        }
        .pdt-5px {
            padding-top: 7px !important;
        }
        .pdb-5px {
            padding-bottom: 7px !important;
        }
        /* แถววันที่จอง/วันที่เข้าพัก (ใบเสร็จค่าจอง) — เว้นห่างจากบรรทัดก่อนหน้า */
        .table td.reserve-date {
            padding-top: 6px;
        }
        .total-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        .total-table td {
            padding: 1px;
            font-size: 13px;
            vertical-align: top;
        }
        .total-label {
            font-weight: bold;
            border-bottom: 1px solid #000;
        }
        .total-amount {
            text-align: right;
            font-weight: bold;
            font-size: 16px;
            border-bottom: 1px solid #000;
        }
        /* แถวแยก VAT (ใบเสร็จรับเงิน/ใบกำกับภาษี) */
        .vat-label {
            font-size: 12px;
        }
        .vat-amount {
            text-align: right;
            font-size: 12px;
        }
        /* ใบกำกับภาษีมีแถว VAT + เลขผู้เสียภาษีผู้ขายเพิ่ม -> บีบระยะให้ยังอยู่ในครึ่งหน้า A4 */
        .tax-invoice .header {
            white-space: nowrap;
        }
        .tax-invoice .total-table {
            margin-top: 6px;
        }
        .tax-invoice .sign-table {
            margin-top: 14px;
        }
        .tax-invoice .pay-channels {
            margin-top: 8px;
        }
        .note {
            font-weight: bold;
            font-size: 13px;
            margin-top: 8px;
        }
        .sign-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 30px;
        }
        .sign-table td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            font-size: 13px;
        }
        .pay-channels {
            margin-top: 14px;
        }
        /* ช่องติ๊กเป็นตัวอักษร ☑ / ☐ (DejaVu มีใน mPDF, Segoe UI Symbol มีใน Windows) */
        .chk {
            font-family: "DejaVu Sans", "Segoe UI Symbol", sans-serif;
            font-size: 14px;
        }
    </style>
</head>
<body>
    @php
        // Agoda / Expedia / Airbnb (4-6) ให้ติ๊กเป็นโอนเงิน
        $pdf_paid_cash = (int) $receipt->payment_channel == 1;
        $pdf_paid_transfer = in_array((int) $receipt->payment_channel, [2, 4, 5, 6]);
        $pdf_paid_credit = (int) $receipt->payment_channel == 3;
        // สาขาจด VAT (ตั้งค่าบิล > ประเภทธุรกิจ) + ใบเสร็จบิลค่าเช่า -> ใบเสร็จรับเงิน/ใบกำกับภาษี แยกยอด VAT (Receipt::taxAmounts)
        $is_tax_invoice = $receipt->isTaxInvoice($setting_bill);
        $tax = $is_tax_invoice ? $receipt->taxAmounts(true) : null;
        $seller_tax_no = trim((string) $setting_bill->tax_no) !== '' ? $setting_bill->tax_no : optional($branch)->id_card_number;
        $seller_branch = $setting_bill->branchLabel();
        // รายการเกิน 6 (ใบกำกับภาษีมีแถวสรุป VAT เพิ่ม -> เกิน 3) → ครึ่งหน้า A4 ไม่พอ แยกต้นฉบับ/สำเนาเป็นคนละใบ (คนละหน้า)
        $separate_copy_page = $receipt->payment_list->count() > ($is_tax_invoice ? 3 : 6);
        // ใบเสร็จค่าจอง (ref_type_id 3) → ข้อมูลการจองของ occupancy นั้น (วันที่จอง = created_at, วันที่เข้าพัก = start_stay_date)
        $reserve_rfr = $receipt->ref_type_id == 3 ? optional($receipt->occupancy)->room_for_rent : null;

        // หัวบิลย่อย (วงเล็บตัวเล็ก) ใต้คำว่า "ใบเสร็จรับเงิน"
        //   ref_type_id: 2 = ค่าประกันห้อง, 3 = ค่าจอง
        $receipt_sub_title = '';
        // แรกเข้า: ดูที่บิลต้นทางด้วย — ใบเสร็จที่ชำระบิลแรกเข้าทีหลัง (เช่นชำระส่วนที่เหลือ) receipts.initial_bill เป็น 0
        if ($receipt->initial_bill == 1 || optional($receipt->invoice)->initial_bill == 1) {
            $receipt_sub_title = '(ค่าแรกเข้า)';
        } elseif (optional($receipt->occupancy)->booking_type == 1 && $receipt->ref_type_id == 2) {
            $receipt_sub_title = '(ค่าประกันห้องพักรายวัน)';
        } elseif ($receipt->ref_type_id == 2) {
            $receipt_sub_title = '(ค่าประกันห้องพัก)';
        } elseif ($receipt->ref_type_id == 3) {
            $receipt_sub_title = '(ค่าจองห้องพัก)';
        } elseif (!(optional($receipt->occupancy)->booking_type == 1 && $receipt->ref_type_id == 1)) {
            $receipt_sub_title = $title_bill[$receipt->initial_bill.$receipt->ref_type_id] ?? '';
        }
    @endphp
    @if (!$separate_copy_page)
        <div class="page{{ empty($last) ? ' page-break' : '' }}">
    @endif
        {{-- ครึ่งบน = ต้นฉบับ, ครึ่งล่าง = สำเนา (เนื้อหาเหมือนกัน) --}}
        @foreach (['ต้นฉบับ (Original)', 'สำเนา (Copy)'] as $copy_index => $copy_label)
            @if ($separate_copy_page)
                <div class="page{{ empty($last) ? ' page-break' : '' }}">
            @endif
        <div class="half{{ $copy_index == 0 && !$separate_copy_page ? ' half-first' : '' }}">
        <div class="half-inner{{ $is_tax_invoice ? ' tax-invoice' : '' }}">
            <table class="header-row">
                <tr>
                    <td class="header-company">{{ $setting_bill->headerName() }}</td>
                    <td class="header">{{ $is_tax_invoice ? 'ใบเสร็จรับเงิน/ใบกำกับภาษี' : 'ใบเสร็จรับเงิน (Receipt)' }}</td>
                </tr>
                @if ($receipt_sub_title !== '')
                    <tr>
                        <td></td>
                        <td class="header-sub">{{ $receipt_sub_title }}</td>
                    </tr>
                @endif
            </table>
            <table class="table-info">
                <tr>
                    <td>
                        {{ $setting_bill->address }}<br>
                        โทร. {{ $setting_bill->phone }}<br>
                        @if ($is_tax_invoice)
                            {{-- ใบกำกับภาษี: เลขผู้เสียภาษีของผู้ขาย + สำนักงานใหญ่/สาขา --}}
                            เลขประจำตัวผู้เสียภาษี {{ $seller_tax_no ?: '-' }}{{ $seller_branch !== '' ? ' ('.$seller_branch.')' : '' }}<br>
                        @endif
                        <strong>ลูกค้า (Customer)</strong><br>
                        {{-- หัวบิล: แก้ได้ด้วยปุ่ม "แก้ไขหัวบิล" (RentBill/Receipt::billHead) --}}
                        @php $bh = $receipt->billHead(); @endphp
                        {{ $bh['name'] ?: '-' }}{{ $bh['branch'] ? ' (สาขา '.$bh['branch'].')' : '' }}<br>
                        @if ($bh['address']){{ $bh['address'] }}<br>@endif
                        เลขประจำตัวผู้เสียภาษี {{ $bh['id_card_number'] ?: '-' }}<br>
                        โทร {{ $bh['phone'] ?: '-' }}
                    </td>
                    <td style="text-align: right;">
                        {{-- ต้นฉบับ/สำเนา อยู่บรรทัดแรกของข้อมูลฝั่งขวา เหมือนใบแจ้งหนี้ (pdf/invoice) --}}
                        <strong>{{ $copy_label }}</strong><br>
                        เลขที่(ID) {{ $receipt->receipt_number }}<br>
                        วันที่(Date) {{ date('d/m/Y',strtotime($receipt->created_at)) }}<br>
                        ห้อง(Room) {{ $receipt->room->name }}<br>
                        พนักงาน(Staff) {{ $receipt->user->name }}<br>
                        @if (@$receipt->invoice)
                            เลขที่อ้างอิง(Ref) {{ $receipt->invoice->invoice_number }}
                        @endif
                    </td>
                </tr>
            </table>
            @if ($is_tax_invoice)
                {{-- ใบกำกับภาษี: แยก V/N + VAT ต่อรายการ (ยอดสรุป VAT อยู่ในตารางยอดรวมด้านล่าง) --}}
                @include('pdf.partials.vat-items', ['vat_lists' => $receipt->payment_list, 'vat_tax' => $tax])
            @else
            <table class="table">
                <tr>
                    <th class="col-no">ลำดับ(#)</th>
                    <th class="col-title" style="text-align: center;">รายการชำระ (Description)</th>
                    <th class="col-price">ราคา (Price)</th>
                </tr>
                @foreach ($receipt->payment_list as $key => $item_payment_list)
                    @php
                        // แถววันที่จอง/เข้าพัก (ใบเสร็จค่าจอง) ต่อท้ายรายการแรก → ระยะขอบล่างของตารางย้ายไปอยู่แถววันที่แถวสุดท้าย
                        $reserve_dates = $receipt->ref_type_id == 3 && $loop->first && $reserve_rfr;
                        $pd_5px = "";
                        if ($loop->first){
                            $pd_5px = "pdt-5px";
                        }
                        if ($loop->last && !$reserve_dates){
                            $pd_5px .= " pdb-5px";
                        }
                        $pd_date_end = $loop->last ? 'pdb-5px' : '';
                    @endphp
                    <tr>
                        <td class="col-no {{ $pd_5px }}">{{ $key+1 }}</td>
                        <td class="col-title {{ $pd_5px }}">{{ $item_payment_list->title }}</td>
                        <td class="col-price {{ $pd_5px }}">{{ ($item_payment_list->discount == 1 ? "- " : '').number_format($item_payment_list->price, 2) }}</td>
                    </tr>
                    {{-- ใบเสร็จค่าจอง: วันที่จอง (วันที่บันทึกการจอง) + วันที่เข้าพัก เป็นแถวแยกใต้รายการแรก — ไม่มีลำดับ/ราคา --}}
                    @if ($reserve_dates)
                        @php $pd_booked = $reserve_rfr->start_stay_date ? '' : $pd_date_end; @endphp
                        <tr>
                            <td class="col-no {{ $pd_booked }}"></td>
                            <td class="col-title reserve-date {{ $pd_booked }}">วันที่จอง <strong>{{ date('d/m/Y', strtotime($reserve_rfr->created_at)) }}</strong></td>
                            <td class="col-price {{ $pd_booked }}"></td>
                        </tr>
                        @if ($reserve_rfr->start_stay_date)
                            <tr>
                                <td class="col-no {{ $pd_date_end }}"></td>
                                <td class="col-title reserve-date {{ $pd_date_end }}">วันที่เข้าพัก <strong>{{ date('d/m/Y', strtotime($reserve_rfr->start_stay_date)) }}</strong></td>
                                <td class="col-price {{ $pd_date_end }}"></td>
                            </tr>
                        @endif
                    @endif
                @endforeach
            </table>
            @endif
            <table class="total-table">
                @if ($is_tax_invoice)
                    {{-- แยกยอดภาษีมูลค่าเพิ่ม (ราคารวม VAT แล้ว) --}}
                    @if ($tax['exempt'] != 0)
                        <tr>
                            <td style="width: 45%;"></td>
                            <td class="vat-label" style="width: 25%;">มูลค่าที่ได้รับยกเว้นภาษี</td>
                            <td class="vat-amount" style="width: 30%;">{{ number_format($tax['exempt'], 2) }} บาท</td>
                        </tr>
                    @endif
                    <tr>
                        <td style="width: 45%;"></td>
                        <td class="vat-label" style="width: 25%;">มูลค่าก่อนภาษีมูลค่าเพิ่ม</td>
                        <td class="vat-amount" style="width: 30%;">{{ number_format($tax['taxable'], 2) }} บาท</td>
                    </tr>
                    <tr>
                        <td style="width: 45%;"></td>
                        <td class="vat-label" style="width: 25%;">ภาษีมูลค่าเพิ่ม 7%</td>
                        <td class="vat-amount" style="width: 30%;">{{ number_format($tax['vat'], 2) }} บาท</td>
                    </tr>
                @endif
                <tr>
                    <td style="width: 45%;">({{ $amount_thai }})</td>
                    <td class="total-label" style="width: 25%;">จำนวนเงินรวมทั้งหมด<br>(Total amount)</td>
                    <td class="total-amount" style="width: 30%;">{{ $is_tax_invoice ? number_format($tax['total'], 2) : number_format($receipt->total_amount) }} บาท</td>
                </tr>
            </table>
            <div class="note">หมายเหตุ (Note): {{ $receipt->remark }}</div>
            <table class="sign-table">
                <tr>
                    <td>
                        ลงชื่อ ............................................ ลูกค้า
                        <div style="margin-top:20px;">( ............................................ )</div>
                    </td>
                    <td>
                        ลงชื่อ ............................................ ผู้รับเงิน
                        <div style="margin-top:20px;">( ............................................ )</div>
                        <div class="pay-channels">
                            <span class="chk">{{ $pdf_paid_cash ? '☑' : '☐' }}</span> เงินสด
                            &nbsp;&nbsp;<span class="chk">{{ $pdf_paid_transfer ? '☑' : '☐' }}</span> โอนเงิน
                            &nbsp;&nbsp;<span class="chk">{{ $pdf_paid_credit ? '☑' : '☐' }}</span> บัตรเครดิต
                        </div>
                    </td>
                </tr>
            </table>
        </div>
        </div>

        @if ($separate_copy_page)
            </div>
        @endif

        @endforeach

    @if (!$separate_copy_page)
        </div>
    @endif
</body>
</html>
