    {{-- {{dd($list_data['to'])}} --}}
    <table class="datatables-basic table dataTable no-footer dtr-column"
            id="DataTables_Table_0" aria-describedby="DataTables_Table_0_info">
            <thead class="border-top">
                <tr class=" table-info">
                    <th class="text-center" tabindex="0" style="width: 40px;">
                        ลำดับ
                    </th>
                    <th class="text-center">
                        ห้อง
                    </th>
                    <th class="text-center">
                        รายละเอียด
                    </th>
                    <th class="text-center">
                        ดำเนินการ
                    </th>
                </tr>
            </thead>
            <tbody>
                @php $fgKey = null; @endphp
                @foreach ($list_data as $key => $row)
                    @if ($fgKey !== trim((string) $row->fg_floor_name))
                        @php $fgKey = trim((string) $row->fg_floor_name); @endphp
                        @include('partials.floor-group-header', ['floor_name' => $row->fg_floor_name, 'mode' => 'table', 'colspan' => 4])
                    @endif
                    <tr class="odd">
                        <td class="text-center" style="cursor: pointer" data-bs-toggle="modal" data-bs-target="#editModal" onclick="view({{ $row->id }})">
                            {{ $loop->iteration + (($list_data->currentPage() - 1) * $list_data->perPage()) }}
                        </td>
                        <td class="text-center" style="cursor: pointer" data-bs-toggle="modal" data-bs-target="#editModal" onclick="view({{ $row->id }})">
                            {{ $row->room->name }}
                        </td>
                        <td class="text-center" style="cursor: pointer" data-bs-toggle="modal" data-bs-target="#editModal" onclick="view({{ $row->id }})">
                            {{ $row->detail }}
                        </td>
                        <td class="text-center">
                            {{-- @if(Auth::user()->user_has_branch->position->id == 1) --}}
                            <a href="javascript:void(0);" class="card-reload text-danger me-2" onclick='Delete({{$row->id}})'><i class="tf-icons ti ti-trash ti-sm"></i></a>
                            {{-- @endif --}}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
<!-- END: Data List -->
<!-- BEGIN: Pagination -->
@include('layout/pagination')

