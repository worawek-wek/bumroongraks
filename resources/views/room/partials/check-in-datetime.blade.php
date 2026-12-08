{{-- วันเวลาเช็คอิน (ตัวใหญ่) — ใช้ร่วมหน้าเต็ม check-in-detail และ modal ผังห้อง
     ต้องส่ง $occupancy เข้ามา --}}
@php
    // แสดงเฉพาะห้องที่ "เช็คอินแล้ว" เท่านั้น (check_in_date/check_in_at ถูกตั้งตอนเช็คอิน; null = ยังไม่เช็คอิน)
    // ลำดับความสำคัญ: check_in_at (วันเวลาจริงตอนกดเช็คอิน) > contract->created_at (ข้อมูลเก่า วันเดียวกัน) > check_in_date (วันที่อย่างเดียว)
    $ci_checkin_dt = null;
    if (optional($occupancy)->check_in_at) {
        $ci_checkin_dt = \Carbon\Carbon::parse($occupancy->check_in_at);
    } elseif (optional($occupancy)->check_in_date) {
        $ci_contract_dt = optional(optional($occupancy)->contract)->created_at;
        if ($ci_contract_dt && $ci_contract_dt->format('Y-m-d') === date('Y-m-d', strtotime($occupancy->check_in_date))) {
            $ci_checkin_dt = $ci_contract_dt;
        } else {
            $ci_checkin_dt = \Carbon\Carbon::parse($occupancy->check_in_date);
        }
    }
    $ci_days_map = [
        'Sunday'=>'อาทิตย์','Monday'=>'จันทร์','Tuesday'=>'อังคาร','Wednesday'=>'พุธ',
        'Thursday'=>'พฤหัสบดี','Friday'=>'ศุกร์','Saturday'=>'เสาร์',
    ];
@endphp
@if ($ci_checkin_dt)
    <div class="col-12 text-center pb-2 mb-2">
        <div class="mb-1 fw-semibold" style="font-size:1.5rem;color:#2f3349;">เช็คอินเข้าพักเมื่อ</div>
        <div class="fw-bold text-main" style="font-size:2rem;line-height:1.2;">
            {{ @$ci_days_map[$ci_checkin_dt->format('l')] }} ที่ &nbsp;<u>{{ $ci_checkin_dt->format('d/m/Y') }}</u>
            @if ($ci_checkin_dt->format('H:i:s') !== '00:00:00')
                <span class="d-inline-block">เวลา &nbsp;<u>{{ $ci_checkin_dt->format('H:i') }}</u> น.</span>
            @endif
        </div>
    </div>
@endif
