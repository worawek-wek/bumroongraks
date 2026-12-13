<!doctype html>

<html lang="en" class="light-style layout-navbar-fixed layout-menu-fixed layout-compact" dir="ltr"
    data-theme="theme-default" data-assets-path="assets/" data-template="horizontal-menu-template">

<head>
    @include('layout/inc_header')
    <title>Dashboard - CRM | Vuexy - Bootstrap Admin Template</title>
    <link rel="stylesheet" href="assets/vendor/libs/quill/typography.css" />
    <link rel="stylesheet" href="assets/vendor/libs/quill/katex.css" />
    <link rel="stylesheet" href="assets/vendor/libs/quill/editor.css" />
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
                                                    จัดการบิล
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
                                        <form id="form_submit">
                                        @csrf
                                            <div class="row g-3">
                                                <div class="col-sm-12">
                                                    <label for="" class="form-label">ประเภทธุรกิจ<span class="text-danger">*</span></label>
                                                    @php $bill_type = $data ? (int) $data->type : null; @endphp
                                                    <select id="type" name="type" class="form-select" required>
                                                        <option value="" disabled @if($bill_type === null) selected @endif>โปรดเลือก</option>
                                                        @foreach (\App\Models\Setting_bill::typeOptions() as $type_value => $type_label)
                                                            <option value="{{ $type_value }}" @if($bill_type === $type_value) selected @endif>{{ $type_label }}</option>
                                                        @endforeach
                                                    </select>
                                                    <div class="form-text">โปรดเลือกประเภทของธุรกิจที่จดทะเบียนไว้ หรือเลือกบุคคลธรรมดาหากยังไม่ได้จดทะเบียนบริษัท</div>
                                                </div>
                                                <div class="col-sm-12">
                                                    <label for="" class="form-label">ชื่อบริษัท/ชื่อเต็ม<span class="text-danger">*</span></label>
                                                    <input type="text" class="form-control" id="company_name" name="company_name" placeholder="" value="{{@$data->company_name}}" required />
                                                </div>
                                                <div class="col-sm-12">
                                                    <label for="" class="form-label">ที่อยู่</label>
                                                    <textarea rows="3" id="address" name="address" class="form-control">{{@$data->address}}</textarea>
                                                </div>
                                                <div class="col-sm-12">
                                                    <label for="" class="form-label">เลขประจำตัวผู้เสียภาษี</label>
                                                    <input type="text" class="form-control" id="tax_no" name="tax_no" value="{{@$data->tax_no}}" placeholder="" />
                                                </div>
                                                {{-- สำนักงาน/สาขาเลขที่ — แสดงเฉพาะบริษัท/หจก (type 1, 2) แบบ Horga --}}
                                                <div class="col-sm-12" id="branch_no_wrap" @if(!in_array($bill_type, [1, 2], true)) style="display:none" @endif>
                                                    <label for="branch_no" class="form-label">สำนักงาน/สาขาเลขที่</label>
                                                    <input type="text" class="form-control" id="branch_no" name="branch_no" value="{{@$data->branch_no}}" maxlength="50" placeholder="เช่น สำนักงานใหญ่ หรือ 00001" />
                                                    <div class="form-text">แสดงต่อท้ายชื่อบนหัวใบแจ้งหนี้/ใบเสร็จ เช่น (สำนักงานใหญ่) หรือ (สาขาที่ 00001)</div>
                                                </div>
                                                <div class="col-sm-6">
                                                    <label for="" class="form-label">เบอร์โทร</label>
                                                    <input type="text" class="form-control" id="phone" name="phone" value="{{@$data->phone}}" placeholder="" />
                                                </div>
                                                <div class="col-sm-6">
                                                    {{-- <label for="" class="form-label">อีเมล</label> --}}
                                                    <input type="hidden" class="form-control" id="email" name="email" value="{{@$data->email}}" placeholder="" />
                                                </div>
                                                {{-- <div class="col-sm-12 text-center">
                                                    <button type="submit" class="btn btn-main">บันทึก</button>
                                                </div> --}}
                                            </div>

                                            {{-- รายการที่คิด VAT — แต่ละสาขาเลือกเอง (VatItem) แสดงเฉพาะ "จด VAT แล้ว" --}}
                                            @if (\App\Models\VatItem::tableExists())
                                            <div id="vat_items_wrap" class="mt-4" @if($bill_type !== 1) style="display:none" @endif>
                                                <hr class="border-light my-4">
                                                <h4 class="text-center mb-1">รายการที่คิดภาษีมูลค่าเพิ่ม (VAT 7%)</h4>
                                                <div class="text-center text-muted mb-3" style="font-size:13px;">
                                                    ติ๊ก = รายการนั้นคิด VAT (ราคาในบิลรวม VAT แล้ว ระบบถอด VAT ออกในใบกำกับภาษีและรายงานภาษีขาย) / ไม่ติ๊ก = ยกเว้นภาษี
                                                </div>
                                                <table class="table table-bordered align-middle" id="vat_items_table">
                                                    <thead class="table-light">
                                                        <tr>
                                                            <th width="18%">หมวด</th>
                                                            <th>รายการ</th>
                                                            <th width="14%" class="text-center">รายเดือน</th>
                                                            <th width="14%" class="text-center">รายวัน</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @php $vat_prev_group = null; @endphp
                                                        @foreach (\App\Models\VatItem::itemsFor(session('branch_id')) as $vi)
                                                            <tr>
                                                                <td class="text-muted">{{ $vi['group'] !== $vat_prev_group ? $vi['group'] : '' }}</td>
                                                                <td>{{ $vi['label'] }}</td>
                                                                @foreach (['monthly' => 'vat_monthly', 'daily' => 'vat_daily'] as $vk => $vcol)
                                                                    <td class="text-center">
                                                                        <input type="hidden" name="vat_items[{{ $vi['key'] }}][{{ $vk }}]" value="0">
                                                                        <input type="checkbox" class="form-check-input vat-item-check" name="vat_items[{{ $vi['key'] }}][{{ $vk }}]" value="1"
                                                                               data-key="{{ $vi['key'] }}" data-kind="{{ $vk }}" @if($vi[$vcol]) checked @endif>
                                                                    </td>
                                                                @endforeach
                                                            </tr>
                                                            @php $vat_prev_group = $vi['group']; @endphp
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                                <div class="form-text">ค่าบริการ / รายการค่าเช่า เพิ่มได้ที่หน้าตั้งค่าบริการ และตั้งค่าค่าเช่าห้อง — รายการที่พิมพ์เองในบิลนับเป็น "รายการอื่น ๆ"</div>
                                            </div>
                                            @endif
                                            <hr class="border-light my-4">
                                            <h4 class="text-center">ตั้งค่ารูปแบบเอกสาร</h4>
                                            <div class="card shadow-none bg-secondary-subtle">
                                                <div class="card-body">
                                                    <h5 class="card-title">
                                                        รูปแบบเอกสารสำหรับใบแจ้งและใบเสร็จรับเงิน</h5>
                                                    <div class="row">
                                                        <div class="col-sm-6">
                                                            <div class="row">
                                                                @php 
                                                                $image1 = "/image_bill/invoice_ex_1.png";
                                                                $image2 = "/image_bill/invoice_ex_2.png";
                                                                $image_show = $image1;
                                                                if(@$data->type_doc == 0){
                                                                    $image_show = $image1;
                                                                }else{
                                                                    $image_show = $image2;
                                                                }
                                                                @endphp
                                                                <div class="col-md mb-md-0 mb-5">
                                                                    <div
                                                                        class="form-check custom-option custom-option-icon checked">
                                                                        <label
                                                                            class="form-check-label custom-option-content"
                                                                            for="customRadioIcon1">
                                                                            <span class="custom-option-body">
                                                                                <div class="ratio ratio-1x1 mb-3">
                                                                                    <img src="{{@$image1}}" class="object-fit-contain" alt="...">
                                                                                </div>
                                                                                <span class="custom-option-title">ต้นฉบับ-สำเนาอยู่ใน 1 แผ่น</span>
                                                                            </span>
                                                                            <input class="form-check-input" data-image="{{@$image1}}" type="radio" value="0" id="customRadioIcon1" name="type_doc" @if(@$data->type_doc == 0) checked @endif>
                                                                        </label>
                                                                    </div>
                                                                </div>
                                                                {{-- <div class="col-md mb-md-0 mb-5">
                                                                    <div
                                                                        class="form-check custom-option custom-option-icon">
                                                                        <label
                                                                            class="form-check-label custom-option-content"
                                                                            for="customRadioIcon2">
                                                                            <span class="custom-option-body">
                                                                                <div class="ratio ratio-1x1 mb-3">
                                                                                    <img src="{{@$image2}}" class="object-fit-contain" alt="...">
                                                                                </div>
                                                                                <span class="custom-option-title"> ต้นฉบับ-สำเนา 1 แผ่น </span>
                                                                            </span>
                                                                            <input class="form-check-input" type="radio" data-image="{{@$image2}}" value="1" id="customRadioIcon2" name="type_doc" @if(@$data->type_doc == 1) checked @endif>
                                                                        </label>
                                                                    </div>
                                                                </div> --}}
                                                            </div>
                                                        </div>
                                                        {{-- <div class="col-sm-6 text-center">
                                                            <div class="ratio ratio-1x1 bg-white rounded">
                                                                <img id="previewImage" src="{{@$image_show}}" class="object-fit-contain border rounded" alt="...">
                                                            </div>
                                                        </div> --}}
                                                    </div>
                                                </div>
                                            </div>
                                            {{-- <div class="text-center pt-4">
                                                <button type="submit" class="btn btn-main">บันทึก</button>
                                            </div> --}}

                                            <div class="" hidden>
                                            <hr class="border-light my-4">
                                            <h4 class="text-center">ตั้งค่าข้อความท้าย<span class="text-main">ใบแจ้งหนี้</span></h4>
                                            <div id="full-editor">{!!@$data->detail_footer!!}</div>
                                            <input type="hidden" name="detail_footer" id="detail_footer" value="{{@$data->detail_footer}}">
                                           </div>
                                            
                                            {{-- <div class="text-center pt-4">
                                                <button type="submit" class="btn btn-main">บันทึก</button>
                                            </div> --}}
                                            <div class="" hidden>
                                                <hr class="border-light my-4">
                                                <h4 class="text-center">ตั้งค่ารูปแบบเอกสาร<span class="text-main">ใบเสร็จจองห้องพัก</span></h4>
                                                <div id="full-editor1">{!!@$data->detail_doc!!}</div>
                                                <input type="hidden" name="detail_doc" id="detail_doc" value="{{@$data->detail_doc}}">
                                               
                                            </div>

                                            <div class="text-center pt-4">
                                                <button type="button" onclick="check_add();" class="btn btn-main">บันทึก</button>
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
    <script src="assets/vendor/libs/quill/katex.js"></script>
    <script src="assets/vendor/libs/quill/quill.js"></script>
    <script>
    // ประเภทธุรกิจ: บริษัท/หจก (1, 2) -> แสดงช่อง "สำนักงาน/สาขาเลขที่"
    document.addEventListener("DOMContentLoaded", function () {
        const typeSel = document.getElementById('type');
        const branchWrap = document.getElementById('branch_no_wrap');
        const vatWrap = document.getElementById('vat_items_wrap');
        const syncBranch = () => {
            branchWrap.style.display = (typeSel.value === '1' || typeSel.value === '2') ? '' : 'none';
            if (vatWrap) vatWrap.style.display = typeSel.value === '1' ? '' : 'none'; // รายการที่คิด VAT เฉพาะ "จด VAT แล้ว"
        };
        typeSel.addEventListener('change', syncBranch);
        syncBranch();
        // มาจากปุ่ม "ตั้งค่าบิล VAT" หน้าบิลค่าเช่า (#vat) -> เลื่อนไปที่รายการที่คิด VAT (ยังไม่จด VAT -> ไปที่ประเภทธุรกิจ)
        if (location.hash === '#vat') {
            const target = (vatWrap && vatWrap.style.display !== 'none') ? vatWrap : typeSel;
            setTimeout(() => {
                target.scrollIntoView({behavior: 'smooth', block: 'center'});
                if (target === typeSel) typeSel.focus();
            }, 300);
        }
    });
    document.addEventListener("DOMContentLoaded", function () {
        const radios = document.querySelectorAll('input[name="type_doc"]');
        const preview = document.getElementById('previewImage');
        if (!preview) return; // หน้านี้ไม่มีรูปตัวอย่าง → ไม่ต้องผูก event
        radios.forEach(radio => {
            radio.addEventListener('change', function () {
                const imageUrl = this.dataset.image;
                preview.src = imageUrl;
            });
            if (radio.checked) {
                preview.src = radio.dataset.image;
            }
        });
    });
    function check_add() {
        var form = document.getElementById("form_submit");

        // ตรวจสอบความถูกต้องของฟอร์ม
        if (!form.checkValidity()) {
            form.reportValidity(); // แสดงข้อความเตือน
            console.log('ฟอร์มไม่ถูกต้อง');
            return;
        }

        var formData = new FormData(form);

        Swal.fire({
            title: 'ยืนยันการดำเนินการ?',
            text: 'คุณต้องการแก้ไขรายการตั้งค่าบิลใช่หรือไม่?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'ตกลง',
            cancelButtonText: 'ยกเลิก',
            didOpen: () => {
                Swal.getConfirmButton().focus();
            }
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'setting/manage-bill',
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    dataType: 'json',
                    success: function(response) {
                        location.href = "setting/manage-bill";
                    },
                    error: function(error) {
                        Swal.fire('เกิดข้อผิดพลาด', (error.responseJSON && error.responseJSON.message) || '', 'error');
                        console.error('เกิดข้อผิดพลาด:', error);
                    }
                });
            }
        });
    }


    const fullToolbar = [
        [{
                font: []
            },
            {
                size: []
            }
        ],
        ['bold', 'italic', 'underline', 'strike'],
        [{
                color: []
            },
            {
                background: []
            }
        ],
        [{
                script: 'super'
            },
            {
                script: 'sub'
            }
        ],
        [{
                header: '1'
            },
            {
                header: '2'
            },
            'blockquote',
            'code-block'
        ],
        [{
                list: 'ordered'
            },
            {
                list: 'bullet'
            },
            {
                indent: '-1'
            },
            {
                indent: '+1'
            }
        ],
        [
            'direction',
            {
                align: []
            }
        ],
        ['link', 'image', 'video', 'formula'],
        ['clean']
    ];

    const fullEditor = new Quill('#full-editor', {
        bounds: '#full-editor',
        placeholder: 'Type Something...',
        modules: {
            formula: true,
            toolbar: fullToolbar
        },
        theme: 'snow'
    });
    fullEditor.on('text-change', function () {
        document.getElementById('detail_footer').value = fullEditor.root.innerHTML;
    });

    const fullEditor1 = new Quill('#full-editor1', {
        bounds: '#full-editor1',
        placeholder: 'Type Something...',
        modules: {
            formula: true,
            toolbar: fullToolbar
        },
        theme: 'snow'
    });
    fullEditor1.on('text-change', function () {
        document.getElementById('detail_doc').value = fullEditor.root.innerHTML;
    });
    </script>

</body>

</html>