<?php

namespace App\Filament\Psychologist\Widgets;

use App\Models\Appointment;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

class PsychologistOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $appointments = Appointment::where('psychologist_id', Auth::id());

        return [
            Stat::make('نوبت‌های آینده', (clone $appointments)->where('starts_at', '>=', now())->whereIn('status', ['confirmed', 'pending_payment'])->count()),
            Stat::make('جلسات برگزارشده', (clone $appointments)->where('status', 'completed')->count()),
            Stat::make('درآمد ناخالص ثبت‌شده', number_format((clone $appointments)->whereIn('status', ['confirmed', 'completed'])->sum('price')).' تومان'),
        ];
    }
}
