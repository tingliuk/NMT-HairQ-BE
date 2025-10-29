<?php

use App\Http\Controllers\Api\QueueController;
use Illuminate\Support\Facades\Route;

// Unprotected routes
Route::post('/login', function() {
   // TODO: Implement login
});

Route::post('/registration', function() {
    // TODO: Implement registration
});

Route::prefix('/join-queue')->group(function() {
    Route::get('/', [QueueController::class, 'index'])->name('join-queue.index');
});

// Protected routes
Route::middleware(['auth:sanctum', 'verified'])->group(function () {
    // TODO: Implement protected routes
});
