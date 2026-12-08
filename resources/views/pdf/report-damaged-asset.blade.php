<style>
    @media print {
        body {
            font-size: 11px;
            margin: 10mm;
        }
        @page {
            size: A4 landscape;
            margin: 10mm;
        }
    }
    table {
        width: 100%;
        table-layout: fixed;
        border-collapse: collapse;
    }
    th, td {
        font-size: 11px;
        word-wrap: break-word;
        border: 1px solid black;
        padding: 5px;
        text-align: center;
        vertical-align: middle;
    }
    thead tr { background-color: #d9edf7; }
    .text-end { text-align: right; }
    .text-start { text-align: left; }
    h3, h4 { margin: 2px 0; text-align: center; }
    .asset-img { max-width: 90px; max-height: 70px; }
    .group-head { background-color: #f0f0f0; font-weight: bold; }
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
    $groups = $list_data->groupBy(function ($r) {
        return $r->ref_room_id.'-'.$r->ref_occupancy_id.'-'.$r->ref_renter_id;
    });
    $grand_total = $list_data->sum('damage_price');
@endphp

@include('partials.report-pdf-heading', ['reportTitle' => 'ภาพรวมทรัพย์สินเสียหาย'])

<table>
    <thead>
        <tr>
            <th style="width:9%;">ห้อง</th>
            <th style="width:15%;">ผู้เช่า</th>
            <th style="width:14%;">ทรัพย์สินที่เสียหาย</th>
            <th style="width:10%;">ราคา (บาท)</th>
            <th style="width:9%;">วันที่ตรวจสอบ</th>
            <th style="width:13%;">ตรวจสอบโดย</th>
            <th style="width:10%;">หมายเหตุ</th>
            <th style="width:10%;">ก่อนเข้าพัก</th>
            <th style="width:10%;">ก่อนย้ายออก</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($groups as $group)
            @php $first = $group->first(); $room_sum = $group->sum('damage_price'); @endphp
            <tr class="group-head">
                <td>{{ $first->room_name }}</td>
                <td>{{ trim($first->renter_name) ? $first->renter_name : '-' }}</td>
                <td>{{ count($group) }}</td>
                <td class="text-end">{{ number_format($room_sum) }}</td>
                <td colspan="5"></td>
            </tr>
            @foreach ($group as $row)
                <tr>
                    <td></td>
                    <td></td>
                    <td>{{ $row->asset_name }}</td>
                    <td class="text-end">{{ number_format($row->damage_price) }}</td>
                    <td>{{ $row->inspected_at ? date('d/m/Y', strtotime($row->inspected_at)) : '-' }}</td>
                    <td>{{ $row->inspector_name ?? '-' }}</td>
                    <td class="text-start">{{ $row->remark }}</td>
                    <td>@if($row->image_name)<img class="asset-img" src="{{ asset('upload/asset/' . $row->image_name) }}">@else - @endif</td>
                    <td>@if($row->image_move_out)<img class="asset-img" src="{{ asset('upload/asset/' . $row->image_move_out) }}">@else - @endif</td>
                </tr>
            @endforeach
        @empty
            <tr><td colspan="9">ไม่พบข้อมูล</td></tr>
        @endforelse
        @if (count($groups) > 0)
            <tr style="background-color:#e0e0e0; font-weight:bold;">
                <td colspan="3" class="text-end">รวม</td>
                <td class="text-end">{{ number_format($grand_total) }}</td>
                <td colspan="5"></td>
            </tr>
        @endif
    </tbody>
</table>
