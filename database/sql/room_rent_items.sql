-- ============================================================
-- รายการค่าเช่าห้อง (room rent items) — แยกตามสาขา (ref_branch_id)
--   แต่ละสาขากำหนดรายการเองได้ เช่น "ค่าเช่าเฟอร์นิเจอร์", "ค่าเช่าแอร์"
--   ราคาของแต่ละห้องเก็บที่ room_has_rent_items
--   "ค่าเช่าห้อง" ตัวหลักยังอยู่ที่ rooms.rent เหมือนเดิม
-- import แบบ UTF-8:  mysql --default-character-set=utf8mb4 -uroot zwek_bumroongraks < room_rent_items.sql
-- ============================================================
SET NAMES utf8mb4;

-- 1) รายการค่าเช่าของแต่ละสาขา
CREATE TABLE IF NOT EXISTS `room_rent_items` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(225) NOT NULL,
  `ref_branch_id` INT(11) NOT NULL,
  `sort` INT(11) NOT NULL DEFAULT 0,
  `status` TINYINT(4) NOT NULL DEFAULT 1 COMMENT '1=ใช้งาน, 0=ปิดใช้งาน (ไม่ลบจริง เพื่อไม่ให้ราคาที่ผูกไว้หาย)',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ref_branch_id` (`ref_branch_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2) ราคาของแต่ละรายการ ต่อห้อง
CREATE TABLE IF NOT EXISTS `room_has_rent_items` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `ref_room_id` INT(11) NOT NULL,
  `ref_room_rent_item_id` INT(11) NOT NULL,
  `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `room_item` (`ref_room_id`, `ref_room_rent_item_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3) ย้ายรายการเดิม (rooms.furniture_rental / rooms.air_rental) มาเป็นรายการของทุกสาขา
INSERT INTO `room_rent_items` (`name`, `ref_branch_id`, `sort`, `status`, `created_at`)
SELECT d.name, b.id, d.sort, 1, NOW()
FROM `branchs` b
CROSS JOIN (
  SELECT 'ค่าเช่าเฟอร์นิเจอร์' AS name, 1 AS sort
  UNION ALL SELECT 'ค่าเช่าแอร์', 2
) d
WHERE NOT EXISTS (
  SELECT 1 FROM `room_rent_items` ri
  WHERE ri.ref_branch_id = b.id AND ri.name = d.name
);

-- 4) คัดลอกราคาเดิมของแต่ละห้องเข้ามา (เฉพาะห้องที่ยังไม่มีราคาของรายการนั้น)
INSERT INTO `room_has_rent_items` (`ref_room_id`, `ref_room_rent_item_id`, `price`, `created_at`)
SELECT r.id, ri.id, r.furniture_rental, NOW()
FROM `rooms` r
JOIN `floors` f  ON f.id = r.ref_floor_id
JOIN `buildings` bu ON bu.id = f.ref_building_id
JOIN `room_rent_items` ri ON ri.ref_branch_id = bu.ref_branch_id AND ri.name = 'ค่าเช่าเฟอร์นิเจอร์'
WHERE NOT EXISTS (
  SELECT 1 FROM `room_has_rent_items` x
  WHERE x.ref_room_id = r.id AND x.ref_room_rent_item_id = ri.id
);

INSERT INTO `room_has_rent_items` (`ref_room_id`, `ref_room_rent_item_id`, `price`, `created_at`)
SELECT r.id, ri.id, r.air_rental, NOW()
FROM `rooms` r
JOIN `floors` f  ON f.id = r.ref_floor_id
JOIN `buildings` bu ON bu.id = f.ref_building_id
JOIN `room_rent_items` ri ON ri.ref_branch_id = bu.ref_branch_id AND ri.name = 'ค่าเช่าแอร์'
WHERE NOT EXISTS (
  SELECT 1 FROM `room_has_rent_items` x
  WHERE x.ref_room_id = r.id AND x.ref_room_rent_item_id = ri.id
);
