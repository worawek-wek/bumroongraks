    <input type="hidden" name="ref_renter_id" value="{{ $renter->id }}">
    <div class="m-2" style="border: 1px solid #dbdbdb;border-radius: 5px;">
        <h5 class="border-bottom p-2" style="background-color: rgb(255, 248, 237);">
            <i class="tf-icons ti ti-vocabulary text-main" style="font-size: 25px;"></i>
            กรุณากรอกรายละเอียดสัญญาเช่า
        </h5>
        <div class="row g-3 p-4 pt-1">
            <div class="col-sm-5">
                <label for="exampleFormControlInput1" class="form-label">ชื่อผู้เข้าพัก</label>
                <input type="text" name="name" class="form-control" id="exampleFormControlInput1" placeholder="" value="{{ $renter->prefix.' '.$renter->name.' '.$renter->surname }}" />
            </div>
            <div class="col-sm-7">
                <label for="exampleFormControlInput2" class="form-label">ที่อยู่ผู้เข้าพัก</label>
                <input type="text" name="address" class="form-control" id="exampleFormControlInput2" placeholder="" value="{{ $renter->address.' '.$address }}" />
            </div>
            <div class="col-sm-6">
                <label for="exampleFormControlInput3" class="form-label">เบอร์โทรผู้เข้าพัก</label>
                <input type="text" name="phone" class="form-control" id="exampleFormControlInput3" placeholder="" value="{{ $renter->phone }}" />
            </div>
            <div class="col-sm-6">
                <label for="exampleFormControlInput4" class="form-label">หมายเลขบัตรประชาชน/Passport ผู้เข้าพัก</label>
                <input type="text" name="id_card_number" class="form-control" id="exampleFormControlInput4" placeholder="" value="{{ $renter->id_card_number }}" />
            </div>
            <div class="col-sm-6">
                <label for="contract_date" class="form-label">วันที่ทำสัญญา</label>
                <input type="text" name="contract_date" class="form-control" placeholder="วัน/เดือน/ปี" id="contract_date" value="{{ @$room_for_rent[0]->start_stay_date ? date('d/m/Y', strtotime($room_for_rent[0]->start_stay_date)) : '' }}" required autocomplete="off" onchange="initContractFormScript()"/>
            </div>
            <div class="col-sm-6">
                <label class="form-label">ระยะเวลาทำสัญญา(เดือน)</label>
                <input type="number" name="period" class="form-control" placeholder="" value="{{ @$room_for_rent[0]->period }}" id="period" required onchange="initContractFormScript()" />
            </div>
            <div class="col-sm-6">
                <label for="contract_end_date" class="form-label">วันที่สิ้นสุดสัญญา </label>
                <input type="text" name="contract_end_date" class="form-control" placeholder="วัน/เดือน/ปี" id="contract_end_date" required autocomplete="off" value="{{ @$room_for_rent[0]->end_stay_date ? date('d/m/Y', strtotime($room_for_rent[0]->end_stay_date)) : '' }}" readonly/>
            </div>
            <div class="col-sm-12">
                <label for="remark" class="form-label">หมายเหตุ</label>
                <input type="text" name="remark" class="form-control" id="remark" placeholder="" value="" value="" />
            </div>
        </div>
    </div>

    <div class="m-2 mt-4" style="border: 1px solid #dbdbdb;border-radius: 5px;">
        <h5 class="border-bottom p-2" style="background-color: rgb(255, 248, 237);">
            <i class="tf-icons ti ti-browser-plus text-main" style="font-size: 25px;vertical-align: baseline;"></i>
            รายการห้อง
        </h5>
        @foreach ($room_for_rent as $key => $item)
        @php
            // if(count($item->rent_bill_not_pay) > 0){
            //     continue;
            // }
            
            $receipt = \App\Models\Receipt::where('ref_room_id', $item->ref_room_id)->where('ref_type_id', 3)->where('ref_status_id', '!=', 0)->orderBy('id','DESC')->first();
            if(!$receipt || $receipt->ref_status_id != 5){ // ไม่มีใบเสร็จค่าจองที่ใช้ได้ = ข้าม
               continue; 
            }
            $contract = \App\Models\Renter::leftJoin('contracts', 'renters.id', '=', 'contracts.ref_renter_id')
                        ->leftJoin('room_for_rents', 'renters.id', '=', 'room_for_rents.ref_renter_id')
                        ->where('room_for_rents.ref_room_id', $item->ref_room_id)
                        ->select(
                            'contracts.*',
                            'renters.*',
                            'room_for_rents.deposit',
                            'room_for_rents.payment_received_date',
                            'contracts.id as contract_id',
                            'renters.id as renter_id'
                        )
                        ->addSelect(\App\Http\Controllers\RoomController::contractRenterColumns()) // ข้อมูลผู้เช่าตามสัญญา
                        ->orderByDesc('contracts.created_at')
                        ->first();
        $meter = \App\Models\Meter::where('ref_room_id', $item->ref_room_id)->orderBy('id','DESC')->first();

        @endphp

        <div class="row g-3 p-4 pt-1 contractRoom" id="contractRoom{{$item->id}}">
        <input type="hidden" name="contract[{{$key}}][ref_room_for_rent_id]" value="{{ $item->id }}">
        <input type="hidden" name="contract[{{$key}}][ref_room_id]" value="{{ $item->ref_room_id }}">
        <input type="hidden" name="contract[{{$key}}][occupancy_id]" value="{{ @$item->ref_occupancy_id }}">
            <div class="d-flex justify-content-between align-items-center mt-3 mb-1">
                <h5 class="text-success mb-0">{{ $item->room->name }}</h5>
                <a href="javascript:void(0)" onclick="deleteContractRoom({{$item->id}})">
                    <i class="fa fa-trash text-danger"></i>
                </a>
            </div>
            <div class="col-sm-6">
                <input type="hidden" name="contract[{{$key}}][deposit][0][title]" class="form-control" required value="เงินประกันห้อง" />
                <label for="security_deposit" class="form-label">เงินประกันห้อง(บาท) <span class="text-danger">*</span></label>
                <input type="number" name="contract[{{$key}}][deposit][0][security_deposit]" class="form-control" id="security_deposit" placeholder="" value="" required/>
            </div>
            {{-- <div class="col-sm-6 d-flex align-items-end pb-1">
                <button
                    id="add_expenses"
                    class="btn btn-sm buttons-collection btn-warning waves-effect waves-light me-2"
                    tabindex="0" aria-controls="DataTables_Table_0"
                    type="button" aria-haspopup="dialog"
                    aria-expanded="false">
                    <span>
                    <i class="ti ti-plus"></i> เพิ่มรายการเงินประกัน</span>
                </button>
            </div> --}}
            <div></div>

            <!-- Container where new items will be appended -->
            <div id="expenses-list"></div>

            <!-- Template for the new expense item (hidden by default) -->
            <div id="new-expense-template" style="display: none;">
                <div class="expense-row d-flex mb-2">
                    <div class="col-sm-2">
                        <button
                            class="btn btn-sm buttons-collection btn-danger waves-effect waves-light me-2 remove-expense"
                            tabindex="0" aria-controls="DataTables_Table_0"
                            type="button" aria-haspopup="dialog"
                            aria-expanded="false">
                            <span>
                                <i class="ti ti-subtract"></i> ลบรายการ
                            </span>
                        </button>
                    </div>
                    <div class="col-sm-4 text-end me-2 d-flex align-items-center">
                        <input type="text" class="form-control" placeholder="รายละเอียด" />
                    </div>
                    <div class="col-sm-3 text-end me-2 d-flex align-items-center">
                        <input type="number" class="form-control" placeholder="จำนวนเงิน(บาท)" />
                    </div>
                    
                </div>
            </div>

            <div class="col-sm-6">
                <label for="deduction_booking_amount" class="form-label">ยอดยกจากค่าจองห้อง(บาท)</label>
                <input type="text" name="contract[{{$key}}][deduction_booking_amount]" class="form-control" id="deduction_booking_amount" placeholder="" value="{{ @$contract->deposit }}" />
            </div>
            <div class="col-sm-6">
                <label for="deduction_booking_date" class="form-label">หักค่าจองห้องเมื่อวันที่</label>
                <input type="text" name="contract[{{$key}}][deduction_booking_date]" class="form-control" id="deduction_booking_date{{$item->id}}" placeholder="" autocomplete="off" value="{{ @$contract->payment_received_date != null ? date('d/m/Y', strtotime($contract->payment_received_date)) : ''; }}"/>
            </div>
            <div class="col-sm-6">
                <label for="receipt_no" class="form-label">อ้างอิงจากใบเสร็จค่าจองเลขที่</label>
                <input type="text" name="contract[{{$key}}][receipt_no]" class="form-control" id="receipt_no" placeholder="" value="{{ @$receipt->receipt_number }}"/>
            </div>
            <div class="col-sm-6"></div>
            <div class="col-sm-6">
                <label for="water_meter_start_living" class="form-label">เลขมิเตอร์น้ำประปา(เข้าพัก)*</label>
                <input type="text" name="contract[{{$key}}][water_meter_start_living]" class="form-control" id="water_meter_start_living" placeholder="" value="{{ $meter->water_unit }}"/>
            </div>
            <div class="col-sm-6">
                <label for="electricity_meter_start_living" class="form-label">เลขมิเตอร์ค่าไฟ(เข้าพัก)*</label>
                <input type="text" name="contract[{{$key}}][electricity_meter_start_living]" class="form-control" placeholder="" required value="{{ $meter->electricity_unit }}"/>
            </div>

        </div>
        <script>
            $('#deduction_booking_date{{$item->id}}').datepicker({
                format: 'dd/mm/yyyy', // กำหนดรูปแบบวันที่
                autoclose: true,      // ปิด datepicker เมื่อเลือกวันที่
                todayHighlight: true  // ไฮไลต์วันที่ปัจจุบัน
            });
        </script>
            @if (!$loop->last)
                <hr>
            @endif
        @endforeach
    </div>
    
<script>
    // คำนวณวันที่เริ่มต้นเมื่อเอกสารโหลดเสร็จ
    updateContractDateTo();

    function initContractFormScript() {
        const contractDateField = $('#contract_date');
        const periodField = $('#period');
        const contractDateToField = $('#contract_end_date');

        // ใช้ on('input') แทน .change() เพื่อให้ตอบสนองทันทีที่พิมพ์
        // เลือกวันจากปฏิทินยิง change/changeDate ไม่ใช่ input → ต้องดักด้วย ไม่งั้นวันสิ้นสุดไม่ตาม
        contractDateField.on('input change changeDate', updateContractDateTo);
        periodField.on('input change', updateContractDateTo);

        function updateContractDateTo() {
            const contractDate = contractDateField.val();
            const periodMonths = parseInt(periodField.val(), 10);

            if (contractDate && periodMonths && !isNaN(periodMonths)) {
                const dateParts = contractDate.split('/');
                const contractDateObject = new Date(dateParts[2], dateParts[1] - 1, dateParts[0]);
                var __day = contractDateObject.getDate(); // บวกเดือนแบบไม่ล้น: 31/01 + 1 เดือน = 28/02 (ไม่ใช่ 03/03)
                contractDateObject.setMonth(contractDateObject.getMonth() + periodMonths);
                if (contractDateObject.getDate() !== __day) contractDateObject.setDate(0);
                const endDate = contractDateObject.toLocaleDateString('en-GB');
                contractDateToField.val(endDate);
            }
        }

        updateContractDateTo(); // คำนวณค่าตอนเริ่ม
    }

</script>
<script>
    $('#contract_date').datepicker({
            format: 'dd/mm/yyyy', // กำหนดรูปแบบวันที่
            autoclose: true,      // ปิด datepicker เมื่อเลือกวันที่
            todayHighlight: true  // ไฮไลต์วันที่ปัจจุบัน
        });
</script>
<script>
    function deleteContractRoom(id){
        if ($('.contractRoom').length > 1) {
            $("#contractRoom"+id).remove();
        } else {
            Swal.fire('ไม่สามารถลบได้', 'การทำสัญญาต้องมีอย่างน้อย 1 ห้อง', 'warning');
        }
    }
</script>