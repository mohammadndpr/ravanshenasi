<?php

use App\Http\Controllers\AdminPsychologistReviewController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\PsychologistApplicationController;
use App\Http\Controllers\PsychologistDirectoryController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');
Route::get('/psychologists', [PsychologistDirectoryController::class, 'index'])->name('psychologists.index');
Route::get('/psychologist/apply', [PsychologistApplicationController::class, 'create'])->name('psychologist.apply');
Route::post('/psychologist/apply', [PsychologistApplicationController::class, 'store'])->name('psychologist.apply.store');

Route::middleware('auth')->group(function (): void {
    Route::get('/psychologists/{psychologist}/appointments/create', [AppointmentController::class, 'create'])->name('appointments.create');
    Route::post('/psychologists/{psychologist}/appointments', [AppointmentController::class, 'store'])->name('appointments.store');
    Route::get('/admin/psychologist-applications', [AdminPsychologistReviewController::class, 'index'])->name('admin.psychologist-applications.index');
    Route::patch('/admin/psychologist-applications/{profile}', [AdminPsychologistReviewController::class, 'update'])->name('admin.psychologist-applications.update');
});
