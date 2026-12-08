<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ใบเสร็จรับเงิน</title>
    {{-- หน้าตาเหมือน pdf/receipt.blade.php (ใบเสร็จหน้าอื่น ๆ) — แก้ layout ให้แก้คู่กัน --}}
    <style>
        body {
            font-family: "Sarabun", sans-serif;
            font-size: 14px;
            margin: 0;
            padding: 0;
        }
        .page {
            width: 210mm;
            height: 297mm; /* A4 */
            display: flex;
            flex-direction: column;
            box-sizing: border-box;
        }
        .half {
            flex: 1; /* แบ่งครึ่ง */
            padding: 5mm;
            box-sizing: border-box;
            border-bottom: 1px dashed #000;
        }
        .half:last-child {
            border-bottom: none;
        }
        .header {
            text-align: right;
            font-size: 16px;
            font-weight: bold;
        }
        /* แถวหัวใบเสร็จ: ชื่อบริษัท/สาขาซ้าย - คำว่าใบเสร็จรับเงินขวา อยู่บรรทัดเดียวกัน */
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
            font-size: 16px;
            font-weight: bold;
        }
        .cancelled {
            color: #c00;
            font-weight: bold;
            font-size: 16px;
        }
        .table-info {
            width: 100%;
            border-collapse: collapse;
        }
        .table-info td {
            vertical-align: top;
            font-size: 14px; /* //p */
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
        }
        .total-table td {
            padding: 1px;
            font-size: 14px; /* //p */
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
        .note {
            text-align: left;
            font-weight: bold;
            font-size: 14px; /* //p */
            margin-top: 10px;
        }
        .pdt-5px {
            padding-top: 7px !important;
        }
        .pdb-5px {
            padding-bottom: 7px !important;
        }
    </style>
</head>
<body>
    @php
        // ใบเสร็จของหน้ารายรับ-รายจ่าย ไม่ได้ผูกกับผู้เช่า/สัญญา (ref_renter_id = 0)
        // หัวบิลจึงมาจากข้อมูลที่กรอกไว้ในตัวรายการเอง — ใบเสร็จค่าเช่า/ประกันที่หัวบิลว่าง ถอยไปใช้ผู้เช่าของใบเสร็จ
        $bill_head = \App\Models\IncomeExpenses::billHeadOf($income_expenses);
        $customer_address = trim($bill_head['address'].' '.$bill_head['branch']);
        $is_cancelled = $receipt->ref_status_id == 0;

        // Agoda / Expedia / Airbnb (4-6) ให้ติ๊กเป็นโอนเงิน — ช่องทางอ่านจากใบเสร็จก่อน (แถวจากการรับชำระบิลเก็บ 0)
        $pdf_channel = \App\Models\IncomeExpenses::paymentChannelOf($income_expenses);
        $pdf_paid_cash = $pdf_channel == 1;
        $pdf_paid_transfer = in_array($pdf_channel, [2, 4, 5, 6]);
        $pdf_paid_credit = $pdf_channel == 3;
    @endphp
    <div class="page">
        @foreach (['ต้นฉบับ (Original)', 'สำเนา (Copy)'] as $copy_type)
            <!-- {{ $loop->first ? 'ครึ่งบน: ต้นฉบับ' : 'ครึ่งล่าง: สำเนา' }} -->
            <div class="half">
                <table class="header-row">
                    <tr>
                        <td class="header-company">{{ optional($setting_bill)->headerName() }}</td>
                        <td class="header">
                            ใบเสร็จรับเงิน (Receipt)
                            @if ($is_cancelled)
                                <div class="cancelled">** ยกเลิกแล้ว **</div>
                            @endif
                        </td>
                    </tr>
                </table>
                <div style="margin-bottom: -10px;">&nbsp;</div>
                <table class="table-info">
                    <tr>
                        <td>
                            {{ $setting_bill->address ?? '' }}<br>
                            โทร. {{ $setting_bill->phone ?? '' }}<br>
                            <strong>ลูกค้า (Customer)</strong><br>
                            {{ $bill_head['name'] ?: '-' }}<br>
                            {{ $customer_address }} โทร {{ $bill_head['phone'] ?: '-' }}<br>
                            เลขประจำตัวผู้เสียภาษี {{ $bill_head['id_card_number'] ?: '-' }}
                        </td>
                        <td style="text-align: right;">
                            {{-- ต้นฉบับ/สำเนา อยู่บรรทัดแรกของข้อมูลฝั่งขวา เหมือนใบแจ้งหนี้ (pdf/invoice) --}}
                            <strong>{{ $copy_type }}</strong><br>
                            เลขที่(ID) {{ $receipt->receipt_number }}<br>
                            วันที่(Date) {{ date('d/m/Y', strtotime($income_expenses->date)) }}<br>
                            ห้อง(Room) {{ $income_expenses->room->name ?? 'Office' }}<br>
                            พนักงาน(Staff) {{ $income_expenses->user->name ?? '-' }}<br>
                        </td>
                    </tr>
                </table>
                <div class="full-width">
                    <table class="table">
                        <tr>
                            <th width="1px">ลำดับ(#)</th>
                            <th>รายการชำระ (Description)</th>
                            <th>ราคา (Price)</th>
                        </tr>
                        @foreach ($receipt->payment_list as $key => $item_payment_list)
                            @php
                                $pd_5px = "";
                                if ($loop->first){
                                    $pd_5px = "pdt-5px";
                                }
                                if ($loop->last){
                                    $pd_5px .= " pdb-5px";
                                }
                                // รายจ่ายถูกบันทึกด้วย discount = 1 เสมอ (ดู IncomeExpensesController::store)
                                // ซึ่งไม่ใช่ "ส่วนลด" จริง จึงไม่ต้องขึ้นเครื่องหมายลบ
                                $show_minus = $income_expenses->type == 1 && $item_payment_list->discount == 1;
                            @endphp
                            <tr>
                                <td class="{{ $pd_5px }}"> {{ $key+1 }} </td>
                                <td class="{{ $pd_5px }}"> {{ $item_payment_list->title }}</td>
                                <td class="{{ $pd_5px }}">{{ ($show_minus ? "- " : '').number_format($item_payment_list->price, 2) }}</td>
                            </tr>
                        @endforeach
                    </table>
                </div>
                <table class="total-table">
                    <tr style="vertical-align: top;">
                        <td style="font-size: 14px;">({{ $amount_thai }})</td>
                        <td>จำนวนเงินรวมทั้งหมด <br>(Total amount)</td>
                        <td style="font-size: large;">
                            {{ number_format($total) }} บาท
                        </td>
                    </tr>
                </table>
                <div class="note">หมายเหตุ(Note): {{ $income_expenses->remark }}</div>
                @if ($is_cancelled)
                    <div class="note cancelled">เหตุผลการยกเลิก: {{ $receipt->cancel_remark }}</div>
                @endif
                <table width="100%" style="margin-top:30px;">
                    <tr>
                        <td width="50%" align="center" style="vertical-align: top;">
                            ลงชื่อ ............................................ ลูกค้า
                            <div style="margin-top:20px;">( ............................................ )</div>
                        </td>
                        <td width="50%" align="center" style="vertical-align: top;">
                            ลงชื่อ ............................................ ผู้รับเงิน
                            <div style="margin-top:20px;">( ............................................ )</div>
                            <div style="margin-top:16px;"></div>
                            <input type="checkbox" {{ $pdf_paid_cash ? 'checked' : '' }}> เงินสด
                            <input type="checkbox" {{ $pdf_paid_transfer ? 'checked' : '' }}> โอนเงิน
                            <input type="checkbox" {{ $pdf_paid_credit ? 'checked' : '' }}> บัตรเครดิต
                        </td>
                    </tr>
                </table>
            </div>
        @endforeach
    </div>
</body>
</html>
