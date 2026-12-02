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
    <a class="back" href="{{ route('appointments.index') }}">بازگشت به نوبت‌ها</a>
    <h1>جزئیات نوبت</h1>
    @if(session('status'))<div class="card" role="status">{{ session('status') }}</div>@endif
    @php
        $isClient = auth()->user()->role === 'client';
        $otherParty = $isClient ? $appointment->psychologist : $appointment->client;
        $bookingLabels = ['pending_payment'=>'رزرو موقت، پرداخت‌نشده','confirmed'=>'تأییدشده','completed'=>'برگزارشده','cancelled'=>'لغوشده','expired'=>'منقضی‌شده'];
        $sessionLabels = ['not_started'=>'شروع‌نشده','technical_issue'=>'اختلال فنی گزارش‌شده','incomplete'=>'ناتمام گزارش‌شده'];
    @endphp
    <section class="card" aria-labelledby="appointment-summary">
        <h2 id="appointment-summary">{{ $isClient ? 'روان‌شناس' : 'مراجع' }}: {{ $isClient ? $otherParty->name : \Illuminate\Support\Str::of($otherParty->name)->trim()->before(' ') }}</h2>
        <div class="grid">
            <div><div class="label">زمان</div><div class="value">{{ \App\Support\PersianDate::format($appointment->starts_at) }} · {{ $appointment->starts_at->copy()->timezone(config('app.timezone'))->format('H:i') }} تا {{ $appointment->ends_at->copy()->timezone(config('app.timezone'))->format('H:i') }} · {{ config('app.timezone') }}</div></div>
            <div><div class="label">وضعیت رزرو</div><div class="value">{{ $bookingLabels[$appointment->status] ?? 'نامشخص' }}</div></div>
            <div><div class="label">وضعیت جلسه</div><div class="value">{{ $sessionLabels[$appointment->session_status] ?? 'نامشخص' }}</div></div>
            @if($appointment->status === 'pending_payment')
                <div><div class="label">انقضای رزرو موقت</div><div class="value">{{ $appointment->hold_expires_at ? \App\Support\PersianDate::format($appointment->hold_expires_at).' · '.$appointment->hold_expires_at->copy()->timezone(config('app.timezone'))->format('H:i') : 'نامشخص' }}</div></div>
            @endif
        </div>
        @if($appointment->status === 'confirmed')
            <p><a class="btn" href="{{ route('appointments.meeting', $appointment) }}">آماده‌سازی جلسه</a></p>
        @endif
        @if($isClient && $appointment->status === 'pending_payment' && $appointment->booking_key && $appointment->hold_expires_at?->isFuture())
            <form method="post" action="{{ route('appointments.hold.release', $appointment) }}" onsubmit="return confirm('رزرو موقت پرداخت‌نشده آزاد شود؟')">@csrf<button class="btn" type="submit">آزادکردن رزرو موقت</button></form>
        @endif
        <p class="muted">این صفحه اطلاعات تماس و محتوای پروندهٔ بالینی را نمایش نمی‌دهد.</p>
    </section>

    <section class="card" aria-labelledby="appointment-events">
        <h2 id="appointment-events">تاریخچهٔ رزرو</h2>
        @forelse($appointmentEvents as $event)
            @php($eventDate = \Illuminate\Support\Carbon::parse($event->created_at, config('app.timezone')))
            <p>{{ ['hold_created'=>'رزرو موقت ثبت شد','hold_released'=>'رزرو موقت آزاد شد','hold_expired'=>'مهلت رزرو موقت پایان یافت'][$event->action] ?? 'وضعیت رزرو به‌روزرسانی شد' }} · {{ $event->actor_id === null ? 'سامانه' : ($event->actor_id === $appointment->client_id ? 'مراجع' : ($event->actor_id === $appointment->psychologist_id ? 'مشاور' : 'کاربر مجاز')) }} · {{ \App\Support\PersianDate::format($eventDate) }} {{ $eventDate->copy()->timezone(config('app.timezone'))->format('H:i') }}</p>
        @empty
            <p class="muted">رویدادی برای این نوبت ثبت نشده است؛ نوبت‌های قدیمی ممکن است تاریخچهٔ کامل نداشته باشند.</p>
        @endforelse
        {{ $appointmentEvents->links() }}
    </section>

    @if(!$isClient && $appointment->changeRequests->isNotEmpty())
        <section class="card"><h2>درخواست‌های تغییر یا لغو</h2>
            @foreach($appointment->changeRequests->sortByDesc('id') as $changeRequest)
                <article>
                    <strong>{{ $changeRequest->type === 'cancel' ? 'درخواست لغو' : 'درخواست تغییر زمان' }}</strong>
                    <span class="badge">{{ ['pending'=>'در انتظار بررسی','under_review'=>'در حال بررسی','rejected'=>'ردشده'][$changeRequest->status] ?? 'نامشخص' }}</span>
                    @if($changeRequest->proposed_starts_at)<p>زمان پیشنهادی: {{ $changeRequest->proposed_starts_at->copy()->timezone(config('app.timezone'))->format('Y/m/d · H:i') }}</p>@endif
                    @if($changeRequest->reason)<p>علت: {{ ['client_request'=>'درخواست مراجع','schedule_change'=>'تغییر برنامه','illness'=>'بیماری','technical'=>'مشکل فنی','other'=>'سایر'][$changeRequest->reason] ?? 'سایر' }}</p>@endif
                    @if($changeRequest->review_note)<p>{{ $changeRequest->review_note }}</p>@endif
                    @foreach($changeRequest->events->sortBy('id') as $event)<p class="muted">{{ $event->actor->name }} · {{ ['pending'=>'ثبت درخواست','under_review'=>'شروع بررسی','rejected'=>'رد درخواست'][$event->after_status] ?? 'تغییر وضعیت' }} · {{ $event->created_at->copy()->timezone(config('app.timezone'))->format('Y/m/d H:i') }}</p>@endforeach
                </article>
            @endforeach
        </section>
    @endif

    @if($meetingEvents->isNotEmpty())
        <section class="card"><h2>تاریخچهٔ وضعیت جلسه</h2>
            @foreach($meetingEvents as $event)
                <p>{{ $sessionLabels[$event->after_status] ?? 'وضعیت به‌روزرسانی شد' }} · {{ \Illuminate\Support\Carbon::parse($event->created_at)->timezone(config('app.timezone'))->format('Y/m/d H:i') }}</p>
            @endforeach
            <p class="muted">این تاریخچه، گزارش دستی اختلال/ناتمام را ثبت می‌کند و گواه حضور یا تکمیل جلسه نیست.</p>
        </section>
    @endif
</main></body></html>
