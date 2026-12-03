<x-psychologist-shell title="برنامهٔ کاری">
<div class="availability-page">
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

</div>
</x-psychologist-shell>
