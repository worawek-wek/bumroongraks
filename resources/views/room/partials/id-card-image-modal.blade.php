{{-- Popup ดูรูปบัตรประชาชน/หลักฐานผู้จอง — เรียกด้วย showIdCardImage(src)
     ห่อด้วย @once เพื่อให้ include ได้หลายที่ในหน้าเดียวโดยไม่เกิด id ซ้ำ --}}
@once
<div class="modal fade" id="idCardImageModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content rounded-0">
            <div class="modal-header rounded-0">
                <h5 class="modal-title">รูปบัตรประชาชน/หลักฐานผู้จอง</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center" style="background-color:#f8f8f8;">
                <img id="idCardImageModalImg" src="" alt="รูปบัตรประชาชน/หลักฐาน"
                    style="max-width:100%;max-height:75vh;border-radius:5px;">
            </div>
            <div class="modal-footer rounded-0">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ปิด</button>
            </div>
        </div>
    </div>
</div>

<script>
    // เปิด popup ดูรูป (เรียกจาก onclick ของรูปย่อ)
    function showIdCardImage(src) {
        var img  = document.getElementById('idCardImageModalImg');
        var link = document.getElementById('idCardImageModalOpen');
        var el   = document.getElementById('idCardImageModal');
        if (img)  img.src = src;
        if (link) link.href = src;
        if (!el) { return; }
        if (window.bootstrap && window.bootstrap.Modal) {
            window.bootstrap.Modal.getOrCreateInstance(el).show();
        } else if (window.jQuery && window.jQuery.fn.modal) {
            window.jQuery(el).modal('show');
        }
    }

    // ย้าย modal ไปท้าย <body> เลี่ยงปัญหา backdrop/z-index จากการซ้อนอยู่ในฟอร์ม
    (function relocateIdCardModal() {
        if (!document.body) { return setTimeout(relocateIdCardModal, 50); }
        var m = document.getElementById('idCardImageModal');
        if (m && m.parentNode !== document.body) { document.body.appendChild(m); }
    })();
</script>
@endonce
