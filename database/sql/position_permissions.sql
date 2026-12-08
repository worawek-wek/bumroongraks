-- ============================================================
-- สิทธิ์เริ่มต้นตามตำแหน่ง (แยกสาขา)
--   1 แถว = สาขา + ตำแหน่ง + permission  (status 1 = มีสิทธิ์, 0 = ไม่มี)
--   ไม่มีแถว = ถือว่ามีสิทธิ์ (ค่าเริ่มต้นเดียวกับ PermissionGroupHasUserBranch::ensureRows)
--   ใช้ตอนเปลี่ยนตำแหน่ง/เพิ่มบุคลากร → คัดลอกลง permission_group_has_user_branchs
-- import:  mysql --default-character-set=utf8mb4 -uroot <db> < position_permissions.sql
-- ============================================================
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `position_has_permissions` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `ref_branch_id` INT(11) NOT NULL,
  `ref_position_id` INT(11) NOT NULL,
  `ref_permission_group_id` INT(11) NOT NULL,
  `ref_permission_id` INT(11) NOT NULL,
  `status` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `branch_position_permission` (`ref_branch_id`, `ref_position_id`, `ref_permission_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
