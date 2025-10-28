<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Location;
use App\Models\Service;
use App\Services\QueueService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class CustomerBookingController extends Controller
{
    protected QueueService $queueService;

    public function __construct(QueueService $queueService)
    {
        $this->queueService = $queueService;
    }

    /**
     * Display booking dashboard with locations and services.
     * All data is loaded upfront to avoid API calls during booking flow.
     */
    public function index()
    {
        $locations = Location::select('id', 'name', 'address', 'phone', 'email')
            ->where('status', 'active') // Only show active locations to customers
            ->with(['users' => function ($q) {
                $q->role('barber')
                  ->select('users.id', 'users.name')
                  ->orderBy('users.name');
            }])
            ->orderBy('name')
            ->get()
            ->map(function ($location) {
                // Map users to barbers with their barber_id from the barbers table
                $location->barbers = $location->users->map(function ($user) use ($location) {
                    // Get the barber record for this user
                    $barber = \App\Models\Barber::where('user_id', $user->id)->first();
                    
                    return [
                        'id' => $barber ? $barber->id : null, // Barber ID from barbers table
                        'name' => $user->name,
                        'location_id' => $location->id,
                        'locations' => [['id' => $location->id, 'name' => $location->name]],
                    ];
                })->filter(fn ($barber) => $barber['id'] !== null); // Remove any users without barber records
                
                unset($location->users);

                return $location;
            });

        $categories = Category::with(['services' => function ($q) {
            $q->where('status', true)
                ->select('id', 'category_id', 'name', 'description', 'price', 'duration_minutes')
                ->orderBy('name');
        }])
            ->select('id', 'name')
            ->get();

        return view('customers-booking.dashboard', compact('locations', 'categories'));
    }

    /**
     * Add customer to queue.
     * Supports both authenticated users and guests.
     */
    public function joinQueue(Request $request)
    {
        $isAuthenticated = auth()->check();
        
        $validated = $request->validate([
            'location_id' => 'required|exists:locations,id',
            'service_id' => 'required|exists:services,id',
            'barber_id' => 'nullable|exists:users,id',
            'guest_name' => $isAuthenticated ? 'nullable' : 'required|string|max:255',
            'guest_phone' => $isAuthenticated ? 'nullable' : ['required', 'string', 'regex:/^(?:\+?61|0)[2-478](?:[ -]?[0-9]){8}$/'],
        ]);

        try {
            $customerId = auth()->id();
            $customerName = $customerId ? auth()->user()->name : $validated['guest_name'];
            $customerPhone = $customerId ? auth()->user()->phone : $validated['guest_phone'];

            // Verify location is active
            $location = Location::find($validated['location_id']);
            if (! $location || $location->status !== 'active') {
                return response()->json([
                    'success' => false,
                    'message' => 'This location is currently not accepting bookings.',
                ], 400);
            }

            // Prevent duplicate queue entries: cancel existing entry before creating new one
            if ($customerId) {
                $existingEntry = \App\Models\QueueEntry::where('customer_id', $customerId)
                    ->where('status', 'waiting')
                    ->first();
                
                if ($existingEntry) {
                    $this->queueService->markAsCancelled(
                        $existingEntry->id,
                        'customer',
                        'Rejoined queue'
                    );
                    Log::info("Removed existing queue entry for customer", [
                        'customer_id' => $customerId,
                        'old_entry_id' => $existingEntry->id,
                    ]);
                }
            }

            $data = [
                'customer_id' => $customerId,
                'customer_name' => $customerName,
                'customer_phone' => $customerPhone,
                'location_id' => $validated['location_id'],
                'service_id' => $validated['service_id'],
                'barber_id' => $validated['barber_id'] ?? null,
            ];

            $queueEntry = $this->addToQueue($data);

            return response()->json([
                'success' => true,
                'message' => 'Successfully joined the queue',
                'queue_entry_id' => $queueEntry->id,
            ]);
        } catch (\Exception $e) {
            Log::error('Join queue error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display queue status page for a customer.
     * Shows real-time queue position and estimated wait time.
     */
    public function show($queueEntryId)
    {
        $queueEntry = \App\Models\QueueEntry::with(['barber.user'])->findOrFail($queueEntryId);
        $locationId = $queueEntry->location_id;
        
        $estimatedWaitTime = $this->queueService->calculateWaitTimeForPosition(
            $queueEntry->location_id,
            $queueEntry->position,
            $queueEntry->barber_id
        );
        
        $totalInBarberQueue = \App\Models\QueueEntry::where('barber_id', $queueEntry->barber_id)
            ->whereIn('status', ['waiting', 'notified', 'confirmed', 'in_progress'])
            ->count();
        
        $position = $queueEntry->position;
        
        return view('customers-booking.queue-position', compact(
            'queueEntryId',
            'locationId',
            'position',
            'estimatedWaitTime',
            'totalInBarberQueue'
        ));
    }

    /**
     * Get current queue status for a customer.
     * Returns position, wait time, and full barber queue.
     */
    public function getQueueStatus($queueEntryId)
    {
        try {
            $queueEntry = \App\Models\QueueEntry::with(['barber.user', 'location'])->findOrFail($queueEntryId);
            
            $barberId = $queueEntry->barber_id;
            
            $estimatedWaitTime = $this->queueService->calculateWaitTimeForPosition(
                $queueEntry->location_id,
                $queueEntry->position,
                $queueEntry->barber_id
            );
            
            $barberQueue = [];
            if ($barberId) {
                $entries = \App\Models\QueueEntry::where('barber_id', $barberId)
                    ->whereIn('status', ['waiting', 'notified', 'confirmed', 'in_progress'])
                    ->orderBy('position')
                    ->get();
                    
                $barberQueue = $entries->map(function ($entry) use ($queueEntryId) {
                    return [
                        'id' => $entry->id,
                        'position' => $entry->position,
                        'customer_name' => $entry->customer_name,
                        'service_duration' => $entry->total_duration,
                        'is_current_user' => $entry->id == $queueEntryId,
                    ];
                })->values()->toArray();
            }

            $barberQueuePosition = collect($barberQueue)
                ->search(fn ($item) => $item['is_current_user']);
            
            $barberQueuePosition = $barberQueuePosition !== false ? $barberQueuePosition + 1 : $queueEntry->position;

            return response()->json([
                'success' => true,
                'position' => $barberQueuePosition,
                'estimated_wait_time' => $estimatedWaitTime,
                'barber_name' => $queueEntry->barber->user->name ?? 'Unknown Barber',
                'location_id' => $queueEntry->location_id,
                'barber_queue' => $barberQueue,
                'total_in_barber_queue' => count($barberQueue),
            ]);
        } catch (\Exception $e) {
            Log::error('Get queue status error', [
                'message' => $e->getMessage(),
                'queueEntryId' => $queueEntryId,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch queue status',
            ], 500);
        }
    }

    /**
     * Customer voluntarily leaves the queue.
     * Validates authorization and updates queue status via MQTT.
     */
    public function leaveQueue($queueEntryId)
    {
        try {
            $queueEntry = \App\Models\QueueEntry::findOrFail($queueEntryId);
            
            if (auth()->check() && $queueEntry->customer_id !== auth()->id()) {
                return response()->json([
                    'success' => false,
                    'message' => 'You are not authorized to leave this queue.',
                ], 403);
            }

            if (in_array($queueEntry->status, ['completed', 'cancelled', 'no_show'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'This queue entry is already ' . $queueEntry->status,
                ], 400);
            }

            $this->queueService->markAsCancelled($queueEntry->id, 'customer', 'customer_left');

            Log::info("Customer voluntarily left queue", [
                'queue_entry_id' => $queueEntry->id,
                'customer_name' => $queueEntry->customer_name,
                'location_id' => $queueEntry->location_id,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'You have successfully left the queue.',
            ]);
        } catch (\Exception $e) {
            Log::error('Leave queue error', [
                'message' => $e->getMessage(),
                'queueEntryId' => $queueEntryId,
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to leave the queue. Please try again.',
            ], 500);
        }
    }

    /**
     * Add a customer to the queue.
     */
    public function addToQueue(array $data)
    {
        $service = Service::select('id', 'name', 'duration_minutes', 'price')
            ->findOrFail($data['service_id']);

        $queueEntry = $this->queueService->addQueueEntry([
            'location_id' => $data['location_id'],
            'customer_id' => $data['customer_id'] ?? null,
            'barber_id' => $data['barber_id'] ?? null,
            'services' => [[
                'service_id' => $service->id,
                'name' => $service->name,
                'duration_minutes' => $service->duration_minutes,
                'price' => $service->price,
            ]],
            'customer_name' => $data['customer_name'],
            'customer_phone' => $data['customer_phone'],
            'type' => 'walk_in',
        ]);

        return $queueEntry;
    }
}
