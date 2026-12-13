{{-- ช่อง "รูปภาพ" ในตารางยานพาหนะ: รูปแรก (คลิกดูขนาดเต็ม) + จำนวนรูปที่เหลือ + ปุ่มจัดการรูป (openVehicleImages ใน vehicle/index) --}}
@php
    $vh_images = \App\Models\Vehicle::hasImagesColumn() ? $vehicle->image_list : [];
@endphp
<div class="d-inline-flex align-items-center gap-2">
    @if (count($vh_images))
        <a href="{{ url(\App\Models\Vehicle::IMAGE_DIR.$vh_images[0]) }}" data-image-viewer="รูปรถ {{ $vehicle->car_registration }}" title="ดูรูปขนาดเต็ม">
            <img src="{{ url(\App\Models\Vehicle::IMAGE_DIR.$vh_images[0]) }}" alt="รูปรถ" class="vh-thumb">
        </a>
        @if (count($vh_images) > 1)
            <span class="badge bg-label-primary">+{{ count($vh_images) - 1 }}</span>
        @endif
    @endif
    <button type="button" class="btn btn-sm btn-label-info vh-images-btn" data-vehicle-id="{{ $vehicle->id }}"
            onclick="openVehicleImages({{ $vehicle->id }})" title="{{ count($vh_images) ? 'ดู / เพิ่มรูปภาพ' : 'อัปโหลดรูปภาพ' }}">
        <i class="ti {{ count($vh_images) ? 'ti-photo' : 'ti-photo-plus' }}"></i>
        <span class="ms-1">{{ count($vh_images) ? count($vh_images).' รูป' : 'เพิ่มรูป' }}</span>
    </button>
</div>
