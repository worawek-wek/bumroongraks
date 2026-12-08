-- ข้อมูลผู้เช่า "ในสัญญา" แยกจากตาราง renters
--   แก้ชื่อ/เบอร์/เลขบัตร/ที่อยู่/รูปบัตร ในฟอร์มสัญญา → เก็บที่ contracts เท่านั้น ไม่เขียนทับหน้าผู้เช่า
--   (phone / id_card_number / address มีใน contracts อยู่แล้ว — เพิ่มชื่อ + รูปบัตร)
SET NAMES utf8mb4;

ALTER TABLE contracts
    ADD COLUMN prefix VARCHAR(50) NULL AFTER ref_room_id,
    ADD COLUMN name VARCHAR(200) NULL AFTER prefix,
    ADD COLUMN surname VARCHAR(200) NULL AFTER name,
    ADD COLUMN id_card_image VARCHAR(255) NULL AFTER id_card_number;

-- กัน created_at ถูกเปลี่ยนตอน UPDATE ด้านล่าง (ซ้ำกับ fix_created_at_on_update.sql — รันซ้ำได้)
ALTER TABLE contracts MODIFY created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;

-- สัญญาเดิม: คัดลอกข้อมูลผู้เช่าปัจจุบันมาเป็นข้อมูลของสัญญา (ครั้งเดียว) — ช่องที่สัญญามีค่าอยู่แล้วไม่ทับ
UPDATE contracts c
JOIN renters r ON r.id = c.ref_renter_id
SET c.prefix         = r.prefix,
    c.name           = r.name,
    c.surname        = r.surname,
    c.id_card_image  = r.id_card_image,
    c.phone          = IF(c.phone IS NULL OR c.phone = '', r.phone, c.phone),
    c.id_card_number = IF(c.id_card_number IS NULL OR c.id_card_number = '', r.id_card_number, c.id_card_number)
WHERE c.name IS NULL;
