<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MeetingConsent extends Model
{
    protected $fillable = ['appointment_id', 'user_id', 'version', 'decision'];
}
