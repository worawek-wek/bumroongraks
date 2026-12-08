@include('partials.room-card-colors') {{-- สีสถานะห้อง (ใช้ร่วมหน้าบิลค่าเช่าแบบ Box) --}}
<style>
    .room-footer{
        position:absolute;
        bottom:0;
        left:0;
        width:100%;
        height:35px;
        background:#3f3f3f57;
        display:flex;
        align-items:center;
        padding-left:12px;
        color:white;
        border-bottom-left-radius:10px;
        border-bottom-right-radius:10px;
    }
    /* แถบบนการ์ด: วันที่เข้าพักของห้องที่มีการจอง (คู่กับ .room-footer แถบการแจ้งด้านล่าง) */
    .room-header{
        position:absolute;
        top:0;
        left:0;
        width:100%;
        height:30px;
        background:#3f3f3f57;
        display:flex;
        align-items:center;
        gap:6px;
        padding-left:12px;
        color:white;
        font-size:14px;
        font-weight:600;
        z-index:3;
        border-top-left-radius:10px;
        border-top-right-radius:10px;
    }
    .room-header-more{
        margin-left:4px;
        padding:0 6px;
        border-radius:10px;
        background:rgba(255,255,255,0.3);
        font-size:12px;
    }
    /* ไอคอนหมวดหมู่การแจ้งในแถบล่าง (1 ไอคอนต่อหมวด) */
    .room-footer{ gap:10px; }
    .room-footer-icon{ display:inline-flex; align-items:center; gap:2px; font-size:15px; line-height:1; }
    .room-footer-date{ font-size:12px; font-weight:700; letter-spacing:.2px; }   /* วันที่ย้ายออก ต่อท้ายไอคอนแจ้งย้ายออก */
    .room-footer-icon small{ font-size:11px; font-weight:700; }    /* Tooltip ค่าเช่า แสดงตอน hover ที่ห้อง */
    .room-box{ position:relative; }
    .room-rent-tip{
        position:absolute;
        bottom:100%;                 /* ลอยเหนือกล่องห้อง ไม่ทับเลขห้อง */
        left:50%;
        transform:translateX(-50%) translateY(4px);
        margin-bottom:2px;
        background:#111827;
        color:#fff;
        font-size:13px;
        font-weight:600;
        padding:5px 12px;
        border-radius:16px;
        white-space:nowrap;
        opacity:0;
        visibility:hidden;
        transition:opacity .15s ease, transform .15s ease;
        z-index:5;
        pointer-events:none;
        box-shadow:0 4px 12px rgba(0,0,0,0.25);
    }
    /* หางลูกศรชี้ลงไปที่กล่องห้อง */
    .room-rent-tip::after{
        content:"";
        position:absolute;
        top:100%;
        left:50%;
        transform:translateX(-50%);
        border:5px solid transparent;
        border-top-color:#111827;
    }
    .room-box:hover .room-rent-tip{
        opacity:1;
        visibility:visible;
        transform:translateX(-50%) translateY(0);
    }
</style>
<div class="tab-pane fade show" id="pills-home" role="tabpanel"
aria-labelledby="pills-home-tab" tabindex="0">
    <div class="card card-body shadow-none" style="padding: 10px;">
        {{-- จัดกลุ่มตามชื่อชั้น (รวมทุกตึก) — ไม่แสดงหัวตึก; ลำดับห้องในชั้นเรียงตามตึกจาก RoomController::datatable --}}
        @php $currentFloor = null; @endphp
        @foreach ($list_data as $key => $row)
            @php $floorKey = trim((string) optional($row->floor)->name); @endphp
            @if ($currentFloor !== $floorKey)
                @if (!is_null($currentFloor))
                    </div></div>
                @endif
                @php $currentFloor = $floorKey; @endphp
                <div class="mb-4 {{ $loop->first ? 'mt-3' : '' }}">
                    <div class="d-flex align-items-center mb-3" style="gap:12px;">
                        <span style="display:inline-block;padding:5px 16px;background:#f1f0f6;color:#5d586c;font-size:16px;font-weight:600;border-radius:20px;white-space:nowrap;">{{ optional($row->floor)->name ?? 'ไม่ระบุชั้น' }}</span>
                        <span style="flex:1;height:1px;background:#e9e8ed;"></span>
                    </div>
                    <div class="row g-3 new_box">
            @endif
            <div class="col-md-6 col-lg5 mt-2 room-box" style="cursor: pointer" data-bs-toggle="modal"
                @if ($row->status == 0)
                    onclick="window.location.href='/room/reserve/{{ $row->id }}'"
                @else
                    data-bs-target="#insurance"
                    onclick="view({{ $row->id }})"  {{-- รายละเอียด --}}
                @endif
                >
                <span class="room-rent-tip">ค่าเช่า {{ number_format($row->monthly_rent) }} บาท/เดือน</span>
                <h5 class="card-title mb-1 text-center" style="color: black"><b>{{ $row->room_name }}</b></h5>
                {{-- สีการ์ด = Room::mapCardClass (ใช้ร่วมหน้าบิลค่าเช่าแบบ Box); $bill_247_rooms = ห้องที่มีบิลค้าง (Room::overdueRoomIds) ไม่ส่งมา → query ทีละห้องแบบเดิม --}}
                <div class="card m-2 mx-3
                    {{ $row->mapCardClass(isset($bill_247_rooms) ? isset($bill_247_rooms[$row->id]) : $row->rent_bill_247()->exists(), $status_room, $row->status_name) }}
                    card-check shadow-sm">
                    @php
                        // วันที่เข้าพักของการจอง (รวมจองซ้อน) เรียงใกล้สุดก่อน → แสดงบนแถบบน
                        $reserve_dates = $row->occupancy_reserve
                            ->map(fn($o) => optional($o->room_for_rent)->start_stay_date)
                            ->filter()
                            ->sort()
                            ->values();
                    @endphp
                    @if ($reserve_dates->isNotEmpty())
                        <div class="room-header" title="วันที่เข้าพัก{{ $reserve_dates->count() > 1 ? ' : '.$reserve_dates->map(fn($d) => date('j/n/y', strtotime($d)))->implode(', ') : '' }}">
                            <i class="fa-solid fa-right-to-bracket"></i>
                            <span>{{ date('j/n/y', strtotime($reserve_dates->first())) }}</span>
                            @if ($reserve_dates->count() > 1)
                                <span class="room-header-more">+{{ $reserve_dates->count() - 1 }}</span>
                            @endif
                        </div>
                    @endif
                    <div class="card-body text-center p-3" style="position: relative; display: inline-block;height: 130px;">
                        @if($row->status > 0)
                            <i class="fa fa-user" style="font-size: 95px; color: #fff;"></i>
                        @else
                            <span style="color: gray; font-weight: 400; font-size: 1.3rem; position:absolute; top:50%; left:50%; transform:translate(-50%,-50%); white-space:nowrap;">ห้องว่าง</span>
                        @endif
                        @foreach ($row->occupancy_reserve as $i => $occupancy_reserve)
                            {{-- @if (@$row->occupancy_reserve) --}}
                            @php
                                $top = ($reserve_dates->isNotEmpty() ? 32 : 18) + ($i * 18); // ระยะซ้อนแนวตั้ง (มีแถบวันที่เข้าพักด้านบน → ขยับลงไม่ให้ทับ)
                                $scale = max(0.55, 1 - ($i * 0.13));   // จองซ้อนกัน → ไล่ขนาดใหญ่ไปเล็ก
                                $isDay = optional($occupancy_reserve)->booking_type == 1;
                            @endphp

                            <div style="position:absolute; top:{{ $top }}%; left:50%; transform:translateX(-50%) scale({{ $scale }}); transform-origin:top center; z-index:2;
                                        background:{{ $isDay ? '#fee2e2' : '#dbeafe' }}; color:{{ $isDay ? '#dc2626' : '#2563eb' }}; border:1px solid {{ $isDay ? '#dc2626' : '#2563eb' }};
                                        padding:8px 14px; border-radius:20px; font-size:13px; font-weight:700;
                                        white-space:nowrap; display:inline-flex; align-items:center; gap:5px;">
                                <i class="ti ti-calendar-check"></i>{{ $isDay ? 'จองรายวัน' : 'จองรายเดือน' }}
                            </div>
                            {{-- @endif --}}
                        @endforeach


                    </div>
                    @php $row_notis = $row->notificate->whereIn('type', \App\Models\Notificate::allowedTypes()); /* เฉพาะหมวดที่มีสิทธิ์ (71-74) */ @endphp
                    @if ($row_notis->isNotEmpty())
                        @php
                            // การแจ้งที่ยังไม่อนุมัติ แยกตามหมวด → 1 ไอคอนต่อหมวด, มีหลายรายการขึ้นตัวเลข
                            // แจ้งย้ายออก (type 3) ขึ้นหน้าสุดเสมอ (มีวันที่ย้ายออกต่อท้าย) ที่เหลือเรียงตามลำดับหมวด
                            $noti_types = $row_notis->groupBy(fn($n) => (int) $n->type)
                                ->sortBy(fn($g, $t) => (int) $t === 3 ? -1 : (int) $t);
                        @endphp
                        <div class="room-footer" style="cursor: pointer;"
                            title="ดูการแจ้ง: {{ $noti_types->map(fn($g, $t) => (\App\Models\Notificate::TYPES[$t]['label'] ?? 'การแจ้ง').($g->count() > 1 ? ' ('.$g->count().')' : ''))->implode(', ') }}"
                            onclick="event.stopPropagation(); openRoomNotificate({{ $row->id }})">
                            @foreach ($noti_types as $noti_type => $noti_group)
                                @php
                                    // แจ้งย้ายออก (type 3) → โชว์วันที่ย้ายออกที่ใกล้สุดต่อท้ายไอคอน (notificates.move_out_date อาจว่างได้)
                                    $move_out_date = (int) $noti_type === 3
                                        ? $noti_group->pluck('move_out_date')->filter()->sort()->first()
                                        : null;
                                @endphp
                                <span class="room-footer-icon">
                                    @include('partials.notificate-icon', ['type' => $noti_type])
                                    @if ($move_out_date)<span class="room-footer-date">{{ date('j/n/y', strtotime($move_out_date)) }}</span>@endif
                                    @if ($noti_group->count() > 1)<small>{{ $noti_group->count() }}</small>@endif
                                </span>
                            @endforeach
                        </div>
                    @endif

                </div>
                    <p class="current-tenant text-center my-2" style="color: rgb(40, 40, 40); font-weight: 430; white-space: normal; word-break: break-word; line-height: 1.4;">
                        {{ $row->status > 1 ? optional(optional($row->room_for_rent_main)->renter)->fullName() : '' }}
                    </p>
            </div>

                            {{-- if (strlen($renter_name) > 40) {
                            }else{
                            } --}}
            @endforeach
            @if (!is_null($currentFloor))
                </div></div>
            @endif
    </div>
</div>
<div class="tab-pane fade" id="pills-profile" role="tabpanel"
aria-labelledby="pills-profile-tab" tabindex="0">
<table class="datatables-basic table dataTable no-footer dtr-column"
    id="DataTables_Table_0" aria-describedby="DataTables_Table_0_info">
    <thead class="border-top">
        <tr class=" table-info">
            <th class="control sorting_disabled dtr-hidden" rowspan="1"
                colspan="1" style="width: 0px; display: none;"
                aria-label=""></th>
            <th class="sorting_disabled dt-checkboxes-cell dt-checkboxes-select-all"
                rowspan="1" colspan="1" style="width: 18px;"
                data-col="1" aria-label="">
            #
            </th>
            <th class="text-center" tabindex="0" style="width: 150px;">
                ห้อง
            </th>
            <th class="text-center">
                ผู้เช่า</th>
            <th class="text-center">
                สถานะห้อง
            </th>
            <th class="text-center">
                สถานะสัญญา
            </th>
        </tr>
    </thead>
    <tbody>
        @foreach ($list_data as $key => $row2)
            @php
                $today = Carbon\Carbon::today();
                $endDate = Carbon\Carbon::parse($row2->contract_end_date); // สมมุติว่า field = contract_end_date
                $daysLeft = $today->diffInDays($endDate, false); // false = ให้ได้ค่าติดลบถ้าเลยแล้ว

                $onclick = '';
                    if ($row2->status != 0){
                        // if($row2->status == 1 && $row2->rent_bill_status != 5){
                        //     $onclick = 'style="cursor: pointer" onclick="openReservation('.$row2->rent_bill_id.')"';
                        // // }else if($row2->status == 1 && $row2->receipt_status_id != 5){

                        // }else{
                            $onclick = 'style="cursor: pointer" data-bs-toggle="modal" data-bs-target="#insurance" onclick="view('.$row2->id.')"';
                        // }
                    }
            @endphp
            <tr class="odd @if($row2->status > 1) @if($daysLeft <= 60 && $daysLeft >= 0) bg-danger-subtle  {{-- ห้องใกล้ครบกำหนด --}}@elseif($daysLeft < 0)bg-secondary-subtle {{-- ห้องที่หมดสัญญาแล้ว --}}@endif @endif" {{ $onclick }}>
                <td class="text-center">
                    {{ $loop->iteration }}
                </td>
                <td class="text-center" {!! $onclick !!} >
                    {{ $row2->room_name }}
                </td>
                <td class="text-center"  {!! $onclick !!} >
                    @if ($row2->status_name != "ห้องว่าง")
                        <span class="text-truncate">{{ optional(optional($row2->room_for_rent_main)->renter)->fullName() }}</span>
                    @endif
                </td>
                <td class="text-center"  {!! $onclick !!}>
                    @if($row2->status == 1 && $row2->rent_bill_status != 5)
                        <span class="badge bg-info" style="font-size: unset;" text-capitalized="">ห้องจอง<span class="text-danger">(ค้างชำระ)</span></span>
                    {{-- @elseif($row2->status == 1 && $row2->receipt_status_id != 5)
                        <span class="badge bg-info" style="font-size: unset;" text-capitalized="">ห้องจอง<span class="text-warning">(รอคอนเฟิร์มบิล)</span></span></td> --}}
                    @else
                        <span class="badge bg-{{ $status_room[$row2->status_name] }}" style="font-size: unset;" text-capitalized="">{{ $row2->status_name }}</span>
                    @endif
                </td>
                <td class="text-center text-danger"  {!! $onclick !!}>
                    @if($row2->status > 1) @if($daysLeft <= 60 && $daysLeft >= 0) ห้องใกล้หมดสัญญา @elseif($daysLeft < 0) ห้องที่หมดสัญญาแล้ว @endif @endif
                </td>
            </tr>
        @endforeach

    </tbody>
</table>
<!-- END: Data List -->
<!-- BEGIN: Pagination -->

</div>



<script>
    // ห่อด้วย IIFE + ใช้ var กัน SyntaxError ตอน partial ถูกโหลดซ้ำ (auto-refresh/ค้นหา)
    (function () {
        if (typeof applyTenantVisibility === 'function') {
            applyTenantVisibility();
        } else {
            var isChecked = localStorage.getItem('showTenant') === 'true';
            $('#toggleTenant').prop('checked', isChecked);
            $('.current-tenant').toggle(isChecked);
        }

        $('#checkAll').off('change.roomTable').on('change.roomTable', function() {
            $('.check-list-td').prop('checked', this.checked);
        });
        $('.check-list-td').off('change.roomTable').on('change.roomTable', function() {
            // ตรวจสอบสถานะของ checkbox ทั้งหมดที่มี class="check-list-td"
            var totalCheckboxes = $('.check-list-td').length;
            var checkedCheckboxes = $('.check-list-td:checked').length;

            // ถ้าทุก checkbox ถูกเลือก ให้เลือก checkAll
            $('#checkAll').prop('checked', checkedCheckboxes === totalCheckboxes);

            // ถ้าไม่มี checkbox ที่ถูกเลือกเลย จะทำให้ checkAll ถูกยกเลิก
            if (checkedCheckboxes === 0) {
                $('#checkAll').prop('checked', false);
            }
        });
    })();
</script>
