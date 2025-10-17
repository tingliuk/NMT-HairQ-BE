<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\BarberController;
use App\Http\Controllers\BarberQueueController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CategoryServiceController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\ServiceController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {

    // Location Management Routes (Admin & Super Admin only)
    Route::middleware('permission:manage_locations')->group(function () {
        Route::resource('locations', LocationController::class);
    });

    // Category and service Management Routes (Admin & Super Admin only)
    Route::middleware('permission:manage_categories,manage_services', )->group(function () {
        //Combined page
        Route::get('/categories-services', [CategoryServiceController::class, 'index'])->name('categories-services.index');
        // Categories
        Route::resource('categories', CategoryController::class);
        // Services
        Route::resource('services', ServiceController::class);
    });

    // Admin Management Routes (Super Admin only)
    Route::middleware('permission:manage_admins')->group(function () {
        Route::resource('admins', AdminController::class);
        Route::get('/admins/{admin}/delete-with-reassignment', [AdminController::class, 'showDeleteWithReassignment'])->name('admins.delete-with-reassignment');
    });

    // Barber Management Routes
    Route::middleware('permission:manage_barbers')->group(function () {
        Route::resource('barbers', BarberController::class);
    });

    // Customer Management Routes (Barber, Admin & Super Admin)
    Route::middleware('permission:manage_customers')->group(function () {
        Route::resource('customers', CustomerController::class);
        Route::get('/customers/{customer}/delete', [CustomerController::class, 'delete'])->name('customers.delete');
    });

    // Queue and Schedule Management Routes (Admin, Super Admin & Barber)
    Route::get('/queue-and-schedule', [ScheduleController::class, 'index'])->name('queue-and-schedule');

    // Barber Queue API (AJAX endpoints for real-time UI)
    Route::prefix('queue')->name('queue.')->group(function () {
        Route::post('/entries', [BarberQueueController::class, 'store'])->name('entries.store');
        Route::patch('/entries/{queueEntry}/status', [BarberQueueController::class, 'updateStatus'])->name('entries.update-status');
        Route::patch('/entries/{queueEntry}/reschedule', [BarberQueueController::class, 'reschedule'])->name('entries.reschedule');
        Route::delete('/entries/{queueEntry}', [BarberQueueController::class, 'destroy'])->name('entries.destroy');
        Route::post('/recalculate', [BarberQueueController::class, 'recalculate'])->name('recalculate');
        Route::post('/cleanup-end-of-day', [BarberQueueController::class, 'cleanupEndOfDay'])->name('cleanup-end-of-day');
        Route::get('/available-barbers', [BarberQueueController::class, 'availableBarbers'])->name('available-barbers');
        Route::get('/no-shows', [BarberQueueController::class, 'getNoShows'])->name('no-shows');
    });
});
