<!doctype html>

<html lang="en" class="light-style layout-navbar-fixed layout-menu-fixed layout-compact" dir="ltr"
    data-theme="theme-default" data-assets-path="assets/" data-template="horizontal-menu-template">

<head>
        @include('layout/inc_header')
    <title>Dashboard - CRM | Vuexy - Bootstrap Admin Template</title>
    <link rel="stylesheet" href="assets/vendor/libs/leaflet/leaflet.css" />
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
/* โครงการ: ชื่อโครงการซ้าย | การ์ดเลือกสาขาเรียงต่อกันด้านขวา */
.pb-label { font-size: 1.05rem; font-weight: 600; color: #2b3040; text-transform: none; }
@media (min-width: 768px) { .pb-divider { border-left: 1px solid #e3e5ec; padding-left: 1.5rem; } }
.pb-list { display: flex; flex-wrap: wrap; gap: .55rem .6rem; }
/* สาขาในโครงการ (แสดงอย่างเดียว) */
.pb-member { display: inline-flex; align-items: center; gap: .5rem; padding: .5rem 1rem; border: 1px solid #e3e5ec; border-radius: .7rem; background: #f8f9fb; color: #2b3040; }
.pb-member i { color: #54BAB9; font-size: 1.15rem; }
.pb-member.pb-self { border-color: #54BAB9; background: #f1fafa; }
.pb-member small { color: #6b7080; }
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
                                                    <i class="tf-icons ti ti-building-community text-main ti-md"></i>
                                                    ข้อมูลหอพัก
                                                </h4>
                                            </div>
                                            <!-- <div class="col-sm-6 text-end">
                                                <button type="button" class="btn btn-main waves-effect waves-light"
                                                    data-bs-toggle="modal" data-bs-target="#addModal"><i
                                                        class="ti-xs ti ti-plus me-2"></i>เพิ่มบัญชี</button>
                                            </div> -->
                                        </div>
                                    </div>
                                    <div class="card-body pt-4">
                                        <form id="update_branch">
                                            @csrf
                                            <div class="row g-3">
                                                <div class="col-sm-12">
                                                    <label for="" class="form-label">ชื่อหอพัก<span
                                                            class="text-danger">*</span></label>
                                                    <input type="text" name="name" class="form-control" id=""
                                                        placeholder="กรอกชื่อหอพัก" value="{{ $branch->name }}" required />
                                                </div>
                                                <div class="col-sm-12">
                                                    <label for="" class="form-label">ที่อยู่หอพัก<span
                                                            class="text-danger">*</span></label>
                                                    <input type="text" name="address" class="form-control" id=""
                                                        placeholder="บ้านเลขที่/ หมู่/ ซอย/ ถนน" value="{{ $branch->address }}" required />
                                                </div>
                                                <div class="col-sm-3">
                                                    <label>เลือกจังหวัด <span class="text-danger">*</span></label>
                                                    <select name="ref_province_id" id="select2Basic" class="form-select" data-placeholder="เลือกจังหวัด" required>
                                                        <option value=""></option>
                                                        @foreach ($province as $pro)
                                                            <option @if ($pro->id == $branch->ref_province_id)
                                                                selected
                                                            @endif value="{{ $pro->id }}">{{ $pro->name_in_thai }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="col-sm-3">
                                                    <label>เลือกอำเภอ <span class="text-danger">*</span></label>
                                                    <select name="ref_district_id" id="select2District" class="form-select" data-placeholder="เลือกอำเภอ" required>
                                                        <option value=""></option>
                                                        @foreach ($district as $dis)
                                                            <option @if ($dis->id == $branch->ref_district_id)
                                                                selected
                                                            @endif value="{{ $dis->id }}">{{ $dis->name_in_thai }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="col-sm-3">
                                                    <label>เลือกตำบล <span class="text-danger">*</span></label>
                                                    <select name="ref_subdistrict_id" id="select2Subdistrict" class="form-select" data-placeholder="เลือกตำบล" required>
                                                        <option value=""></option>
                                                        @foreach ($subdistrict as $sub_dis)
                                                            <option @if ($sub_dis->id == $branch->ref_subdistrict_id)
                                                                selected
                                                            @endif value="{{ $sub_dis->id }}">{{ $sub_dis->name_in_thai }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="col-sm-3">
                                                    <label for="" class="form-label">รหัสไปรษณีย์ <span class="text-danger">*</span></label>
                                                    <input type="text" name="zipcode" class="form-control" id="zipcode"
                                                        placeholder="รหัสไปรษณีย์" value="{{ $branch->zipcode }}" required/>
                                                </div>
                                                <div class="col-sm-12">
                                                    <input type="hidden" id="lat" name="lat" value="{{ $branch->lat }}">
                                                    <input type="hidden" id="lng" name="lng" value="{{ $branch->lng }}">
                                                    <label for="" class="form-label">ระบุตำแหน่งหอพักของคุณ</label>
                                                    <div class="leaflet-map" id="dragMap"></div>
                                                </div>
                                                <div class="col-sm-6">
                                                    @include('partials.phone-multi-input', ['phones' => $branch->phone_list, 'label' => 'เบอร์โทรติดต่อหอพัก'])
                                                </div>
                                                <div class="col-sm-6">
                                                    <label for="" class="form-label">อีเมลติดต่อหอพัก </label>
                                                    <input type="email" name="email" class="form-control" id="" placeholder="" value="{{ $branch->email }}" />
                                                </div>
                                                <div class="col-sm-6">
                                                    <label for="" class="form-label">หอพักของคุณทำบิลทุกวันที่เท่าไหร่
                                                        ?</label>
                                                    <select class="form-select" name="billing_date">
                                                        @for ($i = 0; $i < 32; $i++)
                                                            <option @if ($i == $branch->billing_date)
                                                                selected
                                                            @endif  value="{{ $i }}">วันที่ {{ $i }} ของทุกเดือน</option>
                                                        @endfor
                                                    </select>
                                                </div>
                                                <div class="col-sm-6">
                                                    <label for=""
                                                        class="form-label">กำหนดวันที่สิ้นสุดการชำระเงิน</label>
                                                    <select class="form-select" name="payment_end_date">
                                                        @for ($e = 0; $e < 32; $e++)
                                                            <option @if ($e == $branch->payment_end_date)
                                                                selected
                                                            @endif  value="{{ $e }}">วันที่ {{ $e }} ของทุกเดือน</option>
                                                        @endfor
                                                    </select>
                                                </div>
                                                <div class="col-sm-12 text-center">
                                                    <button type="submit" class="btn btn-main">บันทึก</button>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                </div>

                                {{-- โครงการ (กลุ่มสาขา): ใช้ตอนออก Excel เลือก "เฉพาะสาขานี้" หรือ "ทั้งโครงการ" — บิล/ใบเสร็จยังแยกตามสาขาเหมือนเดิม --}}
                                @php $myProjectId = $branch->ref_project_id; @endphp
                                <div class="card mb-3">
                                    <div class="card-header border-bottom border-light">
                                        <h5 class="mb-0"><i class="ti ti-building-community text-main me-1"></i>จัดการโครงการ</h5>
                                    </div>
                                    <div class="card-body pt-4">
                                        <form id="project_form">
                                            @csrf
                                            <div class="row g-3">
                                                <div class="col-md-3">
                                                    <label class="form-label pb-label">โครงการ</label>
                                                    <select name="project_id" id="pb_project" class="form-select">
                                                        <option value="" @selected(!$myProjectId)>— ไม่อยู่ในโครงการ —</option>
                                                        @foreach ($projects as $pj)
                                                            <option value="{{ $pj->id }}" @selected($myProjectId == $pj->id)>{{ $pj->name }}</option>
                                                        @endforeach
                                                        <option value="new">+ สร้างโครงการใหม่</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-9 pb-divider">
                                                    {{-- ไม่อยู่ในโครงการ --}}
                                                    <div class="pb-pane" data-pane="">
                                                        <div class="text-muted pt-md-4">
                                                            @if ($myProjectId)
                                                                ตอนนี้สาขานี้อยู่ในโครงการ {{ optional($branch->project)->name }} — กด "ออกจากโครงการ" เพื่อนำสาขานี้ออก
                                                            @else
                                                                สาขานี้ยังไม่อยู่ในโครงการใด — เลือกโครงการที่มีอยู่ หรือสร้างโครงการใหม่
                                                            @endif
                                                        </div>
                                                    </div>
                                                    {{-- โครงการที่มีอยู่: แสดงสาขาในโครงการอย่างเดียว --}}
                                                    @foreach ($projects as $pj)
                                                        <div class="pb-pane" data-pane="{{ $pj->id }}">
                                                            <div class="d-flex align-items-center flex-wrap gap-2 mb-2">
                                                                <label class="form-label pb-label mb-0">สาขาในโครงการ {{ $pj->name }}</label>
                                                                @if ($pj->can_delete)
                                                                    <button type="button" class="btn btn-sm btn-outline-secondary py-1 px-2 pb-rename" data-id="{{ $pj->id }}" data-name="{{ $pj->name }}">
                                                                        <i class="ti ti-pencil me-1"></i>แก้ชื่อ
                                                                    </button>
                                                                    <button type="button" class="btn btn-sm btn-outline-danger py-1 px-2 pb-delete" data-id="{{ $pj->id }}" data-name="{{ $pj->name }}" data-count="{{ $pj->branches->count() }}">
                                                                        <i class="ti ti-trash me-1"></i>ลบโครงการ
                                                                    </button>
                                                                @endif
                                                            </div>
                                                            <div class="pb-list">
                                                                @foreach ($pj->branches as $mb)
                                                                    <span class="pb-member {{ $mb->id == $branch->id ? 'pb-self' : '' }}">
                                                                        <i class="ti ti-building"></i>{{ trim($mb->name) }}@if ($mb->id == $branch->id) <small>(สาขานี้)</small>@endif
                                                                    </span>
                                                                @endforeach
                                                            </div>
                                                            @if ($pj->branches->isEmpty())
                                                                <div class="text-muted small">ยังไม่มีสาขาในโครงการนี้</div>
                                                            @endif
                                                            @if ($myProjectId == $pj->id)
                                                                <div class="text-success small mt-2"><i class="ti ti-circle-check me-1"></i>สาขานี้อยู่ในโครงการนี้แล้ว</div>
                                                            @endif
                                                        </div>
                                                    @endforeach
                                                    {{-- สร้างโครงการใหม่: กรอกชื่อ แล้วสาขานี้เข้าโครงการ (สาขาอื่นเลือกเข้าเองจากหน้าของสาขานั้น) --}}
                                                    <div class="pb-pane" data-pane="new">
                                                        <div class="row g-3">
                                                            <div class="col-md-5">
                                                                <label class="form-label pb-label">ชื่อโครงการ</label>
                                                                <input name="name" id="pb_name" type="text" class="form-control" maxlength="255" placeholder="เช่น Raveevan">
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-sm-12 text-center">
                                                    <button type="submit" id="pb_submit" class="btn btn-main"><i class="ti ti-device-floppy me-2"></i><span>บันทึกโครงการ</span></button>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                </div>

                                {{-- มิเตอร์ไฟ 3 เฟส (ต่อสาขา): หน้ามิเตอร์จดเลขหน้าปัด ; บิลค่าเช่า/ย้ายออก คิดหน่วยที่ใช้ x ตัวคูณ --}}
                                <div class="card mb-3">
                                    <div class="card-header border-bottom border-light">
                                        <h5 class="mb-0"><i class="ti ti-bolt text-warning me-1"></i>มิเตอร์ไฟ 3 เฟส</h5>
                                    </div>
                                    <div class="card-body pt-4">
                                        <form id="form_ele_3phase">
                                            @csrf
                                            <div class="row g-3 align-items-center">
                                                <div class="col-md-9">
                                                    <div class="form-check form-switch mb-0">
                                                        <input class="form-check-input" type="checkbox" id="ele_3phase" name="ele_3phase" value="1" @checked((int) @$branch->ele_3phase === 1)>
                                                        <label class="form-check-label fw-semibold text-black" for="ele_3phase">สาขานี้ใช้มิเตอร์ไฟ 3 เฟส</label>
                                                    </div>
                                                    <small class="text-muted d-block mt-1">หน้ามิเตอร์จดเลขตามหน้าปัด แต่บิลค่าเช่าคิด 1 หน่วย = {{ \App\Models\Branch::ELE_3PHASE_MULTIPLIER }} ยูนิต</small>
                                                </div>
                                                <div class="col-md-3 text-end">
                                                    <button type="submit" class="btn btn-main"><i class="ti ti-device-floppy me-2"></i>บันทึก</button>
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
         <script>
            // มิเตอร์ไฟ 3 เฟส (1 หน่วย = 40 ยูนิต ตายตัว)
            $('#form_ele_3phase').on('submit', function (event) {
                event.preventDefault();
                var on = $('#ele_3phase').is(':checked');
                var mult = {{ \App\Models\Branch::ELE_3PHASE_MULTIPLIER }};
                Swal.fire({
                    title: 'ยืนยันการดำเนินการ?',
                    html: on ? ('ตั้งสาขานี้เป็น <b>มิเตอร์ไฟ 3 เฟส</b><br>บิลค่าเช่าคิดหน่วยไฟ x ' + mult + '<br><small class="text-muted">บิลที่ยังไม่สมบูรณ์จะคิดยอดใหม่ ; บิลที่ส่งแล้ว/ชำระแล้วไม่เปลี่ยน</small>')
                              : 'ยกเลิกมิเตอร์ไฟ 3 เฟส (คิดหน่วยไฟตามจริง x 1)?',
                    icon: 'warning', showCancelButton: true, confirmButtonText: 'ตกลง', cancelButtonText: 'ยกเลิก'
                }).then(function (result) {
                    if (!result.isConfirmed) return;
                    $.ajax({
                        url: '/setting/dorm-info/ele-3phase', type: 'POST',
                        data: { _token: '{{ csrf_token() }}', ele_3phase: on ? 1 : 0 },
                        success: function () { Swal.fire('บันทึกเรียบร้อยแล้ว', '', 'success'); },
                        error: function (xhr) {
                            var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'เกิดข้อผิดพลาด';
                            Swal.fire('บันทึกไม่ได้', msg, 'error');
                        }
                    });
                });
            });

            // เลือกโครงการ: แสดงแผงตามตัวเลือก + เปลี่ยนปุ่ม (ออกจากโครงการ / เข้าโครงการนี้ / สร้างโครงการ)
            var PB_CURRENT = '{{ $myProjectId }}';
            function pbApply() {
                var v = $('#pb_project').val();
                $('#project_form .pb-pane').each(function () { $(this).toggle(String($(this).data('pane')) === v); });
                $('#pb_name').prop('disabled', v !== 'new');
                var label = '', show = true;
                if (v === '') { label = 'ออกจากโครงการ'; show = PB_CURRENT !== ''; }
                else if (v === 'new') { label = 'สร้างโครงการ'; }
                else if (v === PB_CURRENT) { show = false; }
                else { label = 'เข้าโครงการนี้'; }
                $('#pb_submit span').text(label);
                $('#pb_submit').toggleClass('d-none', !show); // d-none (!important) กันธีมทับ display
            }
            $('#pb_project').on('change', pbApply);
            pbApply();

            // แก้ชื่อโครงการ
            $('.pb-rename').on('click', function () {
                var id = $(this).data('id');
                Swal.fire({
                    title: 'แก้ชื่อโครงการ',
                    input: 'text',
                    inputValue: String($(this).data('name')),
                    inputAttributes: { maxlength: 255 },
                    showCancelButton: true,
                    confirmButtonText: 'บันทึก',
                    cancelButtonText: 'ยกเลิก',
                    inputValidator: function (v) { if (!$.trim(v)) return 'กรุณากรอกชื่อโครงการ'; }
                }).then(function (r) {
                    if (!r.isConfirmed) return;
                    $.ajax({
                        url: '/setting/dorm-info/project/rename/' + id,
                        type: 'POST',
                        data: { _token: '{{ csrf_token() }}', name: $.trim(r.value) },
                        success: function () { Swal.fire('แก้ชื่อโครงการเรียบร้อยแล้ว', '', 'success').then(() => location.reload()); },
                        error: function (xhr) { Swal.fire('เกิดข้อผิดพลาด', (xhr.responseJSON && xhr.responseJSON.message) || '', 'error'); }
                    });
                });
            });

            // ลบโครงการ (ทุกสาขาในโครงการจะไม่อยู่ในโครงการ)
            $('.pb-delete').on('click', function () {
                var id = $(this).data('id'), name = $(this).data('name'), count = Number($(this).data('count'));
                Swal.fire({
                    title: 'ลบโครงการ ' + name + '?',
                    text: count ? 'สาขาในโครงการ ' + count + ' สาขาจะไม่อยู่ในโครงการใด' : 'โครงการนี้ไม่มีสาขาแล้ว',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'ลบ',
                    cancelButtonText: 'ยกเลิก'
                }).then(function (r) {
                    if (!r.isConfirmed) return;
                    $.ajax({
                        url: '/setting/dorm-info/project/delete/' + id,
                        type: 'POST',
                        data: { _token: '{{ csrf_token() }}' },
                        success: function () { Swal.fire('ลบโครงการเรียบร้อยแล้ว', '', 'success').then(() => location.reload()); },
                        error: function (xhr) { Swal.fire('เกิดข้อผิดพลาด', (xhr.responseJSON && xhr.responseJSON.message) || '', 'error'); }
                    });
                });
            });

            // บันทึกโครงการ (กลุ่มสาขา)
            $('#project_form').on('submit', function(event) {
                event.preventDefault();
                var form = this;
                var v = $('#pb_project').val();
                var pname = $.trim($('#pb_name').val());
                if (v === 'new' && !pname) {
                    return Swal.fire('กรุณากรอกชื่อโครงการ', '', 'warning');
                }
                Swal.fire({
                    title: 'ยืนยันการบันทึก?',
                    text: v === '' ? 'นำสาขานี้ออกจากโครงการ'
                        : v === 'new' ? 'สร้างโครงการ ' + pname + ' และให้สาขานี้เข้าโครงการ'
                        : 'ให้สาขานี้เข้าโครงการ ' + $('#pb_project option:selected').text(),
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'ตกลง',
                    cancelButtonText: 'ยกเลิก'
                }).then((result) => {
                    if (!result.isConfirmed) return;
                    $.ajax({
                        url: '/setting/dorm-info/project',
                        type: 'POST',
                        data: $(form).serialize(),
                        success: function() {
                            Swal.fire('บันทึกโครงการเรียบร้อยแล้ว', '', 'success').then(() => location.reload());
                        },
                        error: function(xhr) {
                            Swal.fire('เกิดข้อผิดพลาด', (xhr.responseJSON && xhr.responseJSON.message) || '', 'error');
                        }
                    });
                });
            });

            $('#update_branch').on('submit', function(event) {
                event.preventDefault(); // ป้องกันการส่งฟอร์มปกติ
                if(!this.checkValidity()) {
                    // ถ้าฟอร์มไม่ถูกต้อง
                    this.reportValidity();
                    return console.log('ฟอร์มไม่ถูกต้อง');
                }
                // return alert(123);
                Swal.fire({
                    title: 'ยืนยันการดำเนินการ?',
                    text: 'คุณต้องการแก้ไขรายละเอียดสาขาหรือไม่?',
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
                            url: '/setting/dorm-info/update_branch', // เปลี่ยน URL เป็นจุดหมายที่ต้องการ
                            type: 'POST',
                            data: $(this).serialize(),
                            success: function(response) {
                                if(response == true){
                                    Swal.fire('แก้ไขรายละเอียดสาขาเรียบร้อยแล้ว', '', 'success').then((result) => {
                                        // location.reload();
                                    });
                                    // $('#setting-rental-contract').html('');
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
            
            $('#select2Basic').change(function() {
                var provinceId = $(this).val();
                
                // เคลียร์ dropdown สำหรับอำเภอและตำบล
                $('#select2District').empty().append('<option value=""></option>');
                $('#select2Subdistrict').empty().append('<option value=""></option>');

                if (provinceId) {
                    $.ajax({
                        url: '/get-districts/' + provinceId,
                        type: 'GET',
                        success: function(data) {
                            data.forEach(function(district) {
                                $('#select2District').append('<option value="' + district.id + '">' + district.name_in_thai + '</option>');
                            });
                        }
                    });
                }
            });

            $('#select2District').change(function() {
                var districtId = $(this).val();
                
                // เคลียร์ dropdown สำหรับตำบล
                $('#select2Subdistrict').empty().append('<option value=""></option>');

                if (districtId) {
                    $.ajax({
                        url: '/get-subdistricts/' + districtId,
                        type: 'GET',
                        success: function(data) {
                            data.forEach(function(subdistrict) {
                                $('#select2Subdistrict').append('<option value="' + subdistrict.id + '">' + subdistrict.name_in_thai + '</option>');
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
         </script>
    <script src="assets/vendor/libs/leaflet/leaflet.js"></script>
    <script>
        const draggableMap = L.map('dragMap').setView(["{{ $branch->lat }}", "{{ $branch->lng }}"], 12);

        // เพิ่ม marker ที่ลากได้
        const markerLocation = L.marker(["{{ $branch->lat }}", "{{ $branch->lng }}"], {
            draggable: true
        }).addTo(draggableMap);

        // แสดง popup
        markerLocation.bindPopup("<b>ที่ตั้งหอพัก</b>").openPopup();

        // โหลด tile map
        L.tileLayer('https://{s}.tile.osm.org/{z}/{x}/{y}.png', {
            attribution: 'Map data &copy; <a href="https://www.openstreetmap.org/">OpenStreetMap</a>',
            maxZoom: 18
        }).addTo(draggableMap);

        // เมื่อมีการลาก marker เสร็จ
        markerLocation.on('dragend', function (e) {
            const position = markerLocation.getLatLng();
            // แสดงตำแหน่งใหม่ใน popup
            markerLocation.setLatLng(position, { draggable: true }).bindPopup(
                `<b>ตำแหน่งใหม่</b><br>Lat: ${position.lat.toFixed(6)}<br>Lng: ${position.lng.toFixed(6)}`
            ).openPopup();

            // บันทึกลง input ซ่อน
            document.getElementById('lat').value = position.lat;
            document.getElementById('lng').value = position.lng;
        });

        // ตั้งค่า input ให้เป็นค่าตั้งต้น
        document.getElementById('lat').value = "{{ $branch->lat }}";
        document.getElementById('lng').value = "{{ $branch->lng }}";
    </script>

</body>

</html>