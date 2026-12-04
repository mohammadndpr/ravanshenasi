<?php

namespace App\Providers\Filament;

use App\Filament\Psychologist\Pages\Dashboard;
use Filament\Panel;
use Filament\Navigation\NavigationItem;
use Filament\Http\Middleware\Authenticate;
use Filament\PanelProvider;

class PsychologistPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default(false)
            ->id('psychologist')
            ->path('psychologist')
            ->renderHook('panels::head.end', fn (): string => '<link rel="stylesheet" href="'.asset('css/psychologist-panel.css').'">')
            ->renderHook('panels::topbar.start', fn (): string => '<a class="counselor-quick-call" href="'.e(route('psychologist.manual-call')).'">تماس دستی</a><a class="counselor-refresh" href="'.e(url()->current()).'">↻ به‌روزرسانی مجدد</a>')
            ->renderHook('panels::topbar.end', fn (): string => '<div class="counselor-topbar-links"><a href="'.e(route('notifications.index')).'" aria-label="اعلان‌ها"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M5 17h14l-2-3V9a5 5 0 0 0-10 0v5zM10 20h4"/></svg></a><a class="counselor-profile-link" href="'.e(route('psychologist.profile-settings')).'">'.e(auth()->user()?->name ?? '').'</a></div>')
            ->renderHook('panels::body.end', fn (): string => '<a class="counselor-settings-tab" href="'.e(route('psychologist.profile-settings')).'" aria-label="تنظیمات پروفایل">⚙</a>')
            ->spa()
            ->login(\App\Filament\Auth\SecureLogin::class)
            ->multiFactorAuthentication([\Filament\Auth\MultiFactor\App\AppAuthentication::make()->recoverable()->codeWindow(1)], isRequired: true)
            ->pages([Dashboard::class])
            ->navigationItems([
                NavigationItem::make('تماس دستی مشاور')->group('VOIP')->icon('heroicon-o-phone')->url(fn (): string => route('psychologist.manual-call')),
                NavigationItem::make('فهرست فاکتورها')->group('فاکتورها')->icon('heroicon-o-document-text')->url(fn (): string => route('psychologist.invoices')),
                NavigationItem::make('استعلام شارژ خط')->group('مراجع')->icon('heroicon-o-magnifying-glass')->url(fn (): string => route('psychologist.credit-lookup')),
                NavigationItem::make('تشکیل پرونده')->group('مراجع')->icon('heroicon-o-document-plus')->url(fn (): string => route('psychologist.case-intake')),
                NavigationItem::make('ثبت نوبت مشاوره')->group('مشاوره')->icon('heroicon-o-calendar')->url(fn (): string => route('psychologist.appointment-intake')),
                NavigationItem::make('لغو نوبت مشاوره')->group('مشاوره')->icon('heroicon-o-x-circle')->url(fn (): string => route('psychologist.appointment-lookup', 'cancel')),
                NavigationItem::make('تغییر نوبت و مشاور')->group('مشاوره')->icon('heroicon-o-arrow-path')->url(fn (): string => route('psychologist.appointment-lookup', 'change')),
                NavigationItem::make('نمایش نوبت‌ها')->group('مشاوره')->icon('heroicon-o-calendar-days')->url(fn (): string => route('appointments.index')),
                NavigationItem::make('تقویم نوبت‌ها')->group('مشاوره')->icon('heroicon-o-calendar')->url(fn (): string => route('psychologist.calendar')),
                NavigationItem::make('برنامهٔ کاری')->group('مشاوره')->icon('heroicon-o-clock')->url(fn (): string => route('psychologist.availability.index')),
                NavigationItem::make('فهرست ارزیابی‌ها')->group('مشاوره')->icon('heroicon-o-clipboard-document-list')->url(fn (): string => route('psychologist.assessments.index')),
                NavigationItem::make('مراجعان من')->group('مراجع')->icon('heroicon-o-users')->url(fn (): string => route('psychologist.clients.index')),
                NavigationItem::make('ارجاع‌های ورودی')->group('مراجع')->icon('heroicon-o-arrow-path')->url(fn (): string => route('psychologist.referrals.index')),
            ])
            ->middleware(['web'])
            ->authMiddleware([Authenticate::class, \App\Http\Middleware\EnsureMfaVerified::class], isPersistent: true)
            ->authGuard('web');
    }
}
