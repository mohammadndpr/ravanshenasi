<?php

namespace App\Providers\Filament;

use App\Filament\Admin\Pages\Dashboard;
use Filament\Panel;
use Filament\Http\Middleware\Authenticate;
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
            ->login(\App\Filament\Auth\SecureLogin::class)
            ->multiFactorAuthentication([\Filament\Auth\MultiFactor\App\AppAuthentication::make()->recoverable()->codeWindow(1)], isRequired: true)
            ->pages([Dashboard::class])
            ->middleware(['web'])
            ->authMiddleware([Authenticate::class, \App\Http\Middleware\EnsureMfaVerified::class], isPersistent: true)
            ->authGuard('web');
    }
}
