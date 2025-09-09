<?php

use App\Http\Controllers\FcmController;
use Illuminate\Support\Facades\Route;

// Anonymous FCM registration (no auth required)
Route::prefix('fcm')->name('fcm.')->group(function () {
    
    // Register anonymous device token
    Route::post('/register-anonymous', [FcmController::class, 'registerAnonymous'])
        ->name('register.anonymous');
    
    // Get FCM status for anonymous users
    Route::get('/status', [FcmController::class, 'status'])
        ->name('status');
    
    // Send test notification for anonymous users
    Route::post('/test', [FcmController::class, 'sendTest'])
        ->name('test');
    
});

Route::middleware(['auth'])->group(function () {
    
    // FCM Token Management
    Route::prefix('fcm')->name('fcm.')->group(function () {
        
        // Register device token
        Route::post('/register', [FcmController::class, 'register'])
            ->name('register');
        
        // Unregister device token
        Route::post('/unregister', [FcmController::class, 'unregister'])
            ->name('unregister');
        
        // Get FCM status for current user
        Route::get('/status', [FcmController::class, 'status'])
            ->name('status');
        
        // Send test notification
        Route::post('/test', [FcmController::class, 'sendTest'])
            ->name('test');
    });
    
});
