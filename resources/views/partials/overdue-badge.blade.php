{{-- badge "ค้างชำระ" มาตรฐานเดียวทั้งระบบ (ไอคอน fa-coins = ไอคอนสถานะ 7 ใน status_rent_bills)
     ใช้: @include('partials.overdue-badge', ['class' => 'mx-2']) --}}
<span class="badge bg-danger py-2 {{ $class ?? '' }}" style="font-size: unset;"><i class="fa fa-coins me-1"></i>ค้างชำระ</span>
