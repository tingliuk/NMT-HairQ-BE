<?php

use App\Http\Controllers\FcmController;
use Illuminate\Support\Facades\Route;

// Anonymous FCM registration (no auth required)
Route::prefix('fcm')->name('fcm.anonymous.')->group(function () {
    
    // Register anonymous device token
    Route::post('/register', [FcmController::class, 'registerAnonymous'])
        ->name('register');
    
    // Get FCM status for anonymous users (requires phone)
    Route::post('/status', [FcmController::class, 'status'])
        ->name('status');
    
    // Unregister device token
    Route::post('/unregister', [FcmController::class, 'unregister'])
        ->name('unregister');
    
});

// Authenticated FCM registration
Route::middleware(['auth'])->prefix('fcm')->name('fcm.')->group(function () {
    
    // Register device token for authenticated users
    Route::post('/register', [FcmController::class, 'register'])
        ->name('register');
    
    // Get FCM status for current user
    Route::get('/status', [FcmController::class, 'status'])
        ->name('status');
    
    // Unregister device token
    Route::post('/unregister', [FcmController::class, 'unregister'])
        ->name('unregister');
    
});
