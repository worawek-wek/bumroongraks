-- ============================================================
-- เก็บค่าเช่าห้องในบิลแยกแถวตามหน้าตั้งค่าค่าเช่าห้อง (ให้ตรงกับที่แสดง)
--   NULL = รายการทั่วไป (บิลเก่าที่ค่าเช่ารวมเป็นแถวเดียวก็เป็น NULL)
--   0    = แถว "ค่าเช่าห้อง (Room rate)" (rooms.rent) ของบิลที่แยกแถวแล้ว
--   > 0  = รายการค่าเช่าของสาขา (room_rent_items.id) เช่น ค่าเช่าเฟอร์นิเจอร์ / ค่าเช่าแอร์
-- import:  mysql --default-character-set=utf8mb4 -uroot zwek_bumroongraks < payment_lists_rent_item.sql
-- ============================================================
SET NAMES utf8mb4;

ALTER TABLE `payment_lists`
  ADD COLUMN `ref_room_rent_item_id` INT(11) NULL DEFAULT NULL
  COMMENT 'NULL=รายการทั่วไป, 0=ค่าเช่าห้อง(rooms.rent), >0=room_rent_items.id';
