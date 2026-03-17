<!doctype html>

<html lang="en" class="light-style layout-navbar-fixed layout-menu-fixed layout-compact" dir="ltr"
    data-theme="theme-default" data-assets-path="assets/" data-template="vertical-menu-template">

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
</style>
<body>
    <!-- Layout wrapper -->
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            <!-- Menu -->
            @include('layout/inc_sidemenu')
            <!-- / Menu -->

            <!-- Layout container -->
            <div class="layout-page">
                <!-- Navbar -->

                @include('layout/inc_topmenu')

                <!-- / Navbar -->

                <!-- Content wrapper -->
                <div class="content-wrapper">
                    <!-- Content -->

                    <div class="container-xxl flex-grow-1 container-p-y">
                        <div class="row ">
                            <div class="col-sm-12">
                                <div class="card mb-3">
                                    <div class="card-header">
                                        <div class="col-sm-12">
                                            <h4 class="mb-0">
                                                <i class="tf-icons ti ti-sitemap text-main ti-xl me-2"></i>
                                                เข้าพัก รายวัน
                                            </h4>
                                        </div>
                                </div>
                                 <div class="card-body">
                                    <div class="tab-content p-0" id="pills-tabContent">
                                    <form id="walk_in_one_room">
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
                                                }
                                                @endphp
                                                <div class="row g-3 p-2">
                                                        {{-- <div class="col-sm-3">
                                                            <button type="button" class="btn btn-info" onclick="window.location.href='/room/reserve/{{ $room_id }}'">
                                                                <i class="fas fa-sync-alt me-2"></i>เปลี่ยนเป็นจองรายเดือน
                                                            </button>
                                                        </div>
                                            
                                                    @if($room_id)
                                                        <div class="col-sm-9 text-end">
                                                            <button type="button" class="btn btn-success" onclick="window.location.href='/room/walk-in-day/{{ $room_id }}'">
                                                                <i class="fa-solid fa-right-to-bracket me-2"></i>เปลี่ยนเป็นเข้าพัก รายวัน
                                                            </button>
                                                        </div>
                                                    @endif --}}
                                                    
                                                </div>
                                                <div class="m-2" style="border: 1px solid #dbdbdb;border-radius: 5px;">
                                                    <h5 class="border-bottom p-2" style="background-color: rgb(255, 248, 237);;">
                                                        <i class="tf-icons ti ti-user text-main" style="font-size: 25px;vertical-align: baseline;"></i>
                                                        ข้อมูลส่วนตัว
                                                    </h5>
                                                    <div class="row g-3 p-4 pt-1">
                                                        <input name="booking_type" type="hidden" id="booking_type_2" value="day">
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
                                                        <div class="col-sm-2">
                                                            <label for="exampleFormControlSelect1" class="form-label">คำนำหน้า</label>
                                                            <select name="prefix" class="form-select" id="exampleFormControlSelect1"
                                                                aria-label="Default select example">
                                                                <option value="บริษัท" selected>บริษัท</option>
                                                                <option value="นาย">นาย</option>
                                                                <option value="นางสาว">นางสาว</option>
                                                                <option value="นาง">นาง</option>
                                                            </select>
                                                        </div>
                                                        <div class="col-sm-5">
                                                            <label for="exampleFormControlInput1" class="form-label">ชื่อจริง</label><span class="text-danger">*</span>
                                                            <input type="text" name="name" class="form-control" id="exampleFormControlInput1" placeholder="ชื่อจริง" value="{{ $thaiNames[array_rand($thaiNames)] }}" required />
                                                        </div>
                                                        <div class="col-sm-5">
                                                            <label for="exampleFormControlInput2" class="form-label">นามสกุล</label>
                                                            <input type="text" name="surname" class="form-control" id="exampleFormControlInput2" placeholder="ชื่อจริง" value="{{ $thaiSurnames[array_rand($thaiSurnames)] }}" />
                                                        </div>
                                                        <div class="col-sm-6">
                                                            <label for="exampleFormControlInput3" class="form-label">เบอร์โทรศัพท์ (ตัวอย่าง. 0815578945)</label><span class="text-danger">*</span>
                                                            <input type="text" name="phone" class="form-control" id="exampleFormControlInput3" placeholder="เบอร์โทรศัพท์ (ตัวอย่าง. 0815578945)" value="{{ @$t_phone }}" oninput="this.value=this.value.slice(0,10);" required />
                                                        </div>
                                                        <div class="col-sm-6">
                                                            <label for="exampleFormControlInput4" class="form-label">เลขบัตรประชาชน/Passport</label><span class="text-danger">*</span>
                                                            <input type="text" name="id_card_number" class="form-control" id="exampleFormControlInput4" placeholder="เลขบัตรประชาชน/Passport" value="{{ @$t_id_code_number }}" oninput="this.value=this.value.slice(0,13);" required />
                                                        </div>
                                                        <div class="col-sm-12">
                                                            <label for="exampleFormControlInput5" class="form-label">ที่อยู่ตามสำเนาทะเบียนบ้าน</label>
                                                            <input type="text" name="address" class="form-control" id="exampleFormControlInput5" placeholder="เลขที่ ซอย ถนน อาคาร ห้องเลขที่ หรือหมู่บ้าน"/>
                                                        </div>
                                                        <div class="col-sm-4">
                                                            <label>เลือกจังหวัด</label>
                                                            <select name="ref_province_id" id="select2Basic" class="">
                                                                <option selected disabled hidden value="">เลือกจังหวัด</option>
                                                                @foreach ($province as $pro)
                                                                    <option value="{{ $pro->id }}">{{ $pro->name_in_thai }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                        <div class="col-sm-4">
                                                            <label>เลือกอำเภอ</label>
                                                            <select name="ref_district_id" id="select2District99" class="">
                                                                <option selected disabled hidden value="">เลือกอำเภอ</option>
                                                                {{-- @foreach ($district as $dis)
                                                                    <option value="{{ $dis->id }}">{{ $dis->name_in_thai }}</option>
                                                                @endforeach --}}
                                                            </select>
                                                        </div>
                                                        <div class="col-sm-4">
                                                            <label>เลือกตำบล</label>
                                                            <select name="ref_subdistrict_id" id="select2Subdistrict" class="">
                                                                <option selected disabled hidden value="">เลือกตำบล</option>
                                                                {{-- @foreach ($subdistrict as $sub_dis)
                                                                    <option value="{{ $sub_dis->id }}">{{ $sub_dis->name_in_thai }}</option>
                                                                @endforeach --}}
                                                            </select>
                                                        </div>
                                                        <div class="col-sm-6">
                                                            <label for="zipcode" class="form-label">รหัสไปรษณีย์</label>
                                                            <input type="number" name="zipcode" class="form-control" id="zipcode" placeholder="รหัสไปรษณีย์"/>
                                                        </div>
                                                        <div class="col-sm-6">
                                                            <label for="booking_date" class="form-label">วันที่จอง</label>
                                                            <input type="text" name="booking_date" class="form-control datepicker" id="booking_date" placeholder="วัน/เดือน/ปี" required value="{{ date('d/m/Y') }}"/>
                                                        </div>
                                                        <div class="col-sm-6">
                                                            <label for="exampleFormControlInput12" class="form-label">ช่องทางการจอง</label>
                                                            {{-- <input type="text" name="booking_channel" class="form-control" id="exampleFormControlInput12" placeholder="ช่องทางการจอง" value="จองโดยตรงกับที่พัก" /> --}}
                                                            
                                                            <select name="booking_channel" id="booking_channel" class="form-control" required>
                                                                <option value="Walk-in">Walk-in</option>
                                                                <option value="Agents">Agents</option>
                                                                <option value="Expedia.com">Expedia.com</option>
                                                                <option value="Agoda.com">Agoda.com</option>
                                                                <option value="Air B&B">Air B&B</option>
                                                                <option value="Direct booking">Direct booking</option>
                                                            </select>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="m-2 mt-4" style="border: 1px solid #dbdbdb;border-radius: 5px;">
                                                    <h5 class="border-bottom p-2" style="background-color: rgb(255, 248, 237);">
                                                        <i class="tf-icons ti ti-browser-plus text-main" style="font-size: 25px;vertical-align: baseline;"></i>
                                                        รายการห้อง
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
                                                                        <option value="{{ $op->id }}">{{ $op->name }}</option>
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
                                                                                                    <input name="buildings[{{ $build->id }}][{{ $floor->id }}][]" value="{{ $room->id }}" class="form-check-input room-selected buildings-{{ $build->id }} floors-{{ $floor->id }}" type="checkbox" id="{{ $room->id }}" onchange="room_selected()"
                                                                                                    {{-- @if ($room->status != 0)
                                                                                                        disabled
                                                                                                    @endif --}}
                                                                                                    />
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
                                                        

                                                        <div class="col-sm-12 ms-4 selectForm1">
                                                            <div id="room-selected1">
                                                                @include('room/selected')
                                                            </div>
                                                            <div class="row p-4" id="deposit-list">
                                                                <div class="col-md-6">
                                                                    <label class="form-label">รายการเงินประกัน <span class="text-danger">*</span></label>
                                                                    <input type="text" name="deposit[0][title]" class="form-control" placeholder="เช่น เงินประกันคีย์การ์ด" required />
                                                                </div>
                                                                <div class="col-md-4">
                                                                    <label class="form-label">จำนวนเงิน (บาท) <span class="text-danger">*</span></label>
                                                                    <input type="number" name="deposit[0][security_deposit]" class="form-control deposit_price" id="deposit_price" placeholder="จำนวนเงิน (บาท)" required oninput="calculateTotal()"/>
                                                                </div>
                                                                <div class="col-md-12 deposit-item mb-2">
                                                                </div>

                                                            </div>
                                                                <div class="col-sm-11 text-end mb-3">
                                                                    <button type="button" id="add_expenses" class="btn btn-sm btn-warning">
                                                                        <i class="ti ti-plus"></i> เพิ่มรายการเงินประกัน
                                                                    </button>
                                                                </div>
                                                                <!-- ปุ่มเพิ่มรายการ -->
                                                        </div>

                                                    </div>
                                                </div>
                                                <div class="m-2 mt-4" style="border: 1px solid #dbdbdb;border-radius: 5px;">
                                                    <h5 class="border-bottom p-2" style="background-color: rgb(255, 248, 237);">
                                                        <i class="tf-icons ti ti-device-ipad-dollar text-main" style="font-size: 25px;vertical-align: baseline;"></i>
                                                        รายละเอียดการชำระเงิน
                                                    </h5>
                                                    <div class="row g-3 p-4 pt-1">
                                                        {{-- <div class="col-sm-3 reserve_month">
                                                            <label for="exampleFormControlInput30" class="form-label">ค่ามัดจำ (บาท)</label><span class="text-danger">*</span>
                                                            <input type="number" name="deposit" class="form-control" id="exampleFormControlInput30" placeholder="ค่ามัดจำ (บาท)" value="0" required />
                                                        </div> --}}
                                                        <div class="col-sm-3 reserve_day">
                                                            <label for="grand_total" class="form-label">ค่าเช่าห้องรวม (บาท)</label><span class="text-danger">*</span>
                                                            <input type="text" name="rent_room_day" class="form-control" id="grand_total" placeholder="ค่าเช่าห้องรวม (บาท)" value="0" readonly required />
                                                        </div>
                                                        <div class="col-sm-12">
                                                        
                                                        {{-- <div id="paymentChanel_Res2"> --}}
                                                            <div class="col-sm-6 mb-2">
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
                                                            <div class="col-sm-3 mb-2">
                                                                <label for="transfer_time">เวลาโอนเงิน</label>
                                                                <input type="time" name="transfer_time" class="form-control" placeholder="" id="transfer_time" autocomplete="off"/>
                                                            </div>
                                                            {{-- <div class="col-sm-6 mb-2">
                                                                <label for="payment_date2">วันที่โอนเงิน</label><span class="text-danger"> *</span>
                                                                <input type="text" name="payment_date2" class="form-control" placeholder="" id="payment_date2" autocomplete="off" value="{{date('d/m/Y')}}" required/>
                                                            </div> --}}
                                                            <div class="col-sm-10 mt-3">
                                                                <label for="evidence_of_money_transfer">แนบหลักฐานการโอน</label>
                                                                <input type="file" name="evidence_of_money_transfer" class="form-control mb-2" id="evidence_of_money_transfer" accept="image/*">
                                                                <div class="preview-container">
                                                                    <img id="preview1" src="" alt="Preview 1" style="display: none; width:30%">
                                                                </div>
                                                                
                                                            </div>
                                                        </div>

                                                        <div class="col-sm-11 mt-3">
                                                            <input name="payment_channel" class="form-check-input me-1 reservation_payment_channel" type="radio" id="defaultRadioqq3" value="3"> 
                                                            <label class="form-check-label" for="defaultRadioqq3"> บัตรเครดิต </label>
                                                        </div>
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
                                                        {{-- /////////// --}}
                                                    </div>
                                                </div>
                                                <div class="modal-footer rounded-0 justify-content-center">
                                                    {{-- <button type="button" class="btn btn-label-secondary me-2">ปิด</button> --}}
                                                    <button type="submit" class="btn btn-main">บันทึก</button>
                                                </div>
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

    {{-- <div class="modal fade modalHeadDecor" id="roomRentalReservation" tabindex="-1" aria-hidden="true">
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
                        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">ปิด</button>
                        <button type="submit" id="submit_reservation_form_all" class="btn btn-main" disabled>บันทึก</button>
                    </div>
                </form>
            </div>
        </div>
    </div> --}}
</html>
<iframe id="print-iframe" style="display: none;"></iframe>
<script>
    var bookingType = 'day';
    reserve_day_month(bookingType);
    function reserve_day_month(i){
        bookingType = i;
        if(i == 'day'){
            $('.reserve_month').css('display', 'none');
            $('.reserve_day').css('display', 'block');
        }else{
            $('.reserve_month').css('display', 'block');
            $('.reserve_day').css('display', 'none');
        }
    }

                                                    $(document).ready(function () {
                                                        let depositIndex = 1;
                                                        let discount_otherIndex = 1;
                                                        // กดเพิ่มรายการเงินประกันใหม่
                                                        $('#add_expenses').on('click', function () {

                                                            const html = `
                                                                <div class="col-md-12 deposit-item mb-2">
                                                                <div class="row">
                                                                    <div class="col-md-6">
                                                                    <label class="form-label">รายการเงินประกัน</label>
                                                                    <input type="text" name="deposit[${depositIndex}][title]" class="form-control" placeholder="เช่น เงินประกันคีย์การ์ด" required />
                                                                    </div>
                                                                    <div class="col-md-4">
                                                                    <label class="form-label">จำนวนเงิน (บาท)</label>
                                                                    <input type="number" name="deposit[${depositIndex}][security_deposit]" class="form-control deposit_price" value="0" required oninput="calculateTotal()" />
                                                                    </div>
                                                                    <div class="col-md-2 d-flex align-items-end">
                                                                    <button type="button" class="btn btn-label-danger waves-effect btn-sm remove-expense">
                                                                        ลบ
                                                                    </button>
                                                                    </div>
                                                                </div>
                                                                </div>
                                                            `;
                                                            $('#deposit-list').append(html);
                                                                depositIndex++;
                                                            });
                                                            // กดลบ
                                                            $('#deposit-list').on('click', '.remove-expense', function () {
                                                                $(this).closest('.deposit-item').remove();
                                                            });

                                                    });
    $('.reservation_payment_channel').on('change', function() {
        const paymentChannel = $('.reservation_payment_channel:checked').val();

        if (paymentChannel === '2') {
            // แสดงช่องโอนเงิน
            $('#paymentChanel_Res').show();
            $('#paymentChanel_Res2').hide();

            // ใส่ required
            $('#ref_bank_id').attr('required', true);
            $('#payment_date2').attr('required', true);
        } else {
            // แสดงช่องเงินสด
            $('#paymentChanel_Res').hide();
            $('#paymentChanel_Res2').show();

            // เอา required ออก
            $('#ref_bank_id').removeAttr('required');
            $('#payment_date2').removeAttr('required');
        }
    });
                                                    
    // ให้รันตอนโหลดหน้าด้วย (กรณีมีค่า checked อยู่แล้ว)
    $(document).ready(function() {
        $('.reservation_payment_channel:checked').trigger('change');
    });
    toggleSelectFields();
    function toggleSelectFields() {
        document.getElementById('loadingOverlay').style.display = 'flex';
        const selectChannel = document.querySelector('input[name="select_channel"]:checked').value;
        const selectForm = document.getElementById('selectForm');
        // const selectForm2 = document.querySelector('.selectForm2');
        // หากเลือก โอนเงิน (value=2) ให้แสดงฟอร์มเพิ่ม
        setTimeout(() => {
            
            if (selectChannel == '1') {
                selectForm.style.display = 'block';
                $('.selectForm1').show();
                $('.selectForm2').hide();
                $('#ref_bank_id').attr('required', true);
                $('#select_date2').attr('required', true);
                $('.room-selected').prop('checked', false);
                room_selected(); // เรียกฟังก์ชันที่คุณมีอยู่เดิม
                // tomAllRooms.clear(true);
                document.getElementById('loadingOverlay').style.display = 'none';
                
            } else {
                selectForm.style.display = 'none';
                $('.selectForm1').hide();
                $('.selectForm2').show();
                $('#ref_bank_id').removeAttr('required');
                $('#select_date2').removeAttr('required')
                $('#selectAllRooms').val([]).change();
                tomAllRooms.clear(true);
                document.getElementById('loadingOverlay').style.display = 'none';
                // selected()
            }
        }, 100);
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
</script>
    
{{-- @if($room_id) --}}
<script>
    selected()
</script>
{{-- @endif --}}

<script>
    // $(document).ready(function() {
        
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
                        allowEmptyOption: true,
                        sortField: { field: "text", direction: "asc" }
                    });

        tomDistrict = new TomSelect("#select2District99", {
                        create: false,
                        maxItems: 1,
                        allowEmptyOption: true,
                        sortField: { field: "text", direction: "asc" }
                    });

        tomSubdistrict = new TomSelect("#select2Subdistrict", {
                        create: false,
                        maxItems: 1,
                        allowEmptyOption: true,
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
                            allowEmptyOption: true,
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
                            allowEmptyOption: true,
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
    // });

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

    function restoreDates() { // restore ค่าที่เคยเก็บ สำหรับ input ที่มีอยู่แล้ว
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
            data: $('#walk_in_one_room .room-selected:checked').serialize(),
            success: function(response) {
                    document.getElementById('loadingOverlay').style.display = 'none';
                    $("#room-selected").html(response);
                    
                    $('.datepicker').datepicker({
                        format: 'dd/mm/yyyy', // กำหนดรูปแบบวันที่
                        autoclose: true,      // ปิด datepicker เมื่อเลือกวันที่
                        todayHighlight: true  // ไฮไลต์วันที่ปัจจุบัน
                    });
                    restoreDates();
                    // Swal.fire('เพิ่มการเข้าพักเรียบร้อยแล้ว', '', 'success');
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
    
        function get_room_rental_reservation(id){ // Show form ชำระค่าเข้าพัก หลายห้อง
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
        
        $('#walk_in_one_room').on('submit', function(event) {  // อันนี้คือ เพิ่มการเข้าพัก
            event.preventDefault(); // ป้องกันการส่งฟอร์มปกติ
            if(!this.checkValidity()) {
                // ถ้าฟอร์มไม่ถูกต้อง
                this.reportValidity();
                return console.log('ฟอร์มไม่ถูกต้อง');
                
            }
            const selectChannel = document.querySelector('input[name="select_channel"]:checked').value;

            if ($(".date_data").length == 0) { 
                // ไม่พบ input
                return Swal.fire('! โปรดเลือกห้องเช่า', '', 'warning');
            }
            // var url_reserve = '/room';
            // // return alert(bookingType);
            // if(bookingType == 'day'){
            //     var url_reserve = '/room/day-reserve';
            // }

            // return alert(url_reserve);
            Swal.fire({
                title: 'ยืนยันการดำเนินการ?',
                text: 'คุณต้องการเพิ่ม การเข้าพัก หรือไม่?',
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
                    $.ajax({
                        url: '/room/day-walk-in', // เปลี่ยน URL เป็นจุดหมายที่ต้องการ
                        type: 'POST',
                        data: $(this).serialize(),
                        success: function(response) {
                                document.getElementById('loadingOverlay').style.display = 'none';
                            if(response.message == null){

                                // var modalEl = document.getElementById('reserveOneRoomModal');
                                // var modalInstance = bootstrap.Modal.getInstance(modalEl); // <-- ดึง instance ที่เปิดอยู่
                                // if (modalInstance) {
                                //     modalInstance.hide(); // <-- ซ่อน modal ที่เปิดอยู่จริง
                                // }
                                // $('#insertRenter').modal('hide');

                                // 
                                // $('#roomRentalReservation').modal('show');
                                // $('input, select, textarea, button').prop('disabled', true);
                                $('#walk_in_one_room').css('opacity', '0.7');
                                $('#walk_in_one_room').css('pointer-events', 'none');
                                
    
                                // get_room_rental_reservation(response);
                                // 

                                // $('#walk_in_one_room')[0].reset();
                                // loadData(page);
                                // summary();
                                // Swal.fire('เพิ่มการเข้าพักเรียบร้อยแล้ว', '', 'success');

                                var cancelButtonText = "รายละเอียดการเข้าพัก";

                                if (Array.isArray(response) && response.length > 1) {
                                    // มีหลายรายการ (>1)
                                    cancelButtonText = "ผังห้อง";
                                }
                                Swal.fire({
                                    title: 'เพิ่มการเข้าพักเรียบร้อยแล้ว',
                                    text: 'คุณต้องการปริ้นใบเสร็จหรือไม่?',
                                    icon: 'success',
                                    showCancelButton: true,
                                    confirmButtonText: 'พิมพ์ใบเสร็จ',
                                    cancelButtonText: cancelButtonText,
                                }).then((result) => {
                                    document.getElementById('loadingOverlay').style.display = 'flex';
                                    if (result.isConfirmed) {
                                        // ผู้ใช้เลือกปริ้น
                                        const receiptIds = response.map(item => item.receipt_id).join(',');
                                        printPdf(receiptIds);
                                    } else {
                                        // ผู้ใช้เลือกไม่ปริ้น
                                        // ทำอย่างอื่นที่ต้องการ เช่น รีเฟรชหน้า หรือปิด modal
                                        
                                        if (Array.isArray(response) && response.length > 1) {
                                            // มีหลายรายการ (>1)
                                            return window.location.href = '/room';
                                        }
                                        window.location.href = '/room/check-in-detail/'+response[0].occupancy_id;
                                    }

                                });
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
            event.preventDefault(); // ป้องกันการส่งฟอร์มปกติ

            if (!this.checkValidity()) {
                this.reportValidity();
                return console.log('ฟอร์มไม่ถูกต้อง');
            }

            Swal.fire({
                title: 'ยืนยันการดำเนินการ?',
                text: 'คุณต้องการ ชำระเงิน ค่าเข้าพักห้อง หรือไม่?',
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
                                
                                Swal.fire('ชำระค่าเข้าพักเรียบร้อยแล้ว', '', 'success').then((result) => {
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
        
        function printPdf(id) {
            $.ajax({
                url: '/pdf/receipt_all/'+id,
                type: 'GET',
                success: function(response) {
                    
                    const link = document.createElement('a');
                    link.href = response.file_url; // ไฟล์ PDF ใน public
                    link.download = response.file_name; // ชื่อไฟล์ที่ดาวน์โหลด
                    link.click();

                    const iframe = document.getElementById('print-iframe');
                    const doc = iframe.contentWindow.document;
                    doc.open();
                    doc.write(response.html);
                    doc.close();

                    // รอโหลดก่อนค่อยพิมพ์
                    iframe.onload = function () {
                        iframe.contentWindow.focus();
                        iframe.contentWindow.print();
                    };
                    document.getElementById('loadingOverlay').style.display = 'none';

                },
                error: function(xhr) {
                    alert('เกิดข้อผิดพลาด');
                    console.error(xhr.responseText);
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
  