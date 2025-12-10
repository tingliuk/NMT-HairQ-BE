<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\QueueEntry;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthApiController extends Controller
{
    public function register(Request $request) : JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'phone' => ['nullable', 'string', 'max:32'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'phone' => $validated['phone'] ?? null,
            'status' => true,
        ]);

        $token = $user->createToken('nmt-hairq-ma')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'User registered successfully',
            'data' => [
                'token' => $token,
                'user' => $user,
            ],
        ], 201);
    }

    public function login(Request $request) : JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string'],
        ]);

        if (! Auth::attempt(['email' => $validated['email'], 'password' => $validated['password']])) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        $user = $request->user();

        $token = $user->createToken($validated['device_name'] ?? 'nmt-hairq-ma')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login successful',
            'data' => [
                'token' => $token,
                'user' => $user,
            ],
        ], 200);
    }

    public function logout(Request $request) : JsonResponse
    {
        if ($request->user() && $request->user()->currentAccessToken()) {
            $request->user()->currentAccessToken()->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Logged out',
            'data' => null,
        ], 200);
    }

    public function me(Request $request) : JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'User retrieved successfully',
            'data' => $request->user(),
        ], 200);
    }

    public function lastVisit(Request $request) : JsonResponse
    {
        $user = $request->user();
        
        $lastVisit = QueueEntry::where('customer_id', $user->id)
            ->where('status', 'completed')
            ->with(['barber.user', 'location'])
            ->orderBy('actual_end_time', 'desc')
            ->orderBy('updated_at', 'desc') // Fallback order for entries without actual_end_time
            ->first();

        if (! $lastVisit) {
            return response()->json([
                'success' => true,
                'message' => 'No previous visits found',
                'data' => null,
            ], 200);
        }

        // Format the visit time as xxx ago (e.g. 3 weeks ago)
        // Fallback to updated_at if actual_end_time is not set
        $visitTime = $lastVisit->actual_end_time ?? $lastVisit->updated_at;
        $timeAgo = $visitTime ? $visitTime->diffForHumans() : 'Unknown';

        return response()->json([
            'success' => true,
            'message' => 'Last visit retrieved successfully',
            'data' => [
                'lastVisitTime' => $timeAgo,
                'barberName' => optional($lastVisit->barber?->user)->name ?? 'Unknown',
                'services' => $lastVisit->service_names ?? [],
                'locationId' => $lastVisit->location_id,
                'locationName' => optional($lastVisit->location)->name ?? 'Unknown',
            ],
        ], 200);
    }
}
