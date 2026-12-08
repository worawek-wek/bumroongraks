-- ลำดับการแสดงตำแหน่ง: เจ้าของ ผู้จัดการ บัญชี ธุรการ พนักงาน ช่างซ่อม
-- ไม่เปลี่ยน id (ถูกอ้างอิงใน users/user_has_branchs/position_has_permissions และโค้ด) — เรียงด้วย sort_order (global scope ใน App\Models\Position)
-- รันซ้ำได้ (ยกเว้น ADD COLUMN จะ error ถ้ามีแล้ว — ข้ามได้)
SET NAMES utf8mb4;
ALTER TABLE positions ADD COLUMN sort_order int(11) NOT NULL DEFAULT 99 COMMENT 'ลำดับการแสดง (น้อย = บน)' AFTER position_name;
UPDATE positions SET sort_order = CASE position_name
    WHEN 'เจ้าของ'   THEN 1
    WHEN 'ผู้จัดการ' THEN 2
    WHEN 'บัญชี'     THEN 3
    WHEN 'ธุรการ'    THEN 4
    WHEN 'ธุระการ'   THEN 4
    WHEN 'พนักงาน'   THEN 5
    WHEN 'ช่างซ่อม'  THEN 6
    ELSE 99 END;
