{{-- ฟอร์มกำหนดค่าเช่ารายเดือน
     "ค่าเช่าห้อง" = rooms.rent (มีทุกสาขา)
     รายการที่เหลือมาจาก room_rent_items ซึ่งแยกตามสาขา (แต่ละสาขารายการไม่เหมือนกัน)
--}}
    <table class="table table-bordered">
        <thead>
            <tr class="table-warning">
                <th>รายการ</th>
                <th class="text-end" style="width:40%">จำนวนเงิน (บาท)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>ค่าเช่าห้อง (บาท/เดือน)</td>
                <td class="text-end"><input name="rent" type="number" class="form-control form-control-sm rent-input" min="0" step="1"
                        value="{{ @$room_rent->rent }}" oninput="updateTotal()"></td>
            </tr>
            @foreach ($rent_items as $item)
                <tr>
                    <td>{{ $item->name }} (บาท/เดือน)</td>
                    {{-- ราคาเก็บเป็น DECIMAL(10,2) — cast เป็น int ไม่ให้ช่องกรอกขึ้น .00 --}}
                    <td class="text-end"><input name="rent_item[{{ $item->id }}]" type="number" class="form-control form-control-sm rent-input" min="0" step="1"
                            value="{{ isset($rent_item_price[$item->id]) ? (int) $rent_item_price[$item->id] : null }}" oninput="updateTotal()"></td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <th>รวม</th>
                <th class="text-end">
                    <h4 class="text-main mb-0 fw-bold" id="total"></h4>
                </th>
            </tr>
        </tfoot>
    </table>
    {{-- รายการค่าเช่าในตารางนี้มาจาก room_rent_items ของสาขา — บอกผู้ใช้ว่าเพิ่ม/แก้/ลบได้ที่ไหน --}}
    <div class="alert alert-warning d-flex align-items-start mt-2 mb-0" role="alert">
        <i class="ti ti-info-circle me-2" style="font-size: 20px;"></i>
        <span>
            <b>หมายเหตุ</b> : รายการค่าเช่าด้านบน (นอกจาก "ค่าเช่าห้อง")
            สามารถเพิ่ม / แก้ชื่อ / ลบรายการได้ที่ปุ่ม <b>จัดการรายการค่าเช่า</b> มุมขวาบนของหน้า
        </span>
    </div>
    <script>
        function updateTotal() {
            let total = 0;
            document.querySelectorAll('#view_month .rent-input').forEach(function (input) {
                total += parseFloat(input.value) || 0;
            });

            // ใช้ toLocaleString() เพื่อแสดงผลในรูปแบบที่มีการใส่เครื่องหมาย , (comma) — จำนวนเต็ม ไม่มีทศนิยม
            const formattedTotal = Math.round(total).toLocaleString(undefined, { maximumFractionDigits: 0 });

            // อัปเดตผลลัพธ์ในหน้า HTML
            document.querySelector('#total').textContent = formattedTotal;
        }

        // เรียกใช้ฟังก์ชันครั้งแรกเพื่อให้แสดงผลยอดรวมทันที
        updateTotal();
    </script>
