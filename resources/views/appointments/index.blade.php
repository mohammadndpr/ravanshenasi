<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>نوبت‌های من | روان‌راه</title>
    <link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *{box-sizing:border-box}body{margin:0;background:#f7f8f4;color:#172e2b;font-family:Vazirmatn,sans-serif}.wrap{width:min(900px,calc(100% - 32px));margin:35px auto}.top{display:flex;justify-content:space-between;align-items:center;gap:16px}.top h1{font-size:25px}.top a{color:#256c5a;text-decoration:none}.status{background:#e1eee7;color:#173f34;padding:11px 14px;border-radius:10px;margin:12px 0}.filters{background:white;border:1px solid #e3e8e0;border-radius:15px;padding:16px;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;align-items:end}.filters label{display:grid;gap:6px;font-size:13px}.filters input,.filters select{width:100%;min-height:44px;border:1px solid #899b95;border-radius:8px;background:#fff;color:#172e2b;padding:8px 10px;font:inherit}.filter-actions{display:flex;align-items:center;gap:14px;flex-wrap:wrap}.filter-actions a,.back-link{color:#256c5a}.card{background:white;border:1px solid #e3e8e0;border-radius:15px;padding:20px;margin:13px 0;display:grid;grid-template-columns:1fr auto;align-items:center;gap:14px}.card h2{font-size:16px;margin:0 0 6px}.muted{color:#4d625c;font-size:13px}.badge{display:inline-block;font-size:11px;padding:4px 9px;border-radius:20px;background:#edf2ed;color:#304640;margin-top:8px}.btn{display:inline-flex;align-items:center;justify-content:center;min-height:44px;background:#256c5a;color:#fff;text-decoration:none;border:0;border-radius:9px;padding:10px 14px;font:inherit;font-size:13px;cursor:pointer}.disabled{font-size:12px;color:#60716c}.empty{padding:35px;text-align:center;background:#fff;border-radius:15px;color:#4d625c}a:focus-visible,button:focus-visible,input:focus-visible,select:focus-visible,summary:focus-visible{outline:3px solid #a36300;outline-offset:3px}.btn:hover{background:#1c5748}.form-row{display:flex;gap:12px;flex-wrap:wrap;align-items:end}.form-row label{display:grid;gap:6px}.field-error{color:#8c1d18;font-size:13px;margin:0}@media(max-width:700px){.filters{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:520px){.wrap{width:calc(100% - 24px);margin:20px auto}.card{grid-template-columns:1fr;padding:16px}.top{align-items:flex-start}.top h1{font-size:21px}.filters{grid-template-columns:1fr}.filter-actions,.filter-actions .btn{width:100%}.form-row>*{width:100%}}
    </style>
</head>
<body><main class="wrap">
    <div class="top"><h1>نوبت‌های من</h1><a href="{{ auth()->user()->role === 'psychologist' ? '/psychologist' : '/client' }}">بازگشت به پنل</a></div>
    <form method="get" aria-label="فیلتر نوبت‌ها" class="filters">
        <label>وضعیت نوبت<br><select name="status"><option value="">همه</option>@foreach(['pending_payment'=>'در انتظار پرداخت','confirmed'=>'تأییدشده','completed'=>'برگزارشده','cancelled'=>'لغوشده','expired'=>'منقضی‌شده'] as $value => $label)<option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>@endforeach</select></label>
        <label>وضعیت جلسه<br><select name="session_status"><option value="">همه</option>@foreach(['not_started'=>'شروع‌نشده','technical_issue'=>'اختلال فنی گزارش‌شده','incomplete'=>'ناتمام گزارش‌شده'] as $value => $label)<option value="{{ $value }}" @selected(request('session_status') === $value)>{{ $label }}</option>@endforeach</select></label>
        <label>{{ auth()->user()->role === 'client' ? 'نام روان‌شناس' : 'نام مراجع' }}<br><input name="person" value="{{ request('person') }}" maxlength="100" autocomplete="off"></label>
        <label>تاریخ شمسی نوبت از<br><input name="from" inputmode="numeric" placeholder="۱۴۰۵/۰۹/۱۱" value="{{ request('from') }}"></label>
        <label>تاریخ شمسی نوبت تا<br><input name="until" inputmode="numeric" placeholder="۱۴۰۵/۰۹/۱۱" value="{{ request('until') }}"></label>
        <label>تاریخ شمسی ثبت از<br><input name="booked_from" inputmode="numeric" placeholder="۱۴۰۵/۰۹/۱۱" value="{{ request('booked_from') }}"></label>
        <label>تاریخ شمسی ثبت تا<br><input name="booked_until" inputmode="numeric" placeholder="۱۴۰۵/۰۹/۱۱" value="{{ request('booked_until') }}"></label>
        <label>تاریخ شمسی لغو از<br><input name="cancelled_from" inputmode="numeric" placeholder="۱۴۰۵/۰۹/۱۱" value="{{ request('cancelled_from') }}"></label>
        <label>تاریخ شمسی لغو تا<br><input name="cancelled_until" inputmode="numeric" placeholder="۱۴۰۵/۰۹/۱۱" value="{{ request('cancelled_until') }}"><span class="muted">فقط نوبت‌هایی که رویداد لغو ثبت‌شده دارند.</span></label>
        <label>نوع درخواست تغییر<br><select name="change_type"><option value="">همه</option>@foreach(['cancel'=>'لغو','reschedule'=>'تغییر زمان'] as $value=>$label)<option value="{{ $value }}" @selected(request('change_type') === $value)>{{ $label }}</option>@endforeach</select></label>
        <label>وضعیت درخواست تغییر<br><select name="change_status"><option value="">همه</option>@foreach(['open'=>'درخواست‌های باز','pending'=>'در انتظار بررسی','under_review'=>'در حال بررسی','rejected'=>'ردشده'] as $value=>$label)<option value="{{ $value }}" @selected(request('change_status') === $value)>{{ $label }}</option>@endforeach</select></label>
        <label>علت درخواست تغییر<br><select name="change_reason"><option value="">همه</option>@foreach(['client_request'=>'درخواست مراجع','schedule_change'=>'تغییر برنامه','illness'=>'بیماری','technical'=>'مشکل فنی','other'=>'سایر'] as $value=>$label)<option value="{{ $value }}" @selected(request('change_reason') === $value)>{{ $label }}</option>@endforeach</select></label>
        @if(auth()->user()->role === 'psychologist')
        <label>مقایسه با برنامهٔ کاری فعلی<br><select name="out_of_hours"><option value="">همه</option><option value="1" @selected(request('out_of_hours') === '1')>خارج از برنامهٔ فعلی</option></select><span class="muted">تغییر برنامه پس از رزرو می‌تواند نتیجه را تغییر دهد.</span></label>
        @endif
        @if(auth()->user()->role === 'psychologist' && config('app.clinical_case_access_enabled'))
        <label>یادداشت نوبت‌های گذشته<br><select name="needs_note"><option value="">همه</option><option value="1" @selected(request('needs_note') === '1')>فاقد یادداشت نهایی</option></select></label>
        @endif
        <div class="filter-actions"><button class="btn" type="submit">اعمال فیلتر</button><a href="{{ route('appointments.index') }}">پاک کردن</a></div>
    </form>
    @if ($errors->any())<div role="alert" class="status">{{ $errors->first() }}</div>@endif
    @if(session('status'))<div class="status">{{ session('status') }}</div>@endif
    @forelse($appointments as $appointment)
        @php
            $otherParty = auth()->user()->role === 'client' ? $appointment->psychologist : $appointment->client;
            $canJoin = $appointment->status === 'confirmed' && now()->between($appointment->starts_at->copy()->subMinutes(15), $appointment->ends_at->copy()->addMinutes(30));
            $statusLabels = ['pending_payment' => 'در انتظار پرداخت', 'confirmed' => 'تأییدشده', 'completed' => 'برگزارشده', 'cancelled' => 'لغوشده', 'expired' => 'منقضی‌شده'];
        @endphp
        <article class="card">
            <div><h2>{{ auth()->user()->role === 'client' ? 'روان‌شناس' : 'مراجع' }}: {{ $otherParty->name }}</h2><div class="muted">{{ \App\Support\PersianDate::format($appointment->starts_at) }} · {{ $appointment->starts_at->copy()->timezone(config('app.timezone'))->format('H:i') }} تا {{ $appointment->ends_at->copy()->timezone(config('app.timezone'))->format('H:i') }} · {{ config('app.timezone') }} · {{ number_format($appointment->price) }} تومان</div><span class="badge">{{ $statusLabels[$appointment->status] ?? $appointment->status }}</span> @if($appointment->status === 'pending_payment' && $appointment->hold_expires_at)<span class="badge">مهلت رزرو موقت: {{ \App\Support\PersianDate::format($appointment->hold_expires_at) }} {{ $appointment->hold_expires_at->copy()->timezone(config('app.timezone'))->format('H:i') }} — پرداخت هنوز در دسترس نیست</span>@endif <span class="badge">جلسه: {{ ['not_started'=>'شروع‌نشده','technical_issue'=>'گزارش اختلال فنی','incomplete'=>'گزارش ناتمام'][$appointment->session_status] ?? 'نامشخص' }}</span></div>
            <div><a class="btn" href="{{ route('appointments.show', $appointment) }}">جزئیات</a> @if($appointment->status === 'confirmed')<a class="btn" href="{{ route('appointments.meeting', $appointment) }}">آماده‌سازی جلسه</a>@endif</div>
            @if(auth()->user()->role === 'client' && $appointment->status === 'pending_payment' && $appointment->booking_key && $appointment->hold_expires_at?->isFuture())
                <form method="post" action="{{ route('appointments.hold.release', $appointment) }}" onsubmit="return confirm('رزرو موقت پرداخت‌نشده آزاد شود؟')" style="grid-column:1/-1">@csrf<button class="btn" type="submit">آزادکردن رزرو موقت</button></form>
            @endif
            @if(auth()->user()->role === 'psychologist')
                @foreach($appointment->changeRequests->sortByDesc('id') as $changeRequest)
                    <div style="grid-column:1/-1"><strong>درخواست {{ $changeRequest->type === 'cancel' ? 'لغو' : 'تغییر' }}:</strong> {{ ['pending'=>'در انتظار بررسی','under_review'=>'در حال بررسی','rejected'=>'ردشده'][$changeRequest->status] ?? 'نامشخص' }}
                    @if($changeRequest->proposed_starts_at) — زمان پیشنهادی: {{ $changeRequest->proposed_starts_at->format('Y/m/d H:i') }} @endif
                    @if($changeRequest->review_note)<p>پاسخ مدیر: {{ $changeRequest->review_note }}</p>@endif
                    @foreach($changeRequest->events as $event)<p class="muted">{{ $event->actor->name }} — {{ ['pending'=>'ثبت درخواست','under_review'=>'شروع بررسی','rejected'=>'رد درخواست'][$event->after_status] ?? 'تغییر وضعیت' }} — {{ $event->created_at->format('Y/m/d H:i') }}</p>@endforeach
                    </div>
                @endforeach
            @endif
            @if(auth()->user()->role === 'psychologist' && $appointment->status === 'confirmed' && $appointment->starts_at->isFuture())
                <details style="grid-column:1/-1"><summary>درخواست تغییر یا لغو</summary>
                    <p class="muted">این درخواست نوبت یا پرداخت را تغییر نمی‌دهد و نیاز به بررسی دارد. اطلاعات بالینی را در توضیح وارد نکنید.</p>
                    <form class="form-row" method="post" action="{{ route('appointments.change-requests.store', $appointment) }}" onsubmit="return confirm('درخواست برای بررسی ارسال شود؟')">
                        @csrf
                        <label>نوع درخواست <select name="type" required><option value="reschedule">تغییر زمان</option><option value="cancel">لغو</option></select></label>
                        <label>زمان پیشنهادی برای تغییر <input name="proposed_starts_at" type="datetime-local"></label>
                        <label>علت <select name="reason" required><option value="client_request">درخواست مراجع</option><option value="schedule_change">تغییر برنامه</option><option value="illness">بیماری</option><option value="technical">مشکل فنی</option><option value="other">سایر</option></select></label>
                        <label>توضیح (برای سایر اجباری) <input name="explanation" maxlength="1000"></label>
                        <button class="btn" type="submit">ثبت درخواست</button>
                    </form>
                </details>
            @endif
        </article>
    @empty
        <div class="empty">هنوز نوبتی ثبت نشده است.</div>
    @endforelse
    {{ $appointments->links() }}
</main></body>
</html>
