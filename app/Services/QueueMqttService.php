<?php

namespace App\Services;

use App\Models\Location;
use App\Models\QueueEntry;
use App\Traits\PublishesToMqtt;

/**
 * QueueMqttService - Handles MQTT publishing for queue events
 */
class QueueMqttService
{
    use PublishesToMqtt;

    /**
     * Handle customer added to queue
     */
    public function handleCustomerAdded(QueueEntry $queueEntry): void
    {
        $eventData = $this->getCustomerAddedData($queueEntry);
        
        // Publish to general location topic (all customers see this)
        $this->publishToGeneralQueueMqtt('customer.added', $eventData, $queueEntry->location_id);
        
        // Publish to customer-specific topic (personal position tracking)
        if ($queueEntry->customer_id) {
            $this->publishToCustomerMqtt('customer.added', $eventData, $queueEntry->customer_id);
        }
        
        // Also publish queue.updated to refresh the entire queue list for web clients
        $location = $queueEntry->location;
        $this->handleQueueStatusUpdated($location);
    }

    /**
     * Handle customer status changed
     */
    public function handleCustomerStatusChanged(QueueEntry $queueEntry, string $status): void
    {
        $eventData = $this->getCustomerStatusChangedData($queueEntry, $status);
        
        // Publish to general location topic
        $this->publishToGeneralQueueMqtt('customer.status_changed', $eventData, $queueEntry->location_id);
        
        // Publish to customer-specific topic
        if ($queueEntry->customer_id) {
            $this->publishToCustomerMqtt('customer.status_changed', $eventData, $queueEntry->customer_id);
        }
        
        // Also publish queue.updated to refresh the entire queue list for web clients
        $location = $queueEntry->location;
        $this->handleQueueStatusUpdated($location);
    }

    /**
     * Handle customer left queue
     */
    public function handleCustomerLeft(QueueEntry $queueEntry, string $reason = 'left'): void
    {
        $eventData = $this->getCustomerLeftData($queueEntry, $reason);
        
        // Publish to general location topic
        $this->publishToGeneralQueueMqtt('customer.left', $eventData, $queueEntry->location_id);
        
        // Publish to customer-specific topic
        if ($queueEntry->customer_id) {
            $this->publishToCustomerMqtt('customer.left', $eventData, $queueEntry->customer_id);
        }
        
        // Also publish queue.updated to refresh the entire queue list for web clients
        $location = $queueEntry->location;
        $this->handleQueueStatusUpdated($location);
    }

    /**
     * Handle queue status updated
     */
    public function handleQueueStatusUpdated(Location $location, array $additionalData = []): void
    {
        $eventData = $this->getQueueStatusUpdatedData($location, $additionalData);
        
        // Publish to general location topic
        $this->publishToGeneralQueueMqtt('queue.updated', $eventData, $location->id);
    }

    /**
     * Handle customer wait time notification (when wait time < 20 minutes)
     * This sends an in-app notification that the customer's turn is coming soon
     */
    public function handleCustomerWaitTimeNotification(QueueEntry $queueEntry): void
    {
        $eventData = $this->getCustomerWaitTimeNotificationData($queueEntry);
        
        \Log::info('Sending wait time notification', [
            'queue_entry_id' => $queueEntry->id,
            'customer_name' => $queueEntry->customer_name,
            'customer_id' => $queueEntry->customer_id,
            'location_id' => $queueEntry->location_id,
            'wait_time' => $queueEntry->estimated_wait_time,
        ]);
        
        // Publish to general location topic (for web clients and mobile app)
        // This is the main topic that mobile app subscribes to
        $this->publishToGeneralQueueMqtt('customer.wait_time_notification', $eventData, $queueEntry->location_id);
        
        // Publish to customer-specific topic (for mobile app if customer_id exists)
        if ($queueEntry->customer_id) {
            $this->publishToCustomerMqtt('customer.wait_time_notification', $eventData, $queueEntry->customer_id);
        }
        
        \Log::info('Wait time notification published', [
            'queue_entry_id' => $queueEntry->id,
            'published_to_location' => true,
            'published_to_customer' => (bool) $queueEntry->customer_id,
        ]);
    }

    /**
     * Get event data for customer added
     */
    private function getCustomerAddedData(QueueEntry $queueEntry): array
    {
        return array_merge($this->buildBaseCustomerData($queueEntry), [
            'barber_wait_time' => $queueEntry->barber_id ?
                app(QueueService::class)->calculateBarberQueueWaitTime($queueEntry->location_id, $queueEntry->barber_id) : null,
            'added_at' => $queueEntry->created_at,
            'event_type' => 'customer.added',
            'timestamp' => now()->toISOString(),
        ]);
    }

    /**
     * Get event data for customer status changed
     */
    private function getCustomerStatusChangedData(QueueEntry $queueEntry, string $status): array
    {
        return array_merge($this->buildBaseCustomerData($queueEntry), [
            'status' => $status,
            'status_changed_at' => now(),
            'event_type' => 'customer.status_changed',
            'timestamp' => now()->toISOString(),
        ]);
    }

    /**
     * Get event data for customer left
     */
    private function getCustomerLeftData(QueueEntry $queueEntry, string $reason): array
    {
        return array_merge($this->buildBaseCustomerData($queueEntry), [
            'reason' => $reason,
            'left_at' => now(),
            'event_type' => 'customer.left',
            'timestamp' => now()->toISOString(),
        ]);
    }

    /**
     * Build base customer data for all events
     */
    private function buildBaseCustomerData(QueueEntry $queueEntry): array
    {
        return [
            'queue_entry_id' => $queueEntry->id,
            'barber_id' => $queueEntry->barber_id,
            'customer_name' => $queueEntry->customer_name,
            'customer_phone' => $queueEntry->customer_phone,
            'customer_id' => $queueEntry->customer_id,
            'position' => $queueEntry->position,
            'estimated_wait_time' => $queueEntry->estimated_wait_time,
            'estimated_start_time' => $queueEntry->estimated_start_time,
            'service_names' => $queueEntry->service_names,
            'service_names_string' => $queueEntry->service_names_string,
            'type' => $queueEntry->type,
            'current_queue_length' => $queueEntry->location->activeQueueEntries()->count(),
            'barber_queue_length' => $queueEntry->barber_id ?
                $queueEntry->location->activeQueueEntries()->where('barber_id', $queueEntry->barber_id)->count() : null,
        ];
    }

    /**
     * Get event data for customer wait time notification
     */
    private function getCustomerWaitTimeNotificationData(QueueEntry $queueEntry): array
    {
        $barberName = $queueEntry->barber && $queueEntry->barber->user
            ? $queueEntry->barber->user->name
            : 'Available Barber';
        
        $waitTime = $queueEntry->estimated_wait_time;
        
        // Customize message based on wait time
        if ($waitTime == 0) {
            $message = "Your turn is now! Please confirm you're coming.";
        } else {
            $message = "Your turn is coming soon! You're next in approximately {$waitTime} minutes.";
        }
        
        return array_merge($this->buildBaseCustomerData($queueEntry), [
            'barber_name' => $barberName,
            'message' => $message,
            'notification_type' => 'wait_time_alert',
            'requires_action' => true, // Indicates user needs to confirm or cancel
            'event_type' => 'customer.wait_time_notification',
            'timestamp' => now()->toISOString(),
        ]);
    }

    /**
     * Get event data for queue status updated
     */
    private function getQueueStatusUpdatedData(Location $location, array $additionalData = []): array
    {
        $queueService = app(QueueService::class);
        
        // Get active queue entries for sidebar (waiting, notified, confirmed)
        $activeQueues = QueueEntry::query()
            ->where('location_id', $location->id)
            ->whereIn('status', ['waiting', 'notified', 'confirmed'])
            ->with('barber', 'customer')
            ->orderBy('barber_id', 'asc')
            ->orderBy('position', 'asc')
            ->orderBy('created_at', 'asc')
            ->get();

        // Format sidebar data - convert Collection to array with numeric keys
        $queuesForSidebar = $activeQueues->groupBy('barber_id')->map(function ($barberQueues) {
            return $barberQueues->map(function ($entry) {
                return [
                    'id' => $entry->id,
                    'customer_name' => $entry->customer_name,
                    'customer_phone' => $entry->customer_phone,
                    'status' => $entry->status,
                    'service_names_string' => $entry->service_names_string,
                    'total_duration' => $entry->total_duration,
                    'position' => $entry->position,
                    'created_at' => $entry->created_at ? $entry->created_at->toISOString() : null,
                ];
            })->values()->toArray();
        })->toArray();
        
        // Ensure barber_id keys are strings (for JSON compatibility)
        $queuesForSidebarArray = [];
        foreach ($queuesForSidebar as $barberId => $customers) {
            $queuesForSidebarArray[(string)$barberId] = $customers;
        }
        
        $eventData = array_merge([
            'location_id' => $location->id,
            'location_name' => $location->name,
            'current_queue_length' => $location->activeQueueEntries()->count(),
            'estimated_wait_time' => $location->getCurrentEstimatedWaitTime(),
            'barber_snapshots' => $queueService->getPerBarberQueueStats($location->id),
            'queues_for_sidebar' => $queuesForSidebarArray,
            'updated_at' => now()->toISOString(),
            'event_type' => 'queue.updated',
            'timestamp' => now()->toISOString(),
        ], $additionalData);
        
        // Log for debugging
        \Log::info('QueueMqttService: Publishing queue.updated', [
            'location_id' => $location->id,
            'queue_length' => $eventData['current_queue_length'],
            'has_queues_for_sidebar' => ! empty($eventData['queues_for_sidebar']),
            'barber_count' => count($eventData['queues_for_sidebar'] ?? []),
            'barber_ids' => array_keys($eventData['queues_for_sidebar'] ?? []),
        ]);
        
        return $eventData;
    }
}
