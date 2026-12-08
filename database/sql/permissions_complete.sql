-- ============================================================
-- สิทธิ์การเข้าถึงให้ครบทุกเมนู — App\Support\Perm + middleware perm (CheckPermission)
--   75 บุคลากร (+จัดการสิทธิ์) / 76 อุปกรณ์ / 77 ห้องดัมมี่ / 78 การชำระเงินล่วงหน้า  (กลุ่ม 1 การเข้าถึง)
--   79 รายการทรัพย์สิน (กลุ่ม 16 ตั้งค่าหอพัก)
--   ไม่มีแถวใน permission_group_has_user_branchs = มีสิทธิ์ → ผู้ใช้เดิมใช้งานได้เหมือนเดิมจนกว่าจะปิด
-- import:  mysql --default-character-set=utf8mb4 -uroot <DB_DATABASE> < database/sql/permissions_complete.sql
-- ============================================================
SET NAMES utf8mb4;

INSERT INTO `permissions` (`id`, `name`, `description`, `ref_permission_id`, `ref_permission_group_id`, `created_at`, `updated_at`) VALUES
(75, 'บุคลากร',              'การเข้าถึง',   0, 1,  NOW(), NOW()),
(76, 'อุปกรณ์',              'การเข้าถึง',   0, 1,  NOW(), NOW()),
(77, 'ห้องดัมมี่',            'การเข้าถึง',   0, 1,  NOW(), NOW()),
(78, 'การชำระเงินล่วงหน้า',   'การเข้าถึง',   0, 1,  NOW(), NOW()),
(79, 'รายการทรัพย์สิน',       'ตั้งค่าหอพัก', 0, 16, NOW(), NOW())
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `description` = VALUES(`description`), `ref_permission_group_id` = VALUES(`ref_permission_group_id`);

-- ชื่อกลุ่ม/คำอธิบายเดิมที่ไม่ตรง (กลุ่ม 13 ใช้ทั้งหมวด "การแจ้ง", กลุ่ม 14 สะกดผิด)
UPDATE `permission_groups` SET `name` = 'รายรับ-รายจ่าย' WHERE `id` = 14;
UPDATE `permissions` SET `name` = 'ดูข้อมูลการแจ้ง (เมนูการแจ้ง)', `description` = 'การแจ้ง' WHERE `id` = 51;
UPDATE `permissions` SET `name` = 'ปิดงานการแจ้ง (เสร็จสิ้น/ยกเลิก)', `description` = 'การแจ้ง' WHERE `id` = 52;
UPDATE `permissions` SET `description` = 'การแจ้ง' WHERE `id` = 69;
UPDATE `permissions` SET `description` = 'จดมิเตอร์' WHERE `id` IN (49, 50);

-- เมนู "การแจ้ง" (51) ย้ายไปอยู่กลุ่ม 1 "การเข้าถึง" คู่กับเมนูอื่น — ต้องแก้ทั้ง 3 ตาราง (หน้าจัดการสิทธิ์จัดกลุ่มจาก ref_permission_group_id ที่ copy ไว้)
UPDATE `permissions` SET `name` = 'การแจ้ง', `description` = 'การเข้าถึง', `ref_permission_group_id` = 1 WHERE `id` = 51;
UPDATE `permission_group_has_user_branchs` SET `ref_permission_group_id` = 1 WHERE `ref_permission_id` = 51;
UPDATE `position_has_permissions` SET `ref_permission_group_id` = 1 WHERE `ref_permission_id` = 51;
