<!doctype html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ระบบกำลังปรับปรุงฐานข้อมูล</title>
    <link rel="icon" type="image/x-icon" href="{{ url('') }}/assets/img/favicon/favicon.ico" />
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center;
            padding: 16px; font-family: 'Prompt', sans-serif; color: #2f2b3d;
            background: linear-gradient(135deg, #eef1ff 0%, #f8f7fa 50%, #fff4e5 100%);
        }
        .card {
            width: 100%; max-width: 520px; background: #fff; border-radius: 20px; text-align: center;
            padding: 40px 32px; box-shadow: 0 12px 40px rgba(47, 43, 61, .12);
        }
        .logo { max-width: 220px; width: 70%; margin-bottom: 24px; }
        .icon {
            width: 88px; height: 88px; margin: 0 auto 20px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            background: #fff4e5; color: #ff9f43;
        }
        .icon svg { width: 46px; height: 46px; animation: spin 6s linear infinite; }
        @keyframes spin { to { transform: rotate(360deg); } }
        h1 { font-size: 1.5rem; font-weight: 600; margin: 0 0 12px; }
        p { margin: 0 0 8px; color: #6d6b77; line-height: 1.7; }
        .badge {
            display: inline-block; margin-top: 16px; padding: 6px 14px; border-radius: 999px;
            background: #fff4e5; color: #ff9f43; font-size: .875rem; font-weight: 500;
        }
        .actions { margin-top: 28px; display: flex; gap: 12px; justify-content: center; flex-wrap: wrap; }
        .btn {
            display: inline-block; padding: 10px 22px; border-radius: 10px; font-family: inherit;
            font-size: .95rem; text-decoration: none; cursor: pointer; border: 1px solid transparent;
        }
        .btn-primary { background: #7367f0; color: #fff; }
        .btn-outline { background: #fff; color: #7367f0; border-color: #7367f0; }
    </style>
</head>
<body>
    <div class="card">
        <img class="logo" src="{{ url('') }}/assets/img/illustrations/main.png" alt="">
        <div class="icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="3"></circle>
                <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.6 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.6a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
            </svg>
        </div>
        <h1>ระบบกำลังปรับปรุงฐานข้อมูล</h1>
        <p>ขณะนี้ทีมงานกำลังปรับปรุงและย้ายข้อมูลของระบบ<br>จึงยังไม่สามารถใช้งานได้ชั่วคราว</p>
        <p>ขออภัยในความไม่สะดวก กรุณากลับมาใช้งานอีกครั้งในภายหลัง</p>
        <span class="badge">ข้อมูลของท่านยังอยู่ครบถ้วน</span>
        <div class="actions">
            <a class="btn btn-primary" href="{{ url('/') }}">ลองใหม่อีกครั้ง</a>
            @auth
                <a class="btn btn-outline" href="{{ route('logout') }}">ออกจากระบบ</a>
            @endauth
        </div>
    </div>
</body>
</html>
