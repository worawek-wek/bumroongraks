-- เปลี่ยนมิเตอร์ / มิเตอร์เต็ม: แยกของ "ไฟ" ออกจาก "น้ำ"
--   เดิม meters.meter_before_change / start_value_of_new_meter / ref_reason_id ใช้ร่วมกัน
--   และบิลเอาไปหักทั้งค่าน้ำและค่าไฟ + ฝั่งไฟบันทึกลงเลขมิเตอร์น้ำ (water_unit) ผิดช่อง
--   ตอนนี้: 3 คอลัมน์เดิม = ของมิเตอร์น้ำ ; คอลัมน์ ele_* ใหม่ = ของมิเตอร์ไฟ
--   (ข้อมูลเดิมไม่มีแถวไหนใช้ 3 คอลัมน์เดิม จึงไม่ต้องย้ายข้อมูล)

ALTER TABLE `meters`
  ADD COLUMN `ele_meter_before_change` decimal(10,2) NOT NULL DEFAULT 0.00 COMMENT 'มิเตอร์ไฟ: เลขสุดท้ายของมิเตอร์ตัวเก่า / ค่าสูงสุดตอนมิเตอร์เต็ม' AFTER `ref_reason_id`,
  ADD COLUMN `ele_start_value_of_new_meter` decimal(10,2) NOT NULL DEFAULT 0.00 COMMENT 'มิเตอร์ไฟ: เลขเริ่มต้นของมิเตอร์ตัวใหม่' AFTER `ele_meter_before_change`,
  ADD COLUMN `ele_ref_reason_id` int(11) NOT NULL DEFAULT 0 COMMENT 'มิเตอร์ไฟ: 1 = มิเตอร์เต็ม, 2 = เปลี่ยนมิเตอร์' AFTER `ele_start_value_of_new_meter`;
