
<table class="datatables-basic table table-hover dataTable no-footer dtr-column"
id="DataTables_Table_0" aria-describedby="DataTables_Table_0_info">
<thead class="border-top">
    <tr class=" table-info">
        <th class="text-center">
            วันที่
        </th>
        <th class="text-center">
            รายละเอียด
        </th>
        <th class="text-center">
            ห้อง
        </th>
        <th class="text-center">
            จำนวนเงิน
        </th>
        <th class="text-center">
            ยอดคงเหลือ
        </th>
        <th class="text-center">
            ดำเนินการ
        </th>
    </tr>
</thead>
<tbody>
    @php $fgKey = null; @endphp
    @forelse ($list_data as $key => $row)
        @if ($fgKey !== trim((string) $row->fg_floor_name))
            @php $fgKey = trim((string) $row->fg_floor_name); @endphp
            @include('partials.floor-group-header', ['floor_name' => $row->fg_floor_name, 'mode' => 'table', 'colspan' => 6])
        @endif
        <tr class="odd" {{-- style="cursor: pointer" data-bs-toggle="modal" data-bs-target="#insurance" onclick="view({{ $row->id }})" --}} >
            <td class="text-center">{{ date('d/m/Y', strtotime(optional($row->receipt)->paid_at ?? $row->created_at)) }}</td>
            <td class="text-center">{{ $row->title }}</td>
            <td class="text-center">{{ $row->room->name }}</td>
            <td class="text-center">{{ number_format($row->amount) }}</td>
            <td class="text-center">{{ number_format($row->display_balance ?? $row->balance) }}</td>
            <td class="table-report__action text-center d-write">
                <div class="flex justify-center items-center">
                    <button class="btn btn-sm btn-icon btn-text-secondary rounded-pill waves-effect waves-light me-2" onclick="printPdf({{ $row->ref_receipt_id }})">
                        <i class="ti ti-printer ti-md" style="color:#6f6b7d !important;"></i>
                    </button>
                    @if ($row->ref_status_id == 1)
                        @if (Auth::user()->isOwner())
                            <button class="btn btn-danger flex items-center" href="javascript:;" onclick='Cancel({{$row->id}})'>
                                <i class="fa fa-times" aria-hidden="true"></i>&nbsp; ยกเลิก
                            </button>
                        @endif
                    @else
                    <span style="cursor: pointer" data-bs-toggle="modal" data-bs-target="#insurance" onclick="viewCancelRemark('{{ $row->cancel_remark }}')">ยกเลิกแล้ว</span>
                    @endif
                </div>
            </td>
        </tr>
    @empty

        <tr>
            <td colspan="20" class="text-center text-muted py-4">
                <i class="ti ti-file-search" style="font-size: 24px;"></i><br>
                ไม่พบข้อมูล
            </td>
        </tr>

    @endforelse
</tbody>
</table>
    @include('layout/pagination')