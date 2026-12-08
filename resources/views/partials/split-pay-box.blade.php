{{-- ===== กล่อง "รูปแบบการชำระเงิน: จ่ายเต็มจำนวน / แบ่งจ่าย" ใช้ร่วมหลายจุด =====
     วางไว้ "ใน <form>" ชำระเงินของจุดนั้น (ก่อนช่องทางการชำระเงิน)
       @include('partials.split-pay-box', ['sp_id' => 'initial', 'sp_items' => [...], 'sp_balance' => 1000, 'sp_room' => '101', 'sp_has_receipt' => false])
     - sp_items  : รายการในใบแจ้งหนี้ [['title','price','discount','rent_item_id'], ...] (popup "เลือกรายการแบ่งจ่ายจากใบแจ้งหนี้")
                   หรือส่ง 'sp_bill' => RentBill แทน แล้ว partial สร้างรายการ/ยอดค้างให้เอง
     - sp_balance: ยอดค้างที่แบ่งจ่ายได้สูงสุด
     - sp_has_receipt: เคยชำระแล้ว → ปิด "จ่ายเต็มจำนวน" (ทางเดิมคัดลอกรายการทั้งใบซ้ำ)
     แถวในตารางใช้ชื่อ sp_list[...] (ไม่ชนกับ payment_list เดิมของฟอร์ม) — JS กลาง window.splitPay แปลงเป็น payment_list[...] ตอนส่ง
     กติกาเดียวกับแบ่งจ่ายจุดอื่น (ดู room-detail-bill): total = รับจริง, settled = ตัดยอดค้าง (ส่วนลดที่เพิ่มเองไม่หัก),
     ส่วนลดที่เลือกจากใบแจ้งหนี้ส่ง from_invoice = 1 ; validate: มีแถว, total ≥ 0, 0 < settled ≤ ยอดค้าง --}}
@php
    if (isset($sp_bill) && $sp_bill) {
        $sp_balance = $sp_balance ?? (float) $sp_bill->balance_amount;
        $sp_has_receipt = $sp_has_receipt ?? ($sp_bill->receipt->count() > 0);
        $sp_items = $sp_items ?? $sp_bill->payment_list->values()->map(fn ($it) => [
            'title' => $it->title,
            'price' => (float) $it->price,
            'discount' => (int) $it->discount,
            'rent_item_id' => $it->ref_room_rent_item_id,
        ])->all();
    }
    $sp_items = collect($sp_items ?? [])->values()->all();
    $sp_balance = (float) ($sp_balance ?? 0);
    $sp_has_receipt = (bool) ($sp_has_receipt ?? false);
    $sp_id = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($sp_id ?? uniqid()));
@endphp
<div class="sp-box mb-3" id="sp_box_{{ $sp_id }}"
     data-balance="{{ $sp_balance }}" data-room="{{ $sp_room ?? '' }}"
     data-items="{{ json_encode($sp_items, JSON_UNESCAPED_UNICODE) }}">
    <b class="text-black" style="font-size: large;">รูปแบบการชำระเงิน</b>
    <div class="row g-2 mt-1 ms-2">
        <div class="col-12">
            <input class="form-check-input me-1 sp-mode" type="radio" name="sp_mode_{{ $sp_id }}" id="sp_full_{{ $sp_id }}" value="full"
                   {{ $sp_has_receipt ? 'disabled' : 'checked' }}>
            <label class="form-check-label" for="sp_full_{{ $sp_id }}"> จ่ายเต็มจำนวน </label>
            @if ($sp_has_receipt)
                <span class="small text-muted">(เคยแบ่งจ่ายแล้ว)</span>
            @endif
        </div>
        <div class="col-12">
            <input class="form-check-input me-1 sp-mode" type="radio" name="sp_mode_{{ $sp_id }}" id="sp_split_{{ $sp_id }}" value="split"
                   {{ $sp_has_receipt ? 'checked' : '' }}>
            <label class="form-check-label" for="sp_split_{{ $sp_id }}"> แบ่งจ่าย </label>
        </div>
        <div class="col-sm-11 sp-split-box" style="display:none;">
            <div class="small text-muted mb-2">ยอดค้างชำระ <b class="text-danger sp-balance-label">{{ number_format($sp_balance, 2) }}</b> บาท</div>
            <table class="table table-bordered sp-table mb-2">
                <thead>
                    <tr>
                        <th>รายการ</th>
                        <th width="40%" class="text-end">จำนวนเงิน (บาท)</th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="sp-empty"><td colspan="2" class="text-center text-muted py-3">ยังไม่มีรายการ — กด "เลือกรายการแบ่งจ่ายจากใบแจ้งหนี้" หรือ "เพิ่มรายการ"</td></tr>
                </tbody>
                <tfoot>
                    <tr>
                        <th>รวม</th>
                        <th class="text-end fw-bold sp-total">0</th>
                    </tr>
                </tfoot>
            </table>
            <div class="text-end">
                <button type="button" class="btn btn-sm btn-label-success me-2 mt-2 sp-fill-rest"><i class="ti ti-coin me-2"></i>ยอดคงเหลือที่ยังไม่ชำระ</button>
                <button type="button" class="btn btn-sm btn-label-primary me-2 mt-2 sp-pick"><i class="ti ti-list-check me-2"></i>เลือกรายการแบ่งจ่ายจากใบแจ้งหนี้</button>
                <button type="button" class="btn btn-sm btn-label-warning me-2 mt-2 sp-add-item"><i class="ti ti-plus me-2"></i>เพิ่มรายการ</button>
                <button type="button" class="btn btn-sm btn-label-danger mt-2 sp-add-discount"><i class="ti ti-minus me-2"></i>เพิ่มส่วนลด</button>
            </div>
        </div>
    </div>
</div>

@once
<style>
    /* หัว/ท้ายตารางแบ่งจ่าย — th ของธีมเป็นสีเทาจาง ตัวพิมพ์ใหญ่ + letter-spacing → ทำให้เข้มเหมือนตารางใบเสร็จจุดอื่น */
    /* เส้นขอบ — ตารางใบเสร็จจุดอื่นใช้ .table-detail (#d9d9d9) แต่ตารางนี้ใช้ table-bordered ของธีม (สีอ่อนกว่า) → ตั้งให้เท่ากัน */
    .sp-table th, .sp-table td {
        border: 1px solid #d9d9d9 !important;
    }
    .sp-table th {
        color: #000 !important;
        font-weight: 500;
        letter-spacing: normal;
        text-transform: none;
        font-size: 15px;
        vertical-align: middle;
    }
    .sp-table tfoot .sp-total {
        color: #28c76f !important;
        font-weight: 700;
    }
</style>
@endonce

<script>
(function () {
    var boxId = 'sp_box_{{ $sp_id }}';
    function boot() {
        if (!window.jQuery || !window.splitPay) { return setTimeout(boot, 50); }
        window.splitPay.init(document.getElementById(boxId));
    }

    // ===== JS กลาง (โหลดครั้งเดียวต่อหน้า แม้ partial ถูกโหลดซ้ำผ่าน AJAX) =====
    if (!window.splitPay) {
        var EMPTY = '<tr class="sp-empty"><td colspan="2" class="text-center text-muted py-3">ยังไม่มีรายการ — กด "เลือกรายการแบ่งจ่ายจากใบแจ้งหนี้" หรือ "เพิ่มรายการ"</td></tr>';
        function fmt(n) { return Number(n || 0).toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 2 }); }
        function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
        // modal ผังห้อง: คืนตำแหน่ง scroll หลัง Swal เปิด (กันเด้งขึ้นบนสุด)
        function keepScroll() {
            var sc = document.getElementById('insurance');
            var top = (sc && sc.classList.contains('show')) ? sc.scrollTop : null;
            return function () { if (top !== null) requestAnimationFrame(function () { sc.scrollTop = top; }); };
        }
        function alertMsg(title, text) {
            if (window.Swal) Swal.fire({ title: title, text: text || '', icon: 'warning', didOpen: keepScroll() });
            else alert(title + (text ? '\n' + text : ''));
        }
        function boxOf(el) {
            if (!el) return null;
            if (el.classList && el.classList.contains('sp-box')) return el;
            return el.querySelector ? el.querySelector('.sp-box') : null;
        }
        function isSplit(box) {
            var r = box && box.querySelector('.sp-mode:checked');
            return !!(r && r.value === 'split');
        }
        function rows(box) { return box.querySelectorAll('.sp-table tbody tr.sp-row'); }
        function calc(box) {
            var total = 0, settled = 0;
            rows(box).forEach(function (tr) {
                var price = parseFloat(tr.querySelector('.sp-price').value) || 0;
                var disc = tr.querySelector('.sp-discount').value == 1;
                var fromInv = tr.querySelector('.sp-from-invoice').value == 1;
                total += disc ? -price : price;
                if (!disc) settled += price; else if (fromInv) settled -= price;
            });
            return { total: total, settled: settled };
        }
        function sync(box) {
            var bal = parseFloat(box.dataset.balance) || 0;
            var r = calc(box);
            box.querySelector('.sp-total').textContent = fmt(r.total);
            // บรรทัด "ยอดชำระครั้งนี้ / คงค้างหลังชำระ" เอาออกแล้ว (ผู้ใช้ว่ารก) — ยอดรวมดูที่แถว "รวม" ของตาราง
            box.dispatchEvent(new CustomEvent('sp:change', { bubbles: true, detail: { split: isSplit(box), total: r.total, settled: r.settled } }));
        }
        function syncMode(box) {
            var split = isSplit(box);
            var sb = box.querySelector('.sp-split-box');
            sb.style.display = split ? '' : 'none';
            sb.querySelectorAll('input, select, textarea, button').forEach(function (i) { i.disabled = !split; });
            if (split) autoFillRest(box);
            sync(box);
        }
        // เลือก "แบ่งจ่าย" แล้วตารางยังว่าง → ใส่แถว "ยอดคงเหลือที่ยังไม่ชำระ" ให้ก่อนเลย (ไม่ต้องกดปุ่ม) ; ไม่มียอดค้าง = ไม่ทำอะไร
        function autoFillRest(box) {
            if (!window.jQuery || rows(box).length) return;
            var rest = Math.round(((parseFloat(box.dataset.balance) || 0) - calc(box).settled) * 100) / 100;
            if (rest > 0) addRow(box, 'ชำระส่วนที่เหลือ' + (box.dataset.room ? ' ค่าห้อง ' + box.dataset.room : ''), rest, 0);
        }
        function addRow(box, title, price, isDisc, rentItemId, fromInv, bill) {
            var $ = window.jQuery;
            var $tb = $(box).find('.sp-table tbody');
            $tb.find('tr.sp-empty').remove();
            var $row = $('<tr class="sp-row">').css('background-color', isDisc ? '#ffe0e0' : '');
            $row.append(
                $('<td>').append($('<input type="text" name="sp_list[title][]" class="form-control sp-title" placeholder="หัวข้อรายการ" required>').val(title || '')),
                $('<td class="text-end">').append(
                    $('<div class="d-flex align-items-center gap-2">').append(
                        $('<input type="number" name="sp_list[price][]" class="form-control sp-price" placeholder="จำนวนเงิน" min="0" step="0.01" required autocomplete="off">').val(price === '' || price == null ? '' : price),
                        $('<input type="hidden" name="sp_list[discount][]" class="sp-discount">').val(isDisc ? 1 : 0),
                        $('<input type="hidden" name="sp_list[ref_room_rent_item_id][]" class="sp-rent-item">').val(rentItemId == null ? '' : rentItemId),
                        $('<input type="hidden" name="sp_list[from_invoice][]" class="sp-from-invoice">').val(isDisc && fromInv ? 1 : 0),
                        $('<input type="hidden" name="sp_list[bill][]" class="sp-bill">').val(bill || ''),
                        $('<button type="button" class="btn btn-danger btn-sm">ลบ</button>').on('click', function () {
                            $row.remove();
                            if (!$tb.find('tr.sp-row').length) $tb.html(EMPTY);
                            sync(box);
                        })
                    )
                )
            );
            $tb.append($row);
            sync(box);
        }
        function pick(box) {
            var items = [];
            try { items = JSON.parse(box.dataset.items || '[]'); } catch (e) {}
            if (!items.length) { alertMsg('ไม่มีรายการในใบแจ้งหนี้'); return; }
            var html = '';
            items.forEach(function (it, i) {
                var cls = it.discount == 1 ? 'text-danger fw-bold' : '';
                html += '<tr><td class="text-center" style="width:40px;"><input type="checkbox" class="form-check-input sp-pick-cb" id="spPick' + i + '" value="' + i + '"></td>' +
                        '<td class="text-start ' + cls + '"><label for="spPick' + i + '" style="cursor:pointer;">' + esc(it.title) + '</label></td>' +
                        '<td class="text-end ' + cls + '" style="white-space:nowrap;">' + fmt(it.discount == 1 ? -it.price : it.price) + '</td></tr>';
            });
            var restore = keepScroll();
            Swal.fire({
                title: 'เลือกรายการแบ่งจ่ายจากใบแจ้งหนี้',
                width: 700,
                html: '<div class="text-start mb-2"><label style="cursor:pointer;"><input type="checkbox" class="form-check-input me-1" id="spPickAll"> เลือกทั้งหมด</label></div>' +
                      '<div style="max-height:50vh;overflow:auto;"><table class="table table-bordered mb-0"><thead><tr><th></th><th class="text-start">รายการ</th><th class="text-end">จำนวนเงิน (บาท)</th></tr></thead><tbody>' + html + '</tbody></table></div>' +
                      '<div class="text-start text-muted mt-2" style="font-size:13px;">* เพิ่มแล้วสามารถแก้ไขจำนวนเงินในตารางเพื่อแบ่งจ่ายบางส่วนได้</div>',
                showCancelButton: true,
                confirmButtonText: '<i class="ti ti-plus"></i> เพิ่มรายการ',
                cancelButtonText: 'ยกเลิก',
                didOpen: function (popup) {
                    restore();
                    var all = popup.querySelector('#spPickAll'), cbs = popup.querySelectorAll('.sp-pick-cb');
                    all.addEventListener('change', function () { cbs.forEach(function (c) { c.checked = all.checked; }); });
                },
                preConfirm: function () {
                    var picked = Array.prototype.map.call(Swal.getPopup().querySelectorAll('.sp-pick-cb:checked'), function (c) { return parseInt(c.value, 10); });
                    if (!picked.length) { Swal.showValidationMessage('กรุณาติ๊กเลือกอย่างน้อย 1 รายการ'); return false; }
                    return picked;
                }
            }).then(function (res) {
                if (!res.isConfirmed) return;
                res.value.forEach(function (i) { var it = items[i]; if (it) addRow(box, it.title, it.price, it.discount == 1, it.rent_item_id, 1, it.bill); });
            });
        }

        window.splitPay = {
            init: function (box) {
                if (!box || box.dataset.spInit) return;
                box.dataset.spInit = '1';
                box.querySelectorAll('.sp-mode').forEach(function (r) { r.addEventListener('change', function () { syncMode(box); }); });
                box.addEventListener('input', function (e) { if (e.target.classList.contains('sp-price')) sync(box); });
                box.querySelector('.sp-add-item').addEventListener('click', function () { addRow(box, '', '', 0); });
                box.querySelector('.sp-add-discount').addEventListener('click', function () { addRow(box, 'ส่วนลด', '', 1); });
                box.querySelector('.sp-pick').addEventListener('click', function () { pick(box); });
                box.querySelector('.sp-fill-rest').addEventListener('click', function () {
                    var bal = parseFloat(box.dataset.balance) || 0;
                    var rest = Math.round((bal - calc(box).settled) * 100) / 100;
                    if (rest <= 0) { alertMsg('ไม่มียอดคงเหลือ', 'รายการในตารางครบยอดค้างชำระแล้ว'); return; }
                    addRow(box, 'ชำระส่วนที่เหลือ' + (box.dataset.room ? ' ค่าห้อง ' + box.dataset.room : ''), rest, 0);
                });
                syncMode(box);
            },
            // ฟอร์มที่ยอดคำนวณบนหน้า (walk-in): อัปเดตรายการใน popup + ยอดค้างที่แบ่งจ่ายได้
            setItems: function (el, items, balance) {
                var b = boxOf(el); if (!b) return;
                b.dataset.items = JSON.stringify(items || []);
                b.dataset.balance = balance || 0;
                var lbl = b.querySelector('.sp-balance-label'); if (lbl) lbl.textContent = fmt(balance || 0);
                sync(b);
            },
            // ฟอร์ม/element นี้เลือก "แบ่งจ่าย" อยู่หรือไม่
            isActive: function (el) { var b = boxOf(el); return !!(b && isSplit(b)); },
            // ยอดแบ่งจ่าย {total, settled}
            totals: function (el) { var b = boxOf(el); return b ? calc(b) : { total: 0, settled: 0 }; },
            // ตรวจรายการก่อนส่ง (true = ผ่าน)
            validate: function (el) {
                var b = boxOf(el);
                if (!b || !isSplit(b)) return true;
                if (!rows(b).length) { alertMsg('กรุณาเพิ่มรายการแบ่งจ่าย', 'เลือกรายการจากใบแจ้งหนี้ หรือกด "เพิ่มรายการ"'); return false; }
                var bad = Array.prototype.find.call(b.querySelectorAll('.sp-title, .sp-price'), function (i) { return String(i.value).trim() === ''; });
                if (bad) { bad.reportValidity ? bad.reportValidity() : null; alertMsg('กรุณากรอกรายการแบ่งจ่ายให้ครบ'); return false; }
                var r = calc(b), bal = parseFloat(b.dataset.balance) || 0;
                if (r.total < 0) { alertMsg('ยอดชำระติดลบ', 'ส่วนลดมากกว่ารายการที่ชำระ'); return false; }
                if (r.settled <= 0) { alertMsg('ยอดแบ่งจ่ายต้องมากกว่า 0'); return false; }
                if (r.settled - bal > 0.009) { alertMsg('ยอดแบ่งจ่ายเกินยอดค้างชำระ', 'ยอดค้างชำระ ' + fmt(bal) + ' บาท'); return false; }
                return true;
            },
            // FormData สำหรับส่งแบ่งจ่าย: ตัดรายการเดิมของฟอร์ม (payment_list / rent_payment_list / prakan_payment_list / payment_sd_list)
            // แล้วใส่แถวแบ่งจ่ายเป็น payment_list[...] + payment_format = 2 ; extra = ค่าที่จะ set ทับ
            // listKey = ชื่อ array ที่ส่ง (ค่าเริ่มต้น payment_list ; walk-in ใช้ split_list เพราะ controller ใช้ payment_list เองภายใน)
            formData: function (form, extra, listKey) {
                listKey = listKey || 'payment_list';
                var fd = new FormData(form);
                var drop = [];
                fd.forEach(function (v, k) { if (/^(payment_list|rent_payment_list|prakan_payment_list|payment_sd_list|sp_list)\[/.test(k)) drop.push(k); });
                drop.forEach(function (k) { fd.delete(k); });
                var b = boxOf(form), hasFine = false;
                if (b) {
                    rows(b).forEach(function (tr) {
                        var title = tr.querySelector('.sp-title').value;
                        if (title.indexOf('ค่าปรับ') !== -1) hasFine = true;
                        fd.append(listKey + '[title][]', title);
                        fd.append(listKey + '[price][]', tr.querySelector('.sp-price').value);
                        fd.append(listKey + '[discount][]', tr.querySelector('.sp-discount').value);
                        fd.append(listKey + '[ref_room_rent_item_id][]', tr.querySelector('.sp-rent-item').value);
                        fd.append(listKey + '[from_invoice][]', tr.querySelector('.sp-from-invoice').value);
                        fd.append(listKey + '[bill][]', tr.querySelector('.sp-bill').value);
                    });
                }
                fd.set('payment_format', '2');
                if (hasFine) fd.set('fine_paid_at', '1'); else fd.delete('fine_paid_at');
                Object.keys(extra || {}).forEach(function (k) { fd.set(k, extra[k]); });
                return fd;
            }
        };
    }
    boot();
})();
</script>
