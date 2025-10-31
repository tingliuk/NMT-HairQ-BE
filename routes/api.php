<?php

use App\Http\Controllers\Api\BarberController;
use App\Http\Controllers\Api\ServiceController;
use Illuminate\Support\Facades\Route;

Route::get('/locations/{locationId}/barbers', [BarberController::class, 'index'])->name('barbers.index');
Route::get('/locations/{locationId}/barbers/{barberId}', [BarberController::class, 'show'])->name('barbers.show');

Route::get('/locations/{locationId}/services', [ServiceController::class, 'index'])->name('services.index');
Route::get('/locations/{locationId}/services/{serviceId}', [ServiceController::class, 'show'])->name('services.show');
