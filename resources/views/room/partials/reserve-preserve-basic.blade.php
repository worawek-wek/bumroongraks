{{-- คงข้อมูลพื้นฐานที่กรอกไว้ เมื่อสลับโหมด จองรายวัน/จองรายเดือน/เปลี่ยนเป็นเข้าพัก (แต่ละโหมดคนละหน้า/คนละไฟล์) --}}
{{-- เก็บลง sessionStorage ก่อนสลับ แล้ว restore ตอนโหลดหน้าใหม่ — อิง "name" attribute (id แต่ละฟอร์มไม่ตรงกัน แต่ name ตรง) --}}
<script>
(function () {
    var KEY = 'reserve_basic_data';
    // ช่องข้อความ/เลือกทั่วไป (คงค่าตรง ๆ)
    // 'birthdate' = hidden ของ partial birthdate-field (dd/mm/yyyy) — restore แล้วต้อง set dropdown 3 ช่องตามด้วย
    var BASIC = ['prefix', 'name', 'surname', 'phone', 'id_card_number', 'address', 'zipcode', 'booking_date', 'booking_channel', 'birthdate'];
    // ช่องที่เป็น TomSelect / dropdown ที่อยู่ (เก็บทั้ง value + text เผื่อปลายทาง option ยังไม่มี)
    var TOMS = ['ref_province_id', 'ref_district_id', 'ref_subdistrict_id'];

    // ค้นหาเฉพาะในฟอร์มจอง/เข้าพัก (ฟอร์มที่มีช่องจังหวัด) — ห้ามค้นทั้งหน้า:
    // modal "แก้ไขข้อมูลส่วนตัว" ในเมนูด้านบน (inc_topmenu) มีช่อง name / phone และอยู่ก่อนฟอร์มใน DOM
    // ถ้าค้นทั้งหน้าจะไปเก็บ/เติมชื่อ-เบอร์ของผู้ใช้ที่ล็อกอินแทนข้อมูลผู้จอง
    function scope() {
        var p = document.querySelector('form select[name="ref_province_id"]');
        return (p && p.closest('form')) || document;
    }
    function field(name) {
        var list = scope().querySelectorAll('[name="' + name + '"]');
        for (var i = 0; i < list.length; i++) {
            if (!list[i].closest('#profileModal')) return list[i];
        }
        return null;
    }

    function optText(el) {
        if (!el) return '';
        var v = el.value;
        try {
            var esc = (window.CSS && CSS.escape) ? CSS.escape(v) : v;
            var opt = el.querySelector('option[value="' + esc + '"]');
            if (opt) return opt.textContent;
        } catch (e) {}
        if (el.tomselect && el.tomselect.options && el.tomselect.options[v]) {
            var o = el.tomselect.options[v];
            return o.text || o.name_in_thai || '';
        }
        return '';
    }

    // เรียกก่อนสลับโหมด (ผูกไว้ที่ปุ่มสลับ) เพื่อเก็บค่าที่กรอกไว้
    window.saveReserveBasic = function () {
        try {
            var data = {};
            BASIC.forEach(function (name) {
                var el = field(name);
                if (el) data[name] = el.value;
            });
            TOMS.forEach(function (name) {
                var el = field(name);
                if (el) data[name] = { value: el.value, text: optText(el) };
            });
            sessionStorage.setItem(KEY, JSON.stringify(data));
        } catch (e) {}
    };

    function restore() {
        var raw;
        try { raw = sessionStorage.getItem(KEY); } catch (e) { return; }
        if (!raw) return;
        var data;
        try { data = JSON.parse(raw); } catch (e) { return; }

        BASIC.forEach(function (name) {
            if (data[name] == null) return;
            var el = field(name);
            if (!el) return;
            el.value = data[name];
            // คำนำหน้า: ยิง change ให้สคริปต์กลาง (บริษัท = ไม่บังคับเลขบัตร) อัปเดตตาม
            if (name === 'prefix') el.dispatchEvent(new Event('change', { bubbles: true }));
            // วันที่จอง: sync ปฏิทินให้เปิดมาที่วันที่ที่ restore (ไม่งั้นปฏิทินยังจำวันนี้)
            if (name === 'booking_date' && window.jQuery && jQuery.fn.datepicker) {
                try { jQuery(el).datepicker('update', data[name]); } catch (e) {}
            }
        });

        // วันเกิด: hidden ถูก restore ไปแล้วด้านบน — ต้อง set dropdown วัน/เดือน/ปี ให้ตรงกันด้วย
        // (แต่ละหน้ามีช่องวันเกิดชุดเดียว แต่ id ต่อท้ายด้วย uid คนละค่า จึงเลือกด้วย prefix ของ id)
        if (data['birthdate']) {
            var bd = String(data['birthdate']).split('/');
            if (bd.length === 3) {
                var bdSel = {
                    'birth_day_': String(parseInt(bd[0], 10)),
                    'birth_month_': String(parseInt(bd[1], 10)),
                    'birth_year_': String(parseInt(bd[2], 10)),
                };
                Object.keys(bdSel).forEach(function (prefix) {
                    var el = scope().querySelector('[id^="' + prefix + '"]');
                    if (el) el.value = bdSel[prefix];
                });
            }
        }

        TOMS.forEach(function (name) {
            var saved = data[name];
            if (!saved || !saved.value) return;
            var el = field(name);
            if (!el) return;
            if (el.tomselect) {
                // เพิ่ม option (เผื่อปลายทางเป็น select ว่างที่รอ AJAX) แล้ว set แบบ silent → ไม่ยิง cascade ล้างค่า
                el.tomselect.addOption({ value: saved.value, text: saved.text || saved.value });
                el.tomselect.setValue(saved.value, true);
            } else {
                if (!el.querySelector('option[value="' + saved.value + '"]')) {
                    var o = document.createElement('option');
                    o.value = saved.value;
                    o.textContent = saved.text || saved.value;
                    el.appendChild(o);
                }
                el.value = saved.value;
            }
        });

        // ช่องพิมพ์ที่อยู่ (address-autocomplete.js) แสดงชื่อตาม select — set แบบ silent ข้างบนไม่ยิง change จึงต้องสั่งอัปเดตเอง
        if (window.addrAcRefresh) window.addrAcRefresh();

        try { sessionStorage.removeItem(KEY); } catch (e) {} // restore ครั้งเดียว
    }

    // รอ TomSelect (จังหวัด) init เสร็จก่อนค่อย restore (สูงสุด ~5 วินาที) — ทำงานได้แม้หน้าไม่มี TomSelect
    var tries = 0;
    (function wait() {
        var el = field('ref_province_id');
        if (el && !el.tomselect && tries < 100) { tries++; return setTimeout(wait, 50); }
        restore();
    })();
})();
</script>
