-- Flow การแจ้ง: ธุระการแจ้ง -> ตัดสต็อก -> ช่างซ่อมอนุมัติ -> ธุระการกดเสร็จสิ้น/ยกเลิก
-- รันด้วย: mysql --default-character-set=utf8mb4 -uroot zwek_bumroongraks < database/sql/notificate_status_flow.sql
SET NAMES utf8mb4;

-- 1) ตำแหน่ง "ช่างซ่อม" (โค้ดหา id จากชื่อ — Position::technicianId())
INSERT INTO positions (position_name, created_at, updated_at)
SELECT 'ช่างซ่อม', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM positions WHERE position_name = 'ช่างซ่อม');

-- 1.1) ตำแหน่ง "ธุรการ" (ผู้แจ้ง + กดเสร็จสิ้น/ยกเลิก) — Position::clerkId() ; มีแยกใน position_clerk.sql ด้วย
INSERT INTO positions (position_name, created_at, updated_at)
SELECT 'ธุรการ', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM positions WHERE position_name IN ('ธุรการ', 'ธุระการ'));

-- 2) notificates.approve = สถานะ 0=รอช่างอนุมัติ 1=อนุมัติ 2=เสร็จสิ้น 3=ยกเลิก
--    ข้อมูลเดิม approve=1 (อนุมัติ = ปิดงานแล้วในระบบเก่า) -> 2 เสร็จสิ้น
--    created_at=created_at กัน ON UPDATE CURRENT_TIMESTAMP ทับวันที่แจ้ง
UPDATE notificates SET approve = 2, created_at = created_at WHERE approve = 1;
ALTER TABLE notificates
    MODIFY approve int(11) NOT NULL DEFAULT 0 COMMENT '0=รอช่างอนุมัติ,1=อนุมัติ,2=เสร็จสิ้น,3=ยกเลิก (App\\Models\\Notificate::STATUSES)',
    ADD COLUMN approved_by int(11) DEFAULT NULL COMMENT 'users.id ช่างที่อนุมัติ' AFTER approve,
    ADD COLUMN approved_at datetime DEFAULT NULL AFTER approved_by,
    ADD COLUMN closed_by int(11) DEFAULT NULL COMMENT 'users.id ผู้กดเสร็จสิ้น/ยกเลิก' AFTER approved_at,
    ADD COLUMN closed_at datetime DEFAULT NULL AFTER closed_by;
