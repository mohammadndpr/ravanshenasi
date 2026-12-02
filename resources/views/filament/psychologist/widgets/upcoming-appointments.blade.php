<x-filament-widgets::widget>
    <x-filament::section heading="برنامهٔ مشاور" description="{{ \App\Support\PersianDate::format(now()) }} — {{ config('app.timezone') }}">
        <div dir="rtl">
            <h2 style="font-weight:700;margin-bottom:.75rem">نوبت بعدی</h2>
            @if($next)
                <div style="padding:1rem;border:1px solid #d1d5db;border-radius:.75rem">
                    <p><strong>{{ \App\Support\PersianDate::format($next->starts_at) }}، {{ $next->starts_at->format('H:i') }}</strong> — {{ $next->starts_at->isFuture() ? $next->starts_at->diffForHumans() : 'در بازهٔ جلسه' }}</p>
                    <p>مراجع: {{ \Illuminate\Support\Str::of($next->client->name)->trim()->before(' ') }} — وضعیت نوبت: {{ $next->status === 'confirmed' ? 'تأییدشده' : 'در انتظار پرداخت' }}</p>
                    <p>آمادگی نوبت: {{ $next->status === 'confirmed' ? 'رزرو تأییدشده' : 'نیازمند پیگیری پرداخت' }}</p>
                    <p style="display:flex;gap:1rem;flex-wrap:wrap;margin-top:.75rem"><a href="{{ route('appointments.index') }}" style="color:#2563eb">مشاهدهٔ نوبت</a>@if($next->status === 'confirmed')<a href="{{ route('appointments.meeting', $next) }}" style="color:#2563eb">آماده‌سازی جلسه</a>@endif @if($caseIds->has($next->client_id))<a href="{{ route('psychologist.cases.show', $caseIds[$next->client_id]) }}" style="color:#2563eb">پروندهٔ مجاز</a>@endif</p>
                </div>
            @else<p>نوبت پیش رویی ندارید. <a href="{{ route('psychologist.availability.index') }}" style="color:#2563eb">برنامهٔ کاری را تنظیم کنید</a>.</p>@endif
            <h2 style="font-weight:700;margin:1.5rem 0 .75rem">برنامهٔ امروز</h2>
            @forelse($today as $appointment)
                <div style="display:flex;justify-content:space-between;gap:1rem;padding:.75rem 0;border-bottom:1px solid #e5e7eb;flex-wrap:wrap">
                    <span>{{ $appointment->starts_at->format('H:i') }} — {{ \Illuminate\Support\Str::of($appointment->client->name)->trim()->before(' ') }}</span>
                    <span>نوبت: {{ ['pending_payment'=>'در انتظار پرداخت','confirmed'=>'تأییدشده','completed'=>'تکمیل‌شده','cancelled'=>'لغوشده','expired'=>'منقضی‌شده'][$appointment->status] ?? 'نامشخص' }}؛ جلسه: {{ ['not_started'=>'شروع‌نشده','technical_issue'=>'اختلال فنی گزارش‌شده','incomplete'=>'ناتمام','completed'=>'تکمیل‌شده'][$appointment->session_status] ?? 'نامشخص' }}</span>
                </div>
            @empty<p>برای امروز نوبتی ثبت نشده است.</p>@endforelse
            <nav aria-label="دسترسی سریع" style="display:flex;gap:1rem;margin-top:1.5rem;flex-wrap:wrap"><a href="{{ route('psychologist.calendar') }}" style="color:#2563eb">تقویم من</a><a href="{{ route('psychologist.availability.index') }}" style="color:#2563eb">ساعات کاری و مرخصی</a><a href="{{ route('psychologist.clients.index') }}" style="color:#2563eb">مراجعان من</a><a href="{{ route('psychologist.referrals.index') }}" style="color:#2563eb">ارجاع‌های ورودی</a><a href="{{ route('psychologist.profile-settings') }}" style="color:#2563eb">پروفایل و پذیرش</a></nav>
            <p style="margin-top:1rem">گزارش سهم و تسویه پس از تعیین سیاست مالی مرکز در دسترس خواهد بود.</p>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
