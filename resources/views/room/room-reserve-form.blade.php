<!doctype html>

<html lang="en" class="light-style layout-navbar-fixed layout-menu-fixed layout-compact" dir="ltr"
    data-theme="theme-default" data-assets-path="assets/" data-template="horizontal-menu-template">

<head>
    @include('layout/inc_header')
    <title>Dashboard - CRM | Vuexy - Bootstrap Admin Template</title>
</head>


<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-tagsinput/0.8.0/bootstrap-tagsinput.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-tagsinput/0.8.0/bootstrap-tagsinput.min.js"></script>
<link rel="stylesheet" href="assets/vendor/libs/bootstrap-datepicker/bootstrap-datepicker.css" />
<script src="assets/vendor/libs/bootstrap-datepicker/bootstrap-datepicker.js"></script>
<!-- CSS -->
<link href="https://cdn.jsdelivr.net/npm/tom-select/dist/css/tom-select.css" rel="stylesheet">

<!-- JS -->
<script src="https://cdn.jsdelivr.net/npm/tom-select/dist/js/tom-select.complete.min.js"></script>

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

    /* ธีมสีตามหัวข้อ - จองรายเดือน (เขียว) */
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
                                    <div class="card-header p-0 border-0 d-flex justify-content-between align-items-center flex-wrap" style="overflow:hidden;">
                                        <div class="d-inline-block text-white fw-bold py-3 ps-4" style="background: linear-gradient(135deg, #4ade80 0%, #16a34a 100%); padding-right:54px; clip-path: polygon(0 0, 100% 0, calc(100% - 30px) 100%, 0 100%); font-size:1.2rem;">
                                            <i class="tf-icons ti ti-calendar-check me-2"></i>จองห้อง รายเดือน @include('room.partials.room-name-banner')
                                        </div>
                                    </div>
                                    <div class="card-body pt-3">
                                    {{-- ปุ่มสลับโหมด (รวมไว้แถวเดียวกัน) --}}
                                    <div class="d-flex gap-2 flex-wrap justify-content-end align-items-center px-2 pb-3">
                                        @if($room_id && @$room->status == 0)
                                            <button type="button" class="btn btn-label-primary" onclick="saveReserveBasic(); window.location.href='/room/check-in/{{ $room_id }}'">
                                                <i class="fa-solid fa-right-to-bracket me-2"></i>เปลี่ยนเป็นเข้าพัก รายเดือน
                                            </button>
                                        @endif
                                        <button type="button" class="btn btn-label-warning" onclick="saveReserveBasic(); window.location.href='/room/reserve/day/{{ $room_id }}'">
                                            <i class="fas fa-sync-alt me-2"></i>เปลี่ยนเป็นจอง รายวัน
                                        </button>
                                    </div>
                                    <div class="tab-content p-0" id="pills-tabContent">
                                    <form id="reserve_one_room">
                                        @csrf
                                        @if (@$room_id)
                                            <input type="hidden" name="room_text_id[]" id="id_reserve_one" value="{{ $room_id }}">
                                        @endif
                                        {{-- <input type="hidden" name="room_text_id[]" id="id_reserve_one"> --}}
                                                @php
                                                    $thaiNames = [
                                                        "",
                                                    ];
                                                    $thaiSurnames = [
                                                        "",
                                                    ];
                                                if (Auth::user()->username == '0987654321') {
                                                    $thaiNames = [
                                                        "กิตติ", "วราภรณ์", "อนันต์", "ศศิธร", "ธนพล", "พิชชา", "ศุภชัย", "นฤมล", "ธนวัฒน์", "อารยา",
                                                        "ธนากร", "ณัฐชา", "ปริญญา", "อัญชลี", "สราวุฒิ", "จุฑารัตน์", "วิชาญ", "นงนุช", "ภูริ", "ชุติมา",
                                                        "พีรพล", "ธัญญา", "ภานุวัฒน์", "อุไร", "ชลธี", "จิตราภรณ์", "ปกรณ์", "วาสนา", "ณัฐพล", "มยุรี",
                                                        "พีระ", "นฤมาศ", "ชัยวัฒน์", "สายฝน", "วิทยา", "อรวรรณ", "วัฒนา", "สุรีย์พร", "พงศกร", "ธีราพร",
                                                        "วรินทร", "สุนีย์", "จักรพงษ์", "ธิดารัตน์", "ประเสริฐ", "กมลวรรณ", "พชร", "วิลาสินี", "ศักดิ์สิทธิ์", "รัตนา",
                                                        "สรยุทธ", "ปวีณา", "เจษฎา", "ปาริชาติ", "ธวัชชัย", "สุวิมล", "ภาณุ", "ทิพย์วรรณ", "สันติ", "อัญญา",
                                                        "ปริวัฒน์", "ดารารัตน์", "ธีรพล", "พรรณี", "ชัยณรงค์", "สมหญิง", "สันติภาพ", "ลดาวัลย์", "ณัฐวุฒิ", "นฤดี",
                                                        "พิสิษฐ์", "วราภรณ์", "กฤษณะ", "เบญจมาศ", "ภาสกร", "ชลธิชา", "ทรงพล", "อุษา", "อนุชา", "เพ็ญศรี",
                                                        "ศรัณย์", "พัชรี", "อธิพงษ์", "ชไมพร", "ภัทรพล", "บุญรัตน์", "เกรียงไกร", "สุภาพร", "ภูวเดช", "สุนันทา",
                                                        "กษิดิศ", "วิลาวัลย์", "อิทธิพล", "รุ่งทิพย์", "ณัฐพงษ์", "จารุวรรณ", "อมรชัย", "บุษกร", "ชาญชัย", "วิมล"
                                                    ];
                                                    $thaiSurnames = [
                                                        "สุขสันต์", "ใจดี", "วัฒนากูล", "ศรีสุวรรณ", "พานิชย์", "บุญมี", "ประเสริฐศรี", "กุลวงศ์", "ธรรมรักษ์", "อินทร์แปลง",
                                                        "สุทธิสาร", "พัฒนกิจ", "ศักดิ์ศรี", "จันทร์เพ็ญ", "ทองแท้", "ศิริวัฒน์", "เจริญสุข", "เรืองฤทธิ์", "สกุลไทย", "เจนจิตต์",
                                                        "สาครินทร์", "รัตนคุณ", "มงคลชัย", "เศรษฐ์สิทธิ์", "อัครเดช", "ศิริวงศ์", "พงษ์พิพัฒน์", "พูนทรัพย์", "เพ็งดี", "กิตติพงษ์",
                                                        "ธรรมวงศ์", "ชัยยศ", "ชาญณรงค์", "สังข์ทอง", "ปรีดารัตน์", "วงศ์วาน", "ทองใบ", "ทองคำ", "ทวีทรัพย์", "เกียรติชัย",
                                                        "ยศธร", "เชิดชู", "มณีรัตน์", "สมหมาย", "วรรณพงษ์", "หงส์ทอง", "บุญศรี", "เนตรทิพย์", "ลิขิตวงศ์", "กาญจนวัฒน์",
                                                        "เพ็ญนภา", "จันทร์แก้ว", "อนันต์ชัย", "ชนะชัย", "แสงทอง", "รุ่งเรือง", "ตั้งจิตต์", "ตระการไทย", "เผ่าพันธุ์", "อร่ามเรือง",
                                                        "กิตติวงศ์", "ลิ้มทองคำ", "วงษ์สมบูรณ์", "กัลยาณมิตร", "สุนทรวัฒน์", "สุภกิจ", "อรุณรุ่ง", "อ่อนละม้าย", "พุฒิพงษ์", "จิตติธรรม",
                                                        "ประดิษฐ์", "ธนวัฒน์", "อารีย์วงศ์", "อ่อนใจดี", "เครือวัลย์", "เศรษฐศักดิ์", "ประภากร", "กาญจนสุวรรณ", "อุทัยวรรณ", "พิทักษ์กิจ",
                                                        "เพชรรัตน์", "ศักดากุล", "กิตติศักดิ์", "โสภา", "พิริยจิตร", "หาญกล้า", "ฤกษ์ดี", "รุ่งสว่าง", "กมลชัย", "วรสาร",
                                                        "อ่อนละไม", "จิตรเจริญ", "บุญช่วย", "เพ็ญศิริ", "จิตต์กมล", "สุทธินันท์", "ภักดี", "ทองพูล", "สวัสดี", "ธีรพัฒน์"
                                                    ];
                                                    $t_phone = "0".rand(800000000, 999999999);
                                                    $t_id_code_number = rand(9000000000000, 9999999999999);

                                                    // สุ่มที่อยู่สำหรับ Test (จังหวัด/อำเภอ/ตำบล/รหัสไปรษณีย์ ให้สัมพันธ์กัน)
                                                    $t_address = rand(1, 999).'/'.rand(1, 99).' หมู่ '.rand(1, 15);
                                                    $t_sub = $subdistrict->filter(fn($s) => !empty($s->zip_code));
                                                    $t_sub = $t_sub->isNotEmpty() ? $t_sub->random() : null;
                                                    $t_dis = $t_sub ? $district->firstWhere('id', $t_sub->district_id) : null;
                                                    $t_province_id = $t_dis->province_id ?? null;
                                                    $t_district_id = $t_dis->id ?? null;
                                                    $t_subdistrict_id = $t_sub->id ?? null;
                                                    $t_zipcode = $t_sub->zip_code ?? null;
                                                }
                                                @endphp
                                                <div class="row g-3 p-2 d-none">
                                                    <div class="col-sm-3">
                                                        <button type="button" class="btn btn-to-day" onclick="saveReserveBasic(); window.location.href='/room/reserve/day/{{ $room_id }}'" data-bs-toggle="modal" data-bs-target="#insertCheckIn">
                                                            <i class="fas fa-sync-alt me-2"></i>เปลี่ยนเป็นจองรายวัน
                                                        </button>
                                                    </div>
                                            
                                                    @if($room_id && @$room->status == 0)
                                                        <div class="col-sm-9 text-end">
                                                            <button type="button" class="btn btn-to-month" onclick="saveReserveBasic(); window.location.href='/room/check-in/{{ $room_id }}'" data-bs-toggle="modal" data-bs-target="#insertCheckIn">
                                                                <i class="fa-solid fa-right-to-bracket me-2"></i>เปลี่ยนเป็นเข้าพักรายเดือน
                                                            </button>
                                                        </div>
                                                    @endif

                                                </div>
                                                <div class="m-2" style="border: 1px solid #dbdbdb;border-radius: 5px;">
                                                    <h5 class="border-bottom p-2" style="background-color: rgb(255, 248, 237);;">
                                                        <i class="tf-icons ti ti-user text-main" style="font-size: 25px;vertical-align: baseline;"></i>
                                                        ข้อมูลส่วนตัว
                                                    </h5>
                                                    <div class="row g-3 p-4 pt-1">
                                                        <input name="booking_type" type="hidden" id="booking_type_2" value="month">
                                                            {{-- <b class="text-black">รูปแบบการจอง</b> <br> --}}
                                                            {{-- <div class="col-sm-2">
                                                                <input name="booking_type" class="form-check-input" type="radio" id="booking_type_1" value="day" onclick="reserve_day_month('day')" required>
                                                                <label class="form-check-label ms-1" for="booking_type_1"> รายวัน </label>
                                                            </div>
                                                            <div class="col-sm-2">
                                                                <input name="booking_type" class="form-check-input" type="radio" id="booking_type_2" value="month" checked onclick="reserve_day_month('month')" required> 
                                                                <label class="form-check-label ms-1" for="booking_type_2"> รายเดือน </label>
                                                            </div> --}}
                                                            {{-- <div class="col-sm-2">
                                                                <input name="booking_type" class="form-check-input" type="radio" id="booking_type_3" value="3" required> 
                                                                <label class="form-check-label ms-1" for="booking_type_3"> รายปี </label>
                                                            </div> --}}
                                                        <div></div>
                                                        @include('room.partials.renter-lookup') {{-- ดึงข้อมูลจากผู้เช่าเก่า (ค้นจากเลขบัตร) --}}
                                                        <div class="col-sm-2">
                                                            <label for="exampleFormControlSelect1" class="form-label">คำนำหน้า</label>
                                                            <select name="prefix" class="form-select" id="exampleFormControlSelect1"
                                                                aria-label="Default select example">
                                                                <option value="" selected>ไม่ระบุ</option>
                                                                <option value="บริษัท">บริษัท</option>
                                                                <option value="นาย">นาย</option>
                                                                <option value="นางสาว">นางสาว</option>
                                                                <option value="นาง">นาง</option>
                                                            </select>
                                                        </div>
                                                        <div class="col-sm-3">
                                                            <label for="exampleFormControlInput1" class="form-label">ชื่อจริง</label><span class="text-danger">*</span>
                                                            <input type="text" name="name" class="form-control" id="exampleFormControlInput1" placeholder="ชื่อจริง" value="{{ $thaiNames[array_rand($thaiNames)] }}" required />
                                                        </div>
                                                        <div class="col-sm-3">
                                                            <label for="exampleFormControlInput2" class="form-label">นามสกุล</label>
                                                            <input type="text" name="surname" class="form-control" id="exampleFormControlInput2" placeholder="นามสกุล" value="{{ $thaiSurnames[array_rand($thaiSurnames)] }}" />
                                                        </div>
                                                        <div class="w-100 m-0 p-0"></div> {{-- ขึ้นบรรทัดใหม่หลังแถวชื่อ --}}
                                                        <div class="col-sm-3">
                                                            <label for="exampleFormControlInput3" class="form-label">เบอร์โทรศัพท์</label><span class="text-danger">*</span>
                                                            <input type="text" name="phone" class="form-control" id="exampleFormControlInput3" placeholder="เบอร์โทรศัพท์ (ตัวอย่าง. 0815578945)" value="{{ @$t_phone }}" oninput="this.value=this.value.slice(0,10);" required />
                                                        </div>
                                                        <div class="col-sm-4">
                                                            <label for="exampleFormControlInput4" class="form-label">เลขบัตรประชาชน/Passport</label><span class="text-danger">*</span>
                                                            <input type="text" name="id_card_number" class="form-control" id="exampleFormControlInput4" placeholder="เลขบัตรประชาชน/Passport" value="{{ @$t_id_code_number }}" oninput="this.value=this.value.slice(0,13);" required />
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
                                                                'uid' => 'reserve_month',
                                                            ])
                                                        </div>
                                                        <div class="col-sm-12">
                                                            <label for="exampleFormControlInput5" class="form-label">ที่อยู่ตามสำเนาทะเบียนบ้าน</label>
                                                            <input type="text" name="address" class="form-control" id="exampleFormControlInput5" placeholder="เลขที่ ซอย ถนน อาคาร ห้องเลขที่ หรือหมู่บ้าน" value="{{ @$t_address }}"/>
                                                        </div>
                                                        <div class="col-sm-3">
                                                            <label>เลือกจังหวัด</label>
                                                            <select name="ref_province_id" id="select2Basic" class="">
                                                                <option selected disabled hidden value="">เลือกจังหวัด</option>
                                                                @foreach ($province as $pro)
                                                                    <option value="{{ $pro->id }}" @selected($pro->id == @$t_province_id)>{{ $pro->name_in_thai }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                        <div class="col-sm-3">
                                                            <label>เลือกอำเภอ</label>
                                                            <select name="ref_district_id" id="select2District99" class="">
                                                                <option selected disabled hidden value="">เลือกอำเภอ</option>
                                                                @foreach ($district as $dis)
                                                                    <option value="{{ $dis->id }}" @selected($dis->id == @$t_district_id)>{{ $dis->name_in_thai }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                        <div class="col-sm-3">
                                                            <label>เลือกตำบล</label>
                                                            <select name="ref_subdistrict_id" id="select2Subdistrict" class="">
                                                                <option selected disabled hidden value="">เลือกตำบล</option>
                                                                @foreach ($subdistrict as $sub_dis)
                                                                    <option value="{{ $sub_dis->id }}" @selected($sub_dis->id == @$t_subdistrict_id)>{{ $sub_dis->name_in_thai }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                        <div class="col-sm-3">
                                                            <label for="zipcode" class="form-label">รหัสไปรษณีย์</label>
                                                            <input type="number" name="zipcode" class="form-control" id="zipcode" placeholder="รหัสไปรษณีย์" value="{{ @$t_zipcode }}"/>
                                                        </div>
                                                        <div class="col-sm-3">
                                                            <label for="booking_date" class="form-label">วันที่จอง</label>
                                                            <input type="text" name="booking_date" class="form-control datepicker" id="booking_date" placeholder="วัน/เดือน/ปี" required value="{{ date('d/m/Y') }}"/>
                                                        </div>
                                                        <div class="col-sm-4">
                                                            <label for="exampleFormControlInput12" class="form-label">ช่องทางการจอง</label>
                                                            {{-- <input type="text" name="booking_channel" class="form-control" id="exampleFormControlInput12" placeholder="ช่องทางการจอง" value="จองโดยตรงกับที่พัก" /> --}}
                                                            
                                                            @include('room.partials.booking-channel-field')
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="m-2 mt-4" style="border: 1px solid #dbdbdb;border-radius: 5px;">
                                                    <h5 class="border-bottom p-2" style="background-color: rgb(255, 248, 237);">
                                                        <i class="tf-icons ti ti-browser-plus text-main" style="font-size: 25px;vertical-align: baseline;"></i>
                                                        รายการจองห้อง
                                                    </h5>
                                                    
                                                    <div class="row g-3 p-4 pt-1">
                                                        {{-- <div class="col-sm-6">
                                                            <label for="exampleFormControlInput13" class="form-label">วันที่เข้าพัก</label>
                                                            <input type="text" name="date_stay" class="form-control datepicker" id="exampleFormControlInput13" placeholder="วัน/เดือน/ปี" value="{{ date('d/m/Y') }}" required/>
                                                        </div> --}}
                                                        <div @if($room_id) style="display: none;" @endif>
                                                            <b class="text-black">รูปแบบการเลือกห้อง</b> <br>
                                                            <div class="d-flex pt-3 pb-4">
                                                                <div class="col-sm-2">
                                                                    <input name="select_channel" class="form-check-input" type="radio" id="typeChooseRoom1" value="1" checked onclick="toggleSelectFields()">
                                                                    <label class="form-check-label ms-1" for="typeChooseRoom1"> พิมพ์ชื่อห้อง </label>
                                                                </div>
                                                                <div class="col-sm-2">
                                                                    <input name="select_channel" class="form-check-input" type="radio" id="typeChooseRoom2" value="2" onclick="toggleSelectFields()"> 
                                                                    <label class="form-check-label ms-1" for="typeChooseRoom2"> ติ๊กชื่อห้อง </label>
                                                                </div>
                                                            </div>
                                                            <div></div>
                                                            <div class="col-sm-12" id="selectForm">
                                                                {{-- <textarea name="room_text" class="form-control user-tags" id="room_text" placeholder="พิมพ์ชื่อห้องและกด Enter" required></textarea> --}}
                                                                {{-- <input name="room_text" class="form-control user-tags" data-role="tagsinput" id="room_text" placeholder="พิมพ์ชื่อห้องและกด Enter"> --}}
                                                                
                                                                <select name="room_text_id[]" id="selectAllRooms" multiple>
                                                                    @foreach ($all_rooms as $op)
                                                                        <option value="{{ $op->id }}">{{ $op->name }}@if ($op->status == 1) (ติดจอง)@endif</option>
                                                                    @endforeach
                                                                </select>

                                                            </div>
                                                        </div>
                                                        <div class="col-sm-5 selectForm2" style="display: none;">
                                                            <label for="exampleFormControlInput14" class="form-label">เลือกห้อง</label>
                                                            <div class="accordion stick-top accordion-bordered" id="courseContent">
                                                                @foreach ($buildings as $build)
                                                                <!-- ตึกคุณแบม -->
                                                                <div class="accordion-item
                                                                    @if ($buildings[0]->id == $build->id)
                                                                        active
                                                                    @endif
                                                                    mb-0">
                                                                    <div class="accordion-header" id="headingOne{{ $build->id }}">
                                                                        <button type="button" class="accordion-button bg-lighter rounded-0" data-bs-toggle="collapse" data-bs-target="#chapterOne{{ $build->id }}" aria-expanded="true" aria-controls="chapterOne{{ $build->id }}">
                                                                            <span class="d-flex flex-column">
                                                                                <span style="font-size: medium;font-weight: 430">{{ $build->name }}</span>
                                                                            </span>
                                                                        </button>
                                                                    </div>
                                                                    <div id="chapterOne{{ $build->id }}" class="accordion-collapse collapse
                                                                        @if ($buildings[0]->id == $build->id)
                                                                            show
                                                                        @endif
                                                                        " data-bs-parent="#courseContent">
                                                                        <div class="accordion-body py-3 border-top">
                                                                            <input value="buildings-{{ $build->id }}" class="form-check-input room-selected" type="checkbox" id="buildings-{{ $build->id }}" onchange="room_in_building_selected('buildings-{{ $build->id }}')" style="margin-left: 70px;">
                                                                            <label for="buildings-{{ $build->id }}" class="form-check-label ms-1"><span class="mb-0 h6">เลือกทั้งตึก</span></label>
                                                                            <div class="form-check align-items-center mb-3 mt-2">
                                                                                <div class="accordion stick-top accordion-bordered" id="courseContent2">
                                                                                    <!-- ชั้นมาทำอะไรที่นี่ -->
                                                                                @foreach ($build->floor as $floor)
                                                                                    <div class="accordion-item 
                                                                                        @if ($buildings[0]->id == $build->id && $build->floor[0]->id == $floor->id)
                                                                                            active
                                                                                        @endif
                                                                                        mb-0">
                                                                                        <div class="accordion-header" id="headingOne{{ $build->id }}2">
                                                                                            <button type="button" class="accordion-button bg-lighter rounded-0" data-bs-toggle="collapse" data-bs-target="#chapterOne{{ $floor->id }}1" aria-expanded="true" aria-controls="chapterOne{{ $floor->id }}1">
                                                                                                <span class="d-flex flex-column">
                                                                                                    <span class="me-2" style="font-size: medium;font-weight: 430">{{ $floor->name }}</span>
                                                                                                </span>
                                                                                            </button>
                                                                                        </div>
                                                                                        <div id="chapterOne{{ $floor->id }}1" class="accordion-collapse collapse
                                                                                            @if ($buildings[0]->id == $build->id && $build->floor[0]->id == $floor->id)
                                                                                            show
                                                                                            @endif"
                                                                                            data-bs-parent="#courseContent2">
                                                                                            <div class="accordion-body py-3 border-top">

                                                                                            <input value="floors-{{ $floor->id }}" class="form-check-input room-selected buildings-{{ $build->id }}" type="checkbox" id="floors-{{ $floor->id }}" onchange="room_in_floor_selected('floors-{{ $floor->id }}')" style="margin-left: 70px;">
                                                                                            <label for="floors-{{ $floor->id }}" class="form-check-label ms-2"><span class="mb-0 h6">เลือกทั้งชั้น</span></label>


                                                                                            @foreach ($floor->room as $room)

                                                                                                <div class="form-check d-flex align-items-center mb-1">
                                                                                                    <input name="buildings[{{ $build->id }}][{{ $floor->id }}][]" value="{{ $room->id }}" class="form-check-input room-selected buildings-{{ $build->id }} floors-{{ $floor->id }}" type="checkbox" id="{{ $room->id }}" onchange="room_selected()" />
                                                                                                    <label for="{{ $room->id }}" class="form-check-label ms-2">
                                                                                                        <span class="mb-0 h6">{{ $room->name }} 
                                                                                                            @if ($room->status == 1)
                                                                                                                (ติดจอง)
                                                                                                            @elseif ($room->status == 2)
                                                                                                                (มีผู้พักอาศัย)
                                                                                                            @endif
                                                                                                        </span>
                                                                                                    </label>
                                                                                                </div>
                                                                                            @endforeach
                                                                                                
                                                                                            </div>
                                                                                        </div>
                                                                                    </div>
                                                                                @endforeach
                                                                                </div>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                                @endforeach
                                                            </div>
                                                        </div>
                                                        
                                                        <div class="col-sm-12 ms-4 selectForm1" id="room-selected1">
                                                            @include('room/selected')
                                                        </div>
                                                        <div class="col-sm-7 selectForm2" style="display: none;">
                                                            <div class="accordion-body py-3 mt-3">
                                                                <div class="ms-4" id="room-selected">
                                                                    @include('room/selected')
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="m-2 mt-4" style="border: 1px solid #dbdbdb;border-radius: 5px;">
                                                    <h5 class="border-bottom p-2" style="background-color: rgb(255, 248, 237);">
                                                        <i class="tf-icons ti ti-device-ipad-dollar text-main" style="font-size: 25px;vertical-align: baseline;"></i>
                                                        รายละเอียดการชำระเงิน
                                                    </h5>
                                                    <div class="row g-3 p-4 pt-1">
                                                        <div class="col-sm-3 reserve_month">
                                                            <label for="deposit" class="form-label">ค่ามัดจำ (บาท/ห้อง)</label><span class="text-danger">*</span>
                                                            <input type="number" name="deposit" class="form-control" id="deposit" placeholder="ค่ามัดจำ (บาท)" value="0" required oninput="calculateMonthTotal()" />
                                                        </div>
                                                        <div class="col-sm-3 reserve_month">
                                                            <label for="month_grand_total" class="form-label">ยอดรวม (บาท)</label>
                                                            <input type="text" class="form-control" id="month_grand_total" placeholder="ยอดรวม (บาท)" value="0" readonly />
                                                        </div>
                                                        <div class="col-sm-3 reserve_day">
                                                            <label for="grand_total" class="form-label">ค่าเช่าห้องรวม (บาท)</label><span class="text-danger">*</span>
                                                            <input type="text" name="rent_room_day" class="form-control" id="grand_total" placeholder="ค่าเช่าห้องรวม (บาท)" value="0" readonly required />
                                                        </div>
                                                        <div class="col-sm-12">
                                                        
                                                        {{-- <div id="paymentChanel_Res2"> --}}
                                                            <div class="col-sm-3 mb-2">
                                                                <label for="payment_date">วันที่ชำระเงิน</label>
                                                                <input type="text" name="payment_date" class="form-control datepicker" id="payment_date" autocomplete="off" value="{{date('d/m/Y')}}"/>
                                                            </div>
                                                        {{-- </div> --}}
                                                        <div class="mt-3">
                                                            <label for="exampleFormControlInput31" class="form-label">วิธีการชำระเงิน</label>
                                                        </div>
                                                        <div class="col-sm-11 mt-3">
                                                            <input name="payment_channel" class="form-check-input me-1 reservation_payment_channel" type="radio" id="reservation_payByCash" value="1" checked>
                                                            <label class="form-check-label" for="reservation_payByCash"> เงินสด </label>
                                                        </div>

                                                        <div class="col-sm-11 mt-3">
                                                            <input name="payment_channel" class="form-check-input me-1 reservation_payment_channel" type="radio" id="reservation_payByTransfer" value="2">
                                                            <label class="form-check-label" for="reservation_payByTransfer"> โอนเงิน </label>
                                                        </div>

                                                        <!-- แสดงเมื่อเลือก โอนเงิน -->
                                                        <div id="paymentChanel_Res" class="mt-3 px-4" style="display:none;">
                                                            <div class="col-sm-6 mb-2">
                                                                <label>เลือกบัญชีธนาคาร</label><span class="text-danger"> *</span>
                                                                <select class="select2 form-select mb-2" name="ref_bank_id" id="exampleFormControlSelect1">
                                                                    @foreach ($bank as $r_bank)
                                                                        <option value="{{ $r_bank->id }}">{{ $r_bank->bank.' '.$r_bank->bank_account_name }}</option>
                                                                    @endforeach
                                                                </select>
                                                            </div>
                                                            {{-- <div class="col-sm-3 mb-2">
                                                                <label for="transfer_time">เวลาโอนเงิน</label>
                                                                <input type="time" name="transfer_time" class="form-control" placeholder="" id="transfer_time" autocomplete="off"/>
                                                            </div> --}}
                                                            {{-- <div class="col-sm-6 mb-2">
                                                                <label for="payment_date2">วันที่โอนเงิน</label><span class="text-danger"> *</span>
                                                                <input type="text" name="payment_date2" class="form-control" placeholder="" id="payment_date2" autocomplete="off" value="{{date('d/m/Y')}}" required/>
                                                            </div> --}}
                                                            <div class="col-sm-10 mt-3" id="reserveMonthSlipBox">
                                                                <label for="evidence_of_money_transfer">แนบหลักฐานการโอน / สลิปบัตรเครดิต<span class="text-danger"> *</span></label>
                                                                <input type="file" name="evidence_of_money_transfer" class="form-control mb-2" id="evidence_of_money_transfer" accept="image/*" >
                                                                <div class="preview-container">
                                                                    <img id="preview1" src="" alt="Preview 1" style="display: none; width:30%">
                                                                </div>
                                                                
                                                            </div>
                                                        </div>

                                                        <div class="col-sm-11 mt-3">
                                                            <input name="payment_channel" class="form-check-input me-1 reservation_payment_channel" type="radio" id="defaultRadioqq3" value="3"> 
                                                            <label class="form-check-label" for="defaultRadioqq3"> บัตรเครดิต </label>
                                                        </div>
                                                        {{-- เลือกบัตรเครดิต → ช่องแนบสลิปถูกย้ายมาไว้ตรงนี้ --}}
                                                        <div id="reserveMonthSlipCredit" class="px-4" style="display:none;"></div>
                                                        <div class="col-sm-11 mt-3">
                                                            <input name="payment_channel" class="form-check-input me-1 reservation_payment_channel" type="radio" id="defaultRadioqq4" value="4"> 
                                                            <label class="form-check-label" for="defaultRadioqq4"> Agoda </label>
                                                        </div>
                                                        <div class="col-sm-11 mt-3">
                                                            <input name="payment_channel" class="form-check-input me-1 reservation_payment_channel" type="radio" id="defaultRadioqq5" value="5"> 
                                                            <label class="form-check-label" for="defaultRadioqq5"> Expedia </label>
                                                        </div>
                                                        <div class="col-sm-11 mt-3">
                                                            <input name="payment_channel" class="form-check-input me-1 reservation_payment_channel" type="radio" id="defaultRadioqq6" value="6"> 
                                                            <label class="form-check-label" for="defaultRadioqq6"> Airbnb </label>
                                                        </div>
                                                        {{-- หมายเหตุการชำระเงิน → บันทึกลงใบเสร็จ (receipts.remark) --}}
                                                        <div class="col-sm-11 mt-3">
                                                            <label class="form-label">หมายเหตุการชำระเงิน</label>
                                                            <textarea name="payment_remark" class="form-control" rows="2" placeholder="หมายเหตุ"></textarea>
                                                        </div>
                                                        {{-- /////////// --}}
                                                    </div>
                                                </div>
                                                <div class="modal-footer rounded-0 justify-content-center">
                                                    {{-- <button type="button" class="btn btn-label-secondary me-2">ปิด</button> --}}
                                                    <button type="submit" class="btn btn-main">บันทึกและชำระการจอง</button>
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

    <div class="modal fade modalHeadDecor" id="roomRentalReservation" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
            <div class="modal-content rounded-0">
                <div class="modal-header rounded-0">
                    <h5 class="modal-title" id="exampleModalLabel1">ชำระค่าจองหลายห้อง</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="reservation_form_all" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body">
                        <div class="p-2">
                            <label class="h5 mb-1">เลือกข้อมูลจากผู้เช่า</label>
                                <select name="ref_renter_id" id="select2Renter2" class="select2 form-select form-select-lg" onchange="get_room_rental_reservation(this.value)" required>
                                    <option selected hidden value="no">เลือกข้อมูลจากผู้เช่า</option>
                                    @foreach ($renter as $rent)
                                        <option {{$rent->contracts_id}} value="{{ $rent->id }}">{{ $rent->prefix.' '.$rent->name.' '.$rent->surname }}</option>
                                    @endforeach
                                </select>
                        </div>
                        <div id="room-rental-reservation">

                        </div>
                    </div>
                    <div class="modal-footer rounded-0 justify-content-center">
                        <button type="button" class="btn btn-soft-theme" data-bs-dismiss="modal">ปิด</button>
                        <button type="submit" id="submit_reservation_form_all" class="btn btn-main" disabled>บันทึก</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</html>
<iframe id="print-iframe" style="display: none;"></iframe>
@include('room.partials.reserve-preserve-basic')
<script>
    var bookingType = 'month';
    reserve_day_month('month');
    function reserve_day_month(i){
        bookingType = i;
        if(i == 'day'){
            toggle_booking_fields($('.reserve_month'), false);
            toggle_booking_fields($('.reserve_day'), true);
        }else{
            toggle_booking_fields($('.reserve_day'), false);
            toggle_booking_fields($('.reserve_month'), true);
        }
    }

    // ซ่อน/แสดงช่องตามรูปแบบการจอง พร้อมถอด required ของฝั่งที่ถูกซ่อน
    // ช่อง required ที่ซ่อนอยู่ทำให้ checkValidity() เป็น false แต่ reportValidity() โชว์ข้อความไม่ได้
    // (เบราว์เซอร์โฟกัสช่องที่ซ่อนไม่ได้) ผลคือ "กดบันทึกแล้วเงียบ ไม่มีอะไรเกิดขึ้น"
    function toggle_booking_fields($group, show){
        $group.css('display', show ? 'block' : 'none');
        sync_required_fields($group, show);
    }

    // ถอด required ของช่องในกลุ่มที่ถูกซ่อน และคืนให้เมื่อกลับมาแสดง
    // ใช้ทั้งกับรูปแบบการจอง (รายวัน/รายเดือน) และแผงเลือกห้องที่สลับไปมา
    function sync_required_fields($group, show){
        $group.find('input, select, textarea').each(function(){
            if (show) {
                if ($(this).data('reqHidden')) {
                    this.required = true;
                    $(this).removeData('reqHidden');
                }
            } else if (this.required) {
                this.required = false;
                $(this).data('reqHidden', true);
            }
        });
    }

    $('.reservation_payment_channel').on('change', function() {
        const paymentChannel = $('.reservation_payment_channel:checked').val();

        // ช่องแนบสลิปใช้ร่วมกัน: โอนเงิน = อยู่ในกล่องโอนเงิน, บัตรเครดิต = ย้ายไปไว้ใต้ตัวเลือกบัตรเครดิต
        // บัตรเครดิต(3) / Agoda(4) / Expedia(5) / Airbnb(6) ต้องแนบหลักฐาน → ย้ายกล่องแนบสลิปไปไว้ใต้ตัวเลือกที่เลือก
        if (paymentChannel === '3' || paymentChannel === '4' || paymentChannel === '5' || paymentChannel === '6') {
            $('#reserveMonthSlipCredit').insertAfter($('.reservation_payment_channel:checked').closest('div')).append($('#reserveMonthSlipBox')).show();
        } else {
            $('#paymentChanel_Res').append($('#reserveMonthSlipBox'));
            $('#reserveMonthSlipCredit').hide();
        }

        if (paymentChannel === '2') {
            // แสดงช่องโอนเงิน
            $('#paymentChanel_Res').show();
            $('#paymentChanel_Res2').hide();

            // ใส่ required
            $('#ref_bank_id').attr('required', true);
            $('#payment_date2').attr('required', true);
            $('#evidence_of_money_transfer').attr('required', true);
        } else {
            // แสดงช่องเงินสด
            $('#paymentChanel_Res').hide();
            $('#paymentChanel_Res2').show();

            // เอา required ออก
            $('#ref_bank_id').removeAttr('required');
            $('#payment_date2').removeAttr('required');
            $('#evidence_of_money_transfer').removeAttr('required');
        }
    });

    // ให้รันตอนโหลดหน้าด้วย (กรณีมีค่า checked อยู่แล้ว)
    $(document).ready(function() {
        $('.reservation_payment_channel:checked').trigger('change');
    });
    toggleSelectFields();
    var selectFieldsReady = false;   // รอบแรกคือตอนโหลดหน้า ยังไม่ต้องล้างแผงห้อง (ไม่งั้นยิง AJAX ทิ้งเปล่า ๆ)
    function toggleSelectFields() {
        const selectChannel = document.querySelector('input[name="select_channel"]:checked').value;
        const selectForm = document.getElementById('selectForm');
        // const selectForm2 = document.querySelector('.selectForm2');
        // หากเลือก โอนเงิน (value=2) ให้แสดงฟอร์มเพิ่ม
        if (selectChannel == '1') {
            selectForm.style.display = 'block';
            $('.selectForm1').show();
            $('.selectForm2').hide();
            sync_required_fields($('.selectForm2'), false);   // ช่องในแผงที่ซ่อน ห้ามค้าง required ไม่งั้นกดบันทึกแล้วเงียบ
            sync_required_fields($('.selectForm1'), true);
            // ล้างแผง "ติ๊กชื่อห้อง" (เหมือนฟอร์มรายวัน) ไม่งั้นช่องห้องเดิมจะค้างอยู่ ซ้ำ id/name กับแผงที่ใช้งานอยู่
            // → $("#end_stay_date1") ไปเจอช่องของแผงที่ซ่อน วันที่สิ้นสุดสัญญาเลยไม่ถูกคำนวณ และค่าที่ส่งไปก็เป็นของแผงที่ซ่อน
            if (selectFieldsReady) {
                $('.room-selected').prop('checked', false);
                room_selected();
            }
            $('#ref_bank_id').attr('required', true);
            $('#select_date2').attr('required', true);

        } else {
            selectForm.style.display = 'none';
            $('.selectForm1').hide();
            $('.selectForm2').show();
            sync_required_fields($('.selectForm1'), false);   // ช่องในแผงที่ซ่อน ห้ามค้าง required ไม่งั้นกดบันทึกแล้วเงียบ
            sync_required_fields($('.selectForm2'), true);
            // ล้างแผง "พิมพ์ชื่อห้อง" ด้วยเหตุผลเดียวกัน (กัน id/name ซ้ำระหว่างสองแผง)
            if (selectFieldsReady) {
                // อ่าน instance จาก element ตรง ๆ (ตัวแปร tomAllRooms ถูกประกาศไว้ใน $(document).ready จึงเรียกจากตรงนี้ไม่ได้)
                var allRoomsEl = document.getElementById('selectAllRooms');
                if (allRoomsEl && allRoomsEl.tomselect) { allRoomsEl.tomselect.clear(true); }
                $('#selectAllRooms').val([]).change();
            }
            $('#ref_bank_id').removeAttr('required');
            $('#select_date2').removeAttr('required')
        }
        // แผงที่เพิ่งถูกแสดงอาจมีช่องของอีกรูปแบบ (รายวัน/รายเดือน) ปนอยู่ → จัดสถานะ required ให้ตรงกับรูปแบบปัจจุบัน
        reserve_day_month(bookingType);
        selectFieldsReady = true;
    }
    function room_in_building_selected(buildingClass) {
        // checkbox หลัก
        const buildingCheckbox = document.querySelector(`input[value="${buildingClass}"]`);
        const roomCheckboxes = document.querySelectorAll(`.room-selected.${buildingClass}`);

        // เมื่อ checkbox หลักถูกกด → ปรับค่าของ checkbox ห้องทั้งหมด (ที่ไม่ disabled)
        const isChecked = buildingCheckbox.checked;
        roomCheckboxes.forEach(cb => {
            if (!cb.disabled) cb.checked = isChecked;
        });

        room_selected();
    }
    function room_in_floor_selected(floorClass) {
        // checkbox หลัก
        const floorCheckbox = document.querySelector(`input[value="${floorClass}"]`);
        const roomCheckboxes = document.querySelectorAll(`.room-selected.${floorClass}`);

        // เมื่อ checkbox หลักถูกกด → ปรับค่าของ checkbox ห้องทั้งหมด (ที่ไม่ disabled)
        const isChecked = floorCheckbox.checked;
        roomCheckboxes.forEach(cb => {
            if (!cb.disabled) cb.checked = isChecked;
        });

        room_selected();
    }

    function update_building_checkbox(buildingClass) {
        const buildingCheckbox = document.querySelector(`input[value="${buildingClass}"]`);
        const roomCheckboxes = document.querySelectorAll(`.room-selected.${buildingClass}`);

        const allChecked = Array.from(roomCheckboxes).every(cb => cb.checked);
        buildingCheckbox.checked = allChecked;
    }

    // คำนวณยอดรวม (สำหรับแสดงเท่านั้น ไม่ได้ส่งไปบันทึก) = ค่ามัดจำต่อห้อง × จำนวนห้องที่เลือก
    function calculateMonthTotal() {
        var deposit = parseFloat($('#deposit').val()) || 0;
        // รวมห้องจากทั้งสองกล่อง (#room-selected, #room-selected1) แล้วตัดห้องซ้ำด้วย id
        var roomIds = {};
        $('#room-selected [id^=start_stay_date], #room-selected1 [id^=start_stay_date]').each(function () {
            roomIds[this.id] = true;
        });
        var roomCount = Object.keys(roomIds).length;
        $('#month_grand_total').val((deposit * roomCount).toLocaleString());
    }
    $(function () {
        calculateMonthTotal();
        // อัปเดตยอดรวมอัตโนมัติเมื่อจำนวนห้องที่เลือกเปลี่ยน (เฝ้าดูทั้งสองกล่อง)
        ['room-selected', 'room-selected1'].forEach(function (id) {
            var el = document.getElementById(id);
            if (el) new MutationObserver(calculateMonthTotal).observe(el, { childList: true, subtree: true });
        });
    });
</script>
    
{{-- selected() ถูกเรียกในสคริปต์ด้านล่าง (if (room_id) selected();) หลังโหลด jQuery แล้ว — เดิมเรียกตรงนี้ก่อนประกาศฟังก์ชัน ได้ ReferenceError --}}

<script>
    $(document).ready(function() {
        
        let tomAllRooms = null;
        let tomProvince = null;
        let tomDistrict = null;
        let tomSubdistrict = null;

        tomAllRooms = new TomSelect("#selectAllRooms", {
                                    create: false,
                                    maxItems: null,
                                    allowEmptyOption: true,
                                    plugins: ['remove_button'], // ✅ เพิ่มปุ่มลบทีละตัว
                                    sortField: { field: "text", direction: "asc" }
                                });

        tomProvince = new TomSelect("#select2Basic", {
                        create: false,
                        maxItems: 1,
                        allowEmptyOption: false,
                        sortField: { field: "text", direction: "asc" }
                    });

        tomDistrict = new TomSelect("#select2District99", {
                        create: false,
                        maxItems: 1,
                        allowEmptyOption: false,
                        sortField: { field: "text", direction: "asc" }
                    });

        tomSubdistrict = new TomSelect("#select2Subdistrict", {
                        create: false,
                        maxItems: 1,
                        allowEmptyOption: false,
                        sortField: { field: "text", direction: "asc" }
                    });

        // $('#select2Info').select2({
        //     placeholder: 'เลือกข้อมูลจากผู้เช่า',
        //     allowClear: true,
        //     dropdownParent: $('#insertRenter'), // 💥 สำคัญมาก ถ้าอยู่ใน modal
        //     width: '100%'
        // });
        setTimeout(() => {
            // $('#bs-datepicker-format').datepicker({
            //     format: 'dd/mm/yyyy', // กำหนดรูปแบบวันที่
            //     autoclose: true,      // ปิด datepicker เมื่อเลือกวันที่
            //     todayHighlight: true  // ไฮไลต์วันที่ปัจจุบัน
            // });
            $('#bs-datepicker-format2').datepicker({
                format: 'dd/mm/yyyy', // กำหนดรูปแบบวันที่
                autoclose: true,      // ปิด datepicker เมื่อเลือกวันที่
                todayHighlight: true  // ไฮไลต์วันที่ปัจจุบัน
            });
            $('#exampleFormControlInput13').datepicker({
                format: 'dd/mm/yyyy', // กำหนดรูปแบบวันที่
                autoclose: true,      // ปิด datepicker เมื่อเลือกวันที่
                todayHighlight: true  // ไฮไลต์วันที่ปัจจุบัน
            });
            $('#exampleFormControlInput33').datepicker({
                format: 'dd/mm/yyyy', // กำหนดรูปแบบวันที่
                autoclose: true,      // ปิด datepicker เมื่อเลือกวันที่
                todayHighlight: true  // ไฮไลต์วันที่ปัจจุบัน
            });
        }, 2000);

        $('.datepicker').datepicker({
            format: 'dd/mm/yyyy', // กำหนดรูปแบบวันที่
            autoclose: true,      // ปิด datepicker เมื่อเลือกวันที่
            todayHighlight: true  // ไฮไลต์วันที่ปัจจุบัน
        });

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
                    },
                    error: function(error) {
                        document.getElementById('loadingOverlay').style.display = 'none';
                        Swal.fire('เกิดข้อผิดพลาด', '', 'error');
                        console.error('เกิดข้อผิดพลาด:', error);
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
                    },
                    error: function(error) {
                        document.getElementById('loadingOverlay').style.display = 'none';
                        Swal.fire('เกิดข้อผิดพลาด', '', 'error');
                        console.error('เกิดข้อผิดพลาด:', error);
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

// พิมพ์ชื่อห้อง ดึงห้องที่พิมพ์ใน Select Multiple
    const room_id = "{{ $room_id ?? '' }}"; // ถ้าไม่มีจะเป็นค่าว่าง

    if (room_id) {
        selected();
    }

    function selected() {
        // alert(123456);
        $.ajax({
            url: '/room/selected', // เปลี่ยน URL เป็นจุดหมายที่ต้องการ
            type: 'get',
            data: { rooms: [room_id] },
            success: function(response) {
                    document.getElementById('loadingOverlay').style.display = 'none';
                    $("#room-selected1").html(response);
                    
                    $('.datepicker').datepicker({
                        format: 'dd/mm/yyyy', // กำหนดรูปแบบวันที่
                        autoclose: true,      // ปิด datepicker เมื่อเลือกวันที่
                        todayHighlight: true  // ไฮไลต์วันที่ปัจจุบัน
                    });
                    // $('.datepicker').datepicker({
                    //     format: 'dd/mm/yyyy', // กำหนดรูปแบบวันที่
                    //     autoclose: true,      // ปิด datepicker เมื่อเลือกวันที่
                    //     todayHighlight: true  // ไฮไลต์วันที่ปัจจุบัน
                    // });
                    createNewRoomInputs()
            },
            error: function(error) {
                document.getElementById('loadingOverlay').style.display = 'none';
                Swal.fire('เกิดข้อผิดพลาด', '', 'error');
                console.error('เกิดข้อผิดพลาด:', error);
            }
        });

    }
    $(document).ready(function() {
        $('#selectAllRooms').on('change', function (event) {
            const value = event.item;
                let rooms = $("#selectAllRooms").val(); // เช่น "101,102,201"

                $.ajax({
                    url: '/room/selected', // เปลี่ยน URL เป็นจุดหมายที่ต้องการ
                    type: 'get',
                    data: { rooms: rooms },
                    success: function(response) {
                            document.getElementById('loadingOverlay').style.display = 'none';
                            $("#room-selected1").html(response);
                            
                            $('.datepicker').datepicker({
                                format: 'dd/mm/yyyy', // กำหนดรูปแบบวันที่
                                autoclose: true,      // ปิด datepicker เมื่อเลือกวันที่
                                todayHighlight: true  // ไฮไลต์วันที่ปัจจุบัน
                            });
                            createNewRoomInputs()
                    },
                    error: function(error) {
                        document.getElementById('loadingOverlay').style.display = 'none';
                        Swal.fire('เกิดข้อผิดพลาด', '', 'error');
                        console.error('เกิดข้อผิดพลาด:', error);
                    }
            });
            
        });
    });
    
    if (typeof savedDates === "undefined") {
        var savedDates = {};
    }

    // เก็บค่าทุกครั้งที่พิมพ์หรือเลือกจาก datepicker
    $(document).on("change changeDate", ".date_data", function() {
        rememberDates();
    });

    // เก็บค่า สำหรับ input selected
    function rememberDates() {
        savedDates = {}; // เคลียร์ของเก่าก่อน (ถ้าต้องการให้ sync ทั้งหมดใหม่)

        $(".date_data").each(function() {
            let id = $(this).attr("id");
            savedDates[id] = $(this).val();
        });
        console.log(savedDates);
    }

    // restore ค่าที่เคยเก็บ สำหรับ input ที่มีอยู่แล้ว
    let restoring = false;

    function restoreDates() {
        restoring = true;
        $(".date_data").each(function() {
            let id = $(this).attr("id");
            let val = savedDates[id];
            if (!val) return;

            if ($(this).hasClass('datepicker')) {
                let parts = val.split('/');
                if (parts.length === 3) {
                    let day = parseInt(parts[0], 10);
                    let month = parseInt(parts[1], 10) - 1;
                    let year = parseInt(parts[2], 10);
                    setTimeout(() => {
                        $(this).datepicker('setDate', new Date(year, month, day));
                        $(this).val(val);
                    }, 0);
                }
            } else {
                this.value = val; // period
            }
        });
        restoring = false;
    }
    
    function room_selected() {
        document.getElementById('loadingOverlay').style.display = 'flex';
            $.ajax({
            url: '/room/selected', // เปลี่ยน URL เป็นจุดหมายที่ต้องการ
            type: 'get',
            data: $('#reserve_one_room .room-selected:checked').serialize(),
            success: function(response) {
                    document.getElementById('loadingOverlay').style.display = 'none';
                    $("#room-selected").html(response);
                    
                    $('.datepicker').datepicker({
                        format: 'dd/mm/yyyy', // กำหนดรูปแบบวันที่
                        autoclose: true,      // ปิด datepicker เมื่อเลือกวันที่
                        todayHighlight: true  // ไฮไลต์วันที่ปัจจุบัน
                    });
                    // Swal.fire('เพิ่มการจองเรียบร้อยแล้ว', '', 'success');
                    // $('#addserviceModal').modal('hide');
                    // setTimeout(function() {
                    //   location.reload();
                    // }, 4000);
            },
            error: function(error) {
                document.getElementById('loadingOverlay').style.display = 'none';
                Swal.fire('เกิดข้อผิดพลาด', '', 'error');
                console.error('เกิดข้อผิดพลาด:', error);
            }
        });
    };

    // ตัวอย่าง: ถ้า HTML ถูกสร้างใหม่
    function createNewRoomInputs() {
        // ...โค้ดสร้าง input ใหม่...
        
        // restore ค่าวันที่เดิม
        restoreDates();
    }
    
        function get_room_rental_reservation(id){ // Show form ชำระค่าจอง หลายห้อง
            if(id == 'no'){
                $("#room-rental-reservation").html('');
                $('#submit_reservation_form_all').prop('disabled', true);
                return false;
            }
            $.ajax({
                type: "GET",
                url: "{{ $page_url }}/get-room-rental-reservation/"+id,
                success: function(data) {

                    $("#room-rental-reservation").html(data);
                    $('#submit_reservation_form_all').prop('disabled', false);

                }
            });
        }
        
        $('#reserve_one_room').on('submit', function(event) {  // อันนี้คือ เพิ่มการจอง
            // alert(12);
            event.preventDefault(); // ป้องกันการส่งฟอร์มปกติ
            if(!this.checkValidity()) {
                // ถ้าฟอร์มไม่ถูกต้อง
                this.reportValidity();
                return console.log('ฟอร์มไม่ถูกต้อง');
                
            }
            
            const selectChannel = document.querySelector('input[name="select_channel"]:checked').value;
            const deposit = $('#deposit').val();
            if(deposit == 0){
                return Swal.fire('! โปรดกรอกค่ามัดจำ', '', 'warning');
            }
            if ($(".date_data").length == 0) { 
                // ไม่พบ input
                return Swal.fire('! โปรดเลือกห้องเช่า', '', 'warning');
            }
            var url_reserve = '/room';
            // return alert(bookingType);
            if(bookingType == 'day'){
                var url_reserve = '/room/day-check-in';
            }

            // return alert(123);
            Swal.fire({
                title: 'ยืนยันการดำเนินการ?',
                text: 'คุณต้องการเพิ่ม การจอง หรือไม่?',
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
                    document.getElementById('loadingOverlay').style.display = 'flex';

                    // แผงเลือกห้องที่ซ่อนอยู่ใช้ name ซ้ำกับแผงที่ใช้งานจริง (room[5][end_stay_date] ฯลฯ)
                    // PHP จะเอาค่าตัวท้ายไปใช้ → ปิดช่องของแผงที่ซ่อนไว้ก่อนสร้าง FormData แล้วค่อยเปิดคืน
                    var $offFields = $('.selectForm1:hidden, .selectForm2:hidden')
                                        .find('input, select, textarea')
                                        .not(':disabled')
                                        .prop('disabled', true);
                    var reserveFormData = new FormData(document.getElementById('reserve_one_room')); // FormData เพื่อแนบรูปบัตรประชาชนได้
                    $offFields.prop('disabled', false);

                    $.ajax({
                        url: url_reserve, // เปลี่ยน URL เป็นจุดหมายที่ต้องการ
                        type: 'POST',
                        data: reserveFormData,
                        processData: false,
                        contentType: false,
                        success: function(response) {
                            document.getElementById('loadingOverlay').style.display = 'none';
                            if(response.message == null){

                                $('#reserve_one_room').css('opacity', '0.7');
                                $('#reserve_one_room').css('pointer-events', 'none');
                                
                                // แสดง Swal ผลการจอง — เปิดใหม่อีกครั้งหลังปิด print dialog เพื่อให้ Swal "ยังอยู่เหมือนเดิม"
                                (function showReserveResult(){
                                    var cancelButtonText = (Array.isArray(response) && response.length > 1) ? "ผังห้อง" : "รายละเอียดการจอง";
                                    Swal.fire({
                                        title: 'เพิ่มการจองเรียบร้อยแล้ว',
                                        text: 'คุณต้องการปริ้นใบเสร็จหรือไม่?',
                                        icon: 'success',
                                        showCancelButton: true,
                                        confirmButtonText: 'พิมพ์ใบเสร็จ',
                                        cancelButtonText: cancelButtonText,
                                    }).then((result) => {
                                        if (result.isConfirmed) {
                                            // พิมพ์ใบเสร็จ → หลังปิด print dialog ค่อยเปิด Swal เดิมขึ้นมาอีกครั้ง
                                            document.getElementById('loadingOverlay').style.display = 'flex';
                                            const receiptIds = response.map(item => item.receipt_id).join(',');
                                            printPdf(receiptIds, showReserveResult);
                                        } else {
                                            // ไม่พิมพ์ / Swal หาย → ไปหน้ารายละเอียดการจอง (หรือผังห้องถ้าหลายรายการ)
                                            document.getElementById('loadingOverlay').style.display = 'flex';
                                            if (Array.isArray(response) && response.length > 1) {
                                                return window.location.href = '/room';
                                            }
                                            window.location.href = '/room/check-in-detail/'+response[0].occupancy_id;
                                        }
                                    });
                                })();
                            }else{
                                Swal.fire({ html: `<div style="color:red; font-size: 20px;">${response.message}</div>`, icon: 'error'} );
                            }
                        },
                        error: function (xhr) {
                            document.getElementById('loadingOverlay').style.display = 'none';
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
        
        $('#reservation_form_all').on('submit', function(event) {
            // alert(34);
            event.preventDefault(); // ป้องกันการส่งฟอร์มปกติ

            if (!this.checkValidity()) {
                this.reportValidity();
                return console.log('ฟอร์มไม่ถูกต้อง');
            }

            Swal.fire({
                title: 'ยืนยันการดำเนินการ?',
                text: 'คุณต้องการ ชำระเงิน ค่าจองห้อง หรือไม่?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'ตกลง',
                cancelButtonText: 'ยกเลิก',
                showDenyButton: false,
                didOpen: () => {
                    Swal.getConfirmButton().focus();
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    // ใช้ FormData แทน serialize เพื่อส่งไฟล์ได้
                    let form = document.getElementById('reservation_form_all');
                    let formData = new FormData(form);
                    formData.append('_token', '{{ csrf_token() }}'); // สำหรับ Laravel CSRF
                    document.getElementById('loadingOverlay').style.display = 'flex';

                    $.ajax({
                        url: '{{$page_url}}/receipt/all',
                        type: 'POST',
                        data: formData,
                        contentType: false, // ต้องมีเพื่อให้ส่ง multipart/form-data ได้
                        processData: false,
                        success: function(response) {
                            document.getElementById('loadingOverlay').style.display = 'none';
                            // if (response == true) {
                            
                                var modalEl = document.getElementById('roomRentalReservation');
                                var modalInstance = bootstrap.Modal.getInstance(modalEl); // <-- ดึง instance ที่เปิดอยู่
                                if (modalInstance) {
                                    modalInstance.hide(); // <-- ซ่อน modal ที่เปิดอยู่จริง
                                }
                                
                                Swal.fire('ชำระค่าจองเรียบร้อยแล้ว', '', 'success').then((result) => {
                                    printPdf(response)
                                    // window.location.href = '/room';
                                    // location.reload();
                                });
                            // }
                        },
                        error: function (xhr) {
                            document.getElementById('loadingOverlay').style.display = 'none';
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
                }
            });
        });
        
        function printPdf(id, onDone) {
            $.ajax({
                url: '/pdf/receipt_all_download/'+id,
                type: 'GET',
                success: function(response) {
                    // เปิดหน้าพิมพ์ผ่าน iframe (เหมือนเดิม)
                    function openPrint() {
                        const iframe = document.getElementById('print-iframe');
                        const doc = iframe.contentWindow.document;
                        doc.open();
                        doc.write(response.html);
                        doc.close();

                        // รอโหลดก่อนค่อยพิมพ์
                        iframe.onload = function () {
                            // เมื่อปิด print dialog (พิมพ์/ยกเลิกก็ได้) → เรียก callback
                            if (typeof onDone === 'function') {
                                iframe.contentWindow.onafterprint = function () { onDone(); };
                            }
                            iframe.contentWindow.focus();
                            iframe.contentWindow.print();
                        };
                        document.getElementById('loadingOverlay').style.display = 'none';
                    }

                    // ยกเลิกการดาวน์โหลดไฟล์ PDF อัตโนมัติ (downloadReceiptPdf) — เปิดหน้าพิมพ์อย่างเดียว
                    openPrint();

                },
                error: function(xhr) {
                    document.getElementById('loadingOverlay').style.display = 'none';
                    alert('เกิดข้อผิดพลาด');
                    console.error(xhr.responseText);
                    if (typeof onDone === 'function') onDone(); // กัน flow ค้างถ้าโหลด PDF ไม่สำเร็จ
                }
            });
        }
</script>
































































{{-- <style>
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
  </style> --}}
  