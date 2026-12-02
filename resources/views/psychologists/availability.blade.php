<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>برنامهٔ کاری | روان‌راه</title>
    <link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *{box-sizing:border-box}body{margin:0;background:#f7f8f4;color:#172e2b;font-family:Vazirmatn,sans-serif}.wrap{width:min(840px,calc(100% - 32px));margin:35px auto}.back{color:#256c5a;text-decoration:none}.card{background:#fff;border:1px solid #e3e8e0;border-radius:17px;padding:23px;margin-top:17px}.card h1{font-size:23px;margin:0 0 7px}.muted{color:#4d625c;font-size:13px}.form{display:grid;grid-template-columns:1fr 1fr 1fr auto;align-items:end;gap:12px;margin-top:18px}.field label{display:block;font-size:12px;font-weight:600;margin-bottom:6px}.field select,.field input{width:100%;min-height:44px;padding:10px;border:1px solid #778b84;border-radius:9px;font:inherit;background:#fff;color:#172e2b}.btn{min-height:44px;border:0;border-radius:9px;padding:10px 15px;background:#256c5a;color:#fff;font:inherit;cursor:pointer}.row{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:13px 0;border-bottom:1px solid #edf0ea}.row:last-child{border-bottom:0}.day{font-weight:600}.time{color:#4d625c;font-size:14px}.delete{min-height:44px;background:#fff;color:#7a2c25;border:1px solid #9a5a52;border-radius:8px;padding:7px 10px;font:inherit;cursor:pointer}.status,.error{padding:10px;border-radius:9px;font-size:13px;margin:13px 0}.status{background:#e1eee7;color:#173f34}.error{background:#fef0ee;color:#7a1b15}a:focus-visible,button:focus-visible,input:focus-visible,select:focus-visible{outline:3px solid #a36300;outline-offset:3px}@media(max-width:640px){.form{grid-template-columns:1fr 1fr}.form .btn{grid-column:1/-1}.row{align-items:flex-start;flex-wrap:wrap}.row form{margin-inline-start:auto}}@media(max-width:460px){.wrap{width:calc(100% - 24px);margin:20px auto}.card{padding:16px}.form{grid-template-columns:1fr}.form .btn{grid-column:auto}.row>*{max-width:100%}}
    </style>
</head>
<body><main class="wrap">
    <a class="back" href="/psychologist">← بازگشت به پنل روان‌شناس</a>
    <section class="card">
        <h1>برنامهٔ کاری هفتگی</h1>
        <p class="muted">زمان‌های آزاد خود را اضافه کن. مراجعان فقط در این بازه‌ها می‌توانند درخواست نوبت بدهند.</p>
        @if(session('status'))<div class="status" role="status">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="error" role="alert">{{ $errors->first() }}</div>@endif
        <form class="form" method="post" action="{{ route('psychologist.availability.store') }}">
            @csrf
            <div class="field"><label for="weekday">روز هفته</label><select id="weekday" name="weekday">@foreach([0=>'یکشنبه',1=>'دوشنبه',2=>'سه‌شنبه',3=>'چهارشنبه',4=>'پنجشنبه',5=>'جمعه',6=>'شنبه'] as $value=>$day)<option value="{{ $value }}">{{ $day }}</option>@endforeach</select></div>
            <div class="field"><label for="starts_at">از ساعت</label><input id="starts_at" name="starts_at" type="time" required></div>
            <div class="field"><label for="ends_at">تا ساعت</label><input id="ends_at" name="ends_at" type="time" required></div>
            <div class="field"><label for="valid-from">شروع اعتبار شمسی (اختیاری)</label><input id="valid-from" name="valid_from" inputmode="numeric" placeholder="۱۴۰۵/۰۹/۱۱" value="{{ old('valid_from') }}"></div>
            <div class="field"><label for="valid-until">پایان اعتبار شمسی (اختیاری، شامل همان روز)</label><input id="valid-until" name="valid_until" inputmode="numeric" placeholder="۱۴۰۵/۱۲/۲۹" value="{{ old('valid_until') }}"></div>
            <button class="btn" type="submit">افزودن زمان</button>
        </form>
    </section>
    <section class="card">
        <h2>زمان‌های ثبت‌شده</h2>
        @forelse($availabilities as $availability)
            <div class="row">
                <span class="day">{{ [0=>'یکشنبه',1=>'دوشنبه',2=>'سه‌شنبه',3=>'چهارشنبه',4=>'پنجشنبه',5=>'جمعه',6=>'شنبه'][$availability->weekday] }}</span>
                <span class="time">{{ substr($availability->starts_at, 0, 5) }} تا {{ substr($availability->ends_at, 0, 5) }}</span>
                <span class="time">اعتبار: {{ $availability->valid_from ? \App\Support\PersianDate::format($availability->valid_from) : 'بدون شروع محدود' }} تا {{ $availability->valid_until ? \App\Support\PersianDate::format($availability->valid_until) : 'بدون پایان محدود' }}</span>
                <form method="post" action="{{ route('psychologist.availability.destroy', $availability) }}" onsubmit="return confirm('این بازهٔ کاری حذف شود؟')">@csrf @method('delete')<button class="delete" type="submit">حذف</button></form>
            </div>
        @empty
            <p class="muted">هنوز زمانی ثبت نکرده‌ای.</p>
        @endforelse
    </section>
    <section class="card">
        <h2>مرخصی و بازه‌های غیرقابل رزرو</h2>
        <p class="muted">اگر این بازه با نوبت ثبت‌شده تداخل داشته باشد، ابتدا باید برای تغییر نوبت درخواست بدهید.</p>
        <p class="muted">می‌توانید بازه را تا ۵۲ هفته تکرار کنید؛ هر تکرار جداگانه قابل حذف است.</p>
        <form class="form" method="post" action="{{ route('psychologist.availability.exceptions.store') }}">
            @csrf
            <div class="field"><label for="exception-start">از تاریخ و ساعت</label><input id="exception-start" name="starts_at" type="datetime-local" required></div>
            <div class="field"><label for="exception-end">تا تاریخ و ساعت</label><input id="exception-end" name="ends_at" type="datetime-local" required></div>
            <div class="field"><label for="exception-type">نوع</label><select id="exception-type" name="type"><option value="leave">مرخصی</option><option value="holiday">تعطیلی</option><option value="training">آموزش</option><option value="personal">شخصی</option></select></div>
            <div class="field"><label for="repeat-weeks">تعداد هفته‌ها (شامل هفتهٔ اول)</label><input id="repeat-weeks" name="repeat_weeks" type="number" min="1" max="52" value="{{ old('repeat_weeks', 1) }}" required></div>
            <button class="btn">ثبت بازه</button>
        </form>
        @forelse($exceptions as $exception)
            <div class="row"><span>{{ ['leave'=>'مرخصی','holiday'=>'تعطیلی','training'=>'آموزش','personal'=>'شخصی'][$exception->type] }}</span><span class="time">{{ $exception->starts_at->format('Y/m/d H:i') }} تا {{ $exception->ends_at->format('Y/m/d H:i') }}</span><form method="post" action="{{ route('psychologist.availability.exceptions.destroy', $exception) }}">@csrf @method('delete')<button class="delete">حذف</button></form></div>
        @empty <p class="muted">بازهٔ مسدودشده‌ای وجود ندارد.</p> @endforelse
    </section>
</main></body>
</html>
