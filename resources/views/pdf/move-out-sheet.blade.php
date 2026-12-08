{{-- โครงใบย้ายออก ใช้ร่วม: pdf/move-out, pdf/bad-debt, pdf/move-out-not-yet-recorded, pdf/bad-debt-not-yet-recorded
     จัดหน้าแบบใบแจ้งหนี้ (pdf/invoice): A4 แบ่งครึ่ง ต้นฉบับบน / สำเนาล่าง คั่นเส้นประ
     ถ้าเนื้อหาล้นครึ่งหน้า → สคริปต์ท้ายไฟล์สลับเป็นแบบแยกแผ่น (ต้นฉบับ 1 แผ่น สำเนา 1 แผ่น)

     ตัวแปรที่ต้องส่งมา:
       $doc_title          หัวเอกสาร เช่น 'ใบย้ายออก' / 'ใบย้ายออก(ผู้เช่าหนี)'
       $receive_lists      array ของ Receipt/RentBill (หรือ null) ที่เป็น "รายการรับ" (ชำระปกติ ไม่หักจากเงินประกัน)
       $deduct_lists       array ของ Receipt/RentBill (หรือ null) ที่ "หักจากเงินประกัน"
       $invoice_contract   บิลเงินประกัน (mergedDepositBill) — รายการคืนเงินประกัน + เลขที่/ห้อง/พนักงาน
       $invoice            บิลย้ายออก (type 7) — ใช้หัวบิล billHead()
       $cal, $amount_thai, $show_summary
       $summary_pos_label  ข้อความสรุปเมื่อ $cal > 0, $summary_neg_label เมื่อ <= 0
       $doc_date           วันที่บนเอกสาร (d/m/Y)
       $remark             หมายเหตุ (null = ไม่แสดง)
--}}
@php
    $receive_lists = array_values(array_filter($receive_lists ?? []));
    $deduct_lists  = array_values(array_filter($deduct_lists ?? []));
    $receive_total = collect($receive_lists)->sum(fn ($r) => $r->total_amount ?? 0);

    // QR Code รับชำระเงิน: ชั้นก่อน แล้วค่อย fallback ไปที่ตึก (เหมือน pdf/invoice)
    $qr_floor = optional(optional($invoice_contract->room_for_rent)->room)->floor;
    $qr_code_img = optional($qr_floor)->qr_code ?: optional(optional($qr_floor)->building)->qr_code;
    if ($qr_code_img && !file_exists(public_path('upload/qr-code/'.$qr_code_img))) {
        $qr_code_img = null;
    }

    $bh = $invoice->billHead();
    $room_name = optional(optional($invoice_contract->room_for_rent)->room)->name;
    $staff_name = optional($invoice_contract->user)->name;
@endphp
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $doc_title }}</title>
    <style>
        @page { size: A4 portrait; margin: 0; }

        body {
            font-family: "Sarabun", sans-serif;
            font-size: 13px;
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
            flex: 0 0 50%;
            height: 50%;
            overflow: hidden;
            padding: 5mm 7mm;
            box-sizing: border-box;
            border-bottom: 1px dashed #000;
        }
        .half:last-child { border-bottom: none; }

        /* เนื้อหาล้นครึ่งหน้า → แยกเป็น A4 เต็มแผ่น (ตั้งโดยสคริปต์ท้ายไฟล์) */
        body.separate-copy .page { height: auto; display: block; }
        body.separate-copy .half {
            height: 297mm;
            overflow: visible;
            border-bottom: none;
            page-break-after: always;
            break-after: page;
        }
        body.separate-copy .half:last-child { page-break-after: auto; break-after: auto; }

        .header-row { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
        .header-row td { padding: 0; vertical-align: bottom; }
        .header-company { text-align: left; font-size: 15px; font-weight: bold; }
        .header { text-align: right; font-size: 15px; font-weight: bold; }

        .table-info { width: 100%; border-collapse: collapse; }
        .table-info td { vertical-align: top; font-size: 12px; padding: 2px 4px; }

        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
            border-top: 1px solid #000;
            border-bottom: 1px solid #000;
        }
        .table th { border-bottom: 1px solid #000; padding: 4px; text-align: center; font-size: 13px; }
        .table td { padding: 1px 4px; font-size: 13px; }
        .table td:nth-child(1), .table th:nth-child(1) { text-align: center; width: 40px; }
        .table td:nth-child(2) { text-align: left; }
        .table td:nth-child(3), .table th:nth-child(3) { text-align: right; width: 110px; }
        .table tr.first td { padding-top: 5px; }
        .table tr.sum td, .table tr.sum th { border-top: 1px solid #000; padding-top: 4px; padding-bottom: 4px; }

        .total-table { width: 100%; margin-top: 6px; border-collapse: collapse; }
        .total-table td { padding: 2px 4px; font-size: 13px; vertical-align: top; }
        .total-table td:nth-child(2) { font-weight: bold; border-bottom: 1px solid #000; }
        .total-table td:nth-child(3) { text-align: right; font-weight: bold; border-bottom: 1px solid #000; font-size: 15px; }

        .note { text-align: left; font-weight: bold; font-size: 13px; margin-top: 8px; }
        .signature { font-size: 13px; text-align: center; margin: 18px 15px 0 15px; }
        .signature-line { display: flex; justify-content: center; margin-top: 4px; }

        @media print {
            html, body { margin: 0; padding: 0; }
        }
    </style>
</head>
<body>
    <div class="page">
        @foreach (['ต้นฉบับ (Original)', 'สำเนา (Copy)'] as $copy_label)
            <div class="half">
                <table class="header-row">
                    <tr>
                        <td class="header-company">{{ $setting_bill->headerName() }}</td>
                        <td class="header">{{ $doc_title }}</td>
                    </tr>
                </table>

                <table class="table-info">
                    <tr>
                        <td>
                            {{ $setting_bill->address }}<br>
                            โทร. {{ $setting_bill->phone }}<br>
                            <strong>ลูกค้า (Customer)</strong><br>
                            {{-- หัวบิล: แก้ได้ด้วยปุ่ม "แก้ไขหัวบิล" (RentBill/Receipt::billHead) --}}
                            {{ $bh['name'] ?: '-' }}{{ $bh['branch'] ? ' (สาขา '.$bh['branch'].')' : '' }}<br>
                            @if ($bh['address']){{ $bh['address'] }}<br>@endif
                            เลขประจำตัวผู้เสียภาษี {{ $bh['id_card_number'] ?: '-' }} &nbsp; โทร {{ $bh['phone'] ?: '-' }}
                        </td>
                        <td style="text-align: right; white-space: nowrap;">
                            <strong>{{ $copy_label }}</strong><br>
                            เลขที่(ID) {{ $invoice_contract->invoice_number }}<br>
                            วันที่(Date) {{ $doc_date }}<br>
                            ห้อง(Room) {{ $room_name }}<br>
                            พนักงาน(Staff) {{ $staff_name }}
                        </td>
                    </tr>
                </table>

                {{-- รายการรับ (ชำระปกติ ไม่หักจากเงินประกัน) --}}
                @if (count($receive_lists))
                    <table class="table">
                        <tr>
                            <th>ลำดับ</th>
                            <th>รายการรับ</th>
                            <th>ราคา (Price)</th>
                        </tr>
                        @php $num = 1; @endphp
                        @foreach ($receive_lists as $doc)
                            @foreach ($doc->payment_list as $item)
                                <tr class="{{ $num == 1 ? 'first' : '' }}">
                                    <td>{{ $num++ }}</td>
                                    <td>{{ $item->title }}</td>
                                    <td>{{ ($item->discount == 1 ? '-' : '').number_format($item->price, 2) }}</td>
                                </tr>
                            @endforeach
                        @endforeach
                        <tr class="sum">
                            <td></td>
                            <th style="text-align: right;">รวมจำนวนเงินรับ</th>
                            <td>{{ number_format($receive_total, 2) }}</td>
                        </tr>
                    </table>
                @endif

                {{-- รายการคืน/หักเงินประกัน --}}
                <table class="table">
                    <tr>
                        <th>ลำดับ</th>
                        <th>รายการคืน/หักเงินประกัน</th>
                        <th>ราคา (Price)</th>
                    </tr>
                    @php $num = 1; @endphp
                    @foreach ($invoice_contract->payment_not_discount as $item)
                        <tr class="{{ $num == 1 ? 'first' : '' }}">
                            <td>{{ $num++ }}</td>
                            <td>{{ $item->title }}</td>
                            <td>{{ number_format($item->price, 2) }}</td>
                        </tr>
                    @endforeach
                    @foreach ($deduct_lists as $doc)
                        @foreach ($doc->payment_list as $item)
                            <tr class="{{ $num == 1 ? 'first' : '' }}">
                                <td>{{ $num++ }}</td>
                                <td>{{ $item->title }}</td>
                                <td>{{ ($item->discount == 1 ? '' : '-').number_format($item->price, 2) }}</td>
                            </tr>
                        @endforeach
                    @endforeach
                    <tr class="sum">
                        <td></td>
                        <th style="text-align: right;">รวม</th>
                        <th style="text-align: right;">{{ number_format($cal, 2) }}</th>
                    </tr>
                </table>

                @if ($show_summary ?? true) {{-- ?summary=0 → พิมพ์แบบไม่มีสรุปยอดเงิน --}}
                    <table class="total-table">
                        <tr>
                            <td>({{ $amount_thai }})</td>
                            <td><u>สรุป</u> {{ $cal > 0 ? $summary_pos_label : $summary_neg_label }}</td>
                            <td>{{ number_format(abs($cal), 2) }} บาท</td>
                        </tr>
                    </table>
                @endif

                <table style="width: 100%;">
                    <tr>
                        <td width="110px" style="padding-top: 5px; vertical-align: top;">
                            @if ($qr_code_img)
                                <img src="/upload/qr-code/{{ $qr_code_img }}" alt="QR Code" width="90px">
                            @endif
                        </td>
                        <td style="vertical-align: top;">
                            <div class="note">หมายเหตุ(Note)@if (!is_null($remark ?? null)): <span style="font-weight: 400;">{{ $remark }}</span>@endif</div>
                            <div class="signature">
                                <div class="signature-line">
                                    <span>ลงชื่อ ................................................. ผู้รับเงิน</span>
                                </div>
                                <div class="signature-line" style="margin-top: 14px;">
                                    <span>( ................................................ )</span>
                                </div>
                            </div>
                        </td>
                    </tr>
                </table>
            </div>
        @endforeach
    </div>

    {{-- ตรวจว่าเนื้อหาล้นครึ่งหน้าไหม → ล้น = แยกต้นฉบับ/สำเนาเป็นคนละแผ่น
         หน้าแม่เขียนลง iframe ที่ display:none (ไม่มี layout) จึงเปิด iframe นอกจอชั่วคราวเพื่อวัด
         ทำตอน load ก่อนที่หน้าแม่จะสั่ง print ใน iframe.onload --}}
    <script>
        (function () {
            function fitHalves() {
                var halves = document.querySelectorAll('.half');
                if (!halves.length) return;
                var frame = window.frameElement, restore = false, old_style = null;
                if (frame && !halves[0].offsetHeight) {
                    old_style = frame.getAttribute('style');
                    restore = true;
                    frame.setAttribute('style', 'position:fixed;left:-9999px;top:0;width:210mm;height:297mm;visibility:hidden;border:0;');
                }
                var overflow = false;
                for (var i = 0; i < halves.length; i++) {
                    if (halves[i].offsetHeight && halves[i].scrollHeight > halves[i].clientHeight + 2) overflow = true;
                }
                if (restore) {
                    if (old_style === null) frame.removeAttribute('style'); else frame.setAttribute('style', old_style);
                }
                if (overflow) document.body.classList.add('separate-copy');
            }
            window.addEventListener('load', fitHalves);
        })();
    </script>
</body>
</html>
