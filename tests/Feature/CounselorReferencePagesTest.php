<?php

namespace Tests\Feature;

use App\Models\User;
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
}
