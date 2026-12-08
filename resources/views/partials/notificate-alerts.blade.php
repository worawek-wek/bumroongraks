{{-- แจ้งเตือนการแจ้ง ทุกหน้า — include ท้าย layout/inc_js
     - หน้าที่มี navbar (#layout-navbar) → JS ย้ายกระดิ่งขึ้น navbar ข้างรูปโปรไฟล์ (class in-navbar) แผงเปิดเป็น dropdown
     - ไม่มี navbar → ลอย position:fixed มุมขวาล่างแบบเดิม
     - ช่างซ่อม: เห็นการแจ้งซ่อมที่ "รอช่างอนุมัติ" + ปุ่มอนุมัติ
     - ธุระการ (ตำแหน่งอื่น): เห็นการแจ้งที่ "ช่างอนุมัติแล้ว" + ปุ่มเสร็จสิ้น/ยกเลิก
     ดึง /notificate/alerts ทุก 30 วิ (เงียบ ไม่ขึ้น loading overlay)
     notiAction(id, action) = ฟังก์ชันกลางของปุ่มอนุมัติ/เสร็จสิ้น/ยกเลิก ทุกจุด (ตารางการแจ้ง, modal รายละเอียด, ผังห้อง)
     หน้าที่อยากรีเฟรชข้อมูลตัวเองหลังกด ให้ตั้ง window.onNotificateChanged = function(id, action){...} --}}
<style>
    #notiFab { position: fixed; right: 24px; bottom: 24px; z-index: 1045; display: none; font-size: 14px; }
    #notiFab.has-items { display: block; }
    #notiFab .noti-fab-btn {
        width: 56px; height: 56px; border-radius: 50%; border: 0; color: #fff; font-size: 24px;
        background: #54BAB9; box-shadow: 0 6px 18px rgba(0,0,0,.25); position: relative; float: right;
    }
    #notiFab .noti-fab-count {
        position: absolute; top: -4px; right: -4px; min-width: 22px; height: 22px; padding: 0 6px;
        border-radius: 999px; background: #dc2626; color: #fff; font-size: 12px; font-weight: 700; line-height: 22px;
    }
    #notiFab.is-new .noti-fab-btn { animation: notiFabPulse 1.2s ease-in-out 4; }
    @keyframes notiFabPulse { 0%,100% { transform: scale(1); } 50% { transform: scale(1.15); } }
    #notiFab .noti-fab-panel {
        display: none; width: 360px; max-width: calc(100vw - 32px); max-height: 60vh; margin-bottom: 12px;
        background: #fff; border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,.25); overflow: hidden; clear: both;
    }
    #notiFab.open .noti-fab-panel { display: flex; flex-direction: column; }
    #notiFab .noti-fab-head {
        display: flex; align-items: center; justify-content: space-between; padding: 10px 14px;
        background: #54BAB9; color: #fff; font-weight: 600;
    }
    #notiFab .noti-fab-head button { background: none; border: 0; color: #fff; font-size: 18px; line-height: 1; }
    #notiFab .noti-fab-list { overflow-y: auto; padding: 6px 0; }
    #notiFab .noti-fab-item { display: flex; gap: 10px; padding: 10px 14px; border-bottom: 1px solid #eee; }
    #notiFab .noti-fab-item:last-child { border-bottom: 0; }
    #notiFab .noti-fab-item.is-new { background: #fff8e6; }
    #notiFab .noti-fab-item-icon {
        flex: 0 0 36px; width: 36px; height: 36px; border-radius: 50%; color: #fff;
        display: flex; align-items: center; justify-content: center; font-size: 16px;
    }
    #notiFab .noti-fab-item-icon .ti { font-size: inherit; }
    #notiFab .noti-fab-item-body { flex: 1; min-width: 0; }
    #notiFab .noti-fab-item-title { font-weight: 600; color: #333; word-break: break-word; }
    #notiFab .noti-fab-item-meta { font-size: 12px; color: #6b7280; }
    #notiFab .noti-fab-item-actions { margin-top: 6px; display: flex; gap: 6px; flex-wrap: wrap; }
    @media (max-width: 575.98px) { #notiFab { right: 16px; bottom: 16px; } }

    /* อยู่ใน navbar ด้านบน (ข้างรูปโปรไฟล์) — script ด้านล่างย้ายเข้าไปเมื่อหน้ามี navbar ; ไม่มี navbar = ลอยมุมขวาล่างแบบเดิม */
    #notiFab.in-navbar { position: relative; right: auto; bottom: auto; display: block; z-index: 1080; }
    #notiFab.in-navbar .noti-fab-btn {
        width: 40px; height: 40px; font-size: 20px; float: none; color: #54BAB9;
        background: transparent; box-shadow: none; display: flex; align-items: center; justify-content: center;
    }
    #notiFab.in-navbar .noti-fab-btn:hover { background: rgba(84,186,185,.12); }
    #notiFab.in-navbar .noti-fab-count { top: 0; right: 0; min-width: 18px; height: 18px; padding: 0 5px; font-size: 11px; line-height: 18px; }
    #notiFab.in-navbar:not(.has-items) .noti-fab-count { display: none; }
    #notiFab.in-navbar .noti-fab-panel { position: absolute; top: calc(100% + 8px); right: 0; margin: 0; }
    #notiFab .noti-fab-empty { padding: 18px 14px; text-align: center; color: #6b7280; }
</style>

{{-- modal กลางสำหรับฟอร์มรายละเอียด/อนุมัติการแจ้ง (notiOpenDetail) — data-bs-focus="false" กัน focus trap ตอน Swal เปิด --}}
<div class="modal fade modalHeadDecor" id="notiGlobalModal" tabindex="-1" aria-hidden="true" data-bs-focus="false">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content rounded-0"></div>
    </div>
</div>

<div id="notiFab" aria-live="polite">
    <div class="noti-fab-panel">
        <div class="noti-fab-head">
            <span><i class="fas fa-bell me-1"></i> <span class="noti-fab-title"></span> (<span class="noti-fab-total">0</span>)</span>
            <span>
                <a href="/notificate" class="text-white me-2" title="ไปหน้าการแจ้ง"><i class="ti ti-external-link"></i></a>
                <button type="button" class="noti-fab-close" title="ย่อ">&times;</button>
            </span>
        </div>
        <div class="noti-fab-list"></div>
    </div>
    <button type="button" class="noti-fab-btn" title="การแจ้ง">
        <i class="fas fa-bell"></i>
        <span class="noti-fab-count">0</span>
    </button>
</div>

<script>
(function () {
    if (!window.jQuery) return;
    var $ = window.jQuery;
    var $fab = $('#notiFab');
    var isTech = {{ \App\Models\Position::isTechnician(Auth::user()) ? 'true' : 'false' }};
    var SEEN_KEY = 'notiFabSeen_{{ Auth::id() }}_{{ session('branch_id') }}';
    $fab.find('.noti-fab-title').text(isTech ? 'การแจ้งซ่อม รอช่างอนุมัติ' : 'ช่างอนุมัติแล้ว รอปิดงาน');

    // ย้ายกระดิ่งขึ้น navbar ด้านบน (ก่อนรูปโปรไฟล์) — แสดงตลอด แม้ไม่มีรายการ
    // เฉพาะคนที่มีแจ้งเตือน (ช่างซ่อม / ธุรการ / เจ้าของ — ตรงกับ NotificateController::alerts) ; คนอื่นไม่แสดงกระดิ่ง
    var canSeeAlerts = {{ (\App\Models\Position::isTechnician(Auth::user()) || \App\Models\Notificate::isClerk(Auth::user())) ? 'true' : 'false' }};
    var $navRight = $('#layout-navbar .navbar-nav.ms-auto').first();
    var inNavbar = canSeeAlerts && $navRight.length > 0;
    if (inNavbar) {
        var $li = $('<li class="nav-item me-2"></li>');
        $navRight.prepend($li);
        $fab.appendTo($li).addClass('in-navbar');
        // คลิกนอกแผง → ปิด
        $(document).on('click', function (e) {
            if ($fab.hasClass('open') && !$(e.target).closest('#notiFab').length) { $fab.removeClass('open'); markSeen(); }
        });
    }

    function readSeen() {
        try { return JSON.parse(localStorage.getItem(SEEN_KEY) || '[]'); } catch (e) { return []; }
    }
    function writeSeen(ids) {
        try { localStorage.setItem(SEEN_KEY, JSON.stringify(ids)); } catch (e) {}
    }

    function render(res) {
        var ids = (res.ids || []).map(Number);
        $fab.find('.noti-fab-list').html($.trim(res.html || '') || '<div class="noti-fab-empty">ไม่มีรายการ</div>');
        $fab.find('.noti-fab-count, .noti-fab-total').text(res.count || 0);
        $fab.toggleClass('has-items', (res.count || 0) > 0);
        if (!ids.length) {
            // บน navbar กระดิ่งอยู่ตลอด — ผู้ใช้เปิดดูแผงว่างอยู่ ไม่ต้องปิดให้
            $fab.removeClass(inNavbar ? 'is-new' : 'open is-new');
            writeSeen([]);
            return;
        }

        // รายการใหม่ที่ยังไม่เคยเห็น → ไฮไลต์ + เด้งปุ่ม + เปิดแผงให้อัตโนมัติ
        var seen = readSeen();
        var fresh = ids.filter(function (id) { return seen.indexOf(id) === -1; });
        fresh.forEach(function (id) { $fab.find('.noti-fab-item[data-id="' + id + '"]').addClass('is-new'); });
        if (fresh.length) {
            $fab.removeClass('is-new');
            void $fab[0].offsetWidth; // รีสตาร์ทแอนิเมชัน
            $fab.addClass('is-new open');
            writeSeen(ids); // เด้งครั้งเดียวต่อรายการ ไม่เด้งซ้ำทุก 30 วิ
        }
    }

    function markSeen() {
        var ids = $fab.find('.noti-fab-item').map(function () { return Number($(this).data('id')); }).get();
        writeSeen(ids);
    }

    window.loadNotiAlerts = function () {
        window.ajaxLoadingSilent = true; // ไม่ขึ้น loading overlay
        $.ajax({ url: '/notificate/alerts', type: 'GET', dataType: 'json', success: render });
        window.ajaxLoadingSilent = false;
    };

    $fab.on('click', '.noti-fab-btn', function () {
        $fab.toggleClass('open');
        if (!$fab.hasClass('open')) { markSeen(); }
    });
    $fab.on('click', '.noti-fab-close', function () { $fab.removeClass('open'); markSeen(); });

    // ปุ่มอนุมัติ / เสร็จสิ้น / ยกเลิก — ใช้ร่วมทุกหน้า
    var ACTIONS = {
        approve:  { url: '/notificate/approve/',  text: 'ยืนยันอนุมัติการแจ้งนี้?',        done: 'อนุมัติเรียบร้อยแล้ว' },
        complete: { url: '/notificate/complete/', text: 'ยืนยันปิดงานเป็น "เสร็จสิ้น"?',   done: 'บันทึกเสร็จสิ้นเรียบร้อยแล้ว' },
        cancel:   { url: '/notificate/cancel/',   text: 'ยืนยันยกเลิกการแจ้งนี้? (อุปกรณ์ที่ตัดสต็อกไว้จะถูกคืน)', done: 'ยกเลิกการแจ้งเรียบร้อยแล้ว' }
    };
    window.notiAction = function (id, action) {
        var cfg = ACTIONS[action];
        if (!cfg) return;
        var data = { _token: '{{ csrf_token() }}' };
        if (action === 'approve') {
            // อนุมัติได้จากฟอร์มรายละเอียดเท่านั้น (ช่างต้องตรวจ/แก้รายละเอียดก่อน) — ยังไม่ได้เปิดฟอร์ม → เปิดฟอร์มแทน
            var $form = $('[data-noti-detail="' + id + '"]').filter(':visible').first();
            if (!$form.length || !$form.find('[name="title"]').not('[readonly]').length) { window.notiOpenDetail(id); return; }
            // ห้อง / เรื่องที่แจ้ง / รายละเอียด บังคับกรอก
            var missing = $form.find('[required]').filter(function () { return $.trim($(this).val() || '') === ''; });
            if (missing.length) {
                missing.first().focus();
                Swal.fire('กรุณากรอกให้ครบ', 'ห้อง เรื่องที่แจ้ง และรายละเอียด (ช่างซ่อม) ต้องไม่ว่าง', 'warning');
                return;
            }
            $form.find('select[name], input[name]:not([type="file"]), textarea[name]').each(function () {
                if (this.type === 'radio' || this.type === 'checkbox') { if (!this.checked) return; }
                data[this.name] = $(this).val(); // วันที่แจ้งออก: ปฏิทินกลางย้าย name ไป hidden (yyyy-mm-dd) — ได้ค่าจาก hidden
            });
        }
        Swal.fire({
            title: 'ยืนยันการดำเนินการ?',
            text: cfg.text,
            icon: action === 'cancel' ? 'warning' : 'question',
            showCancelButton: true,
            confirmButtonText: 'ตกลง',
            cancelButtonText: 'ปิด',
            didOpen: function () { Swal.getConfirmButton().focus(); }
        }).then(function (result) {
            if (!result.isConfirmed) return;
            $.ajax({
                url: cfg.url + id,
                type: 'POST',
                data: data,
                success: function (response) {
                    if (response == true) {
                        $('.modal.show').each(function () {
                            if ($(this).find('[data-noti-detail]').length) {
                                var inst = bootstrap.Modal.getInstance(this);
                                if (inst) inst.hide();
                            }
                        });
                        Swal.fire(cfg.done, '', 'success');
                        window.loadNotiAlerts();
                        if (typeof window.onNotificateChanged === 'function') { window.onNotificateChanged(id, action); }
                    }
                },
                error: function (xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : '';
                    Swal.fire('เกิดข้อผิดพลาด', msg, 'error');
                }
            });
        });
    };

    // เปิดฟอร์มรายละเอียดการแจ้ง (room/notificate-detail) ใน modal กลาง — ใช้จากแจ้งเตือนลอย/ผังห้อง ทุกหน้า
    window.notiOpenDetail = function (id) {
        var $modal = $('#notiGlobalModal');
        $modal.find('.modal-content').html('<div class="p-5 text-center text-muted">กำลังโหลด...</div>');
        bootstrap.Modal.getOrCreateInstance($modal[0]).show();
        $.ajax({
            url: '/notificate/view/' + id,
            type: 'GET',
            success: function (html) { $modal.find('.modal-content').html(html); },
            error: function () { $modal.find('.modal-content').html('<div class="p-5 text-center text-danger">โหลดข้อมูลไม่สำเร็จ</div>'); }
        });
    };

    // ฟอร์มเพิ่มการแจ้ง: ช่องอุปกรณ์ (partials/notificate-equipment-fields) แสดงเฉพาะ "แจ้งซ่อมแซม" (type=1)
    window.syncNotiEquipment = function (scope) {
        $(scope || document).find('form').has('.noti-equipment-wrap').each(function () {
            var $form = $(this);
            var isRepair = $form.find('input[name="type"]:checked').val() == '1';
            var $wrap = $form.find('.noti-equipment-wrap');
            $wrap.toggle(isRepair);
            if (!isRepair) { $wrap.find('select, input').val(''); }
        });
    };
    $(document).on('change', 'input[name="type"]', function () { window.syncNotiEquipment($(this).closest('form').parent()); });
    $(document).on('shown.bs.modal', '.modal', function () { window.syncNotiEquipment(this); });
    $(document).on('reset', 'form', function () { var f = this; setTimeout(function () { window.syncNotiEquipment($(f).parent()); }, 0); });
    // จำนวนห้ามเกินสต็อกคงเหลือของอุปกรณ์ที่เลือก
    $(document).on('change', '.noti-equipment-wrap select[name="ref_equipment_id"]', function () {
        var stock = $(this).find('option:selected').data('stock');
        var $qty = $(this).closest('form, [data-noti-detail]').find('.noti-equipment-wrap input[name="qty"]');
        if (stock) { $qty.attr('max', stock); if (!$qty.val()) { $qty.val(1); } } else { $qty.removeAttr('max').val(''); }
    });
    window.syncNotiEquipment();

    window.loadNotiAlerts();
    setInterval(function () { if (!document.hidden) { window.loadNotiAlerts(); } }, 30000);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) { window.loadNotiAlerts(); } });
})();
</script>
