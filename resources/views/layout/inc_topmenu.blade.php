{{-- พื้นหลัง navbar #b9d9d8 แบบโปร่ง (ทับ bg-navbar-theme ของธีม) + ปรับสีตัวหนังสือ/ไอคอนให้เข้ากับพื้นเขียวอมฟ้า --}}
<style>
  #layout-navbar.bg-navbar-theme {
    background-color: rgba(185, 217, 216, .6) !important;
    -webkit-backdrop-filter: saturate(160%) blur(8px);
    backdrop-filter: saturate(160%) blur(8px);
    border-bottom: 1px solid rgba(84, 186, 185, .35);
    box-shadow: 0 2px 10px rgba(31, 78, 77, .08);
  }
  /* โลโก้ + ชื่อสาขา */
  #layout-navbar .navbar-brand img { border-radius: 4px; box-shadow: 0 1px 4px rgba(0, 0, 0, .15); }
  #layout-navbar .nav-branch-name { color: #1f4e4d; letter-spacing: .2px; }
  /* ชื่อผู้ใช้ / ตำแหน่ง */
  /* ชื่อ (ตัวหนา) + ตำแหน่งตรงกลางใต้ชื่อ → ลูกศรลง (ไม่มีรูปโปรไฟล์) */
  /* กล่องผู้ใช้แบบ chip: พื้นขาวโปร่ง + ขอบ/เงา, ตำแหน่งเป็นป้ายสีธีม, ลูกศรในวงกลม */
  #layout-navbar .dropdown-user > .nav-link {
    border-radius: 999px; padding: 5px 6px 5px 18px;
    background: #fff;
    border: 1px solid rgba(84, 186, 185, .45);
    box-shadow: 0 2px 8px rgba(31, 78, 77, .10);
    transition: background-color .15s, box-shadow .15s, transform .15s;
  }
  #layout-navbar .dropdown-user > .nav-link:hover,
  #layout-navbar .dropdown-user > .nav-link[aria-expanded="true"] {
    background: #fff;
    box-shadow: 0 4px 14px rgba(31, 78, 77, .18);
  }
  #layout-navbar .dropdown-user > .nav-link:hover { transform: translateY(-1px); }
  #layout-navbar .nav-user-text { text-align: center; line-height: 1.2; }
  #layout-navbar .nav-user-name { color: #1f3b3a; font-weight: 700; font-size: 1.05rem; }
  #layout-navbar .nav-user-position {
    display: inline-block !important; margin-top: 3px; padding: 1px 10px; border-radius: 999px;
    background: #54BAB9; color: #fff; font-size: .75rem; font-weight: 600; letter-spacing: .2px;
  }
  #layout-navbar .nav-user-caret {
    width: 28px; height: 28px; margin-left: 12px; border-radius: 50%;
    display: inline-flex; align-items: center; justify-content: center;
    background: rgba(84, 186, 185, .15); color: #2f7f7e; font-size: 1rem;
    transition: transform .2s, background-color .15s;
  }
  #layout-navbar .dropdown-user > .nav-link:hover .nav-user-caret { background: rgba(84, 186, 185, .28); }
  #layout-navbar .dropdown-user.show .nav-user-caret,
  #layout-navbar .dropdown-user > .nav-link[aria-expanded="true"] .nav-user-caret { transform: rotate(180deg); }
  #layout-navbar #notiFab.in-navbar { margin-right: 10px; }
  #layout-navbar #notiFab.in-navbar .noti-fab-btn { font-size: 24px; width: 44px; height: 44px; }
  /* ===== dropdown เมนูผู้ใช้ (สาขา / เพิ่มสาขา / รายการสาขา / ออกจากระบบ) =====
     พื้นขาวตามธีม + ขอบสีเขียวอมฟ้า, ขนาดกะทัดรัด, แถวเป็นแคปซูลมนเข้าชุดกับ chip ผู้ใช้ */
  #layout-navbar .nav-user-menu {
    min-width: 180px; max-width: 230px; margin-top: 8px !important; padding: .35rem;
    font-size: .8125rem; border-radius: 12px; overflow: hidden;
    border: 1.5px solid rgba(84, 186, 185, .4);
    box-shadow: 0 10px 28px rgba(31, 78, 77, .16);
  }
  #layout-navbar .nav-user-menu .dropdown-header {
    padding: .25rem .6rem .3rem; font-size: .65rem; font-weight: 700; letter-spacing: .6px; color: #3f6664;
  }
  #layout-navbar .nav-user-menu .dropdown-item {
    padding: .28rem .6rem; border-radius: 8px; font-size: .8125rem; color: #1f3b3a;
    transition: background-color .12s;
  }
  #layout-navbar .nav-user-menu .dropdown-item:hover,
  #layout-navbar .nav-user-menu .dropdown-item:focus { background-color: rgba(84, 186, 185, .12); color: #1f3b3a; }
  #layout-navbar .nav-user-menu .dropdown-item > .ti { font-size: .95rem !important; color: #2f7f7e; }
  #layout-navbar .nav-user-menu .dropdown-item span.flex-grow-1 { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  #layout-navbar .nav-user-menu .dropdown-divider { margin: .3rem .25rem; border-color: rgba(84, 186, 185, .3); }
  /* รายการสาขาเลื่อนในกรอบ + scrollbar บางสีธีม */
  #layout-navbar .nav-branch-list {
    max-height: min(64vh, 480px); overflow-y: auto; overscroll-behavior: contain;
    display: flex; flex-direction: column; gap: 1px;
    scrollbar-width: thin; scrollbar-color: rgba(47, 127, 126, .45) transparent;
  }
  #layout-navbar .nav-branch-list::-webkit-scrollbar { width: 6px; }
  #layout-navbar .nav-branch-list::-webkit-scrollbar-thumb { background: rgba(47, 127, 126, .45); border-radius: 999px; }
  /* สาขาที่ใช้อยู่: พื้นเขียวอมฟ้าอ่อน + แถบสีธีมด้านซ้าย */
  #layout-navbar .nav-user-menu .dropdown-item.nav-branch-current,
  #layout-navbar .nav-user-menu .dropdown-item.nav-branch-current:hover {
    background-color: rgba(84, 186, 185, .18); color: #1f4e4d; font-weight: 600;
    box-shadow: inset 3px 0 0 #54BAB9;
  }
  /* เพิ่มสาขา / รายการสาขา / ออกจากระบบ: ไอคอนในกล่องสีอ่อน สีประจำแถว */
  #layout-navbar .nav-ico {
    flex: 0 0 20px; width: 20px; height: 20px; margin-right: .5rem; border-radius: 6px;
    display: inline-flex; align-items: center; justify-content: center; font-size: .8rem;
  }
  #layout-navbar .nav-ico .ti { font-size: inherit; }
  #layout-navbar .nav-ico-add    { background: rgba(40, 199, 111, .14); color: #1f9d57; }
  #layout-navbar .nav-ico-list   { background: rgba(84, 186, 185, .16); color: #2f7f7e; }
  #layout-navbar .nav-ico-logout { background: rgba(234, 84, 85, .12); color: #ea5455; }
  #layout-navbar .nav-user-menu .dropdown-item.nav-item-add { color: #1a8a4b; font-weight: 600; }
  #layout-navbar .nav-user-menu .dropdown-item.nav-item-add:hover { background-color: rgba(40, 199, 111, .10); }
  /* แก้ไขข้อมูลส่วนตัว = ส้ม / รายการสาขา = เขียวอมฟ้า (สีธีม) — ตัวหนังสือสีเดียวกับไอคอน ให้แยกแถวได้ง่าย
     ตัวหนังสือใช้ส้มเข้ม (#c96a00) — ส้ม/เหลืองสดบนพื้นขาวอ่านยาก */
  #layout-navbar .nav-ico-profile { background: rgba(255, 159, 67, .18); color: #e67e00; }
  #layout-navbar .nav-user-menu .dropdown-item.nav-item-profile { color: #c96a00; font-weight: 600; }
  #layout-navbar .nav-user-menu .dropdown-item.nav-item-profile:hover { background-color: rgba(255, 159, 67, .12); color: #c96a00; }
  #layout-navbar .nav-ico-list { background: rgba(84, 186, 185, .22); }
  #layout-navbar .nav-user-menu .dropdown-item.nav-item-list { color: #2f7f7e; font-weight: 600; }
  #layout-navbar .nav-user-menu .dropdown-item.nav-item-list:hover { background-color: rgba(84, 186, 185, .14); }
  #layout-navbar .nav-user-menu .dropdown-item.nav-item-logout { color: #d63f40; font-weight: 600; }
  #layout-navbar .nav-user-menu .dropdown-item.nav-item-logout:hover { background-color: rgba(234, 84, 85, .08); }
  /* ปุ่มเมนูจอเล็ก + กระดิ่งแจ้งเตือน (partials/notificate-alerts) */
  #layout-navbar .layout-menu-toggle .nav-link { color: #1f4e4d; }
  #layout-navbar #notiFab.in-navbar .noti-fab-btn { color: #2f7f7e; }
  #layout-navbar #notiFab.in-navbar .noti-fab-btn:hover { background: rgba(255, 255, 255, .45); }
  #layout-navbar #notiFab.in-navbar .noti-fab-count { box-shadow: 0 0 0 2px rgba(185, 217, 216, 1); }
</style>
<nav
            class="layout-navbar navbar navbar-expand-xl align-items-center bg-navbar-theme"
            id="layout-navbar">
          {{-- เมนูด้านบน: navbar เต็มความกว้าง + เนื้อหาใน container-xxl ; โลโก้แสดงเฉพาะจอ xl (จอเล็กโลโก้อยู่ในเมนูข้าง offcanvas) --}}
          <div class="container-xxl">
            <a href="/dashboard" class="navbar-brand d-none d-xl-flex align-items-center py-0 me-4" style="height: 50px;">
              <img src="assets/img/illustrations/main.png" alt="" style="max-height: 46px;">
              {{-- ชื่อสาขาปัจจุบัน ด้านขวาโลโก้ --}}
              <span class="ms-4 fw-semibold nav-branch-name" style="font-size: 1.5rem; white-space: nowrap;">{{ optional(\App\Models\Branch::find(session('branch_id')))->name }}</span>
            </a>
            <div class="layout-menu-toggle navbar-nav align-items-xl-center me-3 me-xl-0 d-xl-none">
              <a class="nav-item nav-link px-0 me-xl-4" href="javascript:void(0)">
                <i class="ti ti-menu-2 ti-sm"></i>
              </a>
            </div>

            <div class="navbar-nav-right d-flex align-items-center" id="navbar-collapse">
              {{-- หัวเรื่องของหน้า — script กลางใน inc_js ย้าย h4 หัวเรื่องแรกของหน้ามาไว้ที่นี่ --}}
              <div id="navbar-page-title" class="navbar-page-title"></div>
              <!-- Search -->
              {{-- <div class="navbar-nav align-items-center">
                <div class="nav-item navbar-search-wrapper mb-0">
                  <a class="nav-item nav-link search-toggler d-flex align-items-center px-0" href="javascript:void(0);">
                    <i class="ti ti-search ti-md me-2"></i>
                    <span class="d-none d-md-inline-block text-muted">Search (Ctrl+/)</span>
                  </a>
                </div>
              </div> --}}
              <!-- /Search -->

              <ul class="navbar-nav flex-row align-items-center ms-auto">
                <!-- Language -->
                <!-- User -->
                @php
                  // สาขาทั้งหมดที่ผู้ใช้คนนี้สังกัด (สลับสาขาผ่าน room/set_branch/{id} แบบเดียวกับหน้ารวมสาขา)
                  $navMyBranches = \App\Models\Branch::whereHas('user_has_branch', function ($q) {
                                        $q->where('ref_user_id', Auth::id());
                                    })->orderBy('id')->get(['id', 'name']);
                @endphp
                <li class="nav-item navbar-dropdown dropdown-user dropdown">
                  {{-- รูปประจำตัว + ชื่อ + ตำแหน่ง + ลูกศรลง กดแล้วเปิดเมนู — แสดงทุกขนาดจอ เพราะเป็นจุดเดียวที่กดเปิดเมนูได้ --}}
                  <a class="nav-link dropdown-toggle hide-arrow d-flex align-items-center gap-2" href="javascript:void(0);" data-bs-toggle="dropdown">
                    @include('partials.user-avatar', ['avatarUser' => Auth::user(), 'size' => 36])
                    <div class="nav-user-text">
                      <span class="d-block nav-user-name">{{ Auth::user()->name }}</span>
                      <span class="d-block nav-user-position">{{ optional(optional(Auth::user()->user_has_branch)->position)->position_name }}</span>
                    </div>
                    <i class="ti ti-chevron-down nav-user-caret"></i>
                  </a>
                  <ul class="dropdown-menu dropdown-menu-end nav-user-menu">
                    <li><h6 class="dropdown-header text-uppercase">สาขา</h6></li>
                    {{-- รายการสาขาเลื่อนได้ในกรอบ (สาขาเยอะ เมนูไม่ยาวล้นจอ) ; เพิ่มสาขาอยู่ใต้กรอบ (นอกส่วนเลื่อน เห็นตลอด) --}}
                    <li>
                      <ul class="list-unstyled mb-0 nav-branch-list">
                        @foreach ($navMyBranches as $navBranch)
                          @php $navIsCurrent = $navBranch->id == session('branch_id'); @endphp
                          <li>
                            <a class="dropdown-item d-flex align-items-center {{ $navIsCurrent ? 'nav-branch-current' : '' }}" href="{{ url('room/set_branch/'.$navBranch->id) }}">
                              <i class="ti ti-building me-2 ti-sm"></i>
                              <span class="align-middle flex-grow-1">{{ $navBranch->name }}</span>
                              @if ($navIsCurrent)<i class="ti ti-check ms-2 ti-sm"></i>@endif
                            </a>
                          </li>
                        @endforeach
                      </ul>
                    </li>
                    @if (Auth::user()->isOwnerAnyBranch())
                    <li>
                      <a class="dropdown-item d-flex align-items-center nav-item-add" href="/branch/add">
                        <span class="nav-ico nav-ico-add"><i class="ti ti-plus"></i></span>
                        <span class="align-middle">เพิ่มสาขา</span>
                      </a>
                    </li>
                    @endif
                    <li>
                      <div class="dropdown-divider"></div>
                    </li>
                    <li>
                      <a class="dropdown-item d-flex align-items-center nav-item-profile" href="javascript:void(0);" onclick="openProfileModal()">
                        <span class="nav-ico nav-ico-profile"><i class="ti ti-user-edit"></i></span>
                        <span class="align-middle">แก้ไขข้อมูลส่วนตัว</span>
                      </a>
                    </li>
                    <li>
                      <a class="dropdown-item d-flex align-items-center nav-item-list" href="/branch/manage">
                        <span class="nav-ico nav-ico-list"><i class="ti ti-layout-grid"></i></span>
                        <span class="align-middle">รายการสาขา</span>
                      </a>
                    </li>
                    <li>
                      <div class="dropdown-divider"></div>
                    </li>
                    <li>
                      <a class="dropdown-item d-flex align-items-center nav-item-logout" href="/logout">
                        <span class="nav-ico nav-ico-logout"><i class="ti ti-logout"></i></span>
                        <span class="align-middle">ออกจากระบบ</span>
                      </a>
                    </li>
                  </ul>
                </li>
                <!--/ User -->
              </ul>
            </div>

            <!-- Search Small Screens -->
            <div class="navbar-search-wrapper search-input-wrapper d-none">
              <input
                type="text"
                class="form-control search-input container-xxl border-0"
                placeholder="Search..."
                aria-label="Search..." />
              <i class="ti ti-x ti-sm search-toggler cursor-pointer"></i>
            </div>
          </div>
          </nav>

{{-- ===== แก้ไขข้อมูลส่วนตัว (เมนูผู้ใช้) → POST profile/update (UserController::update_profile) =====
     ตำแหน่ง / เงินเดือน ไม่ให้แก้เอง ; เว้นช่องรหัสผ่านใหม่ว่าง = ไม่เปลี่ยนรหัสผ่าน
     สคริปต์เป็น vanilla JS (ไฟล์นี้ถูก include ก่อน inc_js → jQuery อาจยังไม่มี) --}}
@php $pfUser = Auth::user(); @endphp
{{-- หัว modal แบบเดียวกับ modal อื่นในระบบ (.modalHeadDecor) — CSS ของคลาสนี้เขียนแยกไว้ในแต่ละหน้า
     modal นี้อยู่ทุกหน้าจึงต้องมี CSS เอง (scope ด้วย #profileModal ไม่ไปทับของหน้าอื่น) --}}
<style>
  #profileModal.modalHeadDecor .modal-header { padding: 0; }
  #profileModal.modalHeadDecor .modal-title { padding: 1.25rem 1.5rem; color: #fff; background-color: #54BAB9; position: relative; }
  #profileModal.modalHeadDecor .modal-title::after {
    position: absolute; top: 0; right: -65px; content: ''; width: 0; height: 0;
    border-top: 65px solid #54BAB9; border-right: 65px solid transparent;
  }
  /* หัวข้อ "เปลี่ยนรหัสผ่าน": สีธีม + ไอคอนในวงกลมอ่อน, คำแนะนำสีส้มอ่อน, เส้นคั่นสีธีม */
  #profileModal .pf-pass-head { display: flex; align-items: center; flex-wrap: wrap; gap: 6px; color: #2f7f7e; font-weight: 700; }
  #profileModal .pf-pass-ico {
    width: 26px; height: 26px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center;
    background: rgba(84, 186, 185, .18); color: #2f7f7e; font-size: .95rem;
  }
  #profileModal .pf-pass-hint { color: #e07b00; font-weight: 500; font-size: .8rem; }
  #profileModal .pf-pass-line { border-color: rgba(84, 186, 185, .6); opacity: 1; }
</style>
<div class="modal fade modalHeadDecor" id="profileModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
    <div class="modal-content rounded-0">
      <div class="modal-header rounded-0">
        <h5 class="modal-title">&nbsp;แก้ไขข้อมูลส่วนตัว</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form id="profileForm" autocomplete="off" novalidate>
        <div class="modal-body">
          <div class="row g-3 p-4">
            {{-- รูปประจำตัว: เลือกไฟล์ → พรีวิวทันที ; ลบรูป = remove_profile_image=1 --}}
            <div class="col-12">
              <label class="form-label">รูปประจำตัว</label>
              <div class="d-flex align-items-center gap-3 flex-wrap">
                <div id="pfAvatarPreview">
                  @include('partials.user-avatar', ['avatarUser' => $pfUser, 'size' => 90])
                </div>
                <div>
                  <input type="file" name="profile_image" id="pfProfileImage" class="d-none" accept="image/jpeg,image/png,image/gif,image/webp">
                  <input type="hidden" name="remove_profile_image" id="pfRemoveProfileImage" value="0">
                  <button type="button" class="btn btn-sm btn-label-primary" onclick="document.getElementById('pfProfileImage').click()">
                    <i class="ti ti-upload me-1"></i>{{ $pfUser->profileImageUrl() ? 'เปลี่ยนรูป' : 'เพิ่มรูป' }}
                  </button>
                  <button type="button" class="btn btn-sm btn-label-danger {{ $pfUser->profileImageUrl() ? '' : 'd-none' }}" id="pfRemoveProfileBtn">
                    <i class="ti ti-trash me-1"></i>ลบรูป
                  </button>
                  <div class="small text-muted mt-1">ไฟล์ jpg, png, gif, webp ขนาดไม่เกิน 2MB</div>
                  <div class="invalid-feedback d-block" data-err="profile_image"></div>
                </div>
              </div>
            </div>
            <div class="col-sm-6">
              <label class="form-label">ชื่อ - นามสกุล</label><span class="text-danger"> *</span>
              <input type="text" name="name" class="form-control" value="{{ $pfUser->name }}" placeholder="ชื่อ - นามสกุล" maxlength="255" required>
              <div class="invalid-feedback" data-err="name"></div>
            </div>
            <div class="col-sm-6">
              <label class="form-label">เบอร์โทรศัพท์</label>
              <input type="text" name="phone" class="form-control" value="{{ $pfUser->phone }}" placeholder="เบอร์โทรศัพท์" maxlength="20" inputmode="tel">
              <div class="invalid-feedback" data-err="phone"></div>
            </div>
            <div class="col-sm-6">
              <label class="form-label">อีเมล (ใช้เข้าสู่ระบบ)</label><span class="text-danger"> *</span>
              <input type="email" name="email" class="form-control" value="{{ $pfUser->email }}" placeholder="อีเมล" maxlength="255" required>
              <div class="invalid-feedback" data-err="email"></div>
            </div>
            <div class="col-sm-6">
              <label class="form-label">ชื่อผู้ใช้</label><span class="text-danger"> *</span>
              <input type="text" name="username" class="form-control" value="{{ $pfUser->username }}" placeholder="ชื่อผู้ใช้" maxlength="225" required>
              <div class="invalid-feedback" data-err="username"></div>
            </div>

            <div class="col-12 mt-4">
              <h6 class="mb-0 pf-pass-head">
                <span class="pf-pass-ico"><i class="ti ti-lock"></i></span>เปลี่ยนรหัสผ่าน
                <small class="pf-pass-hint">(เว้นว่างไว้ถ้าไม่ต้องการเปลี่ยน)</small>
              </h6>
              <hr class="mt-2 mb-0 pf-pass-line">
            </div>
            <div class="col-sm-6">
              <label class="form-label">รหัสผ่านปัจจุบัน</label>
              <input type="password" name="current_password" class="form-control" placeholder="รหัสผ่านปัจจุบัน" autocomplete="current-password">
              <div class="invalid-feedback" data-err="current_password"></div>
            </div>
            <div class="col-sm-6"></div>
            <div class="col-sm-6">
              <label class="form-label">รหัสผ่านใหม่</label>
              <input type="password" name="new_password" class="form-control" placeholder="อย่างน้อย 8 ตัวอักษร" autocomplete="new-password" minlength="8">
              <div class="invalid-feedback" data-err="new_password"></div>
            </div>
            <div class="col-sm-6">
              <label class="form-label">ยืนยัน รหัสผ่านใหม่</label>
              <input type="password" name="new_password_confirmation" class="form-control" placeholder="ยืนยัน รหัสผ่านใหม่" autocomplete="new-password">
            </div>
          </div>
        </div>
        <div class="modal-footer rounded-0 justify-content-center">
          <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">ปิด</button>
          <button type="submit" class="btn btn-main" id="profileSubmit">บันทึก</button>
        </div>
      </form>
    </div>
  </div>
</div>
<script>
  (function () {
    // navbar มี backdrop-filter → ถ้า modal อยู่ในบริเวณนั้น position:fixed จะเพี้ยน ย้ายไปไว้ใต้ body ก่อนเปิด
    window.openProfileModal = function () {
      var el = document.getElementById('profileModal');
      if (el.parentNode !== document.body) { document.body.appendChild(el); }
      bootstrap.Modal.getOrCreateInstance(el).show();
    };

    // รูปประจำตัว: พรีวิว / ลบ (ยังไม่บันทึกจนกว่าจะกดบันทึก)
    var PF_AVATAR = 'width:90px;height:90px;';
    document.addEventListener('change', function (e) {
      if (!e.target || e.target.id !== 'pfProfileImage') { return; }
      var f = e.target.files && e.target.files[0];
      if (!f) { return; }
      if (!/^image\//.test(f.type) || f.size > 2 * 1024 * 1024) {
        e.target.value = '';
        return notify('warning', 'กรุณาเลือกไฟล์รูปภาพขนาดไม่เกิน 2MB');
      }
      var img = document.createElement('img');
      img.className = 'rounded-circle';
      img.style.cssText = PF_AVATAR + 'object-fit:cover;border:1px solid #e3e6ea;';
      img.src = URL.createObjectURL(f);
      var box = document.getElementById('pfAvatarPreview');
      box.innerHTML = '';
      box.appendChild(img);
      document.getElementById('pfRemoveProfileImage').value = '0';
      document.getElementById('pfRemoveProfileBtn').classList.remove('d-none');
    });
    document.addEventListener('click', function (e) {
      if (!e.target || !e.target.closest || !e.target.closest('#pfRemoveProfileBtn')) { return; }
      document.getElementById('pfProfileImage').value = '';
      document.getElementById('pfRemoveProfileImage').value = '1';
      document.getElementById('pfAvatarPreview').innerHTML =
        '<span class="rounded-circle d-inline-flex align-items-center justify-content-center fw-semibold" style="' + PF_AVATAR +
        'background:rgba(84,186,185,.18);color:#2f7f7e;font-size:38px;">{{ $pfUser->initials() }}</span>';
      e.target.closest('#pfRemoveProfileBtn').classList.add('d-none');
    });

    function notify(icon, title) {
      if (window.Swal) { return Swal.fire(title, '', icon); }
      alert(title);
      return Promise.resolve();
    }

    document.addEventListener('submit', function (e) {
      if (!e.target || e.target.id !== 'profileForm') { return; }
      e.preventDefault();
      var form = e.target;
      var btn = document.getElementById('profileSubmit');

      form.querySelectorAll('.is-invalid').forEach(function (i) { i.classList.remove('is-invalid'); });
      form.querySelectorAll('[data-err]').forEach(function (d) { d.textContent = ''; });

      btn.disabled = true;
      fetch('{{ url('profile/update') }}', {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json'
        },
        body: new FormData(form)
      })
      .then(function (res) { return res.json().then(function (body) { return { ok: res.ok, status: res.status, body: body }; }); })
      .then(function (r) {
        if (r.ok && r.body.status) {
          bootstrap.Modal.getOrCreateInstance(document.getElementById('profileModal')).hide();
          return notify('success', r.body.message).then(function () { location.reload(); });
        }
        if (r.status === 422 && r.body.errors) {
          Object.keys(r.body.errors).forEach(function (key) {
            var input = form.querySelector('[name="' + key + '"]');
            var box = form.querySelector('[data-err="' + key + '"]');
            if (input) { input.classList.add('is-invalid'); }
            if (box) { box.textContent = r.body.errors[key][0]; }
          });
          return;
        }
        notify('error', 'บันทึกไม่สำเร็จ กรุณาลองใหม่อีกครั้ง');
      })
      .catch(function () { notify('error', 'บันทึกไม่สำเร็จ กรุณาลองใหม่อีกครั้ง'); })
      .then(function () { btn.disabled = false; });
    });
  })();
</script>