{{--
    กล่อง "ดึงข้อมูลจากผู้เช่าเก่า" — include ไว้บนสุดของส่วนข้อมูลส่วนตัว (เป็น col-12 ใน row ของฟอร์ม)
      กรอกเลขบัตรประชาชน/Passport ในกล่องนี้ → กด "ค้นหา" / Enter เท่านั้น (ไม่ค้นอัตโนมัติระหว่างพิมพ์) → GET room/renter-lookup
      เจอ = การ์ดผู้เช่าเดิม + สถานะ (เช่าอยู่/เคยเช่า) → "ใช้ข้อมูลนี้" เติม เลขบัตร คำนำหน้า ชื่อ นามสกุล เบอร์ ที่อยู่ วันเกิด
      บัญชีดำ = การ์ดสีแดง ไม่มีปุ่มเติมข้อมูล
    ช่องค้นหาไม่มี name → ไม่ถูกส่งไปกับฟอร์ม
    JS ใช้ event delegation ที่ document (ไม่ขึ้นกับลำดับโหลด jQuery / ฟอร์มที่โหลดทีหลัง)
    ใช้ใน: จองรายเดือน / จองรายวัน (เลขบัตรเก็บใน hidden) / walk-in รายวัน / เข้าพัก
--}}
<div class="col-12">
    <div class="rl-wrap">
        <div class="rl-bar">
            <div class="rl-bar-icon"><i class="ti ti-user-search"></i></div>
            <div class="rl-bar-text">
                <div class="rl-bar-title">ดึงข้อมูลจากผู้เช่าเก่า</div>
                <div class="rl-bar-sub">ลูกค้าเคยเช่า/เช่าอยู่? กรอกเลขบัตรประชาชนหรือ Passport แล้วกดค้นหา ระบบจะเติมข้อมูลด้านล่างให้</div>
            </div>
            <div class="input-group rl-bar-input">
                <input type="text" class="form-control rl-q" placeholder="เลขบัตรประชาชน / Passport" autocomplete="off">
                <button type="button" class="btn btn-info rl-search"><i class="ti ti-search me-1"></i> ค้นหา</button>
            </div>
        </div>
        <div class="rl-result"></div>
    </div>
</div>

@once
<style>
    .rl-wrap { border: 1px dashed rgba(0,186,209,.55); background: rgba(0,207,232,.05); border-radius: 10px; padding: 12px 14px; }
    .rl-bar { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
    .rl-bar-icon { width: 40px; height: 40px; border-radius: 10px; background: rgba(0,207,232,.16); color: #00a5bb; display: flex; align-items: center; justify-content: center; font-size: 22px; flex-shrink: 0; }
    .rl-bar-text { flex: 1 1 260px; min-width: 0; }
    .rl-bar-title { font-weight: 600; color: #4b465c; }
    .rl-bar-sub { font-size: 12.5px; color: #8b8a93; }
    .rl-bar-input { flex: 0 1 380px; }
    .rl-result:not(:empty) { margin-top: 10px; }
    .rl-card { border-radius: 10px; padding: 12px 14px; display: flex; gap: 12px; align-items: flex-start; background: #fff; }
    .rl-card.found { border: 1px solid rgba(0,207,232,.45); }
    .rl-card.done { border: 1px solid rgba(40,199,111,.45); background: rgba(40,199,111,.06); }
    .rl-card.black { border: 1px solid rgba(234,84,85,.5); background: rgba(234,84,85,.06); }
    .rl-icon { width: 38px; height: 38px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 20px; }
    .found .rl-icon { background: rgba(0,207,232,.16); color: #00a5bb; }
    .done .rl-icon { background: rgba(40,199,111,.16); color: #28c76f; }
    .black .rl-icon { background: rgba(234,84,85,.16); color: #ea5455; }
    .rl-title { font-size: 12.5px; color: #8b8a93; }
    .rl-name { font-weight: 600; color: #4b465c; font-size: 15px; }
    .rl-meta { font-size: 13px; color: #6f6b7d; margin-top: 2px; }
    .rl-actions { display: flex; gap: 6px; margin-top: 8px; flex-wrap: wrap; }
</style>
<script>
(function () {
    // partial นี้อยู่ก่อน inc_js (ยังไม่มี jQuery) → รอ jQuery แล้วค่อยผูก event แบบ delegation ครั้งเดียว
    function boot() {
        var $ = window.jQuery;
        if (!$) { return setTimeout(boot, 50); }
        if (window.__renterLookupBound) { return; }
        window.__renterLookupBound = true;

        function esc(s) { return $('<div>').text(s == null ? '' : String(s)).html(); }
        // เลขบัตรไทยที่มีขีด/ช่องว่าง → ตัดออก; Passport คงตามที่พิมพ์ (DB มีแบบ "J3 9763280643")
        function clean(v) {
            var raw = $.trim(v || '');
            var digits = raw.replace(/[\s-]/g, '');
            return /^\d{13}$/.test(digits) ? digits : raw;
        }
        function formOf($wrap) {
            var f = $wrap.closest('form')[0];
            return f || $wrap.closest('.card, .modal-content')[0] || document.body;
        }
        function setVal(form, name, v) {
            var el = form.querySelector('[name="' + name + '"]');
            if (!el) { return; }
            el.value = v == null ? '' : v;
            $(el).trigger('input').trigger('change');
        }
        function note($wrap, html, cls) {
            $wrap.find('.rl-result').html('<div class="small ' + cls + '">' + html + '</div>');
        }

        function render($wrap, data) {
            var r = data.renter;
            var fullName = esc([r.prefix, r.name, r.surname].join(' '));
            var $res = $wrap.find('.rl-result');

            if (data.blacklist) {
                $res.html(
                    '<div class="rl-card black">'
                    + '<div class="rl-icon"><i class="ti ti-ban"></i></div>'
                    + '<div class="flex-grow-1">'
                    +   '<div class="rl-title">ผู้เช่าเก่ารายนี้อยู่ใน<b class="text-danger">บัญชีดำ</b>' + (data.blacklist.date ? ' (ตั้งแต่ ' + esc(data.blacklist.date) + ')' : '') + '</div>'
                    +   '<div class="rl-name">' + fullName + '</div>'
                    +   (data.blacklist.detail ? '<div class="rl-meta">เหตุผล: ' + esc(data.blacklist.detail) + '</div>' : '')
                    +   '<div class="rl-meta text-danger">ไม่สามารถจอง/เข้าพักด้วยเลขบัตรนี้ได้</div>'
                    + '</div></div>'
                );
                return;
            }

            var status = '';
            if (data.status === 'current') {
                status = '<span class="badge bg-label-success">เช่าอยู่ · ห้อง ' + esc(data.room) + '</span>';
            } else if (data.status === 'past') {
                status = '<span class="badge bg-label-secondary">เคยเช่า · ห้อง ' + esc(data.room) + (data.date ? ' · ออก ' + esc(data.date) : '') + '</span>';
            }
            var branch = data.branch ? ' <span class="badge bg-label-info">' + esc(data.branch) + '</span>' : '';

            $res.html(
                '<div class="rl-card found">'
                + '<div class="rl-icon"><i class="ti ti-user-check"></i></div>'
                + '<div class="flex-grow-1">'
                +   '<div class="rl-title">พบข้อมูลผู้เช่าเก่า · เลขบัตร ' + esc(r.id_card_number) + '</div>'
                +   '<div class="rl-name">' + fullName + '</div>'
                +   '<div class="rl-meta">' + (r.phone ? '<i class="ti ti-phone"></i> ' + esc(r.phone) + ' &nbsp;' : '') + status + branch + '</div>'
                +   '<div class="rl-actions">'
                +     '<button type="button" class="btn btn-sm btn-info rl-use"><i class="ti ti-download me-1"></i> ใช้ข้อมูลนี้</button>'
                +     '<button type="button" class="btn btn-sm btn-label-secondary rl-dismiss">ไม่ใช้</button>'
                +   '</div>'
                + '</div></div>'
            );
        }

        function fill($wrap) {
            var data = $wrap.data('rl');
            if (!data) { return; }
            var r = data.renter;
            var form = formOf($wrap);
            setVal(form, 'id_card_number', r.id_card_number);
            setVal(form, 'prefix', r.prefix);
            setVal(form, 'name', r.name);
            setVal(form, 'surname', r.surname);
            setVal(form, 'phone', r.phone);
            setVal(form, 'address', r.address);

            // วันเกิด (partial birthdate-field): hidden name=birthdate id=birthdate_{uid} + dropdown วัน/เดือน/ปี
            var bdHidden = form.querySelector('[name="birthdate"]');
            if (bdHidden && r.birthdate) {
                var bdUid = (bdHidden.id || '').replace(/^birthdate_/, '');
                var p = r.birthdate.split('/');
                var parts = { birth_day_: parseInt(p[0], 10), birth_month_: parseInt(p[1], 10), birth_year_: parseInt(p[2], 10) };
                Object.keys(parts).forEach(function (pre) {
                    var el = document.getElementById(pre + bdUid);
                    if (el) { el.value = String(parts[pre]); el.dispatchEvent(new Event('change')); }
                });
            }

            // ที่อยู่ ตำบล/อำเภอ/จังหวัด/รหัสไปรษณีย์ (address-autocomplete.js)
            if (!(window.addrAcSetAddress && window.addrAcSetAddress(form, r))) {
                setVal(form, 'zipcode', r.zipcode);
            }

            // ดึงข้อมูลมาใส่แล้ว → ไม่ต้องแสดงการ์ดแจ้ง (ผู้ใช้ไม่ต้องการ) เคลียร์ผลการค้นหาออก
            $wrap.find('.rl-result').empty();
        }

        function search($wrap) {
            var v = clean($wrap.find('.rl-q').val());
            if (!v) { note($wrap, '<i class="ti ti-info-circle"></i> กรอกเลขบัตรประชาชนหรือ Passport ก่อน', 'text-warning'); return; }
            var prev = $wrap.data('xhr');
            if (prev) { prev.abort(); }
            $wrap.removeData('rl');
            note($wrap, '<i class="ti ti-loader-2"></i> กำลังค้นหาข้อมูลผู้เช่าเก่า...', 'text-muted');
            $wrap.data('xhr', $.ajax({
                url: '/room/renter-lookup',
                data: { id_card_number: v },
                dataType: 'json',
                cache: false
            }).done(function (res) {
                if (clean($wrap.find('.rl-q').val()) !== v) { return; } // เลขเปลี่ยนไปแล้ว
                if (!res || !res.found) {
                    note($wrap, '<i class="ti ti-user-plus"></i> ไม่พบผู้เช่าเก่าที่ใช้เลข "' + esc(v) + '" — กรอกข้อมูลด้านล่างเป็นลูกค้าใหม่ได้เลย', 'text-muted');
                    return;
                }
                $wrap.data('rl', res);
                render($wrap, res);
            }).fail(function (x, status) {
                if (status === 'abort') { return; }
                console.error('renter-lookup', x.status, x.responseText);
                note($wrap, '<i class="ti ti-alert-triangle"></i> ดึงข้อมูลผู้เช่าเก่าไม่สำเร็จ (HTTP ' + x.status + ')', 'text-danger');
            }));
        }

        $(document).on('click', '.rl-wrap .rl-search', function () { search($(this).closest('.rl-wrap')); });
        $(document).on('keydown', '.rl-wrap .rl-q', function (e) {
            if (e.key === 'Enter') { e.preventDefault(); search($(this).closest('.rl-wrap')); } // ไม่ให้ Enter ไป submit ฟอร์มจอง
        });
        // ค้นเฉพาะตอนกด "ค้นหา" / Enter เท่านั้น (ผู้ใช้ไม่เอาค้นอัตโนมัติระหว่างพิมพ์) — แก้เลขแล้วล้างผลเก่าทิ้ง
        $(document).on('input', '.rl-wrap .rl-q', function () {
            var $wrap = $(this).closest('.rl-wrap');
            var prev = $wrap.data('xhr');
            if (prev) { prev.abort(); }
            $wrap.removeData('rl').find('.rl-result').empty();
        });
        $(document).on('click', '.rl-wrap .rl-use', function () { fill($(this).closest('.rl-wrap')); });
        $(document).on('click', '.rl-wrap .rl-dismiss', function () { $(this).closest('.rl-wrap').find('.rl-result').empty(); });
    }
    boot();
})();
</script>
@endonce
