{{-- ส่วนบนของหน้าต่างบิลค่าเช่า: หัว (ห้อง / เดือน / เลขบิล) + ใบแจ้งหนี้ + ปุ่มพิมพ์ + ใบเสร็จทุกใบของบิล
     ใช้ร่วม: เมนูบิลค่าเช่า (bill/payment.blade.php) และรายละเอียดใบเสร็จค่าเช่าในหน้ารายรับ-รายจ่าย (income-expenses/view-expenses.blade.php)
     ชื่อฟังก์ชัน JS ของปุ่มเปลี่ยนได้ (แต่ละหน้ามีฟังก์ชันของตัวเอง): jsPrintInvoice / jsPrintReceipt / jsCancelReceipt(receipt_id, invoice_id) / jsCancelInvoice --}}
@php
    $jsPrintInvoice = $jsPrintInvoice ?? 'printPdf';
    $jsPrintReceipt = $jsPrintReceipt ?? 'printPdfReceipt';
    $jsCancelReceipt = $jsCancelReceipt ?? 'changeDeleteReceipt';
    $jsCancelInvoice = $jsCancelInvoice ?? 'changeStatusBill';
@endphp
<div class="modal-header rounded-0">
    <span class="modal-title">
        <span class="h5" style="color: rgb(232, 255, 226);">ห้อง {{ $invoice->room_for_rent->room->name }}</span>
        <span class="ms-2">
            {{-- {{ date('m/Y', strtotime($invoice->month.' '.$invoice->year)) }} --}}
            @php
            $monthNames = [
                            '1' => 'มกราคม', '2' => 'กุมภาพันธ์', '3' => 'มีนาคม', '4' => 'เมษายน',
                            '5' => 'พฤษภาคม', '6' => 'มิถุนายน', '7' => 'กรกฎาคม', '8' => 'สิงหาคม',
                            '9' => 'กันยายน', '10' => 'ตุลาคม', '11' => 'พฤศจิกายน', '12' => 'ธันวาคม'
                        ];
                        echo $monthNames[$invoice->month].' '.$invoice->year;
            @endphp

        </span>
        <span class="ms-2" style="border: 1px solid #69c2c1;padding: 7px 12px;border-radius: 5px;font-size: smaller;">{{ $invoice->invoice_number }}</span>
    </span>
    {{-- สถานะบิลย้ายไปแสดงในกล่องหัวบิล (invoice-detail-items showStatus) --}}
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>

    <div class="modal-body pb-1">
        {{-- รวมแท็บ "รายละเอียด" + "ชำระเงิน" เป็นหน้าเดียว: ใบแจ้งหนี้ → ใบเสร็จ → ฟอร์มชำระเงิน (แสดงเมื่อยังมียอดค้าง) --}}
        <div class="tab-content" style="box-shadow: unset;padding:0px">
            <div class="tab-pane fade active show" id="navs-pills-top-edit" role="tabpanel">
            @include('bill.partials.invoice-detail-items', ['invoice' => $invoice, 'tableId' => 'discount-table', 'withInputs' => true, 'showStatus' => true])
            
            <div class="modal-footer d-flex justify-content-between rounded-0 mt-4">
                <div>
                    <button type="button" class="btn btn-primary waves-effect" onclick="{{ $jsPrintInvoice }}({{ $invoice->id }})">
                        <span class="ti-md ti ti-printer me-2"></span>พิมพ์ใบแจ้งหนี้
                    </button>
                </div>
                    @if ($invoice->ref_status_id == 7 & count($invoice->receipt) == 0)
                        <button class="btn btn-danger" onclick="{{ $jsCancelInvoice }}({{ $invoice->id }},3,'ยกเลิกใบแจ้งหนี้')">
                            <span>
                                <i class="ti-md ti ti-x"></i>
                                ยกเลิกใบแจ้งหนี้
                            </span>
                        </button>
                    @endif
            </div>
            {{-- ใบเสร็จรับเงินของบิลนี้ — แยกลงมาใต้ปุ่มพิมพ์ (เดิมอยู่ใน modal-footer แบบ flex → ใบเสร็จไปอยู่ข้างปุ่ม) --}}
            <div class="mt-3">
                    @foreach ($invoice->receipt as $key => $item_receipt)
                    <x-receipt-card :receipt="$item_receipt" title="ใบเสร็จรับเงิน" :open="false">
                            @include('partials.receipt-detail', ['receipt' => $item_receipt, 'room' => optional($invoice->room_for_rent)->room])
                            {{-- พิมพ์ + ยกเลิกใบเสร็จ อยู่แถวเดียวกัน --}}
                            <div class="d-flex flex-wrap align-items-center gap-2 mt-3">
                                <button type="button" class="btn btn-label-primary waves-effect" onclick="{{ $jsPrintReceipt }}({{$item_receipt->id}})"><span
                                        class="ti-sm ti ti-printer me-2"></span>พิมพ์ใบเสร็จรับเงิน</button>
                            {{-- @if ($invoice->ref_status_id != 5) --}}
                                @unless (\App\Support\Perm::deniedReceipt($item_receipt, 'cancel')) {{-- สิทธิ์ยกเลิกการชำระเงินตามประเภทใบเสร็จ --}}
                                <button type="button" class="btn btn-danger ms-auto" onclick="{{ $jsCancelReceipt }}({{ $item_receipt->id }},{{$invoice->id}})">
                                    <span>
                                        <i class="ti-md ti ti-x"></i>
                                        ยกเลิกใบเสร็จ
                                    </span>
                                </button>
                                @endunless
                            {{-- @endif --}}
                            </div>
                    </x-receipt-card>
                    @endforeach
                    {{-- ใบเสร็จที่ยกเลิกแล้วของบิลนี้ (การ์ดสีแดง พับไว้) — ดูย้อนหลังได้ ไม่มีปุ่มยกเลิก และไม่นับในยอดที่ชำระ --}}
                    @foreach ($invoice->cancel_receipt->sortByDesc('id') as $item_receipt)
                    <x-receipt-card :receipt="$item_receipt" title="ใบเสร็จรับเงิน (ยกเลิกแล้ว)" :open="false" color="danger" note="ยกเลิกแล้ว" class="receipt-card-cancelled">
                            @include('partials.receipt-detail', ['receipt' => $item_receipt, 'room' => optional($invoice->room_for_rent)->room])
                    </x-receipt-card>
                    @endforeach
                </div>
                </div>
            </div>
          </div>
