<?php

use App\Http\Controllers\SchedulesApiController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web','auth','verified'])->group(function () {
    Route::middleware('role_or_permission:view_staff_schedules|view_my_schedule')->group(function () {
        Route::get('/schedules/feed', [SchedulesApiController::class, 'feed'])
            ->name('schedule.feed');
    });

    Route::middleware('permission:view_staff_schedules')->group(function () {
        Route::get('/schedules', [SchedulesApiController::class, 'index'])
            ->name('api.schedules.index');

        Route::get('/resources/barbers', [SchedulesApiController::class, 'resourceBarbers'])
            ->name('resources.barbers');

        Route::get('/schedules/{schedule}', [SchedulesApiController::class, 'show'])
            ->name('schedule.show');

        Route::get('/locations/{location}/barbers', [SchedulesApiController::class, 'barbersForLocation'])
            ->name('locations.barbers');
    });

    Route::middleware('permission:manage_schedules')->group(function () {
        Route::get('/schedules/{schedule}/edit', [SchedulesApiController::class, 'edit'])
            ->name('schedule.edit');
        Route::put('/schedules/{schedule}', [SchedulesApiController::class, 'update'])
            ->name('schedule.update');
        Route::delete('/schedules/{schedule}', [SchedulesApiController::class, 'destroy'])
            ->name('schedule.destroy');
        Route::get('/resources/barbers', [SchedulesApiController::class, 'resourceBarbers'])
            ->name('resources.barbers');
    });
});
