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
        'accepting_clients',
        'pending_biography',
        'biography_revision',
        'biography_review_status',
        'biography_requested_at',
    ];

    protected function casts(): array
    {
        return ['accepting_clients' => 'boolean', 'biography_revision' => 'integer', 'biography_requested_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function specialties(): BelongsToMany
    {
        return $this->belongsToMany(Specialty::class, 'psychologist_specialty', 'psychologist_profile_id', 'specialty_id');
    }

    public function scopeApproved($query)
    {
        return $query->where('verification_status', 'approved');
    }
}
