
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ใบแจ้งหนี้</title>

    <style>
        @page {
            size: A4 portrait;
            margin: 0;
        }

        body {
            font-family: "Sarabun", sans-serif;
            font-size: 14px;
            margin: 0;
            padding: 0;
            -webkit-print-color-adjust: exact;
        }

        .page {
            width: 210mm;
            height: 297mm;
            display: flex;
            flex-direction: column;
            box-sizing: border-box;
        }

        /* ครึ่งหน้า A4: ต้นฉบับและสำเนา */
        .half {
            flex: 1 1 50%;
            min-height: 0;
            padding: 5mm;
            box-sizing: border-box;
            border-bottom: 1px dashed #000;
        }

        .half:last-child {
            border-bottom: none;
        }

        /* กรณีรายการเกิน 6 รายการ: แยกเป็น A4 เต็มหน้า */
        .page.separate-copy {
            page-break-after: always;
            break-after: page;
        }

        .page.separate-copy .half {
            flex: 1 1 100%;
            height: 297mm;
            border-bottom: none;
        }

        .header {
            text-align: right;
            font-size: 16px;
            font-weight: bold;
            margin-bottom: 10px;
        }

        .header-row {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        .header-row td {
            padding: 0;
            vertical-align: bottom;
        }

        .header-row .header {
            margin-bottom: 0;
        }

        .header-company {
            text-align: left;
            font-size: 16px;
            font-weight: bold;
        }

        .header-sub {
            text-align: right;
            font-size: 12px;
            padding-top: 2px !important;
        }

        .section-container {
            width: 100%;
            margin-top: 8px;
        }

        .table-info {
            width: 100%;
            border-collapse: collapse;
        }

        .table-info td {
            vertical-align: top;
            font-size: 14px;
            padding: 5px;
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
            padding: 8px;
            text-align: center;
            font-size: 14px;
        }

        .table td {
            padding: 1px;
            font-size: 14px;
        }

        .table td:nth-child(1),
        .table th:nth-child(1) {
            text-align: center;
        }

        .table td:nth-child(2) {
            text-align: left;
        }

        .table td:nth-child(3),
        .table th:nth-child(3) {
            text-align: right;
        }

        .total-table {
            width: 100%;
            margin-top: 10px;
            border-collapse: collapse;
        }

        .total-table td {
            padding: 1px;
            font-size: 14px;
        }

        .total-table td:nth-child(1) {
            text-align: left;
        }

        .total-table td:nth-child(2) {
            text-align: left;
            font-weight: bold;
            border-bottom: 1px solid #000;
        }

        .total-table td:nth-child(3) {
            text-align: right;
            font-weight: bold;
            border-bottom: 1px solid #000;
        }

        .full-width {
            width: 100%;
            margin-top: 10px;
        }

        .signature {
            font-size: 14px;
            text-align: center;
            margin-top: 10px;
            margin-bottom: 8px;
        }

        .signature-line {
            font-size: 14px;
            display: flex;
            justify-content: center;
            gap: 100px;
            margin-top: 4px;
        }

        .note {
            text-align: left;
            font-weight: bold;
            font-size: 14px;
            margin-top: 14px;
        }

        .pdt-5px {
            padding-top: 7px !important;
        }

        .pdb-5px {
            padding-bottom: 7px !important;
        }

        @media print {
            html,
            body {
                margin: 0;
                padding: 0;
            }

            .page {
                width: 210mm;
                height: 297mm;
            }

            .table td,
            .table th,
            .total-table td {
                font-size: 14px !important;
            }
        }
    </style>
</head>

<body>
    @php
        // สาขาจด VAT แล้ว + บิลค่าเช่า -> ตารางแบบแยก V/N + VAT (pdf/partials/vat-items) และสรุปยอด NON-VAT / VAT Items / VAT
        $vat_on = $invoice->showsVat($setting_bill);
        $vat_tax = $vat_on ? $invoice->taxAmounts(true) : null;
        $vat_titles = [];
        foreach ($invoice->payment_list as $vt_pl) {
            $vat_titles[$vt_pl->id] = $vt_pl->title.((strpos($vt_pl->title, 'Water rate') !== false && strpos($vt_pl->title, 'ยูนิต') === false)
                ? number_format($vt_pl->unit).' - '.($invoice->previous_water_unit ?? 0).' = '.($vt_pl->unit - ($invoice->previous_water_unit ?? 0)).' ยูนิต)' : '');
        }
        // แยกสำเนาไป A4 แผ่นใหม่ เมื่อรายการเยอะ (แบบมี VAT มีแถวสรุปเพิ่ม 3 แถว)
        $separate_copy_page = $invoice->payment_list->count() > ($vat_on ? 5 : 8);

        // หัวบิลย่อย (วงเล็บตัวเล็ก) ใต้คำว่า "ใบแจ้งหนี้" — ข้อความชุดเดียวกับใบเสร็จ (pdf/receipt) แก้ให้แก้คู่กัน
        //   ref_type_id: 2 = ค่าประกันห้อง, 3 = ค่าจอง
        $invoice_sub_title = '';
        if ($invoice->initial_bill == 1) {
            $invoice_sub_title = '(ค่าแรกเข้า)';
        } elseif (optional($invoice->occupancy)->booking_type == 1 && $invoice->ref_type_id == 2) {
            $invoice_sub_title = '(ค่าประกันห้องพักรายวัน)';
        } elseif ($invoice->ref_type_id == 2) {
            $invoice_sub_title = '(ค่าประกันห้องพัก)';
        } elseif ($invoice->ref_type_id == 3) {
            $invoice_sub_title = '(ค่าจองห้องพัก)';
        }

        // QR Code รับชำระเงิน: อ่านจากชั้นก่อน แล้วค่อย fallback ไปที่ตึก
        $qr_floor = @$invoice->room_for_rent->room->floor;
        $qr_code_img = @$qr_floor->qr_code ?: @$qr_floor->building->qr_code;

        if (
            $qr_code_img &&
            !file_exists(public_path('upload/qr-code/'.$qr_code_img))
        ) {
            $qr_code_img = null;
        }
    @endphp

    {{-- เมื่อแยกหน้า จะมี .page แยกกันสำหรับต้นฉบับและสำเนา --}}
    <div class="page{{ $separate_copy_page ? ' separate-copy' : '' }}">

        {{-- ต้นฉบับ --}}
        <div class="half">

            <table class="header-row">
                <tr>
                    <td class="header-company">
                        {{ $setting_bill->headerName() }}
                    </td>
                    <td class="header">
                        ใบแจ้งหนี้ (Invoice)
                    </td>
                </tr>
                @if ($invoice_sub_title !== '')
                    <tr>
                        <td></td>
                        <td class="header-sub">{{ $invoice_sub_title }}</td>
                    </tr>
                @endif
            </table>

            <table class="table-info">
                <tr>
                    <td>
                        {{ $setting_bill->address }}<br>
                        โทร. {{ $setting_bill->phone }}<br>
                        <strong>ลูกค้า (Customer)</strong><br>
                        {{-- หัวบิล: แก้ได้ด้วยปุ่ม "แก้ไขหัวบิล" (RentBill/Receipt::billHead) --}}
                        @php $bh = $invoice->billHead(); @endphp
                        {{ $bh['name'] ?: '-' }}{{ $bh['branch'] ? ' (สาขา '.$bh['branch'].')' : '' }}<br>
                        @if ($bh['address']){{ $bh['address'] }}<br>@endif
                        เลขประจำตัวผู้เสียภาษี {{ $bh['id_card_number'] ?: '-' }}<br>
                        โทร {{ $bh['phone'] ?: '-' }}
                    </td>

                    <td style="text-align: right;">
                        <strong>ต้นฉบับ (Original)</strong><br>
                        เลขที่(ID) {{ $invoice->invoice_number }}<br>
                        วันที่(Date) {{ date('d/m/Y', strtotime($invoice->created_at)) }}<br>
                        ห้อง(Room) {{ $invoice->room_for_rent->room->name }}<br>
                        พนักงาน(Staff) {{ $invoice->user->name }}<br>
                    </td>
                </tr>
            </table>

            <div class="full-width">
                @if ($vat_on)
                    @include('pdf.partials.vat-items', ['vat_lists' => $invoice->payment_list, 'vat_tax' => $vat_tax, 'vat_titles' => $vat_titles, 'vat_summary' => true])
                @else
                <table class="table">
                    <tr>
                        <th width="1px">ลำดับ(#)</th>
                        <th>รายการชำระ (Description)</th>
                        <th>ราคา (Price)</th>
                    </tr>

                    @foreach ($invoice->payment_list as $key => $item_payment_list)
                        @php
                            $pd_5px = '';

                            if ($loop->first) {
                                $pd_5px = 'pdt-5px';
                            }

                            if ($loop->last) {
                                $pd_5px .= ' pdb-5px';
                            }
                        @endphp

                        <tr>
                            <td class="{{ $pd_5px }}">
                                {{ $key + 1 }}
                            </td>

                            <td class="{{ $pd_5px }}">
                                {{ $item_payment_list->title }}@if(strpos($item_payment_list->title, 'Water rate') !== false && strpos($item_payment_list->title, 'ยูนิต') === false){{ number_format($item_payment_list->unit) }} - {{ $invoice->previous_water_unit ?? 0 }} = {{ $item_payment_list->unit - ($invoice->previous_water_unit ?? 0) }} ยูนิต)@endif
                            </td>

                            <td class="{{ $pd_5px }}">
                                {{ $item_payment_list->discount == 1 ? '- ' : '' }}{{ number_format($item_payment_list->price, 2) }}
                            </td>
                        </tr>
                    @endforeach
                </table>
                @endif
            </div>

            <table class="total-table">
                <tr style="vertical-align: top;">
                    <td style="font-size: 14px;">
                        ({{ $amount_thai }})
                    </td>
                    <td>
                        จำนวนเงินรวมทั้งหมด<br>
                        (Total amount)
                    </td>
                    <td style="font-size: large;">
                        {{ $vat_on ? number_format($vat_tax['total'], 2) : number_format($invoice->total_amount) }} บาท
                    </td>
                </tr>
            </table>

            <table style="width: 100%;">
                <tr>
                    <td width="150px" style="padding-top: 5px;">
                        @if ($qr_code_img)
                            <img
                                src="/upload/qr-code/{{ $qr_code_img }}"
                                alt="QR Code"
                                width="55%"
                            >
                        @endif
                    </td>

                    <td width="80%" style="padding: 0 40px 0 0;">
                        <div class="note" style="margin-left: -55px;">
                            หมายเหตุ(Note)
                        </div>

                        <div class="signature" style="margin: 28px 15px auto 55px;">
                            <div class="signature-line">
                                <span>
                                    ลงชื่อ ................................................. ผู้รับเงิน
                                </span>
                            </div>

                            <div class="signature-line" style="margin-top: 20px;">
                                <span>
                                    ( ................................................ )
                                </span>
                            </div>
                        </div>
                    </td>
                </tr>
            </table>

        </div>

        @if ($separate_copy_page)
            </div>
            <div class="page separate-copy">
        @endif

        {{-- สำเนา --}}
        <div class="half">

            <table class="header-row">
                <tr>
                    <td class="header-company">
                        {{ $setting_bill->headerName() }}
                    </td>
                    <td class="header">
                        ใบแจ้งหนี้ (Invoice)
                    </td>
                </tr>
                @if ($invoice_sub_title !== '')
                    <tr>
                        <td></td>
                        <td class="header-sub">{{ $invoice_sub_title }}</td>
                    </tr>
                @endif
            </table>

            <table class="table-info">
                <tr>
                    <td>
                        {{ $setting_bill->address }}<br>
                        โทร. {{ $setting_bill->phone }}<br>
                        <strong>ลูกค้า (Customer)</strong><br>
                        {{-- หัวบิล: แก้ได้ด้วยปุ่ม "แก้ไขหัวบิล" (RentBill/Receipt::billHead) --}}
                        @php $bh = $invoice->billHead(); @endphp
                        {{ $bh['name'] ?: '-' }}{{ $bh['branch'] ? ' (สาขา '.$bh['branch'].')' : '' }}<br>
                        @if ($bh['address']){{ $bh['address'] }}<br>@endif
                        เลขประจำตัวผู้เสียภาษี {{ $bh['id_card_number'] ?: '-' }}<br>
                        โทร {{ $bh['phone'] ?: '-' }}
                    </td>

                    <td style="text-align: right;">
                        <strong>สำเนา (Copy)</strong><br>
                        เลขที่(ID) {{ $invoice->invoice_number }}<br>
                        วันที่(Date) {{ date('d/m/Y', strtotime($invoice->created_at)) }}<br>
                        ห้อง(Room) {{ $invoice->room_for_rent->room->name }}<br>
                        พนักงาน(Staff) {{ $invoice->user->name }}<br>
                    </td>
                </tr>
            </table>

            <div class="full-width">
                @if ($vat_on)
                    @include('pdf.partials.vat-items', ['vat_lists' => $invoice->payment_list, 'vat_tax' => $vat_tax, 'vat_titles' => $vat_titles, 'vat_summary' => true])
                @else
                <table class="table">
                    <tr>
                        <th width="1px">ลำดับ(#)</th>
                        <th>รายการชำระ (Description)</th>
                        <th>ราคา (Price)</th>
                    </tr>

                    @foreach ($invoice->payment_list as $key => $item_payment_list)
                        @php
                            $pd_5px = '';

                            if ($loop->first) {
                                $pd_5px = 'pdt-5px';
                            }

                            if ($loop->last) {
                                $pd_5px .= ' pdb-5px';
                            }
                        @endphp

                        <tr>
                            <td class="{{ $pd_5px }}">
                                {{ $key + 1 }}
                            </td>

                            <td class="{{ $pd_5px }}">
                                {{ $item_payment_list->title }}@if(strpos($item_payment_list->title, 'Water rate') !== false && strpos($item_payment_list->title, 'ยูนิต') === false){{ number_format($item_payment_list->unit) }} - {{ $invoice->previous_water_unit ?? 0 }} = {{ $item_payment_list->unit - ($invoice->previous_water_unit ?? 0) }} ยูนิต)@endif
                            </td>

                            <td class="{{ $pd_5px }}">
                                {{ $item_payment_list->discount == 1 ? '- ' : '' }}{{ number_format($item_payment_list->price, 2) }}
                            </td>
                        </tr>
                    @endforeach
                </table>
                @endif
            </div>

            <table class="total-table">
                <tr style="vertical-align: top;">
                    <td style="font-size: 14px;">
                        ({{ $amount_thai }})
                    </td>
                    <td>
                        จำนวนเงินรวมทั้งหมด<br>
                        (Total amount)
                    </td>
                    <td style="font-size: large;">
                        {{ $vat_on ? number_format($vat_tax['total'], 2) : number_format($invoice->total_amount) }} บาท
                    </td>
                </tr>
            </table>

            <table style="width: 100%;">
                <tr>
                    <td width="150px" style="padding-top: 5px;">
                        @if ($qr_code_img)
                            <img
                                src="/upload/qr-code/{{ $qr_code_img }}"
                                alt="QR Code"
                                width="55%"
                            >
                        @endif
                    </td>

                    <td width="80%" style="padding: 0 40px 0 0;">
                        <div class="note" style="margin-left: -55px;">
                            หมายเหตุ(Note)
                        </div>

                        <div class="signature" style="margin: 28px 15px auto 55px;">
                            <div class="signature-line">
                                <span>
                                    ลงชื่อ ................................................. ผู้รับเงิน
                                </span>
                            </div>

                            <div class="signature-line" style="margin-top: 20px;">
                                <span>
                                    ( ................................................ )
                                </span>
                            </div>
                        </div>
                    </td>
                </tr>
            </table>

        </div>
    </div>

    @if ($last == 0)
        <div style="page-break-before: always;"></div>
    @endif

</body>
</html>
