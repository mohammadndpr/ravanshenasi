<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PsychologistClientController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->is_active && $request->user()->isPsychologist(), 403);

        $clients = User::query()
            ->where('role', 'client')
            ->whereIn('id', function ($query) use ($request): void {
                $query->select('client_id')->from('appointments')
                    ->where('psychologist_id', $request->user()->id)
                    ->whereIn('status', ['confirmed', 'completed']);
            })
            ->orderBy('name')
            ->paginate(20);

        return view('psychologists.clients', compact('clients'));
    }
}
