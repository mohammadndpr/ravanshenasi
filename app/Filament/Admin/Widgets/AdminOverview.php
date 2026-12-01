<?php

namespace App\Filament\Admin\Widgets;

use App\Models\Appointment;
use App\Models\PsychologistProfile;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AdminOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make('کاربران سامانه', User::count()),
            Stat::make('در انتظار تأیید', PsychologistProfile::where('verification_status', 'pending')->count()),
            Stat::make('نوبت‌های ثبت‌شده', Appointment::count()),
        ];
    }
}
