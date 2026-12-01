<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>بررسی روان‌شناس‌ها | مدیریت روان‌راه</title>
    <link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *{box-sizing:border-box}body{margin:0;background:#f7f8f4;color:#172e2b;font-family:Vazirmatn,sans-serif}.wrap{width:min(1080px,calc(100% - 32px));margin:36px auto}.top{display:flex;justify-content:space-between;align-items:center;margin-bottom:20px}.top a{color:#256c5a;text-decoration:none}.card{background:#fff;border:1px solid #e3e8e0;border-radius:16px;padding:22px;margin:14px 0}.card h2{font-size:18px;margin:0 0 7px}.muted{font-size:13px;color:#60716c;line-height:1.9}.chips{display:flex;gap:8px;flex-wrap:wrap;margin:11px 0}.chip{font-size:11px;background:#edf3ed;padding:5px 9px;border-radius:20px}.actions{display:flex;gap:9px;margin-top:15px}.actions button{font:inherit;border:0;border-radius:9px;padding:9px 16px;color:#fff;cursor:pointer}.approve{background:#256c5a}.reject{background:#9e493d}.status{background:#e1eee7;color:#256c5a;border-radius:10px;padding:10px;margin-bottom:15px}.empty{padding:30px;text-align:center;color:#60716c;background:#fff;border-radius:16px}
    </style>
</head>
<body><main class="wrap">
    <div class="top"><h1>درخواست‌های روان‌شناس</h1><a href="/admin">بازگشت به پنل مدیریت</a></div>
    @if(session('status'))<div class="status">{{ session('status') }}</div>@endif
    @forelse($applications as $profile)
        <article class="card">
            <h2>{{ $profile->user->name }}</h2>
            <div class="muted">{{ $profile->user->email }} · پروانهٔ {{ $profile->license_number }} · {{ number_format($profile->session_price) }} تومان / {{ $profile->session_duration_minutes }} دقیقه</div>
            <p class="muted">{{ $profile->biography }}</p>
            <div class="chips">@foreach($profile->specialties as $specialty)<span class="chip">{{ $specialty->name }}</span>@endforeach</div>
            <div class="actions">
                <form method="post" action="{{ route('admin.psychologist-applications.update', $profile) }}">@csrf @method('patch')<input type="hidden" name="verification_status" value="approved"><button class="approve">تأیید پروفایل</button></form>
                <form method="post" action="{{ route('admin.psychologist-applications.update', $profile) }}">@csrf @method('patch')<input type="hidden" name="verification_status" value="rejected"><button class="reject">رد درخواست</button></form>
            </div>
        </article>
    @empty
        <div class="empty">درخواستی برای بررسی وجود ندارد.</div>
    @endforelse
    {{ $applications->links() }}
</main></body>
</html>
