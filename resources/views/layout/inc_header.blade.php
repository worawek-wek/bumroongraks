<meta charset="utf-8" />
<meta name="viewport"
    content="width=device-width, initial-scale=1.0, user-scalable=no, minimum-scale=1.0, maximum-scale=1.0" />


<meta name="description" content="" />
<base href="{{ url('/') }}/">
<!-- Favicon -->
<link rel="icon" type="image/x-icon" href="assets/img/illustrations/main.png" />

<!-- Fonts -->
<link rel="preconnect" href="https://fonts.googleapis.com" />
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
<link
    href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&ampdisplay=swap"
    rel="stylesheet" />
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@100;200;300;400;500;600;700&display=swap"
    rel="stylesheet">

<!-- Icons -->
<link rel="stylesheet" href="assets/vendor/fonts/fontawesome.css" />
<link rel="stylesheet" href="assets/vendor/fonts/tabler-icons.css" />
<link rel="stylesheet" href="assets/vendor/fonts/flag-icons.css" />

<!-- Core CSS -->
<link rel="stylesheet" href="assets/vendor/css/rtl/core.css" class="template-customizer-core-css" />
<link rel="stylesheet" href="assets/vendor/css/rtl/theme-default.css" class="template-customizer-theme-css" />
<link rel="stylesheet" href="assets/css/demo.css" />

<!-- Vendors CSS -->
<link rel="stylesheet" href="assets/vendor/libs/node-waves/node-waves.css" />
<link rel="stylesheet" href="assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css" />
<link rel="stylesheet" href="assets/vendor/libs/typeahead-js/typeahead.css" />
{{-- <link rel="stylesheet" href="assets/vendor/libs/flatpickr/flatpickr.css" /> --}}
<link rel="stylesheet" href="assets/vendor/libs/bootstrap-datepicker/bootstrap-datepicker.css" />
{{-- <link rel="stylesheet" href="assets/vendor/libs/bootstrap-daterangepicker/bootstrap-daterangepicker.css" /> --}}
<link rel="stylesheet" href="assets/vendor/libs/datatables-bs5/datatables.bootstrap5.css" />
{{-- <link rel="stylesheet" href="assets/vendor/libs/datatables-responsive-bs5/responsive.bootstrap5.css" /> --}}
<link rel="stylesheet" href="assets/vendor/libs/datatables-buttons-bs5/buttons.bootstrap5.css" />
{{-- <link rel="stylesheet" href="assets/vendor/libs/select2/select2.css" />
<link rel="stylesheet" href="assets/vendor/libs/bootstrap-select/bootstrap-select.css" /> --}}
{{-- <link rel="stylesheet" href="assets/vendor/libs/sweetalert2/sweetalert2.css" /> --}}
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

<link rel="stylesheet" href="assets/vendor/libs/select2/select2.css" />
<link rel="stylesheet" href="assets/vendor/libs/bootstrap-select/bootstrap-select.css" />
<link rel="stylesheet" href="../../assets/vendor/libs/spinkit/spinkit.css" />
{{-- โทนตัวอักษรเข้มขึ้นทั้งโปรเจ็ค (ทับสีจางของ Vuexy) — ต้องโหลดหลัง css ของ template --}}
<link rel="stylesheet" href="assets/css/theme-contrast.css?v=3" id="theme-contrast-css" />
<script>
    // template-customizer (Vuexy) โหลด core.css / theme-default.css ใหม่ ไปไว้หลังไฟล์นี้ → สีเดิมทับกลับ (ผู้ใช้เห็นว่า "ไม่เปลี่ยน")
    // → ทุกครั้งที่ link ของ template-customizer ถูกเพิ่ม ย้าย theme-contrast.css ไปไว้ "ถัดจาก" link ตัวสุดท้ายของ template
    //   (ไม่ย้ายไปท้าย head สุด เพื่อให้ <style> ของแต่ละหน้ายังทับไฟล์นี้ได้เหมือนเดิม)
    (function () {
        function placeAfterTemplate() {
            var me = document.getElementById('theme-contrast-css');
            var tpl = document.querySelectorAll('link.template-customizer-core-css, link.template-customizer-theme-css');
            if (!me || !tpl.length) return;
            var last = tpl[tpl.length - 1];
            if (last.compareDocumentPosition(me) & Node.DOCUMENT_POSITION_PRECEDING) {
                last.parentNode.insertBefore(me, last.nextSibling);
            }
        }
        new MutationObserver(function (list) {
            for (var i = 0; i < list.length; i++) {
                for (var j = 0; j < list[i].addedNodes.length; j++) {
                    var n = list[i].addedNodes[j];
                    if (n.nodeType === 1 && n.tagName === 'LINK' && /template-customizer-(core|theme)-css/.test(n.className)) { placeAfterTemplate(); return; }
                }
            }
        }).observe(document.head, { childList: true, subtree: true });
        document.addEventListener('DOMContentLoaded', placeAfterTemplate);
        window.addEventListener('load', placeAfterTemplate);
    })();
</script>
    <style>
        .swal2-container {
            z-index: 9999 !important; /* ปรับ z-index ของ SweetAlert */
        }
    </style>
    <style>
        .custom-title {
            margin-bottom: 50px; /* ปรับค่าตามต้องการ */
        }
    </style>
<style>
    /* Tom Select: ดรอปดาวน์สูงขึ้น เลื่อน scroll เลือกได้เลยโดยไม่ต้องพิมพ์ค้นหา */
    .ts-dropdown .ts-dropdown-content {
        max-height: 340px;
    }

    /* ปฏิทิน: หัวชื่อเดือน (.datepicker-switch) เป็น position:relative และอยู่หลังปุ่ม prev ใน DOM
       จึงทับปุ่มย้อนเดือนบางส่วน → กดย้อนแล้วกลายเป็นกดชื่อเดือน (เด้งไปหน้าเลือกเดือน/ปี)
       ยกปุ่มลูกศรขึ้นมาอยู่บนสุด */
    .datepicker .prev,
    .datepicker .next {
        z-index: 2;
    }

    /* ปฏิทินใหญ่ขึ้นทั้งระบบ กดง่ายขึ้นตอนเพิ่มข้อมูล (สรุปประชุม 03/12/2569) — เดิมช่องวัน 34px / ช่องเดือน 54x38px */
    .datepicker.datepicker-dropdown { padding: .5rem .6rem .6rem; }
    .datepicker.datepicker-dropdown table tr td,
    .datepicker.datepicker-dropdown table tr th {
        width: 2.6rem;
        height: 2.5rem;
        font-size: .95rem;
    }
    .datepicker.datepicker-dropdown .datepicker-switch { font-size: 1.05rem; font-weight: 600; }

    /* หน้าเลือกเดือน / ปี / ช่วงปี: 4 ช่องต่อแถว ช่องใหญ่ ชื่อเดือนไทยไม่ตกบรรทัด
       (ปฏิทินโหมดเดือนทุกจุด ใส่ class dp-month-wide — ดู initMonthInputs ใน inc_js) */
    .datepicker.dp-month-wide { width: 360px !important; padding: .75rem 1rem 1rem !important; }
    .datepicker.dp-month-wide table { width: 100%; }
    .datepicker.dp-month-wide .datepicker-months td,
    .datepicker.dp-month-wide .datepicker-years td,
    .datepicker.dp-month-wide .datepicker-decades td,
    .datepicker.dp-month-wide .datepicker-centuries td { padding-top: .5rem; }
    .datepicker.dp-month-wide .datepicker-months td span,
    .datepicker.dp-month-wide .datepicker-years td span,
    .datepicker.dp-month-wide .datepicker-decades td span,
    .datepicker.dp-month-wide .datepicker-centuries td span {
        width: calc(25% - 8px) !important;
        height: 48px !important;
        line-height: 48px !important;
        margin: 4px !important;
        float: left;
        white-space: nowrap;
        font-size: .95rem;
        border-radius: .5rem;
    }
    /* ตัวเลือกเดือน (แทน input type=month ของเบราว์เซอร์) */
    input.month-display { cursor: pointer; background-color: #fff; }
    /* ไอคอนปฏิทินด้านขวา — ให้รู้ว่ากดแล้วมีปฏิทินเลือกเดือน (ลูกค้าขอ 04/12/2569) ; ช่องที่ล็อก (month-display-locked) ไม่แสดง */
    input.month-display:not(.month-display-locked),
    input.dp-icon {
        cursor: pointer;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='18' height='18' viewBox='0 0 24 24' fill='none' stroke='%236f6b7d' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Crect x='3' y='5' width='18' height='16' rx='2'/%3E%3Cpath d='M16 3v4M8 3v4M3 11h18'/%3E%3Cpath d='M8 15h2v2H8z'/%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right .75rem center;
        background-size: 18px 18px;
        padding-right: 2.5rem !important;
    }
    input.month-display:not(.month-display-locked):hover,
    input.month-display:not(.month-display-locked):focus,
    input.dp-icon:hover { border-color: var(--bs-primary, #7367f0); }
    input.month-display.month-display-locked { cursor: not-allowed; }
</style>
<script>
    // Tom Select ค่าเริ่มต้นแสดงได้แค่ 50 รายการ (maxOptions) → ตัดตัวเลือกที่เหลือทิ้ง
    // ดักตอน CDN assign window.TomSelect แล้วครอบ default ใหม่ ทุก init ในทุกหน้าจึงแสดงครบโดยไม่ต้องแก้ทีละจุด
    (function () {
        var current;
        function withAllOptions(Orig) {
            if (!Orig || Orig.__showAllOptions) return Orig;
            class TomSelectShowAll extends Orig {
                constructor(input, settings) {
                    settings = settings || {};
                    if (settings.maxOptions === undefined) settings.maxOptions = 10000;
                    super(input, settings);
                }
            }
            TomSelectShowAll.__showAllOptions = true;
            return TomSelectShowAll; // class extends → static method ของเดิม (define ฯลฯ) ยังใช้ได้
        }
        Object.defineProperty(window, 'TomSelect', {
            configurable: true,
            get: function () { return current; },
            set: function (value) { current = withAllOptions(value); }
        });
    })();
</script>

<!-- Page CSS -->

<!-- Helpers -->
<script src="assets/vendor/js/helpers.js"></script>
<!--! Template customizer & Theme config files MUST be included after core stylesheets and helpers.js in the <head> section -->
<!--? Template customizer: To hide customizer set displayCustomizer value false in config.js.  -->
<script src="assets/vendor/js/template-customizer.js"></script>
<!--? Config:  Mandatory theme config file contain global vars & default theme options, Set your preferred theme option in this file.  -->
<script src="assets/js/config.js"></script>

<style>
  /* พื้นหลังทึบ */
  #loadingOverlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(234, 244, 255, 0.8);
    z-index: 9999;
    display: flex;
    justify-content: center;
    align-items: center;
  }

  /* สปินเนอร์หมุน */
  .spinner {
    border: 8px solid #f3f3f3;
    border-top: 8px solid #28c76f;
    border-radius: 50%;
    width: 60px;
    height: 60px;
    animation: spin 1s linear infinite;
  }

  @keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
  }
</style>

<div id="loadingOverlay" style="display: none;">
    <div class="col">
        <!-- Chase -->
        <div class="sk-chase sk-primary m-auto">
            <div class="sk-chase-dot"></div>
            <div class="sk-chase-dot"></div>
            <div class="sk-chase-dot"></div>
            <div class="sk-chase-dot"></div>
            <div class="sk-chase-dot"></div>
            <div class="sk-chase-dot"></div>
        </div>
    </div>
</div>
{{-- ===== overlay "กำลังโหลด" อัตโนมัติ (ทุกหน้า) — ผู้ใช้สั่ง 2026-11-21 กันคิดว่าค้าง/ไม่มีข้อมูล =====
     1) เข้าหน้า → แสดง overlay ทันที ค้างจนหน้าโหลดเสร็จ + AJAX ชุดแรก (ตาราง/สรุป) โหลดครบ
     2) หลังจากนั้น → แสดงเฉพาะตอนโหลดตาราง (URL มี "datatable") เช่น เปลี่ยนเดือน/ค้นหา
        (ไม่แสดงกับ autocomplete ที่อยู่/ค้นผู้เช่า ฯลฯ ไม่งั้นบังตอนพิมพ์)
     - ดักที่ XMLHttpRequest ตรง ๆ (หน้าอาจมี jQuery หลายตัว → $(document).ajaxSend ไม่ติด)
     - โหลดเบื้องหลังที่ไม่ต้องแสดง (ผังห้องรีเฟรชทุก 10 วิ): ตั้ง window.ajaxLoadingSilent = true ก่อนเรียก $.ajax แล้วตั้ง false
     - แสดงอย่างน้อย 400ms ไม่ให้แว๊บ ; หน้าที่สั่ง #loadingOverlay เอง (show/hide) ยังใช้ได้ตามเดิม --}}
<script>
    (function () {
        var ov = document.getElementById('loadingOverlay');
        if (!ov || window.__pageLoadingBound) return;
        window.__pageLoadingBound = true;
        var MIN_SHOW = 400, MAX_SHOW = 30000, active = 0, pageLoaded = false, shownAt = 0,
            showTimer = null, hideTimer = null, maxTimer = null;

        function show() {
            clearTimeout(hideTimer); hideTimer = null;
            if (ov.style.display !== 'flex') { ov.style.display = 'flex'; shownAt = Date.now(); }
            // กันค้าง: server ไม่ตอบ/ค้าง → overlay บังจอเกิน 30 วิ ให้ปิดเอง (ผู้ใช้ยังกดอย่างอื่นได้)
            clearTimeout(maxTimer);
            maxTimer = setTimeout(function () {
                pageLoaded = true; active = 0;
                clearTimeout(showTimer); showTimer = null;
                ov.style.display = 'none';
                loadError('เซิร์ฟเวอร์ตอบช้าผิดปกติ ข้อมูลอาจยังโหลดไม่ครบ');
            }, MAX_SHOW);
        }

        // ===== แจ้งผู้ใช้เมื่อโหลดข้อมูลไม่สำเร็จ (ไม่งั้นเห็นตารางว่าง เข้าใจผิดว่า "ไม่มีข้อมูล") =====
        // แถบแดงลอยด้านบน (ไม่ใช้ Swal กันชนกับ Swal แจ้ง error ของแต่ละหน้า) แสดงทีละอัน
        var leaving = false; // กำลังเปลี่ยนหน้า → เบราว์เซอร์ตัด request ทิ้งเอง ไม่ต้องแจ้ง
        // ดาวน์โหลดไฟล์ (Excel/PDF) ก็ยิง beforeunload ทั้งที่ยังอยู่หน้าเดิม → คืนค่าหลัง 3 วิ
        window.addEventListener('beforeunload', function () { leaving = true; setTimeout(function () { leaving = false; }, 3000); });
        window.addEventListener('pagehide', function () { leaving = true; });
        function loadError(msg) {
            if (leaving || !document.body) return;
            if (/\/login\/?$/.test(location.pathname)) return; // หน้า login ไม่ต้องแจ้ง (ยังไม่ได้เข้าระบบอยู่แล้ว)
            var box = document.getElementById('loadErrorBar');
            if (!box) {
                box = document.createElement('div');
                box.id = 'loadErrorBar';
                box.setAttribute('role', 'alert');
                box.style.cssText = 'position:fixed;top:16px;left:50%;transform:translateX(-50%);z-index:10000;' +
                    'max-width:calc(100% - 32px);display:flex;align-items:center;gap:12px;flex-wrap:wrap;' +
                    'padding:12px 16px;border-radius:10px;background:#fff1f0;border:1px solid #f5c2c0;' +
                    'color:#a12622;box-shadow:0 6px 20px rgba(161,38,34,.18);font-weight:600;';
                box.innerHTML = '<i class="ti ti-alert-triangle" style="font-size:22px;"></i>' +
                    '<span class="load-error-msg" style="flex:1;min-width:180px;"></span>' +
                    '<button type="button" class="btn btn-sm btn-danger" data-act="reload">โหลดใหม่</button>' +
                    '<button type="button" class="btn btn-sm btn-label-secondary" data-act="close">ปิด</button>';
                box.addEventListener('click', function (e) {
                    var act = e.target.closest('[data-act]');
                    if (!act) return;
                    if (act.getAttribute('data-act') === 'reload') location.reload();
                    else box.style.display = 'none';
                });
                document.body.appendChild(box);
            }
            box.querySelector('.load-error-msg').textContent = msg;
            box.style.display = 'flex';
        }
        function errorMessage(xhr) {
            var s = xhr.status;
            // session หมด → Laravel redirect ไปหน้า login แล้ว XHR ได้ 200 เป็นหน้า login แทนข้อมูล
            if (s === 200 && /\/login(\?|$)/.test(xhr.responseURL || '') && !/\/login/.test(xhr.__loadingUrl || '')) {
                return 'หมดเวลาเข้าสู่ระบบ กรุณาเข้าสู่ระบบใหม่';
            }
            if (s >= 200 && s < 400) return null;
            if (s === 0) return 'เชื่อมต่อเซิร์ฟเวอร์ไม่ได้ ข้อมูลยังไม่ถูกโหลด กรุณาตรวจสอบอินเทอร์เน็ตแล้วลองใหม่';
            if (s === 401 || s === 419) return 'หมดเวลาเข้าสู่ระบบ กรุณารีเฟรชหน้า หรือเข้าสู่ระบบใหม่ (' + s + ')';
            if (s === 403) return 'ไม่มีสิทธิ์ดูข้อมูลนี้ (403)';
            if (s === 404) return 'ไม่พบข้อมูลที่เรียก โหลดข้อมูลไม่สำเร็จ (404)';
            return 'ระบบเกิดข้อผิดพลาด โหลดข้อมูลไม่สำเร็จ (' + s + ') — ข้อมูลที่เห็นอาจไม่ครบ';
        }
        function tryHide() {
            if (!pageLoaded || active > 0) return;
            clearTimeout(hideTimer);
            var wait = Math.max(0, MIN_SHOW - (Date.now() - shownAt));
            // +120ms เผื่อ request ต่อเนื่อง (เช่น ตารางโหลดเสร็จแล้วเรียกสรุปต่อ) ไม่ให้ overlay กระพริบ
            hideTimer = setTimeout(function () {
                if (pageLoaded && active === 0) { ov.style.display = 'none'; clearTimeout(maxTimer); }
            }, wait + 120);
        }

        show(); // เข้าหน้าครั้งแรก (มีตัวกันค้าง 30 วิ ใน show แล้ว)
        window.addEventListener('load', function () { pageLoaded = true; setTimeout(tryHide, 50); });

        if (!window.XMLHttpRequest) return;
        var origOpen = XMLHttpRequest.prototype.open, origSend = XMLHttpRequest.prototype.send;
        XMLHttpRequest.prototype.open = function (method, url) {
            this.__loadingUrl = String(url || '');
            this.__loadingMethod = String(method || 'GET').toUpperCase();
            return origOpen.apply(this, arguments);
        };
        XMLHttpRequest.prototype.send = function () {
            // ก่อนหน้าโหลดเสร็จ = นับทุก request ; หลังจากนั้น = เฉพาะตาราง (datatable)
            // หน้าที่ตั้ง window.ajaxLoadingAlways = true (เช่น วิเคราะห์ค่าน้ำ/ค่าไฟ — เปลี่ยนเดือนโหลดกราฟหลายตัว)
            //   → แสดงทุก GET หลังโหลดหน้าด้วย (POST บันทึก/ยกเลิก มี Swal ของหน้าอยู่แล้ว ไม่ต้องบัง)
            var track = !window.ajaxLoadingSilent && (!pageLoaded || /datatable/i.test(this.__loadingUrl || '')
                        || (window.ajaxLoadingAlways && this.__loadingMethod === 'GET'));
            if (track) {
                active++;
                if (pageLoaded && !showTimer && ov.style.display !== 'flex') {
                    showTimer = setTimeout(function () { showTimer = null; if (active > 0) show(); }, 150);
                }
                var counted = true, aborted = false, xhr = this;
                this.addEventListener('abort', function () { aborted = true; }); // ยกเลิกเอง (เช่น โหลดซ้อน) ไม่ใช่ error
                this.addEventListener('loadend', function () {
                    if (!counted) return;
                    counted = false;
                    if (!aborted) {
                        var msg = errorMessage(xhr);
                        if (msg) loadError(msg);
                    }
                    active = Math.max(0, active - 1);
                    if (active === 0) { clearTimeout(showTimer); showTimer = null; }
                    tryHide();
                });
            }
            return origSend.apply(this, arguments);
        };
    })();
</script>