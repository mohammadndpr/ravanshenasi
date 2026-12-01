<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class PsychologistProfile extends Model
{
    protected $fillable = [
        'user_id',
        'biography',
        'license_number',
        'verification_status',
        'session_duration_minutes',
        'session_price',
        'currency',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function specialties(): BelongsToMany
    {
        return $this->belongsToMany(Specialty::class);
    }

    public function scopeApproved($query)
    {
        return $query->where('verification_status', 'approved');
    }
}
