@php
    $nt_cur = \App\Models\Notificate::TYPES[(int) $notificate->type] ?? null;
    $noti_user = Auth::user();
    $can_approve_noti  = $notificate->canApprove($noti_user);   // ช่างซ่อม (แจ้งซ่อม) / สิทธิ์ 69 (หมวดอื่น)
    $can_complete_noti = $notificate->canComplete($noti_user);  // ธุระการ หลังช่างอนุมัติ
    $can_cancel_noti   = $notificate->canCancel($noti_user);    // ธุระการ ก่อนปิดงาน
@endphp
<div class="modal-header rounded-0">
    <h5 class="modal-title" id="e_exampleModalLabel1">&nbsp;รายละเอียด การแจ้ง ห้อง <span class="notificate-name-text">{{ optional($notificate->room)->name }}</span></h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body" data-noti-detail="{{ $notificate->id }}">
    <div class="row g-3 p-4">
        {{-- หมวดหมู่ + สถานะ (อ่านอย่างเดียว) --}}
        <div class="col-sm-6 mt-3">
            <label class="form-label d-block">หมวดหมู่การแจ้ง</label>
            <span class="badge rounded-pill text-white" style="background: {{ $nt_cur['color'] ?? '#6b7280' }}; font-size: 15px; padding: 8px 16px;">
                @include('partials.notificate-icon', ['type' => $notificate->type])
                {{ $notificate->type_label }}
            </span>
        </div>
        @if (!$notificate->is_normal_status) {{-- สถานะ "ปกติ" (หมวดที่ไม่ใช่แจ้งซ่อม ยังไม่ปิดงาน) ไม่แสดงสถานะ --}}
        <div class="col-sm-6 mt-3">
            <label class="form-label d-block">สถานะ</label>
            <span style="font-size: 15px;">{!! $notificate->status_badge !!}</span>
        </div>
        @endif
        {{-- ช่างกดอนุมัติ = ฟอร์มแก้ไขได้ (ห้อง/เรื่อง/รายละเอียด บังคับกรอก) แล้วกด "อนุมัติ" ด้านล่างเพื่อบันทึก+อนุมัติ ธุรการเห็นข้อมูลที่แก้ --}}
        @if ($can_approve_noti)
            <div class="col-12">
                <div class="alert alert-warning py-2 mb-0"><i class="fas fa-pen me-1"></i> ตรวจ/แก้ไขรายละเอียดให้ถูกต้อง แล้วกด "อนุมัติ" ด้านล่าง</div>
            </div>
        @endif
        <div class="col-sm-4">
            <label class="form-label">ห้อง @if ($can_approve_noti)<span class="text-danger">*</span>@endif</label>
            @if ($can_approve_noti)
                <select name="ref_room_id" class="form-select" required>
                    @foreach ($rooms as $ro)
                        <option value="{{ $ro->id }}" @selected($ro->id == $notificate->ref_room_id)>{{ $ro->name }}</option>
                    @endforeach
                </select>
            @else
                <input type="text" class="form-control notificate-name" value="{{ optional($notificate->room)->name }}" readonly>
            @endif
        </div>
        @if ((int) $notificate->type === \App\Models\Notificate::TYPE_REPAIR)
            @if ($can_approve_noti)
                {{-- เปลี่ยนอุปกรณ์/จำนวนได้ — ระบบคืนสต็อกของเดิมแล้วตัดของใหม่ตอนอนุมัติ (สต็อกที่แสดงรวมจำนวนที่การแจ้งนี้ตัดไว้แล้ว) --}}
                <div class="col-sm-5 noti-equipment-wrap">
                    <label class="form-label">อุปกรณ์ <span class="text-muted">(ตัดสต็อก)</span></label>
                    <select name="ref_equipment_id" class="form-select">
                        <option value="">ไม่ใช้อุปกรณ์</option>
                        @foreach ($equipments as $eq)
                            @php $eq_stock = (int) $eq->quantity + ($eq->id == $notificate->ref_equipment_id ? (int) $notificate->qty : 0); @endphp
                            <option value="{{ $eq->id }}" data-stock="{{ $eq_stock }}" @selected($eq->id == $notificate->ref_equipment_id) @disabled($eq_stock <= 0)>
                                {{ $eq->name }} (คงเหลือ {{ $eq_stock }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-3 noti-equipment-wrap">
                    <label class="form-label">จำนวน</label>
                    <input name="qty" type="number" min="1" step="1" class="form-control" value="{{ $notificate->ref_equipment_id ? $notificate->qty : '' }}">
                </div>
            @else
                <div class="col-sm-5">
                    <label class="form-label">อุปกรณ์ (ตัดสต็อกแล้ว)</label>
                    <input type="text" class="form-control" value="{{ $notificate->equipment ? $notificate->equipment->name : 'ไม่ได้เลือกอุปกรณ์' }}" readonly>
                </div>
                <div class="col-sm-3">
                    <label class="form-label">จำนวน</label>
                    <input type="number" class="form-control" value="{{ $notificate->qty }}" readonly>
                </div>
            @endif
        @endif

        @if ((int) $notificate->type === 3 || !empty($notificate->move_out_date))
        <div class="col-sm-4">
            <label class="form-label">วันที่ต้องการแจ้งออก <span class="text-warning">(กรณีแจ้งย้ายออก)</span></label>
            <input type="date" name="move_out_date" class="form-control noti-move-out-date" value="{{ $notificate->move_out_date ? date('Y-m-d', strtotime($notificate->move_out_date)) : '' }}" @if (!$can_approve_noti) readonly @endif>
        </div>
        @endif

        <div class="col-sm-12">
            <label class="form-label">เรื่องที่แจ้ง @if ($can_approve_noti)<span class="text-danger">*</span>@endif</label>
            <input name="title" class="form-control" value="{{ $notificate->title }}" @if ($can_approve_noti) required @else readonly @endif>
        </div>

        {{-- รายละเอียดแยก 2 ช่อง: ธุรการ (detail ตอนแจ้ง — อ่านอย่างเดียว) / ช่างซ่อม (tech_detail กรอกตอนอนุมัติ) --}}
        <div class="col-sm-6">
            <label class="form-label"><i class="fas fa-user-tie me-1"></i>รายละเอียด (ธุรการ)</label>
            <textarea class="form-control" rows="4" readonly>{{ $notificate->detail }}</textarea>
        </div>
        @php $tech_required = $can_approve_noti && (int) $notificate->type === \App\Models\Notificate::TYPE_REPAIR; @endphp
        <div class="col-sm-6">
            <label class="form-label"><i class="fas fa-tools me-1"></i>รายละเอียด (ช่างซ่อม) @if ($tech_required)<span class="text-danger">*</span>@endif</label>
            @if ($can_approve_noti)
                <textarea name="tech_detail" class="form-control" rows="4" placeholder="สาเหตุ / สิ่งที่ซ่อม / ข้อเสนอแนะ" @if ($tech_required) required @endif>{{ $notificate->tech_detail }}</textarea>
            @else
                <textarea class="form-control" rows="4" readonly placeholder="ช่างซ่อมยังไม่ได้กรอก">{{ $notificate->tech_detail }}</textarea>
            @endif
        </div>
        @if (!empty($notificate->image))
            <div class="col-sm-10 mt-3">
                <label>แนบรูปภาพ</label>
                <div class="preview-container">
                    <img src="/upload/notificate/{{ $notificate->image }}" alt="รูปการแจ้ง" style="width:50%">
                </div>
            </div>
        @endif

        {{-- ลำดับเหตุการณ์ --}}
        <div class="col-sm-12">
            <ul class="list-unstyled mb-0 small text-muted">
                <li><i class="fas fa-bullhorn me-1"></i> แจ้งโดย {{ optional($notificate->user)->name ?? '-' }} · {{ date('d/m/Y H:i', strtotime($notificate->created_at)) }}</li>
                @if ($notificate->approved_at)
                    <li><i class="fas fa-user-check me-1"></i> อนุมัติโดย {{ optional($notificate->approver)->name ?? '-' }} · {{ date('d/m/Y H:i', strtotime($notificate->approved_at)) }}</li>
                @endif
                @if ($notificate->closed_at)
                    <li><i class="{{ (int) $notificate->approve === \App\Models\Notificate::STATUS_CANCEL ? 'fas fa-ban' : 'fa fa-check' }} me-1"></i>
                        {{ $notificate->status_label }}โดย {{ optional($notificate->closer)->name ?? '-' }} · {{ date('d/m/Y H:i', strtotime($notificate->closed_at)) }}</li>
                @endif
            </ul>
        </div>

        <div class="modal-footer rounded-0 justify-content-center pb-0 gap-2">
            @if ($can_approve_noti)
                <button type="button" class="btn btn-warning waves-effect waves-light mt-3" onclick="notiAction({{ $notificate->id }}, 'approve')">
                    <i class="fas fa-user-check me-2"></i>อนุมัติ
                </button>
            @endif
            @if ($can_complete_noti)
                <button type="button" class="btn btn-success waves-effect waves-light mt-3" onclick="notiAction({{ $notificate->id }}, 'complete')">
                    <i class="fa fa-check me-2"></i>เสร็จสิ้น
                </button>
            @endif
            @if ($can_cancel_noti)
                <button type="button" class="btn btn-label-secondary waves-effect mt-3" onclick="notiAction({{ $notificate->id }}, 'cancel')">
                    <i class="fas fa-ban me-2"></i>ยกเลิกการแจ้ง
                </button>
            @endif
            @if (!$can_approve_noti && !$can_complete_noti && !$can_cancel_noti && !$notificate->is_normal_status)
                <span class="mt-3" style="font-size: large; color: {{ \App\Models\Notificate::STATUSES[(int) $notificate->approve]['color'] ?? '#6b7280' }};">
                    <i class="{{ \App\Models\Notificate::STATUSES[(int) $notificate->approve]['icon'] ?? '' }} me-1"></i>
                    {{ $notificate->status_label }}
                </span>
            @endif
        </div>
    </div>
</div>
