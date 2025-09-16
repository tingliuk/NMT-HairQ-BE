<?php

namespace App\Events;

use App\Models\Location;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class QueueStatusUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public Location $location;
    public array $queueData;

    public function __construct(Location $location, array $queueData = [])
    {
        $this->location = $location;
        $this->queueData = $queueData;
    }

    public function broadcastOn(): array
    {
        return [
            new Channel("location.{$this->location->id}"),
        ];
    }

    public function broadcastWith(): array
    {
        return array_merge([
            'location_id' => $this->location->id,
            'current_length' => $this->location->activeQueueEntries()->count(),
            'estimated_wait_time' => $this->location->getCurrentEstimatedWaitTime(),
            'is_accepting_walk_ins' => $this->location->is_accepting_walk_ins ?? true,
            'is_accepting_appointments' => $this->location->is_accepting_appointments ?? true,
            'is_operating' => $this->location->is_operating ?? true,
            'updated_at' => now(),
        ], $this->queueData);
    }

    public function broadcastAs(): string
    {
        return 'queue.status_updated';
    }
}
