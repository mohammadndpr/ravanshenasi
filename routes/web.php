<?php

use App\Http\Controllers\AdminPsychologistReviewController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\AppointmentMeetingController;
use App\Http\Controllers\PsychologistApplicationController;
use App\Http\Controllers\PsychologistAvailabilityController;
use App\Http\Controllers\PsychologistDirectoryController;
use App\Http\Controllers\PsychologistClientController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');
Route::get('/psychologists', [PsychologistDirectoryController::class, 'index'])->name('psychologists.index');
Route::get('/psychologist/apply', [PsychologistApplicationController::class, 'create'])->name('psychologist.apply');
Route::post('/psychologist/apply', [PsychologistApplicationController::class, 'store'])->name('psychologist.apply.store');

Route::middleware('auth')->group(function (): void {
    Route::get('/psychologists/{psychologist}/appointments/create', [AppointmentController::class, 'create'])->name('appointments.create');
    Route::post('/psychologists/{psychologist}/appointments', [AppointmentController::class, 'store'])->name('appointments.store');
    Route::get('/appointments', [AppointmentController::class, 'index'])->name('appointments.index');
    Route::get('/appointments/{appointment}/meeting', [AppointmentMeetingController::class, 'show'])->name('appointments.meeting');
    Route::get('/psychologist/clients', [PsychologistClientController::class, 'index'])->name('psychologist.clients.index');
    Route::get('/psychologist/availability', [PsychologistAvailabilityController::class, 'index'])->name('psychologist.availability.index');
    Route::post('/psychologist/availability', [PsychologistAvailabilityController::class, 'store'])->name('psychologist.availability.store');
    Route::delete('/psychologist/availability/{availability}', [PsychologistAvailabilityController::class, 'destroy'])->name('psychologist.availability.destroy');
    Route::get('/admin/psychologist-applications', [AdminPsychologistReviewController::class, 'index'])->name('admin.psychologist-applications.index');
    Route::patch('/admin/psychologist-applications/{profile}', [AdminPsychologistReviewController::class, 'update'])->name('admin.psychologist-applications.update');
});
