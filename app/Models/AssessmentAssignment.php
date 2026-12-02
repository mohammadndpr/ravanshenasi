<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessmentAssignment extends Model
{
    protected $fillable = ['assessment_template_id', 'clinical_case_id', 'assigned_by', 'status', 'consent_version', 'consented_at', 'withdrawn_at', 'submitted_at', 'responses'];
    protected function casts(): array { return ['responses' => 'encrypted:array', 'consented_at' => 'datetime', 'withdrawn_at' => 'datetime', 'submitted_at' => 'datetime']; }
    public function template(): BelongsTo { return $this->belongsTo(AssessmentTemplate::class, 'assessment_template_id'); }
    public function clinicalCase(): BelongsTo { return $this->belongsTo(ClinicalCase::class); }
}
