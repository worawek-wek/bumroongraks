-- เทียบกับ dump server (zwek_bumroongraks 2026-11-26): permissions id 1-79 และ permission_groups ครบแล้ว
-- ต่างจาก dev แค่ id 51 = ยังเป็น "ดูข้อมูลการแจ้ง (เมนูการแจ้ง)" อยู่กลุ่ม 13 → ย้ายเป็นเมนู "การแจ้ง" ในกลุ่ม 1 การเข้าถึง
-- permission_group_has_user_branchs.created_at มี ON UPDATE CURRENT_TIMESTAMP → ใส่ created_at = created_at กันวันที่สร้างเปลี่ยน
SET NAMES utf8mb4;

UPDATE `permissions` SET `name` = 'การแจ้ง', `description` = 'การเข้าถึง', `ref_permission_group_id` = 1 WHERE `id` = 51;
UPDATE `permission_group_has_user_branchs` SET `ref_permission_group_id` = 1, `created_at` = `created_at` WHERE `ref_permission_id` = 51;
UPDATE `position_has_permissions` SET `ref_permission_group_id` = 1 WHERE `ref_permission_id` = 51;
