<?php

namespace App\Services;

use App\Models\Location;
use App\Models\QueueEntry;
use App\Services\QueueService;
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
     * Get event data for customer added
     */
    private function getCustomerAddedData(QueueEntry $queueEntry): array
    {
        $barberWaitTime = $queueEntry->barber_id ? 
            app(QueueService::class)->calculateBarberQueueWaitTime($queueEntry->location_id, $queueEntry->barber_id) : 
            null;

        return [
            'queue_entry_id' => $queueEntry->id,
            'barber_id' => $queueEntry->barber_id,
            'customer_name' => $queueEntry->customer ? $queueEntry->customer->name : $queueEntry->customer_name,
            'customer_phone' => $queueEntry->customer ? $queueEntry->customer->phone : $queueEntry->customer_phone,
            'customer_id' => $queueEntry->customer_id,
            'position' => $queueEntry->position,
            'estimated_wait_time' => $queueEntry->estimated_wait_time,
            'estimated_start_time' => $queueEntry->estimated_start_time,
            'service_names' => $queueEntry->service_names,
            'service_names_string' => $queueEntry->service_names_string,
            'type' => $queueEntry->type,
            'current_queue_length' => $queueEntry->location->activeQueueEntries()->count(),
            'barber_queue_length' => $queueEntry->barber_id ? $queueEntry->location->activeQueueEntries()->where('barber_id', $queueEntry->barber_id)->count() : null,
            'barber_wait_time' => $barberWaitTime,  // ✅ Add per-barber wait time
            'added_at' => $queueEntry->created_at,
            'event_type' => 'customer.added',
            'timestamp' => now()->toISOString(),
        ];
    }

    /**
     * Get event data for customer status changed
     */
    private function getCustomerStatusChangedData(QueueEntry $queueEntry, string $status): array
    {
        return [
            'queue_entry_id' => $queueEntry->id,
            'barber_id' => $queueEntry->barber_id,
            'customer_name' => $queueEntry->customer ? $queueEntry->customer->name : $queueEntry->customer_name,
            'customer_phone' => $queueEntry->customer ? $queueEntry->customer->phone : $queueEntry->customer_phone,
            'customer_id' => $queueEntry->customer_id,
            'position' => $queueEntry->position,
            'estimated_wait_time' => $queueEntry->estimated_wait_time,
            'estimated_start_time' => $queueEntry->estimated_start_time,
            'service_names' => $queueEntry->service_names,
            'service_names_string' => $queueEntry->service_names_string,
            'type' => $queueEntry->type,
            'status' => $status,
            'status_changed_at' => now(),
            'current_queue_length' => $queueEntry->location->activeQueueEntries()->count(),
            'barber_queue_length' => $queueEntry->barber_id ? $queueEntry->location->activeQueueEntries()->where('barber_id', $queueEntry->barber_id)->count() : null,
            'event_type' => 'customer.status_changed',
            'timestamp' => now()->toISOString(),
        ];
    }

    /**
     * Get event data for customer left
     */
    private function getCustomerLeftData(QueueEntry $queueEntry, string $reason): array
    {
        return [
            'queue_entry_id' => $queueEntry->id,
            'barber_id' => $queueEntry->barber_id,
            'customer_name' => $queueEntry->customer ? $queueEntry->customer->name : $queueEntry->customer_name,
            'customer_phone' => $queueEntry->customer ? $queueEntry->customer->phone : $queueEntry->customer_phone,
            'customer_id' => $queueEntry->customer_id,
            'position' => $queueEntry->position,
            'reason' => $reason,
            'left_at' => now(),
            'current_queue_length' => $queueEntry->location->activeQueueEntries()->count(),
            'barber_queue_length' => $queueEntry->barber_id ? $queueEntry->location->activeQueueEntries()->where('barber_id', $queueEntry->barber_id)->count() : null,
            'event_type' => 'customer.left',
            'timestamp' => now()->toISOString(),
        ];
    }

    /**
     * Get event data for queue status updated
     */
    private function getQueueStatusUpdatedData(Location $location, array $additionalData = []): array
    {
        $queueService = app(QueueService::class);
        $perBarberStats = $queueService->getPerBarberQueueStats($location->id);

        return array_merge([
            'location_id' => $location->id,
            'location_name' => $location->name,
            'current_queue_length' => $location->activeQueueEntries()->count(),
            'estimated_wait_time' => $location->getCurrentEstimatedWaitTime(),
            
            // per-barber snapshot for UI (id => {length, wait, name, availability})
            'barber_snapshots' => $perBarberStats,
            
            // Summary statistics
            'shortest_queue_barber' => $this->getShortestQueueBarber($perBarberStats),
            'longest_queue_barber' => $this->getLongestQueueBarber($perBarberStats),
            
            'updated_at' => now(),
            'event_type' => 'queue.updated',
            'timestamp' => now()->toISOString(),
        ], $additionalData);
    }

    /**
     * Get barber with shortest queue.
     */
    private function getShortestQueueBarber(array $barberStats): ?array
    {
        if (empty($barberStats)) {
            return null;
        }

        $shortest = null;
        foreach ($barberStats as $barber) {
            if ($shortest === null || $barber['queue_length'] < $shortest['queue_length']) {
                $shortest = $barber;
            }
        }

        return $shortest;
    }

    /**
     * Get barber with longest queue.
     */
    private function getLongestQueueBarber(array $barberStats): ?array
    {
        if (empty($barberStats)) {
            return null;
        }

        $longest = null;
        foreach ($barberStats as $barber) {
            if ($longest === null || $barber['queue_length'] > $longest['queue_length']) {
                $longest = $barber;
            }
        }

        return $longest;
    }
}
