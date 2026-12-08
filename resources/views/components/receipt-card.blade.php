{{-- การ์ดใบเสร็จแบบเปิด-ปิดได้ ใช้ครอบทุกจุดที่แสดงใบเสร็จ

     ตัวอย่าง
     <x-receipt-card :receipt="$item_receipt" title="ใบเสร็จค่าเช่าห้อง">
         ...เนื้อหาใบเสร็จเดิม...
     </x-receipt-card>
--}}
@props([
    'receipt' => null,          // App\Models\Receipt
    'title' => 'ใบเสร็จรับเงิน', // หัวข้อการ์ด
    'number' => null,           // เลขที่ใบเสร็จ (ไม่ส่ง = ใช้ของ $receipt)
    'amount' => null,           // ยอดเงิน (ไม่ส่ง = ใช้ total_amount ของ $receipt)
    'open' => true,             // เปิดอยู่ตอนโหลดหน้า
    'color' => 'success',       // success = ใบเสร็จปกติ, danger = ใบเสร็จที่ยกเลิกแล้ว, warning = บิลที่ยังไม่ชำระ
    'note' => null,             // ข้อความเสริมด้านขวาของหัวการ์ด
    'overdue' => false,         // true = แสดง badge "ค้างชำระ" (partials.overdue-badge) แทน note
    'flush' => false,           // true = ไม่มีกรอบ/พื้นหลังของตัวเอง (ใช้เมื่อวางอยู่ในกล่องที่มีกรอบอยู่แล้ว)
])
@php
    $rc_number = $number ?? optional($receipt)->receipt_number;
    $rc_amount = $amount ?? (($receipt && $receipt->payment_list) ? $receipt->total_amount : null);
    $rc_body_id = 'receipt-card-'.\Illuminate\Support\Str::random(10);
    $rc_is_danger = $color === 'danger';
    $rc_channel = [
        1 => 'เงินสด', 2 => 'โอนเงิน', 3 => 'บัตรเครดิต',
        4 => 'Agoda', 5 => 'Expedia', 6 => 'Airbnb', 7 => 'หักจากเงินประกัน',
    ];
    $rc_channel_text = $receipt ? ($rc_channel[$receipt->payment_channel] ?? null) : null;
    // วันที่รับชำระเงิน — แสดงย่อเป็น "วันที่" บนหัวการ์ด (ดูได้โดยไม่ต้องกางการ์ด)
    $rc_date_text = ($receipt && $receipt->created_at) ? date('d/m/Y', strtotime($receipt->created_at)) : null;
@endphp
<div {{ $attributes->merge(['class' => 'receipt-card '.($rc_is_danger ? 'receipt-card-danger' : ($color === 'warning' ? 'receipt-card-warning' : 'receipt-card-success')).($flush ? ' receipt-card-flush' : '')]) }}>
    <button type="button"
            class="receipt-card-toggle {{ $open ? '' : 'collapsed' }}"
            data-bs-toggle="collapse"
            data-bs-target="#{{ $rc_body_id }}"
            aria-expanded="{{ $open ? 'true' : 'false' }}"
            aria-controls="{{ $rc_body_id }}">
        <span class="receipt-card-heading">
            <i class="ti ti-receipt receipt-card-icon"></i>
            <span>
                {{ $title }}
                @if ($rc_number)
                    <span class="receipt-card-number">{{ $rc_number }}</span>
                @endif
            </span>
        </span>
        <span class="receipt-card-meta">
            @if ($rc_date_text)
                <span class="receipt-card-note">วันที่ {{ $rc_date_text }}</span>
            @endif
            @if ($overdue)
                @include('partials.overdue-badge')
            @elseif ($note)
                <span class="receipt-card-note">{{ $note }}</span>
            @elseif ($rc_channel_text)
                <span class="receipt-card-note">ช่องทาง {{ $rc_channel_text }}</span>
            @endif
            @if (!is_null($rc_amount))
                <span class="receipt-card-amount">ยอดรวม {{ number_format($rc_amount) }} บาท</span>
            @endif
            <i class="ti ti-chevron-down receipt-card-caret"></i>
        </span>
    </button>
    <div id="{{ $rc_body_id }}" class="collapse {{ $open ? 'show' : '' }}">
        <div class="receipt-card-body">
            {{ $slot }}
        </div>
    </div>
</div>

@once
<style>
    .receipt-card {
        border: 1px solid #59d57a;
        border-radius: 6px;
        overflow: hidden;
        margin-bottom: 16px;
        background-color: #fff;
    }
    .receipt-card-danger {
        border-color: #ffb1b1;
    }
    /* วางอยู่ในกล่องที่มีกรอบอยู่แล้ว — ใช้แค่แถบหัวข้อ ไม่ต้องมีกรอบซ้อน */
    .receipt-card-flush {
        border: 0;
        border-radius: 4px;
        margin-bottom: 0;
        background-color: transparent;
    }
    .receipt-card-flush .receipt-card-toggle {
        border-radius: 4px;
    }
    .receipt-card-flush .receipt-card-body {
        padding: 20px 0 0;
        border-top: 0;
    }
    .receipt-card-toggle {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        width: 100%;
        border: 0;
        padding: 12px 16px;
        background-color: #eefaf1;
        color: #000;
        font-weight: 600;
        font-size: 15px;
        text-align: left;
        cursor: pointer;
    }
    .receipt-card-danger .receipt-card-toggle {
        background-color: #fff3f3;
    }
    .receipt-card-heading {
        display: flex;
        align-items: center;
        gap: 8px;
        min-width: 0;
    }
    .receipt-card-icon {
        font-size: 20px;
        color: #28c76f;
        flex-shrink: 0;
    }
    .receipt-card-danger .receipt-card-icon {
        color: #ff4c51;
    }
    .receipt-card-number {
        color: #28c76f;
        font-weight: 600;
        margin-left: 6px;
        word-break: break-all;
    }
    .receipt-card-danger .receipt-card-number {
        color: #ff4c51;
    }
    .receipt-card-meta {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        justify-content: flex-end;
        gap: 4px 12px;
        flex-shrink: 0;
        white-space: nowrap;
    }
    .receipt-card-note {
        font-weight: 400;
        font-size: 13px;
        color: #6f6b7d;
    }
    .receipt-card-amount {
        color: #28c76f;
        font-weight: 700;
    }
    .receipt-card-danger .receipt-card-amount {
        color: #ff4c51;
    }
    /* warning = บิลที่ยังไม่ชำระ (ฟอร์มชำระเงินในแท็บสัญญาเช่า) */
    .receipt-card-warning { border-color: #ffd49a; }
    .receipt-card-warning .receipt-card-toggle { background-color: #fff6e5; }
    .receipt-card-warning .receipt-card-icon,
    .receipt-card-warning .receipt-card-number,
    .receipt-card-warning .receipt-card-amount { color: #ff9f43; }
    .receipt-card-caret {
        font-size: 18px;
        color: #6f6b7d;
        transition: transform 0.2s ease;
    }
    .receipt-card-toggle.collapsed .receipt-card-caret {
        transform: rotate(-90deg);
    }
    .receipt-card-body {
        padding: 20px 16px 16px;
        border-top: 1px solid #e7e7e7;
    }
    @media (max-width: 575px) {
        .receipt-card-toggle {
            flex-direction: column;
            align-items: flex-start;
        }
    }
</style>
@endonce
