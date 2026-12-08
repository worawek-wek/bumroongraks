{{-- ไอคอนซองบิล (หน้าบิลค่าเช่าแบบ Box)
     ใช้: @include('partials.bill-envelope-icon', ['open' => $row->ref_status_id == 5, 'size' => 84])
     open = true → ซองเปิดมีจดหมาย (ชำระแล้ว), false → ซองปิด (ยังไม่ชำระ / ค้างชำระ)
     paper = true → แผ่นกระดาษ (บิลไม่สมบูรณ์) --}}
@php $envSize = $size ?? 84; @endphp
@if (!empty($paper))
    <svg viewBox="0 0 64 70" width="{{ $envSize }}" height="{{ round($envSize * 70 / 64) }}" aria-hidden="true">
        <rect x="10" y="2" width="44" height="66" rx="1.5" fill="#f4f8fa"/>
        <path d="M17 13 H47 M17 22 H47 M17 31 H47 M17 40 H47 M17 49 H47 M17 58 H47" stroke="#d3d6d9" stroke-width="2"/>
    </svg>
@elseif (!empty($open))
    <svg viewBox="0 0 64 60" width="{{ $envSize }}" height="{{ round($envSize * 60 / 64) }}" aria-hidden="true">
        <path d="M4 26 L32 6 L60 26 V56 H4 Z" fill="#c9a227"/>
        <rect x="13" y="10" width="38" height="32" rx="1.5" fill="#f4f7fa"/>
        <path d="M19 18 H45 M19 24 H45 M19 30 H45" stroke="#cfd5dc" stroke-width="1.6"/>
        <path d="M4 26 L32 45 L60 26 V54 a2 2 0 0 1 -2 2 H6 a2 2 0 0 1 -2 -2 Z" fill="#ecc94b"/>
        <path d="M4 56 L32 38 L60 56 Z" fill="#f7d85c"/>
    </svg>
@else
    <svg viewBox="0 0 64 44" width="{{ $envSize }}" height="{{ round($envSize * 44 / 64) }}" aria-hidden="true">
        <rect x="2" y="2" width="60" height="40" rx="4" fill="#ecc94b"/>
        <path d="M4 41 L28 20 Q32 17 36 20 L60 41 Z" fill="#e6bf3c"/>
        <path d="M3 4 L29 25 Q32 27.5 35 25 L61 4 Z" fill="#fde47f"/>
    </svg>
@endif
