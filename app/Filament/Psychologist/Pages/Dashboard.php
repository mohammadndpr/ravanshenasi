<?php

namespace App\Filament\Psychologist\Pages;

use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected function getHeaderWidgets(): array
    {
        return [
            \App\Filament\Psychologist\Widgets\PsychologistOverview::class,
            \App\Filament\Psychologist\Widgets\UpcomingAppointments::class,
        ];
    }
}
