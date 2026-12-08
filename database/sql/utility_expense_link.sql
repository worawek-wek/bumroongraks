-- ผูกรายการชำระค่าน้ำ/ค่าไฟ (หน้าวิเคราะห์ /analysis/water, /analysis/elect) กับรายจ่ายที่สร้างใน income_expenses
-- บันทึกค่าน้ำ/ค่าไฟ → สร้างรายจ่ายอัตโนมัติ, ยกเลิกรายการ → ยกเลิกใบเสร็จของรายจ่ายนั้น
ALTER TABLE `waters` ADD COLUMN `ref_income_expense_id` INT(11) NULL DEFAULT NULL AFTER `slip`;
ALTER TABLE `electricitys` ADD COLUMN `ref_income_expense_id` INT(11) NULL DEFAULT NULL AFTER `slip`;
