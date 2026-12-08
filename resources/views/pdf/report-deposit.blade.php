<style>
    @media print {
        body {
            font-size: 10px;
            margin: 8mm;
        }
        @page {
            size: A4 landscape;
            margin: 8mm;
        }
    }
    table {
        width: 100%;
        table-layout: fixed;
        border-collapse: collapse;
    }
    th, td {
        font-size: 10px;
        word-wrap: break-word;
        border: 1px solid black;
        padding: 4px;
        text-align: center;
        vertical-align: middle;
    }
    thead tr {
        background-color: #d9edf7;
    }
    .text-center { text-align: center; }
    .text-end { text-align: right; }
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
    $sum_deposit = 0; $sum_paid = 0; $sum_refund = 0; $sum_seized = 0;
@endphp

@include('partials.report-pdf-heading', ['reportTitle' => 'ภาพรวมเงินประกัน', 'suffix' => isset(\App\Models\Receipt::DEPOSIT_STATUS[$status ?? '']) ? '('.\App\Models\Receipt::DEPOSIT_STATUS[$status]['label'].')' : ''])

<table>
    <thead>
        <tr>
            <th style="width:4%;">ลำดับ</th>
            <th style="width:6%;">ห้อง</th>
            <th style="width:12%;">ผู้เช่า</th>
            <th style="width:8%;">วันเริ่มสัญญา</th>
            <th style="width:8%;">วันสิ้นสุดสัญญา</th>
            <th style="width:6%;">สถานะ</th>
            <th style="width:7%;">เงินประกัน</th>
            <th style="width:8%;">วันที่รับเงินประกัน</th>
            <th style="width:9%;">เลขที่ใบเสร็จ</th>
            <th style="width:7%;">ยอดชำระ</th>
            <th style="width:7%;">คืนเงินประกัน</th>
            <th style="width:7%;">ยึดเงินประกัน</th>
            <th style="width:8%;">วันที่ย้ายออก</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($list_data as $key => $row)
            @php
                $moved   = $row->deposit_move_out ? true : false;
                $seized  = $moved ? $row->deposit_seized : 0; // ยึด = รายการ "ยึดเงินประกัน" (บิลย้ายออก) + ผู้เช่าหนี้
                $refund  = $moved ? max(0, $row->deposit_move_out->total_amount - $seized) : 0;
                $deposit = $row->security_deposit ?? $row->total_amount;
                $sum_deposit += $deposit;
                $sum_paid    += $row->total_amount;
                $sum_refund  += $refund;
                $sum_seized  += $seized;
            @endphp
            <tr>
                <td>{{ $key + 1 }}</td>
                <td>{{ $row->room_name }}</td>
                <td class="text-start">{{ trim($row->renter_name) !== '' ? $row->renter_name : '-' }}</td>
                <td>{{ $row->contract_date ? date('d/m/Y', strtotime($row->contract_date)) : '-' }}</td>
                <td>{{ $row->contract_end_date ? date('d/m/Y', strtotime($row->contract_end_date)) : '-' }}</td>
                <td>{{ \App\Models\Receipt::DEPOSIT_STATUS[$row->deposit_status]['label'] }}</td>
                <td class="text-end">{{ number_format($deposit) }}</td>
                <td>{{ $row->created_at ? date('d/m/Y', strtotime($row->created_at)) : '-' }}</td>
                <td>{{ $row->receipt_number ?? '-' }}</td>
                <td class="text-end">{{ number_format($row->total_amount) }}</td>
                <td class="text-end">{{ $moved ? number_format($refund) : '' }}</td>
                <td class="text-end">{{ $moved ? number_format($seized) : '' }}</td>
                <td>{{ $moved && $row->deposit_move_out->created_at ? date('d/m/Y', strtotime($row->deposit_move_out->created_at)) : '' }}</td>
            </tr>
        @empty
            <tr><td colspan="13">ไม่พบข้อมูล</td></tr>
        @endforelse
    </tbody>
    @if (count($list_data) > 0)
        <tfoot>
            <tr style="background-color:#eee; font-weight:bold;">
                <th colspan="6">รวม</th>
                <th class="text-end">{{ number_format($sum_deposit) }}</th>
                <th></th>
                <th></th>
                <th class="text-end">{{ number_format($sum_paid) }}</th>
                <th class="text-end">{{ number_format($sum_refund) }}</th>
                <th class="text-end">{{ number_format($sum_seized) }}</th>
                <th></th>
            </tr>
        </tfoot>
    @endif
</table>
