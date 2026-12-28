    @php
        $monthNames = [
                        '01' => 'มกราคม', '02' => 'กุมภาพันธ์', '03' => 'มีนาคม', '04' => 'เมษายน',
                        '05' => 'พฤษภาคม', '06' => 'มิถุนายน', '07' => 'กรกฎาคม', '08' => 'สิงหาคม',
                        '09' => 'กันยายน', '10' => 'ตุลาคม', '11' => 'พฤศจิกายน', '12' => 'ธันวาคม'
                    ];
    @endphp
    <table class="datatables-basic table dataTable no-footer dtr-column" id="DataTables_Table_0" aria-describedby="DataTables_Table_0_danger">
        <thead class="border-top">
            <tr class="table-danger">
                <th class="text-center" tabindex="0" style="width: 40px;">
                    ห้อง
                </th>
                <th class="text-center">
                    สถานะห้อง
                </th>
                <th class="text-center">
                    เลขมิเตอร์เดือน<br>({{ $monthNames[$month_previous].'/'.$year_previous }})</th>
                <th class="text-center">
                    เลขมิเตอร์เดือน<br>({{ $monthNames[$search_month].'/'.$search_year }})</th>
                <th class="text-center">
                    หน่วยที่ใช้
                </th>
                <th class="text-center">
                    ดำเนินการ
                </th>
            </tr>
        </thead>
        <tbody>
            {{-- จัดกลุ่มตาม "ชื่อชั้น" รวมทุกตึก แบบผังห้อง (controller เรียง ชั้น → ตึก → ห้อง ด้วย sortByFloorGroup) --}}
            @php $key = 0; $currentFloor = null; @endphp
            @foreach ($list_data as $row)
                @if ($currentFloor !== trim((string) $row->fg_floor_name))
                    @php $currentFloor = trim((string) $row->fg_floor_name); @endphp
                    <tr class="js-meter-floor-row">
                        <td colspan="6" style="text-align: left; padding: 26px 16px 8px 16px;">
                            <span style="display:inline-block;padding:7px 22px;background:#f5d2d2;color:#842029;font-size:18px;font-weight:600;border-radius:20px;">{{ $row->floor_name ?? 'ไม่ระบุชั้น' }}</span>
                        </td>
                    </tr>
                @endif
                @php
                    // เลขมิเตอร์เข้าพัก — มีเฉพาะห้องที่ "ทำสัญญาแรกเข้า" ในเดือนที่กำลังดู
                    $move_in = $move_in_contract[$row->id] ?? null;
                    $prev_ele_unit = intval(optional($row->meterPrevious)->electricity_unit);
                    // ยังไม่กรอกเลขมิเตอร์เดือนนี้ (= 0) ถือว่ายังไม่รู้หน่วยที่ใช้ → แสดง 0
                    // ไม่งั้นจะเอา 0 ไปลบเลขเดือนก่อน แล้วโชว์ติดลบก้อนใหญ่
                    // เปลี่ยนมิเตอร์แล้ว (ele_reason_name) → 0 คือเลขจริงของตัวใหม่ ต้องคำนวณ
                    $current_month_ele_usage = (intval($row->electricity_unit) === 0 && $row->ele_reason_name == '')
                        ? 0
                        : intval($row->electricity_unit + $row->ele_meter_before_change - $row->ele_start_value_of_new_meter) - $prev_ele_unit; // รวมการเปลี่ยนมิเตอร์ไฟ/มิเตอร์เต็ม
                    $move_in_ele_unit = $move_in ? intval($move_in->electricity_meter_start_living) : null;
                @endphp
            @php
                // ห้องที่เดือนนี้ยังไม่มีแถวมิเตอร์ → รหัสชั่วคราว n{ห้อง}-{ปี}-{เดือน} (สร้างแถวตอนกดบันทึก)
                $mid = $row->meters_id ?: 'n'.$row->id.'-'.(int) $search_year.'-'.(int) $search_month;
            @endphp
            <tr class="js-meter-room-row" data-room-name="{{ $row->name }}" data-status="{{ $row->status }}">
                <td class="text-center">
                    {{ $row->name }}
                    <span class="badge bg-warning js-meter-dirty-badge" style="display:none;">ยังไม่บันทึก</span>
                </td>
                <td class="text-center">
                    
                @if($row->status == 1 && count($row->room_for_rent->rent_bill_not_pay ?? []) > 0)
                    <span class="badge bg-info m-auto" style="font-size: small;" text-capitalized="">ห้องจอง<span class="text-danger">(ค้างชำระ)</span></span></td>
                @else
                    <span class="badge bg-label-{{ $row->room_status->color }} m-auto" text-capitalized="" style="font-size: small;">
                        {{ $row->room_status->name }}
                    </span>
                @endif
                </td>
                <td class="text-center">
                    @if ($row->ele_reason_name == '')
                        <span id="prev_ele_{{ $key }}">{{ $prev_ele_unit }}</span><br>
                    @else
                        ({{ (int) $row->ele_meter_before_change }} - <span id="prev_ele_{{ $key }}">{{ $prev_ele_unit }}</span>) {{ (int) $row->ele_start_value_of_new_meter }}
                        <i class="fa fa-exclamation-circle text-warning"
                            data-bs-toggle="tooltip"
                            data-bs-placement="top"
                            title="{{ $row->ele_reason_name }}ไฟ">
                        </i><br>
                    @endif
                    @if (!is_null($move_in_ele_unit))
                        {{-- ห้องนี้มีสัญญาแรกเข้าเดือนนี้ → ให้เลือกใช้ "เลขมิเตอร์เข้าพัก" เป็นเลขตั้งต้นแทนเลขเดือนก่อน --}}
                        <div class="form-check d-inline-flex align-items-center ms-2 mb-0">
                            <input class="form-check-input mt-0 me-1 js-move-in-ele" type="checkbox" id="use_move_in_ele_{{ $key }}"
                                data-meter-id="{{ $mid }}" data-key="{{ $key }}"
                                data-move-in="{{ $move_in_ele_unit }}" data-prev="{{ $prev_ele_unit }}"
                                onchange="toggleMoveInElectricity(this)">
                            <label class="form-check-label small text-nowrap" for="use_move_in_ele_{{ $key }}">
                                เลขเข้าพัก ({{ $move_in_ele_unit }})
                            </label>
                        </div>
                    @endif
                    @php $cur_contract = $row->status == 2 ? ($current_contract[$row->id] ?? null) : null; @endphp
                    @if ($cur_contract && $cur_contract->contract_date)
                        <div class="small text-muted text-nowrap">เริ่มสัญญา {{ \Carbon\Carbon::parse($cur_contract->contract_date)->format('d/m/Y') }}</div>
                    @endif
                </td>
                {{-- <td class="text-end">
                    <span class="badge rounded-pill bg-label-danger text-black" text-capitalized="" style="font-size: unset;display: block;" >
                        <span class="ti ti-plug me-2"></span>
                        {{ intval($row->electricity_unit) }}
                    </span>
                    
                </td> --}}
                <td class="text-center">
                    <span class="badge rounded-pill bg-label-danger text-black d-flex" text-capitalized="" style="font-size: unset;">
                        <span class="ti ti-plug me-2 m-auto"></span>
                        <input type="number" name="id_room_electricity[]" id="room{{ $mid }}" class="form-control form-control-sm room-electricity{{$key}} js-meter-input"
                            data-type="ele" @if (\App\Support\Perm::denied(\App\Support\Perm::METER_ELECTRIC)) disabled title="ไม่มีสิทธิ์จดมิเตอร์ไฟ" @endif data-key="{{ $key }}" data-saved="{{ intval($row->electricity_unit) }}" data-offset="{{ intval($row->ele_meter_before_change - $row->ele_start_value_of_new_meter) }}" data-changed="{{ $row->ele_reason_name == '' ? 0 : 1 }}"
                            value="{{ intval($row->electricity_unit) }}" onkeydown="handleInputElectricity(event,'{{ $mid }}', this.value, {{ $key }})"
                            oninput="editRoomElectricity('{{ $mid }}', this.value)" style="background-color: #fbdddd;border-color: #ff3e1d;"
                            onkeypress="return event.charCode >= 48 && event.charCode <= 57"
                            min="0">
                    </span>
                    {{-- <div style="padding: inherit;"> --}}
                        {{-- <button type="button" id="updateRoom{{ $mid }}" class="btn btn-sm btn-secondary" disabled onclick="updateRoom('{{ $mid }}')">
                            <i class="ti-xs ti ti-pencil me-2"></i>บันทึก
                        </button> --}}
                    {{-- </div> --}}
                </td>
                <td class="text-center text-danger">
                    <span id="usage_ele_{{ $key }}"
                    @if ($current_month_ele_usage < 0)
                        class="badge bg-label-danger"
                        style="padding: 15px;"
                    @endif
                    >
                        {{ $current_month_ele_usage }}
                    </span>
                    @if(($ele_multiplier ?? 1) > 1)
                        {{-- มิเตอร์ไฟ 3 เฟส: หน่วยที่คิดเงินในบิล = หน่วยที่ใช้ x 40 --}}
                        <div class="small text-warning fw-semibold">3 เฟส <span id="usage3p_ele_{{ $key }}" data-mult="{{ $ele_multiplier }}">{{ $current_month_ele_usage * $ele_multiplier }}</span></div>
                    @endif
                </td>
                <td class="text-center text-warning">
                    <button type="button" class="btn btn-warning" @unless($row->meters_id) disabled title="บันทึกเลขมิเตอร์เดือนนี้ก่อน" @endunless data-bs-toggle="modal" data-bs-target="#change_meter" onclick="changeMeterElectricity_form('{{ $mid }}','{{ $row->name }}')">
                        <span>
                            <i class="ti-md ti ti-settings"></i>
                            <b class="dam">เปลี่ยนมิเตอร์</b>
                        </span>
                    </button>
                </td>
            </tr>
            @php $key++; @endphp
            @endforeach
            @include('meter.partials.empty-month-row')
        </tbody>
    </table>
<!-- END: Data List -->
<div class="row">
    <div class="col-sm-12 ps-4">
        <div class="dataTables_info" id="DataTables_Table_1_info" role="status" aria-live="polite">
            All &nbsp; {{ $list_data->count() }} &nbsp; entries
        </div>
    </div>
</div>


{{-- ////////////////////////////////////////////// --}}
<script>
    focus_input_room_electricity(0);
    function focus_input_room_electricity(id) {
        const input = document.querySelector(".room-electricity" + id);
        if (!input) return;
        // แถวถูกซ่อนด้วย filter → ข้ามไปห้องถัดไปที่มองเห็น
        if (input.closest('tr') && input.closest('tr').style.display === 'none') {
            return focus_input_room_electricity(id + 1);
        }

        input.focus();

        // ✅ Trick สำหรับ number input: reset ค่าแล้วคืนกลับ
        const val = input.value;
        input.value = "";
        input.value = val;
    }

    function handleInputElectricity(event, id, v, k) {
        if (event.key === 'Enter') {
            // ข้ามไป focus ห้องถัดไป
            focus_input_room_electricity(1 + k);
        }
    }

    // ติ๊ก = ใช้เลขมิเตอร์เข้าพัก (จากสัญญาแรกเข้า) เป็นเลขตั้งต้นแทนเลขมิเตอร์เดือนก่อน
    // แล้วคำนวณ "หน่วยที่ใช้" ใหม่ให้ตรงกับที่ผู้เช่ารายนี้จะถูกคิดจริง
    function applyMoveInElectricity(el) {
        var key = el.dataset.key;
        var base = parseInt((el.checked ? el.dataset.moveIn : el.dataset.prev) || 0, 10);
        var baseCell = document.getElementById('prev_ele_' + key);
        if (baseCell) baseCell.textContent = base;

        var input = document.querySelector('.room-electricity' + key);
        if (input) meterRecalcUsage(input); // ฟังก์ชันกลางใน meter/index.blade.php
    }

    // จำสถานะติ๊กไว้ที่เครื่อง (ผูกกับ meters_id = ห้อง+เดือนนั้น ๆ)
    // ตารางถูกโหลดใหม่ด้วย AJAX บ่อย (บันทึก/เปลี่ยนเดือน/รีเฟรช) จึงต้อง restore ทุกครั้งที่ render
    function moveInElectricityKey(el) {
        return 'meter_move_in_ele_' + el.dataset.meterId;
    }

    function toggleMoveInElectricity(el) {
        applyMoveInElectricity(el);
        try {
            if (el.checked) {
                localStorage.setItem(moveInElectricityKey(el), '1');
            } else {
                localStorage.removeItem(moveInElectricityKey(el));
            }
        } catch (e) {}
    }

    function restoreMoveInElectricity() {
        document.querySelectorAll('.js-move-in-ele').forEach(function (el) {
            var saved = null;
            try { saved = localStorage.getItem(moveInElectricityKey(el)); } catch (e) {}
            if (saved === '1') {
                el.checked = true;
                applyMoveInElectricity(el);
            }
        });
    }
    restoreMoveInElectricity();
</script>
<script>
    function editRoomElectricity(id, v){
        if($('#electricity_unit' + id).val() != v){
            $('#updateRoom' + id).prop('disabled', false);
            $('#updateRoom' + id).removeClass('btn-secondary').addClass('btn-success');
        }else{
            $('#updateRoom' + id).prop('disabled', true);
            $('#updateRoom' + id).removeClass('btn-success').addClass('btn-secondary');
        }
    }
</script>
