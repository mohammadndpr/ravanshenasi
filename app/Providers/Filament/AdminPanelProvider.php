<?php

namespace App\Providers\Filament;

use App\Filament\Admin\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default(true)
            ->id('admin')
            ->path('admin')
            ->spa()
            ->locale('fa')
            ->login()
            ->pages([Dashboard::class])
            ->authGuard('web');
    }
}
