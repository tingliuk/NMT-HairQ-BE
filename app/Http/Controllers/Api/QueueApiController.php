<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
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

        $rules = [
            'services' => ['required', 'array'],
            'barber_id' => ['nullable', 'integer'],
        ];

        if ($isAuthenticated) {
            $rules['customer_name'] = ['nullable', 'string', 'max:255'];
            $rules['customer_phone'] = ['nullable', 'string', 'max:32'];
            $rules['customer_email'] = ['nullable', 'email', 'max:255'];
        } else {
            $rules['customer_name'] = ['required', 'string', 'max:255'];
            $rules['customer_phone'] = ['required', 'string', 'max:32'];
            $rules['customer_email'] = ['nullable', 'email', 'max:255'];
        }

        $validated = $request->validate($rules);

        $queueEntry = $this->queueService->addQueueEntry(array_merge($validated, [
            'location_id' => $location->id,
            'customer_id' => optional($request->user())->id,
        ]));

        return response()->json([
            'success' => true,
            'message' => 'Queue entry created',
            'data' => [
                'id' => $queueEntry->id,
                'position' => $queueEntry->position,
                'status' => $queueEntry->status,
                'estimated_wait_time' => $queueEntry->estimated_wait_time,
            ],
        ], 201);
    }

    public function show(Request $request, QueueEntry $queueEntry) : JsonResponse
    {
        // No authorisation check,control visibility in mobile app
        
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

    public function cancel(Request $request, QueueEntry $queueEntry) : JsonResponse
    {
        // No authorisation check,control visibility in mobile app
        
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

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
