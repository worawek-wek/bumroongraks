-- รูปภาพยานพาหนะ (เมนูยานพาหนะ) — ชื่อไฟล์ใน public/upload/vehicle เก็บเป็น JSON array
--   ฟอร์มผู้เช่าลบแล้วสร้างแถว vehicles ใหม่ทุกครั้งที่บันทึก → โค้ดย้ายรูปตามทะเบียนรถให้ (Vehicle::keepImages)
ALTER TABLE `vehicles`
  ADD COLUMN `images` TEXT NULL DEFAULT NULL COMMENT 'JSON array ชื่อไฟล์รูปรถ (upload/vehicle)' AFTER `remark`;
