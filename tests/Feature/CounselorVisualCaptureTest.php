<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Appointment;
use App\Models\ClinicalCase;
use App\Http\Middleware\EnsureSensitiveReauthentication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Livewire\Livewire;

class CounselorVisualCaptureTest extends TestCase
{
    use RefreshDatabase;

    public function test_capture_reference_views_with_synthetic_data(): void
    {
        if (! getenv('PANEL_CAPTURE')) {
            $this->markTestSkipped('Visual captures are generated only on request.');
        }

        config(['app.clinical_case_access_enabled' => true]);
        $counselor = User::create([
            'name' => 'مشاور نمونه', 'email' => 'visual-counselor@example.test',
            'password' => 'password123', 'role' => 'psychologist', 'is_active' => true,
        ]);
        $client = User::create([
            'name' => 'مراجع نمونه', 'email' => 'visual-client@example.test',
            'password' => 'password123', 'role' => 'client', 'is_active' => true,
        ]);
        $case = ClinicalCase::create(['client_id' => $client->id, 'psychologist_id' => $counselor->id, 'status' => 'open']);
        $start = now()->addHour()->startOfHour();
        $appointment = Appointment::create([
            'psychologist_id' => $counselor->id, 'client_id' => $client->id,
            'starts_at' => $start, 'ends_at' => $start->copy()->addHour(),
            'status' => 'confirmed', 'price' => 1000, 'currency' => 'IRT',
        ]);
        $this->withSession(['sensitive_reauth' => [
            'at' => now()->timestamp,
            'marker' => EnsureSensitiveReauthentication::marker($counselor),
        ]]);
        $css = file_get_contents(public_path('css/counselor-shell.css'));
        $directory = storage_path('app/panel-visual');
        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        Livewire::withoutLazyLoading();
        $pages = [
            'dashboard' => url('/psychologist'),
            'manual-call' => route('psychologist.manual-call'),
            'invoices' => route('psychologist.invoices'),
            'case-intake' => route('psychologist.case-intake'),
            'appointment-intake' => route('psychologist.appointment-intake'),
            'cancel-lookup' => route('psychologist.appointment-lookup', 'cancel'),
            'change-lookup' => route('psychologist.appointment-lookup', 'change'),
            'credit-lookup' => route('psychologist.credit-lookup'),
            'clients' => route('psychologist.clients.index'),
            'appointments' => route('appointments.index'),
            'appointment-detail' => route('appointments.show', $appointment),
            'calendar' => route('psychologist.calendar'),
            'case-detail' => route('psychologist.cases.show', $case),
        ];

        // Static captures use the same local font as the live pages, without network requests.
        $fontUrls = [];
        foreach (['Regular', 'Bold'] as $weight) {
            $file = 'Vazirmatn-'.$weight.'.woff2';
            $fontUrls["../fonts/".$file] = 'data:font/woff2;base64,'.base64_encode(file_get_contents(public_path('fonts/'.$file)));
        }

        foreach ($pages as $name => $url) {
            $response = $this->actingAs($counselor)->get($url)->assertOk();
            $html = $response->getContent();
            if ($name === 'dashboard') {
                // The static capture cannot run Livewire/Alpine; reveal pre-rendered content for CSS inspection.
                $html = str_replace('x-cloak', 'data-capture-cloak', $html);
                $html = str_replace('x-data="filamentSidebarBackground"', 'style="display:flex;opacity:1" x-data="filamentSidebarBackground"', $html);
                preg_match_all('/<link\\b[^>]*>/i', $html, $links);
                foreach ($links[0] as $link) {
                    if (! str_contains($link, 'stylesheet') || ! preg_match('/href="([^"]+)"/', $link, $matches)) {
                        continue;
                    }
                    $path = parse_url(html_entity_decode($matches[1]), PHP_URL_PATH);
                    $file = $path ? realpath(public_path(ltrim($path, '/'))) : false;
                    $root = realpath(public_path());
                    if ($file && $root && str_starts_with($file, $root.DIRECTORY_SEPARATOR) && is_file($file)) {
                        $html = str_replace($link, '<style>'.file_get_contents($file).'</style>', $html);
                    }
                }
            }

            $html = str_replace('<link rel="stylesheet" href="'.asset('css/counselor-shell.css').'">', '<style>'.$css.'</style>', $html);
            $html = str_replace('<script src="'.asset('js/persian-date-picker.js').'"></script>', '<script>'.file_get_contents(public_path('js/persian-date-picker.js')).'</script>', $html);

            $html = strtr($html, $fontUrls);

            if ($name === 'appointment-intake') {
                $html = str_replace('<details class="booking-layout">', '<details class="booking-layout" open>', $html);
            }
            if ($name === 'appointments') {
                $filters = str_replace('<details class="filter-drawer">', '<details class="filter-drawer" open>', $html);
                $actions = str_replace('<details class="appointment-actions">', '<details class="appointment-actions" open>', $html);
                file_put_contents($directory.'/appointments-filters.html', $filters);
                $picker = str_replace('</body>', '<script>document.querySelector(".date-picker-trigger").click();</script></body>', $filters);
                file_put_contents($directory.'/appointments-datepicker.html', $picker);
                $check = str_replace('</body>', '<script>const input = document.querySelector("[name=from]"), trigger = document.querySelector(".date-picker-trigger"); input.value = "۱۴۰۳/۱۲/۳۰"; trigger.click(); const selected = document.querySelector(".persian-picker:not([hidden]) button[aria-current=date]"); const next = document.querySelector(".persian-picker:not([hidden]) button[aria-label=\\"ماه بعد\\"]"); if (next) next.click(); const day = document.querySelector(".persian-picker:not([hidden]) button[aria-label=\\"1404/01/01\\"]"); if (day) day.click(); document.body.dataset.pickerDebug = JSON.stringify({count: document.querySelectorAll(".date-picker-trigger").length, selected: selected && selected.getAttribute("aria-label"), next: !!next, day: !!day, value: input.value}); document.body.dataset.pickerCheck = document.querySelectorAll(".date-picker-trigger").length === 6 && selected && selected.getAttribute("aria-label") === "1403/12/30" && input.value === "1404/01/01" ? "pass" : "fail";</script></body>', $filters);
                file_put_contents($directory.'/appointments-datepicker-check.html', $check);

                file_put_contents($directory.'/appointments-actions.html', $actions);
                $change = str_replace('<details id="appointment-requests-'.$appointment->id.'">', '<details id="appointment-requests-'.$appointment->id.'" open>', $html);
                $change = str_replace('<details id="appointment-change-'.$appointment->id.'"', '<details open id="appointment-change-'.$appointment->id.'"', $change);
                file_put_contents($directory.'/appointments-change.html', $change);

                $cancel = str_replace('</body>', '<script>document.querySelector(".cancel-dialog").showModal();</script></body>', $html);
                file_put_contents($directory.'/appointments-cancel.html', $cancel);

            }
            file_put_contents($directory.'/'.$name.'.html', $html);
        }
    }
}
