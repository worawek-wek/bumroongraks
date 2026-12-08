    {{-- {{dd($list_data['to'])}} --}}
    <table class="datatables-basic table dataTable no-footer dtr-column" id="DataTables_Table_0" aria-describedby="DataTables_Table_0_info">
        <thead class="border-top">
            <tr class=" table-info">
                <th class="text-center" tabindex="0" style="width: 40px;">
                    ลำดับ
                </th>
                <th class="text-center">
                    หมวดหมู่
                </th>
                <th class="text-center">
                    ห้อง
                </th>
                <th class="text-center">
                    เรื่องที่แจ้ง
                </th>
                <th class="text-center">
                    รายละเอียด
                </th>
                <th class="text-center">
                    อุปกรณ์
                </th>
                <th class="text-center">
                    วันที่แจ้ง
                </th>
                <th class="text-center">
                    สถานะ
                </th>
            </tr>
        </thead>
        <tbody>
            @php $fgKey = null; @endphp
            @foreach ($list_data as $key => $row)
            @if ($fgKey !== trim((string) $row->fg_floor_name))
                @php $fgKey = trim((string) $row->fg_floor_name); @endphp
                @include('partials.floor-group-header', ['floor_name' => $row->fg_floor_name, 'mode' => 'table', 'colspan' => 8])
            @endif
            <tr class="odd" style="cursor: pointer" data-bs-toggle="modal" data-bs-target="#insurance" onclick="view({{ $row->id }})">
                <td class="text-center">
                    {{ $list_data->firstItem()+$key }}
                </td>
                <td class="text-center" style="white-space: nowrap; color: {{ \App\Models\Notificate::TYPES[(int) $row->type]['color'] ?? '#6b7280' }};">
                    @include('partials.notificate-icon', ['type' => $row->type])
                    {{ $row->type_label }}
                </td>
                <td class="text-center">
                    {{ optional($row->room)->name }}
                </td>
                <td class="text-center">
                    {{ $row->title }}
                </td>
                <td class="text-center">
                    {{ $row->detail }}
                    @if (!empty($row->tech_detail))
                        <div class="small text-muted mt-1"><i class="fas fa-tools me-1"></i>ช่าง: {{ $row->tech_detail }}</div>
                    @endif
                </td>
                <td class="text-center">
                    @if ($row->equipment && $row->qty > 0)
                        {{ $row->equipment->name }} × {{ $row->qty }}
                    @else
                        -
                    @endif
                </td>
                <td class="text-center" style="white-space: nowrap;">
                    {{ date('d/m/Y H:i', strtotime($row->created_at)) }}
                </td>
                <td class="text-center" style="white-space: nowrap;">
                    {!! $row->status_badge !!}
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
<!-- END: Data List -->
<!-- BEGIN: Pagination -->
@include('layout/pagination')
        