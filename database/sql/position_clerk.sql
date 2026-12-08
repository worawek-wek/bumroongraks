-- ตำแหน่ง "ธุรการ" (ผู้แจ้ง + กดเสร็จสิ้น/ยกเลิกการแจ้ง) — โค้ดหา id จากชื่อ Position::clerkId()
-- รันซ้ำได้ (ไม่เพิ่มซ้ำ) ; mysql --default-character-set=utf8mb4 -uroot zwek_bumroongraks < database/sql/position_clerk.sql
SET NAMES utf8mb4;
INSERT INTO positions (position_name, created_at, updated_at)
SELECT 'ธุรการ', NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM positions WHERE position_name IN ('ธุรการ', 'ธุระการ'));
