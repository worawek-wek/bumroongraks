-- รายการที่คิด VAT แยกตามสาขา (App\Models\VatItem)
-- ตั้งค่าที่หน้า: ตั้งค่า > ตั้งค่าบิล > "รายการที่คิดภาษีมูลค่าเพิ่ม" (แสดงเมื่อประเภทธุรกิจ = จด VAT แล้ว)
-- item_key: rent / rent_item:{room_rent_items.id} / service:{services.id} / parking / water / electricity / fine / other / discount
-- ไม่มีแถว = ค่าเริ่มต้น (รายเดือน: ค่าเช่า + รายการค่าเช่า + ส่วนลด ไม่คิด VAT ที่เหลือคิด / รายวัน: คิดทุกรายการ)

CREATE TABLE IF NOT EXISTS `vat_items` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `ref_branch_id` int NOT NULL,
  `item_key` varchar(50) NOT NULL,
  `vat_monthly` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1 = คิด VAT (การเข้าพักรายเดือน)',
  `vat_daily` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1 = คิด VAT (การเข้าพักรายวัน)',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `vat_items_branch_key` (`ref_branch_id`, `item_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===== ค่าตั้งต้นตามเอกสาร "โครงสร้างรายได้" =====
-- ค่าเช่า (Rental / Parking) = ไม่มี VAT, ค่าน้ำ ค่าไฟ = มี VAT, ค่าบริการ (Other Revenue) = มี VAT
-- ส่วนลด = ไม่คิด VAT (หักจากค่าเช่า)

-- 1) RAVEEVAN SUITES (สาขา 30 RaveevanSuites) — ค่าบริการ: ค่าน้ำดื่ม(40) ค่าล้างถัง(41) ค่าซักรีด(42)
INSERT INTO `vat_items` (`ref_branch_id`, `item_key`, `vat_monthly`, `vat_daily`, `created_at`, `updated_at`) VALUES
(30, 'rent', 0, 0, NOW(), NOW()),
(30, 'parking', 0, 0, NOW(), NOW()),
(30, 'water', 1, 1, NOW(), NOW()),
(30, 'electricity', 1, 1, NOW(), NOW()),
(30, 'service:40', 1, 1, NOW(), NOW()),
(30, 'service:41', 1, 1, NOW(), NOW()),
(30, 'service:42', 1, 1, NOW(), NOW()),
(30, 'fine', 1, 1, NOW(), NOW()),
(30, 'other', 1, 1, NOW(), NOW()),
(30, 'discount', 0, 0, NOW(), NOW())
ON DUPLICATE KEY UPDATE `vat_monthly` = VALUES(`vat_monthly`), `vat_daily` = VALUES(`vat_daily`), `updated_at` = NOW();

-- 2) RAVEEVAN SPACE (สาขา 29) — ค่าบริการ "ค่าเช่า"(32) = ค่าเช่า ไม่มี VAT / Drinking Water, Internet = รายการอื่น ๆ มี VAT
INSERT INTO `vat_items` (`ref_branch_id`, `item_key`, `vat_monthly`, `vat_daily`, `created_at`, `updated_at`) VALUES
(29, 'rent', 0, 0, NOW(), NOW()),
(29, 'parking', 0, 0, NOW(), NOW()),
(29, 'water', 1, 1, NOW(), NOW()),
(29, 'electricity', 1, 1, NOW(), NOW()),
(29, 'service:32', 0, 0, NOW(), NOW()),
(29, 'fine', 1, 1, NOW(), NOW()),
(29, 'other', 1, 1, NOW(), NOW()),
(29, 'discount', 0, 0, NOW(), NOW())
ON DUPLICATE KEY UPDATE `vat_monthly` = VALUES(`vat_monthly`), `vat_daily` = VALUES(`vat_daily`), `updated_at` = NOW();

-- 3) RAVEEVAN RESIDENCE (สาขา 27 Raveevan Resident) — ค่าเช่าเครื่องใช้ไฟฟ้า(30) ค่าบริการส่วนกลาง(31) มี VAT
INSERT INTO `vat_items` (`ref_branch_id`, `item_key`, `vat_monthly`, `vat_daily`, `created_at`, `updated_at`) VALUES
(27, 'rent', 0, 0, NOW(), NOW()),
(27, 'parking', 0, 0, NOW(), NOW()),
(27, 'water', 1, 1, NOW(), NOW()),
(27, 'electricity', 1, 1, NOW(), NOW()),
(27, 'service:30', 1, 1, NOW(), NOW()),
(27, 'service:31', 1, 1, NOW(), NOW()),
(27, 'fine', 1, 1, NOW(), NOW()),
(27, 'other', 1, 1, NOW(), NOW()),
(27, 'discount', 0, 0, NOW(), NOW())
ON DUPLICATE KEY UPDATE `vat_monthly` = VALUES(`vat_monthly`), `vat_daily` = VALUES(`vat_daily`), `updated_at` = NOW();

-- 4) NICHACD — ยังไม่มีสาขาในระบบ: ทุกรายการไม่มี VAT → ตั้ง "ประเภทธุรกิจ" ของสาขาเป็นแบบไม่จด VAT ก็พอ ไม่ต้องตั้งรายการ
