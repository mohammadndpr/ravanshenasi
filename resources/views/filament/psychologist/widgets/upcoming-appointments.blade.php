<x-filament-widgets::widget>
    <x-filament::section heading="نوبت‌های پیش رو" description="پنج نوبت آینده شما">
        <div dir="rtl">
            @forelse ($appointments as $appointment)
                <div style="display:flex;justify-content:space-between;gap:1rem;padding:1rem 0;border-bottom:1px solid #e5e7eb;flex-wrap:wrap">
                    <span>{{ $appointment->starts_at->timezone(config('app.timezone'))->format('Y/m/d H:i') }}</span>
                    <span>{{ $appointment->status === 'confirmed' ? 'تأیید شده' : 'در انتظار پرداخت' }}</span>
                    <a href="{{ route('appointments.index') }}" style="color:#2563eb">مشاهده نوبت‌ها</a>
                </div>
            @empty
                <p>در حال حاضر نوبت پیش رویی ندارید.</p>
            @endforelse
            <div style="margin-top:1rem"><a href="{{ route('psychologist.availability.index') }}" style="color:#2563eb">مدیریت ساعات کاری</a></div>
            <div style="margin-top:1rem"><a href="{{ route('psychologist.clients.index') }}" style="color:#2563eb">مراجعان من</a></div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
