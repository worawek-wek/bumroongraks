{{-- ===== หัวกลุ่ม "ชั้น" แบบเดียวกับผังห้อง (room/table) — ใช้ทั้งมุมมอง Box และตาราง =====
     ชั้นชื่อเดียวกันของทุกตึกรวมเป็นกลุ่มเดียว (ไม่แสดงหัวตึก) ; controller เรียงด้วย Controller::sortByFloorGroup()
     แสดงหัวเมื่อ trim(fg_floor_name) เปลี่ยน
       Box   : @include('partials.floor-group-header', ['floor_name' => ..., 'first' => $loop->first])
       ตาราง : @include('partials.floor-group-header', ['floor_name' => ..., 'mode' => 'table', 'colspan' => 10]) --}}
@php
    $fgFloorName = trim((string) ($floor_name ?? '')) ?: 'ไม่ระบุชั้น';
    $fgBuildingName = trim((string) ($building_name ?? ''));
@endphp
@if (($mode ?? 'box') === 'table')
    <tr class="floor-group-row">
        <td colspan="{{ $colspan ?? 20 }}" style="background:#fff;padding:14px 8px 8px;">
            <div class="d-flex align-items-center" style="gap:12px;">
                <span style="display:inline-block;padding:5px 16px;background:#f1f0f6;color:#5d586c;font-size:16px;font-weight:600;border-radius:20px;white-space:nowrap;line-height:1.5;">{{ $fgFloorName }}</span>
                @if ($fgBuildingName !== '')
                    <span class="text-muted" style="font-size:14px;white-space:nowrap;line-height:1.5;"><i class="ti ti-building me-1"></i>{{ $fgBuildingName }}</span>
                @endif
                <span style="flex:1;height:1px;background:#e9e8ed;"></span>
            </div>
        </td>
    </tr>
@else
    <div class="col-12 floor-group-head {{ !empty($first) ? 'mt-2' : 'mt-4' }}">
        <div class="d-flex align-items-center" style="gap:12px;">
            <span style="display:inline-block;padding:5px 16px;background:#f1f0f6;color:#5d586c;font-size:16px;font-weight:600;border-radius:20px;white-space:nowrap;line-height:1.5;">{{ $fgFloorName }}</span>
            @if ($fgBuildingName !== '')
                <span class="text-muted" style="font-size:14px;white-space:nowrap;line-height:1.5;"><i class="ti ti-building me-1"></i>{{ $fgBuildingName }}</span>
            @endif
            <span style="flex:1;height:1px;background:#e9e8ed;"></span>
        </div>
    </div>
@endif
