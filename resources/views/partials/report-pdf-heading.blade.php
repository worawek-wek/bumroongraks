{{-- หัวรายงาน PDF (พิมพ์ผ่าน iframe) ใช้ร่วมทุกรายงาน:
     - แถวบน = ชื่อสาขา, แถวรอง = ชื่อรายงาน + เดือน เช่น "รายงานภาพรวม เดือน พฤศจิกายน/2026"
     - ชื่อไฟล์ตอน "บันทึกเป็น PDF" = หัวรายงาน ('/' แทนด้วย '-') ผ่าน partials.report-pdf-filename
     ส่ง: $reportTitle (จำเป็น), $month (Y-m) หรือ $period (ข้อความช่วงเวลาเอง เช่น ช่วงวันที่), $suffix (ต่อท้าย ถ้ามี) --}}
@php
    $__thMonths = [1 => 'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
    if (empty($period)) {
        $period = 'ทุกเดือน';
        if (!empty($month) && preg_match('/^(\d{4})-(\d{2})$/', $month, $__m) && isset($__thMonths[(int) $__m[2]])) {
            $period = 'เดือน '.$__thMonths[(int) $__m[2]].'/'.$__m[1];
        }
    }
    $__heading = trim($reportTitle.' '.$period.' '.($suffix ?? ''));
@endphp
@include('partials.report-pdf-filename', ['fileTitle' => $__heading])
<style>
    .report-pdf-heading { text-align: center; margin: 0 0 8px; }
    .report-pdf-heading h3 { margin: 2px 0; font-size: 18px; }
    .report-pdf-heading h4 { margin: 2px 0; font-size: 15px; }
</style>
<div class="report-pdf-heading">
    <h3>{{ optional(\App\Models\Branch::find(session('branch_id')))->name }}</h3>
    <h4>{{ $__heading }}</h4>
</div>
