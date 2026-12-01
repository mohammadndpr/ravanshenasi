<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>درخواست همکاری | روان‌راه</title>
    <link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        *{box-sizing:border-box}body{margin:0;background:#f7f8f4;color:#172e2b;font-family:Vazirmatn,sans-serif}.wrap{width:min(760px,calc(100% - 32px));margin:35px auto}.back{color:#256c5a;text-decoration:none}.card{background:white;border:1px solid #e3e8e0;border-radius:20px;padding:27px;margin-top:18px}.tag{background:#e1eee7;color:#256c5a;border-radius:25px;padding:6px 12px;font-size:12px}.card h1{font-size:26px;margin:17px 0 7px}.muted{color:#60716c;font-size:14px;line-height:1.9}.grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}.field{margin:13px 0}.field label{display:block;font-size:13px;font-weight:600;margin-bottom:7px}.field input,.field select,.field textarea{font:inherit;width:100%;padding:11px 12px;border:1px solid #dfe5dd;border-radius:10px;background:white}.field textarea{min-height:110px;resize:vertical}.checks{display:flex;flex-wrap:wrap;gap:10px}.checks label{border:1px solid #dfe5dd;padding:8px 11px;border-radius:10px;font-size:13px}.btn{width:100%;background:#256c5a;color:#fff;border:0;border-radius:11px;padding:13px;font:inherit;font-weight:700;cursor:pointer;margin-top:8px}.errors{background:#fef0ee;color:#933;border-radius:10px;padding:11px 14px;font-size:13px}@media(max-width:600px){.grid{grid-template-columns:1fr}.card{padding:21px}}
    </style>
</head>
<body><main class="wrap">
    <a class="back" href="{{ route('home') }}">← صفحهٔ اصلی</a>
    <section class="card">
        <span class="tag">همکاری تخصصی</span>
        <h1>درخواست همکاری به‌عنوان روان‌شناس</h1>
        <p class="muted">اطلاعات حرفه‌ای را ثبت کن. پروفایل پس از بررسی مدارک توسط مدیر در فهرست عمومی نمایش داده می‌شود.</p>
        @if($errors->any())<div class="errors">{{ $errors->first() }}</div>@endif
        <form method="post" action="{{ route('psychologist.apply.store') }}">
            @csrf
            <div class="grid">
                <div class="field"><label for="name">نام و نام خانوادگی</label><input id="name" name="name" value="{{ old('name') }}" required maxlength="150"></div>
                <div class="field"><label for="email">ایمیل</label><input id="email" name="email" type="email" value="{{ old('email') }}" required></div>
                <div class="field"><label for="password">گذرواژه</label><input id="password" name="password" type="password" required minlength="10" autocomplete="new-password"></div>
                <div class="field"><label for="password_confirmation">تکرار گذرواژه</label><input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"></div>
                <div class="field"><label for="license_number">شمارهٔ پروانه</label><input id="license_number" name="license_number" value="{{ old('license_number') }}" required></div>
                <div class="field"><label for="session_price">هزینهٔ هر جلسه به تومان</label><input id="session_price" name="session_price" type="number" min="1000" max="100000000" value="{{ old('session_price') }}" required></div>
                <div class="field"><label for="session_duration_minutes">مدت جلسه</label><select id="session_duration_minutes" name="session_duration_minutes">@foreach([30,45,50,60] as $duration)<option value="{{ $duration }}" @selected(old('session_duration_minutes', 50) == $duration)>{{ $duration }} دقیقه</option>@endforeach</select></div>
            </div>
            <div class="field"><label>حوزه‌های تخصصی</label><div class="checks">@foreach($specialties as $specialty)<label><input type="checkbox" name="specialties[]" value="{{ $specialty->id }}" @checked(in_array($specialty->id, old('specialties', [])))> {{ $specialty->name }}</label>@endforeach</div></div>
            <div class="field"><label for="biography">معرفی حرفه‌ای</label><textarea id="biography" name="biography" minlength="80" maxlength="5000" required>{{ old('biography') }}</textarea></div>
            <button class="btn" type="submit">ارسال درخواست بررسی</button>
        </form>
    </section>
</main></body>
</html>
