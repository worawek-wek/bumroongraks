<!DOCTYPE html>
<html lang="{{ $lang == 'en' ? 'en' : 'th' }}">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    {{-- ฟอนต์/ขนาดหน้า เหมือน "พิมพ์ตัวอย่าง" ในหน้าตั้งค่า (setting.partials.contract-editor-script) ให้ออกมาหน้าตาเดียวกัน --}}
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:ital,wght@0,400;0,700;1,400;1,700&display=swap" rel="stylesheet">
    <style>
        @page { size: A4; margin: 20mm; }
        body { font-family: 'Sarabun', sans-serif; font-size: 12pt; line-height: 1.6; margin: 0; color: #000; }
        p { margin: 0 0 10px; }
        table { border-collapse: collapse; }
        table td, table th { padding: 4px 6px; }
        img { max-width: 100%; }
        .empty { font-family: 'Sarabun', sans-serif; text-align: center; padding: 80px 20px; color: #555; }
        @media screen {
            html { background: #eceef1; }
            body { width: 170mm; margin: 20px auto; padding: 20mm; background: #fff; box-shadow: 0 2px 8px rgba(0,0,0,.15); }
        }
    </style>
</head>
<body>
    @if ($content)
        {!! preg_replace('/<!--\s*pagebreak\s*-->/', '<div style="page-break-after: always;"></div>', $content) !!}
        <script>
            // รอฟอนต์ Sarabun โหลดก่อนสั่งพิมพ์ (ไม่งั้นตัวอักษรไทยเพี้ยน)
            window.addEventListener('load', function () {
                const doPrint = () => window.print();
                if (document.fonts && document.fonts.ready) {
                    document.fonts.ready.then(() => setTimeout(doPrint, 300));
                } else {
                    setTimeout(doPrint, 800);
                }
            });
        </script>
    @else
        <div class="empty">
            <h3>ยังไม่ได้ตั้งค่าแม่แบบสัญญาเช่า{{ $lang == 'en' ? 'ภาษาอังกฤษ' : 'ภาษาไทย' }}ของสาขานี้</h3>
            <p>ตั้งค่าได้ที่เมนู ตั้งค่า &gt; สัญญาเช่า</p>
        </div>
    @endif
</body>
</html>
