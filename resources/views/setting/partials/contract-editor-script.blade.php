{{--
    Editor แม่แบบสัญญาเช่า (TinyMCE 6 — ไฟล์อยู่ใน public/assets/vendor/libs/tinymce)
    ใช้ร่วม: setting-rentalContract (field=detail) และ setting-rentalContract-en (field=detail_en)
    ต้องมี: <textarea id="full-editor">, <input type="hidden" id="{{ $field }}">, <form id="form_submit">, ปุ่ม .addCondition
--}}
<script src="{{ asset('assets/vendor/libs/tinymce/tinymce.min.js') }}"></script>
<script>
    // แม่แบบเดิมบันทึกจาก Quill → แปลงคลาส ql-* เป็น inline style เพื่อให้ TinyMCE/หน้าพิมพ์แสดงเหมือนเดิม
    function convertQuillHtml(html) {
        if (!html || html.indexOf('ql-') === -1) return html;
        const wrap = document.createElement('div');
        wrap.innerHTML = html;
        const sizes = { small: '0.75em', large: '1.5em', huge: '2.5em' };
        const fonts = { serif: 'Georgia, "Times New Roman", serif', monospace: 'Monaco, "Courier New", monospace' };
        wrap.querySelectorAll('[class*="ql-"]').forEach(el => {
            Array.from(el.classList).forEach(cls => {
                let m;
                if ((m = cls.match(/^ql-align-(\w+)$/))) el.style.textAlign = m[1];
                else if ((m = cls.match(/^ql-indent-(\d+)$/))) el.style.paddingLeft = (parseInt(m[1], 10) * 3) + 'em';
                else if ((m = cls.match(/^ql-size-(\w+)$/)) && sizes[m[1]]) el.style.fontSize = sizes[m[1]];
                else if ((m = cls.match(/^ql-font-(\w+)$/)) && fonts[m[1]]) el.style.fontFamily = fonts[m[1]];
                else if (cls === 'ql-direction-rtl') el.setAttribute('dir', 'rtl');
                if (cls.indexOf('ql-') === 0) el.classList.remove(cls);
            });
            if (!el.classList.length) el.removeAttribute('class');
        });
        return wrap.innerHTML;
    }

    const contractField = @json($field);
    const contractFontCss = 'https://fonts.googleapis.com/css2?family=Sarabun:ital,wght@0,400;0,700;1,400;1,700&display=swap';
    const editorTextarea = document.getElementById('full-editor');
    editorTextarea.value = convertQuillHtml(editorTextarea.value);

    tinymce.init({
        selector: '#full-editor',
        base_url: @json(asset('assets/vendor/libs/tinymce')),
        suffix: '.min',
        language: 'th_TH',
        language_url: @json(asset('assets/vendor/libs/tinymce/langs/th_TH.js')),
        height: 850,
        promotion: false,
        branding: false,
        browser_spellcheck: true,
        plugins: 'advlist autolink lists link image charmap preview searchreplace visualblocks code fullscreen table pagebreak nonbreaking wordcount',
        menubar: 'file edit view insert format table tools',
        toolbar: 'undo redo | blocks fontfamily fontsize lineheight | bold italic underline strikethrough | forecolor backcolor | ' +
                 'alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | table pagebreak | removeformat code fullscreen',
        toolbar_mode: 'wrap',
        font_family_formats: 'Sarabun=Sarabun,sans-serif; TH Sarabun New="TH Sarabun New",Sarabun,sans-serif; Tahoma=tahoma,sans-serif; ' +
                             'Arial=arial,helvetica,sans-serif; Times New Roman="times new roman",times,serif',
        font_size_formats: '8pt 9pt 10pt 11pt 12pt 14pt 16pt 18pt 20pt 24pt 28pt 36pt',
        line_height_formats: '1 1.15 1.5 1.6 2 2.5 3',
        pagebreak_split_block: true,
        table_default_styles: { 'border-collapse': 'collapse', width: '100%' },
        // ส่งเป็น array — ถ้าเป็นข้อความ TinyMCE จะตัด URL ตรงเครื่องหมาย , (wght@0,400;...) แล้วโหลดไฟล์มั่วจนได้ 404
        content_css: [contractFontCss],
        // จำลองกระดาษ A4 ให้หน้าตาใกล้กับตอนพิมพ์
        content_style: `
            html { background: #eceef1; }
            body { font-family: Sarabun, sans-serif; font-size: 12pt; line-height: 1.6;
                   background: #fff; max-width: 210mm; min-height: 297mm; box-sizing: border-box;
                   margin: 16px auto; padding: 20mm; box-shadow: 0 1px 6px rgba(0,0,0,.15); }
            p { margin: 0 0 10px; }
            table td, table th { padding: 4px 6px; }
            .mce-pagebreak { border-top: 2px dashed #9aa0a6; }
        `,
        setup: function (editor) {
            const sync = () => { document.getElementById(contractField).value = editor.getContent(); };
            editor.on('init change input undo redo SetContent', sync);
        }
    });

    document.querySelectorAll('.addCondition').forEach(button => {
        button.addEventListener('click', function () {
            const editor = tinymce.get('full-editor');
            if (!editor) return;
            editor.focus();
            editor.insertContent(this.getAttribute('data-text'));
        });
    });

    function generatePlaceholdersFromButtons() {
        const placeholders = {};
        document.querySelectorAll('.addCondition').forEach(button => {
            const key = button.getAttribute('data-text');
            placeholders[key] = getPlaceholderValue(key);
        });
        return placeholders;
    }
    function getPlaceholderValue(key) {
        const now = new Date();
        const options = { year: 'numeric', month: '2-digit', day: '2-digit' };

        switch (key) {
            case '{ชื่อหอพัก}': return 'หอพัก  Orange';
            case '{ที่อยู่หอพัก}': return '32/1 ถ. จรัญสนิทวงศ์ แขวงบางอ้อ บางพลัด กรุงเทพมหานคร 10700';
            case '{วันที่ปัจจุบัน}': return now.toLocaleDateString('th-TH', options);
            case '{เดือน/ปีปัจจุบัน}': return now.toLocaleDateString('th-TH', { year: 'numeric', month: 'long' });
            case '{ชื่อผู้เช่า}': return 'นายพิพัฒน์';
            case '{หมายเลขบัตรประชาชนผู้เช่า}': return '0000000000';
            case '{เบอร์โทรผู้เช่า}': return '02-424-555-9';
            case '{หมายเลขห้องพัก}': return 'ชั้น 3';
            case '{หมายเลขชั้นของห้องพัก}': return '3';
            case '{ระยะเวลาสัญญา}': return '12 เดือน';
            case '{วันที่เริ่มต้นสัญญา}': return '1 มกราคม 2568';
            case '{วันที่สิ้นสุดสัญญา}': return '31 ธันวาคม 2568';
            case '{เงินประกันห้อง}': return '5,000';
            case '{ค่าเช่าห้อง}': return '7,500';
            case '{ค่าเช่าเฟอร์นิเจอร์}': return '1,000';
            case '{ค่าเช่าห้องไม่รวมค่าเฟอร์นิเจอร์}': return '6,500';
            case '{วันที่สิ้นสุดการชำระเงิน}': return '5';
            case '{เลขมิเตอร์ไฟฟ้าเข้าพัก}': return '0000';
            case '{เลขมิเตอร์น้ำเข้าพัก}': return '0000';
            case '{ลายเซนต์ผู้เช่า}': return '(พิพัฒน์)';
            default: return key;
        }
    }
    function replacePlaceholders(content, map) {
        for (const key in map) {
            const regex = new RegExp(key.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'), 'g');
            content = content.replace(regex, map[key]);
        }
        return content;
    }
    function print_show() {
        const editor = tinymce.get('full-editor');
        let content = editor ? editor.getContent() : document.getElementById(contractField).value;
        content = replacePlaceholders(content, generatePlaceholdersFromButtons())
            .replace(/<!--\s*pagebreak\s*-->/g, '<div style="page-break-after: always;"></div>');
        const printWindow = window.open('', '', 'width=900,height=700');

        printWindow.document.open();
        printWindow.document.write(`
            <html>
                <head>
                    <title>พิมพ์ตัวอย่าง</title>
                    <link href="${contractFontCss}" rel="stylesheet">
                    <style>
                        @page { size: A4; margin: 20mm; }
                        body { font-family: 'Sarabun', sans-serif; font-size: 12pt; line-height: 1.6; margin: 0; }
                        p { margin: 0 0 10px; }
                        table { border-collapse: collapse; }
                        table td, table th { padding: 4px 6px; }
                        img { max-width: 100%; }
                    </style>
                </head>
                <body>${content}</body>
            </html>
        `);
        printWindow.document.close();
        // รอฟอนต์ Sarabun โหลดก่อนสั่งพิมพ์ (ไม่งั้นตัวอักษรไทยเพี้ยน)
        const doPrint = () => { printWindow.focus(); printWindow.print(); printWindow.close(); };
        if (printWindow.document.fonts && printWindow.document.fonts.ready) {
            printWindow.document.fonts.ready.then(() => setTimeout(doPrint, 300));
        } else {
            setTimeout(doPrint, 800);
        }
    }
    function check_add() {
        const editor = tinymce.get('full-editor');
        if (editor) document.getElementById(contractField).value = editor.getContent();
        var formData = new FormData($("#form_submit")[0]);
        Swal.fire({
            title: 'ยืนยันการดำเนินการ?',
            text: 'คุณต้องการบันทึกแม่แบบสัญญาเช่าหรือไม่?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'ตกลง',
            cancelButtonText: 'ยกเลิก',
            showDenyButton: false,
            didOpen: () => {
                Swal.getConfirmButton().focus();
            }
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'setting/rental-contract',
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    dataType: 'json',
                    success: function(response) {
                        location.href = @json($redirect);
                    },
                    error: function(error) {
                        Swal.fire('เกิดข้อผิดพลาด', '', 'error');
                        console.error('เกิดข้อผิดพลาด:', error);
                    }
                });
            }
        });
    }
</script>
