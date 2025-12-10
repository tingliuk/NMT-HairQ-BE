<?php
use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\BarberApiController;
use App\Http\Controllers\Api\LocationApiController;
use App\Http\Controllers\Api\NotificationApiController;
use App\Http\Controllers\Api\ProfileApiController;
use App\Http\Controllers\Api\QueueApiController;
use App\Http\Controllers\Api\ServiceApiController;
use App\Http\Controllers\FcmController;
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

// Notification endpoints
Route::post('/notification/response', [NotificationApiController::class, 'handleResponse'])
    ->name('notification.response');

// FCM endpoints (for mobile app)



Route::prefix('fcm')->group(function () {

    // Register anonymous device token (no auth required)

    Route::post('/register', [FcmController::class, 'registerAnonymous'])

    ->name('fcm.register');

    // Get FCM status for anonymous users (requires phone)

    Route::post('/status', [FcmController::class, 'status'])

    ->name('fcm.status');

    // Unregister device token

    Route::post('/unregister', [FcmController::class, 'unregister'])

    ->name('fcm.unregister');

});

// Profile endpoints (Protected)
Route::middleware('auth:sanctum')->prefix('profile')->group(function () {
    Route::get('/{user_id}', [ProfileApiController::class, 'show']);
    Route::patch('/', [ProfileApiController::class, 'update']);
    Route::patch('/password', [ProfileApiController::class, 'updatePassword']);
    Route::delete('/', [ProfileApiController::class, 'delete']);
});

// Location endpoints
Route::get('/locations', [LocationApiController::class, 'index']);
Route::get('/locations/{location}', [LocationApiController::class, 'show']);

// Queue endpoints by location
Route::scopeBindings()->group(function () {
    Route::get('/locations/{location}/queues', [QueueApiController::class, 'index']);
    Route::post('/locations/{location}/queues', [QueueApiController::class, 'store']);
    Route::post('/locations/{location}/queues/{queueEntry}/cancel', [QueueApiController::class, 'cancel']);
    Route::get('/locations/{location}/queues/{queueEntry}', [QueueApiController::class, 'show']);
});

// Barbers
Route::get('/locations/{location}/barbers', [BarberApiController::class, 'index']);
Route::get('/locations/{location}/barbers/{barber}', [BarberApiController::class, 'show']);

// Services
Route::get('/locations/{location}/services', [ServiceApiController::class, 'index'])->name('services.index');
Route::get('/locations/{location}/services/{service}', [ServiceApiController::class, 'show'])->name('services.show');

// FCM Token endpoints
// Anonymous FCM registration (no auth required)
Route::prefix('fcm')->group(function () {
    Route::post('/register', [\App\Http\Controllers\FcmController::class, 'registerAnonymous']);
    Route::post('/unregister', [\App\Http\Controllers\FcmController::class, 'unregister']);
});

// Authenticated FCM registration
Route::middleware('auth:sanctum')->prefix('fcm')->group(function () {
    Route::post('/register', [\App\Http\Controllers\FcmController::class, 'register']);
    Route::post('/unregister', [\App\Http\Controllers\FcmController::class, 'unregister']);
});
