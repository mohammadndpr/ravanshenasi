@if(auth()->user()->role === 'psychologist')
<x-psychologist-shell title="جزئیات نوبت"><div class="appointment-detail">@include('appointments.partials.details')</div></x-psychologist-shell>
@else
<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>جزئیات نوبت | روان‌راه</title>
    <link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *{box-sizing:border-box}body{margin:0;background:#f7f8f4;color:#172e2b;font-family:Vazirmatn,sans-serif}.wrap{width:min(760px,calc(100% - 32px));margin:32px auto}.back{color:#256c5a}.card{background:#fff;border:1px solid #e3e8e0;border-radius:15px;padding:20px;margin:14px 0}.grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}.label{color:#4d625c;font-size:12px}.value{font-weight:600;margin-top:3px}.badge{display:inline-block;padding:5px 10px;border-radius:20px;background:#edf2ed;margin:3px}.muted{color:#4d625c;font-size:13px}.btn{display:inline-flex;align-items:center;justify-content:center;min-height:44px;background:#256c5a;color:#fff;text-decoration:none;border-radius:9px;padding:10px 14px;font-size:13px}a:focus-visible,button:focus-visible{outline:3px solid #a36300;outline-offset:3px}.btn:hover{background:#1c5748}@media(max-width:560px){.grid{grid-template-columns:1fr}.wrap{width:calc(100% - 24px);margin:20px auto}.card{padding:16px}}
    </style>
</head>
<body><main class="wrap">
@include('appointments.partials.details')
</main></body></html>

@endif
