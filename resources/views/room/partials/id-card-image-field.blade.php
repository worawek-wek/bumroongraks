{{-- ช่องรูปบัตรประชาชน/หลักฐานผู้จอง (รูปปัจจุบัน + เลือกไฟล์ใหม่ + preview)
     ใช้:  @include('room.partials.id-card-image-field', ['renter_image' => $r->id_card_image, 'uid' => 'renter'])
     $uid = prefix ของ id กันชนกันเมื่อมีหลายฟอร์มในหน้าเดียว --}}
@php
    $uid = $uid ?? 'idc';
    $img = $renter_image ?? null;
    $inputId   = $uid.'_id_card_image';
    $previewId = $uid.'_id_card_image_preview';
@endphp

<label for="{{ $inputId }}" class="form-label">รูปบัตรประชาชน/หลักฐานผู้จอง</label>

@if ($img)
    <div class="mb-1">
        <a href="javascript:void(0)" title="คลิกเพื่อดูรูปขนาดใหญ่"
           onclick="showIdCardImage('{{ asset('upload/renter/'.$img) }}')">
            <img src="{{ asset('upload/renter/'.$img) }}" alt="รูปปัจจุบัน"
                style="max-height:90px;border:1px solid #dbdbdb;border-radius:5px;cursor:zoom-in;">
        </a>
        <small class="text-muted d-block">รูปปัจจุบัน — เลือกไฟล์ใหม่เพื่อเปลี่ยน</small>
    </div>
@endif

<input type="file" name="id_card_image" class="form-control" id="{{ $inputId }}" accept="image/*"
    onchange="var p=document.getElementById('{{ $previewId }}'); if(this.files&&this.files[0]){var r=new FileReader();r.onload=function(e){p.src=e.target.result;p.style.display='block';};r.readAsDataURL(this.files[0]);}else{p.style.display='none';}">
<img id="{{ $previewId }}" src="#" alt=""
    style="display:none;max-height:120px;margin-top:8px;border:1px solid #dbdbdb;border-radius:5px;">

{{-- popup สำหรับดูรูปขนาดใหญ่ (@once ภายใน → include ซ้ำได้) --}}
@include('room.partials.id-card-image-modal')
