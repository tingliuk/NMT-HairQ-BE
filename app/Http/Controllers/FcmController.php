<?php

namespace App\Http\Controllers;

use App\Http\Requests\FcmTokenRequest;
use App\Models\FcmDeviceToken;
use App\Models\User;
use App\Services\FcmService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class FcmController extends Controller
{
    protected $fcmService;

    public function __construct(FcmService $fcmService)
    {
        $this->fcmService = $fcmService;
    }

    /**
     * Register a device token for FCM notifications.
     */
    public function register(FcmTokenRequest $request): JsonResponse
    {
        try {
            $user = Auth::user();
            $deviceToken = $request->validated()['device_token'];
            $deviceType = $request->validated()['device_type'] ?? 'web';
            $deviceId = $request->validated()['device_id'] ?? null;
            $appVersion = $request->validated()['app_version'] ?? null;
            $phone = $request->validated()['phone'] ?? null;

            $fcmToken = $this->fcmService->registerTokenForRegisteredUser(
                $user,
                $deviceToken,
                $deviceType,
                $deviceId,
                $appVersion
            );

            return response()->json([
                'success' => true,
                'message' => 'Device token registered successfully',
                'data' => [
                    'token_id' => $fcmToken->id,
                    'device_type' => $fcmToken->device_type,
                    'registered_at' => $fcmToken->created_at
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to register device token',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Register a device token for anonymous users.
     */
    public function registerAnonymous(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'device_token' => 'required|string|min:100|max:500',
                'location_id' => 'required|integer|exists:locations,id',
                'device_type' => 'sometimes|string|in:web,android,ios',
                'device_id' => 'sometimes|nullable|string|max:255',
                'app_version' => 'sometimes|nullable|string|max:50',
                'phone' => 'required|string|max:20|regex:/^(\+61|0)4\d{8}$/'
            ]);

            $fcmToken = $this->fcmService->registerTokenForAnonymousUser(
                $request->device_token,
                $request->location_id,
                $request->device_type ?? 'web',
                $request->device_id,
                $request->app_version,
                $request->phone
            );

            return response()->json([
                'success' => true,
                'message' => 'Anonymous device token registered successfully',
                'data' => [
                    'token_id' => $fcmToken->id,
                    'device_type' => $fcmToken->device_type,
                    'location_id' => $fcmToken->location_id,
                    'phone' => $fcmToken->phone,
                    'registered_at' => $fcmToken->created_at
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to register anonymous device token',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Unregister a device token.
     */
    public function unregister(Request $request): JsonResponse
    {
        try {
            $deviceToken = $request->input('device_token');
            
            if (!$deviceToken) {
                return response()->json([
                    'success' => false,
                    'message' => 'Device token is required'
                ], 400);
            }

            $success = $this->fcmService->unregisterToken($deviceToken);

            if ($success) {
                return response()->json([
                    'success' => true,
                    'message' => 'Device token unregistered successfully'
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Device token not found'
                ], 404);
            }

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to unregister device token',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get FCM status for the current user or anonymous user.
     */
    public function status(Request $request): JsonResponse
    {
        try {
            $user = Auth::user();
            
            if ($user) {
                // Authenticated user
                $tokens = $user->fcmDeviceTokens()->active()->get();
                
                return response()->json([
                    'success' => true,
                    'data' => [
                        'user_type' => 'authenticated',
                        'user_id' => $user->id,
                        'active_tokens' => $tokens->count(),
                        'tokens' => $tokens->map(function ($token) {
                            return [
                                'id' => $token->id,
                                'device_type' => $token->device_type,
                                'device_id' => $token->device_id,
                                'app_version' => $token->app_version,
                                'phone' => $token->phone,
                                'last_used_at' => $token->last_used_at,
                                'created_at' => $token->created_at
                            ];
                        })
                    ]
                ]);
            } else {
                // Anonymous user - require phone to check status
                $phone = $request->input('phone');
                
                if (!$phone) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Phone number required for anonymous users'
                    ], 400);
                }
                
                $token = \App\Models\FcmDeviceToken::where('phone', $phone)
                    ->whereNull('user_id')
                    ->where('is_active', true)
                    ->first();
                
                if (!$token) {
                    return response()->json([
                        'success' => false,
                        'message' => 'No active token found for this phone number'
                    ], 404);
                }
                
                return response()->json([
                    'success' => true,
                    'data' => [
                        'user_type' => 'anonymous',
                        'user_id' => null,
                        'active_tokens' => 1,
                        'tokens' => [
                            [
                                'id' => $token->id,
                                'device_type' => $token->device_type,
                                'device_id' => $token->device_id,
                                'app_version' => $token->app_version,
                                'phone' => $token->phone,
                                'location_id' => $token->location_id,
                                'last_used_at' => $token->last_used_at,
                                'created_at' => $token->created_at
                            ]
                        ]
                    ]
                ]);
            }

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get FCM status',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
