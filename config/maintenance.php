<?php

return [
    /*
    | โหมดปรับปรุงฐานข้อมูล
    | เปิด: DB_UPGRADE_MODE=true ใน .env → ผู้ใช้ที่ล็อกอินทุกคนถูกพาไปหน้า /maintenance
    | DB_UPGRADE_ALLOW_EMAILS = อีเมลที่ยังเข้าระบบได้ (คั่นด้วย ,) เช่น ผู้ดูแลที่ตรวจข้อมูล
    */
    'db_upgrade' => filter_var(env('DB_UPGRADE_MODE', false), FILTER_VALIDATE_BOOLEAN),

    'allow_emails' => array_values(array_filter(array_map(
        fn ($e) => strtolower(trim($e)),
        explode(',', (string) env('DB_UPGRADE_ALLOW_EMAILS', ''))
    ))),
];
