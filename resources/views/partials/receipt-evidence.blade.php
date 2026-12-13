{{-- Section "หลักฐานการชำระเงิน" — แสดงเฉพาะใบเสร็จที่ชำระด้วยการโอนเงิน (payment_channel = 2) บัตรเครดิต (3) Agoda (4) Expedia (5) หรือ Airbnb (6)

     ใช้: @include('partials.receipt-evidence', ['receipt' => $item_receipt])
--}}
@php
    $ev_receipt = $receipt ?? null;
@endphp
@if ($ev_receipt && in_array((int) $ev_receipt->payment_channel, [2, 3, 4, 5, 6])) {{-- 4-6 = Agoda / Expedia / Airbnb (บังคับแนบหลักฐาน) --}}
    @php
        $ev_is_transfer = (int) $ev_receipt->payment_channel == 2;
        $ev_channel_label = [3 => 'บัตรเครดิต', 4 => 'Agoda', 5 => 'Expedia', 6 => 'Airbnb'][(int) $ev_receipt->payment_channel] ?? 'บัตรเครดิต';
        $ev_bank = $ev_receipt->bank;
        // สลิปหลายรูป (evidence_files) ถอยไปรูปเดียว (evidence_of_money_transfer) — ดู Receipt::getEvidenceListAttribute
        $ev_all = $ev_receipt->evidence_list;
        $ev_slip = $ev_all[0] ?? null;
        // ใบเสร็จเก่าบางใบมีชื่อไฟล์ใน DB แต่ไม่มีไฟล์จริง (บั๊กเดิมที่ไม่ได้ย้ายไฟล์) — กันรูปแตก
        $ev_slips = array_values(array_filter($ev_all, fn ($s) => file_exists(public_path('upload/receipt/'.$s))));
        $ev_slip_exists = count($ev_slips) > 0;
    @endphp
    <div class="receipt-evidence mt-4">
        <div class="receipt-evidence-head">
            <i class="ti ti-cash-banknote me-1"></i>หลักฐานการชำระเงิน
        </div>
        <div class="receipt-evidence-body">
            <div class="receipt-evidence-info">
                @if ($ev_is_transfer)
                    <div class="receipt-evidence-row">
                        <span class="receipt-evidence-label">ธนาคารที่รับโอน</span>
                        <span>{{ $ev_bank ? $ev_bank->bank : '-' }}</span>
                    </div>
                    <div class="receipt-evidence-row">
                        <span class="receipt-evidence-label">เลขที่บัญชี</span>
                        <span>{{ $ev_bank ? $ev_bank->bank_account_number : '-' }}</span>
                    </div>
                    <div class="receipt-evidence-row">
                        <span class="receipt-evidence-label">ชื่อบัญชี</span>
                        <span>{{ $ev_bank ? $ev_bank->bank_account_name : '-' }}</span>
                    </div>
                @else
                    <div class="receipt-evidence-row">
                        <span class="receipt-evidence-label">ช่องทางการชำระ</span>
                        <span>{{ $ev_channel_label }}</span>
                    </div>
                @endif
                <div class="receipt-evidence-row">
                    <span class="receipt-evidence-label">{{ $ev_is_transfer ? 'วันที่โอน' : 'วันที่ชำระ' }}</span>
                    <span>{{ $ev_receipt->payment_date ? date('d/m/Y', strtotime($ev_receipt->payment_date)) : '-' }}</span>
                </div>
                @if ($ev_is_transfer && $ev_receipt->transfer_time)
                    {{-- บางฟอร์มไม่ได้เก็บเวลาโอน จึงแสดงเฉพาะใบที่มีข้อมูล --}}
                    <div class="receipt-evidence-row">
                        <span class="receipt-evidence-label">เวลาที่โอน</span>
                        <span>{{ date('H:i', strtotime($ev_receipt->transfer_time)).' น.' }}</span>
                    </div>
                @endif
            </div>
            <div class="receipt-evidence-slip">
                @if ($ev_slip_exists)
                    {{-- popup เป็น lightbox ของตัวเอง ไม่ใช้ modal ของ Bootstrap เพราะหน้าที่แสดงใบเสร็จส่วนใหญ่อยู่ใน modal อยู่แล้ว (modal ซ้อน modal จะจอดำ) --}}
                    <div class="receipt-evidence-thumbs {{ count($ev_slips) > 1 ? 'is-multi' : '' }}">
                    @foreach ($ev_slips as $ev_i => $ev_s)
                    <a href="{{ url('/upload/receipt/'.$ev_s) }}"
                       onclick="return openReceiptSlip(this.href, '{{ $ev_receipt->receipt_number }}{{ count($ev_slips) > 1 ? ' ('.($ev_i + 1).'/'.count($ev_slips).')' : '' }}')">
                        <img src="{{ url('/upload/receipt/'.$ev_s) }}" alt="สลิปการโอนเงิน {{ $ev_i + 1 }}">
                    </a>
                    @endforeach
                    </div>
                    <div class="receipt-evidence-hint">
                        <i class="ti ti-zoom-in"></i> คลิกที่รูปเพื่อดูขนาดเต็ม
                    </div>
                @else
                    <div class="receipt-evidence-empty">
                        <i class="ti ti-photo-off"></i>
                        <div>{{ $ev_slip ? 'ไม่พบไฟล์หลักฐานการชำระเงิน' : ($ev_is_transfer ? 'ไม่ได้แนบหลักฐานการโอน' : 'ไม่ได้แนบหลักฐาน '.$ev_channel_label) }}</div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    @once
    <style>
        .receipt-evidence {
            border: 1px solid #dbdade;
            border-radius: 6px;
            overflow: hidden;
        }
        .receipt-evidence-head {
            padding: 10px 14px;
            background-color: #f8f7fa;
            border-bottom: 1px solid #dbdade;
            font-weight: 600;
            color: #000;
        }
        .receipt-evidence-body {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            padding: 14px;
        }
        .receipt-evidence-info {
            flex: 1 1 260px;
            min-width: 0;
        }
        .receipt-evidence-row {
            display: flex;
            gap: 10px;
            padding: 4px 0;
        }
        .receipt-evidence-label {
            flex: 0 0 130px;
            color: #000;
            font-weight: 500;
        }
        .receipt-evidence-slip {
            flex: 0 0 180px;
            text-align: center;
        }
        .receipt-evidence-slip img {
            max-width: 100%;
            max-height: 220px;
            border: 1px solid #dbdade;
            border-radius: 6px;
            cursor: zoom-in;
        }
        .receipt-evidence-thumbs.is-multi { display: flex; flex-wrap: wrap; gap: 6px; justify-content: center; }
        .receipt-evidence-thumbs.is-multi img { width: 84px; height: 84px; object-fit: cover; }
        .receipt-evidence-slip:has(.is-multi) { flex-basis: 280px; }
        .receipt-evidence-hint {
            font-size: 12px;
            color: #a5a3ae;
            margin-top: 6px;
        }
        .receipt-evidence-empty {
            padding: 24px 10px;
            border: 1px dashed #dbdade;
            border-radius: 6px;
            color: #a5a3ae;
            font-size: 13px;
        }
        .receipt-evidence-empty i {
            font-size: 26px;
        }

    </style>
    {{-- ตัวดูสลิป (openReceiptSlip) — ย้ายไปเป็นตัวกลาง partials/slip-lightbox (include ใน inc_js ด้วย) --}}
    @include('partials.slip-lightbox')
    @endonce
@endif
