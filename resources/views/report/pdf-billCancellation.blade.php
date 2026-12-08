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
        th, td { border: 1px solid #000; padding: 4px; text-align: center; vertical-align: middle; font-size: 9px; }
        h3, h4 { text-align: center; margin: 2px; }
    </style>
</head>
<body>
    @include('partials.report-pdf-heading', ['reportTitle' => 'ภาพรวมการยกเลิกบิล'])
    <table>
        <thead>
            <tr style="background:#e9f5ff;">
                <th>ลำดับ</th>
                <th>เลขที่ใบเสร็จ</th>
                <th>เลขที่บิล</th>
                <th>ห้อง</th>
                <th>ผู้เช่า</th>
                <th>จำนวนเงิน (บาท)</th>
                <th>วันที่ใบเสร็จ</th>
                <th>วันที่ยกเลิก</th>
                <th>ยกเลิกโดย</th>
                <th>เหตุผลการยกเลิก</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($list_data as $i => $r)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $r->receipt_number }}</td>
                    <td>{{ $r->invoice_number ?? '-' }}</td>
                    <td>{{ $r->room_name }}</td>
                    <td>{{ trim($r->renter_name) ?: '-' }}</td>
                    <td style="text-align:right;">{{ number_format($r->total_amount) }}</td>
                    <td>{{ $r->payment_date ? date('d/m/Y', strtotime($r->payment_date)) : '-' }}</td>
                    <td>{{ $r->updated_at ? date('d/m/Y', strtotime($r->updated_at)) : '-' }}</td>
                    <td>{{ $r->cancel_by ?? '-' }}</td>
                    <td>{{ $r->cancel_remark }}</td>
                </tr>
            @empty
                <tr><td colspan="10">ไม่พบข้อมูล</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
