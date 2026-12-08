-- ============================================================
-- สิทธิ์แยกตามหมวดการแจ้ง (กลุ่ม 13 "การแจ้ง") — App\Models\Notificate::TYPE_PERMISSIONS
--   71 แจ้งซ่อมแซม / 72 แจ้งทำความสะอาด / 73 แจ้งย้ายออก / 74 แจ้งฉุกเฉิน
--   ไม่มีแถวใน permission_group_has_user_branchs = มีสิทธิ์ (ผู้ใช้เดิมยังเห็นครบทุกหมวด)
-- import:  mysql --default-character-set=utf8mb4 -uroot <db> < notificate_type_permissions.sql
-- ============================================================
SET NAMES utf8mb4;

INSERT INTO `permissions` (`id`, `name`, `description`, `ref_permission_id`, `ref_permission_group_id`, `created_at`, `updated_at`) VALUES
(71, 'แจ้งซ่อมแซม',      'การแจ้ง', 0, 13, NOW(), NOW()),
(72, 'แจ้งทำความสะอาด', 'การแจ้ง', 0, 13, NOW(), NOW()),
(73, 'แจ้งย้ายออก',      'การแจ้ง', 0, 13, NOW(), NOW()),
(74, 'แจ้งฉุกเฉิน',      'การแจ้ง', 0, 13, NOW(), NOW())
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `ref_permission_group_id` = VALUES(`ref_permission_group_id`);
