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
            ->renderHook('panels::topbar.start', fn (): string => '<a class="counselor-refresh" href="'.e(url()->current()).'">↻ به‌روزرسانی مجدد</a>')
            ->renderHook('panels::body.end', fn (): string => '<a class="counselor-settings-tab" href="'.e(route('psychologist.profile-settings')).'" aria-label="تنظیمات پروفایل">⚙</a>')
            ->spa()
            ->login(\App\Filament\Auth\SecureLogin::class)
            ->multiFactorAuthentication([\Filament\Auth\MultiFactor\App\AppAuthentication::make()->recoverable()->codeWindow(1)], isRequired: true)
            ->pages([Dashboard::class])
            ->navigationItems([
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
