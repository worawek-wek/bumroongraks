<style>
    /* ไม่ใช้ overflow:hidden — ไม่งั้นเมนู dropdown ปุ่มพิมพ์ถูกตัด; ใส่มุมโค้งที่หัวแทน */
    .bad-debt-block { border: 1px solid #e7e7eb; border-radius: 8px; }
    .bad-debt-head { background-color: #d9f2f1; border-radius: 8px 8px 0 0; }
    .bad-debt-table { width: 100%; border-collapse: collapse; }
    .bad-debt-table th { background-color: #fdf2e3; border: 1px solid #e7e7eb; padding: 8px; font-weight: bold; text-align: center; }
    .bad-debt-table td { border: 1px solid #e7e7eb; padding: 8px; }
    .bad-debt-table tfoot th { background-color: #ececec; }
</style>

@php $fgKey = null; @endphp
@forelse ($list_data as $row)
    {{-- หัวกลุ่มชั้น (รวมทุกตึก) แบบผังห้อง — มุมมองการ์ด --}}
    @if ($fgKey !== trim((string) $row->fg_floor_name))
        @php $fgKey = trim((string) $row->fg_floor_name); @endphp
        <div class="row mb-2">
            @include('partials.floor-group-header', ['floor_name' => $row->fg_floor_name, 'first' => $loop->first])
        </div>
    @endif
    @php
        $items   = $row->payment_list ?? collect();
        $water   = $items->filter(fn($i) => str_contains($i->title, 'ค่าน้ำ'))->sum('price');
        $electric= $items->filter(fn($i) => str_contains($i->title, 'ค่าไฟ'))->sum('price');
        $deposit = $items->filter(fn($i) => str_contains($i->title, 'ประกัน'));
        $depositSum = $deposit->sum('price');
        $debt    = $items->reject(fn($i) => str_contains($i->title, 'ค่าน้ำ') || str_contains($i->title, 'ค่าไฟ') || str_contains($i->title, 'ประกัน'));
        $debtSum = $debt->sum('price');
        $moveOutTotal = $water + $electric + $debtSum;
        $received = $depositSum - $moveOutTotal;
    @endphp
    @php $isCancelled = (int) $row->ref_status_id === 0; @endphp
    <div class="bad-debt-block mb-4" @if($isCancelled) style="opacity:.6;" @endif>
        <div class="bad-debt-head d-flex justify-content-between align-items-center px-3 py-2" @if($isCancelled) style="background-color:#ececec;" @endif>
            <span style="width:220px;"></span>
            <h5 class="mb-0 fw-bold text-center flex-grow-1">
                {{ optional($row->room)->name }}
                @if ($isCancelled)
                    <span class="badge bg-label-secondary ms-1">ยกเลิกแล้ว</span>
                @endif
            </h5>
            <div class="d-flex gap-2">
                @if ($isCancelled)
                    {{-- ยกเลิกหนี้สูญแล้ว → กดอะไรไม่ได้ (ห้ามพิมพ์) --}}
                    <button class="btn btn-sm btn-secondary text-nowrap" type="button" disabled title="ยกเลิกหนี้สูญแล้ว พิมพ์ไม่ได้">
                        <i class="ti ti-printer-off me-1"></i>พิมพ์ใบย้ายออก (ผู้เช่าหนี)
                    </button>
                @else
                <div class="btn-group">
                    <button class="btn btn-sm btn-primary text-nowrap dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="ti ti-printer me-1"></i>พิมพ์ใบย้ายออก (ผู้เช่าหนี)
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="javascript:void(0);" onclick="printMoveOut({{ $row->ref_rent_bill_id }}, 1)">แบบมีสรุปยอดเงิน</a></li>
                        <li><a class="dropdown-item" href="javascript:void(0);" onclick="printMoveOut({{ $row->ref_rent_bill_id }}, 0)">แบบไม่มีสรุปยอดเงิน</a></li>
                    </ul>
                </div>
                @endif
                @if (!$isCancelled)
                    <button class="btn btn-sm btn-danger text-nowrap" type="button" onclick="cancelBadDebt({{ $row->id }}, @js(optional($row->room)->name))">
                        <i class="ti ti-x me-1"></i>ยกเลิกหนี้สูญ
                    </button>
                @endif
            </div>
        </div>
        <div class="p-3">
            @if ($isCancelled)
                <div class="alert alert-secondary py-2 mb-3" style="white-space: pre-line;">ยกเลิกรายงานหนี้สูญแล้ว (ไม่นับในยอดสรุป) — เหตุผล: {{ $row->cancel_remark ?: '-' }}</div>
            @endif
            {{-- ใบย้ายออก --}}
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="fw-bold text-success">ใบย้ายออก</span>
                <span class="text-muted">เลขที่ใบเสร็จ: <span class="text-success">{{ $row->receipt_number }}</span></span>
            </div>
            <table class="bad-debt-table mb-4">
                <thead>
                    <tr>
                        <th>วันที่</th>
                        <th>ค่าน้ำ</th>
                        <th>ค่าไฟ</th>
                        <th>รายการหนี้</th>
                        <th>รวม</th>
                        <th>หมายเหตุ</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="text-center">{{ $row->paid_at ? date('d/m/Y', strtotime($row->paid_at)) : '-' }}{{-- วันที่ชำระเงิน (ตัวกรองเดือนก็ใช้ค่านี้) --}}</td>
                        <td class="text-center">{{ number_format($water) }}</td>
                        <td class="text-center">{{ number_format($electric) }}</td>
                        <td class="text-center">{{ number_format($debtSum) }}</td>
                        <td class="text-center">{{ number_format($moveOutTotal) }}</td>
                        <td class="text-start">{{ $row->remark }}</td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr>
                        <th>รวม</th>
                        <th>{{ number_format($water) }}</th>
                        <th>{{ number_format($electric) }}</th>
                        <th>{{ number_format($debtSum) }}</th>
                        <th class="text-success">{{ number_format($moveOutTotal) }}</th>
                        <th></th>
                    </tr>
                </tfoot>
            </table>

            {{-- เงินประกัน --}}
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="fw-bold text-danger">เงินประกัน</span>
                <span class="text-muted">เลขที่ใบเสร็จ: <span class="text-success">{{ $row->receipt_number }}</span></span>
            </div>
            <table class="bad-debt-table mb-3">
                <thead>
                    <tr>
                        <th class="text-start">รายการ</th>
                        <th class="text-end" style="width:35%;">จำนวนเงิน (บาท)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($deposit as $d)
                        <tr>
                            <td>{{ $d->title }}</td>
                            <td class="text-end">{{ number_format($d->price) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td class="text-muted">-</td>
                            <td class="text-end">0</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr>
                        <th class="text-start">รวม</th>
                        <th class="text-end text-success">{{ number_format($depositSum) }}</th>
                    </tr>
                </tfoot>
            </table>

            <h5 class="text-center fw-bold {{ $received >= 0 ? 'text-success' : 'text-danger' }} mt-3 mb-1">
                {{ $received >= 0 ? 'หอพักได้รับเงินประกัน' : 'หนี้สูญ' }} {{ number_format(abs($received)) }} บาท
            </h5>
        </div>
    </div>
@empty
    <div class="text-center text-muted py-5">
        <i class="ti ti-file-search" style="font-size: 28px;"></i><br>
        ไม่พบข้อมูล
    </div>
@endforelse

@include('layout/pagination')

<script>
    // summary: 1 = แบบมีสรุปยอดเงิน, 0 = แบบไม่มีสรุปยอดเงิน (PDFController::invoice → pdf/bad-debt)
    function printMoveOut(billId, summary){
        $.ajax({
            url: '/pdf/invoice/' + billId,
            type: 'GET',
            data: { summary: summary === 0 ? 0 : 1 },
            success: function(html){
                const iframe = document.getElementById('print-iframe');
                const doc = iframe.contentWindow.document;
                doc.open(); doc.write(html); doc.close();
                iframe.onload = function(){ iframe.contentWindow.focus(); iframe.contentWindow.print(); };
            },
            error: function(xhr){ alert('เกิดข้อผิดพลาด'); console.error(xhr.responseText); }
        });
    }

    // ยกเลิกรายงานหนี้สูญ → ReportController::badDebt_cancel (reload ทั้งหน้าเพื่ออัปเดตยอดสรุปด้านบน)
    function cancelBadDebt(receiptId, roomName){
        Swal.fire({
            title: 'ยกเลิกรายงานหนี้สูญ',
            html: '<div class="text-start">'
                + '<div class="mb-2">ห้อง <b>' + $('<div>').text(roomName || '-').html() + '</b> จะไม่ถูกนับในยอดหนี้สูญอีก</div>'
                + '<label class="form-label">เหตุผลการยกเลิก <span class="text-danger">*</span></label>'
                + '<textarea id="bad-debt-cancel-remark" class="form-control" rows="3"></textarea>'
                + '<div class="form-check mt-3">'
                + '<input class="form-check-input" type="checkbox" id="bad-debt-unblacklist">'
                + '<label class="form-check-label" for="bad-debt-unblacklist">ปลดผู้เช่าออกจากบัญชีดำด้วย</label>'
                + '</div></div>',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'ยืนยันยกเลิก',
            cancelButtonText: 'ปิด',
            customClass: { confirmButton: 'btn btn-danger me-2', cancelButton: 'btn btn-label-secondary' },
            buttonsStyling: false,
            preConfirm: () => {
                const remark = $('#bad-debt-cancel-remark').val().trim();
                if (!remark) {
                    Swal.showValidationMessage('กรุณาระบุเหตุผลการยกเลิก');
                    return false;
                }
                return { remark: remark, unblacklist: $('#bad-debt-unblacklist').is(':checked') ? 1 : 0 };
            }
        }).then(function(result){
            if (!result.isConfirmed) return;
            $.ajax({
                url: '/report/bad-debt/cancel/' + receiptId,
                type: 'POST',
                data: Object.assign({ _token: '{{ csrf_token() }}' }, result.value),
                success: function(){
                    Swal.fire({ icon: 'success', title: 'ยกเลิกรายงานหนี้สูญแล้ว', timer: 1200, showConfirmButton: false })
                        .then(function(){ location.reload(); });
                },
                error: function(xhr){
                    Swal.fire({ icon: 'error', title: (xhr.responseJSON && xhr.responseJSON.message) || 'เกิดข้อผิดพลาด' });
                }
            });
        });
    }
</script>
