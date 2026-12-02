<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PsychologistAvailability extends Model
{
    protected $fillable = ['psychologist_id', 'weekday', 'starts_at', 'ends_at', 'valid_from', 'valid_until', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'weekday' => 'integer', 'valid_from' => 'date', 'valid_until' => 'date'];
    }

    public function psychologist(): BelongsTo
    {
        return $this->belongsTo(User::class, 'psychologist_id');
    }
}
