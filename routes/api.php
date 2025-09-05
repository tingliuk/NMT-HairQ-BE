<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SchedulesApiController;

Route::get('/schedules', [SchedulesApiController::class, 'index'])
    ->name('api.schedules.index');
