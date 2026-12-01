<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>جلسهٔ آنلاین | روان‌راه</title>
    <style>
        *{box-sizing:border-box}body{margin:0;background:#f4f6f2;color:#172e2b;font-family:Vazirmatn,Arial,sans-serif}.bar{height:60px;background:#fff;border-bottom:1px solid #e1e7df;display:flex;align-items:center;padding:0 20px;justify-content:space-between}.title{font-weight:700}.back{color:#256c5a;text-decoration:none;font-size:13px}.frame{height:calc(100vh - 60px);padding:12px}.frame iframe{width:100%;height:100%;border:0;border-radius:12px;background:#1a1d21}@media(max-width:600px){.frame{padding:0}.frame iframe{border-radius:0}}
    </style>
</head>
<body>
<header class="bar"><span class="title">جلسهٔ مشاورهٔ آنلاین</span><a class="back" href="{{ $backPath }}">بازگشت به پنل</a></header>
<main class="frame"><iframe allow="camera; microphone; fullscreen; display-capture; autoplay" src="https://{{ $domain }}/{{ $appointment->jitsi_room }}?jwt={{ urlencode($token) }}" referrerpolicy="no-referrer" title="جلسهٔ امن روان‌شناسی"></iframe></main>
</body>
</html>
