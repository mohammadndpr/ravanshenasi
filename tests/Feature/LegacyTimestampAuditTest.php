<?php

namespace Tests\Feature;

use App\Support\LegacyTimestampInspector;
use DateTimeZone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class LegacyTimestampAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_dst_overlap_and_gap_are_never_guessed(): void
    {
        $inspector = new LegacyTimestampInspector(new DateTimeZone('America/New_York'));
        $this->assertSame(['status' => 'ambiguous', 'utc' => null], $inspector->inspect('2023-11-05 01:30:00'));
        $this->assertSame(['status' => 'nonexistent', 'utc' => null], $inspector->inspect('2023-03-12 02:30:00'));
        $this->assertSame(['status' => 'convertible', 'utc' => '2023-11-05 08:00:00'], $inspector->inspect('2023-11-05 03:00:00'));
        $this->assertSame('invalid', $inspector->inspect('2023-02-31 12:00:00')['status']);
    }

    public function test_audit_requires_timezone_and_does_not_change_records(): void
    {
        DB::table('users')->insert(['name' => 'Private Name', 'email' => 'secret@example.test', 'password' => 'hash', 'role' => 'client', 'is_active' => true, 'created_at' => '2023-11-05 01:30:00', 'updated_at' => null]);
        $this->artisan('timestamps:audit-legacy')->assertFailed();
        $this->artisan('timestamps:audit-legacy', ['--timezone' => 'America/New_York'])
            ->expectsOutputToContain('ambiguous=1')->expectsOutputToContain('No values were changed')->assertFailed();
        Artisan::call('timestamps:audit-legacy', ['--timezone' => 'America/New_York']);
        $this->assertStringNotContainsString('Private Name', Artisan::output());
        $this->assertStringNotContainsString('secret@example.test', Artisan::output());
        $this->assertSame('2023-11-05 01:30:00', DB::table('users')->value('created_at'));
    }
}
