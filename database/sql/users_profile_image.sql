-- รูปประจำตัวบุคลากร (ไฟล์อยู่ที่ public/upload/profile/<ชื่อไฟล์>) ; NULL = ยังไม่มีรูป → แสดงตัวอักษรย่อแทน
ALTER TABLE `users`
    ADD COLUMN `profile_image` VARCHAR(255) NULL DEFAULT NULL AFTER `remark`;
