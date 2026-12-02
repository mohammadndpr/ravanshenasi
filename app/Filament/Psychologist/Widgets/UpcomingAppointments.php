<?php

namespace App\Filament\Psychologist\Widgets;

use App\Models\Appointment;
use App\Models\ClinicalCase;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class UpcomingAppointments extends Widget
{
    protected string $view = 'filament.psychologist.widgets.upcoming-appointments';
    protected int|string|array $columnSpan = 'full';

    public function render(): View
    {
        $psychologistId = Auth::id();
        $base = Appointment::query()->where('psychologist_id', $psychologistId)->with('client:id,name');
        $next = (clone $base)->whereIn('status', ['confirmed', 'pending_payment'])
            ->where('ends_at', '>', now())->orderBy('starts_at')->orderBy('id')->first();
        $today = (clone $base)->where('starts_at', '>=', now()->startOfDay())
            ->where('starts_at', '<', now()->startOfDay()->addDay())->orderBy('starts_at')->orderBy('id')->limit(50)->get();
        $caseIds = ClinicalCase::query()->where('psychologist_id', $psychologistId)->where('status', 'open')
            ->whereIn('client_id', $today->pluck('client_id')->push($next?->client_id)->filter()->unique())->pluck('id', 'client_id');
        return view($this->view, compact('next', 'today', 'caseIds'));
    }
}
