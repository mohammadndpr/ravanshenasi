<?php

/**
 * Run only against an isolated, migrated MySQL/MariaDB test database:
 * APP_ENV=testing DB_DATABASE=test_... php tests/Integration/concurrent_holds.php
 */
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Appointment;
use App\Models\User;
use App\Services\AppointmentBookingService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

$database = DB::connection()->getDatabaseName();
if (! app()->environment('testing') || DB::connection()->getDriverName() !== 'mysql'
    || ! preg_match('/^test_[a-zA-Z0-9_]+$/D', $database)) {
    fwrite(STDERR, "Refusing to run: use APP_ENV=testing and an isolated MySQL database named test_*.\n");
    exit(2);
}

if (($argv[1] ?? null) === 'worker') {
    $directory = $argv[2];
    $worker = (int) $argv[3];
    $fixture = json_decode(file_get_contents($directory.'/fixture.json'), true, flags: JSON_THROW_ON_ERROR);
    $client = User::findOrFail($fixture['clients'][$worker]);
    touch($directory.'/ready'.$worker);
    $deadline = microtime(true) + 10;
    while ((! file_exists($directory.'/ready0') || ! file_exists($directory.'/ready1')) && microtime(true) < $deadline) {
        usleep(10000);
        clearstatcache();
    }
    if (! file_exists($directory.'/ready0') || ! file_exists($directory.'/ready1')) {
        fwrite(STDERR, "Worker synchronization timed out.\n");
        exit(2);
    }
    try {
        app(AppointmentBookingService::class)->hold($client, $fixture['psychologist'], Carbon::parse($fixture['start']), (string) Str::uuid());
        echo "created\n";
    } catch (ValidationException $exception) {
        if (($exception->errors()['starts_at'][0] ?? null) !== 'این زمان قبلاً رزرو شده یا موقتاً نگه داشته شده است.') {
            fwrite(STDERR, "Worker failed for a reason other than the slot conflict.\n");
            exit(2);
        }
        echo "rejected\n";
    }
    exit(0);
}

$tag = bin2hex(random_bytes(8));
$psychologist = User::create(['name' => 'Test counselor', 'email' => "psych-$tag@example.test", 'password' => Str::random(24), 'role' => 'psychologist', 'is_active' => true]);
$first = User::create(['name' => 'Test client A', 'email' => "first-$tag@example.test", 'password' => Str::random(24), 'role' => 'client', 'is_active' => true]);
$second = User::create(['name' => 'Test client B', 'email' => "second-$tag@example.test", 'password' => Str::random(24), 'role' => 'client', 'is_active' => true]);
$psychologist->psychologistProfile()->create(['verification_status' => 'approved', 'session_price' => 1000, 'session_duration_minutes' => 50]);
$start = now()->addDays(2)->startOfDay()->addHours(10);
$psychologist->availabilities()->create(['weekday' => $start->dayOfWeek, 'starts_at' => '09:00', 'ends_at' => '12:00', 'is_active' => true]);
$directory = sys_get_temp_dir().'/booking-race-'.$tag;
if (! mkdir($directory, 0700)) {
    throw new RuntimeException('Cannot create temporary test directory.');
}
file_put_contents($directory.'/fixture.json', json_encode(['psychologist' => $psychologist->id, 'clients' => [$first->id, $second->id], 'start' => $start->format('Y-m-d H:i:s')], JSON_THROW_ON_ERROR));
$processes = [];
try {
    for ($i = 0; $i < 2; $i++) {
        $process = proc_open([PHP_BINARY, __FILE__, 'worker', $directory, (string) $i], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        if (! is_resource($process)) {
            throw new RuntimeException('Unable to start a test worker.');
        }
        fclose($pipes[0]);
        $processes[] = [$process, $pipes];
    }
    $results = [];
    foreach ($processes as [$process, $pipes]) {
        $results[] = trim(stream_get_contents($pipes[1]));
        $error = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        if (proc_close($process) !== 0 || $error !== '') {
            throw new RuntimeException('Worker failed: '.$error);
        }
    }
    sort($results);
    $count = Appointment::query()->where('psychologist_id', $psychologist->id)->where('status', 'pending_payment')->count();
    if ($results !== ['created', 'rejected'] || $count !== 1) {
        throw new RuntimeException('Expected exactly one successful hold and one conflict rejection.');
    }
    echo "PASS: one hold created, one rejected, one active hold in MySQL/MariaDB.\n";
} finally {
    foreach (glob($directory.'/*') ?: [] as $file) {
        unlink($file);
    }
    rmdir($directory);
}
