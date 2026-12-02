<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssessmentTemplate extends Model
{
    protected $fillable = ['title', 'purpose', 'questions', 'created_by'];
    protected function casts(): array { return ['questions' => 'array']; }
}
