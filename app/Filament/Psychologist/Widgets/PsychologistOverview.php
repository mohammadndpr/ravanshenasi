<?php

namespace App\Filament\Psychologist\Widgets;

use App\Models\Appointment;
use App\Models\AssessmentAssignment;
use App\Models\AppointmentChangeRequest;
use App\Models\Referral;
use App\Models\SessionNote;
use App\Models\UserNotification;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

class PsychologistOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $psychologistId = Auth::id();
        $today = Appointment::query()->where('psychologist_id', $psychologistId)
            ->where('starts_at', '>=', now()->startOfDay())->where('starts_at', '<', now()->startOfDay()->addDay());
        $drafts = SessionNote::query()->where('author_id', $psychologistId)->where('status', 'draft')
            ->whereHas('appointment', fn ($query) => $query->where('psychologist_id', $psychologistId))
            ->whereIn('clinical_case_id', fn ($query) => $query->select('id')->from('clinical_cases')->where('psychologist_id', $psychologistId)->where('status', 'open'));
        $changes = AppointmentChangeRequest::query()->where('requested_by', $psychologistId)->whereIn('status', ['pending', 'under_review']);

        return [
            Stat::make('نوبت‌های امروز', (clone $today)->count())->url(route('psychologist.calendar')),
            Stat::make('جلسات تکمیل‌شدهٔ امروز', (clone $today)->where('session_status', 'completed')->count()),
            Stat::make('نوبت‌های در انتظار امروز', (clone $today)->whereIn('status', ['confirmed', 'pending_payment'])->where('session_status', 'not_started')->count()),
            Stat::make('نوبت‌های لغوشدهٔ امروز', (clone $today)->where('status', 'cancelled')->count()),
            Stat::make('پیش‌نویس‌های یادداشت', $drafts->count())->url(route('psychologist.clients.index')),
            Stat::make('درخواست‌های نوبت باز', $changes->count())->url(route('appointments.index')),
            Stat::make('ارجاع‌های ورودی', Referral::where('target_id', $psychologistId)->where('status', 'pending')->count())->url(route('psychologist.referrals.index')),
            Stat::make('ارزیابی‌های دریافتی', AssessmentAssignment::where('status', 'submitted')->whereHas('clinicalCase', fn ($query) => $query->where('psychologist_id', $psychologistId)->where('status', 'open'))->count())->url(route('psychologist.assessments.index')),
            Stat::make('اعلان‌های خوانده‌نشده', UserNotification::where('user_id', $psychologistId)->whereNull('read_at')->count())->url(route('notifications.index')),
        ];
    }
}
