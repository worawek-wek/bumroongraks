{{-- เลือกหมวดหมู่การแจ้ง (name="type") — ใช้ในฟอร์มเพิ่มการแจ้ง room/index และ notificate/index
     ส่ง id_prefix ได้ถ้าต้องการ id ไม่ชนกัน (ค่าเริ่มต้น notiType → notiType1..4)
     แสดงเฉพาะหมวดที่ผู้ใช้มีสิทธิ์ (Notificate::allowedTypeList — สิทธิ์ 71-74) --}}
@php $nt_prefix = $id_prefix ?? 'notiType'; $nt_list = \App\Models\Notificate::allowedTypeList(); @endphp
<div class="col-12 mt-3">
    <label class="form-label d-block">หมวดหมู่การแจ้ง</label>
    <div class="d-flex flex-wrap gap-4">
        @forelse ($nt_list as $nt_value => $nt)
            <div class="form-check mb-0">
                <input name="type" class="form-check-input" type="radio" value="{{ $nt_value }}" id="{{ $nt_prefix.$nt_value }}" @checked($loop->first) />
                <label class="form-check-label" for="{{ $nt_prefix.$nt_value }}">
                    <span style="color: {{ $nt['color'] }};">@include('partials.notificate-icon', ['type' => $nt_value])</span>
                    {{ $nt['label'] }}
                </label>
            </div>
        @empty
            <div class="text-danger small">ไม่มีสิทธิ์แจ้งหมวดใด</div>
        @endforelse
    </div>
</div>
