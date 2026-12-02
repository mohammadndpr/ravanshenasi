<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>روان‌شناس‌ها | روان‌راه</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        *{box-sizing:border-box}body{margin:0;background:#fafbf8;color:#172e2b;font-family:Vazirmatn,sans-serif}.wrap{width:min(1120px,calc(100% - 40px));margin:auto}header{height:76px;border-bottom:1px solid #e6e9e2;display:flex;align-items:center}.nav{display:flex;justify-content:space-between;align-items:center}.brand{font-weight:800;font-size:21px;text-decoration:none;color:#172e2b}.back{color:#256c5a;text-decoration:none;font-size:14px}.intro{padding:42px 0 24px}.intro h1{font-size:30px;margin:0 0 8px}.intro p{color:#60716c;margin:0}.grid{display:grid;grid-template-columns:repeat(3,1fr);gap:17px;padding-bottom:50px}.card{background:white;border:1px solid #e6e9e2;border-radius:18px;padding:22px;display:flex;flex-direction:column;min-height:250px}.avatar{height:54px;width:54px;border-radius:17px;background:#e1eee7;color:#256c5a;display:grid;place-items:center;font-size:22px;font-weight:700}.name{font-size:17px;margin:14px 0 5px}.specs{display:flex;flex-wrap:wrap;gap:6px;margin:8px 0}.spec{font-size:11px;background:#f0f4ef;border-radius:20px;padding:5px 9px;color:#40534e}.bio{color:#60716c;font-size:13px;line-height:1.9;flex:1}.bottom{border-top:1px solid #edf0ea;margin-top:16px;padding-top:14px;display:flex;align-items:center;justify-content:space-between}.price{font-size:13px;color:#60716c}.price b{display:block;color:#172e2b;font-size:16px}.cta{background:#256c5a;color:#fff;text-decoration:none;border-radius:10px;padding:9px 13px;font-size:12px}.empty{padding:42px;border:1px dashed #cbd6cc;border-radius:18px;color:#60716c;text-align:center}.pagination{grid-column:1/-1}.filter{display:flex;gap:10px;margin:20px 0 26px}.filter select,.filter button{font:inherit;border:1px solid #dfe5dd;border-radius:10px;padding:9px 13px;background:#fff}.filter button{background:#256c5a;color:white;border:0}@media(max-width:780px){.grid{grid-template-columns:1fr 1fr}}@media(max-width:520px){.grid{grid-template-columns:1fr}.intro h1{font-size:25px}}
    </style>
</head>
<body>
<header><nav class="wrap nav"><a class="brand" href="{{ route('home') }}">روان‌راه</a><a class="back" href="{{ route('home') }}">بازگشت به صفحهٔ اصلی</a></nav></header>
<main class="wrap">
    <section class="intro"><h1>روان‌شناس مناسب خودت را پیدا کن</h1><p>پروفایل متخصص‌های تأییدشده را ببین و با آگاهی انتخاب کن.</p>
        <form class="filter" method="get" action="{{ route('psychologists.index') }}">
            <select name="specialty" aria-label="تخصص"><option value="">همهٔ تخصص‌ها</option>@foreach(\App\Models\Specialty::where('is_active', true)->orderBy('name')->get() as $specialty)<option value="{{ $specialty->slug }}" @selected(request('specialty') === $specialty->slug)>{{ $specialty->name }}</option>@endforeach</select>
            <button type="submit">اعمال فیلتر</button>
        </form>
    </section>
    @if($psychologists->isEmpty())
        <div class="empty">در حال حاضر روان‌شناس تأییدشده‌ای برای نمایش وجود ندارد.</div>
    @else
        <section class="grid">
            @foreach($psychologists as $profile)
                <article class="card">
                    <div class="avatar" aria-hidden="true">{{ mb_substr($profile->user->name, 0, 1) }}</div>
                    <h2 class="name">{{ $profile->user->name }}</h2>
                    <div class="specs">@foreach($profile->specialties as $specialty)<span class="spec">{{ $specialty->name }}</span>@endforeach</div>
                    <p class="bio">{{ \Illuminate\Support\Str::limit($profile->biography ?: 'روان‌شناس دارای پروفایل تأییدشده.', 130) }}</p>
                    <div class="bottom"><span class="price"><b>{{ number_format($profile->session_price) }} تومان</b>هر جلسه · {{ $profile->session_duration_minutes }} دقیقه</span>@if($profile->accepting_clients)<a class="cta" href="{{ route('appointments.create', $profile->user) }}">رزرو جلسه</a>@else<span>پذیرش نوبت متوقف است</span>@endif</div>
                </article>
            @endforeach
            <div class="pagination">{{ $psychologists->links() }}</div>
        </section>
    @endif
</main>
</body>
</html>
