-- ============================================================
-- ล้างข้อมูลการใช้งานทั้งหมด (ทุกสาขา) — เก็บข้อมูลตั้งค่าไว้
-- !! ลบแล้วกู้คืนไม่ได้ — export/backup ฐานข้อมูลก่อนรัน !!
--
-- เก็บไว้: สาขา ตึก ชั้น ห้อง ค่าเช่าห้อง ค่าบริการ ส่วนลด ทรัพย์สินห้อง ธนาคาร QR หัวบิล
--          แม่แบบสัญญา ช่องทางการจอง หมวดรายรับ-รายจ่าย ผู้ใช้ ตำแหน่ง สิทธิ์ พนักงาน
--          จังหวัด/อำเภอ/ตำบล สถานะต่าง ๆ ประเภทยานพาหนะ
-- หลังรัน: ต้องสร้างแถวมิเตอร์เดือนปัจจุบันใหม่ → php artisan meter:generate-current-month
-- ============================================================
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- การจอง / เข้าพัก / สัญญา / ผู้เช่า
TRUNCATE TABLE `occupancys`;
TRUNCATE TABLE `room_for_rents`;
TRUNCATE TABLE `contracts`;
TRUNCATE TABLE `renters`;               -- รวมบัญชีดำ
TRUNCATE TABLE `credit_renter`;
TRUNCATE TABLE `companys`;              -- ลูกค้าบริษัท
TRUNCATE TABLE `check_in_day_room_rents`;
TRUNCATE TABLE `check_in_day_discount_lists`;
TRUNCATE TABLE `room_move_histories`;
TRUNCATE TABLE `dummy_rooms`;
TRUNCATE TABLE `vehicles`;

-- บิล / ใบเสร็จ / การเงิน
TRUNCATE TABLE `rent_bills`;
TRUNCATE TABLE `payment_lists`;
TRUNCATE TABLE `receipts`;
TRUNCATE TABLE `additional_costs`;
TRUNCATE TABLE `advance_receipts`;
TRUNCATE TABLE `income_expenses`;
TRUNCATE TABLE `income_lists`;
TRUNCATE TABLE `waters`;                -- บิลค่าน้ำของหอ (หน้าวิเคราะห์)
TRUNCATE TABLE `electricitys`;          -- บิลค่าไฟของหอ (หน้าวิเคราะห์)

-- มิเตอร์ / การแจ้ง / ทรัพย์สินเสียหาย
TRUNCATE TABLE `meters`;
TRUNCATE TABLE `notificates`;
TRUNCATE TABLE `damaged_assets`;

-- อุปกรณ์ (สต็อก) + ประวัติรับเข้า (การเบิก = notificates ล้างด้านบนแล้ว)
TRUNCATE TABLE `equipments`;
TRUNCATE TABLE `equipment_stock_historys`;

SET FOREIGN_KEY_CHECKS = 1;

-- รีเซ็ตทุกห้องเป็นห้องว่าง ไม่ผูกการเข้าพัก
UPDATE `rooms` SET
    `status` = 0,
    `ref_occupancy_id` = 0,
    `move_out_water_meter` = 0,
    `move_out_electricity_meter` = 0;

-- ทรัพย์สินในห้อง: ล้างผลตรวจตอนย้ายออก (คงรายการทรัพย์สินของห้องไว้)
-- created_at มี ON UPDATE CURRENT_TIMESTAMP → ใส่ created_at = created_at กันวันที่สร้างเปลี่ยน
UPDATE `room_has_assets` SET
    `condition` = 1,
    `damaged` = 0,
    `image_move_out` = NULL,
    `created_at` = `created_at`;
