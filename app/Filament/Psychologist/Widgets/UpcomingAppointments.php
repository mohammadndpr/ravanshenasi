<?php

namespace App\Filament\Psychologist\Widgets;

use App\Models\Appointment;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class UpcomingAppointments extends Widget
{
    protected string $view = 'filament.psychologist.widgets.upcoming-appointments';

    protected int|string|array $columnSpan = 'full';

    public function render(): View
    {
        return view($this->view, [
            'appointments' => Appointment::query()
                ->where('psychologist_id', Auth::id())
                ->where('starts_at', '>=', now())
                ->whereIn('status', ['confirmed', 'pending_payment'])
                ->orderBy('starts_at')
                ->limit(5)
                ->get(['id', 'starts_at', 'status']),
        ]);
    }
}
