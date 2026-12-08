<script>
    if ("{{session('branch_id')}}" == '') {
        window.location.href = '/branch/manage';  // ทำการ redirect ถ้าไม่มี branch_id
    }
</script>

<style>
    /* ไอคอนสีขาวเฉพาะเมนูข้าง (พื้น active เป็นสีเข้ม) — เมนูด้านบน พื้น active สีอ่อน ไอคอนต้องสีเดียวกับตัวอักษร ไม่งั้นหายไป */
    .menu-vertical .active .menu-link i {
        color: #ffffff !important; /* เปลี่ยนสีของไอคอนใน <li> ที่มีคลาส active */
    }
    .menu-horizontal .active > .menu-link i {
        color: inherit !important;
    }
    /* เมนูด้านบนล้นความกว้าง → เลื่อนแบบ scroll ซ้ายขวา (ล้อเมาส์/ทัชแพด/ลากแถบ) แทนลูกศร ‹ › ของ template
       - ซ่อนลูกศร + ล้าง margin ที่ menu.js ใช้เลื่อนเมนู
       - dropdown ใช้ position:fixed ตามตำแหน่งเมนูบนจอ (script ท้ายไฟล์ตั้ง --hz-sub-top/left) ไม่งั้นโดน scroll ตัด/ตำแหน่งเพี้ยน */
    .menu-horizontal .menu-horizontal-prev,
    .menu-horizontal .menu-horizontal-next { display: none !important; }
    .menu-horizontal .menu-horizontal-wrapper {
        overflow-x: auto;
        overflow-y: hidden;
        scrollbar-width: thin;
        scrollbar-color: #b9d9d8 transparent;
    }
    .menu-horizontal .menu-horizontal-wrapper::-webkit-scrollbar { height: 6px; }
    .menu-horizontal .menu-horizontal-wrapper::-webkit-scrollbar-thumb { background: #b9d9d8; border-radius: 3px; }
    .menu-horizontal .menu-horizontal-wrapper > .menu-inner {
        overflow: visible;
        flex: none;
        width: max-content;
        margin-left: 0 !important;
        margin-right: 0 !important;
    }
    .menu-horizontal .menu-inner > .menu-item > .menu-sub {
        position: fixed !important;
        top: var(--hz-sub-top, auto) !important;
        left: var(--hz-sub-left, auto) !important;
        margin-left: 0 !important;
        margin-right: 0 !important;
    }
    /* เมนูด้านบน: ไอคอนอยู่บน ชื่ออยู่ล่าง (เฉพาะเมนูชั้นบน — dropdown/เมนูข้างบนจอเล็กยังเป็นแบบเดิม)
       ใช้ <br> ไม่ได้ เพราะ .menu-link เป็น flex แนวนอน */
    .menu-horizontal .menu-inner > .menu-item > .menu-link {
        flex-direction: column;
        justify-content: center;
        text-align: center;
    }
    .menu-horizontal .menu-inner > .menu-item > .menu-link > .menu-icon {
        margin: 0 0 .25rem 0 !important;
    }
    /* สีตัวอักษรเมนูด้านบนให้เด่นขึ้น (เดิม #43414c เทา น้ำหนักปกติ) — ไม่ยุ่งกับเมนูที่ active (ใช้สีของ theme ตามเดิม) */
    .bg-menu-theme.menu-horizontal .menu-inner > .menu-item:not(.active) > .menu-link {
        color: #256c6b;
        font-weight: 600;
    }
    .bg-menu-theme.menu-horizontal .menu-inner > .menu-item:not(.active) > .menu-link > .menu-icon {
        color: #2f8584;
    }
    .bg-menu-theme.menu-horizontal .menu-inner > .menu-item:not(.active) > .menu-link:hover,
    .bg-menu-theme.menu-horizontal .menu-inner > .menu-item:not(.active) > .menu-link:hover > .menu-icon {
        color: #1a5251;
    }
    /* เมนูด้านบนที่ active (หน้าที่เปิดอยู่ + เมนูแม่ของหน้าย่อย) → พื้น teal เข้ม ตัวอักษร/ไอคอนขาว
       (ทับ theme เดิม: พื้นม่วงอ่อน #ebeafd ตัวม่วง / เมนูแม่พื้นไล่สีม่วง) */
    .bg-menu-theme.menu-horizontal .menu-inner > .menu-item.active > .menu-link,
    .bg-menu-theme.menu-horizontal .menu-inner > .menu-item.active > .menu-link.menu-toggle {
        background: #2f8584 !important;
        color: #ffffff !important;
        box-shadow: 0 2px 6px 0 rgba(47, 133, 132, .4) !important;
    }
    .bg-menu-theme.menu-horizontal .menu-inner > .menu-item.active > .menu-link > .menu-icon {
        color: #ffffff !important;
    }
    /* ลูกศร dropdown ของเมนูที่มีเมนูย่อย → ไว้ท้ายชื่อเมนู ไม่ทับไอคอน */
    .menu-horizontal .menu-inner > .menu-item > .menu-link.menu-toggle {
        padding-right: 2rem;
    }
    /* dropdown เมนูย่อย (วิเคราะห์ / รายงานสรุป / ตั้งค่าหอพัก ฯลฯ) — สไตล์เดียวกับ dropdown เมนูผู้ใช้ใน inc_topmenu
       (พื้นขาว ขอบเขียวอมฟ้าจาง มุมมน กะทัดรัด แถวทรงแคปซูล) ยกเว้นไม่จำกัดความสูง */
    .menu-horizontal .menu-inner > .menu-item > .menu-sub {
        min-width: 180px; padding: .35rem !important; margin-top: 6px !important;
        background: #fff !important;
        border: 1.5px solid rgba(84, 186, 185, .4) !important;
        border-radius: 12px !important;
        box-shadow: 0 10px 28px rgba(31, 78, 77, .16) !important;
    }
    .menu-horizontal .menu-inner > .menu-item > .menu-sub > .menu-item { margin: 0 !important; }
    .menu-horizontal .menu-inner > .menu-item > .menu-sub > .menu-item > .menu-link {
        padding: .3rem .6rem !important; margin: 0 !important;
        min-height: 0 !important; line-height: 1.45 !important;
        border-radius: 8px !important;
        font-size: .8125rem; font-weight: 600; color: #1f3b3a !important;
        transition: background-color .12s;
    }
    .menu-horizontal .menu-inner > .menu-item > .menu-sub > .menu-item > .menu-link:hover {
        background-color: rgba(84, 186, 185, .12) !important; color: #1f3b3a !important;
    }
    /* หน้าที่เปิดอยู่: พื้นเขียวอมฟ้าอ่อน + แถบสีธีมด้านซ้าย (แทนสีม่วงของ template) */
    .menu-horizontal .menu-inner > .menu-item > .menu-sub > .menu-item.active > .menu-link {
        background: rgba(84, 186, 185, .18) !important; color: #1f4e4d !important; font-weight: 700;
        box-shadow: inset 3px 0 0 #54BAB9 !important;
    }
</style>
{{-- เมนูด้านบน (Vuexy horizontal) — include ไว้ใน .content-wrapper ของทุกหน้า
     จอเล็กกว่า xl : menu.js (switchMenu) สลับเป็นเมนูข้างแบบ offcanvas ให้เอง (เปิดด้วยปุ่ม ☰ ใน navbar)
     .app-brand ซ่อนในโหมดแนวนอน (CSS ของ template) แสดงเฉพาะตอนสลับเป็นเมนูข้างบนจอเล็ก --}}
<aside id="layout-menu" class="layout-menu-horizontal menu-horizontal menu bg-menu-theme flex-grow-0">
  <div class="container-xxl d-flex h-100">
    <div class="app-brand demo" style="height: 66px;">
        <div class="app-brand-link d-block text-center w-100">
            <img src="assets/img/illustrations/main.png" alt="" class="mw-100" height="100%">
        </div>

        <a href="javascript:void(0);" class="layout-menu-toggle text-large ms-auto" style="color: white;">
            <i class="ti menu-toggle-icon d-none d-xl-block ti-sm align-middle"></i>
            <i class="ti ti-x d-block d-xl-none ti-sm align-middle"></i>
          </a>
    </div>

@php
    // สิทธิ์เมนู — App\Support\Perm (query เดียว cache ต่อ request, เจ้าของสาขาเห็นครบ) ; route ถูกกันด้วย middleware perm ด้วย
    $pd = fn ($ids) => \App\Support\Perm::denied($ids);
    $permission_daschborad       = $pd(1);
    $permission_room             = $pd(2);
    $permission_meter            = $pd(3);
    $permission_bill             = $pd(4);
    $permission_advance_receipt  = $pd(78);
    $permission_income_expenses  = $pd(15);
    $permission_analysis         = $pd(16);
    $permission_report           = $pd(17);
    $permission_renter           = $pd([18, 57]);
    $permission_vehicle          = $pd(19);
    $permission_audit            = $pd(20);
    $permission_user             = $pd(75);
    $permission_equipments       = $pd(76);
    $permission_dummy            = $pd(77);
    $permission_setting          = $pd(21);
    $permission_dorm_info        = $pd(59);
    $permission_manage_bill      = $pd(60);
    $permission_rental_contract  = $pd(61);
    $permission_room_layout      = $pd(62);
    $permission_water_electric_bill = $pd(63);
    $permission_room_rent        = $pd(64);
    $permission_service_discount = $pd(65);
    $permission_fine             = $pd(66);
    $permission_bank             = $pd(67);
    $permission_asset            = $pd(79);
    $permission_blacklist        = $pd(68);
    $permission_notificate = $pd(51) || empty(\App\Models\Notificate::allowedTypes()); // ปิดเมนูการแจ้ง หรือปิดทุกหมวด (71-74)
@endphp
    {{-- <div class="menu-inner-shadow"></div> --}}

    <ul class="menu-inner">
        <li class="menu-item"@if(@$permission_daschborad) style='display:none;' @endif>
            <a href="/dashboard" class="menu-link">
                <i class="menu-icon tf-icons ti ti-smart-home"></i>
                <div data-i18n="Dashboards">Dashboards</div>
            </a>
        </li>
        <li class="menu-item" @if(@$permission_room) style='display:none;' @endif>
            <a href="/room" class="menu-link">
                <i class="menu-icon tf-icons ti ti-sitemap"></i>
                <div>
                    <span data-i18n="ผังห้อง">ผังห้อง</span>
                    {{-- <span class="badge bg-danger text-white badge-notifications px-2 py-1 mx-3" id="countBookingRoom"></span> --}}
                </div>
            </a>
        </li>
        <li class="menu-item" @if(@$permission_meter) style='display:none;' @endif>
            <a href="/meter" class="menu-link">
                <i class="menu-icon tf-icons ti ti-id"></i>
                <div data-i18n="มิเตอร์">มิเตอร์</div>
            </a>
        </li>
        <li class="menu-item" @if(@$permission_bill) style='display:none;' @endif>
            <a href="/bill" class="menu-link">
                <i class="menu-icon tf-icons ti ti-license"></i>
                <div>
                    <span data-i18n="บิลค่าเช่า">บิลค่าเช่า</span>
                    {{-- <span class="badge bg-danger text-white badge-notifications px-2 py-1 mx-3" id="countBill"></span> --}}
                </div>
            </a>
        </li>
        <li class="menu-item" @if(@$permission_advance_receipt) style='display:none;' @endif>
            <a href="/advance-receipt" class="menu-link">
                <i class="menu-icon tf-icons ti ti-license"></i>
                <div>
                    <span data-i18n="การชำระเงินล่วงหน้า">การชำระเงินล่วงหน้า</span>
                    {{-- <span class="badge bg-danger text-white badge-notifications px-2 py-1 mx-3" id="countBill"></span> --}}
                </div>
            </a>
        </li>
        <li class="menu-item" @if(@$permission_income_expenses) style='display:none;' @endif>
            <a href="/income-expenses" class="menu-link">
                <i class="menu-icon tf-icons ti ti-calculator"></i>
                <div data-i18n="รายรับ-รายจ่าย">รายรับ-รายจ่าย</div>
            </a>
        </li>
        <!-- วิเคราะห์ -->
        <li class="menu-item" @if(@$permission_analysis) style='display:none;' @endif>
            <a href="javascript:void(0);" class="menu-link menu-toggle">
                <i class="menu-icon tf-icons ti ti-circle-half-2"></i>
                <div data-i18n="วิเคราะห์">วิเคราะห์</div>
            </a>
            <ul class="menu-sub">
                <li class="menu-item">
                    <a href="/analysis/monthly-rent" class="menu-link">
                        <div data-i18n="วิเคราะห์ค่าเช่ารายเดือน">วิเคราะห์ค่าเช่ารายเดือน</div>
                    </a>
                </li>
                <li class="menu-item">
                    <a href="/analysis/income-expense" class="menu-link">
                        <div data-i18n="วิเคราะห์รายรับ-รายจ่าย">วิเคราะห์รายรับ-รายจ่าย</div>
                    </a>
                </li>
                <li class="menu-item">
                    <a href="/analysis/water" class="menu-link">
                        <div data-i18n="วิเคราะห์ค่าน้ำ">วิเคราะห์ค่าน้ำ</div>
                    </a>
                </li>
                <li class="menu-item">
                    <a href="/analysis/elect" class="menu-link">
                        <div data-i18n="วิเคราะห์ค่าไฟ">วิเคราะห์ค่าไฟ</div>
                    </a>
                </li>
                <li class="menu-item">
                    <a href="/analysis/meter" class="menu-link">
                        <div data-i18n="วิเคราะห์มิเตอร์ผู้เช่า">วิเคราะห์มิเตอร์ผู้เช่า</div>
                    </a>
                </li>
                <li class="menu-item">
                    <a href="/analysis/tenants" class="menu-link">
                        <div data-i18n="วิเคราะห์การเข้าออกผู้เช่า">วิเคราะห์การเข้าออกผู้เช่า</div>
                    </a>
                </li>
            </ul>
        </li>
        <!-- รายงานสรุป -->
        <li class="menu-item" @if(@$permission_report) style='display:none;' @endif>
            <a href="javascript:void(0);" class="menu-link menu-toggle">
                <i class="menu-icon tf-icons ti ti-chart-pie-3"></i>
                <div data-i18n="รายงานสรุป">รายงานสรุป</div>
            </a>
            <ul class="menu-sub">
                <li class="menu-item">
                    <a href="/report/view-overview" class="menu-link">
                        <div data-i18n="ภาพรวม">ภาพรวม</div>
                    </a>
                </li>
                <li class="menu-item">
                    <a href="/report/rent-bill" class="menu-link">
                        <div data-i18n="รายงานบิลค่าเช่า">รายงานบิลค่าเช่า</div>
                    </a>
                </li>
                <li class="menu-item">
                    <a href="/report/income" class="menu-link">
                        <div data-i18n="รายงานยอดประเภทรายได้และรายได้ประจำวัน">รายงานยอดประเภทรายได้และรายได้ประจำวัน</div>
                    </a>
                </li>
                <li class="menu-item">
                    <a href="/report/move-in" class="menu-link">
                        <div data-i18n="รายงานย้ายเข้า">รายงานย้ายเข้า</div>
                    </a>
                </li>
                <li class="menu-item">
                    <a href="/report/move-out" class="menu-link">
                        <div data-i18n="รายงานย้ายออก">รายงานย้ายออก</div>
                    </a>
                </li>
                <li class="menu-item">
                    <a href="/report/bad-debt" class="menu-link">
                        <div data-i18n="รายงานหนี้สูญ">รายงานหนี้สูญ</div>
                    </a>
                </li>
                <li class="menu-item">
                    <a href="/report/deposit" class="menu-link">
                        <div data-i18n="รายงานเงินประกัน">รายงานเงินประกัน</div>
                    </a>
                </li>
                <li class="menu-item">
                    <a href="/report/damaged-asset" class="menu-link">
                        <div data-i18n="รายงานทรัพย์สินเสียหาย">รายงานทรัพย์สินเสียหาย</div>
                    </a>
                </li>
                <li class="menu-item">
                    <a href="/report/equipment-movement" class="menu-link">
                        <div data-i18n="รายงานความเคลื่อนไหวอุปกรณ์">รายงานความเคลื่อนไหวอุปกรณ์</div>
                    </a>
                </li>
                <li class="menu-item">
                    <a href="/report/monthly-booking" class="menu-link">
                        <div data-i18n="รายงานจองรายเดือน">รายงานจองรายเดือน</div>
                    </a>
                </li>
                <li class="menu-item">
                    <a href="/report/daily-booking" class="menu-link">
                        <div data-i18n="ภาพรวมจองรายวัน">ภาพรวมจองรายวัน</div>
                    </a>
                </li>
                <li class="menu-item">
                    <a href="/report/bill-cancellation" class="menu-link">
                        <div data-i18n="รายงานการยกเลิกบิล">รายงานการยกเลิกบิล</div>
                    </a>
                </li>
                <li class="menu-item">
                    <a href="/report/tax-invoice" class="menu-link">
                        <div data-i18n="รายงานใบกำกับภาษีรายวัน/รายเดือน">รายงานใบกำกับภาษีรายวัน/รายเดือน</div>
                    </a>
                </li>
            </ul>
        </li>
        <li class="menu-item" @if(@$permission_renter) style='display:none;' @endif>
            <a href="/renter" class="menu-link">
                <i class="menu-icon tf-icons ti ti-users"></i>
                <div data-i18n="ผู้เช่า">ผู้เช่า</div>
            </a>
        </li>
        <li class="menu-item" @if(@$permission_vehicle) style='display:none;' @endif>
            <a href="/vehicle" class="menu-link">
                <i class="menu-icon tf-icons ti ti-car"></i>
                <div data-i18n="ยานพาหนะ">ยานพาหนะ</div>
            </a>
        </li>
        {{-- บุคลากร = สิทธิ์ 75 --}}
        <li class="menu-item" @if(@$permission_user) style='display:none;' @endif>
            <a href="/user" class="menu-link">
                <i class="menu-icon tf-icons ti ti-copy"></i>
                <div data-i18n="บุคลากร">บุคลากร</div>
            </a>
        </li>
        <li class="menu-item" @if(@$permission_audit) style='display:none;' @endif>
            <a href="/audit" class="menu-link">
                <i class="menu-icon tf-icons ti ti-receipt-tax"></i>
                <div data-i18n="บัญชี">บัญชี</div>
            </a>
        </li>
        <li class="menu-item" @if(@$permission_equipments) style='display:none;' @endif>
            <a href="/setting/equipments" class="menu-link">
                <i class="menu-icon tf-icons ti ti-receipt-tax"></i>
                <div data-i18n="อุปกรณ์">อุปกรณ์</div>
            </a>
        </li>
        <li class="menu-item" @if(@$permission_dummy) style='display:none;' @endif>
            <a href="/dummy" class="menu-link">
                <i class="menu-icon tf-icons ti ti-receipt-tax"></i>
                <div data-i18n="ห้องดัมมี่">ห้องดัมมี่</div>
            </a>
        </li>
        <li class="menu-item" @if(@$permission_notificate) style='display:none;' @endif>
            <a href="/notificate" class="menu-link">
                <i class="menu-icon tf-icons ti ti-bell"></i>
                <div data-i18n="การแจ้ง">การแจ้ง</div>
            </a>
        </li>
        
        <!-- ตั้งค่าหอพัก -->
        <li class="menu-item" @if(@$permission_setting) style='display:none;' @endif>
            <a href="javascript:void(0);" class="menu-link menu-toggle">
                <i class="menu-icon tf-icons ti ti-adjustments-horizontal"></i>
                <div data-i18n="ตั้งค่าหอพัก">ตั้งค่าหอพัก</div>
            </a>
            <ul class="menu-sub">
                <li class="menu-item" @if(@$permission_dorm_info) style='display:none;' @endif>
                    <a href="/setting/dorm-info" class="menu-link">
                        <div data-i18n="ข้อมูลหอพัก">ข้อมูลหอพัก</div>
                    </a>
                </li>
                <li class="menu-item" @if(@$permission_manage_bill) style='display:none;' @endif>
                    <a href="/setting/manage-bill" class="menu-link">
                        <div data-i18n="จัดการบิล">จัดการบิล</div>
                    </a>
                </li>
                <li class="menu-item" @if(@$permission_rental_contract) style='display:none;' @endif>
                    <a href="/setting/rental-contract" class="menu-link">
                        <div data-i18n="สัญญาเช่า">สัญญาเช่า</div>
                    </a>
                </li>
                <li class="menu-item" @if(@$permission_room_layout) style='display:none;' @endif>
                    <a href="/setting/room-layout" class="menu-link">
                        <div data-i18n="ผังห้อง">ผังห้อง</div>
                    </a>
                </li>
                <li class="menu-item" @if(@$permission_water_electric_bill) style='display:none;' @endif>
                    <a href="/setting/water-electric-bill" class="menu-link">
                        <div data-i18n="ค่าน้ำ-ค่าไฟ">ค่าน้ำ-ค่าไฟ</div>
                    </a>
                </li>
                <li class="menu-item" @if(@$permission_room_rent) style='display:none;' @endif>
                    <a href="/setting/room-rent" class="menu-link">
                        <div data-i18n="ค่าเช่าห้อง">ค่าเช่าห้อง</div>
                    </a>
                </li>
                <li class="menu-item" @if(@$permission_service_discount) style='display:none;' @endif>
                    <a href="/setting/service-discount" class="menu-link">
                        <div data-i18n="ค่าบริการ ส่วนลด">ค่าบริการ ส่วนลด</div>
                    </a>
                </li>
                <li class="menu-item" @if(@$permission_fine) style='display:none;' @endif>
                    <a href="/setting/fine" class="menu-link">
                        <div data-i18n="ค่าปรับ">ค่าปรับ</div>
                    </a>
                </li>
                <li class="menu-item" @if(@$permission_bank) style='display:none;' @endif>
                    <a href="/setting/bank" class="menu-link">
                        <div data-i18n="บัญชีธนาคาร">บัญชีธนาคาร</div>
                    </a>
                </li>
                <li class="menu-item" @if(@$permission_asset) style='display:none;' @endif>
                    <a href="/setting/asset" class="menu-link">
                        <div data-i18n="รายการทรัพย์สิน">รายการทรัพย์สิน</div>
                    </a>
                </li>
                <li class="menu-item" @if(@$permission_blacklist) style='display:none;' @endif>
                    <a href="/setting/blacklist" class="menu-link">
                        <div data-i18n="บัญชีดำ">บัญชีดำ</div>
                    </a>
                </li>
            </ul>
        </li>
    </ul>
  </div>
</aside>

{{-- เมนูด้านบน: CSS ของ template ใช้ค่าตายตัว (navbar 3.875rem, เว้นเนื้อหา 5.15rem) แต่ navbar ของเราสูงกว่า
     (โลโก้ + หัวเรื่องหน้า) → เมนู/navbar ทับเนื้อหา ; วัดความสูงจริงด้วย JS แล้วตั้งตัวแปร CSS
     --hz-nav-h = ความสูง navbar (ตำแหน่งบนของเมนู) , --hz-menu-h = ความสูงเมนู (ระยะเว้นเนื้อหา) --}}
<style>
    .layout-horizontal .layout-page { padding-top: var(--hz-nav-h, 3.875rem) !important; }
    .layout-menu-fixed .layout-horizontal .layout-page .menu-horizontal { top: var(--hz-nav-h, 3.875rem) !important; }
    /* ใช้ ~ ไม่ใช่ + : หลัง <aside> มี <style>/<script> ของไฟล์นี้คั่นอยู่ → selector "+" ของ template ไม่ match
       เนื้อหาจึงไม่ถูกเว้นที่ เมนูทับ filter ตั้งแต่ยังไม่เลื่อนจอ */
    .layout-menu-fixed .layout-horizontal .layout-page .menu-horizontal ~ [class*=container-] {
        padding-top: calc(var(--hz-menu-h, 3.5rem) + 1.5rem) !important;
    }
</style>
<script>
    (function () {
        function hzFit() {
            var root = document.documentElement;
            var nav = document.getElementById('layout-navbar');
            var menu = document.getElementById('layout-menu');
            if (nav) root.style.setProperty('--hz-nav-h', nav.offsetHeight + 'px');
            if (menu && menu.classList.contains('menu-horizontal')) {
                root.style.setProperty('--hz-menu-h', menu.offsetHeight + 'px');
            }
        }
        document.addEventListener('DOMContentLoaded', function () {
            hzFit();
            // navbar สูงเปลี่ยนได้ (script กลางย้ายหัวเรื่องหน้าขึ้น navbar / ย่อขยายจอ) → วัดใหม่ทุกครั้ง
            if (window.ResizeObserver) {
                var ro = new ResizeObserver(hzFit);
                ['layout-navbar', 'layout-menu'].forEach(function (id) {
                    var el = document.getElementById(id);
                    if (el) ro.observe(el);
                });
            }
        });
        window.addEventListener('load', hzFit);
        window.addEventListener('resize', hzFit);
        // ฟอนต์ไทยโหลดเสร็จ → ความกว้างเมนูเปลี่ยน → ยิง resize ให้ menu.js คำนวณใหม่
        if (document.fonts && document.fonts.ready) {
            document.fonts.ready.then(function () { window.dispatchEvent(new Event('resize')); });
        }
    })();

    // ===== เมนูด้านบนเลื่อนแบบ scroll ซ้ายขวา (คู่กับ CSS ต้นไฟล์) =====
    (function () {
        function isHorz() {
            var m = document.getElementById('layout-menu');
            return m && m.classList.contains('menu-horizontal');
        }
        // วาง dropdown (position:fixed) ใต้เมนูแม่ตามตำแหน่งจริงบนจอ — กันตกขอบขวา
        function placeSub(item) {
            var sub = item.querySelector(':scope > .menu-sub');
            var link = item.querySelector(':scope > .menu-link');
            if (!sub || !link) return;
            var r = link.getBoundingClientRect();
            var w = sub.offsetWidth || 250;
            var left = Math.max(8, Math.min(r.left, window.innerWidth - w - 8));
            // ตัวเมนู (fixed ของ template) อาจเป็น containing block ของ position:fixed (transform/filter ฯลฯ)
            // → top/left ไม่ได้นับจากขอบจอ ; วัดจุด (0,0) จริงด้วย probe แล้วชดเชย (ไม่งั้น dropdown ลงต่ำไปเท่าความสูง navbar)
            var probe = document.createElement('div');
            probe.style.cssText = 'position:fixed;top:0;left:0;width:0;height:0;visibility:hidden;pointer-events:none;';
            item.appendChild(probe);
            var o = probe.getBoundingClientRect();
            item.removeChild(probe);
            sub.style.setProperty('--hz-sub-top', (r.bottom - o.top) + 'px');
            sub.style.setProperty('--hz-sub-left', (left - o.left) + 'px');
        }
        function placeOpen() {
            if (!isHorz()) return;
            document.querySelectorAll('#layout-menu .menu-inner > .menu-item').forEach(function (it) {
                if (it.querySelector(':scope > .menu-sub')) placeSub(it);
            });
        }
        function bind() {
            var menu = document.getElementById('layout-menu');
            if (!menu) return;
            // วางก่อน dropdown เปิด (hover/คลิก) และทุกครั้งที่ scroll เมนู/หน้า/ย่อขยายจอ
            menu.addEventListener('mouseover', function (e) {
                if (!isHorz()) return;
                var it = e.target.closest('.menu-inner > .menu-item');
                if (it) placeSub(it);
            });
            menu.addEventListener('click', function (e) {
                if (!isHorz()) return;
                var it = e.target.closest('.menu-inner > .menu-item');
                if (it) requestAnimationFrame(function () { placeSub(it); });
            }, true);
            window.addEventListener('scroll', placeOpen, { passive: true });
            window.addEventListener('resize', placeOpen);

            var wrap = menu.querySelector('.menu-horizontal-wrapper');
            if (!wrap) return;
            wrap.addEventListener('scroll', placeOpen, { passive: true });
            // ล้อเมาส์ปกติ (แนวตั้ง) → เลื่อนเมนูซ้ายขวา เฉพาะตอนเมนูล้นจอ
            wrap.addEventListener('wheel', function (e) {
                if (!isHorz() || Math.abs(e.deltaX) > Math.abs(e.deltaY)) return;
                if (wrap.scrollWidth <= wrap.clientWidth) return;
                var before = wrap.scrollLeft;
                wrap.scrollLeft += e.deltaY;
                if (wrap.scrollLeft !== before) e.preventDefault();
            }, { passive: false });
            // เลื่อนให้เมนูของหน้าปัจจุบันอยู่ในจอ
            var act = wrap.querySelector('.menu-inner > .menu-item.active');
            if (act && isHorz()) {
                var ar = act.getBoundingClientRect(), wr = wrap.getBoundingClientRect();
                if (ar.right > wr.right || ar.left < wr.left) {
                    wrap.scrollLeft += ar.left - wr.left - (wr.width - ar.width) / 2;
                }
            }
        }
        // menu.js สร้าง .menu-horizontal-wrapper ตอน DOMContentLoaded → รอให้เสร็จก่อนค่อย bind
        window.addEventListener('load', bind);
    })();
</script>

<script>
    document.addEventListener("DOMContentLoaded", function () {
        var currentUrl = window.location.pathname;
        var links = document.querySelectorAll(".menu-link");

        links.forEach(function (link) {
            var href = link.getAttribute("href");

            // เช็คว่าปัจจุบันอยู่ที่หน้าที่ลิงก์ไปหา (แม้จะมี /edit หรือ /1 เป็นต้น)
            if (currentUrl.startsWith(href)) {
                var li = link.closest("li.menu-item");
                if (li) {
                    li.classList.add("active");

                    // เปิดเมนูแม่ ถ้ามี
                    var parentToggle = li.closest("ul.menu-sub");
                    if (parentToggle) {
                        var parentMenu = parentToggle.closest("li.menu-item");
                        if (parentMenu) {
                            // เมนูแนวนอน: ไม่ใส่ open (ไม่งั้น dropdown กางค้างตอนโหลดหน้า)
                            var isHorz = document.getElementById("layout-menu")?.classList.contains("menu-horizontal");
                            parentMenu.classList.add("active");
                            if (!isHorz) parentMenu.classList.add("open");
                        }
                    }
                }
            }
        });
    });
</script>