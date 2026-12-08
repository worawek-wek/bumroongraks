<style>
    @media print {
        body { font-size: 11px; margin: 10mm; }
        @page { size: A4 landscape; margin: 10mm; }
    }
    table { width: 100%; table-layout: fixed; border-collapse: collapse; }
    th, td {
        font-size: 11px; word-wrap: break-word; border: 1px solid black;
        padding: 5px; text-align: center; vertical-align: middle;
    }
    thead tr { background-color: #d9edf7; }
    .text-start { text-align: left; }
    h3, h4 { margin: 2px 0; text-align: center; }
</style>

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
    $sum_out = 0; $sum_in = 0;
@endphp

@include('partials.report-pdf-heading', ['reportTitle' => 'ภาพรวมความเคลื่อนไหวอุปกรณ์'])

<table>
    <thead>
        <tr>
            <th style="width:9%;">วันที่</th>
            <th style="width:11%;">รหัสอุปกรณ์</th>
            <th style="width:14%;">ชื่ออุปกรณ์</th>
            <th style="width:12%;">โดย</th>
            <th style="width:7%;">เบิก</th>
            <th style="width:7%;">รับเข้า</th>
            <th style="width:9%;">ห้อง</th>
            <th style="width:11%;">การแจ้ง</th>
            <th style="width:11%;">หมายเหตุ</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($list_data as $row)
            @php $sum_out += $row->qty_out; $sum_in += $row->qty_in; @endphp
            <tr>
                <td>{{ $row->date ? date('d/m/Y', strtotime($row->date)) : '-' }}</td>
                <td>{{ $row->code }}</td>
                <td>{{ $row->name }}</td>
                <td>{{ $row->user_name ?? '-' }}</td>
                <td>{{ $row->qty_out > 0 ? number_format($row->qty_out) : '' }}</td>
                <td>{{ $row->qty_in > 0 ? number_format($row->qty_in) : '' }}</td>
                <td>{{ $row->room_name ?? '' }}</td>
                <td class="text-start">{{ $row->notify_title }}</td>
                <td class="text-start">{{ $row->remark }}</td>
            </tr>
        @empty
            <tr><td colspan="9">ไม่พบข้อมูล</td></tr>
        @endforelse
        @if (count($list_data) > 0)
            <tr style="background-color:#eee; font-weight:bold;">
                <td colspan="4" class="text-start">รวม</td>
                <td>{{ number_format($sum_out) }}</td>
                <td>{{ number_format($sum_in) }}</td>
                <td colspan="3"></td>
            </tr>
        @endif
    </tbody>
</table>
