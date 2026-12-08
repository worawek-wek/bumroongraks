{{-- จัดการ "รายการค่าเช่าห้อง" ของสาขาปัจจุบัน (โหลดผ่าน AJAX เข้า modal #rentItemsModal) --}}
<div class="mb-3">
    <div class="input-group">
        <input type="text" class="form-control" id="new_rent_item_name" placeholder="ชื่อรายการ เช่น ค่าเช่าเฟอร์นิเจอร์" />
        <button type="button" class="btn btn-main" onclick="storeRentItem()">
            <i class="ti ti-plus me-1"></i> เพิ่มรายการ
        </button>
    </div>
    <small class="text-muted">รายการนี้ใช้เฉพาะสาขาที่กำลังเปิดอยู่</small>
</div>

<table class="table table-bordered mb-0">
    <thead>
        <tr class="table-warning">
            <th>รายการค่าเช่า</th>
            <th class="text-center" style="width:120px;">จัดการ</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($rent_items as $item)
            <tr>
                <td>
                    <input type="text" class="form-control form-control-sm rent-item-name" data-id="{{ $item->id }}" value="{{ $item->name }}" />
                </td>
                <td class="text-center text-nowrap">
                    <button type="button" class="btn btn-sm btn-label-primary" onclick="updateRentItem({{ $item->id }})">บันทึก</button>
                    <button type="button" class="btn btn-sm btn-label-danger" onclick="deleteRentItem({{ $item->id }})">ลบ</button>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="2" class="text-center text-muted py-4">ยังไม่มีรายการค่าเช่าเพิ่มเติมของสาขานี้</td>
            </tr>
        @endforelse
    </tbody>
</table>
