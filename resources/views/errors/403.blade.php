<!doctype html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ไม่มีสิทธิ์เข้าถึง</title>
    <style>
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center;
               font-family: 'Sarabun', 'Public Sans', sans-serif; background: #f4f7f7; color: #1f3b3a; }
        .box { text-align: center; background: #fff; padding: 40px 32px; border-radius: 16px; max-width: 440px; margin: 16px;
               box-shadow: 0 10px 28px rgba(31, 78, 77, .12); border: 1.5px solid rgba(84, 186, 185, .35); }
        .icon { font-size: 56px; line-height: 1; margin-bottom: 12px; }
        h1 { font-size: 22px; margin: 0 0 8px; }
        p { color: #566074; margin: 0 0 24px; }
        a { display: inline-block; padding: 10px 22px; border-radius: 8px; background: #2f8584; color: #fff; text-decoration: none; margin: 4px; }
        a.alt { background: #e7eeee; color: #1f3b3a; }
    </style>
</head>
<body>
    <div class="box">
        <div class="icon">🔒</div>
        <h1>ไม่มีสิทธิ์เข้าถึง</h1>
        <p>{{ $exception->getMessage() ?: 'คุณไม่มีสิทธิ์เข้าถึงหน้านี้ กรุณาติดต่อผู้ดูแล' }}</p>
        <a href="{{ url('branch/manage') }}">กลับหน้าเลือกสาขา</a>
        <a href="javascript:history.back()" class="alt">ย้อนกลับ</a>
    </div>
</body>
</html>
