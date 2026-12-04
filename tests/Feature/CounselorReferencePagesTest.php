<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\ClinicalCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CounselorReferencePagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_reference_pages_require_an_active_counselor(): void
    {
        $counselor = User::create(['name' => 'Counselor', 'email' => 'counselor-pages@example.test', 'password' => 'password123', 'role' => 'psychologist', 'is_active' => true]);
        $client = User::create(['name' => 'Client', 'email' => 'client-pages@example.test', 'password' => 'password123', 'role' => 'client', 'is_active' => true]);
        $urls = [
            route('psychologist.manual-call'),
            route('psychologist.credit-lookup'),
            route('psychologist.invoices'),
            route('psychologist.case-intake'),
            route('psychologist.appointment-intake'),
            route('psychologist.appointment-lookup', 'cancel'),
            route('psychologist.appointment-lookup', 'change'),
        ];

        foreach ($urls as $url) {
            $this->actingAs($client)->get($url)->assertForbidden();
            $this->actingAs($counselor)->get($url)->assertOk();
        }

        $this->actingAs($counselor)->get('/psychologist/appointment-lookup/invalid')->assertNotFound();
    }
    public function test_case_list_displays_only_the_counselors_open_cases(): void
    {
        config(['app.clinical_case_access_enabled' => true]);
        $counselor = User::create(['name' => 'Counselor', 'email' => 'own-counselor@example.test', 'password' => 'password123', 'role' => 'psychologist', 'is_active' => true]);
        $otherCounselor = User::create(['name' => 'Other counselor', 'email' => 'other-counselor@example.test', 'password' => 'password123', 'role' => 'psychologist', 'is_active' => true]);
        $client = User::create(['name' => 'Visible client', 'email' => 'visible-client@example.test', 'password' => 'password123', 'role' => 'client', 'is_active' => true]);
        $otherClient = User::create(['name' => 'Private client', 'email' => 'private-client@example.test', 'password' => 'password123', 'role' => 'client', 'is_active' => true]);
        ClinicalCase::create(['client_id' => $client->id, 'psychologist_id' => $counselor->id, 'status' => 'open']);
        ClinicalCase::create(['client_id' => $otherClient->id, 'psychologist_id' => $otherCounselor->id, 'status' => 'open']);

        $this->actingAs($counselor)->get(route('psychologist.clients.index'))
            ->assertOk()->assertSee('Visible client')->assertDontSee('Private client')
            ->assertSee('تاریخ ثبت')->assertSee('مشاهده پرونده');
    }
}
