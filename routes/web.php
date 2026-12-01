<?php

use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\PsychologistDirectoryController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');
Route::get('/psychologists', [PsychologistDirectoryController::class, 'index'])->name('psychologists.index');

Route::middleware('auth')->group(function (): void {
    Route::get('/psychologists/{psychologist}/appointments/create', [AppointmentController::class, 'create'])->name('appointments.create');
    Route::post('/psychologists/{psychologist}/appointments', [AppointmentController::class, 'store'])->name('appointments.store');
});
