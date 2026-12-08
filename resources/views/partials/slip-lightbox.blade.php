{{-- ตัวดูรูป/สลิป/ไฟล์แนบ กลางทั้งระบบ (lightbox ของตัวเอง ไม่ใช้ modal Bootstrap — เปิดทับ modal ได้ ไม่จอดำ)
     include ใน layout/inc_js (ทุกหน้า) + partials/receipt-evidence (กรณีโหลดผ่าน ajax) — นิยาม JS ครั้งเดียวด้วย window.x || ...
     เรียกใช้:
       openImageViewer(url, title)          → เปิดดูรูป (หรือ PDF แสดงใน iframe) ในหน้าเดิม ไม่เปิดแท็บใหม่
       openReceiptSlip(url, receiptNumber)  → หัวเรื่อง "หลักฐานการโอนเงิน <เลขใบเสร็จ>"
       <a href="รูป" data-image-viewer="หัวเรื่อง"> → คลิกแล้วเปิด lightbox อัตโนมัติ --}}
<style>
    /* z-index สูงกว่า modal ของ Bootstrap (1055) */
    #receipt-slip-lightbox { position: fixed; inset: 0; z-index: 20000; display: none; align-items: center; justify-content: center; padding: 24px; background-color: rgba(0, 0, 0, 0.75); }
    #receipt-slip-lightbox.is-open { display: flex; }
    #receipt-slip-lightbox .slip-box { display: flex; flex-direction: column; max-width: 100%; max-height: 100%; background-color: #fff; border-radius: 8px; overflow: hidden; }
    #receipt-slip-lightbox .slip-head { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 10px 14px; border-bottom: 1px solid #dbdade; font-weight: 600; color: #000; }
    #receipt-slip-lightbox .slip-head button { border: 0; background: transparent; color: #6f6b7d; font-size: 20px; line-height: 1; padding: 4px 6px; border-radius: 4px; cursor: pointer; }
    #receipt-slip-lightbox .slip-head button:hover { background-color: #f1f0f2; color: #000; }
    #receipt-slip-lightbox .slip-body { padding: 12px; overflow: auto; text-align: center; }
    #receipt-slip-lightbox .slip-body img { max-width: 100%; max-height: calc(100vh - 140px); border-radius: 4px; }
    #receipt-slip-lightbox .slip-body iframe { width: min(900px, calc(100vw - 72px)); height: calc(100vh - 140px); border: 0; }
</style>
<script>
    window.openImageViewer = window.openImageViewer || function (url, title) {
        var box = document.getElementById('receipt-slip-lightbox');
        if (!box) {
            box = document.createElement('div');
            box.id = 'receipt-slip-lightbox';
            box.innerHTML =
                '<div class="slip-box">' +
                    '<div class="slip-head">' +
                        '<span class="slip-title"></span>' +
                        '<button type="button" class="slip-close" title="ปิด"><i class="ti ti-x"></i></button>' +
                    '</div>' +
                    '<div class="slip-body"></div>' +
                '</div>';
            document.body.appendChild(box);
            box.addEventListener('click', function (e) {
                if (e.target === box || e.target.closest('.slip-close')) window.closeReceiptSlip();
            });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && box.classList.contains('is-open')) { e.stopPropagation(); window.closeReceiptSlip(); }
            }, true);
        }
        var body = box.querySelector('.slip-body');
        body.innerHTML = '';
        var el;
        if (/\.pdf(\?|#|$)/i.test(url)) {
            el = document.createElement('iframe');
        } else {
            el = document.createElement('img');
            el.alt = title || 'รูปภาพ';
        }
        el.src = url;
        body.appendChild(el);
        box.querySelector('.slip-title').textContent = title || 'ดูรูปภาพ';
        box.classList.add('is-open');
        return false; // กันไม่ให้ <a> พาไปหน้าใหม่
    };

    window.openReceiptSlip = window.openReceiptSlip || function (url, title) {
        return window.openImageViewer(url, 'หลักฐานการโอนเงิน ' + (title || ''));
    };

    window.closeReceiptSlip = window.closeReceiptSlip || function () {
        var box = document.getElementById('receipt-slip-lightbox');
        if (box) { box.classList.remove('is-open'); box.querySelector('.slip-body').innerHTML = ''; }
    };

    // tooltip ชื่อบนรูปประจำตัว (partials/user-avatar) — แบบ delegation รองรับตารางที่โหลดผ่าน ajax ; แสดงด้านซ้ายของรูป
    if (!window._avatarTipBound && window.bootstrap && window.bootstrap.Tooltip) {
        window._avatarTipBound = true;
        new bootstrap.Tooltip(document.body, { selector: '[data-avatar-tip]', placement: 'left', trigger: 'hover', container: 'body' });
        // คลิกรูป (เปิด lightbox ทับ) → ปิด tooltip ไม่ให้ค้างบนจอ
        window.addEventListener('click', function (e) {
            var tip = e.target && e.target.closest && e.target.closest('[data-avatar-tip]');
            var inst = tip && bootstrap.Tooltip.getInstance(tip);
            if (inst) inst.hide();
        }, true);
    }

    // <a data-image-viewer="หัวเรื่อง" href="..."> → เปิดใน lightbox (ผูกครั้งเดียว)
    // ผูกที่ window แบบ capture: Bootstrap ผูก data-bs-toggle="modal" ไว้ที่ document แบบ capture (ทำงานก่อนถึงตัวรูป)
    // → ถ้ารูปอยู่ในช่องที่คลิกแล้วเปิดโมดัล stopPropagation ที่ตัวรูปกันไม่ทัน โมดัลเปิดซ้อนหลัง lightbox
    //   window capture ทำงานก่อน document จึงหยุดคลิกนี้ได้ทั้งหมด (ไม่เปิดโมดัล ไม่เรียก onclick ของแถว)
    if (!window._imageViewerBound) {
        window._imageViewerBound = true;
        window.addEventListener('click', function (e) {
            var a = e.target && e.target.closest && e.target.closest('a[data-image-viewer]');
            if (!a) return;
            e.preventDefault();
            e.stopPropagation();
            window.openImageViewer(a.href, a.getAttribute('data-image-viewer'));
        }, true);
    }
</script>
