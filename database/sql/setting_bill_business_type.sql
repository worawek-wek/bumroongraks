-- ประเภทธุรกิจ (ตั้งค่าบิล /setting/manage-bill) แบบ Horga — 3 ตัวเลือก + สำนักงาน/สาขาเลขที่
--   0 = บุคคลธรรมดา
--   1 = บริษัท/หจก - จดภาษีมูลค่าเพิ่มแล้ว   (เดิม "นิติบุคคล" — ค่าเดิมคงไว้)
--   2 = บริษัท/หจก - ยังไม่เข้าระบบภาษีมูลค่าเพิ่ม

ALTER TABLE `setting_bill`
  MODIFY `type` smallint(6) DEFAULT 0 COMMENT 'ประเภทธุรกิจ 0=บุคคลธรรมดา, 1=บริษัท/หจก จด VAT แล้ว, 2=บริษัท/หจก ยังไม่เข้าระบบ VAT',
  ADD COLUMN `branch_no` varchar(50) DEFAULT NULL COMMENT 'สำนักงาน/สาขาเลขที่ (เฉพาะบริษัท/หจก)' AFTER `tax_no`;

-- ตรวจสอบ
SELECT id, ref_branch_id, type, company_name, tax_no, branch_no FROM setting_bill;
