<!doctype html>

<html lang="en" class="light-style layout-navbar-fixed layout-menu-fixed layout-compact" dir="ltr"
    data-theme="theme-default" data-assets-path="assets/" data-template="horizontal-menu-template">

<head>
    @include('layout/inc_header')
    <title>Dashboard - CRM | Vuexy - Bootstrap Admin Template</title>
</head>
<style>
    .new_box .col-md-6 {
        padding: 5px 12px;
    }
    .table th {
        font-size: 15px;
        font-weight: bold;
    }
    .table td {
        padding-top: 14px;
        padding-bottom: 14px;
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

<link rel="stylesheet" href="assets/vendor/libs/select2/select2.css" />
<link rel="stylesheet" href="assets/vendor/libs/bootstrap-select/bootstrap-select.css" />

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
                                <div class="card mb-3">
                                    <div class="card-header">
                                        <div class="row g-3 justify-content-between">
                                            <div class="col-sm-12">
                                                <h4 class="mb-0">
                                                    <i class="tf-icons ti ti-calculator text-main ti-xl" style="margin-right: 10px;"></i>
                                                    รายรับ-รายจ่าย
                                                </h4>
                                            </div>
                                        </div>
                                </div>
                                    <div class="row border-bottom border-light p-3">

                                        <div class="row" id="summary">
                                            
                                        </div>

                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="input-group input-group-merge">
                                                    <span class="input-group-text" id="basic-addon-search31"><i class="ti ti-search"></i></span>
                                                    <input
                                                        name="search"
                                                        type="text"
                                                        class="form-control p_search"
                                                        placeholder="ค้นหาเลขที่/รายละเอียด"
                                                        aria-label="ค้นหาเลขที่/รายละเอียด"
                                                        oninput="loadData('{{$page_url}}/datatable')"
                                                        aria-describedby="basic-addon-search31" />
                                                </div>
                                            </div>
                                            {{-- ค้นหาตามเลขห้อง --}}
                                            <div class="col-md-2">
                                                <select onchange='loadData("{{$page_url}}/datatable")' name="ref_room_id" id="select2IERoom" class="select2 form-select form-select-lg p_search" data-allow-clear="true">
                                                    <option value="all">ทุกห้อง</option>
                                                    <option value="office">รายจ่ายของ Office</option>
                                                    @foreach ($filter_rooms as $r_room)
                                                        <option value="{{ $r_room->id }}">{{ $r_room->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-2">
                                                <select onchange='loadData("{{$page_url}}/datatable")' name="ref_category_id" id="select2IEC2" class="select2 form-select form-select-lg p_search" data-allow-clear="true">
                                                    <option value="all">หมวดหมู่ทั้งหมด</option>
                                                    @foreach ($category as $cate)
                                                        <option value="{{$cate->id}}">{{$cate->name}}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-2">
                                                <select onchange='loadData("{{$page_url}}/datatable")' name="type" id="select2IE3" class="select2 form-select form-select-lg p_search" data-allow-clear="true">
                                                    <option value="all">รายรับ/รายจ่าย</option>
                                                    @if (\App\Support\Perm::allowed(\App\Support\Perm::INCOME_VIEW))<option value="1">รายรับ</option>@endif {{-- สิทธิ์ดูรายรับ 53 --}}
                                                    @if (\App\Support\Perm::allowed(\App\Support\Perm::EXPENSE_VIEW))<option value="2">รายจ่าย</option>@endif {{-- สิทธิ์ดูรายจ่าย 55 --}}
                                                </select>
                                            </div>
                                        </div>
                                    {{-- แถวปุ่ม: ซ้าย = ตั้งค่า (จัดการหมวดหมู่) / ขวา = ส่งออก + เพิ่มรายการ — flex-wrap กันปุ่มล้นตกบรรทัดแบบเละ --}}
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3 p-3">
                                        @if (\App\Support\Perm::allowed(\App\Support\Perm::INCOME_EDIT) || \App\Support\Perm::allowed(\App\Support\Perm::EXPENSE_EDIT)) {{-- จัดการหมวดหมู่ = สิทธิ์แก้ไขรายรับ 54 หรือรายจ่าย 56 --}}
                                        <button class="btn btn-outline-primary waves-effect" type="button" data-bs-toggle="modal" data-bs-target="#categoryModal">
                                            <i class="ti ti-category me-1"></i> จัดการหมวดหมู่
                                        </button>
                                        @else
                                        <span></span>
                                        @endif
                                        <div class="d-flex flex-wrap justify-content-end gap-2">
                                            <button class="btn btn-warning waves-effect waves-light" type="button" onclick="export_excel()">
                                                <i class="ti ti-upload me-1"></i> ดาวน์โหลด Excel
                                            </button>
                                            <button class="btn btn-primary waves-effect waves-light" type="button" onclick="printPdfBill()">
                                                <i class="ti ti-file-upload me-1"></i> พิมพ์ใบสรุปรายรับรายจ่าย
                                            </button>
                                            @if (\App\Support\Perm::allowed(\App\Support\Perm::EXPENSE_EDIT)) {{-- สิทธิ์แก้ไขข้อมูลรายจ่าย (56) --}}
                                            <button class="btn btn-danger waves-effect waves-light" type="button" data-bs-toggle="modal" data-bs-target="#expenses">
                                                <i class="ti ti-plus me-1"></i> เพิ่มรายจ่าย
                                            </button>
                                            @endif
                                            @if (\App\Support\Perm::allowed(\App\Support\Perm::INCOME_EDIT)) {{-- สิทธิ์แก้ไขข้อมูลรายรับ (54) --}}
                                            <button class="btn btn-info waves-effect waves-light" type="button" data-bs-toggle="modal" data-bs-target="#income">
                                                <i class="ti ti-plus me-1"></i> เพิ่มรายรับ
                                            </button>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="row mt-3">
                                        <div class="col-lg-3" style="display: none;">
                                            <div class="d-flex align-items-center mb-2 mb-md-0">
                                                <label class="">Show</label>
                                                <select onchange='loadData("{{$page_url}}/datatable")' name="limit" class="form-select ms-2 me-2 p_search" style="width:100px">
                                                    <option value="999999999">25</option>
                                                    <option value="999999999">50</option>
                                                    <option value="999999999">100</option>
                                                    <option value="999999999">200</option>
                                                </select>
                                            </div>
                                        </div>
                                        {{-- ช่วงเวลา: เลือก "เดือน" ก่อน แล้วจึงเลือกช่วง "วันที่" ได้เฉพาะภายในเดือนนั้น --}}
                                        <div class="col-md-1 mt-1" style="padding-right: unset !important;font-weight: 500;" align="right">
                                            <span style="font-size: 16px">เดือน</span>
                                        </div>
                                        <div class="col-md-2" style="padding-right: unset !important;">
                                            <input name="month" type="month" class="form-control p_search" id="ie_filter_month" value="{{ date('Y-m') }}"/>
                                        </div>
                                        <div class="col-md-1 mt-1" style="padding-right: unset !important;font-weight: 500;" align="center">
                                            <span style="font-size: 16px">ตั้งแต่</span>
                                        </div>
                                        <div class="col-md-2" style="padding-right: unset !important;">
                                            {{-- แสดง วว/ดด/ปปปป ด้วย datepicker — input type="date" แสดงรูปแบบตาม locale ของเบราว์เซอร์ (มักเป็น ดด/วว/ปปปป)
                                                 ค่าที่ส่งไป server เก็บใน hidden เป็น YYYY-MM-DD เหมือนเดิม --}}
                                            <input type="text" class="form-control ie-date-view" id="ie_filter_from_date_view" placeholder="วว/ดด/ปปปป" autocomplete="off" readonly style="background-color: #fff;"/>
                                            <input name="from_date" type="hidden" class="p_search" id="ie_filter_from_date"/>
                                        </div>
                                        <div class="col-md-1 mt-1" style="padding-right: unset !important;font-weight: 500;" align="center">
                                            <span style="font-size: 16px">ถึง</span>
                                        </div>
                                        <div class="col-md-2" style="padding-right: unset !important;">
                                            <input type="text" class="form-control ie-date-view" id="ie_filter_to_date_view" placeholder="วว/ดด/ปปปป" autocomplete="off" readonly style="background-color: #fff;"/>
                                            <input name="to_date" type="hidden" class="p_search" id="ie_filter_to_date"/>
                                        </div>
                                        {{-- แบบ Horga: ตามวันที่ได้รับเงิน (ค่าเริ่มต้น) / ตามเลขที่บิล = รายการที่ผูกบิลค่าเช่านับตามเดือนของบิล
                                             (IncomeExpensesController::applyRoomAndDateFilter) ใช้ร่วมกับตาราง สรุป Excel และใบสรุป PDF --}}
                                        <div class="col-md-3 ps-3">
                                            <select name="date_mode" id="ie_filter_date_mode" class="form-select p_search" onchange='loadData("{{$page_url}}/datatable")'>
                                                <option value="paid" selected>แสดงข้อมูลตามวันที่ได้รับเงิน</option>
                                                <option value="bill">แสดงข้อมูลตามเลขที่บิล</option>
                                            </select>
                                        </div>
                                    </div>
                                    </div>
                                        <div class="card-body px-0 pt-0">
                                            <div class="tab-content p-0" id="pills-tabContent">
                                                <div class="tab-pane fade show active" id="pills-profile" role="tabpanel"
                                                    aria-labelledby="pills-profile-tab" tabindex="0">

                                                </div>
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
        <iframe id="print-iframe" style="display: none;"></iframe>        
        <div class="layout-overlay layout-menu-toggle"></div>

        <!-- Drag Target Area To SlideIn Menu On Small Screens -->
        <div class="drag-target"></div>
    </div>
    <!--set rent Modal -->
    <div class="modal fade modalHeadDecor" id="expenses" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
            <div class="modal-content rounded-0">
                <div class="modal-header rounded-0">
                    <span class="modal-title">
                        <span class="h5" style="color: white;">เพิ่มรายจ่าย</span>
                    </span>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="insert_expenses" enctype="multipart/form-data">		
                    @csrf
                    <input type="hidden" name="type" value="2">
                <div class="modal-body">      
                    <div class="row g-3">
                        <div class="col-sm-12">
                            <label for="exampleFormControlInput1" class="form-label">รายละเอียด <span class="text-danger">*</span></label>
                            <input name="label" type="text" class="form-control" id="exampleFormControlInput1" placeholder="รายละเอียด" />
                        </div>
                        <div class="col-sm-12">
                            <label for="exampleFormControlInput2" class="form-label">จำนวนเงิน (บาท) <span class="text-danger">*</span></label>
                            <input name="amount" type="number" class="form-control" id="exampleFormControlInput2" placeholder="จำนวนเงิน (บาท)" />
                        </div>
                        <b class="text-black">ช่องทางการชำระเงิน</b>
                        {{-- จ่ายใบเดียว / แยกจ่าย 2 ใบ (จ่ายพร้อมกัน) — แยกจ่าย = กล่องใบที่ 1 (#expPayCard1 ช่องทางเดิม) / ใบที่ 2 (#expPay2)
                             IncomeExpensesController::storeSplitExpense → รายจ่าย 2 แถว + ใบเสร็จ 2 ใบ --}}
                        <input type="hidden" name="split_pay" id="exp_split_pay" value="0">
                        <div class="col-12 mt-2">
                            <div class="ie-split-mode">
                                <span class="ie-split-mode-label">รูปแบบการจ่าย</span>
                                <span class="d-inline-flex align-items-center me-4">
                                    <input class="form-check-input me-2 mt-0 exp-split-mode" type="radio" name="exp_split_mode" id="expSplitOne" value="single" checked>
                                    <label class="form-check-label" for="expSplitOne">จ่ายใบเดียว</label>
                                </span>
                                <span class="d-inline-flex align-items-center">
                                    <input class="form-check-input me-2 mt-0 exp-split-mode" type="radio" name="exp_split_mode" id="expSplitTwo" value="split">
                                    <label class="form-check-label" for="expSplitTwo">แยกจ่าย 2 ใบ (จ่ายพร้อมกัน)</label>
                                </span>
                            </div>
                            <div class="small text-muted mt-2 ms-1 exp-split-only" style="display:none;"><i class="ti ti-info-circle me-1"></i>กรอกยอดในใบที่ 1 — ใบที่ 2 = จำนวนเงินที่เหลือ</div>
                        </div>
                        <div class="col-12">
                        <div class="row g-3">
                        <div class="col-12" id="expPayCol1">
                        <div class="ie-pay-card" id="expPayCard1">
                        <div class="ie-pay-card-head c1 exp-split-only" style="display:none;"><i class="ti ti-receipt me-1"></i>ใบที่ 1</div>
                        <div class="exp-split-only mb-2" style="display:none;">
                            <label for="exp_split_amount_1" class="form-label">ยอดจ่าย (บาท) <span class="text-danger">*</span></label>
                            <input type="number" name="split_amount_1" id="exp_split_amount_1" class="form-control text-end" min="0.01" step="0.01" placeholder="0" disabled>
                            <div class="small text-muted mt-1">จำนวนเงินทั้งหมด <span class="exp-split-total">0</span> บาท</div>
                        </div>
                        <div class="col-sm-11">
                            <input name="payment_channel" class="form-check-input me-1" type="radio" id="defaultRadio1" value="1" checked>
                            <label class="form-check-label" for="defaultRadio1"> เงินสด </label>
                        </div>
                        <div class="col-sm-11">
                            <input name="payment_channel" class="form-check-input me-1" type="radio" id="defaultRadio2" value="2">
                            <label class="form-check-label" for="defaultRadio2"> โอนเงิน </label>
                        </div>
                        <!-- แสดงเมื่อเลือก โอนเงิน -->
                        <div id="expenseTransferBox" class="px-4" style="display:none;">
                            <div class="col-sm-6 mb-2">
                                <label for="expense_ref_bank_id">โอนจากบัญชีธนาคาร</label>
                                <select class="form-select" name="ref_bank_id" id="expense_ref_bank_id">
                                    @foreach ($bank as $r_bank)
                                        <option value="{{ $r_bank->id }}">{{ $r_bank->bank.' '.$r_bank->bank_account_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-sm-10 mt-3" id="expenseSlipBox">
                                <label for="expense_evidence">แนบหลักฐานการโอน / สลิปบัตรเครดิต<span class="text-danger"> *</span></label>
                                <input type="file" name="evidence_of_money_transfer[]" class="form-control mb-2" id="expense_evidence" accept="image/*" multiple>
                                <small class="text-muted d-block mb-2">เลือกได้หลายรูป (สูงสุด 10 รูป รูปละไม่เกิน 2MB)</small>
                                <div id="preview_expense_evidence" class="slip-preview-list" style="display:none;"></div>
                            </div>
                        </div>
                        <div class="col-sm-11">
                            <input name="payment_channel" class="form-check-input me-1" type="radio" id="defaultRadio3" value="3">
                            <label class="form-check-label" for="defaultRadio3"> บัตรเครดิต </label>
                        </div>
                        {{-- เลือกบัตรเครดิต → ช่องแนบสลิปถูกย้ายมาไว้ตรงนี้ --}}
                        <div id="expenseSlipCredit" class="px-4" style="display:none;"></div>
                        <div class="col-sm-11">
                            <input name="payment_channel" class="form-check-input me-1" type="radio" id="defaultRadio4" value="4">
                            <label class="form-check-label" for="defaultRadio4"> Agoda </label>
                        </div>
                        <div class="col-sm-11">
                            <input name="payment_channel" class="form-check-input me-1" type="radio" id="defaultRadio5" value="5">
                            <label class="form-check-label" for="defaultRadio5"> Expedia </label>
                        </div>
                        <div class="col-sm-11">
                            <input name="payment_channel" class="form-check-input me-1" type="radio" id="defaultRadio6" value="6">
                            <label class="form-check-label" for="defaultRadio6"> Airbnb </label>
                        </div>
                        </div>{{-- /#expPayCard1 --}}
                        </div>{{-- /#expPayCol1 --}}
                        <div class="col-md-6" id="expPay2" style="display:none;">
                            <div class="ie-pay-card is-split">
                                <div class="ie-pay-card-head c2"><i class="ti ti-receipt me-1"></i>ใบที่ 2</div>
                                <label class="form-label">ยอดจ่าย (บาท)</label>
                                <div class="form-control text-end fw-bold bg-light" id="exp_split_amount_2">-</div>
                                <div class="small text-muted mt-1">= จำนวนเงิน − ใบที่ 1</div>
                                @foreach ([1 => 'เงินสด', 2 => 'โอนเงิน', 3 => 'บัตรเครดิต', 4 => 'Agoda', 5 => 'Expedia', 6 => 'Airbnb'] as $ch_val => $ch_name)
                                    <div class="col-sm-11">
                                        <input name="payment_channel_2" class="form-check-input me-1 exp_payment_channel_2" type="radio" id="expSplitCh2_{{ $ch_val }}" value="{{ $ch_val }}" {{ $ch_val == 1 ? 'checked' : '' }} disabled>
                                        <label class="form-check-label" for="expSplitCh2_{{ $ch_val }}"> {{ $ch_name }} </label>
                                    </div>
                                @endforeach
                                <div class="px-4 mt-3" id="expPay2Detail" style="display:none;">
                                    <div class="mb-2" id="expPay2BankBox">
                                        <label for="expense_ref_bank_id_2">โอนจากบัญชีธนาคาร</label>
                                        <select class="form-select" name="ref_bank_id_2" id="expense_ref_bank_id_2" disabled>
                                            @foreach ($bank as $r_bank)
                                                <option value="{{ $r_bank->id }}">{{ $r_bank->bank.' '.$r_bank->bank_account_name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label for="expense_evidence_2">แนบหลักฐานการโอน / สลิป</label>
                                        <input type="file" name="evidence_of_money_transfer_2[]" class="form-control mb-2" id="expense_evidence_2" accept="image/*" multiple disabled>
                                    </div>
                                </div>
                            </div>
                        </div>{{-- /#expPay2 --}}
                        </div>
                        </div>
                        <div class="col-sm-12">
                            <label for="bs-datepicker-format" class="form-label">เวลา <span class="text-danger">*</span></label>
                            @php
                                date_default_timezone_set('Asia/Bangkok');
                            @endphp
                            <input name="time" type="time" class="form-control" placeholder="เวลา" value="{{ date('H:i') }}" />
                        </div>
                        <div class="col-sm-12">
                            <label for="bs-datepicker-format" class="form-label">วันที่ <span class="text-danger">*</span></label>
                            @php
                                date_default_timezone_set('Asia/Bangkok');
                            @endphp
                            <input name="date" type="text" class="form-control" id="bs-datepicker-format" placeholder="วันที่" value="{{ date('d/m/Y') }}" />
                        </div>
                        {{-- หมวดหมู่ — แสดงทุกหมวด (ตาราง categorys) ไม่แยก type เพราะหมวดรายจ่ายมีน้อย --}}
                        <div class="col-sm-12">
                            <label for="select2IE1" class="form-label">หมวดหมู่ <span class="text-danger">*</span></label>
                            <select name="ref_category_id" id="select2IE1" class="select2 form-select form-select-lg" required>
                                @foreach ($category as $cate)
                                    <option value="{{$cate->id}}" @selected($cate->name == 'ค่าบริการพิเศษ')>{{$cate->name}}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-12">
                            <label for="selectRoom" class="form-label">รายจ่ายของห้อง <span class="text-danger">*</span></label>
                            <select name="ref_room_id" id="selectRoom" class="select2 form-select form-select-lg" data-allow-clear="true">
                                <option value="0">รายจ่ายของ Office</option>
                                <option value="888888888">รายจ่าย แม่บ้าน</option>
                                <option value="999999999">รายจ่าย ช่าง</option>
                                @foreach ($room as $r)
                                        <option value="{{$r->id}}">{{$r->name}}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-6">
                            <label for="exampleFormControlInput5" class="form-label">หลักฐานการจ่ายเงิน</label>
                            <input name="proof_of_payment" class="form-control" type="file" id="exampleFormControlInput5" accept="image/*" />
                            <img id="preview_proof" src="" style="display:none; margin-top:10px; max-width:80%;" class="mx-auto">
                        </div>

                        <div class="col-sm-6">
                            <label for="exampleFormControlInput6" class="form-label">ใบสำคัญจ่าย</label>
                            <input name="payment_voucher" class="form-control" type="file" id="exampleFormControlInput6" accept="image/*" />
                            <img id="preview_voucher" src="" style="display:none; margin-top:10px; max-width:80%;" class="mx-auto">
                        </div>
                    </div>
                </div>
                {{--  --}}
                <div class="modal-footer rounded-0 justify-content-center">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">ปิด</button>
                    <button type="submit" class="btn btn-main">บันทึก</button>
                </div>
                </form>
                {{--  --}}
            </div>
        </div>
    </div>
<style>
    .slip-preview-list { flex-wrap: wrap; gap: 8px; }
    .slip-preview-list img { width: 110px; height: 110px; object-fit: cover; border: 1px solid #dbdade; border-radius: 6px; }
</style>
<script>
    // พรีวิวสลิปหลายรูป (input multiple)
    function previewImages(input, previewId) {
        const box = document.getElementById(previewId);
        box.innerHTML = '';
        const files = Array.from(input.files || []);
        files.forEach(function (file) {
            const img = document.createElement('img');
            img.src = URL.createObjectURL(file);
            img.title = file.name;
            box.appendChild(img);
        });
        box.style.display = files.length ? 'flex' : 'none';
    }

    function previewImage(input, previewId) {
        const file = input.files[0];
        const preview = document.getElementById(previewId);

        if (file) {
            const reader = new FileReader();
            reader.onload = function (e) {
                preview.src = e.target.result;
                preview.style.display = "block";
            };
            reader.readAsDataURL(file);
        } else {
            preview.src = "";
            preview.style.display = "none";
        }
    }

    document.getElementById("exampleFormControlInput5")
        .addEventListener("change", function () {
            previewImage(this, "preview_proof");
        });

    document.getElementById("exampleFormControlInput6")
        .addEventListener("change", function () {
            previewImage(this, "preview_voucher");
        });
</script>
    <!--set rent Modal -->
    <div class="modal fade modalHeadDecor" id="income" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
            <div class="modal-content rounded-0">
                <div class="modal-header rounded-0">
                    <span class="modal-title">
                        <span class="h5" style="color: white;" id="income_modal_title">เพิ่มรายรับ</span>
                    </span>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="insert_income" enctype="multipart/form-data">		
                    @csrf
                    <input type="hidden" name="type" value="1">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-sm-12">
                            <label for="exampleFormControlInput1" class="form-label">รายละเอียด <span class="text-danger">*</span></label>
                            <input name="label" type="text" class="form-control" id="exampleFormControlInput1" placeholder="รายละเอียด" required/>
                        </div>
                        {{-- <div class="col-sm-12">
                            <label for="exampleFormControlInput1" class="form-label">จำนวนเงิน (บาท) <span class="text-danger">*</span></label>
                            <input name="amount" type="text" class="form-control" id="exampleFormControlInput1" placeholder="จำนวนเงิน" />
                        </div> --}}
                        <div class="col-sm-2">
                            <label for="time" class="form-label">เวลา <span class="text-danger">*</span></label>
                            <input name="time" type="time" class="form-control" id="time" placeholder="เวลา" autocomplete="off" value="{{ date('H:i') }}" required/>
                        </div>
                        <div class="col-sm-6">
                            <label for="bs-datepicker-format-2" class="form-label">วันที่ <span class="text-danger">*</span></label>
                            <input name="date" type="text" class="form-control" id="bs-datepicker-format-2" placeholder="วันที่" autocomplete="off" value="{{ date('d/m/Y') }}" required/>
                        </div>
                        {{-- หมวดหมู่ — แสดงทุกหมวด (ตาราง categorys) --}}
                        <div class="col-sm-4">
                            <label for="selectCategoryIncome" class="form-label">หมวดหมู่ <span class="text-danger">*</span></label>
                            <select name="ref_category_id" id="selectCategoryIncome" class="select2 form-select form-select-lg" required>
                                @foreach ($category as $cate)
                                    <option value="{{$cate->id}}" @selected($cate->name == 'ค่าบริการพิเศษ')>{{$cate->name}}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-12">
                            <label for="selectRoomIncome" class="form-label">รายรับของห้อง <span class="text-danger">*</span></label>
                            <select name="ref_room_id" id="selectRoomIncome" class="select2 form-select form-select-lg" onchange="get_room_rental(this.value)" data-allow-clear="true" required>
                                <option value="0">รายรับของ Office</option>
                                @foreach ($room as $r)
                                        <option value="{{$r->id}}">{{$r->name}}</option>
                                @endforeach
                            </select>
                        </div>
                        <b class="mt-4"><i class="tf-icons ti ti-calculator text-main ti-xl" style="margin-right: 10px;"></i>ใบเสร็จรับเงิน</b>
                        <div class="col-sm-12">
                            <label for="exampleFormControlInput1" class="form-label">ชื่อบริษัท/ชื่อลูกค้า</label>     
                            <input class="form-control" name="name" type="text" id="renter_name" placeholder="ชื่อบริษัท/ชื่อลูกค้า" />
                        </div>
                        <div class="col-sm-12">
                            <label for="exampleFormControlInput1" class="form-label">รายละเอียดที่อยู่</label>
                            <input class="form-control" name="address" type="text" id="renter_address" placeholder="รายละเอียดที่อยู่" />
                        </div>
                        <div class="col-sm-6">
                            <label for="exampleFormControlInput1" class="form-label">เลขประจำตัวผู้เสียภาษี</label>
                            <input class="form-control" name="id_card_number" type="text" id="renter_id_card_number" placeholder="เลขประจำตัวผู้เสียภาษี" />
                        </div>
                        <div class="col-sm-6">
                            <label for="exampleFormControlInput1" class="form-label">สำนักงาน/สาขาที่อยู่</label>
                            <input class="form-control" name="branch" type="text" placeholder="สำนักงาน/สาขาที่อยู่" />
                        </div>
                        <div class="col-sm-12">
                            <label for="exampleFormControlInput1" class="form-label">หมายเลขโทรศัพท์</label>
                            <input class="form-control" name="phone" type="text" id="renter_phone" placeholder="หมายเลขโทรศัพท์" />
                        </div>
                        <b class="mt-4"><i class="tf-icons ti ti-calculator text-main ti-xl" style="margin-right: 10px;"></i>รายการชำระเงิน</b>
                        <div class="col-sm-12">
                            <table class="table table-bordered" id="discount-table">
                                <thead>
                                    <tr>
                                        <th>รายการ</th>
                                        <th class="text-end">จำนวนเงิน (บาท)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr style="background-color: rgb(255, 240, 225);">
                                        <td><input class="form-control" name="payment_sd_list[title][]" type="text" placeholder="หัวข้อรายการ" required /></td>
                                        <td class="text-end">
                                            <input class="form-control insert_calculate" name="payment_sd_list[price][]"  oninput="calculatePrice()" type="number" placeholder="จำนวนเงิน"/>
                                            <input type="hidden" name="payment_sd_list[discount][]" value='0'>
                                        </td>
                                    </tr>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <th>รวม</th>
                                        <th class="text-end mb-0 fw-bold total-price">
                                        </th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        <div class="col-sm-8">
                        </div>
                        <div class="mt-4 text-end col-12">
                            <button
                                    id="add_discount"
                                    style="padding-right: 14px;padding-left: 14px;"
                                    class="btn btn-sm buttons-collection btn-label-danger waves-effect waves-light me-2"
                                    tabindex="0" aria-controls="DataTables_Table_0"
                                    type="button" aria-haspopup="dialog"
                                    aria-expanded="false">
                                <span>
                                <i class="ti ti-plus"></i> เพิ่มส่วนลด</span>
                            </button>
                            <button
                                    id="add_expenses"
                                    style="padding-right: 14px;padding-left: 14px;"
                                    class="btn btn-sm buttons-collection btn-label-warning waves-effect waves-light me-2"
                                    tabindex="0" aria-controls="DataTables_Table_0"
                                    type="button" aria-haspopup="dialog"
                                    aria-expanded="false">
                                <span>
                                <i class="ti ti-plus"></i> เพิ่มรายการ</span>
                            </button>
                        </div>
                        <b class="mt-4"><i class="tf-icons ti ti-currency-dollar text-main ti-xl" style="margin-right: 10px;"></i>ช่องทางการชำระเงิน</b>
                        {{-- ชำระใบเดียว / แยกชำระ 2 ใบ (จ่ายพร้อมกัน) — แยกชำระ = กล่องใบเสร็จที่ 1 (#incPayCard1 ช่องทางเดิม) / ใบเสร็จที่ 2 (#incPay2)
                             IncomeExpensesController::storeSplitIncome → รายรับ 2 แถว + ใบเสร็จ 2 ใบ --}}
                        <input type="hidden" name="split_pay" id="inc_split_pay" value="0">
                        <div class="col-12" id="incSplitModeCol">{{-- โหมดแก้ไขรายรับ: ซ่อน (แก้ทีละใบเสร็จ) --}}
                            <div class="ie-split-mode">
                                <span class="ie-split-mode-label">รูปแบบการชำระ</span>
                                <span class="d-inline-flex align-items-center me-4">
                                    <input class="form-check-input me-2 mt-0 inc-split-mode" type="radio" name="inc_split_mode" id="incSplitOne" value="single" checked>
                                    <label class="form-check-label" for="incSplitOne">ชำระใบเดียว</label>
                                </span>
                                <span class="d-inline-flex align-items-center">
                                    <input class="form-check-input me-2 mt-0 inc-split-mode" type="radio" name="inc_split_mode" id="incSplitTwo" value="split">
                                    <label class="form-check-label" for="incSplitTwo">แยกชำระ 2 ใบ (จ่ายพร้อมกัน)</label>
                                </span>
                            </div>
                            <div class="small text-muted mt-2 ms-1 inc-split-only" style="display:none;"><i class="ti ti-info-circle me-1"></i>กรอกยอดในใบเสร็จที่ 1 — ใบเสร็จที่ 2 = ยอดรวมที่เหลือ</div>
                        </div>
                        <style>
                            /* ฟอร์มเพิ่มรายรับ / เพิ่มรายจ่าย — เว้นขอบให้โปร่งขึ้น */
                            #income .modal-body, #expenses .modal-body { padding: 1.75rem 2.5rem; }
                            #income .modal-footer, #expenses .modal-footer { padding: 1rem 2.5rem 1.5rem; }
                            @media (max-width: 575.98px) {
                                #income .modal-body, #expenses .modal-body { padding: 1.25rem 1rem; }
                                #income .modal-footer, #expenses .modal-footer { padding: .75rem 1rem 1rem; }
                            }
                            /* แถบเลือกรูปแบบการชำระ */
                            .ie-split-mode { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem 0; padding: .75rem 1.25rem; background: #f8f7fa; border: 1px solid #ebeaf0; border-radius: 10px; }
                            .ie-split-mode-label { font-weight: 500; color: #5d596c; margin-right: 1.5rem; }
                            /* กล่องช่องทางชำระ (ใบเดียว = กล่องเดียว / แยกชำระ = 2 กล่องมีหัวสี) — มี padding ไม่ให้ตัวเลือกติดขอบ */
                            .ie-pay-card { border: 1px solid #ebeaf0; border-radius: 10px; padding: 1rem 1.5rem 1.25rem; height: 100%; background: #fff; }
                            .ie-pay-card.is-split { padding-top: 0; }
                            .ie-pay-card-head { margin: 0 -1.5rem 1rem; padding: .7rem 1.5rem; border-bottom: 1px solid #ebeaf0; border-radius: 10px 10px 0 0; font-weight: 600; }
                            .ie-pay-card-head.c1 { background: #eef6ff; color: #2f6fb5; }
                            .ie-pay-card-head.c2 { background: #f1fbf4; color: #23864a; }
                            .ie-pay-card .col-sm-11 { display: flex; align-items: center; margin-top: .75rem; padding-left: 0; }
                            .ie-pay-card .col-sm-11 .form-check-input { margin-top: 0; margin-right: .6rem !important; }
                            .ie-pay-card .col-sm-11 .form-check-label { cursor: pointer; }
                            .ie-pay-card #incomeTransferBox, .ie-pay-card #incomeSlipCredit, .ie-pay-card #incPay2Detail,
                            .ie-pay-card #expenseTransferBox, .ie-pay-card #expenseSlipCredit, .ie-pay-card #expPay2Detail { margin-top: .75rem; padding: .75rem 1rem !important; background: #fafafb; border-radius: 8px; }
                        </style>
                        <div class="col-12">
                        <div class="row g-3">
                        <div class="col-12" id="incPayCol1">
                        <div class="ie-pay-card" id="incPayCard1">
                        <div class="ie-pay-card-head c1 inc-split-only" style="display:none;"><i class="ti ti-receipt me-1"></i>ใบเสร็จที่ 1</div>
                        <div class="inc-split-only mb-2" style="display:none;">
                            <label for="inc_split_amount_1" class="form-label">ยอดชำระ (บาท) <span class="text-danger">*</span></label>
                            <input type="number" name="split_amount_1" id="inc_split_amount_1" class="form-control text-end" min="0.01" step="0.01" placeholder="0" disabled>
                            <div class="small text-muted mt-1">ยอดรวมทั้งหมด <span class="inc-split-total">0</span> บาท</div>
                        </div>
                        <div class="col-sm-11">
                            <input name="payment_channel" class="form-check-input me-1" type="radio" id="incomeRadio1" value="1" checked>
                            <label class="form-check-label" for="incomeRadio1"> เงินสด </label>
                        </div>
                        <div class="col-sm-11">
                            <input name="payment_channel" class="form-check-input me-1" type="radio" id="incomeRadio2" value="2">
                            <label class="form-check-label" for="incomeRadio2"> โอนเงิน </label>
                        </div>
                        <!-- แสดงเมื่อเลือก โอนเงิน -->
                        <div id="incomeTransferBox" class="px-4" style="display:none;">
                            <div class="col-sm-6 mb-2">
                                <label for="income_ref_bank_id">เลือกบัญชีธนาคาร</label>
                                <select class="form-select" name="ref_bank_id" id="income_ref_bank_id">
                                    @foreach ($bank as $r_bank)
                                        <option value="{{ $r_bank->id }}">{{ $r_bank->bank.' '.$r_bank->bank_account_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-sm-10 mt-3" id="incomeSlipBox">
                                <label for="income_evidence">แนบหลักฐานการโอน / สลิปบัตรเครดิต<span class="text-danger"> *</span></label>
                                {{-- โหมดแก้ไข: สลิปเดิม (กด × เพื่อเอาออก) --}}
                                <div id="income_existing_slips" class="slip-preview-list mb-2" style="display:none;"></div>
                                <input type="file" name="evidence_of_money_transfer[]" class="form-control mb-2" id="income_evidence" accept="image/*" multiple>
                                <small class="text-muted d-block mb-2">เลือกได้หลายรูป (สูงสุด 10 รูป รูปละไม่เกิน 2MB)</small>
                                <div id="preview_income_evidence" class="slip-preview-list" style="display:none;"></div>
                            </div>
                        </div>
                        <div class="col-sm-11">
                            <input name="payment_channel" class="form-check-input me-1" type="radio" id="incomeRadio3" value="3">
                            <label class="form-check-label" for="incomeRadio3"> บัตรเครดิต </label>
                        </div>
                        {{-- เลือกบัตรเครดิต → ช่องแนบสลิปถูกย้ายมาไว้ตรงนี้ --}}
                        <div id="incomeSlipCredit" class="px-4" style="display:none;"></div>
                        <div class="col-sm-11">
                            <input name="payment_channel" class="form-check-input me-1" type="radio" id="incomeRadio4" value="4">
                            <label class="form-check-label" for="incomeRadio4"> Agoda </label>
                        </div>
                        <div class="col-sm-11">
                            <input name="payment_channel" class="form-check-input me-1" type="radio" id="incomeRadio5" value="5">
                            <label class="form-check-label" for="incomeRadio5"> Expedia </label>
                        </div>
                        <div class="col-sm-11">
                            <input name="payment_channel" class="form-check-input me-1" type="radio" id="incomeRadio6" value="6">
                            <label class="form-check-label" for="incomeRadio6"> Airbnb </label>
                        </div>
                        </div>{{-- /#incPayCard1 --}}
                        </div>{{-- /#incPayCol1 --}}
                        <div class="col-md-6" id="incPay2" style="display:none;">
                            <div class="ie-pay-card is-split">
                                <div class="ie-pay-card-head c2"><i class="ti ti-receipt me-1"></i>ใบเสร็จที่ 2</div>
                                <label class="form-label">ยอดชำระ (บาท)</label>
                                <div class="form-control text-end fw-bold bg-light" id="inc_split_amount_2">-</div>
                                <div class="small text-muted mt-1">= ยอดรวม − ใบเสร็จที่ 1</div>
                                @foreach ([1 => 'เงินสด', 2 => 'โอนเงิน', 3 => 'บัตรเครดิต', 4 => 'Agoda', 5 => 'Expedia', 6 => 'Airbnb'] as $ch_val => $ch_name)
                                    <div class="col-sm-11">
                                        <input name="payment_channel_2" class="form-check-input me-1 inc_payment_channel_2" type="radio" id="incSplitCh2_{{ $ch_val }}" value="{{ $ch_val }}" {{ $ch_val == 1 ? 'checked' : '' }} disabled>
                                        <label class="form-check-label" for="incSplitCh2_{{ $ch_val }}"> {{ $ch_name }} </label>
                                    </div>
                                @endforeach
                                <div class="px-4 mt-3" id="incPay2Detail" style="display:none;">
                                    <div class="mb-2" id="incPay2BankBox">
                                        <label for="income_ref_bank_id_2">เลือกบัญชีธนาคาร</label>
                                        <select class="form-select" name="ref_bank_id_2" id="income_ref_bank_id_2" disabled>
                                            @foreach ($bank as $r_bank)
                                                <option value="{{ $r_bank->id }}">{{ $r_bank->bank.' '.$r_bank->bank_account_name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label for="income_evidence_2">แนบหลักฐานการโอน / สลิป</label>
                                        <input type="file" name="evidence_of_money_transfer_2[]" class="form-control mb-2" id="income_evidence_2" accept="image/*" multiple disabled>
                                    </div>
                                </div>
                            </div>
                        </div>{{-- /#incPay2 --}}
                        </div>
                        </div>
                        <div class="col-sm-12">
                            <label for="exampleFormControlInput1" class="form-label">หมายเหตุ</label>
                            <textarea class="form-control" name="remark" type="text" placeholder="หมายเหตุ"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer rounded-0 justify-content-center">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">ปิด</button>
                    <button type="submit" class="btn btn-main">บันทึก</button>
                </div>
                </form>
            </div>
        </div>
    </div>

    {{-- แก้ไขใบเสร็จย้ายออก — แก้รายการบิล + ใบเสร็จเลขเดิม + ยอดรายรับ-รายจ่าย ในครั้งเดียว (ไม่ต้องชำระใหม่) --}}
    <div class="modal fade modalHeadDecor" id="moveOutEditModal" tabindex="-1" aria-hidden="true" data-bs-focus="false">
        <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
            <div class="modal-content rounded-0">
                <div class="modal-header rounded-0">
                    <span class="modal-title">แก้ไขใบเสร็จย้ายออก <span id="moe_receipt_number" class="fw-bold"></span></span>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="moveOutEditForm" onsubmit="saveMoveOutReceipt(event)">
                <div class="modal-body">
                    <div class="mb-2 text-muted">ห้อง <span id="moe_room"></span> · บิล <span id="moe_invoice_number"></span></div>
                    <div class="alert alert-warning py-2 mb-3">
                        บันทึกแล้วจะแก้ทั้งบิลย้ายออกและใบเสร็จใบเดิม (เลขที่เดิม) ยอดรายรับ-รายจ่ายจะเปลี่ยนตาม โดยไม่ต้องชำระเงินใหม่
                    </div>
                    <table class="table table-bordered" id="moe_table">
                        <thead>
                            <tr>
                                <th>รายการ</th>
                                <th width="20%" class="text-end">จำนวนเงิน (บาท)</th>
                                <th width="10%" class="text-center">ส่วนลด</th>
                                <th width="1%"></th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                        <tfoot>
                            <tr>
                                <th class="text-end">รวม</th>
                                <th class="text-end" id="moe_total">0.00</th>
                                <th colspan="2"></th>
                            </tr>
                        </tfoot>
                    </table>
                    <div class="small text-muted mb-2" id="moe_total_hint"></div>
                    {{-- 3 ปุ่มเหมือนแท็บย้ายออก (move-out-form-receipt) --}}
                    <div class="text-end mb-3">
                        <button type="button" class="btn btn-sm btn-info waves-effect waves-light me-2" id="moe_add_meter" onclick="moeToggleMeter()">
                            <i class="ti ti-plus"></i> ค่าน้ำ-ค่าไฟฟ้าสุดท้าย
                        </button>
                        <button type="button" class="btn btn-sm btn-danger waves-effect waves-light me-2" id="moe_add_discount" onclick="addMoveOutLine({ title: 'ส่วนลด', price: '', discount: 1 })">
                            <i class="ti ti-plus"></i> เพิ่มส่วนลด
                        </button>
                        <button type="button" class="btn btn-sm btn-warning waves-effect waves-light" id="moe_add_line" onclick="addMoveOutLine()">
                            <i class="ti ti-plus"></i> เพิ่มรายการ
                        </button>
                    </div>
                    {{-- ค่าน้ำ-ค่าไฟฟ้าสุดท้าย: กรอกเลขมิเตอร์ → คำนวณ (แทนที่รายการค่าน้ำ/ค่าไฟฟ้าเดิมในบิล ถ้ามี) --}}
                    <div id="moe_meter_box" class="border rounded p-3 mb-3" style="display:none; background:#fafafb;">
                        <table class="table table-bordered mb-2">
                            <thead>
                                <tr class="text-center">
                                    <th width="25%">รายการ</th><th>หน่วยก่อนหน้า</th><th>หน่วยล่าสุด</th><th width="20%">หน่วยที่ใช้</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr class="text-center" style="background:#ecfcff;">
                                    <td>มิเตอร์น้ำ</td>
                                    <td><input type="number" class="form-control" id="moe_water_old" min="0"></td>
                                    <td><input type="number" class="form-control" id="moe_water_new" min="0"></td>
                                    <td><input type="number" class="form-control" id="moe_water_used" readonly></td>
                                </tr>
                                <tr class="text-center" style="background:#ffeeec;">
                                    <td>มิเตอร์ไฟ</td>
                                    <td><input type="number" class="form-control" id="moe_ele_old" min="0"></td>
                                    <td><input type="number" class="form-control" id="moe_ele_new" min="0"></td>
                                    <td><input type="number" class="form-control" id="moe_ele_used" readonly></td>
                                </tr>
                            </tbody>
                        </table>
                        <div class="d-flex justify-content-between align-items-center">
                            <small class="text-muted">ราคาต่อหน่วย: น้ำ <span id="moe_water_rate">0</span> / ไฟ <span id="moe_ele_rate">0</span> บาท</small>
                            <div>
                                <button type="button" class="btn btn-sm btn-label-secondary me-1" onclick="$('#moe_meter_box').slideUp(150)">ปิด</button>
                                <button type="button" class="btn btn-sm btn-main" id="moe_meter_calc" onclick="moeAddMeterLines()">คำนวณ</button>
                            </div>
                        </div>
                    </div>
                    <label class="form-label">หมายเหตุ</label>
                    <textarea class="form-control" name="remark" id="moe_remark" rows="2"></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">ปิด</button>
                    <button type="submit" class="btn btn-main" id="moe_submit">บันทึกการแก้ไข</button>
                </div>
                </form>
            </div>
        </div>
    </div>


    {{-- จัดการหมวดหมู่ (ตาราง categorys) — data-bs-focus="false" กัน focus trap ตอน Swal เปิดทับ modal
         Flow: แท็บ รายรับ/รายจ่าย → รายการหมวดของแท็บนั้น → แก้ไขในแถว (inline) / เพิ่มที่แถวล่างสุด (ประเภท = แท็บที่อยู่) --}}
    <style>
        /* แท็บที่ไม่ได้เลือก = พื้นจางสีประจำประเภท (ให้ดูออกว่าเป็นปุ่ม) / แท็บที่เลือก = พื้นทึบ */
        #categoryModal .cat-tabs .nav-link { border-radius: 8px; font-weight: 500; transition: background .15s, color .15s; }
        #categoryModal .cat-tabs .nav-link[data-type="1"] { background: rgba(40,199,111,.14); color: #28c76f; }
        #categoryModal .cat-tabs .nav-link[data-type="2"] { background: rgba(234,84,85,.14); color: #ea5455; }
        #categoryModal .cat-tabs .nav-link[data-type="1"]:hover { background: rgba(40,199,111,.24); }
        #categoryModal .cat-tabs .nav-link[data-type="2"]:hover { background: rgba(234,84,85,.24); }
        #categoryModal .cat-tabs .nav-link.active[data-type="1"] { background: #28c76f; color: #fff; }
        #categoryModal .cat-tabs .nav-link.active[data-type="2"] { background: #ea5455; color: #fff; }
        #categoryModal .cat-tabs .nav-link .badge { background: rgba(255,255,255,.85) !important; color: #4b465c !important; }
        #categoryModal .cat-tabs .nav-link[data-type="1"]:not(.active) .badge { background: #28c76f !important; color: #fff !important; }
        #categoryModal .cat-tabs .nav-link[data-type="2"]:not(.active) .badge { background: #ea5455 !important; color: #fff !important; }
        #categoryModal .cat-list { border: 1px solid #ebe9f1; border-radius: 10px; overflow: hidden; }
        #categoryModal .cat-item { display: flex; align-items: center; gap: 12px; padding: 12px 16px; border-bottom: 1px solid #ebe9f1; min-height: 62px; }
        #categoryModal .cat-item:last-child { border-bottom: 0; }
        #categoryModal .cat-item:hover { background: #fafafb; }
        #categoryModal .cat-item.editing { background: #fff8ec; }
        #categoryModal .cat-icon { width: 36px; height: 36px; border-radius: 8px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
        #categoryModal .cat-icon.t1 { background: rgba(40,199,111,.12); color: #28c76f; }
        #categoryModal .cat-icon.t2 { background: rgba(234,84,85,.12); color: #ea5455; }
        #categoryModal .cat-name { font-weight: 600; color: #4b465c; }
        #categoryModal .cat-meta { font-size: 12.5px; color: #8b8a93; }
        #categoryModal .cat-lock { font-size: 12px; color: #a8aaae; white-space: nowrap; }
        #categoryModal .cat-add { background: #f8f8f9; }
    </style>
    <div class="modal fade modalHeadDecor" id="categoryModal" tabindex="-1" aria-hidden="true" data-bs-focus="false">
        <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
            <div class="modal-content rounded-0">
                <div class="modal-header rounded-0">
                    <span class="modal-title">
                        <span class="h5" style="color: white;">จัดการหมวดหมู่</span>
                    </span>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted mb-3" style="font-size: 13.5px;">
                        <i class="ti ti-info-circle"></i>
                        หมวดหมู่ใช้จัดกลุ่มรายการรายรับ-รายจ่าย (ใช้ร่วมกันทุกสาขา) ·
                        ตอนเพิ่มรายการ จะเห็นหมวดของประเภทนั้นอยู่ด้านบนของตัวเลือก
                    </p>

                    <ul class="nav nav-pills cat-tabs mb-3 gap-2" role="tablist">
                        <li class="nav-item">
                            <button type="button" class="nav-link active" data-type="1" onclick="switchCategoryTab(1)">
                                <i class="ti ti-arrow-down-left me-1"></i> หมวดรายรับ <span class="badge rounded-pill bg-white text-dark ms-1" id="cat_count_1">0</span>
                            </button>
                        </li>
                        <li class="nav-item">
                            <button type="button" class="nav-link" data-type="2" onclick="switchCategoryTab(2)">
                                <i class="ti ti-arrow-up-right me-1"></i> หมวดรายจ่าย <span class="badge rounded-pill bg-white text-dark ms-1" id="cat_count_2">0</span>
                            </button>
                        </li>
                    </ul>

                    <div class="cat-list">
                        <div id="category_rows">
                            <div class="cat-item text-muted justify-content-center">กำลังโหลด...</div>
                        </div>
                        {{-- แถวเพิ่มหมวดใหม่ — ประเภทตามแท็บที่เลือกอยู่ --}}
                        <form id="categoryAddForm" class="cat-item cat-add" autocomplete="off">
                            <div class="cat-icon t1" id="cat_add_icon"><i class="ti ti-plus"></i></div>
                            <input type="text" id="cat_add_name" class="form-control" maxlength="225" placeholder="ชื่อหมวดรายรับใหม่ เช่น ค่าเช่าที่จอดรถ" required>
                            <button type="submit" class="btn btn-main text-nowrap"><i class="ti ti-plus me-1"></i> เพิ่มหมวด</button>
                        </form>
                    </div>
                </div>
                <div class="modal-footer rounded-0 justify-content-center">
                    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">ปิด</button>
                </div>
            </div>
        </div>
    </div>

    <!--set rent Modal -->
    <div class="modal fade modalHeadDecor" id="insurance" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
            <div class="modal-content rounded-0 pb-4" id="view">
                
            </div>
        </div>
    </div>


    <!-- / Layout wrapper -->
    @include('layout/inc_js')
    <script>
        var page = "{{$page_url}}/datatable";
        var searchData = {};

        // ช่วงเวลา: เลือก "เดือน" ก่อน แล้วจึงกำหนด "วันที่" ได้เฉพาะภายในเดือนนั้น
        function ieSyncDateRange(resetDays) {
            var m = $('#ie_filter_month').val();   // YYYY-MM
            var $from = $('#ie_filter_from_date'), $to = $('#ie_filter_to_date');
            if (!m) {
                $from.val('');
                $to.val('');
                $('#ie_filter_from_date_view, #ie_filter_to_date_view').val('')
                    .datepicker('setStartDate', null).datepicker('setEndDate', null);
                return;
            }
            var parts = m.split('-');
            var lastDayNum = new Date(parseInt(parts[0], 10), parseInt(parts[1], 10), 0).getDate();
            var first = m + '-01';
            var last  = m + '-' + (lastDayNum < 10 ? '0' : '') + lastDayNum;

            if (resetDays || !$from.val() || $from.val() < first || $from.val() > last) $from.val(first);
            if (resetDays || !$to.val()   || $to.val()   < first || $to.val()   > last) $to.val(last);
            if ($to.val() < $from.val()) $to.val($from.val());

            // ช่องที่ผู้ใช้เห็น (datepicker วว/ดด/ปปปป) — เลือกได้เฉพาะวันในเดือนที่เลือก
            var firstDate = ieYmdToDate(first), lastDate = ieYmdToDate(last);
            $('#ie_filter_from_date_view, #ie_filter_to_date_view').each(function () {
                $(this).datepicker('setStartDate', firstDate).datepicker('setEndDate', lastDate);
            });
            $('#ie_filter_from_date_view').datepicker('update', ieYmdToDate($from.val()));
            $('#ie_filter_to_date_view').datepicker('update', ieYmdToDate($to.val()));
        }
        function ieYmdToDate(ymd) { // 'YYYY-MM-DD' → Date (เวลาท้องถิ่น ไม่เลื่อนวันจาก timezone)
            var p = ymd.split('-');
            return new Date(parseInt(p[0], 10), parseInt(p[1], 10) - 1, parseInt(p[2], 10));
        }
        function ieDateToYmd(d) {
            return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2);
        }
        $('#ie_filter_from_date_view, #ie_filter_to_date_view').datepicker({
            format: 'dd/mm/yyyy',
            autoclose: true,
            todayHighlight: true,
            maxViewMode: 0 // เลือกได้แค่วันในเดือนที่กำหนด (เปลี่ยนเดือนที่ช่อง "เดือน")
        }).on('changeDate', function (e) {
            if (!e.date) return;
            var target = this.id === 'ie_filter_from_date_view' ? '#ie_filter_from_date' : '#ie_filter_to_date';
            $(target).val(ieDateToYmd(e.date));
            ieSyncDateRange(false);
            loadData("{{$page_url}}/datatable");
        });
        ieSyncDateRange(true);
        $('#ie_filter_month').on('change', function () {
            ieSyncDateRange(true);
            loadData("{{$page_url}}/datatable");
        });

        loadData(page);

        function loadData(pages){
            
            $('.p_search').each(function() {
                var inputName = $(this).attr('name'); // ดึงชื่อ attribute 'name' ของ input
                var inputValue = $(this).val(); // ดึงค่า value ของ input
                
                searchData[inputName] = inputValue; // เก็บข้อมูลลงในออบเจ็กต์ searchData
            });

            // alert(page);
            page = pages;
            $.ajax({
                type: "GET",
                url: pages,
                data: searchData,
                success: function(data) {
                    $("#pills-profile").html(data);
                    summary()
                }
            });
            // alert(page);
        }

        // เปิดหน้าต่างรายละเอียดรายการอีกครั้งหลังยกเลิก/แก้ไข (ให้เห็นผลล่าสุด)
        function reopenView(id) {
            // ล้างเนื้อหาเก่าก่อน — ไม่ให้เห็นข้อมูลก่อนแก้/ยกเลิกค้างระหว่างโหลด
            $('#view').html('<div class="text-center py-5"><div class="spinner-border text-info" role="status"></div></div>');
            view(id);
            bootstrap.Modal.getOrCreateInstance(document.getElementById('insurance')).show();
        }
        // ===== ปุ่มในรายละเอียดใบเสร็จค่าเช่า (partial bill.partials.payment-head — ใช้ endpoint เดียวกับเมนูบิลค่าเช่า) =====
        var ieViewId = null;
        function iePrintUrl(url) {
            $.get(url).done(function (html) {
                const iframe = document.getElementById('print-iframe');
                const doc = iframe.contentWindow.document;
                doc.open(); doc.write(html); doc.close();
                iframe.onload = function () { iframe.contentWindow.focus(); iframe.contentWindow.print(); };
            }).fail(function (xhr) {
                Swal.fire((xhr.responseJSON && xhr.responseJSON.message) || 'เกิดข้อผิดพลาด', '', 'error');
            });
        }
        function iePrintInvoice(id) { iePrintUrl('/pdf/invoice/' + id); }
        function iePrintBillReceipt(id) { iePrintUrl('/pdf/receipt/' + id); }
        function ieCancelInvoice() { Swal.fire('ยกเลิกใบแจ้งหนี้ได้ที่เมนูบิลค่าเช่า', '', 'info'); }
        // ยกเลิกใบเสร็จจากการ์ดใบเสร็จ (หน้าต่างแบบบิลค่าเช่า) — ใบเสร็จเป็น "ยกเลิกแล้ว" + บิลกลับเป็นค้างชำระ
        //   ไม่ใช้ bill/delete-receipt ของเมนูบิล เพราะลบใบเสร็จและรายการรายรับทิ้ง
        function ieCancelBillReceipt(receipt_id, invoice_id) {
            // ปิดหน้าต่างก่อน ไม่งั้น focus trap ของ modal แย่งช่องกรอกเหตุผลของ Swal
            bootstrap.Modal.getOrCreateInstance(document.getElementById('insurance')).hide();
            Swal.fire({
                title: 'ยืนยันการดำเนินการ?',
                text: 'คุณต้องการ ยกเลิก ใบเสร็จ หรือไม่?',
                icon: 'warning',
                input: 'textarea',
                inputLabel: 'เหตุผลการยกเลิก',
                inputPlaceholder: 'กรอกเหตุผลการยกเลิก...',
                showCancelButton: true,
                confirmButtonText: 'ตกลง',
                cancelButtonText: 'ยกเลิก',
                focusConfirm: false
            }).then((result) => {
                if (!result.isConfirmed) { if (ieViewId) reopenView(ieViewId); return; }
                $.post("{{ $page_url }}/cancel-bill-receipt/" + receipt_id, { _token: "{{ csrf_token() }}", remark: result.value })
                    .done(function (response) {
                        if (response == true) {
                            loadData(page);
                            summary();
                            Swal.fire('ยกเลิก ใบเสร็จ เรียบร้อยแล้ว', '', 'success');
                            if (ieViewId) reopenView(ieViewId);
                        } else {
                            Swal.fire('ไม่สามารถยกเลิกใบเสร็จได้', '', 'error');
                        }
                    })
                    .fail(function (xhr) {
                        var j = xhr.responseJSON || {};
                        Swal.fire((j.errors && Object.values(j.errors)[0][0]) || j.message || 'เกิดข้อผิดพลาด', '', 'error');
                    });
            });
        }

        function view(id){
            ieViewId = id;
            $('#view').html('<div class="text-center py-5"><div class="spinner-border text-info" role="status"></div></div>');
            $.ajax({
                type: "GET",
                url: "{{ $page_url }}/"+id,
                success: function(data) {
                    $("#view").html(data);
                    // ใบเสร็จค่าเช่า = หน้าต่างแบบบิลค่าเช่า → ขนาด modal-xl เท่าเมนูบิล
                    var isBill = $('#view #navs-pills-top-edit').length > 0;
                    $('#insurance .modal-dialog').toggleClass('modal-xl', isBill).toggleClass('modal-lg', !isBill);
                }
            });
        }
        // เลือกห้องในฟอร์ม "เพิ่มรายรับ" → เติมข้อมูลผู้เช่าปัจจุบันของห้องลงหัวใบเสร็จ (0 = Office / ห้องว่าง → ล้างช่อง)
        function get_room_rental(id){
            var fill = function (r, addr) {
                $("#renter_name").val(r ? r.name : '');
                $("#renter_address").val(addr || '');
                $("#renter_phone").val(r ? (r.phone || '') : '');
                $("#renter_id_card_number").val(r ? (r.id_card_number || '') : '');
            };
            if (!id || id === '0') return fill(null);
            $.ajax({
                type: "GET",
                url: "room/get-room-current-renter/"+id,
                success: function(data) { fill(data.renter, data.renter_address); }
            });
        }

        function summary(){
            $.ajax({
                type: "GET",
                url: "{{ $page_url }}/summary",
                data: searchData, // ฟิลเตอร์ชุดเดียวกับตาราง (loadData เก็บไว้ก่อนเรียก summary)
                success: function(data) {
                    $("#summary").html(data);
                }
            });
        }

        $('#insert_expenses').submit(function(event) {
            event.preventDefault(); // ป้องกันการส่งฟอร์มปกติ
            if(!this.checkValidity()) {
                // ถ้าฟอร์มไม่ถูกต้อง
                this.reportValidity();
                return console.log('ฟอร์มไม่ถูกต้อง');
            }
            if (!expSplitValidate()) return; // แยกจ่าย 2 ใบ → ตรวจยอดใบที่ 1
            var formData = new FormData(this);
            // กล่องสรุป: ยอด + ช่องทางการชำระเงิน (แบบเดียวกับรายรับ)
            var expRow = function (label, val, extra, sub) {
                return '<tr' + (extra || '') + '><td style="padding:4px 0;vertical-align:top;">' + label
                     + (sub ? '<div style="font-size:0.9em;color:#343a40;font-weight:500;">ช่องทาง: ' + sub + '</div>' : '') + '</td>'
                     + '<td style="padding:4px 0 4px 12px;text-align:right;white-space:nowrap;vertical-align:top;">' + val + ' บาท</td></tr>';
            };
            var expChName = function ($radio, $bank) {
                var name = $.trim($('label[for="' + $radio.attr('id') + '"]').text()) || '-';
                if ($radio.val() === '2' && $bank.length) name += ' (' + $.trim($bank.find('option:selected').text()) + ')';
                return $('<div>').text(name).html();
            };
            var expCh1 = expChName($('#insert_expenses input[name="payment_channel"]:checked'), $('#expense_ref_bank_id'));
            var expTot = expSplitTotal();
            var expRows;
            if (expSplitActive()) {
                var expA1 = parseFloat($('#exp_split_amount_1').val()) || 0;
                var expCh2 = expChName($('#insert_expenses .exp_payment_channel_2:checked'), $('#expense_ref_bank_id_2'));
                expRows = '<div style="font-weight:600;margin-bottom:6px;">แยกจ่าย 2 ใบ</div><table style="width:100%;font-size:0.95em;">'
                    + expRow('ใบที่ 1', incSplitFmt(expA1), '', expCh1) + expRow('ใบที่ 2', incSplitFmt(expTot - expA1), '', expCh2)
                    + expRow('<b>รวม</b>', '<b>' + incSplitFmt(expTot) + '</b>', ' style="border-top:1px solid #dee2e6;"');
            } else {
                expRows = '<table style="width:100%;font-size:0.95em;">'
                    + expRow('<b>จำนวนเงิน</b>', '<b>' + incSplitFmt(expTot) + '</b>', '', expCh1);
            }
            var expSummary = '<div style="margin:14px auto 0;max-width:340px;border:1px solid #e3e6ea;border-radius:8px;padding:10px 16px;text-align:left;background:#f8f9fa;">'
                + expRows + '</table></div>';
            Swal.fire({
                title: 'ยืนยันการดำเนินการ?',
                html: 'คุณต้องการเพิ่มรายจ่ายหรือไม่?' + expSummary,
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
                        url: '{{$page_url}}', // เปลี่ยน URL เป็นจุดหมายที่ต้องการ
                        type: 'POST',
                        data: formData,
                        contentType: false, // ไม่ต้องกำหนด contentType
                        processData: false, // ไม่ต้องแปลงข้อมูล FormData
                        success: function(response) {
                            if(response == true){
                                $('#insert_expenses')[0].reset();
                                togglePaymentChannel('expense', '#insert_expenses'); // reset() ไม่ยิง change → คืนช่องโอนเงิน/สลิปให้ตรงกับ เงินสด
                                expSplitSyncMode(); // reset() คืนเป็น "จ่ายใบเดียว" → ซ่อนกล่องใบที่ 2
                                $('#preview_expense_evidence').empty().hide();
                                Swal.fire('เพิ่มรายจ่ายเรียบร้อยแล้ว', '', 'success');
                                $('#expenses').modal('hide');
                                loadData(page);
                                loadCategories(); // หมวดที่พิมพ์เพิ่มใหม่ → เข้า dropdown ทุกตัว (ฟิลเตอร์/ฟอร์ม)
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
        // ===== แก้ไขรายรับที่เพิ่มเอง (ใช้ฟอร์ม "เพิ่มรายรับ" เดิม) =====
        var incEditId = null;
        function incAddRow(discount, title, price) {
            var tr = document.createElement('tr');
            tr.style.backgroundColor = discount ? 'rgb(252 228 228)' : 'rgb(255 240 225)';
            tr.innerHTML = '<td><input name="payment_sd_list[title][]" type="text" class="form-control" placeholder="' + (discount ? 'หัวข้อส่วนลด' : 'หัวข้อรายการ') + '" required /></td>'
                + '<td class="text-end"><div style="display: flex; align-items: center; gap: 10px;">'
                + '<input name="payment_sd_list[price][]" type="number" step="0.01" class="form-control insert_calculate ' + (discount ? 'discount_price' : 'add_expenses_price') + '" oninput="calculatePrice()" placeholder="จำนวนเงิน" required style="flex: 1;" autocomplete=off/>'
                + '<input type="hidden" name="payment_sd_list[discount][]" value="' + (discount ? 1 : 0) + '">'
                + '<button type="button" class="btn btn-danger btn-sm remove-row">ลบ</button></div></td>';
            tr.querySelector('[name="payment_sd_list[title][]"]').value = title || '';
            tr.querySelector('[name="payment_sd_list[price][]"]').value = (price === null || price === undefined) ? '' : price;
            document.querySelector('#discount-table tbody').appendChild(tr);
            addRemoveEvent(tr);
        }
        function incRenderExistingSlips(slips) {
            var $box = $('#income_existing_slips').empty();
            (slips || []).forEach(function (s) {
                var $item = $('<div class="slip-preview-item position-relative d-inline-block me-2 mb-2"></div>');
                $item.append($('<a target="_blank"></a>').attr('href', s.url).append($('<img style="width:80px;height:80px;object-fit:cover;border-radius:6px;border:1px solid #ddd;">').attr('src', s.url)));
                $item.append($('<input type="hidden" name="keep_slips[]">').val(s.name));
                $item.append($('<button type="button" class="btn btn-sm btn-danger position-absolute top-0 end-0 p-0 px-1 inc-slip-remove" title="เอาออก">&times;</button>'));
                $box.append($item);
            });
            $box.toggle(!!(slips && slips.length));
            incSyncExistingSlips();
        }
        // จำนวนสลิปเดิมที่ยังเก็บไว้ → บอกสคริปต์บังคับแนบสลิป (inc_js) ว่าไม่ต้องแนบใหม่
        function incSyncExistingSlips() {
            var n = $('#income_existing_slips .slip-preview-item').length;
            $('#income_evidence').attr('data-existing-slips', n);
            if (window.syncSlipRequired) window.syncSlipRequired();
        }
        $(document).on('click', '#income_existing_slips .inc-slip-remove', function () {
            $(this).closest('.slip-preview-item').remove();
            if (!$('#income_existing_slips .slip-preview-item').length) $('#income_existing_slips').hide();
            incSyncExistingSlips();
        });
        function incSetEditMode(on) {
            incEditId = on || null;
            $('#income_modal_title').text(on ? 'แก้ไขรายรับ' : 'เพิ่มรายรับ');
            $('#incSplitModeCol').toggle(!on);
            if (!on) incRenderExistingSlips([]);
        }
        function editIncome(id) {
            $('#insurance').modal('hide');
            $.get('{{ $page_url }}/' + id + '/edit-income').done(function (d) {
                var f = $('#insert_income');
                f[0].reset();
                $('#incSplitOne').prop('checked', true); incSplitSyncMode();
                incSetEditMode(d.id);
                f.find('[name=label]').val(d.label);
                f.find('[name=time]').val(d.time);
                $('#bs-datepicker-format-2').datepicker('update', d.date);
                var $cat = $('#selectCategoryIncome');
                if (d.ref_category_id && !$cat.find('option[value="' + d.ref_category_id + '"]').length) $cat.append(new Option('#' + d.ref_category_id, d.ref_category_id));
                $cat.val(String(d.ref_category_id)).trigger('change.select2');
                $('#selectRoomIncome').val(String(d.ref_room_id || 0)).trigger('change.select2'); // ไม่ยิง change → ไม่ดึงผู้เช่าทับข้อมูลเดิม
                f.find('[name=name]').val(d.name); f.find('[name=address]').val(d.address);
                f.find('[name=id_card_number]').val(d.id_card_number); f.find('[name=branch]').val(d.branch);
                f.find('[name=phone]').val(d.phone); f.find('[name=remark]').val(d.remark);
                $('#discount-table tbody').empty();
                (d.items.length ? d.items : [{ title: '', price: '', discount: 0 }]).forEach(function (it) { incAddRow(it.discount == 1, it.title, it.price); });
                calculatePrice();
                f.find('input[name="payment_channel"][value="' + d.payment_channel + '"]').prop('checked', true);
                if (d.ref_bank_id) $('#income_ref_bank_id').val(String(d.ref_bank_id));
                togglePaymentChannel('income', '#insert_income');
                $('#preview_income_evidence').empty().hide();
                incRenderExistingSlips(d.slips);
                $('#income').modal('show');
            }).fail(function (xhr) {
                Swal.fire('แก้ไขไม่ได้', (xhr.responseJSON && xhr.responseJSON.message) || '', 'error');
            });
        }
        // ปิดฟอร์มจากโหมดแก้ไข → คืนเป็นฟอร์มเพิ่มรายรับเปล่า
        $('#income').on('hidden.bs.modal', function () {
            if (!incEditId) return;
            incSetEditMode(null);
            $('#insert_income')[0].reset();
            $('#discount-table tbody').empty();
            incAddRow(false, '', '');
            $('#discount-table tbody tr:first .remove-row').remove();
            calculatePrice();
            togglePaymentChannel('income', '#insert_income');
            $('#preview_income_evidence').empty().hide();
            $('#bs-datepicker-format-2').datepicker('update', '{{ date('d/m/Y') }}');
            $('#selectRoomIncome').val('0').trigger('change.select2');
        });
        $('#insert_income').submit(function(event) {
            event.preventDefault(); // ป้องกันการส่งฟอร์มปกติ
            if(!this.checkValidity()) {
                // ถ้าฟอร์มไม่ถูกต้อง
                this.reportValidity();
                return console.log('ฟอร์มไม่ถูกต้อง');
            }
            if (!incEditId && !incSplitValidate()) return; // แยกชำระ 2 ใบ → ตรวจยอดใบที่ 1
            var formData = new FormData(this);
            var incEditing = incEditId;
            if (incEditing) {
                // ช่องทางที่ต้องแนบสลิป: ต้องมีสลิปเดิมเหลืออยู่ หรือแนบใหม่
                var incCh = $('#insert_income input[name="payment_channel"]:checked').val();
                if (incCh !== '1' && !$('#income_existing_slips .slip-preview-item').length && !$('#income_evidence')[0].files.length) {
                    Swal.fire('กรุณาแนบหลักฐานการชำระเงิน', '', 'warning'); return;
                }
                formData.delete('split_pay'); formData.delete('split_amount_1');
            }
            var incSplitText = '';
            if (incSplitActive()) {
                var incA1 = parseFloat($('#inc_split_amount_1').val()) || 0;
                var incTot = incSplitTotal();
                var incRow = function (label, val, extra, sub) {
                    return '<tr' + (extra || '') + '><td style="padding:4px 0;vertical-align:top;">' + label
                         + (sub ? '<div style="font-size:0.9em;color:#343a40;font-weight:500;">ช่องทาง: ' + sub + '</div>' : '') + '</td>'
                         + '<td style="padding:4px 0 4px 12px;text-align:right;white-space:nowrap;vertical-align:top;">' + val + ' บาท</td></tr>';
                };
                // ชื่อช่องทาง (+ บัญชีธนาคาร ถ้าโอนเงิน) จาก radio ที่เลือก
                var incChName = function ($radio, $bank) {
                    var name = $.trim($('label[for="' + $radio.attr('id') + '"]').text()) || '-';
                    if ($radio.val() === '2' && $bank.length) name += ' (' + $.trim($bank.find('option:selected').text()) + ')';
                    return $('<div>').text(name).html();
                };
                var incCh1 = incChName($('#insert_income input[name="payment_channel"]:checked'), $('#income_ref_bank_id'));
                var incCh2 = incChName($('#insert_income .inc_payment_channel_2:checked'), $('#income_ref_bank_id_2'));
                incSplitText = '<div style="margin:14px auto 0;max-width:340px;border:1px solid #e3e6ea;border-radius:8px;padding:10px 16px;text-align:left;background:#f8f9fa;">'
                    + '<div style="font-weight:600;margin-bottom:6px;">แยกชำระ 2 ใบ</div>'
                    + '<table style="width:100%;font-size:0.95em;">'
                    + incRow('ใบที่ 1', incSplitFmt(incA1), '', incCh1) + incRow('ใบที่ 2', incSplitFmt(incTot - incA1), '', incCh2)
                    + incRow('<b>รวม</b>', '<b>' + incSplitFmt(incTot) + '</b>', ' style="border-top:1px solid #dee2e6;"')
                    + '</table></div>';
            }
            // return alert(123);
            Swal.fire({
                title: 'ยืนยันการดำเนินการ?',
                html: (incEditing ? 'คุณต้องการบันทึกการแก้ไขรายรับหรือไม่?' : 'คุณต้องการเพิ่มรายรับหรือไม่?') + incSplitText,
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
                        url: incEditing ? '{{$page_url}}/update-income/' + incEditing : '{{$page_url}}',
                        type: 'POST',
                        data: formData,
                        contentType: false, // ไม่ต้องกำหนด contentType
                        processData: false, // ไม่ต้องแปลงข้อมูล FormData
                        success: function(response) {
                            if(response == true && incEditing){
                                Swal.fire('บันทึกการแก้ไขรายรับเรียบร้อยแล้ว', '', 'success');
                                $('#income').modal('hide'); // hidden.bs.modal คืนฟอร์มเป็นโหมดเพิ่ม
                                loadData(page); summary(); loadCategories();
                                reopenView(incEditing);
                                return;
                            }
                            if(response == true){
                                $('#insert_income')[0].reset();
                                togglePaymentChannel('income', '#insert_income'); // reset() ไม่ยิง change → คืนช่องโอนเงิน/สลิปให้ตรงกับ เงินสด
                                incSplitSyncMode(); // reset() คืนเป็น "ชำระใบเดียว" → ซ่อนกล่องใบเสร็จที่ 2
                                $('#preview_income_evidence').empty().hide();
                                Swal.fire('เพิ่มรายรับเรียบร้อยแล้ว', '', 'success');
                                $('#income').modal('hide');
                                loadData(page);
                                loadCategories(); // หมวดที่พิมพ์เพิ่มใหม่ → เข้า dropdown ทุกตัว (ฟิลเตอร์/ฟอร์ม)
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
        $(document).ready(function() {
            $('input[type="radio"]').click(function() {
                var inputValue = $(this).attr("value");
                var targetBox = $("." + inputValue);
                $(".box").not(targetBox).hide();
                $(targetBox).show();
            });
        });
        
        $('#bs-datepicker-format').datepicker({
            format: 'dd/mm/yyyy', // กำหนดรูปแบบวันที่
            autoclose: true,      // ปิด datepicker เมื่อเลือกวันที่
            todayHighlight: true  // ไฮไลต์วันที่ปัจจุบัน
        });
        $('#bs-datepicker-format-2').datepicker({
            format: 'dd/mm/yyyy', // กำหนดรูปแบบวันที่
            autoclose: true,      // ปิด datepicker เมื่อเลือกวันที่
            todayHighlight: true  // ไฮไลต์วันที่ปัจจุบัน
        });
        $('#selectRoom').select2();
        $('#selectRoomIncome').select2();
        // หมวดหมู่ในฟอร์มเพิ่มรายจ่าย/รายรับ — พิมพ์ชื่อที่ยังไม่มี → "+ เพิ่มหมวดใหม่" (แบบ Horga)
        //   ค่าที่ส่งไป = "new:<ชื่อ>" → IncomeExpensesController::store สร้างหมวดตามประเภทของฟอร์ม แล้วใช้ id นั้น
        function initCategoryTagSelect(sel) {
            var $sel = $(sel);
            $sel.select2({
                tags: true,
                dropdownParent: $sel.parent(),
                placeholder: 'เลือก หรือพิมพ์ชื่อหมวดใหม่',
                language: { noResults: function () { return 'พิมพ์ชื่อหมวดใหม่ได้เลย'; } },
                createTag: function (params) {
                    var term = $.trim(params.term);
                    if (!term) return null;
                    var exists = $sel.find('option').filter(function () {
                        return $.trim($(this).text()).toLowerCase() === term.toLowerCase();
                    }).length;
                    if (exists) return null; // มีชื่อนี้แล้ว → ให้เลือกตัวเดิม ไม่สร้างซ้ำ
                    return { id: 'new:' + term, text: term, newTag: true };
                },
                templateResult: function (d) {
                    if (!d.newTag) return d.text;
                    return $('<span>').append($('<i class="ti ti-plus me-1"></i>'), document.createTextNode('เพิ่มหมวดใหม่ "' + d.text + '"'));
                },
                insertTag: function (data, tag) { data.unshift(tag); } // ตัวเลือก "เพิ่มหมวดใหม่" ขึ้นบนสุด
            });
        }
        initCategoryTagSelect('#select2IE1');           // หมวดหมู่ (เพิ่มรายจ่าย)
        initCategoryTagSelect('#selectCategoryIncome'); // หมวดหมู่ (เพิ่มรายรับ)
        $('#select2IERoom').select2(); // ฟิลเตอร์ค้นหาตามเลขห้อง (ห้องเยอะ ต้องพิมพ์ค้นได้)

        // ช่องทางการชำระเงิน (รายรับ / รายจ่าย): โอนเงิน = แสดงบัญชี + สลิป, บัตรเครดิต = ย้ายช่องสลิปไปไว้ใต้ตัวเลือกบัตรเครดิต
        function togglePaymentChannel(prefix, form) {
            var ch = $(form).find('input[name="payment_channel"]:checked').val();
            $('#' + prefix + 'TransferBox').toggle(ch === '2');
            // บัตรเครดิต(3) / Agoda(4) / Expedia(5) / Airbnb(6) ต้องแนบหลักฐาน → ย้ายกล่องแนบสลิปไปไว้ใต้ตัวเลือกที่เลือก
            if (ch === '3' || ch === '4' || ch === '5' || ch === '6') {
                $('#' + prefix + 'SlipCredit').insertAfter($(form).find('input[name="payment_channel"]:checked').closest('div')).append($('#' + prefix + 'SlipBox')).show();
            } else {
                $('#' + prefix + 'TransferBox').append($('#' + prefix + 'SlipBox'));
                $('#' + prefix + 'SlipCredit').hide();
            }
        }
        $('#insert_expenses').on('change', 'input[name="payment_channel"]', function () { togglePaymentChannel('expense', '#insert_expenses'); });
        $('#insert_income').on('change', 'input[name="payment_channel"]', function () { togglePaymentChannel('income', '#insert_income'); });

        // ===== รายรับ: แยกชำระ 2 ใบ (จ่ายพร้อมกัน) =====
        function incSplitActive() { return $('.inc-split-mode:checked').val() === 'split'; }
        function incSplitFmt(n) { return Number(n || 0).toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 2 }); }
        // ยอดรวมของตารางรายการชำระเงิน (รายการ − ส่วนลด) — สูตรเดียวกับ calculatePrice / server
        function incSplitTotal() {
            var total = 0;
            $('#insert_income .insert_calculate').each(function () {
                var v = parseFloat(String(this.value).replace(/,/g, ''));
                if (isNaN(v)) return;
                total += $(this).hasClass('discount_price') ? -v : v;
            });
            return Math.round(total * 100) / 100;
        }
        function incSplitSync() {
            var total = incSplitTotal(), a1 = $('#inc_split_amount_1').val();
            $('.inc-split-total').text(incSplitFmt(total));
            $('#inc_split_amount_2').text(a1 === '' ? '-' : incSplitFmt(total - (parseFloat(a1) || 0)));
        }
        function incSplitSyncChannel2() {
            var on = incSplitActive(), ch = $('.inc_payment_channel_2:checked').val();
            $('#incPay2Detail').toggle(on && ['2', '3', '4', '5', '6'].indexOf(ch) !== -1);
            $('#incPay2BankBox').toggle(ch === '2');
            $('#income_ref_bank_id_2').prop('disabled', !(on && ch === '2'));
            $('#income_evidence_2').prop('disabled', !(on && ch !== '1'));
        }
        function incSplitSyncMode() {
            var on = incSplitActive();
            $('#inc_split_pay').val(on ? 1 : 0);
            $('#incPay2, .inc-split-only').toggle(on);
            // แยกชำระ → กล่องใบเสร็จที่ 1 / 2 วางข้างกัน ; ชำระใบเดียว → หน้าตาเดิม
            $('#incPayCol1').toggleClass('col-12', !on).toggleClass('col-md-6', on);
            $('#incPayCard1').toggleClass('is-split', on);
            $('#inc_split_amount_1').prop('disabled', !on).prop('required', on);
            $('.inc_payment_channel_2').prop('disabled', !on);
            incSplitSync();
            incSplitSyncChannel2();
        }
        $('#insert_income').on('change', '.inc-split-mode', incSplitSyncMode);
        $('#insert_income').on('change', '.inc_payment_channel_2', incSplitSyncChannel2);
        $('#insert_income').on('input', '#inc_split_amount_1, .insert_calculate', incSplitSync);
        $('#insert_income').on('click', '.remove-row', function () { setTimeout(incSplitSync, 0); });
        function incSplitValidate() {
            if (!incSplitActive()) return true;
            var total = incSplitTotal(), a1 = parseFloat($('#inc_split_amount_1').val());
            if (total <= 0) { Swal.fire('ยอดรวมต้องมากกว่า 0', 'กรุณากรอกรายการชำระเงินก่อนแยกชำระ', 'warning'); return false; }
            if (isNaN(a1) || a1 <= 0 || a1 >= total) { Swal.fire('ยอดแยกชำระไม่ถูกต้อง', 'ยอดใบเสร็จที่ 1 ต้องมากกว่า 0 และน้อยกว่ายอดรวม ' + incSplitFmt(total) + ' บาท', 'warning'); return false; }
            return true;
        }
        incSplitSyncMode();

        // ===== รายจ่าย: แยกจ่าย 2 ใบ (จ่ายพร้อมกัน) — ยอดรวม = ช่อง "จำนวนเงิน" =====
        function expSplitActive() { return $('.exp-split-mode:checked').val() === 'split'; }
        function expSplitTotal() {
            var v = parseFloat(String($('#insert_expenses input[name="amount"]').val() || '').replace(/,/g, ''));
            return isNaN(v) ? 0 : Math.round(v * 100) / 100;
        }
        function expSplitSync() {
            var total = expSplitTotal(), a1 = $('#exp_split_amount_1').val();
            $('.exp-split-total').text(incSplitFmt(total));
            $('#exp_split_amount_2').text(a1 === '' ? '-' : incSplitFmt(total - (parseFloat(a1) || 0)));
        }
        function expSplitSyncChannel2() {
            var on = expSplitActive(), ch = $('.exp_payment_channel_2:checked').val();
            $('#expPay2Detail').toggle(on && ['2', '3', '4', '5', '6'].indexOf(ch) !== -1);
            $('#expPay2BankBox').toggle(ch === '2');
            $('#expense_ref_bank_id_2').prop('disabled', !(on && ch === '2'));
            $('#expense_evidence_2').prop('disabled', !(on && ch !== '1'));
        }
        function expSplitSyncMode() {
            var on = expSplitActive();
            $('#exp_split_pay').val(on ? 1 : 0);
            $('#expPay2, .exp-split-only').toggle(on);
            $('#expPayCol1').toggleClass('col-12', !on).toggleClass('col-md-6', on);
            $('#expPayCard1').toggleClass('is-split', on);
            $('#exp_split_amount_1').prop('disabled', !on).prop('required', on);
            $('.exp_payment_channel_2').prop('disabled', !on);
            expSplitSync();
            expSplitSyncChannel2();
        }
        $('#insert_expenses').on('change', '.exp-split-mode', expSplitSyncMode);
        $('#insert_expenses').on('change', '.exp_payment_channel_2', expSplitSyncChannel2);
        $('#insert_expenses').on('input', '#exp_split_amount_1, input[name="amount"]', expSplitSync);
        function expSplitValidate() {
            if (!expSplitActive()) return true;
            var total = expSplitTotal(), a1 = parseFloat($('#exp_split_amount_1').val());
            if (total <= 0) { Swal.fire('จำนวนเงินต้องมากกว่า 0', 'กรุณากรอกจำนวนเงินก่อนแยกจ่าย', 'warning'); return false; }
            if (isNaN(a1) || a1 <= 0 || a1 >= total) { Swal.fire('ยอดแยกจ่ายไม่ถูกต้อง', 'ยอดใบที่ 1 ต้องมากกว่า 0 และน้อยกว่าจำนวนเงิน ' + incSplitFmt(total) + ' บาท', 'warning'); return false; }
            return true;
        }
        expSplitSyncMode();
        document.getElementById('expense_evidence').addEventListener('change', function () { previewImages(this, 'preview_expense_evidence'); });
        document.getElementById('income_evidence').addEventListener('change', function () { previewImages(this, 'preview_income_evidence'); });
        
        document.getElementById('add_discount').addEventListener('click', function() {
            const tableBody = document.querySelector('#discount-table tbody');
            const newRow = document.createElement('tr');
            newRow.style.backgroundColor = 'rgb(252 228 228)'; // Set background color
            
            newRow.innerHTML = `
                <td>
                    <input name="payment_sd_list[title][]" type="text" class="form-control" placeholder="หัวข้อส่วนลด" required />
                </td>
                <td class="text-end">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <input name="payment_sd_list[price][]" type="number" class="form-control insert_calculate discount_price" oninput="calculatePrice()" placeholder="จำนวนเงิน" required style="flex: 1;" autocomplete=off/>
                        <input type="hidden" name="payment_sd_list[discount][]" value='1'>
                        <button type="button" class="btn btn-danger btn-sm remove-row">ลบ</button>
                    </div>
                </td>
            `;
            
            tableBody.appendChild(newRow);
            addRemoveEvent(newRow);
        });

        document.getElementById('add_expenses').addEventListener('click', function() {
            const tableBody = document.querySelector('#discount-table tbody');
            const newRow = document.createElement('tr');
            newRow.style.backgroundColor = 'rgb(255 240 225)'; // Set background color
            
            newRow.innerHTML = `
                <td>
                    <input name="payment_sd_list[title][]" type="text" class="form-control" placeholder="หัวข้อรายการ" required />
                </td>
                <td class="text-end">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <input name="payment_sd_list[price][]" type="number" class="form-control insert_calculate add_expenses_price" oninput="calculatePrice()" placeholder="จำนวนเงิน" required style="flex: 1;" autocomplete=off/>
                        <input type="hidden" name="payment_sd_list[discount][]" value='0'>
                        <button type="button" class="btn btn-danger btn-sm remove-row">ลบ</button>
                    </div>
                </td>
            `;
            
            tableBody.appendChild(newRow);
            addRemoveEvent(newRow);
        });

        function addRemoveEvent(row) {
            row.querySelector('.remove-row').addEventListener('click', function() {
                row.remove();
                calculatePrice();
            });
        }

        function calculatePrice() { 
            // var water_amount = ($('#water_unit').val()-0)*18
            // $('#text_water_amount').html(water_amount.toLocaleString());
            // $('#water_amount').val(water_amount);
            const inputs = document.querySelectorAll('.insert_calculate');  // เลือกทุก input ที่มี class="calculate"
            let total = 0;

            inputs.forEach(input => {
                // ลบเครื่องหมายจุลภาคจากค่าที่รับมา
                let value = input.value.replace(/,/g, ''); 
                
                if (value.trim() !== "" && !isNaN(value)) {
                    // ตรวจสอบว่า input มี class="discount_price" หรือไม่
                    if (input.classList.contains('discount_price')) {
                        // ถ้ามี class="discount_price", ลบค่าออกจาก total
                        total -= parseFloat(value.replace(/[^0-9.-]+/g, ""));
                    } else {
                        // ถ้าไม่มี class="discount_price", เพิ่มค่าเข้าไปใน total
                        if (!isNaN(value) && value.trim() !== "") {
                            total += parseFloat(value);
                        }
                    }
                }
            });
            $('.total-price').html(total.toLocaleString());

            // อัปเดตค่า total ใน span#total-price
            // document.getElementById('total-price').innerText = total.toLocaleString();
        }

        function export_excel() {
            $('.p_search').each(function () {
                var inputName = $(this).attr('name');
                var inputValue = $(this).val();
                searchData[inputName] = inputValue;
            });

            // สร้าง query string
            const queryString = new URLSearchParams(searchData).toString();

            // เปิดลิงก์พร้อม query string ในแท็บใหม่
            window.open('{{$page_url}}/export/excel?' + queryString, '_blank');
        }
        // พิมพ์ใบเสร็จของรายการเดียว (id = id ของแถวรายรับ-รายจ่าย ไม่ใช่ id ใบเสร็จ)
        function printPdfReceipt(id) {
            $.ajax({
                url: '/pdf/income-expenses/receipt/' + id,
                type: 'GET',
                success: function(html) {
                    const iframe = document.getElementById('print-iframe');
                    const doc = iframe.contentWindow.document;
                    doc.open();
                    doc.write(html);
                    doc.close();
                    iframe.onload = function () {
                        iframe.contentWindow.focus();
                        iframe.contentWindow.print();
                    };
                },
                error: function(xhr) {
                    Swal.fire('ไม่สามารถพิมพ์ใบเสร็จได้', '', 'error');
                    console.error(xhr.responseText);
                }
            });
        }

        // ===== แก้ไขใบเสร็จย้ายออก =====
        var moveOutEditId = null;
        function moeEsc(s) { return $('<div>').text(s == null ? '' : s).html(); }
        function addMoveOutLine(line) {
            line = line || { title: '', price: '', discount: 0 };
            $('#moe_table tbody').append(
                '<tr>'
                + '<td><input type="text" class="form-control form-control-sm moe-title" maxlength="255" required value="' + moeEsc(line.title) + '"></td>'
                + '<td><input type="number" class="form-control form-control-sm text-end moe-price" min="0" step="0.01" required value="' + moeEsc(line.price) + '"></td>'
                + '<td class="text-center"><input type="checkbox" class="form-check-input moe-discount"' + (line.discount == 1 ? ' checked' : '') + '></td>'
                + '<td><button type="button" class="btn btn-sm btn-icon btn-label-danger" onclick="$(this).closest(\'tr\').remove(); moeCalc();"><i class="ti ti-trash"></i></button></td>'
                + '</tr>'
            );
            moeCalc();
        }
        function moeCalc() {
            var total = 0;
            $('#moe_table tbody tr').each(function () {
                var p = parseFloat($(this).find('.moe-price').val()) || 0;
                var d = $(this).find('.moe-discount').is(':checked');
                $(this).find('.moe-title, .moe-price').toggleClass('text-danger', d);
                $(this).css('background-color', d ? 'rgb(252 228 228)' : ''); // แถวส่วนลดสีชมพู เหมือนแท็บย้ายออก
                total += d ? -p : p;
            });
            $('#moe_total').text(total.toLocaleString('th-TH', { minimumFractionDigits: 2, maximumFractionDigits: 2 }))
                .toggleClass('text-danger', total < 0);
            $('#moe_total_hint').text(total < 0 ? 'ยอดติดลบ = คืนเงินผู้เช่า → บันทึกเป็น "รายจ่าย"' : 'ยอดบวก = เก็บเงินผู้เช่า → บันทึกเป็น "รายรับ"');
        }
        $(document).on('input change', '#moe_table .moe-price, #moe_table .moe-discount', moeCalc);

        // ค่าน้ำ-ค่าไฟฟ้าสุดท้าย (เหมือน modal move-out-edit-meter ของแท็บย้ายออก)
        var moeMeter = {};
        function moeMeterUsed() {
            ['water', 'ele'].forEach(function (k) {
                var used = (parseFloat($('#moe_' + k + '_new').val()) || 0) - (parseFloat($('#moe_' + k + '_old').val()) || 0);
                $('#moe_' + k + '_used').val(used >= 0 ? used : 0);
            });
        }
        $(document).on('input', '#moe_meter_box input', moeMeterUsed);
        function moeToggleMeter() {
            if ($('#moe_meter_box').is(':visible')) { $('#moe_meter_box').slideUp(150); return; }
            $('#moe_water_old').val(moeMeter.water_old || 0); $('#moe_water_new').val(moeMeter.water_new || 0);
            $('#moe_ele_old').val(moeMeter.ele_old || 0);     $('#moe_ele_new').val(moeMeter.ele_new || 0);
            $('#moe_water_rate').text(moeMeter.water_rate || 0); $('#moe_ele_rate').text((moeMeter.ele_rate || 0) + (parseInt(moeMeter.ele_mult, 10) > 1 ? ' (มิเตอร์ 3 เฟส: หน่วย x ' + moeMeter.ele_mult + ')' : ''));
            moeMeterUsed();
            $('#moe_meter_box').slideDown(150);
        }
        function moeAddMeterLines() {
            var w = { o: parseFloat($('#moe_water_old').val()) || 0, n: parseFloat($('#moe_water_new').val()) || 0 };
            var e = { o: parseFloat($('#moe_ele_old').val()) || 0, n: parseFloat($('#moe_ele_new').val()) || 0 };
            w.u = Math.max(w.n - w.o, 0); e.u = Math.max(e.n - e.o, 0);
            // แทนที่รายการค่าน้ำ/ค่าไฟฟ้าเดิม (กันคิดซ้ำ) — รูปแบบชื่อเดียวกับแท็บย้ายออก
            $('#moe_table tbody tr').filter(function () {
                return /^ค่า(น้ำ|ไฟฟ้า)\s*\(/.test($.trim($(this).find('.moe-title').val()));
            }).remove();
            addMoveOutLine({ title: 'ค่าน้ำ (' + w.n + ' - ' + w.o + ' = ' + w.u + ' ยูนิต)', price: (w.u * (moeMeter.water_rate || 0)).toFixed(2), discount: 0 });
            // มิเตอร์ไฟ 3 เฟส: หน่วยที่คิดเงิน = หน่วยหน้าปัด x ตัวคูณของสาขา
            var em = parseInt(moeMeter.ele_mult, 10) > 1 ? parseInt(moeMeter.ele_mult, 10) : 1;
            var eText = e.n + ' - ' + e.o + ' = ' + (e.u * em) + ' ยูนิต'; // 3 เฟส: เลขหน้าปัดไม่คูณ คูณเฉพาะหน่วยที่ใช้ เช่น (40 - 22 = 720 ยูนิต)
            addMoveOutLine({ title: 'ค่าไฟฟ้า (' + eText + ')', price: (e.u * em * (moeMeter.ele_rate || 0)).toFixed(2), discount: 0 });
            moeMeter = $.extend(moeMeter, { water_old: w.o, water_new: w.n, ele_old: e.o, ele_new: e.n });
            $('#moe_meter_box').slideUp(150);
        }

        function editMoveOutReceipt(id) {
            $.get("{{ $page_url }}/move-out-receipt/" + id)
                .done(function (res) {
                    moveOutEditId = id;
                    moeMeter = res.meter || {};
                    $('#moe_meter_box').hide();
                    $('#moe_receipt_number').text(res.receipt_number || '');
                    $('#moe_invoice_number').text(res.invoice_number || '-');
                    $('#moe_room').text(res.room || '-');
                    $('#moe_remark').val(res.remark || '');
                    $('#moe_table tbody').empty();
                    (res.lines || []).forEach(function (l) { addMoveOutLine(l); });
                    if (!(res.lines || []).length) addMoveOutLine();
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('insurance')).hide();
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('moveOutEditModal')).show();
                })
                .fail(function (xhr) {
                    Swal.fire((xhr.responseJSON && xhr.responseJSON.message) || 'ไม่สามารถเปิดใบเสร็จได้', '', 'error');
                });
        }

        function saveMoveOutReceipt(e) {
            e.preventDefault();
            var lines = [];
            $('#moe_table tbody tr').each(function () {
                lines.push({
                    title: $.trim($(this).find('.moe-title').val()),
                    price: $(this).find('.moe-price').val(),
                    discount: $(this).find('.moe-discount').is(':checked') ? 1 : 0
                });
            });
            if (!lines.length) { Swal.fire('ต้องมีรายการอย่างน้อย 1 รายการ', '', 'warning'); return; }
            $('#moe_submit').prop('disabled', true);
            $.ajax({
                type: 'POST',
                url: "{{ $page_url }}/move-out-receipt/" + moveOutEditId,
                data: { _token: "{{ csrf_token() }}", lines: lines, remark: $('#moe_remark').val() },
            }).done(function () {
                bootstrap.Modal.getOrCreateInstance(document.getElementById('moveOutEditModal')).hide();
                Swal.fire('แก้ไขใบเสร็จย้ายออกเรียบร้อยแล้ว', '', 'success');
                loadData(page);
                summary();
                reopenView(moveOutEditId);
            }).fail(function (xhr) {
                var j = xhr.responseJSON || {};
                var msg = j.message || 'บันทึกไม่สำเร็จ';
                if (j.errors) msg = Object.values(j.errors)[0][0];
                Swal.fire(msg, '', 'error');
            }).always(function () {
                $('#moe_submit').prop('disabled', false);
            });
        }

        function cancelReceipt(id) {
            // ปุ่มอยู่ในหน้าต่างรายละเอียด (#insurance) — ปิดก่อน ไม่งั้น focus trap ของ modal แย่งช่องกรอกเหตุผลของ Swal
            bootstrap.Modal.getOrCreateInstance(document.getElementById('insurance')).hide();
            Swal.fire({
                title: 'ยืนยันการดำเนินการ?',
                text: 'คุณต้องการ ยกเลิก ใบเสร็จ หรือไม่?',
                icon: 'warning',
                input: 'textarea',
                inputLabel: 'เหตุผลการยกเลิก',
                inputPlaceholder: 'กรอกเหตุผลการยกเลิก...',
                showCancelButton: true,
                confirmButtonText: 'ตกลง',
                cancelButtonText: 'ยกเลิก',
                focusConfirm: false
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        type: "POST",
                        url: "{{ $page_url }}/cancel-receipt/" + id,
                        data: {
                            _token: "{{ csrf_token() }}",
                            remark: result.value
                        },
                        success: function(response) {
                            if(response == true){
                                Swal.fire('ยกเลิก ใบเสร็จ เรียบร้อยแล้ว', '', 'success');
                                loadData(page);
                                summary();
                                reopenView(id);
                            }else{
                                Swal.fire('ไม่สามารถยกเลิกใบเสร็จได้', '', 'error');
                            }
                        },
                        error: function (xhr) {
                            const message = xhr.responseJSON && xhr.responseJSON.message
                                ? xhr.responseJSON.message
                                : 'เกิดข้อผิดพลาด';
                            Swal.fire(message, '', 'error');
                            console.error('เกิดข้อผิดพลาด:', xhr);
                        }
                    });
                }
            });
        }

        // ===================== จัดการหมวดหมู่ =====================
        // Flow: เลือกแท็บ รายรับ/รายจ่าย → แก้ไขชื่อในแถว (กดดินสอ → ช่องกรอก + บันทึก/ยกเลิก) / เพิ่มที่แถวล่าง (ประเภท = แท็บ)
        var categoryCache = [];
        var categoryTab = 1;
        var categoryEditingId = null;
        var CAT_TYPE_NAME = { 1: 'รายรับ', 2: 'รายจ่าย' };

        function escHtml(s) { return $('<div>').text(s == null ? '' : s).html(); }
        function catToast(title, icon) {
            Swal.fire({ toast: true, position: 'top-end', icon: icon || 'success', title: title, timer: 1600, showConfirmButton: false });
        }

        function loadCategories(cb) {
            $.get('{{ $page_url }}/category', function (rows) {
                categoryCache = rows;
                renderCategoryList();
                refreshCategorySelects(rows);
                if (cb) cb();
            });
        }

        function switchCategoryTab(type) {
            categoryTab = type;
            categoryEditingId = null;
            $('#categoryModal .cat-tabs .nav-link').removeClass('active')
                .filter('[data-type="' + type + '"]').addClass('active');
            $('#cat_add_icon').removeClass('t1 t2').addClass('t' + type);
            $('#cat_add_name').val('').attr('placeholder', type == 2
                ? 'ชื่อหมวดรายจ่ายใหม่ เช่น ค่าซ่อมบำรุง'
                : 'ชื่อหมวดรายรับใหม่ เช่น ค่าเช่าที่จอดรถ');
            renderCategoryList();
        }

        // เหตุผลที่ลบไม่ได้ (แสดงเป็นข้อความแทนปุ่มลบ)
        function categoryLockReason(c) {
            if (c.is_system) return 'หมวดของระบบ';
            if (c.used > 0) return 'มีรายการใช้อยู่';
            return '';
        }

        function renderCategoryList() {
            $('#cat_count_1').text(categoryCache.filter(function (c) { return c.type != 2; }).length);
            $('#cat_count_2').text(categoryCache.filter(function (c) { return c.type == 2; }).length);

            var rows = categoryCache.filter(function (c) { return (c.type == 2 ? 2 : 1) == categoryTab; });
            if (!rows.length) {
                $('#category_rows').html('<div class="cat-item text-muted justify-content-center">ยังไม่มีหมวด' + CAT_TYPE_NAME[categoryTab] + ' — เพิ่มได้ที่ช่องด้านล่าง</div>');
                return;
            }

            var html = '';
            $.each(rows, function (i, c) {
                var icon = '<div class="cat-icon t' + categoryTab + '"><i class="ti ti-tag"></i></div>';
                var meta = c.used > 0 ? 'ใช้ใน ' + Number(c.used).toLocaleString() + ' รายการ' : 'ยังไม่มีรายการใช้';

                if (categoryEditingId == c.id) {
                    // โหมดแก้ไขในแถว
                    html += '<form class="cat-item editing" onsubmit="saveCategoryEdit(event, ' + c.id + ')">'
                        + icon
                        + '<div class="flex-grow-1">'
                        +   '<input type="text" class="form-control" id="cat_edit_name" maxlength="225" value="' + escHtml(c.name) + '" required>'
                        +   '<div class="mt-2 d-flex align-items-center gap-2 cat-meta">'
                        +     '<span>ประเภท:</span>'
                        +     '<select class="form-select form-select-sm" id="cat_edit_type" style="width:auto;">'
                        +       '<option value="1"' + (categoryTab == 1 ? ' selected' : '') + '>รายรับ</option>'
                        +       '<option value="2"' + (categoryTab == 2 ? ' selected' : '') + '>รายจ่าย</option>'
                        +     '</select>'
                        +   '</div>'
                        + '</div>'
                        + '<button type="submit" class="btn btn-sm btn-main text-nowrap"><i class="ti ti-check me-1"></i>บันทึก</button>'
                        + '<button type="button" class="btn btn-sm btn-label-secondary text-nowrap" onclick="cancelCategoryEdit()">ยกเลิก</button>'
                        + '</form>';
                    return;
                }

                var lock = categoryLockReason(c);
                html += '<div class="cat-item">'
                    + icon
                    + '<div class="flex-grow-1">'
                    +   '<div class="cat-name">' + escHtml(c.name)
                    +     (c.is_system ? ' <span class="badge bg-label-secondary ms-1" style="font-size:11px;">ระบบ</span>' : '')
                    +   '</div>'
                    +   '<div class="cat-meta">' + meta + '</div>'
                    + '</div>'
                    + '<button type="button" class="btn btn-sm btn-label-warning text-nowrap" onclick="editCategory(' + c.id + ')"><i class="ti ti-pencil me-1"></i>แก้ไข</button>'
                    + (lock
                        ? '<span class="cat-lock" title="ลบไม่ได้"><i class="ti ti-lock"></i> ลบไม่ได้ · ' + lock + '</span>'
                        : '<button type="button" class="btn btn-sm btn-label-danger text-nowrap" onclick="deleteCategory(' + c.id + ')"><i class="ti ti-trash me-1"></i>ลบ</button>')
                    + '</div>';
            });
            $('#category_rows').html(html);
            if (categoryEditingId) $('#cat_edit_name').trigger('focus').select();
        }

        function editCategory(id) { categoryEditingId = id; renderCategoryList(); }
        function cancelCategoryEdit() { categoryEditingId = null; renderCategoryList(); }

        // อัปเดต dropdown หมวดหมู่บนหน้า (ฟิลเตอร์ + ฟอร์มเพิ่มรายรับ/รายจ่าย) โดยคงค่าที่เลือกไว้
        //   จัดกลุ่มเป็น optgroup ตามประเภท — ฟอร์มรายรับเอาหมวดรายรับขึ้นก่อน, ฟอร์มรายจ่ายเอาหมวดรายจ่ายขึ้นก่อน
        function refreshCategorySelects(rows) {
            function group(type) {
                var list = rows.filter(function (c) { return (c.type == 2 ? 2 : 1) == type; });
                if (!list.length) return '';
                return '<optgroup label="หมวด' + CAT_TYPE_NAME[type] + '">'
                    + list.map(function (c) { return '<option value="' + c.id + '">' + escHtml(c.name) + '</option>'; }).join('')
                    + '</optgroup>';
            }
            [
                ['#select2IEC2', true, [1, 2]],           // ฟิลเตอร์
                ['#selectCategoryIncome', false, [1, 2]], // ฟอร์มเพิ่มรายรับ
                ['#select2IE1', false, [2, 1]]            // ฟอร์มเพิ่มรายจ่าย
            ].forEach(function (cfg) {
                var $sel = $(cfg[0]);
                if (!$sel.length) return;
                var current = $sel.val();
                var opts = cfg[1] ? '<option value="all">หมวดหมู่ทั้งหมด</option>' : '';
                cfg[2].forEach(function (t) { opts += group(t); });
                $sel.html(opts);
                if (current && $sel.find('option[value="' + current + '"]').length) {
                    $sel.val(current);
                } else if (!cfg[1]) {
                    var def = rows.find(function (c) { return c.name == 'ค่าบริการพิเศษ'; });
                    if (def) $sel.val(def.id);
                }
                $sel.trigger('change.select2'); // อัปเดตการแสดงผล select2 โดยไม่ยิง onchange (ไม่ reload ตาราง)
            });
        }

        function categoryError(xhr) {
            var msg = 'เกิดข้อผิดพลาด';
            if (xhr.responseJSON) {
                if (xhr.responseJSON.errors) {
                    msg = Object.values(xhr.responseJSON.errors).map(function (v) { return v[0]; }).join('<br>');
                } else if (xhr.responseJSON.message) {
                    msg = xhr.responseJSON.message;
                }
            }
            Swal.fire({ title: 'ไม่สำเร็จ', html: msg, icon: 'error' });
        }

        function postCategory(data, done) {
            data._token = '{{ csrf_token() }}';
            $.ajax({ type: 'POST', url: '{{ $page_url }}/category', data: data, success: done, error: categoryError });
        }

        $('#categoryAddForm').on('submit', function (e) {
            e.preventDefault();
            var name = $.trim($('#cat_add_name').val());
            if (!name) { $('#cat_add_name').trigger('focus'); return; }
            postCategory({ name: name, type: categoryTab }, function () {
                $('#cat_add_name').val('');
                loadCategories();
                catToast('เพิ่มหมวด' + CAT_TYPE_NAME[categoryTab] + ' "' + name + '" แล้ว');
            });
        });

        function saveCategoryEdit(e, id) {
            e.preventDefault();
            var name = $.trim($('#cat_edit_name').val());
            var type = parseInt($('#cat_edit_type').val(), 10);
            if (!name) { $('#cat_edit_name').trigger('focus'); return; }
            postCategory({ id: id, name: name, type: type }, function () {
                categoryEditingId = null;
                loadCategories(function () {
                    if (type != categoryTab) {
                        switchCategoryTab(type); // ย้ายประเภท → พาไปแท็บใหม่ให้เห็นว่าย้ายไปแล้ว
                        catToast('ย้าย "' + name + '" ไปหมวด' + CAT_TYPE_NAME[type] + 'แล้ว');
                    } else {
                        catToast('บันทึกแล้ว');
                    }
                });
                loadData(page); // ชื่อหมวดในตารางรายรับ-รายจ่ายเปลี่ยนตาม
            });
        }

        function deleteCategory(id) {
            var c = categoryCache.find(function (x) { return x.id == id; });
            Swal.fire({
                title: 'ลบหมวดหมู่?',
                html: 'ต้องการลบหมวด <b>' + escHtml(c ? c.name : '') + '</b> หรือไม่?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'ลบ',
                cancelButtonText: 'ยกเลิก'
            }).then(function (result) {
                if (!result.isConfirmed) return;
                $.ajax({
                    type: 'POST',
                    url: '{{ $page_url }}/category/delete/' + id,
                    data: { _token: '{{ csrf_token() }}' },
                    success: function () {
                        loadCategories();
                        catToast('ลบหมวดหมู่แล้ว');
                    },
                    error: categoryError
                });
            });
        }

        $('#categoryModal').on('show.bs.modal', function () {
            switchCategoryTab(1);
            loadCategories();
        });
        loadCategories(); // จัดกลุ่ม dropdown หมวดหมู่ตามประเภทตั้งแต่โหลดหน้า

        function printPdfBill() {

            $('.p_search').each(function () {
                var inputName = $(this).attr('name');
                var inputValue = $(this).val();
                searchData[inputName] = inputValue;
            });

            // สร้าง query string
            const queryString = new URLSearchParams(searchData).toString();

            $.ajax({
                url: '/pdf/income-expenses-all/1?' + queryString,
                type: 'GET',
                success: function(html) {
                    const iframe = document.getElementById('print-iframe');
                    const doc = iframe.contentWindow.document;
                    doc.open();
                    doc.write(html);
                    doc.close();
                    iframe.onload = function () {
                        iframe.contentWindow.focus();
                        iframe.contentWindow.print();
                    };
                },
                error: function(xhr) {
                    alert('เกิดข้อผิดพลาด');
                    console.error(xhr.responseText);
                }
            });
        }
        </script>
    {{-- <script src="assets/vendor/libs/select2/select2.js"></script>
    <script src="assets/vendor/libs/bootstrap-select/bootstrap-select.js"></script>
    <script src="assets/js/forms-selects.js"></script> --}}

</body>

</html>