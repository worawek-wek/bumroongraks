{{-- ตารางใบกำกับภาษี (ReportController::tax_invoice_datatable) — คอลัมน์เดียวกับ Excel (tax_invoice_excel) + ปุ่มพิมพ์
     1 แถว = ใบเสร็จ 1 ใบของบิลค่าเช่า / หมายเหตุ = หมายเหตุของใบแจ้งหนี้ --}}
<div class="table-responsive">
<table class="table table-bordered table-hover mb-0 tax-table">
    <thead class="border-top table-info">
        <tr class="text-nowrap">
            <th class="text-center">ลำดับ</th>
            <th class="text-center">วันที่</th>
            <th class="text-center">เลขที่ใบเสร็จ/ใบกำกับภาษี</th>
            <th class="text-center">ชื่อผู้รับบริการ</th>
            <th class="text-center">เลขประจำตัวผู้เสียภาษี</th>
            <th class="text-center">ชื่อสถานประกอบการ(สำนักงานใหญ่/สาขาที่)</th>
            <th class="text-center">มูลค่าสินค้าหรือบริการ</th>
            <th class="text-center">จำนวนเงินภาษีมูลค่าเพิ่ม</th>
            <th class="text-center">รวมเงินทั้งสิ้น</th>
            <th class="text-center">หมายเหตุ</th>
            <th class="text-center">พิมพ์</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($list_data as $r)
            @php
                // ชื่อ/เลขผู้เสียภาษี/สาขา = หัวบิลของใบเสร็จ (เหมือน Excel)
                $head = $r->billHead();
                $date = $r->payment_date ?: $r->created_at;
            @endphp
            <tr>
                <td class="text-center">{{ $loop->iteration }}</td>
                <td class="text-center text-nowrap">{{ $date ? date('d/m/Y', strtotime($date)) : '' }}</td>
                <td class="text-center">{{ $r->receipt_number }}</td>
                <td>{{ $head['name'] }}</td>
                <td class="text-center">{{ $head['id_card_number'] }}</td>
                <td class="text-center">{{ trim($head['branch']) !== '' ? $head['branch'] : '-' }}</td>
                <td class="text-end">{{ number_format($r->tax_value, 2) }}</td>
                <td class="text-end">{{ number_format($r->tax_vat, 2) }}</td>
                <td class="text-end">{{ number_format($r->tax_total, 2) }}</td>
                <td class="tax-remark">{{ optional($r->invoice)->remark }}</td>
                <td class="text-center">
                    <button type="button" class="btn btn-sm btn-icon btn-label-primary waves-effect" title="พิมพ์ใบกำกับภาษี" onclick="printTaxInvoice({{ $r->id }})">
                        <i class="ti ti-printer"></i>
                    </button>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="11" class="text-center text-muted py-4">
                    <i class="ti ti-file-search" style="font-size: 24px;"></i><br>
                    ไม่พบข้อมูล
                </td>
            </tr>
        @endforelse
    </tbody>
    {{-- แถวรวมแสดงเสมอ (เหมือน Excel ที่มีแถว "รวม" แม้ไม่มีข้อมูล) --}}
        <tfoot>
            <tr class="fw-bold">
                <td colspan="6" class="text-end">รวม</td>
                <td class="text-end">{{ number_format($sum['value'], 2) }}</td>
                <td class="text-end">{{ number_format($sum['vat'], 2) }}</td>
                <td class="text-end">{{ number_format($sum['total'], 2) }}</td>
                <td colspan="2"></td>
            </tr>
        </tfoot>
</table>
</div>
<script>
    $('#stat-count').text("{{ number_format($list_data->count()) }}");
    $('#stat-vat').text("{{ number_format($sum['vat'], 2) }}");
    $('#stat-total').text("{{ number_format($sum['total'], 2) }}");
</script>
