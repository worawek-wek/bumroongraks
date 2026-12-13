-- เบอร์โทรผู้เช่าไม่บังคับ + รองรับเบอร์ต่างประเทศ (เช่น จีน 13-14 หลัก / มี +86) → NULL ได้ และยาวได้ 30 ตัวอักษร
ALTER TABLE `renters`
  MODIFY COLUMN `phone` VARCHAR(30) NULL DEFAULT NULL;
ALTER TABLE `contracts`
  MODIFY COLUMN `phone` VARCHAR(30) NULL DEFAULT NULL;
