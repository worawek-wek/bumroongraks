/*
 * ค้นหาที่อยู่ไทยแบบพิมพ์แล้วเลือก (ตำบล » อำเภอ » จังหวัด » รหัสไปรษณีย์) — ใช้กับทุกฟอร์มในระบบ
 *
 * ทำงานอัตโนมัติกับทุกชุดที่มี select[name=ref_province_id] / ref_district_id / ref_subdistrict_id (+ input[name=zipcode])
 *   - select เดิม (และ TomSelect/select2 ที่ครอบอยู่) ถูกซ่อน แต่ยังเป็นตัวเก็บค่า id ที่ส่งไป server เหมือนเดิม
 *   - แสดงช่องพิมพ์แทน: พิมพ์ช่องไหนก็ค้นด้วยช่องนั้น → เลือก 1 รายการ = เติมครบทั้ง 4 ช่อง
 *   - set ค่า select แบบ silent (ไม่ยิง change) เพื่อไม่ให้ cascade เดิมของแต่ละหน้าล้างค่า/โหลดซ้ำ
 *   - พิมพ์แล้วไม่เลือก → ออกจากช่องแล้วคืนข้อความเดิม (ค่าไม่เพี้ยน); ลบจนว่าง = ล้างที่อยู่ทั้งชุด
 * ฟอร์มที่โหลดผ่าน AJAX / modal ถูกจับด้วย MutationObserver
 * server: GET /address-search?field=subdistrict|district|province|zipcode&q=...
 */
(function ($) {
    if (!$ || window.__addrAcLoaded) { return; }
    window.__addrAcLoaded = true;

    var URL = '/address-search';
    var LEVELS = [
        { key: 'subdistrict', name: 'ref_subdistrict_id', ph: 'แขวง/ตำบล' },
        { key: 'district',    name: 'ref_district_id',    ph: 'เขต/อำเภอ' },
        { key: 'province',    name: 'ref_province_id',    ph: 'จังหวัด' }
    ];

    // ---------- style ----------
    var css = ''
        + '.addr-ac-host > select, .addr-ac-host > .ts-wrapper, .addr-ac-host > .select2-container { display: none !important; }'
        + '.addr-ac-wrap { position: relative; }'
        + '.addr-ac-menu { display: none; position: absolute; top: calc(100% + 2px); left: 0; min-width: 100%; width: max-content; max-width: min(420px, 90vw);'
        + '  max-height: 320px; overflow-y: auto; background: #fff; border: 1px solid #dbdade; border-radius: 6px;'
        + '  box-shadow: 0 6px 18px rgba(75,70,92,.16); z-index: 1056; }'
        + '.addr-ac-menu.show { display: block; }'
        + '.addr-ac-item { padding: 9px 12px; cursor: pointer; border-bottom: 1px solid #f1f0f2; line-height: 1.55; color: #4b465c; white-space: normal; }'
        + '.addr-ac-item:last-child { border-bottom: 0; }'
        + '.addr-ac-item.active, .addr-ac-item:hover { background: #f3f2f7; }'
        + '.addr-ac-item b { color: #2f2b3d; }'
        + '.addr-ac-item .sep { color: #a8aaae; margin: 0 4px; }'
        + '.addr-ac-empty { padding: 10px 12px; color: #a8aaae; font-size: 13px; }';
    $('<style id="addr-ac-style">').text(css).appendTo('head');

    // ---------- helpers ----------
    function esc(s) { return $('<div>').text(s == null ? '' : String(s)).html(); }
    function hl(text, q) {
        text = text == null ? '' : String(text);
        if (!q) { return esc(text); }
        var i = text.indexOf(q);
        if (i < 0) { return esc(text); }
        return esc(text.slice(0, i)) + '<b>' + esc(q) + '</b>' + esc(text.slice(i + q.length));
    }
    function optionText(el) {
        if (!el || el.value === '' || el.value == null) { return ''; }
        var v = el.value;
        var opt = null;
        try { opt = el.querySelector('option[value="' + (window.CSS && CSS.escape ? CSS.escape(v) : v) + '"]'); } catch (e) {}
        if (opt) { return $.trim(opt.textContent); }
        if (el.tomselect && el.tomselect.options[v]) { return el.tomselect.options[v].text || ''; }
        return '';
    }
    // set ค่า select แบบไม่ยิง change (กัน cascade ของหน้าล้างค่า)
    function setSelect(el, id, text) {
        if (!el) { return; }
        id = id == null ? '' : String(id);
        if (el.tomselect) {
            if (id === '') { el.tomselect.clear(true); return; }
            el.tomselect.addOption({ value: id, text: text });
            el.tomselect.setValue(id, true);
            return;
        }
        if (id !== '' && !$(el).find('option').filter(function () { return this.value === id; }).length) {
            el.appendChild(new Option(text, id));
        }
        el.value = id;
        if ($(el).hasClass('select2-hidden-accessible')) { $(el).trigger('change.select2'); }
    }

    // สลับตำแหน่ง 2 element ใน DOM (เฉพาะกรณีอยู่ใต้ parent เดียวกัน = คอลัมน์ในแถวเดียวกัน)
    function swapNodes(a, b) {
        if (!a || !b || a === b || a.parentNode !== b.parentNode) { return; }
        var mark = document.createElement('span');
        a.parentNode.insertBefore(mark, a);
        b.parentNode.insertBefore(a, b);
        mark.parentNode.insertBefore(b, mark);
        mark.parentNode.removeChild(mark);
    }

    // ---------- group ----------
    // ชุดที่อยู่ 1 ชุด = ancestor ที่เล็กที่สุดที่มีทั้ง select ตำบล และ select จังหวัด
    function findGroupRoot(subEl) {
        var node = subEl.parentNode;
        while (node && node !== document.body) {
            if (node.querySelector('select[name="ref_province_id"]')) { return node; }
            node = node.parentNode;
        }
        return null;
    }

    function Group(root) {
        var self = this;
        self.root = root;
        self.selects = {};
        self.inputs = {};
        LEVELS.forEach(function (lv) {
            self.selects[lv.key] = root.querySelector('select[name="' + lv.name + '"]');
        });
        self.zip = root.querySelector('input[name="zipcode"]');
        if (!self.zip) {
            var form = root.closest ? root.closest('form') : null;
            if (form) { self.zip = form.querySelector('input[name="zipcode"]'); }
        }

        LEVELS.forEach(function (lv) {
            var sel = self.selects[lv.key];
            if (!sel) { return; }
            sel.setAttribute('data-addr-ac', '1');
            sel.parentNode.classList.add('addr-ac-host');
            var $input = $('<input type="text" class="form-control addr-ac-input" autocomplete="off">')
                .attr('placeholder', lv.ph);
            if (sel.required) { $input.prop('required', true); sel.required = false; }
            var $wrap = $('<div class="addr-ac-wrap">').append($input, '<div class="addr-ac-menu"></div>');
            $(sel).after($wrap);
            self.inputs[lv.key] = $input[0];
            self.bind($input, lv.key);
            // หน้าอื่น/ปุ่มทดสอบ เปลี่ยนค่า select แล้วยิง change → อัปเดตข้อความตาม
            $(sel).on('change.addrAc', function () { self.refresh(); });
        });

        // เรียงช่องใหม่: ตำบล → อำเภอ → จังหวัด (ฟอร์มเดิมเรียง จังหวัด → อำเภอ → ตำบล) — สลับคอลัมน์ ตำบล กับ จังหวัด
        if (self.selects.province && self.selects.subdistrict) {
            swapNodes(self.selects.province.parentNode, self.selects.subdistrict.parentNode);
        }

        if (self.zip && !self.zip.getAttribute('data-addr-ac')) {
            self.zip.setAttribute('data-addr-ac', '1');
            self.zip.setAttribute('autocomplete', 'off');
            if (!self.zip.getAttribute('placeholder')) { self.zip.setAttribute('placeholder', 'รหัสไปรษณีย์'); }
            var $zw = $('<div class="addr-ac-wrap">');
            $(self.zip).before($zw);
            $zw.append(self.zip, '<div class="addr-ac-menu"></div>');
            self.bind($(self.zip), 'zipcode');
        }

        self.refresh();
    }

    // ข้อความในช่องพิมพ์ = ชื่อตาม select ที่เลือกอยู่
    Group.prototype.refresh = function () {
        var self = this;
        LEVELS.forEach(function (lv) {
            var input = self.inputs[lv.key];
            if (input && document.activeElement !== input) { input.value = optionText(self.selects[lv.key]); }
        });
    };

    Group.prototype.apply = function (row) {
        var self = this;
        // ลำดับ จังหวัด → อำเภอ → ตำบล
        setSelect(self.selects.province, row.province_id, row.province);
        setSelect(self.selects.district, row.district_id, row.district);
        setSelect(self.selects.subdistrict, row.subdistrict_id, row.subdistrict);
        if (self.zip) { self.zip.value = row.zipcode || ''; }
        LEVELS.forEach(function (lv) {
            if (self.inputs[lv.key]) { self.inputs[lv.key].value = row[lv.key] || ''; }
        });
        // ให้ระบบอื่นที่ฟัง input/change รู้ว่าค่าเปลี่ยน — กันไม่ให้ตัวเองเปิดค้นหาซ้ำ (เคยทำให้รายการรหัสไปรษณีย์ค้าง)
        if (self.zip) {
            self.applying = true;
            $(self.zip).trigger('input');
            self.applying = false;
        }
    };

    Group.prototype.clearAll = function () {
        var self = this;
        LEVELS.forEach(function (lv) {
            setSelect(self.selects[lv.key], '', '');
            if (self.inputs[lv.key]) { self.inputs[lv.key].value = ''; }
        });
        if (self.zip) { self.zip.value = ''; }
    };

    Group.prototype.bind = function ($input, field) {
        var self = this;
        var $menu = $input.siblings('.addr-ac-menu');
        var rows = [], active = -1, timer = null, xhr = null, picked = false;

        function close() { $menu.removeClass('show').empty(); rows = []; active = -1; }
        function render(q) {
            if (!rows.length) {
                $menu.html('<div class="addr-ac-empty">ไม่พบ "' + esc(q) + '"</div>').addClass('show');
                return;
            }
            var html = rows.map(function (r, i) {
                return '<div class="addr-ac-item' + (i === active ? ' active' : '') + '" data-i="' + i + '">'
                    + hl(r.subdistrict, q) + '<span class="sep">»</span>'
                    + hl(r.district, q) + '<span class="sep">»</span>'
                    + hl(r.province, q) + '<span class="sep">»</span>'
                    + hl(r.zipcode, q)
                    + '</div>';
            }).join('');
            $menu.html(html).addClass('show');
        }
        function choose(i) {
            if (!rows[i]) { return; }
            picked = true;
            self.apply(rows[i]);
            close();
        }
        function search() {
            var q = $.trim($input.val());
            if (!q) { close(); return; }
            if (xhr) { xhr.abort(); }
            xhr = $.getJSON(URL, { field: field, q: q }, function (data) {
                if ($.trim($input.val()) !== q) { return; } // ผลเก่า
                if (document.activeElement !== $input[0]) { return; } // ออกจากช่องไปแล้ว ไม่ต้องเปิดรายการ
                rows = data || [];
                active = rows.length ? 0 : -1;
                render(q);
            });
        }

        $input.on('input', function () {
            if (self.applying) { return; } // ค่าถูกเติมจากการเลือกรายการ ไม่ใช่ผู้ใช้พิมพ์
            picked = false;
            clearTimeout(timer);
            timer = setTimeout(search, 200);
        });
        $input.on('focus', function () { picked = false; });
        $input.on('keydown', function (e) {
            if (!$menu.hasClass('show') || !rows.length) { return; }
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                active = (active + (e.key === 'ArrowDown' ? 1 : -1) + rows.length) % rows.length;
                $menu.children().removeClass('active').eq(active).addClass('active');
                var item = $menu.children()[active];
                if (item && item.scrollIntoView) { item.scrollIntoView({ block: 'nearest' }); }
            } else if (e.key === 'Enter') {
                e.preventDefault();
                e.stopPropagation();
                choose(active < 0 ? 0 : active);
            } else if (e.key === 'Escape') {
                e.stopPropagation(); // ไม่ปิด modal
                close();
            }
        });
        // mousedown (ก่อน blur) เพื่อให้เลือกได้ก่อนช่องเสีย focus
        $menu.on('mousedown', '.addr-ac-item', function (e) {
            e.preventDefault();
            choose(parseInt($(this).attr('data-i'), 10));
        });
        $input.on('blur', function () {
            setTimeout(function () {
                close();
                if (picked) { return; }
                if (field === 'zipcode') { return; } // รหัสไปรษณีย์เป็นช่องจริง พิมพ์เองได้
                if ($.trim($input.val()) === '') { self.clearAll(); return; }
                self.refresh(); // พิมพ์แล้วไม่ได้เลือก → คืนข้อความตามค่าที่เลือกไว้
            }, 150);
        });
    };

    // ---------- init ----------
    var groups = [];
    function scan() {
        $('select[name="ref_subdistrict_id"]:not([data-addr-ac])').each(function () {
            var root = findGroupRoot(this);
            if (!root) { return; }
            groups.push(new Group(root));
        });
    }
    // ให้สคริปต์อื่นเรียกหลัง set ค่า select แบบ silent (เช่น restore ข้อมูลตอนสลับโหมดจอง)
    window.addrAcRefresh = function () {
        groups = groups.filter(function (g) { return document.body.contains(g.root); });
        groups.forEach(function (g) { g.refresh(); });
    };

    // กันเหนียว: คลิกที่อื่นนอกช่องที่อยู่ = ปิดรายการที่เปิดค้างทั้งหมด
    $(document).on('mousedown', function (e) {
        if ($(e.target).closest('.addr-ac-wrap').length) { return; }
        $('.addr-ac-menu.show').removeClass('show').empty();
    });

    // ให้สคริปต์อื่นเติมที่อยู่ทั้งชุด (เช่น ดึงข้อมูลผู้เช่าเดิม) — container = ฟอร์ม/กล่องที่มีช่องที่อยู่
    //   row: { subdistrict_id, subdistrict, district_id, district, province_id, province, zipcode }
    window.addrAcSetAddress = function (container, row) {
        scan();
        var g = groups.filter(function (x) { return container.contains(x.root) || x.root.contains(container); })[0];
        if (!g) { return false; }
        if (row.subdistrict_id) { g.apply(row); }
        else if (g.zip) { g.zip.value = row.zipcode || ''; }
        return true;
    };

    $(scan);
    var pending = false;
    new MutationObserver(function () {
        if (pending) { return; }
        pending = true;
        setTimeout(function () { pending = false; scan(); window.addrAcRefresh(); }, 50);
    }).observe(document.documentElement, { childList: true, subtree: true });
})(window.jQuery);
