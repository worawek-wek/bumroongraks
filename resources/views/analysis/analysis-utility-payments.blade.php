{{-- รายการชำระเงินค่าน้ำ/ค่าไฟที่บันทึกไว้ (ของเดือนที่เลือก) — ใช้ร่วมกันทั้งหน้าวิเคราะห์ค่าน้ำและค่าไฟ --}}
<div class="table-responsive">
    <table class="table table-bordered mb-0">
        <thead>
            <tr class="table-warning">
                <th class="text-center" style="width:140px;">วันที่จ่าย</th>
                <th class="text-center">{{ $unit_label }}</th>
                <th class="text-center">จำนวนเงิน (บาท)</th>
                <th class="text-center" style="width:140px;">ใบเสร็จ/สลิป</th>
                <th class="text-center" style="width:110px;">จัดการ</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($list_data as $row)
                <tr>
                    <td class="text-center">{{ $row->payment_date ? date('d/m/Y', strtotime($row->payment_date)) : '-' }}</td>
                    <td class="text-center">{{ number_format($row->use_unit) }}</td>
                    <td class="text-end">{{ number_format($row->amount, 2) }}</td>
                    <td class="text-center">
                        @if ($row->slip && file_exists(public_path($slip_path.$row->slip)))
                            {{-- รูป / PDF = เปิดดูใน lightbox กลาง (partials/slip-lightbox) ในหน้าเดิม ไม่เปิดแท็บใหม่ --}}
                            <a href="/{{ $slip_path.$row->slip }}" class="btn btn-sm btn-label-primary"
                               data-image-viewer="ใบเสร็จ/สลิป{{ $row->payment_date ? ' วันที่จ่าย '.date('d/m/Y', strtotime($row->payment_date)) : '' }}">
                                <i class="ti ti-photo me-1"></i>ดูใบเสร็จ
                            </a>
                        @else
                            -
                        @endif
                    </td>
                    <td class="text-center">
                        <button type="button" class="btn btn-sm btn-label-danger"
                                onclick="cancelUtilityPayment('/{{ $cancel_url.$row->id }}', '{{ $row->payment_date ? date('d/m/Y', strtotime($row->payment_date)) : '-' }}', '{{ number_format($row->amount, 2) }}')">
                            <i class="ti ti-x me-1"></i>ยกเลิก
                        </button>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center text-muted py-4">
                        ไม่มีรายการชำระเงินในเดือน {{ $month_text }}
                    </td>
                </tr>
            @endforelse
        </tbody>
        @if (count($list_data) > 0)
            <tfoot>
                <tr>
                    <th class="text-center">รวม</th>
                    <th class="text-center">{{ number_format($list_data->sum('use_unit')) }}</th>
                    <th class="text-end">{{ number_format($list_data->sum('amount'), 2) }}</th>
                    <th></th>
                    <th></th>
                </tr>
            </tfoot>
        @endif
    </table>
</div>
<script>
    // นิยามครั้งเดียว — partial นี้ถูกโหลดซ้ำผ่าน ajax ทุกครั้งที่เปลี่ยนเดือน
    // ยกเลิกรายการชำระเงิน → ลบรายการ แล้วโหลดตัวเลข/กราฟทั้งหน้าใหม่ (onYearChange ของหน้าค่าน้ำ/ค่าไฟ)
    window.cancelUtilityPayment = window.cancelUtilityPayment || function (url, date, amount) {
        Swal.fire({
            title: 'ยืนยันการยกเลิก?',
            html: 'ยกเลิกรายการชำระเงินวันที่ <b>' + date + '</b><br>จำนวน <b>' + amount + '</b> บาท',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'ยกเลิกรายการ',
            cancelButtonText: 'ปิด',
            customClass: { confirmButton: 'btn btn-danger me-2', cancelButton: 'btn btn-label-secondary' },
            buttonsStyling: false
        }).then(function (result) {
            if (!result.isConfirmed) return;
            $.ajax({
                url: url,
                type: 'POST',
                data: { _token: $('meta[name="csrf-token"]').attr('content') || '{{ csrf_token() }}' },
                success: function (res) {
                    if (res === true || res == 1) {
                        Swal.fire({ title: 'ยกเลิกรายการเรียบร้อยแล้ว', icon: 'success', timer: 1500, showConfirmButton: false });
                        if (typeof onYearChange === 'function') {
                            onYearChange();
                        } else if (typeof utility_payments_loadData === 'function') {
                            utility_payments_loadData(pagePayments);
                        }
                    } else {
                        Swal.fire('เกิดข้อผิดพลาด', '', 'error');
                    }
                },
                error: function (xhr) {
                    Swal.fire('เกิดข้อผิดพลาด', (xhr.responseJSON && xhr.responseJSON.message) || '', 'error');
                }
            });
        });
    };
</script>
