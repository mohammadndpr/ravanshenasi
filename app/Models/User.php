<?php

namespace App\Models;

use Bavix\Wallet\Interfaces\Wallet;
use Bavix\Wallet\Traits\HasWallet;
use Filament\Models\Contracts\FilamentUser;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthentication;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthenticationRecovery;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements FilamentUser, Wallet, HasAppAuthentication, HasAppAuthenticationRecovery
{
    use HasFactory, HasWallet, Notifiable, InteractsWithAppAuthentication, InteractsWithAppAuthenticationRecovery;

    protected $fillable = ['name', 'email', 'phone', 'role', 'is_active', 'password'];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed', 'is_active' => 'boolean'];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active && match ($panel->getId()) {
            'admin' => $this->role === 'admin',
            'psychologist' => $this->role === 'psychologist',
            'client' => $this->role === 'client',
            default => false,
        };
    }

    public function notificationPreference(): HasOne
    {
        return $this->hasOne(NotificationPreference::class);
    }

    public function psychologistProfile(): HasOne
    {
        return $this->hasOne(PsychologistProfile::class);
    }

    public function availabilities(): HasMany
    {
        return $this->hasMany(PsychologistAvailability::class, 'psychologist_id');
    }

    public function isAdministrator(): bool
    {
        return $this->role === 'admin';
    }

    public function isPsychologist(): bool
    {
        return $this->role === 'psychologist';
    }
}
