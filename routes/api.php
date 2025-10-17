<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['web','auth','verified'])->group(function () {

});

// Notification response endpoint (no auth required for mobile app)
Route::post('/notification/response', [App\Http\Controllers\NotificationController::class, 'handleNotificationResponse'])
    ->name('notification.response');
