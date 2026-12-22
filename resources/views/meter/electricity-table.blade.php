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
                    $current_month_ele_usage = intval($row->electricity_unit) === 0
                        ? 0
                        : intval($row->electricity_unit) - $prev_ele_unit;
                    $move_in_ele_unit = $move_in ? intval($move_in->electricity_meter_start_living) : null;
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
                    <span id="prev_ele_{{ $key }}">{{ $prev_ele_unit }}</span><br>
                    @if (!is_null($move_in_ele_unit))
                        {{-- ห้องนี้มีสัญญาแรกเข้าเดือนนี้ → ให้เลือกใช้ "เลขมิเตอร์เข้าพัก" เป็นเลขตั้งต้นแทนเลขเดือนก่อน --}}
                        <div class="form-check d-inline-flex align-items-center ms-2 mb-0">
                            <input class="form-check-input mt-0 me-1 js-move-in-ele" type="checkbox" id="use_move_in_ele_{{ $key }}"
                                data-meter-id="{{ $row->meters_id }}" data-key="{{ $key }}"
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
                        <input type="number" name="id_room_electricity[]" id="room{{ $row->meters_id }}" class="form-control form-control-sm room-electricity{{$key}} js-meter-input"
                            data-type="ele" @if (\App\Support\Perm::denied(\App\Support\Perm::METER_ELECTRIC)) disabled title="ไม่มีสิทธิ์จดมิเตอร์ไฟ" @endif data-key="{{ $key }}" data-saved="{{ intval($row->electricity_unit) }}" data-offset="0"
                            value="{{ intval($row->electricity_unit) }}" onkeydown="handleInputElectricity(event,{{ $row->meters_id }}, this.value, {{ $key }})"
                            oninput="editRoomElectricity({{ $row->meters_id }}, this.value)" style="background-color: #fbdddd;border-color: #ff3e1d;"
                            onkeypress="return event.charCode >= 48 && event.charCode <= 57"
                            min="0">
                    </span>
                    {{-- <div style="padding: inherit;"> --}}
                        {{-- <button type="button" id="updateRoom{{ $row->meters_id }}" class="btn btn-sm btn-secondary" disabled onclick="updateRoom('{{ $row->meters_id }}')">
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
                </td>
                <td class="text-center text-warning">
                    <button type="button" class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#change_meter" onclick="changeMeterElectricity_form({{ $row->meters_id }},'{{ $row->name }}')">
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
<script>
    
    var meter_id;
    var room_name;
    function changeMeterElectricity_form(p_meter_id, p_room_name){
        meter_id = p_meter_id;
        room_name = p_room_name;
        
        $.ajax({
            type: "GET",
            url: '/meter/get-electricity-meter-unit/'+p_meter_id,
            success: function(data) {
                $("#meter_before_change").val(data);
            }
        });
    }
    $('#change_meter_form').on('submit', function(event) {
        event.preventDefault(); // ป้องกันการส่งฟอร์มปกติ
        Swal.fire({
            title: 'ยืนยันการดำเนินการ?',
            text: 'คุณต้องการ เปลี่ยนมิเตอร์ ห้อง '+room_name+' หรือไม่?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'ตกลง',
            cancelButtonText: 'ยกเลิก',
            showDenyButton: false,
            didOpen: () => {
                // โฟกัสที่ปุ่ม confirm
                Swal.getConfirmButton().focus();
            }
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: '/meter/change-meter/water/'+meter_id, // เปลี่ยน URL เป็นจุดหมายที่ต้องการ
                        type: 'POST',
                        data: $(this).serialize(),
                        success: function(response) {
                            if(response == true){
                                loadWaterData(water_page)
                                // loadElectricityData(electricity_page)
                                
                                var modalEl = document.getElementById('change_meter');
                                var modalInstance = bootstrap.Modal.getInstance(modalEl); // <-- ดึง instance ที่เปิดอยู่
                                if (modalInstance) {
                                    modalInstance.hide(); // <-- ซ่อน modal ที่เปิดอยู่จริง
                                }
                                $('#change_meter_form')[0].reset();
                                $('#defaultRadio1').prop('checked', true);
                                $('#div_reason2').css('display',"none");
                                $('#div_reason1').css('display',"block");
                                Swal.fire({
                                    title: 'เปลี่ยน มิเตอร์ไฟ เรียบร้อยแล้ว',
                                    icon: 'success',
                                    timer: 1500, // ตั้งเวลาเป็น 1500 มิลลิวินาที (1.5 วินาที)
                                    timerProgressBar: true, 
                                    showConfirmButton: false,
                                    customClass: {
                                        title: 'custom-title', // กำหนดคลาสให้กับ title
                                    },
                                });
                            }
                        },
                        error: function(error) {
                            Swal.fire('เกิดข้อผิดพลาด', '', 'error');
                            console.error('เกิดข้อผิดพลาด:', error);
                        }
                    });
                } else if (result.isDismissed) {
                    // Swal.fire('ยกเลิกการดำเนินการ', '', 'info');
                }
            });
    });
</script>