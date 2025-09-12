<?php

namespace App\Events;

use App\Models\QueueEntry;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class QueueUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public ?QueueEntry $queueEntry;
    public string $updateType;
    public ?int $locationId;

    /**
     * Create a new event instance.
     */
    public function __construct(?QueueEntry $queueEntry = null, string $updateType = 'general', ?int $locationId = null)
    {
        $this->queueEntry = $queueEntry;
        $this->updateType = $updateType;
        $this->locationId = $locationId;
    }

    /**
     * Get the channels the event should broadcast on.
     */
    public function broadcastOn(): array
    {
        if (!$this->locationId) {
            return [];
        }
        
        return [
            new Channel("location.{$this->locationId}"),
        ];
    }

    /**
     * Get the data to broadcast.
     */
    public function broadcastWith(): array
    {
        if (!$this->locationId) {
            return [];
        }
        
        // Get current queue status for general updates
        $queueService = app(\App\Services\QueueService::class);
        $queueStatus = $queueService->getQueueStatusByLocation($this->locationId);
        
        return [
            'location_id' => $this->locationId,
            'update_type' => $this->updateType,
            'current_length' => $queueStatus['current_length'],
            'estimated_wait_time' => $queueStatus['estimated_wait_time'],
            'max_capacity' => $queueStatus['max_capacity'],
            'is_accepting_walk_ins' => $queueStatus['is_accepting_walk_ins'],
            'is_accepting_appointments' => $queueStatus['is_accepting_appointments'],
            'is_operating' => $queueStatus['is_operating'],
            'queue_entry' => $this->queueEntry ? [
                'id' => $this->queueEntry->id,
                'position' => $this->queueEntry->position,
                'status' => $this->queueEntry->status,
                'customer_name' => $this->queueEntry->customer_name,
                'service_names' => $this->queueEntry->service_names,
                'service_names_string' => $this->queueEntry->service_names_string,
            ] : null,
        ];
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'queue.updated';
    }
}
