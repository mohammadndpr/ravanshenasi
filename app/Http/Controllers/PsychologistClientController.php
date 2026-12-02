<?php

namespace App\Http\Controllers;

use App\Models\ClinicalCase;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PsychologistClientController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->is_active && $request->user()->isPsychologist(), 403);

        $cases = ClinicalCase::query()->where('psychologist_id', $request->user()->id)
            ->where('status', 'open')->with('client')->orderByDesc('id')->paginate(20);

        return view('psychologists.clients', compact('cases'));
    }
}
