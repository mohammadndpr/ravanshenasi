<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>رزرو جلسه | روان‌راه</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        *{box-sizing:border-box}body{margin:0;background:#f7f8f4;color:#172e2b;font-family:Vazirmatn,sans-serif}.wrap{width:min(720px,calc(100% - 32px));margin:42px auto}.back{color:#256c5a;text-decoration:none;font-size:14px}.card{margin-top:20px;background:#fff;border:1px solid #e5e9e1;border-radius:20px;padding:28px}.eyebrow{color:#256c5a;background:#e1eee7;border-radius:30px;padding:6px 12px;font-size:12px;font-weight:600}.card h1{font-size:25px;margin:17px 0 5px}.muted{color:#60716c;font-size:14px;line-height:1.9}.price{font-size:18px;font-weight:700;margin:22px 0}.field{margin:18px 0}.field label{display:block;font-size:14px;font-weight:600;margin-bottom:8px}.field input{width:100%;padding:13px;border:1px solid #dfe5dd;border-radius:11px;font:inherit}.help{font-size:12px;color:#60716c;margin-top:8px}.btn{display:block;width:100%;border:0;border-radius:12px;background:#256c5a;color:#fff;padding:13px;font:inherit;font-weight:700;cursor:pointer}.error{padding:10px 12px;background:#fef0ee;color:#a33;border-radius:10px;font-size:13px}
    </style>
</head>
<body>
<main class="wrap">
    <a class="back" href="{{ route('psychologists.index') }}">← بازگشت به فهرست روان‌شناس‌ها</a>
    <section class="card">
        <span class="eyebrow">رزرو جلسهٔ آنلاین</span>
        <h1>جلسه با {{ $psychologist->name }}</h1>
        <p class="muted">پرداخت و رزرو قطعی هنوز در دسترس نیست. این اقدام فقط زمان را به‌طور موقت نگه می‌دارد؛ بدون پرداخت، زمان به‌طور خودکار آزاد می‌شود.</p>
        <p class="muted">{{ \Illuminate\Support\Str::limit($profile->biography ?: 'روان‌شناس تأییدشدهٔ روان‌راه', 200) }}</p>
        <p class="price">{{ number_format($profile->session_price) }} تومان <span class="muted">· {{ $profile->session_duration_minutes }} دقیقه</span></p>
        <form method="post" action="{{ route('appointments.store', $psychologist) }}">
            @csrf
            <input type="hidden" name="booking_key" value="{{ old('booking_key', $bookingKey) }}">
            <div class="field">
                <label for="starts_at">زمان شروع جلسه</label>
                <input id="starts_at" name="starts_at" type="datetime-local" min="{{ now()->addHour()->format('Y-m-d\TH:i') }}" value="{{ old('starts_at') }}" required>
                <p class="help">زمان انتخابی باید در برنامهٔ کاری هفتگی روان‌شناس باشد.</p>
            </div>
            @if($errors->any())<div class="error" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
            <button class="btn" type="submit">ثبت رزرو موقت بدون پرداخت</button>
        </form>
    </section>
</main>
</body>
</html>
