-- ผูกรายจ่าย/รายรับกับการจอง-เข้าพัก (occupancys.id)
-- ใช้กับ "ค่าเอ็นเตอร์เทน" ที่บันทึกจากฟอร์มจองรายวัน / เข้าพักรายวัน → แสดงในหน้า /room/check-in-detail/{occupancy_id}
-- (ใบเสร็จของรายจ่ายไม่ผูก receipts.ref_occupancy_id เพื่อไม่ให้ไปปนยอดรับเงินของการเข้าพัก)
ALTER TABLE income_expenses ADD COLUMN ref_occupancy_id INT NULL DEFAULT NULL AFTER ref_room_id;
ALTER TABLE income_expenses ADD INDEX idx_income_expenses_occupancy (ref_occupancy_id);
