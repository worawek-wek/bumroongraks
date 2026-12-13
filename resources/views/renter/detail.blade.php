{{-- เนื้อหา modal ดูรายละเอียดผู้เช่า (RenterController::detail) — แสดงอย่างเดียว ไม่มีแก้ไข
     สีตามประเภท: รายวัน = ฟ้า, รายเดือน = เขียว (เหมือนฟอร์มจอง) --}}
@php
    $isDaily = @$rfr->occupancy->booking_type == 1;
    $unit = $isDaily ? 'วัน' : 'เดือน';
    $isCurrent = $rfr->status == 1;

    $startDate = @$contract->contract_date ?? $rfr->start_stay_date;
    $period = @$contract->period ?? ($isDaily ? $rfr->period_day : $rfr->period);

    // วันสิ้นสุด: ใช้ค่าในสัญญา ถ้าไม่มีคำนวณแบบเดียวกับตาราง (รายวัน = เริ่ม + (วัน-1), รายเดือน = เริ่ม + เดือน)
    $endDate = @$contract->contract_end_date;
    if (!$endDate && @$contract->contract_date && $period) {
        $endDate = $isDaily
            ? date('Y-m-d', strtotime('+'.max($period - 1, 0).' days', strtotime($contract->contract_date)))
            : date('Y-m-d', strtotime("+{$period} months", strtotime($contract->contract_date)));
    }
    $endDate = $endDate ?? $rfr->end_stay_date;

    $fmt = fn ($d) => $d ? date('d/m/Y', strtotime($d)) : '-';

    // ความคืบหน้าสัญญา (เฉพาะผู้เช่าปัจจุบันที่มีวันเริ่ม-สิ้นสุด)
    $progress = null;
    $remainText = null;
    if ($isCurrent && $startDate && $endDate && strtotime($endDate) > strtotime($startDate)) {
        $today = strtotime(date('Y-m-d'));
        $s = strtotime($startDate);
        $e = strtotime($endDate);
        $progress = (int) round(max(0, min(1, ($today - $s) / ($e - $s))) * 100);
        $remainDays = (int) floor(($e - $today) / 86400);
        $remainText = $remainDays > 0 ? 'เหลืออีก '.number_format($remainDays).' วัน' : ($remainDays == 0 ? 'ครบกำหนดวันนี้' : 'เลยกำหนด '.number_format(abs($remainDays)).' วัน');
    }

    $initial = mb_substr(trim($renter->name ?? '') ?: '?', 0, 1);
    $idCardUrl = $renter->id_card_image ? asset('upload/renter/'.$renter->id_card_image) : null;
@endphp

<style>
    .rd-wrap { --rd-main: {{ $isDaily ? '#0891b2' : '#16a34a' }}; --rd-dark: {{ $isDaily ? '#0e7490' : '#15803d' }}; --rd-soft: {{ $isDaily ? '#ecfeff' : '#f0fdf4' }}; --rd-line: {{ $isDaily ? '#a5f3fc' : '#bbf7d0' }}; }
    .rd-hero { background: linear-gradient(135deg, var(--rd-main) 0%, var(--rd-dark) 100%); color: #fff; padding: 22px 24px; position: relative; overflow: hidden; }
    .rd-hero::after { content: ''; position: absolute; right: -40px; top: -40px; width: 180px; height: 180px; border-radius: 50%; background: rgba(255,255,255,.08); }
    .rd-hero::before { content: ''; position: absolute; right: 70px; bottom: -60px; width: 130px; height: 130px; border-radius: 50%; background: rgba(255,255,255,.06); }
    .rd-avatar { width: 64px; height: 64px; border-radius: 50%; background: rgba(255,255,255,.22); border: 2px solid rgba(255,255,255,.55); display: flex; align-items: center; justify-content: center; font-size: 1.7rem; font-weight: 700; flex-shrink: 0; }
    .rd-name { font-size: 1.25rem; font-weight: 700; margin: 0; color: #fff; }
    .rd-sub { opacity: .92; font-size: .92rem; }
    .rd-sub i { vertical-align: -2px; }
    .rd-room { background: #fff; color: var(--rd-dark); border-radius: 12px; padding: 8px 16px; text-align: center; position: relative; z-index: 1; box-shadow: 0 4px 14px rgba(0,0,0,.12); }
    .rd-room small { display: block; font-size: .72rem; color: #6b7280; line-height: 1; }
    .rd-room b { font-size: 1.35rem; line-height: 1.3; }
    .rd-pill { display: inline-flex; align-items: center; gap: 4px; padding: 3px 10px; border-radius: 999px; font-size: .78rem; font-weight: 600; background: rgba(255,255,255,.2); color: #fff; }
    .rd-pill.is-old { background: rgba(0,0,0,.22); }

    .rd-body { padding: 20px 24px 8px; background: #f8f9fb; }
    .rd-stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; }
    .rd-stat { background: #fff; border-radius: 12px; padding: 12px 14px; border: 1px solid #eceef3; }
    .rd-stat .rd-stat-label { font-size: .78rem; color: #6b7280; display: flex; align-items: center; gap: 4px; }
    .rd-stat .rd-stat-value { font-size: 1.05rem; font-weight: 700; color: #2f3349; margin-top: 2px; }
    .rd-progress { background: #fff; border-radius: 12px; padding: 12px 14px; border: 1px solid #eceef3; margin-top: 12px; }
    .rd-progress-track { height: 8px; border-radius: 999px; background: #eef0f4; overflow: hidden; }
    .rd-progress-bar { height: 100%; border-radius: 999px; background: linear-gradient(90deg, var(--rd-main), var(--rd-dark)); }

    .rd-card { background: #fff; border: 1px solid #eceef3; border-radius: 12px; margin-top: 14px; overflow: hidden; }
    .rd-card-head { display: flex; align-items: center; gap: 8px; padding: 10px 16px; font-weight: 700; color: #2f3349; border-bottom: 1px solid #f0f1f5; }
    .rd-card-head .rd-icon { width: 30px; height: 30px; border-radius: 8px; background: var(--rd-soft); color: var(--rd-main); display: flex; align-items: center; justify-content: center; font-size: 1.1rem; }
    .rd-card-body { padding: 4px 16px 8px; }
    .rd-row { display: flex; gap: 12px; padding: 9px 0; border-bottom: 1px dashed #eceef3; }
    .rd-row:last-child { border-bottom: 0; }
    .rd-row .rd-k { width: 42%; flex-shrink: 0; color: #6b7280; font-size: .9rem; display: flex; gap: 6px; align-items: flex-start; }
    .rd-row .rd-k i { color: #9ca3af; font-size: 1rem; margin-top: 1px; }
    .rd-row .rd-v { color: #2f3349; font-weight: 600; word-break: break-word; }

    .rd-money { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; padding: 12px 0 6px; }
    .rd-money-box { border-radius: 10px; padding: 10px 12px; background: var(--rd-soft); border: 1px solid var(--rd-line); }
    .rd-money-box small { color: #6b7280; display: block; }
    .rd-money-box b { font-size: 1.1rem; color: var(--rd-dark); }

    .rd-idcard { display: inline-block; position: relative; border-radius: 10px; overflow: hidden; border: 1px solid #e5e7eb; cursor: zoom-in; }
    .rd-idcard img { max-height: 150px; display: block; transition: transform .2s; }
    .rd-idcard:hover img { transform: scale(1.04); }
    .rd-idcard span { position: absolute; left: 0; right: 0; bottom: 0; background: linear-gradient(transparent, rgba(0,0,0,.6)); color: #fff; font-size: .75rem; padding: 14px 8px 5px; text-align: center; }

    .rd-plates { display: flex; flex-wrap: wrap; gap: 10px; padding: 12px 0 8px; }
    .rd-plate { background: #fff; border: 2px solid #374151; border-radius: 8px; padding: 4px 14px; text-align: center; min-width: 120px; }
    .rd-plate b { display: block; font-size: 1.05rem; letter-spacing: .5px; color: #111827; }
    .rd-plate small { color: #6b7280; }
    .rd-empty { color: #9ca3af; padding: 12px 0; text-align: center; }

    @media (max-width: 575px) {
        .rd-stats, .rd-money { grid-template-columns: 1fr; }
        .rd-row { flex-direction: column; gap: 2px; }
        .rd-row .rd-k { width: auto; }
    }
</style>

<div class="rd-wrap">
    {{-- ===== Hero ===== --}}
    <div class="rd-hero" style="padding-right: 60px;">
        <button type="button" data-bs-dismiss="modal" aria-label="Close" title="ปิด"
            style="position:absolute; top:12px; right:12px; z-index:2; width:32px; height:32px; border:0; border-radius:50%; background:rgba(255,255,255,.2); color:#fff; display:flex; align-items:center; justify-content:center;">
            <i class="ti ti-x"></i>
        </button>
        <div class="d-flex align-items-center gap-3 position-relative" style="z-index:1;">
            <div class="rd-avatar">{{ $initial }}</div>
            <div class="flex-grow-1" style="min-width:0;">
                <p class="rd-name text-truncate">{{ $renter->fullName() ?: '-' }}</p>
                <div class="rd-sub mt-1">
                    <i class="ti ti-phone"></i> {{ $renter->phone ?: '-' }}
                </div>
                <div class="mt-2 d-flex flex-wrap gap-1">
                    <span class="rd-pill"><i class="ti {{ $isDaily ? 'ti-sun' : 'ti-calendar-month' }}"></i> {{ $isDaily ? 'รายวัน' : 'รายเดือน' }}</span>
                    @if ($isCurrent)
                        <span class="rd-pill"><i class="ti ti-circle-check"></i> ผู้เช่าปัจจุบัน</span>
                    @else
                        <span class="rd-pill is-old"><i class="ti ti-history"></i> ผู้เช่าเก่า</span>
                    @endif
                </div>
            </div>
            <div class="rd-room">
                <small>ห้อง</small>
                <b>{{ @$rfr->room->name ?? '-' }}</b>
            </div>
        </div>
    </div>

    <div class="rd-body">
        {{-- ===== สรุปสัญญา ===== --}}
        <div class="rd-stats">
            <div class="rd-stat">
                <div class="rd-stat-label"><i class="ti ti-login"></i> วันที่เข้าพัก</div>
                <div class="rd-stat-value">{{ $fmt($startDate) }}</div>
            </div>
            <div class="rd-stat">
                <div class="rd-stat-label"><i class="ti ti-logout"></i> วันสิ้นสุดสัญญา</div>
                <div class="rd-stat-value">{{ $fmt($endDate) }}</div>
            </div>
            <div class="rd-stat">
                <div class="rd-stat-label"><i class="ti ti-hourglass"></i> อายุสัญญา</div>
                <div class="rd-stat-value">{{ $period ? $period.' '.$unit : '-' }}</div>
            </div>
        </div>
        @if (!is_null($progress))
            <div class="rd-progress">
                <div class="d-flex justify-content-between mb-1" style="font-size:.82rem;">
                    <span class="text-muted">ระยะเวลาสัญญา {{ $progress }}%</span>
                    <span class="fw-semibold" style="color: var(--rd-dark);">{{ $remainText }}</span>
                </div>
                <div class="rd-progress-track"><div class="rd-progress-bar" style="width: {{ $progress }}%;"></div></div>
            </div>
        @endif

        <div class="row g-0">
            {{-- ===== ข้อมูลส่วนตัว ===== --}}
            <div class="col-12">
                <div class="rd-card">
                    <div class="rd-card-head"><span class="rd-icon"><i class="ti ti-user"></i></span> ข้อมูลส่วนตัว</div>
                    <div class="rd-card-body">
                        <div class="rd-row"><div class="rd-k"><i class="ti ti-id"></i> เลขบัตรประชาชน/Passport</div><div class="rd-v">{{ $renter->id_card_number ?: '-' }}</div></div>
                        <div class="rd-row"><div class="rd-k"><i class="ti ti-cake"></i> วันเดือนปีเกิด</div><div class="rd-v">{{ $fmt($renter->birthdate) }}</div></div>
                        <div class="rd-row"><div class="rd-k"><i class="ti ti-map-pin"></i> ที่อยู่ตามสำเนาทะเบียนบ้าน</div><div class="rd-v">{{ trim($renter->fullThaiAddress()) ?: '-' }}</div></div>
                        <div class="rd-row">
                            <div class="rd-k"><i class="ti ti-photo"></i> รูปบัตรประชาชน/หลักฐาน</div>
                            <div class="rd-v">
                                @if ($idCardUrl)
                                    <a href="javascript:void(0)" class="rd-idcard" title="คลิกเพื่อดูรูปขนาดใหญ่" onclick="showIdCardImage('{{ $idCardUrl }}')">
                                        <img src="{{ $idCardUrl }}" alt="รูปบัตรประชาชน/หลักฐาน">
                                        <span><i class="ti ti-zoom-in"></i> คลิกเพื่อขยาย</span>
                                    </a>
                                @else
                                    <span class="text-muted fw-normal">- ไม่มีรูป -</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ===== การจอง / การเงิน ===== --}}
            <div class="col-12">
                <div class="rd-card">
                    <div class="rd-card-head"><span class="rd-icon"><i class="ti ti-file-text"></i></span> การจองและสัญญา</div>
                    <div class="rd-card-body">
                        <div class="rd-money">
                            <div class="rd-money-box">
                                <small>ค่าจอง/มัดจำ</small>
                                <b>{{ number_format($rfr->deposit ?? 0) }}</b> <small class="d-inline">บาท</small>
                            </div>
                            <div class="rd-money-box">
                                <small>เงินประกัน</small>
                                @if (@$contract)
                                    <b>{{ number_format($contract->security_deposit ?? 0, 2) }}</b> <small class="d-inline">บาท</small>
                                @else
                                    <b>-</b>
                                @endif
                            </div>
                        </div>
                        <div class="rd-row"><div class="rd-k"><i class="ti ti-calendar-event"></i> วันที่จอง</div><div class="rd-v">{{ $fmt($renter->booking_date) }}</div></div>
                        <div class="rd-row"><div class="rd-k"><i class="ti ti-world"></i> ช่องทางการจอง</div><div class="rd-v">{{ $renter->booking_channel ?: '-' }}</div></div>
                        <div class="rd-row"><div class="rd-k"><i class="ti ti-clock"></i> เวลาเช็คอิน</div><div class="rd-v">{{ @$rfr->occupancy->check_in_at ? date('d/m/Y H:i', strtotime($rfr->occupancy->check_in_at)).' น.' : '-' }}</div></div>
                        <div class="rd-row"><div class="rd-k"><i class="ti ti-user-check"></i> รับจองโดย</div><div class="rd-v">{{ @$rfr->user->name ?? '-' }}</div></div>
                        @if (@$contract->remark)
                            <div class="rd-row"><div class="rd-k"><i class="ti ti-notes"></i> หมายเหตุสัญญา</div><div class="rd-v" style="white-space: pre-line;">{{ $contract->remark }}</div></div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- ===== ยานพาหนะ ===== --}}
            <div class="col-12 mb-3">
                <div class="rd-card">
                    <div class="rd-card-head">
                        <span class="rd-icon"><i class="ti ti-car"></i></span> ยานพาหนะ
                        <span class="badge rounded-pill bg-label-secondary ms-auto">{{ $vehicles->count() }} คัน</span>
                    </div>
                    <div class="rd-card-body">
                        @if ($vehicles->count())
                            <div class="rd-plates">
                                @foreach ($vehicles as $vehicle)
                                    <div class="rd-plate">
                                        <b>{{ $vehicle->car_registration ?: '-' }}</b>
                                        @if ($vehicle->detail)
                                            <small>{{ $vehicle->detail }}</small>
                                        @endif
                                        @php $rd_vh_imgs = \App\Models\Vehicle::hasImagesColumn() ? $vehicle->image_list : []; @endphp
                                        @if (count($rd_vh_imgs))
                                            <div class="d-flex flex-wrap gap-1 mt-1">
                                                @foreach ($rd_vh_imgs as $rd_i => $rd_img)
                                                    <a href="{{ url(\App\Models\Vehicle::IMAGE_DIR.$rd_img) }}" data-image-viewer="รูปรถ {{ $vehicle->car_registration }} ({{ $rd_i + 1 }}/{{ count($rd_vh_imgs) }})">
                                                        <img src="{{ url(\App\Models\Vehicle::IMAGE_DIR.$rd_img) }}" alt="รูปรถ" style="width:40px;height:40px;object-fit:cover;border:1px solid #dbdade;border-radius:4px;cursor:zoom-in;">
                                                    </a>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="rd-empty"><i class="ti ti-car-off me-1"></i> ไม่มีข้อมูลยานพาหนะ</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
