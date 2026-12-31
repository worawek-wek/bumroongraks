<!doctype html>

<html lang="en" class="light-style layout-navbar-fixed layout-menu-fixed layout-compact" dir="ltr"
    data-theme="theme-default" data-assets-path="assets/" data-template="horizontal-menu-template">

<head>
    @include('layout/inc_header')
    <title>Dashboard - CRM | Vuexy - Bootstrap Admin Template</title>
</head>

<div id="loadingOverlay" style="display: none;">
  <div class="spinner"></div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
<link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css" rel="stylesheet" />
<script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
<link href="https://cdn.jsdelivr.net/npm/tom-select/dist/css/tom-select.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/tom-select/dist/js/tom-select.complete.min.js"></script>
<link rel="stylesheet" href="assets/vendor/libs/bootstrap-datepicker/bootstrap-datepicker.css" />

<style>
  /* พื้นหลังทึบ */
  #loadingOverlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(255,255,255,0.8);
    z-index: 9999;
    display: flex;
    justify-content: center;
    align-items: center;
  }

  /* สปินเนอร์หมุน */
  .spinner {
    border: 8px solid #f3f3f3;
    border-top: 8px solid #28c76f;
    border-radius: 50%;
    width: 60px;
    height: 60px;
    animation: spin 1s linear infinite;
  }

  @keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
  }
</style>
<style>
    .bootstrap-tagsinput {
      width: 100%;
    }
    .bootstrap-tagsinput .tag.invalid {
      background-color: #dc3545 !important;
      color: white;
    }

    .bootstrap-tagsinput .tag {
        color: white !important; 
        background-color: #007bff !important; 
        padding: 5px;
        border-radius: 4px;
        margin-right: 2px;
    }

    .bootstrap-tagsinput .tag.invalid {
        background-color: #dc3545 !important; /* สีแดง */
        color: white !important;
    }
    select#selectAllRooms + .ts-wrapper .ts-control .item {
        background-color: #0d6efd !important; /* ฟ้าแบบ Bootstrap Primary */
        color: #fff !important;               /* ตัวหนังสือขาว */
        border-radius: 12px;                  /* มุมโค้ง */
        padding: 4px 10px;
        margin: 2px;
        font-weight: 500;
    }
    select#selectAllRooms + .ts-wrapper .ts-control .item:hover {
        background-color: #0e5ed7 !important; /* เขียวเข้มขึ้น */
    }
  </style>
  
<style>
    .table-detail {
        border-collapse: collapse; /* รวมเส้นขอบของตาราง */
        border-radius: 5px;
        overflow: hidden;
    }
    .table-detail th, .table-detail td {
        border: 1px solid #d9d9d9 !important; /* กำหนดเส้นขอบของ th และ td */
    }
    .table-detail th {
        vertical-align: middle;
        font-weight: 500;
        font-size: 14px;
        color: black !important;
    }
    .new_box .col-md-6 {
        padding: 5px 12px;
    }
    .table th {
        font-size: 15px;
        font-weight: bold;
        border: 1px solid #dbdade
    }
    .border-dbdade th {
        border: 1px solid #dbdade
    }
    .border-dbdade td {
        border: 1px solid #dbdade
    }
    .modalHeadDecor .modal-header {
        padding: 0;
    }

    .modalHeadDecor .modal-title {
        padding: 1.25rem 0.5rem 1.25rem 1.25rem;
        color: white;
        background-color: #54BAB9;
        position: relative;
    }

    .modalHeadDecor .modal-title::after {
        position: absolute;
        top: 0;
        right: -64px;
        content: '';
        width: 0;
        height: 0;
        border-top: 67px solid #54BAB9;
        border-right: 65px solid transparent;
    }

    #pills-tablayout button {
        background: transparent;
    }

    #pills-tablayout button.active {
        color: #54BAB9 !important;
    }

    .select-floor {
        width: 100px;
    }

    .box {
        display: none;
    }

    @media screen and (min-width:1024px) {
        .col-lg5 {
            width: calc(100%/5);
        }
    }


    @media screen and (max-width:767px) {
        .select-floor {
            width: 100%;
        }
    }

    /* ธีมสีตามหัวข้อ - เข้าพักรายเดือน (เขียว) */
    .theme-month .text-main { color: #16a34a !important; }
    .theme-month .btn-main { background-color: #16a34a !important; border-color: #16a34a !important; color:#fff !important; }
    .theme-month .btn-main:hover { background-color: #15803d !important; border-color: #15803d !important; }
    .theme-month h5.border-bottom { background-color: #f0fdf4 !important; border-bottom: 2px solid #16a34a !important; }
    /* ปุ่มสลับโหมด - สีตามปลายทาง (รายวัน=ฟ้า, รายเดือน=เขียว) */
    .btn-to-day { background-color:#ea580c !important; border-color:#ea580c !important; color:#fff !important; }
    .btn-to-day:hover { background-color:#c2410c !important; border-color:#c2410c !important; color:#fff !important; }
    .btn-to-month { background-color:#6d28d9 !important; border-color:#6d28d9 !important; color:#fff !important; }
    .btn-to-month:hover { background-color:#5b21b6 !important; border-color:#5b21b6 !important; color:#fff !important; }
    /* ปุ่มปิด/รอง - โทนธีมแบบอ่อน */
    .btn-soft-theme { background-color:#f0fdf4 !important; color:#16a34a !important; border:1px solid #16a34a !important; }
    .btn-soft-theme:hover { background-color:#16a34a !important; color:#fff !important; }
</style>
<body>
    <!-- Layout wrapper -->
    <div class="layout-wrapper layout-navbar-full layout-horizontal layout-without-menu">
        <div class="layout-container">
            <!-- Menu -->
            <!-- / Menu -->

            <!-- Layout container -->
            <div class="layout-page">
                <!-- Navbar -->

                @include('layout/inc_topmenu')

                <!-- / Navbar -->

                <!-- Content wrapper -->
                <div class="content-wrapper">
                    @include('layout/inc_sidemenu') {{-- เมนูด้านบน (horizontal) --}}
                    <!-- Content -->

                    <div class="container-xxl flex-grow-1 container-p-y">
                        <div class="row ">
                            <div class="col-sm-12">
                                <div class="card mb-3 theme-month">
                                    <div class="card-header p-0 border-0" style="overflow:hidden;">
                                        <div class="col-sm-12 p-0">
                                            <div class="d-inline-block text-white fw-bold py-3 ps-4" style="background: linear-gradient(135deg, #4ade80 0%, #16a34a 100%); padding-right:54px; clip-path: polygon(0 0, 100% 0, calc(100% - 30px) 100%, 0 100%); font-size:1.2rem;">
                                                <i class="tf-icons ti ti-login me-2"></i>ทำสัญญาเข้าพักรายเดือน @include('room.partials.room-name-banner')
                                            </div>
                                        </div>
                                    </div>
                                    <div class="card-body pt-3">
                                        @if(@$room->id)
                                            <div class="d-flex gap-2 flex-wrap justify-content-end align-items-center px-2 pb-3">
                                                <button type="button" class="btn btn-label-warning" onclick="saveReserveBasic(); window.location.href='/room/reserve/{{ $room->id }}'">
                                                    <i class="fas fa-sync-alt me-2"></i>เปลี่ยนเป็นจอง รายเดือน
                                                </button>
                                            </div>
                                        @endif
                                        {{-- insert_renter --}}
                                    <form id="insert_walk_in">
                                    <div class="tab-content p-0" id="pills-tabContent">
                                        @csrf
                                            {{-- อันนี้แหละ หน้า สัญญาเช่า -> Form ทำสัญญา --}}
                                            {{-- อันนี้แหละ หน้า สัญญาเช่า -> Form ทำสัญญา --}}
                                            {{-- อันนี้แหละ หน้า สัญญาเช่า -> Form ทำสัญญา --}}
                                            
                                        <div class="m-2" style="border: 1px solid #dbdbdb;border-radius: 5px;">
                                            <h5 class="border-bottom p-2" style="background-color: rgb(255, 248, 237);;">
                                                <i class="tf-icons ti ti-user text-main" style="font-size: 25px;vertical-align: baseline;"></i>
                                                ข้อมูลส่วนตัว
                                            </h5>
                                            <script src="assets/vendor/libs/bootstrap-datepicker/bootstrap-datepicker.js"></script>
                                            @php
                                                // ยอดค่าบริการ/ส่วนลด "ของห้องนี้" (ตั้งรายห้องได้) — ไม่ได้ตั้ง → ใช้ราคากลาง
                                                $room_service_price  = \App\Models\RoomHasService::where('ref_room_id', optional($room)->id)->pluck('price', 'ref_service_id');
                                                $room_discount_price = \App\Models\RoomHasDiscount::where('ref_room_id', optional($room)->id)->pluck('price', 'ref_discount_id');
                                            @endphp
                                            @if (@$check_in)
                                            <input type="hidden" name="room_id" value="{{ $room->id }}">
                                            <div class="row g-3 p-4 pt-1">
                                                @include('room.partials.renter-lookup') {{-- ดึงข้อมูลจากผู้เช่าเก่า (ค้นจากเลขบัตร) --}}
                                                <div class="col-sm-2">
                                                    <label for="exampleFormControlSelect1" class="form-label">คำนำหน้า</label>
                                                    <select name="prefix" class="form-select" id="exampleFormControlSelect1"
                                                        aria-label="Default select example">
                                                        <option value="" @selected(blank(@$room->room_for_rent_reserve->prefix))>ไม่ระบุ</option>
                                                        <option @if (@$room->room_for_rent_reserve->prefix == 'บริษัท') selected @endif  value="บริษัท">บริษัท</option>
                                                        <option @if (@$room->room_for_rent_reserve->prefix == 'นาย') selected @endif  value="นาย">นาย</option>
                                                        <option @if (@$room->room_for_rent_reserve->prefix == 'นางสาว') selected @endif  value="นางสาว">นางสาว</option>
                                                        <option @if (@$room->room_for_rent_reserve->prefix == 'นาง') selected @endif  value="นาง">นาง</option>
                                                    </select>
                                                </div>
                                                <div class="col-sm-3">
                                                    <label for="exampleFormControlInput1" class="form-label">ชื่อจริง</label><span class="text-danger">*</span></label>
                                                    <input type="text" name="name" class="form-control" id="exampleFormControlInput1" placeholder="ชื่อจริง" value="" required/>
                                                </div>
                                                <div class="col-sm-3">
                                                    <label for="exampleFormControlInput2" class="form-label">นามสกุล</label><span class="text-danger">*</span>
                                                    <input type="text" name="surname" class="form-control" id="exampleFormControlInput2" placeholder="นามสกุล" value="" required/>
                                                </div>
                                                <div class="w-100 m-0 p-0"></div> {{-- ขึ้นบรรทัดใหม่: เบอร์โทรไม่ขึ้นมาต่อท้ายแถวชื่อ --}}
                                            @else
                                                <div class="col-sm-5">
                                                    <label for="exampleFormControlInput1" class="form-label">ชื่อผู้เข้าพัก</label>
                                                    <input type="text" name="name" class="form-control" id="exampleFormControlInput1" placeholder="ชื่อผู้เข้าพัก" value="{{ @$contract->full_name }}" />
                                                </div>
                                            @endif
                                            
                                            <div class="col-sm-3">
                                                <label for="exampleFormControlInput3" class="form-label">เบอร์โทรผู้เข้าพัก</label>
                                                <input type="text" name="phone" class="form-control" id="exampleFormControlInput3" placeholder="เบอร์โทรศัพท์ (ไม่บังคับ)" maxlength="30" inputmode="tel" value="{{ @$contract->phone }}" />
                                            </div>
                                            <div class="col-sm-4">
                                                <label for="exampleFormControlInput4" class="form-label">หมายเลขบัตรประชาชน/Passport ผู้เข้าพัก<span class="text-danger">*</span></label>
                                                <input type="text" name="id_card_number" class="form-control" id="exampleFormControlInput4" placeholder="เลขบัตรประชาชน 13 หลัก หรือเลข Passport" oninput="this.value=this.value.slice(0,13);" value="{{ @$contract->id_card_number }}" required/>
                                            </div>
                                            <div class="col-sm-5">
                                                <label for="id_card_image" class="form-label">รูปบัตรประชาชน/หลักฐานผู้จอง</label>
                                                <input type="file" name="id_card_image" class="form-control" id="id_card_image" accept="image/*"
                                                    onchange="var p=document.getElementById('id_card_image_preview'); if(this.files&&this.files[0]){var r=new FileReader();r.onload=function(e){p.src=e.target.result;p.style.display='block';};r.readAsDataURL(this.files[0]);}else{p.style.display='none';}">
                                                <img id="id_card_image_preview" src="#" alt="" style="display:none;max-height:120px;margin-top:8px;border:1px solid #dbdbdb;border-radius:5px;">
                                            </div>
                                            <div class="col-sm-6">
                                                @include('room.partials.birthdate-field', [
                                                    'birthdate' => @$t_birthdate,
                                                    'uid' => 'walk_in_month',
                                                ])
                                            </div>
                                            {{-- ที่อยู่ตามทะเบียนบ้าน (เก็บข้อมูลเหมือนหน้าจอง) --}}
                                            <div class="col-sm-12">
                                                <label for="exampleFormControlInput2" class="form-label">ที่อยู่ผู้เข้าพัก</label>
                                                <input type="text" name="address" class="form-control" id="exampleFormControlInput2" placeholder="เลขที่ ซอย ถนน อาคาร ห้องเลขที่ หรือหมู่บ้าน" value="{{ @$contract->address }}" />
                                            </div>
                                            <div class="col-sm-3">
                                                <label class="form-label">เลือกจังหวัด</label>
                                                <select name="ref_province_id" id="select2Basic" class="">
                                                    <option selected disabled hidden value="">เลือกจังหวัด</option>
                                                    @foreach ($province as $pro)
                                                        <option value="{{ $pro->id }}">{{ $pro->name_in_thai }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-sm-3">
                                                <label class="form-label">เลือกอำเภอ</label>
                                                <select name="ref_district_id" id="select2District99" class="">
                                                    <option selected disabled hidden value="">เลือกอำเภอ</option>
                                                </select>
                                            </div>
                                            <div class="col-sm-3">
                                                <label class="form-label">เลือกตำบล</label>
                                                <select name="ref_subdistrict_id" id="select2Subdistrict" class="">
                                                    <option selected disabled hidden value="">เลือกตำบล</option>
                                                </select>
                                            </div>
                                            <div class="col-sm-3">
                                                <label for="zipcode" class="form-label">รหัสไปรษณีย์</label>
                                                <input type="number" name="zipcode" class="form-control" id="zipcode" placeholder="รหัสไปรษณีย์"/>
                                            </div>
                                            {{-- แถวสัญญา: วันที่ทำสัญญา 3 / ระยะเวลา 2 / วันที่สิ้นสุด 3 (แถวบนเต็ม 12 แล้ว จึงขึ้นบรรทัดใหม่เอง) --}}
                                            <div class="col-sm-3">
                                                <label for="contract_date" class="form-label">วันที่ทำสัญญา</label>
                                                <input type="text" name="contract_date" class="form-control" placeholder="วัน/เดือน/ปี" id="contract_date" required autocomplete="off" value="{{ @$contract->contract_date != null ? date('d/m/Y', strtotime($contract->contract_date)) : date('d/m/Y'); }}"/>
                                            </div>
                                            <div class="col-sm-2">
                                                <label class="form-label">ระยะเวลาสัญญา(เดือน)</label>
                                                <input type="number" name="period" class="form-control" placeholder="จำนวนเดือน เช่น 12" value="{{ @$contract->period }}" required id="period"/>
                                            </div>
                                            <div class="col-sm-3">
                                                <label for="contract_end_date" class="form-label">วันที่สิ้นสุดสัญญา </label>
                                                <input type="text" name="contract_end_date" class="form-control" placeholder="วัน/เดือน/ปี" id="contract_end_date" required autocomplete="off" value=""/>
                                            </div>
                                            <div></div>
                                            @if (@$room->status != 2)
                                            {{-- ===== ค่าบริการ / ส่วนลด (เก็บแยกที่ RoomHasService / RoomHasDiscount) ===== --}}
                                            <div class="col-12">
                                                <table class="table table-detail border-dbdade mb-4" id="discount-table">
                                                    <tbody>
                                                        <tr>
                                                            <td class="align-top">
                                                                <div class="row">
                                                                    <div class="col-sm-12">
                                                                        <label class="form-label" style="margin-bottom: 12px;">ค่าบริการ</label>
                                                                    </div>
                                                                    @foreach ($service as $ser)
                                                                        <div class="col-sm-12">
                                                                            <input
                                                                                name="ref_service_id[]"
                                                                                type="checkbox"
                                                                                class="form-check-input mb-3"
                                                                                id="service_checkbox_{{ $ser->id }}"
                                                                                value="{{ $ser->id }}"
                                                                                @if (in_array($ser->id, $room_has_service)) checked @endif
                                                                            >
                                                                            <label class="custom-option-header" for="service_checkbox_{{ $ser->id }}">
                                                                                <span class="h6 mb-0">&nbsp;{{ $ser->name }}</span>
                                                                            </label>
                                                                        </div>
                                                                    @endforeach
                                                                </div>
                                                            </td>
                                                            <td class="text-end">
                                                                <label class="form-label"> &nbsp; </label>
                                                                @foreach ($service as $ser2)
                                                                    <input
                                                                        name="service_price[{{$ser2->id}}]"
                                                                        type="number"
                                                                        class="form-control text-end"
                                                                        id="service_price_{{ $ser2->id }}"
                                                                        value="{{ (float) ($room_service_price[$ser2->id] ?? $ser2->price) }}"
                                                                    >
                                                                @endforeach
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <td class="align-top">
                                                                <div class="row">
                                                                    <div class="col-sm-12">
                                                                        <label class="form-label" style="margin-bottom: 12px;">ส่วนลด</label>
                                                                    </div>
                                                                    @foreach ($discount as $dis)
                                                                        <div class="col-sm-12">
                                                                            <input
                                                                                name="ref_discount_id[]"
                                                                                type="checkbox"
                                                                                class="form-check-input mb-3"
                                                                                id="discount_checkbox_{{ $dis->id }}"
                                                                                value="{{ $dis->id }}"
                                                                                @if (in_array($dis->id, $room_has_discount)) checked @endif
                                                                            >
                                                                            <label class="custom-option-header" for="discount_checkbox_{{ $dis->id }}">
                                                                                <span class="h6 mb-0">&nbsp;{{ $dis->name }}</span>
                                                                            </label>
                                                                        </div>
                                                                    @endforeach
                                                                </div>
                                                            </td>
                                                            <td class="text-end">
                                                                <label class="form-label"> &nbsp; </label>
                                                                @foreach ($discount as $dis2)
                                                                    <input
                                                                        name="discount_price[{{$dis2->id}}]"
                                                                        type="number"
                                                                        class="form-control text-end"
                                                                        id="discount_price_{{ $dis2->id }}"
                                                                        value="{{ (float) ($room_discount_price[$dis2->id] ?? $dis2->price) }}"
                                                                    >
                                                                @endforeach
                                                            </td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </div>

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

                                            {{-- <div class="col-sm-6">
                                                <label for="deduction_booking_amount" class="form-label">ยอดยกจากค่าจองห้อง(บาท)</label>
                                                <input type="text" name="contract[1][deduction_booking_amount]" class="form-control" id="deduction_booking_amount" placeholder="" value="{{ @$contract->deposit }}" />
                                            </div>
                                            <div class="col-sm-6">
                                                <label for="deduction_booking_date" class="form-label">หักค่าจองห้องเมื่อวันที่</label>
                                                <input type="text" name="contract[1][deduction_booking_date]" class="form-control" id="deduction_booking_date" placeholder="" autocomplete="off" value="{{ @$contract->payment_received_date != null ? date('d/m/Y', strtotime($contract->payment_received_date)) : ''; }}"/>
                                            </div>
                                            <div class="col-sm-6">
                                                <label for="receipt_no" class="form-label">อ้างอิงจากใบเสร็จค่าจองเลขที่</label>
                                                <input type="text" name="contract[1][receipt_no]" class="form-control" id="receipt_no" placeholder="" value="{{ @$receipt->receipt_number }}"/>
                                            </div> --}}
                                            @endif

                                            <div></div>
                                            <div class="col-sm-6">
                                                <label for="water_meter_start_living" class="form-label">เลขมิเตอร์น้ำประปา(เข้าพัก)*</label>
                                                <input type="number" step="1" min="0" name="contract[1][water_meter_start_living]" class="form-control" id="water_meter_start_living" placeholder="" value="{{ (int) (@$contract->water_meter_start_living ?? $meter->water_unit) }}" oninput="this.value=this.value.replace(/[^0-9]/g,'')"/>
                                            </div>
                                            <div class="col-sm-6">
                                                <label for="electricity_meter_start_living" class="form-label">เลขมิเตอร์ค่าไฟ(เข้าพัก)*</label>
                                                <input type="number" step="1" min="0" name="contract[1][electricity_meter_start_living]" class="form-control" placeholder="" required value="{{ (int) (@$contract->electricity_meter_start_living ?? $meter->electricity_unit) }}" oninput="this.value=this.value.replace(/[^0-9]/g,'')"/>
                                            </div>
                                            <div class="col-sm-12">
                                                <label for="" class="form-label">หมายเหตุ</label>
                                                <textarea name="remark" class="form-control"></textarea>
                                            </div>
                                            
                                            <!-- JavaScript คำนวณรวม -->
                                            <script>
                                                // คำนวณวันที่เริ่มต้นเมื่อเอกสารโหลดเสร็จ
                                                // setTimeout(() => {
                                                    
                                                // }, 1000);
                                                // updateContractDateTo();

                                            function updateContractDateTo() {
                                                const contractDate = $('#contract_date').val();
                                                const periodMonths = parseInt($('#period').val(), 10);
                                                const contractDateToField = $('#contract_end_date');

                                                if (contractDate && periodMonths && !isNaN(periodMonths)) {
                                                    const dateParts = contractDate.split('/');
                                                    const contractDateObject = new Date(dateParts[2], dateParts[1] - 1, dateParts[0]);
                                                    var __day = contractDateObject.getDate(); // บวกเดือนแบบไม่ล้น: 31/01 + 1 เดือน = 28/02 (ไม่ใช่ 03/03)
                                                    contractDateObject.setMonth(contractDateObject.getMonth() + periodMonths);
                                                    if (contractDateObject.getDate() !== __day) contractDateObject.setDate(0);
                                                    const endDate = contractDateObject.toLocaleDateString('en-GB');
                                                    contractDateToField.val(endDate);
                                                    // sync ปฏิทินให้เปิดมาที่วันที่คำนวณ (val() อย่างเดียวปฏิทินยังจำวันนี้)
                                                    // update แบบไม่ส่ง argument ไม่ยิง change → ไม่วนกลับมาคำนวณซ้ำ
                                                    if (contractDateToField.data('datepicker')) {
                                                        contractDateToField.datepicker('update');
                                                    }
                                                }
                                            }

                                            function initContractFormScript() {
                                                // เลือกวันจากปฏิทินยิง change/changeDate ไม่ใช่ input → ต้องดักทั้งหมด ไม่งั้นแก้วันที่ทำสัญญาแล้ววันสิ้นสุดไม่ตาม
                                                $('#contract_date').on('input change changeDate', updateContractDateTo);
                                                $('#period').on('input change', updateContractDateTo);
                                                updateContractDateTo(); // คำนวณครั้งแรก
                                            }

                                            // เรียกตอนโหลดเสร็จ
                                            $(document).ready(function(){
                                                initContractFormScript();
                                            });

                                            </script>
                                            
                                            <script>
                                                // $('#deduction_booking_date').datepicker({
                                                //     format: 'dd/mm/yyyy', // กำหนดรูปแบบวันที่
                                                //     autoclose: true,      // ปิด datepicker เมื่อเลือกวันที่
                                                //     todayHighlight: true  // ไฮไลต์วันที่ปัจจุบัน
                                                // });
                                            </script>
                                            {{-- <script>
                                                $('#edit_asset').on('submit', function(event) {

                                                        event.preventDefault(); // ป้องกันการส่งฟอร์มปกติ
                                                        if(!this.checkValidity()) {
                                                            // ถ้าฟอร์มไม่ถูกต้อง
                                                            this.reportValidity();
                                                            return console.log('ฟอร์มไม่ถูกต้อง');
                                                        }
                                                        // return alert(123);
                                                        Swal.fire({
                                                            title: 'ยืนยันการดำเนินการ?',
                                                            text: 'คุณต้องการ แก้ไข ทรัพย์สิน หรือไม่?',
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
                                                                    url: '{{$page_url}}/asset/{{$room->id}}', // เปลี่ยน URL เป็นจุดหมายที่ต้องการ
                                                                    type: 'POST',
                                                                    data: $(this).serialize(),
                                                                    success: function(response) {
                                                                        if(response == true){
                                                                            Swal.fire('แก้ไข ทรัพย์สิน เรียบร้อยแล้ว', '', 'success');
                                                                            loadData(page);
                                                                            view('{{$room->id}}');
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
                                                    
                                            </script> --}}

                                            {{-- ===== ชำระเงิน + เช็คอิน (walk-in ทำในฟอร์มเดียว ชำระเต็มจำนวน) ===== --}}
                                            <div class="m-2 mt-4" style="border: 1px solid #dbdbdb;border-radius: 5px;">
                                                <h5 class="border-bottom p-2" style="background-color: rgb(255, 248, 237);">
                                                    <i class="tf-icons ti ti-device-ipad-dollar text-main" style="font-size: 25px;vertical-align: baseline;"></i>
                                                    ชำระเงินและเช็คอิน
                                                </h5>
                                                <div class="row g-3 p-4 pt-1">
                                                    <h4 class="text-center text-danger">ยอดค้างชำระเงินทั้งหมด&nbsp; <span id="grand-total-price">0</span> &nbsp;บาท</h4>

                                                    {{-- เงินประกันห้อง --}}
                                                    <div class="col-12">
                                                        <label class="form-label fw-bold mb-1">เงินประกันห้อง</label>
                                                        <table class="table table-detail border-dbdade mb-2" id="deposit-table">
                                                            <thead><tr><th>รายการ</th><th width="30%" class="text-end">จำนวนเงิน (บาท)</th></tr></thead>
                                                            <tbody>
                                                                <tr>
                                                                    <td>เงินประกันห้อง<input type="hidden" name="contract[1][deposit][0][title]" value="เงินประกันห้อง" /></td>
                                                                    <td class="text-end">
                                                                        <input type="number" name="contract[1][deposit][0][security_deposit]" class="form-control text-end deposit-price" placeholder="เงินประกันห้อง (บาท)" required oninput="calculateDepositTotal()" />
                                                                    </td>
                                                                </tr>
                                                            </tbody>
                                                            <tfoot><tr><th>รวม</th><th class="text-end fw-bold" id="deposit-total-price">0</th></tr></tfoot>
                                                        </table>
                                                        <div class="text-end mb-3">
                                                            <button type="button" id="add_expenses" class="btn btn-sm btn-label-warning"><i class="ti ti-plus"></i> เพิ่มรายการ</button>
                                                        </div>
                                                    </div>

                                                    {{-- ค่าเช่าห้อง --}}
                                                    <div class="col-12">
                                                        <label class="form-label fw-bold mb-1">ค่าเช่าห้อง</label>
                                                        <table class="table table-detail border-dbdade mb-2" id="rent-bill-table">
                                                            <thead><tr><th>รายการ</th><th width="30%" class="text-end">จำนวนเงิน (บาท)</th></tr></thead>
                                                            <tbody>
                                                                {{-- ค่าเช่าแยกตามรายการในหน้าตั้งค่าค่าเช่าห้อง --}}
                                                                @foreach ($room->rent_breakdown as $rent_row)
                                                                    <tr>
                                                                        <td>{{ $loop->first ? 'ค่าเช่าห้อง (Room rate) '.$room->name.' เดือน '.date('m/Y') : $rent_row['name'] }}</td>
                                                                        <td class="text-end">
                                                                            {{ number_format($rent_row['price']) }}
                                                                            @if ($loop->first)
                                                                                <input type="hidden" id="room-rent" value="{{ $room->monthly_rent }}">
                                                                            @endif
                                                                        </td>
                                                                    </tr>
                                                                @endforeach
                                                            </tbody>
                                                            <tfoot><tr><th>รวม</th><th class="text-end fw-bold" id="rent-total-price">0</th></tr></tfoot>
                                                        </table>
                                                        <div class="text-end mb-3">
                                                            <button type="button" id="add_discount_other" class="btn btn-sm btn-label-danger"><i class="ti ti-plus"></i> เพิ่มส่วนลด</button>
                                                        </div>
                                                    </div>

                                                    <hr>
                                                    {{-- จ่ายเต็มจำนวน / แบ่งจ่าย — แบ่งจ่าย = เช็คอินเลย ส่วนที่เหลือชำระต่อที่แท็บสัญญาเช่า
                                                         รายการ/ยอดคำนวณจากตารางด้านบน (splitPay.setItems ใน calculateGrandTotal) --}}
                                                    <div class="col-12">
                                                        @include('partials.split-pay-box', ['sp_id' => 'walkin_month', 'sp_items' => [], 'sp_balance' => 0, 'sp_room' => $room->name ?? ''])
                                                        <div class="small text-muted ms-3 walkin-split-note" style="display:none;">
                                                            <i class="ti ti-info-circle me-1"></i>ยอดที่เหลือชำระต่อได้ที่แท็บ "สัญญาเช่า" ของห้อง
                                                        </div>
                                                    </div>
                                                    <b class="text-black">ช่องทางการชำระเงิน</b>
                                                    <div class="col-sm-12">
                                                        <input name="payment_channel" class="form-check-input me-1 walkin_payment_channel" type="radio" id="payByCash" value="1" checked>
                                                        <label class="form-check-label" for="payByCash"> เงินสด </label>
                                                    </div>
                                                    <div class="col-sm-6" id="walkin_pay_cash">
                                                        <label for="payment_date">วันที่ชำระเงิน</label>
                                                        <input type="text" name="payment_date" class="form-control" id="payment_date" autocomplete="off" value="{{ date('d/m/Y') }}"/>
                                                    </div>
                                                    <div class="col-sm-12">
                                                        <input name="payment_channel" class="form-check-input me-1 walkin_payment_channel" type="radio" id="payByTransfer" value="2">
                                                        <label class="form-check-label" for="payByTransfer"> โอนเงิน </label>
                                                    </div>
                                                    <div id="walkin_pay_transfer" style="display:none;">
                                                        <div class="col-sm-6 mb-2">
                                                            <label>เลือกบัญชีธนาคาร</label>
                                                            <select class="form-select mb-2" name="ref_bank_id" id="ref_bank_id">
                                                                @foreach (@$bank ?? [] as $r_bank)
                                                                    <option value="{{ $r_bank->id }}">{{ $r_bank->bank.' '.$r_bank->bank_account_name }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                        <div class="col-sm-6 mb-2">
                                                            <label for="payment_date2">วันที่โอนเงิน</label>
                                                            <input type="text" name="payment_date2" class="form-control" id="payment_date2" autocomplete="off" value="{{ date('d/m/Y') }}"/>
                                                        </div>
                                                        <div class="col-sm-10 mt-3" id="walkinSlipBox">
                                                            <label for="evidence_of_money_transfer">แนบหลักฐานการโอน / สลิปบัตรเครดิต<span class="text-danger"> *</span></label>
                                                            <input type="file" class="form-control mb-2" id="evidence_of_money_transfer" name="evidence_of_money_transfer" accept="image/*">
                                                        </div>
                                                    </div>
                                                    <div class="col-sm-12">
                                                        <input name="payment_channel" class="form-check-input me-1 walkin_payment_channel" type="radio" id="payByCredit" value="3">
                                                        <label class="form-check-label" for="payByCredit"> บัตรเครดิต </label>
                                                    </div>
                                                    {{-- เลือกบัตรเครดิต → ช่องแนบสลิปถูกย้ายมาไว้ตรงนี้ --}}
                                                    <div id="walkinSlipCredit" style="display:none;"></div>
                                                    <div class="col-sm-12">
                                                        <input name="payment_channel" class="form-check-input me-1 walkin_payment_channel" type="radio" id="payByAgoda" value="4">
                                                        <label class="form-check-label" for="payByAgoda"> Agoda </label>
                                                    </div>
                                                    <div class="col-sm-12">
                                                        <input name="payment_channel" class="form-check-input me-1 walkin_payment_channel" type="radio" id="payByExpedia" value="5">
                                                        <label class="form-check-label" for="payByExpedia"> Expedia </label>
                                                    </div>
                                                    <div class="col-sm-12">
                                                        <input name="payment_channel" class="form-check-input me-1 walkin_payment_channel" type="radio" id="payByAirbnb" value="6">
                                                        <label class="form-check-label" for="payByAirbnb"> Airbnb </label>
                                                    </div>
                                                    {{-- หมายเหตุการชำระเงิน → receipts.remark (แยกจากหมายเหตุสัญญาด้านบน) --}}
                                                    <div class="col-sm-12">
                                                        <label class="form-label">หมายเหตุการชำระเงิน</label>
                                                        <textarea name="payment_remark" class="form-control" rows="2" placeholder="หมายเหตุ"></textarea>
                                                    </div>
                                                </div>
                                            </div>
                                            <script>
                                                let depositIndex = 1;
                                                let discount_otherIndex = 1;
                                                let rentTotalVal = 0;
                                                let depositTotalVal = 0;

                                                function calculateGrandTotal() {
                                                    document.getElementById('grand-total-price').textContent = (rentTotalVal + depositTotalVal).toLocaleString();
                                                    syncWalkinSplitItems();
                                                }
                                                // รายการในใบแจ้งหนี้ (ค่าเช่า + เงินประกัน) สำหรับ popup แบ่งจ่าย — bill = บิลที่จะตัดยอด
                                                function syncWalkinSplitItems() {
                                                    if (!window.splitPay) return setTimeout(syncWalkinSplitItems, 100);
                                                    var items = [{ title: 'ค่าเช่าห้อง (Room rate) {{ $room->name ?? '' }} เดือน {{ date('m/Y') }}', price: rentTotalVal, discount: 0, bill: 'rent' }];
                                                    document.querySelectorAll('#deposit-table tbody tr').forEach(function (tr) {
                                                        var t = tr.querySelector('input[name$="[title]"]'), pr = tr.querySelector('.deposit-price');
                                                        var price = pr ? (parseFloat((pr.value || '').toString().replace(/,/g, '')) || 0) : 0;
                                                        if (price > 0) items.push({ title: (t && t.value) || 'เงินประกันห้อง', price: price, discount: 0, bill: 'deposit' });
                                                    });
                                                    window.splitPay.setItems(document.getElementById('insert_walk_in'), items, rentTotalVal + depositTotalVal);
                                                }
                                                document.addEventListener('sp:change', function (e) {
                                                    if (!e.target.closest || !e.target.closest('#insert_walk_in')) return;
                                                    $('.walkin-split-note').toggle(!!e.detail.split);
                                                });
                                                function calculateRentTotal() {
                                                    const roomRent = parseFloat(document.getElementById('room-rent').value) || 0;
                                                    let total = roomRent;
                                                    // ค่าบริการที่ติ๊กไว้ (บวก) / ส่วนลดที่ติ๊กไว้ (ลบ) — เข้าบิลแรกเข้าด้วย
                                                    document.querySelectorAll('input[name="ref_service_id[]"]:checked').forEach(function (cb) {
                                                        const el = document.getElementById('service_price_' + cb.value);
                                                        total += el ? (parseFloat((el.value || '').toString().replace(/,/g, '')) || 0) : 0;
                                                    });
                                                    document.querySelectorAll('input[name="ref_discount_id[]"]:checked').forEach(function (cb) {
                                                        const el = document.getElementById('discount_price_' + cb.value);
                                                        total -= el ? (parseFloat((el.value || '').toString().replace(/,/g, '')) || 0) : 0;
                                                    });
                                                    document.querySelectorAll('.rent-discount-price').forEach(function (el) {
                                                        total -= parseFloat((el.value || '').toString().replace(/,/g, '')) || 0;
                                                    });
                                                    rentTotalVal = total;
                                                    document.getElementById('rent-total-price').textContent = total.toLocaleString();
                                                    calculateGrandTotal();
                                                }
                                                function calculateDepositTotal() {
                                                    let total = 0;
                                                    document.querySelectorAll('.deposit-price').forEach(function (el) {
                                                        total += parseFloat((el.value || '').toString().replace(/,/g, '')) || 0;
                                                    });
                                                    depositTotalVal = total;
                                                    document.getElementById('deposit-total-price').textContent = total.toLocaleString();
                                                    calculateGrandTotal();
                                                }

                                                $(document).ready(function () {
                                                    $(document).on('change input', 'input[name="ref_service_id[]"], input[name="ref_discount_id[]"], [id^="service_price_"], [id^="discount_price_"]', calculateRentTotal);
                                                    calculateRentTotal();
                                                    calculateDepositTotal();

                                                    // เพิ่มส่วนลด (แถวในตารางค่าเช่าห้อง)
                                                    $('#add_discount_other').on('click', function () {
                                                        const row = `
                                                            <tr class="discount_other-item" style="background-color: rgb(252 228 228);">
                                                                <td>
                                                                    <input type="text" name="contract[1][discount_other][${discount_otherIndex}][title]" class="form-control" placeholder="หัวข้อส่วนลด" required />
                                                                </td>
                                                                <td class="text-end">
                                                                    <div style="display:flex; align-items:center; gap:8px;">
                                                                        <input type="number" name="contract[1][discount_other][${discount_otherIndex}][security_discount_other]" class="form-control text-end rent-discount-price" placeholder="จำนวนเงิน" required oninput="calculateRentTotal()" />
                                                                        <button type="button" class="btn btn-label-danger btn-sm remove-discount_other">ลบ</button>
                                                                    </div>
                                                                </td>
                                                            </tr>`;
                                                        $('#rent-bill-table tbody').append(row);
                                                        discount_otherIndex++;
                                                    });
                                                    $('#rent-bill-table').on('click', '.remove-discount_other', function () {
                                                        $(this).closest('tr').remove();
                                                        calculateRentTotal();
                                                    });

                                                    // เพิ่มรายการเงินประกัน (แถวในตารางเงินประกัน)
                                                    $('#add_expenses').on('click', function () {
                                                        const row = `
                                                            <tr class="deposit-item">
                                                                <td>
                                                                    <input type="text" name="contract[1][deposit][${depositIndex}][title]" class="form-control" placeholder="เช่น เงินประกันคีย์การ์ด" required />
                                                                </td>
                                                                <td class="text-end">
                                                                    <div style="display:flex; align-items:center; gap:8px;">
                                                                        <input type="number" name="contract[1][deposit][${depositIndex}][security_deposit]" class="form-control text-end deposit-price" placeholder="จำนวนเงิน" required oninput="calculateDepositTotal()" />
                                                                        <button type="button" class="btn btn-label-danger btn-sm remove-expense">ลบ</button>
                                                                    </div>
                                                                </td>
                                                            </tr>`;
                                                        $('#deposit-table tbody').append(row);
                                                        depositIndex++;
                                                    });
                                                    $('#deposit-table').on('click', '.remove-expense', function () {
                                                        $(this).closest('tr').remove();
                                                        calculateDepositTotal();
                                                    });

                                                    $('#payment_date, #payment_date2').datepicker({ format: 'dd/mm/yyyy', todayBtn: "linked", clearBtn: true, autoclose: true });
                                                    $('.walkin_payment_channel').on('change', function() {
                                                        // ช่องแนบสลิปใช้ร่วมกัน: โอนเงิน = อยู่ในกล่องโอนเงิน, บัตรเครดิต = ย้ายไปไว้ใต้ตัวเลือกบัตรเครดิต
                                                        // บัตรเครดิต(3) / Agoda(4) / Expedia(5) / Airbnb(6) ต้องแนบหลักฐาน → ย้ายกล่องแนบสลิปไปไว้ใต้ตัวเลือกที่เลือก
                                                        if (['3', '4', '5', '6'].indexOf($('.walkin_payment_channel:checked').val()) !== -1) {
                                                            $('#walkinSlipCredit').insertAfter($('.walkin_payment_channel:checked').closest('div')).append($('#walkinSlipBox')).show();
                                                        } else {
                                                            $('#walkin_pay_transfer').append($('#walkinSlipBox'));
                                                            $('#walkinSlipCredit').hide();
                                                        }
                                                        if ($('.walkin_payment_channel:checked').val() === '2') {
                                                            $('#walkin_pay_transfer').show();
                                                            $('#walkin_pay_cash').hide();
                                                        } else {
                                                            $('#walkin_pay_transfer').hide();
                                                            $('#walkin_pay_cash').show();
                                                        }
                                                    });
                                                });
                                            </script>

                                                <div class="modal-footer rounded-0 justify-content-center">
                                                    {{-- <button type="button" class="btn btn-label-secondary me-2">ปิด</button> --}}
                                                    <button type="submit" class="btn btn-main">บันทึก (ทำสัญญา + ชำระเงิน + เช็คอิน)</button>
                                                </div>
                                        </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- / Content -->

                    <!-- Footer -->
                    @include('layout/inc_footer')
                    <!-- / Footer -->

                    <div class="content-backdrop fade"></div>
                </div>
                <!-- Content wrapper -->
            </div>
            <!-- / Layout page -->
        </div>

        <!-- Overlay -->
        <div class="layout-overlay layout-menu-toggle"></div>

        <!-- Drag Target Area To SlideIn Menu On Small Screens -->
        <div class="drag-target"></div>
    </div>
    
    {{-- ///////////////////////////////////////////////////////////// --}}
    {{-- @include('room/add-renter') --}}
    {{-- ///////////////////////////////////////////////////////////// --}}


    <!-- / Layout wrapper -->
    @include('layout/inc_js')
</body>

</html>
<iframe id="print-iframe" style="display: none;"></iframe>
@include('room.partials.reserve-preserve-basic')
<script>
    
        $('#contract_date').datepicker({
            format: 'dd/mm/yyyy', // กำหนดรูปแบบของวันที่
            todayBtn: "linked",   // เพิ่มปุ่มวันนี้
            clearBtn: true,       // เพิ่มปุ่มล้างข้อมูล
            autoclose: true       // เมื่อเลือกวันที่แล้วจะปิดปฏิทิน
        })
        $('#contract_end_date').datepicker({
            format: 'dd/mm/yyyy', // กำหนดรูปแบบของวันที่
            todayBtn: "linked",   // เพิ่มปุ่มวันนี้
            clearBtn: true,       // เพิ่มปุ่มล้างข้อมูล
            autoclose: true       // เมื่อเลือกวันที่แล้วจะปิดปฏิทิน
        })
        // $('#exampleFormControlInput33').datepicker({
        //     format: 'dd/mm/yyyy', // กำหนดรูปแบบของวันที่
        //     todayBtn: "linked",   // เพิ่มปุ่มวันนี้
        //     clearBtn: true,       // เพิ่มปุ่มล้างข้อมูล
        //     autoclose: true       // เมื่อเลือกวันที่แล้วจะปิดปฏิทิน
        // })
        
        $('#insert_walk_in').on('submit', function(event) {  // อันนี้คือ เพิ่มการจอง
            event.preventDefault(); // ป้องกันการส่งฟอร์มปกติ
            if(!this.checkValidity()) {
                // ถ้าฟอร์มไม่ถูกต้อง
                this.reportValidity();
                return console.log('ฟอร์มไม่ถูกต้อง');
                
            }
            
            var reserve_deposit = $('#reserve_deposit').val();
            if(reserve_deposit < 1){
                return Swal.fire('กรุณากรอก ค่ามัดจำ', '', 'warning');
            }
            // แบ่งจ่าย → ตรวจรายการ แล้วส่ง split_pay = 1 + split_list[...] (RoomController::insert_walk_in → splitPayWalkInBills)
            var walkinSplit = window.splitPay && window.splitPay.isActive(this);
            if (walkinSplit) { syncWalkinSplitItems(); if (!window.splitPay.validate(this)) return; }

            Swal.fire({
                title: 'ยืนยันการดำเนินการ?',
                text: walkinSplit ? 'เข้าพักแบบแบ่งจ่าย ยอดชำระครั้งนี้ ' + window.splitPay.totals(this).total.toLocaleString() + ' บาท' : 'คุณต้องการ เข้าพัก หรือไม่?',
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
                    var formData = walkinSplit
                        ? window.splitPay.formData(document.getElementById('insert_walk_in'), { split_pay: '1' }, 'split_list')
                        : new FormData(document.getElementById('insert_walk_in')); // ใช้ FormData เพื่อแนบไฟล์หลักฐานการโอนได้
                    $.ajax({
                        url: '/room/walk-in', // เปลี่ยน URL เป็นจุดหมายที่ต้องการ
                        type: 'POST',
                        data: formData,
                        contentType: false,
                        processData: false,
                        success: function(response) {
                            if(response.message == null){
                                // ทำสัญญา + ชำระเงิน + เช็คอิน เสร็จในครั้งเดียว
                                Swal.fire('ทำสัญญา ชำระเงิน และเช็คอิน เรียบร้อยแล้ว', '', 'success').then(() => {
                                    window.location.href = '/room';
                                });
                            }else{
                                Swal.fire({ html: `<div style="color:red; font-size: 20px;">${response.message}</div>`, icon: 'error'} );
                            }
                        },
                        error: function (xhr) {
                            if (xhr.responseJSON && xhr.responseJSON.errors) {
                                let messages = '';
                                $.each(xhr.responseJSON.errors, function (key, value) {
                                    messages += value + '<br>';
                                });

                                Swal.fire({
                                    title: 'เกิดข้อผิดพลาด',
                                    html: messages,
                                    icon: 'error',
                                });
                            } else {
                                Swal.fire('เกิดข้อผิดพลาด', '', 'error');
                                console.error('เกิดข้อผิดพลาด:', xhr);
                            }
                        }
                    });
                } else if (result.isDismissed) {
                    // Swal.fire('ยกเลิกการดำเนินการ', '', 'info');
                }
            });
        });
    let tomProvince = null;
    let tomDistrict = null;
    let tomSubdistrict = null;
    $(document).ready(function() {
        // init dropdown ที่อยู่ (เหมือนหน้าจอง)
        tomProvince = new TomSelect("#select2Basic", { create: false, maxItems: 1, allowEmptyOption: false, sortField: { field: "text", direction: "asc" } });
        tomDistrict = new TomSelect("#select2District99", { create: false, maxItems: 1, allowEmptyOption: false, sortField: { field: "text", direction: "asc" } });
        tomSubdistrict = new TomSelect("#select2Subdistrict", { create: false, maxItems: 1, allowEmptyOption: false, sortField: { field: "text", direction: "asc" } });

        $('#select2Basic').on('change', function () {
            const provinceId = $(this).val();
            if (provinceId) {
            
                document.getElementById('loadingOverlay').style.display = 'flex';

            if (tomDistrict) {
                tomDistrict.destroy();
            }
            $('#select2District99').html('<option selected disabled hidden value="">เลือกอำเภอ</option>');

                $.ajax({
                    url: '/get-districts/' + provinceId,
                    type: 'GET',
                    success: function (data) {
                        data.forEach(function (district) {
                            $('#select2District99').append(
                                `<option value="${district.id}">${district.name_in_thai}</option>`
                            );
                        });

                        tomDistrict = new TomSelect("#select2District99", {
                            create: false,
                            maxItems: 1,
                            allowEmptyOption: false,
                            sortField: { field: "text", direction: "asc" }
                        });
                        document.getElementById('loadingOverlay').style.display = 'none';
                    }
                });
            }
        });

        $('#select2District99').on('change', function () {
            var districtId = $(this).val();
            
            if (districtId) {
            
                document.getElementById('loadingOverlay').style.display = 'flex';

            if (tomSubdistrict) {
                tomSubdistrict.destroy();
            }
            $('#select2Subdistrict').html('<option selected disabled hidden value="">เลือกตำบล</option>');

                $.ajax({
                    url: '/get-subdistricts/' + districtId,
                    type: 'GET',
                    success: function (data) {
                        data.forEach(function (subdistrict) {
                            $('#select2Subdistrict').append(
                                `<option value="${subdistrict.id}">${subdistrict.name_in_thai}</option>`
                            );
                        });

                        tomSubdistrict = new TomSelect("#select2Subdistrict", {
                            create: false,
                            maxItems: 1,
                            allowEmptyOption: false,
                            sortField: { field: "text", direction: "asc" }
                        });
                        document.getElementById('loadingOverlay').style.display = 'none';
                    }
                });
            }
        });

        $('#selectpickerBuilding').change(function() {
            var building = $(this).val();
            
            // เคลียร์ dropdown สำหรับตำบล
            $('#selectpickerFloor').empty().append('<option value="all">ทุกชั้น</option>');

            if(building == 'all'){
                $('#selectpickerFloor').prop('disabled', true);
                return;
            }
            if (building) {
                $.ajax({
                    url: '/get-floors/' + building,
                    type: 'GET',
                    success: function(data) {
                        $('#selectpickerFloor').prop('disabled', false);
                        data.forEach(function(floor) {
                            $('#selectpickerFloor').append('<option value="' + floor.id + '">' + floor.name + '</option>');
                        });
                    }
                });
            }
        });
        
        $('#select2Subdistrict').change(function() {
            var subdistrictsid = $(this).val();
            if (subdistrictsid) {
                $.ajax({
                    url: '/get-zipcode/' + subdistrictsid,
                    type: 'GET',
                    success: function(data) {
                        $('#zipcode').val(data);
                    }
                });
            }
        });
    });

    $(document).ready(function() {
        $('.user-tags').on('itemAdded', function (event) {
            const value = event.item;
            $.ajax({
            url: 'room/reserve/chec-user',
            method: 'POST',
            data: {
                keyword: value,
                _token: '{{ csrf_token() }}'
            },
            success: function (res) {
                if (!res.found) {
                let tags = $('.bootstrap-tagsinput span.tag');
                    tags.each(function () {
                        if ($(this).text().trim() === value) {
                            $(this).addClass('invalid');
                        }
                    });
                }
            },
            error: function () {
                alert("เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์");
            }
            });
        });
    });

</script>