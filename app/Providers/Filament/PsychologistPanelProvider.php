<?php

namespace App\Providers\Filament;

use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;

class PsychologistPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default(false)
            ->id('psychologist')
            ->path('psychologist')
            ->spa()
            ->locale('fa')
            ->login()
            ->pages([Dashboard::class])
            ->authGuard('web');
    }
}
