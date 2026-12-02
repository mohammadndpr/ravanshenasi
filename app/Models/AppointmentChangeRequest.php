<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AppointmentChangeRequest extends Model
{
    protected $fillable = ['appointment_id', 'requested_by', 'type', 'reason', 'explanation', 'status', 'proposed_starts_at', 'reviewed_by', 'review_note', 'reviewed_at'];

    protected function casts(): array
    {
        return ['proposed_starts_at' => 'datetime', 'reviewed_at' => 'datetime', 'explanation' => 'encrypted', 'review_note' => 'encrypted'];
    }

    public function appointment(): BelongsTo { return $this->belongsTo(Appointment::class); }
    public function requester(): BelongsTo { return $this->belongsTo(User::class, 'requested_by'); }
    public function events(): HasMany { return $this->hasMany(AppointmentChangeEvent::class); }
}
