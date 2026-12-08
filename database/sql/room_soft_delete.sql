-- Soft delete ห้อง/ชั้น/ตึก (ตั้งค่าผังห้อง): ลบแล้วหายจากผังห้อง แต่ประวัติ (บิล ใบเสร็จ สัญญา มิเตอร์ ฯลฯ) ยังอ้างถึงได้
-- Model Room/Floor/Building ใช้ SoftDeletes → Eloquent กรอง deleted_at IS NULL ให้อัตโนมัติ
ALTER TABLE rooms     ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL AFTER updated_at;
ALTER TABLE floors    ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL AFTER updated_at;
ALTER TABLE buildings ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL AFTER updated_at;
