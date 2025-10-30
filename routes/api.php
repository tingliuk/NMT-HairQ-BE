<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['web','auth','verified'])->group(function () {

});

// Notification response endpoint 
Route::post('/notification/response', [App\Http\Controllers\NotificationController::class, 'handleNotificationResponse'])
    ->name('notification.response');
