{{-- ===== หัวบิล (ชื่อ / ที่อยู่ / เลขประจำตัวผู้เสียภาษี / โทร) + ปุ่ม "แก้ไขหัวบิล" — ใช้ทั้งใบแจ้งหนี้และใบเสร็จรับเงิน =====
     @include('partials.bill-head', ['doc' => $invoice])          ใบแจ้งหนี้ (App\Models\RentBill)
     @include('partials.bill-head', ['doc' => $receipt])          ใบเสร็จ   (App\Models\Receipt)
     ตัวเลือก: 'heading' => 'span' (หัวข้อแบบ <span> ในตาราง) | 'b' (ค่าเริ่มต้น) ; 'editable' => false ปิดปุ่มแก้ไข
     ค่าที่แสดง = RentBill::billHead / Receipt::billHead ; บันทึกผ่าน POST /bill-head/{invoice|receipt}/{id} (BillHeadController)
     แก้แล้วอัปเดตทุกกล่องของเอกสารเดียวกันบนหน้า ([data-bill-head="type-id"]) ไม่ต้องรีโหลด
     JS เป็น vanilla (ใช้ได้ทั้งหน้าเต็ม / partial ที่โหลดด้วย AJAX / ก่อน jQuery โหลด) --}}
@php
    $bh_doc = $doc ?? null;
    $bh_type = $bh_doc instanceof \App\Models\Receipt ? 'receipt' : 'invoice';
    $bh = $bh_doc ? $bh_doc->billHead() : null;
    $bh_default = $bh_doc ? $bh_doc->billHeadDefault() : null;
    $bh_heading = $heading ?? 'b';
    $bh_editable = ($editable ?? true) && $bh_doc;
@endphp
@if ($bh)
<div class="bill-head-box clearfix" data-bill-head="{{ $bh_type }}-{{ $bh_doc->id }}"
     data-bh-type="{{ $bh_type }}" data-bh-id="{{ $bh_doc->id }}" data-bh-token="{{ csrf_token() }}"
     data-bh-head='@json($bh)' data-bh-default='@json($bh_default)'>
    {{-- ปุ่มแก้ไขชิดขวา (float) — วางก่อนหัวข้อเพื่อให้อยู่บรรทัดเดียวกับ "รายละเอียดหัวบิล" --}}
    @if (!empty($statusInvoice))
        {{-- 'statusInvoice' => $invoice : สถานะบิล (บน) + ปุ่มแก้ไขหัวบิล (ล่าง) ชิดขวา คนละบรรทัด --}}
        <div class="float-end d-flex flex-column align-items-end gap-2 ms-1">
            @include('bill.partials.bill-status-badge', ['invoice' => $statusInvoice])
            @if ($bh_editable)
                <button type="button" class="btn btn-sm btn-label-warning py-2 px-2 bill-head-edit" title="แก้ไขหัวบิล">
                    <i class="ti ti-pencil" style="font-size: 14px;"></i> แก้ไขหัวบิล
                </button>
            @endif
        </div>
    @elseif ($bh_editable)
        <button type="button" class="btn btn-sm btn-label-warning py-2 px-2 ms-1 me-2 float-end bill-head-edit" title="แก้ไขหัวบิล">
            <i class="ti ti-pencil" style="font-size: 14px;"></i> แก้ไขหัวบิล
        </button>
    @endif
    @if ($bh_heading === 'span')
        <span style="color: black; font-weight: 500;">รายละเอียดหัวบิล</span>
    @else
        <b class="text-black">รายละเอียดหัวบิล</b>
    @endif
    <br>
    <span class="bh-name">{{ $bh['name'] ?: '-' }}</span><span class="bh-branch">{{ $bh['branch'] ? ' ('.$bh['branch'].')' : '' }}</span> <br>
    {{-- ที่อยู่ไม่แสดงบนจอ (ผู้ใช้สั่ง) — ยังแก้ได้ในฟอร์ม และพิมพ์ในไฟล์ PDF --}}
    เลขประจำตัวผู้เสียภาษี <span class="bh-id">{{ $bh['id_card_number'] ?: '-' }}</span> <br>
    โทร <span class="bh-phone">{{ $bh['phone'] ?: '-' }}</span>
</div>

@once
<script>
(function () {
    if (window.__billHeadBound) { return; }
    window.__billHeadBound = true;

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function readJson(el, key) {
        try { return JSON.parse(el.getAttribute(key) || '{}'); } catch (e) { return {}; }
    }
    // modal ผังห้อง: คืนตำแหน่ง scroll หลัง Swal เปิด (กันเด้งขึ้นบนสุด)
    function keepScroll() {
        var sc = document.querySelector('.modal.show .modal-body') || document.querySelector('.modal.show');
        var top = sc ? sc.scrollTop : null;
        return function () { if (sc && top !== null) requestAnimationFrame(function () { sc.scrollTop = top; }); };
    }

    // อัปเดตทุกกล่องหัวบิลของเอกสารเดียวกันบนหน้า
    function render(key, head, def) {
        document.querySelectorAll('.bill-head-box[data-bill-head="' + key + '"]').forEach(function (box) {
            box.setAttribute('data-bh-head', JSON.stringify(head));
            if (def) box.setAttribute('data-bh-default', JSON.stringify(def));
            box.querySelector('.bh-name').textContent = head.name || '-';
            box.querySelector('.bh-branch').textContent = head.branch ? ' (' + head.branch + ')' : '';
            box.querySelector('.bh-id').textContent = head.id_card_number || '-';
            box.querySelector('.bh-phone').textContent = head.phone || '-';
        });
    }

    function field(id, label, value, placeholder, textarea) {
        var input = textarea
            ? '<textarea id="' + id + '" class="form-control" rows="2" placeholder="' + esc(placeholder) + '">' + esc(value) + '</textarea>'
            : '<input id="' + id + '" type="text" class="form-control" value="' + esc(value) + '" placeholder="' + esc(placeholder) + '">';
        return '<div class="mb-2 text-start"><label class="form-label mb-1" for="' + id + '">' + label + '</label>' + input + '</div>';
    }

    function openEditor(box) {
        var type = box.getAttribute('data-bh-type');
        var id = box.getAttribute('data-bh-id');
        var head = readJson(box, 'data-bh-head');
        var def = readJson(box, 'data-bh-default');
        var isReceipt = type === 'receipt';
        var restore = keepScroll();

        Swal.fire({
            title: 'แก้ไขหัวบิล' + (isReceipt ? 'ใบเสร็จรับเงิน' : 'ใบแจ้งหนี้'),
            width: 640,
            html:
                field('bh_f_name', 'ชื่อ / ชื่อบริษัท', head.name, def.name) +
                (isReceipt ? field('bh_f_branch', 'สาขา (ถ้ามี เช่น สำนักงานใหญ่)', head.branch, def.branch || 'เว้นว่างได้') : '') +
                field('bh_f_id', 'เลขประจำตัวผู้เสียภาษี', head.id_card_number, def.id_card_number) +
                field('bh_f_phone', 'โทร', head.phone, def.phone) +
                '<div class="text-start text-muted" style="font-size:13px;">* แก้เฉพาะเอกสารใบนี้ ข้อมูลผู้เช่าไม่เปลี่ยน — กด "ใช้ข้อมูลเดิม" เพื่อกลับไปใช้ข้อมูลผู้เช่า' +
                (isReceipt ? '/หัวบิลของใบแจ้งหนี้' : '') + '</div>',
            showCancelButton: true,
            showDenyButton: true,
            confirmButtonText: 'บันทึก',
            denyButtonText: 'ใช้ข้อมูลเดิม',
            cancelButtonText: 'ยกเลิก',
            focusConfirm: false,
            didOpen: restore,
            preConfirm: function () {
                var p = Swal.getPopup();
                return {
                    name: p.querySelector('#bh_f_name').value,
                    branch: isReceipt ? p.querySelector('#bh_f_branch').value : '',
                    id_card_number: p.querySelector('#bh_f_id').value,
                    phone: p.querySelector('#bh_f_phone').value
                };
            }
        }).then(function (res) {
            if (!res.isConfirmed && !res.isDenied) { return; }
            // ใช้ข้อมูลเดิม = ล้างค่าที่แก้ทั้งหมด ; บันทึก = ช่องที่ตรงกับค่าเริ่มต้นไม่ต้องเก็บซ้ำ (ผู้เช่าแก้ข้อมูลทีหลัง หัวบิลจะตามไปด้วย)
            var data = res.isDenied ? {} : res.value;
            var body = new FormData();
            // ไม่มีช่องที่อยู่ (ผู้ใช้ไม่เอา) — ไม่ส่ง address → server คงค่าเดิมไว้
            ['name', 'branch', 'id_card_number', 'phone'].forEach(function (k) {
                var v = (data[k] || '').trim();
                if (v === String(def[k] || '').trim()) { v = ''; }
                body.append(k, v);
            });
            // CSRF: หน้า layout/inc_header ไม่มี meta csrf-token → ใช้ token ที่ฝังในกล่อง (สำรอง meta / input _token)
            var tokenEl = document.querySelector('meta[name="csrf-token"]') || document.querySelector('input[name="_token"]');
            var token = box.getAttribute('data-bh-token') || (tokenEl ? (tokenEl.content || tokenEl.value) : '');
            body.append('_token', token);
            fetch('/bill-head/' + type + '/' + id, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: body
            }).then(function (r) {
                return r.json().catch(function () { return {}; }).then(function (j) { return { ok: r.ok, json: j }; });
            }).then(function (r) {
                if (!r.ok || !r.json.head) {
                    var msg = (r.json && (r.json.message || (r.json.errors && Object.values(r.json.errors)[0][0]))) || 'กรุณาลองใหม่อีกครั้ง';
                    Swal.fire({ title: 'บันทึกหัวบิลไม่สำเร็จ', text: msg, icon: 'error', didOpen: keepScroll() });
                    return;
                }
                render(type + '-' + id, r.json.head, r.json.default);
                Swal.fire({ title: 'บันทึกหัวบิลแล้ว', icon: 'success', timer: 1200, showConfirmButton: false, didOpen: keepScroll() });
            }).catch(function () {
                Swal.fire({ title: 'บันทึกหัวบิลไม่สำเร็จ', text: 'เชื่อมต่อเซิร์ฟเวอร์ไม่ได้', icon: 'error' });
            });
        });
    }

    document.addEventListener('click', function (e) {
        var btn = e.target.closest ? e.target.closest('.bill-head-edit') : null;
        if (!btn) { return; }
        e.preventDefault();
        openEditor(btn.closest('.bill-head-box'));
    });
})();
</script>
@endonce
@endif
