<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\User;
use App\Support\PersianDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class PersianCalendarTest extends TestCase
{
    use RefreshDatabase;

    public function test_persian_date_conversion_and_invalid_day(): void
    {
        $date = PersianDate::parse('۱۴۰۴/۰۱/۰۱');
        $this->assertSame('2025-03-21 00:00', $date->format('Y-m-d H:i'));
        $this->assertSame('1404/01/01', PersianDate::format($date));
        $this->assertSame('2025-04-21', PersianDate::nextMonthStart($date)->format('Y-m-d'));
        $this->expectException(InvalidArgumentException::class);
        PersianDate::parse('1404/07/31');
    }

    public function test_calendar_is_scoped_and_respects_persian_month_boundary(): void
    {
        $one = User::create(['name' => 'First', 'email' => 'one@example.test', 'password' => 'password123', 'role' => 'psychologist', 'is_active' => true]);
        $two = User::create(['name' => 'Second', 'email' => 'two@example.test', 'password' => 'password123', 'role' => 'psychologist', 'is_active' => true]);
        $client = User::create(['name' => 'Visible Person', 'email' => 'client@example.test', 'password' => 'password123', 'role' => 'client', 'is_active' => true]);
        $private = User::create(['name' => 'Hidden Person', 'email' => 'private@example.test', 'password' => 'password123', 'role' => 'client', 'is_active' => true]);
        foreach ([[$one, $client, '2025-03-21 10:00:00'], [$two, $private, '2025-03-21 11:00:00'], [$one, $private, '2025-04-21 10:00:00']] as [$psychologist, $person, $time]) {
            Appointment::create(['psychologist_id' => $psychologist->id, 'client_id' => $person->id, 'starts_at' => $time, 'ends_at' => date('Y-m-d H:i:s', strtotime($time.' +50 minutes')), 'status' => 'confirmed', 'price' => 1000, 'currency' => 'IRT']);
        }
        $this->actingAs($one)->get(route('psychologist.calendar', ['date' => '1404/01/01', 'view' => 'month']))
            ->assertOk()->assertSee('Visible')->assertDontSee('Hidden')->assertSee('1404/02/01')
            ->assertSee('انتخاب 1404/01/01')->assertSee('aria-current="date"', false);
        $this->actingAs($one)->get(route('appointments.index', ['from' => '1404/01/01', 'until' => '1404/01/01']))
            ->assertOk()->assertSee('Visible Person')->assertDontSee('Hidden Person')->assertSee('1404/01/01');
        $appointment = Appointment::where('psychologist_id', $one->id)->orderBy('starts_at')->firstOrFail();
        $this->get(route('appointments.show', $appointment))->assertOk()->assertSee('1404/01/01')->assertSee(config('app.timezone'));
        $this->actingAs($client)->get(route('psychologist.calendar'))->assertForbidden();
        $this->actingAs($one)->get(route('psychologist.calendar', ['date' => '1404/07/31']))->assertSessionHasErrors('date');
    }
}
