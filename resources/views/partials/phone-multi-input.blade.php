{{--
    ช่องเบอร์โทรหลายเบอร์ (เพิ่ม/ลบแถวได้) — ส่งเป็น phones[] → Branch::joinPhones() รวมเก็บใน branchs.phone คั่น ", "
    ใช้: @include('partials.phone-multi-input', ['phones' => $branch->phone_list, 'label' => 'เบอร์โทรติดต่อหอพัก'])
    JS เป็น vanilla + event delegation (ไม่พึ่ง jQuery — partial include ก่อน inc_js ได้)
--}}
@php
    $pmi_phones = array_values($phones ?? []);
    if (!$pmi_phones) $pmi_phones = [''];
    $pmi_required = $required ?? true;
@endphp
<div class="phone-multi" data-name="{{ $name ?? 'phones[]' }}">
    <label class="form-label">{{ $label ?? 'เบอร์โทรติดต่อ' }} @if ($pmi_required)<span class="text-danger">*</span>@endif</label>
    <div class="phone-multi-rows">
        @foreach ($pmi_phones as $i => $ph)
            <div class="input-group mb-2 phone-multi-row">
                <span class="input-group-text"><i class="ti ti-phone"></i></span>
                <input type="tel" name="{{ $name ?? 'phones[]' }}" class="form-control" value="{{ $ph }}"
                    placeholder="เบอร์โทร 9-10 หลัก" pattern="^\d{9,10}$" inputmode="numeric" maxlength="10"
                    title="กรอกตัวเลข 9-10 หลัก" @if ($pmi_required && $i === 0) required @endif>
                <button type="button" class="btn btn-outline-danger phone-multi-remove" title="ลบเบอร์นี้" @if ($i === 0) style="display:none;" @endif>
                    <i class="ti ti-trash"></i>
                </button>
            </div>
        @endforeach
    </div>
    <button type="button" class="btn btn-sm btn-label-primary phone-multi-add"><i class="ti ti-plus me-1"></i>เพิ่มเบอร์โทร</button>
</div>

@once
<script>
(function () {
    document.addEventListener('click', function (e) {
        var add = e.target.closest('.phone-multi-add');
        if (add) {
            var box = add.closest('.phone-multi');
            var rows = box.querySelector('.phone-multi-rows');
            var row = rows.querySelector('.phone-multi-row').cloneNode(true);
            var input = row.querySelector('input');
            input.value = '';
            input.removeAttribute('required'); // บังคับเฉพาะเบอร์แรก
            row.querySelector('.phone-multi-remove').style.display = '';
            rows.appendChild(row);
            input.focus();
            return;
        }
        var rm = e.target.closest('.phone-multi-remove');
        if (rm) {
            var r = rm.closest('.phone-multi-row');
            if (r.parentNode.querySelectorAll('.phone-multi-row').length > 1) r.remove();
        }
    });
    // พิมพ์ได้เฉพาะตัวเลข
    document.addEventListener('input', function (e) {
        if (e.target.matches('.phone-multi input[type="tel"]')) {
            var v = e.target.value.replace(/\D/g, '');
            if (v !== e.target.value) e.target.value = v;
        }
    });
})();
</script>
@endonce
