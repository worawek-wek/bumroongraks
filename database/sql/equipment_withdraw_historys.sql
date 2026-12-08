-- ประวัติการเบิก/คืนอุปกรณ์ (ทุกครั้งที่ตัดสต็อกหรือคืนสต็อกจากการแจ้งซ่อม)
-- qty บวก = เบิก (ตัดสต็อก), qty ลบ = คืนสต็อก
-- รันซ้ำได้: สร้างตารางถ้ายังไม่มี + ย้อนบันทึกจากการแจ้งเดิมเฉพาะตอนตารางยังว่าง
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS equipment_withdraw_historys (
    id INT(11) NOT NULL AUTO_INCREMENT,
    ref_equipment_id INT(11) NOT NULL,
    ref_notificate_id INT(11) NULL DEFAULT NULL,
    ref_room_id INT(11) NULL DEFAULT NULL,
    qty INT(11) NOT NULL COMMENT 'บวก = เบิก (ตัดสต็อก), ลบ = คืนสต็อก',
    remark VARCHAR(255) NULL DEFAULT NULL,
    ref_user_id INT(11) NULL DEFAULT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY idx_ewh_equipment (ref_equipment_id),
    KEY idx_ewh_notificate (ref_notificate_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ย้อนบันทึก: การแจ้งซ่อมเดิมที่ตัดสต็อกไว้ → แถว "เบิก"
INSERT INTO equipment_withdraw_historys (ref_equipment_id, ref_notificate_id, ref_room_id, qty, remark, ref_user_id, created_at, updated_at)
SELECT n.ref_equipment_id, n.id, n.ref_room_id, n.qty, 'เบิก (แจ้งซ่อม)', n.ref_user_id, n.created_at, n.created_at
FROM notificates n
WHERE n.ref_equipment_id > 0 AND n.qty > 0
  AND NOT EXISTS (SELECT 1 FROM equipment_withdraw_historys);

-- ย้อนบันทึก: การแจ้งที่ยกเลิกแล้ว (approve = 3) → แถว "คืนสต็อก"
INSERT INTO equipment_withdraw_historys (ref_equipment_id, ref_notificate_id, ref_room_id, qty, remark, ref_user_id, created_at, updated_at)
SELECT n.ref_equipment_id, n.id, n.ref_room_id, -n.qty, 'คืนสต็อก (ยกเลิกการแจ้ง)', n.closed_by,
       COALESCE(n.closed_at, n.updated_at, n.created_at), COALESCE(n.closed_at, n.updated_at, n.created_at)
FROM notificates n
WHERE n.ref_equipment_id > 0 AND n.qty > 0 AND n.approve = 3
  AND NOT EXISTS (SELECT 1 FROM equipment_withdraw_historys h WHERE h.ref_notificate_id = n.id AND h.qty < 0);
