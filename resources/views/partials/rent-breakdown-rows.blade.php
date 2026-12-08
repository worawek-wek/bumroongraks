{{-- แถว "รายการค่าเช่าของสาขา" (ค่าเช่าเฟอร์นิเจอร์ / ค่าเช่าแอร์ / ฯลฯ) ต่อจากแถว "ค่าเช่าห้อง (Room rate)" ของบิล
     แสดงเป็นแถวปกติ (ไม่ใช่รายการย่อย) — แถวค่าเช่าห้องของผู้เรียกต้องแสดงราคาเฉพาะค่าเช่าห้อง
     (Room::rentRowsOfBillItem()[0]['price']) ผลรวมที่เห็นในตารางจึงตรงกับยอดรวม

     ใช้กับ "บิลเก่า" ที่เก็บค่าเช่ารวมเป็นรายการเดียวเท่านั้น — บิลใหม่เก็บแยกแถวใน payment_lists แล้ว
     (PaymentList::createRentRows) partial นี้จึงไม่แสดงอะไรกับบิลใหม่
     แถวนี้ไม่มี input จึงไม่กระทบยอดรวม/ค่าที่ส่งฟอร์ม

     ใช้: @include('partials.rent-breakdown-rows', ['item' => $payment_list_item, 'room' => $room])
--}}
@foreach (array_slice(\App\Models\Room::rentRowsOfBillItem($room ?? null, $item ?? null), 1) as $rb_row)
    <tr class="rent-breakdown-row">
        <td>{{ $rb_row['name'] }}</td>
        <td class="text-end">{{ number_format($rb_row['price']) }}</td>
    </tr>
@endforeach
