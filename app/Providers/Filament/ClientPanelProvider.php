<?php

namespace App\Providers\Filament;

use App\Filament\Client\Pages\Dashboard;
use Filament\Panel;
use Filament\Http\Middleware\Authenticate;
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
            ->login()
            ->pages([Dashboard::class])
            ->registration()
            ->middleware(['web'])
            ->authMiddleware([Authenticate::class], isPersistent: true)
            ->authGuard('web');
    }
}
