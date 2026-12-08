{{-- badge สถานะบิล — แสดงในกล่องหัวบิล (เดิมอยู่กลาง modal-header) ; ส่ง $invoice --}}
@if ($invoice->status)
    <span class="badge bg-label-{{ $invoice->status->color }} text-nowrap" style="font-size: unset;">
        <span class="ti-md ti {{ $invoice->status->icon }} me-2"></span>{{ $invoice->status->name }}
    </span>
@endif
