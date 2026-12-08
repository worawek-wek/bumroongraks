{{-- รูปประจำตัวบุคลากร (วงกลม) — ไม่มีรูป = ตัวอักษรแรกของชื่อ ; ชี้เมาส์ = tooltip ชื่อ (data-avatar-tip → init ใน partials/slip-lightbox)
     ใช้: @include('partials.user-avatar', ['avatarUser' => $user, 'size' => 40, 'zoom' => true])
     zoom = คลิกดูรูปใหญ่ใน lightbox กลาง (partials/slip-lightbox)
     ไม่มี model User (เช่น query join) → ส่ง User::avatarStub($name, $profileImage) --}}
@php
    $avSize = $size ?? 40;
    $avUrl = $avatarUser ? $avatarUser->profileImageUrl() : null;
    $avName = $avatarUser ? (string) $avatarUser->name : '';
@endphp
@if ($avUrl)
    @if (!empty($zoom))
        {{-- data-image-viewer: ตัวดูรูปกลางดักคลิกตั้งแต่ window capture → อยู่ในช่องที่คลิกแล้วเปิดโมดัลก็ไม่เปิดโมดัลตาม --}}
        <a href="{{ $avUrl }}" data-image-viewer="{{ $avName }}" class="d-inline-block flex-shrink-0">
    @endif
    <img src="{{ $avUrl }}" alt="{{ $avName }}" data-avatar-tip data-bs-title="{{ $avName }}" class="rounded-circle flex-shrink-0"
         style="width: {{ $avSize }}px; height: {{ $avSize }}px; object-fit: cover; border: 1px solid #e3e6ea; {{ !empty($zoom) ? 'cursor: zoom-in;' : '' }}">
    @if (!empty($zoom))
        </a>
    @endif
@else
    <span class="rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0 fw-semibold" data-avatar-tip data-bs-title="{{ $avName }}"
          style="width: {{ $avSize }}px; height: {{ $avSize }}px; background: rgba(84, 186, 185, .18); color: #2f7f7e; font-size: {{ round($avSize * 0.42) }}px;">
        {{ $avatarUser ? $avatarUser->initials() : '?' }}
    </span>
@endif
