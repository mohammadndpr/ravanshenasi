<?php

namespace App\Http\Controllers;

use App\Models\ClinicalCase;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PsychologistClientController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->is_active && $request->user()->isPsychologist(), 403);

        abort_unless((bool) config('app.clinical_case_access_enabled'), 423);

        $search = $request->validate(['search' => ['nullable', 'string', 'max:100']])['search'] ?? null;

        $cases = ClinicalCase::query()->where('psychologist_id', $request->user()->id)
            ->where('status', 'open')
            ->when(filled($search), fn ($query) => $query->whereHas('client', fn ($client) => $client->where('name', 'like', '%'.trim($search).'%')))
            ->with('client')->orderByDesc('id')->paginate(20)->withQueryString();

        return response()->view('psychologists.clients', compact('cases'))->header('Cache-Control', 'no-store, private');
    }
}
