<?php

namespace App\Http\Controllers;

use App\Models\PsychologistProfile;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PsychologistApplicationController extends Controller
{
    public function create(): View
    {
        $specialties = \App\Models\Specialty::query()->where('is_active', true)->orderBy('name')->get();

        return view('psychologists.apply', compact('specialties'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:10', 'confirmed'],
            'license_number' => ['required', 'string', 'max:100'],
            'biography' => ['required', 'string', 'min:80', 'max:5000'],
            'session_duration_minutes' => ['required', 'integer', 'in:30,45,50,60'],
            'session_price' => ['required', 'integer', 'min:1000', 'max:100000000'],
            'specialties' => ['required', 'array', 'min:1', 'max:5'],
            'specialties.*' => ['integer', 'exists:specialties,id'],
        ]);

        DB::transaction(function () use ($data): void {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => 'psychologist',
                'is_active' => true,
            ]);

            $profile = PsychologistProfile::create([
                'user_id' => $user->id,
                'license_number' => $data['license_number'],
                'biography' => $data['biography'],
                'verification_status' => 'pending',
                'session_duration_minutes' => $data['session_duration_minutes'],
                'session_price' => $data['session_price'],
            ]);

            $profile->specialties()->sync($data['specialties']);
        });

        return redirect('/psychologist/login')
            ->with('status', 'درخواست شما ثبت شد و پس از بررسی مدارک نتیجه اعلام می‌شود.');
    }
}
