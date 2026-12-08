{{-- ไอคอนหมวดหมู่การแจ้ง (notificates.type — ดู App\Models\Notificate::TYPES)
     ใช้: @include('partials.notificate-icon', ['type' => $noti->type])
     ไอคอนใช้สีตามข้อความ (currentColor) ขนาดตาม font-size ของตัวที่ครอบ
     ม็อบ / คนเดินออกประตู ไม่มีใน FontAwesome free และ Tabler → วาดเป็น SVG เอง --}}
@switch((int) ($type ?? 0))
    @case(1)
        <i class="fa-solid fa-wrench"></i>
        @break
    @case(2)
        <svg viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-0.125em;" aria-hidden="true">
            <path d="M17 2 12 11"/>
            <rect x="6.5" y="11" width="11" height="3" rx="1"/>
            <path d="M8 14 6.5 21M11 14l-.5 7M13 14l.5 7M16 14l1.5 7"/>
        </svg>
        @break
    @case(3)
        {{-- กรอบประตู (วงเล็บ) ด้านซ้าย + ลูกศรทึบหัวใหญ่ชี้ออกไปทางขวา --}}
        <svg viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-0.125em;" aria-hidden="true">
            <path d="M8.5 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h3.5" stroke-width="2.6"/>
            <path d="M9 10h6V5.5L22 12l-7 6.5V14H9z" fill="currentColor" stroke-width="1.4"/>
        </svg>
        @break
    @case(4)
        {{-- ธีมกำหนด .ti { font-size } ตายตัว → ต้อง inherit ไม่งั้นไอคอนไม่ขยายตามตัวครอบ --}}
        {{-- ไอคอนฟอนต์ลายเส้นบาง → หนาขึ้นด้วย text-stroke (คุม stroke-width แบบ SVG ไม่ได้) --}}
        <i class="ti ti-urgent" style="font-size: inherit; -webkit-text-stroke: 0.6px currentColor;"></i>
        @break
    @default
        <i class="ti ti-bell" style="font-size: inherit;"></i>
@endswitch
