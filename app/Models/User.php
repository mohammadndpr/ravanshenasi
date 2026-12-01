<?php

namespace App\Models;

use Bavix\Wallet\Interfaces\Wallet;
use Bavix\Wallet\Traits\HasWallet;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;\nuse Illuminate\Database\Eloquent\Relations\HasMany;\nuse Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements FilamentUser, Wallet
{
    use HasFactory, HasWallet, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'role',
        'is_active',
        'password',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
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

    public function psychologistProfile(): HasOne\n    {\n        return $this->hasOne(PsychologistProfile::class);\n    }\n\n    public function availabilities(): HasMany\n    {\n        return $this->hasMany(PsychologistAvailability::class, 'psychologist_id');\n    }\n\n    public function isAdministrator(): bool
    {
        return $this->role === 'admin';
    }

    public function isPsychologist(): bool
    {
        return $this->role === 'psychologist';
    }
}
