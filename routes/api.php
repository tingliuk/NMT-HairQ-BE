<?php

use App\Http\Controllers\Api\BarberController;
use App\Http\Controllers\Api\ServiceController;
use Illuminate\Support\Facades\Route;

// Unprotected routes
Route::post('/login', function () {
    // TODO: Implement login
});

Route::post('/registration', function () {
    // TODO: Implement registration
});

Route::get('/locations/{locationId}/barbers', [BarberController::class, 'index'])->name('barbers.index');
Route::get('/locations/{locationId}/services', [ServiceController::class, 'index'])->name('services.index');

// Protected routes
Route::middleware(['auth:sanctum', 'verified'])->group(function () {
    // TODO: Implement protected routes
});
