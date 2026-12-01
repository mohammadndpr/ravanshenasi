<?php

namespace App\Providers\Filament;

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
            ->login()\n            ->pages([Dashboard::class])\n            ->registration()
            ->authGuard('web');
    }
}
