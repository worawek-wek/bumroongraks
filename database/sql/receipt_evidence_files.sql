-- สลิปการชำระเงินหลายรูปต่อใบเสร็จ (รายรับ-รายจ่าย > ช่องทางการชำระเงิน)
--   evidence_of_money_transfer = รูปแรก (คงไว้ให้ทุกหน้าที่อ่านคอลัมน์เดิมทำงานเหมือนเดิม)
--   evidence_files = ชื่อไฟล์ทุกรูป (JSON array) — NULL = มีรูปเดียว/ไม่มี ใช้ evidence_of_money_transfer
ALTER TABLE `receipts`
  ADD COLUMN `evidence_files` TEXT NULL DEFAULT NULL COMMENT 'JSON array ชื่อไฟล์สลิปทุกรูป (upload/receipt)' AFTER `evidence_of_money_transfer`;
