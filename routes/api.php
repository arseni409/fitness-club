<?php

use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\EnrollmentController;
use App\Http\Controllers\Api\TrainingController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json([
    'name' => config('app.name').' API',
    'endpoints' => [
        'clients' => url('/api/clients'),
        'trainings' => url('/api/trainings'),
        'enrollments' => url('/api/trainings/{training}/enrollments'),
    ],
]));

Route::get('clients', [ClientController::class, 'index'])->name('api.clients.index');
Route::get('clients/{client}', [ClientController::class, 'show'])->name('api.clients.show');
Route::get('clients/{client}/memberships', [ClientController::class, 'memberships'])->name('api.clients.memberships');
Route::get('clients/{client}/enrollments', [ClientController::class, 'enrollments'])->name('api.clients.enrollments');

Route::get('trainings', [TrainingController::class, 'index'])->name('api.trainings.index');
Route::get('trainings/{training}', [TrainingController::class, 'show'])->name('api.trainings.show');
Route::get('trainings/{training}/enrollments', [EnrollmentController::class, 'index'])->name('api.trainings.enrollments');

Route::post('trainings/{training}/enrollments', [EnrollmentController::class, 'store'])->name('api.enrollments.store');
Route::get('enrollments/{clientTraining}', [EnrollmentController::class, 'show'])->name('api.enrollments.show');
Route::delete('enrollments/{clientTraining}', [EnrollmentController::class, 'destroy'])->name('api.enrollments.destroy');
