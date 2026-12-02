<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SessionNote extends Model
{
    protected $fillable = ['clinical_case_id', 'appointment_id', 'author_id', 'version', 'status', 'content', 'correction_reason', 'finalized_at'];

    protected function casts(): array
    {
        return ['content' => 'encrypted:array', 'correction_reason' => 'encrypted', 'finalized_at' => 'datetime'];
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }
}
