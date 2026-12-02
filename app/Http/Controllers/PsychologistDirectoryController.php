<?php

namespace App\Http\Controllers;

use App\Models\PsychologistProfile;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PsychologistDirectoryController extends Controller
{
    public function index(Request $request): View
    {
        $psychologists = PsychologistProfile::query()
            ->approved()
            ->whereHas('user', fn ($query) => $query->where('is_active', true)->where('role', 'psychologist'))
            ->with(['user', 'specialties'])
            ->when($request->filled('specialty'), function ($query) use ($request): void {
                $slug = (string) $request->input('specialty');
                $query->whereHas('specialties', fn ($specialties) => $specialties->where('slug', $slug));
            })
            ->orderBy('session_price')
            ->paginate(12)
            ->withQueryString();

        return view('psychologists.index', compact('psychologists'));
    }
}
