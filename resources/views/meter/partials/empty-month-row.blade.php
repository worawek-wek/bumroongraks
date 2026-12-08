{{-- แถวแจ้งเมื่อไม่มีข้อมูลมิเตอร์ของเดือนที่เลือก
     แถวมิเตอร์ถูกสร้างทีละเดือนโดย meter:generate-current-month (เฉพาะเดือนปัจจุบัน)
     → เลือกเดือนถัดไปได้ แต่ยังไม่มีข้อมูล ให้แจ้งว่ายังไม่ถึงเดือน (ไม่สร้างข้อมูลล่วงหน้า) --}}
@if ($list_data->isEmpty())
    @php
        $emptyYm = sprintf('%04d-%02d', (int) $search_year, (int) $search_month);
        $emptyMonthText = ($monthNames[$search_month] ?? $search_month).' '.$search_year;
    @endphp
    <tr class="js-meter-empty-row">
        <td colspan="{{ $colspan ?? 6 }}" class="text-center py-5">
            @if ($emptyYm > date('Y-m'))
                <i class="ti ti-calendar-time d-block mb-2" style="font-size:40px;color:#a8aaae;"></i>
                <div class="fw-semibold" style="font-size:1.05rem;color:#5d596c;">ยังไม่ถึงเดือน{{ $emptyMonthText }}</div>
                <div class="text-muted">ยังไม่มีข้อมูลมิเตอร์ของเดือนนี้</div>
            @else
                <i class="ti ti-file-search d-block mb-2" style="font-size:40px;color:#a8aaae;"></i>
                <div class="text-muted">ไม่พบข้อมูลมิเตอร์ของเดือน{{ $emptyMonthText }}</div>
            @endif
        </td>
    </tr>
@endif
