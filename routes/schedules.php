<?php

use App\Http\Controllers\ShiftController;
use App\Http\Controllers\SchedulesApiController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth', 'verified')->group(function () {
    Route::middleware('permission:view_staff_schedules')->group(function () {
        Route::get('/schedules', [ShiftController::class, 'index'])->name('schedule.index');
    });

    Route::middleware('permission:manage_schedules')->group(function () {
        Route::get('/schedules/create', [ShiftController::class, 'create'])->name('schedule.create');
        Route::post('/schedules', [ShiftController::class, 'store'])->name('schedule.store');
    });

    Route::middleware('permission:view_my_schedule')->group(function () {
        Route::get('/my-schedule', [ShiftController::class, 'self'])->name('my-schedule');
    });

    Route::middleware('role_or_permission:view_staff_schedules|view_my_schedule')->group(function () {
        Route::get('/schedules/feed', [SchedulesApiController::class, 'feed'])
            ->name('schedule.feed');
    });

    Route::middleware('permission:view_staff_schedules')->group(function () {
        Route::get('/schedules/json', [SchedulesApiController::class, 'index'])
            ->name('api.schedules.index');

        Route::get('/schedules/{schedule}', [SchedulesApiController::class, 'show'])
            ->name('schedule.show');

        Route::get('/locations/{location}/barbers', [SchedulesApiController::class, 'barbersForLocation'])
            ->name('locations.barbers');
    });

    Route::middleware('role_or_permission:view_staff_schedules|manage_schedules')->group(function () {
        Route::get('/resources/barbers', [SchedulesApiController::class, 'resourceBarbers'])
            ->name('resources.barbers');
    });

    Route::middleware('permission:manage_schedules')->group(function () {
        Route::get('/schedules/{schedule}/edit', [SchedulesApiController::class, 'edit'])
            ->name('schedule.edit');
        Route::put('/schedules/{schedule}', [SchedulesApiController::class, 'update'])
            ->name('schedule.update');
        Route::delete('/schedules/{schedule}', [SchedulesApiController::class, 'destroy'])
            ->name('schedule.destroy');
    });
});
