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
            Stat::make('نوبت‌های پیش‌رو', (clone $appointments)->where('starts_at', '>=', now())->whereIn('status', ['confirmed', 'pending_payment'])->count()),
            Stat::make('جلسات برگزارشده', (clone $appointments)->where('status', 'completed')->count()),
            Stat::make('همهٔ نوبت‌ها', $appointments->count()),
        ];
    }
}
