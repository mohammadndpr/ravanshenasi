<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Referral extends Model
{
    protected $fillable = ['clinical_case_id', 'client_id', 'source_id', 'target_id', 'reason', 'note', 'status', 'consent_version', 'consented_at', 'responded_at'];

    protected function casts(): array
    {
        return ['note' => 'encrypted', 'consented_at' => 'datetime', 'responded_at' => 'datetime'];
    }

    public function clinicalCase(): BelongsTo { return $this->belongsTo(ClinicalCase::class); }
    public function source(): BelongsTo { return $this->belongsTo(User::class, 'source_id'); }
    public function target(): BelongsTo { return $this->belongsTo(User::class, 'target_id'); }
    public function client(): BelongsTo { return $this->belongsTo(User::class, 'client_id'); }
}
