<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class NotificationPreference extends Model
{
    protected $fillable = ['user_id', 'reminders_enabled', 'quiet_start', 'quiet_end'];
    protected function casts(): array { return ['reminders_enabled' => 'boolean']; }

    public function isQuietAt(Carbon $instant): bool
    {
        if (! $this->quiet_start || ! $this->quiet_end) {
            return false;
        }
        $time = $instant->copy()->timezone(config('app.timezone'))->format('H:i');
        return $this->quiet_start < $this->quiet_end
            ? $time >= $this->quiet_start && $time < $this->quiet_end
            : $time >= $this->quiet_start || $time < $this->quiet_end;
    }
}
