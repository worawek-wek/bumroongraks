-- ============================================================
-- ช่องทางการจอง (booking channels) — แยกตามสาขา (ref_branch_id)
-- import แบบ UTF-8:  mysql --default-character-set=utf8mb4 -uroot zwek_bumroongraks < booking_channels.sql
-- ============================================================
SET NAMES utf8mb4;

-- 1) โครงสร้างตาราง
CREATE TABLE IF NOT EXISTS `booking_channels` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(225) NOT NULL,
  `ref_branch_id` INT(11) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ref_branch_id` (`ref_branch_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2) ค่าเริ่มต้น — ใส่รายการมาตรฐานให้ทุกสาขาที่มีอยู่
--    (ข้ามถ้าสาขานั้นมีรายการชื่อเดียวกันอยู่แล้ว → รันซ้ำได้ไม่เกิดข้อมูลซ้ำ)
INSERT INTO `booking_channels` (`name`, `ref_branch_id`, `created_at`)
SELECT d.name, b.id, NOW()
FROM `branchs` b
CROSS JOIN (
  SELECT 'จองโดยตรงกับที่พัก' AS name
  UNION ALL SELECT 'Walk-in'
  UNION ALL SELECT 'Agents'
  UNION ALL SELECT 'Agoda.com'
  UNION ALL SELECT 'Expedia.com'
  UNION ALL SELECT 'Air B&B'
  UNION ALL SELECT 'Direct booking'
) d
WHERE NOT EXISTS (
  SELECT 1 FROM `booking_channels` bc
  WHERE bc.ref_branch_id = b.id AND bc.name = d.name
);
