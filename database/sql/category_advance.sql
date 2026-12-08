-- หมวดระบบ "ค่าห้องพัก" สำหรับใบเสร็จรับเงินล่วงหน้า (receipts.ref_type_id = 8)
--   รันหลัง category_system_key.sql (ต้องมีคอลัมน์ system_key แล้ว) — รันซ้ำได้ ไม่สร้างหมวดซ้ำ

-- 1) ถ้ามีหมวดชื่อ "ค่าห้องพัก" อยู่แล้ว → ให้เป็นหมวดระบบ
UPDATE `categorys` SET `system_key` = 'advance'
WHERE `name` = 'ค่าห้องพัก' AND `system_key` IS NULL
  AND NOT EXISTS (SELECT 1 FROM (SELECT `id` FROM `categorys` WHERE `system_key` = 'advance') x);

-- 2) ถ้ายังไม่มี → สร้างใหม่
INSERT INTO `categorys` (`name`, `type`, `system_key`, `created_at`, `updated_at`)
SELECT 'ค่าห้องพัก', 1, 'advance', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `categorys` WHERE `system_key` = 'advance');

-- 3) เติมหมวดให้รายการเก่าของใบเสร็จล่วงหน้า
UPDATE `income_expenses` ie
JOIN `receipts` r ON r.`id` = ie.`ref_receipt_id`
SET ie.`ref_category_id` = (SELECT `id` FROM `categorys` WHERE `system_key` = 'advance')
WHERE r.`ref_type_id` = 8;

-- ตรวจ: รายการใบเสร็จล่วงหน้าทั้งหมดควรขึ้นหมวด ค่าห้องพัก
SELECT ie.`id`, ie.`label`, r.`receipt_number`, c.`name` AS `category`
FROM `income_expenses` ie
JOIN `receipts` r ON r.`id` = ie.`ref_receipt_id`
LEFT JOIN `categorys` c ON c.`id` = ie.`ref_category_id`
WHERE r.`ref_type_id` = 8;
