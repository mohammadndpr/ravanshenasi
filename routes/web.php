<?php

use App\\Http\\Controllers\\PsychologistDirectoryController;
use Illuminate\\Support\\Facades\\Route;

Route::view('/', 'welcome')->name('home');
Route::get('/psychologists', [PsychologistDirectoryController::class, 'index'])->name('psychologists.index');
