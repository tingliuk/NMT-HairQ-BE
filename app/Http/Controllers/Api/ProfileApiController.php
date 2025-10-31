<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\QueueEntry;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ProfileApiController extends Controller
{
    /**
     * Update user profile
     */
    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
                'data' => null,
            ], 401);
        }

        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email,' . $user->id],
        ]);

        $user->update(array_filter($validated));

        return response()->json([
            'success' => true,
            'message' => 'Profile updated successfully',
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'status' => $user->status,
                'email_verified_at' => $user->email_verified_at?->toIso8601String(),
                'created_at' => $user->created_at->toIso8601String(),
                'updated_at' => $user->updated_at->toIso8601String(),
            ],
        ], 200);
    }

    /**
     * Update user password
     */
    public function updatePassword(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
                'data' => null,
            ], 401);
        }

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'new_password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if (! Hash::check($validated['current_password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Current password is incorrect',
                'data' => null,
            ], 400);
        }

        $user->update([
            'password' => $validated['new_password'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Password updated successfully',
            'data' => null,
        ], 200);
    }

    /**
     * Get user's preferences
     */
    public function preferences(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
                'data' => null,
            ], 401);
        }

        $customer = $user->customer;

        if (! $customer) {
            return response()->json([
                'success' => true,
                'message' => 'No preferences found',
                'data' => [
                    'preferred_locations' => [],
                    'preferred_barbers' => [],
                    'preferred_services' => [],
                    'haircut_notes' => null,
                ],
            ], 200);
        }

        return response()->json([
            'success' => true,
            'message' => 'Preferences retrieved successfully',
            'data' => [
                'preferred_locations' => $customer->preferred_locations ?? [],
                'preferred_barbers' => $customer->preferred_barbers ?? [],
                'preferred_services' => $customer->preferred_services ?? [],
                'haircut_notes' => $customer->haircut_notes,
            ],
        ], 200);
    }

    /**
     * Delete user account
     */
    public function delete(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
                'data' => null,
            ], 401);
        }

        $validated = $request->validate([
            'password' => ['required', 'string'],
        ]);

        if (! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Password is incorrect',
                'data' => null,
            ], 400);
        }

        // Cancel any active queue entries
        QueueEntry::where('customer_id', $user->id)
            ->whereIn('status', ['waiting', 'notified', 'confirmed'])
            ->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'cancelled_by' => 'customer',
                'cancellation_reason' => 'Account deleted',
            ]);

        // Delete tokens
        $user->tokens()->delete();

        // Soft delete or hard delete based on your preference
        $user->delete();

        return response()->json([
            'success' => true,
            'message' => 'Account deleted successfully',
            'data' => null,
        ], 200);
    }
}
