<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\GuestToken;
use App\Models\Location;
use App\Models\QueueEntry;
use App\Services\QueueService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;

class QueueApiController extends Controller
{
    protected QueueService $queueService;

    public function __construct(QueueService $queueService)
    {
        $this->queueService = $queueService;
    }

    public function index(Location $location) : JsonResponse
    {
        $entries = $this->queueService->getQueueEntriesByLocation($location->id, [
            'status' => ['waiting', 'notified', 'confirmed', 'in_progress'],
        ]);

        $data = $entries->sortBy('position')->values()->map(function ($e) {
            return [
                'id' => $e->id,
                'position' => $e->position,
                'status' => $e->status,
                'customer_name' => $e->customer_name,
                'barber_name' => optional($e->barber?->user)->name,
                'services' => $e->service_names,
                'estimated_wait_time' => $e->estimated_wait_time,
            ];
        });

        $summary = $this->queueService->getQueueStatusByLocation($location->id);

        return response()->json([
            'success' => true,
            'message' => 'Data retrieved successfully',
            'data' => [
                'entries' => $data,
                'summary' => $summary,
            ],
        ], 200);
    }

    public function store(Request $request, Location $location) : JsonResponse
    {
        // Check if user is authenticated
        $user = $request->user();

        // If no user but token exists, authenticate manually
        if (! $user && $request->bearerToken()) {
            $token = PersonalAccessToken::findToken($request->bearerToken());
            if ($token) {
                $user = $token->tokenable;
                // Set user on request for downstream use
                $request->setUserResolver(fn () => $user);
            }
        }

        $isAuthenticated = (bool) $user;

        // Check if customer already has an active queue entry
        if ($isAuthenticated && $user) {
            $existingEntry = QueueEntry::where('customer_id', $user->id)
                ->whereIn('status', ['waiting', 'notified', 'confirmed', 'in_progress'])
                ->first();

            if ($existingEntry) {
                return response()->json([
                    'success' => false,
                    'message' => 'You already have an active queue entry. Please complete or cancel your existing queue entry before joining a new one.',
                    'data' => [
                        'existing_queue_entry_id' => $existingEntry->id,
                    ],
                ], 409);
            }
        }

        $rules = [
            'services' => ['required', 'array'],
            'barber_id' => ['nullable', 'integer'],
            'device_token' => ['nullable', 'string', 'min:100', 'max:500', 'regex:/^[A-Za-z0-9_:\-.]+$/'],
            'device_type' => ['nullable', 'string', 'in:web,android,ios'],
            'device_id' => ['nullable', 'string', 'max:255'],
            'app_version' => ['nullable', 'string', 'max:50'],
        ];

        if ($isAuthenticated) {
            $rules['customer_name'] = ['nullable', 'string', 'max:255'];
            $rules['customer_phone'] = ['nullable', 'string', 'max:32'];
        } else {
            $rules['customer_name'] = ['required', 'string', 'max:255'];
            $rules['customer_phone'] = ['required', 'string', 'max:32'];
        }

        $validated = $request->validate($rules);

        // For guest users, check by phone number after validation
        if (! $isAuthenticated) {
            $existingEntry = QueueEntry::where('customer_phone', $validated['customer_phone'])
                ->whereIn('status', ['waiting', 'notified', 'confirmed', 'in_progress'])
                ->first();

            if ($existingEntry) {
                return response()->json([
                    'success' => false,
                    'message' => 'You already have an active queue entry. Please complete or cancel your existing queue entry before joining a new one.',
                    'data' => [
                        'existing_queue_entry_id' => $existingEntry->id,
                    ],
                ], 409);
            }
        }

        $queueEntry = $this->queueService->addQueueEntry(array_merge($validated, [
            'location_id' => $location->id,
            'customer_id' => optional($request->user())->id,
            'device_token' => $validated['device_token'] ?? null,
        ]));

        $responseData = [
            'id' => $queueEntry->id,
            'position' => $queueEntry->position,
            'status' => $queueEntry->status,
            'estimated_wait_time' => $queueEntry->estimated_wait_time,
        ];

        // Generate guest token for guests
        if (! $isAuthenticated) {
            $tokenData = GuestToken::generate(
                $validated['customer_name'],
                $validated['customer_phone'],
            );

            $responseData['guest_token'] = $tokenData['plainToken'];
        }

        return response()->json([
            'success' => true,
            'message' => 'Queue entry created',
            'data' => $responseData,
        ], 201);
    }

    public function show(Request $request, Location $location, QueueEntry $queueEntry) : JsonResponse
    {
        $user = $request->user();

        // If no user but token exists, authenticate manually
        if (! $user && $request->bearerToken()) {
            $token = PersonalAccessToken::findToken($request->bearerToken());
            if ($token) {
                $user = $token->tokenable;
            }
        }

        // Verify user owns the queue entry
        if ($user) {
            if ($queueEntry->customer_id !== $user->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'You are not authorised to view this queue entry',
                ], 403);
            }
        } else {
            // Guest user: verify via guest token
            $authorised = false;

            $guestToken = $request->header('X-Guest-Token');
            if ($guestToken) {
                $token = GuestToken::findValidToken($guestToken);
                if ($token && $token->customer_phone === $queueEntry->customer_phone) {
                    $token->updateLastUsed();
                    $authorised = true;
                }
            }

            if (! $authorised) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid guest token',
                ], 403);
            }
        }

        $queueEntry->load(['location', 'barber.user', 'customer']);

        return response()->json([
            'success' => true,
            'message' => 'Data retrieved successfully',
            'data' => [
                'id' => $queueEntry->id,
                'position' => $queueEntry->position,
                'status' => $queueEntry->status,
                'customer_name' => $queueEntry->customer_name,
                'customer_phone' => $queueEntry->customer_phone,
                'customer_email' => $queueEntry->customer_email,
                'barber_name' => optional($queueEntry->barber?->user)->name,
                'services' => $queueEntry->service_names,
                'estimated_wait_time' => $queueEntry->estimated_wait_time,
                'estimated_start_time' => $queueEntry->estimated_start_time?->toIso8601String(),
                'estimated_end_time' => $queueEntry->estimated_end_time?->toIso8601String(),
                'location' => [
                    'id' => $queueEntry->location->id,
                    'name' => $queueEntry->location->name,
                ],
            ],
        ], 200);
    }

    public function cancel(Request $request, Location $location, QueueEntry $queueEntry) : JsonResponse
    {
        $user = $request->user();

        // If no user but token exists, authenticate manually
        if (! $user && $request->bearerToken()) {
            $token = PersonalAccessToken::findToken($request->bearerToken());
            if ($token) {
                $user = $token->tokenable;
            }
        }

        // Validate request
        $rules = ['reason' => ['nullable', 'string', 'max:255']];
        if (! $user) {
            $rules['guest_token'] = ['nullable', 'string'];
        }
        $validated = $request->validate($rules);

        // Verify user owns the queue entry
        if ($user) {
            if ($queueEntry->customer_id !== $user->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'You are not authorised to cancel this queue entry',
                ], 403);
            }
        } else {
            // Guest user: verify via guest token
            $authorised = false;

            $guestToken = $request->header('X-Guest-Token');
            if ($guestToken) {
                $token = GuestToken::findValidToken($guestToken);
                if ($token && $token->customer_phone === $queueEntry->customer_phone) {
                    $token->updateLastUsed();
                    $authorised = true;
                }
            }

            if (! $authorised) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid guest token',
                ], 403);
            }
        }

        $updated = $this->queueService->markAsCancelled($queueEntry->id, 'customer', $validated['reason'] ?? null);

        return response()->json([
            'success' => true,
            'message' => 'Queue entry cancelled',
            'data' => [
                'id' => $updated->id,
                'status' => $updated->status,
            ],
        ], 200);
    }
}
