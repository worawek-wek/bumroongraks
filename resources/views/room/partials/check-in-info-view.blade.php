{{-- แถวข้อมูลผู้เข้าพัก (เนื้อใน #ci_view) — แยกไว้เพื่อ re-render หลังบันทึกแบบไม่ refresh
     ต้องส่ง $occupancy ; รูปบัตรใช้ showIdCardImage() (modal include อยู่ที่ partial แม่ครั้งเดียว) --}}
@php
    $rfr = \App\Models\RoomForRents::where('ref_occupancy_id', $occupancy->id)->first();
    $ci_renter    = optional($rfr)->renter;
    $ci_prefix    = optional($ci_renter)->prefix;
    $ci_name      = trim(($ci_prefix ? $ci_prefix.' ' : '').optional($ci_renter)->name.' '.optional($ci_renter)->surname);
    $ci_phone     = optional($ci_renter)->phone;
    $ci_booking_no = optional($ci_renter)->booking_number;
    $ci_idcard    = optional($ci_renter)->id_card_number;
    $ci_address   = $ci_renter ? $ci_renter->fullThaiAddress() : '';
    $ci_bookdate  = optional($ci_renter)->booking_date ? date('d/m/Y', strtotime($ci_renter->booking_date)) : null;
    $ci_channel   = optional($ci_renter)->booking_channel;
    $bk_start  = optional($rfr)->start_stay_date;
    $bk_end    = optional($rfr)->end_stay_date;
    $bk_period = optional($rfr)->period_day . ' คืน';
    $dash = '<span class="text-muted fw-normal">-</span>';
@endphp
<div class="row g-0 px-4 py-2 pb-5">
    <div class="col-md-6 px-md-3">
        <div class="detail-item">
            <span class="detail-label">ชื่อ-นามสกุล</span>
            <span class="detail-value">{!! $ci_name ?: $dash !!}</span>
        </div>
    </div>
    <div class="col-md-6 px-md-3">
        <div class="detail-item">
            <span class="detail-label">เลขการจอง</span>
            <span class="detail-value">@if ($ci_booking_no){{ $ci_booking_no }}@else{!! $dash !!}@endif</span>
        </div>
    </div>
    <div class="col-md-6 px-md-3">
        <div class="detail-item">
            <span class="detail-label">เบอร์โทรศัพท์</span>
            <span class="detail-value">@if ($ci_phone){{ $ci_phone }}@else{!! $dash !!}@endif</span>
        </div>
    </div>
    <div class="col-md-6 px-md-3">
        <div class="detail-item">
            <span class="detail-label">เลขบัตรประชาชน/Passport</span>
            <span class="detail-value">{!! $ci_idcard ?: $dash !!}</span>
        </div>
    </div>
    <div class="col-md-6 px-md-3">
        <div class="detail-item">
            <span class="detail-label">รูปบัตรประชาชน/หลักฐานผู้จอง</span>
            <span class="detail-value">
                @if (optional($ci_renter)->id_card_image)
                    <a href="javascript:void(0)" title="คลิกเพื่อดูรูปขนาดใหญ่"
                       onclick="showIdCardImage('{{ asset('upload/renter/'.$ci_renter->id_card_image) }}')">
                        <img src="{{ asset('upload/renter/'.$ci_renter->id_card_image) }}" alt="รูปบัตรประชาชน/หลักฐาน"
                            style="max-height:110px;border:1px solid #dbdbdb;border-radius:6px;cursor:zoom-in;">
                    </a>
                @else
                    <span class="text-muted">- ไม่มีรูป -</span>
                @endif
            </span>
        </div>
    </div>
    <div class="col-12 px-md-3">
        <div class="detail-item">
            <span class="detail-label">ที่อยู่ตามสำเนาทะเบียนบ้าน</span>
            <span class="detail-value">{!! $ci_address ?: $dash !!}</span>
        </div>
    </div>
    <div class="col-md-6 px-md-3">
        <div class="detail-item">
            <span class="detail-label">วันที่จอง</span>
            <span class="detail-value">{!! $ci_bookdate ?: $dash !!}</span>
        </div>
    </div>
    <div class="col-md-6 px-md-3">
        <div class="detail-item">
            <span class="detail-label">ช่องทางการจอง</span>
            <span class="detail-value">{!! $ci_channel ?: $dash !!}</span>
        </div>
    </div>
    <div class="col-md-4 px-md-3">
        <div class="detail-item">
            <span class="detail-label">วันที่เข้าพัก</span>
            <span class="detail-value">{{ $bk_start ? date('d/m/Y', strtotime($bk_start)) : '-' }}</span>
        </div>
    </div>
    <div class="col-md-4 px-md-3">
        <div class="detail-item">
            <span class="detail-label">ระยะเวลา</span>
            <span class="detail-value">{{ $bk_period }}</span>
        </div>
    </div>
    <div class="col-md-4 px-md-3">
        <div class="detail-item">
            <span class="detail-label">วันที่ออก</span>
            <span class="detail-value">{{ $bk_end ? date('d/m/Y', strtotime($bk_end)) : '-' }}</span>
        </div>
    </div>
</div>
