<?php

namespace App\Http\Controllers;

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

    // Step 1: Start Page
    public function index()
    {
        return view('customers-booking.dashboard'); // your welcome page
    }

    /**
     * Add a customer (guest or authenticated) to the queue.
     * $data must include:
     * - customer_id (nullable)
     * - customer_name
     * - customer_phone
     * - location_id
     * - service_id
     * - barber_id (nullable)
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

        // 🟢 TEST LOGIC: mark customer #26 as completed after 10s
        dispatch(function () {
            Log::info("🚪 Simulating customer #{queueEntry->id} leaving queue");
            app(QueueService::class)->markAsCompleted(41);
            app(\App\Services\MqttService::class)->publish('test/topic', ['msg' => 'hello']);
        })->delay(now()->addSeconds(10));
        return $queueEntry;
    }
}
