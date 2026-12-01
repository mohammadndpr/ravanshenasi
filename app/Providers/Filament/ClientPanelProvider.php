<?php

namespace App\Providers\Filament;

use App\Filament\Client\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;

class ClientPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default(false)
            ->id('client')
            ->path('client')
            ->spa()
            ->locale('fa')
            ->login()
            ->pages([Dashboard::class])
            ->registration()
            ->authGuard('web');
    }
}
