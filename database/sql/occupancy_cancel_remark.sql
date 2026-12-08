-- เหตุผลการยกเลิกการจอง (บันทึกจากช่อง "หมายเหตุ" ใน modal ยกเลิกการจอง)
-- แสดงในรายงานจองรายเดือน /report/monthly-booking
ALTER TABLE occupancys ADD COLUMN cancel_remark TEXT NULL AFTER check_in_at;
