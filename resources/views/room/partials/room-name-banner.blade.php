{{-- ชื่อห้องแบบเรียบง่าย ต่อท้ายข้อความในหัวการ์ด (ribbon) หน้าจอง/เข้าพักห้องนั้น ๆ
     ต้องส่ง $room (App\Models\Room) ; ไม่มีห้อง (จองหลายห้อง) → ไม่แสดง --}}
@if (isset($room) && $room instanceof \App\Models\Room)
    <span class="badge bg-white text-dark ms-2 px-3 py-2 align-middle" style="font-size: 1.25rem;">ห้อง {{ $room->name }}</span>
@endif
