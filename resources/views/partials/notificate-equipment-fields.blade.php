{{-- อุปกรณ์ + จำนวน ในฟอร์มเพิ่มการแจ้ง (room/index, notificate/index)
     แสดงเฉพาะหมวด "แจ้งซ่อมแซม" (type=1) — สลับด้วย script กลางใน partials/notificate-alerts (syncNotiEquipment)
     เลือกอุปกรณ์แล้วระบบตัดสต็อกทันทีตอนบันทึก (NotificateController::store) ; ไม่ใส่ required กันช่องซ่อนทำให้กดบันทึกเงียบ --}}
<div class="col-sm-5 noti-equipment-wrap">
    <label class="form-label">เลือกอุปกรณ์ <span class="text-muted">(ตัดสต็อกอัตโนมัติ)</span></label>
    <select name="ref_equipment_id" class="form-select">
        <option value="">ไม่ใช้อุปกรณ์</option>
        @foreach ($equipments as $eq)
            <option value="{{ $eq->id }}" data-stock="{{ (int) $eq->quantity }}" @disabled((int) $eq->quantity <= 0)>
                {{ $eq->name }} (คงเหลือ {{ (int) $eq->quantity }})
            </option>
        @endforeach
    </select>
</div>
<div class="col-sm-3 noti-equipment-wrap">
    <label class="form-label">จำนวน</label>
    <input name="qty" type="number" min="1" step="1" class="form-control">
</div>
