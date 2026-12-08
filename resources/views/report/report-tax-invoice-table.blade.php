<base href="{{ url('/') }}/">
<!-- Icons -->

<!-- Core CSS -->
<link rel="stylesheet" href="assets/vendor/css/rtl/core.css" class="template-customizer-core-css" />
<link rel="stylesheet" href="assets/vendor/css/rtl/theme-default.css" class="template-customizer-theme-css" />
<link rel="stylesheet" href="assets/css/demo.css" />

<!-- Vendors CSS -->
<link rel="stylesheet" href="assets/vendor/libs/node-waves/node-waves.css" />
<link rel="stylesheet" href="assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
<link rel="stylesheet" href="assets/vendor/libs/typeahead-js/typeahead.css" />
<link rel="stylesheet" href="assets/vendor/libs/bootstrap-datepicker/bootstrap-datepicker.css" />
<link rel="stylesheet" href="assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css" />
<link rel="stylesheet" href="assets/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.css" />
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

<link rel="stylesheet" href="assets/vendor/libs/select2/select2.css" />
<link rel="stylesheet" href="assets/vendor/libs/bootstrap-select/bootstrap-select.css" />
<link rel="stylesheet" href="../../assets/vendor/libs/spinkit/spinkit.css" />
                                            <!-- Header -->
<div class="container mt-4 text-dark" style="max-width: 900px; font-size:14px;">
@php
if (!function_exists('bahtText')) {
function bahtText($number)
{
    $number = str_replace(",", "", $number);
    $number = number_format($number, 2, ".", "");

    $txtnum1 = ["", "หนึ่ง", "สอง", "สาม", "สี่", "ห้า", "หก", "เจ็ด", "แปด", "เก้า"];
    $txtnum2 = ["", "สิบ", "ร้อย", "พัน", "หมื่น", "แสน", "ล้าน"];

    $number = explode(".", $number);
    $integer = $number[0];
    $decimal = $number[1];

    $baht = "";
    $len = strlen($integer);

    for ($i = 0; $i < $len; $i++) {
        $n = substr($integer, $i, 1);
        if ($n != 0) {
            if ($i == ($len - 1) && $n == 1 && $len > 1) {
                $baht .= "เอ็ด";
            } elseif ($i == ($len - 2) && $n == 2) {
                $baht .= "ยี่";
            } elseif ($i == ($len - 2) && $n == 1) {
                $baht .= "";
            } else {
                $baht .= $txtnum1[$n];
            }
            $baht .= $txtnum2[$len - $i - 1];
        }
    }

    $baht .= "บาท";

    if ($decimal == "00") {
        $baht .= "ถ้วน";
    } else {
        $satang = "";
        for ($i = 0; $i < 2; $i++) {
            $n = substr($decimal, $i, 1);
            if ($n != 0) {
                if ($i == 1 && $n == 1) {
                    $satang .= "เอ็ด";
                } elseif ($i == 0 && $n == 2) {
                    $satang .= "ยี่";
                } elseif ($i == 0 && $n == 1) {
                    $satang .= "";
                } else {
                    $satang .= $txtnum1[$n];
                }
                $satang .= $txtnum2[2 - $i - 1];
            }
        }
        $baht .= $satang . "สตางค์";
    }

    return $baht;
}
}
@endphp
@if (empty($receipt) || empty($invoice))
    <div class="text-center text-muted py-5">กรุณาเลือกใบเสร็จรับเงิน</div>
@else
@php
    // ข้อมูลผู้เช่า: ผู้เช่าของใบแจ้งหนี้ ถอยไปผู้เช่าที่ผูกกับใบเสร็จ
    $renter = optional($invoice->room_for_rent)->renter ?: $receipt->renter;
    $booking_type = optional($invoice->occupancy)->booking_type ?? optional($receipt->occupancy)->booking_type;
    $receipt_date = $receipt->payment_date ?: $receipt->created_at;
    // ประเภทธุรกิจ (ตั้งค่าบิล): ไม่ได้จด VAT -> ออกเป็นใบเสร็จรับเงิน ไม่มีภาษีมูลค่าเพิ่ม
    $is_vat = isset($setting_bill) ? $setting_bill->isVatRegistered() : true;
    $seller_branch = isset($setting_bill) ? $setting_bill->branchLabel() : '';
@endphp
    @if(!empty($is_pdf))
        @include('partials.report-pdf-filename', ['fileTitle' => 'ใบกำกับภาษี '.$receipt->receipt_number])
    @endif
    <!-- Header -->
    <h3 align="center">{{ @App\Models\Branch::find(session('branch_id'))->name }}</h3>
    <div class="d-flex justify-content-between mb-3">
        <div>
            <strong>{{ $branch->name }}</strong><br>
            ที่อยู่ {{ $branch->address.' '.$branch->fullThaiAddress() }}<br>
            {{-- เลขผู้เสียภาษีของผู้ขาย: ตั้งค่าบิล ถอยไปข้อมูลสาขา --}}
            เลขประจำตัวผู้เสียภาษี {{ (isset($setting_bill) && trim((string) $setting_bill->tax_no) !== '') ? $setting_bill->tax_no : $branch->id_card_number }}{{ $seller_branch !== '' ? ' ('.$seller_branch.')' : '' }}
        </div>
        <div class="text-end">
            <strong>{{ $is_vat ? 'ใบเสร็จรับเงิน/ใบกำกับภาษี' : 'ใบเสร็จรับเงิน' }}</strong><br>
            ต้นฉบับ (Original)<br>
            เลขที่ {{ $receipt->receipt_number }}<br>
            วันที่ {{ $receipt_date ? date('d/m/Y', strtotime($receipt_date)) : '' }}<br>
            อ้างอิงใบแจ้งหนี้ {{ $invoice->invoice_number }}<br>
            ห้อง {{ optional($receipt->room ?: $invoice->room)->name }}
        </div>
    </div>

    <!-- Customer -->
    <div class="mb-3">
        <strong>ลูกค้า (Customer)</strong><br>
        {{ $renter ? $renter->fullName() : '' }}<br>
        ที่อยู่ {{ $renter ? $renter->address.' '.$renter->fullThaiAddress() : '' }}<br>
        เลขประจำตัวผู้เสียภาษี {{ optional($renter)->id_card_number }}<br>
        โทร {{ optional($renter)->phone }}
    </div>

    <!-- Table -->
<table class="table table-bordered text-center align-middle">
    <thead class="table-light">
        <tr>
            <th>#</th>
            <th class="text-start">รายการ</th>
            <th>จำนวน</th>
            <th>ราคา</th>
            <th>จำนวนเงิน</th>
            <th>ภาษี</th>
            <th>รวมเงิน</th>
        </tr>
    </thead>
    <tbody>
        @php
            $num = 1;
            $vat_exempt_amount = 0;
            $taxable_amount = 0;
            $vat_amount = 0;
        @endphp
        @foreach ($receipt->payment_list as $payment_list)
        @php
            $price = $payment_list->price;
            if ($payment_list->discount == 1) {
                $price = 0-$payment_list->price;
            }
            if (!$is_vat) {
                $vat_exempt_amount += $price;   // ไม่ได้จด VAT: ทุกรายการไม่มีภาษี
            } elseif ($booking_type == 2) {
                if ($payment_list->is_rent_row || $payment_list->discount == 1 ){
                    $vat_exempt_amount += $price;
                }else{
                    $taxable_amount += $payment_list->before_vat;
                    $vat_amount += $payment_list->vat;
                }
            }else{
                $taxable_amount += $payment_list->before_vat;
                $vat_amount += $payment_list->vat;
            }
        @endphp
            <tr>
                <td>{{ $num++ }}</td>
                <td class="text-start">{{ $payment_list->title }}</td>
                <td>1</td>
                <td>{{ number_format($price, 2) }}</td>
                @if (!$is_vat)
                    <td>{{ number_format($price, 2) }}</td>
                    <td>-</td>
                @elseif ($booking_type == 2)
                    @if ($payment_list->is_rent_row || $payment_list->discount == 1)
                        <td>{{ number_format($price, 2) }}</td>
                        <td>-</td>
                    @else
                        <td>{{ number_format($payment_list->before_vat, 2) }}</td>
                        <td>{{ number_format($payment_list->vat, 2) }}</td>
                    @endif
                @else
                    <td>{{ number_format($payment_list->before_vat, 2) }}</td>
                    <td>{{ number_format($payment_list->vat, 2) }}</td>
                @endif
                <td>{{ number_format($price, 2) }}</td>
            </tr>
        @endforeach
        @if (!$is_vat)
        {{-- ไม่ได้จด VAT: สรุปแค่ยอดรวม --}}
        <tr>
            <td colspan="3" class="text-center">
                **{{ bahtText($vat_exempt_amount) }}**
            </td>
            <td colspan="3">ยอดเงินรวมทั้งสิ้น</td>
            <td class="text-end">{{ number_format($vat_exempt_amount, 2) }}</td>
        </tr>
        @else
        <tr>
            <td colspan="3" rowspan="4" class="text-center" style="vertical-align: bottom;">
                **{{ bahtText($vat_exempt_amount+$taxable_amount+$vat_amount) }}**
            </td>
            <td colspan="3">มูลค่าสินค้าและบริการที่ยกเว้นภาษี</td>
            <td class="text-end">{{ number_format($vat_exempt_amount, 2) }}</td>
        </tr>
        <tr>
            <td colspan="3">มูลค่าสินค้าและบริการรวมภาษี</td>
            <td class="text-end">{{ number_format($taxable_amount, 2) }}</td>
        </tr>
        <tr>
            <td colspan="3">ภาษีมูลค่าเพิ่ม</td>
            <td class="text-end">{{ number_format($vat_amount, 2) }}</td>
        </tr>
        <tr>
            <td colspan="3">ยอดเงินรวมทั้งสิ้น</td>
            <td class="text-end">{{ number_format($vat_exempt_amount+$taxable_amount+$vat_amount, 2) }}</td>
        </tr>
        @endif

    </tbody>
</table>

<div class="mt-3" style="font-size: 13px;">
    <strong>หมายเหตุ :</strong> {{ $invoice->remark }}
</div>
    <!-- Footer -->
    <div class="row mt-4">
        <div class="col-6">
            ผู้รับเงิน ....................................................
        </div>
        <div class="col-6 text-end">
            ลายเซ็นผู้รับมอบอำนาจ ..................................
        </div>
    </div>
@endif

</div>
                                            

    <script src="assets/vendor/libs/jquery/jquery.js"></script>
    <script src="assets/vendor/js/bootstrap.js"></script>
    <script>
        // function bahtText($number)
        // {
        //     $number = str_replace(",", "", $number);
        //     $number = number_format($number, 2, ".", "");

        //     $txtnum1 = ["", "หนึ่ง", "สอง", "สาม", "สี่", "ห้า", "หก", "เจ็ด", "แปด", "เก้า"];
        //     $txtnum2 = ["", "สิบ", "ร้อย", "พัน", "หมื่น", "แสน", "ล้าน"];

        //     $number = explode(".", $number);
        //     $integer = $number[0];
        //     $decimal = $number[1];

        //     $baht = "";
        //     $len = strlen($integer);

        //     for ($i = 0; $i < $len; $i++) {
        //         $n = substr($integer, $i, 1);
        //         if ($n != 0) {
        //             if ($i == ($len - 1) && $n == 1 && $len > 1) {
        //                 $baht .= "เอ็ด";
        //             } elseif ($i == ($len - 2) && $n == 2) {
        //                 $baht .= "ยี่";
        //             } elseif ($i == ($len - 2) && $n == 1) {
        //                 $baht .= "";
        //             } else {
        //                 $baht .= $txtnum1[$n];
        //             }
        //             $baht .= $txtnum2[$len - $i - 1];
        //         }
        //     }

        //     $baht .= "บาท";

        //     if ($decimal == "00") {
        //         $baht .= "ถ้วน";
        //     } else {
        //         $satang = "";
        //         for ($i = 0; $i < 2; $i++) {
        //             $n = substr($decimal, $i, 1);
        //             if ($n != 0) {
        //                 if ($i == 1 && $n == 1) {
        //                     $satang .= "เอ็ด";
        //                 } elseif ($i == 0 && $n == 2) {
        //                     $satang .= "ยี่";
        //                 } elseif ($i == 0 && $n == 1) {
        //                     $satang .= "";
        //                 } else {
        //                     $satang .= $txtnum1[$n];
        //                 }
        //                 $satang .= $txtnum2[2 - $i - 1];
        //             }
        //         }
        //         $baht .= $satang . "สตางค์";
        //     }

        //     return $baht;
        // }
    </script>