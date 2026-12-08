@php
    $monthNamesTh = [
        '1' => 'มกราคม', '2' => 'กุมภาพันธ์', '3' => 'มีนาคม', '4' => 'เมษายน',
        '5' => 'พฤษภาคม', '6' => 'มิถุนายน', '7' => 'กรกฎาคม', '8' => 'สิงหาคม',
        '9' => 'กันยายน', '10' => 'ตุลาคม', '11' => 'พฤศจิกายน', '12' => 'ธันวาคม'
    ];
    if (!empty($month) && preg_match('/^\d{4}-\d{2}$/', $month)) {
        [$hy, $hm] = explode('-', $month);
    } else {
        $hy = date('Y'); $hm = date('n');
    }
@endphp
<div class="row g-3 justify-content-between align-items-center mb-2">
    <div class="col-sm-12">
        <h5 class="mb-0 text-muted">{{-- ชื่อรายงานอยู่ที่หัวเรื่องหน้าแล้ว --}}เดือน {{ $monthNamesTh[(int)$hm] }}/{{ $hy }}</h5>
    </div>
</div>

<!-- การ์ดสรุป -->
<div class="row g-3 py-3">
    <div class="col-md-4">
        <div class="deposit-stat-card p-4 h-100 d-flex justify-content-between align-items-center">
            <div>
                <h4 class="mb-1 fw-bold text-success">{{ number_format($in_building) }} บาท</h4>
                <span class="text-muted">เงินประกันในตึก (เช่าอยู่)</span>
            </div>
            <span class="deposit-stat-icon bg-label-success">
                <i class="ti ti-building ti-lg"></i>
            </span>
        </div>
    </div>
    <div class="col-md-4">
        <div class="deposit-stat-card p-4 h-100 d-flex justify-content-between align-items-center">
            <div>
                <h4 class="mb-1 fw-bold text-danger">{{ number_format($refund_total) }} บาท</h4>
                <span class="text-muted">จำนวนเงินที่คืน</span>
            </div>
            <span class="deposit-stat-icon bg-label-danger">
                <i class="ti ti-arrow-up ti-lg"></i>
            </span>
        </div>
    </div>
    <div class="col-md-4">
        <div class="deposit-stat-card p-4 h-100 d-flex justify-content-between align-items-center">
            <div>
                <h4 class="mb-1 fw-bold text-primary">{{ number_format($seized_total) }} บาท</h4>
                <span class="text-muted">จำนวนเงินที่ยึด</span>
            </div>
            <span class="deposit-stat-icon bg-label-primary">
                <i class="ti ti-arrow-down ti-lg"></i>
            </span>
        </div>
    </div>
</div>
