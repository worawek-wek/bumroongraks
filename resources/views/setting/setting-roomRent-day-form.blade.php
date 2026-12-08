
    <table class="table table-bordered">
        <thead>
            <tr class="table-warning">
                <th>รายการ</th>
                <th class="text-end">จำนวนเงิน (บาท)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>ค่าเช่าห้อง (บาท/วัน)</td>
                <td class="text-end"><input name="rent_room_day" type="number" class="form-control form-control-sm" min="0"
                        value="{{ @$room_rent->rent_room_day }}" oninput="updateTotalDay()"></td>
            </tr>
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
    <script>
        document.querySelectorAll('input[type="number"]').forEach(input => {
            input.addEventListener('input', updateTotalDay);
        });
    
        function updateTotalDay() {
            const rent = parseFloat(document.querySelector('input[name="rent_room_day"]').value) || 0;
            const total = rent;
    
            // ใช้ toLocaleString() เพื่อแสดงผลในรูปแบบที่มีการใส่เครื่องหมาย , (comma)
            const formattedTotal = total.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    
            // อัปเดตผลลัพธ์ในหน้า HTML
            document.querySelector('#total').textContent = formattedTotal;
        }
    
        // เรียกใช้ฟังก์ชันครั้งแรกเพื่อให้แสดงผลยอดรวมทันที
        updateTotalDay();
    </script>
    