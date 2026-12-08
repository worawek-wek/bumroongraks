{{-- ตัวเลือกเดือนหน้าวิเคราะห์: ‹ [ปฏิทิน เดือน ปี] ›  (input name="month" class p_search เดิม, เปลี่ยนแล้วเรียก onYearChange()) --}}
<div class="month-pill">
    <button type="button" class="month-pill-btn" data-step="-1" title="เดือนก่อนหน้า"><i class="ti ti-chevron-left"></i></button>
    <label class="month-pill-field">
        <i class="ti ti-calendar-month"></i>
        <input onchange="onYearChange()" name="month" type="month" class="p_search" value="{{ date('Y-m') }}" />
    </label>
    <button type="button" class="month-pill-btn" data-step="1" title="เดือนถัดไป"><i class="ti ti-chevron-right"></i></button>
</div>
<style>
    .month-pill{display:inline-flex;align-items:center;gap:8px;padding:5px 6px;border-radius:999px;background:rgba(115,103,240,.08);border:1px solid rgba(115,103,240,.18)}
    .month-pill-btn{width:34px;height:34px;border:0;border-radius:50%;background:transparent;color:var(--bs-primary,#7367f0);display:inline-flex;align-items:center;justify-content:center;transition:background .15s}
    .month-pill-btn:hover{background:#fff;box-shadow:0 1px 4px rgba(0,0,0,.08)}
    .month-pill-field{display:inline-flex;align-items:center;gap:10px;margin:0;padding:7px 18px;border-radius:999px;background:#fff;box-shadow:0 1px 4px rgba(0,0,0,.06);cursor:pointer;color:var(--bs-primary,#7367f0)}
    .month-pill-field input{border:0;outline:0;background:transparent;font-weight:600;font-size:1rem;color:#444050;cursor:pointer;width:9.5em;padding:0}
    .month-pill-field input::-webkit-calendar-picker-indicator{display:none}
</style>
<script>
    (function () {
        var pill = document.currentScript.previousElementSibling.previousElementSibling;
        var input = pill.querySelector('input[type=month]');
        // คลิกตรงไหนของกล่องก็เปิดตัวเลือกเดือน — ช่อง type=month ถูกแปลงเป็นปฏิทินโหมดเดือนกลาง (initMonthInputs ใน inc_js)
        pill.querySelector('.month-pill-field').addEventListener('click', function (e) {
            var show = input._monthDisplay;
            if (show && e.target !== show) { e.preventDefault(); show.focus(); if (window.jQuery) jQuery(show).datepicker('show'); }
        });
        pill.querySelectorAll('.month-pill-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var p = (input.value || '').split('-'), y = +p[0], m = +p[1];
                if (!y || !m) return;
                var d = new Date(y, m - 1 + (+btn.dataset.step), 1);
                input.value = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0');
                input.dispatchEvent(new Event('change', {bubbles: true}));
            });
        });
    })();
</script>
