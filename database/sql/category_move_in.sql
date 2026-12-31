-- เพิ่มหมวด "ย้ายเข้า" (หมวดระบบ) + "ค่าไฟฟ้าตู้แช่และเครื่องซักผ้า" (หมวดทั่วไป) — รันซ้ำได้ ไม่สร้างซ้ำ
--   โค้ดคู่กัน: Category::SYS_MOVE_IN + IncomeExpenses::isMoveInBill
--   ใบเสร็จบิลแรกเข้า (บิลค่าเช่าใบแรกของการเข้าพัก รายเดือน) → ย้ายเข้า / บิลเดือนถัดไป → จ่ายบิล เหมือนเดิม

INSERT INTO `categorys` (`name`, `type`, `system_key`, `created_at`, `updated_at`)
SELECT 'ย้ายเข้า', 1, 'move_in', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `categorys` WHERE `system_key` = 'move_in');

INSERT INTO `categorys` (`name`, `type`, `created_at`, `updated_at`)
SELECT 'ค่าไฟฟ้าตู้แช่และเครื่องซักผ้า', 1, NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `categorys` WHERE `name` = 'ค่าไฟฟ้าตู้แช่และเครื่องซักผ้า');

-- ย้ายรายการเก่า: ใบเสร็จค่าเช่ารายเดือนที่ชำระบิลแรกเข้า จาก "จ่ายบิล" → "ย้ายเข้า"
UPDATE `income_expenses` ie
JOIN `receipts` r ON r.`id` = ie.`ref_receipt_id`
JOIN `rent_bills` rb ON rb.`id` = r.`ref_rent_bill_id`
SET ie.`ref_category_id` = (SELECT `id` FROM `categorys` WHERE `system_key` = 'move_in')
WHERE r.`ref_type_id` = 1
  AND ie.`ref_category_id` = (SELECT `id` FROM `categorys` WHERE `system_key` = 'bill')
  AND rb.`id` = (SELECT MIN(rb2.`id`) FROM `rent_bills` rb2 WHERE rb2.`ref_occupancy_id` = rb.`ref_occupancy_id` AND rb2.`ref_type_id` = 1);
