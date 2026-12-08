SET NAMES utf8mb4;
INSERT INTO categorys (name, type, created_at, updated_at)
SELECT 'ค่าบริการพิเศษ', 1, NOW(), NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM categorys WHERE name = 'ค่าบริการพิเศษ');
