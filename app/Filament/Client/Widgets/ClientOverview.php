<?php

namespace App\Filament\Client\Widgets;

use App\Models\Appointment;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

class ClientOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $appointments = Appointment::where('client_id', Auth::id());

        return [
            Stat::make('اعلان‌های خوانده‌نشده', \App\Models\UserNotification::where('user_id', auth()->id())->whereNull('read_at')->count())->url(route('notifications.index')),
            Stat::make('نوبت‌های پیش‌رو', (clone $appointments)->where('starts_at', '>=', now())->whereIn('status', ['confirmed', 'pending_payment'])->count()),
            Stat::make('جلسات برگزارشده', (clone $appointments)->where('status', 'completed')->count()),
            Stat::make('همهٔ نوبت‌ها', $appointments->count()),
            Stat::make('فرم‌های در انتظار', \App\Models\AssessmentAssignment::where('status', 'pending')->whereHas('clinicalCase', fn ($query) => $query->where('client_id', Auth::id()))->count())->url(route('client.assessments.index')),
            Stat::make('درخواست رضایت پرونده', \App\Models\ClinicalCase::where('client_id', Auth::id())->where('status', 'awaiting_consent')->count())->url(route('client.clinical-consents.index')),
            Stat::make('درخواست‌های ارجاع', \App\Models\Referral::where('client_id', Auth::id())->where('status', 'awaiting_consent')->count())->url(route('client.referrals.index')),
        ];
    }
}
