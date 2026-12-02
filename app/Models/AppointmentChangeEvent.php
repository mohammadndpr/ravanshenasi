<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppointmentChangeEvent extends Model
{
    public $timestamps = false;
    protected $fillable = ['appointment_change_request_id', 'actor_id', 'before_status', 'after_status', 'created_at'];
    protected function casts(): array { return ['created_at' => 'datetime']; }
    public function actor(): BelongsTo { return $this->belongsTo(User::class, 'actor_id'); }
}
