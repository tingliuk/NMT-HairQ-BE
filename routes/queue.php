<?php

use App\Http\Controllers\QueueController;
use Illuminate\Support\Facades\Route;

// Public routes (no authentication required)
Route::prefix('queue')->name('queue.')->group(function () {
    // Location selection
    Route::get('/', [QueueController::class, 'index'])->name('index');
    
    // Location-specific queue options
    Route::get('/location/{location}', [QueueController::class, 'showQueueStatus'])->name('location');
    
    // Join queue forms
    Route::get('/location/{location}/join', [QueueController::class, 'joinForm'])->name('join.form');
    Route::post('/location/{location}/join', [QueueController::class, 'joinQueue'])->name('join');
    
    // Make appointment forms
    Route::get('/location/{location}/appointment', [QueueController::class, 'appointmentForm'])->name('appointment.form');
    Route::post('/location/{location}/appointment', [QueueController::class, 'makeAppointment'])->name('appointment');
    
    // Queue status and management
    Route::get('/status/{queueEntry}', [QueueController::class, 'showQueueEntryStatus'])->name('status');
    Route::post('/cancel/{queueEntry}', [QueueController::class, 'cancel'])->name('cancel');
});
