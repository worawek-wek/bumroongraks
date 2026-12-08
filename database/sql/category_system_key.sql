-- หมวดหมู่ของระบบ (แบบ Horga) — รายการรายรับ-รายจ่ายที่ระบบสร้างจากใบเสร็จ ได้หมวดอัตโนมัติตามประเภทใบเสร็จ
--   โค้ดใช้คู่กับ: App\Models\Category (systemId / isSystem) + App\Models\IncomeExpenses::booted
--   รันครั้งเดียว (รันซ้ำได้ ไม่สร้างหมวดซ้ำ) — ส่วนที่ 1 ALTER รันซ้ำจะ error "Duplicate column" ให้ข้ามไปส่วนที่ 2

-- 1) คอลัมน์คีย์หมวดระบบ (ผู้ใช้เปลี่ยนชื่อหมวดได้ ระบบยังหาเจอจากคีย์)
ALTER TABLE `categorys`
  ADD COLUMN `system_key` VARCHAR(30) NULL DEFAULT NULL AFTER `type`,
  ADD UNIQUE KEY `categorys_system_key_unique` (`system_key`);

-- 2) หมวดระบบเดิม id 1-3 + เพิ่มหมวดการจอง 2 หมวด
UPDATE `categorys` SET `system_key` = 'bill'     WHERE `id` = 1;  -- จ่ายบิล
UPDATE `categorys` SET `system_key` = 'deposit'  WHERE `id` = 2;  -- เงินประกัน
UPDATE `categorys` SET `system_key` = 'move_out' WHERE `id` = 3;  -- ย้ายออก

INSERT INTO `categorys` (`name`, `type`, `system_key`, `created_at`, `updated_at`)
SELECT 'จองห้องรายเดือน', 1, 'reserve_month', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `categorys` WHERE `system_key` = 'reserve_month');

INSERT INTO `categorys` (`name`, `type`, `system_key`, `created_at`, `updated_at`)
SELECT 'จองห้องรายวัน', 1, 'reserve_day', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `categorys` WHERE `system_key` = 'reserve_day');

-- 3) เติมหมวดให้รายการเก่าที่ผูกใบเสร็จของระบบ (ประเภท 1-7) — กฎเดียวกับ IncomeExpenses::systemCategoryKeyFor
--    รายวัน = occupancys.booking_type 1 หรือเลขใบเสร็จขึ้นต้น RCD
--    (แยกเป็นคำสั่งสั้น ไม่ใช้ JOIN ... = CASE เพราะตัวตรวจ SQL ของ phpMyAdmin ขึ้นกากบาทแดง)

-- 3.1 ค่าห้อง / ค่าจอง รายวัน → จองห้องรายวัน
UPDATE `income_expenses` ie
JOIN `receipts` r ON r.`id` = ie.`ref_receipt_id`
LEFT JOIN `occupancys` o ON o.`id` = r.`ref_occupancy_id`
SET ie.`ref_category_id` = (SELECT `id` FROM `categorys` WHERE `system_key` = 'reserve_day')
WHERE r.`ref_type_id` IN (1, 3)
  AND (o.`booking_type` = 1 OR r.`receipt_number` LIKE 'RCD%');

-- 3.2 ค่าเช่ารายเดือน → จ่ายบิล
UPDATE `income_expenses` ie
JOIN `receipts` r ON r.`id` = ie.`ref_receipt_id`
LEFT JOIN `occupancys` o ON o.`id` = r.`ref_occupancy_id`
SET ie.`ref_category_id` = (SELECT `id` FROM `categorys` WHERE `system_key` = 'bill')
WHERE r.`ref_type_id` = 1
  AND NOT (IFNULL(o.`booking_type`, 0) = 1 OR r.`receipt_number` LIKE 'RCD%');

-- 3.3 ค่าประกัน → เงินประกัน
UPDATE `income_expenses` ie
JOIN `receipts` r ON r.`id` = ie.`ref_receipt_id`
SET ie.`ref_category_id` = (SELECT `id` FROM `categorys` WHERE `system_key` = 'deposit')
WHERE r.`ref_type_id` = 2;

-- 3.4 ค่าจองรายเดือน (รวมใบคืนค่าจอง) → จองห้องรายเดือน
UPDATE `income_expenses` ie
JOIN `receipts` r ON r.`id` = ie.`ref_receipt_id`
LEFT JOIN `occupancys` o ON o.`id` = r.`ref_occupancy_id`
SET ie.`ref_category_id` = (SELECT `id` FROM `categorys` WHERE `system_key` = 'reserve_month')
WHERE r.`ref_type_id` = 3
  AND NOT (IFNULL(o.`booking_type`, 0) = 1 OR r.`receipt_number` LIKE 'RCD%');

-- 3.5 ย้ายออก / หนี้สูญ / คืนประกัน → ย้ายออก
UPDATE `income_expenses` ie
JOIN `receipts` r ON r.`id` = ie.`ref_receipt_id`
SET ie.`ref_category_id` = (SELECT `id` FROM `categorys` WHERE `system_key` = 'move_out')
WHERE r.`ref_type_id` BETWEEN 4 AND 7;
