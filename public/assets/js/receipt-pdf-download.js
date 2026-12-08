// ดาวน์โหลดใบเสร็จเป็นไฟล์ PDF ให้ "เหมือนเป๊ะ" กับหน้าที่สั่งพิมพ์
//
// เดิมไฟล์ดาวน์โหลดสร้างฝั่ง server ด้วย mPDF ซึ่งเป็นคนละ engine กับเบราว์เซอร์
// (ฟอนต์ไทย / ระยะบรรทัด / CSS ที่รองรับต่างกัน) หน้าตาจึงไม่มีทางตรงกับหน้าพิมพ์
// ตอนนี้ให้เบราว์เซอร์เรนเดอร์ HTML ชุดเดียวกับที่พิมพ์ (pdf/receipt.blade.php) ใน iframe นอกจอ
// แล้วถ่ายภาพแต่ละหน้า (.page) ด้วย html-to-image (SVG foreignObject = ใช้ layout ของเบราว์เซอร์เอง)
// ใส่ลง A4 ด้วย jsPDF
//
// ใช้: downloadReceiptPdf(html, 'ชื่อไฟล์.pdf').then(...)   — คืน Promise เสมอ (reject เมื่อสร้างไม่สำเร็จ)
(function () {
    // อิงตำแหน่งจากไฟล์สคริปต์นี้ (assets/js/) — ใช้ได้ทั้งแอปที่อยู่ root และใน subfolder
    var LIB_DIR = document.currentScript
        ? new URL('../vendor/libs/receipt-pdf/', document.currentScript.src).href
        : '/assets/vendor/libs/receipt-pdf/';
    var LIB_HTML_TO_IMAGE = LIB_DIR + 'html-to-image.js';
    var LIB_JSPDF = LIB_DIR + 'jspdf.umd.min.js';

    function loadScript(doc, src) {
        return new Promise(function (resolve, reject) {
            var s = doc.createElement('script');
            s.src = new URL(src, window.location.href).href;
            s.onload = resolve;
            s.onerror = function () { reject(new Error('โหลดสคริปต์ไม่สำเร็จ: ' + src)); };
            (doc.head || doc.documentElement).appendChild(s);
        });
    }

    var jspdfLoading = null;
    function ensureJsPdf() {
        if (window.jspdf && window.jspdf.jsPDF) return Promise.resolve();
        if (!jspdfLoading) {
            jspdfLoading = loadScript(document, LIB_JSPDF).catch(function (e) {
                jspdfLoading = null; // โหลดพลาด → ครั้งหน้าลองใหม่
                throw e;
            });
        }
        return jspdfLoading;
    }

    window.downloadReceiptPdf = function (html, fileName) {
        // ต้อง "มองเห็นได้" (ห้าม display:none / visibility:hidden) ไม่งั้นไม่มี layout และภาพออกมาว่าง — จึงวางไว้นอกจอแทน
        // กว้าง 794px ≈ 210mm (ความกว้าง .page) ให้ layout เท่ากับตอนพิมพ์ A4
        var iframe = document.createElement('iframe');
        iframe.setAttribute('aria-hidden', 'true');
        iframe.setAttribute('tabindex', '-1');
        iframe.style.cssText = 'position:fixed;left:-10000px;top:0;width:794px;height:1123px;border:0;';
        document.body.appendChild(iframe);

        var win = iframe.contentWindow;
        var doc = win.document;
        doc.open();
        doc.write(html);
        doc.close();

        // กันค้าง: ถ้าสร้างไฟล์ไม่เสร็จใน 20 วินาที (เช่นสคริปต์/รูปในใบเสร็จโหลดไม่จบ) ให้ reject
        // หน้าที่เรียกจะได้ไปเปิดหน้าพิมพ์ต่อ ไม่ปล่อยวงโหลดค้าง
        var timeout = new Promise(function (resolve, reject) {
            setTimeout(function () { reject(new Error('สร้างไฟล์ PDF ใบเสร็จนานเกินกำหนด')); }, 20000);
        });

        var build = Promise.all([ensureJsPdf(), loadScript(doc, LIB_HTML_TO_IMAGE)])
            .then(function () {
                return doc.fonts && doc.fonts.ready ? doc.fonts.ready : null; // รอฟอนต์ ไม่งั้นตัวอักษรเพี้ยน
            })
            .then(function () {
                var pages = Array.prototype.slice.call(doc.querySelectorAll('.page'));
                if (!pages.length) throw new Error('ไม่พบหน้าใบเสร็จ (.page)');

                var pdf = new window.jspdf.jsPDF({ unit: 'mm', format: 'a4', orientation: 'portrait', compress: true });
                var chain = Promise.resolve();
                pages.forEach(function (page, i) {
                    chain = chain.then(function () {
                        // เรียก html-to-image ของ iframe เอง — คำนวณ style ในเอกสารเดียวกับที่เรนเดอร์
                        return win.htmlToImage.toJpeg(page, {
                            quality: 0.95,
                            pixelRatio: 3,          // ~290 dpi บน A4 ตัวอักษรคมพอสำหรับพิมพ์
                            backgroundColor: '#ffffff',
                            skipFonts: true         // เทมเพลตใช้ฟอนต์เครื่อง ไม่มี webfont ให้ฝัง
                        });
                    }).then(function (dataUrl) {
                        if (i > 0) pdf.addPage();
                        var w = 210;
                        var h = Math.min(297, w * page.offsetHeight / page.offsetWidth);
                        pdf.addImage(dataUrl, 'JPEG', 0, 0, w, h);
                    });
                });
                return chain.then(function () {
                    pdf.save(fileName || 'receipt.pdf');
                });
            });

        return Promise.race([build, timeout])
            .then(function () { iframe.remove(); }, function (err) { iframe.remove(); throw err; });
    };
})();
