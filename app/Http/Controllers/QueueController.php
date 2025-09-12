<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\Service;
use App\Models\QueueEntry;
use App\Services\QueueService;
use App\Orchestrators\QueueEventOrchestrator;
use App\Http\Requests\JoinQueueRequest;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class QueueController extends Controller
{
    protected QueueService $queueService;
    protected QueueEventOrchestrator $eventOrchestrator;

    public function __construct(QueueService $queueService, QueueEventOrchestrator $eventOrchestrator)
    {
        $this->queueService = $queueService;
        $this->eventOrchestrator = $eventOrchestrator;
    }

    /**
     * Show location selection page.
     */
    public function index(): View
    {
        $locations = Location::where('status', 'active')->get()
            ->map(function ($location) {
                $queueStatus = $this->queueService->getQueueStatusByLocation($location->id);
                return [
                    'id' => $location->id,
                    'name' => $location->name,
                    'address' => $location->address,
                    'phone' => $location->phone,
                    'is_open' => $location->isCurrentlyOpen(),
                    'current_wait_time' => $queueStatus['estimated_wait_time'],
                    'queue_length' => $queueStatus['current_length'],
                    'accepts_walk_ins' => $queueStatus['is_accepting_walk_ins'],
                    'accepts_appointments' => $queueStatus['is_accepting_appointments'],
                ];
            });

        return view('queue.index', compact('locations'));
    }

    /**
     * Show queue options for a specific location.
     */
    public function showQueueStatus(Location $location): View
    {
        $services = $location->services()->where('status', 'active')->get();
        $queueStatus = $this->queueService->getQueueStatusByLocation($location->id);

        return view('queue.location', compact('location', 'services', 'queueStatus'));
    }

    /**
     * Show customer's queue entry status.
     */
    public function showQueueEntryStatus(QueueEntry $queueEntry): View
    {
        $queueStatus = $this->queueService->getQueueEntryStatus($queueEntry->id);
        
        return view('queue.queueEntryStatus', compact('queueEntry', 'queueStatus'));
    }

    /**
     * Show join queue form.
     */
    public function joinForm(Location $location): View
    {
        $services = $location->services()->where('status', 'active')->get();
        $queueStatus = $this->queueService->getQueueStatusByLocation($location->id);

        if (!$queueStatus['is_accepting_walk_ins']) {
            return redirect()->route('queue.location', $location)
                ->with('error', 'This location is not currently accepting walk-ins.');
        }

        return view('queue.join', compact('location', 'services', 'queueStatus'));
    }

    /**
     * Show make appointment form.
     */
    public function appointmentForm(Location $location): View
    {
        $services = $location->services()->where('status', 'active')->get();
        $queueStatus = $this->queueService->getQueueStatusByLocation($location->id);

        if (!$queueStatus['is_accepting_appointments']) {
            return redirect()->route('queue.location', $location)
                ->with('error', 'This location is not currently accepting appointments.');
        }

        return view('queue.appointment', compact('location', 'services', 'queueStatus'));
    }

    /**
     * Add customer to queue.
     */
    public function joinQueue(JoinQueueRequest $request, Location $location): RedirectResponse
    {
        try {
            // Prepare services data with full service information
            $services = [];
            foreach ($request->services as $serviceData) {
                $service = Service::findOrFail($serviceData['service_id']);
                $services[] = [
                    'service_id' => $service->id,
                    'name' => $service->name,
                    'duration_minutes' => $service->duration_minutes,
                    'price' => $service->price,
                ];
            }
            
            $queueData = [
                'location_id' => $location->id,
                'customer_id' => auth()->id(), 
                'services' => $services,
                'customer_name' => $request->customer_name,
                'customer_phone' => $request->customer_phone,
                'customer_email' => $request->customer_email,
                'type' => 'walk_in',
                'customer_notes' => $request->customer_notes,
            ];

            $queueEntry = $this->queueService->addQueueEntry($queueData);

            return redirect()->route('queue.queueEntryStatus', $queueEntry)
                ->with('success', 'You have been added to the queue!');

        } catch (\Exception $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Make an appointment.
     */
    public function makeAppointment(JoinQueueRequest $request, Location $location): RedirectResponse
    {
        try {
            // Prepare services data with full service information
            $services = [];
            foreach ($request->services as $serviceData) {
                $service = Service::findOrFail($serviceData['service_id']);
                $services[] = [
                    'service_id' => $service->id,
                    'name' => $service->name,
                    'duration_minutes' => $service->duration_minutes,
                    'price' => $service->price,
                ];
            }
            
            $queueData = [
                'location_id' => $location->id,
                'customer_id' => auth()->id(), // Can be null for anonymous customers
                'services' => $services,
                'customer_name' => $request->customer_name,
                'customer_phone' => $request->customer_phone,
                'customer_email' => $request->customer_email,
                'type' => 'appointment',
                'scheduled_time' => $request->scheduled_time,
                'customer_notes' => $request->customer_notes,
            ];

            $queueEntry = $this->queueService->addQueueEntry($queueData);    

            return redirect()->route('queue.queueEntryStatus', $queueEntry)
                ->with('success', 'Your appointment has been scheduled!');

        } catch (\Exception $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }


    /**
     * Cancel queue entry.
     */
    public function cancel(Request $request, QueueEntry $queueEntry): RedirectResponse
    {
        try {
            // Determine who is cancelling based on user role
            $cancelledBy = $this->determineCancellerRole();
            
            if (isset($request->reason)) {
                $reason = $request->reason;
            } else {
                $reason = $this->getCancellationReason($cancelledBy);
            }
            
            $cancelledQueueEntry = $this->queueService->markAsCancelled(
                $queueEntry->id,
                $cancelledBy,
                $reason
            );
            
            // Handle events and notifications
            $this->eventOrchestrator->handleCustomerCancelled($cancelledQueueEntry, $cancelledBy, $reason);

            return redirect()->route('queue.index')
                ->with('success', 'Your queue entry has been cancelled.');

        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Determine the role of the user cancelling the queue entry.
     */
    private function determineCancellerRole(): string
    {
        $user = auth()->user();
        
        if (!$user) {
            return 'customer';
        }

        $role = $user->roles->pluck('name')->first();
        
        return match($role) {
            'super admin' => 'super admin',
            'admin' => 'admin',
            'barber' => 'barber',
            'customer' => 'customer',
            default => 'user'
        };
    }

    /**
     * Get appropriate cancellation reason based on the canceller's role.
     */
    private function getCancellationReason(string $cancelledBy): string
    {
        return match($cancelledBy) {
            'super admin' => 'Cancelled by Super Admin',
            'admin' => 'Cancelled by Admin',
            'barber' => 'Cancelled by Barber',
            'customer' => 'Cancelled by Customer',
            'anonymous' => 'Cancelled by Customer',
            default => 'Cancelled by ' . ucfirst($cancelledBy)
        };
    }
}
