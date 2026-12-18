    
            <div class="modal fade modalHeadDecor" id="insurance_2" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-lg" role="document" id="user_view">
                    
                </div>
            </div>

          <script>
              function user_view(id){
                  $.ajax({
                      type: "GET",
                      url: "/user/"+id,
                      success: function(data) {
                          $("#user_view").html(data);

                            $('#select2Position2').select2({
                                placeholder: 'เลือกตำแหน่ง',
                                allowClear: true,
                                dropdownParent: $('#insurance_2'), // 💥 สำคัญมาก ถ้าอยู่ใน modal
                                width: '100%'
                            });

                            // $('#insurance').modal('show');
                            // setTimeout(() => {
                            //     console.log($('#user_view').html());
                            // }, 300);
                      }
                  });
              }
          </script>
    
    <!-- Core JS -->
    <!-- build:js assets/vendor/js/core.js -->

    <script src="assets/vendor/libs/jquery/jquery.js"></script>
    <script src="assets/vendor/libs/popper/popper.js"></script>
    <script src="assets/vendor/js/bootstrap.js"></script>
    <script src="assets/vendor/libs/node-waves/node-waves.js"></script>
    <script src="assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
    <script src="assets/vendor/libs/hammer/hammer.js"></script>
    <script src="assets/vendor/libs/i18n/i18n.js"></script>
    <script src="assets/vendor/libs/typeahead-js/typeahead.js"></script>
    <script src="assets/vendor/js/menu.js"></script>

    <!-- endbuild -->

    <!-- Vendors JS -->
    <script src="assets/vendor/libs/apex-charts/apexcharts.js"></script>
    <script src="assets/vendor/libs/moment/moment.js"></script>
    <script src="assets/vendor/libs/flatpickr/flatpickr.js"></script>
    <script src="assets/vendor/libs/bootstrap-datepicker/bootstrap-datepicker.js"></script>
    <script>
        // ปฏิทินที่อยู่ใน modal ต้องวางไว้ใน modal เสมอ ไม่งั้น focus trap ของ bootstrap ดึงโฟกัสกลับ → กดเลือกวันไม่ได้/ปฏิทินไม่ขึ้น
        // หน้าเดิมหลายหน้า init เองโดยไม่ได้ใส่ container → ครอบ $.fn.datepicker ให้เติม container = modal ให้อัตโนมัติ
        (function ($) {
            if (!$ || !$.fn.datepicker || $.fn.datepicker.__modalPatched) return;
            var orig = $.fn.datepicker;
            var patched = function (opt) {
                if (opt === undefined || $.isPlainObject(opt)) {
                    return this.each(function () {
                        var o = $.extend({}, opt);
                        if (!o.container) {
                            var $m = $(this).closest('.modal');
                            if ($m.length) { o.container = $m; }
                        }
                        orig.call($(this), o);
                    });
                }
                return orig.apply(this, arguments);
            };
            $.extend(patched, orig); // defaults / dates / DPGlobal / Constructor เป็น object เดียวกับของเดิม
            patched.__modalPatched = true;
            $.fn.datepicker = patched;

            // ภาษาไทยสำหรับปฏิทินโหมดเดือน (ใช้ร่วมกันทุกหน้า)
            $.fn.datepicker.dates['th-month'] = {
                days: ['อาทิตย์', 'จันทร์', 'อังคาร', 'พุธ', 'พฤหัสบดี', 'ศุกร์', 'เสาร์'],
                daysShort: ['อา', 'จ', 'อ', 'พ', 'พฤ', 'ศ', 'ส'],
                daysMin: ['อา', 'จ', 'อ', 'พ', 'พฤ', 'ศ', 'ส'],
                months: ['มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'],
                monthsShort: ['มกรา', 'กุมภา', 'มีนา', 'เมษา', 'พฤษภา', 'มิถุนา', 'กรกฎา', 'สิงหา', 'กันยา', 'ตุลา', 'พฤศจิกา', 'ธันวา'],
                today: 'วันนี้', clear: 'ล้าง', format: 'MM yyyy', titleFormat: 'MM yyyy', weekStart: 0
            };
        })(window.jQuery);
    </script>
    {{-- <script src="assets/vendor/libs/bootstrap-daterangepicker/bootstrap-daterangepicker.js"></script> --}}
    <script src="assets/vendor/libs/datatables-bs5/datatables-bootstrap5.js"></script>
    <script src="assets/vendor/libs/select2/select2.js"></script>
    <script>
        // select2 4.0.13: ตอนเปิด dropdown จะล็อก scroll ของกล่องที่เลื่อนได้ทุกชั้นที่ครอบอยู่ (เช่น modal) → เลื่อนไม่ได้ระหว่างเปิด
        // และตอนปิดถอดล็อกเฉพาะกล่องที่ "ยังเลื่อนได้ ณ ตอนนั้น" → ถ้าเนื้อหาหดก่อน ล็อกค้าง เลื่อนไม่ได้ต่อ
        // แก้ที่เดียวครอบทุก select2 ทุกหน้า (รวมที่โหลดผ่าน ajax): ถอดล็อก แล้วให้ dropdown ขยับตามแทนเวลาเลื่อน (ยกมาจากโปรเจ็ค kittinakorn)
        $(document).on('select2:open select2:close', function (e) {
            var s2 = $(e.target).data('select2');
            if (!s2 || !s2.id) return;
            var $parents = $(e.target).parents();
            $parents.off('scroll.' + s2.id + ' scroll.s2fix-' + s2.id); // ล็อกของ select2 + ตัวขยับของเรา (ถ้ามี)
            if (e.type === 'select2:open') {
                // dropdown ที่อยู่ในกล่องที่เลื่อน (dropdownParent = modal) เลื่อนตามเนื้อหาเองอยู่แล้ว ห้ามจัดตำแหน่งซ้ำ (สูตร select2 ไม่คิด scrollTop จะทับช่อง)
                // dropdown ที่อยู่นอกกล่อง (ค่าเริ่มต้น = body) ต้องจัดตำแหน่งใหม่ตามช่องที่เลื่อนไป
                $parents.filter(function () { return !s2.$dropdown || !$.contains(this, s2.$dropdown[0]); })
                    .on('scroll.s2fix-' + s2.id, function () {
                        $(window).triggerHandler('scroll.' + s2.id); // ใช้ตัวจัดตำแหน่ง dropdown ของ select2 เอง
                    });
            }
        });
    </script>
    <script src="assets/vendor/libs/bootstrap-select/bootstrap-select.js"></script>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        /* พอถอดปุ่ม OK ออก ช่องว่างล่างที่ปุ่มเคยกินหายไป ข้อความเลยชิดขอบล่าง
           (ด้านบนไอคอนมี margin 2.5em แต่ล่างเหลือ ~1.5em) เติม padding ล่างให้สมดุลบน-ล่าง */
        .swal2-popup.swal2-no-ok-btn {
            padding-bottom: 2.5em;
        }
        /* กล่องที่มีแต่หัวข้อ ไม่มีข้อความรอง ให้หัวข้อมีที่หายใจด้านล่าง */
        .swal2-popup.swal2-no-ok-btn .swal2-title {
            margin-bottom: 0;
        }
    </style>

    <script>
        // แจ้งเตือน "สำเร็จ" ทั้งระบบ = กล่อง Swal กลางจอเหมือนเดิม แต่ไม่มีปุ่ม OK และปิดเองใน 2 วิ
        // Promise ยัง resolve เป็น isConfirmed:true เหมือนเดิม โค้ดเดิมที่ .then(...) reload/โหลดข้อมูลต่อจึงทำงานปกติ
        (function () {
            if (!window.Swal || Swal.__successToastPatched) return;
            Swal.__successToastPatched = true;

            var originalFire = Swal.fire.bind(Swal);
            var AUTO_CLOSE_MS = 2000;

            Swal.fire = function () {
                var args = Array.prototype.slice.call(arguments);
                var isPositional = typeof args[0] === 'string' || args[0] == null;
                var opts = isPositional ? { title: args[0], text: args[1], icon: args[2] } : args[0];

                // ปล่อยผ่านถ้าไม่ใช่ success หรือเป็นกล่องที่ผู้ใช้ต้อง "ตัดสินใจ" จริง ๆ
                // (เช่น success ที่ถามว่าจะพิมพ์ใบเสร็จไหม) หรือถูกตั้ง timer/toast มาเองแล้ว
                var eligible = opts && opts.icon === 'success' &&
                    !opts.showCancelButton && !opts.showDenyButton && !opts.input &&
                    !opts.toast && opts.timer == null;

                if (!eligible) return originalFire.apply(null, args);

                var userDidOpen = opts.didOpen;
                // ต่อ class เข้ากับ customClass เดิม (ถ้ามี) ไม่ให้ทับของที่หน้านั้นตั้งไว้
                var customClass = Object.assign({}, opts.customClass);
                customClass.popup = (customClass.popup ? customClass.popup + ' ' : '') + 'swal2-no-ok-btn';

                var autoOpts = Object.assign({}, opts, {
                    customClass: customClass,
                    showConfirmButton: false,
                    timer: AUTO_CLOSE_MS,
                    timerProgressBar: true,
                    didOpen: function (el) {
                        // ไม่ pause timer ตอน hover เพราะกล่อง success เป็น modal ใหญ่กลางจอ
                        // เคอร์เซอร์มักอยู่บนกล่องอยู่แล้ว จะทำให้ค้างไม่ปิด — ให้เดินครบเวลาแล้วปิดเสมอ
                        // didOpen เดิมบางที่เรียก Swal.getConfirmButton().focus() ซึ่งตอนนี้ไม่มีปุ่มแล้ว
                        if (typeof userDidOpen === 'function') {
                            try { userDidOpen(el); } catch (e) { /* ไม่ให้ล้มทั้งกล่อง */ }
                        }
                    }
                });

                return originalFire(autoOpts).then(function () {
                    return { isConfirmed: true, isDenied: false, isDismissed: false, value: true };
                });
            };
        })();
    </script>

    {{-- ===== พรีวิวไฟล์แนบสลิป (ทุกช่องแนบสลิปทั้งระบบ) =====
         จับด้วย event delegation ที่ document → ใช้ได้กับฟอร์มที่โหลดด้วย AJAX ด้วย ไม่ต้องผูกทีละหน้า / ไม่พึ่ง id
         ช่องแนบสลิปใหม่: ตั้ง name ตามรายการด้านล่าง หรือใส่ class "slip-input" --}}
    <style>
        /* ซ่อนพรีวิวแบบเก่าที่วางติดกับ input (id ซ้ำกันหลายฟอร์ม เช่น preview1) — ใช้การ์ดพรีวิวกลางแทน */
        :is(input[type=file][name*="evidence_of_money_transfer"], input[type=file][name="slip"], input[type=file][name="proof_of_payment"], input[type=file][name="payment_voucher"], input[type=file]#evidence_d, input[type=file]#evidence_r, input[type=file].slip-input) + .preview-container,
        :is(input[type=file][name*="evidence_of_money_transfer"], input[type=file][name="slip"], input[type=file][name="proof_of_payment"], input[type=file][name="payment_voucher"], input[type=file]#evidence_d, input[type=file]#evidence_r, input[type=file].slip-input) + img {
            display: none !important;
        }
        .slip-preview { display: flex; align-items: center; gap: 12px; margin: 8px 0 4px; padding: 10px; border: 1px dashed #86efac; border-radius: 10px; background: #f0fdf4; max-width: 460px; }
        .slip-preview-thumb { width: 84px; height: 84px; border-radius: 8px; object-fit: cover; border: 1px solid #e5e7eb; background: #fff; cursor: zoom-in; flex-shrink: 0; }
        .slip-preview-file { display: flex; align-items: center; justify-content: center; font-size: 36px; color: #16a34a; cursor: pointer; }
        .slip-preview-info { min-width: 0; flex-grow: 1; }
        .slip-preview-name { font-weight: 600; color: #2f3349; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .slip-preview-size { font-size: .8rem; color: #6b7280; margin-bottom: 6px; }
        .slip-preview-actions { display: flex; flex-wrap: wrap; gap: 6px; }
        .slip-preview-overlay { position: fixed; inset: 0; z-index: 20000; background: rgba(15, 23, 42, .82); display: flex; align-items: center; justify-content: center; padding: 24px; cursor: zoom-out; }
        .slip-preview-overlay img { max-width: 100%; max-height: 100%; border-radius: 8px; box-shadow: 0 10px 40px rgba(0,0,0,.4); }
        .slip-preview-overlay-close { position: absolute; top: 16px; right: 20px; width: 40px; height: 40px; border: 0; border-radius: 50%; background: rgba(255,255,255,.18); color: #fff; font-size: 22px; display: flex; align-items: center; justify-content: center; }
    </style>
    <script>
        (function () {
            var SLIP_SELECTOR = [
                'input[type=file][name*="evidence_of_money_transfer"]',
                'input[type=file][name="slip"]',
                'input[type=file][name="proof_of_payment"]',
                'input[type=file][name="payment_voucher"]',
                'input[type=file]#evidence_d',
                'input[type=file]#evidence_r',
                'input[type=file].slip-input'
            ].join(',');

            function formatSize(bytes) {
                return bytes >= 1048576 ? (bytes / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(bytes / 1024)) + ' KB';
            }

            // วางการ์ดต่อจากพรีวิวเก่า (ถ้ามี) เพื่อไม่ให้ CSS "input + .preview-container" หลุด
            function anchorOf(input) {
                var next = input.nextElementSibling;
                return (next && (next.classList.contains('preview-container') || next.tagName === 'IMG')) ? next : input;
            }

            function removePreview(input) {
                if (input._slipPreviewUrl) { URL.revokeObjectURL(input._slipPreviewUrl); }
                if (input._slipPreview) { input._slipPreview.remove(); }
                input._slipPreview = null;
                input._slipPreviewUrl = null;
            }

            function openLarge(url) {
                var overlay = document.createElement('div');
                overlay.className = 'slip-preview-overlay';
                overlay.innerHTML = '<button type="button" class="slip-preview-overlay-close" aria-label="ปิด"><i class="ti ti-x"></i></button><img alt="สลิป">';
                overlay.querySelector('img').src = url;
                function close() { overlay.remove(); document.removeEventListener('keydown', onKey, true); }
                function onKey(e) { if (e.key === 'Escape') { e.stopPropagation(); close(); } }
                overlay.addEventListener('click', close);
                document.addEventListener('keydown', onKey, true);
                document.body.appendChild(overlay);
            }

            function renderPreview(input) {
                removePreview(input);
                var file = input.files && input.files[0];
                if (!file) { return; }

                var url = URL.createObjectURL(file);
                var isImage = /^image\//.test(file.type);
                var box = document.createElement('div');
                box.className = 'slip-preview';
                box.innerHTML =
                    (isImage ? '<img class="slip-preview-thumb" alt="พรีวิวสลิป">' : '<div class="slip-preview-thumb slip-preview-file"><i class="ti ti-file-text"></i></div>') +
                    '<div class="slip-preview-info">' +
                        '<div class="slip-preview-name"></div>' +
                        '<div class="slip-preview-size"></div>' +
                        '<div class="slip-preview-actions">' +
                            '<button type="button" class="btn btn-sm btn-label-primary" data-slip="view">' + (isImage ? '<i class="ti ti-zoom-in me-1"></i>ดูรูปใหญ่' : '<i class="ti ti-external-link me-1"></i>เปิดไฟล์') + '</button>' +
                            '<button type="button" class="btn btn-sm btn-label-danger" data-slip="clear"><i class="ti ti-trash me-1"></i>ลบไฟล์</button>' +
                        '</div>' +
                    '</div>';
                if (isImage) { box.querySelector('img').src = url; }
                box.querySelector('.slip-preview-name').textContent = file.name;
                box.querySelector('.slip-preview-size').textContent = formatSize(file.size);

                box.addEventListener('click', function (e) {
                    var btn = e.target.closest('[data-slip]');
                    if (btn && btn.dataset.slip === 'clear') {
                        input.value = '';
                        input.dispatchEvent(new Event('change', { bubbles: true })); // ให้ JS เดิมของหน้า (ถ้ามี) รับรู้ด้วย
                        return;
                    }
                    if (btn || e.target.closest('.slip-preview-thumb')) {
                        if (isImage) { openLarge(url); } else { window.open(url, '_blank'); }
                    }
                });

                var anchor = anchorOf(input);
                anchor.parentNode.insertBefore(box, anchor.nextSibling);
                input._slipPreview = box;
                input._slipPreviewUrl = url;
            }

            document.addEventListener('change', function (e) {
                if (e.target.matches && e.target.matches(SLIP_SELECTOR)) { renderPreview(e.target); }
            });

            // ล้างพรีวิวเมื่อฟอร์มถูก reset หรือปิด modal แล้ว input ว่าง (กันพรีวิวค้างของรายการก่อน)
            function syncWithin(root) {
                if (!root || !root.querySelectorAll) { return; }
                root.querySelectorAll(SLIP_SELECTOR).forEach(function (input) {
                    if (!(input.files && input.files.length)) { removePreview(input); }
                });
            }
            document.addEventListener('reset', function (e) { setTimeout(function () { syncWithin(e.target); }, 0); }, true);
            document.addEventListener('hidden.bs.modal', function (e) { syncWithin(e.target); });
        })();
    </script>

    {{-- ตัวดูรูป/สลิปกลาง (openImageViewer / openReceiptSlip) — เปิดในหน้าเดิม ไม่เปิดแท็บใหม่ --}}
    @include('partials.slip-lightbox')

    <script src="../../assets/vendor/js/dropdown-hover.js"></script>

    {{-- <script src="assets/vendor/libs/sweetalert2/sweetalert2.js"></script>

    <script src="assets/js/extended-ui-sweetalert2.js"></script> --}}

    <!-- Main JS -->
    <script src="assets/js/main.js"></script>
    {{-- ดาวน์โหลดใบเสร็จเป็น PDF จากหน้าที่เบราว์เซอร์เรนเดอร์ (เหมือนหน้าพิมพ์) — downloadReceiptPdf() --}}
    <script src="{{ asset('assets/js/receipt-pdf-download.js') }}"></script>
    {{-- ช่องที่อยู่ทุกฟอร์ม (select ref_province_id/ref_district_id/ref_subdistrict_id + zipcode) → พิมพ์ค้นหา ตำบล » อำเภอ » จังหวัด » รหัสไปรษณีย์ แล้วเติมให้ครบ --}}
    <script src="{{ asset('assets/js/address-autocomplete.js') }}?v=5"></script>

    <!-- Page JS -->
    <!-- <script src="assets/js/dashboards-crm.js"></script> -->
    <script src="assets/js/forms-selects.js"></script>
    {{-- <script src="assets/js/forms-pickers.js"></script> --}}
    
    <script>
            get_summary_menu()
            function get_summary_menu(){
                $.ajax({
                    type: "GET",
                    url: "get-summary-menu",
                    success: function(data) {
                        $("#countBill").html(data.overdue_bill);
                        $("#countBookingRoom").html(data.booking_room);
                    }
                });
            }

    </script>
    <script>
        // ───────── ปฏิทินมาตรฐานทั้งระบบ ─────────
        // <input type="date"> ใช้ปฏิทินของเบราว์เซอร์ (หน้าตาไม่เหมือนกันทุกเครื่อง/ไม่ตรงธีม)
        // → แปลงเป็น bootstrap-datepicker ชุดเดียวกับช่องวันที่อื่นในระบบ แสดงผล dd/mm/yyyy
        // ค่าที่ส่ง backend ยังเป็น yyyy-mm-dd เหมือนเดิม โดยย้าย name ไปไว้ที่ hidden input คู่กัน
        // คลาสที่ไม่ใช่คลาสจัดหน้าตา (เช่น .p_search ที่ JS วนอ่าน name/val) ย้ายไป hidden ด้วย
        // ไม่งั้นตัวกรองจะได้ค่า dd/mm/yyyy แล้ว query พัง
        (function () {
            var STYLE_CLASS = /^(form-|input-|w-|h-|m[btxyse]?-|p[btxyse]?-|text-|is-|d-|flex-|border|rounded|shadow|bg-|col-)/;

            function toDisplay(iso) {
                var m = /^(\d{4})-(\d{2})-(\d{2})/.exec(iso || '');
                return m ? m[3] + '/' + m[2] + '/' + m[1] : '';
            }
            function toIso(text) {
                var m = /^(\d{1,2})\/(\d{1,2})\/(\d{4})$/.exec((text || '').trim());
                return m ? m[3] + '-' + ('0' + m[2]).slice(-2) + '-' + ('0' + m[1]).slice(-2) : '';
            }
            function sync(el) {
                if (el && el.dateMirror) { el.dateMirror.value = toIso(el.value); }
            }

            window.initDateInputs = function (root) {
                if (!window.jQuery || !jQuery.fn.datepicker) { return; }

                jQuery(root || document).find('input[type="date"]').each(function () {
                    var $visible = jQuery(this);
                    if ($visible.data('dateConverted')) { return; }
                    $visible.data('dateConverted', true);

                    var iso    = $visible.val();
                    var name   = $visible.attr('name');
                    var locked = $visible.prop('readonly') || $visible.prop('disabled');

                    $visible.attr('type', 'text').attr('autocomplete', 'off').val(toDisplay(iso));
                    if (!$visible.attr('placeholder')) { $visible.attr('placeholder', 'dd/mm/yyyy'); }

                    if (name) {
                        var keep = [], move = [];
                        jQuery.each(($visible.attr('class') || '').split(/\s+/), function (i, c) {
                            if (c) { (STYLE_CLASS.test(c) ? keep : move).push(c); }
                        });
                        var $hidden = jQuery('<input type="hidden">').attr('name', name).val(iso);
                        if (move.length) { $hidden.addClass(move.join(' ')); }
                        $visible.removeAttr('name').attr('class', keep.join(' ')).after($hidden);
                        this.dateMirror = $hidden[0];
                    }

                    if (locked) { return; } // ช่องอ่านอย่างเดียว แค่โชว์เป็น dd/mm/yyyy ไม่ต้องมีปฏิทิน

                    var $modal = $visible.closest('.modal');
                    $visible.datepicker({
                        format: 'dd/mm/yyyy',
                        autoclose: true,
                        todayHighlight: true,
                        // อยู่ใน modal ต้องวางปฏิทินไว้ใน modal ไม่งั้น focus trap ของ bootstrap ดึงโฟกัสกลับ กดเลือกวันไม่ได้
                        container: $modal.length ? $modal : 'body'
                    }).on('changeDate clearDate', function () {
                        // datepicker ยิง changeDate ก่อน change เสมอ → sync ตรงนี้ onchange เดิมจึงอ่านค่าใหม่ทัน
                        sync(this);
                    });
                });
            };

            // กรณีพิมพ์เอง: ดัก change ที่ document แบบ capture เพื่อให้ sync ก่อน onchange ของช่องนั้น
            document.addEventListener('change', function (e) { sync(e.target); }, true);

            jQuery(function () { window.initDateInputs(document); });
            jQuery(document).ajaxComplete(function () { window.initDateInputs(document); });
        })();

        // ───────── ไอคอนปฏิทินในช่องวันที่ (ลูกค้าขอ 04/12/2569) ─────────
        // ช่องวันที่แต่ละหน้าผูก datepicker เองหลายแบบ (#transfer_date, .datepicker, ...) → ไม่ไล่แก้ทีละหน้า
        // แต่สแกนหา input ที่มี datepicker ผูกอยู่จริง แล้วใส่ class dp-icon (CSS ใน inc_header วาดไอคอนด้านขวา)
        // ช่องเดือน (month-display) มีไอคอนของตัวเองแล้ว / ช่อง disabled / ช่องที่อยู่ใน input-group ที่มีไอคอนปฏิทินอยู่แล้ว → ข้าม
        (function ($) {
            if (!$) { return; }
            function markDateIcons() {
                $('input:not(.dp-icon):not(.month-display)').each(function () {
                    var $el = $(this);
                    if (!$el.data('datepicker') || this.disabled) { return; }
                    if ($el.closest('.input-group').find('[class*="calendar"]').length) { return; }
                    $el.addClass('dp-icon');
                });
            }
            var timer = null;
            function scheduleMark() { clearTimeout(timer); timer = setTimeout(markDateIcons, 60); }
            $(window).on('load', scheduleMark);
            $(function () { scheduleMark(); setTimeout(markDateIcons, 800); });
            $(document).ajaxComplete(scheduleMark)
                       .on('shown.bs.modal shown.bs.tab', scheduleMark)
                       .on('click', scheduleMark); // ปุ่มเพิ่มแถวที่สร้างช่องวันที่ใหม่
        })(window.jQuery);
    </script>
    <script>
        // ───────── ตัวเลือกเดือนมาตรฐานทั้งระบบ (สรุปประชุม 03/12/2569) ─────────
        // <input type="month"> ของเบราว์เซอร์: บางเบราว์เซอร์ไม่มีปฏิทิน (Firefox/Safari) + ปฏิทินเล็ก
        // → ซ่อนช่องเดิมไว้ (name/id/class/onchange เดิมอยู่ครบ ค่ายังเป็น yyyy-mm) แล้ววางช่องแสดง "ธันวาคม 2026" + ปฏิทินโหมดเดือนขนาดใหญ่แทน
        // เลือกเดือน → เขียนค่าลงช่องเดิมแล้วยิง change (onchange เดิมทำงานเหมือนเดิม)
        // โค้ดเดิมที่ตั้งค่าเอง ($(el).val('2026-11') / el.value = ...) → ช่องแสดงอัปเดตตามอัตโนมัติ
        (function ($) {
            var desc = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value');
            var STYLE_CLASS = /^(form-|input-|w-|h-|m[btxyse]?-|p[btxyse]?-|text-|d-|flex-|border|rounded|shadow|bg-|col-)/;

            function toDate(ym) {
                var m = /^(\d{4})-(\d{2})$/.exec(ym || '');
                return m ? new Date(+m[1], +m[2] - 1, 1) : null;
            }
            function toYm(d) {
                return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2);
            }

            window.initMonthInputs = function (root) {
                if (!$ || !$.fn.datepicker) { return; }
                $(root || document).find('input[type="month"]').each(function () {
                    var orig = this;
                    if (orig._monthDisplay) { return; }

                    var $show = $('<input type="text" readonly class="month-display" autocomplete="off">');
                    $.each((orig.className || '').split(/\s+/), function (i, c) {
                        if (c && STYLE_CLASS.test(c)) { $show.addClass(c); }
                    });
                    if (orig.getAttribute('style')) { $show.attr('style', orig.getAttribute('style')); }
                    $show.attr('placeholder', 'เลือกเดือน');
                    $(orig).after($show).hide();
                    orig._monthDisplay = $show[0];

                    var locked = orig.disabled || orig.readOnly;
                    if (locked) { $show.addClass('month-display-locked'); } // ไม่แสดงไอคอนปฏิทิน (กดเลือกไม่ได้)
                    var $modal = $show.closest('.modal');
                    var opts = {
                        language: 'th-month', format: 'MM yyyy',
                        startView: 1, minViewMode: 1, maxViewMode: 2,
                        autoclose: true, orientation: 'bottom left',
                        container: $modal.length ? $modal : 'body'
                    };
                    var max = toDate(orig.getAttribute('max')), min = toDate(orig.getAttribute('min'));
                    if (max) { opts.endDate = max; }
                    if (min) { opts.startDate = min; }

                    var TH = $.fn.datepicker.dates['th-month'].months;
                    function refresh() {
                        var d = toDate(desc.get.call(orig));
                        if (!locked && $show.data('datepicker')) {
                            if (d) { $show.datepicker('update', d); } else { $show.datepicker('update', ''); }
                        } else {
                            $show.val(d ? TH[d.getMonth()] + ' ' + d.getFullYear() : '');
                        }
                    }

                    // จับการตั้งค่าจากโค้ดเดิม → อัปเดตช่องแสดง
                    Object.defineProperty(orig, 'value', {
                        configurable: true,
                        get: function () { return desc.get.call(orig); },
                        set: function (v) { desc.set.call(orig, v); refresh(); }
                    });

                    if (!locked) {
                        $show.datepicker(opts);
                        var dp = $show.data('datepicker');
                        if (dp && dp.picker) { dp.picker.addClass('dp-month-wide'); }
                    }
                    refresh();

                    $show.on('changeDate', function (e) {
                        if (!e.date) { return; }
                        var ym = toYm(e.date);
                        if (ym === desc.get.call(orig)) { return; }
                        desc.set.call(orig, ym);
                        orig.dispatchEvent(new Event('input', { bubbles: true }));
                        orig.dispatchEvent(new Event('change', { bubbles: true }));
                    });
                });
            };

            $(function () { window.initMonthInputs(document); });
            $(document).ajaxComplete(function () { window.initMonthInputs(document); });
        })(window.jQuery);

        // ───────── กันปฏิทิน "ไม่ขึ้น" ─────────
        // หลายหน้า init ปฏิทินด้วย id (ถ้ามี id ซ้ำ ได้แค่ช่องแรก), init หลังโหลด AJAX ด้วย setTimeout 2 วิ,
        // หรือบางช่องไม่ได้ init เลย → ตอนคลิก/โฟกัสช่องวันที่ที่ยังไม่มีปฏิทิน ให้สร้างให้ทันที (dd/mm/yyyy)
        (function ($) {
            var DATE_FIELD = [
                'input.datepicker', 'input.datepicker-checkin', 'input.datepicker-reserve',
                'input.dp-pay', 'input.rbp-date', 'input.obp-date',
                'input[id^="bs-datepicker"]', 'input[id^="transfer_date"]', 'input[id^="payment_date"]',
                'input[id^="contract_date"]', 'input[id^="contract_end_date"]', 'input[id^="deduction_booking_date"]',
                'input#move_out_date',
                'input[name="payment_date"]', 'input[name="payment_date2"]',
                'input[name$="[payment_date]"]', 'input[name$="[payment_date2]"]',
                'input[name="date_stay"]', 'input[name="work_start_date"]', 'input[name="booking_date"]',
                'input[placeholder="dd/mm/yyyy"]', 'input[placeholder="วัน/เดือน/ปี"]'
            ].join(',');

            function ensure(e) {
                var el = e.target;
                if (!$ || !$.fn.datepicker || !el || !el.matches) { return; }
                if (el.type !== 'text' || el.readOnly || el.disabled) { return; }
                if (el.classList.contains('month-display') || !el.matches(DATE_FIELD)) { return; }
                var $el = $(el);
                if ($el.data('datepicker')) { return; }
                $el.attr('autocomplete', 'off').datepicker({ format: 'dd/mm/yyyy', autoclose: true, todayHighlight: true });
                $el.datepicker('show');
            }
            document.addEventListener('focusin', ensure, true);
            document.addEventListener('click', ensure, true);
        })(window.jQuery);
    </script>

    {{-- บังคับแนบสลิปทั้งระบบ — ช่องทางชำระเงินที่มีช่องแนบสลิป (โอนเงิน=2 / บัตรเครดิต=3 / Agoda=4) ต้องแนบไฟล์ก่อนบันทึก
         ตั้ง required ให้ช่องสลิปเฉพาะตอนที่ช่องแสดงอยู่และช่องทางที่เลือกเป็น 2/3/4 (ช่องทางอื่น/ช่องถูกซ่อน = ไม่บังคับ)
         ดักแบบ capture ที่ document → ทำงานก่อน handler ของปุ่มบันทึก และใช้ได้กับ partial ที่โหลดด้วย AJAX
         ต้องอยู่ก่อนสคริปต์ skipHiddenRequired ด้านล่าง (listener ทำงานตามลำดับที่ผูก) --}}
    <script>
        (function () {
            var SLIP = 'input[type=file][name*="evidence_of_money_transfer"]';
            var MSG  = 'กรุณาแนบสลิป / หลักฐานการชำระเงิน';

            function isHidden(el) {
                return el.offsetParent === null && !el.getClientRects().length;
            }

            // ฟอร์มเดียวกับช่องสลิปเลือกช่องทาง โอนเงิน(2) / บัตรเครดิต(3) อยู่หรือไม่
            // ชื่อ radio ต่างกันแต่ละหน้า (payment_channel, move_out_payment_channel, insert_single[payment_channel] ฯลฯ)
            // ฟอร์มที่ไม่มีตัวเลือกช่องทางเลย = ถือว่าต้องแนบเมื่อช่องแสดงอยู่
            function slipChannelSelected(el) {
                var fields = (el.form || document).querySelectorAll('input[type=radio][name*="payment_channel"]');
                if (!fields.length) { return true; }
                for (var i = 0; i < fields.length; i++) {
                    if (fields[i].checked && (fields[i].value === '2' || fields[i].value === '3' || fields[i].value === '4' || fields[i].value === '5' || fields[i].value === '6')) { return true; } // 4-6 = Agoda / Expedia / Airbnb
                }
                return false;
            }

            function syncSlipRequired() {
                var list = document.querySelectorAll(SLIP);
                for (var i = 0; i < list.length; i++) {
                    var el = list[i];
                    // data-existing-slips = จำนวนสลิปเดิมที่ยังเก็บไว้ (ฟอร์มแก้ไข) → มีแล้ว ไม่ต้องแนบใหม่
                    var need = !el.disabled && !isHidden(el) && slipChannelSelected(el) && !(parseInt(el.dataset.existingSlips || '0', 10) > 0);
                    el.required = need;
                    el.setCustomValidity(need && !el.files.length ? MSG : '');
                }
            }
            window.syncSlipRequired = syncSlipRequired;

            document.addEventListener('click', syncSlipRequired, true);
            document.addEventListener('change', syncSlipRequired, true);
            document.addEventListener('submit', syncSlipRequired, true);
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') { syncSlipRequired(); }
            }, true);
        })();
    </script>

    {{-- ลูกค้าคำนำหน้า "บริษัท" ไม่บังคับกรอกเลขบัตรประชาชน — ปลด required ของช่อง id_card_number ในฟอร์มเดียวกัน
         เลือกคำนำหน้าอื่นกลับมาก็คืน required ให้ (จำไว้ใน data-idcard-required) ครอบคลุมฟอร์มที่โหลดผ่าน AJAX ด้วย --}}
    <script>
        (function () {
            var COMPANY = 'บริษัท';

            function syncIdCardRequired() {
                var list = document.querySelectorAll('input[name="id_card_number"]');
                for (var i = 0; i < list.length; i++) {
                    var el = list[i];
                    if (el.dataset.idcardRequired === undefined) {
                        if (!el.required) { continue; } // ช่องที่ไม่ได้บังคับอยู่แล้ว ไม่ต้องยุ่ง
                        el.dataset.idcardRequired = '1';
                    }
                    var prefix = (el.form || document).querySelector('select[name="prefix"]');
                    var need = !(prefix && prefix.value === COMPANY);
                    el.required = need;

                    // เครื่องหมาย * (span.text-danger อยู่ในกล่องเดียวกับช่อง — ทั้งใน label และต่อท้าย label)
                    var marks = el.parentElement ? el.parentElement.querySelectorAll('.text-danger') : [];
                    for (var m = 0; m < marks.length; m++) {
                        if (marks[m].textContent.trim() === '*') { marks[m].style.display = need ? '' : 'none'; }
                    }
                }
            }
            window.syncIdCardRequired = syncIdCardRequired;

            // ฟอร์มจองตั้งค่าเริ่มต้นคำนำหน้าเป็น "บริษัท" → ต้อง sync ตั้งแต่โหลดหน้า และหลังโหลด partial ผ่าน AJAX
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', syncIdCardRequired);
            } else {
                syncIdCardRequired();
            }
            if (window.jQuery) {
                jQuery(document).ajaxComplete(function () { setTimeout(syncIdCardRequired, 0); });
            }

            document.addEventListener('change', function (e) {
                if (e.target && e.target.name === 'prefix') { syncIdCardRequired(); }
            }, true);
            document.addEventListener('click', syncIdCardRequired, true);
            document.addEventListener('submit', syncIdCardRequired, true);
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') { syncIdCardRequired(); }
            }, true);
        })();
    </script>

    {{-- กันอาการ "กดบันทึกแล้วเงียบ" — ช่อง required ที่ถูกซ่อนอยู่ทำให้ฟอร์มไม่ผ่าน validate
         แต่เบราว์เซอร์แสดง tooltip ไม่ได้ (โฟกัสช่องที่ซ่อนไม่ได้) ผู้ใช้จึงเห็นแค่ปุ่มกดแล้วไม่มีอะไรเกิดขึ้น
         วิธีแก้: ก่อนฟอร์มจะถูก validate ให้ข้ามช่องที่มองไม่เห็นไปเลย แล้วบันทึกด้วยข้อมูลที่แสดงอยู่
         ดักแบบ capture ที่ document จึงครอบคลุมทุกฟอร์มในระบบโดยไม่ต้องแก้ทีละหน้า --}}
    <script>
        (function () {
            function isHidden(el) {
                return el.offsetParent === null && !el.getClientRects().length;
            }

            // ถอด required ของช่องที่ซ่อนอยู่ชั่วคราว แล้วคืนค่าให้หลัง validate เสร็จ (DOM จะได้ไม่เพี้ยน)
            function skipHiddenRequired(form) {
                if (!form || !form.querySelectorAll) { return; }

                var relaxed = [];
                var list = form.querySelectorAll('[required]');
                for (var i = 0; i < list.length; i++) {
                    var el = list[i];
                    if (el.type !== 'hidden' && isHidden(el)) {
                        el.required = false;
                        relaxed.push(el);
                    }
                }
                if (!relaxed.length) { return; }

                setTimeout(function () {
                    for (var i = 0; i < relaxed.length; i++) { relaxed[i].required = true; }
                }, 0);
            }

            // กดปุ่ม submit: capture ทำงานก่อน default action เบราว์เซอร์จึง validate หลังเราถอด required แล้ว
            document.addEventListener('click', function (e) {
                var el = e.target;
                var btn = el && el.closest ? el.closest('button, input[type="submit"], input[type="image"]') : null;
                if (!btn) { return; }

                var type = (btn.getAttribute('type') || (btn.tagName === 'BUTTON' ? 'submit' : '')).toLowerCase();
                if (type !== 'submit' && type !== 'image') { return; }

                skipHiddenRequired(btn.form || (btn.closest ? btn.closest('form') : null));
            }, true);

            // กด Enter ในช่องกรอก = implicit submission
            document.addEventListener('keydown', function (e) {
                if (e.key !== 'Enter' || !e.target || !e.target.form) { return; }
                skipHiddenRequired(e.target.form);
            }, true);

            // ฟอร์มที่ถูก submit ด้วย JS
            document.addEventListener('submit', function (e) { skipHiddenRequired(e.target); }, true);
        })();
    </script>

    {{-- ===== ทั้งโปรเจ็คไม่แบ่งหน้า → ซ่อนช่อง "Show [จำนวนแถว]" (select name="limit") ทุกหน้า =====
         server ไม่ใช้ค่า limit แล้ว (Controller::NO_PAGINATE_LIMIT) ; ซ่อนเฉพาะ select + ป้าย "Show" ไม่แตะปุ่มอื่นในแถวเดียวกัน --}}
    <style>select[name="limit"] { display: none !important; }</style>
    <script>
        (function () {
            document.querySelectorAll('select[name="limit"]').forEach(function (sel) {
                var parent = sel.parentElement;
                // แบบ <label>Show <select></label> → ซ่อนทั้ง label (และกล่อง dataTables_length ถ้ามี)
                if (parent && parent.tagName === 'LABEL') {
                    var box = parent.closest('.dataTables_length');
                    (box || parent).style.display = 'none';
                    return;
                }
                // แบบ <label>Show</label><select> / ข้อความ "entries" ข้าง ๆ → ซ่อนป้ายที่อยู่ติดกัน
                [sel.previousElementSibling, sel.nextElementSibling].forEach(function (el) {
                    if (el && /^(show|แสดง|entries|รายการ)$/i.test((el.textContent || '').trim())) {
                        el.style.display = 'none';
                    }
                });
            });
        })();
    </script>

    {{-- ===== หัวเรื่องของหน้า (ทั้งโปรเจ็ค) =====
         หา h4 หัวเรื่องแรกของหน้า (h4 ที่มีไอคอน i.tf-icons อยู่ใน .container-p-y และไม่อยู่ใน modal)
         แล้วติด class .page-title-main ให้ (ไอคอนกรอบเขียว + ตัวอักษรกรมท่า) — "คงไว้ในเนื้อหาที่เดิม"
         (2026-11-21 ผู้ใช้ขอเอาลงจาก navbar; เดิมย้ายขึ้น #navbar-page-title — ถ้าจะกลับไปแบบเดิม ใช้ SHOW_IN_NAVBAR = true) --}}
    <style>
        .navbar-page-title { display: flex; align-items: center; min-width: 0; }
        .navbar-page-title h4 { margin: 0 !important; font-size: 1.25rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; display: flex; align-items: center; gap: .4rem; }
        .navbar-page-title h4 i { font-size: 1.6rem !important; }
        /* ให้หัวเรื่องเด่นขึ้น (ผู้ใช้ขอ): ตัวอักษรสีกรมท่าแบบโลโก้ + ไอคอนในกรอบสีเขียวอมฟ้า (สีหลักของระบบ) */
        .navbar-page-title h4, h4.page-title-main { color: #26495c !important; font-weight: 700; gap: .6rem; font-size: 1.45rem; display: flex; align-items: center; }
        .navbar-page-title h4 > i.tf-icons, h4.page-title-main > i.tf-icons {
            display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;
            width: 2.4rem; height: 2.4rem; border-radius: .6rem;
            background: linear-gradient(135deg, #54BAB9 0%, #3f9d9c 100%);
            color: #fff !important; font-size: 1.35rem !important;
            box-shadow: 0 3px 8px rgba(84, 186, 185, .45);
        }
        /* หัวเรื่องบนพื้นหลัง: ห่างการ์ดด้านล่างพอดี ๆ (h4 เดิมมี mb-0 จึงต้อง !important) */
        h4.page-title-main.page-title-standalone { margin: .25rem 0 1.25rem !important; }
    </style>
    <script>
        (function () {
            var slot = document.getElementById('navbar-page-title');
            var content = document.querySelector('.content-wrapper .container-p-y');
            if (!content) { return; }

            var h4 = null;
            var list = content.querySelectorAll('h4');
            for (var i = 0; i < list.length; i++) {
                if (list[i].closest('.modal')) { continue; }
                if (!list[i].querySelector(':scope > i.tf-icons')) { continue; }
                h4 = list[i];
                break;
            }
            if (!h4) { return; }

            // ซ่อนกล่องเดิมที่ว่างลงหลังย้ายหัวเรื่องออก (ไล่ขึ้นไปจนเจอกล่องที่ยังมีเนื้อหา)
            var MEANINGFUL = 'input,select,textarea,button,a,img,canvas,svg,table,iframe,video,[id]';
            function isEmpty(el) {
                return el.textContent.trim() === '' && !el.querySelector(MEANINGFUL);
            }
            function hideEmptied(parent) {
                while (parent && parent !== content && isEmpty(parent)) {
                    var up = parent.parentElement;
                    parent.style.display = 'none';
                    parent = up;
                }
            }

            var SHOW_IN_NAVBAR = false; // false = หัวเรื่องอยู่บนพื้นหลังด้านบนเนื้อหา (แบบหน้าผังห้อง) ทุกหน้า
            if (!SHOW_IN_NAVBAR) {
                h4.classList.add('page-title-main', 'page-title-standalone');

                // ย้ายหัวเรื่องไปไว้บนสุดของเนื้อหา (บนพื้นหลัง) ทุกหน้า — ตำแหน่งเดียวกันหมด
                if (content.firstElementChild !== h4) {
                    var oldParent = h4.parentElement;
                    content.insertBefore(h4, content.firstChild);
                    hideEmptied(oldParent);
                }

                // ระยะหัวเรื่อง → สิ่งแรกที่ "มองเห็น" ด้านล่าง = TITLE_GAP เท่ากันทุกหน้า (ต้นแบบ: หน้าเลือกรอบจดมิเตอร์)
                //   วัดจากตำแหน่งจริง: ข้ามกล่องโปร่งใส (padding เปล่า) และ .row gutter (margin ติดลบ) ลงไปหาการ์ด/ตาราง/ช่องกรอกตัวแรก
                var TITLE_GAP = 20;
                function isShown(el) { return !!(el.offsetWidth || el.offsetHeight || el.getClientRects().length); }
                function isPainted(el) {
                    var cs = window.getComputedStyle(el);
                    var bg = cs.backgroundColor;
                    var hasBg = bg && bg !== 'transparent' && !/rgba\(\s*0,\s*0,\s*0,\s*0\s*\)/.test(bg);
                    var hasBorder = parseFloat(cs.borderTopWidth) > 0 && cs.borderTopStyle !== 'none';
                    return hasBg || hasBorder || cs.boxShadow !== 'none';
                }
                function hasOwnText(el) {
                    for (var n = el.firstChild; n; n = n.nextSibling) {
                        if (n.nodeType === 3 && n.textContent.trim() !== '') { return true; }
                    }
                    return false;
                }
                function visualTop(el, depth) {
                    if (depth > 8 || isPainted(el) || hasOwnText(el) || /^(INPUT|SELECT|TEXTAREA|BUTTON|IMG|CANVAS|SVG|TABLE|IFRAME|VIDEO)$/i.test(el.tagName)) {
                        return el.getBoundingClientRect().top;
                    }
                    var best = null;
                    for (var c = el.firstElementChild; c; c = c.nextElementSibling) {
                        if (!isShown(c) || /^(SCRIPT|STYLE|LINK|TEMPLATE)$/i.test(c.tagName)) { continue; }
                        var t = visualTop(c, depth + 1);
                        if (best === null || t < best) { best = t; }
                    }
                    return best === null ? el.getBoundingClientRect().top : best;
                }
                function fixTitleGap() {
                    var next = h4.nextElementSibling;
                    while (next && (!isShown(next) || /^(SCRIPT|STYLE|LINK|TEMPLATE)$/i.test(next.tagName))) { next = next.nextElementSibling; }
                    if (!next) { return; }
                    var gap = visualTop(next, 0) - h4.getBoundingClientRect().bottom;
                    var mb = parseFloat(window.getComputedStyle(h4).marginBottom) || 0;
                    var want = Math.max(-60, mb + (TITLE_GAP - gap));
                    if (Math.abs(want - mb) > 0.5) { h4.style.setProperty('margin-bottom', want + 'px', 'important'); }
                }
                fixTitleGap();
                window.addEventListener('load', fixTitleGap); // ฟอนต์/รูปโหลดเสร็จแล้ววัดซ้ำอีกครั้ง
                return;
            }
            if (!slot || slot.children.length) { return; }

            var parent = h4.parentElement;
            slot.appendChild(h4);
            h4.className = (h4.className || '').replace(/\bmb-\d\b/g, '');
            hideEmptied(parent);
        })();
    </script>

@if (Auth::check())
    {{-- แจ้งเตือนลอย + notiAction()/syncNotiEquipment() กลาง ทุกหน้า — แผงลอยโผล่เฉพาะช่างซ่อม / ธุรการ / เจ้าของ (ตำแหน่งอื่น alerts คืน 0 รายการ) --}}
    @include('partials.notificate-alerts')
@endif

{{-- สิทธิ์การเข้าถึง (App\Support\Perm / middleware perm) — AJAX ที่โดนปิดสิทธิ์ได้ 403 {permission:true}
     เด้ง Swal "ไม่มีสิทธิ์" ทับ Swal "เกิดข้อผิดพลาด" ของหน้านั้น ; เข้าหน้าที่ไม่มีสิทธิ์ → ถูกพามาหน้าแรกที่มีสิทธิ์แบบเงียบ (ไม่เด้งแจ้งเตือน) --}}
<script>
    jQuery(document).ajaxError(function (e, xhr) {
        if (xhr.status !== 403 || !xhr.responseJSON || !xhr.responseJSON.permission) return;
        setTimeout(function () {
            if (window.Swal) Swal.fire('ไม่มีสิทธิ์', xhr.responseJSON.message || 'คุณไม่มีสิทธิ์ใช้งานส่วนนี้', 'warning');
        }, 0);
    });
</script>

{{-- ปุ่ม Excel ทุกหน้า: ถาม "เฉพาะสาขานี้ / ทั้งโครงการ" เมื่อสาขาอยู่ในโครงการ (ตั้งค่าหอพัก > ข้อมูลหอพัก) --}}
@include('partials.export-scope')
