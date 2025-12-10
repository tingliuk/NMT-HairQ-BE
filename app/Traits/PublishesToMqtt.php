<?php

namespace App\Traits;

use App\Services\MqttService;

trait PublishesToMqtt
{
    /**
     * Publish event data to MQTT
     */
    protected function publishToGeneralQueueMqtt(string $eventType, array $data, int $locationId): void
    {
        try {
            $mqttService = app(MqttService::class);
            $topicMapping = [
                'customer.added' => 'queue.add',
                'customer.left' => 'queue.leave',
                'queue.updated' => 'queue.status',
                'customer.wait_time_notification' => 'queue.status', // Publish to status topic
            ];

            $topicKey = $topicMapping[$eventType] ?? 'queue.status';
            
            // Publish all events to the status topic so all clients receive updates
            // This ensures mobile and web clients subscribed to {location_id}/queue/status
            // receive all queue-related events
            // $topicKey = 'queue.status';
            $topic = $mqttService->getGeneralQueueTopic($topicKey, $locationId);
            
            // Add event type and timestamp to data
            $mqttData = array_merge($data, [
                'event_type' => $eventType,
                'timestamp' => now()->toISOString(),
            ]);

            // Publish to MQTT status topic (all clients listen to this)
            $mqttService->publish(
                $topic,
                $mqttData,
                $this->getMqttQos($eventType)
            );

        } catch (\Exception $e) {
            \Log::error("MQTT publish failed for {$eventType}: " . $e->getMessage());
        }
    }

    /**
     * Get appropriate QoS level for event type
     */
    protected function getMqttQos(string $eventType): int
    {
        $criticalEvents = [
            'customer.status_changed', // Critical for notifications and status changes
            'customer.left',           // Critical for queue updates
        ];

        return in_array($eventType, $criticalEvents) ? 2 : 1;
    }

    /**
     * Publish event data to customer-specific MQTT topic
     */
    protected function publishToCustomerMqtt(string $eventType, array $data, int $customerId): void
    {
        try {
            $mqttService = app(MqttService::class);
            
            // Map event types to customer-specific MQTT topics
            $customerTopicMapping = [
                'customer.added' => 'customer.queue_join',
                'customer.left' => 'customer.queue_leave',
                'customer.status_changed' => 'customer.status',
            ];

            $topicKey = $customerTopicMapping[$eventType] ?? 'status';
            
            // Add event type and timestamp to data
            $mqttData = array_merge($data, [
                'event_type' => $eventType,
                'timestamp' => now()->toISOString(),
            ]);

            // Publish to customer-specific MQTT topic
            $mqttService->publish(
                $mqttService->getCustomerTopic($topicKey, $customerId),
                $mqttData,
                $this->getMqttQos($eventType)
            );

        } catch (\Exception $e) {
            // Log error but don't break the main flow
            \Log::error("MQTT customer publish failed for {$eventType}: " . $e->getMessage());
        }
    }
}
