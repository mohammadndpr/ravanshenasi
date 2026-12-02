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
            Stat::make('اعلان‌های خوانده‌نشده', \App\Models\UserNotification::where('user_id', auth()->id())->whereNull('read_at')->count())->url(route('notifications.index')),
            Stat::make('کاربران سامانه', User::count()),
            Stat::make('در انتظار تأیید', PsychologistProfile::where('verification_status', 'pending')->count()),
            Stat::make('نوبت‌های ثبت‌شده', Appointment::count()),
            Stat::make('درخواست‌های نوبت', \App\Models\AppointmentChangeRequest::whereIn('status', ['pending', 'under_review'])->count())->url(route('admin.appointment-change-requests.index')),
            Stat::make('معرفی‌های در انتظار بررسی', PsychologistProfile::whereNotNull('pending_biography')->count())->url(route('admin.biography-reviews.index')),
            Stat::make('فرم‌های ارزیابی', 'مدیریت')->url(route('admin.assessments.index')),
            Stat::make('انتساب پرونده', 'مدیریت')->url(route('admin.clinical-assignments.index')),
        ];
    }
}
