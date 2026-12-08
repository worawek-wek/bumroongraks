-- เพิ่มตำแหน่ง "จัดซื้อ" (ใช้ร่วมทุกสาขา) — รันซ้ำได้ ไม่เพิ่มซ้ำ
SET NAMES utf8mb4;

INSERT INTO positions (position_name, sort_order, created_at, updated_at)
SELECT 'จัดซื้อ', 7, NOW(), NOW()
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM positions WHERE position_name = 'จัดซื้อ');
