<!doctype html>

<html lang="en" class="light-style layout-navbar-fixed layout-menu-fixed layout-compact" dir="ltr"
    data-theme="theme-default" data-assets-path="assets/" data-template="horizontal-menu-template">

<head>
    @include('layout/inc_header')
    <title>Dashboard - CRM | Vuexy - Bootstrap Admin Template</title>
</head>
<style>
    .table th {
        font-size: 15px;
        font-weight: bold;
        /* border: 1px solid black */
    }
    .table td {
        padding-top: 14px;
        padding-bottom: 14px;
    }
    .modalHeadDecor .modal-header {
        padding: 0;
    }

    .modalHeadDecor .modal-title {
        padding: 1.25rem 1.5rem 1.25rem;
        color: white;
        background-color: #54BAB9;
        position: relative;
    }

    .modalHeadDecor .modal-title::after {
        position: absolute;
        top: 0;
        right: -65px;
        content: '';
        width: 0;
        height: 0;
        border-top: 65px solid #54BAB9;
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
                                                    <i class="tf-icons ti ti-sitemap text-main ti-xl" style="margin-right: 10px;"></i>
                                                    ค้างชำระ
                                                </h4>
                                            </div>
                                            <div class="col-sm-6 col-lg-6 text-danger">
                                                <div class="card card-border-shadow-danger">
                                                    <div class="card-body">
                                                        <div class="d-flex align-items-center pb-1">
                                                            <div class="avatar me-2" style="cursor: unset;">
                                                            <span class="avatar-initial rounded bg-label-danger"><i class="ti ti-alert-octagon ti-md"></i></span>
                                                            </div>
                                                            <h4 class="ms-1 mb-0 text-danger">{{ number_format($summary['overdueRoomCount']) }} ห้อง</h4>
                                                        </div>
                                                        <p class="mb-1">ห้องที่ค้างชำระ</p>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-sm-6 col-lg-6">
                                                <div class="card card-border-shadow-danger" style="background-color: #f8eae4;">
                                                    <div class="card-body">
                                                        <div class="d-flex align-items-center mb-2 pb-1">
                                                            <h4 class="ms-1 mb-0 text-danger">{{ number_format($summary['overdueTotalAmount']) }} บาท</h4>
                                                        </div>
                                                        <p class="mb-1">รวมยอดค้างชำระทั้งหมด</p>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row border-top border-light p-3">
                                        <div class="row mt-3">
                                            <div class="col-md-12" style="padding-right: unset !important;">
                                                <div class="input-group input-group-merge">
                                                    <span class="input-group-text" id="basic-addon-search31"><i class="ti ti-search"></i></span>
                                                    <input
                                                        name="search"
                                                        type="text"
                                                        class="form-control p_search"
                                                        placeholder="Search..."
                                                        aria-label="Search..."
                                                        oninput="loadData('{{$page_url}}/datatable')"
                                                        aria-describedby="basic-addon-search31" />
                                                  </div>
                                                  </div>
                                                
                                    </div>
                                        <div class="col-lg-4 mt-4">
                                            <div class="d-flex align-items-center mb-2 mb-md-0">
                                                <label class="">Show</label>
                                                <select  onchange='loadData("{{$page_url}}/datatable")' name="limit" class="form-select ms-2 me-2 p_search" style="width:100px">
                                                    <option value="10">10</option>
                                                    <option value="25">25</option>
                                                    <option value="50">50</option>
                                                    <option value="75">75</option>
                                                    <option value="100">100</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-lg-8 mt-4 text-end">
                                                <button
                                                    class="btn btn-secondary add-new btn-primary me-2 ms-sm-0 waves-effect waves-light"
                                                    tabindex="0" aria-controls="DataTables_Table_0"
                                                    type="button"
                                                    onclick="prinEverduetPdf()">
                                                    <span>
                                                        <i class="ti ti-file-upload me-0 me-sm-1"></i>
                                                        <span class="d-none d-sm-inline-block">พิมพ์
                                                        </span>
                                                    </span>
                                                </button>
                                                <div class="btn-group">
                                                    <button
                                                        class="btn btn-success buttons-collection  btn-warning waves-effect waves-light"
                                                        tabindex="0" aria-controls="DataTables_Table_0"
                                                        type="button" aria-haspopup="dialog"
                                                        aria-expanded="false"
                                                        onclick="exportEverduetExcel()">
                                                        <span><i class="ti ti-upload me-1"></i>ดาวน์โหลด
                                                            Excel
                                                        </span>
                                                    </button>
                                                </div>
                                        </div>
                                        
                                    </div>
                                    <div class="card-body px-0 pt-0" id="table-data">
                                                    {{-- ตารางอยู่ตรงนี้นะจ๊ะ --}}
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
    <!--set rent Modal -->
    
    <div class="modal fade modalHeadDecor" id="invoice" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
            <div class="modal-content rounded-0" id="viewInvoice">
                
            </div>
        </div>
    </div>
    
    <div class="modal fade modalHeadDecor" id="invoice-detail" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
            <div class="modal-content rounded-0" id="viewInvoiceDetail">
                
            </div>
        </div>
    </div>

    <iframe id="print-iframe" style="display: none;"></iframe>    

    <!-- / Layout wrapper -->
    @include('layout/inc_js')
    <script>
        var page = "{{$page_url}}/datatable";
        var searchData = {};
        loadData(page);

        function view_detail(id,de){
            // alert(46);
            // if(de == 'table'){
            //     status_detail_waiting_confirm = 0;
            // }else{
            //     status_detail_waiting_confirm = 1;
            // }
            $.ajax({
                type: "GET",
                url: "dashboard/bill/"+id+"/1",
                success: function(data) {
                    $("#viewInvoiceDetail").html(data);
                }
            });
        }

        // ปุ่มใน modal รายละเอียดบิล (dashboard/payment) เรียกสองฟังก์ชันนี้
        // เดิมไม่ได้ประกาศไว้ในหน้านี้ กดแล้ว ReferenceError → ปุ่มตายเงียบ ๆ
        function printPdfReceipt(id) {
            $.ajax({
                url: '/pdf/receipt/'+id,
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
                error: function (xhr) {
                    Swal.fire('เกิดข้อผิดพลาด', '', 'error');
                    console.error('เกิดข้อผิดพลาด:', xhr);
                }
            });
        }

        // ยกเลิกใบเสร็จ = ใบเสร็จเป็น "ยกเลิกแล้ว" (เก็บไว้ดูย้อนหลังในใบแจ้งหนี้) + เหตุผล + บิลกลับเป็นค้างชำระ
        //   เดิมเรียก bill/delete-receipt ซึ่งลบใบเสร็จและรายการรายรับทิ้ง
        function changeDeleteReceipt(receipt_id, invoice_id){
            Swal.fire({
                target: document.querySelector('.modal.show') || 'body', // วางใน modal ที่เปิดอยู่ → พิมพ์เหตุผลได้ (ไม่โดน focus trap)
                title: 'ยืนยันการดำเนินการ?',
                text: 'คุณต้องการ ยกเลิก ใบเสร็จ หรือไม่?',
                icon: 'warning',
                input: 'textarea',
                inputLabel: 'เหตุผลการยกเลิก',
                inputPlaceholder: 'กรอกเหตุผลการยกเลิก...',
                showCancelButton: true,
                confirmButtonText: 'ตกลง',
                cancelButtonText: 'ยกเลิก',
                showDenyButton: false,
                focusConfirm: false,
                didOpen: () => {
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        type: "POST",
                        url: "/bill/cancel-receipt/"+receipt_id,
                        data: {
                            _token: "{{ csrf_token() }}",
                            remark: result.value
                        },
                        success: function(response) {
                            if(response == true){
                                loadData(page);
                                Swal.fire('ยกเลิก ใบเสร็จ เรียบร้อยแล้ว', '', 'success');
                                view_detail(invoice_id, 'table');
                            }
                        },
                        error: function (xhr) {
                            Swal.fire('เกิดข้อผิดพลาด', '', 'error');
                            console.error('เกิดข้อผิดพลาด:', xhr);
                        }
                    });
                }
            });
        }

        function view(id){
            $.ajax({
                type: "GET",
                url: "{{ $page_url }}/overdue/"+id,
                success: function(data) {
                    $("#viewInvoice").html(data);
                }
            });
        }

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
                    $("#table-data").html(data);
                }
            });
            // alert(page);
        }
        
        function printPdf(id) {
            $.ajax({
                url: '/pdf/invoice/'+id,
                // url: '/pdf/overdue/invoice/'+id,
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
        function prinEverduetPdf() {
            // ส่งคำค้นไปด้วย ให้พิมพ์ได้ตรงกับที่กรองอยู่บนหน้าจอ (เหมือนปุ่ม Excel)
            $('.p_search').each(function () {
                searchData[$(this).attr('name')] = $(this).val();
            });

            $.ajax({
                url: '/pdf/overdue/all',
                // url: '/pdf/overdue/invoice/'+id,
                type: 'GET',
                data: { search: searchData.search || '' },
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

        function exportEverduetExcel() {

            $('.p_search').each(function () {
                var inputName = $(this).attr('name');
                var inputValue = $(this).val();
                searchData[inputName] = inputValue;
            });

            // แปลงเป็น query string
            const queryString = new URLSearchParams(searchData).toString();

            // สร้าง URL พร้อมพารามิเตอร์
            const targetUrl = `/dashboard/overdue/excel?${queryString}`;

            // เปิด URL ใหม่ (แท็บใหม่)
            window.open(targetUrl, '_blank');
        }

        $(document).ready(function() {
            $('input[type="radio"]').click(function() {
                var inputValue = $(this).attr("value");
                var targetBox = $("." + inputValue);
                $(".box").not(targetBox).hide();
                $(targetBox).show();
            });
        });
        </script>
    <script src="assets/vendor/libs/select2/select2.js"></script>
    <script src="assets/vendor/libs/bootstrap-select/bootstrap-select.js"></script>
    <script src="assets/js/forms-selects.js"></script>

</body>

</html>