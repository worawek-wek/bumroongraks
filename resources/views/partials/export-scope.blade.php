{{-- ขอบเขต export Excel: สาขาที่อยู่ในโครงการ (ตั้งค่าหอพัก > ข้อมูลหอพัก) ที่ผู้ใช้มีสิทธิ์ ≥2 สาขา
     → ทุกปุ่ม Excel (window.open / ลิงก์ <a>) ถามก่อนว่า "เฉพาะสาขานี้" หรือ "ทั้งโครงการ" แล้วต่อท้าย ?scope=branch|project
     ฝั่ง controller อ่านผ่าน Controller::exportBranchIds() / exportIsProject() --}}
@php
    $exportSiblings = Auth::check()
        ? \App\Models\BranchProject::accessibleSiblings(session('branch_id'), Auth::id())
        : collect();
@endphp
@if ($exportSiblings->isNotEmpty())
@php
    $exportCurrent = optional(\App\Models\Branch::with('project')->find(session('branch_id')));
    $exportScopeData = [
        'branch'   => trim((string) $exportCurrent->name),
        'project'  => trim((string) optional($exportCurrent->project)->name),
        'branches' => $exportSiblings->pluck('name')->map(fn ($n) => trim((string) $n))->values(),
    ];
@endphp
<script>
(function () {
    var SCOPE = @json($exportScopeData);
    var nativeOpen = window.open;

    // URL ดาวน์โหลด Excel ของระบบ (…/export/excel, …/excel?…, …/excel-summary, …/excel-old/0) — ไม่นับไฟล์ .xlsx และหน้าเมนู export-excel-page
    function isExcelExport(url) {
        if (typeof url !== 'string' || /[?&]scope=/.test(url)) return false;
        var path = url.split('#')[0].split('?')[0];
        if (/\.xlsx?$/i.test(path) || /export-excel-page/i.test(path)) return false;
        return /\/[^\/]*excel[^\/]*(\/[^\/]*)?$/i.test(path);
    }
    function withScope(url, scope) {
        var hash = '', i = url.indexOf('#');
        if (i >= 0) { hash = url.slice(i); url = url.slice(0, i); }
        return url + (url.indexOf('?') >= 0 ? '&' : '?') + 'scope=' + scope + hash;
    }
    function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }
    // ไอคอน Excel (SVG ในตัว ไม่ต้องโหลดรูป)
    var EXCEL_ICON = '<svg width="44" height="44" viewBox="0 0 48 48" aria-hidden="true">'
        + '<rect x="14" y="6" width="30" height="36" rx="3" fill="#21A366"/>'
        + '<rect x="29" y="6" width="15" height="12" rx="2" fill="#33C481"/>'
        + '<rect x="29" y="18" width="15" height="12" fill="#107C41"/>'
        + '<rect x="14" y="30" width="30" height="12" rx="3" fill="#185C37"/>'
        + '<rect x="4" y="13" width="22" height="22" rx="3" fill="#107C41"/>'
        + '<path d="M9.5 18h3.6l2.4 4.2 2.4-4.2h3.5l-4.1 6 4.2 6h-3.6l-2.4-4.3-2.5 4.3H9.4l4.2-6z" fill="#fff"/></svg>';

    function option(value, icon, label, checked) {
        return '<label class="es-option' + (checked ? ' es-active' : '') + '">'
            + '<input type="radio" name="export_scope" value="' + value + '"' + (checked ? ' checked' : '') + '>'
            + '<i class="ti ' + icon + ' es-icon"></i><span>' + label + '</span></label>';
    }

    function askScope() {
        return Swal.fire({
            title: '<span class="es-title">' + EXCEL_ICON + '<span>ออก Excel</span></span>',
            html: '<div class="es-options">'
                + option('branch', 'ti-file-spreadsheet', 'เฉพาะสาขานี้ (' + esc(SCOPE.branch) + ')', true)
                + option('project', 'ti-building', 'ทั้งโครงการ ' + esc(SCOPE.project) + ' (' + SCOPE.branches.map(esc).join(', ') + ')', false)
                + '</div>',
            showCloseButton: true,
            showCancelButton: true,
            reverseButtons: true, // ยกเลิกซ้าย ดาวน์โหลดขวา
            buttonsStyling: false,
            focusConfirm: true,
            confirmButtonText: '<i class="ti ti-download me-2"></i>ดาวน์โหลด',
            cancelButtonText: '<i class="ti ti-x me-2"></i>ยกเลิก',
            customClass: {
                popup: 'es-popup',
                title: 'es-header',
                closeButton: 'es-close',
                htmlContainer: 'es-body',
                actions: 'es-actions',
                confirmButton: 'es-btn es-btn-confirm',
                cancelButton: 'es-btn es-btn-cancel'
            },
            didOpen: function (popup) {
                popup.querySelectorAll('input[name="export_scope"]').forEach(function (r) {
                    r.addEventListener('change', function () {
                        popup.querySelectorAll('.es-option').forEach(function (o) {
                            o.classList.toggle('es-active', o.querySelector('input').checked);
                        });
                    });
                });
            },
            preConfirm: function () {
                var r = Swal.getPopup().querySelector('input[name="export_scope"]:checked');
                return r ? r.value : 'branch';
            }
        }).then(function (r) { return r.isConfirmed ? r.value : null; });
    }

    window.open = function (url) {
        var args = Array.prototype.slice.call(arguments);
        if (!isExcelExport(url)) return nativeOpen.apply(window, args);
        askScope().then(function (scope) {
            if (!scope) return;
            args[0] = withScope(url, scope);
            nativeOpen.apply(window, args);
        });
        return null;
    };

    document.addEventListener('click', function (e) {
        var a = e.target.closest ? e.target.closest('a[href]') : null;
        if (!a || !isExcelExport(a.getAttribute('href'))) return;
        e.preventDefault();
        e.stopPropagation();
        askScope().then(function (scope) {
            if (!scope) return;
            var url = withScope(a.href, scope);
            if (a.target === '_blank') nativeOpen.call(window, url, '_blank');
            else window.location.href = url;
        });
    }, true);
})();
</script>
<style>
    /* หน้าต่างเลือกขอบเขต Excel */
    .swal2-popup.es-popup { width: 40rem; max-width: 94vw; padding: 0; border-radius: 1rem; overflow: hidden; }
    .es-popup .es-header { padding: 1.5rem 3.5rem 1.25rem 1.75rem; margin: 0; border-bottom: 1px solid #e6e8ef; text-align: left; }
    .es-title { display: flex; align-items: center; gap: 1rem; font-size: 1.6rem; font-weight: 700; color: #1f2433; }
    .es-popup .es-close { top: 1rem; right: 1rem; font-size: 2rem; color: #6b7080; box-shadow: none !important; }
    .es-popup .es-body { margin: 0; padding: 1.25rem 1.5rem; }
    .es-options { display: flex; flex-direction: column; gap: .5rem; }
    .es-option { display: flex; align-items: center; gap: 1rem; padding: .9rem 1rem; margin: 0; border-radius: .75rem; cursor: pointer;
        text-align: left; font-size: 1.05rem; color: #2b3040; line-height: 1.5; transition: background .15s; }
    .es-option:hover { background: #f5f4fd; }
    .es-option.es-active { background: #ecebfc; }
    .es-option input { width: 1.4rem; height: 1.4rem; flex: 0 0 auto; margin: 0; accent-color: #5b3ee6; cursor: pointer; }
    .es-option .es-icon { font-size: 1.9rem; color: #3b4050; flex: 0 0 auto; }
    .es-popup .es-actions { width: 100%; justify-content: flex-end; gap: .75rem; margin: 0; padding: 1rem 1.5rem 1.25rem; border-top: 1px solid #e6e8ef; }
    .es-btn { display: inline-flex; align-items: center; padding: .7rem 1.5rem; border-radius: .6rem; font-size: 1.05rem; font-weight: 600; cursor: pointer; }
    .es-btn-cancel { background: #fff; color: #2b3040; border: 1.5px solid #c9ccd6; }
    .es-btn-cancel:hover { background: #f4f5f8; }
    .es-btn-confirm { background: #5b3ee6; color: #fff; border: 1.5px solid #5b3ee6; }
    .es-btn-confirm:hover { background: #4a2fd0; border-color: #4a2fd0; }
</style>
@endif
