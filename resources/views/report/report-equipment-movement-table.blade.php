<table class="datatables-products table table-bordered dataTable no-footer dtr-column"
    id="DataTables_Table_0" aria-describedby="DataTables_Table_0_info" style="width: 100%;">
    <thead class="border-top">
        <tr class="text-center table-info text-nowrap">
            <th class="text-center">วันที่</th>
            <th class="text-center">รหัสอุปกรณ์</th>
            <th class="text-center">ชื่ออุปกรณ์</th>
            <th class="text-center">โดย</th>
            <th class="text-center">เบิก</th>
            <th class="text-center">รับเข้า</th>
            <th class="text-center">ห้อง</th>
            <th class="text-center">การแจ้ง</th>
            <th class="text-center">หมายเหตุ</th>
        </tr>
        {{-- Filter รายคอลัมน์ (กรองฝั่ง server ด้วย App\Support\EquipmentMovementFilter — การ์ดสรุป/Excel/PDF กรองตามด้วย) --}}
        <tr class="eq-filter-row">
            {{-- วันที่: type=date → inc_js แปลงเป็นปฏิทิน dd/mm/yyyy (ค่าที่ส่งจริงอยู่ใน hidden yyyy-mm-dd) ; เลือก/ล้างวัน → โหลดใหม่ --}}
            <th class="p-1">
                <input type="date" name="f_date" class="form-control form-control-sm p_search" placeholder="เลือกวันที่"
                    value="{{ preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) request('f_date')) ? request('f_date') : '' }}"
                    onchange="loadData(page)">
            </th>
            @foreach (['f_code' => 'รหัส', 'f_name' => 'ชื่อ', 'f_user' => 'โดย', 'f_out' => 'เบิก', 'f_in' => 'รับเข้า', 'f_room' => 'ห้อง', 'f_title' => 'การแจ้ง', 'f_remark' => 'หมายเหตุ'] as $fKey => $fPh)
                <th class="p-1">
                    <input type="text" name="{{ $fKey }}" class="form-control form-control-sm p_search eq-col-filter"
                        placeholder="{{ $fPh }}" value="{{ request($fKey) }}" autocomplete="off">
                </th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @forelse ($list_data as $row)
            <tr class="text-center">
                <td>{{ $row->date ? date('d/m/Y', strtotime($row->date)) : '-' }}</td>
                <td>{{ $row->code }}</td>
                <td>{{ $row->name }}</td>
                <td>
                    @if ($row->user_name)
                        @include('partials.user-avatar', ['avatarUser' => \App\Models\User::avatarStub($row->user_name, $row->user_profile_image), 'size' => 40, 'zoom' => true])
                    @else
                        -
                    @endif
                </td>
                <td class="text-danger fw-bold">{{ $row->qty_out > 0 ? number_format($row->qty_out) : '' }}</td>
                <td class="text-success fw-bold">{{ $row->qty_in > 0 ? number_format($row->qty_in) : '' }}</td>
                <td>{{ $row->room_name ?? '' }}</td>
                <td class="text-start">{{ $row->notify_title }}</td>
                <td class="text-start">{{ $row->remark }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="9" class="text-center text-muted py-4">
                    <i class="ti ti-file-search" style="font-size: 24px;"></i><br>
                    ไม่พบข้อมูล
                </td>
            </tr>
        @endforelse
    </tbody>
</table>
@include('layout/pagination')
