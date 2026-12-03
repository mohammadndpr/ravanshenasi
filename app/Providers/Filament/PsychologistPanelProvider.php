<?php

namespace App\Providers\Filament;

use App\Filament\Psychologist\Pages\Dashboard;
use Filament\Panel;
use Filament\Http\Middleware\Authenticate;
use Filament\PanelProvider;

class PsychologistPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default(false)
            ->id('psychologist')
            ->path('psychologist')
            ->renderHook('panels::head.end', fn (): string => '<link rel="stylesheet" href="'.asset('css/psychologist-panel.css').'">')
            ->spa()
            ->login(\App\Filament\Auth\SecureLogin::class)
            ->multiFactorAuthentication([\Filament\Auth\MultiFactor\App\AppAuthentication::make()->recoverable()->codeWindow(1)], isRequired: true)
            ->pages([Dashboard::class])
            ->middleware(['web'])
            ->authMiddleware([Authenticate::class, \App\Http\Middleware\EnsureMfaVerified::class], isPersistent: true)
            ->authGuard('web');
    }
}
