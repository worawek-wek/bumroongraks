-- แก้บิลที่ ref_room_for_rent_id ชี้ไปการจองของคนถัดไป (ทำสัญญาตอนห้องมีคนจองต่อไว้แล้ว)
-- ให้ชี้ room_for_rents ของ occupancy เดียวกับบิล
UPDATE rent_bills rb
JOIN room_for_rents wrong_r ON wrong_r.id = rb.ref_room_for_rent_id
JOIN (
    SELECT ref_occupancy_id, MAX(id) AS rfr_id
    FROM room_for_rents
    GROUP BY ref_occupancy_id
) correct_r ON correct_r.ref_occupancy_id = rb.ref_occupancy_id
SET rb.ref_room_for_rent_id = correct_r.rfr_id
WHERE wrong_r.ref_occupancy_id <> rb.ref_occupancy_id;
