-- การแจ้ง: แยกรายละเอียด ธุรการ (detail) / ช่างซ่อม (tech_detail)
-- รันด้วย: mysql --default-character-set=utf8mb4 -uroot <DB_DATABASE> < database/sql/notificate_tech_detail.sql
SET NAMES utf8mb4;

ALTER TABLE notificates
    ADD COLUMN tech_detail longtext DEFAULT NULL COMMENT 'รายละเอียดจากช่างซ่อม (กรอกตอนอนุมัติ) — detail = รายละเอียดจากธุรการ' AFTER detail;
