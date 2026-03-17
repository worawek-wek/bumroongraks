<style>
    .room-footer{
        position:absolute;
        bottom:0;
        left:0;
        width:100%;
        height:35px;
        background:#3f3f3f57;
        display:flex;
        align-items:center;
        padding-left:12px;
        color:white;
        border-bottom-left-radius:10px;
        border-bottom-right-radius:10px;
    }
</style>
<div class="tab-pane fade show" id="pills-home" role="tabpanel"
aria-labelledby="pills-home-tab" tabindex="0">
    <div class="card card-body shadow-none" style="padding: 10px;line-height: 5px;">
        <div class="row g-3 new_box" style="padding: 0px 30px;">
            
            @foreach ($list_data as $key => $row)
            
            <div class="col-md-6 col-lg5" 
                        style="cursor: pointer" data-bs-toggle="modal"
                        @if ($row->status == 0)
                            onclick="window.location.href='/room/reserve/{{ $row->id }}'"
                        @else
                            data-bs-target="#insurance"
                            onclick="view({{ $row->id }})"  {{-- รายละเอียด --}}
                        @endif
                >
                <div class="
                        @if($row->status == 1 && $row->rent_bill_status != 5)
                        card bg-label-info

                        @else
                        card bg-label-{{ $status_room[$row->status_name] }} 
                        @endif

                        card-check shadow-sm h-100">
                    <div class="card-body text-center p-3" style="position: relative; display: inline-block;">
                        <h5 class="card-title" style="color: black"><b>{{ $row->room_name }}</b></h5>
                            {{-- <p style="color: rgb(40, 40, 40);font-weight: 430;white-space: normal;word-break: break-word;line-height: 1.4;">
                                @php
                                if ($row->status > 1) {
                                    $renter_name = @$row->room_for_rent_main->renter->fullName() ?? '';
                                    if (strlen($renter_name) > 40) {
                                    }else{
                                    }
                                    echo $renter_name;

                                }
                                @endphp
                        </p> --}}
                        {{-- <div class="text-{{ $status_room[$row->status_name] }} h4 text-center" style="margin-top:0;margin-bottom:0;"> --}}
                                @if($row->status > 0)
                                    <i class="fa fa-user" style="font-size: 150px;"></i>
                                @endif

                                @if (@$row->occupancy_reserve) {{-- ถ้ามี --}}
                                    @if (@$row->occupancy_reserve->booking_type == 1)
                                        <img src="/main_picture/reserve-day.png"
                                            style="position:absolute; top:18%;  left:50%; transform:translateX(-50%); width:100%; z-index:2;">
                                    @else
                                        <img src="/main_picture/reserve-month.png"
                                            style="position:absolute; top:18%;  left:50%; transform:translateX(-50%); width:100%; z-index:2;">
                                    @endif
                                @endif
                    </div>
                    @if ($row->notificate->isNotEmpty())
                        <div class="room-footer">
                            <i class="fa-solid fa-wrench"></i>
                        </div>
                    @endif

                </div>
            </div>

            @endforeach
            
            {{-- <div class="col-md-6 col-lg5">
                <div class="card bg-label-success card-check shadow-sm">
                    <div class="card-body text-center">
                        <h5 class="card-title" style="color: black"><b>A104</b></h5>
                            <p style="color: rgb(40, 40, 40);font-weight: 430;">นางสาว มาลินี ประเทศา</p>
                        <div class="text-success h5 text-center" style="margin-top: 0;margin-bottom: 0;">
                            ชำระเงินแล้ว
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg5">
                <div class="card bg-label-success card-check shadow-sm">
                    <div class="card-body text-center">
                        <h5 class="card-title" style="color: black"><b>A105</b></h5>
                            <p style="color: rgb(40, 40, 40);font-weight: 430;">นางสาว มาลินี ประเทศา</p>
                        <div class="text-success h5 text-center" style="margin-top: 0;margin-bottom: 0;">
                            ชำระเงินแล้ว
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg5">
                <div class="card bg-lightGray card-check shadow-sm h-100">
                    <div class="card-body text-center">
                        <h5 class="card-title" style="color: black"><b>A106</b></h5>
                            <p>ไม่มีผู้เช่า</p>
                        <div class="h5 text-center" style="margin-top: 0;margin-bottom: 0;">
                            ห้องว่าง
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg5">
                <div class="card bg-label-danger card-check shadow-sm h-100">
                    <div class="card-body text-center">
                        <h5 class="card-title" style="color: black"><b>A110</b></h5>
                            <p style="color: rgb(40, 40, 40);font-weight: 430;">นางสาว มาลินี ประเทศา</p>
                        <div class="text-danger h5 text-center" style="margin-top: 0;margin-bottom: 0;">
                            ค้างชำระ
                        </div>
                    </div>
                </div>
            </div> --}}
        </div>
    </div>
</div>
<div class="tab-pane fade" id="pills-profile" role="tabpanel"
aria-labelledby="pills-profile-tab" tabindex="0">
<table class="datatables-basic table dataTable no-footer dtr-column"
    id="DataTables_Table_0" aria-describedby="DataTables_Table_0_info">
    <thead class="border-top">
        <tr class=" table-info">
            <th class="control sorting_disabled dtr-hidden" rowspan="1"
                colspan="1" style="width: 0px; display: none;"
                aria-label=""></th>
            <th class="sorting_disabled dt-checkboxes-cell dt-checkboxes-select-all"
                rowspan="1" colspan="1" style="width: 18px;"
                data-col="1" aria-label="">
            #
            </th>
            <th class="text-center" tabindex="0" style="width: 150px;">
                ห้อง
            </th>
            <th class="text-center">
                ผู้เช่า</th>
            <th class="text-center">
                สถานะห้อง
            </th>
            <th class="text-center">
                สถานะสัญญา
            </th>
        </tr>
    </thead>
    <tbody>
        @foreach ($list_data as $key => $row2)
        @php
            $today = Carbon\Carbon::today();
            $endDate = Carbon\Carbon::parse($row2->contract_end_date); // สมมุติว่า field = contract_end_date
            $daysLeft = $today->diffInDays($endDate, false); // false = ให้ได้ค่าติดลบถ้าเลยแล้ว

            $onclick = '';
                if ($row2->status != 0){
                    // if($row2->status == 1 && $row2->rent_bill_status != 5){
                    //     $onclick = 'style="cursor: pointer" onclick="openReservation('.$row2->rent_bill_id.')"';
                    // // }else if($row2->status == 1 && $row2->receipt_status_id != 5){

                    // }else{
                        $onclick = 'style="cursor: pointer" data-bs-toggle="modal" data-bs-target="#insurance" onclick="view('.$row2->id.')"';
                    // }
                }
        @endphp
        <tr class="odd @if($row2->status > 1) @if($daysLeft <= 60 && $daysLeft >= 0) bg-danger-subtle  {{-- ห้องใกล้ครบกำหนด --}}@elseif($daysLeft < 0)bg-secondary-subtle {{-- ห้องที่หมดสัญญาแล้ว --}}@endif @endif" {{ $onclick }}>
            <td class="text-center">
                {{ $loop->iteration + (($list_data->currentPage() - 1) * $list_data->perPage()) }}
            </td>
            <td class="text-center" {!! $onclick !!} >
                {{ $row2->room_name }}
            </td>
            <td class="text-center"  {!! $onclick !!} >
                @if ($row2->status_name != "ห้องว่าง")
                    <span class="text-truncate">{{ @$row2->room_for_rent_main->renter->fullName() ?? '' }}</span>
                @endif
            </td>
            <td class="text-center"  {!! $onclick !!}>
                @if($row2->status == 1 && $row2->rent_bill_status != 5)
                    <span class="badge bg-info" style="font-size: unset;" text-capitalized="">ห้องจอง<span class="text-danger">(ค้างชำระ)</span></span>
                {{-- @elseif($row2->status == 1 && $row2->receipt_status_id != 5)
                    <span class="badge bg-info" style="font-size: unset;" text-capitalized="">ห้องจอง<span class="text-warning">(รอคอนเฟิร์มบิล)</span></span></td> --}}
                @else
                    <span class="badge bg-{{ $status_room[$row2->status_name] }}" style="font-size: unset;" text-capitalized="">{{ $row2->status_name }}</span>
                @endif
            </td>
            <td class="text-center text-danger"  {!! $onclick !!}>
                 @if($row2->status > 1) @if($daysLeft <= 60 && $daysLeft >= 0) ห้องใกล้หมดสัญญา @elseif($daysLeft < 0) ห้องที่หมดสัญญาแล้ว @endif @endif
            </td>
        </tr>
        @endforeach

    </tbody>
</table>
<!-- END: Data List -->
<!-- BEGIN: Pagination -->

</div>
@include('layout/pagination')

<script>
    $('#checkAll').change(function() {
        $('.check-list-td').prop('checked', this.checked);
    });
    $('.check-list-td').on('change', function() {
        // ตรวจสอบสถานะของ checkbox ทั้งหมดที่มี class="check-list-td"
        const totalCheckboxes = $('.check-list-td').length;
        const checkedCheckboxes = $('.check-list-td:checked').length;

        // ถ้าทุก checkbox ถูกเลือก ให้เลือก checkAll
        $('#checkAll').prop('checked', checkedCheckboxes === totalCheckboxes);

        // ถ้าไม่มี checkbox ที่ถูกเลือกเลย จะทำให้ checkAll ถูกยกเลิก
        if (checkedCheckboxes === 0) {
            $('#checkAll').prop('checked', false);
        }
    });
</script>
