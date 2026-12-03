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

        $cases = ClinicalCase::query()->where('psychologist_id', $request->user()->id)
            ->where('status', 'open')->with('client')->orderByDesc('id')->paginate(20);

        return response()->view('psychologists.clients', compact('cases'))->header('Cache-Control', 'no-store, private');
    }
}
