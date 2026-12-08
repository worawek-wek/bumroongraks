{{-- ชื่อไฟล์ตอน "บันทึกเป็น PDF" ของหน้าที่พิมพ์ผ่าน iframe — ส่ง $fileTitle ('/' และอักขระต้องห้ามแทนด้วย '-') --}}
@php
    $__pdfFileName = trim(preg_replace('/\s+/', ' ', str_replace(['\\', '/', ':', '*', '?', '"', '<', '>', '|'], '-', (string) $fileTitle)));
@endphp
<title>{{ $__pdfFileName }}</title>
<script>
    // พิมพ์จาก iframe → Chrome ตั้งชื่อไฟล์ PDF จาก title ของหน้าหลัก: ยืม title ชั่วคราว แล้วคืนหลังพิมพ์
    (function () {
        try {
            var p = window.parent;
            if (!p || p === window) return;
            var old = p.document.title;
            p.document.title = @json($__pdfFileName);
            window.addEventListener('afterprint', function () { p.document.title = old; });
        } catch (e) {}
    })();
</script>
