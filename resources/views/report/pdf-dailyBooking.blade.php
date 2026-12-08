@php
    $monthNamesTh = [1=>'มกราคม',2=>'กุมภาพันธ์',3=>'มีนาคม',4=>'เมษายน',5=>'พฤษภาคม',6=>'มิถุนายน',7=>'กรกฎาคม',8=>'สิงหาคม',9=>'กันยายน',10=>'ตุลาคม',11=>'พฤศจิกายน',12=>'ธันวาคม'];
    if (!empty($month) && preg_match('/^\d{4}-\d{2}$/', $month)) { [$hy,$hm] = explode('-', $month); } else { $hy = date('Y'); $hm = date('n'); }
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
    </style>
</head>
<body>
    @include('partials.report-pdf-heading', ['reportTitle' => 'ภาพรวมจองรายวัน', 'suffix' => $range_text ?? ''])
    <table>
        <thead>
            <tr style="background:#e9f5ff;">
                <th>หมายเลขการจอง</th>
                <th>วันที่จอง</th>
                <th>ช่องทาง</th>
                <th>ชื่อผู้จอง</th>
                <th>เช็คอิน</th>
                <th>เช็คเอ้าท์</th>
                <th>คืน</th>
                <th>ห้อง</th>
                <th>สถานะ</th>
                <th>ค่าห้องพัก</th>
                <th>รวมสุทธิ</th>
                <th>ชำระแล้ว</th>
                <th>ค้างชำระ</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($list_data as $r)
                <tr>
                    <td>{{ $r->invoice_number }}</td>
                    <td>{{ $r->booking_date ? date('d/m/Y', strtotime($r->booking_date)) : '-' }}</td>
                    <td>{{ $r->booking_channel ?? '-' }}</td>
                    <td>{{ $r->renter_name }}</td>
                    <td>{{ $r->check_in ? date('d/m/Y', strtotime($r->check_in)) : '-' }}</td>
                    <td>{{ $r->check_out ? date('d/m/Y', strtotime($r->check_out)) : '-' }}</td>
                    <td>{{ $r->nights }}</td>
                    <td>{{ $r->room_name }}</td>
                    <td>{{ $r->status_label }}</td>
                    <td style="text-align:right;">{{ number_format($r->room_rate) }}</td>
                    <td style="text-align:right;">{{ number_format($r->net_total) }}</td>
                    <td style="text-align:right;">{{ number_format($r->paid) }}</td>
                    <td style="text-align:right;">{{ number_format($r->balance) }}</td>
                </tr>
            @empty
                <tr><td colspan="13">ไม่พบข้อมูล</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
