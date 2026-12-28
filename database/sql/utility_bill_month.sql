-- หน้าวิเคราะห์ค่าน้ำ/ค่าไฟ: เก็บ "เดือนที่เลือกตอนทำรายการ" แยกจากวันที่จ่าย
--   รายการชำระด้านล่าง / การ์ดสรุป / กราฟ จะนับตามเดือนนี้
--   รายจ่ายในรายรับ-รายจ่าย ช่องรายละเอียด = ค่าน้ำ/ค่าไฟ เดือนก่อนหน้าของเดือนนี้
ALTER TABLE `waters`
  ADD COLUMN `bill_month` date NULL DEFAULT NULL COMMENT 'เดือนที่เลือกตอนทำรายการ (วันที่ 1 ของเดือน)' AFTER `payment_date`;
ALTER TABLE `electricitys`
  ADD COLUMN `bill_month` date NULL DEFAULT NULL COMMENT 'เดือนที่เลือกตอนทำรายการ (วันที่ 1 ของเดือน)' AFTER `payment_date`;

-- รายการเดิม: ใช้เดือนของวันที่จ่าย (แสดงผลเหมือนเดิม)
UPDATE `waters` SET `bill_month` = DATE_FORMAT(`payment_date`, '%Y-%m-01') WHERE `bill_month` IS NULL;
UPDATE `electricitys` SET `bill_month` = DATE_FORMAT(`payment_date`, '%Y-%m-01') WHERE `bill_month` IS NULL;
