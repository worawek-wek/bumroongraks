{{-- ฟอร์มสิทธิ์เริ่มต้นของตำแหน่ง — โหลดเข้า #position-permission-body ใน user/index (SettingController::position_permission) --}}
<form id="position_permission_form" data-position-id="{{ $position->id }}">
    @csrf
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <span class="badge bg-label-primary fs-6 px-3 py-2">
                <i class="ti ti-crown me-1"></i> {{ $position->position_name }}
            </span>
            <small class="text-muted ms-2">
                เปิดสิทธิ์ <span class="pp-count-on">0</span> / <span class="pp-count-all">0</span> รายการ
            </small>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-sm btn-label-success" onclick="ppToggleAll(true)"><i class="ti ti-checks me-1"></i> เลือกทั้งหมด</button>
            <button type="button" class="btn btn-sm btn-label-secondary" onclick="ppToggleAll(false)"><i class="ti ti-square me-1"></i> ไม่เลือกทั้งหมด</button>
        </div>
    </div>

    <div class="row g-3">
        @foreach ($groups as $group)
            @php $items = $perms->get($group->id, collect()); @endphp
            @continue($items->isEmpty())
            <div class="col-md-6 col-xl-4">
                <div class="card border shadow-none h-100 pp-group">
                    <div class="card-header d-flex align-items-center justify-content-between py-2 px-3 bg-label-secondary">
                        <span class="fw-semibold"><i class="ti ti-shield-lock me-1 text-main"></i>{{ $group->name }}</span>
                        <div class="form-check form-switch m-0" title="เลือก/ไม่เลือกทั้งกลุ่ม">
                            <input class="form-check-input pp-group-toggle" type="checkbox">
                        </div>
                    </div>
                    <div class="card-body py-2 px-3">
                        @foreach ($items as $perm)
                            <div class="form-check my-2">
                                <input class="form-check-input pp-item" type="checkbox" name="permission_id[]"
                                       id="pp{{ $perm->id }}" value="{{ $perm->id }}"
                                       {{ ($defaults[$perm->id] ?? 1) == 1 ? 'checked' : '' }}>
                                <label class="form-check-label" for="pp{{ $perm->id }}">{{ $perm->name }}</label>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="alert alert-info d-flex align-items-start mt-4 mb-0">
        <i class="ti ti-info-circle me-2 mt-1"></i>
        <div>
            สิทธิ์นี้จะถูกใช้เป็นค่าเริ่มต้นเมื่อ <b>เปลี่ยนตำแหน่ง</b> หรือ <b>เพิ่มบุคลากร</b> เป็นตำแหน่ง “{{ $position->position_name }}”
            @if ($user_count > 0)
                <div class="mt-1">และเมื่อบันทึก สิทธิ์ของบุคลากรตำแหน่งนี้ที่มีอยู่แล้วในสาขา ({{ $user_count }} คน) จะเปลี่ยนตามทันที</div>
            @endif
        </div>
    </div>

    <div class="modal-footer rounded-0 justify-content-center pb-0">
        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">ปิด</button>
        <button type="submit" class="btn btn-main">บันทึก</button>
    </div>
</form>
