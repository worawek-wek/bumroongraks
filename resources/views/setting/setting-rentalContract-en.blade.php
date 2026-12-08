<!doctype html>

<html lang="en" class="light-style layout-navbar-fixed layout-menu-fixed layout-compact" dir="ltr"
    data-theme="theme-default" data-assets-path="assets/" data-template="horizontal-menu-template">

<head>
    @include('layout/inc_header')
    <title>Dashboard - CRM | Vuexy - Bootstrap Admin Template</title>
</head>
<style>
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
                                <div class="card mb-3">
                                    <div class="card-header border-bottom border-light">
                                        <div class="row g-3 justify-content-between">
                                            <div class="col-sm-6">
                                                <h4 class="mb-0">
                                                    <i class="tf-icons ti ti-news text-main ti-md"></i>
                                                    สัญญาเช่า ภาษาอังกฤษ
                                                </h4>
                                            </div>
                                            <!-- <div class="col-sm-6 text-end">
                                                <button type="button" class="btn btn-main waves-effect waves-light"
                                                    data-bs-toggle="modal" data-bs-target="#addModal"><i
                                                        class="ti-xs ti ti-plus me-2"></i>เพิ่มบัญชี</button>
                                            </div> -->
                                            {{-- <div class="col-md-12 flex text-end" style="padding-right: unset !important;">
                                                <button
                                                        style="padding-right: 14px;padding-left: 14px;margin-right: 0px;"
                                                        class="btn btn-success buttons-collection  btn-info waves-effect waves-light"
                                                        tabindex="0" aria-controls="DataTables_Table_0"
                                                        type="button" aria-haspopup="dialog"
                                                        aria-expanded="false" data-bs-toggle="modal" data-bs-target="#addserviceModal">
                                                    <span><i class="ti ti-plus"></i> เพิ่มบริษัท</span>
                                                </button>
                                            </div> --}}
                                            {{-- <div class="col-sm-12">
                                                <label for="exampleFormControlInput1" class="form-label">ชื่อบริษัท</label>
                                                <input type="text" class="form-control" name="name" id="exampleFormControlInput1" placeholder="" value="{{ @$company['name'] ?? 'ORANGE TECHNOLOGY SOLUTION COMPANY LIMITED' }}" />
                                            </div>
                                            <div class="col-sm-12">
                                                <label for="exampleFormControlInput1" class="form-label">รายละเอียด</label>
                                                <input type="text" class="form-control" name="detail" id="exampleFormControlInput1" placeholder="" value="{{ @$company['detail'] ?? 'รับผิดชอบ ค่าเช่าห้อง' }} " />
                                            </div>
                                            <label class="form-label">เลือกรับผิดชอบ</label>
                                            <div class="d-flex gap-3 mt-0">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="period_type" id="daily" value="daily" checked>
                                                    <label class="form-check-label" for="daily">
                                                        ค่าเช่าห้อง
                                                    </label>
                                                </div>

                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="period_type" id="monthly" value="monthly">
                                                    <label class="form-check-label" for="monthly">
                                                        ค่านำค่าไฟ
                                                    </label>
                                                </div>

                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="period_type" id="yearly" value="yearly">
                                                    <label class="form-check-label" for="yearly">
                                                        ค่าบริการ
                                                    </label>
                                                </div>
                                            </div> --}}
                                        </div>
                                    </div>
                                    <div class="card-body pt-4">
                                        <button class="btn btn-outline-secondary waves-effect mb-4 me-2" onclick="location.href='/setting/rental-contract'">สัญญาเช่าภาษาไทย</button>
                                        <button class="btn btn-info waves-effect mb-4" style="cursor: none">สัญญาเช่าภาษาอังกฤษ</button>
                                        <form id="form_submit">
                                        @csrf
                                            <h4>คลิกเพื่อใส่ข้อมูล</h4>
                                            <div class="mb-3 d-flex gap-2 flex-wrap">
                                                <button type="button" data-text="{ชื่อหอพัก}" class="btn btn-outline-secondary waves-effect addCondition">ชื่อหอพัก</button>
                                                <button type="button" data-text="{ที่อยู่หอพัก}" class="btn btn-outline-secondary waves-effect addCondition">ที่อยู่หอพัก</button>
                                                <button type="button" data-text="{วันที่ปัจจุบัน}" class="btn btn-outline-secondary waves-effect addCondition">วันที่ปัจจุบัน</button>
                                                <button type="button" data-text="{เดือน/ปีปัจจุบัน}" class="btn btn-outline-secondary waves-effect addCondition">เดือน/ปีปัจจุบัน</button>
                                                <button type="button" data-text="{ชื่อผู้เช่า}" class="btn btn-outline-secondary waves-effect addCondition">ชื่อผู้เช่า</button>
                                                <button type="button" data-text="{หมายเลขบัตรประชาชนผู้เช่า}" class="btn btn-outline-secondary  waves-effect addCondition">หมายเลขบัตรประชาชนผู้เช่า</button>
                                                <button type="button" data-text="{เบอร์โทรผู้เช่า}" class="btn btn-outline-secondary  waves-effect addCondition">เบอร์โทรผู้เช่า</button>
                                                <button type="button" data-text="{หมายเลขห้องพัก}" class="btn btn-outline-secondary  waves-effect addCondition">หมายเลขห้องพัก</button>
                                                <button type="button" data-text="{หมายเลขชั้นของห้องพัก}" class="btn btn-outline-secondary  waves-effect addCondition">หมายเลขชั้นของห้องพัก</button>
                                                <button type="button" data-text="{ระยะเวลาสัญญา}" class="btn btn-outline-secondary  waves-effect addCondition">ระยะเวลาสัญญา</button>
                                                <button type="button" data-text="{วันที่เริ่มต้นสัญญา}" class="btn btn-outline-secondary  waves-effect addCondition">วันที่เริ่มต้นสัญญา</button>
                                                <button type="button" data-text="{วันที่สิ้นสุดสัญญา}" class="btn btn-outline-secondary  waves-effect addCondition">วันที่สิ้นสุดสัญญา</button>
                                                <button type="button" data-text="{เงินประกันห้อง}" class="btn btn-outline-secondary  waves-effect addCondition">เงินประกันห้อง</button>
                                                <button type="button" data-text="{ค่าเช่าห้อง}" class="btn btn-outline-secondary  waves-effect addCondition">ค่าเช่าห้อง</button>
                                                <button type="button" data-text="{ค่าเช่าเฟอร์นิเจอร์}" class="btn btn-outline-secondary  waves-effect addCondition">ค่าเช่าเฟอร์นิเจอร์</button>
                                                <button type="button" data-text="{ค่าเช่าห้องไม่รวมค่าเฟอร์นิเจอร์}" class="btn btn-outline-secondary  waves-effect addCondition">ค่าเช่าห้องไม่รวมค่าเฟอร์นิเจอร์</button>
                                                <button type="button" data-text="{วันที่สิ้นสุดการชำระเงิน}" class="btn btn-outline-secondary  waves-effect addCondition">วันที่สิ้นสุดการชำระเงิน</button>
                                                <button type="button" data-text="{เลขมิเตอร์ไฟฟ้าเข้าพัก}" class="btn btn-outline-secondary  waves-effect addCondition">เลขมิเตอร์ไฟฟ้าเข้าพัก</button>
                                                <button type="button" data-text="{เลขมิเตอร์น้ำเข้าพัก}" class="btn btn-outline-secondary  waves-effect addCondition">เลขมิเตอร์น้ำเข้าพัก</button>
                                                <button type="button" data-text="{ลายเซนต์ผู้เช่า}" class="btn btn-outline-secondary  waves-effect addCondition">ลายเซนต์ผู้เช่า</button>
                                            </div>
                                            <textarea id="full-editor">{{ @$data->detail_en }}</textarea>
                                            <input type="hidden" name="detail_en" id="detail_en" value="{{@$data->detail_en}}">

                                            {{-- <div class="row">
                                                <div class="col-xs-12">
                                                  <button class="btn btn-blue" type="button" name="button" ng-click="printSampleContract(htmlString)">
                                                    <i class="fa fa-print"></i> พิมพ์ตัวอย่าง
                                                  </button>
                                                  <button class="btn btn-green pull-right" type="button" name="button" ng-click="saveContractHtml(htmlString)">
                                                    <i class="fa fa-print"></i> บันทึกสัญญา
                                                  </button>
                                                  <button class="btn btn-default pull-right" style="margin-right:5px" type="button" name="button" ng-click="resetContract()">
                                                    กลับสู่สัญญาเริ่มต้น
                                                  </button>
                                                </div>
                                              </div> --}}

                                            <div class="row mt-3">
                                                <div class="col-md-10"><button type="button" class="btn btn-warning" onclick="print_show();"><i class="fa fa-print me-2"></i>พิมพ์ตัวอย่าง</button></div>
                                                <div class="col-md-2 text-end">
                                                    <button type="button" class="btn btn-main" onclick="check_add();"><i class="ti-xs ti ti-device-floppy me-2"></i>บันทึกแก้ไข</button>
                                                </div>
                                            </div>
                                        </form>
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

    <!-- / Layout wrapper -->
    @include('layout/inc_js')
    @include('setting.partials.contract-editor-script', ['field' => 'detail_en', 'redirect' => 'setting/rental-contract-en'])

</body>

</html>