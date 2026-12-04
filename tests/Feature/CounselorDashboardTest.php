<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\ClinicalCase;
use App\Models\SessionNote;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Livewire\Livewire;

class CounselorDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, string $email, string $name): User
    {
        return User::create(['name' => $name, 'email' => $email, 'password' => 'password123', 'role' => $role, 'is_active' => true]);
    }

    public function test_dashboard_shows_only_own_daily_work_and_minimal_client_name(): void
    {
        Carbon::setTestNow(Carbon::parse('2025-03-21 09:00:00', config('app.timezone')));
        $psychologist = $this->user('psychologist', 'one@example.test', 'مشاور اول');
        $other = $this->user('psychologist', 'two@example.test', 'مشاور دوم');
        $client = $this->user('client', 'client@example.test', 'سارا محرمانه');
        $otherClient = $this->user('client', 'private@example.test', 'نیلوفر پنهانی');
        $appointment = Appointment::create(['psychologist_id' => $psychologist->id, 'client_id' => $client->id, 'starts_at' => now()->addHour(), 'ends_at' => now()->addHours(2), 'status' => 'confirmed', 'price' => 99999, 'currency' => 'IRT']);
        Appointment::create(['psychologist_id' => $other->id, 'client_id' => $otherClient->id, 'starts_at' => now()->addMinutes(30), 'ends_at' => now()->addHour(), 'status' => 'confirmed', 'price' => 55555, 'currency' => 'IRT']);
        $case = ClinicalCase::create(['client_id' => $client->id, 'psychologist_id' => $psychologist->id, 'status' => 'open']);
        SessionNote::create(['clinical_case_id' => $case->id, 'appointment_id' => $appointment->id, 'author_id' => $psychologist->id, 'version' => 1, 'status' => 'draft', 'content' => ['focus' => 'متن محرمانه']]);
        Livewire::withoutLazyLoading();
        $this->actingAs($psychologist)->get('/psychologist')->assertOk()->assertSee('نوبت بعدی')->assertSee('برنامهٔ امروز')
            ->assertSee('به‌روزرسانی مجدد')->assertSee('تنظیمات پروفایل')->assertSee('psychologist-panel.css')
            ->assertSee(route('notifications.index'))->assertSee(route('psychologist.profile-settings'))->assertSee('مشاور اول')
            ->assertSee('1404/01/01')->assertSee('سارا')->assertDontSee('محرمانه')->assertDontSee('نیلوفر')->assertDontSee('متن محرمانه')
            ->assertDontSee('99,999')->assertSee('پیش‌نویس‌های یادداشت')->assertSee(route('psychologist.cases.show', $case));
        Carbon::setTestNow();
    }
}
