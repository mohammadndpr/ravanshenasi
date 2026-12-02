<?php

namespace App\Console\Commands;

use App\Support\LegacyTimestampInspector;
use DateTimeZone;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AuditLegacyTimestamps extends Command
{
    protected $signature = 'timestamps:audit-legacy {--timezone= : Explicit IANA timezone used by legacy records}';
    protected $description = 'Read-only count of convertible, ambiguous, nonexistent and invalid legacy wall-clock timestamps';

    private const TABLES = [
        'users' => ['email_verified_at', 'created_at', 'updated_at'],
        'specialties' => ['created_at', 'updated_at'],
        'psychologist_profiles' => ['biography_requested_at', 'created_at', 'updated_at'],
        'psychologist_availabilities' => ['created_at', 'updated_at'],
        'appointments' => ['starts_at', 'ends_at', 'hold_expires_at', 'created_at', 'updated_at'],
        'availability_exceptions' => ['starts_at', 'ends_at', 'created_at', 'updated_at'],
        'appointment_change_requests' => ['proposed_starts_at', 'reviewed_at', 'created_at', 'updated_at'],
        'appointment_change_events' => ['created_at'],
        'clinical_cases' => ['created_at', 'updated_at'],
        'session_notes' => ['finalized_at', 'created_at', 'updated_at'],
        'referrals' => ['consented_at', 'responded_at', 'created_at', 'updated_at'],
        'assessment_templates' => ['created_at', 'updated_at'],
        'assessment_assignments' => ['consented_at', 'withdrawn_at', 'submitted_at', 'created_at', 'updated_at'],
        'meeting_consents' => ['created_at', 'updated_at'],
        'meeting_events' => ['created_at'],
        'appointment_events' => ['created_at'],
        'audit_logs' => ['created_at'],
        'user_notifications' => ['read_at', 'created_at', 'updated_at'],
        'notification_preferences' => ['created_at', 'updated_at'],
        'wallets' => ['created_at', 'updated_at'],
        'transactions' => ['created_at', 'updated_at'],
        'transfers' => ['created_at', 'updated_at'],
        'password_reset_tokens' => ['created_at'],
    ];

    public function handle(): int
    {
        $timezone = $this->option('timezone');
        if (! is_string($timezone) || ! in_array($timezone, DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC), true)) {
            $this->error('Specify the actual legacy IANA timezone using --timezone; it cannot be inferred.');
            return self::FAILURE;
        }
        $inspector = new LegacyTimestampInspector(new DateTimeZone($timezone));
        $totals = ['convertible' => 0, 'ambiguous' => 0, 'nonexistent' => 0, 'invalid' => 0];
        $this->line('Read-only audit; counts only, no patient records or timestamp values are displayed.');
        if (DB::connection()->getDriverName() === 'mysql') {
            $this->warn('MySQL TIMESTAMP values depend on the session timezone; verify connection and server timezone behavior separately before any conversion.');
        }
        foreach (self::TABLES as $table => $candidates) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            $columns = array_values(array_intersect($candidates, Schema::getColumnListing($table)));
            if (! $columns) {
                continue;
            }
            $counts = ['convertible' => 0, 'ambiguous' => 0, 'nonexistent' => 0, 'invalid' => 0];
            foreach (DB::table($table)->select($columns)->cursor() as $row) {
                foreach ($columns as $column) {
                    $value = $row->{$column};
                    if ($value === null) {
                        continue;
                    }
                    $result = $inspector->inspect((string) $value);
                    $counts[$result['status']]++;
                    $totals[$result['status']]++;
                }
            }
            $this->line($table.': convertible='.$counts['convertible'].' ambiguous='.$counts['ambiguous'].' nonexistent='.$counts['nonexistent'].' invalid='.$counts['invalid']);
        }
        $this->line('Total: convertible='.$totals['convertible'].' ambiguous='.$totals['ambiguous'].' nonexistent='.$totals['nonexistent'].' invalid='.$totals['invalid']);
        $this->line('No values were changed; review legacy timezone assumptions and back up data before planning a migration.');
        return ($totals['ambiguous'] || $totals['nonexistent'] || $totals['invalid']) ? self::FAILURE : self::SUCCESS;
    }
}
