<!doctype html>

<html lang="en" class="light-style layout-navbar-fixed layout-menu-fixed layout-compact" dir="ltr"
    data-theme="theme-default" data-assets-path="assets/" data-template="horizontal-menu-template">

<head>
    @include('layout/inc_header')
    <title>Dashboard - CRM | Vuexy - Bootstrap Admin Template</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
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
                                                    การชำระเงินล่วงหน้า
                                                </h4>
                                            </div>
                                        </div>
                                </div>
                                <div class="row border-bottom border-light p-3">
                                        <div class="row">
                                            <div class="col-md-4">
                                                <div class="input-group input-group-merge">
                                                    <span class="input-group-text" id="basic-addon-search31"><i class="ti ti-search"></i></span>
                                                    <input
                                                        name="search"
                                                        type="text"
                                                        class="form-control p_search"
                                                        placeholder="ค้นหารายการ"
                                                        aria-label="ค้นหารายการ"
                                                        oninput="loadData('{{$page_url}}/datatable')"
                                                        aria-describedby="basic-addon-search31" />
                                                </div>
                                            </div>
                                        </div>
                                    <div class="row mt-3">
                                        <div class="col-lg-4">
                                            <div class="d-flex align-items-center mb-2 mb-md-0">
                                                <label class="">Show</label>
                                                <select onchange='loadData("{{$page_url}}/datatable")' name="limit" class="form-select ms-2 me-2 p_search" style="width:100px">
                                                    <option value="25">25</option>
                                                    <option value="50">50</option>
                                                    <option value="100">100</option>
                                                    <option value="200">200</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-8 text-end" style="padding-right: unset !important;">
                                            <button
                                                    style="padding-right: 14px;padding-left: 14px;margin-right: 0px;"
                                                    class="btn btn-success buttons-collection  btn-info waves-effect waves-light"
                                                    tabindex="0" aria-controls="DataTables_Table_0"
                                                    type="button" aria-haspopup="dialog"
                                                    aria-expanded="false" data-bs-toggle="modal" data-bs-target="#income">
                                                <span><i class="ti ti-plus"></i> เพิ่มการชำระเงินล่วงหน้า</span>
                                            </button>
                                        </div>
                                    </div>
                                    </div>
                                        <div class="card-body px-0 pt-0">
                                            <div class="tab-content p-0" id="pills-tabContent">
                                                <div class="tab-pane fade show active" id="pills-profile" role="tabpanel"
                                                    aria-labelledby="pills-profile-tab" tabindex="0">
                                                    {{-- ตารางแสดงข้อมูล --}}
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
    <!--set rent Modal -->
    <div class="modal fade modalHeadDecor" id="income" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
            <div class="modal-content rounded-0">
                <div class="modal-header rounded-0">
                    <span class="modal-title">
                        <span class="h5" style="color: white;">เพิ่มการชำระเงินล่วงหน้า</span>
                    </span>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="insert_income" enctype="multipart/form-data">		
                    @csrf
                    <input type="hidden" name="type" value="1">
                <div class="modal-body">
                    <div class="row g-3 pb-4">
                        <div class="col-sm-12">
                            <label for="exampleFormControlInput1" class="form-label">รายละเอียด <span class="text-danger">*</span></label>
                            <input name="title" type="text" class="form-control" id="exampleFormControlInput1" placeholder="รายละเอียด" required/>
                        </div>
                        <div class="col-sm-12">
                            <label for="selectRoomIncome" class="form-label">การชำระเงินล่วงหน้าของห้อง <span class="text-danger">*</span></label>
                            <select name="ref_room_id" id="selectRoomIncome" class="select2 form-select form-select-lg" onchange="get_room_rental(this.value)" data-allow-clear="true" required>
                                {{-- ตัวเลือกว่างก่อน: บังคับเลือกห้องทุกครั้ง (เดิมค่าเริ่มต้น = ห้องแรก A101 โดยไม่รู้ตัว) --}}
                                <option value="">-- เลือกห้อง --</option>
                                @foreach ($room as $r)
                                        <option value="{{$r->id}}">{{$r->name}}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-12">
                            <label for="exampleFormControlInput2" class="form-label">จำนวนเงิน (บาท) <span class="text-danger">*</span></label>
                            <input name="amount" type="number" class="form-control" id="exampleFormControlInput2" placeholder="จำนวนเงิน (บาท)" oninput="edit_amount(this.value)" min="1" step="0.01" required />
                        </div>
                    </div>
                    <div class="mb-3 pb-4" style="border: 1px solid #dbdade;padding: 15px 2px;">
                        <div class="d-flex">
                            <div class="flex-grow-1 ms-3 g-3 row">
                                <b class="text-black">ช่องทางการชำระเงิน</b> <br>
                                <div class="col-sm-11">
                                    <input name="payment_channel" class="form-check-input" type="radio" id="defaultRadio1" value="1" checked onclick="togglePaymentFields()">
                                    <label class="form-check-label" for="defaultRadio1"> เงินสด </label>
                                </div>
                                
                                <div id="paymentDetails2">
                                    <div class="col-sm-6 mb-2">
                                        <label for="payment_date">วันที่ชำระเงิน</label>
                                        <input type="text" name="payment_date" class="form-control datepicker" id="payment_date" required autocomplete="off" value="{{date('d/m/Y')}}"/>
                                    </div>
                                </div>
                                <div class="col-sm-11">
                                    <input name="payment_channel" class="form-check-input" type="radio" id="defaultRadio2" value="2" onclick="togglePaymentFields()"> 
                                    <label class="form-check-label" for="defaultRadio2"> โอนเงิน </label>
                                </div>
                    
                                <!-- แสดงเมื่อเลือก โอนเงิน -->
                                <div id="paymentDetails" style="display:none;">
                                    
                                    <div class="col-sm-6 mb-2">
                                        <label>เลือกบัญชีธนาคาร</label>
                                        {{-- เดิม name="bank" + ไม่มี </select> ปิด → controller อ่าน ref_bank_id ไม่เจอ ธนาคารไม่ถูกบันทึก --}}
                                        <select class="select2 form-select mb-2" name="ref_bank_id" id="ref_bank_id">
                                            @foreach ($bank as $r_bank)
                                                <option value="{{ $r_bank->id }}">{{ $r_bank->bank.' '.$r_bank->bank_account_name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-sm-4 mb-2">
                                        <input type="hidden" name="">
                                    </div>
                                        {{-- <div class="col-sm-3 mb-2">
                                            <label for="transfer_time">เวลาโอนเงิน</label>
                                            <input type="time" name="transfer_time" class="form-control" id="transfer_time" autocomplete="off"/>
                                        </div> --}}
                                        <div class="col-sm-6 mb-2">
                                            <label for="payment_date2">วันที่โอนเงิน</label><span class="text-danger"> *</span>
                                            <input type="text" name="payment_date2" class="form-control datepicker" id="payment_date2" autocomplete="off" value="{{date('d/m/Y')}}" required/>
                                        </div>
                                    <div class="col-sm-10 mt-3" id="paymentSlipBox">
                                        <label for="paymentReceipt">แนบหลักฐานการโอน / สลิปบัตรเครดิต<span class="text-danger"> *</span></label>
                                        <input name="evidence_of_money_transfer" type="file" class="form-control mb-2" id="paymentReceipt" accept="image/*">
                                        <div class="preview-container p-2">
                                            <img id="preview1" src="" alt="Preview 1" style="display: none; width:30%">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="col-sm-11">
                                    <input name="payment_channel" class="form-check-input me-1" type="radio" id="defaultRadio3" value="3" onclick="togglePaymentFields()"> 
                                    <label class="form-check-label" for="defaultRadio3"> บัตรเครดิต </label>
                                </div>
                                {{-- เลือกบัตรเครดิต → ช่องแนบสลิปถูกย้ายมาไว้ตรงนี้ --}}
                                <div id="paymentSlipCredit" style="display:none;"></div>
                                <div class="col-sm-11">
                                    <input name="payment_channel" class="form-check-input me-1" type="radio" id="defaultRadio4" value="4" onclick="togglePaymentFields()"> 
                                    <label class="form-check-label" for="defaultRadio4"> Agoda </label>
                                </div>
                                <div class="col-sm-11">
                                    <input name="payment_channel" class="form-check-input me-1" type="radio" id="defaultRadio5" value="5" onclick="togglePaymentFields()"> 
                                    <label class="form-check-label" for="defaultRadio5"> Expedia </label>
                                </div>
                                <div class="col-sm-11">
                                    <input name="payment_channel" class="form-check-input me-1" type="radio" id="defaultRadio6" value="6" onclick="togglePaymentFields()"> 
                                    <label class="form-check-label" for="defaultRadio6"> Airbnb </label>
                                </div>
                                {{-- หมายเหตุการชำระเงิน → AdvanceReceiptController::store (receipts.remark) --}}
                                <div class="col-sm-11 mt-3">
                                    <label class="form-label">หมายเหตุการชำระเงิน</label>
                                    <textarea name="remark" class="form-control" rows="2" placeholder="หมายเหตุ"></textarea>
                                </div>

                                <div class="col-sm-11 mt-3">
                                    <b id="totalsplit">ยอดชำระเงินทั้งหมด&nbsp; <span class="total-price_2">0</span> &nbsp;บาท</b>
                                </div>
                            </div>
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

    <!-- / Layout wrapper -->
    @include('layout/inc_js')
    <script>
        var page = "{{$page_url}}/datatable";
        var searchData = {};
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
                }
            });
            // alert(page);
        }

        function Cancel(id){
            Swal.fire({
            title: 'ยกเลิกการชำระเงินล่วงหน้า',
            input: 'textarea',
            inputPlaceholder: 'กรอกเหตุผลในการยกเลิก...',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'ยืนยันยกเลิก',
            cancelButtonText: 'ปิด',
            inputValidator: (value) => {
                    if (!value) {
                        return 'กรุณากรอกหมายเหตุ!';
                    }
                }
            }).then((result) => {
                if (result.isConfirmed) {

                    $.ajax({
                        url: '{{$page_url}}/cancel',
                        type: 'POST',
                        data: {
                            _token: $('meta[name="csrf-token"]').attr('content'),
                            remark: result.value,
                            id: id
                        },
                        success: function() {
                            Swal.fire('สำเร็จ', 'ยกเลิกเรียบร้อยแล้ว', 'success');
                            loadData(page);
                        },
                        error: function (xhr) {
                            // เช่น เงินล่วงหน้าถูกหักบิลที่ชำระแล้ว → ยกเลิกไม่ได้
                            Swal.fire('ยกเลิกไม่สำเร็จ', (xhr.responseJSON && (xhr.responseJSON.message || xhr.responseJSON.text)) || '', 'error');
                        }
                    });

                }
            });
        }

        function viewCancelRemark(cancel_remark){
            Swal.fire({
                title: 'เหตุผลการยกเลิก',
                text: cancel_remark,
                icon: 'warning',
                confirmButtonText: 'ปิด'
            });
        }

        // เลือกห้อง → เติมข้อมูลผู้เช่าปัจจุบัน (เฉพาะเมื่อหน้ามีช่อง #renter_name ; หน้านี้ตอนนี้ไม่มี → ไม่ยิง request)
        function get_room_rental(id){
            if (!$("#renter_name").length || !id || id === '0') return;
            $.ajax({
                type: "GET",
                url: "room/get-room-current-renter/"+id,
                success: function(data) {
                    var r = data.renter;
                    $("#renter_name").val(r ? r.name : '');
                    $("#renter_address").val(data.renter_address || '');
                    $("#renter_phone").val(r ? (r.phone || '') : '');
                    $("#renter_id_card_number").val(r ? (r.id_card_number || '') : '');
                }
            });
        }
        //////////////// รายละเอียดการชำระเงิน ////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
        function togglePaymentFields() {
            const paymentChannel = document.querySelector('input[name="payment_channel"]:checked').value;
            const paymentDetails = document.getElementById('paymentDetails');
            const paymentDetails2 = document.getElementById('paymentDetails2');
            // ช่องแนบสลิปใช้ร่วมกัน: โอนเงิน = อยู่ในกล่องโอนเงิน, บัตรเครดิต = ย้ายไปไว้ใต้ตัวเลือกบัตรเครดิต
            // บัตรเครดิต(3) / Agoda(4) / Expedia(5) / Airbnb(6) ต้องแนบหลักฐาน → ย้ายกล่องแนบสลิปไปไว้ใต้ตัวเลือกที่เลือก
            if (paymentChannel == '3' || paymentChannel == '4' || paymentChannel == '5' || paymentChannel == '6') {
                $('#paymentSlipCredit').insertAfter($('input[name="payment_channel"]:checked').closest('div')).append($('#paymentSlipBox')).show();
            } else {
                $('#paymentDetails').append($('#paymentSlipBox'));
                $('#paymentSlipCredit').hide();
            }
            // หากเลือก โอนเงิน (value=2) ให้แสดงฟอร์มเพิ่ม
            if (paymentChannel == '2') {
                paymentDetails.style.display = 'block';
                paymentDetails2.style.display = 'none';
                $('#ref_bank_id').attr('required', true);
                $('#transfer_time').attr('required', true);
                $('#payment_date2').attr('required', true);
            } else {
                paymentDetails.style.display = 'none';
                paymentDetails2.style.display = 'block';
                $('#ref_bank_id').removeAttr('required');
                $('#transfer_time').removeAttr('required');
                $('#payment_date2').removeAttr('required')
            }
        }

        function handleFileInput(fileInputId, previewId) {
            const fileInput = document.getElementById(fileInputId);
            const previewImage = document.getElementById(previewId);

            fileInput.addEventListener('change', function () {
                const file = fileInput.files[0];

                if (file) {
                    const reader = new FileReader();

                    reader.onload = function (e) {
                        previewImage.src = e.target.result;
                        previewImage.style.display = 'block';  // แสดงภาพพรีวิว
                    };

                    reader.readAsDataURL(file);
                } else {
                    previewImage.style.display = 'none'; // ซ่อนพรีวิวถ้าไม่ได้เลือกไฟล์
                }
            });
        }
    
        handleFileInput('paymentReceipt', 'preview1');
        // เรียกใช้ฟังก์ชั่นเริ่มต้นเมื่อเพจโหลด
        togglePaymentFields();
        
        function edit_amount(v){
            // แปลง string เป็น number ก่อน
            let amount = parseFloat(v) || 0;
            $('.total-price_2').html(amount.toLocaleString());
        }
        //////////////// รายละเอียดการชำระเงิน ////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////

        $('#insert_income').submit(function(event) {
            event.preventDefault(); // ป้องกันการส่งฟอร์มปกติ
            if(!this.checkValidity()) {
                // ถ้าฟอร์มไม่ถูกต้อง
                this.reportValidity();
                return console.log('ฟอร์มไม่ถูกต้อง');
            }
            var formData = new FormData(this);
            // return alert(123);
            Swal.fire({
                title: 'ยืนยันการดำเนินการ?',
                text: 'คุณต้องการเพิ่มรายจ่ายหรือไม่?',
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
                                $('#insert_income')[0].reset();
                                // reset() เปลี่ยนค่าจริงของ select แต่ select2 ยังโชว์ห้องเดิม → ครั้งต่อไปบันทึกผิดห้อง; ต้อง trigger ให้ select2 อัปเดตตาม
                                $('#selectRoomIncome').val('').trigger('change');
                                $('#ref_bank_id').trigger('change');
                                $('#preview1').hide();
                                togglePaymentFields();
                                Swal.fire('เพิ่มการชำระเงินล่วงหน้าเรียบร้อยแล้ว', '', 'success');
                                $('#income').modal('hide');
                                loadData(page);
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
                                Swal.fire('เกิดข้อผิดพลาด', (xhr.responseJSON && xhr.responseJSON.message) || '', 'error');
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
        
        $('.datepicker').datepicker({
            format: 'dd/mm/yyyy', // กำหนดรูปแบบวันที่
            autoclose: true,      // ปิด datepicker เมื่อเลือกวันที่
            todayHighlight: true  // ไฮไลต์วันที่ปัจจุบัน
        });

        $('#selectRoomIncome').select2({ placeholder: '-- เลือกห้อง --', allowClear: true });
        
        document.getElementById('add_discount')?.addEventListener('click', function() {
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

        document.getElementById('add_expenses')?.addEventListener('click', function() {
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
        
        function printPdf(id) {
            $.ajax({
                url: '/pdf/receipt/'+id,
                type: 'GET',
                success: function(html) {
                    const iframe = document.getElementById('print-iframe');
                    const doc = iframe.contentWindow.document;
                    doc.open();
                    doc.write(html);
                    doc.close();

                    // รอโหลดก่อนค่อยพิมพ์
                    iframe.onload = function () {
                        iframe.contentWindow.focus();
                        iframe.contentWindow.print();
                    };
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
        }

        </script>
    {{-- <script src="assets/vendor/libs/select2/select2.js"></script>
    <script src="assets/vendor/libs/bootstrap-select/bootstrap-select.js"></script>
    <script src="assets/js/forms-selects.js"></script> --}}

</body>

</html>