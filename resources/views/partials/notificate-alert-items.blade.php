{{-- รายการในแจ้งเตือนลอย (partials/notificate-alerts) — render จาก NotificateController::alerts
     is_tech = ช่างซ่อม (เห็นรายการรออนุมัติ + ปุ่มอนุมัติ) ; ไม่ใช่ = ธุระการ (เห็นที่ช่างอนุมัติแล้ว + ปุ่มเสร็จสิ้น/ยกเลิก) --}}
@forelse ($items as $noti)
    @php $nt = \App\Models\Notificate::TYPES[(int) $noti->type] ?? ['color' => '#6b7280']; @endphp
    <div class="noti-fab-item" data-id="{{ $noti->id }}">
        <span class="noti-fab-item-icon" style="background: {{ $nt['color'] }};">
            @include('partials.notificate-icon', ['type' => $noti->type])
        </span>
        <div class="noti-fab-item-body">
            <div class="noti-fab-item-title">
                ห้อง {{ optional($noti->room)->name }} · {{ $noti->title }}
            </div>
            <div class="noti-fab-item-meta">
                <span style="color: {{ $nt['color'] }};">{{ $noti->type_label }}</span>
                @if ($noti->equipment && $noti->qty > 0)
                    · {{ $noti->equipment->name }} × {{ $noti->qty }}
                @endif
            </div>
            <div class="noti-fab-item-meta">
                @if ($is_tech)
                    แจ้งเมื่อ {{ date('d/m/Y H:i', strtotime($noti->created_at)) }}
                @else
                    <i class="fas fa-user-check me-1"></i>ช่าง {{ optional($noti->approver)->name ?? '-' }} อนุมัติ
                    {{ $noti->approved_at ? date('d/m/Y H:i', strtotime($noti->approved_at)) : '' }}
                @endif
            </div>
            <div class="noti-fab-item-actions">
                @if ($is_tech)
                    @if ($noti->canApprove($user))
                        <button type="button" class="btn btn-sm btn-warning" onclick="notiOpenDetail({{ $noti->id }})">
                            <i class="fas fa-user-check me-1"></i>อนุมัติ
                        </button>
                    @endif
                @else
                    @if ($noti->canComplete($user))
                        <button type="button" class="btn btn-sm btn-success" onclick="notiAction({{ $noti->id }}, 'complete')">
                            <i class="fa fa-check me-1"></i>เสร็จสิ้น
                        </button>
                    @endif
                    @if ($noti->canCancel($user))
                        <button type="button" class="btn btn-sm btn-label-secondary" onclick="notiAction({{ $noti->id }}, 'cancel')">
                            <i class="fas fa-ban me-1"></i>ยกเลิก
                        </button>
                    @endif
                @endif
            </div>
        </div>
    </div>
@empty
    <div class="text-center text-muted py-3">ไม่มีรายการ</div>
@endforelse
