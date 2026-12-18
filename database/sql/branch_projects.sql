-- โครงการ = กลุ่มสาขาที่เป็นโครงการเดียวกัน (เช่น Raveevan Resident / Space / Suites)
-- ใช้ตอน export Excel: เลือก "เฉพาะสาขานี้" หรือ "ทั้งโครงการ" — flow บิล/ใบเสร็จยังแยกตามสาขาเหมือนเดิม
-- ตั้งค่าที่หน้า ตั้งค่าหอพัก > ข้อมูลหอพัก

CREATE TABLE IF NOT EXISTS `branch_projects` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci;

ALTER TABLE `branchs`
  ADD COLUMN `ref_project_id` int(11) NULL DEFAULT NULL AFTER `ref_apartment_id`,
  ADD KEY `branchs_project` (`ref_project_id`);

-- เก็บโครงการว่างไว้ (ไม่ลบอัตโนมัติ) — สาขาที่สร้างโครงการ: ผู้ใช้ที่มีสิทธิ์สาขานั้นยังเห็นโครงการว่างในรายการ ; ลบด้วยปุ่ม "ลบโครงการ"
ALTER TABLE `branch_projects`
  ADD COLUMN `ref_branch_id` int(11) NULL DEFAULT NULL AFTER `name`;

-- โครงการที่มีอยู่ก่อน: ใช้สาขาสมาชิกแรกเป็นสาขาที่สร้าง
UPDATE `branch_projects` p SET p.`ref_branch_id` = (SELECT MIN(b.`id`) FROM `branchs` b WHERE b.`ref_project_id` = p.`id`) WHERE p.`ref_branch_id` IS NULL;
