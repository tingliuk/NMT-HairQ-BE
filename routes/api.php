<?php
use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\BarberApiController;
use App\Http\Controllers\Api\LocationApiController;
use App\Http\Controllers\Api\ProfileApiController;
use App\Http\Controllers\Api\QueueApiController;
use App\Http\Controllers\Api\ServiceApiController;
use Illuminate\Support\Facades\Route;

// Auth endpoints
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthApiController::class, 'register']);
    Route::post('/login', [AuthApiController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthApiController::class, 'logout']);
        Route::get('/me', [AuthApiController::class, 'me']);
        Route::get('/me/last-visit', [AuthApiController::class, 'lastVisit']);
    });
});

// Profile endpoints (Protected)
Route::middleware('auth:sanctum')->prefix('profile')->group(function () {
    Route::patch('/', [ProfileApiController::class, 'update']);
    Route::patch('/password', [ProfileApiController::class, 'updatePassword']);
    Route::get('/preferences', [ProfileApiController::class, 'preferences']);
    Route::delete('/', [ProfileApiController::class, 'delete']);
});

// User endpoints
Route::get('/users/{user_id}', [UserApiController::class, 'show']);

// Location endpoints
Route::get('/locations', [LocationApiController::class, 'index']);
Route::get('/locations/{location}', [LocationApiController::class, 'show']);

// Queue endpoints by location
Route::get('/locations/{location}/queues', [QueueApiController::class, 'index']);
Route::post('/locations/{location}/queues', [QueueApiController::class, 'store']);

// Queue endpoints by queue entry ID
Route::post('/queue/{queueEntry}/cancel', [QueueApiController::class, 'cancel']);
Route::get('/queues/{queueEntry}', [QueueApiController::class, 'show']);

// Barbers
Route::get('/locations/{location}/barbers', [BarberApiController::class, 'index'])->name('barbers.index');
Route::get('/locations/{location}/barbers/{barber}', [BarberApiController::class, 'show'])->name('barbers.show');

// Services
Route::get('/locations/{location}/services', [ServiceApiController::class, 'index'])->name('services.index');
Route::get('/locations/{location}/services/{service}', [ServiceApiController::class, 'show'])->name('services.show');
