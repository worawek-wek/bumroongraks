@php
    $monthNamesTh = [1=>'มกราคม',2=>'กุมภาพันธ์',3=>'มีนาคม',4=>'เมษายน',5=>'พฤษภาคม',6=>'มิถุนายน',7=>'กรกฎาคม',8=>'สิงหาคม',9=>'กันยายน',10=>'ตุลาคม',11=>'พฤศจิกายน',12=>'ธันวาคม'];
    $hasMonth = !empty($month) && preg_match('/^\d{4}-\d{2}$/', $month);
    if ($hasMonth) { [$hy,$hm] = explode('-', $month); }
    $cancel_count = $list_data->where('is_cancel', true)->count();
@endphp
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Tahoma, sans-serif; font-size: 11px; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #000; padding: 4px; text-align: center; vertical-align: middle; font-size: 8px; }
        h3, h4 { text-align: center; margin: 2px; }
        .summary { text-align: center; margin: 6px 0 10px; font-size: 10px; }
    </style>
</head>
<body>
    @include('partials.report-pdf-heading', ['reportTitle' => 'ภาพรวมจองรายเดือน'])
    <div class="summary">
        มีการจองทั้งหมด {{ $list_data->count() }} การจอง &nbsp;|&nbsp; ถูกยกเลิกทั้งหมด {{ $cancel_count }} การจอง
    </div>
    <table>
        <thead>
            <tr style="background:#e9f5ff;">
                <th style="width: 30px;">ลำดับ</th>
                <th style="width: 40px;">ห้อง</th>
                <th style="width: 90px;">ชื่อผู้จอง</th>
                <th>วันที่จอง</th>
                <th>วันที่เข้าพัก</th>
                <th>ช่องทาง</th>
                <th style="width: 70px;">รับจองโดย</th>
                <th>ค่ามัดจำ</th>
                <th style="width: 90px;">สถานะ</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($list_data as $key => $r)
                <tr>
                    <td>{{ $key + 1 }}</td>
                    <td>{{ $r->room_name }}</td>
                    <td>{{ $r->renter_name }}</td>
                    <td>{{ $r->booking_date ? date('d/m/Y', strtotime($r->booking_date)) : '-' }}</td>
                    <td>{{ $r->stay_date ? date('d/m/Y', strtotime($r->stay_date)) : '-' }}</td>
                    <td>{{ $r->channel }}</td>
                    <td>{{ $r->user_name }}</td>
                    <td style="text-align:right;">{{ number_format($r->deposit) }}</td>
                    <td>
                        {{ $r->status_label }}
                        @if ($r->is_cancel)
                            <div style="font-size:7px;">เหตุผล: {{ $r->cancel_remark ?: '-' }}</div>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="9">ไม่พบข้อมูล</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
