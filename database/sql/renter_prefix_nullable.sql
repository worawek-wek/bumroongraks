-- คำนำหน้าผู้เช่าไม่บังคับ (ฟอร์มผู้เช่าค่าเริ่มต้น = "ไม่ระบุ") → renters.prefix ต้องเป็น NULL ได้
ALTER TABLE `renters`
  MODIFY COLUMN `prefix` ENUM('บริษัท','นาย','นางสาว','นาง') NULL DEFAULT NULL;
