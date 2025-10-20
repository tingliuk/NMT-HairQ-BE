<?php

use App\Http\Controllers\CustomerBookingController;
use Illuminate\Support\Facades\Route;

/**
 * Customer Booking Routes
 * 
 * Public access routes for customers and guests to join queues
 * and check queue status in real-time.
 */

// Entry page - booking dashboard (public access for guests and customers)
Route::get('/', [CustomerBookingController::class, 'index'])->name('customer-booking.index');

// Queue status page (public access)
Route::get('/queue-status/{queueEntryId}', [CustomerBookingController::class, 'show'])->name('customer-booking.show');

// Booking actions (public access for guests)
Route::post('/customer-booking/join-queue', [CustomerBookingController::class, 'joinQueue'])->name('customer-booking.join');
Route::get('/customer-booking/queue-status/{queueEntryId}', [CustomerBookingController::class, 'getQueueStatus'])->name('customer-booking.status');
Route::post('/customer-booking/leave-queue/{queueEntryId}', [CustomerBookingController::class, 'leaveQueue'])->name('customer-booking.leave');
