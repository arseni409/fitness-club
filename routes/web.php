<?php

use App\Http\Controllers\ClubController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ClubController::class, 'index'])->name('club');
Route::post('/trainings/{training}/enroll', [ClubController::class, 'enroll'])
    ->middleware('throttle:10,1')
    ->name('club.enroll');
