{{--
    ช่องวันเกิดแบบ 3 dropdown (วัน / เดือน / ปี ค.ศ.)
    ส่งค่าออกทาง hidden input name="birthdate" รูปแบบ dd/mm/yyyy (รูปแบบเดิมที่ controller รับอยู่)

    พารามิเตอร์:
      $birthdate — ค่าจาก DB (Y-m-d) หรือว่าง
      $uid       — คำต่อท้าย id กันชนกันเมื่อมีหลายฟอร์มในหน้าเดียว
--}}
@php
    $uid = $uid ?? 'renter';
    $bd_ts = !empty($birthdate) ? strtotime($birthdate) : null;
    $bd_day = $bd_ts ? (int) date('d', $bd_ts) : '';
    $bd_month = $bd_ts ? (int) date('m', $bd_ts) : '';
    $bd_year = $bd_ts ? (int) date('Y', $bd_ts) : '';
    $thai_months = [
        1 => 'มกราคม', 2 => 'กุมภาพันธ์', 3 => 'มีนาคม', 4 => 'เมษายน',
        5 => 'พฤษภาคม', 6 => 'มิถุนายน', 7 => 'กรกฎาคม', 8 => 'สิงหาคม',
        9 => 'กันยายน', 10 => 'ตุลาคม', 11 => 'พฤศจิกายน', 12 => 'ธันวาคม',
    ];
    $year_now = (int) date('Y');
@endphp

<div class="row g-2">
    <div class="col-sm-2">
        <label for="birth_day_{{ $uid }}" class="form-label">วันเกิด</label>
        <select class="form-select birthdate-part-{{ $uid }}" id="birth_day_{{ $uid }}">
            <option value="">-</option>
            @for ($d = 1; $d <= 31; $d++)
                <option value="{{ $d }}" @if ($bd_day === $d) selected @endif>{{ $d }}</option>
            @endfor
        </select>
    </div>
    <div class="col-sm-4">
        <label for="birth_month_{{ $uid }}" class="form-label">เดือนเกิด</label>
        <select class="form-select birthdate-part-{{ $uid }}" id="birth_month_{{ $uid }}">
            <option value="">-</option>
            @foreach ($thai_months as $m => $m_name)
                <option value="{{ $m }}" @if ($bd_month === $m) selected @endif>{{ $m_name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-sm-4">
        <label for="birth_year_{{ $uid }}" class="form-label">ปีเกิด (ค.ศ.)</label>
        <select class="form-select birthdate-part-{{ $uid }}" id="birth_year_{{ $uid }}">
            <option value="">-</option>
            @for ($y = $year_now; $y >= $year_now - 100; $y--)
                <option value="{{ $y }}" @if ($bd_year === $y) selected @endif>{{ $y }}</option>
            @endfor
        </select>
    </div>
</div>
<input type="hidden" name="birthdate" id="birthdate_{{ $uid }}" value="{{ $bd_ts ? date('d/m/Y', $bd_ts) : '' }}">

<script>
    (function () {
        var uid = '{{ $uid }}';
        var daySel = document.getElementById('birth_day_' + uid);
        var monthSel = document.getElementById('birth_month_' + uid);
        var yearSel = document.getElementById('birth_year_' + uid);
        var hidden = document.getElementById('birthdate_' + uid);
        if (!daySel || !monthSel || !yearSel || !hidden) return;

        function pad(n) { return String(n).padStart(2, '0'); }

        function syncBirthdate() {
            var d = daySel.value, m = monthSel.value, y = yearSel.value;
            // ครบทั้ง 3 ช่องเท่านั้นจึงส่งค่า — ไม่ครบให้ว่าง (controller ถือว่าไม่ได้กรอก)
            hidden.value = (d && m && y) ? (pad(d) + '/' + pad(m) + '/' + y) : '';
        }

        [daySel, monthSel, yearSel].forEach(function (el) {
            el.addEventListener('change', syncBirthdate);
        });
        syncBirthdate();
    })();
</script>
