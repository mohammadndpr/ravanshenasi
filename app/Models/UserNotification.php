<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserNotification extends Model
{
    protected $fillable = ['user_id', 'type', 'read_at', 'deduplication_key'];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }
}
